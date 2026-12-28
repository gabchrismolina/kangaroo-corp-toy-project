<?php

namespace App\Search;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;

/**
 * Runs customer search with the approach chosen in config/search.php.
 *
 * Approaches 1 and 2 follow the design as tested in the report, including its
 * known gaps, so their results can be compared with the published figures.
 */
class CustomerSearch
{
    private const PER_PAGE = 10;

    public function paginate($term): LengthAwarePaginator
    {
        $driver = config('search.driver');

        if ($driver === 'like') {
            return $this->like($term)->latest()->paginate(self::PER_PAGE);
        }

        if ($term && $driver === 'meilisearch') {
            // Best match first, then newest. Every word has to match.
            return Customer::search($term)
                ->options(['matchingStrategy' => 'all'])
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->paginate(self::PER_PAGE);
        }

        $query = Customer::query();

        if ($term) {
            match ($driver) {
                'combined' => $this->combined($query, $term),
                'fulltext' => $this->words($query, ['name', 'email', 'phone', 'company'], $term),
                default => throw new InvalidArgumentException("Unknown customer search driver [{$driver}]."),
            };
        }

        return $query->latest()->latest('id')->paginate(self::PER_PAGE);
    }

    private function like($term): Builder
    {
        return Customer::query()->when($term, fn ($query) => $query->where(
            fn ($q) => $q->where('name', 'like', "%{$term}%")
                ->orWhere('email', 'like', "%{$term}%")
                ->orWhere('phone', 'like', "%{$term}%")
                ->orWhere('company', 'like', "%{$term}%")
        ));
    }

    /** Approach 1: send the search to the index built for what was typed. */
    private function combined(Builder $query, string $term): void
    {
        $term = trim($term);
        $digits = preg_replace('/\D/', '', $term);

        if (strlen($digits) >= 4 && preg_match('/^[\d\s().+\-x]+$/', $term)) {
            // Same rule as the phone_digits column: drop a leading US/Canada 1.
            $query->where('phone_digits', 'like', preg_replace('/^1(?=\d{10}$)/', '', $digits).'%');

            return;
        }

        if (preg_match('/^([\w-]+\.)+[a-z]{2,}$/i', $term)
            && Customer::where('email_domain', $term)->exists()) {
            $query->where('email_domain', $term);

            return;
        }

        if (str_contains($term, '@')) {
            $query->where('email', 'like', addcslashes($term, '%_\\').'%');

            return;
        }

        $this->words($query, ['search_text'], $term);
    }

    /** Requires every word, matched from its beginning. */
    private function words(Builder $query, array $columns, string $term): void
    {
        $words = array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', $term, -1, PREG_SPLIT_NO_EMPTY),
            fn ($word) => mb_strlen($word) >= 2, // innodb_ft_min_token_size
        );

        $query->whereFullText(
            $columns,
            implode(' ', array_map(fn ($word) => "+{$word}*", $words)),
            ['mode' => 'boolean'],
        );
    }
}
