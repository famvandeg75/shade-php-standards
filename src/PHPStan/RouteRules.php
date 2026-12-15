<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node\Arg;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassMethod;

/**
 * Reads the path and requirements of Symfony #[Route] attributes on a method.
 */
final class RouteRules
{
    private const ROUTE_ATTRIBUTES = [
        'Symfony\Component\Routing\Annotation\Route',
        'Symfony\Component\Routing\Attribute\Route',
    ];

    /**
     * @return list<array{path: string, requirements: list<string>, line: int}>
     */
    public static function routes(ClassMethod $method): array
    {
        $routes = [];
        foreach ($method->attrGroups as $group) {
            foreach ($group->attrs as $attribute) {
                $route = self::route($attribute);
                if ($route !== null) {
                    $routes[] = $route;
                }
            }
        }

        return $routes;
    }

    /**
     * @return list<string> the names of the parameters in a path, such as id in /orders/{id}
     */
    public static function parameters(string $path, bool $withInlineRequirement): array
    {
        preg_match_all('/\{!?(\w+)(<[^>]*>)?/', $path, $matches, PREG_SET_ORDER);
        $names = [];
        foreach ($matches as $match) {
            if ($withInlineRequirement || ! isset($match[2])) {
                $names[] = $match[1];
            }
        }

        return $names;
    }

    /**
     * @return array{path: string, requirements: list<string>, line: int}|null
     */
    private static function route(Attribute $attribute): ?array
    {
        if (! in_array($attribute->name->toString(), self::ROUTE_ATTRIBUTES, true)) {
            return null;
        }

        $path         = null;
        $requirements = [];
        foreach ($attribute->args as $position => $argument) {
            $name = $argument->name?->toString();
            if (($name === 'path' || ($name === null && $position === 0)) && $argument->value instanceof String_) {
                $path = $argument->value->value;
            }
            if ($name === 'requirements') {
                $requirements = self::keys($argument);
            }
        }

        return $path === null ? null : ['path' => $path, 'requirements' => $requirements, 'line' => $attribute->getStartLine()];
    }

    /**
     * @return list<string>
     */
    private static function keys(Arg $argument): array
    {
        if (! $argument->value instanceof Array_) {
            return [];
        }

        $keys = [];
        foreach ($argument->value->items as $item) {
            if ($item->key instanceof String_) {
                $keys[] = $item->key->value;
            }
        }

        return $keys;
    }
}
