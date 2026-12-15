<?php

declare(strict_types=1);

namespace Shop;

final class Debug
{
    public function run(string $code, string $file): void
    {
        eval($code);
        exec('ls');
        var_dump($code);
        include $file;
        $now = new \DateTime();
        echo $now->format('Y');
    }

    public function total($amounts)
    {
        return array_sum($amounts);
    }
}
