<?php

namespace App\Support;

use App\Models\Asset;

/**
 * Places upcoming expiries on a horizontal axis, in rows that do not overlap.
 */
class Timeline
{
    public const DAYS = 90;

    private const MAX_ROWS = 5;

    /** Width reserved for one label, as a percentage of the axis. */
    private const LABEL_WIDTH = 25;

    /**
     * @param  iterable<Asset>  $assets  Nearest expiry first.
     * @return array{items: list<array{asset: Asset, position: float, row: int, flip: bool}>, rows: int, hidden: int}
     */
    public static function build(iterable $assets): array
    {
        $items = [];
        $rows = [];
        $hidden = 0;

        foreach ($assets as $asset) {
            $position = round($asset->daysLeft() / self::DAYS * 100, 2);
            // Near the right edge, the label sits to the left of its marker.
            $flip = $position > 100 - self::LABEL_WIDTH;
            $start = $flip ? $position - self::LABEL_WIDTH : $position;
            $row = self::freeRow($rows, $start);

            if ($row === null) {
                $hidden++;

                continue;
            }

            $rows[$row][] = $start;
            $items[] = ['asset' => $asset, 'position' => $position, 'row' => $row, 'flip' => $flip];
        }

        return ['items' => $items, 'rows' => count($rows), 'hidden' => $hidden];
    }

    /**
     * @param  array<int, list<float>>  $rows
     */
    private static function freeRow(array $rows, float $start): ?int
    {
        for ($row = 0; $row < self::MAX_ROWS; $row++) {
            foreach ($rows[$row] ?? [] as $taken) {
                if (abs($taken - $start) < self::LABEL_WIDTH + 1) {
                    continue 2;
                }
            }

            return $row;
        }

        return null;
    }
}
