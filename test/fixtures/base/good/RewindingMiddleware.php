<?php

declare(strict_types=1);

namespace Shop;

use Psr\Http\Message\StreamInterface;

final class RewindingMiddleware
{
    public function body(StreamInterface $stream): string
    {
        $stream->rewind();

        return $stream->getContents();
    }
}
