<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->boolean('is_head_clerk_approved')->default(0)->after('is_mayor_finalised');
            $table->datetime('head_clerk_approved_datetime')->nullable()->after('is_head_clerk_approved');
            
            $table->boolean('is_office_superintendent_approved')->default(0)->after('head_clerk_approved_datetime');
            $table->datetime('office_superintendent_approved_datetime')->nullable()->after('is_office_superintendent_approved');
            
            $table->boolean('is_deputy_secretary_approved')->default(0)->after('office_superintendent_approved_datetime');
            $table->datetime('deputy_secretary_approved_datetime')->nullable()->after('is_deputy_secretary_approved');
            
            $table->boolean('is_secretary_approved')->default(0)->after('deputy_secretary_approved_datetime');
            $table->datetime('secretary_approved_datetime')->nullable()->after('is_secretary_approved');
            
            $table->boolean('is_meeting_scheduled')->default(0)->after('is_secretary_approved');
        });
    }

    public function down(): void
    {
        Schema::table('agendas', function (Blueprint $table) {
            $table->dropColumn([
                'is_head_clerk_approved',
                'head_clerk_approved_datetime',
                'is_office_superintendent_approved',
                'office_superintendent_approved_datetime',
                'is_deputy_secretary_approved',
                'deputy_secretary_approved_datetime',
                'is_secretary_approved',
                'secretary_approved_datetime',
                'is_meeting_scheduled'
            ]);
        });
    }
};
