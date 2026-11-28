<?php

use App\Console\Commands\ProcessArrivalAlerts;
use App\Console\Commands\SyncStcpLines;
use App\Console\Commands\SyncUnirLines;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Runs every day at 03h dawn
Schedule::command(SyncStcpLines::class)
    ->weekends()
    ->at('03:00')
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::error('Sync STCP falhou (sábado/domingo 03:00).');
    })
    ->onSuccess(function () {
        Log::info('Sync STCP concluído com sucesso.');
    });

// Polls active arrival alerts every minute and pushes via FCM when the bus is close
Schedule::command(ProcessArrivalAlerts::class)
    ->everyMinute()
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::error('Processamento de alertas de chegada falhou.');
    });

// UNIR: linhas e paragens mudam pouco; uma vez por semana chega (domingo 04:00, depois da STCP)
Schedule::command(SyncUnirLines::class)
    ->sundays()
    ->at('04:00')
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::error('Sync UNIR falhou (domingo 04:00).');
    })
    ->onSuccess(function () {
        Log::info('Sync UNIR concluído com sucesso.');
    });

// Limpeza de dados (política de privacidade): tokens de notificações sem uso há 6 meses
// e eventos de uso com mais de 12 meses. Ver DeviceToken/AppEvent::prunable().
Schedule::command('model:prune', ['--model' => [\App\Models\DeviceToken::class, \App\Models\AppEvent::class]])
    ->daily()
    ->at('04:30')
    ->timezone('Europe/Lisbon')
    ->withoutOverlapping()
    ->onFailure(function () {
        Log::error('Limpeza de dados antigos (model:prune) falhou.');
    });
