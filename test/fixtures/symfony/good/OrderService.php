<?php

declare(strict_types=1);

namespace Shop;

use Doctrine\ORM\EntityManagerInterface;

final class OrderService
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function save(object $order): void
    {
        $this->entityManager->persist($order);
        $this->entityManager->flush();
    }
}
