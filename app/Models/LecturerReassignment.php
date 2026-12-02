<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LecturerReassignment extends Model
{
    protected $fillable = [
        'previous_lecturer_id',
        'new_lecturer_id',
        'coordinator_id',
        'previous_lecturer_name',
        'new_lecturer_name',
        'coordinator_name',
        'reason',
    ];
}
