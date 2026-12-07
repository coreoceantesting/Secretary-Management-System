<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Agenda;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AgendaApprovalController extends Controller
{
    public function pendingAgendas()
    {
        $user = Auth::user();
        $agendas = collect();

        if ($user->hasRole('Head Clerk')) {
            $agendas = Agenda::where('is_meeting_schedule', 1)
                ->where('is_head_clerk_approved', 0)
                ->with(['meeting', 'latestScheduleMeeting'])
                ->latest()
                ->get();
        } elseif ($user->hasRole('Office Superintendent')) {
            $agendas = Agenda::where('is_meeting_schedule', 1)
                ->where('is_head_clerk_approved', 1)
                ->where('is_office_superintendent_approved', 0)
                ->with(['meeting', 'latestScheduleMeeting'])
                ->latest()
                ->get();
        } elseif ($user->hasRole('Deputy Secretary')) {
            $agendas = Agenda::where('is_meeting_schedule', 1)
                ->where('is_office_superintendent_approved', 1)
                ->where('is_deputy_secretary_approved', 0)
                ->with(['meeting', 'latestScheduleMeeting'])
                ->latest()
                ->get();
        } elseif ($user->hasRole('Secretary')) {
            $agendas = Agenda::where('is_meeting_schedule', 1)
                ->where('is_deputy_secretary_approved', 1)
                ->where('is_secretary_approved', 0)
                ->with(['meeting', 'latestScheduleMeeting'])
                ->latest()
                ->get();
        } elseif ($user->hasRole('Mayor')) {
            $agendas = Agenda::where('is_secretary_approved', 1)
                ->where('is_mayor_finalised', 0)
                ->with(['meeting', 'latestScheduleMeeting'])
                ->latest()
                ->get();
        }

        return view('agenda.pending-approvals')->with([
            'agendas' => $agendas
        ]);
    }

    public function approve($id)
    {
        try {
            DB::beginTransaction();
            $user = Auth::user();
            $agenda = Agenda::find($id);

            if (!$agenda) {
                return response()->json(['error' => 'Agenda not found']);
            }

            if ($user->hasRole('Head Clerk')) {
                if ($agenda->is_head_clerk_approved) {
                    return response()->json(['error' => 'Already approved by Head Clerk']);
                }
                $agenda->update([
                    'is_head_clerk_approved' => 1,
                    'head_clerk_approved_datetime' => now()
                ]);
            } elseif ($user->hasRole('Office Superintendent')) {
                if ($agenda->is_office_superintendent_approved) {
                    return response()->json(['error' => 'Already approved by Office Superintendent']);
                }
                $agenda->update([
                    'is_office_superintendent_approved' => 1,
                    'office_superintendent_approved_datetime' => now()
                ]);
            } elseif ($user->hasRole('Deputy Secretary')) {
                if ($agenda->is_deputy_secretary_approved) {
                    return response()->json(['error' => 'Already approved by Deputy Secretary']);
                }
                $agenda->update([
                    'is_deputy_secretary_approved' => 1,
                    'deputy_secretary_approved_datetime' => now()
                ]);
            } elseif ($user->hasRole('Secretary')) {
                if ($agenda->is_secretary_approved) {
                    return response()->json(['error' => 'Already approved by Secretary']);
                }
                $agenda->update([
                    'is_secretary_approved' => 1,
                    'secretary_approved_datetime' => now()
                ]);
            } elseif ($user->hasRole('Mayor')) {
                if ($agenda->is_mayor_finalised) {
                    return response()->json(['error' => 'Already approved by Mayor']);
                }
                $agenda->update([
                    'is_mayor_finalised' => 1,
                    'is_meeting_scheduled' => 1,
                    'mayor_view_datetime' => now()
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Agenda approved successfully!']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Something went wrong: ' . $e->getMessage()]);
        }
    }

    public function view($id)
    {
        $user = Auth::user();
        $agenda = Agenda::with(['meeting', 'latestScheduleMeeting', 'assignGoshwaraToAgenda.goshwara.department'])->find($id);

        if (!$agenda) {
            abort(404);
        }

        $nextRole = $this->getNextRole($user);

        return view('agenda.view-for-approval')->with([
            'agenda' => $agenda,
            'nextRole' => $nextRole
        ]);
    }

    private function getNextRole($user)
    {
        if ($user->hasRole('Head Clerk')) {
            return 'Office Superintendent';
        } elseif ($user->hasRole('Office Superintendent')) {
            return 'Deputy Secretary';
        } elseif ($user->hasRole('Deputy Secretary')) {
            return 'Secretary';
        } elseif ($user->hasRole('Secretary')) {
            return 'Mayor';
        } elseif ($user->hasRole('Mayor')) {
            return 'Final Approval';
        }
        return 'Unknown';
    }

    public function forward($id)
    {
        try {
            DB::beginTransaction();
            $user = Auth::user();
            $agenda = Agenda::find($id);

            if (!$agenda) {
                return response()->json(['error' => 'Agenda not found']);
            }

            if ($user->hasRole('Head Clerk')) {
                $agenda->update([
                    'is_head_clerk_approved' => 0,
                    'head_clerk_approved_datetime' => null
                ]);
            } elseif ($user->hasRole('Office Superintendent')) {
                $agenda->update([
                    'is_office_superintendent_approved' => 0,
                    'office_superintendent_approved_datetime' => null
                ]);
            } elseif ($user->hasRole('Deputy Secretary')) {
                $agenda->update([
                    'is_deputy_secretary_approved' => 0,
                    'deputy_secretary_approved_datetime' => null
                ]);
            } elseif ($user->hasRole('Secretary')) {
                $agenda->update([
                    'is_secretary_approved' => 0,
                    'secretary_approved_datetime' => null
                ]);
            } elseif ($user->hasRole('Mayor')) {
                $agenda->update([
                    'is_mayor_finalised' => 0,
                    'mayor_view_datetime' => null
                ]);
            }

            DB::commit();
            return response()->json(['success' => 'Agenda forwarded successfully!']);
        } catch (\Exception $e) {
            DB::rollback();
            return response()->json(['error' => 'Something went wrong: ' . $e->getMessage()]);
        }
    }
}


