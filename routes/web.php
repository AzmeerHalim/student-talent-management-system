<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\ActivityPosterController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Coordinator\AnnouncementBroadcastController;
use App\Http\Controllers\Coordinator\AwardController;
use App\Http\Controllers\Coordinator\CategoryAwardController;
use App\Http\Controllers\Coordinator\LecturerReassignmentController;
use App\Http\Controllers\Coordinator\ParticipationApprovalController;
use App\Http\Controllers\Coordinator\UserManagementController;
use App\Http\Controllers\Itc\ActivityController as ItcActivityController;
use App\Http\Controllers\Lecturer\AchievementVerificationController;
use App\Http\Controllers\Lecturer\ActivityRosterController;
use App\Http\Controllers\Lecturer\VerificationController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Management\SearchController as ManagementSearchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Reports\ApprovedPaperworkController;
use App\Http\Controllers\Reports\ProgrammeExportController;
use App\Http\Controllers\Reports\ReportExportController;
use App\Http\Controllers\Student\ActivityController as StudentActivityController;
use App\Http\Controllers\Student\AnnouncementController as StudentAnnouncementController;
use App\Http\Controllers\Student\AwardController as StudentAwardController;
use App\Http\Controllers\Student\ParticipationController;
use App\Http\Controllers\Student\ProfilePhotoController;
use App\Http\Controllers\StudentController;
use App\Http\Controllers\StudentEvidenceController;
use Illuminate\Support\Facades\Route;

Route::post('/language/{locale}', LocaleController::class)
    ->whereIn('locale', config('app.supported_locales'))
    ->name('locale.update');

/*
|--------------------------------------------------------------------------
| STUDENT AREA
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', fn () => redirect()->route(auth()->user()->role->dashboardRoute()))->name('dashboard');
});

// Shared: leaderboard accessible to all authenticated roles
Route::middleware(['auth'])->group(function () {
    Route::get('/leaderboard', [StudentController::class, 'leaderboard'])->name('leaderboard');
    Route::get('/profile/photo/leaderboard/{student}/{filename}', [ProfilePhotoController::class, 'showForLeaderboard'])
        ->whereNumber('student')->name('leaderboard.photo.show');
    Route::get('/history', [StudentController::class, 'history'])->name('history');
    Route::get('/activities/{activity}/approved-paperwork', ApprovedPaperworkController::class)->name('activities.paperwork');
    Route::get('/activities/{activity}/poster', ActivityPosterController::class)->name('activities.poster');
    Route::get('/evidence/participations/{participation}/{file}', [StudentEvidenceController::class, 'participation'])
        ->whereNumber('participation')->where('file', 'certificate|[1-9][0-9]*')->name('evidence.participations');
    Route::get('/evidence/achievements/{achievement}/{file}', [StudentEvidenceController::class, 'achievement'])
        ->whereNumber('achievement')->where('file', 'certificate|[1-9][0-9]*')->name('evidence.achievements');
});

Route::middleware(['auth', 'student', 'verified'])->group(function () {
    Route::get('/student/dashboard', [StudentController::class, 'dashboard'])->name('student.dashboard');

    // Profile
    Route::get('/profile', [StudentController::class, 'profile'])->name('profile');
    Route::get('/profile/edit', [StudentController::class, 'editProfile'])->name('profile.edit');
    Route::post('/profile/update', [StudentController::class, 'updateProfile'])->name('profile.update');
    Route::get('/profile/photo/{filename}', [ProfilePhotoController::class, 'show'])->name('profile.photo.show');
    Route::post('/profile/photo', [ProfilePhotoController::class, 'update'])->name('profile.photo.update');

    // Achievements
    Route::resource('achievements', AchievementController::class);

    // Activities & Participations
    Route::prefix('student')->name('student.')->group(function () {
        Route::get('activities', [StudentActivityController::class, 'index'])->name('activities.index');
        Route::get('activities/{activity}', [StudentActivityController::class, 'show'])->name('activities.show');

        Route::get('participations', [ParticipationController::class, 'index'])->name('participations.index');
        Route::get('activities/{activity}/join', [ParticipationController::class, 'create'])->name('participations.create');
        Route::post('activities/{activity}/join', [ParticipationController::class, 'store'])->name('participations.store');
        Route::get('participations/{participation}', [ParticipationController::class, 'show'])->name('participations.show');
        Route::get('participations/{participation}/upload', [ParticipationController::class, 'edit'])->name('participations.edit');
        Route::put('participations/{participation}/upload', [ParticipationController::class, 'update'])->name('participations.update');

        Route::get('awards', [StudentAwardController::class, 'index'])->name('awards.index');

        Route::get('announcements', [StudentAnnouncementController::class, 'index'])->name('announcements.index');
        Route::get('announcements/{announcement}', [StudentAnnouncementController::class, 'show'])->name('announcements.show');

        Route::get('notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
    });
});

/*
|--------------------------------------------------------------------------
| COORDINATOR AREA (Talent Unit FSKTM)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'coordinator'])->prefix('coordinator')->name('coordinator.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Achievement approvals
    Route::get('/approvals', [AchievementController::class, 'adminIndex'])->name('approvals');
    Route::get('/approvals/awaiting-lecturer', [AchievementController::class, 'coordinatorAwaitingLecturer'])->name('approvals.awaiting-lecturer');
    Route::post('/approvals/awaiting-lecturer/{type}/{id}/reassign', [LecturerReassignmentController::class, 'store'])
        ->whereIn('type', ['achievements', 'participations'])->whereNumber('id')->name('approvals.reassign-lecturer');
    Route::post('/approvals/bulk-approve', [AchievementController::class, 'bulkApprove'])->name('approvals.bulk-approve');
    Route::post('/approvals/bulk-reject', [AchievementController::class, 'bulkReject'])->name('approvals.bulk-reject');

    Route::get('/achievements/history', [AchievementController::class, 'history'])->name('achievements.history');
    Route::post('/achievements/{id}/approve', [AchievementController::class, 'approve'])->whereNumber('id')->name('achievements.approve');
    Route::post('/achievements/{id}/reject', [AchievementController::class, 'reject'])->whereNumber('id')->name('achievements.reject');

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');

    // Legacy student management links point to Users.
    Route::get('/students', [UserManagementController::class, 'legacyStudents'])->name('students');
    Route::get('/students/{id}/edit', [UserManagementController::class, 'legacyStudentEdit'])->whereNumber('id')->name('students.edit');
    Route::post('/students/{id}/update', [UserManagementController::class, 'legacyStudentUpdate'])->whereNumber('id')->name('students.update');
    Route::post('/students/{student}/archive', [UserManagementController::class, 'archiveStudent'])->name('students.archive');
    Route::post('/students/{student}/restore', [UserManagementController::class, 'restoreStudent'])->name('students.restore');

    // Category leaderboard
    Route::get('/category/{id}/leaderboard', [StudentController::class, 'categoryLeaderboard'])->name('category.leaderboard');

    // User management
    Route::resource('users', UserManagementController::class)->except(['show']);

    // Awards
    Route::get('/awards', [AwardController::class, 'index'])->name('awards.index');
    Route::get('/awards/create', [AwardController::class, 'create'])->name('awards.create');
    Route::post('/awards', [AwardController::class, 'store'])->name('awards.store');
    Route::get('/awards/top', [AwardController::class, 'topPerformers'])->name('awards.top');
    Route::get('/awards/categories', [CategoryAwardController::class, 'index'])->name('awards.categories.index');
    Route::post('/awards/categories', [CategoryAwardController::class, 'store'])->name('awards.categories.store');

    // Participation approvals (two-stage: lecturer -> coordinator)
    Route::get('/participation-approvals', [ParticipationApprovalController::class, 'index'])->name('participation-approvals.index');
    Route::get('/participation-approvals/history', [ParticipationApprovalController::class, 'history'])->name('participation-approvals.history');
    Route::get('/participation-approvals/{participation}', [ParticipationApprovalController::class, 'show'])->name('participation-approvals.show');
    Route::post('/participation-approvals/{participation}/approve', [ParticipationApprovalController::class, 'approve'])->name('participation-approvals.approve');
    Route::post('/participation-approvals/{participation}/reject', [ParticipationApprovalController::class, 'reject'])->name('participation-approvals.reject');

    // Announcements
    Route::get('/announcements', [AnnouncementBroadcastController::class, 'index'])->name('announcements.index');
    Route::get('/announcements/create', [AnnouncementBroadcastController::class, 'create'])->name('announcements.create');
    Route::post('/announcements', [AnnouncementBroadcastController::class, 'store'])->name('announcements.store');
    Route::delete('/announcements/{announcement}', [AnnouncementBroadcastController::class, 'destroy'])->name('announcements.destroy');

    // Reports
    Route::get('/reports', [ReportsController::class, 'index'])->name('reports');
    Route::get('/reports/export', [ReportsController::class, 'export'])->name('reports.export');

    // Settings
    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
});

/*
|--------------------------------------------------------------------------
| LECTURER AREA (Accompanying Lecturer)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'lecturer'])->prefix('lecturer')->name('lecturer.')->group(function () {
    Route::get('/dashboard', [VerificationController::class, 'dashboard'])->name('dashboard');
    Route::get('/activities', [ActivityRosterController::class, 'index'])->name('activities.index');
    Route::get('/activities/{activity}/participants', [ActivityRosterController::class, 'show'])->name('activities.participants');
    Route::get('/verifications', [VerificationController::class, 'index'])->name('verifications.index');
    Route::get('/verifications/history', [VerificationController::class, 'history'])->name('verifications.history');
    Route::get('/verifications/{participation}', [VerificationController::class, 'show'])->name('verifications.show');
    Route::post('/verifications/bulk-verify', [VerificationController::class, 'bulkVerify'])->name('verifications.bulk-verify');
    Route::post('/verifications/bulk-reject', [VerificationController::class, 'bulkReject'])->name('verifications.bulk-reject');
    Route::post('/verifications/{participation}/verify', [VerificationController::class, 'verify'])->name('verifications.verify');
    Route::post('/verifications/{participation}/reject', [VerificationController::class, 'reject'])->name('verifications.reject');

    // Two-stage self-submitted achievements
    Route::get('/achievement-verifications', [AchievementVerificationController::class, 'index'])->name('achievement-verifications.index');
    Route::get('/achievement-verifications/history', [AchievementVerificationController::class, 'history'])->name('achievement-verifications.history');
    Route::get('/achievement-verifications/{achievement}', [AchievementVerificationController::class, 'show'])->name('achievement-verifications.show');
    Route::post('/achievement-verifications/bulk-verify', [AchievementVerificationController::class, 'bulkVerify'])->name('achievement-verifications.bulk-verify');
    Route::post('/achievement-verifications/bulk-reject', [AchievementVerificationController::class, 'bulkReject'])->name('achievement-verifications.bulk-reject');
    Route::post('/achievement-verifications/{achievement}/verify', [AchievementVerificationController::class, 'verify'])->name('achievement-verifications.verify');
    Route::post('/achievement-verifications/{achievement}/reject', [AchievementVerificationController::class, 'reject'])->name('achievement-verifications.reject');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('notifications.readAll');
});

/*
|--------------------------------------------------------------------------
| ITC ADMIN AREA
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'itc'])->prefix('itc')->name('itc.')->group(function () {
    Route::get('/dashboard', [ItcActivityController::class, 'dashboard'])->name('dashboard');

    Route::resource('activities', ItcActivityController::class);
    Route::post('activities/{activity}/invite', [ItcActivityController::class, 'inviteMatchedStudents'])->name('activities.invite');
    Route::post('activities/{activity}/invite/selected', [ItcActivityController::class, 'inviteSelectedStudents'])->name('activities.invite.selected');
    Route::patch('activities/{activity}/registration', [ItcActivityController::class, 'updateRegistration'])->name('activities.registration.update');
    Route::get('activities/{activity}/registrations/{format}', [ProgrammeExportController::class, 'registrations'])->whereIn('format', ['pdf', 'docx', 'xlsx'])->name('activities.registrations');

    Route::get('/talent-search', [ManagementSearchController::class, 'index'])->name('talent-search');

});

/*
|--------------------------------------------------------------------------
| Coordinator report exports (existing public URLs)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'coordinator'])->prefix('management')->name('management.')->group(function () {
    Route::get('/reports/achievements', [ReportExportController::class, 'achievements'])->name('reports.achievements');
    Route::get('/reports/students', [ReportExportController::class, 'students'])->name('reports.students');
});

// Shared: notify selected students (ITC Admin + Coordinator)
Route::middleware(['auth'])->post('/notify-students', [ManagementSearchController::class, 'notifySelected'])->name('notify.students');

/*
|--------------------------------------------------------------------------
| Legacy admin.* aliases for backward compat
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'coordinator'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/approvals', [AchievementController::class, 'adminIndex'])->name('approvals');
    Route::post('/approvals/bulk-approve', [AchievementController::class, 'bulkApprove'])->name('approvals.bulk-approve');
    Route::post('/approvals/bulk-reject', [AchievementController::class, 'bulkReject'])->name('approvals.bulk-reject');
    Route::get('/achievements/history', [AchievementController::class, 'history'])->name('achievements.history');
    Route::post('/achievements/{id}/approve', [AchievementController::class, 'approve'])->whereNumber('id')->name('achievements.approve');
    Route::post('/achievements/{id}/reject', [AchievementController::class, 'reject'])->whereNumber('id')->name('achievements.reject');

    Route::get('/categories', [CategoryController::class, 'index'])->name('categories');

    Route::get('/students', [UserManagementController::class, 'legacyStudents'])->name('students');
    Route::get('/students/{id}/edit', [UserManagementController::class, 'legacyStudentEdit'])->whereNumber('id')->name('students.edit');
    Route::post('/students/{id}/update', [UserManagementController::class, 'legacyStudentUpdate'])->whereNumber('id')->name('students.update');

    Route::get('/reports', [ReportsController::class, 'index'])->name('reports');
    Route::get('/reports/export', [ReportsController::class, 'export'])->name('reports.export');

    Route::get('/participation-approvals', [ParticipationApprovalController::class, 'index'])->name('participation-approvals.index');
    Route::get('/participation-approvals/history', [ParticipationApprovalController::class, 'history'])->name('participation-approvals.history');
    Route::get('/participation-approvals/{participation}', [ParticipationApprovalController::class, 'show'])->name('participation-approvals.show');
    Route::post('/participation-approvals/{participation}/approve', [ParticipationApprovalController::class, 'approve'])->name('participation-approvals.approve');
    Route::post('/participation-approvals/{participation}/reject', [ParticipationApprovalController::class, 'reject'])->name('participation-approvals.reject');

    Route::get('/settings', [SettingsController::class, 'edit'])->name('settings');
    Route::put('/settings', [SettingsController::class, 'update'])->name('settings.update');
});

require __DIR__.'/auth.php';
