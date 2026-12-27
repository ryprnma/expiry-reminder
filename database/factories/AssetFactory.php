<?php

namespace Database\Factories;

use App\Enums\AssetType;
use App\Models\Asset;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Asset>
 */
class AssetFactory extends Factory
{
    /**
     * A domain that is far from expiring.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'type' => AssetType::Domain,
            'expires_at' => today()->addYear()->endOfDay(),
            'is_active' => true,
        ];
    }

    public function ssl(string $hostname = 'www.example.com', int $port = 443): static
    {
        return $this->state(['type' => AssetType::Ssl, 'hostname' => $hostname, 'port' => $port]);
    }

    public function expiringIn(int $days): static
    {
        return $this->state(fn () => ['expires_at' => today()->addDays($days)->endOfDay()]);
    }
}
