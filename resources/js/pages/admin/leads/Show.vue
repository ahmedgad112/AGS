<script setup lang="ts">
import DeleteButton from '@/components/DeleteButton.vue';
import { Head, router } from '@inertiajs/vue3';
import { Download } from '@lucide/vue';
import { computed } from 'vue';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { download } from '@/routes/admin/attachments';
import { destroy, index, update } from '@/routes/admin/leads';

const props = defineProps<{
    lead: Record<string, any> & {
        id: number;
        status: string;
        attachments: { id: number; name: string }[];
    };
    statuses: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.leads', href: index() }] },
});

const can = useCan();
const { date } = useFormat();

const rows = computed(() =>
    [
        { key: 'company', value: props.lead.company },
        { key: 'email', value: props.lead.email },
        { key: 'phone', value: props.lead.phone },
        { key: 'whatsapp', value: props.lead.whatsapp },
        { key: 'service_id', value: props.lead.service },
        { key: 'project_type', value: props.lead.project_type },
        { key: 'budget', value: props.lead.budget },
        {
            key: 'expected_delivery',
            value: props.lead.expected_delivery
                ? date(props.lead.expected_delivery)
                : null,
        },
    ].filter((row) => row.value),
);

const changeStatus = (event: Event) =>
    router.put(
        update.url(props.lead.id),
        { status: (event.target as HTMLSelectElement).value },
        { preserveScroll: true },
    );
</script>

<template>
    <Head :title="lead.name" />

    <div class="flex max-w-3xl flex-col gap-6 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ lead.name }}
            </h1>
            <select
                :value="lead.status"
                :disabled="!can('leads.update')"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('common.status')"
                @change="changeStatus"
            >
                <option
                    v-for="status in statuses"
                    :key="status"
                    :value="status"
                >
                    {{ $t(`leads.statuses.${status}`) }}
                </option>
            </select>
            <DeleteButton
                v-if="can('leads.delete')"
                :url="destroy.url(lead.id)"
                :name="lead.name"
            />
        </div>

        <dl class="grid gap-4 rounded-lg border p-5 sm:grid-cols-2">
            <div v-for="row in rows" :key="row.key">
                <dt class="text-sm text-muted-foreground">
                    {{ $t(`form.${row.key}`) }}
                </dt>
                <dd><bdi>{{ row.value }}</bdi></dd>
            </div>
            <div>
                <dt class="text-sm text-muted-foreground">
                    {{ $t('form.preferred_contact') }}
                </dt>
                <dd>{{ $t(`leads.methods.${lead.preferred_contact}`) }}</dd>
            </div>
        </dl>

        <section class="rounded-lg border p-5">
            <h2 class="mb-2 font-medium">{{ $t('form.description') }}</h2>
            <p class="whitespace-pre-line" dir="auto">{{ lead.description }}</p>
        </section>

        <section v-if="lead.attachments.length" class="rounded-lg border p-5">
            <h2 class="mb-2 font-medium">{{ $t('leads.files') }}</h2>
            <ul class="space-y-2">
                <li v-for="file in lead.attachments" :key="file.id">
                    <a
                        :href="download.url(file.id)"
                        class="flex items-center gap-2 underline"
                    >
                        <Download class="size-4" /><bdi>{{ file.name }}</bdi>
                    </a>
                </li>
            </ul>
        </section>
    </div>
</template>
