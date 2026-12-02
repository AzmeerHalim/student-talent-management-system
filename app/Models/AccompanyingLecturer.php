<?php

namespace App\Models;

use App\Enums\UserRole;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccompanyingLecturer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'lecturer_name',
        'lecturer_email',
        'lecturer_phone',
        'department',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class, 'accompanying_id');
    }

    public function scopeAssignable(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->whereHas('user', fn (Builder $users) => $users->where('role', UserRole::Lecturer->value));
    }

    public static function assignmentRule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (! static::assignable()->whereKey($value)->exists()) {
                $fail('Select an active lecturer with a TalentSys account.');
            }
        };
    }
}
