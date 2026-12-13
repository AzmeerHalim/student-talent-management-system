<?php

namespace App\Services;

use App\Exports\ProgrammeRosterExport;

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
}
