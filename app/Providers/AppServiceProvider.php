<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\ListItem;
use App\Models\OverrideShift;
use App\Models\Product;
use App\Models\ScheduleOverride;
use App\Models\Setting;
use App\Models\WeeklyShift;
use App\Observers\ContentObserver;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        if (config('pantry.ignore_vite_hot')) {
            Vite::useHotFile(storage_path('framework/vite.hot.disabled'));
        }

        // Every model that affects the public page. Add new ones here (see .claude/rules/backend.md).
        foreach ([Product::class, ListItem::class, WeeklyShift::class, ScheduleOverride::class, OverrideShift::class, Setting::class] as $model) {
            $model::observe(ContentObserver::class);
        }
    }
}
