<?php

declare(strict_types=1);

namespace Shop;

final class OrderTotal
{
    /**
     * @param list<int> $lineAmounts
     */
    public function sum(array $lineAmounts): int
    {
        $total = 0;
        foreach ($lineAmounts as $amount) {
            $total += $amount;
        }

        return $total;
    }

    public function createdAt(): \DateTimeImmutable
    {
        return new \DateTimeImmutable('2026-01-01');
    }

    public function config(): mixed
    {
        return require __DIR__ . '/config.php';
    }

    public function settings(): mixed
    {
        return require dirname(__DIR__) . '/good/config.php';
    }
}
