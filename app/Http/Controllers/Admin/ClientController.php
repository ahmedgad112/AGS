<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ClientSource;
use App\Enums\ClientStatus;
use App\Enums\ClientType;
use App\Enums\CommunicationType;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ClientRequest;
use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Client;
use App\Models\ClientCommunication;
use App\Models\Project;
use App\Services\AttachmentService;
use App\Services\AvatarService;
use App\Services\ClientService;
use App\Services\SpreadsheetExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ClientController extends Controller
{
    private const array DOCUMENT_TYPES = ['pdf', 'doc', 'docx', 'xlsx', 'png', 'jpg', 'jpeg', 'zip'];

    public function __construct(private ClientService $clients) {}

    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('admin/clients/Index', [
            'filters' => $filters,
            'options' => $this->options(),
            'clients' => $this->clients->filtered($filters)->paginate(20)->withQueryString()
                ->through(fn (Client $client): array => [
                    'id' => $client->id,
                    'code' => $client->code,
                    'name' => $client->name,
                    'company' => $client->company,
                    'email' => $client->email,
                    'type' => $client->type->value,
                    'status' => $client->status->value,
                ]),
            'can_login_as' => $request->user()->isSuperAdmin(),
        ]);
    }

    public function export(Request $request, SpreadsheetExporter $exporter): BinaryFileResponse
    {
        $columns = ['code', 'name', 'company', 'type', 'email', 'phone', 'whatsapp', 'country', 'city', 'status', 'source', 'registered_on'];
        $clients = $this->clients->filtered($this->filters($request))->lazy();

        return $exporter->download(
            'clients-'.now()->format('Y-m-d').'.xlsx',
            array_map(fn (string $column): string => __("messages.clients.columns.{$column}"), $columns),
            $clients->map(fn (Client $client): array => array_map(
                fn (string $column): string => (string) match ($column) {
                    'type' => __("messages.clients.types.{$client->type->value}"),
                    'status' => __("messages.clients.statuses.{$client->status->value}"),
                    'source' => $client->source ? __("messages.clients.sources.{$client->source->value}") : '',
                    'registered_on' => $client->registered_on->format('Y-m-d'),
                    default => $client->getAttribute($column),
                },
                $columns,
            )),
        );
    }

    public function create(): Response
    {
        return Inertia::render('admin/clients/Form', ['client' => null, 'options' => $this->options()]);
    }

    public function store(ClientRequest $request): RedirectResponse
    {
        $client = $this->clients->save(new Client, Arr::except($request->validated(), 'avatar'), $request->file('avatar'));

        return $this->saved($client);
    }

    public function edit(Client $client): Response
    {
        return Inertia::render('admin/clients/Form', [
            'options' => $this->options(),
            'client' => [
                ...$this->details($client),
                'notes' => $client->getAttribute('notes'),
            ],
        ]);
    }

    public function update(ClientRequest $request, Client $client): RedirectResponse
    {
        $this->clients->save($client, Arr::except($request->validated(), 'avatar'), $request->file('avatar'));

        return $this->saved($client);
    }

    public function show(Request $request, int $client): Response
    {
        $client = Client::withTrashed()->with(['user', 'attachments'])->findOrFail($client);

        return Inertia::render('admin/clients/Show', [
            'client' => [
                ...$this->details($client),
                'notes' => $client->getAttribute('notes'),
                'archived' => $client->trashed(),
                'has_account' => $client->user !== null,
                'account_active' => $client->user?->is_active,
                'can_login_as' => $request->user()->isSuperAdmin(),
            ],
            'documents' => $client->attachments->map(fn (Attachment $file): array => ['id' => $file->id, 'name' => $file->original_name])->all(),
            'communications' => $client->communications()->with('user:id,name')->latest('occurred_at')->limit(50)->get()
                ->map(fn (ClientCommunication $item): array => [
                    'id' => $item->id,
                    'type' => $item->type->value,
                    'summary' => $item->summary,
                    'occurred_at' => $item->occurred_at->toIso8601String(),
                    'user' => $item->user?->name,
                ]),
            'projects' => Project::visibleTo($request->user())->where('client_id', $client->id)->latest('id')->get()
                ->map(fn (Project $project): array => [
                    'id' => $project->id,
                    'name' => $project->name,
                    'status' => $project->status->value,
                    'progress' => $project->progress,
                ]),
            'communicationTypes' => array_column(CommunicationType::cases(), 'value'),
            'activity' => AuditLog::with('user:id,name')
                ->where('auditable_type', $client->getMorphClass())->where('auditable_id', $client->id)
                ->latest('id')->limit(30)->get()
                ->map(fn (AuditLog $log): array => [
                    'id' => $log->id,
                    'event' => $log->event,
                    'user' => $log->user?->name,
                    'created_at' => $log->created_at->toIso8601String(),
                ]),
        ]);
    }

    public function destroy(Client $client): RedirectResponse
    {
        $this->clients->archive($client);
        $this->toast('archived');

        return to_route('admin.clients.index');
    }

    public function restore(int $client): RedirectResponse
    {
        Client::onlyTrashed()->findOrFail($client)->restore();
        $this->toast('restored');

        return back();
    }

    public function invite(Client $client): RedirectResponse
    {
        $this->clients->invite($client);
        $this->toast('invited');

        return back();
    }

    public function storeCommunication(Request $request, Client $client): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::enum(CommunicationType::class)],
            'summary' => ['required', 'string', 'max:5000'],
            'occurred_at' => ['required', 'date'],
        ]);

        $client->communications()->create([...$data, 'user_id' => $request->user()->id]);
        $this->toast('logged');

        return back();
    }

    public function storeDocument(Request $request, Client $client, AttachmentService $attachments): RedirectResponse
    {
        $request->validate([
            'document' => ['required', File::types(self::DOCUMENT_TYPES)->max('10mb'), 'extensions:'.implode(',', self::DOCUMENT_TYPES)],
        ]);

        $attachments->store($client, $request->file('document'), 'clients');
        $this->toast('uploaded');

        return back();
    }

    public function downloadDocument(Client $client, Attachment $attachment, AttachmentService $attachments): StreamedResponse
    {
        // The document must belong to the client named in the address.
        abort_unless($client->attachments()->whereKey($attachment->id)->exists(), 404);

        return $attachments->download($attachment);
    }

    public function avatar(int $client, AvatarService $avatars): StreamedResponse
    {
        return $avatars->response(Client::withTrashed()->findOrFail($client)->avatar_path);
    }

    /** @return array{search: string, type: string, status: string, source: string, archived: bool} */
    private function filters(Request $request): array
    {
        $archived = $request->boolean('archived');

        if ($archived) {
            Gate::authorize(Permission::ClientsDelete->value);
        }

        return [
            'search' => (string) $request->string('search'),
            'type' => ClientType::tryFrom((string) $request->string('type'))->value ?? '',
            'status' => ClientStatus::tryFrom((string) $request->string('status'))->value ?? '',
            'source' => ClientSource::tryFrom((string) $request->string('source'))->value ?? '',
            'archived' => $archived,
        ];
    }

    /** @return array<string, list<string>> */
    private function options(): array
    {
        return [
            'types' => array_column(ClientType::cases(), 'value'),
            'statuses' => array_column(ClientStatus::cases(), 'value'),
            'sources' => array_column(ClientSource::cases(), 'value'),
        ];
    }

    /** @return array<string, mixed> */
    private function details(Client $client): array
    {
        return [
            ...$client->only([
                'id', 'code', 'name', 'company', 'email', 'phone', 'whatsapp', 'country', 'city',
                'address', 'tax_number', 'commercial_number',
            ]),
            'type' => $client->type->value,
            'status' => $client->status->value,
            'source' => $client->source?->value,
            'registered_on' => $client->registered_on->format('Y-m-d'),
            'has_avatar' => $client->avatar_path !== null,
        ];
    }

    private function saved(Client $client): RedirectResponse
    {
        $this->toast('saved');

        return to_route('admin.clients.show', $client);
    }

    private function toast(string $message): void
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.clients.{$message}")]);
    }

    public function destroyDocument(Client $client, Attachment $attachment, AttachmentService $attachments): RedirectResponse
    {
        abort_unless($client->attachments()->whereKey($attachment->id)->exists(), 404);
        $attachments->delete($attachment);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.deleted')]);

        return back();
    }

    public function destroyCommunication(Client $client, ClientCommunication $communication): RedirectResponse
    {
        abort_unless($client->communications()->whereKey($communication->id)->exists(), 404);
        $communication->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.deleted')]);

        return back();
    }
}
