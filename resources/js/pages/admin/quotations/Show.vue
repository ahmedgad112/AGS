<script setup lang="ts">
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import ConfirmAction from '@/components/ConfirmAction.vue';
import DocumentStatusBadge from '@/components/DocumentStatusBadge.vue';
import InputError from '@/components/InputError.vue';
import ReasonButton from '@/components/ReasonButton.vue';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { show as showProject } from '@/routes/admin/projects';
import {
    accept,
    cancel,
    convert,
    edit,
    index,
    print,
    reject,
    send,
} from '@/routes/admin/quotations';

defineProps<{
    quotation: {
        id: number;
        code: string;
        title: string;
        client: string | null;
        total: string;
        currency: string;
        issued_on: string;
        valid_until: string | null;
        status: string;
        notes: string | null;
        cancel_reason: string | null;
        project_id: number | null;
        project: string | null;
    };
    items: {
        id: number;
        description: string;
        quantity: string;
        unit_price: string;
        total: string;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.quotations', href: index() }] },
});

const can = useCan();
const page = usePage();
const { date, number } = useFormat();
</script>

<template>
    <Head :title="quotation.code" />

    <div class="flex max-w-3xl flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    <bdi>{{ quotation.code }}</bdi> · {{ quotation.title }}
                </h1>
                <p class="text-sm text-muted-foreground">
                    {{ quotation.client }} · {{ date(quotation.issued_on) }}
                    <template v-if="quotation.valid_until">
                        · {{ $t('quotations.fields.valid_until') }}:
                        {{ date(quotation.valid_until) }}
                    </template>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <DocumentStatusBadge :status="quotation.status" />
                <Button variant="outline" size="sm" as-child>
                    <Link :href="print(quotation.id)">
                        <Printer class="size-4" />{{
                            $t('invoices.print.button')
                        }}
                    </Link>
                </Button>
            </div>
        </div>

        <ul class="divide-y rounded-lg border">
            <li
                v-for="item in items"
                :key="item.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <span class="min-w-0">{{ item.description }}</span>
                <span class="text-sm tabular-nums">
                    <bdi>
                        {{ number(Number(item.quantity)) }} ×
                        {{ number(Number(item.unit_price)) }}
                    </bdi>
                    =
                    <b>{{ number(Number(item.total)) }}</b>
                </span>
            </li>
            <li class="flex justify-between gap-3 p-4 font-semibold">
                <span>{{ $t('invoices.total') }}</span>
                <span class="tabular-nums">
                    {{ number(Number(quotation.total)) }}
                    {{ quotation.currency }}
                </span>
            </li>
        </ul>

        <p v-if="quotation.notes" class="whitespace-pre-line" dir="auto">
            {{ quotation.notes }}
        </p>
        <p v-if="quotation.cancel_reason" class="text-sm text-destructive">
            {{ $t('invoices.reason') }}: {{ quotation.cancel_reason }}
        </p>
        <p v-if="quotation.project_id" class="text-sm">
            {{ $t('documents.project') }}:
            <Link :href="showProject(quotation.project_id)" class="underline">
                {{ quotation.project }}
            </Link>
        </p>

        <InputError :message="page.props.errors.status" />
        <div v-if="can('quotations.manage')" class="flex flex-wrap gap-2">
            <template v-if="quotation.status === 'draft'">
                <Button variant="outline" size="sm" as-child>
                    <Link :href="edit(quotation.id)">
                        {{ $t('common.edit') }}
                    </Link>
                </Button>
                <ConfirmAction
                    :url="send.url(quotation.id)"
                    :label="$t('documents.send')"
                    :description="$t('documents.send_hint')"
                />
            </template>
            <ConfirmAction
                v-if="quotation.status === 'sent'"
                :url="accept.url(quotation.id)"
                :label="$t('quotations.accept')"
                :description="$t('quotations.accept_hint')"
            />
            <ConfirmAction
                v-if="['sent', 'expired'].includes(quotation.status)"
                :url="reject.url(quotation.id)"
                :label="$t('quotations.reject')"
                :description="$t('quotations.reject_hint')"
            />
            <ConfirmAction
                v-if="
                    quotation.status === 'accepted' &&
                    !quotation.project_id &&
                    can('projects.create')
                "
                :url="convert.url(quotation.id)"
                method="post"
                :label="$t('quotations.convert')"
                :description="$t('quotations.convert_hint')"
            />
            <ReasonButton
                v-if="['draft', 'sent', 'expired'].includes(quotation.status)"
                :url="cancel.url(quotation.id)"
                :label="$t('documents.cancel')"
                :title="$t('documents.cancel_title')"
            />
        </div>
    </div>
</template>
