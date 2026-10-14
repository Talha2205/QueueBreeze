# QueueBreeze

Clinic queue management on **Laravel 12 + Inertia React** (the official Laravel React starter kit: TypeScript, Tailwind 4, shadcn/ui).

- **Patients** pick a doctor, get a token online, and follow their place in line live on their phone.
- **Staff** run each doctor's queue: call, start, complete, skip, recall, walk-ins, priority patients, QR check-in and printable token slips.
- **Notifications** reach patients by **SMS** and **WhatsApp** (Twilio) and **browser push** (Firebase Cloud Messaging). They are sent automatically when a patient joins, is close to their turn, or is called, and staff can send messages by hand from the Notifications page.
- **Admins** manage doctors, staff, clinic queue rules, notification mode and daily reports.

## Requirements

- PHP 8.2+ with `pdo_sqlite` (or `pdo_mysql`)
- Composer 2
- Node 20+ (the starter kit's Vite 6 needs it)

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
npm install
npm run build
```

Run everything (web server, queue worker, logs and Vite) with:

```bash
composer run dev
```

Then open http://localhost:8000.

### Demo logins (from the seeder)

| Role | Email | Password |
|---|---|---|
| Admin | `admin@queuebreeze.test` | `Admin@12345` |
| Receptionist | `reception@queuebreeze.test` | `Reception@123` |

New clinics can also sign up at `/register`. That creates the clinic plus its first admin account.

## Notifications

Every message is written to `notification_logs` first (status `QUEUED`). A queued job then delivers it and marks it `SENT` or `FAILED` along with the provider's response. Failed messages can be resent from the Notifications page.

Each clinic chooses a **delivery mode** under *Clinic settings*:

- **Log** (default): messages are recorded and written to `storage/logs/laravel.log` but not sent. This is safe for development.
- **Live**: SMS and WhatsApp go through Twilio, and push goes through Firebase.

### Twilio (SMS + WhatsApp)

```dotenv
TWILIO_SID=ACxxxxxxxx
TWILIO_TOKEN=your-auth-token
TWILIO_SMS_FROM=+15005550006
TWILIO_WHATSAPP_FROM=+14155238886   # the "whatsapp:" prefix is added automatically
```

### Firebase (browser push)

1. Create a Firebase project and add a **Web app**.
2. Under *Project settings → Cloud Messaging*, generate a **Web Push certificate** (the VAPID key).
3. Download a **service account** JSON key (*Project settings → Service accounts*) to `storage/app/firebase.json`.

```dotenv
FIREBASE_CREDENTIALS=storage/app/firebase.json

VITE_FIREBASE_API_KEY=
VITE_FIREBASE_AUTH_DOMAIN=
VITE_FIREBASE_PROJECT_ID=
VITE_FIREBASE_MESSAGING_SENDER_ID=
VITE_FIREBASE_APP_ID=
VITE_FIREBASE_VAPID_KEY=
```

Once these are set, patients see a **Turn on** button on their token page. Their browser's push token is then saved against their queue entry. From then on, automatic updates also go out as push, and staff can choose **Push** when messaging that patient. Browsers only allow push on `https://` or `localhost`.

## Background work

- **Queue worker:** `php artisan queue:work` delivers notifications. `composer run dev` starts it for you. Set `QUEUE_CONNECTION=sync` to send messages inline instead.
- **Scheduler:** `php artisan schedule:work` (or a cron entry for `schedule:run`) runs `clinic:close-day` at 23:59. That command cancels tokens still waiting or called at the end of the day.

## Tests

```bash
php artisan test
npm run types
```
