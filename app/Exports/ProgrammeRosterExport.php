<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use PhpOffice\PhpSpreadsheet\Cell\StringValueBinder;

class ProgrammeRosterExport extends StringValueBinder implements FromArray, WithCustomValueBinder, WithHeadings
{
    public function __construct(private array $rows, private bool $hepa = false) {}

    public function headings(): array
    {
        return $this->hepa ? ['No Matrik', 'Nama'] : ['No.', 'Student Name', 'Matric Number'];
    }

    public function array(): array
    {
        return array_map(
            fn ($row, $index) => $this->hepa ? [$row['matric'], $row['name']] : [$index + 1, $row['name'], $row['matric']],
            $this->rows,
            array_keys($this->rows)
        );
    }
}
