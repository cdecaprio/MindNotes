<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';
import { nextTick, onBeforeUnmount, onMounted, ref, shallowRef, watch } from 'vue';

const props = defineProps({
    notes: Array,
    folders: { type: Array, default: () => [] },
    tags: { type: Array, default: () => [] },
    folderId: { type: [Number, String], default: null },
    tagId: { type: [Number, String], default: null },
    favorite: { type: Boolean, default: false },
});

const mapEl = ref(null);
const map = shallowRef(null);
const markersLayer = shallowRef(null);
const markers = {};

const selectedFolder = ref(props.folderId ?? '');
const selectedTag = ref(props.tagId ?? '');
const favoritesOnly = ref(props.favorite);

const colorHex = {
    blue: '#2563eb',
    green: '#16a34a',
    purple: '#9333ea',
    orange: '#ea580c',
};

const applyFilters = () => {
    router.get(
        route('notes.map'),
        {
            folder_id: selectedFolder.value,
            tag_id: selectedTag.value,
            favorite: favoritesOnly.value ? 1 : '',
        },
        { preserveState: true, replace: true },
    );
};

const popupContent = (note) => {
    const container = document.createElement('div');
    container.className = 'space-y-1';

    const title = document.createElement('strong');
    title.textContent = note.title;

    const meta = document.createElement('p');
    meta.className = 'text-xs text-gray-500';
    const folder = note.folder ? `Carpeta: ${note.folder}` : 'Sin carpeta';
    const tagNames = (note.tags || []).map((tag) => `#${tag.name}`);
    meta.textContent = [folder, ...tagNames].join(' · ');

    const link = document.createElement('a');
    link.href = route('notes.show', note.id);
    link.textContent = 'Ver nota →';

    container.append(title, meta, link);

    return container;
};

const renderMarkers = () => {
    if (!map.value || !markersLayer.value) {
        return;
    }

    markersLayer.value.clearLayers();
    Object.keys(markers).forEach((key) => delete markers[key]);

    props.notes.forEach((note) => {
        const marker = L.circleMarker([Number(note.latitude), Number(note.longitude)], {
            radius: 9,
            color: '#ffffff',
            weight: 2,
            fillColor: colorHex[note.color] || colorHex.blue,
            fillOpacity: 0.95,
        });

        marker.bindPopup(popupContent(note));
        markersLayer.value.addLayer(marker);
        markers[note.id] = marker;
    });

    if (props.notes.length === 1) {
        const only = props.notes[0];
        map.value.setView([Number(only.latitude), Number(only.longitude)], 15);
    } else if (props.notes.length > 1) {
        const bounds = L.latLngBounds(
            props.notes.map((note) => [Number(note.latitude), Number(note.longitude)]),
        );
        map.value.fitBounds(bounds, { padding: [40, 40], maxZoom: 15 });
    } else {
        map.value.setView([40.4168, -3.7038], 3);
    }
};

const focusNote = (note) => {
    const marker = markers[note.id];

    if (!marker || !map.value) {
        return;
    }

    map.value.setView(marker.getLatLng(), 15);
    marker.openPopup();
};

onMounted(() => {
    map.value = L.map(mapEl.value, {
        center: [40.4168, -3.7038],
        zoom: 3,
        scrollWheelZoom: false,
    });

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        maxZoom: 19,
    }).addTo(map.value);

    markersLayer.value = L.layerGroup().addTo(map.value);
    renderMarkers();
    nextTick(() => map.value?.invalidateSize());
});

watch(() => props.notes, renderMarkers, { deep: true });

onBeforeUnmount(() => {
    map.value?.remove();
    map.value = null;
});
</script>

<template>
    <Head title="Mapa - MindNotes" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h2 class="text-2xl font-bold leading-tight text-gray-900 dark:text-white">Mapa de notas</h2>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        {{ props.notes.length }} {{ props.notes.length === 1 ? 'nota ubicada' : 'notas ubicadas' }}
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

        <form @submit.prevent="applyFilters" class="mb-6 flex flex-wrap gap-2">
            <select
                v-model="selectedFolder"
                aria-label="Filtrar por carpeta"
                class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                @change="applyFilters"
            >
                <option value="">Todas las carpetas</option>
                <option v-for="folder in props.folders" :key="folder.id" :value="folder.id">{{ folder.name }}</option>
            </select>
            <select
                v-model="selectedTag"
                aria-label="Filtrar por etiqueta"
                class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                @change="applyFilters"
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
                    @change="applyFilters"
                />
                Solo favoritas
            </label>
            <button
                type="submit"
                class="rounded-md bg-gray-800 px-4 py-2 text-sm font-medium text-white hover:bg-gray-700 dark:bg-gray-600 dark:hover:bg-gray-500"
            >
                Aplicar
            </button>
        </form>

        <div class="grid gap-6 lg:grid-cols-[300px_1fr]">
            <aside class="max-h-[620px] overflow-y-auto rounded-lg bg-white p-4 shadow-sm dark:bg-gray-800">
                <h3 class="mb-3 text-sm font-semibold text-gray-900 dark:text-white">Notas en el mapa</h3>
                <p v-if="props.notes.length === 0" class="text-sm text-gray-500 dark:text-gray-400">
                    No hay notas con estos filtros. Prueba con otros filtros o crea una nota con ubicación.
                </p>
                <ul v-else class="space-y-1">
                    <li v-for="note in props.notes" :key="note.id">
                        <button
                            type="button"
                            class="w-full rounded-md px-3 py-2 text-left transition-colors hover:bg-gray-50 dark:hover:bg-gray-700"
                            @click="focusNote(note)"
                        >
                            <span class="flex items-center gap-2">
                                <span
                                    class="h-2.5 w-2.5 shrink-0 rounded-full"
                                    :style="{ backgroundColor: colorHex[note.color] || colorHex.blue }"
                                ></span>
                                <span class="truncate text-sm font-medium text-gray-900 dark:text-white">{{ note.title }}</span>
                            </span>
                            <span class="mt-0.5 block truncate pl-4 text-xs text-gray-500 dark:text-gray-400">
                                {{ note.folder || 'Sin carpeta' }}
                                <template v-for="tag in note.tags || []" :key="tag.id"> · #{{ tag.name }}</template>
                            </span>
                        </button>
                    </li>
                </ul>
            </aside>

            <div class="relative">
                <div
                    v-if="props.notes.length === 0"
                    class="absolute inset-0 z-[500] flex items-center justify-center rounded-lg bg-white/80 p-6 text-center dark:bg-gray-900/80"
                >
                    <p class="text-sm font-medium text-gray-600 dark:text-gray-300">
                        No hay notas para mostrar en el mapa.
                    </p>
                </div>
                <div ref="mapEl" class="h-[620px] w-full rounded-lg border border-gray-200 shadow-sm dark:border-gray-700"></div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
