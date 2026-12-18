<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Support\Ollama;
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
        $this->line('Destino: '.(Ollama::isCloud((string) $config['url']) ? 'Ollama Cloud' : 'Ollama propio (local)'));
        $this->line('API key: '.(empty($config['key']) ? 'NO cargada' : 'cargada ('.strlen((string) $config['key']).' caracteres)'));
        $this->line('Timeout: '.($config['timeout'] ?? 25).' s');
        $this->newLine();

        if (! Ollama::isConfigured($config)) {
            $this->error('Ollama Cloud necesita OLLAMA_API_KEY: sin ella la app usa siempre las reglas. Revisá el .env y corré php artisan config:clear.');

            return self::FAILURE;
        }

        $tagsUrl = Str::beforeLast($config['url'], '/').'/tags';
        try {
            $tags = Ollama::request($config, 15)->get($tagsUrl);
            if ($tags->successful()) {
                $names = collect($tags->json('models', []))->pluck('name')->filter()->values();
                $this->info("Modelos disponibles ({$names->count()}): ".$names->implode(', '));
                $base = fn (string $name): string => str_ends_with($name, ':latest') ? substr($name, 0, -7) : $name;
                if ($names->isNotEmpty() && ! $names->map($base)->contains($base($model))) {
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
            $response = Ollama::request($config)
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
