<script setup lang="ts">
import {
    AlignCenter,
    AlignJustify,
    AlignLeft,
    AlignRight,
    Bold,
    Italic,
    List,
    ListOrdered,
    Redo2,
    SeparatorHorizontal,
    Table2,
    Underline,
    Undo2,
} from '@lucide/vue';
import { Node } from '@tiptap/core';
import { TableKit } from '@tiptap/extension-table';
import TextAlign from '@tiptap/extension-text-align';
import StarterKit from '@tiptap/starter-kit';
import { EditorContent, useEditor } from '@tiptap/vue-3';
import { watch } from 'vue';

/** A page of text written the way it will be printed. It reads and writes HTML. */
const model = defineModel<string>({ required: true });

defineProps<{ label: string }>();

// Starts a new sheet when printed.
const PageBreak = Node.create({
    name: 'pageBreak',
    group: 'block',
    atom: true,
    parseHTML: () => [{ tag: 'div[data-page-break]' }],
    renderHTML: () => ['div', { 'data-page-break': 'true' }],
});

const editor = useEditor({
    content: model.value,
    extensions: [
        StarterKit.configure({
            link: false,
            code: false,
            codeBlock: false,
            heading: { levels: [1, 2, 3] },
        }),
        TextAlign.configure({ types: ['heading', 'paragraph'] }),
        TableKit,
        PageBreak,
    ],
    editorProps: {
        attributes: {
            class: 'contract-doc min-h-[60svh] outline-none',
            dir: 'rtl',
            role: 'textbox',
            'aria-multiline': 'true',
        },
    },
    onUpdate: ({ editor }) => {
        model.value = editor.isEmpty ? '' : editor.getHTML();
    },
});

// Text set from outside, such as a chosen template.
watch(model, (html) => {
    const current = editor.value;

    if (current && html !== (current.isEmpty ? '' : current.getHTML())) {
        current.commands.setContent(html, { emitUpdate: false });
    }
});

const run = () => editor.value!.chain().focus();
const active = (name: string | object, attributes?: object) =>
    typeof name === 'string'
        ? (editor.value?.isActive(name, attributes) ?? false)
        : (editor.value?.isActive(name) ?? false);

const tools = [
    [
        {
            key: 'undo',
            icon: Undo2,
            run: () => run().undo().run(),
        },
        { key: 'redo', icon: Redo2, run: () => run().redo().run() },
    ],
    [
        {
            key: 'bold',
            icon: Bold,
            run: () => run().toggleBold().run(),
            on: () => active('bold'),
        },
        {
            key: 'italic',
            icon: Italic,
            run: () => run().toggleItalic().run(),
            on: () => active('italic'),
        },
        {
            key: 'underline',
            icon: Underline,
            run: () => run().toggleUnderline().run(),
            on: () => active('underline'),
        },
    ],
    [
        {
            key: 'right',
            icon: AlignRight,
            run: () => run().setTextAlign('right').run(),
            on: () => active({ textAlign: 'right' }),
        },
        {
            key: 'center',
            icon: AlignCenter,
            run: () => run().setTextAlign('center').run(),
            on: () => active({ textAlign: 'center' }),
        },
        {
            key: 'left',
            icon: AlignLeft,
            run: () => run().setTextAlign('left').run(),
            on: () => active({ textAlign: 'left' }),
        },
        {
            key: 'justify',
            icon: AlignJustify,
            run: () => run().setTextAlign('justify').run(),
            on: () => active({ textAlign: 'justify' }),
        },
    ],
    [
        {
            key: 'bullets',
            icon: List,
            run: () => run().toggleBulletList().run(),
            on: () => active('bulletList'),
        },
        {
            key: 'numbers',
            icon: ListOrdered,
            run: () => run().toggleOrderedList().run(),
            on: () => active('orderedList'),
        },
        {
            key: 'table',
            icon: Table2,
            run: () =>
                run()
                    .insertTable({ rows: 3, cols: 3, withHeaderRow: true })
                    .run(),
        },
        {
            key: 'page_break',
            icon: SeparatorHorizontal,
            run: () => run().insertContent({ type: 'pageBreak' }).run(),
        },
    ],
];

const styles = [
    { level: 0, key: 'paragraph' },
    { level: 1, key: 'heading1' },
    { level: 2, key: 'heading2' },
    { level: 3, key: 'heading3' },
] as const;
const currentStyle = () =>
    styles.find(
        (style) => style.level && active('heading', { level: style.level }),
    )?.level ?? 0;
const setStyle = (event: Event) => {
    const level = Number((event.target as HTMLSelectElement).value) as
        | 0
        | 1
        | 2
        | 3;

    if (level) {
        run().setHeading({ level }).run();
    } else {
        run().setParagraph().run();
    }
};
</script>

<template>
    <div class="rounded-lg border bg-neutral-300 dark:bg-neutral-800">
        <div
            class="sticky top-0 z-10 flex flex-wrap items-center gap-1 rounded-t-lg border-b bg-background p-2"
            role="toolbar"
            :aria-label="label"
        >
            <select
                class="h-8 rounded-md border bg-background px-2 text-sm"
                :value="currentStyle()"
                :aria-label="$t('editor.style')"
                @change="setStyle"
            >
                <option
                    v-for="style in styles"
                    :key="style.key"
                    :value="style.level"
                >
                    {{ $t(`editor.${style.key}`) }}
                </option>
            </select>
            <div
                v-for="(group, position) in tools"
                :key="position"
                class="flex items-center gap-0.5 border-s ps-1"
            >
                <button
                    v-for="tool in group"
                    :key="tool.key"
                    type="button"
                    class="rounded-md p-1.5 hover:bg-muted"
                    :class="tool.on?.() && 'bg-muted text-foreground'"
                    :title="$t(`editor.${tool.key}`)"
                    :aria-label="$t(`editor.${tool.key}`)"
                    :aria-pressed="tool.on ? tool.on() : undefined"
                    @click="tool.run"
                >
                    <component :is="tool.icon" class="size-4" />
                </button>
            </div>
        </div>

        <div class="overflow-x-auto p-3 sm:p-6">
            <EditorContent
                :editor="editor"
                class="mx-auto w-full max-w-[210mm] bg-white p-6 text-black shadow-lg sm:p-[18mm]"
            />
        </div>
    </div>
</template>
