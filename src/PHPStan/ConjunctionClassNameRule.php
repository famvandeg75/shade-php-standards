<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * A class named FetchAndTransform or OrderOrInvoice does two things.
 *
 * @implements Rule<Class_>
 */
final class ConjunctionClassNameRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($node->name === null || preg_match('/[a-z0-9](And|Or)[A-Z]/', $node->name->toString()) !== 1) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('Class %s does two things, judging by And/Or in its name: split it (stack/php-class-design.md).', $node->name->toString()))
                ->identifier('shade.classNameAndOr')
                ->build(),
        ];
    }
}
