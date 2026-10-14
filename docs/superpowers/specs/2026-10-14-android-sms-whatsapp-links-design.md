# Android SMS gateway + WhatsApp click-to-send — design

Date: 2026-10-14 · App: `laravel/` (Laravel 12, Inertia + React, Pest)

## Goal

Patients get default messages when their place in the queue changes, without a paid provider:

- **SMS** is sent automatically through an Android phone running *SMS Gateway for Android* (capcom6), local-server mode.
- **WhatsApp** is sent by the receptionist from the clinic's own WhatsApp account using `wa.me` click-to-send links. No automation libraries.
- The patient's `notification_channel` (`SMS` / `WHATSAPP`) picks the channel. Firebase push is unchanged and still goes out alongside, using the clinic's existing log/live `notification_mode`.

Twilio (SMS and WhatsApp) is removed.

## Data

### `message_templates` (new)
`id, clinic_id (fk, cascade), type (string: NotificationType), channel (string: SMS|WHATSAPP), body (text), is_active (bool, default true), timestamps`, unique `(clinic_id, type, channel)`.

Defaults (same text for both channels), placeholders `{clinic} {token} {doctor} {position} {wait} {now_serving} {link}`:

| type | default |
|---|---|
| JOINED | `{clinic}: Your token is {token} for {doctor}. You are {position} in line. Est. wait {wait}. Track live: {link}` |
| APPROACHING | `{clinic}: Your turn is approaching. Token {token} is now {position} in line. Please return to the clinic.` |
| CALLED | `{clinic}: Token {token}, please proceed to {doctor}'s room now.` |
| SKIPPED | `{clinic}: Token {token} was skipped because you were not present. Please contact reception.` |
| RECALLED | `{clinic}: Token {token} has been added back to the queue. You are {position} in line.` |
| CANCELLED | `{clinic}: Token {token} has been cancelled. Thank you.` |

Created for every clinic by `Clinic::created`, by `MessageTemplateSeeder` (idempotent, for existing clinics), and by the migration for clinics that already exist. `MessageTemplate::DEFAULTS` holds the text; "Reset to default" copies it back.

### `notification_logs` (existing, extended)
Existing columns kept: `clinic_id, queue_entry_id, user_id (= sent_by), channel, type (= event), recipient (= phone, E.164), body (= message), status, provider_response, sent_at`.
Added: `attempts` (unsigned int, default 0).
`NotificationStatus` gains `PENDING_MANUAL`, `SENT_MANUAL`, `DISMISSED`. `NotificationType` gains `SKIPPED`, `RECALLED`, `CANCELLED`.

### `clinics`
`notify_threshold` already exists. Added: `whatsapp_desktop` (bool, default false), which switches links to `whatsapp://send?phone=…&text=…`.

`queue_entries.notification_channel` and `approaching_notified` already exist.

## Phone numbers
`App\Support\Phone` (libphonenumber, any country, clinic `country` as default region) stays. Added `Phone::digits('+923001234567') → '923001234567'`. New `App\Rules\MobileNumber(string $region)` replaces the closures in `JoinQueueRequest` and `StaffEntryRequest`. Tests cover `0300-1234567`, `+92 300 1234567`, `3001234567` → `923001234567`.
Masking stays `Phone::mask` (`+92 3XX XXXX567`). The doctor queue table now shows the masked number. Full numbers appear only inside generated links.

## Rendering
`App\Services\Notifications\MessageRenderer::render(QueueEntry, NotificationType, NotificationChannel): ?string`
- loads the clinic's template (falls back to the default text when the row is missing); returns null when `is_active` is false;
- `{position}` ordinal ("3rd", or "next" when no position), `{wait}` from `WaitTimeCalculator::format` ("45–60 minutes"), `{now_serving}` token or "—", `{link}` = `route('patient.token', public_id)` (absolute).
- `preview(string $body, Clinic)` renders against a sample token for the admin page.

`QueueMessageFactory` is deleted (replaced by the renderer).

## Triggers
Events in `App\Events\Queue\`: `PatientJoined`, `PatientCalled`, `PatientSkipped`, `PatientRecalled`, `PatientCancelled` (carry the `QueueEntry`), `QueueMoved` (carries `doctorId`, `date`). All implement `ShouldDispatchAfterCommit` and are dispatched from inside `QueueService::mutate()`'s transaction, so they fire only after commit.
- join / walk-in → `PatientJoined`; call / callNext → `PatientCalled`; skip → `PatientSkipped`; recall → `PatientRecalled`; cancel → `PatientCancelled` (not from `closeDay`).
- every `mutate()` → `QueueMoved` once.
- `flagApproaching` is removed from `QueueService`.

Listener `App\Listeners\SendQueueNotification` (synchronous) maps events to `NotificationType` and calls `QueueNotifier`. Each call is wrapped in try/catch + `report()`. A notification never throws into the queue action.

`App\Services\Notifications\QueueNotifier`
- `notify(QueueEntry, NotificationType)`: recall first resets `approaching_notified`. No phone → skip silently. Dedupe: skip if a log for (entry, type) exists with status other than `FAILED`. APPROACHING is not deduped by logs, only by the flag. Renders; null body → skip.
  - `SMS` → log row `QUEUED`, dispatch `SendSmsJob` (after commit).
  - `WHATSAPP` → log row `PENDING_MANUAL`.
  - Push (if `fcm_token`) → existing `OutboxMessage`/`FcmChannel` path using the SMS-template body.
- `checkApproaching(doctorId, date)`: for `WAITING` entries in the first `notify_threshold` positions of the doctor's line, atomically claim the flag (`UPDATE … WHERE approaching_notified = false`, affected = 1) then `notify(APPROACHING)`.

## SMS
`config/services.php` → `android_sms` (`url, username, password, driver (SMS_DRIVER, default log), timeout 10`).
`App\Contracts\SmsSender::send(string $phone, string $message): SmsResult` (`ok`, `response` string). Bound in `AppServiceProvider` by driver:
- `AndroidGatewaySmsSender`: `Http::withBasicAuth()->timeout()->post("{url}/message", ['phoneNumbers' => ['+92…'], 'message' => …])`. Connection errors → "Gateway phone unreachable at {host}"; HTTP errors → "Gateway returned {status}: {body}". `health(): bool` → `GET {url}/health`. Credentials are never put into messages or logs.
- `LogSmsSender`: `Log::info`, always ok, `health()` true.

`App\Jobs\SendSmsJob(int $logId)`: `ShouldQueue`, queue `notifications`, `$tries = 3`, `backoff = [30, 120, 300]`. Each attempt increments `attempts`; success → `SENT` + `sent_at` + response; failure → `FAILED` + response, then throws so the queue retries (the final failure stays `FAILED`). Already `SENT` → no-op.

`php artisan sms:test {phone}` sends synchronously and prints success / the error. `SmsGatewayHealth::status()` caches `online|offline|log` for 60 s; shared to staff pages and shown as a badge on the dashboard.

## WhatsApp
`WhatsAppLinkBuilder::build(phone, message, desktop = false)` → `https://wa.me/{digits}?text={rawurlencode}` or `whatsapp://send?phone={digits}&text=…`.

**Dashboard panel "WhatsApp to send"**: `PENDING_MANUAL` logs of the user's clinic, newest first, APPROACHING and CALLED sorted first and tinted amber/blue. Row: token, event label, masked phone, big green "Send on WhatsApp" (`<a target=_blank>` + `router.post('/notifications/{log}/mark-sent')`), "Dismiss" (`/notifications/{log}/dismiss`). A count badge shows "N WhatsApp messages to send". The dashboard already polls every 10 s.

**Doctor queue**: rows with a phone get a WhatsApp icon menu. Opening it fetches `GET /entries/{entry}/whatsapp` (JSON: type, label, url for each active WhatsApp template). Clicking a real link opens WhatsApp and POSTs `/entries/{entry}/whatsapp` `{type}`, which logs `SENT_MANUAL` with the rendered body.

**Compose form** (`/notifications`): WhatsApp manual messages log `SENT_MANUAL` and the response flashes a link to open, which the page opens.

## Admin page `/admin/notifications` (admin middleware)
- Templates grouped by type, tabs per channel: textarea, active switch, placeholder chips, live preview (rendered client-side from server-provided sample values), counter (160 GSM / 70 when non-GSM characters present, warn above), Save, Reset to default.
- `notify_threshold`, `whatsapp_desktop`, push `notification_mode` (moved from Clinic settings).
- SMS gateway: driver, URL, username (read-only; password shown as set/not set), health badge, "Send test SMS" (phone input → synchronous send, flash success/error).
- WhatsApp note: "WhatsApp messages are sent from the WhatsApp account logged in on this computer. Link the clinic's WhatsApp Business number to WhatsApp Web/Desktop on the reception PC."

Notification log + filters stay on `/notifications`. "Resend" becomes "Retry", for failed SMS and push only: resets the row to `QUEUED` and re-dispatches.

## Security
All new staff routes sit in the `auth` group and use `ScopesToClinic`. POST routes go through the web CSRF middleware (Inertia sends `X-XSRF-TOKEN`; fetch calls send it explicitly). Phones are masked in every list.

## Tests (Pest/PHPUnit, existing style)
Phone digits/rule; MessageRenderer (placeholders, ordinal, wait, inactive → null, missing → default); QueueNotifier (approaching exactly once at threshold, reset on recall, no phone skipped, SMS vs WhatsApp routing, dedupe); SendSmsJob (`Http::fake` success / failure / connection error); WhatsApp panel mark-sent/dismiss + clinic scoping; queue action succeeds with gateway down; admin page (templates update/reset, test SMS); templates created for new clinics. Twilio tests removed/rewritten.

## Docs
`.env.example`: `SMS_DRIVER`, `ANDROID_SMS_URL`, `ANDROID_SMS_USERNAME`, `ANDROID_SMS_PASSWORD` (Twilio vars removed). README: gateway phone setup (same Wi-Fi or Tailscale, charging, battery optimisation off), linking WhatsApp on the reception PC, `php artisan queue:work --queue=notifications,default`.
