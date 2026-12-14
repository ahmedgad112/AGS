<script setup lang="ts">
import { router, useForm } from '@inertiajs/vue3';
import { Eye, Paperclip, Trash2 } from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FileDrop from '@/components/FileDrop.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import {
    destroy,
    download,
    preview,
    store,
} from '@/routes/admin/contracts/files';

/** The files kept with a contract. They are removed only while it is a draft. */
const props = defineProps<{
    contractId: number;
    files: { id: number; name: string; preview: 'pdf' | 'image' | null }[];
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
                // Not reset(): after a success the form's defaults are what was just sent,
                // so reset() would put the file back and upload it again, forever.
                onFinish: () => {
                    form.file = null;
                },
            });
        }
    },
);

// The first file that can be shown is open when the page is.
const shownId = ref<number | null>(
    props.files.find((file) => file.preview)?.id ?? null,
);
const shown = computed(() =>
    props.files.find((file) => file.id === shownId.value && file.preview),
);
const source = computed(() =>
    shown.value
        ? preview.url({
              contract: props.contractId,
              attachment: shown.value.id,
          })
        : '',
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
                    v-if="file.preview"
                    type="button"
                    size="sm"
                    class="ms-auto"
                    :variant="shownId === file.id ? 'secondary' : 'ghost'"
                    :aria-pressed="shownId === file.id"
                    @click="shownId = shownId === file.id ? null : file.id"
                >
                    <Eye class="size-4" />{{ $t('contracts.show_file') }}
                </Button>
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

        <div v-if="shown" class="space-y-2">
            <img
                v-if="shown.preview === 'image'"
                :src="source"
                :alt="shown.name"
                class="w-full rounded-md border bg-white"
            />
            <iframe
                v-else
                :key="shown.id"
                :src="source"
                :title="shown.name"
                class="h-[80svh] w-full rounded-md border bg-white"
            />
            <!-- Phones often cannot show a PDF inside a page. -->
            <a
                :href="source"
                target="_blank"
                rel="noopener"
                class="text-sm underline"
                >{{ $t('contracts.open_file') }}</a
            >
        </div>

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
