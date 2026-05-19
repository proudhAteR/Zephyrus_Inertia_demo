<script setup>
import { Head, router } from '@inertiajs/vue3';
import hljs from 'highlight.js/lib/core';
import bash from 'highlight.js/lib/languages/bash';
import javascript from 'highlight.js/lib/languages/javascript';
import php from 'highlight.js/lib/languages/php';
import xml from 'highlight.js/lib/languages/xml';
import {
    ArrowRight,
    BookOpen,
    Bot,
    Check,
    Copy,
    ExternalLink,
    FileCode2,
    Github,
    History,
    Linkedin,
    Moon,
    Plus,
    RefreshCw,
    Search,
    Sparkles,
    Sun,
} from 'lucide-vue-next';
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';

hljs.registerLanguage('bash', bash);
hljs.registerLanguage('sh', bash);
hljs.registerLanguage('shell', bash);
hljs.registerLanguage('javascript', javascript);
hljs.registerLanguage('js', javascript);
hljs.registerLanguage('php', php);
hljs.registerLanguage('html', xml);
hljs.registerLanguage('xml', xml);

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    message: {
        type: String,
        required: true,
    },
    phpVersion: {
        type: String,
        required: true,
    },
    features: {
        type: Array,
        required: true,
    },
    page: {
        type: Object,
        required: true,
    },
    docs: {
        type: Object,
        required: true,
    },
    demo: {
        type: Object,
        required: true,
    },
});

const rememberedKey = 'zephyrus-inertia-dx-demo';
const activeStepId = ref(props.docs.quickStart[0].id);
const activeNoteId = ref(props.docs.setupNotes[0].id);
const completedSteps = ref([]);
const searchQuery = ref('');
const copiedId = ref('');
const theme = ref(props.page.defaultTheme);
const isRefreshing = ref(false);
const isNavigating = ref(false);
const progress = ref(0);
const lastAction = ref(props.demo.events[0].label);
const activity = ref(props.demo.events.map((event, index) => ({
    id: `${event.time}-${index}`,
    label: `${event.time} / ${event.label}`,
    tone: event.type,
})));

let progressTimer = 0;
let copiedTimer = 0;
const removeListeners = [];
const capabilityIcons = {
    'readme-powered': BookOpen,
    'partial-reloads': RefreshCw,
    'remembered-state': History,
    'copyable-workflow': Copy,
};
const socialIcons = {
    github: Github,
    linkedin: Linkedin,
};

const generatedAt = computed(() => new Intl.DateTimeFormat(undefined, {
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
}).format(new Date(props.demo.generatedAt)));

const readmeUpdatedAt = computed(() => new Intl.DateTimeFormat(undefined, {
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
}).format(new Date(props.docs.updatedAt)));

const activeStep = computed(() => (
    props.docs.quickStart.find((step) => step.id === activeStepId.value)
));

const activeNote = computed(() => (
    props.docs.setupNotes.find((note) => note.id === activeNoteId.value)
));

const filteredNotes = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    if (query === '') {
        return props.docs.setupNotes;
    }

    return props.docs.setupNotes.filter((note) => (
        note.title.toLowerCase().includes(query)
        || note.body.toLowerCase().includes(query)
        || note.code.toLowerCase().includes(query)
    ));
});

const completionPercent = computed(() => Math.round(
    (completedSteps.value.length / props.docs.quickStart.length) * 100
));

const progressStyle = computed(() => ({
    width: `${isRefreshing.value || isNavigating.value ? progress.value : 0}%`,
}));

const serverRows = computed(() => [
    { label: 'Request ID', value: props.demo.requestId },
    { label: 'Generated', value: generatedAt.value },
    { label: 'Environment', value: props.demo.environment },
    { label: 'PHP', value: props.phpVersion },
    { label: 'Framework', value: props.demo.frameworkVersion },
    { label: 'README', value: `${props.docs.source} / ${readmeUpdatedAt.value}` },
]);

const copiedLabel = computed(() => (
    isRefreshing.value
        ? props.page.loadingMessages.loading
        : copiedId.value === '' ? props.page.loadingMessages.idle : props.page.loadingMessages.copied
));

const isStepCompleted = (stepId) => completedSteps.value.includes(stepId);

const escapeHtml = (value) => value
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');

const highlightCode = (code, language) => {
    if (language === 'plaintext') {
        return escapeHtml(code);
    }

    const normalizedLanguage = {
        html: 'xml',
        sh: 'bash',
        shell: 'bash',
        js: 'javascript',
    }[language] || language;

    return hljs.highlight(code, {
        language: normalizedLanguage,
        ignoreIllegals: true,
    }).value;
};

const iconTone = (tone) => ({
    server: 'bg-violet-500',
    bridge: 'bg-sky-500',
    client: 'bg-emerald-500',
    success: 'bg-emerald-500',
    danger: 'bg-red-500',
}[tone]);

const normalizeState = (value) => {
    const stepIds = props.docs.quickStart.map((step) => step.id);
    const noteIds = props.docs.setupNotes.map((note) => note.id);
    const storedCompleted = Array.isArray(value?.completedSteps) ? value.completedSteps : [];

    return {
        activeStepId: stepIds.includes(value?.activeStepId) ? value.activeStepId : props.docs.quickStart[0].id,
        activeNoteId: noteIds.includes(value?.activeNoteId) ? value.activeNoteId : props.docs.setupNotes[0].id,
        completedSteps: storedCompleted.filter((stepId) => stepIds.includes(stepId)),
        searchQuery: typeof value?.searchQuery === 'string' ? value.searchQuery : '',
        theme: value?.theme === 'light' || value?.theme === 'dark' ? value.theme : props.page.defaultTheme,
    };
};

const rememberState = () => {
    router.remember({
        activeStepId: activeStepId.value,
        activeNoteId: activeNoteId.value,
        completedSteps: [...completedSteps.value],
        searchQuery: searchQuery.value,
        theme: theme.value,
    }, rememberedKey);
};

const addActivity = (label, tone = 'client') => {
    activity.value = [
        { id: `${Date.now()}-${Math.random()}`, label, tone },
        ...activity.value,
    ].slice(0, 6);
};

const beginProgress = () => {
    window.clearInterval(progressTimer);
    progress.value = 12;
    progressTimer = window.setInterval(() => {
        if (progress.value < 86) {
            progress.value += Math.max(3, Math.round((90 - progress.value) / 8));
        }
    }, 140);
};

const finishProgress = () => {
    window.clearInterval(progressTimer);
    progress.value = 100;
    window.setTimeout(() => {
        if (!isRefreshing.value && !isNavigating.value) {
            progress.value = 0;
        }
    }, 360);
};

const refreshServerProps = () => {
    if (isRefreshing.value) {
        return;
    }

    isRefreshing.value = true;
    lastAction.value = props.page.loadingMessages.loading;
    addActivity('Partial reload started: docs, demo, features, phpVersion', 'server');
    beginProgress();

    router.reload({
        only: ['docs', 'demo', 'features', 'phpVersion'],
        preserveScroll: true,
        preserveState: true,
        onProgress: (event) => {
            const percentage = typeof event?.percentage === 'number'
                ? event.percentage
                : event?.detail?.progress?.percentage;
            if (typeof percentage === 'number') {
                progress.value = Math.max(progress.value, Math.round(percentage));
            }
        },
        onSuccess: () => {
            lastAction.value = 'README docs and server proof refreshed without losing UI state';
            addActivity('Fresh README-derived props merged into the page', 'success');
        },
        onError: () => {
            lastAction.value = 'Server refresh failed; Vue state remained available';
            addActivity('Partial reload returned an error response', 'danger');
        },
        onFinish: () => {
            isRefreshing.value = false;
            finishProgress();
        },
    });
};

const copyCommand = async (command, id) => {
    try {
        await navigator.clipboard.writeText(command);
        copiedId.value = id;
        lastAction.value = `Copied ${id}`;
        addActivity(`Copied command from ${props.docs.source}`, 'success');
        window.clearTimeout(copiedTimer);
        copiedTimer = window.setTimeout(() => {
            copiedId.value = '';
        }, 1400);
    } catch {
        lastAction.value = 'Clipboard permission blocked the copy action';
        addActivity('Clipboard permission blocked the copy action', 'danger');
    }
};

const toggleStep = (stepId) => {
    if (completedSteps.value.includes(stepId)) {
        completedSteps.value = completedSteps.value.filter((id) => id !== stepId);
        addActivity('Setup checklist item reopened', 'client');
        return;
    }

    completedSteps.value = [...completedSteps.value, stepId];
    addActivity('Setup checklist item completed', 'success');
};

const selectNote = (noteId) => {
    activeNoteId.value = noteId;
    addActivity('README setup note selected', 'client');
};

watch([activeStepId, activeNoteId, completedSteps, searchQuery, theme], rememberState, { deep: true });

onMounted(() => {
    const remembered = router.restore(rememberedKey);
    if (remembered && typeof remembered === 'object') {
        const state = normalizeState(remembered);
        activeStepId.value = state.activeStepId;
        activeNoteId.value = state.activeNoteId;
        completedSteps.value = state.completedSteps;
        searchQuery.value = state.searchQuery;
        theme.value = state.theme;
        addActivity('Restored docs explorer state from Inertia history', 'success');
    }

    removeListeners.push(router.on('start', () => {
        isNavigating.value = true;
        beginProgress();
    }));

    removeListeners.push(router.on('finish', () => {
        isNavigating.value = false;
        finishProgress();
    }));
});

onBeforeUnmount(() => {
    window.clearInterval(progressTimer);
    window.clearTimeout(copiedTimer);
    removeListeners.forEach((remove) => remove());
});
</script>

<template>

    <Head :title="title" />

    <main class="dx-page relative min-h-screen overflow-hidden bg-[var(--bg-deep)] text-[var(--text)] antialiased"
        :class="theme === 'dark' ? 'dx-dark' : 'dx-light'">
        <div class="fixed inset-x-0 top-0 z-50 h-1 bg-transparent">
            <span
                class="block h-full bg-[var(--accent)] shadow-[0_0_28px_var(--accent-glow)] transition-[width] duration-200"
                :style="progressStyle"></span>
        </div>

        <header
            class="pointer-events-none fixed inset-x-3 top-3 z-40 flex items-center justify-between gap-3 md:inset-x-5 md:top-4">
            <div
                class="pointer-events-auto flex items-center gap-4 rounded-full border border-[var(--border)] bg-[var(--nav-bg)] px-3 py-2 shadow-2xl backdrop-blur-xl">
                <nav class="hidden items-center gap-5 md:flex" aria-label="Primary">
                    <a v-for="item in page.nav" :key="item.href" :href="item.href"
                        class="text-sm font-medium text-[var(--text-muted)] transition hover:text-[var(--text-bright)]">
                        {{ item.label }}
                    </a>
                </nav>
            </div>

            <div
                class="pointer-events-auto flex items-center gap-2 rounded-full border border-[var(--border)] bg-[var(--nav-bg)] p-2 shadow-2xl backdrop-blur-xl">
                <button type="button"
                    class="grid h-8 w-8 place-items-center rounded-full text-[var(--text-muted)] transition hover:bg-[var(--bg-elevated)] hover:text-[var(--text-bright)]"
                    aria-label="Toggle theme" @click="theme = theme === 'dark' ? 'light' : 'dark'">
                    <Sun v-if="theme === 'dark'" :size="16" aria-hidden="true" />
                    <Moon v-else :size="16" aria-hidden="true" />
                </button>
            </div>
        </header>

        <section class="hero-shell relative px-4 pb-14 pt-32 text-center md:px-6 md:pb-20 md:pt-40">
            <div class="hero-backdrop absolute inset-0"></div>

            <div class="relative z-10 mx-auto max-w-3xl">
                <div
                    class="mx-auto mb-7 inline-flex flex-wrap items-center justify-center gap-2 rounded-full border border-[var(--glass-border)] bg-[var(--glass)] px-4 py-2 text-xs font-medium text-[var(--text-bright)] shadow-xl backdrop-blur-xl">
                    <span
                        class="inline-block h-2 w-2 rounded-full bg-[var(--accent)] shadow-[0_0_16px_var(--accent-glow)]"></span>
                    <span>{{ page.hero.eyebrow }}</span>
                </div>

                <h1 class="text-5xl font-bold leading-none text-[var(--text-bright)] md:text-7xl">
                    {{ page.hero.heading }}<br>
                    <span class="serif-accent font-normal italic text-[var(--accent)]">{{ page.hero.accent }}</span>
                </h1>

                <p class="mx-auto mt-6 max-w-2xl text-base leading-7 text-[var(--text-soft)] md:text-lg">
                    {{ page.hero.body }}
                </p>

                <div class="mt-8 flex flex-col items-center justify-center gap-3 sm:flex-row">
                    <a href="https://github.com/ophelios-studio/zephyrus-core" type="button"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-full border border-[var(--glass-border)] bg-[var(--glass)] px-6 text-sm font-semibold text-[var(--text-bright)] backdrop-blur-xl transition hover:border-[var(--accent)] disabled:cursor-wait disabled:opacity-60"
                        :disabled="isRefreshing">
                        {{ page.hero.secondaryAction }}
                    </a>

                    <a href="#quickstart"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-full bg-[var(--text-bright)] px-6 text-sm font-semibold text-[var(--bg-deep)] shadow-xl transition hover:bg-[var(--accent)] hover:text-white">
                        {{ page.hero.primaryAction }}
                        <ArrowRight :size="14" aria-hidden="true" />
                    </a>
                </div>

                <div
                    class="mx-auto mt-6 flex max-w-2xl items-center gap-2 rounded-full border border-[var(--glass-border)] bg-[var(--glass)] p-2 pl-4 text-left font-mono text-xs text-[var(--text)] shadow-xl backdrop-blur-xl">
                    <span class="text-[var(--accent)]">$</span>
                    <code
                        class="min-w-0 flex-1 overflow-hidden text-ellipsis whitespace-nowrap text-[var(--text-bright)]"
                        v-html="highlightCode(docs.quickStart[2].commands[0].value, docs.quickStart[2].commands[0].language)"></code>
                    <button type="button"
                        class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--bg-elevated)] text-[var(--text-muted)] transition hover:bg-[var(--accent)] hover:text-white"
                        :aria-label="`Copy ${docs.quickStart[2].title}`"
                        @click="copyCommand(docs.quickStart[2].commands[0].value, 'hero-command')">
                        <Copy v-if="copiedId !== 'hero-command'" :size="14" aria-hidden="true" />
                        <Check v-else :size="14" aria-hidden="true" />
                    </button>
                </div>
            </div>

            <div class="relative z-10 mx-auto mt-14 max-w-6xl px-0 md:px-6">
                <div
                    class="preview-frame rounded-lg border border-[var(--glass-border)] bg-[var(--glass)] p-2 shadow-2xl backdrop-blur-2xl">
                    <div class="overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--bg-deep)] text-left">
                        <div
                            class="flex items-center gap-2 border-b border-[var(--border)] bg-[var(--bg-surface)] px-4 py-3">
                            <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-yellow-400"></span>
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                            <span class="ml-auto font-mono text-xs text-[var(--text-muted)]">{{ docs.source }}</span>
                        </div>

                        <div class="grid min-h-[430px] lg:grid-cols-[260px_minmax(0,1fr)]">
                            <aside
                                class="border-b border-[var(--border)] bg-[var(--bg-surface)] p-4 lg:border-b-0 lg:border-r">
                                <p class="mb-4 text-xs font-semibold uppercase text-[var(--text-muted)]">Quick Start</p>
                                <div class="grid gap-2">
                                    <button v-for="step in docs.quickStart" :key="step.id" type="button"
                                        class="flex items-center gap-3 rounded-lg border p-3 text-left transition"
                                        :class="activeStepId === step.id ? 'border-[var(--border-accent)] bg-[var(--accent-soft)] text-[var(--text-bright)]' : 'border-transparent text-[var(--text)] hover:border-[var(--border)] hover:bg-[var(--bg-elevated)]'"
                                        @click="activeStepId = step.id">
                                        <span
                                            class="grid h-7 w-7 flex-none place-items-center rounded-full border border-[var(--border-accent)] font-mono text-xs text-[var(--accent)]">{{
                                                step.number }}</span>
                                        <span class="min-w-0">
                                            <span class="block text-sm font-semibold">{{ step.title }}</span>
                                            <span class="mt-1 block text-xs text-[var(--text-muted)]">{{
                                                isStepCompleted(step.id) ? 'Completed' : 'Ready' }}</span>
                                        </span>
                                    </button>
                                </div>
                            </aside>

                            <div class="p-5 md:p-7">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <p class="text-xs font-semibold uppercase text-[var(--accent)]">README mini docs
                                        </p>
                                        <h2 class="mt-2 text-2xl font-bold text-[var(--text-bright)] md:text-3xl">{{
                                            activeStep.title }}</h2>
                                        <p class="mt-3 max-w-2xl text-sm leading-6 text-[var(--text)]">{{
                                            activeStep.body }}</p>
                                    </div>

                                    <button type="button"
                                        class="inline-flex h-10 items-center gap-2 rounded-full border border-[var(--border)] px-4 text-sm font-semibold text-[var(--text-bright)] transition hover:border-[var(--accent)] hover:text-[var(--accent)]"
                                        @click="toggleStep(activeStep.id)">
                                        <Check v-if="isStepCompleted(activeStep.id)" :size="14" aria-hidden="true" />
                                        <Plus v-else :size="14" aria-hidden="true" />
                                        {{ isStepCompleted(activeStep.id) ? 'Done' : 'Mark done' }}
                                    </button>
                                </div>

                                <div class="mt-6 grid gap-3">
                                    <div v-for="(command, index) in activeStep.commands"
                                        :key="`${activeStep.id}-${index}`"
                                        class="group flex items-center gap-3 rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-3 font-mono text-xs">
                                        <span class="text-[var(--accent)]">$</span>
                                        <code
                                            class="min-w-0 flex-1 overflow-x-auto whitespace-pre text-[var(--text-bright)]"
                                            v-html="highlightCode(command.value, command.language)"></code>
                                        <button type="button"
                                            class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--bg-elevated)] text-[var(--text-muted)] transition hover:bg-[var(--accent)] hover:text-white"
                                            :aria-label="`Copy command ${index + 1}`"
                                            @click="copyCommand(command.value, `${activeStep.id}-${index}`)">
                                            <Copy v-if="copiedId !== `${activeStep.id}-${index}`" :size="14"
                                                aria-hidden="true" />
                                            <Check v-else :size="14" aria-hidden="true" />
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-7 grid gap-3 md:grid-cols-4">
                                    <div v-for="stat in demo.stats" :key="stat.label"
                                        class="rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-4">
                                        <p class="text-xs text-[var(--text-muted)]">{{ stat.label }}</p>
                                        <strong class="mt-2 block break-words text-sm text-[var(--text-bright)]">{{
                                            stat.value }}</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section id="features" class="border-y border-[var(--border)] bg-[var(--bg-surface)] py-20">
            <div class="mx-auto max-w-6xl px-4 md:px-6">
                <header class="mx-auto mb-12 max-w-2xl text-center">
                    <p
                        class="mb-4 inline-flex rounded-full bg-[var(--accent-soft)] px-3 py-1 text-xs font-semibold text-[var(--accent)]">
                        {{ page.sections.features.eyebrow }}
                    </p>
                    <h2 class="text-4xl font-bold leading-tight text-[var(--text-bright)] md:text-5xl">
                        {{ page.sections.features.title }}<br>
                        <span class="serif-accent font-normal italic text-[var(--text-muted)]">{{
                            page.sections.features.muted }}</span>
                    </h2>
                    <p class="mt-5 text-base leading-7 text-[var(--text)]">{{ page.sections.features.body }}</p>
                </header>

                <div
                    class="grid overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--border)] md:grid-cols-2 lg:grid-cols-4">
                    <article v-for="capability in demo.capabilities" :key="capability.id"
                        class="bg-[var(--bg-deep)] p-6 transition hover:bg-[var(--bg-surface)]">
                        <div class="mb-8 flex items-center justify-between gap-3">
                            <span class="font-mono text-xs text-[var(--text-muted)]">{{ capability.number }}</span>
                            <span
                                class="grid h-9 w-9 place-items-center rounded-lg bg-[var(--accent-soft)] text-[var(--accent)]">
                                <component :is="capabilityIcons[capability.id]" :size="18" aria-hidden="true" />
                            </span>
                        </div>
                        <h3 class="text-xl font-bold text-[var(--text-bright)]">{{ capability.label }}</h3>
                        <p class="mt-2 font-mono text-xs text-[var(--accent)]">{{ capability.value }}</p>
                        <p class="mt-5 text-sm leading-6 text-[var(--text)]">{{ capability.detail }}</p>
                    </article>
                </div>
            </div>
        </section>

        <section id="quickstart" class="py-20">
            <div class="mx-auto grid max-w-6xl gap-12 px-4 md:px-6 lg:grid-cols-[0.8fr_1.2fr]">
                <div>
                    <p
                        class="mb-4 inline-flex rounded-full bg-[var(--accent-soft)] px-3 py-1 text-xs font-semibold text-[var(--accent)]">
                        {{ page.sections.quickstart.eyebrow }}
                    </p>
                    <h2 class="text-4xl font-bold leading-tight text-[var(--text-bright)] md:text-5xl">
                        {{ page.sections.quickstart.title }}<br>
                        <span class="serif-accent font-normal italic text-[var(--text-muted)]">{{
                            page.sections.quickstart.muted }}</span>
                    </h2>
                    <p class="mt-5 text-base leading-7 text-[var(--text)]">{{ docs.intro }}</p>

                    <div class="mt-8 rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-5">
                        <div class="flex items-center justify-between gap-4">
                            <div>
                                <p class="text-xs font-semibold uppercase text-[var(--text-muted)]">Checklist progress
                                </p>
                                <strong class="mt-1 block text-2xl text-[var(--text-bright)]">{{ completionPercent
                                    }}%</strong>
                            </div>
                        </div>
                        <div class="mt-5 h-2 overflow-hidden rounded-full bg-[var(--bg-elevated)]">
                            <span class="block h-full rounded-full bg-[var(--accent)] transition-[width] duration-300"
                                :style="{ width: `${completionPercent}%` }"></span>
                        </div>
                    </div>
                </div>

                <ol class="grid gap-6">
                    <li v-for="step in docs.quickStart" :key="step.id"
                        class="grid grid-cols-[44px_minmax(0,1fr)] gap-5">
                        <div class="flex flex-col items-center">
                            <button type="button"
                                class="grid h-10 w-10 place-items-center rounded-full border font-mono text-sm font-semibold transition"
                                :class="isStepCompleted(step.id) ? 'border-[var(--accent)] bg-[var(--accent)] text-white' : 'border-[var(--border-accent)] bg-[var(--bg-deep)] text-[var(--accent)]'"
                                :aria-label="`Toggle ${step.title}`" @click="toggleStep(step.id)">
                                {{ step.number }}
                            </button>
                            <span v-if="step.id !== docs.quickStart[docs.quickStart.length - 1].id"
                                class="mt-3 h-full min-h-12 w-px bg-[var(--border)]"></span>
                        </div>

                        <div class="pb-2">
                            <button type="button" class="block text-left" @click="activeStepId = step.id">
                                <h3 class="text-xl font-bold text-[var(--text-bright)]">{{ step.title }}</h3>
                                <p class="mt-2 text-sm leading-6 text-[var(--text)]">{{ step.body }}</p>
                            </button>

                            <div class="mt-4 grid gap-2">
                                <div v-for="(command, index) in step.commands" :key="`${step.id}-timeline-${index}`"
                                    class="flex items-center gap-3 rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-3 font-mono text-xs">
                                    <code
                                        class="min-w-0 flex-1 overflow-x-auto whitespace-pre text-[var(--text-bright)]"
                                        v-html="highlightCode(command.value, command.language)"></code>
                                    <button type="button"
                                        class="grid h-8 w-8 flex-none place-items-center rounded-full bg-[var(--bg-elevated)] text-[var(--text-muted)] transition hover:bg-[var(--accent)] hover:text-white"
                                        :aria-label="`Copy ${step.title}`"
                                        @click="copyCommand(command.value, `${step.id}-timeline-${index}`)">
                                        <Copy v-if="copiedId !== `${step.id}-timeline-${index}`" :size="14"
                                            aria-hidden="true" />
                                        <Check v-else :size="14" aria-hidden="true" />
                                    </button>
                                </div>
                            </div>
                        </div>
                    </li>
                </ol>
            </div>
        </section>

        <section id="docs" class="border-y border-[var(--border)] bg-[var(--bg-surface)] py-20">
            <div class="mx-auto max-w-6xl px-4 md:px-6">
                <p
                    class="mb-4 inline-flex rounded-full bg-[var(--accent-soft)] px-3 py-1 text-xs font-semibold text-[var(--accent)]">
                    {{ page.sections.docs.eyebrow }}
                </p>
                <h2 class="text-4xl font-bold leading-tight text-[var(--text-bright)] md:text-5xl">
                    {{ page.sections.docs.title }}
                </h2>
                <p class="mt-5 text-base leading-7 text-[var(--text)]">{{ page.sections.docs.body }}</p>

                <div class="grid gap-10 lg:grid-cols-[0.86fr_1.14fr] pt-4">
                    <div>
                        <div class="mt-8 rounded-lg border border-[var(--border)] bg-[var(--bg-deep)] p-5">
                            <p class="text-xs font-semibold uppercase text-[var(--text-muted)]">Prerequisites from
                                README</p>
                            <ul class="mt-4 grid gap-3">
                                <li v-for="item in docs.prerequisites" :key="item"
                                    class="flex gap-3 text-sm leading-6 text-[var(--text)]">
                                    <span class="mt-2 h-2 w-2 flex-none rounded-full bg-[var(--accent)]"></span>
                                    {{ item }}
                                </li>
                            </ul>
                        </div>
                        <div class="mt-4 rounded-lg border border-[var(--border)] bg-[var(--bg-deep)] p-5">
                            <div class="flex items-center justify-between gap-4">
                                <p class="text-xs font-semibold uppercase text-[var(--text-muted)]">Setup notes</p>
                                <span class="font-mono text-[10px] uppercase tracking-[0.22em] text-[var(--accent)]">
                                    {{ filteredNotes.length }} notes
                                </span>
                            </div>
                            <div
                                class="mt-3 flex items-center gap-3 rounded-full border border-[var(--border)] bg-[var(--bg-surface)] px-4 py-2">
                                <Search :size="16" class="text-[var(--text-muted)]" aria-hidden="true" />
                                <input id="docs-search" v-model="searchQuery" type="search"
                                    class="min-w-0 flex-1 bg-transparent text-sm text-[var(--text-bright)] outline-none placeholder:text-[var(--text-muted)]"
                                    placeholder="Try Vite, root shell, app.js...">
                            </div>
                            <div class="mt-4 grid gap-2 max-h-[420px] overflow-y-auto pr-1">
                                <button v-for="note in filteredNotes" :key="note.id" type="button"
                                    class="rounded-lg border p-3 text-left transition"
                                    :class="activeNoteId === note.id ? 'border-[var(--border-accent)] bg-[var(--accent-soft)]' : 'border-transparent hover:border-[var(--border)] hover:bg-[var(--bg-surface)]'"
                                    @click="selectNote(note.id)">
                                    <span class="font-mono text-xs text-[var(--accent)]">{{ note.number }}</span>
                                    <strong class="mt-2 block text-sm text-[var(--text-bright)]">{{ note.title
                                        }}</strong>
                                    <p class="mt-2 max-h-14 overflow-hidden text-xs leading-5 text-[var(--text-muted)]">
                                        {{ note.body }}
                                    </p>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div>
                        <div
                            class="h-full overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--bg-deep)] shadow-[0_16px_50px_rgba(0,0,0,0.12)]">
                            <div
                                class="flex items-center gap-2 border-b border-[var(--border)] bg-[var(--bg-surface)] px-4 py-3">
                                <span class="h-2.5 w-2.5 rounded-full bg-red-400"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-yellow-400"></span>
                                <span class="h-2.5 w-2.5 rounded-full bg-emerald-400"></span>
                                <span class="ml-auto font-mono text-xs text-[var(--text-muted)]">{{ activeNote.title
                                    }}</span>
                            </div>

                            <article class="h-full bg-[var(--bg-deep)] p-6 md:p-8">
                                <p class="font-mono text-xs text-[var(--accent)]">{{ activeNote.number }} / README.md
                                </p>
                                <h3 class="mt-3 text-3xl font-bold text-[var(--text-bright)]">{{ activeNote.title }}
                                </h3>
                                <p class="mt-3 max-w-3xl text-base leading-7 text-[var(--text)]">{{ activeNote.body }}
                                </p>

                                <div
                                    class="mt-6 overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] shadow-[0_16px_50px_rgba(0,0,0,0.12)]">
                                    <pre
                                        class="w-[600px] overflow-auto p-4 text-xs leading-6 text-[var(--text-bright)]"><code class="hljs"
                                            v-html="highlightCode(activeNote.code, activeNote.language)"></code></pre>
                                </div>
                            </article>
                        </div>
                    </div>

                    <div class="lg:col-span-2">
                        <div
                            class="mt-2 w-full rounded-lg border border-[var(--border-accent)] bg-[var(--accent-soft)] p-5">
                            <div class="grid items-start gap-4 md:grid-cols-[auto_minmax(0,1fr)]">
                                <span
                                    class="grid h-10 w-10 flex-none place-items-center rounded-lg bg-[var(--bg-deep)] text-[var(--accent)]">
                                    <FileCode2 :size="20" aria-hidden="true" />
                                </span>
                                <div>
                                    <h3 class="text-lg font-bold text-[var(--text-bright)]">{{ page.externalDocs.title
                                        }}</h3>
                                    <p class="mt-2 text-sm leading-6 text-[var(--text)]">{{ page.externalDocs.body }}
                                    </p>
                                    <a :href="page.externalDocs.href" target="_blank" rel="noopener noreferrer"
                                        class="mt-4 inline-flex items-center gap-2 rounded-full bg-[var(--text-bright)] px-4 py-2 text-sm font-semibold text-[var(--bg-deep)] transition hover:bg-[var(--accent)] hover:text-white">
                                        {{ page.externalDocs.label }}
                                        <ExternalLink :size="14" aria-hidden="true" />
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="border-b border-[var(--border)] py-16">
            <div class="mx-auto max-w-6xl px-4 md:px-6">
                <div class="overflow-hidden rounded-lg border border-[var(--border)] bg-[var(--bg-surface)]">
                    <div class="grid gap-px bg-[var(--border)] lg:grid-cols-[0.95fr_1.05fr]">
                        <div class="bg-[var(--bg-deep)] p-6 md:p-8">
                            <div class="flex items-center gap-3">
                                <span
                                    class="grid h-11 w-11 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent)]">
                                    <Bot :size="22" aria-hidden="true" />
                                </span>
                                <p class="text-xs font-semibold uppercase text-[var(--accent)]">{{
                                    page.agentCredit.eyebrow }}</p>
                            </div>
                            <h2
                                class="mt-6 max-w-xl text-3xl font-bold leading-tight text-[var(--text-bright)] md:text-5xl">
                                {{ page.agentCredit.title }}
                            </h2>
                        </div>

                        <div class="bg-[var(--bg-deep)] p-6 md:p-8">
                            <p class="max-w-xl text-base leading-8 text-[var(--text)]">{{ page.agentCredit.body }}</p>
                            <a :href="page.agentCredit.href" target="_blank" rel="noopener noreferrer"
                                class="mt-7 inline-flex items-center gap-2 rounded-full bg-[var(--text-bright)] px-5 py-3 text-sm font-semibold text-[var(--bg-deep)] transition hover:bg-[var(--accent)] hover:text-white">
                                <Sparkles :size="16" aria-hidden="true" />
                                {{ page.agentCredit.label }}
                                <ExternalLink :size="14" aria-hidden="true" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <section class="py-16">
            <div class="mx-auto grid max-w-6xl gap-4 px-4 md:px-6 lg:grid-cols-[1.1fr_0.9fr]">
                <div class="loading-shell rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-5"
                    :class="{ 'loading-sweep': isRefreshing }">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <p class="text-xs font-semibold uppercase text-[var(--text-muted)]">Server evidence</p>
                            <h2 class="mt-2 text-3xl font-bold text-[var(--text-bright)]">Live props from PHP.</h2>
                        </div>
                        <span
                            class="rounded-full bg-[var(--accent-soft)] px-3 py-1 text-xs font-semibold text-[var(--accent)]">
                            {{ copiedLabel }}
                        </span>
                    </div>

                    <dl class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <div v-for="row in serverRows" :key="row.label"
                            class="rounded-lg border border-[var(--border)] bg-[var(--bg-deep)] p-4">
                            <dt class="text-xs text-[var(--text-muted)]">{{ row.label }}</dt>
                            <dd class="mt-2 break-words font-mono text-sm text-[var(--text-bright)]">{{ row.value }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="rounded-lg border border-[var(--border)] bg-[var(--bg-surface)] p-5">
                    <div class="flex items-center justify-between gap-4 border-b border-[var(--border)] pb-4">
                        <span class="text-xs font-semibold uppercase text-[var(--text-muted)]">Activity</span>
                    </div>
                    <div class="mt-5 grid gap-4">
                        <div v-for="item in activity" :key="item.id" class="grid grid-cols-[10px_minmax(0,1fr)] gap-3">
                            <i class="mt-2 h-2.5 w-2.5 rounded-full" :class="iconTone(item.tone)"></i>
                            <span class="text-sm leading-6 text-[var(--text)]">{{ item.label }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </main>
</template>

<style scoped>
.dx-page {
    font-family: Inter, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
    --accent: #8b5cf6;
    --accent-glow: rgba(139, 92, 246, 0.42);
    --border-accent: rgba(139, 92, 246, 0.35);
    scroll-behavior: smooth;
}

.dx-page :deep(section[id]) {
    scroll-margin-top: 96px;
}

.dx-dark {
    --bg-deep: #08080d;
    --bg-surface: #11111a;
    --bg-elevated: #1a1a27;
    --border: #1f1f30;
    --glass: rgba(17, 17, 26, 0.68);
    --glass-border: rgba(255, 255, 255, 0.14);
    --nav-bg: rgba(8, 8, 13, 0.78);
    --text: #d4d4d8;
    --text-soft: #f4f4f5;
    --text-bright: #fafafa;
    --text-muted: #8c8c97;
    --accent-soft: rgba(139, 92, 246, 0.12);
    color-scheme: dark;
}

.dx-light {
    --bg-deep: #ffffff;
    --bg-surface: #f8f8fb;
    --bg-elevated: #efeff5;
    --border: #e4e4eb;
    --glass: rgba(255, 255, 255, 0.74);
    --glass-border: rgba(24, 24, 27, 0.12);
    --nav-bg: rgba(255, 255, 255, 0.82);
    --text: #3f3f46;
    --text-soft: #3f3f46;
    --text-bright: #18181b;
    --text-muted: #777782;
    --accent-soft: rgba(139, 92, 246, 0.1);
    color-scheme: light;
}

.serif-accent {
    font-family: "Instrument Serif", Georgia, "Times New Roman", serif;
}

.hero-shell {
    isolation: isolate;
}

.hero-backdrop {
    pointer-events: none;
    background:
        linear-gradient(to bottom, transparent 0%, var(--bg-deep) 82%),
        linear-gradient(120deg, rgba(139, 92, 246, 0.28), transparent 40%, rgba(99, 102, 241, 0.22)),
        repeating-linear-gradient(90deg, rgba(255, 255, 255, 0.035) 0 1px, transparent 1px 64px),
        repeating-linear-gradient(0deg, rgba(255, 255, 255, 0.035) 0 1px, transparent 1px 64px);
    mask-image: linear-gradient(to bottom, black 0%, black 72%, transparent 100%);
}

.dx-light .hero-backdrop {
    background:
        linear-gradient(to bottom, transparent 0%, var(--bg-deep) 82%),
        linear-gradient(120deg, rgba(139, 92, 246, 0.18), transparent 40%, rgba(99, 102, 241, 0.12)),
        repeating-linear-gradient(90deg, rgba(0, 0, 0, 0.045) 0 1px, transparent 1px 64px),
        repeating-linear-gradient(0deg, rgba(0, 0, 0, 0.045) 0 1px, transparent 1px 64px);
}

.preview-frame {
    -webkit-mask-image: linear-gradient(to bottom, black 70%, transparent 100%);
    mask-image: linear-gradient(to bottom, black 70%, transparent 100%);
}

.loading-shell {
    position: relative;
    overflow: hidden;
}

.loading-sweep::after {
    position: absolute;
    inset: 0;
    content: "";
    background: linear-gradient(90deg, transparent, rgba(139, 92, 246, 0.16), transparent);
    transform: translateX(-100%);
    animation: sweep 1s linear infinite;
}

.dx-page :deep(.hljs) {
    display: block;
    background: transparent;
    color: var(--text-bright);
}

.dx-page :deep(.hljs-keyword),
.dx-page :deep(.hljs-selector-tag),
.dx-page :deep(.hljs-literal),
.dx-page :deep(.hljs-section),
.dx-page :deep(.hljs-link) {
    color: #a78bfa;
}

.dx-page :deep(.hljs-string),
.dx-page :deep(.hljs-attr),
.dx-page :deep(.hljs-symbol),
.dx-page :deep(.hljs-bullet) {
    color: #34d399;
}

.dx-page :deep(.hljs-title),
.dx-page :deep(.hljs-name),
.dx-page :deep(.hljs-built_in),
.dx-page :deep(.hljs-type) {
    color: #60a5fa;
}

.dx-page :deep(.hljs-variable),
.dx-page :deep(.hljs-template-variable),
.dx-page :deep(.hljs-number),
.dx-page :deep(.hljs-selector-class) {
    color: #f59e0b;
}

.dx-page :deep(.hljs-comment),
.dx-page :deep(.hljs-quote),
.dx-page :deep(.hljs-meta) {
    color: var(--text-muted);
}

@keyframes sweep {
    to {
        transform: translateX(100%);
    }
}
</style>
