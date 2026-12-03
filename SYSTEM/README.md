# TaskTandem

TaskTandem is a group-project task tracker built with CodeIgniter 4, PHP, MySQL, Bootstrap 5, and Chart.js.

> **Framework version note:** This project uses the maintained CodeIgniter 4.7 release line. CI4.1.9 has published security advisories and is blocked by Composer's security audit, so it is not appropriate for a production-ready application.

## Requirements

- PHP 8.2 or newer with `intl`, `mbstring`, `mysqli`, `curl`, `json`, and `fileinfo`
- Composer 2
- MySQL 8 (or a compatible MySQL/MariaDB release)
- A web server pointed at the `public/` directory

## Setup

1. Install PHP dependencies:

   ```sh
   composer install
   ```

2. Copy `.env.example` to `.env`. Set the public base URL and MySQL credentials:

   ```ini
   app.baseURL = 'http://localhost:8080/'
   database.default.hostname = localhost
   database.default.database = tasktandem_db
   database.default.username = root
   database.default.password =
   ```

   Create the `tasktandem_db` database in MySQL before running migrations. Keep `.env` local; it is ignored by Git.

3. Optional: set `DISCORD_WEBHOOK_URL` in `.env` to an HTTPS Discord webhook URL. Discord must return HTTP `204` for TaskTandem to report a successful notification. When no webhook is configured or Discord is unavailable, the task remains completed and the page shows one warning explaining the notification issue.

4. Run the schema migration and sample data seeder:

   ```sh
   php spark migrate
   php spark db:seed TaskTandemSeeder
   ```

5. To open TaskTandem on your PC, start the development server:

   ```sh
   php spark serve
   ```

### Open TaskTandem on a phone on the same Wi-Fi

1. Connect the phone and PC to the same Wi-Fi network. On Windows, find the PC's Wi-Fi IPv4 address with:

   ```powershell
   Get-NetIPAddress -AddressFamily IPv4 -InterfaceAlias 'Wi-Fi'
   ```

2. Set `app.baseURL` in `.env` to that address, for example:

   ```ini
   app.baseURL = 'http://192.168.1.25:8080/'
   ```

   Use the PC's current address, not the example. Repeat this step if the router assigns a new address.

3. From the `SYSTEM` project folder, listen on the network interface:

   ```powershell
   php spark serve --host 0.0.0.0 --port 8080
   ```

4. On the phone, open `http://<PC-WI-FI-IP>:8080/` (for example `http://192.168.1.25:8080/`). Leave the server terminal running while you use the app.

If the phone cannot connect, allow PHP or inbound TCP port 8080 through Windows Defender Firewall on **Private networks only**, and confirm both devices are on the same non-guest Wi-Fi network. This development server is for trusted local-network testing only; do not expose it to the public internet.

Sample sign-in accounts all use the development-only password `password`:

| Name | Email |
|---|---|
| Cyber John Dolor | `dolor@example.com` |
| Mika Cortejo | `cortejo@example.com` |
| Jessa Bagasares | `bagasares@example.com` |

Change or remove these sample accounts before deploying.

## Folder map

```text
app/
  Config/Routes.php, Filters.php, Database.php
  Controllers/                 Auth, dashboard, tasks, notifications
  Database/Migrations/         users, projects, tasks, assignments, submissions, activity logs
  Database/Seeds/              TaskTandemSeeder
  Filters/AuthFilter.php
  Helpers/tasktandem_helper.php
  Libraries/DiscordNotifier.php
  Models/                       user, project, task, assignment, submission, activity log
  Views/                        auth, dashboard, tasks/submissions, notifications, layout
public/
  assets/css/app.css
  assets/js/app.js
```

## Important routes

- `/` landing page
- `/register` and `/login` account flows
- `/dashboard` authenticated project overview
- `/tasks`, `/tasks/create`, `/tasks/{id}` task management
- `/notifications` activity feed
- `POST /logout` sign out

Dashboard and task/notification routes use `AuthFilter`. POST forms use CI4 CSRF protection. Task updates and member-assignment replacement run transactionally. Completing a task records the activity even if Discord is unavailable; the UI distinguishes that state and does not claim that Discord was notified.

On the create-task form, add registered group members one at a time and provide required assigned work for each. Teammates must register first. The first registered account initializes the default `Website Redesign` project if the project table is empty.

## Private task access

Tasks are visible only to their creator and members assigned to that specific task. This restriction applies to the task menu, task details, submissions/downloads, dashboard task summaries and activity, and notifications. Only the creator can edit task details, change assignments, or delete the task. Users who are not assigned cannot access it by guessing its URL.

## Task file submissions

Run `php spark migrate` to create the private `task_submissions` metadata table. Assigned members can submit up to 20 files at a time from the task detail page; supported formats are PDF, Office documents, TXT/CSV, common images, and ZIP. The task changes to `Working` after the first assigned member submits work and to `Completed` after every currently assigned member has submitted at least one file. Automatic completion records activity and sends the configured Discord webhook notification. Files are stored outside `public/` under `writable/uploads/task-submissions`, and authenticated downloads are limited to the task creator and assigned members. Deleting a task also removes its stored submission files.

The application enforces a maximum of 1 GB per file. PHP and the web server must also permit the upload size. For the XAMPP PHP configuration, set `upload_max_filesize = 1024M`, set `post_max_size` above the combined size of files you expect to accept (for example, `1100M` permits one 1 GB file plus multipart overhead), and keep `max_file_uploads` at least `20`; then restart Apache or the development server. If allowing multiple very large files in one request, increase `post_max_size` only as far as the server's memory, request handling, and disk capacity safely allow. Ensure `writable/` and PHP's temporary upload directory have sufficient disk space, and configure any reverse proxy/web server to accept the same request size.

## Production checklist

- Set `CI_ENVIRONMENT = production`, configure HTTPS/base URL, secure session settings, and proper database credentials.
- Keep secrets (including Discord webhooks) outside source control and restrict access to the webhook.
- Configure and monitor CI4 logs, backups, database migrations, and the production web server to serve only `public/`.
- Replace the sample credentials and implement a mail-backed password recovery flow before enabling the password-recovery link for real users.
# TaskTandem
