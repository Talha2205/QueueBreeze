<?php

namespace App\Http\Middleware;

use App\Support\SmsAvailability;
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
        $user = $request->user();
        [$message, $author] = str(Inspiring::quotes()->random())->explode('-');

        return array_merge(parent::share($request), [
            ...parent::share($request),
            'name' => config('app.name'),
            'quote' => ['message' => trim($message), 'author' => trim($author)],
            'auth' => [
                'user' => $user ? [...$user->toArray(), 'avatar' => $user->avatarUrl()] : null,
                'clinic' => $user?->clinic?->only(['id', 'name', 'slug', 'country', 'whatsapp_desktop']),
            ],
            'firebase' => fn () => $this->firebaseWebConfig(),
            'smsAvailable' => SmsAvailability::enabled(),
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
            ],
        ]);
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
