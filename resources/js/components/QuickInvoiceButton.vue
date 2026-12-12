<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { Receipt } from '@lucide/vue';
import { computed, ref } from 'vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import { store } from '@/routes/admin/invoices';

/** Bills a project in one step: what is left of its price, or a share of the price. */
const props = defineProps<{
    projectId: number;
    currency: string;
    contractValue: string | null;
    unbilled: string;
    today: string;
}>();

const { number } = useFormat();
const open = ref(false);
const price = computed(() => Number(props.contractValue ?? 0));
const left = computed(() => Number(props.unbilled));

const mode = ref<'rest' | 'percent' | 'amount'>('rest');
const percent = ref('50');
const typed = ref('');

const form = useForm({
    project_id: props.projectId,
    amount: '',
    issued_on: '',
});

const amount = computed(() => {
    if (mode.value === 'percent') {
        return (Math.round(price.value * Number(percent.value)) / 100).toFixed(
            2,
        );
    }

    return mode.value === 'rest' ? props.unbilled : typed.value;
});

const show = () => {
    mode.value =
        left.value > 0 ? 'rest' : price.value > 0 ? 'percent' : 'amount';
    form.clearErrors();
    open.value = true;
};

const submit = () => {
    form.amount = String(amount.value);
    form.issued_on = props.today;
    form.post(store.url());
};
</script>

<template>
    <Button type="button" @click="show">
        <Receipt class="size-4" />{{ $t('invoices.quick') }}
    </Button>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('invoices.quick') }}</DialogTitle>
            </DialogHeader>
            <form class="grid gap-3 text-sm" @submit.prevent="submit">
                <label v-if="left > 0" class="flex items-center gap-2">
                    <input v-model="mode" type="radio" value="rest" />
                    {{ $t('invoices.quick_rest') }}
                </label>
                <label v-if="price > 0" class="flex items-center gap-2">
                    <input v-model="mode" type="radio" value="percent" />
                    {{ $t('invoices.quick_percent') }}
                </label>
                <Input
                    v-if="mode === 'percent'"
                    v-model="percent"
                    type="number"
                    step="0.01"
                    min="0.01"
                    max="100"
                    required
                    :aria-label="$t('invoices.quick_percent')"
                />
                <label class="flex items-center gap-2">
                    <input v-model="mode" type="radio" value="amount" />
                    {{ $t('invoices.quick_amount') }}
                </label>
                <Input
                    v-if="mode === 'amount'"
                    v-model="typed"
                    type="number"
                    step="0.01"
                    min="0.01"
                    required
                    :aria-label="$t('invoices.fields.amount')"
                />
                <p class="text-lg font-semibold tabular-nums">
                    {{ number(Number(amount)) }} {{ currency }}
                </p>
                <InputError :message="form.errors.amount" />
                <InputError :message="form.errors.project_id" />
                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        {{ $t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ $t('invoices.quick') }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
