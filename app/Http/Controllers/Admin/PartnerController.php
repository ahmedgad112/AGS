<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Partner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PartnerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/partners/Index', [
            'partners' => Partner::withTrashed()->orderBy('name')->get()->map(fn (Partner $partner): array => [
                'id' => $partner->id,
                'name' => $partner->name,
                'phone' => $partner->phone,
                'notes' => $partner->notes,
                'default_commission_percent' => $partner->default_commission_percent,
                'archived' => $partner->trashed(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Partner::create($this->validated($request));

        return $this->done('saved');
    }

    public function update(Request $request, Partner $partner): RedirectResponse
    {
        $partner->update($this->validated($request, $partner));

        return $this->done('saved');
    }

    public function destroy(Partner $partner): RedirectResponse
    {
        $partner->delete();

        return $this->done('archived');
    }

    public function restore(int $partner): RedirectResponse
    {
        Partner::onlyTrashed()->findOrFail($partner)->restore();

        return $this->done('restored');
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?Partner $partner = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255', Rule::unique(Partner::class)->ignore($partner)],
            'phone' => ['nullable', 'string', 'max:40'],
            'default_commission_percent' => ['nullable', 'decimal:0,2', 'between:0,100'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }

    private function done(string $message): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __("messages.partners.{$message}")]);

        return back();
    }
}
