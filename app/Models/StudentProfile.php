<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class StudentProfile extends Model
{
    use HasFactory;

    public const PROGRAMMES = [
        'BIS' => 'Bachelor of Computer Science (Information Security)',
        'BIM' => 'Bachelor of Computer Science (Multimedia Computing)',
        'BIP' => 'Bachelor of Computer Science (Software Engineering)',
        'BIW' => 'Bachelor of Computer Science (Web Technology)',
        'BIT' => 'Bachelor of Information Technology',
    ];

    protected $table = 'student_profiles';

    protected $fillable = [
        'user_id',
        'matric_no',
        'student_name',
        'ic_number',
        'phone',
        'date_of_birth',
        'gender',
        'nationality',
        'address',
        'programme',
        'year',
        'talent',
        'status',
        'student_status',
        'emergency_contact_name',
        'emergency_contact_phone',
        'cgpa',
        'expected_graduation',
        'faculty',
        'department',
        'skills',
        'interests',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'cgpa' => 'decimal:2',
            'skills' => 'array',
            'interests' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function profilePhotoUrl(): ?string
    {
        return $this->profile_photo_path
            ? route('profile.photo.show', basename($this->profile_photo_path), absolute: false)
            : null;
    }

    public function leaderboardPhotoUrl(): ?string
    {
        return $this->profile_photo_path
            ? route('leaderboard.photo.show', [$this, basename($this->profile_photo_path)], absolute: false)
            : null;
    }

    public function scopeActiveStudent(Builder $query): Builder
    {
        return $query->where('student_status', 'active')
            ->whereHas('user', fn (Builder $users) => $users->where('role', UserRole::Student->value));
    }

    public function scopeMatchingProfileTags(Builder $query, array $terms, array $fields = ['skills', 'interests']): Builder
    {
        if ($terms === []) {
            return $query->whereRaw('1 = 0');
        }

        $connection = $query->getConnection();

        return $query->where(function (Builder $matches) use ($terms, $fields, $connection) {
            foreach ($terms as $term) {
                $pattern = '%'.strtr(Str::lower($term), ['!' => '!!', '%' => '!%', '_' => '!_']).'%';
                foreach ($fields as $field) {
                    $column = $connection->getQueryGrammar()->wrap($matches->qualifyColumn($field));
                    $condition = $connection->getDriverName() === 'sqlite'
                        ? "exists (select 1 from json_each($column) where lower(value) like ? escape '!')"
                        : "json_search(lower($column), 'one', ?, '!') is not null";
                    $matches->orWhereRaw($condition, [$pattern]);
                }
            }
        });
    }

    public static function parseProfileTags(?string $value): ?array
    {
        $tags = array_values(array_filter(array_map('trim', explode(',', $value ?? '')), fn ($tag) => $tag !== ''));

        return $tags ?: null;
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class, 'student_id');
    }

    public function verifiedParticipations(): HasMany
    {
        return $this->hasMany(Participation::class, 'student_id')
            ->where('participation_status', 'verified')
            ->latest('verified_at');
    }

    public function achievements(): HasMany
    {
        return $this->hasMany(Achievement::class, 'student_id');
    }

    public function merit(): HasOne
    {
        return $this->hasOne(Merit::class, 'student_id');
    }

    public function leaderboard(): HasOne
    {
        return $this->hasOne(Leaderboard::class, 'student_id');
    }

    public function awards(): HasMany
    {
        return $this->hasMany(StudentAward::class, 'student_id');
    }

    public function getTotalScore(): int
    {
        return (int) $this->achievements()
            ->where('status', 'approved')
            ->sum('score');
    }

    public function getScoreByCategory($categoryId): int
    {
        return (int) $this->achievements()
            ->where('status', 'approved')
            ->where('category_id', $categoryId)
            ->sum('score');
    }
}
