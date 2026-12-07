<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tharavs', function (Blueprint $table) {
            $table->foreignId('goshwara_id')->nullable()->unique()->after('id')->constrained('goshwaras');
        });
    }

    public function down(): void
    {
        Schema::table('tharavs', function (Blueprint $table) {
            $table->dropForeign(['goshwara_id']);
            $table->dropUnique(['goshwara_id']);
            $table->dropColumn('goshwara_id');
        });
    }
};
