<?php

namespace App\Http\Controllers;

use App\Enums\ExpiryStatus;
use App\Models\Asset;
use App\Support\Money;
use App\Support\Timeline;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Only active assets are counted and listed.
     */
    public function __invoke(): View
    {
        $count = fn (ExpiryStatus $status): int => Asset::query()->active()->withStatus($status)->count();

        $renewals = Asset::query()->active()->withStatus(ExpiryStatus::ExpiringSoon)
            ->whereNotNull('renewal_cost')
            ->get(['currency', 'renewal_cost']);

        $costs = $renewals
            ->groupBy('currency')
            ->map(fn ($assets) => Money::sum($assets->pluck('renewal_cost')))
            ->sortKeys();

        $upcoming = Asset::query()->active()
            ->where('expires_at', '>', now())
            ->where('expires_at', '<', today()->addDays(Timeline::DAYS + 1))
            ->nearestFirst()
            ->get();

        return view('dashboard', [
            'safeCount' => $count(ExpiryStatus::Safe),
            'soonCount' => $count(ExpiryStatus::ExpiringSoon),
            'expiredCount' => $count(ExpiryStatus::Expired),
            'noDateCount' => $count(ExpiryStatus::NoDate),
            'failedCount' => Asset::query()->active()->withFailedCheck()->count(),
            'costs' => $costs,
            'renewalCount' => $renewals->count(),
            'timeline' => Timeline::build($upcoming),
            'assets' => Asset::query()->active()->nearestFirst()->paginate(25),
        ]);
    }
}
