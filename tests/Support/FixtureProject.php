<?php declare(strict_types=1);

namespace SanderMuller\PhpstanPreset\Tests\Support;

use FilesystemIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;
use Symfony\Component\Process\PhpExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * A copy of a fixture under tests/Fixtures in a temporary directory, and the real PHPStan binary
 * of this package to run on it.
 */
final readonly class FixtureProject
{
    private function __construct(
        public string $root,
    ) {}

    /**
     * With $vendor, the copy gets a vendor link to this package's vendor directory, as a real
     * package has: Larastan boots a package through Testbench, which reads vendor/autoload.php.
     */
    public static function create(string $fixture, bool $vendor = false): self
    {
        $root = PresetHarness::temporaryRoot();
        self::copy(__DIR__ . '/../Fixtures/' . $fixture, $root);

        if ($vendor) {
            symlink(dirname(__DIR__, 2) . '/vendor', $root . '/vendor');
        }

        return new self($root);
    }

    /**
     * Writes phpstan.php: the Preset import, then $body.
     */
    public function writeConfig(string $body): void
    {
        file_put_contents(
            $this->root . '/phpstan.php',
            "<?php declare(strict_types=1);\n\nuse SanderMuller\\PhpstanPreset\\Preset;\n\n" . $body . "\n",
        );
    }

    /**
     * Runs "phpstan analyse -c phpstan.php" with the JSON error format.
     *
     * @return array{exit: int, errors: list<string>, messages: list<string>, output: string}
     */
    public function analyse(): array
    {
        $process = $this->run(['analyse', '-c', 'phpstan.php', '--error-format=json', '--no-progress']);
        $result = json_decode($process->getOutput(), associative: true);
        $messages = [];

        foreach (is_array($result) && is_array($result['files'] ?? null) ? $result['files'] : [] as $path => $file) {
            foreach (is_array($file) && is_array($file['messages'] ?? null) ? $file['messages'] : [] as $message) {
                $messages[] = sprintf(
                    '%s: %s [%s]',
                    substr((string) $path, strlen($this->root) + 1),
                    is_array($message) && is_string($message['message'] ?? null) ? $message['message'] : '?',
                    is_array($message) && is_string($message['identifier'] ?? null) ? $message['identifier'] : '?',
                );
            }
        }

        $errors = is_array($result) && is_array($result['errors'] ?? null) ? $result['errors'] : [];

        return [
            'exit' => (int) $process->getExitCode(),
            'errors' => array_values(array_map(strval(...), array_filter($errors, is_string(...)))),
            'messages' => $messages,
            'output' => $process->getOutput() . $process->getErrorOutput(),
        ];
    }

    /**
     * PAO_DISABLE keeps laravel/pao from replacing the output when an AI agent runs the tests.
     *
     * @param list<string> $arguments
     */
    public function run(array $arguments): Process
    {
        $process = new Process(
            [(string) new PhpExecutableFinder()->find(), dirname(__DIR__, 2) . '/vendor/bin/phpstan', ...$arguments],
            $this->root,
            ['PAO_DISABLE' => '1'],
            timeout: 300,
        );
        $process->run();

        return $process;
    }

    public function remove(): void
    {
        PresetHarness::remove($this->root);
    }

    private static function copy(string $source, string $target): void
    {
        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($items as $item) {
            assert($item instanceof SplFileInfo);
            $destination = $target . '/' . substr($item->getPathname(), strlen($source) + 1);

            if ($item->isDir()) {
                mkdir($destination, 0o777, true);

                continue;
            }

            copy($item->getPathname(), $destination);
        }
    }
}
