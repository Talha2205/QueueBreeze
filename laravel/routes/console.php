<?php

use Illuminate\Support\Facades\Schedule;

// Clear out tokens nobody came back for, so tomorrow starts with an empty line.
Schedule::command('clinic:close-day')->dailyAt('23:59');
