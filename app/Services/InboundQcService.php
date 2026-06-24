<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Batch;
use App\Models\Product;
use App\Models\QcCheck;
use App\Models\ReceivingSession;
use App\Models\Supplier;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class InboundQcService
{
    private AccurateApiService $accurate;
    private PhotoService $photo;

    public function __construct(AccurateApiService $accurate, PhotoService $photo)
    {
        $this->accurate = $accurate;
        $this->photo    = $photo;
    }

    // -------------------------------------------------------------------------
    // LIST & DETAIL
    // -------------------------------------------------------------------------

    public function listSessions(array $filters): array
    {
        $pageSize = (int) ($filters['pageSize'] ?? 20);

        $query = ReceivingSession::with(['batches.product', 'supplier'])
            ->orderByDesc('created_at');

        if (!empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }
        if (!empty($filters['keywords'])) {
            $kw = $filters['keywords'];
            $query->where(function ($q) use ($kw) {
                $q->where('po_number_accurate', 'like', "%{$kw}%")
                  ->orWhereHas('supplier', function ($s) use ($kw) {
                      $s->where('name', 'like', "%{$kw}%");
                  });
            });
        }

        return $query->simplePaginate($pageSize)->toArray();
    }

    public function getSessionDetail(int $id): array
    {
        $session = ReceivingSession::with([
            'batches.product.qcParameters',
            'batches.qcCheck.photos',
            'supplier',
        ])->findOrFail($id);

        $products = $session->batches->map(function ($batch) {
            $product = $batch->product;
            $qcCheck = $batch->qcCheck;

            $qcParams = $product
                ? $product->qcParameters->map(function ($p) {
                    return [
                        'id'            => $p->id,
                        'parameter_key' => $p->parameter_key,
                        'label'         => $p->label,
                        'standard'      => $p->standard,
                        'sequence'      => $p->sequence,
                    ];
                })->values()->toArray()
                : [];

            return [
                'id'            => $product ? $product->id : null,
                'color'         => $product ? $product->color : null,
                'batch_id'      => $batch->id,
                'sku'           => $product ? $product->sku : null,
                'name'          => $product ? $product->name : null,
                'qty_ordered'   => $batch->qty_ordered,
                'qty_received'  => $batch->qty_received,
                'qty_rejected'  => $batch->qty_rejected,
                'qty_available' => $batch->qty_available,
                'qc_parameters' => $qcParams,
                'qc_check'      => $qcCheck ? $qcCheck->toArray() : null,
            ];
        })->values()->toArray();

        return [
            'id'                   => $session->id,
            'warehouse_id'         => $session->warehouse_id,
            'supplier_id'          => $session->supplier_id,
            'po_number_accurate'   => $session->po_number_accurate,
            'is_outside_schedule'  => $session->is_outside_schedule,
            'status'               => $session->status,
            'rejection_pct'        => $session->rejection_pct,
            'override_reason'      => $session->override_reason,
            'receipt_submitted_at' => $session->receipt_submitted_at,
            'qc_check_notes'       => $session->qc_check_notes,
            'approved_at'          => $session->approved_at,
            'created_at'           => $session->created_at,
            'updated_at'           => $session->updated_at,
            'supplier'             => $session->supplier ? $session->supplier->toArray() : null,
            'products'             => $products,
        ];
    }

    public function getDashboard(): array
    {
        $counts = ReceivingSession::selectRaw("
            SUM(CASE WHEN status = 'QC_ON_PROCESS'                          THEN 1 ELSE 0 END) AS on_process,
            SUM(CASE WHEN status = 'QC_BLOCKED'                             THEN 1 ELSE 0 END) AS qc_block,
            SUM(CASE WHEN status IN ('APPROVED_QC','APPROVED_OVERRIDE_QC')  THEN 1 ELSE 0 END) AS qc_approve,
            SUM(CASE WHEN status = 'PENDING_APPROVAL'                       THEN 1 ELSE 0 END) AS finance,
            SUM(CASE WHEN status IN ('APPROVED','PUTAWAY_DONE')             THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN status = 'REJECTED'                               THEN 1 ELSE 0 END) AS rejected,
            COUNT(*) AS total
        ")->first();

        $products = Product::with(['qcParameters'])
            ->where('is_active', 1)
            ->where('product_type', 'RAW_MATERIAL')
            ->get(['id', 'code', 'name', 'color', 'notify_threshold_age']);

        $qcStandards = $products->map(function ($product) {
            return [
                'id'         => $product->id,
                'code'       => $product->code,
                'name'       => $product->name,
                'color'      => $product->color,
                'max_usia'   => $product->notify_threshold_age,
                'parameters' => $product->qcParameters->map(function ($param) {
                    return [
                        'key'      => $param->parameter_key,
                        'label'    => $param->label,
                        'standard' => $param->standard,
                    ];
                })->values(),
            ];
        })->values();

        return [
            'stats' => [
                'terjadwal'  => $this->countScheduledPo(),
                'on_process' => (int) $counts->on_process,
                'qc_block'   => (int) $counts->qc_block,
                'qc_approve' => (int) $counts->qc_approve,
                'finance'    => (int) $counts->finance,
                'selesai'    => (int) $counts->selesai,
                'rejected'   => (int) $counts->rejected,
                'total'      => (int) $counts->total,
            ],
            'qc_standards' => $qcStandards,
        ];
    }

    // -------------------------------------------------------------------------
    // STEP 1 — STORE QC CHECK (per produk per PO)
    // -------------------------------------------------------------------------

    /**
     * Simpan hasil QC untuk semua produk dalam 1 PO — dipanggil sekali per PO.
     *
     * Header  (warehouse_id, supplier_id, po_number_accurate, is_outside_schedule)
     *         → firstOrCreate receiving_session
     * Detail  (products[]: product_id, parameters, notes, photos)
     *         → per produk: firstOrCreate batch (qty = 0, diisi submitQc)
     *                       updateOrCreate qc_check dengan batch_id
     *
     * @param  array   $data           validated data dari StoreQcCheckRequest
     * @param  array   $photosByIndex  foto per indeks produk: [0 => [file,...], 1 => [...]]
     * @param  object  $user           JWT user
     */
    public function storeQcCheck(array $data, array $photosByIndex, array $user): ReceivingSession
    {
        $productIds = array_column($data['products'], 'product_id');

        $products = \App\Models\Product::whereIn('id', $productIds)
            ->with('qcParameters')
            ->get()
            ->keyBy('id');

        // Validasi parameter keys + kalkulasi QC sebelum DB transaction
        $errors         = [];
        $sessionBlocked = false;
        $maxFailPct     = 0;
        $qcResults      = []; // [index => ['is_passed' => bool]]

        foreach ($data['products'] as $i => $item) {
            $product   = $products->get($item['product_id']);
            $validKeys = $product ? $product->qcParameters->pluck('parameter_key')->toArray() : [];
            $invalid   = array_diff(array_keys($item['parameters']), $validKeys);

            if (!empty($invalid)) {
                $errors["products.{$i}.parameters"] = "Parameter tidak valid untuk produk {$product->name}: " . implode(', ', $invalid);
                continue;
            }

            $totalParams  = count($validKeys);
            $failedParams = count(array_filter($item['parameters'], function ($v) { return $v === false; }));
            $failPct      = $totalParams > 0 ? ($failedParams / $totalParams * 100) : 0;
            $isPassed     = $failPct <= $product->max_parameter_fail_pct;

            if (!$isPassed) {
                $sessionBlocked = true;
            }
            if ($failPct > $maxFailPct) {
                $maxFailPct = $failPct;
            }

            $qcResults[$i] = ['is_passed' => $isPassed];
        }

        if (!empty($errors)) {
            throw ValidationException::withMessages($errors);
        }

        // Tolak jika session sudah melewati fase QC (tidak boleh di-overwrite)
        $lockedStatuses = [
            ReceivingSession::STATUS_APPROVED_QC,
            ReceivingSession::STATUS_APPROVED_OVERRIDE_QC,
            ReceivingSession::STATUS_PENDING_APPROVAL,
            ReceivingSession::STATUS_APPROVED,
            ReceivingSession::STATUS_REJECTED,
            ReceivingSession::STATUS_PUTAWAY_DONE,
        ];

        $existingSession = ReceivingSession::where('po_number_accurate', $data['po_number_accurate'])->first();

        if ($existingSession && in_array($existingSession->status, $lockedStatuses, true)) {
            throw ValidationException::withMessages([
                'po_number_accurate' => "PO {$data['po_number_accurate']} sudah diproses (status: {$existingSession->status}) dan tidak dapat di-QC ulang.",
            ]);
        }

        $sessionStatus = $sessionBlocked
            ? ReceivingSession::STATUS_QC_BLOCKED
            : ReceivingSession::STATUS_QC_ON_PROCESS;

        return DB::transaction(function () use ($data, $photosByIndex, $user, $products, $sessionStatus, $maxFailPct, $qcResults) {

            // 1. Find or create receiving session; jika sudah ada, update status & rejection_pct
            $session = ReceivingSession::firstOrCreate(
                ['po_number_accurate' => $data['po_number_accurate']],
                [
                    'warehouse_id'        => $data['warehouse_id'],
                    'supplier_id'         => $data['supplier_id'],
                    'is_outside_schedule' => $data['is_outside_schedule'],
                    'status'              => $sessionStatus,
                    'rejection_pct'       => round($maxFailPct, 2),
                    'qc_check_notes'      => $data['qc_check_notes'] ?? null,
                    'created_by'          => $user['id'],
                    'updated_by'          => $user['id'],
                ]
            );

            if (!$session->wasRecentlyCreated) {
                $session->update([
                    'status'          => $sessionStatus,
                    'rejection_pct'   => round($maxFailPct, 2),
                    'qc_check_notes'  => $data['qc_check_notes'] ?? null,
                    'updated_by'      => $user['id'],
                ]);
            }

            foreach ($data['products'] as $i => $item) {
                $product  = $products->get($item['product_id']);
                $isPassed = $qcResults[$i]['is_passed'];

                // 2. Find or create batch — qty masih 0, diisi oleh submitQc
                // Tidak pakai firstOrCreate karena batches.code NOT NULL dan ID belum diketahui sebelum INSERT.
                // Pola: cek dulu, jika belum ada baru INSERT dengan code temp (UUID), langsung UPDATE ke format final.
                $batch = Batch::where('receiving_session_id', $session->id)
                    ->where('product_id', $product->id)
                    ->first();

                if (!$batch) {
                    $batch = Batch::create([
                        'code'                 => 'TMP-' . Str::uuid(), // unique placeholder — diganti segera di bawah
                        'receiving_session_id' => $session->id,
                        'product_id'           => $product->id,
                        'qty_ordered'          => $item['qty_ordered'],
                        'qty_received'         => 0,
                        'qty_rejected'         => 0,
                        'qty_available'        => 0,
                        'status'               => Batch::STATUS_PENDING,
                        'current_age'          => $product->age_start ?? 0,
                        'age_mechanism'        => $product->age_mechanism,
                        'zona_status'          => 'HIJAU',
                        'arrived_at'           => now()->toDateString(),
                        'created_by'           => $user['id'],
                        'updated_by'           => $user['id'],
                    ]);
                    // Sekarang id sudah ada → generate kode final
                    $batch->update(['code' => 'GMI-BTH-' . str_pad($batch->id, 6, '0', STR_PAD_LEFT)]);
                }

                // 3. Create or update qc_check — idempotent per (po_number_accurate, product_id)
                $qcCheck = QcCheck::updateOrCreate(
                    [
                        'po_number_accurate' => $data['po_number_accurate'],
                        'product_id'         => $product->id,
                    ],
                    [
                        'batch_id'   => $batch->id,
                        'is_passed'  => $isPassed,
                        'parameters' => $item['parameters'],
                        'notes'      => $item['notes'] ?? null,
                        'checked_by' => $user['id'],
                    ]
                );

                // 4. Foto untuk produk ini (indexed by array position)
                $photos = isset($photosByIndex[$i]) ? $photosByIndex[$i] : [];

                if (!empty($photos)) {
                    $this->photo->replaceAll(QcCheck::class, $qcCheck->id, $photos, $user['id']);
                }
            }

            return $session->load('batches.product', 'batches.qcCheck.photos');
        });
    }

    // -------------------------------------------------------------------------
    // STEP 2 — SUBMIT QC (update qty di batches yang sudah ada)
    // -------------------------------------------------------------------------

    /**
     * Finalisasi QC: update qty_ordered, qty_received, qty_rejected di setiap
     * batch berdasarkan (receiving_session_id, product_id), lalu tentukan
     * status session dari is_passed qc_checks.
     *
     * Session sudah diketahui dari URL /{receiving_session_id}.
     * Semua produk harus sudah punya batch + qc_check dari Step 1.
     */
    public function submitQc(ReceivingSession $session, array $data, array $user): ReceivingSession
    {
        if ($session->status !== ReceivingSession::STATUS_QC_ON_PROCESS) {
            throw ValidationException::withMessages([
                'status' => 'Submit QC hanya dapat dilakukan pada sesi berstatus QC_ON_PROCESS.',
            ]);
        }

        $productIds = array_column($data['products'], 'product_id');

        // Load batches (+ qcCheck) untuk session ini berdasarkan product_id
        $batches = Batch::where('receiving_session_id', $session->id)
            ->whereIn('product_id', $productIds)
            ->with('qcCheck')
            ->get()
            ->keyBy('product_id');

        // Validasi: semua produk harus sudah punya batch + qc_check dari Step 1
        $missingIds = [];
        foreach ($productIds as $pid) {
            $batch = $batches->get($pid);
            if (!$batch || !$batch->qcCheck) {
                $missingIds[] = $pid;
            }
        }

        if (!empty($missingIds)) {
            $names = \App\Models\Product::whereIn('id', $missingIds)
                ->pluck('name')
                ->implode(', ');
            throw ValidationException::withMessages([
                'products' => "Produk berikut belum memiliki hasil QC (lakukan Step 1 dulu): {$names}",
            ]);
        }

        // Validasi: qty_received + qty_rejected harus sama dengan qty_ordered
        $qtyErrors = [];
        foreach ($data['products'] as $item) {
            $batch = $batches->get($item['product_id']);
            $total = (int) $item['qty_received'] + (int) $item['qty_rejected'];
            if ($total !== (int) $batch->qty_ordered) {
                $qtyErrors[] = "Product ID {$item['product_id']}: qty_received ({$item['qty_received']}) + qty_rejected ({$item['qty_rejected']}) = {$total}, harus sama dengan qty_ordered ({$batch->qty_ordered}).";
            }
        }

        if (!empty($qtyErrors)) {
            throw ValidationException::withMessages(['products' => $qtyErrors]);
        }

        // Tentukan status session dari is_passed qc_checks
        $sessionBlocked = false;
        $maxFailPct     = 0;

        $products = \App\Models\Product::whereIn('id', $productIds)
            ->with('qcParameters')
            ->get()
            ->keyBy('id');

        foreach ($batches as $pid => $batch) {
            $qcCheck = $batch->qcCheck;

            if (!$qcCheck->is_passed) {
                $sessionBlocked = true;
            }

            $product      = $products->get($pid);
            $totalParams  = $product ? $product->qcParameters->count() : 0;
            $failedParams = count(array_filter($qcCheck->parameters, function ($v) { return $v === false; }));
            $failPct      = $totalParams > 0 ? ($failedParams / $totalParams * 100) : 0;

            if ($failPct > $maxFailPct) {
                $maxFailPct = $failPct;
            }
        }

        // Jika session sudah di-override supervisor, langsung approved meski QC gagal
        $sessionStatus = ($sessionBlocked && $session->override_reason === null)
            ? ReceivingSession::STATUS_QC_BLOCKED
            : ReceivingSession::STATUS_APPROVED_QC;

        return DB::transaction(function () use ($data, $user, $session, $sessionStatus, $maxFailPct) {

            // Update qty di batch berdasarkan (receiving_session_id, product_id)
            foreach ($data['products'] as $item) {
                Batch::where('receiving_session_id', $session->id)
                    ->where('product_id', $item['product_id'])
                    ->update([
                        'qty_received' => $item['qty_received'],
                        'qty_rejected' => $item['qty_rejected'],
                        'updated_by'   => $user['id'],
                    ]);
            }

            $session->update([
                'status'        => $sessionStatus,
                'rejection_pct' => round($maxFailPct, 2),
                'updated_by'    => $user['id'],
            ]);

            return $session->load('batches.product', 'batches.qcCheck.photos');
        });
    }

    // -------------------------------------------------------------------------
    // OVERRIDE QC BLOCK
    // -------------------------------------------------------------------------

    public function overrideQcBlock(ReceivingSession $session, string $reason, array $user): ReceivingSession
    {
        if ($session->status !== ReceivingSession::STATUS_QC_BLOCKED) {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi berstatus QC_BLOCKED yang dapat di-override.',
            ]);
        }

        $oldStatus = $session->status;

        $session->update([
            'status'          => ReceivingSession::STATUS_QC_ON_PROCESS,
            'override_reason' => $reason,
            'updated_by'      => $user['id'],
        ]);

        AuditLog::create([
            'user_id'    => $user['id'],
            'action'     => 'override_qc_block',
            'model_type' => ReceivingSession::class,
            'model_id'   => $session->id,
            'old_values' => ['status' => $oldStatus],
            'new_values' => ['status' => ReceivingSession::STATUS_QC_ON_PROCESS, 'override_reason' => $reason],
            'ip_address' => request()->ip(),
        ]);

        return $session->fresh();
    }

    // -------------------------------------------------------------------------
    // CONFIRM
    // -------------------------------------------------------------------------

    public function confirmSession(ReceivingSession $session, array $user): ReceivingSession
    {
        if (!$session->isConfirmable()) {
            throw ValidationException::withMessages([
                'status' => 'Hanya sesi berstatus APPROVED_QC atau APPROVED_OVERRIDE_QC yang dapat dikonfirmasi.',
            ]);
        }

        $session->update([
            'status'               => ReceivingSession::STATUS_PENDING_APPROVAL,
            'receipt_submitted_at' => now(),
            'updated_by'           => $user['id'],
        ]);

        AuditLog::create([
            'user_id'    => $user['id'],
            'action'     => 'confirm_receipt',
            'model_type' => ReceivingSession::class,
            'model_id'   => $session->id,
            'old_values' => ['status' => $session->getOriginal('status')],
            'new_values' => ['status' => ReceivingSession::STATUS_PENDING_APPROVAL],
            'ip_address' => request()->ip(),
        ]);

        return $session->fresh();
    }

    // -------------------------------------------------------------------------
    // PUTAWAY
    // -------------------------------------------------------------------------

    public function putaway(ReceivingSession $session, array $data, array $user): ReceivingSession
    {
        if ($session->status !== ReceivingSession::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => 'Putaway hanya dapat dilakukan pada sesi berstatus APPROVED.',
            ]);
        }

        $sessionBatchIds = $session->batches()->pluck('id')->toArray();

        // Validasi semua batch_id milik sesi ini
        $submittedIds = array_column($data['batches'], 'batch_id');
        $outsideIds   = array_diff($submittedIds, $sessionBatchIds);
        if (!empty($outsideIds)) {
            throw ValidationException::withMessages([
                'batches' => 'Batch berikut bukan bagian dari sesi ini: ' . implode(', ', $outsideIds),
            ]);
        }

        // Validasi tidak ada batch yang sudah di-putaway
        $alreadyLocated = Batch::whereIn('id', $submittedIds)
            ->whereNotNull('location_id')
            ->pluck('id')
            ->toArray();
        if (!empty($alreadyLocated)) {
            throw ValidationException::withMessages([
                'batches' => 'Batch berikut sudah memiliki lokasi: ' . implode(', ', $alreadyLocated),
            ]);
        }

        // Build map: batch_id → location_id
        $assignments = [];
        foreach ($data['batches'] as $item) {
            $assignments[$item['batch_id']] = $item['location_id'];
        }

        $batches   = Batch::whereIn('id', $submittedIds)->get()->keyBy('id');
        $locationIds = array_unique(array_values($assignments));
        $locations = \App\Models\Location::whereIn('id', $locationIds)
            ->where('is_active', 1)
            ->get()
            ->keyBy('id');

        // Validasi semua location_id aktif
        $inactiveIds = array_diff($locationIds, $locations->keys()->toArray());
        if (!empty($inactiveIds)) {
            throw ValidationException::withMessages([
                'batches' => 'Lokasi berikut tidak aktif atau tidak ditemukan: ' . implode(', ', $inactiveIds),
            ]);
        }

        // Hitung total qty per lokasi (bisa 1 lokasi menerima beberapa batch)
        $qtyPerLocation = [];
        foreach ($batches as $batchId => $batch) {
            $locId = $assignments[$batchId];
            $qtyPerLocation[$locId] = ($qtyPerLocation[$locId] ?? 0) + $batch->qty_available;
        }

        // Validasi kapasitas per lokasi
        foreach ($qtyPerLocation as $locId => $totalQty) {
            $location  = $locations->get($locId);
            $remaining = $location->capacity_unit - $location->current_stock;
            if ($totalQty > $remaining) {
                throw ValidationException::withMessages([
                    'batches' => "Lokasi {$location->code} kapasitas tidak cukup. Tersisa: {$remaining}, dibutuhkan: {$totalQty}.",
                ]);
            }
        }

        DB::transaction(function () use ($session, $batches, $assignments, $qtyPerLocation, $user) {
            // Assign lokasi ke setiap batch
            foreach ($batches as $batchId => $batch) {
                $batch->update([
                    'location_id' => $assignments[$batchId],
                    'updated_by'  => $user['id'],
                ]);
            }

            // Tambah current_stock per lokasi
            foreach ($qtyPerLocation as $locId => $qty) {
                \App\Models\Location::where('id', $locId)->increment('current_stock', $qty);
            }

            // Jika semua batch dalam sesi sudah punya lokasi → PUTAWAY_DONE
            $unlocated = $session->batches()->whereNull('location_id')->count();
            if ($unlocated === 0) {
                $session->update([
                    'status'     => ReceivingSession::STATUS_PUTAWAY_DONE,
                    'updated_by' => $user['id'],
                ]);
            }

            AuditLog::create([
                'user_id'    => $user['id'],
                'action'     => 'putaway',
                'model_type' => ReceivingSession::class,
                'model_id'   => $session->id,
                'old_values' => ['status' => $session->status],
                'new_values' => ['batch_count' => count($batches)],
                'ip_address' => request()->ip(),
            ]);
        });

        return $session->fresh()->load('batches.product', 'batches.location.zone');
    }

    // -------------------------------------------------------------------------
    // PRINT LABEL
    // -------------------------------------------------------------------------

    public function printLabel(ReceivingSession $session): array
    {
        $allowed = [
            ReceivingSession::STATUS_APPROVED_QC,
            ReceivingSession::STATUS_APPROVED_OVERRIDE_QC,
            ReceivingSession::STATUS_PENDING_APPROVAL,
            ReceivingSession::STATUS_APPROVED,
            ReceivingSession::STATUS_PUTAWAY_DONE,
        ];

        if (!in_array($session->status, $allowed)) {
            throw ValidationException::withMessages([
                'status' => 'Label hanya dapat dicetak setelah QC disubmit (status minimal APPROVED_QC).',
            ]);
        }

        $batches = $session->batches()->with('product')->get();

        return $batches->map(function ($batch) use ($session) {
            return [
                'batch_id'     => $batch->id,
                'code'         => $batch->code,
                'product_code' => $batch->product ? $batch->product->code : null,
                'product_name' => $batch->product ? $batch->product->name : null,
                'qty_received' => $batch->qty_received,
                'arrived_at'   => $batch->arrived_at ? $batch->arrived_at->toDateString() : null,
                'po_number'    => $session->po_number_accurate,
            ];
        })->values()->toArray();
    }

    // -------------------------------------------------------------------------
    // OPEN LOCATION (buka slot pallet baru)
    // -------------------------------------------------------------------------

    public function openLocation(array $data): \App\Models\Location
    {
        $zone = \App\Models\Zone::where('id', $data['zone_id'])
            ->where('is_active', 1)
            ->firstOrFail();

        $lastSequence = \App\Models\Location::where('zone_id', $data['zone_id'])
            ->max('sequence');

        $sequence = ($lastSequence === null ? 0 : (int) $lastSequence) + 1;
        $code     = $zone->code . '-P' . str_pad($sequence, 3, '0', STR_PAD_LEFT);

        return \App\Models\Location::create([
            'zone_id'       => $zone->id,
            'code'          => $code,
            'capacity_unit' => $data['capacity_unit'],
            'current_stock' => 0,
            'is_active'     => 1,
            'sequence'      => $sequence,
        ]);
    }

    // -------------------------------------------------------------------------
    // PO CANDIDATES DARI ACCURATE
    // -------------------------------------------------------------------------

    public function getPoCandidates(array $filters): array
    {
        $page     = (int) ($filters['page'] ?? 1);
        $pageSize = (int) ($filters['pageSize'] ?? 20);
        $keywords = trim($filters['keywords'] ?? '');
        $result   = $this->accurate->getPurchaseOrderList($page, $pageSize, $keywords);
        $pag       = $result['pagination'] ?? [];
        $pageCount = (int) ($pag['pageCount'] ?? 1);

        if (empty($result['data'])) {
            return $this->emptyPaginatedResponse($page, $pageSize, $pageCount);
        }

        $poNumbers     = array_column($result['data'], 'number');
        $usedPoNumbers = ReceivingSession::whereIn('po_number_accurate', $poNumbers)
            ->pluck('po_number_accurate')
            ->flip()
            ->toArray();

        $filtered = array_values(array_filter(
            $result['data'],
            function ($po) use ($usedPoNumbers) { return !isset($usedPoNumbers[$po['number']]); }
        ));

        // Batch lookup supplier WMS by accurate_supplier_id — 1 query untuk semua PO
        $vendorIds   = array_unique(array_filter(array_column(
            array_column($filtered, 'vendor'),
            'id'
        )));
        $suppliersMap = Supplier::whereIn('accurate_supplier_id', $vendorIds)
            ->get(['id', 'accurate_supplier_id', 'name', 'category'])
            ->keyBy('accurate_supplier_id');

        $data = array_map(function ($po) use ($suppliersMap) {
            return $this->normalizeAccuratePo($po, $suppliersMap);
        }, $filtered);

        $total = $pageCount * $pageSize;

        return [
            'current_page' => $page,
            'data'         => $data,
            'per_page'     => $pageSize,
            'last_page'    => $pageCount,
            'total'        => $total,
            'from'         => (($page - 1) * $pageSize) + 1,
            'to'           => min($page * $pageSize, $total),
        ];
    }

    private function normalizeAccuratePo(array $po, $suppliersMap = null): array
    {
        $accurateVendorId = $po['vendor']['id'] ?? null;
        $wmsSupplier      = ($suppliersMap && $accurateVendorId)
            ? $suppliersMap->get($accurateVendorId)
            : null;

        return [
            'id'                   => $po['number'],
            'po_number_accurate'   => $po['number'],
            'warehouse_id'         => null,
            'supplier_id'          => $wmsSupplier ? $wmsSupplier->id : null,
            'status'               => 'terjadwal',
            'is_outside_schedule'  => null,
            'rejection_pct'        => null,
            'receipt_submitted_at' => null,
            'approved_at'          => null,
            'created_at'           => $this->parseAccurateDate($po['transDate'] ?? null),
            'updated_at'           => null,
            'supplier'             => $wmsSupplier
                ? $wmsSupplier->toArray()
                : [
                    'id'                   => null,
                    'accurate_supplier_id' => $accurateVendorId,
                    'name'                 => $po['vendor']['name'] ?? null,
                    'category'             => null,
                ],
            'batches'              => [],
            'trans_date'           => $this->parseAccurateDate($po['transDate'] ?? null),
            'ship_date'            => $this->parseAccurateDate($po['shipDate'] ?? null),
        ];
    }

    private function parseAccurateDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }
        $parsed = \DateTime::createFromFormat('d/m/Y', $date);
        return $parsed ? $parsed->format('Y-m-d') : $date;
    }

    private function emptyPaginatedResponse(int $page, int $pageSize, int $pageCount): array
    {
        return [
            'current_page' => $page,
            'data'         => [],
            'per_page'     => $pageSize,
            'last_page'    => max($pageCount, 1),
            'total'        => 0,
            'from'         => null,
            'to'           => null,
        ];
    }

    public function getPoDetail(string $poNumber): array
    {
        $detail = $this->accurate->getPurchaseOrderByNumber($poNumber);

        if (!$detail) {
            throw new ModelNotFoundException("PO {$poNumber} tidak ditemukan di Accurate.");
        }

        // Ambil data WMS jika session sudah pernah dibuat untuk PO ini
        $wmsSession = ReceivingSession::where('po_number_accurate', $poNumber)
            ->first(['warehouse_id', 'is_outside_schedule']);

        $items = array_values(array_filter(
            $detail['detailItem'] ?? [],
            function ($item) { return !$item['closed'] && $item['remainingQuantity'] > 0; }
        ));

        $skus        = array_map(function ($item) { return $item['item']['no']; }, $items);
        $wmsProducts = \App\Models\Product::whereIn('sku', $skus)
            ->with(['qcParameters' => function ($q) { $q->orderBy('sequence'); }])
            ->get()
            ->keyBy('sku');

        $productList = array_map(function ($item) use ($wmsProducts) {
            $sku        = $item['item']['no'];
            $wmsProduct = $wmsProducts->get($sku);

            $qcParams = $wmsProduct
                ? $wmsProduct->qcParameters->map(function ($p) {
                    return [
                        'id'            => $p->id,
                        'parameter_key' => $p->parameter_key,
                        'label'         => $p->label,
                        'standard'      => $p->standard,
                        'sequence'      => $p->sequence,
                    ];
                })->values()->toArray()
                : [];

            return [
                'id'                 => $wmsProduct ? $wmsProduct->id : null,
                'batch_id'           => null,
                'accurate_item_id'   => $item['itemId'],
                'sku'                => $sku,
                'name'               => $item['detailName'] ?? $item['item']['name'],
                'qty_ordered'        => (int) $item['quantity'],
                'qty_received'       => null,
                'qty_rejected'       => null,
                'qty_available'      => null,
                'remaining_quantity' => (int) $item['remainingQuantity'],
                'unit'               => $item['itemUnit']['name'],
                'qc_parameters'      => $qcParams,
                'qc_check'           => null,
            ];
        }, $items);

        // Lookup WMS supplier dari accurate_supplier_id vendor di PO
        $wmsSupplier = \App\Models\Supplier::where('accurate_supplier_id', $detail['vendor']['id'])->first();

        return [
            'id'                   => null,
            'warehouse_id'         => $wmsSession ? $wmsSession->warehouse_id : null,
            'supplier_id'          => $wmsSupplier ? $wmsSupplier->id : null,
            'po_number_accurate'   => $detail['number'],
            'is_outside_schedule'  => $wmsSession ? $wmsSession->is_outside_schedule : null,
            'status'               => 'terjadwal',
            'rejection_pct'        => null,
            'override_reason'      => null,
            'receipt_submitted_at' => null,
            'approved_at'          => null,
            'created_at'           => $this->parseAccurateDate($detail['transDate'] ?? null),
            'updated_at'           => null,
            'supplier'             => $wmsSupplier
                ? $wmsSupplier->toArray()
                : [
                    'id'                   => null,
                    'accurate_supplier_id' => $detail['vendor']['id'] ?? null,
                    'name'                 => $detail['vendor']['name'] ?? null,
                    'category'             => null,
                ],
            'products'             => $productList,
            // Accurate-specific — tidak ada di getSessionDetail
            'po_id'                => $detail['id'],
            'trans_date'           => $this->parseAccurateDate($detail['transDate'] ?? null),
            'ship_date'            => $this->parseAccurateDate($detail['shipDate'] ?? null),
        ];
    }

    // -------------------------------------------------------------------------
    // HELPERS
    // -------------------------------------------------------------------------

    /**
     * Hitung PO dari Accurate yang belum punya receiving_session di WMS.
     *
     * Total Accurate POs (cache 10 menit) dikurangi jumlah po_number_accurate
     * yang sudah ada di receiving_sessions.
     *
     * Untuk total Accurate POs, perlu 2 call karena rowCount = item di page yg diminta:
     *   Call 1 → page 1       → dapat pageCount & pageSize
     *   Call 2 → page terakhir → dapat rowCount halaman terakhir
     *   Total  = (pageCount - 1) * pageSize + lastRowCount
     */
    private function countScheduledPo(): int
    {
        $totalAccurate = Cache::remember('accurate.po.terjadwal.count', 60, function () {
            $first      = $this->accurate->getPurchaseOrderList(1, 20);
            $pagination = $first['pagination'];

            $pageCount = (int) ($pagination['pageCount'] ?? 1);
            $pageSize  = (int) ($pagination['pageSize']  ?? 20);

            if ($pageCount <= 1) {
                return (int) ($pagination['rowCount'] ?? 0);
            }

            $last         = $this->accurate->getPurchaseOrderList($pageCount, $pageSize);
            $lastRowCount = (int) ($last['pagination']['rowCount'] ?? 0);

            return ($pageCount - 1) * $pageSize + $lastRowCount;
        });

        $alreadyInWms = ReceivingSession::whereNotNull('po_number_accurate')
            ->distinct('po_number_accurate')
            ->count('po_number_accurate');

        return max(0, $totalAccurate - $alreadyInWms);
    }
}
