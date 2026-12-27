# AGENTS.md — Master Architecture & Agent Operational Guidelines

> **Project:** TalentSys (Student Talent Management System / STRMS)  
> **Faculty/Institution:** Faculty of Computer Science & Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia (UTHM)  
> **Repository:** `AzmeerHalim/student-talent-management-system` (Local: `student-talent-system`)  
> **Core Stack:** Laravel 12 (PHP 8.4), MySQL/MariaDB, Blade Templates, TailwindCSS, Alpine.js, Lucide Icons, Vite\
> **Primary Rule for AI Agents:** Read and adhere strictly to this document before and after making any modifications. Update this document whenever schema, roles, or core workflows change.
> Before changing the interface, read [DESIGN.md](DESIGN.md) and follow its layout, visual, and responsive conventions.

---

## 1. System Mission & Institutional Context

TalentSys is a full-lifecycle student talent and achievement tracking platform built specifically for **FSKTM, UTHM**. The platform solves the problem of scattered extracurricular and co-curricular records by providing:
1. **Verified Proof of Talent**: Lecturer and Coordinator review for student activities and accompanied submissions, with direct Coordinator review for self-submissions without an accompanying FSKTM lecturer.
2. **Automated Merit & Real-Time Leaderboard**: Dynamically ranked student standing based on verified performance and weightings.
3. **Smart Talent-Matching**: Matching ITC activities against registered student skills and interests to auto-invite eligible candidates.
4. **Auditability & Reporting**: Executive dashboards and PDF/Excel exportable reports for faculty management and university student affairs.

---

## 2. Technology Stack & Key Dependencies

| Component | Technology / Library | Version / Details |
|---|---|---|
| **Framework** | Laravel Framework | `^12.0` (PHP `~8.4.0`, also used by GitHub Actions) |
| **Authentication** | Laravel Breeze | Session-based auth with custom role-based redirects |
| **Database** | MySQL / MariaDB | Relational schema with migrations in `database/migrations` |
| **Asset Bundler** | Vite | `^7.0.7` via `laravel-vite-plugin` |
| **Frontend Styling** | TailwindCSS + `@tailwindcss/forms` | `^3.1` / Vite plugin |
| **Frontend Interactivity**| Alpine.js | Embedded for modals, sidebar toggles, and reactive tabs |
| **UI Icons** | Lucide Icons (`lucide.createIcons()`) | CDN-loaded or icon components |
| **Charts** | Chart.js | Used in dashboards and reporting views |
| **PDF Generation** | `barryvdh/laravel-dompdf` | `^3.1` |
| **Spreadsheet Exports**| `maatwebsite/excel` | `^3.1` (Export classes in `app/Exports/`) |
| **Testing** | Pest PHP + Mockery | `pestphp/pest` `^3.8` |
| **Code Style** | Laravel Pint | `^1.32.2` |

---

## 3. User Roles & Access Control (RBAC)

The system defines four user roles in the PHP backed enum `App\Enums\UserRole`.

```php
namespace App\Enums;

enum UserRole: string
{
    case Student = 'student';
    case Coordinator = 'coordinator';
    case Lecturer = 'lecturer';
    case ItcAdmin = 'itc_admin';
}
```

### Role Breakdown & Responsibilities

| Role | Enum Key | Portal Label | Route Prefix / Middleware | Primary Scope |
|---|---|---|---|---|
| **Student** | `student` | Student Portal | `/student` (`student`) | Browse activities, join and submit proof, track or resubmit achievements, view points, leaderboard, profile, and coordinator-issued awards. |
| **Coordinator** | `coordinator` | Coordinator Portal | `/coordinator` (`coordinator`) | Faculty administrator and final stage-2 approver. Manages users, students, awards, announcements, personal account settings, and categories mapped to the official catalogue. Can view the shared leaderboard and export reports on students and achievements. The Approvals workspace links both final queues, cases awaiting lecturer review, and decision history. Legacy `/admin` routes also use this role. |
| **Lecturer** | `lecturer` | Lecturer Portal | `/lecturer` (`lecturer`) | Stage-1 verifier for assigned participations and self-submitted achievements with evidence. |
| **ITC Admin** | `itc_admin` | ITC Admin Portal | `/itc` (`itc`) | Creates activities with approved paperwork, tracks registration and verification, exports registration rosters, and finds and invites students by skills and interests. |

### Middleware Registration (`bootstrap/app.php`)
```php
$middleware->alias([
    'admin' => \App\Http\Middleware\CoordinatorMiddleware::class,
    'student' => \App\Http\Middleware\StudentMiddleware::class,
    'coordinator' => \App\Http\Middleware\CoordinatorMiddleware::class,
    'lecturer' => \App\Http\Middleware\LecturerMiddleware::class,
    'itc' => \App\Http\Middleware\ItcAdminMiddleware::class,
]);
```

The `/management/reports/*` download URLs use the Coordinator guard. ITC Admin and Coordinator can notify selected students through `/notify-students`.

Apply the legacy demo role migration before serving requests with the four-role enum. It removes the two seeded Committee and Student Affairs accounts after checking their identities and foreign-key references. If it reports another account or linked records, resolve those explicitly before deploying.

---

## 4. Database Architecture & Key Entities

```mermaid
erDiagram
    USERS ||--o| STUDENT_PROFILES : "has one"
    USERS ||--o| ACCOMPANYING_LECTURERS : "has one"
    USERS ||--o{ NOTIFICATIONS : "receives"
    USERS ||--o{ ANNOUNCEMENTS : "publishes"
    ACTIVITIES ||--o{ NOTIFICATIONS : "tracks invitations"
    ACTIVITIES ||--o| PROGRAMME_REPORTS : "has a report"
    ACTIVITIES ||--o{ PROGRAMME_ATTENDEES : "records attendance"
    STUDENT_PROFILES ||--o{ PROGRAMME_ATTENDEES : "attends"

    CATEGORIES ||--o{ ACTIVITIES : "categorizes"
    CATEGORIES ||--o{ ACHIEVEMENTS : "categorizes"
    CATEGORIES ||--o{ CATEGORY_AWARD_DECISIONS : "recognizes"
    CATEGORY_AWARD_DECISIONS ||--o{ STUDENT_AWARDS : "issues"

    STUDENT_PROFILES ||--o{ PARTICIPATIONS : "registers"
    STUDENT_PROFILES ||--o{ ACHIEVEMENTS : "owns"
    STUDENT_PROFILES ||--o| MERITS : "computed score"
    STUDENT_PROFILES ||--o| LEADERBOARD : "rank snapshot"
    STUDENT_PROFILES ||--o{ STUDENT_AWARDS : "receives"

    ACTIVITIES ||--o{ PARTICIPATIONS : "contains"
    ACCOMPANYING_LECTURERS ||--o{ ACTIVITIES : "advises"
    ACCOMPANYING_LECTURERS ||--o{ ACHIEVEMENTS : "verifies"
    PARTICIPATIONS ||--o| ACHIEVEMENTS : "auto-creates upon approval"
    PARTICIPATIONS ||--o{ LECTURER_REASSIGNMENTS : "records changes"
    ACHIEVEMENTS ||--o{ LECTURER_REASSIGNMENTS : "records changes"
```

### Critical Entity Details & Conventions

1. **`User` (`app/Models/User.php`)**:
   - Contains core authentication credentials (`name`, `username`, `email`, `password`, `role`).
   - Links to `studentProfile()` (`hasOne(StudentProfile::class)`). Note: `student()` is deprecated in favor of `studentProfile()`.
   - Role helpers include `isStudent()`, `isCoordinator()`, `isLecturer()`, and `isItcAdmin()`.

2. **`StudentProfile` (`app/Models/StudentProfile.php`)**:
   - Stores student metadata including `matric_no`, `ic_number`, `phone`, `programme`, `year`, `cgpa`, `faculty`, `department`, `skills` (JSON array), `interests` (JSON array), and `student_status`. The historical cluster assignments and talent headlines are retained in the database. Student and coordinator profile editing use skills and interests.
   - The nullable `profile_photo_path` stores the student's profile picture on the private local disk.
   - Helper methods: `getTotalScore()`, `getScoreByCategory($id)`.

3. **`Activity` (`app/Models/Activity.php`)**:
   - Managed by ITC Admin.
   - Fields: `activity_name`, `activity_type`, `activity_date`, `registration_deadline`, `category_id`, `accompanying_id`, `max_participants`, `required_talents` (JSON array), `is_open`.
   - The activity end date, GRITT outcome, and approved paperwork path support programme registration and verification. The private PDF is accessible to ITC, Coordinator, and the assigned accompanying lecturer or participation reviewer. `paperwork_required` enables publication requirements for new activities without retroactively closing legacy events.
   - The nullable `poster_path` points to an optional JPG, PNG, or WebP image up to 2 MB on the private local disk. ITC can upload, replace, or remove it. Students see it on Activity Details. The authenticated poster endpoint serves Student and ITC accounts and is excluded from service worker caching.
   - The nullable `group_invite_url` stores an optional HTTP or HTTPS group invitation. ITC can change or clear it in the activity form. The link is visible to students only after they register for the activity. Apply its migration before serving the form.
   - Matching checks activity terms in active students' current skills or interests. Activity terms are stored in `required_talents`. When registration is open and there are zero eligible matches, ITC can search for active students by name or matric number and send selected invitations in Activity Details. Both paths exclude prior recipients and students who already registered, recheck eligibility before sending, and track invitations through `notifications.invited_activity_id`. A registration on or after the recorded invitation counts toward conversion.

4. **`Participation` (`app/Models/Participation.php`)**:
   - Represents a student joining an `Activity`.
   - Verification stages: `lecturer_status` (pending/verified/rejected) → `coordinator_status` (pending/approved/rejected).
   - When coordinator approves, an `Achievement` record is automatically generated for the student.

5. **`Achievement` (`app/Models/Achievement.php`)**:
   - Two entry paths:
     1. **Self-submitted** (`participation_id === null`): Student manually enters competition/award details + evidence.
     2. **Participation-generated** (`participation_id !== null`): Created automatically upon coordinator approval of activity participation.
   - Tracks `outcome`, `lecturer_status`, `coordinator_status`, awarded `score`, and the `certificate` path. Achievements and participations store photo lists in `event_photo_paths`. The legacy `event_photo_path` supplies the original single photo when a list is absent. New self-submissions can explicitly set `requires_lecturer_review` to false by choosing None in the accompanying lecturer field.

6. **`Merit` & `Leaderboard`**:
   - Derived tables storing cached sums of approved achievement scores and computed global rankings.

---

## 5. Core Workflows & Business Logic

### Workflow A: Self-Submitted Achievement
```
1. Student selects Participation, Bronze, Silver, or Gold and submits a PDF certificate and at least one event photo.
   ↳ Select an active, linked FSKTM lecturer when one accompanied the student, including for external programmes.
   ↳ Select None when no FSKTM lecturer accompanied the student. Enter the phone number of the person in charge of the programme. The submission enters the Coordinator queue directly and the number appears on its approval card.
   ↳ Achievement status: pending, lecturer_status: pending, coordinator_status: pending
2. Stage 1 — Lecturer Verification:
   ↳ Assigned lecturer reviews the evidence through the Lecturer Portal
   ↳ If verified: lecturer_status = 'verified'
3. Coordinator Approval:
   ↳ Coordinator approves a lecturer-verified or direct submission and the configured score is applied
   ↳ coordinator_status = 'approved', status = 'approved'
4. Event Trigger (AchievementObserver):
   ↳ Fires MeritService::recomputeAll()
   ↳ Updates merits and leaderboard rankings
5. Student is notified of each lecturer and Coordinator decision by email and in-app. A rejected record can be corrected and resubmitted using the current lecturer selection.
```

### Workflow B: Activity Participation & Auto-Achievement
```
1. ITC Admin creates the activity with an active, linked lecturer account.
   ↳ Preview matched students on Activity Details or select auto-invite when creating the activity.
2. NotificationService dispatches In-App notification + branded HTML Email (ActivityInvitationMail) to matched students
3. Student receives email with direct portal link and registers for Activity
   ↳ New registrations record Participant automatically.
   ↳ When an invite link is set, registration opens Participation Details with a Join group action. Registered students can also open the link from Activity Details.
4. Student attends the activity, selects Participation, Bronze, Silver, or Gold, and submits a PDF certificate and at least one event photo.
   ↳ Uploads, replacements, and resubmissions open the day after the programme end date in Asia/Kuala_Lumpur. Activities with no end date use the start date. My Participations shows the opening date.
   ↳ Registrations without evidence are excluded from the lecturer queue.
5. Stage 1 — Accompanying Lecturer verifies participation
6. Stage 2 — Coordinator approves participation
   ↳ Achievement record is automatically created with the approved result and score
   ↳ MeritService recomputes rankings globally
   ↳ Student is notified of each lecturer and Coordinator decision by email and in-app
   ↳ ITC can see the decision on the Activity Details roster. Closing registration preserves participation history.
```

The Student Dashboard previews the next four open activities with an upcoming date and an active registration deadline in a sticky right sidebar on wide screens. The full list shares these filters and orders activities by date, then ID. The My Participations menu opens the student's registrations, proof uploads, and review statuses.

Both student proof forms require one PDF certificate up to 2 MB and one to five JPG or PNG photos at 500 KB each. The browser resizes and compresses oversized photos before upload. The server validates file count, type, and size. On edit, an existing PDF and photo set can be kept. Selecting photos replaces the saved set and selecting a new PDF replaces the certificate independently. Legacy evidence remains viewable and retains its review status. Resubmission requires any missing evidence, including a PDF to replace a legacy image certificate. Participation approval copies the evidence paths to the generated achievement and shares the files. Apply the incremental photo-list migration before deploying the forms and allow at least a 2 MB file and 5 MB request body in the web server and PHP upload settings.

Student evidence uses the private local disk. Authenticated evidence routes check the record owner, active assigned lecturer, or Coordinator and prevent shared caching. An automatically generated achievement shares its participation's files, and the lecturer accesses those files from the participation. Run `php artisan evidence:privatize` during deployment to move legacy files without changing record paths. See [the pre-hosting runbook](docs/pre-hosting.md) for verification and hosted release checks.

ITC manages upcoming events and near-term deadlines from its dashboard. The Activities list filters by name or organiser, date, category, level, and effective registration status. Creation and editing return to Activity Details. Each opened create form carries a `submission_key`. `ActivityController::createActivityOnce()` keeps it in the cache for a day, so a repeated submit opens the activity already created and sends no further invitations. The form also disables its button while submitting. Duplication prefills a new form with fresh dates, and auto-invite is opt-in. The ITC-only registration action closes or reopens registration without changing the roster. Reopening checks the activity date, deadline, and capacity. Roster search and stage filters use the existing two-stage review rules. Talent Search filters active students by profile skill, interest, or both. ITC reviews selected students and the message before sending a notification.

Apply the activity poster migration before serving the new activity forms. Posters are optional when registration opens. Duplicating an activity starts with an empty poster upload.

### Programme Paperwork and Exports

- New registrations require the approved PDF, start and end dates, deadline, capacity, venue, official Lampiran H core area, GRITT outcome, and accompanying lecturer. The approved PDF is uploaded after external approval. The deadline is inclusive in Asia/Kuala_Lumpur, and the registration transaction locks the activity before checking capacity and duplicate sign-ups. ITC can export all sign-ups in English as List of Students Who Joined the Programme in PDF, Word, or Excel.
- `categories.official_code` stores the 16 Lampiran H codes. The Coordinator Categories page also adds custom categories linked to one official area through `lampiran_h_category_id`. Activities and self-submitted achievements can use either kind. Historical categories remain attached to their records and are omitted from the coordinator catalogue and new-record selectors. GRITT is recorded separately from the activity category.
- Student views show current catalogue categories in labels, merit breakdowns, forms, and leaderboard filters. Old category links still count toward overall approved merit and remain available for staff review. Students select a current category when resubmitting a historical achievement, and saved leaderboard links to a retired category open the overall standings.
- Dashboard category charts keep their place when empty. The Coordinator chart counts achievements in current categories and omits categories with no achievements. The Student dashboard labels current categories from the student's activity registrations and approved achievements. Its chart slices and the profile breakdown use approved merit. Category selectors use the full current catalogue so a category can be used for the first time.
- The Coordinator Dashboard groups approved merit by official course code. It combines code and full-name records, with separate totals for unrecognised and missing programmes. Chart tooltips and the text breakdown show the programme names.
- The dedicated Coordinator Programme Reports workflow and its faculty and HEPA exports are retired. Existing records, attendance entries, and stored files are retained. The ITC roster export uses activity registrations. Coordinator Reports & Exports covers students and achievements.

### Review Oversight and Faculty Administration

- The coordinator acts on lecturer-verified submissions and eligible direct self-submissions. The Awaiting Lecturer view includes eligible pending records with missing or unavailable assignees. Reassignment requires an active linked lecturer and a reason. The review history records the coordinator, previous and new lecturers, and time.
- Apply the `programme_contact_phone` migration before serving the self-submission form. New or edited direct self-submissions require the number. Existing direct submissions can still be reviewed. Selecting a lecturer clears any saved programme contact number.
- Replacing proof after lecturer verification resets the submission to lecturer review. The lecturer queues show how long the submission record has waited since its last update, with creation time as a fallback. The participation queue can be filtered by activity.
- My Activities in the Lecturer Portal provides read-only rosters and proof totals. The active lecturer assigned to an activity sees every registration. Other active lecturers see only participations currently assigned to them. Each roster links to that activity in the verification queue, where only assigned submissions with proof can be reviewed.
- Coordinator Users lists students, accompanying lecturers, coordinators, and ITC admins in separate role tabs and opens on Students. The Accompanying Lecturers tab omits accounts with inactive lecturer profiles. Coordinator account creation provisions the required student or lecturer profile in the same transaction as the login. An existing unlinked lecturer profile can be attached by matching email.
- Deleting a user cascades to the student profile's achievements, participations, merit, leaderboard row and awards. The Users list therefore offers students Archive (`coordinator.students.archive`) and Restore (`coordinator.students.restore`), which change `student_status`. Delete appears for a student only when they have no achievements, participations or awards, and `destroy` rejects other student deletions on the server. Archived students keep their records and are excluded from ITC talent matching and invitations. Staff accounts keep Delete.
- Coordinator Account Settings shows the `updatePassword` validation errors and the `password-updated` status for its password form. Success messages come only from the shared layout. Changing the account email requires the current password, because the email also receives password reset links. A name-only update does not.
- Students select their programme at registration and see it with the read-only identity details on the Student Edit Profile page. The Coordinator edits a student's programme, year, skills, and interests alongside the account in Users. Legacy Coordinator and admin student list and edit links redirect to Users, and legacy update routes share student profile validation and persistence. Student profile updates exclude programme, CGPA, and expected graduation.
- Award records are visible to recipients under My Awards. Newly issued awards generate a student notification. Reports apply the same programme and date filters to the charts and download URLs. Dates use achievement submission or student profile creation timestamps. Student exports include skills and interests.
- Coordinator Awards → Category Awards ranks active students by the sum of stored merit from approved achievements in one current category and an inclusive session date range. The range uses the achievement date and excludes undated records. Students at the highest positive total are compared by Gold, Silver, then Bronze counts at each level in order from International to National, University, and Faculty. Students with the same leading merit and medal counts share the award.
- Apply the category award decisions migration before opening the award screens. Confirmation rechecks the preview and creates one decision per category and date pair, with a stored merit and medal snapshot. The same transaction creates each recipient's Student Award and notification. My Awards shows the session and joint-winner status.
- Apply the incremental invitations and lecturer reassignment migrations before serving these screens. The invitation migration links matching historical notifications and retains legacy duplicates.
- `AccompanyingLecturerSeeder` imports the [UTHM FSKTM directory](https://telefon.uthm.edu.my/fakulti/senarai2/19) snapshot with the directory's short aliases and the synthetic domain `@talentsys.fsktm`. The snapshot omits Pejabat Dekan and Bahagian ICT. Previously imported accounts with full-name addresses switch to their short aliases in place. In the local and testing environments, new accounts and accounts switching from full-name addresses receive the default password `password`. Other environments use randomly generated initial passwords for new accounts. Rerunning the seeder preserves passwords for accounts already on their short addresses. The seeder deactivates the old demo profiles and assigns their activities, unassigned activities, and affected registrations awaiting proof to directory teaching faculty. Historical reviewers and submitted evidence keep their existing assignments. Pending submissions with an inactive lecturer can be reassigned in Awaiting Lecturer. The default demo seeder assigns newly seeded activities to an active directory profile.

### Review Notifications

- `NotificationService` sends every review update as an in-app notification plus a `SubmissionUpdateMail` email. It covers participations and self-submitted achievements.

| Event | Method | Recipient |
|---|---|---|
| Proof submitted or resubmitted | `proofSubmitted()` | Assigned lecturer, or every Coordinator for a direct submission |
| Submission reassigned | `lecturerReassigned()` | New lecturer |
| Lecturer verifies | `lecturerVerified()` | Student, and every Coordinator |
| Lecturer rejects | `lecturerRejected()` | Student, with the reason |
| Coordinator approves or rejects | `coordinatorApproved()`, `coordinatorRejected()` | Student, with the reason when rejected |

- Editing proof that is already waiting for the same reviewer sends no second notice. A batch verification sends each Coordinator one summary.
- Review code must call these methods inside its database transaction. The in-app row is saved with the review and the email goes out after commit, so a mail failure is logged and never undoes a decision. Delivery is synchronous. There is no queue worker in the Docker image.
- `config('mail.undeliverable_suffixes')` lists made-up domains such as `@talentsys.fsktm` that `NotificationService` never emails. Those accounts still get in-app notifications. A lecturer receives email once a Coordinator saves a real address in Users.
- Students, lecturers and Coordinators share `NotificationController` and `notifications/index.blade.php` under `student.notifications.*`, `lecturer.notifications.*` and `coordinator.notifications.*`. `UserRole::notificationRoutePrefix()` picks the routes. ITC Admin receives none.
- Apply the `widen_notification_messages` migration before deploying. Rejection reasons can be 1,000 characters and the original column held 255.

### Merit Calculation Engine (`app/Services/MeritService.php`)
- Final approval awards the configured level base plus 0 for Participation, 5 for Bronze, 10 for Silver, or 15 for Gold. State-level ITC activities use the University base. Legacy records with no result use the base, and stored approved scores are preserved.
- `recomputeAll()`: Loops through all `StudentProfile` models, aggregates approved achievement scores, sorts descending, and updates `merits` and `leaderboard` with `ranking` and `position`.
- The student dashboard calculates its points, faculty rank, and top-five podium from approved achievement scores directly, so stale cached positions cannot affect the display. Only students with positive points are ranked; ties use ascending student profile ID. The dashboard does not display talent tiers.
- Student and Coordinator use the shared leaderboard with independent category and course filters. Course codes and their official programme names are grouped into the same filter option. The podium keeps three slots for any selection with student records and leaves places without positive merit empty. Students with zero points remain visible in the table without a rank. Legacy category leaderboard URLs redirect to the shared filters.
- **Note on scale**: Global recomputation occurs on any achievement create/update/delete via `App\Observers\AchievementObserver`. As data volume grows, this should eventually be offloaded to a queued job.

### Sign-In and Password Recovery (All Roles)
- Public student registration prompts applicants to use their official UTHM student email. The username is checked case-insensitively across accounts and stored in lowercase. The unique database index on `users.username` enforces uniqueness for simultaneous registrations.
- Student registration enforces three formats on the server and mirrors them in the form. The matric number is two letters followed by six digits (for example `AI260000`) and is stored in capitals. The email must end in `@student.uthm.edu.my` and is stored in lowercase. Passwords use `Password::defaults()` from `AppServiceProvider`: at least 8 characters with uppercase and lowercase letters, a number and a symbol. Registration, password reset and password change share this rule. Existing accounts keep their current passwords until they change them.
- `User` implements `MustVerifyEmail`. A new registration signs the student in, sends the verification link and opens the verification page. The student routes use the `verified` middleware, so the student portal stays closed until the link is opened. Links expire according to `auth.verification.expire` (60 minutes by default) and the page can resend them. An SMTP failure never undoes the registration and shows a retry message. Only students are gated. Lecturer, Coordinator and ITC accounts are not. Accounts created by a Coordinator, seeders or factories set `email_verified_at` directly, which is mass assignable on `User`. The `mark_existing_users_email_verified` migration verified every account that existed before this rule.
- `users.must_change_password` marks a temporary password. The `EnsurePasswordChanged` web middleware keeps a flagged account on `/account/password` (`account.password.edit`/`.update`) and still allows sign-out and the language switch. The page requires the current password and a new `Password::defaults()` password that differs from it. Lecturers can also open it from their menu at any time. The `add_must_change_password_to_users` migration flagged every existing lecturer. A Coordinator who creates a lecturer or sets a lecturer's password through Users sets the flag. Changing the password on this page, in Coordinator Settings or through an email reset clears it.
- Each of those three password changes emails the account owner a `PasswordChangedMail` security notice through `NotificationService::passwordChanged()`. It names the account, the time in Asia/Kuala_Lumpur and the method, and links to `/forgot-password`. It never contains the password. Delivery is synchronous and an SMTP failure is logged without undoing the change. Accounts on synthetic domains such as `@talentsys.fsktm` cannot receive it.
- Guests see the same sign-in screen at `/` and `/login`. The form submits to `POST /login` and sends users to the dashboard for their role. Authenticated visitors to either sign-in URL are redirected through `/dashboard`. Signing out returns to `/`.
- In production, HTTP requests for the HTTPS host configured in `APP_URL` redirect to HTTPS before starting a session. Stale HTTP form submissions redirect to a fresh HTTPS page. Localhost remains available for direct origin checks.
- `AppServiceProvider::brandAuthenticationEmails()` sets the wording of the password reset and verification emails. Both use the TalentSys logo header and theme in `resources/views/vendor/mail/html`. The logo loads from `APP_URL`, and `APP_NAME` supplies the header, footer and default sender name, so set both in production.
- `/forgot-password` and `/reset-password/{token}` use Laravel's password broker and the shared `x-auth-recovery-layout` Blade component. Links expire according to `auth.passwords.users.expire` (60 minutes by default), are single-use, and identify the account by email without requiring a role selection.
- Requests return the same confirmation for unknown accounts and broker-throttled requests. SMTP delivery failures show a retry message and remove the unsent token so another request can be made immediately.
- `AppServiceProvider` registers IP-based `password-reset-link` (5/minute) and `password-reset` (10/minute) limiters for the POST routes in `routes/auth.php`; broker throttling also limits email sends per account to once every 60 seconds.
- Invalid, expired, or used links display a recovery action. Successful resets rotate the remember token and return to login with a visible confirmation. Email uses Laravel's configured mailer; `APP_URL` must match the accessible application URL when deployed.

---

### Website Language

- The public account screens and four authenticated portals share an English and Bahasa Melayu switch. The CSRF-protected `POST /language/{locale}` accepts the two supported locales, returns to a local page, and sets the encrypted `talentsys_locale` browser cookie. `SetLocale` applies the preference to web requests across navigation, sign-in, and sign-out. English is the default.
- The shared switch submits the same form in the background when JavaScript is available and renders the translated page in place. It retains the current URL, scroll position, and form entries. Charts reinitialise from translated data. Browsers with View Transitions use a brief crossfade unless reduced motion is enabled.
- Use Laravel translation helpers for interface copy. Source English strings serve as JSON keys in `lang/ms.json`. Laravel message groups for Malay live in `lang/ms/`. Keep route parameters, enum values, and saved or user-entered content stable across languages.
- Official Lampiran H category labels use `Category::displayName()` and the English labels keyed by `official_code` in `lang/en/lampiran_h.php`. Bahasa Melayu and categories without a code use the stored name. Archived official programme snapshots retain the canonical Malay core area names.

### Website Theme

- Light is the default. The theme toggle beside EN/BM is available in the four portals and on public account screens. A head component applies the browser's `talentsys_theme` preference before the first paint.
- Dark mode uses role-neutral surface, text, border, and chart tokens. Switching themes updates the current page in place, respects reduced motion, and retains the theme through language changes and authentication. The browser stores the preference locally.

### Student Profile Pictures

- Edit Profile has a separate picture form under the student guard. Students can upload a JPG, PNG, or WebP up to 2 MB without submitting the academic fields. A successful upload replaces the current picture and deletes the previous file after the database update commits.
- The personal photo endpoint serves the signed-in student's current picture. The shared authenticated photo endpoint serves the current picture on leaderboards and staff screens that identify students. Both endpoints keep pictures on the private disk and use private, no-store responses. The service worker skips both endpoints.
- The shared avatar displays uploaded photos or initials in rankings, Coordinator Users and review screens, Lecturer verification and rosters, and ITC Talent Search and activity rosters. Student Edit Profile handles picture uploads.

## 6. Directory Structure & Key Files

```
student-talent-system/   (local: c:\Users\halim\OneDrive\Documents\Degree Azmeer\Sem 6\FYP2\student-talent-system)
├── app/
│   ├── Console/Commands/        # ResetDemoUsers.php (`php artisan users:reset`)
│   ├── Enums/UserRole.php       # Master role definitions
│   ├── Exports/                 # Excel exports for achievements and students
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/           # Dashboard, settings, student management
│   │   │   ├── Auth/            # Breeze auth controllers
│   │   │   ├── Coordinator/     # Approvals, announcements, awards, users
│   │   │   ├── Itc/             # Activities and matching
│   │   │   ├── Lecturer/        # Verification controllers (participations & achievements)
│   │   │   ├── Management/      # Talent search & notification broadcasting
│   │   │   ├── Reports/         # PDF/Excel report exports
│   │   │   ├── Student/         # Activities, participations, announcements
│   │   │   ├── AchievementController.php
│   │   │   ├── NotificationController.php
│   │   │   └── StudentController.php
│   │   └── Middleware/          # Role guards (Coordinator, Lecturer, Student, ITC)
│   ├── Models/                  # Eloquent Models
│   ├── Observers/               # AchievementObserver.php (triggers MeritService)
│   ├── Providers/               # AppServiceProvider.php (registers observers)
│   └── Services/                # MeritService.php, NotificationService.php
├── bootstrap/app.php            # Routing & middleware alias configuration
├── config/                      # Laravel config files
├── database/
│   ├── migrations/              # Database schema evolution
│   └── seeders/                 # DatabaseSeeder, BalancedDemoUsersSeeder, AccompanyingLecturerSeeder
├── resources/
│   ├── views/
│   │   ├── layouts/
│   │   │   ├── talentsys.blade.php  # Primary authenticated portal layout
│   │   │   └── guest.blade.php      # Auth pages layout
│   │   ├── coordinator/             # Coordinator portal views
│   │   ├── lecturer/                # Lecturer portal views
│   │   ├── itc/                     # ITC Admin portal views
│   │   └── student/                 # Student portal views
├── routes/
│   ├── web.php                  # Web route definitions by role
│   ├── auth.php                 # Authentication routes
│   └── console.php              # Scheduled commands & console routes
└── tests/                       # Pest & PHPUnit tests
```

---

## 7. Mobile & Progressive Web App (PWA) Architecture

TalentSys features a dedicated mobile-first Progressive Web App (PWA) layer designed for native smartphone ergonomics:

1. **Manifest & PWA Installation**:
   - `public/manifest.json`: Configures standalone display, portrait orientation, theme color (`#4f46e5`), app shortcuts, and icon declarations.
   - `public/icons/icon.svg` is the source for the TalentSys T–S monogram used by `x-application-logo`. Derive the standard PNGs, full-bleed maskable PNGs, Apple touch icon, and `public/favicon.ico` from it. Keep the monogram inside the central 80% diameter on maskable icons.
   - In-app install banner in `resources/views/layouts/talentsys.blade.php` triggers `beforeinstallprompt` on Android/Chrome and instructions for iOS Safari.

2. **Offline & Service Worker Support**:
   - `public/sw.js`: Pre-caches offline shell, implements Network-First with offline fallback (`public/offline.html`) for navigation requests, and Stale-While-Revalidate for static assets.
   - The sign-in and authenticated portal layouts register the service worker. Its offline shell excludes the session-bound sign-in form.

3. **Native Mobile Navigation**:
   - Student desktop navigation has a dedicated sidebar toggle. Collapsing hides the menu labels and keeps the menu icons usable. The browser remembers the desktop preference independently of the mobile drawer.
   - Role-specific fixed bottom navigation bar (`<nav class="lg:hidden fixed bottom-0 inset-x-0 ...">`) displaying touch-optimized tabs for Student, Coordinator, Lecturer, and ITC Admin.
   - Slide-up "More" drawer sheet with smooth backdrop blur for accessing secondary actions (notifications, announcements, reports, settings, logout).
   - Componentized via `resources/views/components/mobile-nav-item.blade.php` and `resources/views/components/mobile-sheet-link.blade.php`.

4. **Mobile Screen Ergonomics & Card Lists**:
   - iOS safe-area utilities (`pt-safe`, `pb-safe`, `bottom-nav-safe`) in `resources/css/app.css`.
   - Prevention of iOS Safari input zoom via 16px minimum font size on mobile form controls.
   - Mobile-adaptive 2x2 stats grids (`grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-6`) across dashboards.
   - Dual-view data displays: wide tables are retained for tablet/desktop (`hidden md:block`) while touch-friendly card lists (`md:hidden`) are rendered on phones to prevent horizontal table scrolling fatigue.
   - Touch-scrollable filter bars (`overflow-x-auto no-scrollbar flex-nowrap`) and 3-column responsive podiums on leaderboards.

---

## 8. Developer & Agent Rules of Engagement

To keep the repository clean, reliable, and strictly aligned with UTHM FSKTM requirements, all agents MUST follow these rules:

1. **Do Not Bypass Two-Stage Approval**:
   - ITC activity participations and self-submissions with an accompanying FSKTM lecturer MUST pass through lecturer verification. Only self-submissions explicitly marked None and supported by evidence qualify for direct Coordinator review. Missing or deleted lecturer assignments still require lecturer review.
2. **Preserve UserRole Enum Integrity**:
   - Always reference `App\Enums\UserRole` cases rather than arbitrary raw strings.
   - When modifying or adding routes, check `routes/web.php` and verify the corresponding middleware alias in `bootstrap/app.php`.
3. **Maintain Observer & Service Consistency**:
   - Any programmatic update of an `Achievement` status or score must ensure `MeritService` recalculates rankings. Do not bypass `AchievementObserver` unless intentionally handling bulk recalculations manually.
4. **Preserve Documentation & Comments**:
   - Never remove existing docstrings, explanatory comments, or academic institution references (`FSKTM`, `UTHM`) when refactoring.
5. **Database & Migrations**:
   - Never alter historic migration files that have already been executed in production/testing without explicit instruction. Always generate new incremental migrations.
   - Use `StudentProfile` for student attributes rather than the deprecated `Student` model where possible.
6. **Agent Drift Prevention**:
   - Whenever you create or modify an architectural pattern, new model, role, service, or major route group, **update this `AGENTS.md` file immediately** so that future conversations remain synchronized with reality.

---

## 9. Operational Commands Reference

Production uses the assets from `npm run build`. The Cloudflare Tunnel on Windows forwards to the loopback PHP server, so keep the PHP origin and database running while the domain is in use. Laravel trusts forwarded headers from loopback proxies. Set `APP_URL` to the public HTTPS URL.

For a reproducible FYP demonstration, run migrations on a separate empty database and seed it with `DemoSeeder`. This seeder is limited to local and testing environments. It provisions all four roles, 96 synthetic students across the five FSKTM programmes, activity and self-submission review stages, and sample paperwork and evidence. Use the accounts and walkthrough in [README.md](README.md).

```bash
# Start development servers
php artisan serve
npm run dev

# Reset and seed demo accounts with balanced roles
php artisan users:reset --force

# Refresh the accompanying lecturer directory and demo activity assignments
php artisan db:seed --class=AccompanyingLecturerSeeder

# Populate a separate, clean migrated demo database
php artisan db:seed --class=DemoSeeder

# Run database migrations
php artisan migrate

# Clear application caches
php artisan optimize:clear

# Run code style formatting
./vendor/bin/pint

# Run test suite
php artisan test
```
