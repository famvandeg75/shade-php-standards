# SHADE PHP standards

Part of SHADE (Shift2 Harness for Agentic Development and Engineering).

Linter set for PHP: a base for all PHP, with a set for Symfony and a set for Drupal. It enforces
the SHADE rules that a linter can check, for every PHP project, with or without Claude. It
replaces `simdev/code-quality` and starts with everything that package checks: the SIMgroep style,
the ticket in the commit message, PHPUnit and the security check, on every commit through GrumPHP.

The plan and the decisions live in [`shade/harness`](https://gitlab.simgroep.nl/shade/harness)
(`docs/plan.md` step 3, `docs/conclusions.md`).

## What it checks

| Tool | Sets | Checks |
|---|---|---|
| PHPStan level 8, strict rules, deprecation rules | all | types, `null`, deprecated calls |
| `spaze/phpstan-disallowed-calls` | all | `eval`, `extract`, shell execution, debug output, `rand`/`uniqid` for tokens, `DateTime` (use `DateTimeImmutable`) |
| own rule `shade.dynamicInclude` | all | `include`/`require` only with a fixed path |
| own rules `shade.classLength`, `shade.publicMethods` | all | at most 200 lines (without docblocks) and 10 public methods per class |
| own rule `shade.classNameAndOr` | all | no `And`/`Or` in a class name |
| own rule `shade.streamRewind` | all | in middleware, `rewind()` before `getContents()` |
| superglobals, `echo`/`print` | Symfony, Drupal | use the request object; output goes through a Response, Twig or a render array |
| own rules `shade.routeRequirement`, `shade.routeOrder` | Symfony | a requirement for `{id}`-like route parameters; specific routes before parametric ones |
| own rule `shade.flushInListener` | Symfony | no `flush()` in listeners, subscribers and middleware |
| `phpstan-symfony`, `phpstan-doctrine` | Symfony | container, Doctrine mapping |
| `mglaman/phpstan-drupal` | Drupal | Drupal APIs, entity queries without `accessCheck()` |
| php-cs-fixer | plain PHP, Symfony | the SIMgroep style of `simgroep/coding-standards` 2.1, unchanged |
| phpcs with `drupal/coder` | Drupal | the Drupal and DrupalPractice standards, `t()` with a literal string |
| GrumPHP | all | all of the above on every commit, plus the commit message, `composer validate`, `composer audit`, PHPUnit and `\|raw` in Twig |

## Use in a project

Add the SHADE package source once, and a token for it in `auth.json` (not committed):

```json
"repositories": [
    { "type": "composer", "url": "https://gitlab.simgroep.nl/api/v4/group/1389/-/packages/composer/packages.json" }
]
```

```
composer config --global gitlab-token.gitlab.simgroep.nl <personal access token with read_api>
composer require --dev shade/php-standards
```

Allow its Composer plugins when asked (`phpro/grumphp-shim`, `phpstan/extension-installer`), then
add the set for the project:

| Project | Also require (dev) | `phpstan.neon` includes | `grumphp.yml` imports | Style |
|---|---|---|---|---|
| plain PHP | – | `base.neon` | `php.yml` | `.php-cs-fixer.php` |
| Symfony | `phpstan/phpstan-symfony`, `phpstan/phpstan-doctrine` | `symfony.neon` | `php.yml` | `.php-cs-fixer.php` |
| Drupal | `mglaman/phpstan-drupal`, `drupal/coder` | `drupal.neon` | `drupal.yml` | `phpcs.xml.dist` |

The versions to require are in `suggest` of this package's `composer.json`. PHPUnit stays the
project's own dependency.

`phpstan.neon`:

```neon
includes:
    - vendor/shade/php-standards/config/phpstan/symfony.neon

parameters:
    paths:
        - src
```

`grumphp.yml`:

```yaml
imports:
    - { resource: vendor/shade/php-standards/grumphp/php.yml }
```

`.php-cs-fixer.php` (plain PHP and Symfony):

```php
<?php

$config = require __DIR__ . '/vendor/shade/php-standards/config/php-cs-fixer.php';

return $config->setFinder(PhpCsFixer\Finder::create()->in([__DIR__ . '/src', __DIR__ . '/tests']));
```

`phpcs.xml.dist` (Drupal):

```xml
<?xml version="1.0"?>
<ruleset name="project">
    <rule ref="vendor/shade/php-standards/config/phpcs/drupal.xml"/>
    <file>web/modules/custom</file>
    <file>web/themes/custom</file>
</ruleset>
```

In the pipeline: `vendor/bin/grumphp run --no-interaction`.

A project without tickets states its commit message format in its `CLAUDE.md` and sets
`git_commit_message: { matchers: [] }` in its `grumphp.yml`.

A documented exception is ignored on the line itself, with the reason:
`// @phpstan-ignore shade.classLength (state machine with one method per transition)`.

## Existing code: the baseline

Existing reports are accepted once; only new ones fail:

```
vendor/bin/phpstan analyse --generate-baseline     # writes phpstan-baseline.neon; include it and commit it
vendor/bin/php-cs-fixer fix                        # the style is fixed automatically
vendor/bin/phpcbf                                  # Drupal: fixes what phpcs can fix
```

## Dependencies

| Package | Why | License |
|---|---|---|
| `phpstan/phpstan` and the strict and deprecation rules | static analysis, the standard tool | MIT |
| `phpstan/extension-installer` | loads the framework extensions a project has installed | MIT |
| `spaze/phpstan-disallowed-calls` | forbidden functions and superglobals without own code | MIT |
| `friendsofphp/php-cs-fixer` | the SIMgroep style, as today | MIT |
| `phpro/grumphp-shim` | the checks on every commit, as today; the shim avoids conflicts with the project's dependencies | MIT |
| `drupal/coder` (Drupal only) | the official Drupal standard | GPL-2.0-or-later: a development tool only, like Drupal itself |

The versions are exact: every project gets the same tools. `composer validate` therefore runs with
`--no-check-all` in this repository.

## Releasing

Only an owner creates a tag `vX.Y.Z`; the pipeline then registers that version in the GitLab
Composer registry of the group.
