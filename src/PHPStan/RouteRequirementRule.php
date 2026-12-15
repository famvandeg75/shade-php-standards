<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\ClassMethod;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Without a requirement, /orders/{id} also matches /orders/export and every route added later.
 *
 * @implements Rule<ClassMethod>
 */
final class RouteRequirementRule implements Rule
{
    public function getNodeType(): string
    {
        return ClassMethod::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = [];
        foreach (RouteRules::routes($node) as $route) {
            foreach (RouteRules::parameters($route['path'], false) as $parameter) {
                if (preg_match('/^(id|uuid)$|(Id|Uuid)$/', $parameter) === 1 && ! in_array($parameter, $route['requirements'], true)) {
                    $errors[] = RuleErrorBuilder::message(sprintf('Route %s needs a requirement for {%s}, such as Requirement::UUID or Requirement::DIGITS (stack/php-symfony.md).', $route['path'], $parameter))
                        ->identifier('shade.routeRequirement')
                        ->line($route['line'])
                        ->build();
                }
            }
        }

        return $errors;
    }
}
