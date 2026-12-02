<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'activity_name',
        'activity_type',
        'activity_date',
        'registration_deadline',
        'organizer',
        'category_id',
        'activity_level',
        'accompanying_id',
        'description',
        'location',
        'created_by',
        'is_open',
        'max_participants',
        'required_talents',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'registration_deadline' => 'date',
            'is_open' => 'boolean',
            'max_participants' => 'integer',
            'required_talents' => 'array',
        ];
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(Notification::class, 'invited_activity_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function accompanyingLecturer(): BelongsTo
    {
        return $this->belongsTo(AccompanyingLecturer::class, 'accompanying_id');
    }

    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('activity_date', '>=', now()->toDateString());
    }

    public function scopeRegistrationOpen($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('registration_deadline')
                ->orWhere('registration_deadline', '>=', now()->toDateString());
        });
    }

    public function participantsCount(): int
    {
        return $this->participations_count ?? $this->participations()->count();
    }

    public function spotsRemaining(): ?int
    {
        if ($this->max_participants === null) {
            return null;
        }

        return max(0, $this->max_participants - $this->participantsCount());
    }

    public function isFull(): bool
    {
        if ($this->max_participants === null) {
            return false;
        }

        return $this->participantsCount() >= $this->max_participants;
    }

    public function registrationClosedReason(): ?string
    {
        return match (true) {
            ! $this->is_open => 'Registration for this activity is closed.',
            $this->activity_date->lt(today()) => 'This activity has already taken place.',
            $this->registration_deadline?->lt(today()) === true => 'The registration deadline has passed.',
            $this->isFull() => 'This activity is already full. No spots remaining.',
            default => null,
        };
    }

    public function getTalentsArray(): array
    {
        return $this->required_talents ?? [];
    }

    public function matchingStudentsCount(): int
    {
        return $this->matchingStudents()->count();
    }

    public function matchingStudents(): Builder
    {
        $talents = $this->getTalentsArray();
        $students = StudentProfile::where('student_status', 'active')
            ->whereHas('user', fn (Builder $users) => $users->where('role', UserRole::Student->value));

        if ($talents === []) {
            return $students->whereRaw('1 = 0');
        }

        return $students->where(function (Builder $matches) use ($talents) {
            foreach ($talents as $talent) {
                $matches->orWhere('talent', 'like', "%{$talent}%")
                    ->orWhere('skills', 'like', "%{$talent}%")
                    ->orWhere('interests', 'like', "%{$talent}%");
            }
        });
    }

    public function invitationRecipients(): Builder
    {
        return $this->matchingStudents()
            ->whereDoesntHave('participations', fn (Builder $participations) => $participations->where('activity_id', $this->id))
            ->whereNotIn('user_id', $this->invitations()->select('user_id'));
    }

    public function registeredInviteesCount(): int
    {
        return $this->invitations()
            ->whereHas('user.studentProfile.participations', fn (Builder $participations) => $participations
                ->where('activity_id', $this->id)
                ->whereColumn('participations.created_at', '>=', 'notifications.notification_date'))
            ->count();
    }
}
