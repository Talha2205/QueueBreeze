<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

/**
 * Scheduled work for hosts without a long-running scheduler (Vercel Cron calls these URLs).
 * Vercel sends "Authorization: Bearer <CRON_SECRET>"; without CRON_SECRET set the endpoint stays closed.
 */
class CronController extends Controller
{
    public function closeDay(Request $request): JsonResponse
    {
        return $this->run($request, 'clinic:close-day');
    }

    /** Hosts with no shell (Vercel): run after a deploy with `curl -X POST -H "Authorization: Bearer $CRON_SECRET" .../cron/migrate`. */
    public function migrate(Request $request): JsonResponse
    {
        return $this->run($request, 'migrate', ['--force' => true]);
    }

    private function run(Request $request, string $command, array $parameters = []): JsonResponse
    {
        $secret = (string) config('services.cron.secret');

        abort_if($secret === '' || ! hash_equals('Bearer '.$secret, (string) $request->header('Authorization')), 401);

        $exitCode = Artisan::call($command, $parameters);

        return response()->json(['exit_code' => $exitCode, 'output' => trim(Artisan::output())], $exitCode === 0 ? 200 : 500);
    }
}
