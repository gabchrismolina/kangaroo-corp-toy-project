<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->index(['created_at', 'id']);
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->fullText(['name', 'email', 'phone', 'company'], 'customers_words_fulltext');
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropFullText('customers_words_fulltext');
            $table->dropIndex(['created_at', 'id']);
        });
    }
};
