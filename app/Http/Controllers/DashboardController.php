<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Cookie;
use App\Models\Agenda;
use App\Models\ScheduleMeeting;
use App\Repository\AgendaRepository;
use App\Repository\GoshwaraRepository;
use App\Repository\ProceedingRecordRepository;
use App\Repository\QuestionRepository;
use App\Repository\RescheduleMeetingRepository;
use App\Repository\ScheduleMeetingRepository;
use App\Repository\SuplimentryAgendaRepository;
use App\Repository\TharavRepository;
use Illuminate\Http\Request;

class DashboardController extends Controller
{

    public function index(
        GoshwaraRepository $goshwaraRepository,
        AgendaRepository $agendaRepository,
        SuplimentryAgendaRepository $suplimentryAgendaRepository,
        ScheduleMeetingRepository $scheduleMeetingRepository,
        RescheduleMeetingRepository $rescheduleMeetingRepository,
        QuestionRepository $questionRepository,
        ProceedingRecordRepository $proceedingRecordRepository,
        TharavRepository $tharavRepository
    )
    {
        $goshwara = $goshwaraRepository->index(new Request())->count();

        $agenda = $agendaRepository->index()->count();

        $suplimentryAgenda = $suplimentryAgendaRepository->index()->count();

        $scheduleMeeting = $scheduleMeetingRepository->index()->count();

        $rescheduleMeeting = $rescheduleMeetingRepository->index()->count();

        $question = $questionRepository->index()->count();

        $proceedingRecord = $proceedingRecordRepository->index()->count();

        $tharav = $tharavRepository->index()->count();

        $agendas = Agenda::with(['meeting'])->latest()->limit(5)->get();

        $scheduleMeetings = ScheduleMeeting::with(['meeting', 'proceedingRecord'])->where('is_meeting_reschedule', 0)->get();

        return view('dashboard')->with([
            'goshwara' => $goshwara,
            'agenda' => $agenda,
            'suplimentryAgenda' => $suplimentryAgenda,
            'scheduleMeeting' => $scheduleMeeting,
            'rescheduleMeeting' => $rescheduleMeeting,
            'question' => $question,
            'proceedingRecord' => $proceedingRecord,
            'tharav' => $tharav,
            'scheduleMeetings' => $scheduleMeetings,
            'agendas' => $agendas
        ]);
    }

    public function changeThemeMode()
    {
        $mode = request()->cookie('theme-mode');

        if ($mode == 'dark')
            Cookie::queue('theme-mode', 'light', 43800);
        else
            Cookie::queue('theme-mode', 'dark', 43800);

        return true;
    }
}
