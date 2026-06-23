<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessAccurateWebhookJob;
use App\Jobs\ProcessOmsWebhookJob;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    /**
     * @OA\Post(
     *     path="/webhooks/oms",
     *     tags={"Webhooks"},
     *     summary="Terima event dari OMS (Order Management System)",
     *     description="Endpoint ini **tidak memerlukan JWT**. Diamankan dengan HMAC-SHA256 di header `X-Webhook-Signature` (format: `sha256=<hash>`). Payload diterima secara async via Laravel Queue.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="object",
     *             @OA\Property(property="event_id",   type="string", example="uuid-abc-123"),
     *             @OA\Property(property="event_type", type="string", example="order.created"),
     *             @OA\Property(property="data",       type="object")
     *         )
     *     ),
     *     @OA\Parameter(
     *         name="X-Webhook-Signature",
     *         in="header",
     *         required=true,
     *         description="HMAC-SHA256 dari body request. Format: `sha256=<hex>`",
     *         @OA\Schema(type="string", example="sha256=abc123...")
     *     ),
     *     @OA\Response(response=202, description="Accepted — event diantrekan"),
     *     @OA\Response(response=401, description="Signature tidak valid")
     * )
     */
    public function oms(Request $request)
    {
        $this->validateHmac($request, config('webhook.oms_secret'));

        $payload = $request->all();

        if (!$this->logQueued($payload, 'inbound')) {
            return response()->json(['status' => 'accepted'], 202);
        }

        ProcessOmsWebhookJob::dispatch($payload)->onQueue('webhooks');

        return response()->json(['status' => 'accepted'], 202);
    }

    /**
     * @OA\Post(
     *     path="/webhooks/accurate",
     *     tags={"Webhooks"},
     *     summary="Terima event dari Accurate (ERP)",
     *     description="Endpoint ini **tidak memerlukan JWT**. Diamankan dengan IP whitelist (Accurate tidak support HMAC). Payload berupa array of events, diproses secara async.",
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             type="array",
     *             @OA\Items(
     *                 type="object",
     *                 @OA\Property(property="uuid", type="string", example="uuid-xyz-456"),
     *                 @OA\Property(property="type", type="string", example="PURCHASE_ORDER"),
     *                 @OA\Property(property="data", type="object")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=202, description="Accepted — semua event diantrekan"),
     *     @OA\Response(response=403, description="IP tidak diizinkan")
     * )
     */
    public function accurate(Request $request)
    {
        // Autentikasi via IP whitelist — ditangani middleware VerifyAccurateWebhookIp
        // Accurate tidak support HMAC signing pada outgoing webhook

        // Accurate mengirim array of events dalam satu request
        $events = $request->all();

        foreach ($events as $event) {
            $queued = $this->logQueued([
                'event_id'   => $event['uuid'] ?? null,
                'event_type' => 'accurate.' . strtolower($event['type'] ?? 'unknown'),
                'raw'        => $event,
            ], 'inbound');

            if (!$queued) {
                continue;
            }

            ProcessAccurateWebhookJob::dispatch($event)->onQueue('webhooks');
        }

        return response()->json(['status' => 'accepted'], 202);
    }

    private function validateHmac(Request $request, ?string $secret): void
    {
        if (empty($secret)) {
            abort(response()->json(['error' => 'Webhook secret not configured'], 500));
        }

        $signature = $request->header('X-Webhook-Signature', '');
        $expected  = 'sha256=' . hash_hmac('sha256', $request->getContent(), $secret);

        if (!hash_equals($expected, $signature)) {
            abort(response()->json(['error' => 'Invalid signature'], 401));
        }
    }

    /**
     * Insert log entry atomically via INSERT IGNORE.
     * Returns true if this is a new (not-yet-queued) event, false if duplicate.
     * Race-condition-safe: DB unique constraint on event_id prevents double-dispatch
     * even when two webhook deliveries arrive simultaneously.
     */
    private function logQueued(array $payload, string $direction): bool
    {
        $inserted = DB::table('queue_job_logs')->insertOrIgnore([
            'event_id'    => $payload['event_id'] ?? Str::uuid()->toString(),
            'event_type'  => $payload['event_type'] ?? 'unknown',
            'direction'   => $direction,
            'payload'     => json_encode($payload),
            'status'      => 'QUEUED',
            'retry_count' => 0,
            'created_at'  => now(),
            'updated_at'  => now(),
        ]);

        return $inserted > 0;
    }
}
