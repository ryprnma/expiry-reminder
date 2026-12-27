<?php

namespace App\Console\Commands;

use App\Models\Asset;
use App\Services\SslChecker;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('ssl:check')]
#[Description('Read the certificate expiry date of every active SSL asset')]
class CheckSsl extends Command
{
    /**
     * Unreachable hosts are an expected outcome, so they do not fail the command.
     */
    public function handle(SslChecker $checker): int
    {
        $checker->checkAll(function (Asset $asset, bool $succeeded): void {
            $succeeded
                ? $this->line("OK      {$asset->name}: {$asset->expires_at->toDateString()}")
                : $this->warn("FAILED  {$asset->name}: {$asset->last_check_error}");
        });

        $this->info('SSL check finished.');

        return self::SUCCESS;
    }
}
