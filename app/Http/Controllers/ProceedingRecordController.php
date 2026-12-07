<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repository\ProceedingRecordRepository;
use App\Models\Agenda;
use App\Models\Department;
use App\Models\SuplimentryAgenda;
use App\Models\AssignMemberToMeeting;
use App\Models\DepartmentAttendance;
use App\Models\Question;
use App\Models\ScheduleMeeting;
use App\Models\AssignScheduleMeetingDepartment;
use App\Models\ProceedingRecord;
use App\Http\Requests\ProceedingRecordRequest;
use PDF;

class ProceedingRecordController extends Controller
{
    protected $proceedingRecordRepository;

    public function __construct(ProceedingRecordRepository $proceedingRecordRepository)
    {
        $this->proceedingRecordRepository = $proceedingRecordRepository;
    }

    public function index()
    {
        $scheduleMeetings = $this->proceedingRecordRepository->index();

        return view('proceeding-record.index')->with([
            'scheduleMeetings' => $scheduleMeetings
        ]);
    }

    public function getScheduleMeeting(Request $request, $id)
    {
        if ($request->ajax()) {
            $scheduleMeetings = $this->proceedingRecordRepository->getScheduleMeeting($id);

            $results = $scheduleMeetings->map(function ($item, $key) {
                $item["datetime"] =  $item['unique_id'] . ' (' . date('d-m-Y h:i A', strtotime($item["datetime"])) . ')';
                $item["id"] =  $item["id"];
                return $item;
            });

            return response()->json([
                'scheduleMeetings' => $scheduleMeetings
            ]);
        }
    }

    public function store(ProceedingRecordRequest $request)
    {
        $proceedingRecord = $this->proceedingRecordRepository->store($request);

        if ($proceedingRecord) {
            return response()->json(['success' => 'Proceeding Record created successfully!']);
        } else {
            return response()->json(['error' => 'Something went wrong please try again']);
        }
    }

    public function update(ProceedingRecordRequest $request, $id)
    {
        $proceedingRecord = $this->proceedingRecordRepository->update($request, $id);

        if ($proceedingRecord) {
            return response()->json(['success' => 'Proceeding Record updated successfully!']);
        }

        return response()->json(['error' => 'Something went wrong please try again'], 500);
    }

    public function show($id)
    {
        $proceedingRecord = ProceedingRecord::with(['meeting', 'scheduleMeeting.agenda.assignGoshwaraToAgenda.goshwara.department'])->find($id);

        $scheduleMeeting = ScheduleMeeting::where('id', $proceedingRecord->schedule_meeting_id)->first();

        $agenda = Agenda::where('id', $scheduleMeeting->agenda_id)->first();

        $scheduleMeetings = ScheduleMeeting::with(['meeting'])
            ->where('parent_id', $scheduleMeeting->parent_id)
            ->get();
        $ids = $scheduleMeetings->pluck('id')->toArray();

        $members = AssignMemberToMeeting::with(['member.attendance' => function ($q) use ($proceedingRecord) {
            return $q->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id);
        }])->where('meeting_id', $proceedingRecord->meeting_id)->get();

        $departmentAttendances = DepartmentAttendance::with(['department'])
            ->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id)
            ->where('meeting_id', $proceedingRecord->meeting_id)
            ->get();


        $departments = AssignScheduleMeetingDepartment::with(['department'])
            ->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id)
            ->get();

        $suplimentryAgendas = SuplimentryAgenda::whereIn('schedule_meeting_id', $ids)->get();

        $questions = Department::withWhereHas('questions', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['subQuestions']);
        })->get();

        $prastavSuchanas = Department::withWhereHas('prastavSuchana', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['prastavSuchanaSubQuestion']);
        })->get();

        $laxvadis = Department::withWhereHas('laxvadi', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['laxvadiSubQuestions']);
        })->get();

        return view('proceeding-record.show')->with([
            'agenda' => $agenda,
            'scheduleMeetings' => $scheduleMeetings,
            'proceedingRecord' => $proceedingRecord,
            'members' => $members,
            'departments' => $departments,
            'suplimentryAgendas' => $suplimentryAgendas,
            'questions' => $questions,
            'departmentAttendances' => $departmentAttendances,
            'prastavSuchanas' => $prastavSuchanas,
            'laxvadis' => $laxvadis
        ]);
    }

    public function pdf($id)
    {
        $proceedingRecord = ProceedingRecord::with(['meeting', 'scheduleMeeting.agenda.assignGoshwaraToAgenda.goshwara.department'])->find($id);

        $scheduleMeeting = ScheduleMeeting::where('id', $proceedingRecord->schedule_meeting_id)->first();

        $agenda = Agenda::where('id', $scheduleMeeting->agenda_id)->first();

        $scheduleMeetings = ScheduleMeeting::with(['meeting'])
            ->where('parent_id', $scheduleMeeting->parent_id)
            ->get();
        $ids = $scheduleMeetings->pluck('id')->toArray();

        $members = AssignMemberToMeeting::with(['member.attendance' => function ($q) use ($proceedingRecord) {
            return $q->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id);
        }])->where('meeting_id', $proceedingRecord->meeting_id)->get();


        $departments = AssignScheduleMeetingDepartment::with(['department'])
            ->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id)
            ->get();

        $suplimentryAgendas = SuplimentryAgenda::whereIn('schedule_meeting_id', $ids)->get();

        $questions = Department::withWhereHas('questions', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['subQuestions']);
        })->get();

        $departmentAttendances = DepartmentAttendance::with(['department'])
            ->where('schedule_meeting_id', $proceedingRecord->schedule_meeting_id)
            ->where('meeting_id', $proceedingRecord->meeting_id)
            ->get();

        $prastavSuchanas = Department::withWhereHas('prastavSuchana', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['prastavSuchanaSubQuestion']);
        })->get();

        $laxvadis = Department::withWhereHas('laxvadi', function ($q) use ($ids) {
            return $q->whereIn('schedule_meeting_id', $ids)->with(['laxvadiSubQuestions']);
        })->get();

        $pdf = PDF::loadView('proceeding-record.pdf', [
            'agenda' => $agenda,
            'scheduleMeetings' => $scheduleMeetings,
            'proceedingRecord' => $proceedingRecord,
            'members' => $members,
            'departments' => $departments,
            'suplimentryAgendas' => $suplimentryAgendas,
            'questions' => $questions,
            'departmentAttendances' => $departmentAttendances,
            'prastavSuchanas' => $prastavSuchanas,
            'laxvadis' => $laxvadis
        ]);

        return $pdf->stream('document.pdf');

        // return view('proceeding-record.pdf')->with();
    }
}
