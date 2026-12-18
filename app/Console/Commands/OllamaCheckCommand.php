<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Diagnóstico de la conexión con Ollama (búsqueda en lenguaje natural y comparador).
 * Nunca muestra la API key: sólo si está cargada.
 */
class OllamaCheckCommand extends Command
{
    protected $signature = 'buprop:ollama-check {--model= : Probar con otro modelo sin tocar el .env}';

    protected $description = 'Verifica que la API de Ollama responda con la configuración actual';

    public function handle(): int
    {
        $config = config('services.ollama');
        $model = $this->option('model') ?: $config['model'];

        $this->line('URL:     '.$config['url']);
        $this->line('Modelo:  '.$model);
        $this->line('API key: '.(empty($config['key']) ? 'NO cargada' : 'cargada ('.strlen((string) $config['key']).' caracteres)'));
        $this->line('Timeout: '.($config['timeout'] ?? 25).' s');
        $this->newLine();

        if (empty($config['key'])) {
            $this->error('Sin OLLAMA_API_KEY la app usa siempre las reglas. Revisá el .env y corré php artisan config:clear.');

            return self::FAILURE;
        }

        $tagsUrl = Str::beforeLast($config['url'], '/').'/tags';
        try {
            $tags = Http::timeout(15)->withToken($config['key'])->acceptJson()->get($tagsUrl);
            if ($tags->successful()) {
                $names = collect($tags->json('models', []))->pluck('name')->filter()->values();
                $this->info("Modelos disponibles ({$names->count()}): ".$names->implode(', '));
                if ($names->isNotEmpty() && ! $names->contains($model)) {
                    $this->warn("El modelo \"{$model}\" no figura en la lista. Probá con uno de los de arriba usando --model=.");
                }
            } else {
                $this->warn("No se pudo listar modelos ({$tagsUrl}): HTTP {$tags->status()}");
            }
        } catch (Throwable $e) {
            $this->warn('No se pudo listar modelos: '.$e->getMessage());
        }

        $this->newLine();
        $this->line('Probando una generación corta...');
        $started = microtime(true);

        try {
            $response = Http::timeout($config['timeout'] ?? 25)
                ->withToken($config['key'])
                ->acceptJson()
                ->post($config['url'], [
                    'model'  => $model,
                    'prompt' => 'Respondé sólo con la palabra: ok',
                    'stream' => false,
                ]);
        } catch (Throwable $e) {
            $this->error('Falló la conexión: '.$e->getMessage());

            return self::FAILURE;
        }

        $seconds = round(microtime(true) - $started, 1);

        if (! $response->successful()) {
            $this->error("HTTP {$response->status()} en {$seconds} s: ".Str::limit($response->body(), 400));

            return self::FAILURE;
        }

        $this->info("OK en {$seconds} s. Respuesta del modelo: ".Str::limit(trim((string) $response->json('response')), 200));

        return self::SUCCESS;
    }
}
