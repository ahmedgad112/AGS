<script setup lang="ts">
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import ConfirmAction from '@/components/ConfirmAction.vue';
import ContractFiles from '@/components/ContractFiles.vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import InputError from '@/components/InputError.vue';
import ReasonButton from '@/components/ReasonButton.vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import {
    accept,
    cancel,
    edit,
    index,
    print,
    send,
} from '@/routes/admin/contracts';
import { show as showProject } from '@/routes/admin/projects';
import { show as showQuotation } from '@/routes/admin/quotations';

const props = defineProps<{
    contract: {
        id: number;
        code: string;
        title: string;
        client: string | null;
        status: string;
        issued_on: string;
        body: string;
        quotation_id: number | null;
        quotation: string | null;
        project_id: number | null;
        project: string | null;
        cancel_reason: string | null;
        acceptance: {
            name: string;
            on: string;
            method: string;
            recorded_by: string | null;
            ip: string | null;
        } | null;
    };
    methods: string[];
    today: string;
    files: { id: number; name: string; preview: 'pdf' | 'image' | null }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.contracts', href: index() }] },
});

const can = useCan();
const page = usePage();
const { date } = useFormat();

const form = useForm({
    accepted_name: props.contract.client ?? '',
    accepted_on: props.today,
    accepted_method: 'signed_paper',
});
const record = () =>
    form.put(accept.url(props.contract.id), { preserveScroll: true });
</script>

<template>
    <Head :title="contract.code" />

    <div class="flex max-w-5xl flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    <bdi>{{ contract.code }}</bdi> · {{ contract.title }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ contract.client }} · {{ date(contract.issued_on) }}
                    <template v-if="contract.quotation_id">
                        ·
                        <Link
                            :href="showQuotation(contract.quotation_id)"
                            class="underline"
                            ><bdi>{{ contract.quotation }}</bdi></Link
                        >
                    </template>
                    <template v-if="contract.project_id">
                        ·
                        <Link
                            :href="showProject(contract.project_id)"
                            class="underline"
                            >{{ contract.project }}</Link
                        >
                    </template>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <DocumentStatusBadge :status="contract.status" />
                <Button
                    v-if="contract.body"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="print(contract.id)">
                        <Printer class="size-4" />{{
                            $t('invoices.print.button')
                        }}
                    </Link>
                </Button>
            </div>
        </div>

        <!-- The server keeps only what the editor can write, so this HTML is safe to show. -->
        <div
            v-if="contract.body"
            class="rounded-lg border bg-neutral-300 p-3 sm:p-6 dark:bg-neutral-800"
        >
            <article
                class="mx-auto max-w-[210mm] bg-white p-6 text-black shadow-lg sm:p-[18mm]"
                dir="rtl"
            >
                <h2 class="mb-4 text-center text-xl font-bold">
                    {{ contract.title }}
                </h2>
                <div class="contract-doc" v-html="contract.body" />
            </article>
        </div>

        <ContractFiles
            :contract-id="contract.id"
            :files="files"
            :can-add="
                can('contracts.manage') && contract.status !== 'cancelled'
            "
            :can-remove="can('contracts.manage') && contract.status === 'draft'"
        />

        <p v-if="contract.cancel_reason" class="text-sm text-destructive">
            {{ $t('invoices.reason') }}: {{ contract.cancel_reason }}
        </p>

        <section
            v-if="contract.acceptance"
            class="space-y-1 rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-5 text-sm"
        >
            <h2 class="font-medium">{{ $t('contracts.accepted') }}</h2>
            <p>
                {{ contract.acceptance.name }} ·
                {{ date(contract.acceptance.on) }} ·
                {{ $t(`contracts.methods.${contract.acceptance.method}`) }}
            </p>
            <p class="text-muted-foreground">
                {{ $t('contracts.recorded_by') }}:
                {{ contract.acceptance.recorded_by }}
                <bdi v-if="contract.acceptance.ip">
                    ({{ contract.acceptance.ip }})
                </bdi>
            </p>
            <p class="text-muted-foreground">
                {{ $t('contracts.not_signature') }}
            </p>
        </section>

        <InputError :message="page.props.errors.status" />

        <form
            v-if="can('contracts.manage') && contract.status === 'sent'"
            class="grid gap-3 rounded-lg border p-5 sm:grid-cols-3"
            @submit.prevent="record"
        >
            <h2 class="font-medium sm:col-span-3">
                {{ $t('contracts.record') }}
            </h2>
            <FormField
                id="accepted_name"
                :label="$t('contracts.accepted_name')"
                :error="form.errors.accepted_name"
            >
                <Input
                    id="accepted_name"
                    v-model="form.accepted_name"
                    required
                />
            </FormField>
            <FormField
                id="accepted_on"
                :label="$t('contracts.accepted_on')"
                :error="form.errors.accepted_on"
            >
                <Input
                    id="accepted_on"
                    v-model="form.accepted_on"
                    type="date"
                    :max="today"
                    required
                />
            </FormField>
            <FormField
                id="accepted_method"
                :label="$t('contracts.accepted_method')"
                :error="form.errors.accepted_method"
            >
                <SelectBox
                    id="accepted_method"
                    v-model="form.accepted_method"
                    :options="
                        methods.map((value) => ({
                            value,
                            label: $t(`contracts.methods.${value}`),
                        }))
                    "
                />
            </FormField>
            <p class="text-sm text-muted-foreground sm:col-span-3">
                {{ $t('contracts.not_signature') }}
            </p>
            <div class="sm:col-span-3">
                <Button type="submit" :disabled="form.processing">
                    {{ $t('contracts.record') }}
                </Button>
            </div>
        </form>

        <div v-if="can('contracts.manage')" class="flex flex-wrap gap-2">
            <template v-if="contract.status === 'draft'">
                <Button variant="outline" size="sm" as-child>
                    <Link :href="edit(contract.id)">
                        {{ $t('common.edit') }}
                    </Link>
                </Button>
                <ConfirmAction
                    :url="send.url(contract.id)"
                    :label="$t('documents.send')"
                    :description="$t('documents.send_hint')"
                />
            </template>
            <ReasonButton
                v-if="['draft', 'sent'].includes(contract.status)"
                :url="cancel.url(contract.id)"
                :label="$t('documents.cancel')"
                :title="$t('documents.cancel_title')"
            />
        </div>
    </div>
</template>
