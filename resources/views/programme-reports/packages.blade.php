@php
    $snapshot = $report->snapshot;
    $programme = $snapshot['activity'];
    $hepa = [
        'BULAN' => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $snapshot['details']['reporting_month'])->locale('ms')->translatedFormat('F'),
        'PUSAT TANGGUNGJAWAB (PTJ)' => 'FSKTM . Fakulti Sains Komputer dan Teknologi Maklumat',
        'NAMA PROGRAM' => $programme['name'],
        'LOKASI PROGRAM' => $programme['location'],
        'TARIKH MULA PROGRAM' => $programme['starts_on'],
        'TARIKH TAMAT PROGRAM' => $programme['ends_on'],
        'KEBERHASILAN GRITT' => $programme['gritt'],
        'BILANGAN PESERTA/AJK (PELAJAR UTHM)' => count($snapshot['hepa_roster']),
        'KOS (RM)' => number_format($snapshot['expenses'], 2, '.', ''),
    ];
    $faculty = [
        'Nama Program' => $programme['name'],
        'Kategori Laporan' => $snapshot['details']['report_category'],
        'Tarikh Mula / Tamat' => $programme['starts_on'].' / '.$programme['ends_on'],
        'Lokasi' => $programme['location'],
        'Penganjur' => $programme['organizer'],
        'Kampus' => $snapshot['details']['campus'],
        'Pegawai Pengiring' => $programme['lecturer'],
        'Bilangan Peserta' => count($snapshot['participants']),
        'Teras' => $programme['category_code'].' · '.$programme['category'],
        'GRITT' => $programme['gritt'],
        'Ringkasan' => $snapshot['details']['summary'],
        'Objektif' => $snapshot['details']['objectives'],
        'Impak' => $snapshot['details']['impact'],
        'Penambahbaikan' => $snapshot['details']['improvements'],
        'Perbelanjaan' => 'RM '.number_format($snapshot['expenses'], 2),
    ];
@endphp
<div class="grid gap-4 lg:grid-cols-2">
    @foreach (['faculty' => ['Faculty submission', $faculty, $report->faculty_submitted_on], 'hepa' => ['HEPA submission', $hepa, $report->hepa_submitted_on]] as $destination => [$title, $values, $submitted])
        <section class="{{ $panel }}">
            <h3 class="text-base font-semibold text-slate-800">{{ __($title) }}</h3>
            <p class="mt-1 text-sm text-slate-600">{{ $submitted ? __('Submitted on :date', ['date' => $submitted->toDateString()]) : __('Awaiting manual submission') }}</p>
            <div class="mt-3 flex flex-wrap gap-2">
                @if ($destination === 'faculty')
                    <a class="{{ $secondary }}" href="{{ route('coordinator.programme-reports.faculty', [$activity, 'pdf']) }}">{{ __('Download PDF') }}</a>
                    <a class="{{ $secondary }}" href="{{ route('coordinator.programme-reports.faculty', [$activity, 'docx']) }}">{{ __('Download Word') }}</a>
                    <a class="{{ $secondary }}" target="_blank" rel="noopener noreferrer" href="https://forms.cloud.microsoft/pages/responsepage.aspx?id=GHWVEEzl_EqhYXZU9XR4kSNdHS3eszlLk8nK8Oc0RGpUM0hRRTdBTUdLVTBaVElUVDNZVlZCTEdXTCQlQCN0PWcu&amp;route=shorturl">{{ __('Open faculty form') }}</a>
                @else
                    <a class="{{ $secondary }}" href="{{ route('coordinator.programme-reports.hepa', $activity) }}">{{ __('Download HEPA Excel roster') }}</a>
                @endif
            </div>
            <details class="mt-3 rounded-lg border border-slate-200 p-3" @if ($destination === 'hepa') open @endif>
                <summary class="cursor-pointer text-sm font-semibold">{{ __($destination === 'faculty' ? 'Copy-ready faculty summary' : 'GRITT+ form values') }}</summary>
                <dl class="mt-2 divide-y divide-slate-100 text-sm">
                    @foreach ($values as $label => $value)
                        <div class="grid gap-1 py-2 sm:grid-cols-2">
                            <dt class="font-medium text-slate-700">{{ $label }}</dt>
                            <dd class="whitespace-pre-line break-words text-slate-600">{{ $value ?? '—' }}</dd>
                        </div>
                    @endforeach
                </dl>
            </details>
            <form method="POST" action="{{ route('coordinator.programme-reports.submission', $activity) }}" class="mt-4 flex flex-wrap items-end gap-2">
                @csrf
                <input type="hidden" name="destination" value="{{ $destination }}">
                <label class="text-sm font-medium">{{ __('Date submitted') }}
                    <input type="date" name="submitted_on" required value="{{ $submitted?->toDateString() }}" max="{{ today(\App\Models\Activity::TIMEZONE)->toDateString() }}" class="{{ $field }}">
                </label>
                <button class="{{ $primary }}">{{ __('Record submission') }}</button>
            </form>
        </section>
    @endforeach
</div>
