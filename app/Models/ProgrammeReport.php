<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProgrammeReport extends Model
{
    public const REPORT_CATEGORIES = [
        'Program SUBJEK',
        'Program SULAM',
        'Program PAK',
        'Majlis Perwakilan Pelajar',
        'Majlis Kepimpinan Pelajar',
        'Program Fakulti (Dalam Negara)',
        'Program Fakulti (Luar Negara)',
        'Program Kelab/Sekretariat/Persatuan',
        'PTj',
    ];

    protected $fillable = [
        'details', 'snapshot', 'finalised_at',
        'finalised_by', 'faculty_submitted_on', 'hepa_submitted_on',
    ];

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'snapshot' => 'array',
            'finalised_at' => 'datetime',
            'faculty_submitted_on' => 'date',
            'hepa_submitted_on' => 'date',
        ];
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function status(): string
    {
        return $this->finalised_at ? 'Finalised' : 'Draft';
    }
}
