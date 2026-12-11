<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserRolesAndPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Permission::firstOrCreate(['name' => 'agenda-approval.pending']);
        Permission::firstOrCreate(['name' => 'agenda.list']);

        $admin = Role::where('name', 'Admin')->first();

        $admin->syncPermissions(['dashboard.view', 'department.view', 'department.create', 'department.edit', 'department.delete', 'home_department.view', 'home_department.create', 'home_department.edit', 'home_department.delete', 'wards.view', 'wards.create', 'wards.edit', 'wards.delete', 'member.view', 'member.create', 'member.edit', 'member.delete', 'meeting.view', 'meeting.create', 'meeting.edit', 'meeting.delete', 'users.view', 'users.create', 'users.edit', 'users.delete', 'users.toggle_status', 'users.change_password', 'roles.view', 'roles.create', 'roles.edit', 'roles.delete', 'roles.assign', 'goshwara.view', 'agenda.view', 'agenda.list', 'agenda-approval.pending', 'suplimentry-agenda.view', 'schedule_meeting.view', 'schedule_meeting.show', 'reschedule_meeting.view', 'reschedule_meeting.show', 'question.view', 'proceeding-record.show', 'proceeding-record.view', 'tharav.view', 'party.view', 'party.create', 'party.edit', 'party.delete', 'election-meeting.index', 'election-meeting.create', 'election-meeting.edit', 'election-meeting.delete', 'election-agenda.index', 'election-agenda.create', 'election-agenda.edit', 'election-agenda.delete', 'election-schedule-meeting.index', 'election-schedule-meeting.create', 'election-schedule-meeting.cancel', 'election-reschedule-meeting.index', 'election-reschedule-meeting.create', 'election-reschedule-meeting.cancel', 'election-reschedule-meeting.show', 'election-schedule-meeting.show']);

        // $admin = Role::where('name', 'Admin')->first();

        // $admin->syncPermissions(['dashboard.view', 'goshwara.view', 'agenda.view', 'suplimentry-agenda.view', 'schedule_meeting.view', 'schedule_meeting.show', 'reschedule_meeting.view', 'reschedule_meeting.show', 'question.view', 'proceeding-record.show', 'proceeding-record.view', 'tharav.view']);


        $dmc = Role::where('name', 'DMC')->first();

        $dmc->syncPermissions(['dashboard.view', 'goshwara.view', 'agenda.view', 'agenda.list', 'suplimentry-agenda.view', 'schedule_meeting.view', 'schedule_meeting.show', 'reschedule_meeting.view', 'reschedule_meeting.show', 'question.view', 'laxvadi.view', 'prastav-suchana.view', 'proceeding-record.show', 'proceeding-record.view', 'tharav.view', 'reservation-category.index', 'reservation-category.create', 'reservation-category.edit', 'reservation-category.delete']);


        $mayor = Role::where('name', 'Mayor')->first();

        $mayor->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda.edit', 'agenda-approval.pending', 'question.view', 'laxvadi.view', 'prastav-suchana.view', 'goshwara.view', 'tharav.view', 'schedule_meeting.view', 'schedule_meeting.show']);



        $department = Role::where('name', 'Department')->first();

        $department->syncPermissions(['dashboard.view', 'goshwara.view', 'goshwara.create', 'goshwara.edit', 'goshwara.delete', 'goshwara.send', 'agenda.view', 'agenda.list', 'suplimentry-agenda.view', 'schedule_meeting.view', 'schedule_meeting.show', 'reschedule_meeting.view', 'reschedule_meeting.show', 'question.response', 'question.view', 'laxvadi.response', 'laxvadi.view', 'prastav-suchana.response', 'prastav-suchana.view', 'proceeding-record.show', 'proceeding-record.view', 'tharav.view']);



        $homeDepartment = Role::where('name', 'Home Department')->first();

        $homeDepartment->syncPermissions(['dashboard.view', 'goshwara.view', 'agenda.view', 'agenda.list', 'agenda.create', 'agenda.edit', 'agenda.delete', 'schedule_meeting.view', 'schedule_meeting.create', 'schedule_meeting.cancel', 'schedule_meeting.show', 'question.view', 'laxvadi.view', 'prastav-suchana.view', 'question.create', 'laxvadi.create', 'prastav-suchana.create', 'question.edit', 'laxvadi.edit', 'prastav-suchana.edit', 'question.delete', 'laxvadi.delete', 'prastav-suchana.delete', 'attendance.view', 'attendance.mark', 'reschedule_meeting.view', 'reschedule_meeting.create', 'reschedule_meeting.cancel', 'reschedule_meeting.show', 'suplimentry-agenda.view', 'suplimentry-agenda.create', 'suplimentry-agenda.edit', 'suplimentry-agenda.delete', 'proceeding-record.show', 'proceeding-record.view', 'proceeding-record.create', 'tharav.view', 'tharav.create', 'agenda.receipt', 'election-agenda.index', 'election-agenda.create', 'election-agenda.edit', 'election-agenda.delete', 'election-schedule-meeting.index', 'election-schedule-meeting.create', 'election-schedule-meeting.cancel', 'election-schedule-meeting.show', 'election-reschedule-meeting.index', 'election-reschedule-meeting.create', 'election-reschedule-meeting.cancel', 'election-reschedule-meeting.show', 'election-proceeding-record.view', 'election-proceeding-record.create', 'election-proceeding-record.show', 'election-proceeding-record.pdf', 'election-document-history.index', 'election-document-history.create', 'election-document-history.edit', 'election-document-history.delete', 'election-suplimentry-agenda.index', 'election-suplimentry-agenda.create', 'election-suplimentry-agenda.edit', 'election-suplimentry-agenda.delete', 'report.election-meeting', 'report.election-attendance']);



        // Head Clerk
        $headClerk = Role::where('name', 'Head Clerk')->first();
        if ($headClerk) {
            $headClerk->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda-approval.pending', 'schedule_meeting.view', 'schedule_meeting.show', 'question.view', 'tharav.view']);
        }

        // Office Superintendent
        $officeSuperintendent = Role::where('name', 'Office Superintendent')->first();
        if ($officeSuperintendent) {
            $officeSuperintendent->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda-approval.pending', 'schedule_meeting.view', 'schedule_meeting.show', 'question.view', 'tharav.view']);
        }

        // Deputy Secretary
        $deputySecretary = Role::where('name', 'Deputy Secretary')->first();
        if ($deputySecretary) {
            $deputySecretary->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda-approval.pending', 'schedule_meeting.view', 'schedule_meeting.show', 'question.view', 'tharav.view']);
        }

        // Secretary
        $secretary = Role::where('name', 'Secretary')->first();
        if ($secretary) {
            $secretary->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda-approval.pending', 'schedule_meeting.view', 'schedule_meeting.show', 'question.view', 'tharav.view']);
        }

        // Secretary Clerk
        $secretaryClerk = Role::where('name', 'Secretary Clerk')->first();
        if ($secretaryClerk) {
            $secretaryClerk->syncPermissions(['dashboard.view', 'agenda.view', 'agenda.list', 'agenda.create', 'agenda.edit', 'agenda.delete', 'schedule_meeting.view', 'schedule_meeting.create', 'schedule_meeting.show', 'question.view', 'tharav.view']);
        }

        // Department Clerk
        $departmentClerk = Role::where('name', 'Department Clerk')->first();
        if ($departmentClerk) {
            $departmentClerk->syncPermissions(['dashboard.view', 'goshwara.view', 'goshwara.create', 'goshwara.edit', 'goshwara.delete', 'goshwara.send', 'agenda.view', 'agenda.list', 'schedule_meeting.view', 'schedule_meeting.show']);
        }


    }
}
