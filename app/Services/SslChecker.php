<?php

namespace App\Services;

use App\Enums\AssetType;
use App\Exceptions\SslCheckException;
use App\Models\Asset;
use Illuminate\Support\Facades\Log;
use Throwable;

class SslChecker
{
    public function __construct(private readonly CertificateReader $reader) {}

    /**
     * Check one asset and store the outcome. A failed check keeps the old date.
     */
    public function check(Asset $asset): bool
    {
        try {
            $asset->expires_at = $this->reader->expiryDate((string) $asset->hostname, $asset->port ?? 443);
            $asset->last_check_error = null;
        } catch (SslCheckException $e) {
            $asset->last_check_error = $e->getMessage();
        } catch (Throwable $e) {
            // One unexpected failure must not stop the remaining hosts.
            Log::error('Unexpected SSL check error.', ['asset_id' => $asset->id, 'exception' => $e]);
            $asset->last_check_error = 'Unexpected error. See the application log.';
        }

        $asset->last_checked_at = now();
        $asset->save();

        return $asset->last_check_error === null;
    }

    /**
     * Check every active SSL asset.
     *
     * @param  (callable(Asset, bool): void)|null  $onResult
     */
    public function checkAll(?callable $onResult = null): void
    {
        Asset::query()->active()->where('type', AssetType::Ssl)->orderBy('id')->get()
            ->each(function (Asset $asset) use ($onResult): void {
                $succeeded = $this->check($asset);

                if ($onResult !== null) {
                    $onResult($asset, $succeeded);
                }
            });
    }
}
