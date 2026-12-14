<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import FileDrop from '@/components/FileDrop.vue';
import InputError from '@/components/InputError.vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, store, update } from '@/routes/admin/contracts';

const props = defineProps<{
    contract: {
        id: number;
        client_id: number;
        quotation_id: number | null;
        project_id: number | null;
        title: string;
        body: string;
    } | null;
    clients: { id: number; name: string }[];
    quotations: {
        id: number;
        client_id: number;
        code: string;
        title: string;
    }[];
    projects: { id: number; client_id: number; name: string }[];
    upload: boolean;
    today: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.contracts', href: index() }] },
});

const form = useForm({
    client_id: (props.contract?.client_id ?? '') as number | '',
    quotation_id: (props.contract?.quotation_id ?? '') as number | '',
    project_id: (props.contract?.project_id ?? '') as number | '',
    title: props.contract?.title ?? '',
    body: props.contract?.body ?? '',
    file: null as File | null,
    signed_on: '',
});

// No file, no signing date.
watch(
    () => form.file,
    (file) => {
        if (!file) {
            form.signed_on = '';
        }
    },
);
const errors = computed(() => form.errors as Record<string, string>);

// Only the chosen client's papers can be linked.
const quotations = computed(() =>
    props.quotations
        .filter((item) => item.client_id === form.client_id)
        .map((item) => ({
            value: item.id,
            label: `${item.code} — ${item.title}`,
        })),
);
const projects = computed(() =>
    props.projects
        .filter((item) => item.client_id === form.client_id)
        .map((item) => ({ value: item.id, label: item.name })),
);
const changeClient = () => {
    form.quotation_id = '';
    form.project_id = '';
};
const statusError = computed(
    () => (form.errors as Record<string, string>).status,
);

const save = () => {
    if (props.contract) {
        // The file fields belong to a new contract only.
        form.transform((data) => ({
            ...data,
            file: undefined,
            signed_on: undefined,
        })).put(update.url(props.contract.id));
    } else {
        form.transform((data) => ({
            ...data,
            signed_on: data.signed_on || undefined,
        })).post(store.url());
    }
};
</script>

<template>
    <Head
        :title="
            $t(
                contract
                    ? 'contracts.edit'
                    : upload
                      ? 'contracts.upload'
                      : 'contracts.new',
            )
        "
    />

    <form
        class="grid max-w-3xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="save"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{
                $t(
                    contract
                        ? 'contracts.edit'
                        : upload
                          ? 'contracts.upload'
                          : 'contracts.new',
                )
            }}
        </h1>
        <FormField
            id="client_id"
            :label="$t('documents.client')"
            :error="form.errors.client_id"
        >
            <SelectBox
                id="client_id"
                v-model="form.client_id"
                required
                :options="
                    clients.map((item) => ({
                        value: item.id,
                        label: item.name,
                    }))
                "
                :placeholder="$t('form.choose')"
                @change="changeClient"
            />
        </FormField>
        <FormField
            id="title"
            :label="$t('documents.title')"
            :error="form.errors.title"
        >
            <Input id="title" v-model="form.title" required maxlength="255" />
        </FormField>
        <FormField
            id="quotation_id"
            :label="$t('contracts.quotation')"
            :error="form.errors.quotation_id"
        >
            <SelectBox
                id="quotation_id"
                v-model="form.quotation_id"
                :options="quotations"
                :placeholder="$t('contracts.none')"
            />
        </FormField>
        <FormField
            id="project_id"
            :label="$t('documents.project')"
            :error="form.errors.project_id"
        >
            <SelectBox
                id="project_id"
                v-model="form.project_id"
                :options="projects"
                :placeholder="$t('contracts.none')"
            />
        </FormField>
        <template v-if="!contract">
            <FormField
                id="file"
                :label="$t('contracts.file')"
                :error="errors.file"
                class="sm:col-span-2"
            >
                <FileDrop
                    id="file"
                    v-model="form.file"
                    accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp,.zip"
                    :hint="$t('contracts.file_hint')"
                    :required="upload"
                />
            </FormField>
            <FormField
                v-if="form.file"
                id="signed_on"
                :label="$t('contracts.signed_on')"
                :error="errors.signed_on"
                class="sm:col-span-2"
            >
                <Input
                    id="signed_on"
                    v-model="form.signed_on"
                    type="date"
                    :max="today"
                />
                <p class="text-xs text-muted-foreground">
                    {{ $t('contracts.signed_hint') }}
                </p>
            </FormField>
        </template>
        <FormField
            v-if="!upload"
            id="body"
            :label="$t('contracts.body')"
            :error="form.errors.body"
            class="sm:col-span-2"
        >
            <textarea
                id="body"
                v-model="form.body"
                rows="16"
                :required="!upload && !contract && !form.file"
                dir="auto"
                class="rounded-md border bg-background px-3 py-2 text-sm leading-relaxed"
            />
        </FormField>
        <InputError class="sm:col-span-2" :message="statusError" />
        <div class="flex gap-2 sm:col-span-2">
            <Button type="submit" :disabled="form.processing">
                {{ $t('common.save') }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index()">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>
    </form>
</template>
