import IndexPage from './pages/Index.vue';
import ShowPage from './pages/Show.vue';

Statamic.booting(() => {
    Statamic.$inertia.register('blueprint-docs/Index', IndexPage);
    Statamic.$inertia.register('blueprint-docs/Show', ShowPage);
});
