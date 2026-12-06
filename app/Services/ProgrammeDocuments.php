<?php

namespace App\Services;

use App\Exports\ProgrammeRosterExport;
use App\Models\Activity;
use Illuminate\Support\Facades\Storage;

class ProgrammeDocuments
{
    public function roster(string $name, array $participants): array
    {
        $export = new ProgrammeRosterExport($participants);

        return [[
            'heading' => 'List of Students Who Joined the Programme',
            'text' => $name,
            'headings' => $export->headings(),
            'rows' => $export->array(),
            'empty' => 'No students have registered.',
        ]];
    }

    public function finalReport(array $snapshot): array
    {
        $activity = $snapshot['activity'];
        $details = $snapshot['details'];
        $money = fn ($amount) => 'RM '.number_format((float) $amount, 2);
        $finance = [];
        foreach (ProgrammeReporting::MONEY_FIELDS as $key => $label) {
            $finance[] = [$label, $money($details[$key] ?? 0)];
        }
        $finance[] = ['Baki Peruntukan', $money(($details['allocation'] ?? 0) - $snapshot['expenses'])];
        $section = fn ($heading, $text) => ['heading' => $heading, 'text' => $text];
        $table = fn ($heading, $headings, $rows, $page = false) => compact('heading', 'headings', 'rows', 'page');
        $annexA = $table(
            'LAMPIRAN A · SENARAI NAMA PELAJAR (PESERTA)',
            ['Bil.', 'Nama Pelajar', 'No. Matrik'],
            (new ProgrammeRosterExport($snapshot['participants']))->array(),
            true,
        ) + ['text' => $activity['name']];

        $sections = [
            $section('UNIVERSITI TUN HUSSEIN ONN MALAYSIA', "PEJABAT HAL EHWAL PELAJAR\nLAPORAN AKTIVITI PELAJAR"),
            $table('1. Nama dan kategori program', ['Butiran', 'Maklumat'], [
                ['Nama Program', $activity['name']],
                ['Kategori Laporan', $details['report_category']],
            ]),
            $section('2. Ringkasan Program', $details['summary']),
            $section('3. Objektif Program', $details['objectives']),
            $section('4. Impak Program', $details['impact']),
            $table('5. Makluman Program', ['Butiran', 'Maklumat'], [
                ['Tarikh Mula', $activity['starts_on']],
                ['Tarikh Tamat', $activity['ends_on']],
                ['Tempat / Lokasi', $activity['location']],
                ['Penganjur', $activity['organizer']],
                ['Kampus', $details['campus']],
                ['Bilangan Peserta Program', count($snapshot['participants'])],
                ['Penganjuran Bersama', $details['co_organisers'] ?? 'Tiada'],
                ['Pegawai Pengiring', implode("\n", array_filter([$activity['lecturer'], $details['other_officers'] ?? null])) ?: 'Tiada'],
                ['Agensi & NGO Bersama', $details['partner_agencies'] ?? 'Tiada'],
                ['IPTA/IPTS Bersama', $details['partner_institutions'] ?? 'Tiada'],
                ['Perasmi', $details['officiant'] ?? 'Tiada'],
                ['Teras', $activity['category_code'].' · '.$activity['category']],
                ['GRITT', Activity::GRITT_OUTCOMES[$activity['gritt']]],
            ]),
            $section('6. Tentatif Program', 'Rujuk Lampiran C.'),
            $section('7. Gambar Pengisian Program', 'Rujuk Lampiran D.'),
            $table('8. Sumber Kewangan', ['Sumber', 'Jumlah'], $finance) + ['text' => $details['financial_references'] ?? ''],
            $section('9. Penyata Perbelanjaan Aktiviti', 'Rujuk Lampiran E.'),
            $section('10. Laporan Kewangan Aktiviti', 'Rujuk Lampiran F.'),
            $section('11. Cadangan Penambahbaikan Program', $details['improvements']),
            $section('12. Lampiran-lampiran', 'A. Senarai pelajar · B. Jawatankuasa · C. Tentatif · D. Gambar · E. Penyata perbelanjaan · F. Laporan kewangan · G. Lain-lain · H. Teras dan GRITT'),
            $table('13. Pengesahan Laporan Aktiviti', ['Peranan', 'Nama', 'Tandatangan / Tarikh'], [
                ['Disediakan oleh', $details['prepared_by'], ''],
                ['Disemak oleh', $activity['lecturer'], ''],
                ['Disahkan oleh', $snapshot['coordinator'], ''],
            ]),
            $annexA,
            $table('LAMPIRAN B · JAWATANKUASA PELAKSANA', ['Nama', 'No. Matrik', 'Jawatan'], array_map(
                fn ($member) => [$member['name'], $member['matric'], $member['committee_role']], $snapshot['committee']
            ), true),
            $table('LAMPIRAN C · ATUR CARA PROGRAM', ['Masa', 'Aktiviti'], array_map(
                fn ($entry) => [$entry['time'], $entry['activity']], $details['schedule']
            ), true),
            ['heading' => 'LAMPIRAN D · GAMBAR PENGISIAN PROGRAM', 'page' => true, 'images' => $this->images($details['photos'])],
            $table('LAMPIRAN E · PENYATA PERBELANJAAN AKTIVITI', ['Butiran', 'Rujukan', 'Amaun'], array_map(
                fn ($expense) => [$expense['item'], $expense['reference'] ?? '', $money($expense['amount'])], $details['expenses']
            ), true),
            $table('LAMPIRAN F · LAPORAN KEWANGAN', ['Ringkasan', 'Jumlah'], [
                ['Jumlah Pendapatan (A)', $money($snapshot['income'])],
                ['Jumlah Perbelanjaan (B)', $money($snapshot['expenses'])],
                ['Baki (A − B)', $money($snapshot['balance'])],
            ], true),
            $section('LAMPIRAN G · LAIN-LAIN', $details['supporting_reference'] ?? 'Tiada') + ['page' => true],
        ];

        $codes = array_keys($snapshot['categories']);
        $sections[] = $table('LAMPIRAN H · SASARAN PADANAN TERAS AKTIVITI DAN KEBERHASILAN GRADUAN',
            $codes, [array_map(fn ($code) => $code == $activity['category_code'] ? '1' : '', $codes)], true);
        $sections[] = $table('Keberhasilan Graduan (GRITT)', array_values(Activity::GRITT_OUTCOMES), [
            array_map(fn ($key) => $key === $activity['gritt'] ? '1' : '', array_keys(Activity::GRITT_OUTCOMES)),
        ]);
        $sections[] = $table('Kod Rujukan Bidang Teras Aktiviti', ['Kod', 'Bidang'], array_map(
            fn ($code, $label) => [$code, $label], $codes, array_values($snapshot['categories'])
        ));
        $sections[] = $section('Amalan Kelestarian', $details['sustainability'] ?? 'Tiada');

        return $sections;
    }

    private function images(array $paths): array
    {
        ksort($paths);
        $disk = Storage::disk('local');

        return array_map(function ($path) use ($disk) {
            $bytes = $disk->get($path);
            abort_if($bytes === null, 404, __('A programme photo could not be read.'));

            return ['bytes' => $bytes, 'extension' => pathinfo($path, PATHINFO_EXTENSION)];
        }, $paths);
    }
}
