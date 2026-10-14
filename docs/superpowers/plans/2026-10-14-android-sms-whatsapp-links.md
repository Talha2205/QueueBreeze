# Android SMS + WhatsApp click-to-send Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Replace Twilio with an Android SMS gateway (automatic) and `wa.me` click-to-send WhatsApp (receptionist), with editable per-clinic templates.

**Architecture:** `QueueService` dispatches after-commit domain events; a synchronous listener hands them to `QueueNotifier`, which renders a template (`MessageRenderer`) and either queues `SendSmsJob` (→ `SmsSender` driver) or writes a `PENDING_MANUAL` log the dashboard turns into a WhatsApp link. Push keeps the existing `OutboxMessage`/`FcmChannel` path.

**Tech Stack:** Laravel 12, Inertia 2 + React 19 + shadcn/ui, Pest/PHPUnit, SQLite in tests.

**Spec:** `docs/superpowers/specs/2026-10-14-android-sms-whatsapp-links-design.md`

## Global Constraints

- All commands run from `laravel/` with `PHP_INI_SCAN_DIR=":$HOME/.local/qb-php/ini"`.
- Enum values stay UPPERCASE (`SMS`, `WHATSAPP`, `PENDING_MANUAL`, …); phones stored E.164.
- Notification failures never propagate out of a queue action.
- Never show a full phone in a list; full number only inside a generated link.
- Never log or display `ANDROID_SMS_PASSWORD`.
- SMS job: queue `notifications`, `$tries = 3`, `backoff = [30, 120, 300]`.
- Don't touch unrelated features; keep the 234 existing tests green (Twilio-specific ones rewritten).

## Review Focus

- Recall after an "approaching" was sent → patient gets "approaching" again when back in range (flag reset + no log dedupe for APPROACHING). Test in Task 4.
- Two queue actions in a row both moving the same patient into range → only one APPROACHING log (atomic flag claim). Test in Task 4.
- Gateway unreachable during `callNext` → call succeeds, log row `FAILED`/`QUEUED`, no exception. Test in Task 5.
- Admin disables the WHATSAPP "called" template → no pending row, SMS patients unaffected. Test in Task 4.
- Receptionist from clinic B posts mark-sent for clinic A's log → 403. Test in Task 6.

---

### Task 1: Schema, enums, templates model

**Files:**
- Create: `database/migrations/2026_10_14_000005_add_android_sms_and_whatsapp_links.php`, `app/Models/MessageTemplate.php`, `database/factories/MessageTemplateFactory.php`, `database/seeders/MessageTemplateSeeder.php`, `tests/Feature/Notifications/MessageTemplateTest.php`
- Modify: `app/Enums/NotificationStatus.php`, `app/Enums/NotificationType.php`, `app/Models/Clinic.php`, `app/Models/NotificationLog.php`, `database/seeders/DatabaseSeeder.php`

**Interfaces — Produces:**
- `MessageTemplate::DEFAULTS: array<string(type value), string(body)>`, `MessageTemplate::createDefaultsFor(Clinic): void` (idempotent), `MessageTemplate::defaultBody(NotificationType): string`
- `Clinic::messageTemplates(): HasMany`, `clinics.whatsapp_desktop` bool
- `notification_logs.attempts` int; `NotificationStatus::{PENDING_MANUAL,SENT_MANUAL,DISMISSED}`; `NotificationType::{SKIPPED,RECALLED,CANCELLED}` + `label()` on both enums

- [ ] Test: creating a clinic creates 12 templates (6 types × SMS/WHATSAPP) with default text; `createDefaultsFor` twice keeps 12; seeder fills clinics missing templates.
- [ ] Run → fail. Implement migration (create table, add columns, backfill existing clinics via `DB::table` inserts using defaults), model, `Clinic::booted created` hook, seeder. Run → pass. Full suite green. Commit.

### Task 2: Phone digits + MobileNumber rule

**Files:** Create `app/Rules/MobileNumber.php`; modify `app/Support/Phone.php`, `app/Http/Requests/JoinQueueRequest.php`, `app/Http/Requests/StaffEntryRequest.php`, `tests/Unit/PhoneTest.php`; create `tests/Unit/MobileNumberRuleTest.php`.

**Produces:** `Phone::digits(string $e164): string`; `new MobileNumber(string $region, string $message)` implementing `ValidationRule`.

- [ ] Tests: `digits(normalize('0300-1234567'))`, `'+92 300 1234567'`, `'3001234567'` all `'923001234567'`; rule passes/fails via `Validator::make`.
- [ ] Implement, swap closures for the rule (same messages), suite green, commit.

### Task 3: MessageRenderer + WhatsAppLinkBuilder

**Files:** Create `app/Services/Notifications/MessageRenderer.php`, `app/Services/Notifications/WhatsAppLinkBuilder.php`, `tests/Feature/Notifications/MessageRendererTest.php`, `tests/Unit/WhatsAppLinkBuilderTest.php`. Delete `QueueMessageFactory.php` + its test in Task 4 when its last caller goes.

**Produces:**
- `MessageRenderer::render(QueueEntry $entry, NotificationType $type, NotificationChannel $channel): ?string`
- `MessageRenderer::fill(string $body, array $values): string`, `MessageRenderer::sampleValues(Clinic $clinic): array<string,string>` (for previews)
- `MessageRenderer::ordinal(int): string`
- `WhatsAppLinkBuilder::build(string $phone, string $message, bool $desktop = false): string`

- [ ] Tests: JOINED renders clinic/token/doctor/“2nd”/“5–10 minutes”/absolute link; 1/2/3/11/12/13/21/22 ordinals; inactive → null; missing template → default; edited template used; builder encodes spaces as `%20` and newlines, desktop scheme.
- [ ] Implement using `QueueReader::patientStatus`. Green, commit.

### Task 4: Events, listener, QueueNotifier, SmsSender + SendSmsJob

**Files:**
- Create: `app/Events/Queue/{PatientJoined,PatientCalled,PatientSkipped,PatientRecalled,PatientCancelled,QueueMoved}.php`, `app/Listeners/SendQueueNotification.php`, `app/Services/Notifications/QueueNotifier.php`, `app/Contracts/SmsSender.php`, `app/Services/Sms/{SmsResult,AndroidGatewaySmsSender,LogSmsSender}.php`, `app/Jobs/SendSmsJob.php`, tests `tests/Feature/Notifications/QueueNotifierTest.php`, `tests/Feature/Notifications/SendSmsJobTest.php`
- Modify: `app/Services/Queue/QueueService.php` (dispatch events, drop notifier deps + flagApproaching), `app/Providers/AppServiceProvider.php` (bind SmsSender, register listener), `config/services.php` (android_sms, remove twilio), `app/Services/Notifications/NotificationDispatcher.php` (push + manual + retry only), `app/Notifications/OutboxMessage.php` (push only), `app/Services/Notifications/{NotificationGateway,LiveGateway,LogGateway}.php` (push only)
- Delete: `app/Notifications/Channels/TwilioSmsChannel.php`, `TwilioWhatsAppChannel.php`, `QueueMessageFactory.php`, `tests/Unit/QueueMessageFactoryTest.php`; rewrite `tests/Feature/Notifications/{ChannelLoggingTest,LiveGatewayTest}.php`

**Produces:**
- `QueueNotifier::notify(QueueEntry, NotificationType): void`, `QueueNotifier::checkApproaching(int $doctorId, CarbonInterface $date): void`
- `SmsSender::send(string $phone, string $message): SmsResult`; `SmsResult(bool $ok, string $response)`; `AndroidGatewaySmsSender::health(): bool`, `LogSmsSender::health(): bool` (both via `SmsSender::health()`)
- `SendSmsJob(int $logId)`
- `NotificationDispatcher::manual(Clinic, User, NotificationChannel, string $body, ?QueueEntry, ?string $phone): NotificationLog`, `NotificationDispatcher::retry(NotificationLog): void`, `NotificationDispatcher::push(QueueEntry, NotificationType, string $body): void`

- [ ] Tests (QueueNotifier, via real QueueService + `Queue::fake()`/`Http::fake()`):
  - SMS patient joins → one `QUEUED` SMS log + `SendSmsJob` pushed on `notifications`.
  - WhatsApp patient joins → `PENDING_MANUAL` log, no job.
  - Walk-in without phone → no log.
  - threshold 2, five patients → APPROACHING logs for positions 1–2 only; calling next brings #3 in → exactly one new; repeated mutations add none.
  - skip + recall of a notified patient → flag reset, APPROACHING logged again when in range; SKIPPED + RECALLED logs.
  - CALLED twice for same entry (call, skip, recall, call) → one CALLED log.
  - inactive WHATSAPP CALLED template → no CALLED log for WhatsApp patient.
  - closeDay → no CANCELLED logs.
- [ ] Tests (SendSmsJob): `Http::fake` 202 `{"id":"abc"}` → `SENT`, attempts 1, response contains `abc`, request body has `phoneNumbers ['+923001234567']` and basic auth; 500 → `FAILED`, throws; connection exception → `FAILED` with "Gateway phone unreachable at 192.168.1.50"; already `SENT` → no request.
- [ ] Test: gateway down (`Http::fake` throwing `ConnectionException`, sync queue) → `callNext` still returns entry, status CALLED.
- [ ] Implement, rewrite Twilio tests for push only, full suite green, commit.

### Task 5: Staff WhatsApp actions, retry, dashboard panel, gateway health

**Files:**
- Create: `app/Http/Controllers/Staff/WhatsAppController.php`, `app/Services/Sms/SmsGatewayHealth.php`, `resources/js/components/notifications/whatsapp-panel.tsx`, `resources/js/components/notifications/whatsapp-button.tsx`, `resources/js/components/notifications/sms-gateway-badge.tsx`, `tests/Feature/Notifications/WhatsAppPanelTest.php`
- Modify: `routes/web.php`, `app/Http/Controllers/NotificationController.php` (statuses, retry, WhatsApp manual), `app/Http/Controllers/DashboardController.php`, `app/Http/Controllers/Staff/DoctorQueueController.php` (mask phone, `has_phone`), `app/Http/Middleware/HandleInertiaRequests.php` (messaging: sms driver + gateway), `resources/js/pages/dashboard.tsx`, `resources/js/components/queue/queue-table.tsx`, `resources/js/components/messaging-notice.tsx`, `resources/js/components/notifications/{status-badge,history-table,compose-form}.tsx`, `resources/js/pages/notifications/index.tsx`, `resources/js/types/index.ts`

**Routes (auth group):**
- `POST notifications/{log}/mark-sent` → `WhatsAppController@markSent` (`notifications.mark-sent`)
- `POST notifications/{log}/dismiss` → `WhatsAppController@dismiss` (`notifications.dismiss`)
- `GET entries/{entry}/whatsapp` → `WhatsAppController@links` (JSON)
- `POST entries/{entry}/whatsapp` → `WhatsAppController@logManual` (`type`)
- `POST notifications/{log}/resend` keeps its name, now retries in place.

- [ ] Tests: mark-sent sets `SENT_MANUAL`, `user_id`, `sent_at`; dismiss sets `DISMISSED`; both 403 for another clinic; mark-sent on non-pending → 422/no change; dashboard props include `whatsappQueue` with masked phone + link and APPROACHING/CALLED first; links endpoint returns 6 entries for WhatsApp-able entry, 403 cross-clinic; logManual writes `SENT_MANUAL`; retry on failed SMS re-queues same row; dashboard shows `smsGateway` status cached.
- [ ] Implement backend, then React; `npm run build` (or `npx tsc --noEmit` + eslint) passes. Commit.

### Task 6: Admin notifications page + sms:test

**Files:**
- Create: `app/Http/Controllers/Admin/NotificationSettingsController.php`, `app/Http/Requests/Admin/NotificationSettingsRequest.php`, `app/Console/Commands/SmsTest.php`, `resources/js/pages/admin/notifications.tsx`, `resources/js/components/notifications/template-editor.tsx`, `tests/Feature/Admin/NotificationSettingsTest.php`, `tests/Feature/SmsTestCommandTest.php`
- Modify: `routes/web.php`, `app/Http/Controllers/Admin/SettingsController.php` + `ClinicSettingsRequest.php` + `resources/js/pages/admin/settings.tsx` (drop notifications card/fields), `resources/js/components/app-sidebar.tsx`, `tests/Feature/Admin/SettingsTest.php`

**Routes (admin group, prefix admin):** `GET notifications` (`admin.notifications`), `PUT notifications` (settings), `PUT notifications/templates/{template}` (`admin.notifications.template`), `POST notifications/templates/{template}/reset`, `POST notifications/test-sms`.

- [ ] Tests: page renders templates/sample/gateway info without password; non-admin 403; update template body + active; reset restores default; cross-clinic template 403; settings update threshold/desktop/mode; test SMS success flash and failure flash with "unreachable"; `sms:test` exit codes and output.
- [ ] Implement, build frontend, suite green, commit.

### Task 7: Docs + final verification

**Files:** `.env.example`, `README.md`

- [ ] Replace Twilio env vars with `SMS_DRIVER=log`, `ANDROID_SMS_URL=`, `ANDROID_SMS_USERNAME=`, `ANDROID_SMS_PASSWORD=`; README "Notifications" section rewritten (gateway phone setup, WhatsApp on reception PC, queue worker command).
- [ ] `php artisan test`, `vendor/bin/pint --test`, `npm run build`, `npx tsc --noEmit`, `php artisan migrate:fresh --seed` on a scratch SQLite DB. Commit.
