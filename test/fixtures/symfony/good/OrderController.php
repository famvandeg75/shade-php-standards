<?php

declare(strict_types=1);

namespace Shop\Controller;

final class OrderController
{
    public function show(string $id): string
    {
        return 'order ' . $id;
    }
}
