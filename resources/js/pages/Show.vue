<script setup>
import { computed, ref } from 'vue';
import { Head } from '@statamic/cms/inertia';
import { Header, Panel, CardPanel, Button } from '@statamic/cms/ui';
import TocItem from '../components/TocItem.vue';

const props = defineProps({
    title: { type: String, required: true },
    html: { type: String, default: '' },
    toc: { type: Array, default: () => [] },
    editUrl: { type: String, default: null },
    indexUrl: { type: String, required: true },
});

// Build a nested tree from the flat, level-tagged TOC items.
const tree = computed(() => {
    const root = [];
    const stack = [];

    for (const item of props.toc) {
        const node = { ...item, children: [] };

        while (stack.length && stack[stack.length - 1].level >= item.level) {
            stack.pop();
        }

        (stack.length ? stack[stack.length - 1].node.children : root).push(node);
        stack.push({ node, level: item.level });
    }

    return root;
});

// Collapse nested parents by default, but leave the top-level items expanded.
const collapsibleIds = (nodes, top = true) => nodes.flatMap((node) => {
    if (! node.children.length) {
        return [];
    }

    return [...(top ? [] : [node.id]), ...collapsibleIds(node.children, false)];
});
const collapsed = ref(new Set(collapsibleIds(tree.value)));

const toggle = (id) => {
    const next = new Set(collapsed.value);
    next.has(id) ? next.delete(id) : next.add(id);
    collapsed.value = next;
};
</script>

<template>
    <Head :title="[title, 'Documentation']" />

    <div class="max-w-page mx-auto">
        <Header :title="title" icon="docs">
            <template #actions>
                <Button :href="indexUrl" icon="arrow-left" text="All documentation" />
                <Button v-if="editUrl" :href="editUrl" text="Edit" />
            </template>
        </Header>

        <div class="doc-layout">
            <div class="doc-main">
                <CardPanel>
                    <div class="doc-content prose dark:prose-invert" v-html="html" />
                </CardPanel>
            </div>

            <aside v-if="tree.length" class="doc-toc">
                <Panel heading="On this page">
                    <div class="doc-toc-scroll">
                        <table class="data-table">
                            <tbody>
                                <TocItem
                                    v-for="node in tree"
                                    :key="node.id"
                                    :node="node"
                                    :collapsed="collapsed"
                                    @toggle="toggle"
                                />
                            </tbody>
                        </table>
                    </div>
                </Panel>
            </aside>
        </div>
    </div>
</template>

<style scoped>
/* Two-column layout driven by plain CSS so it doesn't depend on Tailwind
   utilities being present in the globally-loaded CP stylesheet. */
.doc-layout {
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
    align-items: flex-start;
}

.doc-main {
    width: 100%;
    min-width: 0;
}

/* Let the doc body use the full card width (prose caps it by default). */
.doc-content {
    max-width: none;
}

.doc-toc {
    width: 100%;
}

@media (min-width: 1024px) {
    .doc-layout {
        flex-direction: row;
    }

    .doc-main {
        flex: 1 1 0%;
    }

    .doc-toc {
        position: sticky;
        top: 1.5rem;
        width: 18rem;
        flex-shrink: 0;
    }

    /* Scroll the list itself, keeping the "On this page" header in view. */
    .doc-toc-scroll {
        max-height: calc(100vh - 9rem);
        overflow-y: auto;
        border-radius: 0.75rem;
    }
}

/* Bolder/larger headings within the doc body. */
/* Remove the gap above paragraphs; add breathing room below all but the last. */
.doc-content :deep(p) {
    margin-top: 0;
}

.doc-content :deep(p:not(:last-child)) {
    margin-bottom: 2.3rem;
}

.doc-content :deep(h3) {
    font-weight: 700;
}

.doc-content :deep(h4) {
    font-weight: 700;
    font-size: 1.0625rem;
    margin-top: 1.25rem;
    padding-top: 1.25rem;
    border-top: 1px solid color-mix(in oklab, currentColor 12%, transparent);
}

/* Translucent backgrounds + subtle borders distinguish each section; an h3
   subsection nests inside an h2 section so its tint stacks (reads darker). */
.doc-content :deep(.doc-section) {
    margin-top: 1.5rem;
    padding: 0 1.25rem 1rem;
    border-radius: 0.75rem;
    border: 1px solid color-mix(in oklab, currentColor 12%, transparent);
    background-color: color-mix(in oklab, currentColor 4%, transparent);
    overflow: hidden;
}

.doc-content :deep(.doc-subsection) {
    margin-top: 1rem;
    padding: 0 1rem 0.75rem;
    border-radius: 0.5rem;
    border: 1px solid color-mix(in oklab, currentColor 12%, transparent);
    background-color: color-mix(in oklab, currentColor 4%, transparent);
    overflow: hidden;
}

/* Darker header bar behind each section's title, spanning the full width. */
.doc-content :deep(.doc-section > h2) {
    margin: 0 -1.25rem 1rem;
    padding: 0.75rem 1.25rem;
    background-color: color-mix(in oklab, currentColor 9%, transparent);
    border-bottom: 1px solid color-mix(in oklab, currentColor 12%, transparent);
}

.doc-content :deep(.doc-subsection > h3) {
    margin: 0 -1rem 0.75rem;
    padding: 0.6rem 1rem;
    background-color: color-mix(in oklab, currentColor 9%, transparent);
    border-bottom: 1px solid color-mix(in oklab, currentColor 12%, transparent);
}

.doc-content :deep(.doc-section > :last-child),
.doc-content :deep(.doc-subsection > :last-child) {
    margin-bottom: 0;
}

/* Offset anchor jumps so headings aren't hidden under the sticky CP header. */
.doc-content :deep(:is(h2, h3, h4)) {
    scroll-margin-top: 5rem;
}

/* Smooth scrolling for the in-page TOC anchor links. */
:global(html) {
    scroll-behavior: smooth;
}
</style>
