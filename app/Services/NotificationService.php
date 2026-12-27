<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\ActivityInvitationMail;
use App\Mail\GeneralNotificationMail;
use App\Mail\PasswordChangedMail;
use App\Mail\SubmissionUpdateMail;
use App\Models\Achievement;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\Participation;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class NotificationService
{
    public function send(int $userId, string $message, string $type = 'general', ?string $link = null): Notification
    {
        $notification = Notification::create([
            'user_id' => $userId,
            'notification_message' => $message,
            'type' => $type,
            'link' => $link,
            'notification_date' => now(),
        ]);

        // If staff direct message, send email notification as well
        if ($type === 'staff_notification') {
            $user = User::find($userId);
            if ($user && ! empty($user->email)) {
                $this->safeSendMail($user->email, new GeneralNotificationMail(
                    $user,
                    'Staff Notification: Activity & Talent Alert',
                    $message,
                    $link,
                    'View in TalentSys'
                ));
            }
        }

        return $notification;
    }

    /**
     * New or corrected proof is ready for its first review. Submissions with
     * no accompanying lecturer go straight to the Coordinator.
     */
    public function proofSubmitted(Participation|Achievement $submission): void
    {
        $name = $this->submissionName($submission);
        $student = $this->studentLabel($submission);

        if ($submission instanceof Achievement && $submission->isDirectCoordinatorReview()) {
            $this->notifyCoordinators(
                "{$student} submitted proof for \"{$name}\". It has no accompanying lecturer, so it needs your review.",
                'coordinator_review_needed',
                $this->coordinatorLink($submission),
                "Proof waiting for your review: {$name}",
                $this->submissionDetails($submission),
            );

            return;
        }

        $this->notifyAssignedLecturer($submission, "{$student} submitted proof for \"{$name}\". It needs your review.");
    }

    /**
     * The Coordinator moved a waiting submission to another lecturer.
     */
    public function lecturerReassigned(Participation|Achievement $submission): void
    {
        $this->notifyAssignedLecturer(
            $submission,
            "The Coordinator assigned you \"{$this->submissionName($submission)}\" by {$this->studentLabel($submission)}. It needs your review."
        );
    }

    /**
     * First approval. Each student hears about their own proof and each
     * Coordinator gets one notice, however many were verified together.
     *
     * @param  Collection<int, Participation>|Collection<int, Achievement>  $submissions
     */
    public function lecturerVerified(Collection $submissions, User $lecturer): void
    {
        if ($submissions->isEmpty()) {
            return;
        }

        foreach ($submissions as $submission) {
            $name = $this->submissionName($submission);
            $this->notifyStudent(
                $submission,
                "Your lecturer verified your proof for \"{$name}\". It now needs final approval from the Coordinator.",
                'lecturer_verified',
                "First approval done: {$name}",
                ['Verified by' => $lecturer->name],
            );
        }

        $first = $submissions->first();
        if ($submissions->count() === 1) {
            $name = $this->submissionName($first);
            $this->notifyCoordinators(
                "{$lecturer->name} verified \"{$name}\" by {$this->studentLabel($first)}. It needs your final approval.",
                'coordinator_review_needed',
                $this->coordinatorLink($first),
                "Proof waiting for final approval: {$name}",
                $this->submissionDetails($first) + ['Verified by' => $lecturer->name],
            );

            return;
        }

        $this->notifyCoordinators(
            "{$lecturer->name} verified {$submissions->count()} submissions. They need your final approval.",
            'coordinator_review_needed',
            route($first instanceof Participation ? 'coordinator.participation-approvals.index' : 'coordinator.approvals'),
            "{$submissions->count()} submissions waiting for final approval",
            items: $submissions->map(fn ($submission) => "{$this->studentLabel($submission)}: {$this->submissionName($submission)}")->values()->all(),
        );
    }

    public function lecturerRejected(Participation|Achievement $submission, string $reason): void
    {
        $this->submissionRejected($submission, $reason, 'your lecturer');
    }

    public function coordinatorRejected(Participation|Achievement $submission, ?string $reason): void
    {
        $this->submissionRejected($submission, $reason, 'the Coordinator');
    }

    public function coordinatorApproved(Participation|Achievement $submission): void
    {
        $name = $this->submissionName($submission);
        $this->notifyStudent(
            $submission,
            "Your {$this->submissionKind($submission)} \"{$name}\" has been approved.",
            $submission instanceof Participation ? 'participation_verified' : 'achievement_approved',
            "Proof approved: {$name}",
            ['Merit points' => (string) $submission->approvalScore()],
        );
    }

    private function submissionRejected(Participation|Achievement $submission, ?string $reason, string $rejectedBy): void
    {
        $name = $this->submissionName($submission);
        $kind = $this->submissionKind($submission);
        $this->notifyStudent(
            $submission,
            "Your {$kind} \"{$name}\" was rejected.".($reason ? " Reason: {$reason}" : ''),
            $submission instanceof Participation ? 'participation_rejected' : 'achievement_rejected',
            "Proof rejected: {$name}",
            $reason ? ['Reason' => $reason] : [],
            "Your {$kind} \"{$name}\" was rejected by {$rejectedBy}. You can correct your proof and submit it again.",
        );
    }

    private function notifyStudent(
        Participation|Achievement $submission,
        string $message,
        string $type,
        string $heading,
        array $details = [],
        ?string $emailText = null,
    ): void {
        if ($user = $submission->student?->user) {
            $link = $submission instanceof Participation
                ? route('student.participations.show', $submission)
                : route('achievements.show', $submission);
            $this->sendSubmissionUpdate($user, $message, $type, $link, $heading, 'View my submission', $details, emailText: $emailText);
        }
    }

    private function notifyAssignedLecturer(Participation|Achievement $submission, string $message): void
    {
        $lecturer = $submission->accompanyingLecturer;
        if (! $lecturer?->is_active || ! $lecturer->user) {
            return;
        }

        // The queue stays reachable after the submission has been reviewed.
        $link = $submission instanceof Participation
            ? route('lecturer.verifications.index', ['activity' => $submission->activity_id])
            : route('lecturer.achievement-verifications.index');

        $this->sendSubmissionUpdate(
            $lecturer->user,
            $message,
            'lecturer_review_needed',
            $link,
            "Proof waiting for your review: {$this->submissionName($submission)}",
            'Review submission',
            $this->submissionDetails($submission),
        );
    }

    private function notifyCoordinators(string $message, string $type, string $link, string $heading, array $details = [], array $items = []): void
    {
        foreach (User::where('role', UserRole::Coordinator)->get() as $coordinator) {
            $this->sendSubmissionUpdate($coordinator, $message, $type, $link, $heading, 'Open approvals', $details, $items);
        }
    }

    /**
     * Saves the in-app notification with the review and emails the same
     * update once that review has been committed.
     */
    private function sendSubmissionUpdate(
        User $user,
        string $message,
        string $type,
        string $link,
        string $heading,
        string $actionText,
        array $details = [],
        array $items = [],
        ?string $emailText = null,
    ): void {
        $this->send($user->id, $message, $type, $link);

        if (filled($user->email)) {
            $mail = new SubmissionUpdateMail($user, Str::limit($heading, 150), $emailText ?? $message, $link, $actionText, $details, $items);
            DB::afterCommit(fn () => $this->safeSendMail($user->email, $mail));
        }
    }

    private function submissionName(Participation|Achievement $submission): string
    {
        return $submission instanceof Participation ? $submission->activity->activity_name : $submission->title;
    }

    private function submissionKind(Participation|Achievement $submission): string
    {
        return $submission instanceof Participation ? 'participation in' : 'achievement';
    }

    private function studentLabel(Participation|Achievement $submission): string
    {
        $student = $submission->student;
        $name = $student?->user?->name ?? $student?->student_name ?? 'A student';

        return $student?->matric_no ? "{$name} ({$student->matric_no})" : $name;
    }

    /**
     * @return array<string, string>
     */
    private function submissionDetails(Participation|Achievement $submission): array
    {
        return [
            'Student' => $this->studentLabel($submission),
            $submission instanceof Participation ? 'Activity' : 'Achievement' => $this->submissionName($submission),
        ];
    }

    private function coordinatorLink(Participation|Achievement $submission): string
    {
        return $submission instanceof Participation
            ? route('coordinator.participation-approvals.show', $submission)
            : route('coordinator.approvals');
    }

    public function newAnnouncement(int $userId, string $title): void
    {
        $this->send(
            $userId,
            "New announcement: {$title}",
            'announcement',
            route('student.announcements.index')
        );
    }

    public function activityInvitation(User $user, Activity $activity, bool $matched = true): bool
    {
        $activityUrl = route('student.activities.show', $activity);
        $title = Str::limit($activity->activity_name, 180);
        $notification = $activity->invitations()->firstOrCreate([
            'user_id' => $user->id,
        ], [
            'notification_message' => $matched
                ? "Your skills or interests match \"{$title}\". View the activity to register."
                : "You're invited to \"{$title}\". View the activity to register.",
            'type' => 'activity_invitation',
            'link' => $activityUrl,
            'notification_date' => now(),
        ]);

        if ($notification->wasRecentlyCreated && filled($user->email)) {
            DB::afterCommit(fn () => $this->safeSendMail($user->email, new ActivityInvitationMail(
                $user,
                $activity,
                $activityUrl,
                matched: $matched,
            )));
        }

        return $notification->wasRecentlyCreated;
    }

    /**
     * Security notice after a password change. A delivery failure is logged
     * and never undoes the change.
     */
    public function passwordChanged(User $user, string $via = PasswordChangedMail::VIA_ACCOUNT): void
    {
        if (filled($user->email)) {
            $this->safeSendMail($user->email, new PasswordChangedMail($user, now(), $via));
        }
    }

    private function safeSendMail(string $recipientEmail, $mailable): void
    {
        // Directory and demo accounts use made-up domains. Sending to them only creates bounces.
        if (Str::endsWith(Str::lower($recipientEmail), config('mail.undeliverable_suffixes', []))) {
            return;
        }

        try {
            // A batch review sends many emails in a row, so wait and retry when the mail provider asks us to slow down.
            retry(3, fn () => Mail::to($recipientEmail)->send($mailable), 1000, fn (\Throwable $e) => Str::contains(
                $e->getMessage(), ['429', 'rate limit', 'too many requests'], ignoreCase: true
            ));
        } catch (\Throwable $e) {
            Log::warning("[TalentSys Mail] Failed sending email to {$recipientEmail}: {$e->getMessage()}");
        }
    }
}
