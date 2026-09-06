<?php

namespace App\Providers;

use App\Domain\Audit\Services\AuditLogger;
use App\Domain\Reports\Events\ReportExported;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Event::listen(ReportExported::class, function (ReportExported $event): void {
            app(AuditLogger::class)->record(User::find($event->actorId), 'report.exported', null, [
                'format' => $event->format, 'filters' => $event->filters, 'row_count' => $event->rowCount,
            ]);
        });
    }
}
