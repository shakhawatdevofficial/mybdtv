<?php

namespace App\Console\Commands;

use App\Support\DeployRequest;
use App\Support\TelegramClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\Process\ExecutableFinder;
use Throwable;

#[Signature('app:deploy {--test-telegram : Only send a test message to Telegram}')]
#[Description('Put the newest code from GitHub live and report to Telegram')]
class DeployCommand extends Command
{
    private const int STEP_TIMEOUT_SECONDS = 600;

    /** Shared hosting often leaves this folder out of the path that cron jobs get. */
    private const array COMPOSER_FOLDERS = ['/opt/cpanel/composer/bin', '/usr/local/bin'];

    public function handle(TelegramClient $telegram): int
    {
        if ($this->option('test-telegram')) {
            $problem = $telegram->send('✅ '.$this->site().': Telegram messages work.');
            $problem === null ? $this->info('The message was sent.') : $this->error($problem);

            return $problem === null ? self::SUCCESS : self::FAILURE;
        }

        $lock = fopen(storage_path('app/private/deploy.lock'), 'c');

        if (! flock($lock, LOCK_EX | LOCK_NB)) {
            $this->warn('Another deployment is running.');

            return self::SUCCESS;
        }

        try {
            DeployRequest::clear();

            return $this->deploy();
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    private function deploy(): int
    {
        $startedAt = now();
        $previous = null;
        $isDown = false;

        try {
            $branch = config('deploy.branch');
            $this->refuseLocalChanges();
            $current = $this->perform('Read the current version', ['git', 'rev-parse', 'HEAD']);
            $this->perform('Get the code from GitHub', ['git', 'fetch', 'origin', $branch]);
            $commit = $this->perform('Read the new version', ['git', 'log', '-1', '--format=%h %s (%an)', 'FETCH_HEAD']);

            $this->report("🚀 Deployment started\n{$this->site()}\n{$commit}");

            $this->perform('Show the maintenance page', $this->artisan('down', '--retry=30'));
            $isDown = true;
            $previous = $current;
            $this->perform('Update the code', ['git', 'merge', '--ff-only', 'FETCH_HEAD']);
            $this->perform('Install packages', $this->composerInstall());
            $this->perform('Update the database', $this->artisan('migrate', '--force'));
            $this->perform('Build the caches', $this->artisan('optimize'));
            $this->perform('Restart the queue', $this->artisan('queue:restart'));
            $this->perform('Open the site', $this->artisan('up'));
        } catch (Throwable $exception) {
            $outcome = match (true) {
                ! $isDown => 'Nothing was changed, the site runs as before.',
                $this->restore($previous) => 'The previous version is live again. Database changes that already ran were kept.',
                default => 'The previous version could not be fully restored. Please check the server now.',
            };

            $this->report("❌ Deployment failed\n{$this->site()}\n\n{$exception->getMessage()}\n\n{$outcome}");

            return self::FAILURE;
        }

        $this->report("✅ Deployment finished\n{$this->site()}\n{$commit}\nTime: ".(int) $startedAt->diffInSeconds(now()).' seconds');
        $this->catchUp($branch);

        return self::SUCCESS;
    }

    /**
     * Files edited on the server would be lost when a failed deployment is undone.
     */
    private function refuseLocalChanges(): void
    {
        $changes = $this->perform('Look for edited files', ['git', '-c', 'core.fileMode=false', 'status', '--porcelain', '--untracked-files=no']);

        if ($changes !== '') {
            throw new RuntimeException("These files were edited on the server. Undo or commit the edits first:\n".Str::limit($changes, 1000));
        }
    }

    /**
     * Go back to the previous version. Every step is tried, so that the site opens again even when one fails.
     */
    private function restore(string $commit): bool
    {
        $isRestored = true;

        foreach ([
            'Go back to the previous code' => ['git', 'reset', '--hard', $commit],
            'Install the previous packages' => $this->composerInstall(),
            'Build the previous caches' => $this->artisan('optimize'),
            'Restart the queue again' => $this->artisan('queue:restart'),
            'Open the site again' => $this->artisan('up'),
        ] as $step => $command) {
            try {
                $this->perform($step, $command);
            } catch (Throwable $exception) {
                $this->error($exception->getMessage());
                $isRestored = false;
            }
        }

        return $isRestored;
    }

    /**
     * GitHub does not repeat a webhook that arrived while packages were being replaced, so look for a newer push.
     */
    private function catchUp(string $branch): void
    {
        try {
            $newest = Str::before($this->perform('Look for a newer push', ['git', 'ls-remote', 'origin', "refs/heads/{$branch}"]), "\t");

            if ($newest !== '' && $newest !== $this->perform('Read the live version', ['git', 'rev-parse', 'HEAD'])) {
                DeployRequest::add();
            }
        } catch (RuntimeException $exception) {
            $this->warn($exception->getMessage());
        }
    }

    /**
     * Run one command and get its output.
     *
     * @param  list<string>  $command
     *
     * @throws RuntimeException with the step and the end of its output.
     */
    private function perform(string $step, array $command): string
    {
        $this->line("→ {$step}");

        try {
            $result = Process::path(base_path())
                ->timeout(self::STEP_TIMEOUT_SECONDS)
                ->env(['GIT_TERMINAL_PROMPT' => '0', 'COMPOSER_MEMORY_LIMIT' => '-1', 'NO_COLOR' => '1'])
                ->run($command);
        } catch (Throwable $exception) {
            throw new RuntimeException("Step: {$step}\n".class_basename($exception), previous: $exception);
        }

        if ($result->failed()) {
            // The wide spaces and dots that line up a terminal are unreadable on a phone.
            $output = preg_replace(['/\.{4,}/', '/[ \t]{2,}/', '/\s*\R\s*/'], ['…', ' ', "\n"], $result->output()."\n".$result->errorOutput());

            throw new RuntimeException("Step: {$step}\n".Str::substr(trim($output), -1500));
        }

        return trim($result->output());
    }

    /**
     * @return list<string>
     */
    private function artisan(string ...$arguments): array
    {
        return [PHP_BINARY, base_path('artisan'), ...$arguments, '--no-interaction', '--no-ansi'];
    }

    /**
     * Composer runs with the PHP of this command, because the server's default PHP can be an older version.
     *
     * @return list<string>
     */
    private function composerInstall(): array
    {
        $composer = config('deploy.composer') ?: (new ExecutableFinder)->find('composer', 'composer', self::COMPOSER_FOLDERS);
        $isPhpScript = is_file($composer) && preg_match('/\A(#!.*php|<\?php)/', (string) file_get_contents($composer, length: 100)) === 1;

        return [
            ...($isPhpScript ? [PHP_BINARY] : []),
            $composer, 'install', '--no-dev', '--optimize-autoloader', '--prefer-dist', '--no-interaction', '--no-progress', '--no-ansi',
        ];
    }

    /**
     * Tell the owner how it goes. A Telegram problem never stops a deployment.
     */
    private function report(string $message): void
    {
        $message = str_replace($this->secrets(), '***', $message);
        $this->line($message);

        $problem = app(TelegramClient::class)->send($message);

        if ($problem !== null) {
            $this->warn($problem);
        }
    }

    /**
     * Error output can repeat settings, and Telegram is not a place for passwords.
     *
     * @return list<string>
     */
    private function secrets(): array
    {
        return array_values(array_filter([
            config('app.key'),
            config('deploy.webhook_secret'),
            config('deploy.telegram.bot_token'),
            config('database.connections.'.config('database.default').'.password'),
        ], filled(...)));
    }

    private function site(): string
    {
        return config('app.name').' ('.config('app.url').')';
    }
}
