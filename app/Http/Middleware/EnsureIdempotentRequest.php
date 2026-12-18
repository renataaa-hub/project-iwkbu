<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency untuk request yang mengubah data (POST/PUT/PATCH/DELETE).
 *
 * Setiap form membawa kunci unik (_idempotency_key, ditambahkan otomatis oleh JS di layout)
 * atau header X-Idempotency-Key. Request kedua dengan kunci yang sama tidak diproses ulang:
 * jika request pertama masih berjalan, request kedua menunggu lalu memutar ulang hasilnya;
 * jika sudah selesai, hasilnya langsung diputar ulang. Klik ganda tidak menggandakan data.
 */
class EnsureIdempotentRequest
{
    private const PROCESSING_TTL = 120;   // detik, batas request pertama dianggap masih berjalan
    private const RESULT_TTL = 600;       // detik, hasil disimpan untuk diputar ulang
    private const WAIT_SECONDS = 15;      // lama request duplikat menunggu request pertama
    private const MAX_REPLAY_BYTES = 65536;

    public function handle(Request $request, Closure $next): Response
    {
        $key = $this->key($request);

        if ($key === null) {
            return $next($request);
        }

        $cacheKey = 'idempotency:' . $request->user()->getAuthIdentifier() . ':' . $key;

        if (! Cache::add($cacheKey, ['state' => 'processing'], self::PROCESSING_TTL)) {
            return $this->duplicate($request, $cacheKey);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            Cache::forget($cacheKey);
            throw $e;
        }

        // Gagal validasi / CSRF / error server: boleh dikirim ulang dengan kunci yang sama
        if ($response->getStatusCode() >= 400 || $request->session()->has('errors')) {
            Cache::forget($cacheKey);

            return $response;
        }

        Cache::put($cacheKey, $this->snapshot($request, $response), self::RESULT_TTL);

        return $response;
    }

    private function key(Request $request): ?string
    {
        if ($request->isMethodSafe() || ! $request->user()) {
            return null;
        }

        $key = $request->header('X-Idempotency-Key') ?? $request->input('_idempotency_key');

        return is_string($key) && preg_match('/^[A-Za-z0-9-]{16,64}$/', $key) ? $key : null;
    }

    private function snapshot(Request $request, Response $response): array
    {
        if ($response instanceof RedirectResponse) {
            return ['state' => 'done', 'type' => 'redirect', 'url' => $response->getTargetUrl()];
        }

        $content = (string) $response->getContent();

        if ($response instanceof JsonResponse && strlen($content) <= self::MAX_REPLAY_BYTES) {
            return ['state' => 'done', 'type' => 'json', 'status' => $response->getStatusCode(), 'content' => $content];
        }

        return ['state' => 'done', 'type' => 'other'];
    }

    private function duplicate(Request $request, string $cacheKey): Response
    {
        $deadline = microtime(true) + self::WAIT_SECONDS;
        $entry = Cache::get($cacheKey);

        while (($entry['state'] ?? null) === 'processing' && microtime(true) < $deadline) {
            usleep(250_000);
            $entry = Cache::get($cacheKey);
        }

        // Pesan sukses dari request pertama tetap tampil setelah diputar ulang
        $request->session()->reflash();

        if (($entry['state'] ?? null) !== 'done') {
            $message = 'Permintaan yang sama masih diproses. Mohon tunggu, jangan klik berulang kali.';

            return $request->expectsJson()
                ? response()->json(['message' => $message], 409)
                : redirect()->back()->with('warning', $message);
        }

        return match ($entry['type']) {
            'redirect' => redirect()->to($entry['url']),
            'json' => response($entry['content'], $entry['status'])->header('Content-Type', 'application/json'),
            default => $request->expectsJson()
                ? response()->json(['message' => 'Permintaan ini sudah diproses.'], 200)
                : redirect()->back()->with('info', 'Permintaan ini sudah diproses sebelumnya.'),
        };
    }
}
