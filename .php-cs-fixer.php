<?php

declare(strict_types=1);

$config = require __DIR__ . '/config/php-cs-fixer.php';

return $config->setFinder(
    PhpCsFixer\Finder::create()
        ->in([__DIR__ . '/config', __DIR__ . '/src'])
        ->append([__DIR__ . '/test/run.php'])
);
