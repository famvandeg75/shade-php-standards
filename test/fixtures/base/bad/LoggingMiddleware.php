<?php

declare(strict_types=1);

namespace Shop;

use Psr\Http\Message\StreamInterface;

final class LoggingMiddleware
{
    public function body(StreamInterface $stream): string
    {
        return $stream->getContents();
    }
}
