<?php

namespace App\Http\Controllers\Reports;

use App\Exports\ProgrammeRosterExport;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Services\ProgrammeDocuments;
use App\Services\ProgrammeReporting;
use App\Services\ProgrammeWordDocument;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\Response;

class ProgrammeExportController extends Controller
{
    public function __construct(private ProgrammeDocuments $documents, private ProgrammeWordDocument $word) {}

    public function registrations(Activity $activity, string $format, ProgrammeReporting $reports): Response
    {
        $rows = $reports->registered($activity)->all();
        $name = 'students-who-joined-programme-'.$activity->id;

        if ($format === 'xlsx') {
            return $this->spreadsheet(new ProgrammeRosterExport($rows), $name);
        }

        return $this->document($this->documents->roster($activity->activity_name, $rows), $name, $format);
    }

    private function document(array $sections, string $name, string $format): Response
    {
        if ($format === 'docx') {
            return $this->word->download($sections, $name.'.docx');
        }

        $response = Pdf::loadView('reports.pdf.programme', ['title' => $name, 'sections' => $sections, 'locale' => 'en'])
            ->setPaper('a4')->download($name.'.pdf');
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    private function spreadsheet(ProgrammeRosterExport $export, string $name): Response
    {
        return Excel::download($export, $name.'.xlsx', headers: ['Cache-Control' => 'private, no-store']);
    }
}
