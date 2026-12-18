<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assign_goshwara_to_agendas', function (Blueprint $table) {
            $table->unsignedInteger('sequence_no')->nullable()->after('goshwara_id');
        });

        $assignments = DB::table('assign_goshwara_to_agendas')
            ->orderBy('agenda_id')
            ->orderBy('id')
            ->get(['id', 'agenda_id']);

        $sequenceByAgenda = [];
        foreach ($assignments as $assignment) {
            $sequenceByAgenda[$assignment->agenda_id] = ($sequenceByAgenda[$assignment->agenda_id] ?? 0) + 1;
            DB::table('assign_goshwara_to_agendas')
                ->where('id', $assignment->id)
                ->update(['sequence_no' => $sequenceByAgenda[$assignment->agenda_id]]);
        }
    }

    public function down(): void
    {
        Schema::table('assign_goshwara_to_agendas', function (Blueprint $table) {
            $table->dropColumn('sequence_no');
        });
    }
};
