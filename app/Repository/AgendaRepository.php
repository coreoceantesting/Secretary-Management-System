<?php

namespace App\Repository;

use App\Models\Agenda;
use App\Models\AssignGoshwaraToAgenda;
use App\Models\Goshwara;
use App\Models\Meeting;
use App\Models\ScheduleMeeting;
use App\Models\UserMeeting;
use Barryvdh\Snappy\Facades\SnappyPdf as PDF;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Jurosh\PDFMerge\PDFMerger;

class AgendaRepository
{
    public function index()
    {
        return Agenda::with(['meeting', 'assignGoshwaraToAgenda.goshwara.department'])
            ->when(Auth::user()->hasRole('Mayor'), function ($query) {
                return $query->where('is_mayor_finalised', 0);
            })
            ->when(Auth::user()->hasRole('Clerk'), function ($query) {
                return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
            })->when(Auth::user()->hasAnyRole(['Department','Department Clerk']), function ($query) {
                return $query->whereHas('assignGoshwaraToAgenda.goshwara', function ($q) {
                    return $q->where('department_id', Auth::user()->id);
                });
            })
            ->latest()->get();
    }

    public function finalAgendaList()
    {
        return Agenda::with(['meeting', 'assignGoshwaraToAgenda.goshwara.department'])
            ->where('is_mayor_finalised', 1)
            ->when(Auth::user()->hasRole('Clerk'), function ($query) {
                return $query->whereIn('meeting_id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
            })
            ->latest()->get();
    }

    public function getNotAssignedGoshwara($meetingId)
    {
        return Goshwara::doesntHave('assignGoshwaraToAgenda')->where([
            'is_sent' => 1,
            'meeting_id' => $meetingId,
        ])->with(['meeting', 'department'])->get();
    }

    public function getAddNotAssignedGoshwara($meetingId)
    {
        return  Goshwara::select('id', 'meeting_id', 'department_id', 'subject', 'outward_no', 'file', 'created_at')
            ->with([
                'meeting:id,name',
                'department:id,name',
            ])
            ->doesntHave('assignGoshwaraToAgenda')
            ->where('is_sent', 1)
            ->where('meeting_id', $meetingId)
            ->get();

        // $previousScheduleMeeting = ScheduleMeeting::where('meeting_id', $meetingId)
        //     ->orderBy('date', 'desc')
        //     ->skip(1)
        //     ->first();

        // $previousMeetingDate = $previousScheduleMeeting ? $previousScheduleMeeting->date : null;

        // $categorized = [
        //     'suspended' => [],
        //     'pending' => [],
        //     'new' => []
        // ];

        // foreach ($goshwaras as $goshwara) {
        //     $wasSuspended = Agenda::whereHas('assignGoshwaraToAgenda', function ($q) use ($goshwara) {
        //         $q->where('goshwara_id', $goshwara->id);
        //     })->where('meeting_id', $meetingId)
        //     ->where('is_suspended', 1)
        //     ->exists();

        //     if ($wasSuspended) {
        //         $categorized['suspended'][] = $goshwara;
        //     } elseif ($previousMeetingDate && $goshwara->created_at < $previousMeetingDate) {
        //         $categorized['pending'][] = $goshwara;
        //     } else {
        //         $categorized['new'][] = $goshwara;
        //     }
        // }

        // return $categorized;
    }

    public function getMeetings()
    {
        return Meeting::whereHas('goshwara', function ($q) {
            return $q->where([
                'is_sent' => 1,
                'is_mayor_selected' => 0,
            ]);
        })->when(Auth::user()->roles[0]->name == 'Clerk', function ($q) {
            return $q->whereIn('id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->latest()->get();
    }

    public function getMeetingsNotAssignGoshwara()
    {
        return Meeting::whereHas('goshwara', function ($q) {
            return $q->where([
                'is_sent' => 1,
                'is_mayor_selected' => 0,
            ])->doesntHave('assignGoshwaraToAgenda');
        })->when(Auth::user()->roles[0]->name == 'Clerk', function ($q) {
            return $q->whereIn('id', UserMeeting::where('user_id', Auth::user()->id)->pluck('meeting_id')->toArray());
        })->latest()->get();
    }

    public function getAssignedGoshwaraById($id, $meetingId)
    {
        return Goshwara::orWhereHas('assignGoshwaraToAgenda', function ($q) use ($id) {
            return $q->where('agenda_id', $id);
        })->with(['meeting', 'department'])->where('meeting_id', $meetingId)->where('is_sent', 1)->get();
    }

    public function store($request)
    {
        DB::beginTransaction();
        try {
            $file = null;
            if ($request->hasFile('agendafile')) {
                $file = $request->agendafile->store('agenda', 'public');
            }
            $requestData = $request->all();
            $requestData['is_meeting_schedule'] = 1;
            $agenda = Agenda::create($requestData);

            if ($request->has('goshwara_id')) {
                for ($i = 0; $i < count($request->goshwara_id); $i++) {
                    AssignGoshwaraToAgenda::create([
                        'agenda_id' => $agenda->id,
                        'goshwara_id' => $request->goshwara_id[$i],
                    ]);
                }

                // code to generate pdf with appended goshwara PDFs
                $agenda->load('meeting');
                $goshwaras = AssignGoshwaraToAgenda::with(['goshwara'])
                    ->where('agenda_id', $agenda->id)->get();

                // Generate main agenda PDF
                $pdf = PDF::loadView('agenda.pdf2', compact('agenda', 'goshwaras'));
                $filename = 'agenda-'.time().'.pdf';
                $tempAgendaPdf = storage_path('app/temp_agenda_'.time().'.pdf');

                // Save temporary agenda PDF
                file_put_contents($tempAgendaPdf, $pdf->output());

                // Get all goshwara PDF paths
                $goshwaraPaths = [];
                foreach ($goshwaras as $goshwara) {
                    if ($goshwara->goshwara && $goshwara->goshwara->file) {
                        // Check both storage/app/public and storage/app paths
                        $goshwaraPath = storage_path('app/public/'.$goshwara->goshwara->file);
                        if (! file_exists($goshwaraPath)) {
                            $goshwaraPath = storage_path('app/'.$goshwara->goshwara->file);
                        }
                        if (file_exists($goshwaraPath) && strtolower(pathinfo($goshwaraPath, PATHINFO_EXTENSION)) === 'pdf') {
                            $goshwaraPaths[] = $goshwaraPath;
                        }
                    }
                }

                // Merge PDFs if there are goshwara PDFs
                if (! empty($goshwaraPaths)) {
                    try {
                        $pdfMerger = new PDFMerger();

                        // Add agenda PDF
                        $pdfMerger->addPDF($tempAgendaPdf, 'all');

                        // Add goshwara PDFs
                        foreach ($goshwaraPaths as $goshwaraPath) {
                            $pdfMerger->addPDF($goshwaraPath, 'all');
                        }

                        // Merge and save
                        $finalPdfPath = storage_path('app/public/pdf/'.$filename);
                        $pdfMerger->merge('file', $finalPdfPath);

                    } catch (\Exception $e) {
                        Log::error('PDF Merge Error: '.$e->getMessage());
                        // Fallback: save only agenda PDF
                        Storage::disk('public')->put('pdf/'.$filename, file_get_contents($tempAgendaPdf));
                    }
                } else {
                    // No goshwara PDFs, save only agenda PDF
                    Storage::disk('public')->put('pdf/'.$filename, file_get_contents($tempAgendaPdf));
                }

                // Clean up temporary file
                if (file_exists($tempAgendaPdf)) {
                    unlink($tempAgendaPdf);
                }

                Agenda::where('id', $agenda->id)->update([
                    'pdf' => 'pdf/'.$filename,
                ]);
                // end of code to generate pdf
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            dd($e);
            Log::info($e);
            DB::rollback();

            return false;
        }
    }

    public function edit($id)
    {
        return Agenda::find($id);
    }

    public function update($request, $id)
    {
        DB::beginTransaction();
        try {
            $agenda = Agenda::find($id);
            $file = $agenda->file;
            if ($request->hasFile('agendafile')) {
                if ($agenda->file != '') {
                    if (Storage::exists($agenda->file)) {
                        Storage::delete($agenda->file);
                    }
                }
                $file = $request->agendafile->store('agenda', 'public');
            }
            $request['file'] = $file;
            $agenda->update($request->all());

            if (isset($request->goshwara_id)) {
                Goshwara::whereHas('assignGoshwaraToAgenda', function ($q) use ($id) {
                    $q->where('agenda_id', $id);
                })->update([
                    'is_mayor_selected' => 0,
                    'selected_datetime' => null,
                    'selected_by' => null,
                ]);

                AssignGoshwaraToAgenda::where('agenda_id', $id)->delete();
                for ($i = 0; $i < count($request->goshwara_id); $i++) {
                    AssignGoshwaraToAgenda::create([
                        'agenda_id' => $id,
                        'goshwara_id' => $request->goshwara_id[$i],
                    ]);

                    if (Auth::user()->roles[0]->name == 'Mayor') {
                        Goshwara::where('id', $request->goshwara_id[$i])->update([
                            'is_mayor_selected' => 1,
                            'selected_datetime' => date('Y-m-d H:i:s'),
                            'selected_by' => Auth::user()->id,
                        ]);
                    }
                }

                $goshwaras = AssignGoshwaraToAgenda::with(['goshwara'])
                    ->where('agenda_id', $id)
                    ->get();

                if (Auth::user()->roles[0]->name == 'Mayor') {
                    Agenda::where('id', $id)->update(['is_mayor_finalised' => 1]);

                    // Auto-create schedule meeting when Mayor finalizes agenda
                    // Generate unique_id based on meeting name and count
                    $meetingCount = ScheduleMeeting::where('meeting_id', $agenda->meeting_id)->count() + 1;
                    $meetingName = $agenda->meeting->name ?? 'Meeting';
                    $uniqueId = $meetingName.' क्र. '.$meetingCount;

                    $scheduleMeeting = ScheduleMeeting::create([
                        'agenda_id' => $id,
                        'meeting_id' => $agenda->meeting_id,
                        'place' => $agenda->place,
                        'date' => $agenda->date,
                        'time' => $agenda->time,
                        'datetime' => $agenda->date.' '.$agenda->time,
                        'unique_id' => $uniqueId,
                        'is_meeting_reschedule' => 0,
                        'is_meeting_completed' => 0,
                    ]);

                    // Update parent_id to self
                    ScheduleMeeting::where('id', $scheduleMeeting->id)->update(['parent_id' => $scheduleMeeting->id]);

                    // Assign departments from goshwaras to schedule meeting
                    $departments = [];
                    foreach ($goshwaras as $goshwara) {
                        if ($goshwara->goshwara && $goshwara->goshwara->department_id) {
                            if (! in_array($goshwara->goshwara->department_id, $departments)) {
                                $departments[] = $goshwara->goshwara->department_id;
                                \App\Models\AssignScheduleMeetingDepartment::create([
                                    'schedule_meeting_id' => $scheduleMeeting->id,
                                    'department_id' => $goshwara->goshwara->department_id,
                                ]);
                            }
                        }
                    }

                    // Mark agenda as scheduled
                    Agenda::where('id', $id)->update(['is_meeting_schedule' => 1]);
                }

                // code to generate pdf with appended goshwara PDFs
                $agenda->load('meeting');
                $goshwaras = AssignGoshwaraToAgenda::with(['goshwara'])
                    ->where('agenda_id', $agenda->id)->get();

                // Generate main agenda PDF

                $pdf = PDF::loadView('agenda.pdf2', compact('agenda', 'goshwaras'));

                $pdfName = $agenda->id.'-'.time().'.pdf';
                $tempAgendaPdf = storage_path('app/temp_agenda_'.time().'.pdf');

                // Save temporary agenda PDF
                //dd($pdf->output());
                file_put_contents($tempAgendaPdf, $pdf->output());

                // Get all goshwara PDF paths
                $goshwaraPaths = [];
                foreach ($goshwaras as $goshwara) {
                    if ($goshwara->goshwara && $goshwara->goshwara->file) {
                        // Check both storage/app/public and storage/app paths
                        $goshwaraPath = storage_path('app/public/'.str_replace('/', DIRECTORY_SEPARATOR, trim($goshwara->goshwara->file)));

                        if (! file_exists($goshwaraPath)) {

                            $goshwaraPath = storage_path('app/'.str_replace('/', DIRECTORY_SEPARATOR, trim($goshwara->goshwara->file)));

                        }
                        //dd($goshwaraPath);
                        if (file_exists($goshwaraPath)) {

                            $extension = strtolower(pathinfo($goshwaraPath, PATHINFO_EXTENSION));

                            if ($extension === 'pdf') {
                                $goshwaraPaths[] = $goshwaraPath;
                            }
                        }

                    }
                }

                // Merge PDFs if there are goshwara PDFs

                if (! empty($goshwaraPaths)) {
                    try {
                        $pdfMerger = new PDFMerger();

                        // Add agenda PDF
                        $pdfMerger->addPDF($tempAgendaPdf, 'all');

                        // Add goshwara PDFs

                        foreach ($goshwaraPaths as $goshwaraPath) {

                            $pdfMerger->addPDF($goshwaraPath, 'all');

                        }

                        // Merge and save
                        $finalPdfPath = storage_path('app/public/pdf/'.$pdfName);
                        //dd($finalPdfPath);
                        $pdfMerger->merge('file', $finalPdfPath);

                    } catch (\Exception $e) {

                        Log::error('PDF Merge Error: '.$e->getMessage());
                        // Fallback: save only agenda PDF
                        Storage::disk('public')->put('pdf/'.$pdfName, file_get_contents($tempAgendaPdf));
                    }
                } else {
                    //dd(1);
                    // No goshwara PDFs, save only agenda PDF
                    Storage::disk('public')->put('pdf/'.$pdfName, file_get_contents($tempAgendaPdf));
                }

                // Clean up temporary file
                if (file_exists($tempAgendaPdf)) {
                    unlink($tempAgendaPdf);
                }

                Agenda::where('id', $agenda->id)->update([
                    'pdf' => 'pdf/'.$pdfName,
                ]);
                // end of code to generate pdf
            }

            DB::commit();

            return true;
        } catch (\Exception $e) {
            dd($e);
            Log::info($e);
            DB::rollback();

            return false;
        }
    }

    public function destroy($id)
    {
        try {
            DB::beginTransaction();

            AssignGoshwaraToAgenda::where('agenda_id', $id)->delete();
            $agenda = Agenda::find($id);
            if ($agenda->file != '') {
                if (Storage::exists($agenda->file)) {
                    Storage::delete($agenda->file);
                }

                if (Storage::exists($agenda->pdf)) {
                    Storage::delete($agenda->pdf);
                }
            }

            $agenda->delete();
            DB::commit();

            return true;
        } catch (\Exception $e) {
            Log::info($e);
            DB::rollback();

            return false;
        }
    }
}
