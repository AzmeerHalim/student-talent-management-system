<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class ProgrammeRosterExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithHeadings
{
    public function __construct(private array $rows) {}

    public function headings(): array
    {
        return ['No.', 'Student Name', 'Matric Number'];
    }

    public function array(): array
    {
        return array_map(
            fn ($row, $index) => [$index + 1, $row['name'], $row['matric']],
            $this->rows,
            array_keys($this->rows)
        );
    }
}
