<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    folders: Array,
    tags: { type: Array, default: () => [] },
});

const form = useForm({
    title: '',
    content: '',
    folder_id: '',
    tags: [],
    color: 'blue',
    is_favorite: false,
    latitude: 0,
    longitude: 0,
});

const locationStatus = ref('');

const colorClasses = {
    blue: 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200',
    green: 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200',
    purple: 'bg-purple-100 text-purple-800 dark:bg-purple-900 dark:text-purple-200',
    orange: 'bg-orange-100 text-orange-800 dark:bg-orange-900 dark:text-orange-200',
};

const badgeClass = (color) => colorClasses[color] || colorClasses.blue;

const useMyLocation = () => {
    if (!navigator.geolocation) {
        locationStatus.value = 'Tu navegador no admite geolocalización.';
        return;
    }

    locationStatus.value = 'Obteniendo ubicación...';
    navigator.geolocation.getCurrentPosition(
        (position) => {
            form.latitude = position.coords.latitude;
            form.longitude = position.coords.longitude;
            locationStatus.value = 'Ubicación obtenida correctamente.';
        },
        () => {
            locationStatus.value = 'No se pudo obtener la ubicación. Puedes introducir las coordenadas a mano.';
        },
    );
};

const submit = () => form.post(route('notes.store'));
</script>

<template>
    <Head title="Nueva nota - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">Nueva nota</h2>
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
                        placeholder="Título de la nota"
                    />
                    <p v-if="form.errors.title" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.title }}</p>
                </div>

                <div>
                    <label for="content" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Contenido *</label>
                    <textarea
                        id="content"
                        v-model="form.content"
                        rows="6"
                        required
                        class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                        placeholder="Escribe el contenido de tu nota..."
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

                <fieldset class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                    <legend class="px-1 text-sm font-medium text-gray-700 dark:text-gray-300">Etiquetas</legend>
                    <div v-if="props.tags.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                        Todavía no tienes etiquetas. Puedes crearlas desde el menú «Etiquetas».
                    </div>
                    <div v-else class="flex flex-wrap gap-3">
                        <label
                            v-for="tag in props.tags"
                            :key="tag.id"
                            class="flex items-center gap-2 rounded-full border border-gray-200 px-3 py-1 text-sm text-gray-700 dark:border-gray-600 dark:text-gray-300"
                        >
                            <input
                                v-model="form.tags"
                                type="checkbox"
                                :value="tag.id"
                                class="h-4 w-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
                            />
                            <span :class="badgeClass(tag.color)">{{ tag.name }}</span>
                        </label>
                    </div>
                    <p v-if="form.errors.tags || form.errors['tags.0']" class="mt-2 text-sm text-red-600 dark:text-red-400">
                        {{ form.errors.tags || form.errors['tags.0'] }}
                    </p>
                </fieldset>

                <fieldset class="rounded-md border border-gray-200 p-4 dark:border-gray-600">
                    <legend class="px-1 text-sm font-medium text-gray-700 dark:text-gray-300">Ubicación</legend>
                    <button
                        type="button"
                        @click="useMyLocation"
                        class="rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 dark:border-gray-500 dark:bg-gray-700 dark:text-gray-200 dark:hover:bg-gray-600"
                    >
                        Usar mi ubicación actual
                    </button>
                    <p v-if="locationStatus" class="mt-2 text-sm text-gray-500 dark:text-gray-400" role="status">{{ locationStatus }}</p>
                    <div class="mt-3 grid gap-4 sm:grid-cols-2">
                        <div>
                            <label for="latitude" class="block text-xs text-gray-500 dark:text-gray-400">Latitud</label>
                            <input id="latitude" v-model="form.latitude" type="number" step="any" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm" />
                            <p v-if="form.errors.latitude" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.latitude }}</p>
                        </div>
                        <div>
                            <label for="longitude" class="block text-xs text-gray-500 dark:text-gray-400">Longitud</label>
                            <input id="longitude" v-model="form.longitude" type="number" step="any" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm" />
                            <p v-if="form.errors.longitude" class="mt-1 text-sm text-red-600 dark:text-red-400">{{ form.errors.longitude }}</p>
                        </div>
                    </div>
                </fieldset>

                <div class="flex items-center gap-3">
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="rounded-md bg-blue-600 px-4 py-2 text-sm font-medium text-white shadow-sm hover:bg-blue-700 disabled:opacity-50"
                    >
                        Guardar nota
                    </button>
                    <Link :href="route('notes.index')" class="text-sm font-medium text-gray-600 hover:text-gray-900 dark:text-gray-300 dark:hover:text-white">
                        Cancelar
                    </Link>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
