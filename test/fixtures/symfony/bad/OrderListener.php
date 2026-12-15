<?php

declare(strict_types=1);

namespace Shop;

use Doctrine\ORM\EntityManagerInterface;

final class OrderListener
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function onOrderPlaced(object $order): void
    {
        $this->entityManager->persist($order);
        $this->entityManager->flush();
    }
}
