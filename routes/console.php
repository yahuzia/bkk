<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tracer:kirim-pengingat')->weeklyOn(1, '08:00')->withoutOverlapping();
Schedule::command('backup:database')->dailyAt('02:00')->withoutOverlapping();
