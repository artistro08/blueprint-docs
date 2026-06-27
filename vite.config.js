import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';

/**
 * Inline version of @statamic/cms vite-plugin.
 * Externalizes Vue so the addon bundle uses window.Vue from Statamic's CP,
 * preventing duplicate Vue instances. Avoids resolution issues with the
 * dist-package wrapper when running vite from the addon directory.
 */
function statamicExternals() {
    const VIRTUAL_ID = '\0vue-external';
    const vueExports = [
        'compile', 'Transition', 'TransitionGroup', 'VueElement', 'createApp',
        'createSSRApp', 'defineCustomElement', 'defineSSRCustomElement', 'hydrate',
        'initDirectivesForSSR', 'nodeOps', 'patchProp', 'render', 'useCssModule',
        'useCssVars', 'useHost', 'useShadowRoot', 'vModelCheckbox', 'vModelDynamic',
        'vModelRadio', 'vModelSelect', 'vModelText', 'vShow', 'withKeys',
        'withModifiers', 'EffectScope', 'ReactiveEffect', 'TrackOpTypes',
        'TriggerOpTypes', 'customRef', 'effect', 'effectScope', 'getCurrentScope',
        'getCurrentWatcher', 'isProxy', 'isReactive', 'isReadonly', 'isRef',
        'isShallow', 'markRaw', 'onScopeDispose', 'onWatcherCleanup', 'proxyRefs',
        'reactive', 'readonly', 'ref', 'shallowReactive', 'shallowReadonly',
        'shallowRef', 'stop', 'toRaw', 'toRef', 'toRefs', 'toValue', 'triggerRef',
        'unref', 'camelize', 'capitalize', 'normalizeClass', 'normalizeProps',
        'normalizeStyle', 'toDisplayString', 'toHandlerKey', 'BaseTransition',
        'BaseTransitionPropsValidators', 'Comment', 'DeprecationTypes', 'ErrorCodes',
        'ErrorTypeStrings', 'Fragment', 'KeepAlive', 'Static', 'Suspense',
        'Teleport', 'Text', 'assertNumber', 'callWithAsyncErrorHandling',
        'callWithErrorHandling', 'cloneVNode', 'compatUtils', 'computed',
        'createBlock', 'createCommentVNode', 'createElementBlock', 'createElementVNode',
        'createHydrationRenderer', 'createPropsRestProxy', 'createRenderer',
        'createSlots', 'createStaticVNode', 'createTextVNode', 'createVNode',
        'defineAsyncComponent', 'defineComponent', 'defineEmits', 'defineExpose',
        'defineModel', 'defineOptions', 'defineProps', 'defineSlots', 'devtools',
        'getCurrentInstance', 'getTransitionRawChildren', 'guardReactiveProps', 'h',
        'handleError', 'hasInjectionContext', 'hydrateOnIdle', 'hydrateOnInteraction',
        'hydrateOnMediaQuery', 'hydrateOnVisible', 'initCustomFormatter', 'inject',
        'isMemoSame', 'isRuntimeOnly', 'isVNode', 'mergeDefaults', 'mergeModels',
        'mergeProps', 'nextTick', 'onActivated', 'onBeforeMount', 'onBeforeUnmount',
        'onBeforeUpdate', 'onDeactivated', 'onErrorCaptured', 'onMounted',
        'onRenderTracked', 'onRenderTriggered', 'onServerPrefetch', 'onUnmounted',
        'onUpdated', 'openBlock', 'popScopeId', 'provide', 'pushScopeId',
        'queuePostFlushCb', 'registerRuntimeCompiler', 'renderList', 'renderSlot',
        'resolveComponent', 'resolveDirective', 'resolveDynamicComponent',
        'resolveFilter', 'resolveTransitionHooks', 'setBlockTracking',
        'setDevtoolsHook', 'setTransitionHooks', 'ssrContextKey', 'ssrUtils',
        'toHandlers', 'transformVNodeArgs', 'useAttrs', 'useId', 'useModel',
        'useSSRContext', 'useSlots', 'useTemplateRef', 'useTransitionState', 'version',
        'warn', 'watch', 'watchEffect', 'watchPostEffect', 'watchSyncEffect',
        'withAsyncContext', 'withCtx', 'withDefaults', 'withDirectives', 'withMemo',
        'withScopeId',
    ];

    return {
        name: 'statamic-externals',
        enforce: 'pre',

        resolveId(id) {
            if (id === 'vue') {
                return VIRTUAL_ID;
            }
            return null;
        },

        load(id) {
            if (id === VIRTUAL_ID) {
                const exportsList = vueExports.join(', ');
                return `
                    const Vue = window.Vue;
                    export default Vue;
                    export const { ${exportsList} } = Vue;
                `;
            }
            return null;
        },

        configResolved(resolvedConfig) {
            resolvedConfig.build.rollupOptions.plugins = resolvedConfig.build.rollupOptions.plugins || [];
            resolvedConfig.build.rollupOptions.plugins.push({
                name: 'statamic-externals-render',
                renderChunk(code) {
                    code = code.replace(
                        /import\s+([a-zA-Z_$][a-zA-Z0-9_$]*)\s*,\s*(\{[^}]+\})\s+from\s+['"]vue['"];?/g,
                        'const $1 = window.Vue;\nconst $2 = window.Vue;'
                    );
                    return code.replace(
                        /import\s+(.+?)\s+from\s+['"]vue['"];?/g,
                        'const $1 = window.Vue;'
                    );
                },
            });
        },
    };
}

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/addon.js'],
            publicDirectory: 'resources/dist',
        }),
        statamicExternals(),
        vue(),
    ],
});
