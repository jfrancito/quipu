<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Refresco automático diario a las 06:45 AM (15 min después de la carga de BD de las 06:30 AM)
Schedule::command('quipu:refresh-ai-view')
    ->dailyAt('06:45')
    ->timezone('America/Lima')
    ->withoutOverlapping();
