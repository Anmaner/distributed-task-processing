<?php

namespace App\Message;

/**
 * Повідомлення для черги: обробити одну частину діапазону завдання.
 */
final readonly class ProcessChunk
{
    public function __construct(
        public int $jobId,
        public int $chunkIndex,
        public int $from,
        public int $to,
    ) {
    }
}
