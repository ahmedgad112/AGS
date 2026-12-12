<script setup lang="ts">
import { useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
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

/** An action that cannot be undone quietly: it asks why, and the reason is kept. */
const props = defineProps<{ url: string; label: string; title: string }>();

const open = ref(false);
const form = useForm({ reason: '' });

const submit = () =>
    form.put(props.url, {
        preserveScroll: true,
        onSuccess: () => {
            open.value = false;
            form.reset();
        },
    });
</script>

<template>
    <Button type="button" variant="outline" size="sm" @click="open = true">
        {{ label }}
    </Button>
    <Dialog v-model:open="open">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>{{ title }}</DialogTitle>
            </DialogHeader>
            <form class="grid gap-3" @submit.prevent="submit">
                <Input
                    v-model="form.reason"
                    required
                    maxlength="500"
                    :placeholder="$t('invoices.reason')"
                    :aria-label="$t('invoices.reason')"
                />
                <InputError :message="form.errors.reason" />
                <DialogFooter>
                    <Button type="button" variant="ghost" @click="open = false">
                        {{ $t('common.cancel') }}
                    </Button>
                    <Button type="submit" :disabled="form.processing">
                        {{ label }}
                    </Button>
                </DialogFooter>
            </form>
        </DialogContent>
    </Dialog>
</template>
