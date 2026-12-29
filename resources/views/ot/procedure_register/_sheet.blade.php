@php
    $hospitalName = $hospital ?? config('app.COMPANY_NAME', 'Akakhel Medical Complex');
    $forPrint = !empty($print);
@endphp

<div class="ot-register">
    <div class="ot-register-head">
        <div class="ot-register-brand">
            <img src="{{ asset('assets/site-images/logo.png') }}" alt="">
            <div>
                <h1>{{ strtoupper($hospitalName) }}</h1>
                <h2>OT PROCEDURE REGISTER</h2>
            </div>
        </div>
        <div class="ot-register-month">
            @if(!empty($month) && $month !== 'all')
                Month: {{ \Carbon\Carbon::createFromFormat('Y-m', $month)->format('F Y') }}
            @else
                All months
            @endif
        </div>
    </div>

    <table class="ot-sheet">
        <thead>
        <tr>
            @if(!$forPrint)
                <th rowspan="2" class="no-print c-act"></th>
            @endif
            <th rowspan="2" class="c-sr">Sr</th>
            <th rowspan="2" class="c-when">Month<br>Date<br>OT No.</th>
            <th rowspan="2" class="c-mr">MR No.</th>
            <th colspan="3">Name &amp; Details of the Patient</th>
            <th rowspan="2" class="c-an">Type of<br>Anaesthesia</th>
            <th colspan="2">Duration of surgery</th>
            <th rowspan="2" class="c-text">Provisional Diagnosis</th>
            <th rowspan="2" class="c-text">Investigations details as strongly assessed by the Anaesthetist &amp; Surgeon</th>
            <th rowspan="2" class="c-text">Details if any<br>(Hb%, HCV, HIV &amp; other)</th>
            <th rowspan="2" class="c-text">Title of Surgery<br>Final Diagnosis</th>
            <th rowspan="2" class="c-name">Operating Surgeon</th>
            <th colspan="4">Surgical Team Details<br>Name &amp; Sign</th>
        </tr>
        <tr>
            <th class="c-patient">Name</th>
            <th class="c-age">Age</th>
            <th class="c-sex">Sex</th>
            <th class="c-dur">Hr</th>
            <th class="c-dur">Min</th>
            <th class="c-name">Anaesthetist</th>
            <th class="c-name">OT/A Scrub Nurse</th>
            <th class="c-name">Anaesthesia Tech</th>
            <th class="c-hpe">Material for HPE</th>
        </tr>
        </thead>
        <tbody>
        @forelse($records as $index => $row)
            <tr>
                @if(!$forPrint)
                    <td class="no-print c-act">
                        <a class="btn btn-sm btn-primary ot-icon-btn" title="Edit" href="{{ route('ot.procedure_register', ['month' => $month, 'edit' => $row->id]) }}"><i class="bx bx-pencil"></i></a>
                        <form method="post" action="{{ route('ot.procedure_register.destroy', $row->id) }}" onsubmit="return confirm('Remove this register entry?');">
                            @csrf
                            <button type="submit" class="btn btn-sm btn-danger ot-icon-btn" title="Delete"><i class="bx bx-trash"></i></button>
                        </form>
                    </td>
                @endif
                <td class="c-sr">{{ $index + 1 }}</td>
                <td class="c-when">
                    <div>{{ $row->register_date ? $row->register_date->format('F') : '' }}</div>
                    <div>{{ $row->register_date ? $row->register_date->format('d-m-Y') : '' }}</div>
                    <div>{{ $row->ot_no }}</div>
                </td>
                <td>{{ $row->mr_no }}</td>
                <td class="left">{{ $row->patient_name }}</td>
                <td>
                    <div class="mini">Age</div>
                    <strong>{{ $row->age }}</strong>
                </td>
                <td>
                    <div class="mini">Sex</div>
                    <span class="tick {{ $row->sex === 'M' ? 'on' : '' }}">M</span>
                    <span class="tick {{ $row->sex === 'F' ? 'on' : '' }}">F</span>
                </td>
                <td>
                    @foreach(['GA', 'SA', 'LA', 'EA'] as $code)
                        <span class="code {{ $row->anaesthesia_type === $code ? 'on' : '' }}">{{ $code }}</span>
                    @endforeach
                </td>
                <td>{{ $row->duration_hours }}</td>
                <td>{{ $row->duration_minutes }}</td>
                <td class="left">{{ $row->provisional_diagnosis }}</td>
                <td class="left">{{ $row->investigation_details }}</td>
                <td class="left">{{ $row->preop_details }}</td>
                <td class="left">{{ $row->surgery_title }}</td>
                <td class="left">{{ $row->operating_surgeon }}</td>
                <td class="left">{{ $row->anaesthetist }}</td>
                <td class="left">{{ $row->ota_scrub_nurse }}</td>
                <td class="left">{{ $row->anaesthesia_tech }}</td>
                <td>
                    <span class="tick {{ $row->material_for_hpe === 'yes' ? 'on' : '' }}">Yes</span>
                    <span class="tick {{ $row->material_for_hpe === 'no' ? 'on' : '' }}">No</span>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="{{ $forPrint ? 18 : 19 }}" class="empty">No OT procedure recorded for this register.</td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>
