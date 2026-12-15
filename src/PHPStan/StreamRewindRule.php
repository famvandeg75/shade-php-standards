<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\PrettyPrinter\Standard;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * In middleware another layer may already have read a stream: getContents() needs a rewind() before it.
 *
 * @implements Rule<ClassMethod>
 */
final class StreamRewindRule implements Rule
{
    private const MIDDLEWARE_INTERFACES = [
        'Psr\Http\Server\MiddlewareInterface',
        'Symfony\Component\Messenger\Middleware\MiddlewareInterface',
    ];

    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->stmts === null || ! $this->inMiddleware($scope)) {
            return [];
        }

        $printer = new Standard();
        $rewound = [];
        $errors  = [];
        foreach ((new NodeFinder())->findInstanceOf($node->stmts, MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier) {
                continue;
            }
            $stream = $printer->prettyPrintExpr($call->var);
            if ($call->name->toLowerString() === 'rewind') {
                $rewound[$stream] = $call->getStartFilePos();
            }
        }
        foreach ((new NodeFinder())->findInstanceOf($node->stmts, MethodCall::class) as $call) {
            if (! $call->name instanceof Identifier || $call->name->toLowerString() !== 'getcontents') {
                continue;
            }
            $stream = $printer->prettyPrintExpr($call->var);
            if (! isset($rewound[$stream]) || $rewound[$stream] > $call->getStartFilePos()) {
                $errors[] = RuleErrorBuilder::message(sprintf('Call %s->rewind() before getContents(): another layer may have read the stream (stack/php-symfony.md).', $stream))
                    ->identifier('shade.streamRewind')
                    ->line($call->getStartLine())
                    ->build();
            }
        }

        return $errors;
    }

    private function inMiddleware(Scope $scope): bool
    {
        $class = $scope->getClassReflection();
        if ($class === null) {
            return false;
        }
        if (str_ends_with($class->getName(), 'Middleware')) {
            return true;
        }
        foreach (self::MIDDLEWARE_INTERFACES as $interface) {
            if ($class->implementsInterface($interface)) {
                return true;
            }
        }

        return false;
    }
}
