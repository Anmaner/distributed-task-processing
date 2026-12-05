<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Результат обробки однієї частини діапазону.
 *
 * Унікальний ключ (job_id, chunk_index) гарантує, що повторно доставлене
 * повідомлення не буде враховане двічі.
 */
#[ORM\Entity]
#[ORM\Table(name: 'chunk_result')]
#[ORM\UniqueConstraint(name: 'uniq_job_chunk', columns: ['job_id', 'chunk_index'])]
class ChunkResult
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    private Job $job;

    #[ORM\Column]
    private int $chunkIndex;

    #[ORM\Column(type: 'bigint')]
    private string $rangeFrom;

    #[ORM\Column(type: 'bigint')]
    private string $rangeTo;

    #[ORM\Column]
    private int $primes;

    #[ORM\Column(length: 64)]
    private string $worker;

    #[ORM\Column]
    private int $durationMs;

    #[ORM\Column]
    private \DateTimeImmutable $processedAt;

    public function __construct(Job $job, int $chunkIndex, int $from, int $to, int $primes, string $worker, int $durationMs)
    {
        $this->job = $job;
        $this->chunkIndex = $chunkIndex;
        $this->rangeFrom = (string) $from;
        $this->rangeTo = (string) $to;
        $this->primes = $primes;
        $this->worker = $worker;
        $this->durationMs = $durationMs;
        $this->processedAt = new \DateTimeImmutable();
    }

    public function getPrimes(): int
    {
        return $this->primes;
    }

    public function getWorker(): string
    {
        return $this->worker;
    }

    public function getDurationMs(): int
    {
        return $this->durationMs;
    }
}
