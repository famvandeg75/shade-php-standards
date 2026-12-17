<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * At most 200 lines (without docblocks) per class. The limit of 10 public methods was removed with
 * its SHADE rule (2026-12-17).
 * A documented exception is ignored in place, with the reason (phpstan-ignore shade.classLength).
 *
 * @implements Rule<Class_>
 */
final class ClassSizeRule implements Rule
{
    private const MAX_LINES = 200;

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
                sprintf('Class %s has %d lines; split it above %d (general/code-quality.md).', $name, $lines, self::MAX_LINES),
                'shade.classLength',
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
