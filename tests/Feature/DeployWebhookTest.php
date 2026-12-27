<?php

namespace Tests\Feature;

use App\Support\DeployRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class DeployWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'a-long-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config(['deploy.webhook_secret' => self::SECRET, 'deploy.branch' => 'main']);
        Storage::fake('local');
        Process::fake();
    }

    private function push(string $ref = 'refs/heads/main', string $event = 'push', ?string $secret = self::SECRET, string $type = 'application/json'): TestResponse
    {
        $body = json_encode(['ref' => $ref]);

        return $this->call('POST', '/deploy', server: array_filter([
            'CONTENT_TYPE' => $type,
            'HTTP_X_GITHUB_EVENT' => $event,
            'HTTP_X_HUB_SIGNATURE_256' => $secret === null ? null : 'sha256='.hash_hmac('sha256', $body, $secret),
        ]), content: $body);
    }

    public function test_push_to_the_live_branch_asks_for_a_deployment_without_running_it(): void
    {
        $this->push()->assertAccepted();

        $this->assertTrue(DeployRequest::isWaiting());
        Process::assertNothingRan();
    }

    public function test_requests_that_github_did_not_sign_are_refused(): void
    {
        $this->push(secret: null)->assertForbidden();
        $this->push(secret: 'wrong')->assertForbidden();

        config(['deploy.webhook_secret' => '']);
        $this->push(secret: '')->assertForbidden();

        $this->get('/deploy')->assertStatus(405);
        $this->assertFalse(DeployRequest::isWaiting());
    }

    public function test_other_branches_and_events_deploy_nothing(): void
    {
        $this->push(ref: 'refs/heads/feature')->assertOk();
        $this->push(ref: 'refs/tags/main')->assertOk();
        $this->push(event: 'issues')->assertOk();
        $this->push(event: 'ping')->assertOk()->assertJson(['message' => 'The webhook works.']);
        $this->push(type: 'application/x-www-form-urlencoded')->assertStatus(415);

        $this->assertFalse(DeployRequest::isWaiting());
    }

    public function test_push_during_a_deployment_is_kept(): void
    {
        $this->app->maintenanceMode()->activate(['status' => 503]);

        try {
            $this->get('/')->assertServiceUnavailable();
            $this->push()->assertAccepted();
        } finally {
            Artisan::call('up');
        }

        $this->assertTrue(DeployRequest::isWaiting());
    }
}
