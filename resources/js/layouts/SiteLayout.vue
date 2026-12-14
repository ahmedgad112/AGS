<script setup lang="ts">
import ImpersonationBanner from '@/components/ImpersonationBanner.vue';
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, MessageCircle, X } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import BrandLogo from '@/components/BrandLogo.vue';
import LanguageSwitcher from '@/components/LanguageSwitcher.vue';
import ThemeToggle from '@/components/ThemeToggle.vue';
import { Button } from '@/components/ui/button';
import { Toaster } from '@/components/ui/sonner';
import { dashboard, home, login } from '@/routes';
import { about, contact, request, technologies } from '@/routes/site';
import { index as portfolio } from '@/routes/site/portfolio';
import { index as services } from '@/routes/site/services';
import type { SiteChrome } from '@/types';

const page = usePage();
const site = computed(() => page.props.site as SiteChrome);
const year = new Date().getFullYear();
const open = ref(false);

watch(
    () => page.url,
    () => (open.value = false),
);

const links = [
    { key: 'site.home', href: home.url() },
    { key: 'site.about', href: about.url() },
    { key: 'site.services', href: services.url() },
    { key: 'site.portfolio', href: portfolio.url() },
    { key: 'site.technologies', href: technologies.url() },
    { key: 'site.contact', href: contact.url() },
];

// The footer also carries the pages the content editor put there.
const footerLinks = computed(() => [
    ...links.map((link) => ({ ...link, label: undefined })),
    ...site.value.footer.map((item) => ({
        key: '',
        href: item.url,
        label: item.title,
    })),
]);

const account = computed(() =>
    page.props.auth.user
        ? { href: dashboard(), label: 'site.my_account' }
        : { href: login(), label: 'auth.log_in' },
);

const contactRows = computed(() =>
    (['email', 'phone', 'address', 'hours'] as const).filter(
        (key) => site.value.contact[key],
    ),
);
</script>

<template>
    <div class="flex min-h-svh flex-col bg-background text-foreground">
        <ImpersonationBanner />
        <header
            class="sticky top-0 z-30 border-b bg-background/90 backdrop-blur"
        >
            <div
                class="mx-auto flex h-16 w-full max-w-6xl items-center justify-between gap-3 px-5"
            >
                <Link :href="home()" class="flex items-center gap-2">
                    <BrandLogo class="size-10" />
                    <span class="hidden font-semibold sm:inline">{{
                        page.props.company.name
                    }}</span>
                </Link>

                <nav
                    class="hidden items-center gap-5 text-sm whitespace-nowrap xl:flex"
                    :aria-label="$t('nav.menu')"
                >
                    <Link
                        v-for="link in links"
                        :key="link.key"
                        :href="link.href"
                        prefetch
                        class="text-muted-foreground transition-colors hover:text-foreground"
                    >
                        {{ $t(link.key) }}
                    </Link>
                    <Link
                        v-for="item in site.menu"
                        :key="item.url"
                        :href="item.url"
                        prefetch
                        class="text-muted-foreground transition-colors hover:text-foreground"
                    >
                        {{ item.title }}
                    </Link>
                </nav>

                <div class="flex items-center gap-1">
                    <LanguageSwitcher />
                    <ThemeToggle />
                    <Button as-child size="sm" variant="outline">
                        <Link :href="account.href">{{
                            $t(account.label)
                        }}</Link>
                    </Button>
                    <Button as-child size="sm" class="hidden sm:inline-flex">
                        <Link :href="request()" prefetch>{{
                            $t('site.request')
                        }}</Link>
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        class="xl:hidden"
                        :aria-label="$t('nav.menu')"
                        :aria-expanded="open"
                        @click="open = !open"
                    >
                        <X v-if="open" class="size-5" />
                        <Menu v-else class="size-5" />
                    </Button>
                </div>
            </div>
            <nav
                v-if="open"
                class="flex flex-col gap-3 border-t px-5 py-4 xl:hidden"
            >
                <Link
                    v-for="link in links"
                    :key="link.key"
                    :href="link.href"
                    prefetch
                    >{{ $t(link.key) }}</Link
                >
                <Link
                    v-for="item in site.menu"
                    :key="item.url"
                    :href="item.url"
                    prefetch
                    >{{ item.title }}</Link
                >
                <Link :href="request()" prefetch class="font-medium">{{
                    $t('site.request')
                }}</Link>
            </nav>
        </header>

        <main :key="page.url.split('?')[0]" class="page-enter flex-1">
            <slot />
        </main>

        <footer class="border-t text-sm">
            <div class="mx-auto w-full max-w-6xl px-5">
                <div
                    class="flex flex-col gap-5 py-8 md:flex-row md:items-center md:justify-between"
                >
                    <Link :href="home()" class="flex items-center gap-2">
                        <BrandLogo class="size-9" />
                        <span class="font-semibold">{{
                            page.props.company.name
                        }}</span>
                    </Link>
                    <nav
                        class="flex flex-wrap gap-x-5 gap-y-2"
                        :aria-label="$t('site.quick_links')"
                    >
                        <Link
                            v-for="link in footerLinks"
                            :key="link.href"
                            :href="link.href"
                            prefetch
                            class="text-muted-foreground transition-colors hover:text-foreground"
                        >
                            {{ link.label ?? $t(link.key) }}
                        </Link>
                    </nav>
                </div>

                <div
                    class="flex flex-col gap-3 border-t py-5 pb-20 text-xs text-muted-foreground md:flex-row md:items-center md:justify-between md:pe-16 md:pb-5"
                >
                    <p>
                        © {{ year }} {{ page.props.company.name }}.
                        {{ $t('site.rights') }}
                    </p>
                    <ul
                        v-if="
                            contactRows.length ||
                            Object.keys(site.social).length
                        "
                        class="flex flex-wrap gap-x-5 gap-y-2"
                    >
                        <li v-for="key in contactRows" :key="key">
                            <bdi>{{ site.contact[key] }}</bdi>
                        </li>
                        <li
                            v-for="(url, network) in site.social"
                            :key="network"
                        >
                            <a
                                :href="url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="capitalize transition-colors hover:text-foreground"
                                >{{ network }}</a
                            >
                        </li>
                    </ul>
                </div>
            </div>
        </footer>

        <a
            v-if="site.contact.whatsapp"
            :href="`https://wa.me/${site.contact.whatsapp}`"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="$t('site.whatsapp')"
            class="fixed end-4 bottom-4 z-30 rounded-full bg-primary p-3 text-primary-foreground"
        >
            <MessageCircle class="size-6" />
        </a>
        <Toaster />
    </div>
</template>
