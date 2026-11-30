<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    notes: Array,
    pagination: { type: Object, required: true },
    perPage: { type: Number, default: 10 },
    filters: { type: Object, default: () => ({}) },
    search: String,
    folders: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    folderId: { type: [Number, String], default: null },
    tagId: { type: [Number, String], default: null },
    favorite: { type: Boolean, default: false },
});

const query = ref(props.search || '');
const selectedFolder = ref(props.folderId ?? '');
const selectedTag = ref(props.tagId ?? '');
const favoritesOnly = ref(props.favorite);

const searchNotes = () => {
    router.get(
        route('notes.index'),
        {
            search: query.value,
            folder_id: selectedFolder.value,
            tag_id: selectedTag.value,
            favorite: favoritesOnly.value ? 1 : '',
        },
        { preserveState: true, replace: true },
    );
};

const toggleFavorite = (note) => {
    router.post(route('notes.favorite', note.id), {}, { preserveScroll: true, preserveState: true });
};

const deleteNote = (id) => {
    if (confirm('¿Mover esta nota a la papelera? Podrás restaurarla después.')) {
        router.delete(route('notes.destroy', id), { preserveScroll: true });
    }
};

const colorClasses = {
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    purple: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    orange: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
};

const badgeClass = (color) => colorClasses[color] || colorClasses.blue;

const hasFilters = () => Boolean(props.search || props.folderId || props.tagId || props.favorite);
</script>

<template>
    <Head title="Notas - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">
                        {{ props.favorite ? 'Notas favoritas' : 'Mis notas' }}
                    </h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ props.pagination.total }}
                        {{ props.pagination.total === 1 ? 'nota encontrada' : 'notas encontradas' }}
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('notes.trash')"
                        class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white"
                    >
                        Papelera
                    </Link>
                    <Link
                        :href="route('notes.create')"
                        class="rounded-lg bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm transition-colors hover:bg-blue-700"
                    >
                        Nueva nota
                    </Link>
                </div>
            </div>
        </template>

        <div
            v-if="$page.props.flash?.success"
            class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-700 dark:bg-green-900/40 dark:text-green-200"
            role="status"
        >
            {{ $page.props.flash.success }}
        </div>

        <form @submit.prevent="searchNotes" class="mb-6 flex flex-wrap gap-2">
            <input
                v-model="query"
                type="search"
                placeholder="Buscar por título, contenido o carpeta..."
                class="block min-w-0 flex-1 rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
            />
            <select
                v-model="selectedFolder"
                aria-label="Filtrar por carpeta"
                class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                @change="searchNotes"
            >
                <option value="">Todas las carpetas</option>
                <option v-for="folder in props.folders" :key="folder.id" :value="folder.id">{{ folder.name }}</option>
            </select>
            <select
                v-model="selectedTag"
                aria-label="Filtrar por etiqueta"
                class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                @change="searchNotes"
            >
                <option value="">Todas las etiquetas</option>
                <option v-for="tag in props.tags" :key="tag.id" :value="tag.id">{{ tag.name }}</option>
            </select>
            <label
                class="flex items-center gap-2 rounded-md border border-gray-300 px-3 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-300"
            >
                <input
                    v-model="favoritesOnly"
                    type="checkbox"
                    class="h-4 w-4 rounded border-gray-300 text-amber-500 focus:ring-amber-500"
                    @change="searchNotes"
                />
                Favoritas
            </label>
            <button
                type="submit"
                class="shrink-0 rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:bg-gray-600 dark:hover:bg-gray-500"
            >
                Buscar
            </button>
        </form>

        <div v-if="props.notes.length === 0" class="rounded-lg bg-white p-8 text-center shadow-sm dark:bg-gray-800">
            <h3 class="text-sm font-medium text-gray-900 dark:text-white">No hay notas</h3>
            <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                {{ hasFilters() ? 'Prueba con otros filtros.' : 'Comienza creando tu primera nota.' }}
            </p>
            <Link
                :href="route('notes.create')"
                class="mt-6 inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
            >
                Nueva nota
            </Link>
        </div>

        <ul v-else class="divide-y divide-gray-200 overflow-hidden rounded-lg bg-white shadow-sm dark:divide-gray-700 dark:bg-gray-800">
            <li v-for="note in props.notes" :key="note.id" class="p-5 hover:bg-gray-50 dark:hover:bg-gray-700/50">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <Link
                                :href="route('notes.show', note.id)"
                                class="text-base font-semibold text-gray-900 hover:text-blue-600 dark:text-white dark:hover:text-blue-400"
                            >
                                {{ note.title }}
                            </Link>
                            <span
                                v-if="note.folder"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="badgeClass(note.color)"
                            >
                                {{ note.folder }}
                            </span>
                            <span
                                v-for="tag in note.tags || []"
                                :key="tag.id"
                                class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                                :class="badgeClass(tag.color)"
                            >
                                #{{ tag.name }}
                            </span>
                            <span v-if="note.is_favorite" class="text-xs text-amber-500" title="Favorita">★</span>
                        </div>
                        <p class="mt-1 line-clamp-2 text-sm text-gray-500 dark:text-gray-400">{{ note.content }}</p>
                        <p class="mt-2 text-xs text-gray-400 dark:text-gray-500">
                            {{ new Date(note.created_at).toLocaleDateString('es-ES', { dateStyle: 'medium' }) }}
                        </p>
                    </div>
                    <div class="flex shrink-0 items-center gap-2 text-sm">
                        <button
                            type="button"
                            :title="note.is_favorite ? 'Quitar de favoritos' : 'Marcar como favorita'"
                            class="rounded px-2 py-1 text-lg leading-none hover:bg-amber-50 dark:hover:bg-amber-900/30"
                            :class="note.is_favorite ? 'text-amber-500' : 'text-gray-400 hover:text-amber-500'"
                            @click="toggleFavorite(note)"
                        >
                            {{ note.is_favorite ? '★' : '☆' }}
                        </button>
                        <Link :href="route('notes.show', note.id)" class="rounded px-2 py-1 text-blue-600 hover:bg-blue-50 dark:text-blue-400 dark:hover:bg-blue-900/30">Ver</Link>
                        <Link :href="route('notes.edit', note.id)" class="rounded px-2 py-1 text-gray-600 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700">Editar</Link>
                        <button type="button" class="rounded px-2 py-1 text-red-600 hover:bg-red-50 dark:text-red-400 dark:hover:bg-red-900/30" @click="deleteNote(note.id)">Eliminar</button>
                    </div>
                </div>
            </li>
        </ul>

        <Pagination
            :pagination="props.pagination"
            route-name="notes.index"
            :filters="props.filters"
        />
    </AuthenticatedLayout>
</template>
