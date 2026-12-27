<?php

namespace Tests\Feature;

use App\Support\DeployRequest;
use Illuminate\Http\Client\Request;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DeployCommandTest extends TestCase
{
    private const STEPS = ['git status', 'git rev-parse', 'git fetch', 'git log', 'artisan down', 'git merge', 'composer install', 'artisan migrate', 'artisan optimize', 'artisan queue:restart', 'artisan up'];

    private const RESTORE = ['git reset', 'composer install', 'artisan optimize', 'artisan queue:restart', 'artisan up'];

    /** @var list<string> */
    private array $ran = [];

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'deploy.branch' => 'main',
            'deploy.composer' => 'composer',
            'deploy.telegram' => ['bot_token' => '123:bot-token', 'chat_id' => '42'],
        ]);
        Storage::fake('local');
        Http::preventStrayRequests();
    }

    /**
     * @param  array<string, string>  $outputs  Output by step.
     */
    private function fakeSteps(array $outputs = [], ?string $failing = null): void
    {
        $outputs += ['git rev-parse' => 'old-commit', 'git log' => 'abc123 Add player (Rahim)', 'git ls-remote' => "old-commit\trefs/heads/main"];

        Process::fake(function (PendingProcess $process) use ($outputs, $failing) {
            $words = array_values(array_filter($process->command, fn (string $word): bool => ! in_array($word, [PHP_BINARY, '-c', 'core.fileMode=false'], true)));
            $step = basename($words[0]).' '.$words[1];
            $this->ran[] = $step;

            return $step === $failing
                ? Process::result(output: 'Broken: token 123:bot-token', exitCode: 1)
                : Process::result($outputs[$step] ?? '');
        });
    }

    private function fakeTelegram(int $status = 200): void
    {
        Http::fake(['api.telegram.org/*' => Http::response(['ok' => $status === 200, 'description' => 'Unauthorized'], $status)]);
    }

    private function assertTelegramGot(string ...$parts): void
    {
        Http::assertSent(function (Request $request) use ($parts): bool {
            foreach ($parts as $part) {
                if (! str_contains($request['text'], $part)) {
                    return false;
                }
            }

            return $request->url() === 'https://api.telegram.org/bot123:bot-token/sendMessage' && $request['chat_id'] === '42';
        });
    }

    public function test_new_code_goes_live_step_by_step_and_telegram_is_told(): void
    {
        $this->fakeSteps();
        $this->fakeTelegram();
        DeployRequest::add();

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertSame([...self::STEPS, 'git ls-remote', 'git rev-parse'], $this->ran);
        $this->assertFalse(DeployRequest::isWaiting());
        $this->assertTelegramGot('Deployment started', 'abc123 Add player (Rahim)');
        $this->assertTelegramGot('Deployment finished', 'abc123 Add player (Rahim)');
        Process::assertRan(fn (PendingProcess $process): bool => in_array('--no-dev', $process->command, true));
    }

    #[DataProvider('stepsAfterClosingTheSite')]
    public function test_failed_step_brings_the_previous_version_back(string $failing): void
    {
        $this->fakeSteps(failing: $failing);
        $this->fakeTelegram();

        $this->artisan('app:deploy')->assertFailed();

        $this->assertSame(self::RESTORE, array_slice($this->ran, array_search($failing, $this->ran, true) + 1));
        Process::assertRan(['git', 'reset', '--hard', 'old-commit']);
        $this->assertTelegramGot('Deployment failed', 'Broken: token ***');
        Http::assertNotSent(fn (Request $request): bool => str_contains($request['text'], 'bot-token'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function stepsAfterClosingTheSite(): array
    {
        return [
            'code' => ['git merge'],
            'packages' => ['composer install'],
            'database' => ['artisan migrate'],
            'caches' => ['artisan optimize'],
            'queue' => ['artisan queue:restart'],
            'opening' => ['artisan up'],
        ];
    }

    public function test_owner_is_warned_when_the_previous_version_could_not_be_restored(): void
    {
        $this->fakeSteps(failing: 'composer install');
        $this->fakeTelegram();

        $this->artisan('app:deploy')->assertFailed();

        $this->assertTelegramGot('Deployment failed', 'check the server now');
        $this->assertSame('artisan up', end($this->ran));
    }

    public function test_site_stays_untouched_when_files_were_edited_on_the_server(): void
    {
        $this->fakeSteps(['git status' => 'M config/app.php']);
        $this->fakeTelegram();

        $this->artisan('app:deploy')->assertFailed();

        $this->assertSame(['git status'], $this->ran);
        $this->assertTelegramGot('Deployment failed', 'config/app.php', 'Nothing was changed');
    }

    public function test_deployment_goes_on_when_telegram_refuses(): void
    {
        $this->fakeSteps();
        $this->fakeTelegram(401);

        $this->artisan('app:deploy')->expectsOutputToContain('Unauthorized')->assertSuccessful();

        $this->assertContains('artisan up', $this->ran);
    }

    public function test_push_that_arrived_meanwhile_is_deployed_next(): void
    {
        $this->fakeSteps(['git ls-remote' => "newer-commit\trefs/heads/main"]);
        $this->fakeTelegram();

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertTrue(DeployRequest::isWaiting());
    }

    public function test_second_deployment_waits_for_the_first(): void
    {
        $this->fakeSteps();
        DeployRequest::add();
        $lock = fopen(storage_path('app/private/deploy.lock'), 'c');
        flock($lock, LOCK_EX);

        $this->artisan('app:deploy')->assertSuccessful();

        $this->assertSame([], $this->ran);
        $this->assertTrue(DeployRequest::isWaiting());
        fclose($lock);
    }

    public function test_telegram_can_be_tested_without_deploying(): void
    {
        $this->fakeSteps();
        $this->fakeTelegram();

        $this->artisan('app:deploy --test-telegram')->assertSuccessful();

        $this->assertSame([], $this->ran);
        $this->assertTelegramGot('Telegram messages work');
    }
}
