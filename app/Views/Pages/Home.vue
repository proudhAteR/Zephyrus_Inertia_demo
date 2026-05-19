<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
    title: {
        type: String,
        default: 'Zephyrus Inertia',
    },
    message: {
        type: String,
        default: 'Vue is mounted through Inertia.',
    },
    phpVersion: {
        type: String,
        default: 'unknown',
    },
    features: {
        type: Array,
        default: () => [],
    },
});
</script>

<template>

    <Head :title="title" />

    <main class="min-h-screen">
        <section class="border-b border-gray-200 bg-white">
            <div class="mx-auto max-w-4xl px-6 py-8 text-center">
                <img :src="'/assets/images/logo-black.png'" alt="Zephyrus" class="mx-auto mb-4 h-16">
                <p class="text-sm uppercase tracking-wide text-gray-500">{{ title }}</p>
            </div>
        </section>

        <section class="mx-auto max-w-4xl px-6 py-10">
            <p class="text-lg text-gray-500 mb-10 text-center">
                {{ message }}
            </p>

            <div class="mb-10 grid gap-6 md:grid-cols-2">
                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Runtime</h2>

                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">PHP</span>
                            <span class="font-mono text-sm text-gray-900">{{ phpVersion }}</span>
                        </div>

                        <div class="flex items-center justify-between">
                            <span class="text-gray-600">Frontend</span>
                            <span class="font-mono text-sm text-gray-900">Vue + Inertia</span>
                        </div>
                    </div>
                </div>

                <div class="rounded-lg border border-gray-200 bg-white p-6">
                    <h2 class="mb-4 text-lg font-semibold text-gray-900">Protocol Check</h2>

                    <div class="space-y-3">
                        <div v-for="feature in features" :key="feature" class="flex items-center justify-between">
                            <span class="text-gray-600">{{ feature }}</span>
                            <span class="font-medium text-green-600">OK</span>
                        </div>
                    </div>
                </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-6">
                <h2 class="mb-4 text-lg font-semibold text-gray-900">What this proves</h2>
                <p class="leading-7 text-gray-600">
                    This page is a Vue single-file component stored in
                    <code class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-sm text-gray-800">
                        app/Views/Pages/Home.vue
                    </code>.
                    It was selected by
                    <code
                        class="rounded bg-gray-100 px-1.5 py-0.5 font-mono text-sm text-gray-800">Inertia::render('Home')</code>
                    and hydrated with props from PHP.
                </p>
            </div>
        </section>
    </main>
</template>
