<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('enlearn:send-reminders')->everyMinute();
