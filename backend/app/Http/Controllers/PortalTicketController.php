<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketMessage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * The customer-facing half of the ticket API — deliberately a separate controller from
 * TicketController rather than a shared one with extra branches, since the two have almost
 * nothing in common: no permission checks (a customer's own identity *is* the scope), no
 * priority/assignment/department control, and internal_note messages must never reach here.
 */
class PortalTicketController extends Controller
{
    /**
     * For the "new ticket" form's category picker — every category in the org is offered, since
     * there's no "customer-visible" flag on categories to filter by.
     */
    public function listCategories(Request $request): JsonResponse
    {
        $categories = $this->currentOrganization($request)->categories()->orderBy('order')->get();

        return response()->json(['data' => $categories->map($this->formatCategory(...))->all()]);
    }

    public function listTickets(Request $request): JsonResponse
    {
        $customer = $request->user('customer');

        $tickets = $customer->tickets()
            ->with('category')
            ->latest('created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($tickets->through($this->formatTicket(...))->toArray());
    }

    public function createTicket(Request $request): JsonResponse
    {
        $customer = $request->user('customer');
        $organization = $this->currentOrganization($request);

        $validated = $request->validate([
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'category_id' => [
                'nullable',
                Rule::exists('categories', 'id')->where('organization_id', $organization->id),
            ],
        ]);

        $ticket = DB::transaction(function () use ($validated, $organization, $customer) {
            $ticket = Ticket::create([
                'organization_id' => $organization->id,
                'number' => $organization->allocateNextTicketNumber(),
                'customer_id' => $customer->id,
                'category_id' => $validated['category_id'] ?? null,
                'subject' => $validated['subject'],
                'status' => 'open',
                'priority' => 'medium',
                'source' => 'portal',
            ]);

            $ticket->messages()->create([
                'customer_id' => $customer->id,
                'type' => 'reply',
                'body' => $validated['body'],
            ]);

            return $ticket;
        });

        $ticket->load(['category', 'messages.customer', 'messages.user']);

        return $this->respond($this->formatTicket($ticket, withMessages: true), 201);
    }

    public function showTicket(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureOwnedByCustomer($request, $ticket);

        // internal_note is staff-only — a customer must never see those, regardless of status.
        $ticket->load([
            'category',
            'messages' => fn ($query) => $query->where('type', 'reply')->orderBy('created_at'),
            'messages.customer',
            'messages.user',
        ]);

        return $this->respond($this->formatTicket($ticket, withMessages: true));
    }

    public function createTicketMessage(Request $request, Ticket $ticket): JsonResponse
    {
        $this->ensureOwnedByCustomer($request, $ticket);

        $validated = $request->validate(['body' => ['required', 'string']]);

        $message = $ticket->messages()->create([
            'customer_id' => $request->user('customer')->id,
            'type' => 'reply',
            'body' => $validated['body'],
        ]);

        return $this->respond($this->formatTicketMessage($message->load('customer')), 201);
    }

    /**
     * A ticket belonging to another customer (or another organization entirely) must 404, not
     * 403 — same reasoning as TicketController's cross-organization check: its existence is
     * itself data the requester has no right to learn.
     */
    private function ensureOwnedByCustomer(Request $request, Ticket $ticket): void
    {
        if ($ticket->customer_id !== $request->user('customer')->id) {
            throw new HttpException(404, 'Ticket not found.');
        }
    }

    private function formatTicket(Ticket $ticket, bool $withMessages = false): array
    {
        return [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'category' => $ticket->relationLoaded('category') && $ticket->category
                ? $this->formatCategory($ticket->category) : null,
            'messages' => $withMessages && $ticket->relationLoaded('messages')
                ? $ticket->messages->map($this->formatTicketMessage(...))->all()
                : null,
            'created_at' => $ticket->created_at,
            'updated_at' => $ticket->updated_at,
        ];
    }

    private function formatTicketMessage(TicketMessage $message): array
    {
        return [
            'id' => $message->id,
            'body' => $message->body,
            'author' => $message->user_id
                ? ['type' => 'agent', 'name' => $message->relationLoaded('user') ? $message->user?->name : null]
                : ['type' => 'customer', 'name' => $message->relationLoaded('customer') ? $message->customer?->name : null],
            'created_at' => $message->created_at,
        ];
    }

    private function formatCategory(Category $category): array
    {
        return ['id' => $category->id, 'name' => $category->name, 'color' => $category->color];
    }
}
