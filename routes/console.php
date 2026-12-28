<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('renewals:check')->dailyAt('08:00')->withoutOverlapping();
