<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Inspiring;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $request->user(),
                'clinic' => $request->user()?->clinic?->only(['id', 'name', 'slug', 'country']),
            ],
            'firebase' => fn () => $this->firebaseWebConfig(),
            'messaging' => fn () => $this->messagingStatus($request),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
    }

    /**
     * Whether SMS/WhatsApp can actually reach patients, so staff aren't left wondering why nothing arrives.
     *
     * @return array{mode: string, twilio: bool, sms_from: bool, whatsapp_from: bool}|null
     */
    private function messagingStatus(Request $request): ?array
    {
        $clinic = $request->user()?->clinic;
        if ($clinic === null) {
            return null;
        }

        return [
            'mode' => $clinic->notification_mode->value,
            'twilio' => filled(config('services.twilio.sid')) && filled(config('services.twilio.token')),
            'sms_from' => filled(config('services.twilio.sms_from')),
            'whatsapp_from' => filled(config('services.twilio.whatsapp_from')),
        ];
    }

    /** @return array<string, string>|null the Firebase web config, or null until every required key is set */
    private function firebaseWebConfig(): ?array
    {
        $config = array_filter((array) config('services.firebase_web'));

        foreach (['apiKey', 'projectId', 'messagingSenderId', 'appId', 'vapidKey'] as $required) {
            if (empty($config[$required])) {
                return null;
            }
        }

        return $config;
    }
}
