<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    notes: Array,
    pagination: { type: Object, required: true },
    perPage: { type: Number, default: 10 },
    filters: { type: Object, default: () => ({}) },
});

const restoreNote = (id) => {
    router.post(route('notes.restore', id), {}, { preserveScroll: true });
};

const forceDeleteNote = (id) => {
    if (confirm('¿Eliminar definitivamente esta nota? Esta acción no se puede deshacer.')) {
        router.delete(route('notes.force-delete', id), { preserveScroll: true });
    }
};

const formatDate = (date) => new Date(date).toLocaleString('es-ES', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head title="Papelera - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">Papelera</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ props.pagination.total }}
                        {{ props.pagination.total === 1 ? 'nota eliminada' : 'notas eliminadas' }}
                    </p>
                </div>
                <Link
                    :href="route('notes.index')"
                    class="text-sm font-medium text-blue-600 hover:text-blue-500 dark:text-blue-400"
                >
                    ← Volver a mis notas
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

        <div v-if="props.notes.length === 0" class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
            <h3 class="text-sm font-medium text-gray-900 dark:text-white">La papelera está vacía</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                Las notas que elimines aparecerán aquí y podrás restaurarlas.
            </p>
        </div>

        <ul v-else class="divide-y divide-gray-200 overflow-hidden rounded-lg bg-white shadow-sm dark:divide-gray-700 dark:bg-gray-800">
            <li v-for="note in props.notes" :key="note.id" class="p-5">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-semibold text-gray-900 dark:text-white">{{ note.title }}</h3>
                        <p class="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400">{{ note.content }}</p>
                        <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">
                            Eliminada el {{ formatDate(note.deleted_at) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 text-sm">
                        <button
                            type="button"
                            class="rounded-md bg-blue-600 px-3 py-1.5 font-medium text-white hover:bg-blue-700"
                            @click="restoreNote(note.id)"
                        >
                            Restaurar
                        </button>
                        <button
                            type="button"
                            class="rounded-md border border-red-300 px-3 py-1.5 font-medium text-red-700 hover:bg-red-50 dark:border-red-700 dark:text-red-400 dark:hover:bg-red-900/30"
                            @click="forceDeleteNote(note.id)"
                        >
                            Eliminar definitivamente
                        </button>
                    </div>
                </div>
            </li>
        </ul>

        <Pagination
            :pagination="props.pagination"
            route-name="notes.trash"
            :filters="props.filters"
        />
    </AuthenticatedLayout>
</template>
