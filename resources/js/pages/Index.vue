<script setup>
import { ref } from 'vue';
import { Head, Link } from '@statamic/cms/inertia';
import { Header, Heading, Panel, PanelHeader, CardPanel, Tabs, TabList, TabTrigger, TabContent } from '@statamic/cms/ui';

const props = defineProps({
    groups: { type: Array, default: () => [] },
});

const active = ref(props.groups[0]?.type ?? null);

const singles = (group) => group.sources.filter((source) => !source.multiple);
const multis = (group) => group.sources.filter((source) => source.multiple);

// Stretched link makes the entire row clickable; neutral (non-blue) colour.
const linkClass = 'font-medium text-gray-900 dark:text-gray-200 after:absolute after:inset-0';
</script>

<template>
    <Head title="Documentation" />

    <div class="max-w-page mx-auto">
        <Header title="Documentation" icon="docs" />

        <Tabs v-if="groups.length" v-model="active">
            <TabList>
                <TabTrigger v-for="group in groups" :key="group.type" :name="group.type" :text="group.label" />
            </TabList>

            <TabContent v-for="group in groups" :key="group.type" :name="group.type" class="pt-6">
                <!-- Single-blueprint sources: one panel titled with the tab label. -->
                <Panel v-if="singles(group).length">
                    <PanelHeader>
                        <Heading :text="group.label" :icon="group.icon" />
                    </PanelHeader>
                    <table class="data-table">
                        <tbody>
                            <tr v-for="source in singles(group)" :key="source.handle">
                                <td class="relative">
                                    <Link :href="source.entries[0].show_url" :class="linkClass">
                                        {{ source.title }}
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </Panel>

                <!-- Multi-blueprint sources: a panel per source, titled with the source. -->
                <Panel v-for="source in multis(group)" :key="source.handle">
                    <PanelHeader>
                        <Heading :text="source.title" :icon="group.icon" />
                    </PanelHeader>
                    <table class="data-table">
                        <tbody>
                            <tr v-for="entry in source.entries" :key="entry.id">
                                <td class="relative">
                                    <Link :href="entry.show_url" :class="linkClass">
                                        {{ entry.title }}
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </Panel>
            </TabContent>
        </Tabs>

        <CardPanel v-else>
            <p class="text-sm text-gray-600 dark:text-gray-400">
                No documentation is available to you yet.
            </p>
        </CardPanel>
    </div>
</template>
