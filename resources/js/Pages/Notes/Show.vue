<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    note: Object,
});

const deleteNote = () => {
    if (confirm('¿Mover esta nota a la papelera? Podrás restaurarla después.')) {
        router.delete(route('notes.destroy', props.note.id));
    }
};

const toggleFavorite = () => {
    router.post(route('notes.favorite', props.note.id), {}, { preserveScroll: true });
};

const colorClasses = {
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    purple: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    orange: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
};

const badgeClass = (color) => colorClasses[color] || colorClasses.blue;

const formatDate = (date) => new Date(date).toLocaleString('es-ES', { dateStyle: 'medium', timeStyle: 'short' });
</script>

<template>
    <Head :title="`${props.note.title} - MindNotes`" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">{{ props.note.title }}</h2>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">Creada el {{ formatDate(props.note.created_at) }}</p>
                </div>
                <div class="flex items-center gap-2">
                    <button
                        type="button"
                        :title="props.note.is_favorite ? 'Quitar de favoritos' : 'Marcar como favorita'"
                        class="rounded-md border border-amber-300 px-3 py-2 text-lg leading-none text-amber-500 hover:bg-amber-50 dark:border-amber-700 dark:hover:bg-amber-900/30"
                        @click="toggleFavorite"
                    >
                        {{ props.note.is_favorite ? '★' : '☆' }}
                    </button>
                    <Link
                        :href="route('notes.edit', props.note.id)"
                        class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white hover:bg-blue-700"
                    >
                        Editar
                    </Link>
                    <button
                        type="button"
                        @click="deleteNote"
                        class="rounded-md border border-red-300 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50 dark:border-red-700 dark:text-red-400 dark:hover:bg-red-900/30"
                    >
                        Eliminar
                    </button>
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

        <article class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <div class="mb-4 flex flex-wrap items-center gap-3 text-sm">
                <span
                    v-if="props.note.folder"
                    class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 font-medium text-blue-800 dark:bg-blue-900 dark:text-blue-200"
                >
                    {{ props.note.folder }}
                </span>
                <span
                    v-for="tag in props.note.tags || []"
                    :key="tag.id"
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 font-medium"
                    :class="badgeClass(tag.color)"
                >
                    #{{ tag.name }}
                </span>
                <span v-if="props.note.is_favorite" class="text-amber-500">★ Favorita</span>
                <span v-if="props.note.color" class="text-gray-500 dark:text-gray-400">Color: {{ props.note.color }}</span>
            </div>

            <p class="whitespace-pre-wrap text-sm leading-7 text-gray-700 dark:text-gray-200">{{ props.note.content }}</p>

            <dl class="mt-8 grid gap-4 border-t border-gray-200 pt-4 text-sm dark:border-gray-700 sm:grid-cols-2">
                <div>
                    <dt class="font-medium text-gray-500 dark:text-gray-400">Latitud</dt>
                    <dd class="text-gray-900 dark:text-white">{{ props.note.latitude }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500 dark:text-gray-400">Longitud</dt>
                    <dd class="text-gray-900 dark:text-white">{{ props.note.longitude }}</dd>
                </div>
                <div>
                    <dt class="font-medium text-gray-500 dark:text-gray-400">Última actualización</dt>
                    <dd class="text-gray-900 dark:text-white">{{ formatDate(props.note.updated_at) }}</dd>
                </div>
            </dl>
        </article>

        <Link
            :href="route('notes.index')"
            class="mt-6 inline-block text-sm font-medium text-blue-600 hover:text-blue-500 dark:text-blue-400"
        >
            ← Volver a mis notas
        </Link>
    </AuthenticatedLayout>
</template>
