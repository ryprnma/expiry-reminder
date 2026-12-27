<?php

namespace App\Http\Controllers;

use App\Enums\AssetType;
use App\Enums\ExpiryStatus;
use App\Http\Requests\AssetRequest;
use App\Models\Asset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AssetController extends Controller
{
    /** Filter value for assets whose last SSL check failed. */
    public const CHECK_FAILED = 'check_failed';

    public function index(Request $request): View
    {
        // Unknown or malformed filter values are ignored.
        $filter = fn (string $key): string => is_string($request->query($key)) ? $request->query($key) : '';

        $search = mb_substr(trim($filter('q')), 0, 255);
        $type = AssetType::tryFrom($filter('type'));
        $status = ExpiryStatus::tryFrom($filter('status'));
        $checkFailed = $filter('status') === self::CHECK_FAILED;
        $active = in_array($filter('active'), ['1', '0'], true) ? $filter('active') : null;

        $assets = Asset::query()
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($status, fn ($query) => $query->withStatus($status))
            ->when($checkFailed, fn ($query) => $query->withFailedCheck())
            ->when($active !== null, fn ($query) => $query->where('is_active', $active === '1'))
            ->nearestFirst()
            ->paginate(25)
            ->withQueryString();

        return view('assets.index', [
            'assets' => $assets,
            'search' => $search,
            'type' => $type?->value,
            'status' => $checkFailed ? self::CHECK_FAILED : $status?->value,
            'active' => $active,
        ]);
    }

    public function create(): View
    {
        return view('assets.form', ['asset' => new Asset(['type' => AssetType::Ssl, 'is_active' => true])]);
    }

    public function store(AssetRequest $request): RedirectResponse
    {
        $asset = Asset::create($request->assetData());

        return redirect()->route('assets.index')->with('success', $this->savedMessage($asset));
    }

    public function edit(Asset $asset): View
    {
        return view('assets.form', ['asset' => $asset]);
    }

    public function update(AssetRequest $request, Asset $asset): RedirectResponse
    {
        $asset->fill($request->assetData());

        if ($asset->isDirty('type') || ($asset->isSsl() && $asset->isDirty(['hostname', 'port']))) {
            // The previous check result belongs to a different certificate.
            $asset->fill(['last_checked_at' => null, 'last_check_error' => null]);

            if ($asset->isSsl()) {
                $asset->expires_at = null;
            }
        }

        $asset->save();

        return redirect()->route('assets.index')->with('success', $this->savedMessage($asset));
    }

    public function destroy(Asset $asset): RedirectResponse
    {
        $asset->delete();

        return redirect()->route('assets.index')->with('success', "\"{$asset->name}\" deleted.");
    }

    private function savedMessage(Asset $asset): string
    {
        $message = "\"{$asset->name}\" saved.";

        return $asset->isSsl() && $asset->expires_at === null
            ? $message.' Use "Check now" to read its expiry date.'
            : $message;
    }
}
