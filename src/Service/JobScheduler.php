<?php

namespace App\Service;

use App\Entity\Job;
use App\Message\ProcessChunk;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Messenger\MessageBusInterface;

/**
 * Створює завдання і розсилає його частини в чергу повідомлень.
 */
final class JobScheduler
{
    public const RANGE_START = 2;

    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly MessageBusInterface $bus,
        private readonly RangeSplitter $splitter,
    ) {
    }

    public function schedule(int $upperBound, int $chunks): Job
    {
        $ranges = $this->splitter->split(self::RANGE_START, $upperBound, $chunks);

        $job = new Job($upperBound, \count($ranges));
        $this->em->persist($job);
        $this->em->flush();

        foreach ($ranges as $index => [$from, $to]) {
            $this->bus->dispatch(new ProcessChunk($job->getId(), $index, $from, $to));
        }

        return $job;
    }
}
