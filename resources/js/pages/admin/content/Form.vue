<script setup lang="ts">
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';
import ContentIcon from '@/components/ContentIcon.vue';
import InputError from '@/components/InputError.vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useCan } from '@/composables/useCan';
import { index, store, update } from '@/routes/admin/content';

type Field = {
    name: string;
    type: string;
    translated: boolean;
    required: boolean;
    options: { value: string | number; label: string }[] | null;
};

const props = defineProps<{
    type: string;
    id: number | null;
    fields: Field[];
    values: Record<string, any>;
    icons: string[];
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.content', href: index('services') }],
    },
});

const can = useCan();

const columnsOf = (field: Field) =>
    field.translated ? [`${field.name}_en`, `${field.name}_ar`] : [field.name];

// One input per database column: translated fields get an English and an Arabic one.
const inputs = computed(() =>
    props.fields.flatMap((field) =>
        columnsOf(field).map((column) => ({
            field,
            column,
            locale: field.translated ? column.slice(-2) : null,
        })),
    ),
);

const isUpload = (type: string) => type === 'image' || type === 'gallery';

// Uploads start empty; the existing files are only shown as a preview.
const initial: Record<string, any> = {};

for (const field of props.fields) {
    for (const column of columnsOf(field)) {
        if (field.type === 'image') {
            initial[column] = null;
        } else if (field.type === 'gallery') {
            initial[column] = [];
        } else {
            initial[column] = props.values[column];
        }
    }
}

const form = useForm<Record<string, any>>(initial);

const errorFor = (column: string) =>
    Object.entries(form.errors as Record<string, string>).find(
        ([key]) => key === column || key.startsWith(`${column}.`),
    )?.[1];

const directionFor = (locale: string | null) =>
    locale === 'ar' ? 'rtl' : locale === 'en' ? 'ltr' : 'auto';

const inputType = (type: string) =>
    ['number', 'date', 'url'].includes(type) ? type : 'text';

const previews = (column: string): string[] =>
    ([] as string[]).concat(props.values[column] ?? []);

const pickFiles = (column: string, type: string, event: Event) => {
    const files = Array.from((event.target as HTMLInputElement).files ?? []);
    form[column] = type === 'gallery' ? files : (files[0] ?? null);
};

const toggle = (column: string, value: string | number, checked: boolean) => {
    const selected = form[column] as (string | number)[];
    form[column] = checked
        ? [...selected, value]
        : selected.filter((item) => item !== value);
};

const submit = () => {
    const id = props.id;
    const url =
        id === null
            ? store.url(props.type)
            : update.url({ type: props.type, id });

    // PHP only reads uploaded files from POST requests, so the method is spoofed.
    form.transform((data) =>
        id === null ? data : { ...data, _method: 'put' },
    ).post(url, {
        preserveScroll: true,
        forceFormData: props.fields.some((field) => isUpload(field.type)),
    });
};
</script>

<template>
    <Head :title="id === null ? $t('content.new') : $t('content.edit')" />

    <form
        class="flex max-w-3xl flex-col gap-5 p-4 md:p-6"
        @submit.prevent="submit"
    >
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t(`content.types.${type}`) }} ·
            {{ id === null ? $t('content.new') : $t('content.edit') }}
        </h1>

        <div
            v-for="{ field, column, locale } in inputs"
            :key="column"
            class="grid gap-2"
        >
            <Label
                v-if="field.type === 'boolean'"
                class="flex items-center gap-2"
            >
                <Checkbox
                    v-model="form[column]"
                    :disabled="
                        column === 'is_published' && !can('content.publish')
                    "
                />
                {{ $t(`content.fields.${field.name}`) }}
            </Label>
            <template v-else>
                <Label :for="column">
                    {{ $t(`content.fields.${field.name}`) }}
                    <span v-if="locale" class="text-muted-foreground">
                        ({{
                            locale === 'en'
                                ? $t('content.english')
                                : $t('content.arabic')
                        }})
                    </span>
                </Label>

                <textarea
                    v-if="field.type === 'textarea' || field.type === 'list'"
                    :id="column"
                    v-model="form[column]"
                    rows="4"
                    :dir="directionFor(locale)"
                    class="rounded-md border bg-transparent p-3 text-sm"
                />
                <select
                    v-else-if="field.type === 'select'"
                    :id="column"
                    v-model="form[column]"
                    class="h-9 rounded-md border bg-background px-3 text-sm"
                >
                    <option value="">{{ $t('form.choose') }}</option>
                    <option
                        v-for="option in field.options"
                        :key="option.value"
                        :value="option.value"
                    >
                        {{ option.label }}
                    </option>
                </select>
                <div
                    v-else-if="field.type === 'multiselect'"
                    class="flex flex-wrap gap-4"
                >
                    <Label
                        v-for="option in field.options"
                        :key="option.value"
                        class="flex items-center gap-2 font-normal"
                    >
                        <Checkbox
                            :model-value="form[column].includes(option.value)"
                            @update:model-value="
                                (value) =>
                                    toggle(column, option.value, value === true)
                            "
                        />
                        {{ option.label }}
                    </Label>
                </div>
                <div
                    v-else-if="field.type === 'icon'"
                    class="flex items-center gap-3"
                >
                    <ContentIcon :name="form[column]" class="size-5" />
                    <select
                        :id="column"
                        v-model="form[column]"
                        dir="ltr"
                        class="h-9 flex-1 rounded-md border bg-background px-3 text-sm"
                    >
                        <option value="">{{ $t('content.no_icon') }}</option>
                        <option v-for="icon in icons" :key="icon" :value="icon">
                            {{ icon }}
                        </option>
                    </select>
                </div>
                <template v-else-if="isUpload(field.type)">
                    <div
                        v-if="previews(column).length"
                        class="flex flex-wrap gap-2"
                    >
                        <img
                            v-for="url in previews(column)"
                            :key="url"
                            :src="url"
                            alt=""
                            class="h-20 rounded-md border object-cover"
                        />
                    </div>
                    <Input
                        :id="column"
                        type="file"
                        :multiple="field.type === 'gallery'"
                        accept="image/png,image/jpeg,image/webp"
                        @change="
                            (event: Event) =>
                                pickFiles(column, field.type, event)
                        "
                    />
                    <p
                        v-if="previews(column).length"
                        class="text-xs text-muted-foreground"
                    >
                        {{ $t('content.keep_image') }}
                    </p>
                </template>
                <Input
                    v-else
                    :id="column"
                    v-model="form[column]"
                    :type="inputType(field.type)"
                    :required="field.required"
                    :dir="directionFor(locale)"
                />
                <p
                    v-if="field.type === 'list'"
                    class="text-xs text-muted-foreground"
                >
                    {{ $t('content.one_per_line') }}
                </p>
            </template>
            <InputError :message="errorFor(column)" />
        </div>

        <div class="flex gap-2">
            <Button type="submit" :disabled="form.processing">
                {{ $t('common.save') }}
            </Button>
            <Button variant="ghost" as-child>
                <Link :href="index(type)">{{ $t('common.cancel') }}</Link>
            </Button>
        </div>
    </form>
</template>
