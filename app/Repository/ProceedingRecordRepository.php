<?php

namespace App\Repository;

use App\Models\ProceedingRecord;
use App\Models\ScheduleMeeting;
use App\Models\AssignMemberToMeeting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\ProceedingRecordMail;
use App\Models\UserMeeting;

class ProceedingRecordRepository
{
    public function index()
    {
        return ScheduleMeeting::with(['meeting', 'agenda', 'proceedingRecord'])
            ->where('is_meeting_completed', 1)
            ->where('is_meeting_cancel', 0)
            ->when(Auth::user()->hasRole('Clerk'), function ($query) {
                return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
            })->latest('date')->get();
    }

    public function getScheduleMeeting($id)
    {

        $schedule =  ScheduleMeeting::where('meeting_id', $id)->where([
            'is_meeting_reschedule' => 0,
           'is_meeting_completed' => 1,
            'is_meeting_cancel' => 0,
            'is_record_proceeding' => 0
        ])->when(Auth::user()->hasRole('Clerk'), function ($query) {
            return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->get();

        return $schedule;
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            $scheduleMeeting = ScheduleMeeting::findOrFail($request->schedule_meeting_id);
            $date = date('Y-m-d', strtotime($request->date));
            $time = date('H:i:s', strtotime($request->time));

            $file = null;
            if ($request->hasFile('uploadfile')) {
                $file = $request->uploadfile->store('procedding-records');
            }
            $proceedingRecord = ProceedingRecord::create([
                'meeting_id' => $scheduleMeeting->meeting_id,
                'schedule_meeting_id' => $scheduleMeeting->id,
                'date' => $date,
                'time' => $time,
                'datetime' => $date . ' ' . $time,
                'file' => $file,
                'remark' => $request->remark,
            ]);

            ScheduleMeeting::whereKey($scheduleMeeting->id)->update(['is_record_proceeding' => 1]);


            // logic to send sms and email
            $members = AssignMemberToMeeting::with(['member'])->where('meeting_id', $scheduleMeeting->meeting_id)->get();

            $proceedingRecord = ProceedingRecord::with(['meeting'])->where('id', $proceedingRecord->id)->first();

            foreach ($members as $member) {
                Log::info('Sms Send to number' . $member->member->contact_number);
                //Mail::to($member->member->email)->send(new ProceedingRecordMail($proceedingRecord));
            }
            // end of send sms and email login

            DB::commit();
            return true;
        } catch (\Exception $e) {
            //dd($e);
            Log::info($e);
            DB::rollback();
            return false;
        }
    }

    public function update($request, $id)
    {
        $newFile = null;
        $oldFile = null;
        DB::beginTransaction();
        try {
            $proceedingRecord = ProceedingRecord::findOrFail($id);
            $scheduleMeeting = ScheduleMeeting::findOrFail($proceedingRecord->schedule_meeting_id);
            $date = date('Y-m-d', strtotime($request->date));
            $time = date('H:i:s', strtotime($request->time));
            $oldFile = $proceedingRecord->file;

            if ($request->hasFile('uploadfile')) {
                $newFile = $request->uploadfile->store('procedding-records');
            }

            $proceedingRecord->update([
                'meeting_id' => $scheduleMeeting->meeting_id,
                'date' => $date,
                'time' => $time,
                'datetime' => $date . ' ' . $time,
                'remark' => $request->remark,
                'file' => $newFile ?? $oldFile,
            ]);
            ScheduleMeeting::whereKey($scheduleMeeting->id)->update(['is_record_proceeding' => 1]);

            DB::commit();
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollback();
            if ($newFile) {
                Storage::delete($newFile);
            }
            return false;
        }

        if ($newFile && $oldFile) {
            Storage::delete($oldFile);
        }

        return true;
    }
}
