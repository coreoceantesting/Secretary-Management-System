<x-admin.layout>
    <x-slot name="title">Pending Agenda Approvals(प्रलंबित अजेंडा मंजूरी)</x-slot>
    <x-slot name="heading">Pending Agenda Approvals(प्रलंबित अजेंडा मंजूरी)</x-slot>

    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="buttons-datatables" class="table table-bordered nowrap align-middle" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Sr no.</th>
                                    <th>Meeting</th>
                                    <th>Meeting No.</th>
                                    <th>Agenda Subject</th>
                                    <th>Date</th>
                                    <th>Time</th>
                                    <th>Meeting Venue</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($agendas as $agenda)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $agenda->meeting?->name }}</td>
                                        <td>{{ $agenda->latestScheduleMeeting?->unique_id }}</td>
                                        <td>{{ $agenda->subject }}</td>
                                        <td>{{ date('d-m-Y', strtotime($agenda->date)) }}</td>
                                        <td>{{ date('h:i A', strtotime($agenda->time)) }}</td>
                                        <td>{{ $agenda->place }}</td>
                                        <td>
                                            <button class="approve-agenda btn btn-success btn-sm px-2 py-1" data-id="{{ $agenda->id }}" title="Approve Agenda">
                                                <i class="fa fa-check"></i> Approve
                                            </button>
                                            <button class="reject-agenda btn btn-danger btn-sm px-2 py-1" data-id="{{ $agenda->id }}" title="Reject Agenda">
                                                <i class="fa fa-times"></i> Reject
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center">No pending agendas for approval</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

</x-admin.layout>

<script>
    $(document).on('click', '.approve-agenda', function() {
        var agendaId = $(this).data('id');
        
        swal({
            title: "Are you sure?",
            text: "Do you want to approve this agenda?",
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
                                    window.location.reload();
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

    $(document).on('click', '.reject-agenda', function() {
        var agendaId = $(this).data('id');
        
        swal({
            title: "Are you sure?",
            text: "Do you want to reject this agenda? It will be sent back for revision.",
            icon: "warning",
            buttons: ["Cancel", "Confirm"]
        })
        .then((confirmed) => {
            if (confirmed) {
                $.ajax({
                    url: '{{ route('agenda-approval.reject', ':id') }}'.replace(':id', agendaId),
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
                                    window.location.reload();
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
