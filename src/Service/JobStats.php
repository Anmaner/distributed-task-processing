<?php

namespace App\Service;

use Doctrine\DBAL\Connection;

/**
 * Збирає стан завдання і статистику по воркерах прямо з бази.
 */
final class JobStats
{
    public function __construct(private readonly Connection $db)
    {
    }

    public function describe(int $jobId): ?array
    {
        $job = $this->db->fetchAssociative('SELECT * FROM job WHERE id = ?', [$jobId]);
        if (false === $job) {
            return null;
        }

        $workers = $this->db->fetchAllAssociative(
            'SELECT worker, COUNT(*) AS chunks, SUM(duration_ms) AS busy_ms
               FROM chunk_result WHERE job_id = ? GROUP BY worker ORDER BY worker',
            [$jobId],
        );

        $created = new \DateTimeImmutable($job['created_at']);
        $finished = null !== $job['finished_at'] ? new \DateTimeImmutable($job['finished_at']) : null;
        $end = $finished ?? new \DateTimeImmutable();
        $elapsed = (float) $end->format('U.u') - (float) $created->format('U.u');

        return [
            'id' => (int) $job['id'],
            'upper_bound' => (int) $job['upper_bound'],
            'status' => $job['status'],
            'chunks' => (int) $job['chunks'],
            'chunks_done' => (int) $job['chunks_done'],
            'progress' => round(100 * (int) $job['chunks_done'] / max(1, (int) $job['chunks']), 1),
            'result' => null !== $job['result'] ? (int) $job['result'] : null,
            'elapsed_seconds' => round($elapsed, 3),
            'workers' => array_map(static fn (array $w) => [
                'worker' => $w['worker'],
                'chunks' => (int) $w['chunks'],
                'busy_seconds' => round((int) $w['busy_ms'] / 1000, 2),
            ], $workers),
        ];
    }
}
