<?php

namespace App\Http\Controllers\Site;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Page;
use App\Models\PortfolioProject;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Services\SiteContent;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class SiteController extends Controller
{
    public function __construct(private SiteContent $content) {}

    public function home(): Response
    {
        $sections = $this->content->sections('home');

        return $this->render('site/Home', [
            'sections' => $sections,
            'services' => $this->content->services(featuredOnly: true),
            'projects' => $this->content->featuredProjects(),
            'achievements' => $this->content->achievements(),
            'technologies' => $this->content->technologies(),
            'testimonials' => $this->content->testimonials(),
            'faqs' => $this->content->faqs(),
        ], null, $sections['hero']['body'] ?? null);
    }

    public function about(): Response
    {
        return $this->render('site/About', [
            'sections' => array_values($this->content->sections('about')),
            'achievements' => $this->content->achievements(),
            'team' => $this->content->team(),
        ], __('site.about'));
    }

    public function services(): Response
    {
        return $this->render('site/Services', ['services' => $this->content->services()], __('site.services'));
    }

    public function service(Request $request, string $slug): Response
    {
        $service = Service::with('media')->where('slug', $slug)->firstOrFail();
        $preview = $this->preview($request, $service);

        return $this->render('site/Service', [
            'service' => [
                ...$this->content->service($service),
                'description' => $service->translated('description'),
                'features' => $service->translated('features') ?? [],
            ],
            'preview' => $preview,
        ], $service->translated('seo_title') ?: $service->translated('name'),
            $service->translated('seo_description') ?: $service->translated('summary'));
    }

    public function portfolio(Request $request): Response
    {
        $search = (string) $request->string('search');
        $category = (string) $request->string('category');

        $projects = $this->content->published(PortfolioProject::class)
            ->with(['media', 'category', 'technologies'])
            ->when($category !== '', fn ($query) => $query->whereHas('category', fn ($query) => $query->where('slug', $category)))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title_en', 'like', "%{$search}%")
                ->orWhere('title_ar', 'like', "%{$search}%")
                ->orWhereHas('technologies', fn ($query) => $query->where('name', 'like', "%{$search}%"))))
            ->paginate(9)->withQueryString()
            ->through(fn (PortfolioProject $project): array => $this->content->project($project));

        return $this->render('site/Portfolio', [
            'projects' => $projects,
            'filters' => ['search' => $search, 'category' => $category],
            'categories' => $this->content->published(ProjectCategory::class)->get()
                ->map(fn (ProjectCategory $item): array => ['slug' => $item->getAttribute('slug'), 'name' => $item->translated('name')]),
        ], __('site.portfolio'));
    }

    public function project(Request $request, string $slug): Response
    {
        $project = PortfolioProject::with(['media', 'category', 'technologies', 'images'])->where('slug', $slug)->firstOrFail();
        $preview = $this->preview($request, $project);

        // Only the fields listed here are public; internal data is never serialised.
        return $this->render('site/Project', [
            'project' => [
                ...$this->content->project($project),
                'description' => $project->translated('description'),
                'objectives' => $project->translated('objectives'),
                'challenges' => $project->translated('challenges'),
                'solutions' => $project->translated('solutions'),
                'features' => $project->translated('features') ?? [],
                'images' => $project->images->map(fn (Media $media): string => $media->url())->all(),
                'completed_on' => $project->getAttribute('completed_on')?->format('Y-m-d'),
                'live_url' => $project->getAttribute('live_url'),
                'github_url' => $project->getAttribute('github_url'),
                'client_name' => $project->getAttribute('client_name'),
                'testimonial' => $project->translated('testimonial'),
            ],
            'preview' => $preview,
        ], $project->translated('seo_title') ?: $project->translated('title'),
            $project->translated('seo_description') ?: $project->translated('summary'), $project->media?->url());
    }

    public function technologies(): Response
    {
        return $this->render('site/Technologies', ['technologies' => $this->content->technologies()], __('site.technologies'));
    }

    public function page(Request $request, string $slug): Response
    {
        $page = Page::where('slug', $slug)->firstOrFail();
        $preview = $this->preview($request, $page);

        return $this->render('site/Page', [
            'page' => ['title' => $page->translated('title'), 'body' => $page->translated('body')],
            'preview' => $preview,
        ], $page->translated('seo_title') ?: $page->translated('title'),
            $page->translated('seo_description') ?: $page->translated('body'));
    }

    /** Drafts are visible only to staff who may edit them. Returns whether this is a preview. */
    private function preview(Request $request, Model $record): bool
    {
        if ($record->getAttribute('is_published')) {
            return false;
        }

        abort_unless($request->user()?->can(Permission::ContentUpdate->value) ?? false, 404);

        return true;
    }

    /** @param  array<string, mixed>  $props */
    protected function render(string $component, array $props, ?string $title = null, ?string $description = null, ?string $image = null): Response
    {
        return Inertia::render($component, [
            ...$props,
            'site' => $this->content->chrome(),
            'seo' => [
                'title' => $title,
                'description' => $description ? Str::limit(Str::squish($description), 160) : null,
                'image' => $image,
            ],
        ]);
    }
}
