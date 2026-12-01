<?php

declare(strict_types = 1);

/**
 * Runs a command (for example `vendor/bin/pest --coverage`) with TurboCov as the only coverage engine.
 *
 * The parent PHP keeps its own configuration. Only the child process gets a private ini file that
 * loads TurboCov in its PCOV compatibility mode. PHP_BINARY children (ParaTest workers, subprocesses)
 * read the same ini file through PHPRC, so every worker measures with TurboCov.
 *
 * The command never starts when the engine is missing, is not TurboCov, is switched off, or collects no data.
 * Usage: php scripts/run-with-turbocov.php <script> [arguments...]
 */

const COVERAGE_ENGINE_ERROR = 1;

$root = dirname(__DIR__);
$buildDirectory = $root . '/build/turbocov';
$extensionOverride = getenv('TURBOCOV_EXTENSION');
$extension = realpath($extensionOverride !== false && $extensionOverride !== '' ? $extensionOverride : $buildDirectory . '/turbocov.so');

if ($extension === false || $argc < 2) {
    fwrite(STDERR, 'TurboCov is not installed. Run "composer coverage:install" and use: php scripts/run-with-turbocov.php <script> [arguments]' . PHP_EOL);
    exit(COVERAGE_ENGINE_ERROR);
}

/** @var array{version: string} $manifest */
$manifest = json_decode((string) file_get_contents(__DIR__ . '/turbocov.json'), true, flags: JSON_THROW_ON_ERROR);

$configurationFiles = array_filter([
    php_ini_loaded_file(),
    ...preg_split('/,\s*/', trim(php_ini_scanned_files() ?: '')) ?: [],
]);
$configuration = '';

foreach (array_unique($configurationFiles) as $file) {
    $contents = file_get_contents($file);

    if ($contents === false) {
        fwrite(STDERR, 'Cannot read the active PHP configuration: ' . $file . PHP_EOL);
        exit(COVERAGE_ENGINE_ERROR);
    }

    // PCOV, Xdebug and any other TurboCov build must not be loaded beside the pinned TurboCov module.
    $configuration .= preg_replace('/^\h*(?:zend_)?extension\h*=\h*[^\r\n]*(?:pcov|xdebug|turbocov)[^\r\n]*$/mi', '', $contents) . PHP_EOL;
}

$quoteIni = static fn (string $value): string => '"' . addcslashes($value, '\\"') . '"';
$configuration .= PHP_EOL . '[PHP]' . PHP_EOL
    . 'extension=' . $quoteIni($extension) . PHP_EOL
    . 'zend.assertions=1' . PHP_EOL
    . 'opcache.enable_cli=0' . PHP_EOL
    . 'pcov.enabled=1' . PHP_EOL
    . 'pcov.directory=' . $quoteIni($root . '/src') . PHP_EOL;

$runtimeDirectory = $buildDirectory . '/runtime';

if (!is_dir($runtimeDirectory) && !mkdir($runtimeDirectory, 0700, recursive: true) && !is_dir($runtimeDirectory)) {
    fwrite(STDERR, 'Cannot create the private coverage runtime directory.' . PHP_EOL);
    exit(COVERAGE_ENGINE_ERROR);
}

$ini = $runtimeDirectory . '/' . hash('sha256', $configuration) . '.ini';

if (!is_file($ini)) {
    $temporary = tempnam($runtimeDirectory, 'php-');

    if ($temporary === false || file_put_contents($temporary, $configuration) === false || !chmod($temporary, 0600) || !rename($temporary, $ini)) {
        fwrite(STDERR, 'Cannot write the private coverage php.ini.' . PHP_EOL);
        exit(COVERAGE_ENGINE_ERROR);
    }
}

putenv('PHPRC=' . $ini);
putenv('PHP_INI_SCAN_DIR=/dev/null');
putenv('HERD_PHP_85_INI_SCAN_DIR=/dev/null');

// The probe measures a real file, so a loaded but non-collecting extension fails here, before the suite starts.
$probeDirectory = $buildDirectory . '/probe';

if (!is_dir($probeDirectory) && !mkdir($probeDirectory, 0700, recursive: true) && !is_dir($probeDirectory)) {
    fwrite(STDERR, 'Cannot create the coverage probe directory.' . PHP_EOL);
    exit(COVERAGE_ENGINE_ERROR);
}

$probeFile = tempnam($probeDirectory, 'probe-');

if ($probeFile === false) {
    fwrite(STDERR, 'Cannot create the coverage probe file.' . PHP_EOL);
    exit(COVERAGE_ENGINE_ERROR);
}

file_put_contents($probeFile, <<<'PROBE'
<?php

function turbocovProbe(bool $takeBranch): int
{
    if ($takeBranch) {
        return 1;
    }

    return 2;
}
PROBE);

$probeCheck = <<<'PHP'
[$file, $expectedVersion, $strictVersion] = [$argv[1], $argv[2], $argv[3] === '1'];

if (extension_loaded('xdebug') || !extension_loaded('pcov') || !function_exists('pcov\\get_status') || !(new ReflectionFunction('pcov\\get_status'))->isInternal()) {
    fwrite(STDERR, "The coverage run must load TurboCov in its PCOV compatibility mode and nothing else (no PCOV, no Xdebug).\n");
    exit(1);
}

if ($strictVersion && phpversion('pcov') !== $expectedVersion) {
    fwrite(STDERR, 'Expected TurboCov ' . $expectedVersion . ', loaded ' . phpversion('pcov') . ".\n");
    exit(1);
}

$status = pcov\get_status();

if ($status['disabled_reason'] !== null) {
    fwrite(STDERR, 'TurboCov cannot collect coverage: ' . $status['disabled_reason'] . "\n");
    exit(1);
}

require $file;

pcov\clear();
pcov\start();
turbocovProbe(true);
pcov\stop();

$lines = pcov\collect(pcov\inclusive, [$file])[$file] ?? [];

if (($lines[6] ?? null) !== 1 || !array_key_exists(9, $lines) || $lines[9] === 1) {
    fwrite(STDERR, "TurboCov loaded, but it did not report the expected executed and unexecuted lines of the probe file.\n");
    exit(1);
}

fwrite(STDERR, 'TurboCov ' . phpversion('pcov') . ' (PCOV compatibility mode), probe lines verified' . PHP_EOL);
PHP;

$probe = proc_open(
    [PHP_BINARY, '-d', 'pcov.directory=' . $probeDirectory, '-r', $probeCheck, '--', $probeFile, $manifest['version'], $extensionOverride === false || $extensionOverride === '' ? '1' : '0'],
    [STDIN, STDOUT, STDERR],
    $pipes,
);
$probeExit = is_resource($probe) ? proc_close($probe) : COVERAGE_ENGINE_ERROR;
unlink($probeFile);

if ($probeExit !== 0) {
    exit(COVERAGE_ENGINE_ERROR);
}

pcntl_exec(PHP_BINARY, array_slice($argv, 1));
fwrite(STDERR, 'Cannot start the coverage process.' . PHP_EOL);
exit(COVERAGE_ENGINE_ERROR);
