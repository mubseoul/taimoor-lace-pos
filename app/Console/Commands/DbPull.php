<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class DbPull extends Command
{
    protected $signature = 'db:pull
        {--force : Skip the confirmation prompt}
        {--keep-schema : Truncate & refill instead of migrate:fresh (use if local migrations differ)}';

    protected $description = 'Copy all data from the PRODUCTION database into the local database (one-way, prod is never written)';

    /**
     * Runtime/session tables we never sync — they are transient and local
     * should keep its own. Everything else in prod is mirrored.
     */
    private array $skip = [
        'migrations', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    ];

    public function handle(): int
    {
        $local = config('database.default');

        if ($local === 'prod') {
            $this->error('Refusing to run: your default connection IS prod. This command pulls INTO local.');
            return self::FAILURE;
        }

        // Safety net: if the default connection happens to point at the prod
        // host, running migrate:fresh here would WIPE production. Refuse.
        $localHost = config("database.connections.{$local}.host");
        $prodHost = config('database.connections.prod.host');
        if ($localHost && $localHost === $prodHost) {
            $this->error("Refusing: your default '{$local}' connection points at the prod host ({$prodHost}).");
            $this->line('Set DB_CONNECTION back to sqlite before running db:pull.');
            return self::FAILURE;
        }

        // 1. Verify we can reach production.
        try {
            DB::connection('prod')->getPdo();
            $prodDb = DB::connection('prod')->getDatabaseName();
        } catch (Throwable $e) {
            $this->error('Cannot connect to production: '.$e->getMessage());
            $this->line('Check the PROD_DB_* values in your .env.');
            return self::FAILURE;
        }

        $this->warn("This WIPES your local '{$local}' database and replaces it with a copy of PRODUCTION ({$prodDb}).");
        if (! $this->option('force') && ! $this->confirm('Continue?', false)) {
            return self::SUCCESS;
        }

        // 2. Fresh local schema (exact mirror) unless asked to keep it.
        if (! $this->option('keep-schema')) {
            $this->call('migrate:fresh', ['--force' => true]);
        }

        // 3. Copy data table-by-table.
        // getTableListing($schema, $schemaQualified) — pass false so MySQL
        // returns plain "cache" not "dbname.cache" (which breaks on SQLite).
        $tables = collect(Schema::connection('prod')->getTableListing(null, false))
            ->reject(fn ($t) => in_array($t, $this->skip, true))
            ->values();

        Schema::disableForeignKeyConstraints();

        foreach ($tables as $table) {
            if (! Schema::hasTable($table)) {
                $this->line("  <fg=yellow>skip</> {$table} (not in local schema)");
                continue;
            }

            DB::table($table)->truncate();

            $count = 0;
            DB::connection('prod')->table($table)->orderBy(
                DB::connection('prod')->getSchemaBuilder()->getColumnListing($table)[0] ?? 'id'
            )->chunk(200, function ($rows) use ($table, &$count) {
                $data = array_map(fn ($r) => (array) $r, $rows->all());
                // Insert in small batches to stay under SQLite's variable limit.
                foreach (array_chunk($data, 100) as $batch) {
                    DB::table($table)->insert($batch);
                }
                $count += count($rows);
            });

            $this->line("  <fg=green>pull</> {$table} — {$count} rows");
        }

        Schema::enableForeignKeyConstraints();

        $this->newLine();
        $this->info("Local '{$local}' database is now in sync with production.");

        return self::SUCCESS;
    }
}
