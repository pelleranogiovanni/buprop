<?php

namespace App\Support;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/**
 * Cliente HTTP de Ollama, sea Ollama Cloud (ollama.com, con API key) o un
 * Ollama local (por ejemplo http://localhost:11434/api/generate, sin key).
 */
class Ollama
{
    /** Segundos que se reservan para terminar el request después de la IA. */
    private const SAFETY_MARGIN = 5;

    /**
     * Hay IA configurada si hay API key, o si la URL apunta a un Ollama propio.
     *
     * @param  array<string, mixed>  $config
     */
    public static function isConfigured(array $config): bool
    {
        $url = (string) ($config['url'] ?? '');

        if ($url === '') {
            return false;
        }

        return ! empty($config['key']) || ! self::isCloud($url);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    public static function request(array $config, ?int $timeout = null): PendingRequest
    {
        $seconds = max(1, $timeout ?? (int) ($config['timeout'] ?? 25));

        // Un modelo local puede tardar más que el límite de PHP (30 s): se le da
        // al request el tiempo de OLLAMA_TIMEOUT. Si PHP no deja extenderlo,
        // la llamada se acota a lo que queda, para poder caer al respaldo.
        if (! self::extendTimeLimit($seconds + self::SAFETY_MARGIN)) {
            $seconds = self::safeTimeout($seconds);
        }

        $request = Http::connectTimeout(min(5, $seconds))->timeout($seconds)->acceptJson();

        return empty($config['key']) ? $request : $request->withToken($config['key']);
    }

    private static function extendTimeLimit(int $seconds): bool
    {
        $limit = (int) ini_get('max_execution_time');

        if ($limit <= 0) {
            return true;
        }

        return function_exists('set_time_limit') && @set_time_limit($seconds);
    }

    /**
     * El timeout de la llamada nunca puede superar lo que le queda al request
     * según max_execution_time de PHP (30 s por defecto en php artisan serve):
     * si lo supera, PHP corta con un error fatal y no se puede caer a reglas.
     * Se deja un margen para terminar de armar la respuesta.
     */
    public static function safeTimeout(int $configured, ?int $phpLimit = null, ?float $elapsed = null): int
    {
        $configured = max(1, $configured);
        $phpLimit ??= (int) ini_get('max_execution_time');

        if ($phpLimit <= 0) {
            return $configured;
        }

        $elapsed ??= defined('LARAVEL_START') ? microtime(true) - LARAVEL_START : 0.0;
        $remaining = (int) floor($phpLimit - $elapsed - self::SAFETY_MARGIN);

        return max(1, min($configured, $remaining));
    }

    public static function isCloud(string $url): bool
    {
        return str_contains((string) parse_url($url, PHP_URL_HOST), 'ollama.com');
    }

    /**
     * Decodifica el JSON que devuelve la IA. Ollama Cloud puede no respetar
     * "format" y envolverlo en un bloque markdown (```json ... ```) o agregarle
     * texto alrededor: se toma lo que va de la primera { a la última }.
     *
     * @return array<string, mixed>|null
     */
    public static function decodeJson(mixed $raw): ?array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (! is_string($raw)) {
            return null;
        }

        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }

        $start = strpos($raw, '{');
        $end = strrpos($raw, '}');
        if ($start === false || $end === false || $end < $start) {
            return null;
        }

        $decoded = json_decode(substr($raw, $start, $end - $start + 1), true);

        return is_array($decoded) ? $decoded : null;
    }
}
