<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Printer } from '@lucide/vue';
import InvoiceStatusBadge from '@/components/InvoiceStatusBadge.vue';
import MoneyForm from '@/components/MoneyForm.vue';
import EditPaymentButton from '@/components/EditPaymentButton.vue';
import ReasonButton from '@/components/ReasonButton.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { cancel, index, print, publish } from '@/routes/admin/invoices';
import { edit } from '@/routes/admin/invoices/design';
import { store, update, voidMethod } from '@/routes/admin/invoices/payments';
import { show as showProject } from '@/routes/admin/projects';

const props = defineProps<{
    invoice: {
        id: number;
        code: string;
        project: string | null;
        project_id: number;
        client: string | null;
        amount: string;
        paid: string;
        remaining: string;
        currency: string;
        issued_on: string;
        due_on: string | null;
        status: string;
        published: boolean;
        notes: string | null;
        cancel_reason: string | null;
    };
    payments: {
        id: number;
        amount: string;
        paid_on: string;
        method: string;
        note: string | null;
        voided: boolean;
        void_reason: string | null;
    }[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.invoices', href: index() }] },
});

const can = useCan();
const togglePublished = () =>
    router.put(
        publish.url(props.invoice.id),
        { publish: !props.invoice.published },
        { preserveScroll: true },
    );
const { date, number } = useFormat();
const money = (value: string) =>
    `${number(Number(value))} ${props.invoice.currency}`;
</script>

<template>
    <Head :title="invoice.code" />

    <div class="flex max-w-3xl flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">
                    <bdi>{{ invoice.code }}</bdi>
                </h1>
                <p class="text-sm text-muted-foreground">
                    <Link
                        :href="showProject(invoice.project_id)"
                        class="underline"
                        >{{ invoice.project }}</Link
                    >
                    · {{ invoice.client }} · {{ date(invoice.issued_on) }}
                    <template v-if="invoice.due_on">
                        · {{ $t('invoices.fields.due_on') }}:
                        {{ date(invoice.due_on) }}
                    </template>
                </p>
            </div>
            <div class="flex items-center gap-2">
                <Badge :variant="invoice.published ? 'default' : 'outline'">
                    {{
                        $t(
                            invoice.published
                                ? 'invoices.published'
                                : 'invoices.unpublished',
                        )
                    }}
                </Badge>
                <Button
                    v-if="
                        can('invoices.manage') && invoice.status !== 'cancelled'
                    "
                    size="sm"
                    :variant="invoice.published ? 'outline' : 'default'"
                    @click="togglePublished"
                >
                    {{
                        $t(
                            invoice.published
                                ? 'invoices.unpublish'
                                : 'invoices.publish',
                        )
                    }}
                </Button>
                <InvoiceStatusBadge :status="invoice.status" />
                <Button
                    v-if="can('invoices.manage')"
                    variant="outline"
                    size="sm"
                    as-child
                >
                    <Link :href="edit(invoice.id)">
                        {{ $t('designer.title') }}
                    </Link>
                </Button>
                <Button variant="outline" size="sm" as-child>
                    <Link :href="print(invoice.id)">
                        <Printer class="size-4" />{{
                            $t('invoices.print.button')
                        }}
                    </Link>
                </Button>
                <ReasonButton
                    v-if="
                        can('invoices.manage') && invoice.status !== 'cancelled'
                    "
                    :url="cancel.url(invoice.id)"
                    :label="$t('invoices.cancel')"
                    :title="$t('invoices.cancel_title')"
                />
            </div>
        </div>

        <dl class="grid gap-3 sm:grid-cols-3">
            <div
                class="rounded-lg border border-indigo-500/30 bg-indigo-500/10 p-4"
            >
                <dt class="text-sm">{{ $t('invoices.total') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ money(invoice.amount) }}
                </dd>
            </div>
            <div
                class="rounded-lg border border-emerald-500/30 bg-emerald-500/10 p-4"
            >
                <dt class="text-sm">{{ $t('invoices.paid') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ money(invoice.paid) }}
                </dd>
            </div>
            <div
                class="rounded-lg border border-amber-500/30 bg-amber-500/10 p-4"
            >
                <dt class="text-sm">{{ $t('invoices.remaining') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ money(invoice.remaining) }}
                </dd>
            </div>
        </dl>

        <p v-if="invoice.notes" class="text-sm">{{ invoice.notes }}</p>
        <p v-if="invoice.cancel_reason" class="text-sm text-destructive">
            {{ invoice.cancel_reason }}
        </p>

        <section
            v-if="can('invoices.manage') && Number(invoice.remaining) > 0"
            class="space-y-3 rounded-lg border p-5"
        >
            <h2 class="font-medium">{{ $t('invoices.add_payment') }}</h2>
            <MoneyForm
                :url="store.url(invoice.id)"
                :remaining="invoice.remaining"
                :submit="$t('invoices.add_payment')"
            />
        </section>

        <section class="space-y-2">
            <h2 class="font-medium">{{ $t('invoices.payments') }}</h2>
            <ul v-if="payments.length" class="cards">
                <li
                    v-for="payment in payments"
                    :key="payment.id"
                    class="flex flex-wrap items-center justify-between gap-3 p-4"
                >
                    <span :class="payment.voided && 'opacity-60'">
                        <span
                            class="block font-medium tabular-nums"
                            :class="payment.voided && 'line-through'"
                        >
                            {{ money(payment.amount) }}
                        </span>
                        <span class="text-sm text-muted-foreground">
                            {{ date(payment.paid_on) }} ·
                            {{ $t(`invoices.methods.${payment.method}`) }}
                            <template v-if="payment.note">
                                · {{ payment.note }}
                            </template>
                            <template v-if="payment.voided">
                                · {{ $t('invoices.voided') }}:
                                {{ payment.void_reason }}
                            </template>
                        </span>
                    </span>
                    <span
                        v-if="can('invoices.manage') && !payment.voided"
                        class="flex gap-2"
                    >
                        <EditPaymentButton
                            :url="
                                update.url({
                                    invoice: invoice.id,
                                    payment: payment.id,
                                })
                            "
                            :payment="payment"
                            :max="
                                String(
                                    Number(invoice.remaining) +
                                        Number(payment.amount),
                                )
                            "
                        />
                        <ReasonButton
                            :url="
                                voidMethod.url({
                                    invoice: invoice.id,
                                    payment: payment.id,
                                })
                            "
                            :label="$t('invoices.void')"
                            :title="$t('invoices.void_title')"
                        />
                    </span>
                </li>
            </ul>
            <p v-else class="text-sm text-muted-foreground">
                {{ $t('invoices.no_payments') }}
            </p>
        </section>
    </div>
</template>
