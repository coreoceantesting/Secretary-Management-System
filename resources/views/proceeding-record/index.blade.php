<x-admin.layout>
    <x-slot name="title">Proceeding Records(कार्यवाही रेकॉर्ड)</x-slot>
    <x-slot name="heading">Proceeding Records(कार्यवाही रेकॉर्ड)</x-slot>
    {{-- <x-slot name="subheading">Test</x-slot> --}}


    <!-- Add Form -->
    <div class="row" id="addContainer" style="display:none;">
        <div class="col-sm-12">
            <div class="card">
                <form class="theme-form" name="addForm" id="addForm" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="meeting_id" id="meetingId">
                    <input type="hidden" name="schedule_meeting_id" id="scheduleMeetingId">
                    <input type="hidden" name="record_id" id="recordId">

                    <div class="card-header">
                        <h4 class="card-title" id="formTitle">Upload Proceeding Record(कार्यवाही रेकॉर्ड अपलोड करा)</h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 row">
                            <div class="col-md-6">
                                <label class="col-form-label">Meeting</label>
                                <div id="selectedMeetingName" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-6">
                                <label class="col-form-label">Schedule Meeting</label>
                                <div id="selectedScheduleMeeting" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label" for="date">Date(तारीख) <span class="text-danger">*</span></label>
                                <input class="form-control" id="date" name="date" max="9999-12-31" type="date" placeholder="Enter date" value="{{ date('Y-m-d') }}" readonly>
                                <span class="text-danger is-invalid date_err"></span>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label" for="time">Time(वेळ) <span class="text-danger">*</span></label>
                                <input class="form-control" id="time" name="time" type="time" placeholder="Enter time" value="{{ date('H:i:s') }}" readonly>
                                <span class="text-danger is-invalid time_err"></span>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label" for="remark">Remark(शेरा) <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="remark" name="remark" placeholder="Enter remark" required></textarea>
                                <span class="text-danger is-invalid remark_err"></span>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label" for="uploadfile">Upload Proceeding Record(अपलोड कार्यवाही फाइल) <span class="text-danger" id="uploadRequired">*</span></label>
                                <input class="form-control" id="uploadfile" name="uploadfile" type="file" required>
                                <a id="currentFile" class="btn btn-sm btn-outline-primary mt-2 d-none" target="_blank">Current file</a>
                                <span class="text-danger is-invalid uploadfile_err"></span>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" id="addSubmit">Upload</button>
                        <button type="button" class="btn btn-secondary" id="cancelForm">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>





    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                @can('proceeding-record.create')
                <div class="card-header">
                    <div class="row">
                        <div class="col-sm-6">
                            <div class="">
                                {{-- <button id="addToTable" class="btn btn-primary">Add <i class="fa fa-plus"></i></button>
                                <button id="btnCancel" class="btn btn-danger" style="display:none;">Cancel</button> --}}
                            </div>
                        </div>
                    </div>
                </div>
                @endcan
                <div class="card-body">
                    <div class="table-responsive">
                        <table id="buttons-datatables" class="table table-bordered nowrap align-middle" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Sr no.</th>
                                    <th>Meeting Name</th>
                                    <th>Meeting No.</th>
                                    <th>Agenda</th>
                                    <th>Meeting Date</th>
                                    <th>Proceeding Record</th>
                                    @canany(['proceeding-record.show', 'proceeding-record.create'])<th>Action</th>@endcanany
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($scheduleMeetings as $scheduleMeeting)
                                    @php $proceedingRecord = $scheduleMeeting->proceedingRecord; @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $scheduleMeeting->meeting?->name ?? '-' }}</td>
                                        <td>{{ $scheduleMeeting->unique_id ?? '-' }}</td>
                                        <td>{{ $scheduleMeeting->agenda?->subject ?? '-' }}</td>
                                        <td>{{ $scheduleMeeting->date ? date('d-m-Y', strtotime($scheduleMeeting->date)) : '-' }}</td>
                                        <td>
                                            @if($proceedingRecord)
                                                @if($proceedingRecord->file)
                                                    <a href="{{ asset('storage/'.$proceedingRecord->file) }}" class="btn btn-sm btn-primary" target="_blank">View File</a>
                                                @else
                                                    -
                                                @endif
                                            @else
                                                <span class="text-muted">Not uploaded</span>
                                            @endif
                                        </td>
                                        @canany(['proceeding-record.show', 'proceeding-record.create'])
                                        <td>
                                            @if($proceedingRecord)
                                                @can('proceeding-record.show')
                                                    <a href="{{ route('proceeding-record.show', $proceedingRecord->id) }}" class="btn btn-sm btn-primary px-2 py-1">View</a>
                                                    <a href="{{ route('proceeding-record.pdf', $proceedingRecord->id) }}" class="btn btn-sm btn-info px-2 py-1" target="_blank">PDF</a>
                                                @endcan
                                                @can('proceeding-record.create')
                                                    <button type="button" class="btn btn-sm btn-warning edit-proceeding-record"
                                                        data-record-id="{{ $proceedingRecord->id }}"
                                                        data-meeting-id="{{ $scheduleMeeting->meeting_id }}"
                                                        data-schedule-id="{{ $scheduleMeeting->id }}"
                                                        data-meeting-name="{{ $scheduleMeeting->meeting?->name }}"
                                                        data-meeting-no="{{ $scheduleMeeting->unique_id }}"
                                                        data-date="{{ $proceedingRecord->date }}"
                                                        data-time="{{ $proceedingRecord->time }}"
                                                        data-remark="{{ $proceedingRecord->remark }}"
                                                        data-file="{{ $proceedingRecord->file }}">Edit</button>
                                                @endcan
                                            @else
                                                @can('proceeding-record.create')
                                                    <button type="button" class="btn btn-sm btn-success upload-proceeding-record"
                                                        data-meeting-id="{{ $scheduleMeeting->meeting_id }}"
                                                        data-schedule-id="{{ $scheduleMeeting->id }}"
                                                        data-meeting-name="{{ $scheduleMeeting->meeting?->name }}"
                                                        data-meeting-no="{{ $scheduleMeeting->unique_id }}"
                                                        data-date="{{ date('Y-m-d') }}"
                                                        data-time="{{ date('H:i') }}">Upload</button>
                                                @endcan
                                            @endif
                                        </td>
                                        @endcan
                                    </tr>
                                @endforeach
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>




</x-admin.layout>



<script>
    const proceedingRecordStoreUrl = "{{ route('proceeding-record.store') }}";
    const proceedingRecordUpdateUrl = "{{ route('proceeding-record.update', ':id') }}";
    const proceedingRecordFileBase = @json(asset('storage'));

    function openProceedingRecordForm(button, isEditing) {
        const data = button.dataset;
        const form = document.getElementById('addForm');
        form.reset();

        $('#meetingId').val(data.meetingId);
        $('#scheduleMeetingId').val(data.scheduleId);
        $('#recordId').val(isEditing ? data.recordId : '');
        $('#selectedMeetingName').text(data.meetingName || '-');
        $('#selectedScheduleMeeting').text(data.meetingNo || '-');
        $('#date').val(data.date || '');
        $('#time').val((data.time || '').substring(0, 5));
        $('#remark').val(isEditing ? data.remark : '');
        $('#uploadfile').prop('required', !isEditing).val('');
        $('#uploadRequired').toggle(!isEditing);

        if (isEditing && data.file) {
            $('#currentFile')
                .attr('href', proceedingRecordFileBase + '/' + data.file)
                .removeClass('d-none');
        } else {
            $('#currentFile').addClass('d-none').attr('href', '#');
        }

        if (isEditing) {
            form.action = proceedingRecordUpdateUrl.replace(':id', data.recordId);
            $('#formTitle').text('Edit Proceeding Record');
            $('#addSubmit').text('Update');
        } else {
            form.action = proceedingRecordStoreUrl;
            $('#formTitle').text('Upload Proceeding Record');
            $('#addSubmit').text('Upload');
        }

        $('#addContainer').show();
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    $(document).on('click', '.upload-proceeding-record', function() {
        openProceedingRecordForm(this, false);
    });

    $(document).on('click', '.edit-proceeding-record', function() {
        openProceedingRecordForm(this, true);
    });

    $('#cancelForm').on('click', function() {
        $('#addContainer').hide();
        $('#addForm')[0].reset();
        $('#recordId').val('');
        $('#uploadfile').prop('required', true);
        $('#uploadRequired').show();
        $('#currentFile').addClass('d-none').attr('href', '#');
    });

    $("#addForm").submit(function(e) {
        e.preventDefault();
        $("#addSubmit").prop('disabled', true);

        const isEditing = Boolean($('#recordId').val());
        const formdata = new FormData(this);
        if (isEditing) {
            formdata.append('_method', 'PUT');
        }

        $.ajax({
            url: this.action,
            type: 'POST',
            data: formdata,
            contentType: false,
            processData: false,
            dataType: 'json',
            beforeSend: function()
            {
                $('#preloader').css('opacity', '0.5');
                $('#preloader').css('visibility', 'visible');
            },
            success: function(data)
            {
                $("#addSubmit").prop('disabled', false);
                if (data && data.success)
                    swal("Successful!", data.success, "success")
                        .then((action) => {
                            window.location.href = '{{ route('proceeding-record.index') }}';
                        });
                else
                    swal("Error!", data && data.error ? data.error : "Unexpected response from the server.", "error");

            },
            error: function(xhr) {
                $("#addSubmit").prop('disabled', false);
                if (xhr.status === 422) {
                    resetErrors();
                    printErrMsg(xhr.responseJSON.errors);
                } else {
                    swal("Error!", xhr.responseJSON && xhr.responseJSON.error ? xhr.responseJSON.error : "Something went wrong. Please try again.", "error");
                }
                $('#preloader').css('opacity', '0');
                $('#preloader').css('visibility', 'hidden');
            },
            complete: function() {
                $('#preloader').css('opacity', '0');
                $('#preloader').css('visibility', 'hidden');
            },
        });

    });
</script>
