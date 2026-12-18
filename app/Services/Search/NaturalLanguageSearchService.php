<?php

namespace App\Services\Search;

use App\Models\Neighborhood;
use App\Support\SearchCatalog;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Búsqueda en lenguaje natural (HU-008).
 *
 * Laravel envía la frase a Ollama para obtener criterios estructurados; la capa de
 * aplicación los valida (SearchFilters) antes de consultar la base, así el modelo
 * nunca interactúa con ella (TFG, arquitectura, pág. 28). Si Ollama no está
 * configurado, falla o no detecta nada, se usan las reglas de RuleBasedQueryParser.
 */
class NaturalLanguageSearchService
{
    private const CACHE_MINUTES = 60;

    public function __construct(
        private readonly RuleBasedQueryParser $rules,
    ) {}

    /**
     * @return array{criteria: array<string, mixed>, source: string, understood: bool}
     */
    public function interpret(string $query): array
    {
        $query = trim(Str::limit($query, 300, ''));

        if ($query === '') {
            return ['criteria' => [], 'source' => 'rules', 'understood' => false];
        }

        return Cache::remember(
            'nl-search:'.md5(Str::lower($query)),
            now()->addMinutes(self::CACHE_MINUTES),
            fn () => $this->interpretUncached($query)
        );
    }

    /**
     * @return array{criteria: array<string, mixed>, source: string, understood: bool}
     */
    private function interpretUncached(string $query): array
    {
        $ai = $this->askModel($query);
        if ($ai !== null) {
            $criteria = SearchFilters::normalize($ai);
            if ($criteria !== []) {
                Log::info('Natural language search interpreted with Ollama', ['query' => $query, 'criteria' => $criteria]);

                return ['criteria' => $criteria, 'source' => 'ai', 'understood' => true];
            }
        }

        $criteria = SearchFilters::normalize($this->rules->parse($query));
        Log::info('Natural language search interpreted with rules', ['query' => $query, 'criteria' => $criteria]);

        return ['criteria' => $criteria, 'source' => 'rules', 'understood' => $criteria !== []];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function askModel(string $query): ?array
    {
        $config = config('services.ollama');

        if (empty($config['key'])) {
            return null;
        }

        $neighborhoods = Neighborhood::query()->orderBy('name')->pluck('name', 'neighborhood_id');

        try {
            $response = Http::timeout($config['timeout'] ?? 25)
                ->withToken($config['key'])
                ->acceptJson()
                ->post($config['url'], [
                    'model'   => $config['model'],
                    'system'  => $this->systemPrompt($neighborhoods->values()->all()),
                    'prompt'  => $query,
                    'stream'  => false,
                    'format'  => $this->schema(),
                    'options' => ['temperature' => 0],
                ]);

            if (! $response->successful()) {
                Log::warning('Ollama natural language search failed: HTTP '.$response->status().' '.Str::limit($response->body(), 300));

                return null;
            }

            $raw = $response->json('response');
            $decoded = is_array($raw) ? $raw : json_decode((string) $raw, true);

            if (! is_array($decoded)) {
                Log::warning('Ollama natural language search returned an invalid answer: '.Str::limit((string) json_encode($raw), 300));

                return null;
            }

            // El modelo devuelve el nombre del barrio; se traduce al id conocido.
            $name = Str::lower(Str::ascii(trim((string) ($decoded['neighborhood'] ?? ''))));
            unset($decoded['neighborhood']);
            if ($name !== '') {
                $decoded['neighborhood_id'] = $neighborhoods
                    ->filter(fn (string $n) => Str::lower(Str::ascii($n)) === $name)
                    ->keys()
                    ->first();
            }

            return $decoded;
        } catch (Throwable $e) {
            Log::warning('Ollama natural language search failed: '.$e->getMessage());

            return null;
        }
    }

    /**
     * @param  array<int, string>  $neighborhoods
     */
    private function systemPrompt(array $neighborhoods): string
    {
        $features = implode(', ', array_keys(SearchCatalog::FEATURES));
        $list = implode(', ', $neighborhoods);

        return <<<PROMPT
Sos un intérprete de búsquedas inmobiliarias de Villa Ángela (Chaco, Argentina).
Convertí la frase del usuario en criterios JSON. Incluí sólo lo que la frase dice; no inventes datos.
- operation_type: "rent" (alquiler) o "sale" (venta).
- property_type: "house" (casa), "apartment" (departamento) o "commercial" (local u oficina).
- neighborhood: uno de estos barrios, escrito igual: {$list}. "El centro" es "Centro".
- min_price / max_price: números en pesos, sin puntos ("200 mil" = 200000).
- rooms, bedrooms, bathrooms: cantidades mínimas.
- min_m2: superficie mínima en metros cuadrados.
- features: lista con valores de [{$features}] ("family" = acepta niños o grupo familiar).
Si la frase no describe una búsqueda de propiedades, devolvé un objeto vacío.
PROMPT;
    }

    /**
     * Esquema de salida estructurada de Ollama (format).
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'operation_type' => ['type' => 'string', 'enum' => array_keys(SearchCatalog::OPERATIONS)],
                'property_type'  => ['type' => 'string', 'enum' => array_keys(SearchCatalog::PROPERTY_TYPES)],
                'neighborhood'   => ['type' => 'string'],
                'min_price'      => ['type' => 'number'],
                'max_price'      => ['type' => 'number'],
                'rooms'          => ['type' => 'integer'],
                'bedrooms'       => ['type' => 'integer'],
                'bathrooms'      => ['type' => 'integer'],
                'min_m2'         => ['type' => 'number'],
                'features'       => ['type' => 'array', 'items' => ['type' => 'string', 'enum' => array_keys(SearchCatalog::FEATURES)]],
            ],
        ];
    }
}
