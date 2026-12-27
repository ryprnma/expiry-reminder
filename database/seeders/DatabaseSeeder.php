<?php

namespace Database\Seeders;

use App\Enums\AssetType;
use App\Enums\RenewalCycle;
use App\Models\Asset;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Add fictional sample assets. Existing data is never touched.
     */
    public function run(): void
    {
        if (Asset::query()->exists()) {
            $this->command?->warn('Assets already exist. Sample data was not added.');

            return;
        }

        $day = fn (int $days) => today()->addDays($days)->endOfDay();

        $assets = [
            [
                'name' => 'Main website certificate', 'type' => AssetType::Ssl, 'hostname' => 'www.example.com', 'port' => 443,
                'vendor' => 'Sample CA', 'expires_at' => $day(64), 'last_checked_at' => now(),
            ],
            [
                'name' => 'Client portal certificate', 'type' => AssetType::Ssl, 'hostname' => 'portal.example.net', 'port' => 8443,
                'vendor' => 'Sample CA', 'expires_at' => $day(12), 'renewal_cost' => '49.00', 'currency' => 'USD',
                'renewal_cycle' => RenewalCycle::Yearly, 'last_checked_at' => now(),
                'last_check_error' => 'Connection failed: sample error, this host does not exist.',
            ],
            [
                'name' => 'example.com', 'type' => AssetType::Domain, 'hostname' => 'example.com', 'vendor' => 'Sample Registrar',
                'expires_at' => $day(6), 'renewal_cost' => '185000.00', 'currency' => 'IDR', 'renewal_cycle' => RenewalCycle::Yearly,
            ],
            [
                'name' => 'example.org', 'type' => AssetType::Domain, 'hostname' => 'example.org', 'vendor' => 'Sample Registrar',
                'expires_at' => $day(210), 'renewal_cost' => '14.50', 'currency' => 'USD', 'renewal_cycle' => RenewalCycle::Yearly,
            ],
            [
                'name' => 'Design tool, 5 seats', 'type' => AssetType::Subscription, 'vendor' => 'Sample Software Co',
                'expires_at' => $day(1), 'renewal_cost' => '75.00', 'currency' => 'USD', 'renewal_cycle' => RenewalCycle::Monthly,
                'notes' => 'Ask the design team how many seats they still use.',
            ],
            [
                'name' => 'Office antivirus licence', 'type' => AssetType::Subscription, 'vendor' => 'Sample Security Ltd',
                'expires_at' => $day(-4), 'renewal_cost' => '1200000.00', 'currency' => 'IDR', 'renewal_cycle' => RenewalCycle::Yearly,
            ],
            [
                'name' => 'Old campaign domain', 'type' => AssetType::Domain, 'hostname' => 'campaign.example', 'vendor' => 'Sample Registrar',
                'expires_at' => $day(-90), 'is_active' => false, 'notes' => 'Not renewed on purpose.',
            ],
        ];

        foreach ($assets as $asset) {
            Asset::create($asset);
        }
    }
}
