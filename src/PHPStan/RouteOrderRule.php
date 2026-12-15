<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Symfony matches routes in order: /orders/export after /orders/{id} is never reached without a requirement.
 *
 * @implements Rule<Class_>
 */
final class RouteOrderRule implements Rule
{
    public function getNodeType(): string
    {
        return Class_::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $earlier = [];
        $errors  = [];
        foreach ($node->getMethods() as $method) {
            foreach (RouteRules::routes($method) as $route) {
                foreach ($earlier as $parametric) {
                    if ($route['path'] !== $parametric && RouteRules::parameters($route['path'], true) === [] && $this->matches($parametric, $route['path'])) {
                        $errors[] = RuleErrorBuilder::message(sprintf('Route %s must come before %s, which also matches it (stack/php-symfony.md).', $route['path'], $parametric))
                            ->identifier('shade.routeOrder')
                            ->line($route['line'])
                            ->build();
                    }
                }
                if (RouteRules::parameters($route['path'], true) !== []) {
                    $earlier[] = $route['path'];
                }
            }
        }

        return $errors;
    }

    private function matches(string $parametricPath, string $path): bool
    {
        $parts   = preg_split('/\{[^}]+\}/', $parametricPath);
        $pattern = implode('[^/]+', array_map(static fn (string $part): string => preg_quote($part, '#'), $parts === false ? [] : $parts));

        return preg_match('#^' . $pattern . '$#', $path) === 1;
    }
}
