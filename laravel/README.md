# QueueCinch

Clinic queue management on **Laravel 12 + Inertia React** (the official Laravel React starter kit: TypeScript, Tailwind 4, shadcn/ui).

- **Patients** pick a doctor, get a token online, and follow their place in line live on their phone.
- **Staff** run each doctor's queue: call, start, complete, skip, recall, walk-ins, priority patients, QR check-in and printable token slips.
- **Notifications** reach patients by **SMS** (sent automatically through an Android gateway phone), **WhatsApp** (click-to-send from the clinic's own number) and **browser push** (Firebase Cloud Messaging). Only the "turn approaching" alert goes to the phone (SMS or WhatsApp), so a visit normally costs one message. The confirmation and every other change show on the patient's live token page, with free browser push alongside. Admins can edit the wording, and staff can send messages by hand.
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
| Admin | `admin@queuecinch.test` | `Admin@12345` |
| Receptionist | `reception@queuecinch.test` | `Reception@123` |

New clinics can also sign up at `/register`. That creates the clinic plus its first admin account.

## Notifications

When a patient gets close to their turn, they get one message on the channel they chose. (A patient who is skipped and recalled can get it again.) Joining, being called, skipped, recalled or cancelled is shown on the token page and sent as browser push only; staff can still send any of these by hand:

- **SMS** is sent **automatically** through an Android phone running an SMS gateway app. No paid SMS provider is needed.
- **WhatsApp** is sent **from the clinic's own WhatsApp number** by the receptionist. The dashboard lists *WhatsApp to send*. Pressing **Send on WhatsApp** opens WhatsApp with the message typed in, and the receptionist presses Send. Nothing is automated on WhatsApp's side.
- **Browser push** (optional) goes alongside, through Firebase.

Every message is written to `notification_logs` first. SMS rows go `QUEUED` → `SENT` / `FAILED` (with the gateway's response and an attempt count). WhatsApp rows go `PENDING_MANUAL` → `SENT_MANUAL` / `DISMISSED`. Failed SMS and push can be retried from the Notifications page. A notification problem never blocks or undoes a queue action.

Admins edit the wording of every message, the "turn approaching" threshold and the WhatsApp link type under **Patient messages** (`/admin/notifications`). Placeholders: `{clinic}`, `{token}`, `{doctor}`, `{position}`, `{wait}`, `{now_serving}`, `{link}`. Clinics created before this feature get the default wording from:

```bash
php artisan migrate
php artisan db:seed --class=MessageTemplateSeeder   # safe to run again
```

### SMS gateway phone (Android)

1. Use a spare Android phone with a SIM that can send SMS. Install **SMS Gateway for Android** (by capcom6) from the Play Store or GitHub.
2. In the app, turn on **Local server**. Note the address it shows (e.g. `http://192.168.1.50:8080`) and the username/password.
3. The server running QueueCinch must be able to reach that address:
   - **Server in the clinic:** keep the phone on the **same Wi-Fi** as the server. Give the phone a fixed IP (a DHCP reservation in the router), so the address doesn't change.
   - **Server in the cloud:** join the phone and the server to the same **Tailscale** (or another VPN) network, and use the phone's Tailscale IP.
4. Keep the phone **plugged in and charging**. Turn off **battery optimisation** for the gateway app (*Settings → Apps → SMS Gateway → Battery → Unrestricted*), so Android doesn't put it to sleep.
5. Configure `.env`:

```dotenv
SMS_DRIVER=android            # "log" writes SMS to storage/logs/laravel.log instead of sending
ANDROID_SMS_URL=http://192.168.1.50:8080
ANDROID_SMS_USERNAME=sms
ANDROID_SMS_PASSWORD=your-password
```

6. Check it works with `php artisan sms:test 03001234567`, or with **Send test SMS** on the Patient messages page. The dashboard shows *SMS gateway: online / offline* (checked once a minute).

The request format lives only in `app/Services/Sms/AndroidGatewaySmsSender.php` (`POST {url}/message` with basic auth and `{"phoneNumbers": [...], "message": "..."}`). To use a different gateway app, change that class.

### WhatsApp on the reception PC

WhatsApp messages are sent from the WhatsApp account logged in on the computer where the receptionist clicks **Send on WhatsApp**. Link the clinic's **WhatsApp Business** number to **WhatsApp Web** (web.whatsapp.com) or **WhatsApp Desktop** on the reception PC. If WhatsApp Desktop is installed, turn on **Use WhatsApp Desktop app** under Patient messages. Links then open the app (`whatsapp://`) instead of the browser (`web.whatsapp.com`). Every send reuses one named browser tab, so WhatsApp Web is not reopened for each patient.

The doctor's queue page also has a WhatsApp button on every patient with a phone. It sends any template at any time.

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

Once these are set, patients see a **Turn on** button on their token page. Their browser's push token is then saved against their queue entry. From then on, automatic updates also go out as push. Browsers only allow push on `https://` or `localhost`.

## Background work

- **Queue worker:** `php artisan queue:work --queue=notifications,default` sends SMS (retrying up to 3 times: after 30 s, 2 min and 5 min) and push. Keep it running, e.g. under Supervisor or systemd. `composer run dev` starts it for you. `QUEUE_CONNECTION=sync` sends messages inline without a worker. That is fine with `SMS_DRIVER=log`, but with the Android gateway every SMS then waits for the phone during the staff member's click (up to a few seconds when it is unreachable) and is never retried. Use the `database` queue and a worker in production.
- **Scheduler:** `php artisan schedule:work` (or a cron entry for `schedule:run`) runs `clinic:close-day` at 23:59. That command cancels tokens still waiting or called at the end of the day.

## Deploying to Laravel Cloud

[Laravel Cloud](https://cloud.laravel.com) runs the app, its database, the scheduler and the queue worker. Its disk is wiped on every deploy, so production uses MySQL or Postgres, not SQLite.

1. Push the branch to GitHub.
2. In Laravel Cloud: **New application** → pick the `QueueCinch` repository and the branch. When asked for the app's directory, choose **`laravel`**.
3. On the environment's canvas, click **Add database** and create a **Laravel MySQL** or **Serverless Postgres** database in the same region. Cloud fills in the `DB_*` settings itself.
4. **Environment variables** (Settings → Environment variables):

   ```dotenv
   APP_NAME=QueueCinch
   APP_ENV=production
   APP_DEBUG=false
   APP_TIMEZONE=Asia/Karachi
   CACHE_STORE=database
   SESSION_DRIVER=database
   QUEUE_CONNECTION=database
   SMS_DRIVER=log
   ```

   Cloud sets `APP_URL` and `APP_KEY`. If `APP_KEY` is missing, run `php artisan key:generate --show` locally and paste the result.
   Firebase is optional: put the whole service-account JSON in `FIREBASE_CREDENTIALS`, and set the `VITE_FIREBASE_*` values *before* deploying, because they are built into the JavaScript.
5. **Build commands:**

   ```sh
   composer install --no-dev
   npm ci --audit false
   npm run build
   php artisan optimize
   ```

6. **Deploy commands:** `php artisan migrate --force`
7. On the **App cluster**: turn on **Scheduler** (runs `clinic:close-day` at 23:59) and add a background process `php artisan queue:work --queue=notifications,default`.
8. **Deploy.** Open the `*.laravel.cloud` address and go to `/register` to create the clinic and its admin account. Don't run the seeder in production: it adds demo patients and the public demo passwords.

**SMS from the cloud.** Laravel Cloud can't reach a gateway phone on the clinic Wi-Fi, and it can't join a Tailscale network. Keep `SMS_DRIVER=log` there and use WhatsApp, or switch the gateway app to its **Cloud server** mode. That mode uses a different request format (`POST https://api.sms-gate.app/3rdparty/v1/messages`), so `AndroidGatewaySmsSender` needs a small change first.

## Home page: languages and contact details

The whole app is in English and Urdu (right to left); the button in the header switches. Texts of the patient-facing pages live in `resources/js/lang/en.ts` and `ur.ts`. The staff side wraps its English texts in `tr()` from `resources/js/lib/tr.ts`, with the Urdu in `resources/js/lang/staff-ur.ts`; a text missing there shows in English. Names, clinic details and message templates stay as typed.

"About and contact" shows the team, university, supervisor and email from `config/about.php`. Set `ABOUT_TEAM`, `ABOUT_UNIVERSITY`, `ABOUT_SUPERVISOR` and `ABOUT_EMAIL` (on Vercel: project environment variables, then redeploy). Empty ones are not shown.

## Deploying to Vercel

Vercel runs the app from the `Dockerfile` with its **Container Runtime** (FrankenPHP, PHP 8.4). The files are `Dockerfile`, `Caddyfile`, `.dockerignore` and `vercel.json`. Vercel has no shell, worker or scheduler, so:

- the queue runs inline (`QUEUE_CONNECTION=sync`, set in the image). Fine with `SMS_DRIVER=log` + WhatsApp. The Android gateway is unreachable from Vercel anyway.
- **Vercel Cron** calls `GET /cron/close-day` at 18:59 UTC (23:59 in Karachi), authenticated with `CRON_SECRET`.
- migrations run with `POST /cron/migrate` (same secret) after a deploy that adds them.
- the disk isn't kept, so use a hosted database (Neon Postgres from the Vercel Marketplace works).

1. In Vercel: **Add New → Project**, import the GitHub repository and set **Root Directory** to **`laravel`**. The framework preset should show *Container*. If it doesn't, pick it.
2. **Storage → Create Database → Neon (Postgres)** and connect it to the project. Copy its pooled connection string.
3. **Environment variables** (Production):

   ```dotenv
   APP_NAME=QueueCinch
   APP_KEY=base64:...            # php artisan key:generate --show
   APP_URL=https://<project>.vercel.app
   APP_TIMEZONE=Asia/Karachi
   TRUSTED_PROXIES=*
   DB_CONNECTION=pgsql
   DB_URL=postgresql://...       # the Neon connection string (keep ?sslmode=require)
   SESSION_DRIVER=database
   CACHE_STORE=database
   SMS_DRIVER=log
   CRON_SECRET=<long random string>   # openssl rand -hex 32
   ```

4. **Deploy**, then create the tables once:

   ```bash
   curl -X POST -H "Authorization: Bearer $CRON_SECRET" https://<project>.vercel.app/cron/migrate
   ```

5. Open `/register` to create the clinic and its admin account.

Alternatively, from this folder with the CLI: `npx vercel link`, `npx vercel env add <NAME> production` for each variable, then `npx vercel --prod`.

## Tests

```bash
php artisan test
npm run types
```
