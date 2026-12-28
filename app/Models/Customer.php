<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Laravel\Scout\Searchable;

class Customer extends Model
{
    use HasFactory, Searchable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'company',
        'status',
    ];

    /** The copy sent to Meilisearch (Approach 3 only). */
    public function toSearchableArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'phone_digits' => preg_replace('/\D/', '', (string) $this->phone),
            'company' => $this->company,
            'created_at' => $this->created_at?->timestamp,
        ];
    }
}
