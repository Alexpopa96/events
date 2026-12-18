<script setup>
import { onBeforeUnmount, watch } from 'vue';
import { useEditor, EditorContent } from '@tiptap/vue-3';
import StarterKit from '@tiptap/starter-kit';
import TextAlign from '@tiptap/extension-text-align';
import Placeholder from '@tiptap/extension-placeholder';
import {
    IconTextBold,
    IconTextItalic,
    IconTextUnderline,
    IconListBullets,
    IconListNumbers,
    IconAlignLeft,
    IconAlignCenter,
    IconAlignRight,
    IconClearFormat,
} from '@/icons';

const props = defineProps({
    modelValue: { type: String, default: '' },
    placeholder: { type: String, default: '' },
    // Only bold, italic, underline and lists (client-facing forms).
    compact: { type: Boolean, default: false },
    // Adds H2/H3 buttons, for long-form content such as guides.
    headings: { type: Boolean, default: false },
});

const emit = defineEmits(['update:modelValue']);

const editor = useEditor({
    content: props.modelValue || '',
    extensions: [
        StarterKit,
        TextAlign.configure({ types: ['paragraph'] }),
        Placeholder.configure({ placeholder: props.placeholder }),
    ],
    editorProps: {
        attributes: {
            class: 'prose prose-sm max-w-none focus:outline-none min-h-[8rem] text-ivt-ink',
        },
    },
    onUpdate: ({ editor }) => {
        const html = editor.isEmpty ? '' : editor.getHTML();
        emit('update:modelValue', html);
    },
});

// Follow changes made outside the editor (form reset, restored draft).
watch(() => props.modelValue, (value) => {
    if (!editor.value) return;
    const current = editor.value.isEmpty ? '' : editor.value.getHTML();
    if (value !== current) editor.value.commands.setContent(value || '', { emitUpdate: false });
});

onBeforeUnmount(() => {
    editor.value?.destroy();
});

const buttons = [
    ...(props.headings ? [
        { key: 'h2', label: 'H2', title: 'Titlu secțiune', run: (e) => e.chain().focus().toggleHeading({ level: 2 }).run(), active: (e) => e.isActive('heading', { level: 2 }) },
        { key: 'h3', label: 'H3', title: 'Subtitlu', run: (e) => e.chain().focus().toggleHeading({ level: 3 }).run(), active: (e) => e.isActive('heading', { level: 3 }) },
    ] : []),
    { key: 'bold', icon: IconTextBold, title: 'Bold', run: (e) => e.chain().focus().toggleBold().run(), active: (e) => e.isActive('bold') },
    { key: 'italic', icon: IconTextItalic, title: 'Italic', run: (e) => e.chain().focus().toggleItalic().run(), active: (e) => e.isActive('italic') },
    { key: 'underline', icon: IconTextUnderline, title: 'Subliniat', run: (e) => e.chain().focus().toggleUnderline().run(), active: (e) => e.isActive('underline') },
    { key: 'bulletList', icon: IconListBullets, title: 'Listă cu puncte', run: (e) => e.chain().focus().toggleBulletList().run(), active: (e) => e.isActive('bulletList') },
    { key: 'orderedList', icon: IconListNumbers, title: 'Listă numerotată', run: (e) => e.chain().focus().toggleOrderedList().run(), active: (e) => e.isActive('orderedList') },
    { key: 'alignLeft', icon: IconAlignLeft, title: 'Aliniere stânga', run: (e) => e.chain().focus().setTextAlign('left').run(), active: (e) => e.isActive({ textAlign: 'left' }) },
    { key: 'alignCenter', icon: IconAlignCenter, title: 'Aliniere centru', run: (e) => e.chain().focus().setTextAlign('center').run(), active: (e) => e.isActive({ textAlign: 'center' }) },
    { key: 'alignRight', icon: IconAlignRight, title: 'Aliniere dreapta', run: (e) => e.chain().focus().setTextAlign('right').run(), active: (e) => e.isActive({ textAlign: 'right' }) },
    { key: 'clear', icon: IconClearFormat, title: 'Șterge formatarea', run: (e) => e.chain().focus().clearNodes().unsetAllMarks().run(), active: () => false },
];
const visibleButtons = props.compact ? buttons.filter((b) => !b.key.startsWith('align') && b.key !== 'clear') : buttons;
</script>

<template>
    <div class="overflow-hidden rounded-xl border border-ivt-line bg-white shadow-sm shadow-ivt-ink/5 transition-[border-color,box-shadow] duration-150 hover:border-primary/40 focus-within:border-primary focus-within:ring-4 focus-within:ring-primary/10">
        <div v-if="editor" class="flex flex-wrap items-center gap-0.5 border-b border-ivt-line px-2 py-1.5">
            <button
                v-for="button in visibleButtons"
                :key="button.key"
                type="button"
                :title="button.title"
                @mousedown.prevent="button.run(editor)"
                class="flex items-center justify-center w-8 h-8 rounded-lg transition-colors duration-150"
                :class="button.active(editor) ? 'bg-ivt-paper-2 text-primary' : 'text-ivt-ink-soft hover:bg-ivt-paper hover:text-ivt-ink'"
            >
                <span v-if="button.label" class="text-[12px] font-bold">{{ button.label }}</span>
                <component :is="button.icon" v-else class="w-4 h-4" />
            </button>
        </div>
        <EditorContent :editor="editor" class="px-4 py-3" />
    </div>
</template>

<style>
.tiptap p.is-editor-empty:first-child::before {
    content: attr(data-placeholder);
    float: left;
    height: 0;
    pointer-events: none;
    color: rgba(138, 143, 168, 0.9);
}

.tiptap ul {
    list-style: disc;
    padding-left: 1.25rem;
}

.tiptap ol {
    list-style: decimal;
    padding-left: 1.25rem;
}
</style>
