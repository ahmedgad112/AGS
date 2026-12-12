<?php

namespace App\Content;

use App\Models\Achievement;
use App\Models\Faq;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\PortfolioProject;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\TeamMember;
use App\Models\Technology;
use App\Models\Testimonial;
use Illuminate\Database\Eloquent\Model;

/** Everything the content management screens can edit, declared in one place. */
class ContentTypes
{
    /** Kept in step with resources/js/components/ContentIcon.vue. */
    public const array ICONS = [
        'globe', 'smartphone', 'code', 'layers', 'users', 'shopping-cart', 'plug', 'database', 'pen-tool', 'cloud',
        'server', 'wrench', 'workflow', 'brain', 'shield', 'chart', 'rocket', 'settings', 'monitor', 'headset',
    ];

    /**
     * @return array{model: class-string<Model>, title: string, slug?: string, fields: list<Field>}
     */
    public static function get(string $type): array
    {
        $definition = self::all()[$type] ?? null;

        abort_if($definition === null, 404);

        return $definition;
    }

    /** @return array<string, array{model: class-string<Model>, title: string, slug?: string, fields: list<Field>}> */
    public static function all(): array
    {
        $text = fn (string $name, string $type = 'text'): Field => Field::make($name, $type)->translated();
        $title = fn (string $name): Field => Field::make($name)->translated()->required();
        $publishing = [Field::make('sort_order', 'number'), Field::make('is_published', 'boolean')];
        $seo = [$text('seo_title'), $text('seo_description')];
        $slug = Field::make('slug');

        return [
            'services' => ['model' => Service::class, 'title' => 'name', 'slug' => 'name_en', 'fields' => [
                $title('name'), $slug, $text('summary', 'textarea'), $text('description', 'textarea'),
                $text('features', 'list'), Field::make('icon', 'icon'), Field::make('media_id', 'image'),
                ...$seo, Field::make('is_featured', 'boolean'), ...$publishing,
            ]],
            'portfolio' => ['model' => PortfolioProject::class, 'title' => 'title', 'slug' => 'title_en', 'fields' => [
                $title('title'), $slug,
                Field::make('project_category_id', 'select')->options(fn () => ProjectCategory::orderBy('sort_order')->pluck('name_en', 'id')->all()),
                $text('summary', 'textarea'), $text('description', 'textarea'), $text('objectives', 'textarea'),
                $text('challenges', 'textarea'), $text('solutions', 'textarea'), $text('features', 'list'),
                Field::make('technologies', 'multiselect')->options(fn () => Technology::orderBy('sort_order')->pluck('name', 'id')->all()),
                Field::make('completed_on', 'date'), Field::make('live_url', 'url'), Field::make('github_url', 'url'),
                Field::make('client_name'), $text('testimonial', 'textarea'),
                Field::make('media_id', 'image'), Field::make('images', 'gallery'),
                ...$seo, Field::make('is_featured', 'boolean'), ...$publishing,
            ]],
            'categories' => ['model' => ProjectCategory::class, 'title' => 'name', 'slug' => 'name_en', 'fields' => [
                $title('name'), $slug, ...$publishing,
            ]],
            'technologies' => ['model' => Technology::class, 'title' => 'name', 'fields' => [
                Field::make('name')->required(), Field::make('media_id', 'image'), ...$publishing,
            ]],
            'testimonials' => ['model' => Testimonial::class, 'title' => 'author_name', 'fields' => [
                Field::make('author_name')->required(), $text('author_title'),
                Field::make('quote', 'textarea')->translated()->required(), ...$publishing,
            ]],
            'faqs' => ['model' => Faq::class, 'title' => 'question', 'fields' => [
                $title('question'), $text('answer', 'textarea'), ...$publishing,
            ]],
            'team' => ['model' => TeamMember::class, 'title' => 'name', 'fields' => [
                $title('name'), $text('position'), Field::make('media_id', 'image'), ...$publishing,
            ]],
            'achievements' => ['model' => Achievement::class, 'title' => 'label', 'fields' => [
                Field::make('value')->required(), $title('label'), ...$publishing,
            ]],
            'sections' => ['model' => PageSection::class, 'title' => 'title', 'fields' => [
                Field::make('page', 'select')->required()->options(fn () => ['home' => 'home', 'about' => 'about']),
                Field::make('key')->required(), $title('title'), $text('body', 'textarea'), $text('items', 'list'),
                ...$publishing,
            ]],
            'pages' => ['model' => Page::class, 'title' => 'title', 'slug' => 'title_en', 'fields' => [
                $title('title'), $slug, $text('body', 'textarea'), ...$seo,
                Field::make('in_menu', 'boolean'), Field::make('in_footer', 'boolean'), ...$publishing,
            ]],
        ];
    }
}
