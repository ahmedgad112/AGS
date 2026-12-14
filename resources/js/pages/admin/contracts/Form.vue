<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import FileDrop from '@/components/FileDrop.vue';
import InputError from '@/components/InputError.vue';
import RichEditor from '@/components/RichEditor.vue';
import SelectBox from '@/components/SelectBox.vue';
import FormField from '@/components/site/FormField.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, store, update } from '@/routes/admin/contracts';

type Party = 'client' | 'employee' | 'partner';
type Named = { id: number; name: string };

const props = defineProps<{
    contract: {
        id: number;
        party_type: Party;
        client_id: number | null;
        employee_id: number | null;
        partner_id: number | null;
        party_name: string | null;
        quotation_id: number | null;
        project_id: number | null;
        title: string;
        body: string;
    } | null;
    parties: Party[];
    clients: Named[];
    employees: Named[];
    partners: Named[];
    quotations: {
        id: number;
        client_id: number;
        code: string;
        title: string;
    }[];
    projects: { id: number; client_id: number; name: string }[];
    upload: boolean;
    today: string;
    templates: {
        key: string;
        party: Party;
        name: string;
        title: string;
        body: string;
    }[];
    companyName: string;
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.contracts', href: index() }] },
});

const form = useForm({
    party_type: (props.contract?.party_type ?? 'client') as Party,
    client_id: (props.contract?.client_id ?? '') as number | '',
    employee_id: (props.contract?.employee_id ?? '') as number | '',
    partner_id: (props.contract?.partner_id ?? '') as number | '',
    party_name: props.contract?.party_name ?? '',
    quotation_id: (props.contract?.quotation_id ?? '') as number | '',
    project_id: (props.contract?.project_id ?? '') as number | '',
    title: props.contract?.title ?? '',
    body: props.contract?.body ?? '',
    file: null as File | null,
    signed_on: '',
});
const errors = computed(() => form.errors as Record<string, string>);

// No file, no signing date.
watch(
    () => form.file,
    (file) => {
        if (!file) {
            form.signed_on = '';
        }
    },
);

const options = (list: Named[]) =>
    list.map((item) => ({ value: item.id, label: item.name }));
const partyName = computed(() => {
    const list = {
        client: props.clients,
        employee: props.employees,
        partner: props.partners,
    }[form.party_type];
    const id = {
        client: form.client_id,
        employee: form.employee_id,
        partner: form.partner_id,
    }[form.party_type];

    return list.find((item) => item.id === id)?.name ?? form.party_name;
});

// A ready template fills the text; the person then edits it.
const chosen = ref('');
const subject = ref('');
const filled = ref('');
const replacing = ref(false);
const templates = computed(() =>
    props.templates.filter((item) => item.party === form.party_type),
);
const escape = (value: string) =>
    value
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;');
const titleFor = (title: string) =>
    title.replaceAll('{subject}', subject.value.trim() || '[....]');
let filledTitle = '';

const fill = () => {
    const template = templates.value.find((item) => item.key === chosen.value);

    if (!template) {
        return;
    }

    // A title the person typed is left alone.
    if (!form.title || form.title === filledTitle) {
        form.title = filledTitle = titleFor(template.title);
    }

    form.body = filled.value = template.body
        .replaceAll('{company}', escape(props.companyName))
        .replaceAll('{client}', escape(partyName.value || '[....]'))
        .replaceAll('{subject}', escape(subject.value.trim() || '[....]'))
        .replaceAll('{date}', props.today);
};
const untouched = () => !form.body || form.body === filled.value;
// Written text is never replaced without asking.
const pickTemplate = () => (untouched() ? fill() : (replacing.value = true));
// The names follow what is chosen or typed for as long as the text was not edited.
watch([partyName, subject], () => {
    if (chosen.value && form.body === filled.value) {
        fill();
    }
});

const changeClient = () => {
    form.quotation_id = '';
    form.project_id = '';
};
const changeParty = () => {
    chosen.value = '';
    changeClient();
};

// Only the chosen client's papers can be linked, and the box shows only if there are any.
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

const heading = computed(() =>
    props.contract
        ? 'contracts.edit'
        : props.upload
          ? 'contracts.upload'
          : 'contracts.new',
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
    <Head :title="$t(heading)" />

    <form
        class="grid max-w-5xl content-start gap-4 p-4 sm:grid-cols-2 md:p-6"
        @submit.prevent="save"
    >
        <h1 class="text-2xl font-semibold tracking-tight sm:col-span-2">
            {{ $t(heading) }}
        </h1>

        <FormField
            id="party_type"
            :label="$t('contracts.party_type')"
            :error="errors.party_type"
        >
            <SelectBox
                id="party_type"
                v-model="form.party_type"
                :options="
                    parties.map((value) => ({
                        value,
                        label: $t(`contracts.parties.${value}`),
                    }))
                "
                @change="changeParty"
            />
        </FormField>

        <FormField
            v-if="form.party_type === 'client'"
            id="client_id"
            :label="$t('documents.client')"
            :error="form.errors.client_id"
        >
            <SelectBox
                id="client_id"
                v-model="form.client_id"
                required
                :options="options(clients)"
                :placeholder="$t('form.choose')"
                @change="changeClient"
            />
        </FormField>
        <FormField
            v-else-if="form.party_type === 'employee'"
            id="employee_id"
            :label="$t('contracts.parties.employee')"
            :error="errors.employee_id"
        >
            <SelectBox
                id="employee_id"
                v-model="form.employee_id"
                :options="options(employees)"
                :placeholder="$t('contracts.not_recorded')"
            />
        </FormField>
        <FormField
            v-else
            id="partner_id"
            :label="$t('contracts.parties.partner')"
            :error="errors.partner_id"
        >
            <SelectBox
                id="partner_id"
                v-model="form.partner_id"
                :options="options(partners)"
                :placeholder="$t('contracts.not_recorded')"
            />
        </FormField>

        <FormField
            v-if="
                (form.party_type === 'employee' && !form.employee_id) ||
                (form.party_type === 'partner' && !form.partner_id)
            "
            id="party_name"
            :label="$t('contracts.party_name')"
            :error="errors.party_name"
            class="sm:col-span-2"
        >
            <Input
                id="party_name"
                v-model="form.party_name"
                required
                maxlength="255"
            />
        </FormField>

        <FormField
            id="title"
            :label="$t('documents.title')"
            :error="form.errors.title"
            class="sm:col-span-2"
        >
            <Input id="title" v-model="form.title" required maxlength="255" />
        </FormField>

        <FormField
            v-if="quotations.length"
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
            v-if="projects.length"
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

        <template v-if="!upload">
            <FormField
                id="template"
                :label="$t('contracts.template')"
                :class="chosen !== 'other' && 'sm:col-span-2'"
            >
                <SelectBox
                    id="template"
                    v-model="chosen"
                    :options="
                        templates.map((item) => ({
                            value: item.key,
                            label: item.name,
                        }))
                    "
                    :placeholder="$t('contracts.no_template')"
                    @change="pickTemplate"
                />
                <p class="text-xs text-muted-foreground">
                    {{ $t('contracts.template_hint') }}
                </p>
            </FormField>
            <FormField
                v-if="chosen === 'other'"
                id="subject"
                :label="$t('contracts.subject')"
            >
                <Input id="subject" v-model="subject" maxlength="150" />
            </FormField>

            <div class="space-y-2 sm:col-span-2">
                <p class="text-sm font-medium">{{ $t('contracts.body') }}</p>
                <RichEditor v-model="form.body" :label="$t('contracts.body')" />
                <InputError :message="form.errors.body" />
            </div>
        </template>
        <ConfirmDialog
            v-model:open="replacing"
            :title="$t('contracts.template')"
            :description="$t('contracts.replace_terms')"
            @confirm="fill"
        />

        <InputError class="sm:col-span-2" :message="errors.status" />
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
