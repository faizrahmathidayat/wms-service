<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class VerifyAccurateWebhookIp
{
    public function handle(Request $request, Closure $next)
    {
        $allowed = array_filter(
            array_map('trim', explode(',', config('webhook.accurate_allowed_ips', '')))
        );

        if (empty($allowed)) {
            // Tidak dikonfigurasi — izinkan semua IP, tapi log warning agar tidak luput di production
            Log::warning('VerifyAccurateWebhookIp: WMS_WEBHOOK_ACCURATE_ALLOWED_IPS belum dikonfigurasi, semua IP diizinkan');
            return $next($request);
        }

        if (!in_array($request->ip(), $allowed, true)) {
            Log::warning('VerifyAccurateWebhookIp: request ditolak', [
                'ip'      => $request->ip(),
                'allowed' => $allowed,
            ]);
            return response()->json(['error' => 'Forbidden'], 403);
        }

        return $next($request);
    }
}
