<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\AssignGoshwaraToAgenda;
use App\Models\ScheduleMeeting;

class Agenda extends Model
{
    use HasFactory;

    protected $fillable = ['is_meeting_schedule', 'meeting_id', 'subject', 'meeting_no', 'previous_meeting_minutes', 'file', 'pdf', 'date', 'time', 'place', 'is_mayor_finalised', 'mayor_view_datetime', 'is_head_clerk_approved', 'head_clerk_approved_datetime', 'is_office_superintendent_approved', 'office_superintendent_approved_datetime', 'is_deputy_secretary_approved', 'deputy_secretary_approved_datetime', 'is_secretary_approved', 'secretary_approved_datetime', 'is_meeting_scheduled'];

    public function assignGoshwaraToAgenda()
    {
        return $this->hasMany(AssignGoshwaraToAgenda::class, 'agenda_id', 'id')
            ->orderBy('sequence_no');
    }

    public function meeting()
    {
        return $this->belongsTo(Meeting::class, 'meeting_id', 'id');
    }

    public function scheduleMeeting()
    {
        return $this->hasMany(ScheduleMeeting::class, 'agenda_id', 'id');
    }

    public function latestScheduleMeeting()
    {
        return $this->hasOne(ScheduleMeeting::class, 'agenda_id', 'id')->latest();
    }
}
