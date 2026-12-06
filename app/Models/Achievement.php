<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Achievement extends Model
{
    use HasFactory;

    protected $fillable = [
        'student_id',
        'title',
        'level',
        'category_id',
        'participation_id',
        'accompanying_id',
        'date_achieved',
        'event_name',
        'organizer',
        'location',
        'description',
        'certificate',
        'event_photo_path',
        'status',
        'score',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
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
            'date_achieved' => 'date',
            'reviewed_at' => 'datetime',
            'lecturer_reviewed_at' => 'datetime',
            'coordinator_reviewed_at' => 'datetime',
        ];
    }

    public function approvalScore(): int
    {
        return (int) (config('achievements.scores')[$this->level] ?? config('achievements.default_score'));
    }

    public function lecturerReassignments(): HasMany
    {
        return $this->hasMany(LecturerReassignment::class)->latest()->orderByDesc('id');
    }

    public function scopeWithCurrentCategory(Builder $query): Builder
    {
        return $query->with(['category' => fn ($category) => $category->selectable()]);
    }

    public function scopeAwaitingCoordinatorReview(Builder $query): Builder
    {
        return $query->whereNull('participation_id')
            ->where('status', 'pending')
            ->where('lecturer_status', 'verified')
            ->where('coordinator_status', 'pending');
    }

    public function scopeAwaitingLecturerReview(Builder $query): Builder
    {
        return $query->whereNull('participation_id')
            ->where('status', 'pending')
            ->where('lecturer_status', 'pending')
            ->where('coordinator_status', 'pending')
            ->withEvidence();
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function participation()
    {
        return $this->belongsTo(Participation::class);
    }

    public function accompanyingLecturer()
    {
        return $this->belongsTo(AccompanyingLecturer::class, 'accompanying_id');
    }

    public function reviewedBy()
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function lecturerReviewer()
    {
        return $this->belongsTo(User::class, 'lecturer_reviewed_by');
    }

    public function coordinatorReviewer()
    {
        return $this->belongsTo(User::class, 'coordinator_reviewed_by');
    }

    public function isSelfSubmitted(): bool
    {
        return $this->participation_id === null;
    }

    public function hasEvidence(): bool
    {
        return filled($this->certificate) || filled($this->event_photo_path);
    }

    public function scopeWithEvidence(Builder $query): Builder
    {
        return $query->where(fn (Builder $evidence) => $evidence
            ->where('certificate', '<>', '')
            ->orWhere('event_photo_path', '<>', ''));
    }

    public function reviewStage(): string
    {
        return match (true) {
            $this->status === 'approved' => 'Approved',
            $this->status === 'rejected' => 'Needs Correction',
            $this->lecturer_status === 'verified' => 'Awaiting Coordinator',
            ! $this->hasEvidence() => 'Awaiting Proof',
            default => 'Awaiting Lecturer',
        };
    }
}
