<script setup>
import { Icon } from '@statamic/cms/ui';

defineOptions({ name: 'TocItem' });

defineProps({
    node: { type: Object, required: true },
    collapsed: { type: Object, required: true },
    depth: { type: Number, default: 0 },
});

const emit = defineEmits(['toggle']);
</script>

<template>
    <tr>
        <td class="relative">
            <div class="doc-toc-row" :style="{ paddingInlineStart: depth * 0.875 + 'rem' }">
                <a
                    :href="`#${node.id}`"
                    class="font-medium text-gray-900 dark:text-gray-200"
                    :class="{ 'after:absolute after:inset-0': !node.children.length }"
                >
                    {{ node.text }}
                </a>
                <button
                    v-if="node.children.length"
                    type="button"
                    class="doc-toc-toggle"
                    :aria-expanded="!collapsed.has(node.id)"
                    @click="emit('toggle', node.id)"
                >
                    <Icon :name="collapsed.has(node.id) ? 'chevron-down' : 'chevron-up'" />
                </button>
            </div>
        </td>
    </tr>

    <template v-if="node.children.length && !collapsed.has(node.id)">
        <TocItem
            v-for="child in node.children"
            :key="child.id"
            :node="child"
            :collapsed="collapsed"
            :depth="depth + 1"
            @toggle="emit('toggle', $event)"
        />
    </template>
</template>

<style scoped>
.doc-toc-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.5rem;
}

.doc-toc-toggle {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 1rem;
    height: 1rem;
    cursor: pointer;
    color: var(--color-gray-500, #6b7280);
    position: relative;
    z-index: 1;
}

.doc-toc-toggle :deep(svg) {
    width: 0.875rem;
    height: 0.875rem;
}
</style>
