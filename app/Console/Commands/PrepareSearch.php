<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;
use Meilisearch\Client;

class PrepareSearch extends Command
{
    protected $signature = 'search:prepare';

    protected $description = 'Build the index for the configured customer search driver';

    public function handle(): int
    {
        $driver = config('search.driver');

        return match ($driver) {
            'combined', 'fulltext' => $this->call('migrate', [
                '--path' => "database/approaches/{$driver}",
                '--force' => true,
            ]),
            'meilisearch' => $this->prepareMeilisearch(),
            default => self::SUCCESS,
        };
    }

    private function prepareMeilisearch(): int
    {
        $index = app(Client::class)->index((new Customer)->searchableAs());

        if ($this->call('scout:sync-index-settings') !== self::SUCCESS) {
            return self::FAILURE;
        }

        $expected = Customer::count();
        $ready = function () use ($index, $expected) {
            $stats = rescue(fn () => $index->stats(), report: false); // no index yet

            return $stats && ! $stats['isIndexing'] && $stats['numberOfDocuments'] === $expected;
        };

        if ($ready()) {
            $this->info('Meilisearch already holds every customer, skipping import.');

            return self::SUCCESS;
        }

        $this->call('scout:flush', ['model' => Customer::class]);
        $this->callSilently('scout:import', ['model' => Customer::class]);
        $this->info('Customers sent. Waiting for Meilisearch to index them...');

        for ($deadline = now()->addMinutes(15); now()->lt($deadline); sleep(2)) {
            if ($ready()) {
                $this->info('Indexed '.number_format($expected).' customers.');

                return self::SUCCESS;
            }
        }

        $this->error('Meilisearch did not finish indexing within 15 minutes.');

        return self::FAILURE;
    }
}
