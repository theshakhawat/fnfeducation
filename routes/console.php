<?php

use App\Models\Visitor;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Delete visitors who have not been seen for VISITOR_KEEP_MONTHS, with their page views.
Schedule::command('model:prune', ['--model' => [Visitor::class]])->daily()->withoutOverlapping();
