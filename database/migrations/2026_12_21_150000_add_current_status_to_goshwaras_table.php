<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::statement(
            "ALTER TABLE goshwaras MODIFY status ENUM('pending', 'current', 'closed', 'suspended') NOT NULL DEFAULT 'current'"
        );
    }

    public function down(): void
    {
        DB::table('goshwaras')->where('status', 'current')->update(['status' => 'pending']);
        DB::statement(
            "ALTER TABLE goshwaras MODIFY status ENUM('pending', 'closed', 'suspended') NOT NULL DEFAULT 'pending'"
        );
    }
};
