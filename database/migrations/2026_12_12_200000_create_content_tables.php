<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $this->bilingual($table, ['name'], 'string');
            $this->bilingual($table, ['summary', 'description'], 'text');
            $this->bilingual($table, ['features'], 'json');
            $this->seo($table);
            $table->string('icon', 40)->nullable();
            $this->image($table);
            $table->boolean('is_featured')->default(false);
            $this->publishing($table);
            $table->softDeletes();
        });

        Schema::create('project_categories', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $this->bilingual($table, ['name'], 'string');
            $this->publishing($table);
        });

        Schema::create('technologies', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $this->image($table);
            $this->publishing($table);
        });

        Schema::create('portfolio_projects', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->foreignId('project_category_id')->nullable()->constrained()->nullOnDelete();
            $this->bilingual($table, ['title'], 'string');
            $this->bilingual($table, ['summary', 'description', 'objectives', 'challenges', 'solutions', 'testimonial'], 'text');
            $this->bilingual($table, ['features'], 'json');
            $this->seo($table);
            $table->string('client_name')->nullable();
            $table->string('live_url')->nullable();
            $table->string('github_url')->nullable();
            $table->date('completed_on')->nullable();
            $this->image($table);
            $table->boolean('is_featured')->default(false);
            $this->publishing($table);
            $table->softDeletes();
        });

        Schema::create('portfolio_images', function (Blueprint $table) {
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('media_id')->constrained('media')->cascadeOnDelete();
            $table->primary(['portfolio_project_id', 'media_id']);
        });

        Schema::create('portfolio_project_technology', function (Blueprint $table) {
            $table->foreignId('portfolio_project_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technology_id')->constrained()->cascadeOnDelete();
            $table->primary(['portfolio_project_id', 'technology_id']);
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('author_name');
            $this->bilingual($table, ['author_title'], 'string');
            $this->bilingual($table, ['quote'], 'text');
            $this->publishing($table);
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $this->bilingual($table, ['question'], 'string');
            $this->bilingual($table, ['answer'], 'text');
            $this->publishing($table);
        });

        Schema::create('team_members', function (Blueprint $table) {
            $table->id();
            $this->bilingual($table, ['name', 'position'], 'string');
            $this->image($table);
            $this->publishing($table);
        });

        Schema::create('achievements', function (Blueprint $table) {
            $table->id();
            $table->string('value', 40);
            $this->bilingual($table, ['label'], 'string');
            $this->publishing($table);
        });

        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->string('page', 20);
            $table->string('key', 40);
            $this->bilingual($table, ['title'], 'string');
            $this->bilingual($table, ['body'], 'text');
            $this->bilingual($table, ['items'], 'json');
            $this->publishing($table);
            $table->unique(['page', 'key']);
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $this->bilingual($table, ['title'], 'string');
            $this->bilingual($table, ['body'], 'text');
            $this->seo($table);
            $table->boolean('in_menu')->default(false);
            $table->boolean('in_footer')->default(true);
            $this->publishing($table);
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach ([
            'pages', 'page_sections', 'achievements', 'team_members', 'faqs', 'testimonials',
            'portfolio_project_technology', 'portfolio_images', 'portfolio_projects', 'technologies',
            'project_categories', 'services',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }

    /** @param  list<string>  $names */
    private function bilingual(Blueprint $table, array $names, string $type): void
    {
        foreach ($names as $name) {
            foreach (['en', 'ar'] as $locale) {
                $table->{$type}("{$name}_{$locale}")->nullable();
            }
        }
    }

    private function seo(Blueprint $table): void
    {
        $this->bilingual($table, ['seo_title', 'seo_description'], 'string');
    }

    private function image(Blueprint $table): void
    {
        $table->foreignId('media_id')->nullable()->constrained('media')->nullOnDelete();
    }

    private function publishing(Blueprint $table): void
    {
        $table->boolean('is_published')->default(false)->index();
        $table->unsignedInteger('sort_order')->default(0)->index();
        $table->timestamps();
    }
};
