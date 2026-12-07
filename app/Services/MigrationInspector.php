<?php

namespace App\Services;

use Illuminate\Support\Facades\Schema;

/**
 * Works out whether a pending migration's changes are ALREADY in the database
 * (e.g. the database was imported from an SQL dump, so the `migrations` table is empty).
 *
 * It reads the migration file and checks:
 *  - Schema::create('x')       -> does table x exist?
 *  - Schema::table('t', ...)   -> do the columns it adds ($table->type('col')) exist on t?
 *
 * Result per migration: 'applied' (everything exists), 'partial' (some exists), 'new' (nothing exists),
 * or 'unknown' (nothing detectable, e.g. a data-only migration).
 */
class MigrationInspector
{
    /** Blueprint methods that do not add a column named by their first argument. */
    private const NOT_COLUMNS = ['drop', 'dropColumn', 'dropIfExists', 'dropForeign', 'dropIndex', 'dropUnique', 'dropPrimary',
        'renameColumn', 'foreign', 'index', 'unique', 'primary', 'fullText', 'spatialIndex', 'rename', 'comment', 'engine', 'charset', 'collation'];

    public function inspect(string $file): array
    {
        $code = (string) @file_get_contents($file);
        $up = $this->upMethod($code);

        preg_match_all("/Schema::create\\(\\s*'([^']+)'/", $up, $m);
        $creates = array_values(array_unique($m[1]));

        $alters = [];
        // Each Schema::table('t', function ...) { ... }); block, up to the next Schema:: call.
        if (preg_match_all("/Schema::table\\(\\s*'([^']+)'(.*?)(?=Schema::|\\z)/s", $up, $blocks, PREG_SET_ORDER)) {
            foreach ($blocks as [$all, $table, $body]) {
                preg_match_all("/\\\$table->(\\w+)\\(\\s*'([^']+)'/", $body, $cols, PREG_SET_ORDER);
                foreach ($cols as [$x, $method, $col]) {
                    if (! in_array($method, self::NOT_COLUMNS, true)) {
                        $alters[$table][] = $col;
                    }
                }
            }
        }

        $checks = [];
        foreach ($creates as $t) {
            $checks[] = ['label' => "table {$t}", 'exists' => Schema::hasTable($t)];
        }
        foreach ($alters as $t => $cols) {
            foreach (array_unique($cols) as $c) {
                $checks[] = ['label' => "{$t}.{$c}", 'exists' => Schema::hasTable($t) && Schema::hasColumn($t, $c)];
            }
        }

        $found = count(array_filter($checks, fn ($c) => $c['exists']));
        $state = match (true) {
            ! $checks => 'unknown',
            $found === count($checks) => 'applied',
            $found > 0 => 'partial',
            default => 'new',
        };

        return ['state' => $state, 'checks' => $checks];
    }

    /** Record migrations as run (next batch) WITHOUT executing them. */
    public function record(array $names): int
    {
        $migrator = app('migrator');
        $repo = $migrator->getRepository();
        if (! $migrator->repositoryExists()) {
            $repo->createRepository();
        }
        $already = $repo->getRan();
        $batch = $repo->getNextBatchNumber();
        $count = 0;
        foreach ($names as $name) {
            if (! in_array($name, $already, true)) {
                $repo->log($name, $batch);
                $count++;
            }
        }

        return $count;
    }

    /**
     * Finish a partly-applied migration: run its up() through SafeSchemaBuilder, so only the MISSING
     * tables/columns are created and existing ones (and their rows) are left alone, then record it.
     *
     * @return string[] what was created / kept
     */
    public function complete(string $name, string $path): array
    {
        $migration = require $path;
        $real = Schema::getFacadeRoot();
        $safe = new SafeSchemaBuilder($real);

        Schema::swap($safe);
        try {
            $migration->up();
        } finally {
            // swap() also registers the wrapper in the container: undo both, so the next call gets the real builder.
            app()->forgetInstance('db.schema');
            Schema::clearResolvedInstance('db.schema');
        }
        $this->record([$name]);

        return $safe->log;
    }

    /** Only look at up(): down() mentions the same tables for dropping. */
    private function upMethod(string $code): string
    {
        $start = strpos($code, 'function up(');
        if ($start === false) {
            return $code;
        }
        $end = strpos($code, 'function down(', $start);

        return substr($code, $start, $end === false ? null : $end - $start);
    }
}
