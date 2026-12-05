<?php

namespace App\Tests\Unit;

use App\Service\RangeSplitter;
use PHPUnit\Framework\TestCase;

final class RangeSplitterTest extends TestCase
{
    public function testPartsCoverRangeWithoutGapsAndOverlaps(): void
    {
        $parts = (new RangeSplitter())->split(2, 1_000_003, 7);

        self::assertCount(7, $parts);
        self::assertSame(2, $parts[0][0]);
        self::assertSame(1_000_003, $parts[6][1]);
        for ($i = 1; $i < \count($parts); ++$i) {
            self::assertSame($parts[$i - 1][1] + 1, $parts[$i][0]);
        }
    }

    public function testPartSizesDifferByAtMostOne(): void
    {
        $sizes = array_map(static fn (array $p) => $p[1] - $p[0] + 1, (new RangeSplitter())->split(1, 100, 6));

        self::assertSame(100, array_sum($sizes));
        self::assertLessThanOrEqual(1, max($sizes) - min($sizes));
    }

    public function testMorePartsThanNumbers(): void
    {
        self::assertCount(3, (new RangeSplitter())->split(5, 7, 10));
    }

    public function testInvalidArguments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new RangeSplitter())->split(10, 1, 2);
    }
}
