<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Archive, Pencil } from '@lucide/vue';
import { ref } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import EmptyState from '@/components/EmptyState.vue';
import FormField from '@/components/site/FormField.vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useFormat } from '@/composables/useFormat';
import {
    destroy,
    index,
    restore,
    store,
    update,
} from '@/routes/admin/partners';

type Partner = {
    id: number;
    name: string;
    phone: string | null;
    notes: string | null;
    default_commission_percent: string | null;
    archived: boolean;
};

defineProps<{ partners: Partner[] }>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.partners', href: index() }] },
});

const { number } = useFormat();
const editing = ref<number | null>(null);
const archiving = ref<Partner | null>(null);

const archive = () => {
    if (archiving.value) {
        router.delete(destroy.url(archiving.value.id), {
            preserveScroll: true,
        });
    }
};
const form = useForm({
    name: '',
    phone: '',
    default_commission_percent: '',
    notes: '',
});

const stopEditing = () => {
    editing.value = null;
    form.reset();
    form.clearErrors();
};

const edit = (partner: Partner) => {
    editing.value = partner.id;
    form.clearErrors();
    form.name = partner.name;
    form.phone = partner.phone ?? '';
    form.default_commission_percent = partner.default_commission_percent ?? '';
    form.notes = partner.notes ?? '';
};

const save = () => {
    const options = { preserveScroll: true, onSuccess: stopEditing };

    if (editing.value === null) {
        form.post(store.url(), options);
    } else {
        form.put(update.url(editing.value), options);
    }
};
</script>

<template>
    <Head :title="$t('partners.title')" />

    <div class="flex max-w-3xl flex-col gap-4 p-4 md:p-6">
        <div>
            <h1 class="text-2xl font-semibold tracking-tight">
                {{ $t('partners.title') }}
            </h1>
            <p class="text-sm text-muted-foreground">
                {{ $t('partners.intro') }}
            </p>
        </div>

        <form
            class="grid gap-3 rounded-lg border p-5 sm:grid-cols-2"
            @submit.prevent="save"
        >
            <FormField
                id="name"
                :label="$t('partners.fields.name')"
                :error="form.errors.name"
            >
                <Input id="name" v-model="form.name" required />
            </FormField>
            <FormField
                id="default_commission_percent"
                :label="`${$t('partners.fields.percent')} (%)`"
                :error="form.errors.default_commission_percent"
            >
                <Input
                    id="default_commission_percent"
                    v-model="form.default_commission_percent"
                    type="number"
                    step="0.01"
                    min="0"
                    max="100"
                />
            </FormField>
            <FormField
                id="phone"
                :label="$t('partners.fields.phone')"
                :error="form.errors.phone"
            >
                <Input id="phone" v-model="form.phone" dir="ltr" />
            </FormField>
            <FormField
                id="notes"
                :label="$t('partners.fields.notes')"
                :error="form.errors.notes"
            >
                <Input id="notes" v-model="form.notes" />
            </FormField>
            <div class="flex gap-2 sm:col-span-2">
                <Button type="submit" :disabled="form.processing">
                    {{
                        editing === null
                            ? $t('partners.add')
                            : $t('common.save')
                    }}
                </Button>
                <Button
                    v-if="editing !== null"
                    type="button"
                    variant="ghost"
                    @click="stopEditing"
                >
                    {{ $t('common.cancel') }}
                </Button>
            </div>
        </form>

        <ul v-if="partners.length" class="divide-y rounded-lg border">
            <li
                v-for="partner in partners"
                :key="partner.id"
                class="flex flex-wrap items-center justify-between gap-3 p-4"
            >
                <span class="min-w-0">
                    <span class="block font-medium">{{ partner.name }}</span>
                    <span class="text-sm text-muted-foreground">
                        <template v-if="partner.default_commission_percent">
                            {{
                                number(
                                    Number(partner.default_commission_percent),
                                )
                            }}%
                        </template>
                        <template v-if="partner.phone">
                            · <bdi>{{ partner.phone }}</bdi>
                        </template>
                        <template v-if="partner.notes">
                            · {{ partner.notes }}
                        </template>
                    </span>
                </span>
                <span v-if="partner.archived" class="flex items-center gap-2">
                    <Badge variant="outline">
                        {{ $t('partners.archived') }}
                    </Badge>
                    <Button
                        variant="outline"
                        size="sm"
                        @click="router.put(restore.url(partner.id))"
                    >
                        {{ $t('clients.restore') }}
                    </Button>
                </span>
                <span v-else class="flex items-center gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('common.edit')"
                        @click="edit(partner)"
                    >
                        <Pencil class="size-4" />
                    </Button>
                    <Button
                        variant="ghost"
                        size="icon"
                        :aria-label="$t('projects.archive')"
                        @click="archiving = partner"
                    >
                        <Archive class="size-4" />
                    </Button>
                </span>
            </li>
        </ul>
        <EmptyState v-else :title="$t('partners.empty')" />
        <ConfirmDialog
            :open="archiving !== null"
            :title="$t('partners.archive_title')"
            :description="
                $t('partners.archive_description', {
                    name: archiving?.name ?? '',
                })
            "
            @update:open="(value: boolean) => !value && (archiving = null)"
            @confirm="archive"
        />
    </div>
</template>
