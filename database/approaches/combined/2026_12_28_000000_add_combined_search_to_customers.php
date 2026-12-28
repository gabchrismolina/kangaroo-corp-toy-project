<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // MySQL maintains the generated columns itself, so there is no backfill.
        DB::statement(<<<'SQL'
            ALTER TABLE customers
                ADD COLUMN phone_digits VARCHAR(50) GENERATED ALWAYS AS
                    (REGEXP_REPLACE(REGEXP_REPLACE(phone, '[^0-9]', ''), '^1([0-9]{10})$', '$1')) STORED,
                ADD COLUMN email_domain VARCHAR(255) GENERATED ALWAYS AS
                    (SUBSTRING_INDEX(email, '@', -1)) STORED,
                ADD COLUMN search_text VARCHAR(800) GENERATED ALWAYS AS
                    (CONCAT_WS(' ', name, company, SUBSTRING_INDEX(email, '@', 1))) STORED,
                ADD INDEX customers_created_at_id_index (created_at, id),
                ADD INDEX customers_email_index (email),
                ADD INDEX customers_phone_digits_index (phone_digits),
                ADD INDEX customers_email_domain_index (email_domain, created_at, id)
            SQL);

        DB::statement('ALTER TABLE customers ADD FULLTEXT customers_search_text_fulltext (search_text)');
    }

    public function down(): void
    {
        DB::statement(<<<'SQL'
            ALTER TABLE customers
                DROP INDEX customers_search_text_fulltext,
                DROP INDEX customers_email_domain_index,
                DROP INDEX customers_phone_digits_index,
                DROP INDEX customers_email_index,
                DROP INDEX customers_created_at_id_index,
                DROP COLUMN search_text,
                DROP COLUMN email_domain,
                DROP COLUMN phone_digits
            SQL);
    }
};
