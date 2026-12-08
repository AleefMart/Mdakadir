<?php

namespace AleefShop\PlatformCore\Http\Middleware;

use Closure;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class IdempotencyKey
{
    public function handle(Request $request, Closure $next): Response
    {
        if (in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)) {
            return $next($request);
        }

        $key = trim((string) $request->header('Idempotency-Key'));
        if ($key === '' || strlen($key) > 160) {
            abort(400, 'A valid Idempotency-Key header is required.');
        }

        $actor = $request->user();
        if (! $actor) abort(401);

        $operation = $request->route()?->getName() ?: ($request->method().' '.$request->path());
        $keyHash = hash('sha256', get_class($actor).'|'.$actor->getAuthIdentifier().'|'.$operation.'|'.$key);
        $requestHash = hash('sha256', $request->method().'|'.$request->fullUrl().'|'.$request->getContent());
        $table = config('platform-core.tables.idempotency_keys');

        try {
            DB::table($table)->insert([
                'key_hash' => $keyHash,
                'actor_type' => get_class($actor),
                'actor_id' => (string) $actor->getAuthIdentifier(),
                'operation' => $operation,
                'request_hash' => $requestHash,
                'status' => 'processing',
                'expires_at' => now()->addHours(24),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $exception) {
            $existing = DB::table($table)->where('key_hash', $keyHash)->first();
            if (! $existing) throw $exception;

            if (! hash_equals((string) $existing->request_hash, $requestHash)) {
                abort(409, 'Idempotency key was reused with a different request.');
            }

            if ($existing->status === 'completed') {
                return response(
                    $existing->response_body ?? '',
                    (int) ($existing->response_status ?? 200),
                    ['Content-Type' => 'application/json']
                );
            }

            abort(409, 'An identical request is already processing or needs support review.');
        }

        try {
            $response = $next($request);
        } catch (\Throwable $exception) {
            DB::table($table)->where('key_hash', $keyHash)->update([
                'status' => 'failed',
                'updated_at' => now(),
            ]);
            throw $exception;
        }

        DB::table($table)->where('key_hash', $keyHash)->update([
            'status' => $response->isServerError() ? 'failed' : 'completed',
            'response_status' => $response->getStatusCode(),
            'response_body' => $response->getContent(),
            'completed_at' => $response->isServerError() ? null : now(),
            'updated_at' => now(),
        ]);

        return $response;
    }
}
