# AGENTS.md — Master Architecture & Agent Operational Guidelines

> **Project:** TalentSys (Student Talent Management System / STRMS)  
> **Faculty/Institution:** Faculty of Computer Science & Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia (UTHM)  
> **Repository:** `AzmeerHalim/jemir` (Local: `student-talent-system`)  
> **Core Stack:** Laravel 12 (PHP 8.2+), MySQL/MariaDB, Blade Templates, TailwindCSS, Alpine.js, Lucide Icons, Vite  
> **Primary Rule for AI Agents:** Read and adhere strictly to this document before and after making any modifications. Update this document whenever schema, roles, or core workflows change.
> Before changing the interface, read [DESIGN.md](DESIGN.md) and follow its layout, visual, and responsive conventions.

---

## 1. System Mission & Institutional Context

TalentSys is a full-lifecycle student talent and achievement tracking platform built specifically for **FSKTM, UTHM**. The platform solves the problem of scattered extracurricular and co-curricular records by providing:
1. **Verified Proof of Talent**: Two-stage verification for student activities and self-submitted achievements.
2. **Automated Merit & Real-Time Leaderboard**: Dynamically ranked student standing based on verified performance and weightings.
3. **Smart Talent-Matching**: Matching ITC activities against registered student skills and interests to auto-invite eligible candidates.
4. **Auditability & Reporting**: Executive dashboards and PDF/Excel exportable reports for faculty management and university student affairs.

---

## 2. Technology Stack & Key Dependencies

| Component | Technology / Library | Version / Details |
|---|---|---|
| **Framework** | Laravel Framework | `^12.0` (PHP `^8.2`) |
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
| **Code Style** | Laravel Pint | `^1.24` |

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
| **Coordinator** | `coordinator` | Coordinator Portal | `/coordinator` (`coordinator`) | Faculty administrator and final stage-2 approver. Manages users, students, awards, reports, announcements, and personal account settings. Adds categories mapped to the official catalogue and finalises programme reports for faculty and HEPA. The Approvals workspace links both final queues, cases awaiting lecturer review, and decision history. Legacy `/admin` routes also use this role. |
| **Lecturer** | `lecturer` | Lecturer Portal | `/lecturer` (`lecturer`) | Stage-1 verifier for assigned participations and self-submitted achievements with evidence. |
| **ITC Admin** | `itc_admin` | ITC Admin Portal | `/itc` (`itc`) | Creates activities with approved paperwork, tracks registration and verification, exports registration rosters, manages talent clusters, and invites matching students. |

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

    CLUSTERS ||--o{ STUDENT_PROFILES : "groups"
    CATEGORIES ||--o{ ACTIVITIES : "categorizes"
    CATEGORIES ||--o{ ACHIEVEMENTS : "categorizes"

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
   - Stores rich student metadata: `matric_no`, `ic_number`, `phone`, `programme`, `year`, `cgpa`, `faculty`, `department`, `talent`, `skills` (JSON array), `interests` (JSON array), `cluster_id`, `student_status`.
   - The nullable `profile_photo_path` stores the student's profile picture on the private local disk.
   - Helper methods: `getTotalScore()`, `getScoreByCategory($id)`.

3. **`Activity` (`app/Models/Activity.php`)**:
   - Managed by ITC Admin.
   - Fields: `activity_name`, `activity_type`, `activity_date`, `registration_deadline`, `category_id`, `accompanying_id`, `max_participants`, `required_talents` (JSON array), `is_open`.
   - The activity end date, GRITT outcome, and approved paperwork path support programme reporting. The private PDF is accessible to ITC, Coordinator, and the assigned accompanying lecturer or participation reviewer. `paperwork_required` enables publication requirements for new activities without retroactively closing legacy events.
   - Matching checks active students' talent, skills, and interests. Invitations exclude prior recipients and students who already registered. The first in-app invitation for each activity and user is linked through `notifications.invited_activity_id`. A registration on or after the recorded invitation counts toward conversion.

4. **`Participation` (`app/Models/Participation.php`)**:
   - Represents a student joining an `Activity`.
   - Verification stages: `lecturer_status` (pending/verified/rejected) → `coordinator_status` (pending/approved/rejected).
   - When coordinator approves, an `Achievement` record is automatically generated for the student.

5. **`Achievement` (`app/Models/Achievement.php`)**:
   - Two entry paths:
     1. **Self-submitted** (`participation_id === null`): Student manually enters competition/award details + evidence.
     2. **Participation-generated** (`participation_id !== null`): Created automatically upon coordinator approval of activity participation.
   - Tracked reviews: `lecturer_status` + `coordinator_status`, awarded `score`, `certificate` path, and `event_photo_path`.

6. **`Merit` & `Leaderboard`**:
   - Derived tables storing cached sums of approved achievement scores and computed global rankings.

---

## 5. Core Workflows & Business Logic

### Workflow A: Self-Submitted Achievement
```
1. Student selects a lecturer with an active, linked reviewer profile and submits at least one proof file (certificate or event photo).
   ↳ Achievement status: pending, lecturer_status: pending, coordinator_status: pending
2. Stage 1 — Lecturer Verification:
   ↳ Assigned lecturer reviews the evidence through the Lecturer Portal
   ↳ If verified: lecturer_status = 'verified'
3. Stage 2 — Coordinator Approval:
   ↳ Coordinator approves from the verified queue and the configured score is applied
   ↳ coordinator_status = 'approved', status = 'approved'
4. Event Trigger (AchievementObserver):
   ↳ Fires MeritService::recomputeAll()
   ↳ Updates merits and leaderboard rankings
5. Student receives a decision notification. A rejected record can be corrected and resubmitted for lecturer review.
```

### Workflow B: Activity Participation & Auto-Achievement
```
1. ITC Admin creates the activity with an active, linked lecturer account.
   ↳ Preview matched students on Activity Details or select auto-invite when creating the activity.
2. NotificationService dispatches In-App notification + branded HTML Email (ActivityInvitationMail) to matched students
3. Student receives email with direct portal link and registers for Activity
4. Student attends the activity and uploads a certificate or event photo.
   ↳ Registrations without evidence are excluded from the lecturer queue.
5. Stage 1 — Accompanying Lecturer verifies participation
6. Stage 2 — Coordinator approves participation
   ↳ Achievement record is automatically created and scored
   ↳ MeritService recomputes rankings globally
   ↳ Notification sent to Student
   ↳ ITC can see the decision on the Activity Details roster. Closing registration preserves participation history.
```

The Student Dashboard previews the next four open activities with an upcoming date and an active registration deadline in a sticky right sidebar on wide screens. The full list shares these filters and orders activities by date, then ID. The My Participations menu opens the student's registrations, proof uploads, and review statuses.

ITC manages upcoming events and near-term deadlines from its dashboard. The Activities list filters by name or organiser, date, category, level, and effective registration status. Creation and editing return to Activity Details. Duplication prefills a new form with fresh dates, and auto-invite is opt-in. The ITC-only registration action closes or reopens registration without changing the roster. Reopening checks the activity date, deadline, and capacity. Roster search and stage filters use the existing two-stage review rules. Cluster membership is visible through the Talent Search cluster filter, and ITC reviews the selected students and message before sending a notification.

### Programme Paperwork and Reporting

- New registrations require the approved PDF, start and end dates, deadline, capacity, venue, official Lampiran H core area, GRITT outcome, and accompanying lecturer. The approved PDF is uploaded after external approval. The deadline is inclusive in Asia/Kuala_Lumpur, and the registration transaction locks the activity before checking capacity and duplicate sign-ups. ITC can export all sign-ups as Lampiran A in PDF, Word, or Excel.
- `categories.official_code` stores the 16 Lampiran H codes. The Coordinator Categories page also adds custom categories linked to one official area through `lampiran_h_category_id`. Activities and self-submitted achievements can use either kind, and programme reports resolve custom categories to their linked official code. Historical categories remain attached to their records and are omitted from the coordinator catalogue and new-record selectors. The report category and GRITT outcome are separate from the activity category.
- Student views show current catalogue categories in labels, merit breakdowns, forms, and leaderboard filters. Old category links still count toward overall approved merit and remain available for staff review. Students select a current category when resubmitting a historical achievement, and saved leaderboard links to a retired category open the overall standings.
- Programme Reports under `/coordinator/programme-reports` is restricted to the Coordinator. After the activity end date, the coordinator records per-student attendance and committee roles, completes the report draft, and finalises it directly. Finalisation requires complete attendance and report details, including four private photos and an actual cost matching the expenses. Earlier unfinalised reports can be edited as drafts. The saved snapshot contains the confirmed participant list, the deduplicated present UTHM participant/AJK roster, and document data.
- Coordinator downloads the final Malay PDF or DOCX with Lampiran A–H, uses the copy-ready faculty summary, and downloads the HEPA two-column Excel roster with the GRITT+ form values. The two submission dates are recorded independently after manual submission. The application accepts JPG photos by default and also accepts PNG when the PHP GD extension is enabled for PDF generation.

### Review Oversight and Faculty Administration

- The coordinator acts on records after lecturer verification. The Awaiting Lecturer view includes eligible pending records with missing or unavailable assignees. Reassignment requires an active linked lecturer and a reason. The review history records the coordinator, previous and new lecturers, and time.
- Replacing proof after lecturer verification resets the submission to lecturer review. The lecturer queues show how long the submission record has waited since its last update, with creation time as a fallback. The participation queue can be filtered by activity.
- Coordinator account creation provisions the required student or lecturer profile in the same transaction as the login. An existing unlinked lecturer profile can be attached by matching email.
- Award records are visible to recipients under My Awards. Newly issued awards generate a student notification. Reports apply the same programme and date filters to the charts and download URLs. Dates use achievement submission or student profile creation timestamps.
- Apply the incremental invitations and lecturer reassignment migrations before serving these screens. The invitation migration links matching historical notifications and retains legacy duplicates. The default demo seeder links the lecturer login and assigns that lecturer to newly seeded activities.

### Merit Calculation Engine (`app/Services/MeritService.php`)
- `recomputeAll()`: Loops through all `StudentProfile` models, aggregates approved achievement scores, sorts descending, and updates `merits` and `leaderboard` with `ranking` and `position`.
- The student dashboard calculates its points, faculty rank, and top-five podium from approved achievement scores directly, so stale cached positions cannot affect the display. Only students with positive points are ranked; ties use ascending student profile ID. The dashboard does not display talent tiers.
- **Note on scale**: Global recomputation occurs on any achievement create/update/delete via `App\Observers\AchievementObserver`. As data volume grows, this should eventually be offloaded to a queued job.

### Sign-In and Password Recovery (All Roles)
- Guests see the same sign-in screen at `/` and `/login`. The form submits to `POST /login` and sends users to the dashboard for their role. Authenticated visitors to either sign-in URL are redirected through `/dashboard`. Signing out returns to `/`.
- `/forgot-password` and `/reset-password/{token}` use Laravel's password broker and the shared `x-auth-recovery-layout` Blade component. Links expire according to `auth.passwords.users.expire` (60 minutes by default), are single-use, and identify the account by email without requiring a role selection.
- Requests return the same confirmation for unknown accounts and broker-throttled requests. SMTP delivery failures show a retry message and remove the unsent token so another request can be made immediately.
- `AppServiceProvider` registers IP-based `password-reset-link` (5/minute) and `password-reset` (10/minute) limiters for the POST routes in `routes/auth.php`; broker throttling also limits email sends per account to once every 60 seconds.
- Invalid, expired, or used links display a recovery action. Successful resets rotate the remember token and return to login with a visible confirmation. Email uses Laravel's configured mailer; `APP_URL` must match the accessible application URL when deployed.

---

### Website Language

- The public account screens and four authenticated portals share an English and Bahasa Melayu switch. The CSRF-protected `POST /language/{locale}` accepts the two supported locales, returns to a local page, and sets the encrypted `talentsys_locale` browser cookie. `SetLocale` applies the preference to web requests across navigation, sign-in, and sign-out. English is the default.
- Use Laravel translation helpers for interface copy. Source English strings serve as JSON keys in `lang/ms.json`. Laravel message groups for Malay live in `lang/ms/`. Keep route parameters, enum values, and saved or user-entered content stable across languages.

### Student Profile Pictures

- Edit Profile has a separate picture form under the student guard. Students can upload a JPG, PNG, or WebP up to 2 MB without submitting the academic fields. A successful upload replaces the current picture and deletes the previous file after the database update commits.
- Authenticated students can retrieve only their own current picture. The profile and personal navigation use the initials fallback when there is no picture. The service worker skips the picture route.

## 6. Directory Structure & Key Files

```
c:\Users\halim\student-talent-system/
├── app/
│   ├── Console/Commands/        # ResetDemoUsers.php (`php artisan users:reset`)
│   ├── Enums/UserRole.php       # Master role definitions
│   ├── Exports/                 # Excel exports for achievements and students
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/           # Dashboard, settings, student management
│   │   │   ├── Auth/            # Breeze auth controllers
│   │   │   ├── Coordinator/     # Approvals, announcements, awards, users
│   │   │   ├── Itc/             # Activities, clusters, talent matching
│   │   │   ├── Lecturer/        # Verification controllers (participations & achievements)
│   │   │   ├── Management/      # Talent search & notification broadcasting
│   │   │   ├── Reports/         # PDF/Excel report exports
│   │   │   ├── Student/         # Activities, participations, announcements, notifications
│   │   │   ├── AchievementController.php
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
   - `public/icons/`: Houses 192x192, 512x512, maskable, and `apple-touch-icon.png` icons.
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
   - Self-submitted achievements and participations MUST pass through Lecturer verification before Coordinator approval unless an explicit administrative override feature is requested.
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

```bash
# Start development servers
php artisan serve
npm run dev

# Reset and seed demo accounts with balanced roles
php artisan users:reset --force

# Run database migrations
php artisan migrate

# Clear application caches
php artisan optimize:clear

# Run code style formatting
./vendor/bin/pint

# Run test suite
php artisan test
```
