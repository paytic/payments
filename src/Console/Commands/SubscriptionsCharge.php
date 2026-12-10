<?php

namespace Paytic\Payments\Console\Commands;

use Bytic\Actions\Observers\Observers\ObserverConsoleOutput;
use ByTIC\Console\Command;
use InvalidArgumentException;
use Paytic\Payments\Subscriptions\Actions\ChargeSubscriptionsDue;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Class SubscriptionsCharge
 * @package Paytic\Payments\Console\Commands
 */
class SubscriptionsCharge extends Command
{
    public const NAME = 'payments:subscriptions:charge';

    protected function configure(): void
    {
        parent::configure();
        $this->setName(static::NAME);
        $this
            ->setAliases(['p:charge'])
            ->setDescription('Charge due subscriptions')
            ->addOption('count', null, InputOption::VALUE_REQUIRED, 'Number of due subscriptions to process');
    }

    /**
     * @inheritDoc
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $count = $this->getCountInput($input);
        $action = ChargeSubscriptionsDue::make();
        $observer = new ObserverConsoleOutput($output);
        $action->attach($observer);
        $action->handle($count);
        return 0;
    }

    /**
     * @param InputInterface $input
     * @return int|null
     */
    protected function getCountInput(InputInterface $input): ?int
    {
        $countOption = $input->getOption('count');
        $count = null;
        if ($countOption !== null) {
            if (!is_numeric($countOption) || (int)$countOption < 1) {
                throw new InvalidArgumentException('The --count option must be a positive integer.');
            }
            $count = (int)$countOption;
        }
        return $count;
    }


}
