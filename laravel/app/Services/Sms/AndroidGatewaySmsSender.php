<?php

namespace App\Services\Sms;

use App\Contracts\SmsSender;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Sends SMS through an Android phone running "SMS Gateway for Android" (capcom6) in local-server mode.
 * The request format lives only in this class, so another gateway app needs changes here and nowhere else.
 */
final class AndroidGatewaySmsSender implements SmsSender
{
    public function __construct(
        private readonly ?string $url,
        private readonly ?string $username,
        private readonly ?string $password,
        private readonly int $timeout = 10,
    ) {}

    public static function fromConfig(): self
    {
        return new self(
            config('services.android_sms.url'),
            config('services.android_sms.username'),
            config('services.android_sms.password'),
            (int) config('services.android_sms.timeout', 10),
        );
    }

    public function send(string $phone, string $message): SmsResult
    {
        if (blank($this->url)) {
            return new SmsResult(false, 'ANDROID_SMS_URL is not set in .env');
        }

        try {
            $response = $this->request()->post($this->endpoint('message'), [
                'phoneNumbers' => [$phone],
                'message' => $message,
            ]);
        } catch (ConnectionException) {
            return new SmsResult(false, $this->unreachable());
        }

        if (in_array($response->status(), [401, 403], true)) {
            return new SmsResult(false, "Gateway rejected the username or password ({$response->status()})");
        }

        if ($response->failed()) {
            return new SmsResult(false, sprintf('Gateway returned %d: %s', $response->status(), Str::limit(trim($response->body()), 300)));
        }

        return new SmsResult(true, (string) ($response->json('id') ?? Str::limit($response->body(), 300)));
    }

    public function health(): bool
    {
        if (blank($this->url)) {
            return false;
        }

        try {
            return $this->request()->timeout(min($this->timeout, 3))->get($this->endpoint('health'))->successful();
        } catch (ConnectionException) {
            return false;
        }
    }

    /** Staff-readable reason, e.g. "Gateway phone unreachable at 192.168.1.50". Never includes the credentials. */
    public function unreachable(): string
    {
        return 'Gateway phone unreachable at '.(parse_url((string) $this->url, PHP_URL_HOST) ?: $this->url);
    }

    private function request(): PendingRequest
    {
        return Http::withBasicAuth((string) $this->username, (string) $this->password)
            ->acceptJson()
            // A phone that is off the network should fail fast, not hold up the request for the full timeout.
            ->connectTimeout(min($this->timeout, 3))
            ->timeout($this->timeout);
    }

    private function endpoint(string $path): string
    {
        return rtrim((string) $this->url, '/').'/'.$path;
    }
}
