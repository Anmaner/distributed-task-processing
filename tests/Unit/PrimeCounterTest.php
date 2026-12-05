<?php

namespace App\Tests\Unit;

use App\Service\PrimeCounter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PrimeCounterTest extends TestCase
{
    /**
     * Відомі значення функції π(n) - кількості простих чисел, що не перевищують n.
     */
    public static function knownCounts(): array
    {
        return [
            'π(10)' => [10, 4],
            'π(100)' => [100, 25],
            'π(1000)' => [1_000, 168],
            'π(10^4)' => [10_000, 1_229],
            'π(10^5)' => [100_000, 9_592],
            'π(10^6)' => [1_000_000, 78_498],
        ];
    }

    #[DataProvider('knownCounts')]
    public function testCountMatchesKnownValues(int $n, int $expected): void
    {
        self::assertSame($expected, (new PrimeCounter())->countInRange(2, $n));
    }

    public function testSmallNumbers(): void
    {
        $counter = new PrimeCounter();
        self::assertFalse($counter->isPrime(0));
        self::assertFalse($counter->isPrime(1));
        self::assertTrue($counter->isPrime(2));
        self::assertTrue($counter->isPrime(3));
        self::assertFalse($counter->isPrime(25));
        self::assertTrue($counter->isPrime(7_919));
    }

    public function testSplitRangesGiveSameTotal(): void
    {
        $counter = new PrimeCounter();
        $whole = $counter->countInRange(2, 50_000);
        $parts = $counter->countInRange(2, 12_345) + $counter->countInRange(12_346, 50_000);

        self::assertSame($whole, $parts);
    }
}
