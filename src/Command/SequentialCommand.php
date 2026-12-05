<?php

namespace App\Command;

use App\Service\PrimeCounter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Еталонний послідовний розрахунок в одному процесі, без черги і бази.
 * Потрібен, щоб порахувати прискорення розподіленої версії.
 */
#[AsCommand(name: 'app:sequential', description: 'Послідовний підрахунок простих чисел в одному процесі')]
final class SequentialCommand extends Command
{
    public function __construct(private readonly PrimeCounter $counter)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('n', null, InputOption::VALUE_REQUIRED, 'Верхня межа діапазону', '1000000');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $n = (int) $input->getOption('n');
        $started = microtime(true);
        $result = $this->counter->countInRange(2, $n);
        $output->writeln(sprintf('%.3f,%d', microtime(true) - $started, $result));

        return Command::SUCCESS;
    }
}
