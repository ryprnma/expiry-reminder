<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_it_formats_amounts(): void
    {
        $this->assertSame('USD 1,250.50', Money::format('USD', '1250.50'));
        $this->assertSame('IDR 185,000', Money::format('IDR', '185000.00'));
    }

    public function test_it_adds_amounts_without_rounding_drift(): void
    {
        $this->assertSame('0.30', Money::sum(['0.10', '0.20']));
        $this->assertSame('0.00', Money::sum([]));
    }
}
