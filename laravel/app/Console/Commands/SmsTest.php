<?php

namespace App\Console\Commands;

use App\Contracts\SmsSender;
use App\Support\Phone;
use Illuminate\Console\Command;

class SmsTest extends Command
{
    protected $signature = 'sms:test {phone : Mobile number, e.g. 03001234567 or +923001234567} {--country=PK : Country for numbers without +country code}';

    protected $description = 'Send a test SMS through the configured gateway (SMS_DRIVER)';

    public function handle(SmsSender $sender): int
    {
        $phone = Phone::normalize((string) $this->argument('phone'), (string) $this->option('country'));
        if ($phone === null) {
            $this->error('That is not a valid mobile number.');

            return self::FAILURE;
        }

        $result = $sender->send($phone, SmsSender::TEST_MESSAGE);

        if (! $result->ok) {
            $this->error('Test SMS failed: '.$result->response);

            return self::FAILURE;
        }

        $this->info(sprintf('Test SMS sent to %s (gateway id %s).', $phone, $result->response));

        return self::SUCCESS;
    }
}
