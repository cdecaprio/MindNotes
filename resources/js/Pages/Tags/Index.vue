<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    tags: Array,
    pagination: { type: Object, required: true },
    perPage: { type: Number, default: 10 },
    filters: { type: Object, default: () => ({}) },
});

const colorClasses = {
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    purple: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    orange: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
};

const badgeClass = (color) => colorClasses[color] || colorClasses.blue;

const deleteTag = (tag) => {
    if (confirm(`¿Eliminar la etiqueta "${tag.name}"? Las notas conservarán el resto de etiquetas.`)) {
        router.delete(route('tags.destroy', tag.id), { preserveScroll: true });
    }
};
</script>

<template>
    <Head title="Etiquetas - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">Mis etiquetas</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ props.pagination.total }}
                        {{ props.pagination.total === 1 ? 'etiqueta' : 'etiquetas' }}
                    </p>
                </div>
                <Link
                    :href="route('tags.create')"
                    class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-blue-700"
                >
                    Nueva etiqueta
                </Link>
            </div>
        </template>

        <div
            v-if="$page.props.flash?.success"
            class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-700 dark:bg-green-900/40 dark:text-green-200"
            role="status"
        >
            {{ $page.props.flash.success }}
        </div>

        <div v-if="props.tags.length === 0" class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
            <h3 class="text-sm font-medium text-gray-900 dark:text-white">Todavía no tienes etiquetas</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Las etiquetas te permiten clasificar las notas por temas, lugares o estados.
            </p>
            <Link
                :href="route('tags.create')"
                class="mt-6 inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
            >
                Nueva etiqueta
            </Link>
        </div>

        <ul v-else class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <li
                v-for="tag in props.tags"
                :key="tag.id"
                class="rounded-lg bg-white p-5 shadow-sm dark:bg-gray-800"
            >
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span
                            class="flex h-10 w-10 items-center justify-center rounded-lg"
                            :class="badgeClass(tag.color)"
                        >
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9.568 3H5.25A2.25 2.25 0 003 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.832.699 2.531 0l4.318-4.318c.699-.699.699-1.832 0-2.531L11.16 3.66A2.25 2.25 0 009.568 3z" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="font-semibold text-gray-900 dark:text-white">{{ tag.name }}</h3>
                            <p class="text-xs text-gray-500 dark:text-gray-400">
                                {{ tag.notes_count }} {{ tag.notes_count === 1 ? 'nota' : 'notas' }}
                            </p>
                        </div>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-xs font-medium" :class="badgeClass(tag.color)">
                        {{ tag.color }}
                    </span>
                </div>

                <div class="mt-5 flex items-center gap-3 border-t border-gray-100 pt-4 text-sm dark:border-gray-700">
                    <Link
                        :href="route('notes.index', { tag_id: tag.id })"
                        class="font-medium text-blue-600 hover:text-blue-500 dark:text-blue-400"
                    >
                        Ver notas →
                    </Link>
                    <Link
                        :href="route('tags.edit', tag.id)"
                        class="text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white"
                    >
                        Editar
                    </Link>
                    <button
                        type="button"
                        @click="deleteTag(tag)"
                        class="ml-auto text-red-600 hover:text-red-500 dark:text-red-400"
                    >
                        Eliminar
                    </button>
                </div>
            </li>
        </ul>

        <Pagination
            :pagination="props.pagination"
            route-name="tags.index"
            :filters="props.filters"
        />
    </AuthenticatedLayout>
</template>
