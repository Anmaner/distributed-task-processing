<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

/**
 * Завдання: порахувати прості числа від 2 до N, розбивши діапазон на частини.
 */
#[ORM\Entity]
#[ORM\Table(name: 'job')]
class Job
{
    public const STATUS_QUEUED = 'queued';
    public const STATUS_RUNNING = 'running';
    public const STATUS_DONE = 'done';

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(type: 'bigint')]
    private string $upperBound;

    #[ORM\Column]
    private int $chunks;

    #[ORM\Column]
    private int $chunksDone = 0;

    #[ORM\Column(length: 16)]
    private string $status = self::STATUS_QUEUED;

    #[ORM\Column(type: 'bigint', nullable: true)]
    private ?string $result = null;

    // Час створення ставить сама база (NOW() з мікросекундами), щоб точно міряти тривалість.
    #[ORM\Column(insertable: false, updatable: false, generated: 'INSERT', options: ['default' => 'CURRENT_TIMESTAMP'])]
    private ?\DateTimeImmutable $createdAt = null;

    #[ORM\Column(nullable: true)]
    private ?\DateTimeImmutable $finishedAt = null;

    public function __construct(int $upperBound, int $chunks)
    {
        $this->upperBound = (string) $upperBound;
        $this->chunks = $chunks;
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getUpperBound(): int
    {
        return (int) $this->upperBound;
    }

    public function getChunks(): int
    {
        return $this->chunks;
    }

    public function getChunksDone(): int
    {
        return $this->chunksDone;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function getResult(): ?int
    {
        return null === $this->result ? null : (int) $this->result;
    }

    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->finishedAt;
    }

    public function isDone(): bool
    {
        return self::STATUS_DONE === $this->status;
    }
}
