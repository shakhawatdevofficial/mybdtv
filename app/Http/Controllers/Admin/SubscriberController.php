<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SubscriberStatus;
use App\Http\Controllers\Controller;
use App\Models\Subscriber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Inertia\Inertia;
use Inertia\Response;

class SubscriberController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        $search = $request->string('search')->trim()->limit(100, '')->toString();
        $status = $request->enum('status', SubscriberStatus::class);

        $subscribers = Subscriber::query()
            ->when($search !== '', fn ($query) => $query->whereRaw("email like ? escape '!'", [preg_replace('/[!%_]/', '!$0', $search).'%']))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        if ($subscribers->isEmpty() && $subscribers->currentPage() > 1) {
            return redirect($subscribers->url($subscribers->lastPage()))->with($request->session()->only(['success', 'error']));
        }

        return Inertia::render('admin/subscribers', [
            'subscribers' => JsonResource::collection($subscribers->through(fn (Subscriber $subscriber): array => [
                'id' => $subscriber->id,
                'email' => $subscriber->email,
                'status' => $subscriber->status->value,
                'status_label' => $subscriber->status->label(),
                'joined_at' => $subscriber->created_at->format('d M Y'),
            ])),
            'filters' => ['search' => $search, 'status' => $status->value ?? ''],
            'statuses' => SubscriberStatus::options(),
        ]);
    }

    public function destroy(Subscriber $subscriber): RedirectResponse
    {
        $subscriber->delete();

        return back()->with('success', "{$subscriber->email} has been deleted from the list.");
    }
}
