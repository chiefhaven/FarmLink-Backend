<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatPrice, getCategoryColor } from '@/lib/functions';
import { dashboard } from '@/routes';
import { Crop, Price, type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

//props
const page = usePage();
const crops = ref<Crop[]>(page.props.crops as Crop[]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Crops Management',
        href: '#',
    },
];

const searchQuery = ref('');
const selectedCategory = ref('all');
const selectedCrop = ref<Crop | null>(null);
const showDetailsModal = ref(false);
const showPriceModal = ref(false);
//open showAddCropModal
const showAddCropModal = ref(false);

//ASIGNABLE TO FUNCTIONS
const fetched_categories = ref(
    page.props.categories as Array<{ id: number; name: string }>,
);
//get categories from the props and add an all option through the spread
const categories = ['all', ...fetched_categories.value.map((cat) => cat.name)];

const filteredCrops = computed(() => {
    let filtered = [...crops.value];
    if (searchQuery.value) {
        filtered = filtered.filter(
            (crop) =>
                crop.name
                    ?.toLowerCase()
                    .includes(searchQuery.value?.toLowerCase()) ||
                crop.description
                    ?.toLowerCase()
                    .includes(searchQuery.value?.toLowerCase()),
        );
    }

    if (selectedCategory.value !== 'all') {
        filtered = filtered.filter(
            (crop: Crop) => crop.categories.name === selectedCategory.value,
        );
    }

    return filtered;
});
//END OF ASSIGNABLE TO FUNCTIONS

//add new crop
const creatingProduce = ref<{
    name: string;
    unit: string;
    category_id: number | null;
    created_at: string;
    updated_at: string;
}>({
    name: '',
    unit: '',
    category_id: null,
    created_at: new Date().toISOString(),
    updated_at: new Date().toISOString(),
});
const addNewCrop = () => {
    showAddCropModal.value = true;
};
const handleAddProduce = async () => {
    if (confirm(`Add this crop? ${creatingProduce.value.name}`)) {
        //code to add crop
        try {
            console.log(creatingProduce.value);
            await axios.post('/crops', creatingProduce.value);

            //refresh crops list
            // const response = await axios.get('/crops');
            crops.value = [
                ...crops.value,
                creatingProduce.value as unknown as Crop,
            ];
            //reset form
            creatingProduce.value = {
                name: '',
                unit: '',
                category_id: null,
                created_at: '',
                updated_at: '',
            };
        } catch (error) {}
        showAddCropModal.value = false;
    }
};

//getting the latest price
const getLatestPrice = (prices: Price[]) => {
    if (!prices.length) return null;
    return prices.reduce((latest, price) =>
        new Date(price.date) > new Date(latest.date) ? price : latest,
    );
};

//open cropModal with Details
const openCropDetails = (crop: Crop) => {
    selectedCrop.value = crop;
    showDetailsModal.value = true;
};

//openPriceModal
const openPriceModal = (crop: Crop) => {
    selectedCrop.value = crop;
    showPriceModal.value = true;
};
</script>

<template>
    <Head title="Crops Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Main Content Container -->
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 p-6 shadow-sm dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1 class="text-2xl font-bold text-white/80">
                        Crops Management
                    </h1>
                    <p class="text-gray-400">
                        Monitor and manage agricultural crops and market prices
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg p-4 dark:bg-blue-900/20">
                        <div class="text-sm font-medium text-blue-600">
                            Total Crops
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{ crops.length }}
                        </div>
                    </div>
                    <div class="rounded-lg bg-green-900/20 p-4">
                        <div class="text-sm font-medium text-green-600">
                            Total Price Records
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{
                                crops.reduce(
                                    (acc, crop) =>
                                        acc + (crop.prices?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div class="rounded-lg bg-purple-900/20 p-4">
                        <div class="text-sm font-medium text-purple-600">
                            Active Markets
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{
                                new Set(
                                    crops.flatMap(
                                        (crop) =>
                                            crop.prices?.map((p) => p.market) ||
                                            [],
                                    ),
                                ).size
                            }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div
                class="rounded-xl border border-sidebar-border/7 p-6 shadow-sm dark:bg-gray-800"
            >
                <div class="flex flex-col items-end gap-4 md:flex-row">
                    <div class="flex-1">
                        <label
                            class="mb-2 block text-sm font-medium text-gray-300"
                        >
                            Search Crops
                        </label>
                        <div class="relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Type crop name or description..."
                                class="w-full rounded-lg border border-gray-300 px-4 py-2.5 pl-10 focus:border-blue-500 focus:ring-2 focus:ring-blue-500"
                            />
                            <svg
                                class="absolute top-3 left-3 h-5 w-5 text-gray-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                />
                            </svg>
                        </div>
                    </div>

                    <div class="w-full md:w-auto">
                        <label
                            class="mb-2 block text-sm font-medium text-gray-300"
                        >
                            Category
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="category in categories"
                                :key="category"
                                @click="selectedCategory = category"
                                :class="[
                                    'rounded-lg px-4 py-2 text-sm font-medium transition',
                                    selectedCategory === category
                                        ? 'bg-blue-600 text-white shadow-sm'
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200',
                                ]"
                            >
                                {{
                                    category === 'all'
                                        ? 'All Categories'
                                        : category
                                }}
                            </button>
                        </div>
                    </div>
                </div>

                <div
                    class="mt-4 flex items-center justify-between border-t border-gray-300 pt-4"
                >
                    <div class="text-sm text-gray-300">
                        <span class="font-medium text-white">{{
                            filteredCrops.length
                        }}</span>
                        <span v-if="filteredCrops.length == 1">
                            crop found</span
                        >
                        <span v-else>crops found</span>
                    </div>
                    <button
                        @click="addNewCrop"
                        class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500"
                    >
                        <svg
                            class="h-5 w-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 4v16m8-8H4"
                            />
                        </svg>
                        Add New Crop
                    </button>
                </div>
            </div>

            <!-- Crops Table -->
            <div
                class="dark: flex-1 rounded-xl border border-sidebar-border/70 bg-gray-800"
            >
                <div class="p-6">
                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th
                                        class="px-4 py-3 text-left text-sm font-semibold text-gray-300"
                                    >
                                        Crop Name
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-sm font-semibold text-gray-300"
                                    >
                                        Category
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-sm font-semibold text-gray-300"
                                    >
                                        Unit
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-sm font-semibold text-gray-300"
                                    >
                                        Latest Price
                                    </th>
                                    <th
                                        class="px-4 py-3 text-left text-sm font-semibold text-gray-300"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(crop, index) in filteredCrops"
                                    :key="crop.id"
                                    class="border-b border-gray-100 hover:bg-blue-900/20"
                                >
                                    <td class="px-4 py-4">
                                        <div class="flex items-start">
                                            <div
                                                class="mr-3 flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600"
                                            >
                                                {{ index + 1 }}
                                            </div>
                                            <div>
                                                <div
                                                    class="font-semibold text-gray-400"
                                                >
                                                    {{ crop.name }}
                                                </div>
                                                <div
                                                    class="mt-1 max-w-xs truncate text-sm text-gray-400"
                                                >
                                                    {{
                                                        crop.description ||
                                                        'No description available'
                                                    }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <span
                                            class="inline-flex items-center rounded-full border px-3 py-1 text-sm font-medium"
                                            :class="
                                                getCategoryColor(
                                                    crop.categories.name,
                                                )
                                            "
                                        >
                                            {{
                                                crop.categories.name ||
                                                'Unkown Category'
                                            }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="text-gray-400">
                                            {{ crop.unit }}
                                        </div>
                                        <!-- <div class="text-xs text-gray-500">per unit</div> -->
                                    </td>
                                    <td class="px-4 py-4">
                                        <div v-if="crop.prices.length > 0">
                                            <div
                                                class="font-bold text-green-300"
                                            >
                                                {{
                                                    formatPrice(
                                                        getLatestPrice(
                                                            crop.prices,
                                                        )!.price,
                                                    )
                                                }}
                                            </div>
                                            <div
                                                class="mt-1 text-sm text-gray-400"
                                            >
                                                {{
                                                    getLatestPrice(crop.prices)!
                                                        .market
                                                }}
                                                <span class="mx-1 text-gray-400"
                                                    >•</span
                                                >
                                                {{
                                                    formatDate(
                                                        getLatestPrice(
                                                            crop.prices,
                                                        )!.updated_at,
                                                    )
                                                }}
                                            </div>
                                        </div>
                                        <div
                                            v-else
                                            class="text-gray-400 italic"
                                        >
                                            No price data
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div class="flex gap-2">
                                            <button
                                                @click="openCropDetails(crop)"
                                                class="rounded-md p-2 text-gray-400 hover:cursor-pointer hover:bg-blue-50 hover:text-blue-600"
                                                title="View crop details"
                                            >
                                                <svg
                                                    class="h-5 w-5"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                    />
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                    />
                                                </svg>
                                            </button>
                                            <button
                                                @click="openPriceModal(crop)"
                                                class="rounded-md p-2 text-gray-400 hover:cursor-pointer hover:bg-green-50 hover:text-green-600"
                                                title="View price history"
                                            >
                                                <svg
                                                    class="h-5 w-5"
                                                    fill="none"
                                                    stroke="currentColor"
                                                    viewBox="0 0 24 24"
                                                >
                                                    <path
                                                        stroke-linecap="round"
                                                        stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                                    />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>

                                <!-- Empty State -->
                                <tr v-if="filteredCrops.length === 0">
                                    <td
                                        colspan="5"
                                        class="px-4 py-12 text-center"
                                    >
                                        <div class="text-gray-500">
                                            <svg
                                                class="mx-auto mb-3 h-12 w-12 text-gray-300"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="1.5"
                                                    d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"
                                                />
                                            </svg>
                                            <div
                                                class="mb-2 text-lg font-medium text-gray-700"
                                            >
                                                No crops found
                                            </div>
                                            <p
                                                class="mx-auto max-w-md text-gray-500"
                                            >
                                                {{
                                                    searchQuery ||
                                                    selectedCategory !== 'all'
                                                        ? 'Try adjusting your search or filter'
                                                        : 'Start by adding your first crop'
                                                }}
                                            </p>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Crop Details Modal -->
    <div v-if="showDetailsModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="showDetailsModal = false"
        ></div>

        <!-- Modal Container -->
        <div
            class="flex min-h-full items-center justify-center p-4 dark:bg-gray-900/20"
        >
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-gray-900/20 shadow-2xl"
            >
                <!-- Modal Header -->
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3 class="text-xl font-semibold text-gray-300">
                            Crop Details
                        </h3>
                        <button
                            @click="showDetailsModal = false"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <div v-if="selectedCrop" class="space-y-6">
                        <!-- Crop ID and Category -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-600/20 px-3 py-1 text-sm font-medium text-gray-400"
                            >
                                Crop ID: {{ selectedCrop.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-purple-900/20 px-3 py-1 text-sm font-medium text-gray-400"
                                :class="
                                    getCategoryColor(
                                        selectedCrop.categories.name,
                                    )
                                "
                            >
                                {{ selectedCrop.categories.name }}
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-300"
                            >
                                Crop Name
                            </label>
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p class="text-lg font-semibold text-gray-900">
                                    {{ selectedCrop.name }}
                                </p>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-300"
                            >
                                Description
                            </label>
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p class="whitespace-pre-line text-gray-700">
                                    {{
                                        selectedCrop.description ||
                                        'No description provided'
                                    }}
                                </p>
                            </div>
                        </div>

                        <!-- Unit and Season -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-300"
                                >
                                    Unit
                                </label>
                                <div
                                    class="rounded-lg border border-gray-200 p-3"
                                >
                                    <p class="text-gray-400">
                                        {{ selectedCrop.unit }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-300"
                                >
                                    Growing Season
                                </label>
                                <div
                                    class="rounded-lg border border-gray-200 p-3"
                                >
                                    <p class="text-gray-400">
                                        {{
                                            selectedCrop.season || 'Unavailable'
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>

                        <!-- Latest Price -->
                        <div v-if="selectedCrop.prices.length > 0">
                            <label
                                class="mb-2 block text-sm font-medium text-gray-300"
                            >
                                Latest Market Price
                            </label>
                            <div
                                class="rounded-lg border border-green-200 bg-green-50 p-4"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div
                                            class="text-2xl font-bold text-green-700"
                                        >
                                            {{
                                                `${formatPrice(getLatestPrice(selectedCrop.prices)!.price)} / ${selectedCrop.unit}`
                                            }}
                                        </div>
                                        <div class="mt-1 text-sm text-gray-600">
                                            {{
                                                getLatestPrice(
                                                    selectedCrop.prices,
                                                )!.market || 'Unknown Market'
                                            }}
                                            <span class="mx-2">•</span>
                                            {{
                                                getLatestPrice(
                                                    selectedCrop.prices,
                                                )!.buyers_suppliers_id
                                                    ?.selling_as ||
                                                'Unkown Distributor'
                                            }}
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm text-gray-500">
                                            Updated :
                                            {{
                                                formatDate(
                                                    getLatestPrice(
                                                        selectedCrop.prices,
                                                    )!.updated_at,
                                                )
                                            }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Price Records Count -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-300"
                            >
                                Price Records
                            </label>
                            <div class="flex items-center">
                                <div
                                    class="h-1 w-full rounded-full bg-gray-200"
                                >
                                    <div
                                        class="h-1 rounded-full bg-blue-600"
                                        :style="{
                                            width:
                                                Math.min(
                                                    (selectedCrop.prices
                                                        .length /
                                                        10) *
                                                        100,
                                                    100,
                                                ) + '%',
                                        }"
                                    ></div>
                                </div>
                                <span
                                    class="ml-3 text-sm font-medium text-gray-400"
                                >
                                    {{
                                        selectedCrop.prices.length || 'Unknown'
                                    }}
                                    records
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="border-t border-gray-200 px-6 py-4">
                    <div class="flex justify-end gap-3">
                        <!-- View Price History Button -->
                        <button
                            v-if="selectedCrop!.prices.length > 0"
                            @click="openPriceModal(selectedCrop!)"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-400 transition-colors hover:bg-gray-50"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                                />
                            </svg>
                            View Price History
                        </button>

                        <!-- Close button -->
                        <button
                            @click="showDetailsModal = false"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-400 transition-colors hover:bg-gray-50"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Price History Modal -->
    <div v-if="showPriceModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 backdrop-blur-lg transition-opacity dark:bg-gray-900/20"
            @click="showPriceModal = false"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative max-h-[90vh] w-full max-w-4xl transform overflow-hidden rounded-2xl shadow-2xl dark:bg-gray-700/90"
            >
                <!-- Modal Header -->
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-xl font-semibold text-gray-200">
                                {{ selectedCrop?.name }} Price History
                            </h3>
                            <p class="mt-1 text-gray-400">
                                Market price records across different markets
                            </p>
                        </div>
                        <button
                            @click="showPriceModal = false"
                            class="rounded-lg p-1.5 text-gray-400 hover:cursor-pointer hover:bg-red-100 hover:text-gray-900"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="max-h-[calc(90vh-155px)] overflow-y-auto px-6 py-4">
                    <div
                        v-if="
                            selectedCrop?.prices &&
                            selectedCrop.prices.length > 0
                        "
                    >
                        <!-- Stats -->
                        <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div class="rounded-lg bg-blue-900/20 p-4">
                                <div class="text-sm font-medium text-blue-600">
                                    Total Records
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-gray-300"
                                >
                                    {{ selectedCrop.prices.length }}
                                </div>
                            </div>
                            <div class="rounded-lg bg-green-900/20 p-4">
                                <div class="text-sm font-medium text-green-600">
                                    Markets Covered
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-gray-300"
                                >
                                    {{
                                        new Set(
                                            selectedCrop.prices.map(
                                                (p) => p.market,
                                            ),
                                        ).size
                                    }}
                                </div>
                            </div>
                            <div class="rounded-lg bg-purple-900/20 p-4">
                                <div
                                    class="text-sm font-medium text-purple-600"
                                >
                                    Regions
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-gray-300"
                                >
                                    {{
                                        new Set(
                                            selectedCrop.prices.map(
                                                (p) => p.region,
                                            ),
                                        ).size
                                    }}
                                </div>
                            </div>
                        </div>

                        <!-- Price Table -->
                        <div
                            class="overflow-x-auto rounded-lg border border-gray-300"
                        >
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold text-gray-700"
                                        >
                                            Date
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold text-gray-700"
                                        >
                                            Market
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold text-gray-700"
                                        >
                                            Distributor
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold text-gray-700"
                                        >
                                            Price (MWK)
                                        </th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="price in selectedCrop.prices"
                                        :key="price.id"
                                        class="border-t border-gray-300 hover:bg-gray-900/20"
                                    >
                                        <td class="px-4 py-3 text-gray-400">
                                            <div class="font-medium">
                                                {{
                                                    formatDate(price.updated_at)
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div
                                                class="font-medium text-gray-400"
                                            >
                                                {{ price.market }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="text-sm text-gray-400"
                                                >{{
                                                    price.buyers_suppliers_id
                                                        ?.selling_as ||
                                                    price.buyers_suppliers_id
                                                        ?.name ||
                                                    'Unknown Distributor'
                                                }}</span
                                            >
                                        </td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="font-bold text-green-700"
                                                >{{
                                                    formatPrice(price.price)
                                                }}</span
                                            >
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Empty Price State -->
                    <div v-else class="py-12 text-center">
                        <svg
                            class="mx-auto mb-4 h-16 w-16 text-gray-300"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="1.5"
                                d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"
                            />
                        </svg>
                        <div class="mb-2 text-lg font-medium text-gray-700">
                            No price records available
                        </div>
                        <p class="mb-6 text-gray-500">
                            Add price records to track market trends for this
                            crop
                        </p>
                        <button
                            class="rounded-lg bg-blue-600 px-6 py-2.5 font-medium text-white transition hover:bg-blue-700"
                        >
                            + Add First Price Record
                        </button>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="border-t border-gray-200 px-6 py-4">
                    <div class="flex justify-end">
                        <button
                            @click="showPriceModal = false"
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-300 hover:bg-red-300 hover:text-white/80"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Crop Modal -->
    <div class="fixed inset-0 z-50 overflow-y-auto" v-if="showAddCropModal">
        <div
            class="fixed inset-0 backdrop-blur-lg transition-opacity dark:bg-gray-900/20"
            @click="showAddCropModal = false"
        >
            <!-- Modal content-->
            <div
                class="mx-auto mt-20 w-2/3 rounded-lg bg-blue-900/20 p-6 shadow-lg"
                @click.stop
            >
                <!-- modal header -->
                <div
                    class="flex items-center justify-between border-b border-amber-50 pb-4"
                >
                    <h3 class="text-3xl">Add New Crop</h3>
                    <div
                        class="rounded-full px-3 py-1.5 hover:cursor-pointer hover:bg-red-100 hover:text-gray-900/30"
                        @click="showAddCropModal = false"
                    >
                        <button @click="showAddCropModal = false">X</button>
                    </div>
                </div>
                <!-- modal body -->
                <div class="flex flex-col gap-6 pt-6">
                    <!-- Category -->
                    <div class="flex flex-col">
                        <label for="category_id" class="py-0.5 text-xl"
                            >Category</label
                        >
                        <select
                            name="category_id"
                            id="categories"
                            class="w-1/3 rounded-sm border border-amber-50 p-3 text-lg"
                            v-model="creatingProduce.category_id"
                        >
                            <!-- consider removing the placeholder as an option -->
                            <option
                                v-for="category in fetched_categories"
                                :value="category.id"
                                class="bg-transparent text-black/40 open:bg-blue-500"
                            >
                                {{ category.name }}
                            </option>
                        </select>
                    </div>
                    <!-- Name -->
                    <div class="flex flex-col">
                        <label for="name" class="text-xl">Name : </label>
                        <input
                            class="rounded-sm border border-amber-50 p-3 text-lg"
                            placeholder="Enter crop name"
                            type="text"
                            name="name"
                            id="name"
                            v-model="creatingProduce.name"
                        />
                    </div>
                    <!-- Unit -->
                    <div class="flex flex-col">
                        <label for="unit" class="text-xl">Unit : </label>
                        <input
                            class="rounded-sm border border-amber-50 p-3 text-lg"
                            placeholder="Enter unit (e.g., kg, bags)"
                            type="text"
                            name="unit"
                            id="unit"
                            v-model="creatingProduce.unit"
                        />
                    </div>
                    <div class="flex justify-end pt-4 align-baseline">
                        <button
                            class="rounded-full border border-amber-50 p-3 px-2 text-white hover:cursor-pointer hover:border-blue-300 hover:text-blue-300"
                            type="submit"
                            @click="handleAddProduce"
                        >
                            Add Crop
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.overflow-y-auto::-webkit-scrollbar {
    width: 6px;
}

.overflow-y-auto::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb {
    background: #c1c1c1;
    border-radius: 3px;
}

.overflow-y-auto::-webkit-scrollbar-thumb:hover {
    background: #a1a1a1;
}
</style>
