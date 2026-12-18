<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->string('meeting_no')->nullable()->after('subject');
        });

        DB::table('agendas')
            ->whereNull('meeting_no')
            ->update(['meeting_no' => DB::raw('subject')]);
    }

    public function down(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->dropColumn('meeting_no');
        });
    }
};
