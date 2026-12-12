@php
    // The form submits back to this page with GET, so no route or controller has to accept a POST.
    $phone = trim((string) request()->query('phone', ''));
    $message = (string) request()->query('message', '');
    $submitted = request()->has('phone');

    // 0300-123 4567 → 03001234567 → 923001234567 → +923001234567
    $digits = preg_replace('/\D/', '', $phone);
    if (str_starts_with($digits, '0')) {
        $digits = '92'.substr($digits, 1);
    }
    $number = '+'.$digits;
    $valid = preg_match('/^92\d{10}$/', $digits) === 1;

    $smsLink = $valid ? 'sms:'.$number.'?&body='.rawurlencode($message) : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>Send SMS · {{ config('app.name', 'Laravel') }}</title>

        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=bricolage-grotesque:500,600,700,800|instrument-sans:400,500,600,700" rel="stylesheet" />

        @vite('resources/css/app.css')
    </head>
    <body class="bg-background font-sans text-foreground antialiased">
        <main class="mx-auto max-w-md px-4 py-10">
            <h1 class="font-display text-2xl font-semibold">Send an SMS</h1>

            <form method="GET" action="{{ url()->current() }}" class="mt-6 space-y-4">
                <div class="space-y-1.5">
                    <label for="phone" class="text-sm font-medium">Phone number</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" autocomplete="tel" required
                        placeholder="03001234567" value="{{ $phone }}"
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-ring">
                    @if ($submitted && ! $valid)
                        <p class="text-sm text-destructive">Enter a Pakistani mobile number like 03001234567.</p>
                    @endif
                </div>

                <div class="space-y-1.5">
                    <label for="message" class="text-sm font-medium">Message</label>
                    <textarea id="message" name="message" rows="5" required
                        class="w-full rounded-md border border-input bg-background px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-ring">{{ $message }}</textarea>
                </div>

                <button type="submit"
                    class="rounded-md bg-primary px-4 py-2 text-sm font-medium text-primary-foreground hover:bg-primary/90">
                    Create SMS link
                </button>
            </form>

            @if ($smsLink)
                <div class="mt-8 rounded-lg border bg-card p-4 text-card-foreground">
                    <a href="{{ $smsLink }}" target="_blank" rel="noopener"
                        class="font-medium text-primary underline underline-offset-4">
                        Send SMS to {{ $number }}
                    </a>
                    <p class="mt-2 text-sm text-muted-foreground">
                        This will open your phone's messaging app. The SMS will be sent from your own number.
                    </p>
                </div>
            @endif
        </main>
    </body>
</html>
