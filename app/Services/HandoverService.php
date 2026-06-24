<?php

namespace App\Services;

use App\Actions\RecordHandoverBsAction;
use App\Models\HandoverDetail;
use App\Models\HandoverHeader;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HandoverService
{
    private $fifo;
    private $photo;

    public function __construct(FifoValidationService $fifo, PhotoService $photo)
    {
        $this->fifo  = $fifo;
        $this->photo = $photo;
    }

    public function list(array $filters, int $warehouseId): array
    {
        $type    = $filters['type'] ?? null;
        $status  = $filters['status'] ?? null;
        $perPage = $filters['per_page'] ?? 15;

        $base = HandoverHeader::where('warehouse_id', $warehouseId);

        $counts = [
            'out'        => (clone $base)->whereIn('status', ['SENT', 'CONFIRMED', 'DISPUTED'])->count(),
            'request_in' => (clone $base)->where('status', 'SENT')->whereNull('confirmed_by')->count(),
            'in'         => (clone $base)->whereIn('status', ['CONFIRMED'])->whereNotNull('confirmed_by')->count(),
        ];

        $query = (clone $base)
            ->with(['fromZone', 'toZone', 'sender', 'confirmer', 'details.batch.product'])
            ->orderBy('sent_at', 'desc');

        if ($type === 'out') {
            $query->whereIn('status', ['SENT', 'CONFIRMED', 'DISPUTED']);
        } elseif ($type === 'request_in') {
            $query->where('status', 'SENT')->whereNull('confirmed_by');
        } elseif ($type === 'in') {
            $query->whereIn('status', ['CONFIRMED'])->whereNotNull('confirmed_by');
        }

        if ($status) {
            $query->where('status', $status);
        }

        return [
            'counts' => $counts,
            'items'  => $type ? $query->simplePaginate($perPage) : [],
        ];
    }

    public function show(int $id): HandoverHeader
    {
        return HandoverHeader::with([
            'fromZone',
            'toZone',
            'warehouse',
            'sender',
            'confirmer',
            'details.batch.product',
        ])->findOrFail($id);
    }

    public function create(array $data, array $photos, array $user): HandoverHeader
    {
        $this->fifo->validate($data['batch_id'], $data['from_zone_id']);

        return DB::transaction(function () use ($data, $photos, $user) {
            $header = HandoverHeader::create([
                'warehouse_id' => $data['warehouse_id'],
                'from_zone_id' => $data['from_zone_id'],
                'to_zone_id'   => $data['to_zone_id'],
                'status'       => 'SENT',
                'sent_by'      => $user['id'],
                'sent_at'      => now(),
                'notes'        => $data['notes'] ?? null,
                'created_by'   => $user['id'],
            ]);

            foreach ($photos as $file) {
                $this->photo->upload(HandoverHeader::class, $header->id, $file, $user['id'], 'sender');
            }

            DB::table('handover_details')->insert([
                'handover_header_id' => $header->id,
                'batch_id'           => $data['batch_id'],
                'qty_sent'           => $data['qty_sent'],
                'qty_bolong'         => $data['qty_bolong'] ?? 0,
                'qty_retak_halus'    => $data['qty_retak_halus'] ?? 0,
                'qty_retak_parah'    => $data['qty_retak_parah'] ?? 0,
                'qty_abnormal'       => $data['qty_abnormal'] ?? 0,
                'created_at'         => now(),
                'updated_at'         => now(),
            ]);

            return $header->load(['details.batch.product', 'fromZone', 'toZone', 'senderPhotos']);
        });
    }

    public function confirm(array $data, array $photos, int $id, array $user): HandoverHeader
    {
        $header = HandoverHeader::with('details')->findOrFail($id);

        if ($header->status !== 'SENT') {
            throw ValidationException::withMessages([
                'status' => ['Handover hanya bisa dikonfirmasi dari status SENT. Status saat ini: ' . $header->status],
            ]);
        }

        DB::transaction(function () use ($data, $photos, $id, $header, $user) {
            $detail   = $header->details->first();
            $variance = $detail->qty_sent - $data['qty_received'];

            $detail->update([
                'qty_received'    => $data['qty_received'],
                'qty_variance'    => $variance,
                'qty_bolong'      => $data['qty_bolong'] ?? $detail->qty_bolong,
                'qty_retak_halus' => $data['qty_retak_halus'] ?? $detail->qty_retak_halus,
                'qty_retak_parah' => $data['qty_retak_parah'] ?? $detail->qty_retak_parah,
                'qty_abnormal'    => $data['qty_abnormal'] ?? $detail->qty_abnormal,
            ]);

            foreach ($photos as $file) {
                $this->photo->upload(HandoverHeader::class, $header->id, $file, $user['id'], 'receiver');
            }

            $header->update([
                'status'         => 'CONFIRMED',
                'confirmed_by'   => $user['id'],
                'confirmed_at'   => now(),
                'receiver_notes' => $data['receiver_notes'] ?? null,
                'updated_by'     => $user['id'],
            ]);

            $action = new RecordHandoverBsAction();
            $action->execute($id);
        });

        return $header->fresh(['details.batch.product', 'fromZone', 'toZone', 'confirmer', 'senderPhotos', 'receiverPhotos']);
    }

    public function dispute(array $data, int $id, array $user): HandoverHeader
    {
        $header = HandoverHeader::findOrFail($id);

        if ($header->status !== 'SENT') {
            throw ValidationException::withMessages([
                'status' => ['Handover hanya bisa didisputasi dari status SENT. Status saat ini: ' . $header->status],
            ]);
        }

        $header->update([
            'status'         => 'DISPUTED',
            'confirmed_by'   => $user['id'],
            'confirmed_at'   => now(),
            'receiver_notes' => $data['notes'],
            'updated_by'     => $user['id'],
        ]);

        return $header->fresh(['details.batch.product', 'fromZone', 'toZone']);
    }
}
