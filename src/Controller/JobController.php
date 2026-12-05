<?php

namespace App\Controller;

use App\Service\JobScheduler;
use App\Service\JobStats;
use Psr\Cache\CacheItemPoolInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class JobController
{
    private const MAX_UPPER_BOUND = 200_000_000;
    private const MAX_CHUNKS = 1000;

    public function __construct(
        private readonly JobScheduler $scheduler,
        private readonly JobStats $stats,
        private readonly CacheItemPoolInterface $cache,
    ) {
    }

    #[Route('/health', methods: ['GET'])]
    public function health(): JsonResponse
    {
        return $this->json(['status' => 'ok', 'instance' => $this->instance()]);
    }

    #[Route('/jobs', methods: ['POST'])]
    public function create(Request $request): JsonResponse
    {
        $data = json_decode($request->getContent() ?: '{}', true);
        $n = (int) ($data['n'] ?? 0);
        $chunks = (int) ($data['chunks'] ?? 0);

        if ($n < 100 || $n > self::MAX_UPPER_BOUND || $chunks < 1 || $chunks > self::MAX_CHUNKS) {
            return $this->json([
                'error' => sprintf('Потрібно: 100 <= n <= %d, 1 <= chunks <= %d', self::MAX_UPPER_BOUND, self::MAX_CHUNKS),
            ], Response::HTTP_BAD_REQUEST);
        }

        $job = $this->scheduler->schedule($n, $chunks);

        return $this->json([
            'id' => $job->getId(),
            'status' => $job->getStatus(),
            'chunks' => $job->getChunks(),
            'status_url' => '/api/jobs/'.$job->getId(),
            'accepted_by' => $this->instance(),
        ], Response::HTTP_ACCEPTED);
    }

    #[Route('/jobs/{id<\d+>}', methods: ['GET'])]
    public function show(int $id): JsonResponse
    {
        // Завершені завдання вже не змінюються, тому їх кешуємо в Redis.
        $item = $this->cache->getItem('job_'.$id);
        if ($item->isHit()) {
            return $this->json($item->get(), headers: ['X-Cache' => 'HIT']);
        }

        $data = $this->stats->describe($id);
        if (null === $data) {
            return $this->json(['error' => 'Завдання не знайдено'], Response::HTTP_NOT_FOUND);
        }

        if ('done' === $data['status']) {
            $item->set($data)->expiresAfter(3600);
            $this->cache->save($item);
        }

        return $this->json($data, headers: ['X-Cache' => 'MISS']);
    }

    private function json(array $data, int $status = 200, array $headers = []): JsonResponse
    {
        $headers['X-Instance'] = $this->instance();

        $response = new JsonResponse(null, $status, $headers);
        $response->setEncodingOptions(JsonResponse::DEFAULT_ENCODING_OPTIONS | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return $response->setData($data);
    }

    private function instance(): string
    {
        return gethostname() ?: 'unknown';
    }
}
