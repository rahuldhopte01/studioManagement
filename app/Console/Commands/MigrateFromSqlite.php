<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class MigrateFromSqlite extends Command
{
    protected $signature = 'db:migrate-from-sqlite {--file= : Path to the SQLite file}';
    protected $description = 'Copy all data from a SQLite database into the current MySQL database';

    public function handle()
    {
        $sqlitePath = $this->option('file') ?? base_path('database.sqlite');

        if (!file_exists($sqlitePath)) {
            $sqlitePath = database_path('database.sqlite');
        }

        if (!file_exists($sqlitePath)) {
            $this->error("SQLite file not found. Tried: " . base_path('database.sqlite') . " and " . database_path('database.sqlite'));
            return 1;
        }

        $this->info("Using SQLite file: {$sqlitePath}");

        // Set up a temporary SQLite connection
        config(['database.connections.sqlite_import' => [
            'driver'   => 'sqlite',
            'database' => $sqlitePath,
            'prefix'   => '',
        ]]);

        $sqlite = DB::connection('sqlite_import');
        $mysql  = DB::connection('mysql');

        // Get all tables from SQLite (excluding internal sqlite tables)
        $tables = $sqlite->select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");

        if (empty($tables)) {
            $this->error('No tables found in the SQLite database.');
            return 1;
        }

        $tableNames = array_map(fn($t) => $t->name, $tables);
        $this->info('Tables found in SQLite: ' . implode(', ', $tableNames));

        // Disable foreign key checks on MySQL so we can insert in any order
        $mysql->statement('SET FOREIGN_KEY_CHECKS=0');

        foreach ($tableNames as $table) {
            // Skip tables that don't exist in MySQL yet
            if (!Schema::connection('mysql')->hasTable($table)) {
                $this->warn("  Skipping '{$table}' — table does not exist in MySQL.");
                continue;
            }

            $rows = $sqlite->table($table)->get();

            if ($rows->isEmpty()) {
                $this->line("  Skipping '{$table}' — no data.");
                continue;
            }

            // Truncate the MySQL table first to avoid duplicates
            $mysql->table($table)->truncate();

            $chunks = $rows->map(fn($row) => (array) $row)->chunk(200);

            $this->info("  Importing '{$table}' ({$rows->count()} rows)...");

            foreach ($chunks as $chunk) {
                $mysql->table($table)->insert($chunk->values()->all());
            }
        }

        $mysql->statement('SET FOREIGN_KEY_CHECKS=1');

        $this->info('');
        $this->info('Done! All data has been copied from SQLite to MySQL.');

        return 0;
    }
}
