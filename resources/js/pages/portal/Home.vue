<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Paperclip, Printer } from '@lucide/vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import InvoiceStatusBadge from '@/components/InvoiceStatusBadge.vue';
import { Badge } from '@/components/ui/badge';
import { useFormat } from '@/composables/useFormat';
import { dashboard } from '@/routes';
import { print as printContract, files } from '@/routes/portal/contracts';
import { print as printInvoice } from '@/routes/portal/invoices';
import { show as showProject } from '@/routes/portal/projects';
import { print as printQuotation } from '@/routes/portal/quotations';

defineProps<{
    projects: {
        id: number;
        code: string;
        name: string;
        status: string;
        progress: number;
        due_on: string | null;
    }[];
    invoices: {
        id: number;
        code: string;
        project: string | null;
        amount: string;
        remaining: string;
        currency: string;
        due_on: string | null;
        status: string;
    }[];
    quotations: {
        id: number;
        code: string;
        title: string;
        total: string;
        currency: string;
        status: string;
    }[];
    contracts: {
        id: number;
        code: string;
        title: string;
        status: string;
        files: { id: number; name: string }[];
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }] },
});

const page = usePage();
const { date, number } = useFormat();
const money = (value: string, currency: string) =>
    `${number(Number(value))} ${currency}`;
</script>

<template>
    <Head :title="$t('dashboard.title')" />

    <div class="flex max-w-4xl flex-col gap-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('dashboard.welcome', { name: page.props.auth.user.name }) }}
        </h1>

        <section class="space-y-2">
            <h2 class="font-medium">{{ $t('portal.projects') }}</h2>
            <ul v-if="projects.length" class="divide-y rounded-lg border">
                <li v-for="project in projects" :key="project.id">
                    <Link
                        :href="showProject(project.id)"
                        class="block space-y-2 p-4 hover:bg-muted"
                    >
                        <span
                            class="flex flex-wrap items-center justify-between gap-2"
                        >
                            <span class="font-medium">{{ project.name }}</span>
                            <Badge variant="outline">
                                {{ $t(`projects.statuses.${project.status}`) }}
                            </Badge>
                        </span>
                        <span class="flex items-center gap-3 text-sm">
                            <span
                                class="h-2 flex-1 overflow-hidden rounded-full bg-muted"
                            >
                                <span
                                    class="block h-full rounded-full bg-emerald-500"
                                    :style="{ width: `${project.progress}%` }"
                                />
                            </span>
                            <span class="tabular-nums"
                                >{{ number(project.progress) }}%</span
                            >
                        </span>
                        <span
                            v-if="project.due_on"
                            class="block text-sm text-muted-foreground"
                        >
                            {{ $t('projects.fields.due_on') }}:
                            {{ date(project.due_on) }}
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('portal.nothing') }}
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="font-medium">{{ $t('invoices.title') }}</h2>
            <ul v-if="invoices.length" class="divide-y rounded-lg border">
                <li v-for="invoice in invoices" :key="invoice.id">
                    <Link
                        :href="printInvoice(invoice.id)"
                        class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                    >
                        <span>
                            <span class="block font-medium">
                                <bdi>{{ invoice.code }}</bdi> ·
                                {{ invoice.project }}
                            </span>
                            <span class="text-sm text-muted-foreground">
                                {{ $t('invoices.remaining') }}:
                                {{ money(invoice.remaining, invoice.currency) }}
                            </span>
                        </span>
                        <span class="flex items-center gap-3 text-sm">
                            {{ money(invoice.amount, invoice.currency) }}
                            <InvoiceStatusBadge :status="invoice.status" />
                            <Printer class="size-4" />
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('portal.nothing') }}
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="font-medium">{{ $t('quotations.title') }}</h2>
            <ul v-if="quotations.length" class="divide-y rounded-lg border">
                <li v-for="quotation in quotations" :key="quotation.id">
                    <Link
                        :href="printQuotation(quotation.id)"
                        class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                    >
                        <span class="font-medium">
                            <bdi>{{ quotation.code }}</bdi> ·
                            {{ quotation.title }}
                        </span>
                        <span class="flex items-center gap-3 text-sm">
                            {{ money(quotation.total, quotation.currency) }}
                            <DocumentStatusBadge :status="quotation.status" />
                            <Printer class="size-4" />
                        </span>
                    </Link>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('portal.nothing') }}
            </p>
        </section>

        <section class="space-y-2">
            <h2 class="font-medium">{{ $t('contracts.title') }}</h2>
            <ul v-if="contracts.length" class="divide-y rounded-lg border">
                <li
                    v-for="contract in contracts"
                    :key="contract.id"
                    class="space-y-2 p-4"
                >
                    <Link
                        :href="printContract(contract.id)"
                        class="flex flex-wrap items-center justify-between gap-3 hover:underline"
                    >
                        <span class="font-medium">
                            <bdi>{{ contract.code }}</bdi> ·
                            {{ contract.title }}
                        </span>
                        <span class="flex items-center gap-3">
                            <DocumentStatusBadge :status="contract.status" />
                            <Printer class="size-4" />
                        </span>
                    </Link>
                    <a
                        v-for="file in contract.files"
                        :key="file.id"
                        :href="
                            files.url({
                                contract: contract.id,
                                attachment: file.id,
                            })
                        "
                        class="flex items-center gap-2 text-sm underline"
                    >
                        <Paperclip class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('portal.nothing') }}
            </p>
        </section>
    </div>
</template>
