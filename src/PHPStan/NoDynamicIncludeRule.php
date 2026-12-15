<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\ConstFetch;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\Include_;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\MagicConst\Dir;
use PhpParser\Node\Scalar\MagicConst\File;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Reports include and require with a path built from data, such as a variable.
 * A path of literals, constants, __DIR__, __FILE__ and dirname() of those is fixed.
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
        if ($this->isFixedPath($node->expr)) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Include or require only a fixed path, never one built from data (security/owasp/owasp-a05-injection.md).')
                ->identifier('shade.dynamicInclude')
                ->build(),
        ];
    }

    private function isFixedPath(Expr $path): bool
    {
        if ($path instanceof String_ || $path instanceof Dir || $path instanceof File) {
            return true;
        }
        if ($path instanceof ConstFetch || $path instanceof ClassConstFetch) {
            return true;
        }
        if ($path instanceof Concat) {
            return $this->isFixedPath($path->left) && $this->isFixedPath($path->right);
        }
        if ($path instanceof FuncCall && $path->name instanceof Name && $path->name->toLowerString() === 'dirname') {
            foreach ($path->getArgs() as $argument) {
                if (! $this->isFixedPath($argument->value)) {
                    return false;
                }
            }

            return true;
        }

        return false;
    }
}
