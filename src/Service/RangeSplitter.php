<?php

namespace App\Service;

/**
 * Ділить діапазон [from, to] на N майже рівних частин без перетинів і пропусків.
 */
final class RangeSplitter
{
    /**
     * @return list<array{0: int, 1: int}> пари [початок, кінець] включно
     */
    public function split(int $from, int $to, int $parts): array
    {
        if ($parts < 1) {
            throw new \InvalidArgumentException('Кількість частин має бути не менше 1.');
        }
        if ($to < $from) {
            throw new \InvalidArgumentException('Кінець діапазону менший за початок.');
        }

        $total = $to - $from + 1;
        $parts = min($parts, $total);
        $base = intdiv($total, $parts);
        $extra = $total % $parts;

        $result = [];
        $start = $from;
        for ($i = 0; $i < $parts; ++$i) {
            $size = $base + ($i < $extra ? 1 : 0);
            $result[] = [$start, $start + $size - 1];
            $start += $size;
        }

        return $result;
    }
}
