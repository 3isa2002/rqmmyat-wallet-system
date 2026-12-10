<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\InvalidTransferAmountException;
use App\Services\Fee\ConfigurableFeeCalculator;
use Tests\TestCase;

final class FeeCalculatorTest extends TestCase
{
    private ConfigurableFeeCalculator $calculator;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('wallet.fees.percentage', '1.50');
        config()->set('wallet.fees.min_fee', '2.00');
        config()->set('wallet.fees.max_fee', '50.00');

        $this->calculator = new ConfigurableFeeCalculator;
    }

    public function test_it_calculates_percentage_fee_accurately(): void
    {
        $result = $this->calculator->calculate('200.00', 'EGP');

        $this->assertSame('200.00', $result->amount);
        $this->assertSame('3.00', $result->feeAmount);
        $this->assertSame('203.00', $result->totalDeducted);
        $this->assertSame('EGP', $result->currency);
    }

    public function test_it_enforces_minimum_fee_floor(): void
    {
        // 50.00 * 1.5% = 0.75 -> clamped to min_fee 2.00
        $result = $this->calculator->calculate('50.00', 'EGP');

        $this->assertSame('2.00', $result->feeAmount);
        $this->assertSame('52.00', $result->totalDeducted);
    }

    public function test_it_enforces_maximum_fee_cap(): void
    {
        // 10000.00 * 1.5% = 150.00 -> clamped to max_fee 50.00
        $result = $this->calculator->calculate('10000.00', 'EGP');

        $this->assertSame('50.00', $result->feeAmount);
        $this->assertSame('10050.00', $result->totalDeducted);
    }

    public function test_it_rounds_half_up_to_two_decimals_without_float_drift(): void
    {
        // 255.67 * 1.5% = 3.83505 -> 3.84
        $result = $this->calculator->calculate('255.67', 'EGP');

        $this->assertSame('3.84', $result->feeAmount);
        $this->assertSame('259.51', $result->totalDeducted);
    }

    public function test_it_rejects_zero_or_negative_amounts(): void
    {
        $this->expectException(InvalidTransferAmountException::class);

        $this->calculator->calculate('0.00', 'EGP');
    }
}
