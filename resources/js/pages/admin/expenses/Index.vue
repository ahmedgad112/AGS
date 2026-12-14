<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Paperclip, Plus } from '@lucide/vue';
import { useDebounceFn } from '@vueuse/core';
import { reactive, ref } from 'vue';
import DataPagination from '@/components/DataPagination.vue';
import EmptyState from '@/components/EmptyState.vue';
import ExpenseForm from '@/components/ExpenseForm.vue';
import type { Expense } from '@/components/ExpenseForm.vue';
import ReasonButton from '@/components/ReasonButton.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useCan } from '@/composables/useCan';
import { useFormat } from '@/composables/useFormat';
import {
    index,
    receipt,
    store,
    update,
    voidMethod,
} from '@/routes/admin/expenses';
import type { Paginated } from '@/types';

type Row = Expense & {
    id: number;
    project: string | null;
    voided: boolean;
    void_reason: string | null;
    receipt: { id: number; name: string } | null;
};

const props = defineProps<{
    expenses: Paginated<Row>;
    totals: { currency: string; total: string }[];
    projects: { id: number; name: string; currency: string }[];
    categories: string[];
    filters: { search: string; category: string; project: number | '' };
    today: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.expenses', href: index() }] },
});

const can = useCan();
const { date, number } = useFormat();

const filters = reactive({ ...props.filters });
const apply = () =>
    router.get(
        index.url(),
        {
            ...(filters.search ? { search: filters.search } : {}),
            ...(filters.category ? { category: filters.category } : {}),
            ...(filters.project ? { project: filters.project } : {}),
        },
        { preserveState: true, replace: true },
    );
const applySoon = useDebounceFn(apply, 300);

const adding = ref(false);
const editing = ref<Row | null>(null);
</script>

<template>
    <Head :title="$t('expenses.title')" />

    <div class="flex flex-col gap-4 p-4 md:p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('expenses.title') }}
            </h1>
            <Button v-if="can('expenses.manage')" @click="adding = true">
                <Plus class="size-4" />{{ $t('expenses.new') }}
            </Button>
        </div>

        <dl v-if="totals.length" class="flex flex-wrap gap-3">
            <div
                v-for="row in totals"
                :key="row.currency"
                class="rounded-lg border border-rose-500/30 bg-rose-500/10 p-4 text-rose-700 dark:text-rose-300"
            >
                <dt class="text-sm">{{ $t('invoices.total') }}</dt>
                <dd class="text-2xl font-semibold tabular-nums">
                    {{ number(Number(row.total)) }} {{ row.currency }}
                </dd>
            </div>
        </dl>

        <div class="flex flex-wrap items-center gap-2">
            <Input
                v-model="filters.search"
                type="search"
                class="max-w-xs"
                :placeholder="$t('expenses.search')"
                :aria-label="$t('expenses.search')"
                @update:model-value="applySoon"
            />
            <select
                v-model="filters.category"
                class="h-9 rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('expenses.fields.category')"
                @change="apply"
            >
                <option value="">{{ $t('expenses.all_categories') }}</option>
                <option v-for="value in categories" :key="value" :value="value">
                    {{ $t(`expenses.categories.${value}`) }}
                </option>
            </select>
            <select
                v-model="filters.project"
                class="h-9 max-w-xs rounded-md border bg-background px-3 text-sm"
                :aria-label="$t('invoices.fields.project_id')"
                @change="apply"
            >
                <option value="">{{ $t('expenses.all_projects') }}</option>
                <option
                    v-for="item in projects"
                    :key="item.id"
                    :value="item.id"
                >
                    {{ item.name }}
                </option>
            </select>
        </div>

        <ul v-if="expenses.data.length" class="divide-y rounded-lg border">
            <li
                v-for="expense in expenses.data"
                :key="expense.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <span class="min-w-0" :class="expense.voided && 'opacity-60'">
                    <span
                        class="block font-medium"
                        :class="expense.voided && 'line-through'"
                    >
                        {{ expense.description }}
                    </span>
                    <span class="text-sm text-muted-foreground">
                        {{ $t(`expenses.categories.${expense.category}`) }} ·
                        {{ date(expense.spent_on) }}
                        <template v-if="expense.project">
                            · {{ expense.project }}
                        </template>
                        <template v-if="expense.voided">
                            · {{ $t('invoices.voided') }}:
                            {{ expense.void_reason }}
                        </template>
                    </span>
                </span>
                <span class="flex flex-wrap items-center gap-3">
                    <span
                        class="font-medium tabular-nums"
                        :class="expense.voided && 'line-through opacity-60'"
                    >
                        {{ number(Number(expense.amount)) }}
                        {{ expense.currency }}
                    </span>
                    <Button
                        v-if="expense.receipt"
                        variant="ghost"
                        size="sm"
                        as-child
                    >
                        <a
                            :href="
                                receipt.url({
                                    expense: expense.id,
                                    attachment: expense.receipt.id,
                                })
                            "
                        >
                            <Paperclip class="size-4" />{{
                                $t('expenses.fields.receipt')
                            }}
                        </a>
                    </Button>
                    <template v-if="can('expenses.manage') && !expense.voided">
                        <Button
                            variant="outline"
                            size="sm"
                            @click="editing = expense"
                        >
                            {{ $t('common.edit') }}
                        </Button>
                        <ReasonButton
                            :url="voidMethod.url(expense.id)"
                            :label="$t('invoices.void')"
                            :title="$t('invoices.void_title')"
                        />
                    </template>
                </span>
            </li>
        </ul>
        <EmptyState v-else :title="$t('expenses.empty')" />
        <DataPagination :page="expenses" />

        <Dialog v-model:open="adding">
            <DialogContent class="max-h-[90svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ $t('expenses.new') }}</DialogTitle>
                </DialogHeader>
                <ExpenseForm
                    :url="store.url()"
                    :projects="projects"
                    :categories="categories"
                    :today="today"
                    @saved="adding = false"
                />
            </DialogContent>
        </Dialog>
        <Dialog :open="!!editing" @update:open="editing = null">
            <DialogContent class="max-h-[90svh] overflow-y-auto">
                <DialogHeader>
                    <DialogTitle>{{ $t('expenses.edit') }}</DialogTitle>
                </DialogHeader>
                <ExpenseForm
                    v-if="editing"
                    :key="editing.id"
                    :url="update.url(editing.id)"
                    :expense="editing"
                    :projects="projects"
                    :categories="categories"
                    :today="today"
                    @saved="editing = null"
                />
            </DialogContent>
        </Dialog>
    </div>
</template>
