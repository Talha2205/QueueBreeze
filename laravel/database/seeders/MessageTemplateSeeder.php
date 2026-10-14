<?php

namespace Database\Seeders;

use App\Models\Clinic;
use App\Models\MessageTemplate;
use Illuminate\Database\Seeder;

/** Gives every clinic the default patient messages it is missing. Safe to run again. */
class MessageTemplateSeeder extends Seeder
{
    public function run(): void
    {
        Clinic::query()->each(fn (Clinic $clinic) => MessageTemplate::createDefaultsFor($clinic));
    }
}
