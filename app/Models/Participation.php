<?php

namespace App\Models;

use App\Enums\AchievementOutcome;
use App\Models\Concerns\HasEventPhotos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Participation extends Model
{
    use HasEventPhotos, HasFactory;

    public const REVIEW_STAGES = ['Awaiting Proof', 'Awaiting Lecturer', 'Awaiting Coordinator', 'Approved', 'Needs Correction'];

    protected $fillable = [
        'student_id',
        'activity_id',
        'participation_role',
        'outcome',
        'participation_status',
        'accompanying_id',
        'certificate_path',
        'event_photo_path',
        'event_photo_paths',
        'verification_notes',
        'rejection_reason',
        'verified_by',
        'verified_at',
        'lecturer_status',
        'lecturer_notes',
        'lecturer_reviewed_by',
        'lecturer_reviewed_at',
        'coordinator_status',
        'coordinator_notes',
        'coordinator_reviewed_by',
        'coordinator_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'verified_at' => 'datetime',
            'outcome' => AchievementOutcome::class,
            'event_photo_paths' => 'array',
            'lecturer_reviewed_at' => 'datetime',
            'coordinator_reviewed_at' => 'datetime',
        ];
    }

    public function achievementLevel(): ?string
    {
        return config('achievements.activity_to_achievement_level')[$this->activity->activity_level] ?? null;
    }

    public function approvalScore(): int
    {
        return AchievementOutcome::pointsFor($this->achievementLevel(), $this->outcome);
    }

    public function lecturerReassignments(): HasMany
    {
        return $this->hasMany(LecturerReassignment::class)->latest()->orderByDesc('id');
    }

    public function scopeAwaitingCoordinatorReview(Builder $query): Builder
    {
        return $query->where('participation_status', 'pending')
            ->where('lecturer_status', 'verified')
            ->where('coordinator_status', 'pending');
    }

    public function scopeAwaitingLecturerReview(Builder $query): Builder
    {
        return $query->where('participation_status', 'pending')
            ->where('lecturer_status', 'pending')
            ->where('coordinator_status', 'pending')
            ->withEvidence();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(StudentProfile::class, 'student_id');
    }

    public function activity(): BelongsTo
    {
        return $this->belongsTo(Activity::class);
    }

    public function accompanyingLecturer(): BelongsTo
    {
        return $this->belongsTo(AccompanyingLecturer::class, 'accompanying_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function lecturerReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lecturer_reviewed_by');
    }

    public function coordinatorReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'coordinator_reviewed_by');
    }

    public function isVerified(): bool
    {
        return $this->participation_status === 'verified';
    }

    public function scopeVerified($query)
    {
        return $query->where('participation_status', 'verified');
    }

    public function hasEvidence(): bool
    {
        return filled($this->certificate_path) || $this->eventPhotos() !== [];
    }

    public function scopeWithEvidence(Builder $query): Builder
    {
        return $query->where(fn (Builder $evidence) => $evidence
            ->whereRaw("coalesce(trim(certificate_path), '') <> ''")
            ->orWhereRaw("coalesce(trim(event_photo_path), '') <> ''")
            ->orWhere(fn (Builder $photos) => $photos->whereNotNull('event_photo_paths')->whereJsonLength('event_photo_paths', '>', 0)));
    }

    public function reviewStage(): string
    {
        return match (true) {
            $this->isVerified() || $this->coordinator_status === 'approved' => 'Approved',
            $this->participation_status === 'rejected' => 'Needs Correction',
            $this->lecturer_status === 'verified' => 'Awaiting Coordinator',
            ! $this->hasEvidence() => 'Awaiting Proof',
            default => 'Awaiting Lecturer',
        };
    }

    public function scopeForReviewStage(Builder $query, string $stage): Builder
    {
        // Keep this precedence aligned with reviewStage(), including historical approved records.
        $query->whereRaw(
            "case
                when participation_status = 'verified' or coordinator_status = 'approved' then 'Approved'
                when participation_status = 'rejected' then 'Needs Correction'
                when lecturer_status = 'verified' then 'Awaiting Coordinator'
                else 'Awaiting Proof'
            end = ?",
            [$stage === 'Awaiting Lecturer' ? 'Awaiting Proof' : $stage],
        );

        return match ($stage) {
            'Awaiting Lecturer' => $query->withEvidence(),
            'Awaiting Proof' => $query->whereNot(fn (Builder $participation) => $participation->withEvidence()),
            default => $query,
        };
    }

    public function hasEditableProofStatus(): bool
    {
        return in_array($this->participation_status, ['pending', 'rejected'], true);
    }

    public function canSubmitProof(): bool
    {
        return $this->hasEditableProofStatus() && $this->activity->hasEnded();
    }

    public function proofActionLabel(): string
    {
        return match (true) {
            $this->participation_status === 'rejected' => 'Resubmit Proof',
            $this->hasEvidence() => 'Replace Proof',
            default => 'Upload Proof',
        };
    }
}
