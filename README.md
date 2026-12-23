# FSKTM Student Talent Management System (TalentSys)

TalentSys is a Laravel application for tracking student activities, achievements, and merit at the Faculty of Computer Science and Information Technology (FSKTM), Universiti Tun Hussein Onn Malaysia (UTHM). ITC Admin publishes activities and exports registration rosters. Students join activities or submit independent achievements with evidence. Accompanying Lecturers verify assigned submissions, and Coordinators make final decisions. Approved achievements contribute to merit and leaderboard rankings.

## Local demo setup

Install the latest PHP 8.4 patch with Composer, Node.js 20.19+ or 22.12+ with npm, and local MySQL or MariaDB. Run `php -v` in the terminal where you will run Composer and Artisan to confirm it uses PHP 8.4. Enable the PHP PDO driver for your database and the GD and ZIP extensions for Excel exports. The test suite uses PDO SQLite.

1. Install dependencies and create the local environment file. On Windows, run `Copy-Item .env.example .env` in place of `cp`.

   ```sh
   composer install
   npm ci
   cp .env.example .env
   php artisan key:generate
   ```

2. Create a separate empty database named `talentsys_demo`. Set the connection values and your local database credentials in `.env`. The log mailer keeps demo messages on the machine.

   ```dotenv
   APP_NAME=TalentSys
   APP_ENV=local
   APP_URL=http://127.0.0.1:8000
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=talentsys_demo
   DB_USERNAME=your_local_mysql_user
   DB_PASSWORD=
   MAIL_MAILER=log
   ```

3. Migrate the database, seed the demo, and start TalentSys. The first command creates the legacy clusters table before the MySQL migration that references it.

   ```sh
   php artisan migrate --path=database/migrations/2026_06_10_000003_create_clusters_table.php
   php artisan migrate
   php artisan db:seed --class=DemoSeeder
   npm run build -- --configLoader runner
   php artisan serve
   ```

4. Open `http://127.0.0.1:8000`. Sign in with an account from the table. The seeder sets a shared local-only password for them in `database/seeders/DemoSeeder.php`. Never use it on a public site.

   | Role | Email | What to show |
   | --- | --- | --- |
   | Student | `DI240013@student.talentsys` | Activity registration, evidence upload, and leaderboard |
   | Student | `DI240018@student.talentsys` | Correction of a rejected self-submission |
   | Accompanying Lecturer | `zubaile@talentsys.fsktm` | Activity rosters and verification queues |
   | Talent Unit Coordinator | `admin@coordinator.talentsys` | Final approval, review history, awards, and reports |
   | ITC Admin | `itcadmin@strms.test` | Activity publishing, talent search, and roster export |

The seeder requires a clean migrated database in a local or test environment. To stage another demo, create a new empty database, update `.env`, and repeat step 3. The initial dataset includes 96 synthetic student accounts across the five FSKTM programmes, 24 activities, 192 registrations, 208 achievements, and eight awards. The seeded PDFs and AI-generated event image are illustrative.

## Live evaluation site

The evaluation copy runs at [talentsys.my](https://talentsys.my). The local demo password does not work there. The site has one staff account per role with a real, monitored email inbox, so the panel can see the email flows arrive:

| Role | What it demonstrates |
| --- | --- |
| ITC Admin | Activity publishing and invitation emails to matched students |
| Accompanying Lecturer | Forced change of the temporary password at first sign-in, the password-changed email, and verification queues |
| Talent Unit Coordinator | Final approval and the password reset email |
| Student | Registration with a UTHM student email (`@student.uthm.edu.my`) and the email verification link |

Sign-in details for these accounts are given to the panel directly and are not published in this public repository. Students register their own accounts at `/register`.

Email flows on the live site:

- **Students** receive the verification link after registering, plus activity invitations and staff notifications.
- **All roles** receive password reset links and a security notice whenever their password changes.
- Lecturer accounts imported from the FSKTM directory use the synthetic `@talentsys.fsktm` domain, so they cannot receive email.

## Walkthrough

### Activity publication and merit

1. As ITC Admin, open **Activities**. Use **Campus Cybersecurity Challenge** to download its approved sample paperwork. Create an open activity with that PDF, a future activity date and deadline, capacity, venue, an official category, a GRITT outcome, and the lecturer `zubaile@talentsys.fsktm`.
2. As `DI240013@student.talentsys`, open the new activity and join. For the proof portion of a same-day presentation, open **Campus Cybersecurity Challenge** from **My Participations**. The seed includes a registration awaiting proof for this completed activity. Upload a sample certificate and event image and choose Gold. You can save copies of both files from one of the student's existing achievements first.
3. As the lecturer, open **My Activities** and select the challenge. Open the student's submission in the verification queue, check the evidence, and verify it.
4. As Coordinator, open **Approvals → Participations** and approve that submission. Return to the student's achievement list and leaderboard to show the record and the 20-point increase for Gold at faculty level.
5. As ITC Admin, open the challenge and download the registration roster as PDF. Open the file and check that `DI240013` appears in the roster.

### Correct a rejected self-submission

1. As `DI240018@student.talentsys`, open **My Achievements** and find the rejected **Campus Talent Showcase**. Read the rejection reason, edit the existing submission, attach a replacement PDF, and submit it again.
2. As `zubaile@talentsys.fsktm`, find the corrected self-submission in the verification queue and verify it. As Coordinator, approve it in the achievement approvals queue.
3. Return to the student account and check that the original submission shows the approval and awarded merit.

## Verification

```sh
php artisan test --filter=DemoSeederTest
php artisan test
```

The demo tests exercise both scenarios on a freshly migrated test database. The activity test advances the test clock past the programme date so one activity can go from publication to proof review and approval in a single run.

See the [pre-hosting runbook](docs/pre-hosting.md) for private evidence migration, the 500-user rehearsal, and release checks.

## FYP scope statement

TalentSys supports the activity and achievement workflow for FSKTM, UTHM. Public student registration and demo student profiles use the same five FSKTM programmes.

See [AGENTS.md](AGENTS.md) for the architecture and [DESIGN.md](DESIGN.md) for interface conventions.
