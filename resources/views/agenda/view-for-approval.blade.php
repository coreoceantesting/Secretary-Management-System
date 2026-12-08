<x-admin.layout>
    <x-slot name="title">View Agenda for Approval</x-slot>
    <x-slot name="heading">View Agenda for Approval</x-slot>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <h5 class="card-title">Agenda Details</h5>
                        </div>
                        <div class="col-md-6 text-end">
                            <a href="{{ route('agenda-approval.pending') }}" class="btn btn-secondary btn-sm">
                                <i class="fa fa-arrow-left"></i> Back
                            </a>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Meeting Committee:</strong> {{ $agenda->meeting?->name }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Meeting No.:</strong> {{ $agenda->latestScheduleMeeting?->unique_id }}</p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Subject:</strong> {{ $agenda->subject }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Date:</strong> {{ date('d-m-Y', strtotime($agenda->date)) }}</p>
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6">
                            <p><strong>Time:</strong> {{ date('h:i A', strtotime($agenda->time)) }}</p>
                        </div>
                        <div class="col-md-6">
                            <p><strong>Meeting Venue:</strong> {{ $agenda->place }}</p>
                        </div>
                    </div>

                    @if ($agenda->file)
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <p><strong>Attached File:</strong> 
                                    <a href="{{ asset('storage/' . $agenda->file) }}" target="_blank" class="btn btn-sm btn-info">
                                        <i class="fa fa-download"></i> Download
                                    </a>
                                </p>
                            </div>
                        </div>
                    @endif

                    @if ($agenda->assignGoshwaraToAgenda->count() > 0)
                        <div class="row mb-3">
                            <div class="col-md-12">
                                <h6 class="card-subtitle mb-2">Associated Goshwaras</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Sr No.</th>
                                                <th>Goshwara No.</th>
                                                <th>Department</th>
                                                <th>Subject</th>
                                                <th>Goshwara Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($agenda->assignGoshwaraToAgenda as $goshwara)
                                                <tr>
                                                    <td>{{ $loop->iteration }}</td>
                                                    <td>{{ $goshwara->goshwara?->goshwara_no }}</td>
                                                    <td>{{ $goshwara->goshwara?->department?->name }}</td>
                                                    <td>{{ $goshwara->goshwara?->subject }}</td>
                                                    <td>
                                                        @if(($goshwara->goshwara?->status ?? 'pending') == 'closed')
                                                            Closed (samapt)
                                                        @elseif(($goshwara->goshwara?->status ?? 'pending') == 'suspended')
                                                            Suspended (stagit)
                                                        @else
                                                            Pending
                                                        @endif
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif

                    <hr>

                    <div class="row mb-3">
                        <div class="col-md-12">
                            <h6 class="card-subtitle mb-3">Approval Status</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <p>
                                        <strong>Head Clerk:</strong>
                                        @if ($agenda->is_head_clerk_approved)
                                            <span class="badge bg-success">Approved</span>
                                            <small class="text-muted">{{ $agenda->head_clerk_approved_datetime }}</small>
                                        @else
                                            <span class="badge bg-warning">Pending</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p>
                                        <strong>Office Superintendent:</strong>
                                        @if ($agenda->is_office_superintendent_approved)
                                            <span class="badge bg-success">Approved</span>
                                            <small class="text-muted">{{ $agenda->office_superintendent_approved_datetime }}</small>
                                        @else
                                            <span class="badge bg-warning">Pending</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <p>
                                        <strong>Deputy Secretary:</strong>
                                        @if ($agenda->is_deputy_secretary_approved)
                                            <span class="badge bg-success">Approved</span>
                                            <small class="text-muted">{{ $agenda->deputy_secretary_approved_datetime }}</small>
                                        @else
                                            <span class="badge bg-warning">Pending</span>
                                        @endif
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <p>
                                        <strong>Secretary:</strong>
                                        @if ($agenda->is_secretary_approved)
                                            <span class="badge bg-success">Approved</span>
                                            <small class="text-muted">{{ $agenda->secretary_approved_datetime }}</small>
                                        @else
                                            <span class="badge bg-warning">Pending</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <p>
                                        <strong>Mayor:</strong>
                                        @if ($agenda->is_mayor_finalised)
                                            <span class="badge bg-success">Approved</span>
                                            <small class="text-muted">{{ $agenda->mayor_view_datetime }}</small>
                                        @else
                                            <span class="badge bg-warning">Pending</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="row">
                        <div class="col-md-12">
                            @if (!Auth::user()->hasRole('Mayor'))
                                <h6 class="card-subtitle mb-3">Next Role: <strong>{{ $nextRole }}</strong></h6>
                            @endif
                            @if (Auth::user()->hasRole('Mayor'))
                                <button class="approve-forward-agenda btn btn-success btn-sm px-3 py-2" data-id="{{ $agenda->id }}" title="Approve Agenda">
                                    <i class="fa fa-check"></i> Approve
                                </button>
                            @else
                                <button class="approve-forward-agenda btn btn-success btn-sm px-3 py-2" data-id="{{ $agenda->id }}" title="Approve and Forward">
                                    <i class="fa fa-check"></i> Approve and Forward to {{ $nextRole }}
                                </button>
                            @endif
                            <a href="{{ route('agenda-approval.pending') }}" class="btn btn-secondary btn-sm px-3 py-2">
                                <i class="fa fa-times"></i> Cancel
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-admin.layout>

<script>
    $(document).on('click', '.approve-forward-agenda', function() {
        var agendaId = $(this).data('id');
        
        swal({
            title: "Are you sure?",
            text: "Do you want to approve and forward this agenda?",
            icon: "info",
            buttons: ["Cancel", "Confirm"]
        })
        .then((confirmed) => {
            if (confirmed) {
                $.ajax({
                    url: '{{ route('agenda-approval.approve', ':id') }}'.replace(':id', agendaId),
                    type: 'POST',
                    data: {
                        '_token': "{{ csrf_token() }}"
                    },
                    beforeSend: function() {
                        $('#preloader').css('opacity', '0.5');
                        $('#preloader').css('visibility', 'visible');
                    },
                    success: function(data) {
                        if (!data.error) {
                            swal("Success!", data.success, "success")
                                .then((action) => {
                                    window.location.href = '{{ route('agenda-approval.pending') }}';
                                });
                        } else {
                            swal("Error!", data.error, "error");
                        }
                    },
                    error: function(error) {
                        swal("Error!", "Something went wrong", "error");
                    },
                    complete: function() {
                        $('#preloader').css('opacity', '0');
                        $('#preloader').css('visibility', 'hidden');
                    }
                });
            }
        });
    });
</script>
