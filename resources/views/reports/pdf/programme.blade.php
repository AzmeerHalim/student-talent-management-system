<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        @page { margin: 38pt 40pt; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #131722; }
        h1 { font-size: 12pt; margin: 0 0 9pt; }
        p { margin: 0 0 10pt; line-height: 1.45; }
        section { margin-bottom: 14pt; }
        .appendix { page-break-before: always; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        th, td { border: 0.65pt solid #647084; padding: 5pt; text-align: left; }
        th { background: #e5e9f0; font-weight: bold; }
        .photos td { width: 50%; height: 175pt; text-align: center; }
        .photos img { max-width: 100%; max-height: 170pt; }
    </style>
</head>
<body>
    @foreach ($sections as $section)
        <section @class(['appendix' => $section['page'] ?? false])>
            <h1>{{ $section['heading'] }}</h1>
            @if (filled($section['text'] ?? null))
                <p>{!! nl2br(e($section['text'])) !!}</p>
            @endif
            @if (isset($section['headings']))
                <table>
                    <thead><tr>@foreach ($section['headings'] as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse ($section['rows'] as $row)
                            <tr>@foreach ($row as $value)<td>{!! nl2br(e($value)) !!}</td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($section['headings']) }}">{{ $section['empty'] ?? 'Tiada' }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            @endif
            @if (isset($section['images']))
                <table class="photos">
                    @foreach (array_chunk($section['images'], 2) as $row)
                        <tr>
                            @foreach ($row as $image)
                                <td><img src="data:image/{{ $image['extension'] === 'png' ? 'png' : 'jpeg' }};base64,{{ base64_encode($image['bytes']) }}" alt=""></td>
                            @endforeach
                        </tr>
                    @endforeach
                </table>
            @endif
        </section>
    @endforeach
</body>
</html>
