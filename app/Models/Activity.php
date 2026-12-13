<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

class Activity extends Model
{
    use HasFactory;

    public const TIMEZONE = 'Asia/Kuala_Lumpur';

    public const GRITT_OUTCOMES = [
        'Global' => 'Global',
        'Resilience' => 'Cekal',
        'Innovative' => 'Inovatif',
        'Trustworthy' => 'Amanah',
        'Talent' => 'Bakat',
    ];

    protected $fillable = [
        'activity_name',
        'activity_type',
        'activity_date',
        'activity_end_date',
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
        'gritt_outcome',
        'paperwork_path',
        'poster_path',
        'group_invite_url',
        'paperwork_required',
    ];

    protected $hidden = ['group_invite_url'];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'activity_end_date' => 'date',
            'registration_deadline' => 'date',
            'is_open' => 'boolean',
            'max_participants' => 'integer',
            'required_talents' => 'array',
            'paperwork_required' => 'boolean',
        ];
    }

    public function participations(): HasMany
    {
        return $this->hasMany(Participation::class);
    }

    public function programmeReport(): HasOne
    {
        return $this->hasOne(ProgrammeReport::class);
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

    public function scopeForLecturerRoster(Builder $query, int $profileId): Builder
    {
        return $query->where(fn (Builder $activities) => $activities
            ->where('accompanying_id', $profileId)
            ->orWhereHas('participations', fn (Builder $participations) => $participations->where('accompanying_id', $profileId)));
    }

    public function scopeOpen($query)
    {
        return $query->where('is_open', true);
    }

    public function scopeUpcoming($query)
    {
        return $query->where('activity_date', '>=', today(self::TIMEZONE)->toDateString());
    }

    public function scopeRegistrationOpen($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('registration_deadline')
                ->orWhere('registration_deadline', '>=', today(self::TIMEZONE)->toDateString());
        });
    }

    public function scopeUpcomingForStudents(Builder $query): Builder
    {
        return $query->open()->upcoming()->registrationOpen()->orderBy('activity_date')->orderBy('id');
    }

    public function scopeOpenForRegistration(Builder $query): Builder
    {
        return $query->open()->upcoming()->registrationOpen()->where(fn (Builder $capacity) => $capacity
            ->whereNull('max_participants')
            ->orWhere('max_participants', '>', Participation::query()
                ->selectRaw('count(*)')
                ->whereColumn('participations.activity_id', 'activities.id')));
    }

    public function scopeRegistrationClosingSoon(Builder $query): Builder
    {
        return $query->openForRegistration()
            ->where('registration_deadline', '>=', today(self::TIMEZONE)->toDateString())
            ->where('registration_deadline', '<', today(self::TIMEZONE)->addDays(7)->toDateString());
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

    public function registrationStatus(): string
    {
        return match (true) {
            ! $this->is_open => 'Closed',
            $this->activity_date->toDateString() < today(self::TIMEZONE)->toDateString() => 'Past',
            $this->registration_deadline && $this->registration_deadline->toDateString() < today(self::TIMEZONE)->toDateString() => 'Deadline Passed',
            $this->isFull() => 'Full',
            default => 'Open',
        };
    }

    public function registrationClosedReason(): ?string
    {
        return match ($this->registrationStatus()) {
            'Closed' => 'Registration for this activity is closed.',
            'Past' => 'This activity has already taken place.',
            'Deadline Passed' => 'The registration deadline has passed.',
            'Full' => 'This activity is already full. No spots remaining.',
            default => null,
        };
    }

    public function endDate(): Carbon
    {
        return $this->activity_end_date ?? $this->activity_date;
    }

    public function hasEnded(): bool
    {
        return $this->endDate()->toDateString() < today(self::TIMEZONE)->toDateString();
    }

    public function readyForRegistration(): bool
    {
        return ! $this->paperwork_required || (
            $this->paperwork_path && $this->activity_end_date && $this->registration_deadline
            && $this->max_participants && $this->gritt_outcome && $this->category?->reportingCoreArea()?->official_code
            && filled($this->location) && $this->accompanying_id
        );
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
        return StudentProfile::activeStudent()->matchingProfileTags($this->getTalentsArray());
    }

    public function invitationRecipients(): Builder
    {
        return $this->eligibleInvitationRecipients()->matchingProfileTags($this->getTalentsArray());
    }

    public function eligibleInvitationRecipients(): Builder
    {
        return StudentProfile::activeStudent()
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
