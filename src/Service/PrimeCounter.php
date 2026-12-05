<?php

namespace App\Service;

/**
 * Обчислювальне ядро: підрахунок простих чисел у діапазоні.
 *
 * Перевірка діленням на числа виду 6k±1 до √n. Алгоритм навмисно
 * простий і повністю завантажує процесор, тому добре підходить для
 * демонстрації паралельної обробки.
 */
final class PrimeCounter
{
    public function countInRange(int $from, int $to): int
    {
        $count = 0;
        for ($n = max(2, $from); $n <= $to; ++$n) {
            if ($this->isPrime($n)) {
                ++$count;
            }
        }

        return $count;
    }

    public function isPrime(int $n): bool
    {
        if ($n < 2) {
            return false;
        }
        if ($n < 4) {
            return true;
        }
        if (0 === $n % 2 || 0 === $n % 3) {
            return false;
        }
        for ($i = 5; $i * $i <= $n; $i += 6) {
            if (0 === $n % $i || 0 === $n % ($i + 2)) {
                return false;
            }
        }

        return true;
    }
}
