<?php

namespace Tests\Unit;

use App\Models\Asset;
use App\Support\Timeline;
use Tests\TestCase;

class TimelineTest extends TestCase
{
    public function test_close_dates_use_separate_rows_and_labels_stay_inside_the_axis(): void
    {
        $timeline = Timeline::build($this->assets([0, 1, 40, 90]));

        $this->assertSame([0, 1, 0, 0], array_column($timeline['items'], 'row'));
        $this->assertSame([false, false, false, true], array_column($timeline['items'], 'flip'));
        $this->assertSame(100.0, $timeline['items'][3]['position']);
        $this->assertSame(2, $timeline['rows']);
    }

    public function test_labels_that_do_not_fit_are_counted(): void
    {
        $timeline = Timeline::build($this->assets(array_fill(0, 8, 10)));

        $this->assertCount(5, $timeline['items']);
        $this->assertSame(3, $timeline['hidden']);
    }

    /**
     * @param  list<int>  $days
     * @return list<Asset>
     */
    private function assets(array $days): array
    {
        return array_map(fn (int $day) => Asset::factory()->expiringIn($day)->make(), $days);
    }
}
