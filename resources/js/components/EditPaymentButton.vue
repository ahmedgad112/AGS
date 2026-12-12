<script setup lang="ts">
import { Pencil } from '@lucide/vue';
import { ref } from 'vue';
import MoneyForm from '@/components/MoneyForm.vue';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

defineProps<{
    url: string;
    /** The most this payment may become: what remains plus what it already is. */
    max: string;
    payment: {
        amount: string;
        paid_on: string;
        method: string;
        note: string | null;
    };
}>();

const open = ref(false);
</script>

<template>
    <Button type="button" variant="outline" size="sm" @click="open = true">
        <Pencil class="size-4" />{{ $t('common.edit') }}
    </Button>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ $t('invoices.edit_payment') }}</DialogTitle>
            </DialogHeader>
            <MoneyForm
                :url="url"
                :remaining="max"
                :payment="payment"
                :submit="$t('common.save')"
                @saved="open = false"
            />
        </DialogContent>
    </Dialog>
</template>
