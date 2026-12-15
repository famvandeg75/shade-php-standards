<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\Include_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports include and require with a path that is not known while analysing, such as a variable.
 *
 * @implements Rule<Include_>
 */
final class NoDynamicIncludeRule implements Rule
{
    public function getNodeType(): string
    {
        return Include_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if ($scope->getType($node->expr)->getConstantStrings() !== []) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Include or require only a fixed path, never one built from data (security/owasp/owasp-a05-injection.md).')
                ->identifier('shade.dynamicInclude')
                ->build(),
        ];
    }
}
