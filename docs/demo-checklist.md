# TalentSys demo checklist (FYP evaluation)

TalentSys runs on this PC. The Cloudflare Tunnel (`Cloudflared` Windows service) forwards `https://talentsys.my` to the local PHP server. This is a demonstration setup, not cloud hosting. If the PC, MySQL, the PHP server or the tunnel stops, the site is down.

Use Laragon's PHP 8.4 for every command. XAMPP's PHP 8.2 comes first in PATH and cannot run this project.

```powershell
$php = "C:\Users\halim\AppData\Local\Laragon6\bin\php\php-8.4.28-Win32-vs17-x64\php.exe"
cd "C:\Users\halim\OneDrive\Documents\Degree Azmeer\Sem 6\FYP2\student-talent-system"
```

## 2 days before: freeze

- [ ] Stop changing code. Commit and push the final version.
- [ ] `& $php artisan test` shows all tests passing. Keep the summary screenshot for Final Report section 5.3.4.
- [ ] `npm run build` has been run since the last CSS or JavaScript change.
- [ ] `& $php artisan migrate --pending` reports nothing to run (or run `& $php artisan migrate`).
- [ ] `& $php artisan optimize:clear` has been run after any `.env` change.
- [ ] Back up the database and keep the file out of git:
      `C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe -uroot student_talent_db > "$HOME\Documents\talentsys-backup.sql"`
- [ ] The data holds only demo or synthetic records. Evaluators can see everything.
- [ ] Windows power settings: sleep set to Never while plugged in. Charger connected.
- [ ] Windows Update paused until after the evaluation.

## 1 hour before: start everything

1. [ ] Start Laragon and confirm MySQL is running (port 3306).
2. [ ] Start the app server (leave this window open):
       `& $php artisan serve --host=127.0.0.1 --port=8000`
3. [ ] Check the tunnel service: `Get-Service Cloudflared` shows Running.
       If not: `Start-Service Cloudflared` (Administrator PowerShell).
4. [ ] Local check: open `http://127.0.0.1:8000`. The sign-in page loads.
5. [ ] Public check: on a phone using mobile data (not Wi-Fi), open `https://talentsys.my`.
6. [ ] Only one `artisan serve` is on port 8000. Check with `netstat -ano | findstr :8000`.

## Smoke test: all four roles

Demo accounts are in README.md. Live sign-in details are kept privately and are not in this repository.

- [ ] Student: sign in, open the dashboard, open an activity, view My Participations and the leaderboard.
- [ ] Lecturer: sign in, open the verification queue and My Activities.
- [ ] Coordinator: sign in, open Approvals, Users, Awards and Reports.
- [ ] ITC Admin: sign in, open Activities, Talent Search and an activity roster.
- [ ] One full flow: ITC publishes an activity, student registers and uploads proof, lecturer verifies, coordinator approves, merit and leaderboard update.
- [ ] A PDF or Excel export downloads and opens.
- [ ] Switch EN / BM and light / dark once.

## During the demo

- Open `https://talentsys.my` first. If the internet or tunnel fails, switch to `http://127.0.0.1:8000` on the same PC.
- Keep a second browser profile signed in as each role to avoid repeated logins.
- Do not edit code, run migrations or reseed during the demo.
- Describe the setup honestly: a local server exposed through a Cloudflare Tunnel for demonstration.

## If something breaks

| Symptom | Fix |
| --- | --- |
| `php artisan` says dependencies need PHP 8.4 | You used XAMPP's PHP. Use `$php` above. |
| Public site shows a Cloudflare error (1033 or 502) | The app server or tunnel is stopped. Restart `artisan serve` and check `Get-Service Cloudflared`. |
| Local site works, public site does not | Check the PC's internet, then restart the `Cloudflared` service. |
| Blank page or missing styles | Run `npm run build`, then `& $php artisan optimize:clear`. |
| Page error after editing `.env` or config | `& $php artisan optimize:clear` |
| Database connection error | Start MySQL in Laragon. `.env` should use `DB_HOST=127.0.0.1`, `DB_DATABASE=student_talent_db`. |
| Login does not keep the session | Make sure the address matches `APP_URL`, or use `http://127.0.0.1:8000` locally. |
| Data looks wrong | Restore the backup: `mysql.exe -uroot student_talent_db < backup.sql` |

## After the evaluation

- [ ] Stop `artisan serve`.
- [ ] Optional: `Stop-Service Cloudflared` and set it to Manual if the site should no longer be public.
