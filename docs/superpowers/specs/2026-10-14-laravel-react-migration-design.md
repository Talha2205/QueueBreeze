# QueueBreeze: Laravel + React Migration — Design

**Date:** 2026-10-14
**Branch:** `laravel-migration`
**Status:** Approved in chat, pending written-spec review

## 1. Goal

Rebuild QueueBreeze (clinic queue management) on **Laravel 12 + React (Inertia)** using Laravel's official React starter kit UI, and turn notifications into a first-class module that sends **SMS and WhatsApp (Twilio)** plus **push notifications (Firebase Cloud Messaging)**.

Success means:

- A clinic can sign up, log in and land on a dashboard.
- Staff can send SMS / WhatsApp / push notifications manually and see the delivery history.
- Patients automatically get JOINED / APPROACHING / CALLED notifications as the queue moves.
- Every existing Symfony feature works on the new stack with the same business rules.
- The Pest test suite passes.

### Decisions already made

| Topic | Decision | Reason |
|---|---|---|
| Firebase role | FCM for **push only**. SMS and WhatsApp go **directly through Twilio**. | FCM cannot deliver SMS or WhatsApp. Routing through the Firestore Twilio extension adds a paid Blaze plan and a moving part without benefit. |
| UI kit | Laravel 12 **React starter kit** (Inertia 2, TypeScript, Tailwind 4, shadcn/ui) | This is Laravel's built-in UI. It ships with auth pages and a sidebar layout. |
| Node | Install **Node 22 via nvm** in `$HOME` | The starter kit needs Node ≥ 20. The machine has Node 18 and no sudo. |
| Realtime | **Inertia polling every 10 s** replaces Mercure | Mercure never ran locally. Reverb can be added later without changing the pages. |
| Repo layout | The Laravel app **replaces Symfony at the repo root** on `laravel-migration` | Symfony stays in git history. |
| DB | SQLite locally (existing `~/.local/qb-php` driver trick). MySQL is the production target. | Matches the current dev setup. |

### Non-goals

- Native mobile app (push targets the browser via the FCM Web SDK).
- Multi-language UI (the Symfony `translations/` folder is empty of real content).
- Reverb / WebSockets.
- Payment or billing.

## 2. Architecture

```
React pages (resources/js/pages/*)  ←Inertia→  Laravel controllers (thin)
                                                    │
                                    Actions / Services (app/Services/*)
                                       │                      │
                               Eloquent models          Notifications
                                                    (Laravel Notification
                                                     + custom channels)
                                                          │
                                         ┌────────────────┼────────────────┐
                                  TwilioSmsChannel  TwilioWhatsAppChannel  FcmChannel
                                         └──────── via NotificationGateway ─┘
                                                (log driver | live driver)
```

- **Controllers** validate input with Form Requests and delegate to services. They return `Inertia::render(...)` or redirects.
- **Services** hold all business rules. Each one is ported 1:1 from the Symfony service of the same name so the existing logic and tests map cleanly.
- **Queue driver:** `database`. Notifications implement `ShouldQueue`. Locally, run `php artisan queue:work`, or set `QUEUE_CONNECTION=sync`.

## 3. Data model (Eloquent)

Tables mirror the current Doctrine entities. The column names are snake_case.

- **clinics**: name, slug (unique), address, phone, is_active, notify_threshold (3), priority_rule (`NEXT_IN_LINE|AFTER_N`), priority_after_n (3), recall_placement (`FRONT|AFTER_CURRENT`), prefer_checked_in (true), wait_range_buffer_percent (25), notification_mode (`log|live`), timestamps
- **users**: clinic_id, name, email (unique), password, role (`admin|receptionist`), is_active, remember_token, timestamps
- **doctors**: clinic_id, name, specialty, token_prefix, avg_consultation_minutes (10), is_available_today, is_active, timestamps
- **queue_entries**: public_id (40-hex, unique), clinic_id, doctor_id, token_number, sequence, queue_date, patient_name, patient_phone (E.164), notification_channel (`SMS|WHATSAPP|null`), fcm_token (nullable, **new**), source (`ONLINE|WALK_IN`), is_priority, priority_reason, priority_marked_by, status, checked_in, checked_in_at, joined_at, called_at, started_at, completed_at, skipped_at, approaching_notified, sort_order. Unique (doctor_id, queue_date, sequence).
- **queue_events**: queue_entry_id, action (QueueAction), user_id nullable, created_at
- **notification_logs**: clinic_id, queue_entry_id **nullable** (manual sends may target a bare phone number), user_id nullable (who sent a manual message), channel (`SMS|WHATSAPP|PUSH`), type (`JOINED|APPROACHING|CALLED|MANUAL`), recipient (phone or masked FCM token), body, status (`QUEUED|SENT|FAILED`), provider_response, sent_at, timestamps

PHP 8.1 backed enums live in `app/Enums/` and are copied from `src/Enum/`. `NotificationChannel` gains `PUSH`. `NotificationType` gains `MANUAL`. `NotificationStatus` gains `QUEUED`.

## 4. Accounts & authorization

- **Register** (`/register`): a starter-kit form extended with *Clinic name*. In one transaction it creates the clinic (slug from name, made unique) and the user with role `admin`, then logs them in.
- **Login / logout / forgot / reset password / profile**: unchanged starter-kit pages.
- **Inactive users:** the login request rejects users with `is_active = false` ("Your account has been disabled"), and middleware `EnsureUserIsActive` logs out an already-authenticated user who has been deactivated. This replaces `StaffUserChecker`.
- **Tenancy:** every staff query is scoped to `auth()->user()->clinic_id`. Policies (`DoctorPolicy`, `QueueEntryPolicy`, `UserPolicy`) deny cross-clinic access (403).
- **Roles:** `admin` gets everything. `receptionist` gets the dashboard, queues, check-in and notifications, but not the admin pages (doctors, staff, settings, reports). This is enforced with a `role:admin` middleware alias.

## 5. Pages

Staff pages use the starter kit's `AppLayout` (sidebar). Patient pages use a minimal public layout.

| Route | Page | Who |
|---|---|---|
| `/` | Public home: list of available doctors, "Get a token" | Public |
| `/join`, `/join/details`, `POST /join` | Two-step join (pick doctor → name, phone, channel SMS/WhatsApp; push is opted into later on the token page) | Public |
| `/q/{publicId}` | Token page: token, position, wait range, status, QR, cancel, **Enable push** button; polls every 10 s | Public (secret link) |
| `/q/{publicId}/qr.png` | Signed check-in QR | Public |
| `/dashboard` | Stats (waiting / in progress / completed / notifications sent & failed today), doctor cards with availability toggle, recent notifications | Staff |
| `/doctors/{doctor}/queue` | Doctor queue: now serving, list, actions (call next, call, start, complete, skip, recall, cancel, check in, mark priority, slip); polls every 10 s | Staff |
| `/doctors/{doctor}/walk-in` | Walk-in / priority entry form | Staff |
| `/entries/{entry}/slip` | Printable token slip | Staff |
| `/check-in`, `/check-in/scan` | QR / token-number check-in | Staff |
| `/notifications` | **Compose** (recipient: pick today's patient *or* type a phone; channel SMS / WhatsApp / Push; message) + **history** table (filters: channel, status, date; "Resend" on FAILED rows) | Staff |
| `/admin/doctors`, `/admin/staff`, `/admin/settings`, `/admin/reports` | CRUD + clinic settings (incl. notification mode) + daily report | Admin |

Push is only offered as a manual channel when the target queue entry has an `fcm_token`.

## 6. Notifications module

### 6.1 Classes

- `app/Notifications/QueueUpdate.php`: a queued Laravel Notification built from (QueueEntry, NotificationType). `via()` returns the entry's chosen channel (`TwilioSmsChannel` or `TwilioWhatsAppChannel`), plus `FcmChannel` if `fcm_token` is set. Its message text comes from `QueueMessageFactory`, ported from `NotificationMessageFactory` with identical wording.
- `app/Notifications/ManualMessage.php`: a queued notification with a staff-written body, for one explicit channel.
- `app/Notifications/Channels/TwilioSmsChannel.php`, `TwilioWhatsAppChannel.php`, `FcmChannel.php`: each one writes a `notification_logs` row as `QUEUED`, calls the gateway, then updates the row to `SENT` or `FAILED` with the provider response. If sending throws, the row is marked FAILED and the exception is rethrown so the queue retries.
- `app/Services/Notifications/NotificationGateway.php` (interface) with two drivers chosen by `clinic.notification_mode`:
  - `LogGateway`: writes to `storage/logs` and returns a fake SID. This is the default, so dev and tests never hit real APIs.
  - `LiveGateway`: Twilio REST through Laravel's `Http` client (`POST /2010-04-01/Accounts/{sid}/Messages.json`, with `whatsapp:` prefixed numbers for WhatsApp), and FCM through `kreait/laravel-firebase` (`Messaging::send(CloudMessage::withTarget('token', …))`).
- **Recipients:** `QueueEntry` uses `Notifiable` and implements `routeNotificationForTwilio()` (phone) and `routeNotificationForFcm()` (fcm_token). Manual phone-only sends use `Notification::route(...)`.

### 6.2 Triggers (unchanged rules)

- **JOINED**: after an online join.
- **CALLED**: when an entry moves to CALLED and has a phone number.
- **APPROACHING**: after every queue change, each WAITING entry within the first `notify_threshold` positions that hasn't been flagged gets flagged and notified once.
- **De-duplication:** a JOINED/APPROACHING/CALLED notification is skipped if a `SENT` log already exists for that entry and type (same as `hasSent`).
- Notifications are dispatched **after** the DB transaction commits (`afterCommit()`), which matches the Symfony "pending then dispatch" behaviour.

### 6.3 Push (browser)

- Firebase Web SDK (`firebase` npm) + `public/firebase-messaging-sw.js`.
- The token page's "Enable push" button requests permission, gets the FCM token and `POST /q/{publicId}/push-token` stores it on the entry.
- Firebase web config comes from `VITE_FIREBASE_*` env vars. The server uses `FIREBASE_CREDENTIALS` (service-account JSON path).
- If the Firebase env vars are missing, the button is hidden and FcmChannel no-ops with a FAILED log ("Firebase not configured").

### 6.4 Config (`.env`)

```
TWILIO_SID=  TWILIO_TOKEN=  TWILIO_SMS_FROM=  TWILIO_WHATSAPP_FROM=
FIREBASE_CREDENTIALS=storage/app/firebase.json
VITE_FIREBASE_API_KEY=  VITE_FIREBASE_PROJECT_ID=  VITE_FIREBASE_MESSAGING_SENDER_ID=  VITE_FIREBASE_APP_ID=  VITE_FIREBASE_VAPID_KEY=
```

## 7. Queue business rules (ported verbatim)

`app/Services/Queue/`: `QueueService`, `QueueReader`, `PriorityPlacer`, `WaitTimeCalculator`, `DailyReportBuilder`, `QueueDateProvider`. Plus `app/Support/PakistaniPhone` and `app/Services/QrSigner`.

- **Status machine:** WAITING→{CALLED, SKIPPED, CANCELLED}; CALLED→{IN_PROGRESS, SKIPPED, CANCELLED}; IN_PROGRESS→{COMPLETED, CANCELLED}; SKIPPED→{WAITING}. An invalid move throws `InvalidQueueTransition` and shows a flash error.
- **Token:** `{prefix}{sequence:03d}`, with the sequence per doctor per day.
- **Line order:** `sort_order` over WAITING+CALLED. Online joins append at the end. Priority entries are placed by `PriorityPlacer` (NEXT_IN_LINE after leading priorities, or AFTER_N). Recall goes to the FRONT or AFTER_CURRENT (after leading CALLED).
- **Call next:** the first WAITING entry, but the first *checked-in* WAITING entry if `prefer_checked_in`.
- **Start:** only one IN_PROGRESS per doctor per day (otherwise `ConsultationInProgress`).
- **Join:** rejected if the doctor is inactive or unavailable, or the clinic is inactive (`DoctorUnavailable`). A duplicate active phone for the same doctor and day redirects to the existing token (`DuplicateToken`).
- **Wait range:** ahead × avg minutes, high = × (100 + buffer)%, both rounded to 5. "You're next" when both are ≤ 0.
- **Concurrency:** each mutation runs in `DB::transaction` with `Doctor::lockForUpdate()`.
- **Close day:** `php artisan queue:close-day` cancels the day's leftover active entries (scheduled daily at 23:59).
- **Rate limits:** join `5/min per IP`, manual notification send `20/min per user`, login per the starter kit.
- **Phone:** input is normalised to `+923XXXXXXXXX`. Invalid numbers fail validation. Phones are masked on the public pages.

## 8. Error handling

- Domain exceptions (`app/Exceptions/Queue/*`) are caught in controllers, then redirect back with a flash `error` that a toast (sonner) displays.
- Notification failures never block a queue action. They show up as FAILED rows on the dashboard and the Notifications page, with **Resend**.
- Validation errors use Inertia's standard `errors` prop, shown inline on form fields.

## 9. Testing (Pest)

- **Unit:** `PriorityPlacer`, `WaitTimeCalculator`, `PakistaniPhone`, `QueueMessageFactory`, `DailyReportBuilder`, ported from `tests/Service/*` (currently untracked).
- **Feature:**
  - register creates clinic + admin; inactive user cannot log in; receptionist gets 403 on `/admin/*`; cross-clinic access gets 403
  - join → JOINED notification sent on the chosen channel (`Notification::fake`)
  - queue moves trigger APPROACHING once and CALLED; invalid transitions are rejected
  - LiveGateway hits the Twilio URL with the right body and `whatsapp:` prefix (`Http::fake`); a Twilio 4xx gives a FAILED log
  - manual send to a phone number creates a log row; resend re-queues a FAILED one
  - FCM channel with no config gives FAILED "Firebase not configured"
- **Run:** `php artisan test` (SQLite in-memory). Frontend: `npm run build` and `npm run types` must pass.

## 10. Delivery phases

1. **Phase 1: foundation + notifications.**
   - Node 22, Laravel scaffold, migrations, enums, models, seeders (the same demo logins: `admin@queuebreeze.test / Admin@12345`, `reception@queuebreeze.test / Reception@123`).
   - Register-with-clinic, active-user guard, dashboard.
   - The full notifications module and page, plus push wiring.
2. **Phase 2: queue features.**
   - Queue services, patient join and token pages, doctor queue, walk-in, priority, slip, check-in.
   - Admin pages, reports, close-day command.
   - Delete the remaining Symfony files.

Each phase ends with a green test suite and a manual run-through in the browser.
