<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * At most 200 lines (without docblocks) and 10 public methods (without magic methods) per class.
 * A documented exception is ignored in place, with the reason (phpstan-ignore shade.classLength).
 *
 * @implements Rule<Class_>
 */
final class ClassSizeRule implements Rule
{
    private const MAX_LINES = 200;

    private const MAX_PUBLIC_METHODS = 10;

    public function getNodeType(): string
    {
        return Class_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $name   = $node->name === null ? 'anonymous class' : $node->name->toString();
        $errors = [];

        $lines = $node->getEndLine() - $node->getStartLine() + 1 - $this->docblockLines($node);
        if ($lines > self::MAX_LINES) {
            $errors[] = $this->error(
                sprintf('Class %s has %d lines; split it above %d (stack/php-class-design.md).', $name, $lines, self::MAX_LINES),
                'shade.classLength',
            );
        }

        $publicMethods = count(array_filter(
            $node->getMethods(),
            static fn (ClassMethod $method): bool => $method->isPublic() && ! str_starts_with($method->name->toString(), '__'),
        ));
        if ($publicMethods > self::MAX_PUBLIC_METHODS) {
            $errors[] = $this->error(
                sprintf('Class %s has %d public methods; split it above %d (stack/php-class-design.md).', $name, $publicMethods, self::MAX_PUBLIC_METHODS),
                'shade.publicMethods',
            );
        }

        return $errors;
    }

    private function docblockLines(Class_ $class): int
    {
        $lines = 0;
        foreach ((new NodeFinder())->find($class->stmts, static fn (Node $node): bool => $node->getDocComment() !== null) as $node) {
            $docComment = $node->getDocComment();
            if ($docComment !== null) {
                $lines += $docComment->getEndLine() - $docComment->getStartLine() + 1;
            }
        }

        return $lines;
    }

    private function error(string $message, string $identifier): IdentifierRuleError
    {
        return RuleErrorBuilder::message($message)->identifier($identifier)->build();
    }
}
