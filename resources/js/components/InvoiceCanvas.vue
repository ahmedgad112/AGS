<script setup lang="ts">
import { useElementSize } from '@vueuse/core';
import { computed, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import type { PaperStyle } from '@/lib/paperStyles';

/** An invoice's A4 sheet. Editable, its pieces are dragged and resized with the pointer. */
export type Element = {
    type: 'text' | 'box' | 'line' | 'logo' | 'payments';
    x: number;
    y: number;
    w: number;
    h?: number;
    text?: string;
    font?: string;
    size?: number;
    color?: string;
    background?: string;
    radius?: number;
    bold?: boolean;
    italic?: boolean;
    /** Kept in the design but not on the paper. */
    hidden?: boolean;
    /** The invoice figure shown beside the words. */
    value?: string;
    align?: 'right' | 'center' | 'left' | 'justify';
    title?: string;
    date_label?: string;
    method_label?: string;
    amount_label?: string;
};

export type Design = { style?: PaperStyle; elements: Element[] };

export type Payment = {
    id: number;
    amount: string;
    paid_on: string;
    method: string;
};

const props = defineProps<{
    design: Design;
    values: Record<string, string>;
    payments: Payment[];
    logo: string;
    currency: string;
    editable?: boolean;
    /** Overrides the design's own style, to try another one before printing. */
    look?: PaperStyle;
}>();
const selected = defineModel<number | null>('selected', { default: null });
const emit = defineEmits<{ change: [] }>();

const WIDTH = 794;
const HEIGHT = 1123;

const { t } = useI18n();
const frame = ref<HTMLElement>();
const { width } = useElementSize(frame);
const style = computed(() => props.look ?? props.design.style ?? 'colorful');
// The compact paper is A5: the same sheet, smaller.
const largest = computed(() => (style.value === 'compact' ? 0.705 : 1));
const scale = computed(() =>
    width.value ? Math.min(largest.value, width.value / WIDTH) : largest.value,
);

// Unknown names are left as written, so a typing mistake is visible.
const fill = (text = '') =>
    text.replace(/\{(\w+)\}/g, (all, name) => props.values[name] ?? all);

const place = (element: Element) => ({
    left: `${element.x}px`,
    top: `${element.y}px`,
    width: `${element.w}px`,
    height: element.h ? `${element.h}px` : undefined,
});
const lettering = (element: Element) => ({
    fontFamily: `'${element.font ?? 'Cairo'}', sans-serif`,
    fontSize: `${element.size ?? 14}px`,
    color: element.color ?? '#18181b',
    fontWeight: element.bold ? 700 : 400,
    fontStyle: element.italic ? 'italic' : 'normal',
    textAlign: element.align ?? 'right',
});

// Dragging moves a piece; dragging its corner resizes it. Positions snap to 2px.
const snap = (value: number) => Math.round(value / 2) * 2;
const start = (event: PointerEvent, index: number, mode: 'move' | 'size') => {
    if (!props.editable) {
        return;
    }

    event.preventDefault();
    event.stopPropagation();
    selected.value = index;

    const element = props.design.elements[index];
    const from = {
        px: event.clientX,
        py: event.clientY,
        x: element.x,
        y: element.y,
        w: element.w,
        h: element.h ?? 0,
    };
    let moved = false;
    const move = (e: PointerEvent) => {
        const dx = (e.clientX - from.px) / scale.value;
        const dy = (e.clientY - from.py) / scale.value;

        if (!moved && Math.abs(dx) + Math.abs(dy) < 3) {
            return;
        }

        moved = true;

        if (mode === 'move') {
            element.x = snap(Math.max(-100, Math.min(WIDTH - 10, from.x + dx)));
            element.y = snap(
                Math.max(-100, Math.min(HEIGHT - 10, from.y + dy)),
            );
        } else {
            element.w = snap(Math.max(10, from.w + dx));

            if (from.h) {
                element.h = snap(Math.max(2, from.h + dy));
            }
        }
    };
    const stop = () => {
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', stop);

        if (moved) {
            emit('change');
        }
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop);
};
</script>

<template>
    <div ref="frame" class="w-full min-w-0 overflow-hidden" dir="ltr">
        <div
            class="invoice-sheet-frame mx-auto"
            :data-style="style"
            :style="{
                width: `${WIDTH * scale}px`,
                height: `${HEIGHT * scale}px`,
            }"
        >
            <article
                class="invoice-sheet relative overflow-hidden bg-white shadow-lg"
                :class="style === 'classic' && 'grayscale'"
                dir="rtl"
                :style="{
                    width: `${WIDTH}px`,
                    height: `${HEIGHT}px`,
                    transform: `scale(${scale})`,
                    transformOrigin: 'top left',
                }"
                @pointerdown="selected = null"
            >
                <div
                    v-for="(element, index) in design.elements"
                    :key="index"
                    v-show="editable || !element.hidden"
                    class="absolute"
                    :class="[
                        element.hidden && 'opacity-25',
                        editable &&
                            'cursor-move touch-none outline-1 outline-transparent outline-dashed hover:outline-sky-400',
                        editable &&
                            selected === index &&
                            '!outline-2 !outline-sky-600',
                    ]"
                    :style="place(element)"
                    :data-element="index"
                    @pointerdown="start($event, index, 'move')"
                >
                    <p
                        v-if="element.type === 'text'"
                        class="leading-relaxed break-words whitespace-pre-wrap"
                        :style="lettering(element)"
                        dir="auto"
                    >
                        {{ fill(element.text) }}
                        <bdi v-if="element.value">{{
                            values[element.value]
                        }}</bdi>
                    </p>
                    <div
                        v-else-if="
                            element.type === 'box' || element.type === 'line'
                        "
                        class="size-full"
                        :style="{
                            background: element.background,
                            borderRadius: `${element.radius ?? 0}px`,
                        }"
                    />
                    <img
                        v-else-if="element.type === 'logo'"
                        :src="logo"
                        alt=""
                        draggable="false"
                        class="size-full rounded-full bg-white object-contain"
                    />
                    <div
                        v-else-if="payments.length || editable"
                        :style="lettering(element)"
                    >
                        <p class="mb-1 font-bold">{{ fill(element.title) }}</p>
                        <table class="w-full">
                            <thead>
                                <tr class="border-b-2 border-neutral-400">
                                    <th class="py-1 text-start">
                                        {{ fill(element.date_label) }}
                                    </th>
                                    <th class="py-1 text-start">
                                        {{ fill(element.method_label) }}
                                    </th>
                                    <th class="py-1 text-end">
                                        {{ fill(element.amount_label) }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="payment in payments"
                                    :key="payment.id"
                                    class="border-b"
                                >
                                    <td class="py-1">{{ payment.paid_on }}</td>
                                    <td class="py-1">
                                        {{
                                            t(
                                                `invoices.methods.${payment.method}`,
                                                {},
                                                { locale: 'ar' },
                                            )
                                        }}
                                    </td>
                                    <td class="py-1 text-end tabular-nums">
                                        <bdi
                                            >{{ payment.amount }}
                                            {{ currency }}</bdi
                                        >
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <span
                        v-if="editable && selected === index"
                        class="absolute -bottom-1.5 -left-1.5 size-3 cursor-nesw-resize rounded-full bg-sky-600"
                        @pointerdown="start($event, index, 'size')"
                    />
                </div>

                <p
                    v-if="values.status === 'ملغاة'"
                    class="pointer-events-none absolute inset-x-0 top-1/3 -rotate-12 text-center text-7xl font-bold text-red-600/25"
                >
                    {{ values.status }}
                </p>
            </article>
        </div>
    </div>
</template>
