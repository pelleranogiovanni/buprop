<?php

namespace App\Services\Search;

use App\Models\Neighborhood;
use App\Support\Ollama;
use App\Support\SearchCatalog;
use Illuminate\Support\Facades\Cache;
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
        $ruled = SearchFilters::normalize($this->rules->parse($query));

        $ai = $this->askModel($query);
        if ($ai !== null) {
            $proposed = SearchFilters::normalize($ai);
            $criteria = $this->withRules($this->keepSupported($proposed, $query), $ruled);
            if ($criteria !== []) {
                $dropped = array_diff_key($proposed, $criteria);
                Log::info('Natural language search interpreted with Ollama', ['query' => $query, 'criteria' => $criteria]
                    + ($dropped !== [] ? ['discarded' => $dropped] : []));

                return ['criteria' => $criteria, 'source' => 'ai', 'understood' => true];
            }
        }

        $criteria = $ruled;
        Log::info('Natural language search interpreted with rules', ['query' => $query, 'criteria' => $criteria]);

        return ['criteria' => $criteria, 'source' => 'rules', 'understood' => $criteria !== []];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function askModel(string $query): ?array
    {
        $config = config('services.ollama');

        if (! Ollama::isConfigured($config)) {
            return null;
        }

        $neighborhoods = Neighborhood::query()->orderBy('name')->pluck('name', 'neighborhood_id');

        try {
            $response = Ollama::request($config)
                ->post($config['url'], [
                    'model'   => $config['model'],
                    'system'  => $this->systemPrompt($neighborhoods->values()->all()),
                    'prompt'  => $query,
                    'stream'  => false,
                    'format'  => $this->schema(),
                    'options' => ['temperature' => 0],
                    'keep_alive' => '30m',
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
     * Lo que las reglas detectan con seguridad ("depto" = departamento,
     * "2 dormitorios", "hasta 200 mil") tiene prioridad sobre la IA; la IA
     * suma lo que las reglas no reconocen. Las comodidades se unen.
     *
     * @param  array<string, mixed>  $ai
     * @param  array<string, mixed>  $ruled
     * @return array<string, mixed>
     */
    private function withRules(array $ai, array $ruled): array
    {
        $features = array_values(array_unique(array_merge($ai['features'] ?? [], $ruled['features'] ?? [])));
        $criteria = array_merge($ai, $ruled);
        unset($criteria['features']);

        return $features === [] ? $criteria : $criteria + ['features' => $features];
    }

    /**
     * Palabras de la frase que respaldan cada criterio. Un modelo chico puede
     * completar datos que el usuario no pidió (barrio, baños, "amoblado"):
     * sólo se conserva lo que tiene respaldo en la frase.
     */
    private const EVIDENCE = [
        'operation_type' => '/alquil|renta|mensual|por mes|venta|vend|compr/',
        'property_type' => '/casa|depto|dpto|departamento|monoambiente|duplex|local|oficina|comercial/',
        'rooms' => '/ambiente/',
        'bedrooms' => '/dormitorio|habitaci|cuarto|pieza|dorm\\b/',
        'bathrooms' => '/bano/',
        'min_m2' => '/m2|m²|metro/',
        'min_price' => '/desde|minimo|mas de|a partir de|mayor a/',
        'max_price' => '/\\d|mil|millon/',
        'available_from' => '/disponible|desde el|a partir del|enero|febrero|marzo|abril|mayo|junio|julio|agosto|septiembre|setiembre|octubre|noviembre|diciembre/',
    ];

    private const FEATURE_EVIDENCE = [
        'patio' => '/patio|jardin/',
        'garage' => '/garaj|cochera|auto/',
        'pets' => '/mascota|perro|gato/',
        'family' => '/famil|chico|nino|hijo/',
        'pool' => '/pileta|piscina/',
        'air_conditioning' => '/aire/',
        'furnished' => '/amoblad|amueblad|muebles/',
    ];

    /**
     * @param  array<string, mixed>  $criteria
     * @return array<string, mixed>
     */
    private function keepSupported(array $criteria, string $query): array
    {
        $text = Str::lower(Str::ascii($query));

        foreach (self::EVIDENCE as $key => $pattern) {
            if (array_key_exists($key, $criteria) && ! preg_match($pattern, $text)) {
                unset($criteria[$key]);
            }
        }

        if (isset($criteria['neighborhood_id'])) {
            $name = Str::lower(Str::ascii((string) Neighborhood::query()
                ->whereKey($criteria['neighborhood_id'])
                ->value('name')));
            $short = (string) preg_replace('/^(barrio|b\\.)\\s+/', '', $name);
            if ($short === '' || ! str_contains($text, $short)) {
                unset($criteria['neighborhood_id']);
            }
        }

        if (isset($criteria['features'])) {
            $criteria['features'] = array_values(array_filter(
                $criteria['features'],
                fn (string $feature) => isset(self::FEATURE_EVIDENCE[$feature])
                    && preg_match(self::FEATURE_EVIDENCE[$feature], $text)
            ));
            if ($criteria['features'] === []) {
                unset($criteria['features']);
            }
        }

        return $criteria;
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
Convertí la frase del usuario en criterios JSON.
Incluí SÓLO los datos que la frase dice explícitamente. Si un dato no aparece, omití el campo:
no completes barrio, ambientes, baños, superficie ni comodidades por tu cuenta.
- operation_type: "rent" (alquiler) o "sale" (venta).
- property_type: "house" (casa), "apartment" (departamento) o "commercial" (local u oficina).
- neighborhood: uno de estos barrios, escrito igual: {$list}. "El centro" es "Centro".
- max_price: precio máximo en pesos, sin puntos ("200 mil" = 200000). Un precio solo ("de 200 mil", "x 200 mil") es el máximo.
- min_price: sólo si la frase dice "desde", "mínimo", "más de" o "a partir de".
- bedrooms: dormitorios/habitaciones; rooms: sólo si dice "ambientes"; bathrooms: sólo si dice "baños".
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
