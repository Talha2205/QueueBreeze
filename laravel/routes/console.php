<?php

use Illuminate\Support\Facades\Schedule;

// Clear out tokens nobody came back for, so tomorrow starts with an empty line.
// onOneServer: with several app replicas (e.g. on Laravel Cloud) only one of them runs it.
Schedule::command('clinic:close-day')->dailyAt('23:59')->onOneServer();
