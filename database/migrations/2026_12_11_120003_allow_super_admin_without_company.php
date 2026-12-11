<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** A super admin has no company; everyone else must have one. */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('ALTER TABLE users ALTER COLUMN company_id DROP NOT NULL');
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_company_matches_role CHECK ((role = 'super_admin') = (company_id IS NULL))");
    }

    public function down(): void
    {
        // Fails while a super admin exists, rather than deleting accounts.
        DB::statement('ALTER TABLE users DROP CONSTRAINT users_company_matches_role');
        DB::statement('ALTER TABLE users ALTER COLUMN company_id SET NOT NULL');
    }
};
