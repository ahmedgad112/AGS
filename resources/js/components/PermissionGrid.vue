<script setup lang="ts">
import { computed } from 'vue';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

const selected = defineModel<string[]>({ required: true });

const props = defineProps<{
    permissions: string[];
    /** Already granted by a role: shown ticked and locked. */
    inherited?: string[];
    /** What each permission also needs, ticked along with it. */
    requires?: Record<string, string[]>;
}>();

const groups = computed(() => {
    const result: Record<string, { name: string; ability: string }[]> = {};

    for (const name of props.permissions) {
        const [resource, ability] = name.split('.');
        (result[resource] ??= []).push({ name, ability });
    }

    return result;
});

const isInherited = (name: string) => props.inherited?.includes(name) ?? false;
const isOn = (name: string) =>
    isInherited(name) || selected.value.includes(name);

const set = (names: string[], on: boolean) => {
    const next = new Set(selected.value);

    for (const name of names) {
        if (isInherited(name)) {
            continue;
        }

        if (on) {
            next.add(name);
            (props.requires?.[name] ?? [])
                .filter((needed) => !isInherited(needed))
                .forEach((needed) => next.add(needed));
        } else {
            next.delete(name);
            // Whatever cannot work without it goes too.
            Object.entries(props.requires ?? {})
                .filter(([, needs]) => needs.includes(name))
                .forEach(([dependent]) => next.delete(dependent));
        }
    }

    selected.value = [...next];
};

const allOn = (names: { name: string }[]) =>
    names.every((item) => isOn(item.name));
</script>

<template>
    <div class="grid gap-4">
        <div class="flex gap-2">
            <Button
                type="button"
                variant="outline"
                size="sm"
                @click="set(permissions, true)"
            >
                {{ $t('permissions.select_all') }}
            </Button>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                @click="selected = []"
            >
                {{ $t('permissions.clear_all') }}
            </Button>
        </div>
        <fieldset
            v-for="(items, resource) in groups"
            :key="resource"
            class="rounded-lg border p-4"
        >
            <legend class="px-1 text-sm font-medium">
                {{ $t(`permissions.groups.${resource}`) }}
            </legend>
            <div class="flex flex-wrap gap-4">
                <Label class="flex items-center gap-2 font-medium">
                    <Checkbox
                        :model-value="allOn(items)"
                        @update:model-value="
                            (value) =>
                                set(
                                    items.map((item) => item.name),
                                    value === true,
                                )
                        "
                    />
                    {{ $t('permissions.whole_group') }}
                </Label>
                <Label
                    v-for="item in items"
                    :key="item.name"
                    class="flex items-center gap-2 font-normal"
                >
                    <Checkbox
                        :model-value="isOn(item.name)"
                        :disabled="isInherited(item.name)"
                        @update:model-value="
                            (value) => set([item.name], value === true)
                        "
                    />
                    {{ $t(`permissions.abilities.${item.ability}`) }}
                    <span
                        v-if="isInherited(item.name)"
                        class="text-xs text-muted-foreground"
                    >
                        ({{ $t('permissions.from_role') }})
                    </span>
                </Label>
            </div>
        </fieldset>
    </div>
</template>
