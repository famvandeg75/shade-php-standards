<?php

declare(strict_types=1);

namespace Shade\PhpStandards\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ClassReflection;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * flush() writes the whole Unit of Work, including half-finished entities of other code.
 * Listeners, subscribers and middleware therefore never flush.
 *
 * @implements Rule<MethodCall>
 */
final class FlushInListenerRule implements Rule
{
    private const LISTENER_SUFFIXES = ['Listener', 'Subscriber', 'Middleware'];

    private const LISTENER_INTERFACES = [
        'Doctrine\Common\EventSubscriber',
        'Psr\Http\Server\MiddlewareInterface',
        'Symfony\Component\EventDispatcher\EventSubscriberInterface',
        'Symfony\Component\Messenger\Middleware\MiddlewareInterface',
    ];

    private const LISTENER_ATTRIBUTES = [
        'Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener',
        'Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener',
        'Symfony\Component\EventDispatcher\Attribute\AsEventListener',
    ];

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (! $node->name instanceof Identifier || $node->name->toLowerString() !== 'flush') {
            return [];
        }
        $class = $scope->getClassReflection();
        if ($class === null || ! $this->isListener($class) || ! $this->isEntityManager($scope->getType($node->var)->getObjectClassNames())) {
            return [];
        }

        return [
            RuleErrorBuilder::message(sprintf('%s must not flush(): it writes the whole Unit of Work; use DBAL or a separate EntityManager (stack/php-symfony.md).', $class->getDisplayName()))
                ->identifier('shade.flushInListener')
                ->build(),
        ];
    }

    private function isListener(ClassReflection $class): bool
    {
        foreach (self::LISTENER_SUFFIXES as $suffix) {
            if (str_ends_with($class->getName(), $suffix)) {
                return true;
            }
        }
        foreach (self::LISTENER_INTERFACES as $interface) {
            if ($class->implementsInterface($interface)) {
                return true;
            }
        }
        foreach ($class->getNativeReflection()->getAttributes() as $attribute) {
            if (in_array($attribute->getName(), self::LISTENER_ATTRIBUTES, true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param list<string> $classNames
     */
    private function isEntityManager(array $classNames): bool
    {
        foreach ($classNames as $className) {
            if (str_ends_with($className, 'EntityManagerInterface') || str_ends_with($className, 'EntityManager') || $className === 'Doctrine\Persistence\ObjectManager') {
                return true;
            }
        }

        return false;
    }
}
