<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\SslChecker;
use Illuminate\Http\RedirectResponse;

class SslCheckController extends Controller
{
    public function __invoke(Asset $asset, SslChecker $checker): RedirectResponse
    {
        abort_unless($asset->isSsl(), 404);

        $redirect = redirect()->back(fallback: route('assets.index'));

        return $checker->check($asset)
            ? $redirect->with('success', "\"{$asset->name}\" {$asset->expiryText()}.")
            : $redirect->with('error', "Check failed for \"{$asset->name}\". {$asset->last_check_error}");
    }
}
