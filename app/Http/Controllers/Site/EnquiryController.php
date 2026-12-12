<?php

namespace App\Http\Controllers\Site;

use App\Http\Requests\Site\ContactRequest;
use App\Http\Requests\Site\LeadRequest;
use App\Services\EnquiryService;
use App\Services\SiteContent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Crypt;
use Inertia\Inertia;
use Inertia\Response;

class EnquiryController extends SiteController
{
    public function __construct(private SiteContent $site, private EnquiryService $enquiries)
    {
        parent::__construct($site);
    }

    public function contact(): Response
    {
        return $this->render('site/Contact', ['started' => $this->started()], __('site.contact'));
    }

    public function request(): Response
    {
        return $this->render('site/RequestProject', [
            'started' => $this->started(),
            'services' => $this->site->services()->map(fn (array $service): array => Arr::only($service, ['id', 'name'])),
        ], __('site.request'));
    }

    public function storeMessage(ContactRequest $request): RedirectResponse
    {
        $this->enquiries->createMessage([...$request->validated(), 'ip_address' => $request->ip()]);

        return $this->thanks('site.contact');
    }

    public function storeLead(LeadRequest $request): RedirectResponse
    {
        $this->enquiries->createLead(
            [...Arr::except($request->validated(), 'attachments'), 'locale' => app()->getLocale(), 'ip_address' => $request->ip()],
            $request->file('attachments', []),
        );

        return $this->thanks('site.request');
    }

    private function started(): string
    {
        return Crypt::encryptString((string) now()->timestamp);
    }

    private function thanks(string $route): RedirectResponse
    {
        Inertia::flash('toast', ['type' => 'success', 'message' => __('messages.enquiry.received')]);

        return to_route($route);
    }
}
