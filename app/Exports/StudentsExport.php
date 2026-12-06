<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class StudentsExport implements FromCollection, WithHeadings
{
    public function __construct(private $students) {}

    public function collection()
    {
        return $this->students->map(fn ($s) => [
            'Name' => $s->user->name ?? '',
            'Matric No' => $s->matric_no,
            'Programme' => $s->programme,
            'Year' => $s->year,
            'Skills' => self::tagCell($s->skills),
            'Interests' => self::tagCell($s->interests),
            'Total Points' => $s->getTotalScore(),
            'Status' => $s->student_status,
        ]);
    }

    public function headings(): array
    {
        return ['Name', 'Matric No', 'Programme', 'Year', 'Skills', 'Interests', 'Total Points', 'Status'];
    }

    public static function tagCell(?array $tags): string
    {
        $value = implode(', ', $tags ?? []);

        return preg_match('/^[\s]*[=+@-]/u', $value) ? "'".$value : $value;
    }
}
