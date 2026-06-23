<?php

namespace App\Http\Controllers;

use App\Http\Requests\ConfirmReceiptRequest;
use App\Http\Requests\OpenLocationRequest;
use App\Http\Requests\OverrideQcRequest;
use App\Http\Requests\PutawayRequest;
use App\Http\Requests\StoreQcCheckRequest;
use App\Http\Requests\SubmitQcRequest;
use App\Models\ReceivingSession;
use App\Services\InboundQcService;
use Illuminate\Http\Request;

class ReceivingSessionController extends Controller
{
    private InboundQcService $service;

    public function __construct(InboundQcService $service)
    {
        $this->service = $service;
    }

    /**
     * @OA\Get(
     *     path="/receiving/dashboard",
     *     tags={"Receiving & QC"},
     *     summary="Dashboard Inbound & QC — stats sesi + standar QC per jenis telur",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="stats", type="object",
     *                     @OA\Property(property="terjadwal",  type="integer", example=0,  description="Placeholder — sumber Accurate"),
     *                     @OA\Property(property="on_process", type="integer", example=2),
     *                     @OA\Property(property="qc_block",   type="integer", example=1),
     *                     @OA\Property(property="qc_approve", type="integer", example=3),
     *                     @OA\Property(property="finance",    type="integer", example=1),
     *                     @OA\Property(property="selesai",    type="integer", example=5,  description="APPROVED + PUTAWAY_DONE"),
     *                     @OA\Property(property="rejected",   type="integer", example=1,  description="Ditolak Finance di Accurate"),
     *                     @OA\Property(property="total",      type="integer", example=13)
     *                 ),
     *                 @OA\Property(property="qc_standards", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",       type="integer", example=1),
     *                     @OA\Property(property="code",     type="string",  example="NEG"),
     *                     @OA\Property(property="name",     type="string",  example="TELUR NEGERI KUNING (BTR)"),
     *                     @OA\Property(property="color",    type="string",  example="#C8860A"),
     *                     @OA\Property(property="max_usia", type="integer", example=17, nullable=true),
     *                     @OA\Property(property="parameters", type="array", @OA\Items(
     *                         type="object",
     *                         @OA\Property(property="key",      type="string", example="warna_cangkang"),
     *                         @OA\Property(property="label",    type="string", example="Warna Cangkang"),
     *                         @OA\Property(property="standard", type="string", example="Cokelat")
     *                     ))
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function dashboard()
    {
        $data = $this->service->getDashboard();

        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Get(
     *     path="/receiving/sessions",
     *     tags={"Receiving & QC"},
     *     summary="List sesi penerimaan ATAU list PO candidates dari Accurate",
     *     description="Tanpa `status`: mengembalikan sesi WMS yang sudah ada.\n\nDengan `?status=terjadwal`: mengembalikan daftar PO Approved dari Accurate yang belum di-QC.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="status",   in="query", required=false, description="Filter status. Gunakan `terjadwal` untuk PO candidates dari Accurate.", @OA\Schema(type="string", enum={"terjadwal","QC_ON_PROCESS","QC_BLOCKED","APPROVED_QC","APPROVED_OVERRIDE_QC","PENDING_APPROVAL","APPROVED","REJECTED","PUTAWAY_DONE"})),
     *     @OA\Parameter(name="keywords", in="query", required=false, description="Pencarian bebas: no. PO atau nama supplier.", @OA\Schema(type="string", example="SUP-001")),
     *     @OA\Parameter(name="page",     in="query", required=false, @OA\Schema(type="integer", default=1)),
     *     @OA\Parameter(name="pageSize", in="query", required=false, @OA\Schema(type="integer", default=20)),
     *     @OA\Response(
     *         response=200,
     *         description="OK — list sesi WMS",
     *         @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})
     *     ),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function index(Request $request)
    {
        $filters = $request->only(['status', 'page', 'keywords', 'pageSize']);

        if (($filters['status'] ?? null) === 'terjadwal') {
            $data = $this->service->getPoCandidates($filters);
        } else {
            $data = $this->service->listSessions($filters);
        }

        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Get(
     *     path="/receiving/sessions/{id}",
     *     tags={"Receiving & QC"},
     *     summary="Detail sesi WMS (ID numerik) ATAU detail PO dari Accurate (no. PO string)",
     *     description="Jika `id` adalah integer → detail sesi WMS (getSessionDetail).\n\nJika `id` adalah string (no. PO) → detail PO dari Accurate (getPoDetail).\n\nKedua mode mengembalikan struktur yang sama dengan key `products`.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, description="ID sesi WMS (integer) atau nomor PO Accurate (string, misal PO-2024-001)", @OA\Schema(type="string", example="PO-2024-001")),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",                   type="integer", example=10,             nullable=true),
     *                 @OA\Property(property="warehouse_id",         type="integer", example=1,              nullable=true),
     *                 @OA\Property(property="supplier_id",          type="integer", example=5,              nullable=true),
     *                 @OA\Property(property="po_number_accurate",   type="string",  example="PO-2024-001"),
     *                 @OA\Property(property="is_outside_schedule",  type="boolean", example=false,          nullable=true),
     *                 @OA\Property(property="status",               type="string",  example="QC_ON_PROCESS"),
     *                 @OA\Property(property="rejection_pct",        type="number",  example=5.5,            nullable=true),
     *                 @OA\Property(property="override_reason",      type="string",  example=null,           nullable=true),
     *                 @OA\Property(property="qc_check_notes",       type="string",  example="Produk oke, minor di gramasi.", nullable=true),
     *                 @OA\Property(property="receipt_submitted_at", type="string",  format="date-time",     nullable=true),
     *                 @OA\Property(property="approved_at",          type="string",  format="date-time",     nullable=true),
     *                 @OA\Property(property="created_at",           type="string",  format="date-time",     nullable=true),
     *                 @OA\Property(property="updated_at",           type="string",  format="date-time",     nullable=true),
     *                 @OA\Property(property="supplier", type="object", nullable=true,
     *                     @OA\Property(property="id",                   type="integer", example=5,          nullable=true),
     *                     @OA\Property(property="accurate_supplier_id", type="string",  example="SUP-001",  nullable=true),
     *                     @OA\Property(property="name",                 type="string",  example="PT Supplier A"),
     *                     @OA\Property(property="category",             type="string",  example="Peternak",  nullable=true)
     *                 ),
     *                 @OA\Property(property="products", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",                 type="integer", example=3,    nullable=true, description="WMS product ID"),
     *                     @OA\Property(property="batch_id",           type="integer", example=20,   nullable=true, description="WMS batch ID — null jika belum ada sesi"),
     *                     @OA\Property(property="accurate_item_id",   type="integer", example=1053, nullable=true, description="Hanya ada di getPoDetail"),
     *                     @OA\Property(property="sku",                type="string",  example="TLR-NGR-01", nullable=true),
     *                     @OA\Property(property="name",               type="string",  example="Telur Negeri"),
     *                     @OA\Property(property="qty_ordered",        type="integer", example=10000),
     *                     @OA\Property(property="qty_received",       type="integer", example=9500,  nullable=true),
     *                     @OA\Property(property="qty_rejected",       type="integer", example=200,   nullable=true),
     *                     @OA\Property(property="qty_available",      type="integer", example=9300,  nullable=true),
     *                     @OA\Property(property="remaining_quantity", type="integer", example=9500,  nullable=true, description="Hanya ada di getPoDetail"),
     *                     @OA\Property(property="unit",               type="string",  example="kg",  nullable=true, description="Hanya ada di getPoDetail"),
     *                     @OA\Property(property="qc_parameters", type="array", @OA\Items(ref="#/components/schemas/QcParameter")),
     *                     @OA\Property(property="qc_check", type="object", nullable=true,
     *                         @OA\Property(property="id",         type="integer", example=8),
     *                         @OA\Property(property="is_passed",  type="boolean", example=true),
     *                         @OA\Property(property="parameters", type="object"),
     *                         @OA\Property(property="notes",      type="string",  nullable=true),
     *                         @OA\Property(property="photos",     type="array", @OA\Items(type="object"))
     *                     )
     *                 )),
     *                 @OA\Property(property="po_id",      type="integer", example=5001,         nullable=true, description="Hanya ada di getPoDetail"),
     *                 @OA\Property(property="trans_date", type="string",  example="2024-06-01",  nullable=true, description="Hanya ada di getPoDetail"),
     *                 @OA\Property(property="ship_date",  type="string",  example="2024-06-05",  nullable=true, description="Hanya ada di getPoDetail")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function show(Request $request, string $id)
    {
        if (ctype_digit($id)) {
            $data = $this->service->getSessionDetail((int) $id);
        } else {
            $data = $this->service->getPoDetail($id);
        }

        return $this->successResponse('OK', $data);
    }

    /**
     * @OA\Post(
     *     path="/receiving/qc-checks",
     *     tags={"Receiving & QC"},
     *     summary="Step 1 — Simpan hasil inspeksi QC semua produk dalam 1 PO",
     *     description="Upload hasil QC untuk semua produk dalam 1 PO sekaligus.\n\nMembuat receiving_session (firstOrCreate) dan batch per produk.\n`qty_ordered` disimpan di sini — Step 2 (submitQc) hanya butuh `qty_received` dan `qty_rejected`.\nIdempoten: produk yang sama dalam PO yang sama akan ditimpa.\n\nContent-type: `multipart/form-data`.\n\nCara kirim foto: `products[0][photos][]`, `products[1][photos][]`, dst.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"warehouse_id","supplier_id","po_number_accurate","is_outside_schedule","products"},
     *                 @OA\Property(property="warehouse_id",                            type="integer", example=1),
     *                 @OA\Property(property="supplier_id",                             type="integer", example=5),
     *                 @OA\Property(property="po_number_accurate",                      type="string",  example="PO-2024-001"),
     *                 @OA\Property(property="is_outside_schedule",                     type="integer", example=0,     description="0=terjadwal, 1=di luar jadwal"),
     *                 @OA\Property(property="qc_check_notes",                          type="string",  example="Kondisi barang baik secara keseluruhan.", nullable=true, description="Catatan umum QC untuk seluruh PO"),
     *                 @OA\Property(property="products[0][product_id]",                 type="integer", example=3),
     *                 @OA\Property(property="products[0][qty_ordered]",                type="integer", example=10000, description="Jumlah yang dipesan sesuai PO"),
     *                 @OA\Property(property="products[0][parameters][warna_cangkang]", type="integer", example=1,     description="1=lulus, 0=gagal"),
     *                 @OA\Property(property="products[0][parameters][gramasi]",        type="integer", example=1),
     *                 @OA\Property(property="products[0][notes]",                      type="string",  example="Oke", nullable=true),
     *                 @OA\Property(property="products[0][photos][]",                   type="array",   description="Foto QC produk pertama", @OA\Items(type="string", format="binary"))
     *             )
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Hasil QC berhasil disimpan, session dan batches terbentuk",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",                 type="integer", example=10),
     *                 @OA\Property(property="po_number_accurate", type="string",  example="PO-2024-001"),
     *                 @OA\Property(property="status",             type="string",  example="QC_ON_PROCESS"),
     *                 @OA\Property(property="batches",            type="array",   @OA\Items(type="object"))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=422, description="Validasi gagal",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated", @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function storeQcCheck(StoreQcCheckRequest $request)
    {
        $user = $request->attributes->get('jwt_user');

        // Foto per produk — FE kirim sebagai products[0][photos][], products[1][photos][], dst.
        $photosByIndex = [];
        $productFiles  = $request->file('products', []);
        foreach ($productFiles as $i => $productData) {
            $photosByIndex[$i] = isset($productData['photos']) ? $productData['photos'] : [];
        }

        $session = $this->service->storeQcCheck($request->validated(), $photosByIndex, $user);

        return $this->successResponse('Hasil QC berhasil disimpan.', $session, 201);
    }

    /**
     * @OA\Post(
     *     path="/receiving/sessions/submit-qc/{receiving_session_id}",
     *     tags={"Receiving & QC"},
     *     summary="Step 2 — Finalisasi QC: update qty aktual & set status session",
     *     description="Dipanggil setelah semua produk sudah di-QC via `POST /receiving/qc-checks`.\n\nHanya update `qty_received` dan `qty_rejected` — `qty_ordered` sudah tersimpan di Step 1.\n\nSemua produk harus sudah punya batch + qc_check (Step 1) — jika ada yang belum, request ditolak 422.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="receiving_session_id", in="path", required=true, @OA\Schema(type="integer", example=10)),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"products"},
     *             @OA\Property(property="products", type="array", @OA\Items(
     *                 type="object",
     *                 required={"product_id","qty_received","qty_rejected"},
     *                 @OA\Property(property="product_id",   type="integer", example=3),
     *                 @OA\Property(property="qty_received", type="integer", example=9500),
     *                 @OA\Property(property="qty_rejected", type="integer", example=200)
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="QC berhasil disubmit, qty batch diupdate",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",     type="integer", example=10),
     *                 @OA\Property(property="status", type="string",  example="APPROVED_QC"),
     *                 @OA\Property(property="batches", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",           type="integer", example=20),
     *                     @OA\Property(property="qty_ordered",  type="integer", example=10000),
     *                     @OA\Property(property="qty_received", type="integer", example=9500),
     *                     @OA\Property(property="qty_rejected", type="integer", example=200),
     *                     @OA\Property(property="product",      type="object"),
     *                     @OA\Property(property="qc_check",     type="object",
     *                         @OA\Property(property="is_passed",  type="boolean", example=true),
     *                         @OA\Property(property="parameters", type="object"),
     *                         @OA\Property(property="photos",     type="array", @OA\Items(type="object"))
     *                     )
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Session tidak ditemukan",           @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal / produk belum QC",  @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",                   @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function submitQc(SubmitQcRequest $request, int $id)
    {
        $user    = $request->attributes->get('jwt_user');
        $session = ReceivingSession::findOrFail($id);
        $result  = $this->service->submitQc($session, $request->validated(), $user);

        return $this->successResponse('QC berhasil disubmit.', $result, 201);
    }

    /**
     * @OA\Post(
     *     path="/receiving/sessions/{id}/override",
     *     tags={"Receiving & QC"},
     *     summary="Override blokir QC (khusus SC Manager)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=10)),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"override_reason"},
     *             @OA\Property(property="override_reason", type="string", minLength=10, maxLength=1000, example="Produk tetap diterima karena kebutuhan mendesak, disetujui kepala gudang.")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Override berhasil", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Sesi tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",        @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",       @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function override(OverrideQcRequest $request, int $id)
    {
        $user    = $request->attributes->get('jwt_user');
        $session = ReceivingSession::findOrFail($id);
        $result  = $this->service->overrideQcBlock($session, $request->input('override_reason'), $user);

        return $this->successResponse('QC block berhasil di-override.', $result);
    }

    /**
     * @OA\Post(
     *     path="/receiving/sessions/{id}/confirm",
     *     tags={"Receiving & QC"},
     *     summary="Konfirmasi penerimaan barang ke Finance",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=10)),
     *     @OA\Response(response=200, description="Sesi dikonfirmasi", @OA\JsonContent(allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")})),
     *     @OA\Response(response=404, description="Sesi tidak ditemukan", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Status tidak valid",   @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",      @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function confirm(ConfirmReceiptRequest $request, int $id)
    {
        $user    = $request->attributes->get('jwt_user');
        $session = ReceivingSession::findOrFail($id);
        $result  = $this->service->confirmSession($session, $user);

        return $this->successResponse('Sesi dikonfirmasi, menunggu approval Finance.', $result);
    }

    /**
     * @OA\Post(
     *     path="/receiving/sessions/{id}/putaway",
     *     tags={"Receiving & QC"},
     *     summary="Putaway — assign lokasi ke batch dan update stok pallet",
     *     description="Hanya bisa dilakukan jika status sesi = APPROVED (setelah Finance approve di Accurate).\n\nSetiap batch di-assign ke 1 lokasi (pallet). Beberapa batch boleh ke lokasi yang sama.\n\nJika semua batch dalam sesi sudah punya lokasi → status otomatis berubah ke PUTAWAY_DONE.",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=10)),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"batches"},
     *             @OA\Property(property="batches", type="array", @OA\Items(
     *                 type="object",
     *                 required={"batch_id","location_id"},
     *                 @OA\Property(property="batch_id",    type="integer", example=5),
     *                 @OA\Property(property="location_id", type="integer", example=12, description="ID lokasi/pallet tujuan")
     *             ))
     *         )
     *     ),
     *     @OA\Response(
     *         response=200,
     *         description="Putaway berhasil",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",     type="integer", example=10),
     *                 @OA\Property(property="status", type="string",  example="PUTAWAY_DONE"),
     *                 @OA\Property(property="batches", type="array", @OA\Items(
     *                     type="object",
     *                     @OA\Property(property="id",          type="integer"),
     *                     @OA\Property(property="location_id", type="integer"),
     *                     @OA\Property(property="location",    type="object",
     *                         @OA\Property(property="id",   type="integer"),
     *                         @OA\Property(property="code", type="string", example="ZA-P001"),
     *                         @OA\Property(property="zone", type="object")
     *                     )
     *                 ))
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Sesi tidak ditemukan",           @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal / kapasitas penuh", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",                 @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function putaway(PutawayRequest $request, int $id)
    {
        $user    = $request->attributes->get('jwt_user');
        $session = ReceivingSession::findOrFail($id);
        $result  = $this->service->putaway($session, $request->validated(), $user);

        return $this->successResponse('Putaway berhasil.', $result);
    }

    /**
     * @OA\Get(
     *     path="/receiving/sessions/{id}/print-label",
     *     tags={"Receiving & QC"},
     *     summary="Data label batch untuk cetak barcode",
     *     description="Mengembalikan data label untuk seluruh batch dalam sesi.\n\nFE me-render barcode dari nilai `code` di setiap item.\n\nHanya tersedia setelah QC disubmit (status minimal APPROVED_QC).",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer", example=10)),
     *     @OA\Response(
     *         response=200,
     *         description="OK",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="array", @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="batch_id",     type="integer", example=5),
     *                 @OA\Property(property="code",         type="string",  example="GMI-BTH-000005"),
     *                 @OA\Property(property="product_code", type="string",  example="NEG"),
     *                 @OA\Property(property="product_name", type="string",  example="TELUR NEGERI KUNING (BTR)"),
     *                 @OA\Property(property="qty_received", type="integer", example=9500),
     *                 @OA\Property(property="arrived_at",   type="string",  format="date", example="2026-06-17"),
     *                 @OA\Property(property="po_number",    type="string",  example="PO-2026-453")
     *             ))
     *         )
     *     ),
     *     @OA\Response(response=404, description="Sesi tidak ditemukan",            @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Status sesi belum memenuhi syarat", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",                  @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function printLabel(Request $request, int $id)
    {
        $session = ReceivingSession::findOrFail($id);
        $labels  = $this->service->printLabel($session);

        return $this->successResponse('Data label berhasil diambil.', $labels);
    }

    /**
     * @OA\Post(
     *     path="/receiving/locations/open",
     *     tags={"Receiving & QC"},
     *     summary="Buka slot pallet baru di suatu zona",
     *     description="Membuat lokasi (pallet slot) baru secara dinamis.\n\n`location.code` di-generate otomatis: `{zone.code}-P{sequence}` (misal `ZA-P003`).\n\nFE me-render barcode dari `code` yang dikembalikan dan menempelkannya ke pallet fisik.",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"zone_id","capacity_unit"},
     *             @OA\Property(property="zone_id",       type="integer", example=3,    description="ID zona tempat pallet dibuka"),
     *             @OA\Property(property="capacity_unit", type="integer", example=1000, description="Kapasitas maksimal pallet (satuan butir/unit)")
     *         )
     *     ),
     *     @OA\Response(
     *         response=201,
     *         description="Lokasi baru berhasil dibuka",
     *         @OA\JsonContent(
     *             allOf={@OA\Schema(ref="#/components/schemas/SuccessResponse")},
     *             @OA\Property(property="data", type="object",
     *                 @OA\Property(property="id",            type="integer", example=42),
     *                 @OA\Property(property="zone_id",       type="integer", example=3),
     *                 @OA\Property(property="code",          type="string",  example="ZA-P003"),
     *                 @OA\Property(property="capacity_unit", type="integer", example=1000),
     *                 @OA\Property(property="current_stock", type="integer", example=0),
     *                 @OA\Property(property="is_active",     type="integer", example=1)
     *             )
     *         )
     *     ),
     *     @OA\Response(response=404, description="Zona tidak ditemukan atau tidak aktif", @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=422, description="Validasi gagal",                        @OA\JsonContent(ref="#/components/schemas/ErrorResponse")),
     *     @OA\Response(response=401, description="Unauthenticated",                       @OA\JsonContent(ref="#/components/schemas/ErrorResponse"))
     * )
     */
    public function openLocation(OpenLocationRequest $request)
    {
        $location = $this->service->openLocation($request->validated());

        return $this->successResponse('Lokasi baru berhasil dibuka.', $location, 201);
    }
}
