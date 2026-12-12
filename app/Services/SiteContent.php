<?php

namespace App\Services;

use App\Models\Achievement;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioProject;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Technology;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

/** Published website content, in the visitor's language. Nothing else leaves this class. */
class SiteContent
{
    public function __construct(private SettingsService $settings) {}

    /**
     * Navigation, footer and contact details shown around every public page.
     *
     * @return array<string, mixed>
     */
    public function chrome(): array
    {
        $locale = app()->getLocale();
        $pages = $this->published(Page::class)->get();
        $links = fn (string $flag): array => $pages->filter(fn (Page $page): bool => (bool) $page->getAttribute($flag))
            ->map(fn (Page $page): array => ['title' => $page->translated('title'), 'url' => route('site.pages.show', $page->getAttribute('slug'), false)])
            ->values()->all();

        return [
            'menu' => $links('in_menu'),
            'footer' => $links('in_footer'),
            'contact' => [
                'email' => $this->settings->get('email'),
                'phone' => $this->settings->get('phone'),
                'whatsapp' => preg_replace('/\D+/', '', (string) $this->settings->get('whatsapp')) ?: null,
                'address' => $this->settings->get("address_{$locale}"),
                'hours' => $this->settings->get("business_hours_{$locale}"),
            ],
            'social' => array_filter(collect(['facebook', 'linkedin', 'instagram', 'x', 'github'])
                ->mapWithKeys(fn (string $network): array => [$network => $this->settings->get($network)])->all()),
        ];
    }

    /** @return array<string, array<string, mixed>> Visible sections of a page, keyed by their key. */
    public function sections(string $page): array
    {
        return $this->published(PageSection::class)->where('page', $page)->get()
            ->mapWithKeys(fn (PageSection $section): array => [(string) $section->getAttribute('key') => [
                'key' => $section->getAttribute('key'),
                'title' => $section->translated('title'),
                'body' => $section->translated('body'),
                'items' => $section->translated('items') ?? [],
            ]])->all();
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function services(bool $featuredOnly = false): Collection
    {
        return $this->published(Service::class)->with('media')
            ->when($featuredOnly, fn (Builder $query) => $query->where('is_featured', true))
            ->get()->map(fn (Service $service): array => $this->service($service));
    }

    /** @return array<string, mixed> */
    public function service(Service $service): array
    {
        return [
            'id' => $service->getKey(),
            'name' => $service->translated('name'),
            'summary' => $service->translated('summary'),
            'icon' => $service->getAttribute('icon'),
            'image' => $service->media?->url(),
            'url' => route('site.services.show', $service->getAttribute('slug'), false),
        ];
    }

    /** @return array<string, mixed> */
    public function project(PortfolioProject $project): array
    {
        return [
            'title' => $project->translated('title'),
            'summary' => $project->translated('summary'),
            'category' => $project->category?->translated('name'),
            'image' => $project->media?->url(),
            'technologies' => $project->technologies->pluck('name')->all(),
            'url' => route('site.portfolio.show', $project->getAttribute('slug'), false),
        ];
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function featuredProjects(): Collection
    {
        return $this->published(PortfolioProject::class)->where('is_featured', true)
            ->with(['media', 'category', 'technologies'])->limit(6)->get()
            ->map(fn (PortfolioProject $project): array => $this->project($project));
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function technologies(): Collection
    {
        return $this->published(Technology::class)->with('media')->get()->map(fn (Technology $technology): array => [
            'name' => $technology->getAttribute('name'),
            'image' => $technology->media?->url(),
        ]);
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function testimonials(): Collection
    {
        return $this->published(Testimonial::class)->get()->map(fn (Testimonial $testimonial): array => [
            'quote' => $testimonial->translated('quote'),
            'author' => $testimonial->getAttribute('author_name'),
            'title' => $testimonial->translated('author_title'),
        ]);
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function faqs(): Collection
    {
        return $this->published(Faq::class)->get()->map(fn (Faq $faq): array => [
            'question' => $faq->translated('question'),
            'answer' => $faq->translated('answer'),
        ]);
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function achievements(): Collection
    {
        return $this->published(Achievement::class)->get()->map(fn (Achievement $achievement): array => [
            'value' => $achievement->getAttribute('value'),
            'label' => $achievement->translated('label'),
        ]);
    }

    /** @return Collection<int, covariant array<string, mixed>> */
    public function team(): Collection
    {
        return $this->published(TeamMember::class)->with('media')->get()->map(fn (TeamMember $member): array => [
            'name' => $member->translated('name'),
            'position' => $member->translated('position'),
            'image' => $member->media?->url(),
        ]);
    }

    /**
     * @template TModel of Model
     *
     * @param  class-string<TModel>  $model
     * @return Builder<TModel>
     */
    public function published(string $model): Builder
    {
        return $model::query()->where('is_published', true)->orderBy('sort_order')->orderBy('id');
    }
}
