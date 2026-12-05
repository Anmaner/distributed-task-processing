<?php

namespace App\MessageHandler;

use App\Message\ProcessChunk;
use App\Service\PrimeCounter;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Lock\LockFactory;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;

/**
 * Воркер: рахує прості числа у своїй частині діапазону і записує результат.
 */
#[AsMessageHandler]
final class ProcessChunkHandler
{
    public function __construct(
        private readonly Connection $db,
        private readonly PrimeCounter $counter,
        private readonly LockFactory $locks,
        private readonly LoggerInterface $logger,
        #[Autowire('%env(float:FAULT_RATE)%')]
        private readonly float $faultRate = 0.0,
    ) {
    }

    public function __invoke(ProcessChunk $message): void
    {
        // Ідемпотентність: повторно доставлене повідомлення не рахуємо вдруге.
        $exists = $this->db->fetchOne(
            'SELECT 1 FROM chunk_result WHERE job_id = ? AND chunk_index = ?',
            [$message->jobId, $message->chunkIndex],
        );
        if (false !== $exists) {
            $this->logger->info('Частину {chunk} завдання {job} вже оброблено, пропускаю', [
                'job' => $message->jobId,
                'chunk' => $message->chunkIndex,
            ]);

            return;
        }

        // Імітація збою для перевірки механізму повторних спроб (FAULT_RATE у .env).
        if ($this->faultRate > 0 && mt_rand() / mt_getrandmax() < $this->faultRate) {
            throw new \RuntimeException(sprintf('Імітований збій на частині %d завдання %d', $message->chunkIndex, $message->jobId));
        }

        $started = hrtime(true);
        $primes = $this->counter->countInRange($message->from, $message->to);
        $durationMs = (int) ((hrtime(true) - $started) / 1_000_000);
        $worker = gethostname() ?: 'unknown';

        // Запис результату і збільшення лічильника - одна транзакція.
        try {
            $state = $this->db->transactional(function (Connection $db) use ($message, $primes, $worker, $durationMs): array {
                $db->insert('chunk_result', [
                    'job_id' => $message->jobId,
                    'chunk_index' => $message->chunkIndex,
                    'range_from' => $message->from,
                    'range_to' => $message->to,
                    'primes' => $primes,
                    'worker' => $worker,
                    'duration_ms' => $durationMs,
                    'processed_at' => (new \DateTimeImmutable())->format('Y-m-d H:i:s.u'),
                ]);

                // Атомарний інкремент на боці бази: без гонки між воркерами.
                return $db->fetchAssociative(
                    'UPDATE job SET chunks_done = chunks_done + 1, status = ? WHERE id = ? RETURNING chunks_done, chunks',
                    ['running', $message->jobId],
                );
            });
        } catch (UniqueConstraintViolationException) {
            // Інший воркер встиг записати цю ж частину раніше.
            return;
        }

        $this->logger->info('Частина {chunk} завдання {job}: {primes} простих чисел за {ms} мс', [
            'job' => $message->jobId,
            'chunk' => $message->chunkIndex,
            'primes' => $primes,
            'ms' => $durationMs,
        ]);

        if ((int) $state['chunks_done'] === (int) $state['chunks']) {
            $this->finalize($message->jobId);
        }
    }

    /**
     * Зведення результату. Розподілене блокування в Redis гарантує,
     * що підсумок запише лише один воркер.
     */
    private function finalize(int $jobId): void
    {
        $lock = $this->locks->createLock('job-finalize-'.$jobId, 30);
        if (!$lock->acquire()) {
            return;
        }

        try {
            $updated = $this->db->executeStatement(
                "UPDATE job
                    SET result = (SELECT SUM(primes) FROM chunk_result WHERE job_id = :id),
                        status = 'done',
                        finished_at = NOW()
                  WHERE id = :id AND status <> 'done'",
                ['id' => $jobId],
            );
            if ($updated > 0) {
                $this->logger->notice('Завдання {job} завершено', ['job' => $jobId]);
            }
        } finally {
            $lock->release();
        }
    }
}
