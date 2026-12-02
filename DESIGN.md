# TalentSys Design Guide

TalentSys is the student talent and achievement portal for the Faculty of Computer Science & Information Technology (FSKTM) at Universiti Tun Hussein Onn Malaysia (UTHM). This guide records the current interface so new screens and edits feel like part of the same product. Roles, permissions, and business workflows are documented in [AGENTS.md](AGENTS.md).

## Visual identity

- Use **TalentSys** as the product name. Keep **FSKTM · UTHM** or the full institution name where the current screen uses it. The shared brand mark is a white Lucide `graduation-cap` on a rounded violet-to-indigo tile. Reuse the existing icons for browser and install surfaces. [PWA icons](public/icons)
- Use **Inter** with the existing system sans-serif fallback. Portal page headings typically use `text-xl font-bold text-slate-800`, section headings use `text-sm` or `text-base` with semibold or bold weight, and supporting text uses `text-xs` or `text-sm` in slate. The public hero uses a larger, tightly tracked heading. [Tailwind configuration](tailwind.config.js) · [Shared CSS](resources/css/app.css)
- Use Lucide for portal and public interface icons. Match the scale of nearby controls, usually `w-4 h-4` for buttons and `w-5 h-5` for navigation. Pair action and status icons with visible text where space allows and give icon-only controls an accessible name.

| Use | Tailwind token | Hex |
| --- | --- | --- |
| Page background | `slate-50` | `#f8fafc` |
| Card and navigation surfaces | `white` | `#ffffff` |
| Card borders and dividers | `slate-200` | `#e2e8f0` |
| Headings and primary text | `slate-800` / `slate-900` | `#1e293b` / `#0f172a` |
| Secondary text | `slate-500` / `slate-600` | `#64748b` / `#475569` |
| Primary actions and hover | `violet-600` / `violet-700` | `#7c3aed` / `#6d28d9` |
| Selected background | `violet-50` | `#f5f3ff` |
| Card gradient start | `violet-500` | `#8b5cf6` |
| Brand gradient end and PWA theme | `indigo-600` | `#4f46e5` |

Reuse `gradient-primary` for the horizontal violet-600 to indigo-600 brand gradient and `gradient-card` for the diagonal violet-500 to indigo-600 accent on metric tiles. Portal cards typically use `bg-white border border-slate-200 rounded-xl shadow-sm`. Use `rounded-2xl` for larger panels where the adjacent views do. Keep the everyday portal surfaces quiet so violet calls attention to actions and selection. [Shared CSS](resources/css/app.css) · [Student dashboard](resources/views/dashboard.blade.php)

Keep the status label visible alongside its color. Pending or in verification uses amber, verified or approved uses emerald, and rejected or needs revision uses red. The achievement list uses the `100` shade for the pill background and `700` for the text. Preserve the distinction between **Verified** at the lecturer stage and **Approved** at the coordinator stage. [Achievement list](resources/views/achievements/index.blade.php) · [Lecturer verification](resources/views/lecturer/achievement-verifications/index.blade.php) · [Coordinator approvals](resources/views/coordinator/participation-approvals/index.blade.php)

## Portal layout and mobile behavior

- Extend `layouts.talentsys` for authenticated pages and supply the Blade `title` and `content` sections. The shell provides the slate canvas, sticky white top bar, role navigation, and success and error flash banners. It uses a persistent `w-64` sidebar at `lg` (1024 px) and a hamburger drawer with a fixed bottom bar below `lg`. Preserve the extra bottom padding in the content area so the bar clears the last action. [Portal layout](resources/views/layouts/talentsys.blade.php)
- Reuse `x-nav-link-talentsys`, `x-mobile-nav-item`, and `x-mobile-sheet-link`. The active desktop link has a violet tint and edge accent. The active bottom tab uses a violet label and dot, and count badges sit on the icon. Keep the compact primary destinations in the bottom bar and secondary links in **More**, with the existing role-specific labels and order. [Desktop link](resources/views/components/nav-link-talentsys.blade.php) · [Mobile tab](resources/views/components/mobile-nav-item.blade.php) · [More drawer link](resources/views/components/mobile-sheet-link.blade.php)
- The four portals are Student, Lecturer, Coordinator, and ITC Admin. Use **Talent Search** in ITC Admin for finding and notifying students. Use **Reports** in Coordinator for filters, charts, and grouped CSV, PDF, and Excel links for approved achievements and student records. **Approvals** groups both final review queues, cases awaiting lecturer review, and decision history. **Account Settings** contains the coordinator’s personal profile and password controls. [Talent Search](resources/views/itc/talent-search.blade.php) · [Coordinator Reports](resources/views/admin/reports.blade.php)
- The Student sidebar shows **Dashboard**, **Activities**, **My Achievements**, and **Leaderboard** in that order. Activities opens **Browse Activities** and **My Participations** tabs. The bell and **More → Notifications** open **Notifications** and **Announcements** tabs. The Student avatar and More drawer link to Profile and History. Profile links to **My Awards**. [Portal layout](resources/views/layouts/talentsys.blade.php) · [Student section tabs](resources/views/components/student-section-tabs.blade.php)
- The More drawer slides up over a dimmed backdrop and scrolls when its contents need more space. Keep `pt-safe`, `pb-safe`, and `bottom-nav-safe` on the relevant shell elements. The shared CSS maintains 16 px text on mobile text-like inputs, selects, and textareas to prevent iOS input zoom. All roles can install the PWA from the mobile banner or More drawer when the browser offers installation. [Portal layout](resources/views/layouts/talentsys.blade.php) · [Shared CSS](resources/css/app.css) · [PWA manifest](public/manifest.json) · [Offline screen](public/offline.html)
- Where a list has both presentations, use `md:hidden` for the phone cards and `hidden md:block` for the table at 768 px and above. Keep essential details, status, and actions available in both. Let compact filters scroll within their own row on narrow screens so the page stays within the viewport. [Achievement list](resources/views/achievements/index.blade.php)

## Screen patterns to reuse

| Screen | Pattern to carry forward | Reference |
| --- | --- | --- |
| Student dashboard | Welcome and quick actions above white metric cards. Use two metric columns on phones and four at `lg` where the dashboard has four metrics. Keep charts in separate cards with clear titles and legible labels. | [Dashboard](resources/views/dashboard.blade.php) |
| Achievement list | Page title and a clear primary action, summary counts, compact filters, labeled status pills, and an empty state in the list area. | [Achievements](resources/views/achievements/index.blade.php) |
| Leaderboard | Keep the three-column podium when it is shown, with first place in the center and distinct gold, silver, and bronze accents. Highlight the signed-in student's row in violet. | [Leaderboard](resources/views/students/leaderboard.blade.php) |
| Create and edit forms | Reuse shared form partials where available. Use visible field labels, slate input borders, violet focus, and errors next to the field. Keep the main action visually stronger than Cancel or Back. | [ITC activity form](resources/views/itc/activities/_form.blade.php) |
| Verification | Keep evidence, the current stage, and available actions easy to find. Use emerald for Verify and red for Reject. For bulk actions, follow the existing Alpine confirmation dialog and selection count. | [Lecturer verification queue](resources/views/lecturer/achievement-verifications/index.blade.php) |
| Activity Details | Use the same stage labels on roster entries and summary counts. Keep invitation preview and conversion on the same page. | [Activity Details](resources/views/itc/activities/show.blade.php) |
| Reporting | Use Chart.js panels with clear metric titles and keep selected filters in the export links. | [Coordinator reports](resources/views/admin/reports.blade.php) |

Use a solid violet button for the main action on typical portal pages, a white slate-bordered button for the secondary action, and a text link for quiet navigation. Preserve visible keyboard focus and use readable action labels such as **Submit Achievement** or **Browse Activities**. Keep empty, success, and error messages specific to the screen. [Student dashboard](resources/views/dashboard.blade.php) · [Portal flash messages](resources/views/layouts/talentsys.blade.php) · [Recovery form feedback](resources/views/auth/forgot-password.blade.php)

## Public and account screens

- The welcome page uses the same brand and type with a larger hero, institutional photography, and distinct primary and secondary actions. The four portal cards stack on phones and use two columns at `sm` and four at `lg`. Reuse the current campus and student imagery when working on the corresponding sections. [Welcome page](resources/views/welcome.blade.php) · [Campus image](public/images/fsktm_campus.png) · [Student image](public/images/fsktm_students.jpg)
- Sign-in and registration use a pale violet, blue, and indigo gradient behind centered translucent white cards. Sign-in is compact and registration uses a wider card for the grouped account and academic fields. [Sign-in](resources/views/auth/login.blade.php) · [Registration](resources/views/auth/register.blade.php)
- Forgot password and reset password share `x-auth-recovery-layout`. Keep the form as a single column on phones, the branded side panel from `md`, and the two-step indicator. Keep useful recovery feedback close to the form, including a visible action to request another link when the current one is invalid. [Recovery layout](resources/views/components/auth-recovery-layout.blade.php) · [Reset password](resources/views/auth/reset-password.blade.php)

## Before changing the UI

1. Read the shared layout and the closest existing screen for the role and task. Use the current view to resolve screen-specific spacing, hierarchy, and responsive variations.
2. Reuse existing Blade components, Tailwind utilities, Lucide icons, and Alpine interactions. Keep navigation and status terminology consistent with the role and workflow in [AGENTS.md](AGENTS.md).
3. Check the affected screen at phone and desktop widths, and around `md` or `lg` when the layout switches. Check that long labels, populated and empty lists, and validation states fit the viewport and leave primary actions reachable. For changes to shared navigation, check the affected roles and the More drawer.
4. Update this guide when an intentional change alters shared colors, typography, components, navigation, or responsive behavior.
