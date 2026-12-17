<?php

use App\Services\Lifecycle;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('events:close-registrations', function () {
    $count = 0;
    foreach (dbt('events')->where('status', 'open')->where('closes', '<=', now())->pluck('id') as $id) {
        $count += app(Lifecycle::class)->transition($id, 'closed', 'Система', true);
    }
    $this->info('Закрыто мероприятий — '.$count);
});
Schedule::command('events:close-registrations')->everyMinute()->withoutOverlapping(5);
