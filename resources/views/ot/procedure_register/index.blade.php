@extends('layouts.' . config('settings.active_layout'))
@php $app_id = config('settings.app_id') @endphp

@push('stylesheets')
    @include('ot.procedure_register._styles')
@endpush

@section('content')
    <div class="row">
        <div class="col-12">
            <div class="card mb-3">
                <div class="card-body">
                    <h5 class="mb-3">{{ $edit ? 'Edit OT Procedure Register entry' : 'Record OT Procedure' }}</h5>
                    @if(session('success'))
                        <div class="alert alert-success">{{ session('success') }}</div>
                    @endif
                    @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="post" action="{{ route('ot.procedure_register.store') }}">
                        @csrf
                        <input type="hidden" name="id" value="{{ old('id', $edit->id ?? 0) }}">
                        <div class="row">
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Patient</label>
                                <select id="ot_patient_id" class="form-select">
                                    <option value="">Select patient (last 60 days)</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Date</label>
                                <input type="date" name="register_date" class="form-control" required value="{{ old('register_date', optional($edit)->register_date ? $edit->register_date->format('Y-m-d') : date('Y-m-d')) }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">OT No.</label>
                                <input type="text" name="ot_no" class="form-control" value="{{ old('ot_no', $edit->ot_no ?? '') }}">
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">MR No.</label>
                                <input type="text" name="mr_no" class="form-control" value="{{ old('mr_no', $edit->mr_no ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Name of the Patient</label>
                                <input type="text" name="patient_name" class="form-control" required value="{{ old('patient_name', $edit->patient_name ?? '') }}">
                            </div>
                            <div class="col-md-1 mb-3">
                                <label class="form-label">Age</label>
                                <input type="text" name="age" class="form-control" value="{{ old('age', $edit->age ?? '') }}">
                            </div>
                            <div class="col-md-1 mb-3">
                                <label class="form-label">Sex</label>
                                <select name="sex" class="form-select">
                                    <option value="">-</option>
                                    <option value="M" {{ old('sex', $edit->sex ?? '') === 'M' ? 'selected' : '' }}>M</option>
                                    <option value="F" {{ old('sex', $edit->sex ?? '') === 'F' ? 'selected' : '' }}>F</option>
                                </select>
                            </div>
                            <div class="col-md-2 mb-3">
                                <label class="form-label">Type of Anaesthesia</label>
                                <select name="anaesthesia_type" class="form-select">
                                    <option value="">GA / SA / LA / EA</option>
                                    @foreach(['GA', 'SA', 'LA', 'EA'] as $code)
                                        <option value="{{ $code }}" {{ old('anaesthesia_type', $edit->anaesthesia_type ?? '') === $code ? 'selected' : '' }}>{{ $code }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-1 mb-3">
                                <label class="form-label">Duration Hr</label>
                                <input type="number" min="0" max="48" name="duration_hours" class="form-control" value="{{ old('duration_hours', $edit->duration_hours ?? '') }}">
                            </div>
                            <div class="col-md-1 mb-3">
                                <label class="form-label">Min</label>
                                <input type="number" min="0" max="59" name="duration_minutes" class="form-control" value="{{ old('duration_minutes', $edit->duration_minutes ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Provisional Diagnosis</label>
                                <input type="text" name="provisional_diagnosis" class="form-control" value="{{ old('provisional_diagnosis', $edit->provisional_diagnosis ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Investigations details</label>
                                <input type="text" name="investigation_details" class="form-control" value="{{ old('investigation_details', $edit->investigation_details ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Details if any (Hb%, HCV, HIV &amp; other)</label>
                                <select name="preop_details" class="form-select">
                                    <option value="">-</option>
                                    <option value="Positive" {{ old('preop_details', $edit->preop_details ?? '') === 'Positive' ? 'selected' : '' }}>Positive</option>
                                    <option value="Negative" {{ old('preop_details', $edit->preop_details ?? '') === 'Negative' ? 'selected' : '' }}>Negative</option>
                                </select>
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Title of Surgery / Final Diagnosis</label>
                                <input type="text" name="surgery_title" class="form-control" value="{{ old('surgery_title', $edit->surgery_title ?? '') }}">
                            </div>
                            <div class="col-md-4 mb-3">
                                <label class="form-label">Operating Surgeon</label>
                                <input type="text" name="operating_surgeon" class="form-control" value="{{ old('operating_surgeon', $edit->operating_surgeon ?? '') }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Anaesthetist</label>
                                <input type="text" name="anaesthetist" class="form-control" value="{{ old('anaesthetist', $edit->anaesthetist ?? '') }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">OT/A Scrub Nurse</label>
                                <input type="text" name="ota_scrub_nurse" class="form-control" value="{{ old('ota_scrub_nurse', $edit->ota_scrub_nurse ?? '') }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Anaesthesia Tech</label>
                                <input type="text" name="anaesthesia_tech" class="form-control" value="{{ old('anaesthesia_tech', $edit->anaesthesia_tech ?? '') }}">
                            </div>
                            <div class="col-md-3 mb-3">
                                <label class="form-label">Material for HPE</label>
                                <select name="material_for_hpe" class="form-select">
                                    <option value="">-</option>
                                    <option value="yes" {{ old('material_for_hpe', $edit->material_for_hpe ?? '') === 'yes' ? 'selected' : '' }}>Yes</option>
                                    <option value="no" {{ old('material_for_hpe', $edit->material_for_hpe ?? '') === 'no' ? 'selected' : '' }}>No</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-success">{{ $edit ? 'Update entry' : 'Save entry' }}</button>
                        @if($edit)
                            <a href="{{ route('ot.procedure_register', ['month' => $month]) }}" class="btn btn-secondary">Cancel</a>
                        @endif
                    </form>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <form method="get" action="{{ route('ot.procedure_register') }}" class="d-flex flex-wrap gap-2 align-items-end mb-3">
                        <div>
                            <label class="form-label">Register month</label>
                            <input type="month" name="month" class="form-control" value="{{ $month !== 'all' ? $month : '' }}">
                        </div>
                        <button type="submit" class="btn btn-primary">Show</button>
                        <a class="btn btn-outline-secondary" href="{{ route('ot.procedure_register', ['month' => 'all']) }}">All months</a>
                        <a class="btn btn-dark" target="_blank" href="{{ route('ot.procedure_register.print', ['month' => $month]) }}">Print register</a>
                    </form>

                    <div class="ot-sheet-wrap">
                        @include('ot.procedure_register._sheet', ['records' => $records, 'month' => $month, 'print' => false])
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script>
    $(function () {
        var $patient = $('#ot_patient_id');
        if (!$patient.length || !$.fn.select2) return;

        $patient.select2({
            width: '100%',
            placeholder: 'Select patient (last 60 days)',
            allowClear: true,
            minimumInputLength: 0,
            ajax: {
                url: @json(route('ot.procedure_register.search_patients')),
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return { q: params.term || '' };
                },
                processResults: function (data) {
                    return { results: (data && data.results) || [] };
                },
                cache: true
            }
        });

        $patient.on('select2:select', function (e) {
            var patient = e.params.data || {};
            $('[name="patient_name"]').val(patient.name || '');
            $('[name="mr_no"]').val(patient.mr_no || '');
            $('[name="age"]').val(patient.age || '');
            $('[name="sex"]').val(patient.sex || '');
        });
    });
</script>
@endpush
