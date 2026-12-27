<?php

namespace App\Http\Controllers\Admin;

use App\Actions\AnnounceTicketUpdate;
use App\Actions\PostSupportMessage;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Support\PostMessageRequest;
use App\Http\Resources\SupportMessageResource;
use App\Http\Resources\SupportTicketResource;
use App\Http\Resources\UserResource;
use App\Models\SupportImage;
use App\Models\SupportTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SupportTicketController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = $request->enum('status', TicketStatus::class);
        $role = $request->enum('role', UserRole::class);

        $tickets = SupportTicket::query()
            ->with('user:'.implode(',', UserResource::COLUMNS))
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($role, fn ($query) => $query->whereRelation('user', 'role', $role))
            ->mostUrgent()
            ->paginate(20)
            ->withQueryString();

        if ($tickets->isEmpty() && $tickets->currentPage() > 1) {
            return redirect($tickets->url($tickets->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('admin/support-tickets/index', [
            'tickets' => SupportTicketResource::collection($tickets),
            'filters' => ['search' => $search, 'status' => $status->value ?? '', 'role' => $role->value ?? ''],
            'statuses' => TicketStatus::options(),
            'roles' => array_values(array_filter(UserRole::options(), fn (array $role): bool => $role['value'] !== UserRole::Admin->value)),
        ]);
    }

    public function show(Request $request, SupportTicket $supportTicket): Response
    {
        $supportTicket->load('user');

        return Inertia::render('admin/support-tickets/show', [
            'ticket' => SupportTicketResource::make($supportTicket)->resolve($request),
            'messages' => SupportMessageResource::collection($supportTicket->messages()->with(['sender', 'images'])->oldest('id')->get())->resolve($request),
            'statuses' => TicketStatus::options(),
        ]);
    }

    public function reply(PostMessageRequest $request, SupportTicket $supportTicket, PostSupportMessage $postSupportMessage): RedirectResponse
    {
        if ($supportTicket->isClosed()) {
            return back()->with('error', 'This ticket is closed. Change its status to reply.');
        }

        $postSupportMessage->handle($supportTicket, $request->user(), $request->validated('body'), $request->file('images') ?? []);

        return back()->with('success', 'Your reply has been sent.');
    }

    public function updateStatus(Request $request, SupportTicket $supportTicket, AnnounceTicketUpdate $announceTicketUpdate): RedirectResponse
    {
        $request->validate(['status' => ['required', Rule::enum(TicketStatus::class)]]);
        $supportTicket->status = $request->enum('status', TicketStatus::class);

        if ($supportTicket->isDirty('status')) {
            $supportTicket->save();
            $announceTicketUpdate->statusChanged($supportTicket);
        }

        return back()->with('success', "Ticket #{$supportTicket->id} is now {$supportTicket->status->label()}.");
    }

    public function destroy(SupportTicket $supportTicket): RedirectResponse
    {
        $paths = SupportImage::pathsOf(['id' => $supportTicket->id]);
        $supportTicket->delete();
        SupportImage::deleteFiles($paths);

        return to_route('admin.support-tickets.index')->with('success', "Ticket #{$supportTicket->id} has been deleted.");
    }
}
