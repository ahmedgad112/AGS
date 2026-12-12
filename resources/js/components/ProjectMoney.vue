<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Plus } from '@lucide/vue';
import InvoiceStatusBadge from '@/components/InvoiceStatusBadge.vue';
import EditPaymentButton from '@/components/EditPaymentButton.vue';
import MoneyForm from '@/components/MoneyForm.vue';
import ReasonButton from '@/components/ReasonButton.vue';
import { Button } from '@/components/ui/button';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import { create, show } from '@/routes/admin/invoices';
import { store, update, voidMethod } from '@/routes/admin/projects/payouts';

export type Money = {
    invoices: {
        id: number;
        code: string;
        amount: string;
        paid: string;
        remaining: string;
        currency: string;
        status: string;
    }[];
    share: { total: string; paid: string; remaining: string } | null;
    unbilled: string;
    today: string;
    payouts: {
        id: number;
        amount: string;
        paid_on: string;
        method: string;
        note: string | null;
        voided: boolean;
    }[];
};

const props = defineProps<{
    projectId: number;
    currency: string;
    money: Money;
}>();

const can = useCan();
const { date, number } = useFormat();
const amount = (value: string, currency = props.currency) =>
    `${number(Number(value))} ${currency}`;
</script>

<template>
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <h2 class="font-medium">{{ $t('invoices.title') }}</h2>
            <Button v-if="can('invoices.manage')" size="sm" as-child>
                <Link :href="create({ query: { project: projectId } })">
                    <Plus class="size-4" />{{ $t('invoices.new') }}
                </Link>
            </Button>
        </div>
        <ul v-if="money.invoices.length" class="divide-y rounded-lg border">
            <li v-for="invoice in money.invoices" :key="invoice.id">
                <Link
                    :href="show(invoice.id)"
                    class="flex flex-wrap items-center justify-between gap-3 p-4 hover:bg-muted"
                >
                    <bdi class="font-medium">{{ invoice.code }}</bdi>
                    <span
                        class="flex flex-wrap items-center gap-3 text-sm tabular-nums"
                    >
                        <span>{{
                            amount(invoice.amount, invoice.currency)
                        }}</span>
                        <span class="text-muted-foreground">
                            {{ $t('invoices.remaining') }}:
                            {{ amount(invoice.remaining, invoice.currency) }}
                        </span>
                        <InvoiceStatusBadge :status="invoice.status" />
                    </span>
                </Link>
            </li>
        </ul>
        <p v-else class="text-sm text-muted-foreground">
            {{ $t('invoices.empty') }}
        </p>

        <section v-if="money.share" class="space-y-3 rounded-lg border p-5">
            <h2 class="font-medium">{{ $t('invoices.share') }}</h2>
            <p class="text-sm tabular-nums">
                {{ $t('invoices.total') }}: {{ amount(money.share.total) }} ·
                {{ $t('invoices.paid') }}: {{ amount(money.share.paid) }} ·
                {{ $t('invoices.remaining') }}:
                {{ amount(money.share.remaining) }}
            </p>
            <MoneyForm
                v-if="
                    can('invoices.manage') && Number(money.share.remaining) > 0
                "
                :url="store.url(projectId)"
                :remaining="money.share.remaining"
                :submit="$t('invoices.add_payout')"
            />
            <ul v-if="money.payouts.length" class="divide-y">
                <li
                    v-for="payout in money.payouts"
                    :key="payout.id"
                    class="flex flex-wrap items-center justify-between gap-3 py-2 text-sm"
                >
                    <span
                        class="tabular-nums"
                        :class="payout.voided && 'line-through opacity-60'"
                    >
                        {{ amount(payout.amount) }} ·
                        {{ date(payout.paid_on) }} ·
                        {{ $t(`invoices.methods.${payout.method}`) }}
                        <template v-if="payout.note">
                            · {{ payout.note }}
                        </template>
                    </span>
                    <span
                        v-if="can('invoices.manage') && !payout.voided"
                        class="flex gap-2"
                    >
                        <EditPaymentButton
                            :url="
                                update.url({
                                    project: projectId,
                                    payout: payout.id,
                                })
                            "
                            :payment="payout"
                            :max="
                                String(
                                    Number(money.share.remaining) +
                                        Number(payout.amount),
                                )
                            "
                        />
                        <ReasonButton
                            :url="
                                voidMethod.url({
                                    project: projectId,
                                    payout: payout.id,
                                })
                            "
                            :label="$t('invoices.void')"
                            :title="$t('invoices.void_title')"
                        />
                    </span>
                </li>
            </ul>
        </section>
    </div>
</template>
