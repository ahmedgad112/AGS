<?php

namespace App\Http\Controllers\Admin;

use App\Enums\QuotationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\QuotationRequest;
use App\Models\Client;
use App\Models\Quotation;
use App\Models\QuotationItem;
use App\Services\PaperService;
use App\Services\QuotationService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class QuotationController extends Controller
{
    public function __construct(private QuotationService $quotations) {}

    public function index(Request $request): Response
    {
        $search = (string) $request->string('search');
        $status = (string) $request->string('status');
        $status = in_array($status, Quotation::STATES, true) ? $status : '';

        return Inertia::render('admin/quotations/Index', [
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => Quotation::STATES,
            'quotations' => Quotation::with('client')
                ->when($status, fn (Builder $query) => $query->inState($status))
                ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => $query
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('title', 'like', "%{$search}%")
                    ->orWhereHas('client', fn (Builder $query) => $query->where('name', 'like', "%{$search}%"))))
                ->latest('id')->paginate(20)->withQueryString()
                ->through(fn (Quotation $quotation): array => $this->row($quotation)),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(new Quotation, $request->integer('client'));
    }

    public function edit(Quotation $quotation): Response
    {
        abort_unless($quotation->status === QuotationStatus::Draft, 404);

        return $this->form($quotation, $quotation->client_id);
    }

    public function store(QuotationRequest $request): RedirectResponse
    {
        return $this->save($request, new Quotation);
    }

    public function update(QuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        return $this->save($request, $quotation);
    }

    public function show(Quotation $quotation): Response
    {
        $quotation->load(['client', 'project']);

        return Inertia::render('admin/quotations/Show', [
            'quotation' => [
                ...$this->row($quotation),
                'client_id' => $quotation->client_id,
                'notes' => $quotation->notes,
                'cancel_reason' => $quotation->cancel_reason,
                'project_id' => $quotation->project_id,
                'project' => $quotation->project?->getAttribute('name'),
            ],
            'items' => $this->items($quotation),
        ]);
    }

    public function paper(Quotation $quotation, PaperService $paper): Response
    {
        $quotation->load('client');

        return Inertia::render('admin/quotations/Print', [
            'quotation' => [...$this->row($quotation), 'notes' => $quotation->notes],
            'items' => $this->items($quotation),
            'client' => $paper->client($quotation->client),
            'issuer' => $paper->issuer(),
        ]);
    }

    public function send(Quotation $quotation): RedirectResponse
    {
        $this->quotations->send($quotation);

        return $this->done();
    }

    public function accept(Quotation $quotation): RedirectResponse
    {
        $this->quotations->accept($quotation);

        return $this->done();
    }

    public function reject(Quotation $quotation): RedirectResponse
    {
        $this->quotations->reject($quotation);

        return $this->done();
    }

    public function cancel(Request $request, Quotation $quotation): RedirectResponse
    {
        $reason = (string) $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];
        $this->quotations->cancel($quotation, $reason);

        return $this->done();
    }

    public function convert(Request $request, Quotation $quotation): RedirectResponse
    {
        $project = $this->quotations->convert($quotation, $request->user());
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.projects.saved')]);

        return to_route('admin.projects.show', $project);
    }

    private function save(QuotationRequest $request, Quotation $quotation): RedirectResponse
    {
        $data = $request->validated();
        $items = $data['items'];
        unset($data['items']);
        $quotation = $this->quotations->save($quotation, $data, $items);
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.quotations.saved')]);

        return to_route('admin.quotations.show', $quotation);
    }

    private function form(Quotation $quotation, int $client): Response
    {
        return Inertia::render('admin/quotations/Form', [
            'quotation' => $quotation->exists ? [
                'id' => $quotation->id,
                'client_id' => $quotation->client_id,
                'title' => $quotation->title,
                'currency' => $quotation->currency,
                'valid_until' => $quotation->valid_until?->toDateString(),
                'notes' => $quotation->notes,
                'items' => $this->items($quotation),
            ] : null,
            'client' => $client ?: null,
            'clients' => Client::query()
                ->where(fn (Builder $query) => $query->whereNull('deleted_at')->orWhere('id', $quotation->getAttribute('client_id')))
                ->withTrashed()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    private function done(): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.quotations.updated')]);

        return back();
    }

    /** @return array<string, mixed> */
    private function row(Quotation $quotation): array
    {
        return [
            'id' => $quotation->id,
            'code' => $quotation->code,
            'title' => $quotation->title,
            'client' => $quotation->client?->getAttribute('name'),
            'total' => $quotation->total,
            'currency' => $quotation->currency,
            'valid_until' => $quotation->valid_until?->toDateString(),
            'issued_on' => $quotation->created_at?->setTimezone((string) config('app.business_timezone'))->toDateString(),
            'status' => $quotation->state(),
        ];
    }

    /** @return list<array<string, mixed>> */
    private function items(Quotation $quotation): array
    {
        return array_values($quotation->items()->get()->map(fn (QuotationItem $item): array => [
            'id' => $item->id,
            'description' => $item->description,
            'quantity' => $item->quantity,
            'unit_price' => $item->unit_price,
            'total' => $item->total,
        ])->all());
    }
}
