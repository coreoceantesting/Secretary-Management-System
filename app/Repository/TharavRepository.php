<?php

namespace App\Repository;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use App\Models\Tharav;
use App\Models\AssignScheduleMeetingDepartment;
use App\Models\ScheduleMeeting;
use App\Models\AssignDepartmentToTharav;
use App\Models\UserMeeting;
use App\Models\Goshwara;

class TharavRepository
{
    public function index()
    {
        return Goshwara::with([
            'meeting',
            'department',
            'tharav',
            'scheduleMeetings' => function ($query) {
                $query
                    ->where('is_meeting_completed', 1)
                    ->where('is_meeting_cancel', 0)
                    ->latest('date');
            },
        ])->whereHas('scheduleMeetings', function ($query) {
            $query->where('is_meeting_completed', 1)
                ->where('is_meeting_cancel', 0);
        })->when(Auth::user()->hasRole('Clerk'), function ($query) {
            return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->when(Auth::user()->hasRole('Department'), function ($query) {
            $query->where('department_id', Auth::user()->department_id);
        })->latest('date')->get();
    }

    public function getScheduleMeeting($id)
    {
        return ScheduleMeeting::where('meeting_id', $id)->where([
            'is_meeting_completed' => 1,
            'is_meeting_cancel' => 0,
        ])->when(Auth::user()->hasRole('Clerk'), function ($query) {
            return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->get();
    }

    public function getScheduleMeetingDepartment($id)
    {
        return AssignScheduleMeetingDepartment::with(['department'])->where('schedule_meeting_id', $id)->get();
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            $goshwara = Goshwara::whereKey($request->goshwara_id)
                ->whereHas('scheduleMeetings', function ($query) {
                    $query->where('is_meeting_completed', 1)
                        ->where('is_meeting_cancel', 0);
                })
                ->firstOrFail();

            if (Tharav::where('goshwara_id', $goshwara->id)->exists()) {
                throw new \RuntimeException('A Tharav already exists for this Goshwara.');
            }

            $date = date('Y-m-d', strtotime($request->date));
            $time = date('H:i:s', strtotime($request->time));
            $file = $request->uploadfile->store('tharav');

            $tharav = Tharav::create([
                'goshwara_id' => $goshwara->id,
                'date' => $date,
                'time' => $time,
                'datetime' => $date . ' ' . $time,
                'file' => $file,
                'remark' => $request->remark,
            ]);

            if ($goshwara->department_id) {
                AssignDepartmentToTharav::create([
                    'tharav_id' => $tharav->id,
                    'department_id' => $goshwara->department_id,
                ]);
            }

            DB::commit();
            return true;
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollback();
            return false;
        }
    }
}
