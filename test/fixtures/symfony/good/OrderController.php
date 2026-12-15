<?php

declare(strict_types=1);

namespace Shop\Controller;

use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

final class OrderController
{
    #[Route('/orders/export')]
    public function export(): string
    {
        return 'export';
    }

    #[Route('/orders/{id}', requirements: ['id' => Requirement::UUID])]
    public function show(string $id): string
    {
        return 'order ' . $id;
    }

    #[Route('/orders/{number<\d+>}/lines')]
    public function lines(string $number): string
    {
        return 'lines ' . $number;
    }
}
