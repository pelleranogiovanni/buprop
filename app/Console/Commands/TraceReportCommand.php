<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Symfony\Component\Yaml\Yaml;

/**
 * Genera la matriz de trazabilidad (docs/TRAZABILIDAD.md) cruzando
 * docs/trazabilidad.yml con el resultado JUnit de los tests y los frames del prototipo.
 */
class TraceReportCommand extends Command
{
    protected $signature = 'trace:report
        {--run-tests : Corre Pest antes de generar la matriz (guarda el JUnit en storage/logs/junit.xml)}
        {--junit= : Ruta del reporte JUnit de Pest (ej. storage/logs/junit.xml)}
        {--output=docs/TRAZABILIDAD.md : Archivo Markdown a generar}
        {--strict : Falla si un criterio marcado como done no tiene un test que pase}';

    protected $description = 'Genera la matriz de trazabilidad HU × código × prototipo × tests';

    private const STATUS_LABELS = [
        'done'    => 'Hecho',
        'partial' => 'Parcial',
        'missing' => 'Falta',
        'differs' => 'Difiere del diseño',
    ];

    private const CRITERION_PATTERN = '/HU-\d{3}\.CA\d+/';

    public function handle(): int
    {
        $sourcePath = base_path('docs/trazabilidad.yml');

        if (! File::exists($sourcePath)) {
            $this->error('No existe docs/trazabilidad.yml.');

            return self::FAILURE;
        }

        $source = Yaml::parseFile($sourcePath);
        $stories = $source['stories'] ?? [];
        $modules = $source['modules'] ?? [];

        $junitPath = $this->option('junit');

        if ($this->option('run-tests')) {
            $junitPath = 'storage/logs/junit.xml';
            $this->runTests($junitPath);
        }

        $testResults = $this->readJunit($junitPath);
        $knownCriteria = [];
        $problems = [];
        $summaryRows = [];
        $detail = [];
        $totals = array_fill_keys(array_keys(self::STATUS_LABELS), 0);

        foreach ($stories as $storyId => $story) {
            $counts = array_fill_keys(array_keys(self::STATUS_LABELS), 0);
            $verified = 0;
            $criteriaRows = [];

            foreach ($story['criteria'] ?? [] as $criterionId => $criterion) {
                $knownCriteria[$criterionId] = true;
                $status = $criterion['status'] ?? 'missing';
                $counts[$status] = ($counts[$status] ?? 0) + 1;
                $totals[$status] = ($totals[$status] ?? 0) + 1;

                $tests = $testResults[$criterionId] ?? [];
                $passing = count(array_filter($tests));
                $testCell = $this->testCell(count($tests), $passing);

                if ($tests !== [] && $passing === count($tests)) {
                    $verified++;
                }

                if ($status === 'done' && ($tests === [] || $passing !== count($tests))) {
                    $problems[] = "{$criterionId} está marcado como done pero no tiene un test que pase.";
                }

                $criteriaRows[] = sprintf(
                    '| %s | %s | %s | %s |',
                    $criterionId,
                    $this->escape($criterion['text'] ?? ''),
                    self::STATUS_LABELS[$status] ?? $status,
                    $testCell
                );
            }

            $total = count($story['criteria'] ?? []);
            $summaryRows[] = sprintf(
                '| %s | %s | %s | %s | %d/%d | %d | %d | %d | %d/%d |',
                $storyId,
                $this->escape($story['title'] ?? ''),
                $modules[$story['module'] ?? ''] ?? ($story['module'] ?? ''),
                $story['priority'] ?? '',
                $counts['done'], $total,
                $counts['partial'],
                $counts['missing'],
                $counts['differs'],
                $verified, $total
            );

            $detail[] = "### {$storyId} {$story['title']}\n";
            $detail[] = 'Pencil: '.($this->codeList($story['pencil'] ?? []) ?: '—').'  ';
            $detail[] = 'Código: '.($this->codeList($story['code'] ?? []) ?: '—')."\n";
            $detail[] = '| Criterio | Descripción | Estado | Tests |';
            $detail[] = '| --- | --- | --- | --- |';
            array_push($detail, ...$criteriaRows);
            $detail[] = '';
        }

        foreach (array_keys($testResults) as $criterionId) {
            if (! isset($knownCriteria[$criterionId])) {
                $problems[] = "Hay tests con el id {$criterionId}, que no existe en trazabilidad.yml.";
            }
        }

        $unmappedFrames = $this->unmappedPencilFrames($stories);

        $markdown = $this->render($summaryRows, $detail, $totals, $problems, $unmappedFrames, $testResults !== []);
        File::ensureDirectoryExists(dirname(base_path($this->option('output'))));
        File::put(base_path($this->option('output')), $markdown);

        $this->info('Matriz generada en '.$this->option('output'));
        $this->table(
            array_values(self::STATUS_LABELS),
            [array_values($totals)]
        );

        foreach ($problems as $problem) {
            $this->warn($problem);
        }

        if ($this->option('strict') && $problems !== []) {
            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function runTests(string $junitPath): void
    {
        $this->info('Corriendo tests...');

        $result = Process::path(base_path())
            ->forever()
            ->env($this->unsetDotenvVariables())
            ->run([PHP_BINARY, 'vendor/bin/pest', '--log-junit', $junitPath]);

        if ($result->failed()) {
            $this->warn('Hay tests que fallan; la matriz los marca como no verificados.');
        }
    }

    /**
     * Artisan ya cargó el .env en el entorno del proceso; si Pest lo hereda, phpunit.xml
     * no puede imponer APP_ENV=testing ni la base SQLite. Se quitan esas variables del hijo.
     *
     * @return array<string, false>
     */
    private function unsetDotenvVariables(): array
    {
        $dotenvPath = base_path('.env');

        if (! File::exists($dotenvPath)) {
            return [];
        }

        preg_match_all('/^\s*(?:export\s+)?([A-Z0-9_]+)\s*=/m', File::get($dotenvPath), $matches);

        return array_fill_keys($matches[1], false);
    }

    /**
     * @return array<string, array<int, bool>> id de criterio => lista de resultados (true = pasó)
     */
    private function readJunit(?string $path): array
    {
        if (! $path) {
            return [];
        }

        $fullPath = str_starts_with($path, '/') ? $path : base_path($path);

        if (! File::exists($fullPath)) {
            $this->warn("No se encontró el reporte JUnit en {$path}; la columna Tests queda vacía.");

            return [];
        }

        $xml = simplexml_load_file($fullPath);
        $results = [];

        foreach ($xml->xpath('//testcase') ?: [] as $testcase) {
            if (! preg_match_all(self::CRITERION_PATTERN, (string) $testcase['name'], $matches)) {
                continue;
            }

            $passed = ! isset($testcase->failure) && ! isset($testcase->error) && ! isset($testcase->skipped);

            foreach (array_unique($matches[0]) as $criterionId) {
                $results[$criterionId][] = $passed;
            }
        }

        return $results;
    }

    /**
     * Frames de pantalla del .pen que ninguna historia referencia.
     *
     * @return array<int, string>
     */
    private function unmappedPencilFrames(array $stories): array
    {
        $penPath = base_path('BuProp-prototipo.pen');
        $document = File::exists($penPath) ? json_decode(File::get($penPath), true) : null;

        if (! is_array($document)) {
            return [];
        }

        $mapped = collect($stories)->pluck('pencil')->flatten()->filter()->all();

        return collect($document['children'] ?? [])
            ->filter(fn (array $frame) => ($frame['type'] ?? null) === 'frame')
            ->reject(fn (array $frame) => str_starts_with($frame['name'] ?? '', 'DS -')
                || str_starts_with($frame['name'] ?? '', 'Referencias'))
            ->reject(fn (array $frame) => in_array($frame['id'] ?? null, $mapped, true))
            ->map(fn (array $frame) => "{$frame['name']} ({$frame['id']})")
            ->values()
            ->all();
    }

    private function render(array $summaryRows, array $detail, array $totals, array $problems, array $unmappedFrames, bool $hasTests): string
    {
        $lines = [
            '# Matriz de trazabilidad',
            '',
            '> Archivo generado por `php artisan trace:report` a partir de `docs/trazabilidad.yml`. No editar a mano.',
            '',
            sprintf(
                'Criterios: %d hechos, %d parciales, %d faltan, %d difieren del diseño.%s',
                $totals['done'], $totals['partial'], $totals['missing'], $totals['differs'],
                $hasTests ? '' : ' Sin reporte de tests: la columna Verificados queda en 0.'
            ),
            '',
            '| HU | Historia | Módulo | Prioridad | Hechos | Parciales | Faltan | Difieren | Verificados por test |',
            '| --- | --- | --- | --- | --- | --- | --- | --- | --- |',
            ...$summaryRows,
            '',
        ];

        if ($problems !== []) {
            $lines[] = '## Inconsistencias';
            $lines[] = '';
            foreach ($problems as $problem) {
                $lines[] = "- {$problem}";
            }
            $lines[] = '';
        }

        if ($unmappedFrames !== []) {
            $lines[] = '## Pantallas del prototipo sin historia asociada';
            $lines[] = '';
            foreach ($unmappedFrames as $frame) {
                $lines[] = "- {$frame}";
            }
            $lines[] = '';
        }

        $lines[] = '## Detalle por historia';
        $lines[] = '';

        return implode("\n", [...$lines, ...$detail])."\n";
    }

    private function testCell(int $total, int $passing): string
    {
        if ($total === 0) {
            return '—';
        }

        return $passing === $total ? "{$passing} ok" : "{$passing}/{$total} ok";
    }

    private function codeList(array $items): string
    {
        return implode(', ', array_map(fn (string $item) => "`{$item}`", $items));
    }

    private function escape(string $text): string
    {
        return str_replace('|', '\|', $text);
    }
}
