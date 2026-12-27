<?php

namespace App\Http\Controllers\Support;

use App\Actions\PostSupportMessage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\OpenTicketRequest;
use App\Http\Requests\Support\PostMessageRequest;
use App\Http\Resources\SupportMessageResource;
use App\Http\Resources\SupportTicketResource;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The tickets of a reseller, an ISP or a user. Every lookup starts from the signed-in user, so nobody can reach
 * another user's tickets.
 */
class TicketController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('support/index', [
            'tickets' => SupportTicketResource::collection(
                $request->user()->supportTickets()->latest('last_message_at')->latest('id')->paginate(15),
            ),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('support/create');
    }

    public function store(OpenTicketRequest $request, PostSupportMessage $postSupportMessage): RedirectResponse
    {
        $ticket = new SupportTicket($request->safe()->only('subject'));
        $ticket->user()->associate($request->user());
        $postSupportMessage->handle($ticket, $request->user(), $request->validated('body'), $request->file('images') ?? []);

        return to_route('support.show', $ticket)->with('success', "Ticket #{$ticket->id} has been opened. We will answer as soon as possible.");
    }

    public function show(Request $request, int $ticket): Response
    {
        $ticket = $request->user()->supportTickets()->findOrFail($ticket);

        return Inertia::render('support/show', [
            'ticket' => SupportTicketResource::make($ticket)->resolve($request),
            'messages' => SupportMessageResource::collection($ticket->messages()->with(['sender', 'images'])->oldest('id')->get())->resolve($request),
        ]);
    }

    public function reply(PostMessageRequest $request, PostSupportMessage $postSupportMessage, int $ticket): RedirectResponse
    {
        $ticket = $request->user()->supportTickets()->findOrFail($ticket);

        if ($ticket->isClosed()) {
            return back()->with('error', 'This ticket is closed. Please open a new one.');
        }

        $postSupportMessage->handle($ticket, $request->user(), $request->validated('body'), $request->file('images') ?? []);

        return back()->with('success', 'Your reply has been sent.');
    }
}
