<?php

declare(strict_types=1);

namespace Shop\Controller;

final class LegacyController
{
    public function show(): string
    {
        $id = $_GET['id'] ?? '';

        return 'order ' . (is_string($id) ? $id : '');
    }
}
