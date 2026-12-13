<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CategoryAwardDecision extends Model
{
    protected $fillable = [
        'category_id',
        'official_code',
        'start_date',
        'end_date',
        'points',
        'medals',
        'recipient_count',
        'confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'official_code' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
            'medals' => 'array',
        ];
    }

    public function awards(): HasMany
    {
        return $this->hasMany(StudentAward::class);
    }

    public function scopeForSession(Builder $query, int $categoryId, string $startDate, string $endDate): Builder
    {
        return $query->where('category_id', $categoryId)
            ->whereDate('start_date', $startDate)
            ->whereDate('end_date', $endDate);
    }
}
