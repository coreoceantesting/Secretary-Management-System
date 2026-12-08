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
                                    <th>Meeting Committee</th>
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
                                            <a href="{{ route('agenda-approval.view', $agenda->id) }}" class="btn btn-info btn-sm px-2 py-1" title="View Agenda">
                                                <i class="fa fa-eye"></i> View
                                            </a>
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

