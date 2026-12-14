<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Paperclip, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FileDrop from '@/components/FileDrop.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { destroy, download, store } from '@/routes/admin/contracts/files';

/** The files kept with a contract. They are removed only while it is a draft. */
const props = defineProps<{
    contractId: number;
    files: { id: number; name: string }[];
    canAdd: boolean;
    canRemove: boolean;
}>();

const form = useForm({ file: null as File | null });
watch(
    () => form.file,
    (file) => {
        if (file) {
            form.post(store.url(props.contractId), {
                preserveScroll: true,
                onFinish: () => form.reset(),
            });
        }
    },
);

const removing = ref<number | null>(null);
const remove = () => {
    if (removing.value !== null) {
        router.delete(
            destroy.url({
                contract: props.contractId,
                attachment: removing.value,
            }),
            { preserveScroll: true },
        );
    }
};
</script>

<template>
    <section
        v-if="files.length || canAdd"
        class="space-y-3 rounded-lg border p-5"
    >
        <h2 class="font-medium">{{ $t('contracts.files') }}</h2>

        <ul v-if="files.length" class="divide-y">
            <li
                v-for="file in files"
                :key="file.id"
                class="flex items-center justify-between gap-3 py-2"
            >
                <a
                    :href="
                        download.url({
                            contract: contractId,
                            attachment: file.id,
                        })
                    "
                    class="flex min-w-0 items-center gap-2 text-sm underline"
                >
                    <Paperclip class="size-4 shrink-0" />
                    <bdi class="truncate">{{ file.name }}</bdi>
                </a>
                <Button
                    v-if="canRemove"
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="$t('common.delete')"
                    @click="removing = file.id"
                >
                    <Trash2 class="size-4" />
                </Button>
            </li>
        </ul>

        <div v-if="canAdd" class="space-y-1">
            <FileDrop
                id="contract-file"
                v-model="form.file"
                accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip"
                :hint="$t('contracts.file_hint')"
                :disabled="form.processing"
                :aria-label="$t('contracts.add_file')"
            />
            <InputError :message="form.errors.file" />
        </div>

        <ConfirmDialog
            :open="removing !== null"
            :title="$t('common.delete_title')"
            :description="$t('contracts.remove_file')"
            @update:open="removing = null"
            @confirm="remove"
        />
    </section>
</template>
