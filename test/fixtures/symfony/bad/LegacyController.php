<?php

declare(strict_types=1);

namespace Shop\Controller;

use Symfony\Component\Routing\Attribute\Route;

final class LegacyController
{
    #[Route('/legacy/{id}')]
    public function show(string $id): string
    {
        echo $id;

        return '';
    }

    #[Route('/legacy/export')]
    public function export(): string
    {
        $id = $_GET['id'] ?? '';

        return 'export ' . (is_string($id) ? $id : '');
    }
}
