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
        $request = Http::timeout($timeout ?? (int) ($config['timeout'] ?? 25))->acceptJson();

        return empty($config['key']) ? $request : $request->withToken($config['key']);
    }

    public static function isCloud(string $url): bool
    {
        return str_contains((string) parse_url($url, PHP_URL_HOST), 'ollama.com');
    }
}
