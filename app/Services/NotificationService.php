<?php

namespace App\Services;

use App\Mail\ActivityInvitationMail;
use App\Mail\GeneralNotificationMail;
use App\Mail\PasswordChangedMail;
use App\Models\Activity;
use App\Models\Notification;
use App\Models\User;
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

    public function achievementApproved(int $userId, string $title): void
    {
        $this->send(
            $userId,
            "Your achievement \"{$title}\" has been approved.",
            'achievement_approved',
            route('achievements.index')
        );
    }

    public function achievementRejected(int $userId, string $title, ?string $reason = null): void
    {
        $message = "Your achievement \"{$title}\" was rejected.".($reason ? " Reason: {$reason}" : '');
        $this->send($userId, $message, 'achievement_rejected', route('achievements.index'));
    }

    public function participationVerified(int $userId, string $activityName): void
    {
        $this->send(
            $userId,
            "Your participation in \"{$activityName}\" has been verified.",
            'participation_verified',
            route('student.participations.index')
        );
    }

    public function participationRejected(int $userId, string $activityName, ?string $reason = null): void
    {
        $message = "Your participation in \"{$activityName}\" was rejected.".($reason ? " Reason: {$reason}" : '');
        $this->send($userId, $message, 'participation_rejected', route('student.participations.index'));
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
        try {
            Mail::to($recipientEmail)->send($mailable);
        } catch (\Throwable $e) {
            Log::warning("[TalentSys Mail] Failed sending email to {$recipientEmail}: {$e->getMessage()}");
        }
    }
}
