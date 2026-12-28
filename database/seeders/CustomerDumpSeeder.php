<?php

namespace Database\Seeders;

use App\Models\Customer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads the customers from mock-db-fake-data.zip (a MySQL dump).
 *
 * Only the customers are imported: the dump's `migrations` rows clash with
 * the ones Laravel writes, and its `sessions` row is a stale browser session.
 */
class CustomerDumpSeeder extends Seeder
{
    public function run(): void
    {
        if (Customer::query()->exists()) {
            $this->command?->info('Customers already present, skipping import.');

            return;
        }

        $path = base_path('mock-db-fake-data.zip');
        $stream = is_file($path) ? fopen("zip://{$path}#mock-db-fake-data.sql", 'r') : false;

        if ($stream === false) {
            throw new RuntimeException("Could not open the SQL dump in {$path}");
        }

        // All or nothing, so an interrupted import is retried from scratch.
        DB::transaction(function () use ($stream) {
            $statement = '';

            while (($line = fgets($stream)) !== false) {
                if ($statement === '' && ! str_starts_with($line, 'INSERT INTO `customers`')) {
                    continue;
                }

                $statement .= $line;

                // Each row sits on its own line; the last one ends the statement.
                if (str_ends_with(rtrim($line), ');')) {
                    DB::connection()->getPdo()->exec($statement);
                    $statement = '';
                }
            }

            if ($statement !== '' || ! feof($stream)) {
                throw new RuntimeException('The SQL dump ended unexpectedly.');
            }
        });

        fclose($stream);

        $this->command?->info('Imported '.number_format(Customer::count()).' customers.');
    }
}
