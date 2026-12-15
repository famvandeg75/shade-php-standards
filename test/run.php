<?php

declare(strict_types=1);

/*
 * Runs each tool of the package against the examples in test/fixtures:
 * good examples give no reports, bad examples give the expected ones.
 */

const ROOT = __DIR__ . '/..';

final class Checks
{
    /** @var list<array{string, bool, string}> */
    private array $results = [];

    public function add(string $name, bool $passed, string $detail = ''): void
    {
        $this->results[] = [$name, $passed, $detail];
    }

    public function report(): int
    {
        $failed = 0;
        foreach ($this->results as [$name, $passed, $detail]) {
            echo ($passed ? 'ok    ' : 'FAIL  ') . $name . PHP_EOL;
            if (! $passed) {
                ++$failed;
                echo '      ' . $detail . PHP_EOL;
            }
        }
        echo (count($this->results) - $failed) . ' of ' . count($this->results) . ' checks pass' . PHP_EOL;

        return $failed === 0 ? 0 : 1;
    }
}

/**
 * @param list<string> $command
 *
 * @return array{int, string, string} exit code, standard output, error output
 */
function runCommand(array $command, string $directory = ROOT): array
{
    $errorFile = tempnam(sys_get_temp_dir(), 'shade');
    if ($errorFile === false) {
        throw new RuntimeException('Cannot create a temporary file');
    }

    $process = proc_open($command, [1 => ['pipe', 'w'], 2 => ['file', $errorFile, 'w']], $pipes, $directory);
    if (! is_resource($process)) {
        throw new RuntimeException('Cannot start ' . $command[0]);
    }

    $output = (string) stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $exitCode = proc_close($process);
    $errors   = (string) file_get_contents($errorFile);
    unlink($errorFile);

    return [$exitCode, $output, $errors];
}

/**
 * @param list<string> $arguments
 *
 * @return array{int, string, string} exit code, standard output, error output
 */
function runTool(string $tool, array $arguments, string $directory = ROOT): array
{
    return runCommand(array_merge([PHP_BINARY, ROOT . '/vendor/bin/' . $tool], $arguments), $directory);
}

/**
 * Stages one file in a new Git repository and runs the GrumPHP pre-commit tasks on it.
 *
 * @return array{int, string} exit code, output
 */
function preCommit(string $fixture): array
{
    $repository = sys_get_temp_dir() . '/shade-' . bin2hex(random_bytes(4));
    mkdir($repository . '/templates', 0700, true);
    copy(ROOT . '/' . $fixture, $repository . '/templates/' . basename($fixture));
    file_put_contents($repository . '/grumphp.yml', "imports:\n    - { resource: '" . ROOT . "/grumphp/common.yml' }\n");
    runCommand(['git', 'init', '--quiet'], $repository);
    runCommand(['git', 'add', '.'], $repository);

    [$exitCode, $output, $errors] = runTool('grumphp', ['git:pre-commit', '--config=grumphp.yml', '--no-interaction'], $repository);

    return [$exitCode, $output . $errors];
}

/**
 * @return list<string> one line per report: identifier and message
 */
function phpstanReports(string $config, string $path): array
{
    [, $output, $errors] = runTool('phpstan', [
        'analyse',
        '--configuration=' . $config,
        '--error-format=json',
        '--no-progress',
        '--memory-limit=1G',
        $path,
    ]);

    $report = json_decode($output, true);
    if (! is_array($report) || ! is_array($report['files'] ?? null)) {
        throw new RuntimeException('PHPStan gave no report for ' . $path . ': ' . $errors);
    }

    $lines = [];
    foreach ($report['files'] as $file) {
        foreach ($file['messages'] as $message) {
            $lines[] = ($message['identifier'] ?? '') . ': ' . $message['message'];
        }
    }
    foreach ($report['errors'] ?? [] as $error) {
        $lines[] = 'error: ' . $error;
    }

    return $lines;
}

/**
 * @return list<string> one line per report: sniff and message
 */
function phpcsReports(string $path): array
{
    [, $output, $errors] = runTool('phpcs', ['--standard=config/phpcs/drupal.xml', '--report=json', $path]);

    $report = json_decode($output, true);
    if (! is_array($report) || ! is_array($report['files'] ?? null)) {
        throw new RuntimeException('phpcs gave no report for ' . $path . ': ' . $output . $errors);
    }

    $lines = [];
    foreach ($report['files'] as $file) {
        foreach ($file['messages'] as $message) {
            $lines[] = $message['source'] . ': ' . $message['message'];
        }
    }

    return $lines;
}

/**
 * @param list<string> $reports
 * @param list<string> $fragments
 *
 * @return list<string> the fragments that no report contains
 */
function missing(array $reports, array $fragments): array
{
    return array_values(array_filter($fragments, static function (string $fragment) use ($reports): bool {
        foreach ($reports as $report) {
            if (str_contains($report, $fragment)) {
                return false;
            }
        }

        return true;
    }));
}

function commitMessageAccepted(string $config, string $message): bool
{
    $file = tempnam(sys_get_temp_dir(), 'msg');
    if ($file === false) {
        throw new RuntimeException('Cannot create a temporary file');
    }

    file_put_contents($file, $message . "\n");
    [$exitCode] = runTool('grumphp', ['git:commit-msg', '--config=' . $config, '--no-interaction', $file]);
    unlink($file);

    return $exitCode === 0;
}

$checks = new Checks();

foreach (['base' => 'base', 'symfony' => 'symfony'] as $set => $fixtures) {
    $reports = phpstanReports('config/phpstan/' . $set . '.neon', 'test/fixtures/' . $fixtures . '/good');
    $checks->add('phpstan ' . $set . ': good code gives no reports', $reports === [], implode(' | ', $reports));
}

$expected = [
    'disallowed.eval',
    'exec()',
    'var_dump()',
    'shade.dynamicInclude',
    'use DateTimeImmutable',
    'missingType.return',
    'follows optional',
    'shade.classNameAndOr',
    'shade.classLength',
    'shade.publicMethods',
    'shade.streamRewind',
];
$absent   = missing(phpstanReports('config/phpstan/base.neon', 'test/fixtures/base/bad'), $expected);
$checks->add('phpstan base: bad code gives the expected reports', $absent === [], 'missing: ' . implode(', ', $absent));

$expected = ['$_GET', 'echo', 'shade.routeRequirement', 'shade.routeOrder', 'shade.flushInListener'];
$absent   = missing(phpstanReports('config/phpstan/symfony.neon', 'test/fixtures/symfony/bad'), $expected);
$checks->add('phpstan symfony: bad code gives the expected reports', $absent === [], 'missing: ' . implode(', ', $absent));

[$exitCode, $output] = runTool('php-cs-fixer', ['check', '--config=test/php-cs-fixer.php', '--diff', 'test/fixtures/base/good', 'test/fixtures/symfony/good']);
$checks->add('php-cs-fixer: good code is in style', $exitCode === 0, $output);

[$exitCode] = runTool('php-cs-fixer', ['check', '--config=test/php-cs-fixer.php', 'test/fixtures/base/bad/Style.php']);
$checks->add('php-cs-fixer: bad style is reported', $exitCode !== 0, 'exit code ' . $exitCode);

$reports = phpcsReports('test/fixtures/drupal/good');
$checks->add('phpcs drupal: good code gives no reports', $reports === [], implode(' | ', $reports));

$absent = missing(phpcsReports('test/fixtures/drupal/bad'), ['Drupal.Semantics.FunctionT.NotLiteralString', 'Drupal.WhiteSpace.ScopeIndent']);
$checks->add('phpcs drupal: bad code gives the expected reports', $absent === [], 'missing: ' . implode(', ', $absent));

foreach (['test/grumphp.yml', 'test/grumphp-drupal.yml'] as $config) {
    $checks->add('grumphp ' . $config . ': ticket first is accepted', commitMessageAccepted($config, '[SHOP-12] Add discount to cart'));
    $checks->add('grumphp ' . $config . ': no ticket is refused', ! commitMessageAccepted($config, 'Add discount to cart'));
    $checks->add('grumphp ' . $config . ': conventional commit is refused', ! commitMessageAccepted($config, 'feat(cart): add discount'));
}

[$exitCode, $output] = preCommit('test/fixtures/twig/good/orders.html.twig');
$checks->add('grumphp pre-commit: Twig without |raw passes', $exitCode === 0, $output);

[$exitCode, $output] = preCommit('test/fixtures/twig/bad/order.html.twig');
$checks->add('grumphp pre-commit: |raw in Twig is refused', $exitCode !== 0 && str_contains($output, 'order.html.twig'), $output);

exit($checks->report());
