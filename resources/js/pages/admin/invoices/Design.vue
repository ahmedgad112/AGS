<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { useEventListener } from '@vueuse/core';
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    ArrowRight,
    Copy,
    Eye,
    EyeOff,
    Image,
    Minus,
    Save,
    Square,
    Table2,
    Trash2,
    Type,
} from '@lucide/vue';
import { computed, ref, watch } from 'vue';
import ConfirmDialog from '@/components/ConfirmDialog.vue';
import InvoiceCanvas from '@/components/InvoiceCanvas.vue';
import { STYLES } from '@/lib/paperStyles';
import type { Design, Element, Payment } from '@/components/InvoiceCanvas.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { index, publish, show } from '@/routes/admin/invoices';
import { reset, update } from '@/routes/admin/invoices/design';

const props = defineProps<{
    invoice: {
        id: number;
        code: string;
        currency: string;
        status: string;
        published: boolean;
    };
    design: Design;
    values: Record<string, string>;
    payments: Payment[];
    issuer: { logo: string };
    fonts: string[];
    names: string[];
}>();

defineOptions({
    layout: { breadcrumbs: [{ title: 'nav.invoices', href: index() }] },
});

const copy = (design: Design): Design => JSON.parse(JSON.stringify(design));
const design = ref(copy(props.design));
const saved = ref(JSON.stringify(props.design));
const dirty = computed(() => JSON.stringify(design.value) !== saved.value);
const selected = ref<number | null>(null);
const current = computed(() =>
    selected.value === null ? null : design.value.elements[selected.value],
);
// What the server sends after saving or going back to the company design.
watch(
    () => props.design,
    (value) => {
        design.value = copy(value);
        saved.value = JSON.stringify(value);
        selected.value = null;
    },
);

const hiddenPieces = computed(() =>
    design.value.elements
        .map((element, index) => ({
            index,
            type: element.type,
            label: element.text ?? element.title,
            hidden: element.hidden,
        }))
        .filter((piece) => piece.hidden),
);

const add = (type: Element['type']) => {
    const base = { x: 250, y: 500, w: 300 };
    const element: Element = {
        text: {
            ...base,
            type,
            text: 'نص جديد',
            font: 'Cairo',
            size: 16,
            color: '#18181b',
            align: 'right' as const,
        },
        box: { ...base, type, h: 120, background: '#eef2ff', radius: 12 },
        line: { ...base, type, h: 2, background: '#18181b' },
        logo: { ...base, type, w: 90, h: 90 },
        payments: {
            x: 32,
            y: 500,
            w: 730,
            h: 160,
            type,
            font: 'Cairo',
            size: 13,
            color: '#18181b',
            title: 'الدفعات',
            date_label: 'التاريخ',
            method_label: 'الطريقة',
            amount_label: 'المبلغ',
        },
    }[type];

    design.value.elements.push(element);
    selected.value = design.value.elements.length - 1;
};
const remove = () => {
    if (selected.value !== null) {
        design.value.elements.splice(selected.value, 1);
        selected.value = null;
    }
};
const duplicate = () => {
    if (current.value) {
        design.value.elements.push({
            ...current.value,
            x: current.value.x + 16,
            y: current.value.y + 16,
        });
        selected.value = design.value.elements.length - 1;
    }
};
// Later pieces are drawn over earlier ones.
const restack = (front: boolean) => {
    if (selected.value === null) {
        return;
    }

    const [element] = design.value.elements.splice(selected.value, 1);
    design.value.elements[front ? 'push' : 'unshift'](element);
    selected.value = front ? design.value.elements.length - 1 : 0;
};
const words = ref<HTMLTextAreaElement>();
const insert = (name: string) => {
    if (!current.value) {
        return;
    }

    const text = current.value.text ?? '';
    const at = words.value?.selectionStart ?? text.length;
    current.value.text = `${text.slice(0, at)}{${name}}${text.slice(at)}`;
};

// Arrow keys nudge the chosen piece; Delete removes it. Typing in a field is left alone.
useEventListener('keydown', (event: KeyboardEvent) => {
    const target = event.target as HTMLElement;

    if (!current.value || /INPUT|TEXTAREA|SELECT/.test(target.tagName)) {
        return;
    }

    const step = event.shiftKey ? 10 : 1;
    const moves: Record<string, [number, number]> = {
        ArrowLeft: [-step, 0],
        ArrowRight: [step, 0],
        ArrowUp: [0, -step],
        ArrowDown: [0, step],
    };

    if (moves[event.key]) {
        event.preventDefault();
        current.value.x += moves[event.key][0];
        current.value.y += moves[event.key][1];
    } else if (event.key === 'Delete') {
        remove();
    }
});

const busy = ref(false);
const send = (asDefault: boolean, then?: () => void) =>
    router.put(
        update.url(props.invoice.id),
        { ...design.value, as_default: asDefault },
        {
            preserveScroll: true,
            preserveState: true,
            onStart: () => (busy.value = true),
            onFinish: () => (busy.value = false),
            onSuccess: () => then?.(),
        },
    );
const saveAndPublish = () =>
    send(false, () =>
        router.put(
            publish.url(props.invoice.id),
            { publish: true },
            { preserveState: true },
        ),
    );
const confirmingReset = ref(false);
const back = () =>
    router.delete(reset.url(props.invoice.id), { preserveState: true });

const tools = [
    { type: 'text', icon: Type },
    { type: 'box', icon: Square },
    { type: 'line', icon: Minus },
    { type: 'logo', icon: Image },
    { type: 'payments', icon: Table2 },
] as const;
const alignments = ['right', 'center', 'left', 'justify'] as const;
const alignIcons = {
    right: AlignRight,
    center: AlignCenter,
    left: AlignLeft,
    justify: AlignJustify,
};
</script>

<template>
    <Head :title="`${$t('designer.title')} ${invoice.code}`" />

    <div class="flex flex-col gap-3 p-3 md:p-4">
        <div class="flex flex-wrap items-center gap-2">
            <Button variant="ghost" size="sm" as-child>
                <Link :href="show(invoice.id)">
                    <ArrowRight class="size-4 ltr:rotate-180" />{{
                        invoice.code
                    }}
                </Link>
            </Button>
            <Button
                v-for="tool in tools"
                :key="tool.type"
                type="button"
                variant="outline"
                size="sm"
                @click="add(tool.type)"
            >
                <component :is="tool.icon" class="size-4" />{{
                    $t(`designer.add_${tool.type}`)
                }}
            </Button>
            <select
                :value="design.style ?? 'colorful'"
                class="h-8 rounded-md border bg-background px-2 text-sm"
                :aria-label="$t('invoices.print.template')"
                :title="$t('invoices.print.template')"
                @change="
                    design.style = ($event.target as HTMLSelectElement)
                        .value as (typeof STYLES)[number]
                "
            >
                <option v-for="key in STYLES" :key="key" :value="key">
                    {{ $t(`invoices.print.templates.${key}`) }}
                </option>
            </select>
            <span class="ms-auto text-sm text-amber-600" role="status">
                {{ dirty ? $t('designer.unsaved') : '' }}
            </span>
            <Button size="sm" :disabled="busy" @click="send(false)">
                <Save class="size-4" />{{ $t('common.save') }}
            </Button>
            <Button
                v-if="invoice.status !== 'cancelled'"
                size="sm"
                variant="secondary"
                :disabled="busy"
                @click="saveAndPublish"
            >
                {{ $t('designer.save_publish') }}
            </Button>
            <Button
                size="sm"
                variant="outline"
                :disabled="busy"
                @click="send(true)"
            >
                {{ $t('designer.save_default') }}
            </Button>
            <Button size="sm" variant="ghost" @click="confirmingReset = true">
                {{ $t('designer.reset') }}
            </Button>
        </div>

        <div class="grid items-start gap-3 lg:grid-cols-[18rem_minmax(0,1fr)]">
            <aside
                class="space-y-3 rounded-xl border bg-card p-4 lg:sticky lg:top-3"
            >
                <div v-if="hiddenPieces.length" class="space-y-1 border-b pb-3">
                    <p class="text-sm font-semibold">
                        {{ $t('designer.hidden_list') }}
                    </p>
                    <button
                        v-for="piece in hiddenPieces"
                        :key="piece.index"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md border px-2 py-1 text-start text-sm hover:bg-muted"
                        :title="$t('designer.unhide')"
                        @click="
                            design.elements[piece.index].hidden = false;
                            selected = piece.index;
                        "
                    >
                        <Eye class="size-4 shrink-0" />
                        <span class="truncate" dir="auto">
                            {{
                                piece.label || $t(`designer.add_${piece.type}`)
                            }}
                        </span>
                    </button>
                </div>
                <p v-if="!current" class="text-sm text-muted-foreground">
                    {{ $t('designer.hint') }}
                </p>
                <template v-else>
                    <p class="font-semibold">
                        {{ $t(`designer.add_${current.type}`) }}
                    </p>

                    <template v-if="current.type === 'text'">
                        <textarea
                            ref="words"
                            v-model="current.text"
                            rows="5"
                            dir="auto"
                            :aria-label="$t('designer.words')"
                            class="w-full rounded-md border bg-background px-3 py-2 text-sm"
                        />
                        <label class="grid gap-1 text-sm">
                            {{ $t('designer.beside') }}
                            <select
                                :value="current.value ?? ''"
                                class="h-9 w-full rounded-md border bg-background px-2"
                                @change="
                                    current.value = (
                                        $event.target as HTMLSelectElement
                                    ).value
                                "
                            >
                                <option value="">
                                    {{ $t('designer.nothing') }}
                                </option>
                                <option
                                    v-for="name in names"
                                    :key="name"
                                    :value="name"
                                >
                                    {{ $t(`designer.names.${name}`) }}
                                    <template v-if="values[name]">
                                        — {{ values[name] }}
                                    </template>
                                </option>
                            </select>
                        </label>
                        <select
                            class="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            :aria-label="$t('designer.insert')"
                            @change="
                                insert(
                                    ($event.target as HTMLSelectElement).value,
                                );
                                ($event.target as HTMLSelectElement).value = '';
                            "
                        >
                            <option value="">
                                {{ $t('designer.insert') }}
                            </option>
                            <option
                                v-for="name in names"
                                :key="name"
                                :value="name"
                            >
                                {{ $t(`designer.names.${name}`) }}
                            </option>
                        </select>
                    </template>

                    <template v-if="current.type === 'payments'">
                        <Input
                            v-for="key in [
                                'title',
                                'date_label',
                                'method_label',
                                'amount_label',
                            ] as const"
                            :key="key"
                            v-model="current[key]"
                            :aria-label="$t('designer.words')"
                        />
                    </template>

                    <template
                        v-if="
                            current.type === 'text' ||
                            current.type === 'payments'
                        "
                    >
                        <select
                            v-model="current.font"
                            class="h-9 w-full rounded-md border bg-background px-2 text-sm"
                            :aria-label="$t('designer.font')"
                        >
                            <option
                                v-for="font in fonts"
                                :key="font"
                                :value="font"
                            >
                                {{ font }}
                            </option>
                        </select>
                        <div class="flex items-center gap-2">
                            <label class="flex items-center gap-1 text-sm">
                                {{ $t('designer.size') }}
                                <input
                                    v-model.number="current.size"
                                    type="number"
                                    min="6"
                                    max="120"
                                    class="h-9 w-16 rounded-md border bg-background px-2"
                                />
                            </label>
                            <input
                                v-model="current.color"
                                type="color"
                                class="h-9 w-10 rounded-md border"
                                :aria-label="$t('designer.color')"
                            />
                            <Button
                                type="button"
                                size="sm"
                                :variant="current.bold ? 'default' : 'outline'"
                                :aria-pressed="!!current.bold"
                                @click="current.bold = !current.bold"
                            >
                                <b>B</b>
                            </Button>
                            <Button
                                type="button"
                                size="sm"
                                :variant="
                                    current.italic ? 'default' : 'outline'
                                "
                                :aria-pressed="!!current.italic"
                                @click="current.italic = !current.italic"
                            >
                                <i>I</i>
                            </Button>
                        </div>
                        <div class="flex gap-1">
                            <Button
                                v-for="side in alignments"
                                :key="side"
                                type="button"
                                size="sm"
                                :variant="
                                    current.align === side
                                        ? 'default'
                                        : 'outline'
                                "
                                @click="current.align = side"
                                :aria-label="$t(`editor.${side}`)"
                                :title="$t(`editor.${side}`)"
                            >
                                <component
                                    :is="alignIcons[side]"
                                    class="size-4"
                                />
                            </Button>
                        </div>
                    </template>

                    <template
                        v-if="current.type === 'box' || current.type === 'line'"
                    >
                        <label class="flex items-center gap-2 text-sm">
                            {{ $t('designer.color') }}
                            <input
                                v-model="current.background"
                                type="color"
                                class="h-9 w-14 rounded-md border"
                            />
                        </label>
                        <label
                            v-if="current.type === 'box'"
                            class="flex items-center gap-2 text-sm"
                        >
                            {{ $t('designer.radius') }}
                            <input
                                v-model.number="current.radius"
                                type="range"
                                min="0"
                                max="60"
                            />
                        </label>
                    </template>

                    <div class="grid grid-cols-2 gap-2 text-sm">
                        <label
                            v-for="key in ['x', 'y', 'w', 'h'] as const"
                            v-show="key !== 'h' || current.h !== undefined"
                            :key="key"
                            class="flex items-center gap-1"
                        >
                            {{ $t(`designer.${key}`) }}
                            <input
                                v-model.number="current[key]"
                                type="number"
                                class="h-8 w-full min-w-0 rounded-md border bg-background px-2"
                            />
                        </label>
                    </div>

                    <Button
                        type="button"
                        size="sm"
                        class="w-full"
                        :variant="current.hidden ? 'default' : 'secondary'"
                        @click="current.hidden = !current.hidden"
                    >
                        <component
                            :is="current.hidden ? Eye : EyeOff"
                            class="size-4"
                        />
                        {{
                            $t(
                                current.hidden
                                    ? 'designer.unhide'
                                    : 'designer.hide',
                            )
                        }}
                    </Button>

                    <div class="flex flex-wrap gap-1 border-t pt-3">
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="duplicate"
                        >
                            <Copy class="size-4" />{{ $t('designer.copy') }}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="restack(true)"
                        >
                            {{ $t('designer.front') }}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="outline"
                            @click="restack(false)"
                        >
                            {{ $t('designer.behind') }}
                        </Button>
                        <Button
                            type="button"
                            size="sm"
                            variant="destructive"
                            @click="remove"
                        >
                            <Trash2 class="size-4" />{{ $t('common.delete') }}
                        </Button>
                    </div>
                </template>
            </aside>

            <div
                class="min-w-0 rounded-xl bg-neutral-300 p-3 dark:bg-neutral-800"
            >
                <InvoiceCanvas
                    v-model:selected="selected"
                    :design="design"
                    :values="values"
                    :payments="payments"
                    :logo="issuer.logo"
                    :currency="invoice.currency"
                    editable
                />
            </div>
        </div>

        <ConfirmDialog
            v-model:open="confirmingReset"
            :title="$t('designer.reset')"
            :description="$t('designer.reset_hint')"
            @confirm="back"
        />
    </div>
</template>
