<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate, formatPrice, getCategoryColor } from '@/lib/functions';
import { dashboard } from '@/routes';
import { Crop, Price, type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ChartLine,
    Eye,
    MoreHorizontal,
    PlusIcon,
    SearchIcon,
    Sprout,
    Trash2,
    XIcon,
} from 'lucide-vue-next';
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
                class="rounded-xl border border-sidebar-border/70 p-6 shadow-sm"
            >
                <div class="mb-2">
                    <h1
                        class="text-2xl font-bold text-brand-green dark:text-white/80"
                    >
                        Crops Management
                    </h1>
                    <p class="text-gray-600 dark:text-brand-yellow-lighter">
                        Monitor and manage agricultural crops and market prices
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        class="rounded-lg p-4 shadow-md dark:border dark:border-white"
                    >
                        <div
                            class="text-sm font-medium text-brand-green dark:text-white"
                        >
                            Total Crops
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                        >
                            {{ crops.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg p-4 shadow-md dark:border dark:border-white"
                    >
                        <div
                            class="text-sm font-medium text-brand-green dark:text-white"
                        >
                            Total Price Records
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                        >
                            {{
                                crops.reduce(
                                    (acc, crop) =>
                                        acc + (crop.prices?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg p-4 shadow-md dark:border dark:border-white"
                    >
                        <div
                            class="text-sm font-medium text-brand-green dark:text-white"
                        >
                            Active Markets
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                        >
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
                class="rounded-xl border border-sidebar-border/7 p-6 text-brand-green shadow-sm dark:border dark:border-gray-600 dark:text-white"
            >
                <div class="flex flex-col items-end gap-4 md:flex-row">
                    <div class="flex-1">
                        <label class="mb-2 block text-sm font-bold">
                            Search Crops
                        </label>
                        <div class="relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Type crop name or description..."
                                class="w-full rounded-lg border border-gray-400 px-4 py-2.5 pl-10 outline-0 focus:border-brand-yellow focus:ring-2 focus:ring-brand-yellow"
                            />
                            <SearchIcon
                                class="absolute top-3 left-3 h-5 w-5 text-gray-600"
                            />
                        </div>
                    </div>

                    <div class="w-full md:w-auto">
                        <label class="mb-2 block text-sm font-bold">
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
                                        ? 'bg-brand-green text-white shadow-sm'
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
                    <div class="text-sm text-gray-400">
                        <span
                            class="mx-0.5 px-0.5 font-medium text-brand-yellow"
                            >{{ filteredCrops.length }}</span
                        >
                        <span v-if="filteredCrops.length == 1">
                            crop found</span
                        >
                        <span v-else>crops found</span>
                    </div>
                    <button
                        @click="addNewCrop"
                        class="inline-flex items-center gap-2 rounded-lg bg-brand-green/60 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:cursor-pointer hover:bg-brand-green"
                    >
                        <PlusIcon />
                        Add New Crop
                    </button>
                </div>
            </div>

            <!-- Crops Table -->
            <div class="flex-1 rounded-xl border border-sidebar-border/70">
                <div class="p-6">
                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr
                                    class="border-b border-gray-200 text-brand-green dark:text-brand-yellow"
                                >
                                    <th
                                        class="text-md px-4 py-3 text-left font-bold"
                                    >
                                        Crop Name
                                    </th>
                                    <th
                                        class="text-md px-4 py-3 text-left font-bold"
                                    >
                                        Category
                                    </th>
                                    <th
                                        class="text-md px-4 py-3 text-left font-bold"
                                    >
                                        Latest Price
                                    </th>
                                    <th
                                        class="text-md px-4 py-3 text-left font-bold"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(crop, index) in filteredCrops"
                                    :key="crop.id"
                                    class="border-b border-gray-100 hover:bg-brand-green/5"
                                >
                                    <td class="px-4 py-4">
                                        <div class="flex items-center">
                                            <div
                                                class="font-semibol flex h-8 w-8 items-center justify-center rounded-full bg-brand-yellow/40 font-bold text-brand-green dark:text-brand-yellow-lighter"
                                            >
                                                {{ index + 1 }}
                                            </div>
                                            <div class="ml-3">
                                                <div
                                                    class="font-semibold text-gray-600 dark:text-white"
                                                >
                                                    {{ crop.name }}
                                                </div>
                                                <div
                                                    class="text-xs text-gray-500"
                                                >
                                                    {{ crop.unit }}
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
                                                'Unknown Category'
                                            }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-4">
                                        <div v-if="crop.prices.length > 0">
                                            <div
                                                class="font-bold text-brand-yellow"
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
                                                class="mt-1 text-sm text-gray-600"
                                            >
                                                {{
                                                    getLatestPrice(crop.prices)!
                                                        .market
                                                }}
                                                <span class="mx-1 text-gray-600"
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
                                            class="text-gray-600 italic"
                                        >
                                            No price data
                                        </div>
                                    </td>
                                    <td class="px-4 py-4">
                                        <DropdownMenu>
                                            <DropdownMenuTrigger as-child>
                                                <Button
                                                    variant="ghost"
                                                    class="h-8 w-8 p-0"
                                                >
                                                    <span class="sr-only"
                                                        >Open menu</span
                                                    >
                                                    <MoreHorizontal
                                                        class="h-4 w-4"
                                                    />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                <DropdownMenuLabel
                                                    >Actions</DropdownMenuLabel
                                                >
                                                <DropdownMenuItem
                                                    @click="
                                                        openCropDetails(crop)
                                                    "
                                                >
                                                    <Eye class="mr-2 h-4 w-4" />
                                                    <span>View Details</span>
                                                </DropdownMenuItem>
                                                <DropdownMenuItem
                                                    @click="
                                                        openPriceModal(crop)
                                                    "
                                                >
                                                    <ChartLine
                                                        class="mr-2 h-4 w-4"
                                                    />
                                                    <span>Price History</span>
                                                </DropdownMenuItem>
                                                <DropdownMenuSeparator />
                                                <DropdownMenuItem
                                                    class="text-red-600"
                                                >
                                                    <Trash2
                                                        class="mr-2 h-4 w-4"
                                                    />
                                                    <span>Delete</span>
                                                </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    </td>
                                </tr>

                                <!-- Empty State -->
                                <tr v-if="filteredCrops.length === 0">
                                    <td
                                        colspan="4"
                                        class="px-4 py-12 text-center"
                                    >
                                        <div class="text-gray-500">
                                            <Sprout
                                                class="mx-auto mb-3 h-12 w-12 text-gray-300"
                                            />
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
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div class="border-b border-gray-200 px-6 py-4">
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-brand-green dark:text-white"
                        >
                            Crop Details
                        </h3>
                        <button
                            @click="showDetailsModal = false"
                            class="rounded-lg p-1.5 text-gray-600 hover:bg-gray-100 hover:text-gray-900"
                        >
                            <XIcon />
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <div
                        v-if="selectedCrop"
                        class="space-y-6 text-brand-green/80"
                    >
                        <!-- Crop ID and Category -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-brand-green/20 px-3 py-1 text-sm font-medium text-gray-600 dark:text-white"
                            >
                                Crop ID: {{ selectedCrop.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-purple-900/20 px-3 py-1 text-sm font-medium"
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
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-white"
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
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-white"
                            >
                                Description
                            </label>
                            <div class="rounded-lg bg-gray-50 p-4">
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-white"
                                >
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
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-white"
                                >
                                    Unit
                                </label>
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:text-brand-yellow"
                                >
                                    <p class="">
                                        {{ selectedCrop.unit }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-white"
                                >
                                    Growing Season
                                </label>
                                <div
                                    class="rounded-lg border border-gray-200 p-3"
                                >
                                    <p class="text-gray-600">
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
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-white"
                            >
                                Latest Market Price
                            </label>
                            <div
                                class="rounded-lg border border-green-200 bg-green-50 p-4"
                            >
                                <div class="flex items-center justify-between">
                                    <div>
                                        <div
                                            class="text-2xl font-bold text-brand-green"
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
                                class="mb-2 block text-sm font-medium text-gray-600"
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
                                    class="ml-3 text-sm font-medium text-gray-600"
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
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50"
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
                            class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-50"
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
                            <h3
                                class="text-xl font-semibold text-brand-green dark:text-white"
                            >
                                {{ selectedCrop?.name }} Price History
                            </h3>
                            <p
                                class="mt-1 text-gray-600 dark:text-brand-yellow-lighter"
                            >
                                Market price records across different markets
                            </p>
                        </div>
                        <button
                            @click="showPriceModal = false"
                            class="rounded-lg p-1.5 text-gray-600 hover:cursor-pointer hover:bg-brand-green-lighter/40 hover:text-gray-900 dark:text-red-300"
                        >
                            <XIcon />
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
                            <div
                                class="rounded-lg p-4 shadow dark:border dark:border-gray-300"
                            >
                                <div
                                    class="text-sm font-medium text-gray-600 dark:text-white"
                                >
                                    Total Records
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-brand-green-lighter"
                                >
                                    {{ selectedCrop.prices.length }}
                                </div>
                            </div>
                            <div
                                class="rounded-lg p-4 shadow dark:border dark:border-gray-300"
                            >
                                <div
                                    class="text-sm font-medium text-gray-600 dark:text-white"
                                >
                                    Markets Covered
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-brand-green-lighter"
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
                            <div
                                class="rounded-lg p-4 shadow dark:border dark:border-gray-300"
                            >
                                <div
                                    class="text-sm font-medium text-gray-600 dark:text-white"
                                >
                                    Regions
                                </div>
                                <div
                                    class="mt-1 text-2xl font-semibold text-brand-green-lighter"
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
                                    <tr class="text-brand-green">
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold"
                                        >
                                            Date
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold"
                                        >
                                            Market
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold"
                                        >
                                            Distributor
                                        </th>
                                        <th
                                            class="px-4 py-3 text-left text-sm font-semibold"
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
                                        <td
                                            class="px-4 py-3 text-gray-600 dark:text-white"
                                        >
                                            <div class="font-medium">
                                                {{
                                                    formatDate(price.updated_at)
                                                }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div
                                                class="font-medium text-gray-600 dark:text-white"
                                            >
                                                {{ price.market }}
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span
                                                class="text-sm text-gray-600 dark:text-white"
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
                                                class="font-bold text-green-700 dark:text-brand-yellow"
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
