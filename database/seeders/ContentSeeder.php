<?php

namespace Database\Seeders;

use App\Models\PageSection;
use App\Models\ProjectCategory;
use App\Models\Service;
use App\Models\Technology;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starting content taken from the product brief. No testimonials, projects,
 * statistics or legal text: those must be real and are entered by the company.
 * Existing records are never overwritten.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $services = [
            ['Web Development', 'تطوير المواقع', 'globe'],
            ['Mobile Application Development', 'تطوير تطبيقات الموبايل', 'smartphone'],
            ['Custom Software Development', 'تطوير البرمجيات الخاصة', 'code'],
            ['ERP Systems', 'أنظمة تخطيط موارد المؤسسات', 'layers'],
            ['CRM Systems', 'أنظمة إدارة علاقات العملاء', 'users'],
            ['E-Commerce Development', 'تطوير المتاجر الإلكترونية', 'shopping-cart'],
            ['API Development and Integration', 'تطوير وربط الواجهات البرمجية', 'plug'],
            ['Database Design', 'تصميم قواعد البيانات', 'database'],
            ['UI/UX Design', 'تصميم واجهات وتجربة المستخدم', 'pen-tool'],
            ['Cloud Solutions', 'الحلول السحابية', 'cloud'],
            ['Hosting and Domain Management', 'إدارة الاستضافة والدومينات', 'server'],
            ['Technical Support and Maintenance', 'الدعم الفني والصيانة', 'wrench'],
            ['Business Automation', 'أتمتة الأعمال', 'workflow'],
            ['Artificial Intelligence Integration', 'دمج الذكاء الاصطناعي', 'brain'],
        ];

        foreach ($services as $order => [$en, $ar, $icon]) {
            Service::withTrashed()->firstOrCreate(['slug' => Str::slug($en)], [
                'name_en' => $en,
                'name_ar' => $ar,
                'icon' => $icon,
                'is_published' => true,
                'is_featured' => $order < 6,
                'sort_order' => $order,
            ]);
        }

        $technologies = [
            'Laravel', 'PHP', 'Vue.js', 'Inertia.js', 'React', 'Flutter', 'MySQL', 'JavaScript', 'TypeScript',
            'Tailwind CSS', 'Bootstrap', 'Python', 'Firebase', 'REST APIs', 'Git', 'Docker', 'Linux',
        ];

        foreach ($technologies as $order => $name) {
            Technology::firstOrCreate(['name' => $name], ['is_published' => true, 'sort_order' => $order]);
        }

        $categories = [['Web', 'مواقع'], ['Mobile', 'تطبيقات'], ['Business Systems', 'أنظمة أعمال'], ['E-Commerce', 'متاجر إلكترونية']];

        foreach ($categories as $order => [$en, $ar]) {
            ProjectCategory::firstOrCreate(['slug' => Str::slug($en)], [
                'name_en' => $en, 'name_ar' => $ar, 'is_published' => true, 'sort_order' => $order,
            ]);
        }

        foreach ($this->sections() as $order => $section) {
            PageSection::firstOrCreate(
                ['page' => $section['page'], 'key' => $section['key']],
                [...$section, 'sort_order' => $order],
            );
        }
    }

    /** @return list<array<string, mixed>> */
    private function sections(): array
    {
        $empty = fn (string $key, string $en, string $ar): array => [
            'page' => 'about', 'key' => $key, 'title_en' => $en, 'title_ar' => $ar, 'is_published' => false,
        ];

        return [
            [
                'page' => 'home', 'key' => 'hero', 'is_published' => true,
                'title_en' => 'Engineering Digital Excellence.', 'title_ar' => 'نهندس التميز الرقمي.',
                'body_en' => 'We design, develop, and deliver intelligent digital solutions that transform businesses.',
                'body_ar' => 'نصمم ونطوّر ونسلّم حلولاً رقمية ذكية تُحدث نقلة في الأعمال.',
            ],
            [
                'page' => 'home', 'key' => 'process', 'is_published' => true,
                'title_en' => 'How we work', 'title_ar' => 'كيف نعمل',
                'items_en' => ['Discover', 'Design', 'Develop', 'Test', 'Deliver and support'],
                'items_ar' => ['الاكتشاف', 'التصميم', 'التطوير', 'الاختبار', 'التسليم والدعم'],
            ],
            [
                'page' => 'home', 'key' => 'cta', 'is_published' => true,
                'title_en' => 'Have a project in mind?', 'title_ar' => 'عندك فكرة مشروع؟',
                'body_en' => 'Tell us what you need and we will get back to you.',
                'body_ar' => 'احكِ لنا ما تحتاجه وسنتواصل معك.',
            ],
            $empty('overview', 'Who we are', 'من نحن'),
            $empty('mission', 'Our mission', 'رسالتنا'),
            $empty('vision', 'Our vision', 'رؤيتنا'),
            $empty('values', 'Core values', 'قيمنا'),
            $empty('methodology', 'Development methodology', 'منهجية التطوير'),
        ];
    }
}
