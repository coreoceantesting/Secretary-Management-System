<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Repository\AgendaRepository;
use App\Http\Requests\AgendaRequest;
use Illuminate\Support\Facades\Auth;
use App\Models\Agenda;
use App\Models\Meeting;
use PDF;

class AgendaController extends Controller
{
    protected $agendaRepository;

    public function __construct(AgendaRepository $agendaRepository)
    {
        $this->agendaRepository = $agendaRepository;
    }

    public function index()
    {
        $agendas = $this->agendaRepository->index();

        $meetings = $this->agendaRepository->getMeetingsNotAssignGoshwara();

        // Load latest schedule meeting with proceeding record and tharav relationships
        $agendas->load(['latestScheduleMeeting.proceedingRecord', 'latestScheduleMeeting.tharav']);

        return view('agenda.index')->with([
            'agendas' => $agendas,
            'meetings' => $meetings
        ]);
    }

    public function selectMeeting(Request $request)
    {
        if ($request->ajax()) {
            $goshwarasData = $this->agendaRepository->getAddNotAssignedGoshwara($request->meeting_id);
           // dd($goshwarasData);

            if ($goshwarasData) {
                // $goshwaras = [];
                // foreach ($goshwarasData as $category => $items) {
                //     foreach ($items as $item) {
                //         $item->category = $category;
                //         $goshwaras[] = $item;
                //     }
                // }
                return response()->json(['goshwaras' => $goshwarasData]);
            } else {
                return response()->json(['error' => 'Something went wrong please try again']);
            }
        }
    }

    public function store(AgendaRequest $request)
    {
        $agenda = $this->agendaRepository->store($request);

        if ($agenda) {
            return response()->json(['success' => 'Agenda created successfully!']);
        } else {
            return response()->json(['error' => 'Something went wrong please try again']);
        }
    }

    public function edit($id)
    {
        $agenda = $this->agendaRepository->edit($id);

        $goshwaras = $this->agendaRepository->getAssignedGoshwaraById($id, $agenda->meeting_id);
        $notAssignedGoshwaras = $this->agendaRepository->getNotAssignedGoshwara($agenda->meeting_id);

        $goshwaraHtml = '';
        foreach ($goshwaras as $goshwara) {
            $sequenceNo = $goshwara->assignGoshwaraToAgenda->first()?->sequence_no;
            $goshwaraStatus = match ($goshwara->status) {
                'closed' => 'Closed (samapt)',
                'suspended' => 'Suspended (stagit)',
                default => 'Pending',
            };
            $goshwaraHtml .= '<tr>
                                    <td>
                                        <input type="checkbox" name="goshwara_id[]" value="' . $goshwara->id . '" class="form-check" checked>
                                    </td>
                                    <td>
                                        <input type="number" name="sequence_no[' . $goshwara->id . ']" value="' . $sequenceNo . '" min="1" class="form-control form-control-sm goshwara-sequence" required>
                                    </td>
                                    <td>' . $goshwara?->meeting?->name . '</td>
                                    <td>' . $goshwara?->department?->name . '</td>
                                    <td>' . $goshwara->outward_no . '</td>
                                    <td>' . $goshwara->subject . '</td>
                                    <td><a href="' . asset("storage/") . $goshwara->file . '" class="btn btn-primary btn-sm">View</a></td>
                                    <td>' . $goshwaraStatus . '</td>
                                </tr>';
        }

        $nextSequenceNo = $goshwaras
            ->max(fn ($goshwara) => $goshwara->assignGoshwaraToAgenda->first()?->sequence_no)
            ?? count($goshwaras);
        foreach ($notAssignedGoshwaras as $notAssignedGoshwara) {
            $nextSequenceNo++;
            $sequenceNo = $nextSequenceNo;
            $goshwaraStatus = match ($notAssignedGoshwara->status) {
                'closed' => 'Closed (samapt)',
                'suspended' => 'Suspended (stagit)',
                default => 'Pending',
            };
            $goshwaraHtml .= '<tr>
                                    <td>
                                        <input type="checkbox" name="goshwara_id[]" value="' . $notAssignedGoshwara->id . '" class="form-check">
                                    </td>
                                    <td>
                                        <input type="number" name="sequence_no[' . $notAssignedGoshwara->id . ']" value="' . $sequenceNo . '" min="1" class="form-control form-control-sm goshwara-sequence" disabled required>
                                    </td>
                                    <td>' . $notAssignedGoshwara?->meeting?->name . '</td>
                                    <td>' . $notAssignedGoshwara?->department?->name . '</td>
                                    <td>' . $notAssignedGoshwara->outward_no . '</td>
                                    <td>' . $notAssignedGoshwara->subject . '</td>
                                    <td><a href="' . asset("storage/") . $notAssignedGoshwara->file . '" class="btn btn-primary btn-sm">View</a></td>
                                    <td>' . $goshwaraStatus . '</td>
                                </tr>';
        }

        $meetingHtml = '<option value="">Select Meeting Committe Committe</option>';
        $editMeetings = Meeting::whereHas('goshwara', function ($q) use ($id) {
            return $q->where([
                'is_sent' => 1
            ])->orWhere('meeting_id', '!=', $id);
        })->when(Auth::user()->roles[0]->name == "Clerk", function ($q) {
            return $q->where("id", Auth::user()->meeting_id);
        })->latest()->get();

        foreach ($editMeetings as $editMeeting) {
            $selected = ($agenda->meeting_id == $editMeeting->id) ? 'selected' : '';
            $meetingHtml .= '<option ' . $selected . ' value="' . $editMeeting->id . '">' . $editMeeting->name . '</option>';
        }

        if ($agenda) {
            $response = [
                'result' => 1,
                'agenda' => $agenda,
                'goshwaraHtml' => $goshwaraHtml,
                'meetingHtml' => $meetingHtml
            ];
        } else {
            $response = ['result' => 0];
        }

        return $response;
    }

    public function update(AgendaRequest $request, $id)
    {
        $agenda = $this->agendaRepository->update($request, $id);

        if ($agenda) {
            return response()->json(['success' => 'Agenda updated successfully!']);
        } else {
            return response()->json(['error' => 'Something went wrong please try again']);
        }
    }

    public function destroy($id)
    {
        $agenda = $this->agendaRepository->destroy($id);

        if ($agenda) {
            return response()->json(['success' => 'Agenda deleted successfully!']);
        } else {
            return response()->json(['error' => 'Something went wrong please try again']);
        }
    }

    public function agendaList()
    {
        $agendas = $this->agendaRepository->finalAgendaList();

        return view('agenda.list')->with([
            'agendas' => $agendas
        ]);
    }

    public function generatePdf()
    {
        $pdf = PDF::loadView('agenda.pdf');

        return $pdf->stream('document.pdf');
    }

    public function receipt(Request $request)
    {
        $agenda = Agenda::with(['assignGoshwaraToAgenda.goshwara.department'])->find($request->id);

        $pdf = PDF::loadView('agenda.receipt', compact('agenda'));

        return $pdf->stream('document.pdf');
    }
}
