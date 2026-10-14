# QueueBreeze Laravel + React Migration Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace the Symfony QueueBreeze app with a Laravel 12 + Inertia React app that keeps every queue rule and adds a notifications module (Twilio SMS/WhatsApp + Firebase push).

**Architecture:** This is the official `laravel/react-starter-kit` with thin controllers, ported domain services under `app/Services`, and Laravel Notifications with three custom channels that share one `NotificationGateway` (a log driver for dev, a live driver for Twilio REST and FCM).

**Tech Stack:** PHP 8.5, Laravel 12, Inertia 2, React 19 + TypeScript, Tailwind 4, shadcn/ui, SQLite (dev), PHPUnit 11, `kreait/laravel-firebase`, `endroid/qr-code`, `firebase` (npm).

**Spec:** `docs/superpowers/specs/2026-10-14-laravel-react-migration-design.md`

## Global Constraints

- Node 22 via nvm. Every npm call runs after `. ~/.nvm/nvm.sh && nvm use 22`.
- Every php/artisan/composer call is prefixed `PHP_INI_SCAN_DIR=":$HOME/.local/qb-php/ini"` (this provides the SQLite driver).
- Tests use the PHPUnit class style that the starter kit ships (`class XTest extends TestCase`, `use RefreshDatabase`). This deviates from the spec's "Pest" because the kit has no Pest installed; the behaviour coverage is the same.
- Phones are stored as E.164 `+923XXXXXXXXX` via `App\Support\PakistaniPhone::normalize()`.
- Notification wording is copied verbatim from Symfony `NotificationMessageFactory`.
- Demo logins: `admin@queuebreeze.test / Admin@12345`, `reception@queuebreeze.test / Reception@123`.
- Default `clinics.notification_mode = 'log'`. Tests never hit the network (`Http::fake`, mocked Firebase messaging).
- Every staff query is scoped to `auth()->user()->clinic_id`.
- The Symfony reference copy lives at `$SCRATCH/symfony-ref` (`git archive 3e7c2a4`) for porting.

## Review Focus

1. **Twilio returns a non-2xx response or times out.** The log row must become FAILED with the response body, and the queue action that triggered it must still succeed. Test: `LiveGatewayTest::test_twilio_error_raises` + `QueueUpdateDispatchTest::test_failed_send_is_logged_and_queue_action_succeeds`.
2. **A staff member from clinic A opens a URL with a doctor or entry id from clinic B.** Expect a 403. Test: `TenancyTest`.
3. **A receptionist is deactivated while logged in.** Their next request logs them out. Test: `ActiveUserTest::test_deactivated_user_is_logged_out`.
4. **Manual send of PUSH to an entry with no fcm_token.** Validation error, not a crash. Test: `NotificationPageTest::test_push_requires_fcm_token`.
5. **The same patient phone joins the same doctor twice in a day.** Redirect to the existing token. Test: `JoinFlowTest::test_duplicate_phone_redirects_to_existing_token`.

---

## Phase 1: Foundation + Notifications

### Task 1: Replace Symfony with the Laravel starter kit

**Files:** delete the Symfony tree (`src/ templates/ config/ assets/ bin/ migrations/ translations/ public/ tests/ var/ vendor/ importmap.php symfony.lock composer.* package.json pnpm-* compose*.yaml phpunit.dist.xml`). Copy the kit (`$SCRATCH/kit`) to the repo root. Keep `docs/` and `.git`.

- [ ] `git archive HEAD | tar -x -C $SCRATCH/symfony-ref` (reference copy). Move the untracked `tests/Service` into the reference copy too.
- [ ] Delete the Symfony files, then `cp -a $SCRATCH/kit/. .`
- [ ] `.env`: `APP_NAME=QueueBreeze`, `DB_CONNECTION=sqlite`, `QUEUE_CONNECTION=database`. Run `php artisan key:generate`, `touch database/database.sqlite`, `php artisan migrate`.
- [ ] Add the script `"types": "tsc --noEmit"` to `package.json`. Run `npm install`, `npm run build`, `npm run types`.
- [ ] Run `php artisan test`. Expected: the kit's tests pass.
- [ ] Commit: `chore: replace Symfony app with Laravel React starter kit`.

### Task 2: Domain schema, enums, models, seed data

**Files:**
- Create: `app/Enums/{NotificationChannel,NotificationMode,NotificationStatus,NotificationType,PriorityRule,QueueAction,QueueSource,QueueStatus,RecallPlacement,UserRole}.php`
- Create: migrations `create_clinics_table`, `add_clinic_fields_to_users_table`, `create_doctors_table`, `create_queue_entries_table`, `create_queue_events_table`, `create_notification_logs_table`
- Create: `app/Models/{Clinic,Doctor,QueueEntry,QueueEvent,NotificationLog}.php`, modify `app/Models/User.php`
- Create: factories for Clinic, Doctor, QueueEntry; modify UserFactory; modify `DatabaseSeeder`
- Test: `tests/Unit/QueueStatusTest.php`, `tests/Feature/SeederTest.php`

**Interfaces (produced):**
- `QueueStatus::canTransitionTo(self): bool`, `isQueued()`, `isActive()`, `label()`, the same table as in the spec.
- `NotificationChannel::{SMS,WHATSAPP,PUSH}`, `NotificationType::{JOINED,APPROACHING,CALLED,MANUAL}`, `NotificationStatus::{QUEUED,SENT,FAILED}`, `NotificationMode::{LOG='log',LIVE='live'}`, `UserRole::{ADMIN='admin',RECEPTIONIST='receptionist'}`.
- Models cast enum columns. `QueueEntry` uses `Notifiable` and has `routeNotificationForTwilio(): ?string` (patient_phone) and `routeNotificationForFcm(): ?string` (fcm_token). `QueueEntry::booted()` sets `public_id = bin2hex(random_bytes(20))`. `User::isAdmin(): bool`.
- Relations: Clinic hasMany doctors/users/queueEntries; Doctor belongsTo clinic, hasMany entries; QueueEntry belongsTo clinic/doctor/priorityMarkedBy, hasMany events/notificationLogs; NotificationLog belongsTo clinic/queueEntry/user.

- [ ] Write `QueueStatusTest` (each allowed and forbidden transition) and `SeederTest` (`db:seed` gives the 2 demo users, ≥2 doctors, an admin with role admin). Run: FAIL.
- [ ] Implement enums, migrations, models, factories, and a seeder that ports the Symfony `AppFixtures` data.
- [ ] Run `php artisan test`: PASS. Commit `feat: domain schema and models`.

### Task 3: Accounts — register with clinic, roles, active guard, tenancy helpers

**Files:**
- Modify: `RegisteredUserController::store`, `resources/js/pages/auth/register.tsx` (add Clinic name field), `LoginRequest::authenticate` (reject inactive)
- Create: `app/Http/Middleware/EnsureUserIsActive.php`, `app/Http/Middleware/EnsureUserIsAdmin.php` (alias `admin`), registered in `bootstrap/app.php` (EnsureUserIsActive appended to the `web` group)
- Create: `app/Http/Controllers/Concerns/ScopesToClinic.php` with `authorizeClinic(Model $m): void` (`abort_unless($m->clinic_id === auth()->user()->clinic_id, 403)`)
- Test: modify `tests/Feature/Auth/RegistrationTest.php`; create `tests/Feature/Auth/ActiveUserTest.php`, `tests/Feature/AdminAccessTest.php`

- [ ] Tests:
  - register with `clinic_name` creates a Clinic (slug unique) and the user is admin of it
  - missing `clinic_name` gives a validation error
  - an inactive user's login fails with "Your account has been disabled."
  - a deactivated logged-in user is redirected to login on the next request
  - a receptionist gets 403 on `/admin/doctors`, an admin gets 200
- [ ] Implement. Registration is wrapped in `DB::transaction`. The slug is `Str::slug(name)` plus a `-2`, `-3`… suffix while it exists.
- [ ] `php artisan test`: PASS. Commit `feat: clinic signup, roles and active-user guard`.

### Task 4: Phone helper + notification gateway (log / live)

**Files:**
- Create: `app/Support/PakistaniPhone.php` (ported verbatim: `normalize`, `mask`, `format`)
- Create: `app/Services/Notifications/NotificationGateway.php` (interface), `LogGateway.php`, `LiveGateway.php`, `GatewayResolver.php`, `NotificationNotConfigured.php` (exception)
- Modify: `config/services.php` (twilio sid/token/sms_from/whatsapp_from), `composer require kreait/laravel-firebase`
- Test: `tests/Unit/PakistaniPhoneTest.php`, `tests/Feature/Notifications/LiveGatewayTest.php`

**Interfaces (produced):**
```php
interface NotificationGateway {
    /** @return string provider message id */
    public function sendSms(string $toE164, string $body): string;
    public function sendWhatsApp(string $toE164, string $body): string;
    public function sendPush(string $fcmToken, string $title, string $body): string;
}
final class GatewayResolver { public function for(Clinic $clinic): NotificationGateway; } // LIVE → LiveGateway, else LogGateway
```
- LiveGateway: `Http::asForm()->withBasicAuth(sid, token)->timeout(10)->post("https://api.twilio.com/2010-04-01/Accounts/{sid}/Messages.json", ['To'=>…, 'From'=>…, 'Body'=>…])->throw()->json('sid')`. WhatsApp sends `To=whatsapp:+92…` and `From=whatsapp:{whatsapp_from}`. Missing creds throw `NotificationNotConfigured('Twilio not configured')`. Push: if `config('firebase.projects.app.credentials')` is empty or the file is missing, throw `NotificationNotConfigured('Firebase not configured')`; otherwise `app(Messaging::class)->send(CloudMessage::new()->toToken($token)->withNotification(Notification::create($title,$body)))` and return the message name.
- LogGateway: `Log::info("[{channel}] to {to}: {body}")`, returns `'log-'.Str::uuid()`.

- [ ] Tests:
  - PakistaniPhone cases from the Symfony tests (`0300 1234567`, `+92300…`, `0092…`, invalid gives null, mask, format)
  - LiveGateway: `Http::fake` asserts the URL, form body and `whatsapp:` prefix
  - Twilio 400 raises `RequestException`
  - missing creds raise NotificationNotConfigured
  - push without credentials raises NotificationNotConfigured('Firebase not configured')
- [ ] Implement. `php artisan test`: PASS. Commit `feat: notification gateway with Twilio and FCM drivers`.

### Task 5: Notification channels, QueueUpdate/ManualMessage, logging, dedupe

**Files:**
- Create: `app/Notifications/Channels/{TwilioSmsChannel,TwilioWhatsAppChannel,FcmChannel}.php`, `app/Notifications/Channels/DeliversThroughGateway.php` (shared trait)
- Create: `app/Notifications/QueueUpdate.php`, `app/Notifications/ManualMessage.php`, `app/Notifications/Contracts/GatewayMessage.php`
- Create: `app/Services/Notifications/QueueMessageFactory.php`, `app/Services/Notifications/NotificationDispatcher.php`
- Test: `tests/Unit/QueueMessageFactoryTest.php`, `tests/Feature/Notifications/ChannelLoggingTest.php`

**Interfaces (produced):**
```php
interface GatewayMessage {
    public function clinic(): Clinic;
    public function type(): NotificationType;
    public function body(object $notifiable): string;
    public function queueEntry(): ?QueueEntry;
    public function sender(): ?User;
}
// Channel::send($notifiable, GatewayMessage&Notification $n):
//   resolve the recipient (routeNotificationFor('twilio'|'fcm')) → create a NotificationLog QUEUED
//   → gateway call → update SENT + provider_response=id; on Throwable update FAILED + message, then rethrow
//   (the job retries; on the final failure the row stays FAILED). FCM recipient stored masked: first 8 chars + '…'.
final class QueueMessageFactory { public function build(QueueEntry $e, NotificationType $t, int $position, string $waitText): string; }
final class NotificationDispatcher {
    public function queueUpdate(QueueEntry $e, NotificationType $t): void; // skip if a SENT log exists for (entry,type) or no phone; after-commit
    public function manual(Clinic $c, User $sender, NotificationChannel $ch, string $body, ?QueueEntry $e, ?string $phone): void;
    public function resend(NotificationLog $log): void;
}
```
- `QueueUpdate implements ShouldQueue` with `$tries = 3`, `$backoff = [10, 60]` and `afterCommit()`. `via()` gives the entry channel's class, plus `FcmChannel::class` when fcm_token is set. The PUSH title is `"QueueBreeze — Token {token}"`.
- `ManualMessage(NotificationChannel $channel, string $body, Clinic, ?QueueEntry, User)`: `via()` gives the one matching channel class.
- `FcmChannel` uses the same logging. When there is no token, it does nothing.
- `QueueMessageFactory` takes position and waitText as arguments. It builds the tracking URL with `route('patient.token', $entry->public_id)`; that route is defined in Task 9, and until then a placeholder route with the same name is registered in Task 5 (`GET /q/{publicId}` returning 404) so the URL generator works.

- [ ] Tests:
  - message wording for each type, including the ordinals 1st/2nd/3rd/11th
  - with mode log, sending a QueueUpdate (SMS) gives one SENT log with channel SMS and type JOINED
  - WhatsApp entry with an fcm_token gives two logs (WHATSAPP, PUSH)
  - live mode + Twilio 500 gives a FAILED log and the exception propagates
  - `queueUpdate` skips when a SENT log already exists
  - `manual` to a bare phone gives a log with queue_entry_id null and user_id set
  - `resend` re-sends a FAILED log's body on its channel
- [ ] Implement. `php artisan test`: PASS. Commit `feat: SMS, WhatsApp and push notification channels with delivery log`.

### Task 6: Notifications page (compose + history + resend)

**Files:**
- Create: `app/Http/Controllers/NotificationController.php` (`index`, `store`, `resend`), `app/Http/Requests/SendNotificationRequest.php`
- Modify: `routes/web.php` (`/notifications` GET/POST, `/notifications/{log}/resend` POST, throttle `notifications` 20/min per user defined in `AppServiceProvider`)
- Create: `resources/js/pages/notifications/index.tsx`, `resources/js/components/notifications/{compose-form,history-table,channel-badge,status-badge}.tsx`, `resources/js/components/ui/{textarea,table,tabs}.tsx` (shadcn)
- Modify: `app-sidebar.tsx` (nav: Dashboard, Notifications, Check-in, and the Admin group when admin), `HandleInertiaRequests::share` (flash success/error, `auth.user.role`, clinic name), `resources/js/types/index.ts`
- Test: `tests/Feature/Notifications/NotificationPageTest.php`

**Request rules:**
- `channel` in SMS|WHATSAPP|PUSH; `body` required, max 480; `recipient_type` in entry|phone
- `queue_entry_id` is required_if entry and must exist in this clinic
- `phone` is required_if phone and must normalise. PUSH requires an entry with an fcm_token ("This patient has not enabled push notifications.")
- PUSH with recipient_type phone gives an error

**Index props:**
- `logs`: paginated, 20 per page; filters `channel`, `status`, `date`; each row has id, channel, type, recipient (masked phone), body, status, provider_response, sent_at, token_number
- `patients`: today's active entries with id, token_number, patient_name, channel, has_push
- `filters`

- [ ] Tests:
  - guest is redirected
  - index renders the Inertia component `notifications/index` with logs scoped to the clinic, not another clinic's logs
  - store to a phone creates a SENT log (log mode)
  - an invalid phone gives a validation error
  - push without a token gives an error
  - resend on a FAILED log creates a new log
  - resend on another clinic's log gives 403
  - filter by status works
- [ ] Implement the controller and page (sonner toast for flash). Run `php artisan test` and `npm run types && npm run build`: PASS. Commit `feat: notifications page with compose, history and resend`.

### Task 7: Dashboard

**Files:**
- Create: `app/Http/Controllers/DashboardController.php`, `app/Http/Controllers/DoctorAvailabilityController.php`
- Modify: `routes/web.php`, `resources/js/pages/dashboard.tsx`
- Create: `resources/js/components/dashboard/{stat-card,doctor-card}.tsx`
- Test: `tests/Feature/DashboardTest.php` (replace the kit's version)

**Props:**
- `stats`: waiting, in_progress, completed, notifications_sent, notifications_failed, all for today and this clinic
- `doctors`: id, name, specialty, is_available_today, waiting, now_serving
- `recentNotifications`: the last 8 logs

The page polls with `usePoll(10000)`. Availability toggle: `POST /doctors/{doctor}/availability` flips the flag (clinic-scoped).

- [ ] Tests:
  - stats count only today's entries in this clinic
  - the availability toggle flips the flag
  - toggling another clinic's doctor gives 403
- [ ] Implement. Tests + build PASS. Commit `feat: clinic dashboard`.

## Phase 2: Queue Features

### Task 8: Queue domain services

**Files:**
- Create: `app/Services/Queue/{QueueService,QueueReader,PriorityPlacer,WaitTimeCalculator,DailyReportBuilder,QueueDateProvider}.php`, `app/Services/QrSigner.php`
- Create: `app/Exceptions/Queue/{QueueException,InvalidQueueTransition,DoctorUnavailable,DuplicateToken,ConsultationInProgress}.php`
- Test: `tests/Unit/{PriorityPlacerTest,WaitTimeCalculatorTest,DailyReportBuilderTest}.php`, `tests/Feature/Queue/QueueServiceTest.php`, `tests/Feature/Queue/QueueUpdateDispatchTest.php`

**Interfaces (produced)**, ported from Symfony with the same names:
```php
QueueService::joinOnline(Doctor, string $name, string $phone, NotificationChannel): QueueEntry
QueueService::addStaffEntry(Doctor, User $actor, string $name, ?string $phone, ?NotificationChannel, ?string $priorityReason): QueueEntry
QueueService::markPriority(QueueEntry, string $reason, User): void
QueueService::callNext(Doctor, User): ?QueueEntry
QueueService::{call,start,complete,skip,recall,checkIn}(QueueEntry, User): void
QueueService::cancel(QueueEntry, ?User): void
QueueService::setDoctorAvailability(Doctor, bool): void
QueueService::closeDay(CarbonImmutable $date): int
QueueReader::patientStatus(QueueEntry): array{position:?int, ahead:int, waitLow:int, waitHigh:int, waitText:string, nowServing:?string}
QueueReader::doctorSummary(Doctor, CarbonImmutable): array{waiting:int, completed:int, nowServing:?string, avgMinutes:int}
QueueReader::doctorRows(Doctor, CarbonImmutable): list<array>  // ordered queued + in-progress + done, for the queue page
QueueDateProvider::today(): CarbonImmutable  // app timezone Asia/Karachi
QrSigner::checkInUrl(QueueEntry): string; QrSigner::isValid(string $publicId, int $clinicId, CarbonImmutable $date, string $sig): bool  // HMAC sha256 with app.key
```
- `mutate()` is `DB::transaction(fn () => Doctor::whereKey($id)->lockForUpdate()->first() …)`. After the change it runs flagApproaching, then calls `NotificationDispatcher::queueUpdate()` for each pending notification (which defers via `afterCommit`).
- Notification failures are caught and logged (`report()`), so they never fail the queue action.

- [ ] Port the unit tests from `$SCRATCH/symfony-ref/tests/Service` and the Symfony behaviour.
- [ ] Feature tests:
  - token numbers go A001, A002
  - priority NEXT_IN_LINE and AFTER_N ordering
  - recall FRONT and AFTER_CURRENT
  - callNext prefers checked-in
  - start while another is in progress throws
  - invalid transition throws
  - join with an unavailable doctor throws
  - duplicate phone throws DuplicateToken carrying the existing entry
  - APPROACHING is flagged once for the first `notify_threshold` waiting
  - CALLED dispatches a notification
  - failed send (live mode, Http 500, sync queue) is logged as FAILED and the queue action succeeds
- [ ] Implement. Tests PASS. Commit `feat: queue domain services`.

### Task 9: Patient pages + push opt-in

**Files:**
- Create: `app/Http/Controllers/Patient/{HomeController,JoinController,TokenController}.php`, `app/Http/Requests/JoinQueueRequest.php`
- Create: `resources/js/layouts/public-layout.tsx`, `resources/js/pages/patient/{home,join,join-details,token}.tsx`, `resources/js/lib/firebase.ts`, `public/firebase-messaging-sw.js` (generated by a small Vite plugin or a Blade route `GET /firebase-messaging-sw.js` that injects config, the Blade route being the chosen option), `resources/views/firebase-sw.blade.php`
- Modify: `routes/web.php` (replace the Task 5 placeholder `patient.token`), `resources/js/pages/welcome.tsx` (removed; `/` gives `patient/home`)
- `npm install firebase`; `composer require endroid/qr-code`
- Test: `tests/Feature/Patient/JoinFlowTest.php`, `tests/Feature/Patient/TokenPageTest.php`

**Routes:**
- `GET /` (home, single clinic: the first active clinic; `?clinic={slug}` chooses another)
- `GET /join?doctor=` (step 1)
- `GET /join/details?doctor=`
- `POST /join` (throttle 5/min per IP)
- `GET /q/{publicId}` name `patient.token` (props: status, plus `poll` via `usePoll(10000)`)
- `GET /q/{publicId}/qr.png`
- `POST /q/{publicId}/cancel`
- `POST /q/{publicId}/push-token` (body `token`, max 4096)

Config: `HandleInertiaRequests` shares `firebase` (web config from `VITE_*` env, read server-side via `config('services.firebase_web')`), or null when it is not configured. The token page shows "Enable push notifications" only when `firebase` is non-null and `Notification` is in `window`.

- [ ] Tests:
  - home lists available doctors
  - join creates an entry and redirects to the token page
  - invalid phone gives an error
  - unavailable doctor gives a flash error
  - duplicate phone redirects to the existing token with a flash
  - the token page shows position and a masked phone
  - an unknown publicId gives 404
  - cancel works once, and cancelling again gives a flash error
  - push-token stores the token
  - qr.png returns `image/png`
- [ ] Implement. Tests + build PASS. Commit `feat: patient join, token page and push opt-in`.

### Task 10: Staff queue pages

**Files:**
- Create: `app/Http/Controllers/Staff/{DoctorQueueController,QueueEntryActionController,WalkInController,PriorityController,TokenSlipController,CheckInController}.php`, `app/Http/Requests/{StaffEntryRequest,PriorityReasonRequest}.php`
- Create: `resources/js/pages/staff/{doctor-queue,walk-in,mark-priority,token-slip,check-in,check-in-result}.tsx`, `resources/js/components/queue/{queue-table,status-badge,token-card}.tsx`
- Test: `tests/Feature/Staff/QueueActionsTest.php`, `tests/Feature/Staff/CheckInTest.php`, `tests/Feature/TenancyTest.php`

**Routes (auth):**
- `GET /doctors/{doctor}/queue`
- `POST /doctors/{doctor}/call-next`
- `GET|POST /doctors/{doctor}/walk-in`
- `GET|POST /entries/{entry}/priority`
- `GET /entries/{entry}/slip`
- `POST /entries/{entry}/{action}` where action is call|start|complete|skip|recall|cancel|check-in
- `GET /check-in` (token lookup form, `?token=` search for today)
- `GET /check-in/scan?e=&c=&d=&s=` (signed QR)

Queue exceptions are caught in a `renderable` in `bootstrap/app.php`: QueueException redirects back with a flash error.

- [ ] Tests:
  - every action route changes the status
  - an invalid action gives a flash error, not a 500
  - walk-in with a priority reason is placed by the rule
  - the slip renders
  - a valid QR scan checks in, a bad signature gives an error
  - TenancyTest: clinic B's user gets 403 on clinic A's doctor queue, entry action, slip and notification resend
- [ ] Implement. Tests + build PASS. Commit `feat: staff queue, walk-in, priority, slip and check-in`.

### Task 11: Admin pages

**Files:**
- Create: `app/Http/Controllers/Admin/{DoctorController,StaffController,SettingsController,ReportController}.php`, `app/Http/Requests/Admin/{DoctorRequest,StaffRequest,ClinicSettingsRequest}.php`
- Create: `resources/js/pages/admin/{doctors/index,doctors/form,staff/index,staff/form,settings,reports}.tsx`, `resources/js/components/admin/admin-tabs.tsx`
- Test: `tests/Feature/Admin/{DoctorAdminTest,StaffAdminTest,SettingsTest,ReportTest}.php`

Rules ported from the Symfony forms:
- **doctor:** token_prefix 1–3 uppercase letters, unique per clinic; avg minutes 1–120
- **staff:** email unique, password required on create and optional on edit (min 8); role is receptionist or admin; an admin cannot deactivate themselves
- **settings:** notify_threshold 1–20, priority rule/after_n 0–50, recall placement, prefer_checked_in, buffer 0–100, notification_mode log|live, clinic name/address/phone
- **reports:** `?date=` (default today), DailyReportBuilder summary + per-doctor table + notification counts by channel/status

- [ ] Tests: CRUD for each, validation failures, an admin deactivating themselves is rejected, the report for a date has the correct totals.
- [ ] Implement. Tests + build PASS. Commit `feat: admin doctors, staff, settings and reports`.

### Task 12: Close-day command, docs, final verification

**Files:**
- Create: `app/Console/Commands/CloseDay.php` (`queue:close-day {--date=}`), schedule in `routes/console.php` `->dailyAt('23:59')`
- Modify: `README.md` (setup: nvm, PHP_INI_SCAN_DIR, env keys for Twilio and Firebase, `composer run dev`, demo logins)
- Test: `tests/Feature/CloseDayTest.php`

- [ ] Test: active entries from the date are cancelled, completed ones are untouched, and the command prints the count.
- [ ] Implement. Run the full `php artisan test`, `npm run types`, `npm run build`, `./vendor/bin/pint --test`.
- [ ] Manual smoke test with `php artisan serve`: register, dashboard, send an SMS (log mode), patient join, call next, check the notification log.
- [ ] Commit `feat: close-day command and setup docs`.
