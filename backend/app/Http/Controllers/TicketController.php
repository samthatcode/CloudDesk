<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTicketMessageRequest;
use App\Http\Requests\StoreTicketRequest;
use App\Http\Requests\UpdateTicketRequest;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Department;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\HttpException;

class TicketController extends Controller
{
    public function listTickets(Request $request): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);

        $organization = $this->currentOrganization($request);

        $tickets = $organization->tickets()
            ->with(['customer', 'department', 'category', 'assignee', 'tags'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')))
            ->when($request->filled('priority'), fn ($q) => $q->where('priority', $request->string('priority')))
            ->when($request->filled('department_id'), fn ($q) => $q->where('department_id', $request->integer('department_id')))
            ->when($request->filled('category_id'), fn ($q) => $q->where('category_id', $request->integer('category_id')))
            ->when($request->filled('assigned_to'), fn ($q) => $q->where('assigned_to', $request->integer('assigned_to')))
            ->when($request->filled('search'), function ($q) use ($request) {
                $search = $request->string('search');
                $q->where(function ($q) use ($search) {
                    $q->where('subject', 'like', "%{$search}%")
                        ->orWhereHas('customer', fn ($q) => $q->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->paginate($request->integer('per_page', 20));

        return response()->json($tickets->through($this->formatTicket(...))->toArray());
    }

    public function createTicket(StoreTicketRequest $request): JsonResponse
    {
        $organization = $this->currentOrganization($request);

        $ticket = DB::transaction(function () use ($request, $organization) {
            $ticket = Ticket::create([
                'organization_id' => $organization->id,
                'number' => $organization->allocateNextTicketNumber(),
                'customer_id' => $request->validated('customer_id'),
                'department_id' => $request->validated('department_id'),
                'category_id' => $request->validated('category_id'),
                'subject' => $request->validated('subject'),
                'status' => 'open',
                'priority' => $request->validated('priority', 'medium'),
                'source' => $request->validated('source', 'portal'),
            ]);

            if ($request->filled('tag_ids')) {
                $ticket->tags()->sync($request->validated('tag_ids'));
            }

            $ticket->messages()->create([
                'user_id' => $request->user()->id,
                'type' => 'reply',
                'body' => $request->validated('body'),
            ]);

            return $ticket;
        });

        $ticket->load(['customer', 'department', 'category', 'assignee', 'tags', 'messages.user', 'messages.customer']);

        return $this->respond($this->formatTicket($ticket), 201);
    }

    public function showTicket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($request->user()->can('tickets.view'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $ticket);

        $ticket->load(['customer', 'department', 'category', 'assignee', 'tags', 'messages.user', 'messages.customer']);

        return $this->respond($this->formatTicket($ticket));
    }

    public function updateTicket(UpdateTicketRequest $request, Ticket $ticket): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $ticket);

        $ticket->fill($request->safe()->except('tag_ids'));

        if ($ticket->isDirty('status')) {
            match ($ticket->status) {
                'resolved' => $ticket->resolved_at ??= now(),
                'closed' => $ticket->closed_at ??= now(),
                default => null,
            };
        }

        $ticket->save();

        if ($request->has('tag_ids')) {
            $ticket->tags()->sync($request->validated('tag_ids'));
        }

        $ticket->load(['customer', 'department', 'category', 'assignee', 'tags']);

        return $this->respond($this->formatTicket($ticket));
    }

    public function deleteTicket(Request $request, Ticket $ticket): JsonResponse
    {
        abort_unless($request->user()->can('tickets.delete'), 403);
        $this->ensureBelongsToCurrentOrganization($request, $ticket);

        $ticket->delete();

        return response()->json(status: 204);
    }

    /**
     * Append a reply or internal note to the ticket's conversation.
     */
    public function createTicketMessage(StoreTicketMessageRequest $request, Ticket $ticket): JsonResponse
    {
        $this->ensureBelongsToCurrentOrganization($request, $ticket);

        $message = $ticket->messages()->create([
            'user_id' => $request->user()->id,
            'type' => $request->validated('type'),
            'body' => $request->validated('body'),
        ]);

        if ($request->validated('type') === 'reply' && ! $ticket->first_response_at) {
            $ticket->update(['first_response_at' => now()]);
        }

        return $this->respond($this->formatTicketMessage($message->load(['user', 'customer'])), 201);
    }

    /**
     * A ticket from another organization must 404, not 403 — existence itself is tenant data.
     */
    private function ensureBelongsToCurrentOrganization(Request $request, Ticket $ticket): void
    {
        if ($ticket->organization_id !== $this->currentOrganization($request)->id) {
            throw new HttpException(404, 'Ticket not found.');
        }
    }

    private function formatTicket(Ticket $ticket): array
    {
        return [
            'id' => $ticket->id,
            'number' => $ticket->number,
            'subject' => $ticket->subject,
            'status' => $ticket->status,
            'priority' => $ticket->priority,
            'source' => $ticket->source,
            'customer' => $ticket->relationLoaded('customer') && $ticket->customer
                ? $this->formatCustomer($ticket->customer) : null,
            'department' => $ticket->relationLoaded('department') && $ticket->department
                ? $this->formatDepartment($ticket->department) : null,
            'category' => $ticket->relationLoaded('category') && $ticket->category
                ? $this->formatCategory($ticket->category) : null,
            'assignee' => $ticket->relationLoaded('assignee') && $ticket->assignee
                ? $this->formatUserSummary($ticket->assignee) : null,
            'tags' => $ticket->relationLoaded('tags')
                ? $ticket->tags->map(fn ($tag) => ['id' => $tag->id, 'name' => $tag->name, 'color' => $tag->color])->all()
                : [],
            'messages' => $ticket->relationLoaded('messages')
                ? $ticket->messages->map($this->formatTicketMessage(...))->all()
                : [],
            'first_response_at' => $ticket->first_response_at,
            'resolved_at' => $ticket->resolved_at,
            'closed_at' => $ticket->closed_at,
            'due_at' => $ticket->due_at,
            'created_at' => $ticket->created_at,
            'updated_at' => $ticket->updated_at,
        ];
    }

    private function formatTicketMessage(TicketMessage $message): array
    {
        return [
            'id' => $message->id,
            'type' => $message->type,
            'body' => $message->body,
            'author' => $message->user_id
                ? ['type' => 'agent', 'id' => $message->user_id, 'name' => $message->relationLoaded('user') ? $message->user?->name : null]
                : ['type' => 'customer', 'id' => $message->customer_id, 'name' => $message->relationLoaded('customer') ? $message->customer?->name : null],
            'created_at' => $message->created_at,
        ];
    }

    private function formatCustomer(Customer $customer): array
    {
        return ['id' => $customer->id, 'name' => $customer->name, 'email' => $customer->email, 'company' => $customer->company];
    }

    private function formatDepartment(Department $department): array
    {
        return ['id' => $department->id, 'name' => $department->name];
    }

    private function formatCategory(Category $category): array
    {
        return ['id' => $category->id, 'name' => $category->name, 'color' => $category->color];
    }

    private function formatUserSummary(User $user): array
    {
        return ['id' => $user->id, 'name' => $user->name];
    }
}
