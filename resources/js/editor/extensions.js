import { Extension, mergeAttributes } from '@tiptap/core';
import StarterKit from '@tiptap/starter-kit';
import Heading from '@tiptap/extension-heading';
import Image from '@tiptap/extension-image';
import TextAlign from '@tiptap/extension-text-align';
import { TableKit } from '@tiptap/extension-table';
import { TextStyle } from '@tiptap/extension-text-style';
import { Placeholder } from '@tiptap/extensions';
import { TextSelection } from '@tiptap/pm/state';

// These limits must match app/Services/Editor/ContentSanitizer.php.
export const FONTS = ['Georgia', 'Arial', 'Verdana', 'Times New Roman'];
export const LINE_HEIGHTS = ['1.2', '1.5', '2'];
export const MAX_INDENT = 6;

// Section titles are h3, so subheadings inside a section start at h4.
const Subheading = Heading.extend({
    parseHTML() {
        return [
            { tag: 'h5.subheading-2', attrs: { level: 2 }, priority: 60 },
            ...['h1', 'h2', 'h3', 'h4.subheading-1'].map((tag) => ({ tag, attrs: { level: 1 } })),
            ...['h4', 'h5', 'h6'].map((tag) => ({ tag, attrs: { level: 2 }, priority: 40 })),
        ];
    },
    renderHTML({ node, HTMLAttributes }) {
        const { level } = node.attrs;
        return [`h${level + 3}`, mergeAttributes(HTMLAttributes, { class: `subheading-${level}` }), 0];
    },
}).configure({ levels: [1, 2] });

const DocumentImage = Image.extend({
    addAttributes() {
        return {
            assetId: {
                default: null,
                parseHTML: (element) => Number(element.dataset.assetId) || null,
                renderHTML: ({ assetId }) => ({ 'data-asset-id': assetId, src: `/imagenes/${assetId}` }),
            },
            alt: { default: '' },
        };
    },
    parseHTML() {
        return [{ tag: 'img[data-asset-id]' }];
    },
    addInputRules() {
        return [];
    },
}).configure({ inline: false });

const styleAttribute = (name, css, valid) => ({
    default: null,
    parseHTML: (element) => {
        const value = element.dataset[name];
        return valid(value) ? value : null;
    },
    renderHTML: (attributes) =>
        attributes[name] ? { [`data-${name.replace(/[A-Z]/g, (c) => `-${c.toLowerCase()}`)}`]: attributes[name], style: css(attributes[name]) } : {},
});
const isColor = (value) => /^#[0-9a-f]{6}$/i.test(value ?? '');

const Formatting = Extension.create({
    name: 'formatting',
    addGlobalAttributes() {
        return [
            {
                types: ['textStyle'],
                attributes: {
                    color: styleAttribute('color', (value) => `color:${value}`, isColor),
                    backgroundColor: styleAttribute('backgroundColor', (value) => `background-color:${value}`, isColor),
                    fontFamily: styleAttribute('fontFamily', (value) => `font-family:'${value}'`, (value) => FONTS.includes(value)),
                    fontSize: styleAttribute('fontSize', (value) => `font-size:calc(var(--pt) * ${Number(value)})`, (value) => value >= 10 && value <= 48),
                },
            },
            {
                types: ['paragraph', 'heading'],
                attributes: {
                    lineHeight: styleAttribute('lineHeight', (value) => `line-height:${value}`, (value) => LINE_HEIGHTS.includes(value)),
                    indent: {
                        default: 0,
                        parseHTML: (element) => Math.min(MAX_INDENT, Number(element.dataset.indent) || 0),
                        renderHTML: ({ indent }) => (indent ? { 'data-indent': indent, style: `margin-left:${indent * 2}em` } : {}),
                    },
                },
            },
        ];
    },
    addCommands() {
        return {
            setTextStyle:
                (attributes) =>
                ({ chain }) =>
                    chain().setMark('textStyle', attributes).removeEmptyTextStyle().run(),
            // Leaves a line to write on after a table or image that ends the section.
            keepLastLine:
                () =>
                ({ tr, state, dispatch }) => {
                    if (!tr.doc.lastChild.isTextblock && dispatch) tr.insert(tr.doc.content.size, state.schema.nodes.paragraph.create());
                    return true;
                },
            // Puts the image after the current block and the cursor after the image, so typing never replaces it.
            insertImage:
                (attrs) =>
                ({ tr, state, dispatch }) => {
                    const { $to } = tr.selection;
                    const { image, paragraph } = state.schema.nodes;
                    const block = $to.depth ? $to.node(1) : null;
                    const replace = block?.type === paragraph && !block.content.size;
                    const from = $to.depth ? (replace ? $to.before(1) : $to.after(1)) : $to.pos;
                    if (dispatch) {
                        tr.replaceWith(from, replace ? $to.after(1) : from, image.create(attrs));
                        const after = from + 1;
                        if (!tr.doc.nodeAt(after)?.isTextblock) tr.insert(after, paragraph.create());
                        tr.setSelection(TextSelection.create(tr.doc, after + 1)).scrollIntoView();
                    }
                    return true;
                },
            changeIndent:
                (step) =>
                ({ editor, state, chain, tr, dispatch }) => {
                    if (editor.isActive('listItem')) {
                        return step > 0 ? chain().sinkListItem('listItem').run() : chain().liftListItem('listItem').run();
                    }
                    const { from, to } = state.selection;
                    state.doc.nodesBetween(from, to, (node, position) => {
                        if (['paragraph', 'heading'].includes(node.type.name)) {
                            const indent = Math.max(0, Math.min(MAX_INDENT, (node.attrs.indent || 0) + step));
                            if (dispatch) tr.setNodeMarkup(position, undefined, { ...node.attrs, indent });
                        }
                    });
                    return true;
                },
            clearFormatting:
                () =>
                ({ chain }) =>
                    chain()
                        .unsetAllMarks()
                        .clearNodes()
                        .updateAttributes('paragraph', { textAlign: null, lineHeight: null, indent: 0 })
                        .run(),
        };
    },
});

/** Pasted text keeps its structure but not the look of the program it came from. */
export function cleanPastedHtml(html, knownAssets) {
    const page = new DOMParser().parseFromString(html, 'text/html');
    page.querySelectorAll('img').forEach((image) => {
        if (!knownAssets.has(Number(image.dataset.assetId))) image.remove();
    });
    if (!html.includes('data-pm-slice')) {
        page.querySelectorAll('*').forEach((element) => {
            element.removeAttribute('style');
            element.removeAttribute('class');
        });
    }
    return page.body.innerHTML;
}

export const extensions = [
    StarterKit.configure({
        heading: false,
        code: false,
        codeBlock: false,
        trailingNode: false,
        link: { openOnClick: false, autolink: true, protocols: ['mailto'], HTMLAttributes: { target: null } },
    }),
    Subheading,
    DocumentImage,
    TableKit.configure({ table: { resizable: false } }),
    TextStyle,
    TextAlign.configure({ types: ['paragraph', 'heading'], alignments: ['left', 'center', 'right', 'justify'], defaultAlignment: null }),
    Formatting,
    Placeholder.configure({ placeholder: 'Escriba aquí…' }),
];
