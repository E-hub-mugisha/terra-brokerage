<?php

namespace App\Services;

use Closure;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\Builder;

/**
 * Wraps Laravel's schema builder so a migration can be "completed" on a database that already
 * contains part of it: tables that exist are not re-created, columns that exist are not re-added.
 * Everything else (other calls) passes straight through. Used only by MigrationInspector::complete().
 */
class SafeSchemaBuilder
{
    /** @var string[] what was skipped / created, for the report */
    public array $log = [];

    public function __construct(private Builder $inner) {}

    public function create($table, Closure $callback)
    {
        if ($this->inner->hasTable($table)) {
            $this->log[] = "kept existing table {$table}";

            return;
        }
        $this->inner->create($table, $callback);
        $this->log[] = "created table {$table}";
    }

    public function table($table, Closure $callback)
    {
        if (! $this->inner->hasTable($table)) {
            $this->inner->table($table, $callback); // let it fail loudly: altering a missing table

            return;
        }
        $existing = array_map('strtolower', $this->inner->getColumnListing($table));

        $this->inner->table($table, function (Blueprint $blueprint) use ($callback, $existing, $table) {
            $callback($blueprint);

            $skip = [];
            foreach ($blueprint->getAddedColumns() as $column) {
                if (in_array(strtolower($column->name), $existing, true)) {
                    $skip[] = $column->name;
                }
            }
            foreach ($skip as $name) {
                $blueprint->removeColumn($name);
                $this->log[] = "kept existing column {$table}.{$name}";
            }
            if ($skip) {
                // Also drop index / foreign-key commands that point at the skipped columns.
                Closure::bind(function () use ($skip) {
                    $this->commands = array_values(array_filter($this->commands, fn ($cmd) => ! array_intersect((array) ($cmd->columns ?? []), $skip)));
                }, $blueprint, Blueprint::class)();
            }
            foreach ($blueprint->getAddedColumns() as $column) {
                $this->log[] = "added column {$table}.{$column->name}";
            }
        });
    }

    public function __call($method, $args)
    {
        return $this->inner->{$method}(...$args);
    }
}
