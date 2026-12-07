<x-admin.layout>
    <x-slot name="title">Tharav(थराव)</x-slot>
    <x-slot name="heading">Tharav(थराव)</x-slot>
    {{-- <x-slot name="subheading">Test</x-slot> --}}


    <!-- Add Form -->
    <div class="row" id="addContainer" style="display:none;">
        <div class="col-sm-12">
            <div class="card">
                <form class="theme-form" name="Question" id="Question" enctype="multipart/form-data">
                    @csrf
                    <input type="hidden" name="goshwara_id" id="goshwaraId">

                    <div class="card-header">
                        <h4 class="card-title">Add Tharav(थराव जोडा)</h4>
                    </div>
                    <div class="card-body">
                        <div class="mb-3 row">
                            <div class="col-md-4">
                                <label class="col-form-label">Goshwara</label>
                                <div id="selectedGoshwara" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label">Meeting</label>
                                <div id="selectedMeeting" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label">Schedule Meeting</label>
                                <div id="selectedScheduleMeeting" class="form-control-plaintext"></div>
                            </div>
                            <div class="col-md-4">
                                <label class="col-form-label">Department</label>
                                <div id="selectedDepartment" class="form-control-plaintext"></div>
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
                                <label class="col-form-label" for="uploadfile">Upload Tharav File(अपलोड थराव फाइल) <span class="text-danger">*</span></label>
                                <input class="form-control" id="uploadfile" name="uploadfile" type="file" required>
                                <span class="text-danger is-invalid uploadfile_err"></span>
                            </div>
                        </div>

                    </div>
                    <div class="card-footer">
                        <button type="submit" class="btn btn-primary" id="addSubmit">Submit</button>
                        <button type="button" class="btn btn-secondary" id="cancelTharav">Cancel</button>
                    </div>
                </form>
            </div>
        </div>
    </div>





    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                @can('tharav.create')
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
                                    <th>Goshwara No.</th>
                                    <th>Goshwara Subject</th>
                                    <th>Department</th>
                                    <th>Meeting Name</th>
                                    <th>Meeting No.</th>
                                    <th>Meeting Date</th>
                                    @canany(['tharav.view', 'tharav.create'])<th>Action</th>@endcanany
                                    {{-- <th>Questions</th> --}}
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($goshwaras as $goshwara)
                                    @php
                                        $closedScheduleMeeting = $goshwara->scheduleMeetings->first();
                                        $tharav = $goshwara->tharav;
                                    @endphp
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $goshwara->outward_no ?? '-' }}</td>
                                        <td>{{ $goshwara->subject ?? '-' }}</td>
                                        <td>{{ $goshwara->department?->name ?? '-' }}</td>
                                        <td>{{ $goshwara->meeting?->name ?? '-' }}</td>
                                        <td>{{ $closedScheduleMeeting?->unique_id ?? '-' }}</td>
                                        <td>{{ $closedScheduleMeeting?->date ? date('d-m-Y', strtotime($closedScheduleMeeting->date)) : '-' }}</td>
                                        @canany(['tharav.view', 'tharav.create'])
                                        <td>
                                            @if($tharav)
                                                @can('tharav.view')
                                                    @if($tharav->file)
                                                        <a target="_blank" href="{{ asset('storage/'.$tharav->file) }}" class="btn btn-sm btn-primary">View Tharav</a>
                                                    @else
                                                        <span class="text-muted">Tharav uploaded</span>
                                                    @endif
                                                @endcan
                                            @else
                                                @can('tharav.create')
                                                    @if($closedScheduleMeeting)
                                                        <button type="button" class="btn btn-sm btn-success addTharavBtn"
                                                            data-goshwara-id="{{ $goshwara->id }}"
                                                            data-goshwara-name="{{ $goshwara->outward_no }} - {{ $goshwara->subject }}"
                                                            data-department-name="{{ $goshwara->department?->name }}"
                                                            data-meeting-name="{{ $goshwara->meeting?->name }}"
                                                            data-schedule-name="{{ $closedScheduleMeeting->unique_id }}"
                                                            data-date="{{ date('Y-m-d') }}"
                                                            data-time="{{ date('H:i') }}">Add Tharav</button>
                                                    @endif
                                                @endcan
                                            @endif
                                        </td>
                                        @endcanany
                                        {{-- <td>
                                            @if($tharav && Auth::user()->hasRole(['Home Department', 'Clerk']))
                                                <button class="btn btn-primary askQuestionBtn btn-sm" data-id="{{ $tharav->id }}">Ask Question</button>
                                            @endif
                                            @if($tharav)
                                                <button class="btn btn-success viewResponseBtn btn-sm" data-id="{{ $tharav->id }}">View Question / Response</button>
                                            @endif
                                        </td> --}}
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="9" class="text-center">No Goshwaras from closed meetings found.</td>
                                    </tr>
                                @endforelse
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>



    {{-- Add Objection Modal --}}
    <div class="modal fade" id="addQuestionModel" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form action="" id="addQuestionForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="tharav_id" id="askQuestionId">
                <div class="modal-content">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title">Question </h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body border-bottom">
                        <div class="row">
                            <div class="col-lg-6 col-sm-6 col-12">
                                <div class="mb-3">
                                    <label for="question">Question</label>
                                    <textarea name="question" class="form-control" required></textarea>
                                </div>
                            </div>

                            <div class="col-lg-6 col-sm-6 col-12">
                                <div class="mb-3">
                                    <label for="department_id">Select Department</label>
                                    <select name="department_id" class="form-select" id="department_id">
                                        <option value="">Select Department</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div class="hideFormSubmit">
                            <button class="btn btn-secondary close-modal" data-bs-dismiss="modal" type="button">Close</button>
                            <button class="btn btn-primary" id="addQuestion" type="submit">Submit</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>


    <div class="modal fade" id="addQuestionAnswerModel" role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <form action="" id="addQuestionResponseForm" enctype="multipart/form-data">
                @csrf
                <input type="hidden" name="tharav_id" id="askQuestionId">
                <div class="modal-content">
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title">Response </h5>
                        <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body border-bottom">
                        <div class="row">
                            <div class="col-12">
                                <div class="table-responsive">
                                    <table class="table table-bordered">
                                        <thead>
                                            <tr>
                                                <th>Department</th>
                                                <th>Question</th>
                                                <th>Response</th>
                                            </tr>
                                        </thead>
                                        <tbody id="questionAnswerTbody">

                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <div class="hideFormSubmit">
                            <button class="btn btn-secondary close-modal" data-bs-dismiss="modal" type="button">Close</button>
                            <button class="btn btn-primary" id="addQuestionResponse" type="submit">Submit</button>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>

</x-admin.layout>

<script>
    $(document).ready(function(){
        $('body').on('click', '.askQuestionBtn', function(){

            var model_id = $(this).attr("data-id");
            var url = "{{ route('tharav.getTharavDepartment', ":model_id") }}";
            $('#askQuestionId').val(model_id)
            $.ajax({
                url: url.replace(':model_id', model_id),
                type: 'GET',
                contentType: false,
                processData: false,
                beforeSend: function()
                {
                    $('#preloader').css('opacity', '0.5');
                    $('#preloader').css('visibility', 'visible');
                },
                success: function(data)
                {
                    $("#addSubmit").prop('disabled', false);
                    if (!data.error){
                        $('#addQuestionForm #department_id').html(data.department)
                        $('#addQuestionModel').modal('show');
                    }
                    else{
                        swal("Error!", data.error, "error");
                    }

                },
                statusCode: {
                    422: function(responseObject, textStatus, jqXHR) {
                        $("#addSubmit").prop('disabled', false);
                        resetErrors();
                        printErrMsg(responseObject.responseJSON.errors);
                        $('#preloader').css('opacity', '0');
                        $('#preloader').css('visibility', 'hidden');
                    },
                    500: function(responseObject, textStatus, errorThrown) {
                        $("#addSubmit").prop('disabled', false);
                        swal("Error occured!", "Something went wrong please try again", "error");
                        $('#preloader').css('opacity', '0');
                        $('#preloader').css('visibility', 'hidden');
                    }
                },
                error: function(xhr) {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
                complete: function() {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
            });

        });

        $("#addQuestionForm").submit(function(e) {
            e.preventDefault();
            $("#addQuestion").prop('disabled', true);
            var formdata = new FormData(this);
            //
            $.ajax({
                url: "{{ route('tharav.saveDepartmentQuestion') }}",
                type: 'POST',
                data: formdata,
                contentType: false,
                processData: false,
                beforeSend: function()
                {
                    $('#preloader').css('opacity', '0.5');
                    $('#preloader').css('visibility', 'visible');
                },
                success: function(data)
                {
                    $("#addQuestion").prop('disabled', false);
                    if (!data.error)
                        swal("Successful!", data.success, "success")
                            .then((action) => {
                                window.location.href = '{{ route('tharav.index') }}';
                            });
                    else
                        swal("Error!", data.error, "error");
                },
                statusCode: {
                    422: function(responseObject, textStatus, jqXHR) {
                        $("#addQuestion").prop('disabled', false);
                        resetErrors();
                        printErrMsg(responseObject.responseJSON.errors);
                        $('#preloader').css('opacity', '0');
	                    $('#preloader').css('visibility', 'hidden');
                    },
                    500: function(responseObject, textStatus, errorThrown) {
                        $("#addQuestion").prop('disabled', false);
                        swal("Error occured!", "Something went wrong please try again", "error");
                        $('#preloader').css('opacity', '0');
	                    $('#preloader').css('visibility', 'hidden');
                    }
                },
                error: function(xhr) {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
                complete: function() {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
            });

        });


        $('body').on('click', '.viewResponseBtn', function(){

            var model_id = $(this).attr("data-id");
            var url = "{{ route('tharav.getTharavDepartmentQuestion', ":model_id") }}";
            $('#askQuestionId').val(model_id);
            $.ajax({
                url: url.replace(':model_id', model_id),
                type: 'GET',
                contentType: false,
                processData: false,
                beforeSend: function()
                {
                    $('#preloader').css('opacity', '0.5');
                    $('#preloader').css('visibility', 'visible');
                },
                success: function(data)
                {
                    $("#addSubmit").prop('disabled', false);
                    if (!data.error){
                        $('#addQuestionResponseForm #questionAnswerTbody').html(data.question)
                        $('#addQuestionAnswerModel').modal('show');
                    }
                    else{
                        swal("Error!", data.error, "error");
                    }

                },
                statusCode: {
                    422: function(responseObject, textStatus, jqXHR) {
                        $("#addSubmit").prop('disabled', false);
                        resetErrors();
                        printErrMsg(responseObject.responseJSON.errors);
                        $('#preloader').css('opacity', '0');
                        $('#preloader').css('visibility', 'hidden');
                    },
                    500: function(responseObject, textStatus, errorThrown) {
                        $("#addSubmit").prop('disabled', false);
                        swal("Error occured!", "Something went wrong please try again", "error");
                        $('#preloader').css('opacity', '0');
                        $('#preloader').css('visibility', 'hidden');
                    }
                },
                error: function(xhr) {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
                complete: function() {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
            });

        });


        $("#addQuestionResponseForm").submit(function(e) {
            e.preventDefault();
            $("#addQuestionResponse").prop('disabled', true);
            var formdata = new FormData(this);
            //
            $.ajax({
                url: "{{ route('tharav.saveDepartmentQuestionResponse') }}",
                type: 'POST',
                data: formdata,
                contentType: false,
                processData: false,
                beforeSend: function()
                {
                    $('#preloader').css('opacity', '0.5');
                    $('#preloader').css('visibility', 'visible');
                },
                success: function(data)
                {
                    $("#addQuestionResponse").prop('disabled', false);
                    if (!data.error)
                        swal("Successful!", data.success, "success")
                            .then((action) => {
                                window.location.href = '{{ route('tharav.index') }}';
                            });
                    else
                        swal("Error!", data.error, "error");
                },
                statusCode: {
                    422: function(responseObject, textStatus, jqXHR) {
                        $("#addQuestionResponse").prop('disabled', false);
                        resetErrors();
                        printErrMsg(responseObject.responseJSON.errors);
                        $('#preloader').css('opacity', '0');
	                    $('#preloader').css('visibility', 'hidden');
                    },
                    500: function(responseObject, textStatus, errorThrown) {
                        $("#addQuestionResponse").prop('disabled', false);
                        swal("Error occured!", "Something went wrong please try again", "error");
                        $('#preloader').css('opacity', '0');
	                    $('#preloader').css('visibility', 'hidden');
                    }
                },
                error: function(xhr) {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
                complete: function() {
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
            });

        });
    })
</script>

{{-- Add --}}
<script>
    $("#Question").submit(function(e) {
        e.preventDefault();
        $("#addSubmit").prop('disabled', true);

        var formdata = new FormData(this);
        $.ajax({
            url: '{{ route('tharav.store') }}',
            type: 'POST',
            data: formdata,
            contentType: false,
            processData: false,
            beforeSend: function()
            {
                $('#preloader').css('opacity', '0.5');
                $('#preloader').css('visibility', 'visible');
            },
            success: function(data)
            {
                $("#addSubmit").prop('disabled', false);
                if (!data.error)
                    swal("Successful!", data.success, "success")
                        .then((action) => {
                            window.location.href = '{{ route('tharav.index') }}';
                        });
                else
                    swal("Error!", data.error, "error");

            },
            statusCode: {
                422: function(responseObject, textStatus, jqXHR) {
                    $("#addSubmit").prop('disabled', false);
                    resetErrors();
                    printErrMsg(responseObject.responseJSON.errors);
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                },
                500: function(responseObject, textStatus, errorThrown) {
                    $("#addSubmit").prop('disabled', false);
                    swal("Error occured!", "Something went wrong please try again", "error");
                    $('#preloader').css('opacity', '0');
                    $('#preloader').css('visibility', 'hidden');
                }
            },
            error: function(xhr) {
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



<script>
    $(document).ready(function(){
        $('body').on('click', '.addTharavBtn', function() {
            const button = this;
            const form = $('#Question');
            form[0].reset();

            $('#goshwaraId').val(button.dataset.goshwaraId);
            $('#selectedGoshwara').text(button.dataset.goshwaraName);
            $('#selectedMeeting').text(button.dataset.meetingName);
            $('#selectedScheduleMeeting').text(button.dataset.scheduleName);
            $('#selectedDepartment').text(button.dataset.departmentName);
            $('#date').val(button.dataset.date);
            $('#time').val(button.dataset.time);
            $('#addContainer').show();
            window.scrollTo({ top: 0, behavior: 'smooth' });
        });

        $('#cancelTharav').on('click', function() {
            $('#addContainer').hide();
            $('#Question')[0].reset();
        });
    });
</script>
