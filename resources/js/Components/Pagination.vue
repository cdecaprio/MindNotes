<script setup>
import { Link, router } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    pagination: { type: Object, required: true },
    routeName: { type: String, required: true },
    filters: { type: Object, default: () => ({}) },
});

const perPageOptions = [5, 10, 25, 50];

const hrefFor = (page) => route(props.routeName, { ...props.filters, page });

const pages = computed(() => {
    const { currentPage, lastPage } = props.pagination;

    if (lastPage <= 7) {
        return Array.from({ length: lastPage }, (_, index) => index + 1);
    }

    const visible = new Set([1, lastPage, currentPage - 1, currentPage, currentPage + 1]);

    if (currentPage <= 3) {
        [2, 3, 4].forEach((page) => visible.add(page));
    }

    if (currentPage >= lastPage - 2) {
        [lastPage - 3, lastPage - 2, lastPage - 1].forEach((page) => visible.add(page));
    }

    const sorted = [...visible]
        .filter((page) => page >= 1 && page <= lastPage)
        .sort((a, b) => a - b);

    return sorted.flatMap((page, index) =>
        index > 0 && page - sorted[index - 1] > 1 ? ['…', page] : [page],
    );
});

const changePerPage = (event) => {
    router.get(
        route(props.routeName, { ...props.filters, per_page: Number(event.target.value) }),
        {},
        { preserveState: true, replace: true },
    );
};

const pageClass = (page) =>
    page === props.pagination.currentPage
        ? 'z-10 bg-blue-600 text-white'
        : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700';
</script>

<template>
    <div class="mt-6 flex flex-wrap items-center justify-between gap-4">
        <p class="text-sm text-gray-500 dark:text-gray-400">
            Mostrando {{ props.pagination.from ?? 0 }} a {{ props.pagination.to ?? 0 }} de
            {{ props.pagination.total }}
        </p>
        <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
            Por página
            <select
                :value="props.pagination.perPage"
                class="rounded-md border-gray-300 shadow-sm focus:border-blue-500 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:text-white sm:text-sm"
                @change="changePerPage"
            >
                <option v-for="option in perPageOptions" :key="option" :value="option">{{ option }}</option>
            </select>
        </label>
    </div>

    <nav
        v-if="props.pagination.lastPage > 1"
        class="mt-3 flex flex-wrap items-center gap-1"
        aria-label="Paginación"
    >
        <Link
            v-if="props.pagination.currentPage > 1"
            :href="hrefFor(props.pagination.currentPage - 1)"
            class="rounded-md px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
        >
            ← Anterior
        </Link>
        <span v-else class="rounded-md px-3 py-1.5 text-sm text-gray-400 dark:text-gray-600">← Anterior</span>

        <template v-for="(page, index) in pages" :key="`${page}-${index}`">
            <span v-if="page === '…'" class="px-2 text-sm text-gray-400">…</span>
            <Link
                v-else
                :href="hrefFor(page)"
                class="rounded-md px-3 py-1.5 text-sm font-medium"
                :class="pageClass(page)"
            >
                {{ page }}
            </Link>
        </template>

        <Link
            v-if="props.pagination.currentPage < props.pagination.lastPage"
            :href="hrefFor(props.pagination.currentPage + 1)"
            class="rounded-md px-3 py-1.5 text-sm text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-700"
        >
            Siguiente →
        </Link>
        <span v-else class="rounded-md px-3 py-1.5 text-sm text-gray-400 dark:text-gray-600">Siguiente →</span>
    </nav>
</template>
