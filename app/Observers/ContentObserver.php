<?php

declare(strict_types=1);

namespace App\Observers;

use App\Models\Setting;
use Illuminate\Database\Eloquent\Model;

/**
 * Any change to content shown on the public page bumps `content_version`,
 * which invalidates the public snapshot cache and its ETag.
 *
 * Bulk query deletes and FK cascades don't fire model events, so services that
 * use them also call Setting::bumpContentVersion() explicitly.
 */
class ContentObserver
{
    public function saved(Model $model): void
    {
        $this->bump($model);
    }

    public function deleted(Model $model): void
    {
        $this->bump($model);
    }

    private function bump(Model $model): void
    {
        if ($model instanceof Setting && $model->key === Setting::CONTENT_VERSION) {
            return;
        }

        Setting::bumpContentVersion();
    }
}
