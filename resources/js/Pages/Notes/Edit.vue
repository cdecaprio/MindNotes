<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    note: Object,
    folders: Array,
});

const form = useForm({
    title: props.note.title,
    content: props.note.content,
    folder_id: props.note.folder_id || '',
    color: props.note.color || 'blue',
    is_favorite: Boolean(props.note.is_favorite),
    latitude: props.note.latitude,
    longitude: props.note.longitude,
});

const submit = () => form.put(route('notes.update', props.note.id));
</script>

<template>
    <Head title="Editar nota - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">Editar nota</h2>
        </template>

        <div class="rounded-lg bg-white p-6 shadow-sm dark:bg-gray-800">
            <form @submit.prevent="submit" class="space-y-5">
                <div>
                    <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Título *</label>
                    <input
                        id="title"
                        v-model="form.title"
                        type="text"
                        maxlength="255"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    />
                    <p v-if="form.errors.title" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contenido *</label>
                    <textarea
                        id="content"
                        v-model="form.content"
                        rows="8"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                    ></textarea>
                    <p v-if="form.errors.content" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.content }}</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="folder_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Carpeta</label>
                        <select
                            id="folder_id"
                            v-model="form.folder_id"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                        >
                            <option value="">Sin carpeta</option>
                            <option v-for="folder in props.folders" :key="folder.id" :value="folder.id">{{ folder.name }}</option>
                        </select>
                        <p v-if="form.errors.folder_id" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.folder_id }}</p>
                    </div>

                    <div>
                        <label for="color" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Color</label>
                        <select
                            id="color"
                            v-model="form.color"
                            class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                        >
                            <option value="blue">Azul</option>
                            <option value="green">Verde</option>
                            <option value="purple">Morado</option>
                            <option value="orange">Naranja</option>
                        </select>
                        <p v-if="form.errors.color" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.color }}</p>
                    </div>
                </div>

                <div class="flex items-center">
                    <input id="is_favorite" v-model="form.is_favorite" type="checkbox" class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500" />
                    <label for="is_favorite" class="ml-2 text-sm text-gray-700 dark:text-gray-300">Marcar como favorita</label>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    <div>
                        <label for="latitude" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Latitud</label>
                        <input id="latitude" v-model="form.latitude" type="number" step="any" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm" />
                        <p v-if="form.errors.latitude" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.latitude }}</p>
                    </div>
                    <div>
                        <label for="longitude" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Longitud</label>
                        <input id="longitude" v-model="form.longitude" type="number" step="any" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm" />
                        <p v-if="form.errors.longitude" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.longitude }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 disabled:opacity-50"
                    >
                        Guardar cambios
                    </button>
                    <Link :href="route('notes.show', props.note.id)" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
