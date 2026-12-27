<?php

namespace App\Http\Controllers;

use App\Support\DeployRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * GitHub calls this after every push. The deployment itself runs from the scheduler, because GitHub stops waiting
 * after ten seconds and a web request can be cut off halfway.
 */
class DeployWebhookController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($this->isSignedByGitHub($request), 403);

        if ($request->header('X-GitHub-Event') === 'ping') {
            return response()->json(['message' => 'The webhook works.']);
        }

        abort_unless($request->isJson(), 415, 'Set the content type of the webhook to application/json.');

        if ($request->header('X-GitHub-Event') !== 'push' || $request->json('ref') !== 'refs/heads/'.config('deploy.branch')) {
            return response()->json(['message' => 'Nothing to deploy.']);
        }

        DeployRequest::add();

        return response()->json(['message' => 'The deployment starts within a minute.'], 202);
    }

    private function isSignedByGitHub(Request $request): bool
    {
        $secret = config('deploy.webhook_secret');

        return filled($secret) && hash_equals(
            'sha256='.hash_hmac('sha256', $request->getContent(), $secret),
            (string) $request->header('X-Hub-Signature-256'),
        );
    }
}
