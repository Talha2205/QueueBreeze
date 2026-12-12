<?php

namespace App\Console\Commands;

use App\Services\Queue\QueueDateProvider;
use App\Services\Queue\QueueService;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;

class CloseDay extends Command
{
    protected $signature = 'clinic:close-day {--date= : Day to close as Y-m-d (defaults to today)}';

    protected $description = 'Cancel tokens still waiting or called at the end of a clinic day';

    public function handle(QueueService $queue, QueueDateProvider $dates): int
    {
        $option = $this->option('date');
        $date = $option === null ? $dates->today() : $this->parse((string) $option);

        if ($date === null) {
            $this->error('Use --date=YYYY-MM-DD.');

            return self::FAILURE;
        }

        $closed = $queue->closeDay($date);
        $this->info(sprintf('Closed %d leftover token(s) for %s.', $closed, $date->toDateString()));

        return self::SUCCESS;
    }

    private function parse(string $value): ?CarbonImmutable
    {
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) !== 1) {
            return null;
        }

        return CarbonImmutable::createFromFormat('!Y-m-d', $value, config('app.timezone')) ?: null;
    }
}
