<?php

namespace App\Command;

use App\Service\JobScheduler;
use App\Service\JobStats;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Запускає завдання і чекає на результат. Використовується для вимірювань.
 */
#[AsCommand(name: 'app:job:run', description: 'Створити завдання, дочекатися результату і вивести статистику')]
final class RunJobCommand extends Command
{
    public function __construct(
        private readonly JobScheduler $scheduler,
        private readonly JobStats $stats,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addOption('n', null, InputOption::VALUE_REQUIRED, 'Верхня межа діапазону', '1000000')
            ->addOption('chunks', null, InputOption::VALUE_REQUIRED, 'Кількість частин', '16')
            ->addOption('timeout', null, InputOption::VALUE_REQUIRED, 'Максимальний час очікування, с', '600')
            ->addOption('csv', null, InputOption::VALUE_NONE, 'Вивести один рядок: секунди,результат,воркери');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $n = (int) $input->getOption('n');
        $chunks = (int) $input->getOption('chunks');
        $deadline = microtime(true) + (int) $input->getOption('timeout');

        $job = $this->scheduler->schedule($n, $chunks);
        $id = $job->getId();
        if (!$input->getOption('csv')) {
            $io->text(sprintf('Завдання #%d: прості числа до %d, частин: %d', $id, $n, $job->getChunks()));
        }

        do {
            usleep(200_000);
            $data = $this->stats->describe($id);
            if (microtime(true) > $deadline) {
                $io->error('Час очікування вичерпано');

                return Command::FAILURE;
            }
        } while ('done' !== $data['status']);

        if ($input->getOption('csv')) {
            $output->writeln(sprintf('%.3f,%d,%d', $data['elapsed_seconds'], $data['result'], \count($data['workers'])));

            return Command::SUCCESS;
        }

        $io->success(sprintf('Знайдено %d простих чисел за %.2f с', $data['result'], $data['elapsed_seconds']));
        $io->table(
            ['Воркер', 'Частин', 'Час роботи, с'],
            array_map(static fn (array $w) => [$w['worker'], $w['chunks'], $w['busy_seconds']], $data['workers']),
        );

        return Command::SUCCESS;
    }
}
