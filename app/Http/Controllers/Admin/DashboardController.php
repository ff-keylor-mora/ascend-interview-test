<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ListItem;
use App\Models\Product;
use App\Services\PantrySettings;
use App\Services\Schedule\PantryStatus;
use App\Support\PantryList;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(PantryStatus $status, PantrySettings $settings): Response
    {
        $now = $status->now();

        return Inertia::render('Dashboard', [
            'status' => ['isOpen' => $now->isOpen(), 'headline' => $now->headline(), 'detail' => $now->detail()],
            'counts' => [
                'need' => ListItem::query()->onList(PantryList::Need)->active()->count(),
                'dontNeed' => ListItem::query()->onList(PantryList::DontNeed)->active()->count(),
                'products' => Product::query()->count(),
            ],
            'announcement' => $settings->activeAnnouncement(),
        ]);
    }
}
