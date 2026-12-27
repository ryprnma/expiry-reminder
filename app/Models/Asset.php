<?php

namespace App\Models;

use App\Enums\AssetType;
use App\Enums\ExpiryStatus;
use App\Enums\RenewalCycle;
use Database\Factories\AssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name', 'type', 'hostname', 'port', 'vendor', 'expires_at', 'renewal_cost', 'currency',
    'renewal_cycle', 'notes', 'is_active', 'last_checked_at', 'last_check_error',
])]
class Asset extends Model
{
    /** @use HasFactory<AssetFactory> */
    use HasFactory;

    /** Assets with this many days left, or fewer, are "expiring soon". */
    public const SOON_DAYS = 30;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssetType::class,
            'port' => 'integer',
            'expires_at' => 'datetime',
            'renewal_cost' => 'decimal:2',
            'renewal_cycle' => RenewalCycle::class,
            'is_active' => 'boolean',
            'last_checked_at' => 'datetime',
        ];
    }

    /**
     * @return HasMany<SentReminder, $this>
     */
    public function sentReminders(): HasMany
    {
        return $this->hasMany(SentReminder::class);
    }

    public function isSsl(): bool
    {
        return $this->type === AssetType::Ssl;
    }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->lessThanOrEqualTo(now());
    }

    public function checkFailed(): bool
    {
        return $this->isSsl() && $this->last_check_error !== null;
    }

    /**
     * Calendar days until expiry; negative once the date has passed.
     */
    public function daysLeft(): ?int
    {
        if ($this->expires_at === null) {
            return null;
        }

        return (int) round(today()->diffInDays($this->expires_at->startOfDay()));
    }

    public function status(): ExpiryStatus
    {
        return match (true) {
            $this->expires_at === null => ExpiryStatus::NoDate,
            $this->isExpired() => ExpiryStatus::Expired,
            $this->daysLeft() <= self::SOON_DAYS => ExpiryStatus::ExpiringSoon,
            default => ExpiryStatus::Safe,
        };
    }

    /**
     * Human-readable distance to expiry, e.g. "expires in 7 days".
     */
    public function expiryText(): string
    {
        $days = $this->daysLeft();

        if ($days === null) {
            return 'has no expiry date yet';
        }

        if ($this->isExpired()) {
            return match ($days) {
                0 => 'expired today',
                -1 => 'expired yesterday',
                default => 'expired '.abs($days).' days ago',
            };
        }

        return match ($days) {
            0 => 'expires today',
            1 => 'expires tomorrow',
            default => "expires in {$days} days",
        };
    }

    /**
     * Time left as a share of 90 days, for the bars in asset lists.
     */
    public function timeLeftPercent(): int
    {
        if ($this->isExpired()) {
            return 100;
        }

        return max(3, min(100, (int) round(($this->daysLeft() ?? 0) / 90 * 100)));
    }

    /**
     * SQL counterpart of status().
     *
     * @param  Builder<Asset>  $query
     */
    public function scopeWithStatus(Builder $query, ExpiryStatus $status): void
    {
        $now = now();
        $safeFrom = today()->addDays(self::SOON_DAYS + 1);

        match ($status) {
            ExpiryStatus::NoDate => $query->whereNull('expires_at'),
            ExpiryStatus::Expired => $query->where('expires_at', '<=', $now),
            ExpiryStatus::ExpiringSoon => $query->where('expires_at', '>', $now)->where('expires_at', '<', $safeFrom),
            ExpiryStatus::Safe => $query->where('expires_at', '>=', $safeFrom),
        };
    }

    /**
     * @param  Builder<Asset>  $query
     */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /**
     * @param  Builder<Asset>  $query
     */
    public function scopeWithFailedCheck(Builder $query): void
    {
        $query->where('type', AssetType::Ssl)->whereNotNull('last_check_error');
    }

    /**
     * @param  Builder<Asset>  $query
     */
    public function scopeNearestFirst(Builder $query): void
    {
        $query->orderByRaw('expires_at is null')->orderBy('expires_at')->orderBy('name')->orderBy('id');
    }

    /**
     * @param  Builder<Asset>  $query
     */
    public function scopeSearch(Builder $query, string $term): void
    {
        $like = '%'.addcslashes($term, '%_\\').'%';

        $query->where(function (Builder $query) use ($like) {
            foreach (['name', 'hostname', 'vendor', 'notes'] as $column) {
                $query->orWhereRaw("{$column} like ? escape '\\'", [$like]);
            }
        });
    }
}
