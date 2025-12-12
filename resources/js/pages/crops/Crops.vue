<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

interface Price {
    id: number;
    market: string;
    price: number;
    date: string;
    region: string;
}

interface Crop {
    id: number;
    name: string;
    unit: string;
    category: string;
    description: string;
    season: string;
    prices: Price[];
}

const page = usePage();
const crops = ref<Crop[]>(page.props.crops as Crop[]);
const selectedCrop = ref<Crop | null>(null);
const searchQuery = ref('');
const selectedCategory = ref('all');

const showDetailsModal = ref(false);
const showPriceModal = ref(false);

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

const categories = [
    'all',
    'grains',
    'vegetables',
    'fruits',
    'tubers',
    'legumes'
];

const filteredCrops = computed(() => {
    let filtered = [...crops.value];
    
    if (searchQuery.value) {
        filtered = filtered.filter(crop => 
            crop.name.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            crop.description.toLowerCase().includes(searchQuery.value.toLowerCase())
        );
    }
    
    if (selectedCategory.value !== 'all') {
        filtered = filtered.filter(crop => crop.category === selectedCategory.value);
    }
    
    return filtered;
});

const openCropDetails = (crop: Crop) => {
    selectedCrop.value = crop;
    showDetailsModal.value = true;
};

const openPriceModal = (crop: Crop) => {
    selectedCrop.value = crop;
    showPriceModal.value = true;
};

const formatPrice = (price: number) => {
    return new Intl.NumberFormat('en-MW', {
        style: 'currency',
        currency: 'MWK',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(price);
};

const formatDate = (dateString: string) => {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: 'numeric'
    });
};

const getLatestPrice = (prices: Price[]) => {
    if (!prices.length) return null;
    return prices.reduce((latest, price) => 
        new Date(price.date) > new Date(latest.date) ? price : latest
    );
};

const getCategoryColor = (category: string) => {
    const colors: Record<string, string> = {
        grains: 'bg-yellow-100 text-yellow-800 border-yellow-200',
        vegetables: 'bg-green-100 text-green-800 border-green-200',
        fruits: 'bg-red-100 text-red-800 border-red-200',
        tubers: 'bg-purple-100 text-purple-800 border-purple-200',
        legumes: 'bg-blue-100 text-blue-800 border-blue-200',
        unknown:'bg-purple-900/20 text-gray-400'
    };
    return colors[category] || colors['unknown'];
};

const addNewCrop = () => {
    alert('Navigate to create crop page');
};
</script>

<template>
    <Head title="Crops Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Main Content Container -->
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div class="rounded-xl border border-sidebar-border/70 dark:bg-gray-800 p-6 shadow-sm">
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
                    <div class="rounded-lg dark:bg-blue-900/20 p-4">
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
                            {{ crops.reduce((acc, crop) => acc + (crop.prices?.length || 0), 0) }}
                        </div>
                    </div>
                    <div class="rounded-lg bg-purple-900/20 p-4">
                        <div class="text-sm font-medium text-purple-600">
                            Active Markets
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{ new Set(crops.flatMap(crop => crop.prices?.map(p => p.market) || [])).size }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters Section -->
            <div class="rounded-xl border border-sidebar-border/7 dark:bg-gray-800 p-6 shadow-sm">
                <div class="flex flex-col md:flex-row gap-4 items-end">
                    <div class="flex-1">
                        <label class="block text-sm font-medium text-gray-300 mb-2">
                            Search Crops
                        </label>
                        <div class="relative">
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Type crop name or description..."
                                class="w-full px-4 py-2.5 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-blue-500"
                            />
                            <svg class="absolute left-3 top-3 h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div>
                    
                    <div class="w-full md:w-auto">
                        <label class="block text-sm font-medium text-gray-300 mb-2">
                            Category
                        </label>
                        <div class="flex flex-wrap gap-2">
                            <button
                                v-for="category in categories"
                                :key="category"
                                @click="selectedCategory = category"
                                :class="[
                                    'px-4 py-2 rounded-lg text-sm font-medium transition',
                                    selectedCategory === category 
                                        ? 'bg-blue-600 text-white shadow-sm' 
                                        : 'bg-gray-100 text-gray-700 hover:bg-gray-200'
                                ]"
                            >
                                {{ category === 'all' ? 'All Categories' : category }}
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="mt-4 pt-4 border-t border-gray-300 flex items-center justify-between">
                    <div class="text-sm text-gray-300">
                        <span class="font-medium text-white">{{ filteredCrops.length }}</span>
                         <span v-if="filteredCrops.length==1"> crop found</span>
                         <span v-else>crops found</span>
                    </div>
                    <button @click="addNewCrop" class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-500">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                        </svg>
                        Add New Crop
                    </button>
                </div>
            </div>

            <!-- Crops Table -->
            <div class="flex-1 rounded-xl border border-sidebar-border/70 dark: bg-gray-800">
                <div class="p-6">
                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full">
                            <thead>
                                <tr class="border-b border-gray-200">
                                    <th class="text-left py-3 px-4 text-sm font-semibold text-gray-300">Crop Name</th>
                                    <th class="text-left py-3 px-4 text-sm font-semibold text-gray-300">Category</th>
                                    <th class="text-left py-3 px-4 text-sm font-semibold text-gray-300">Unit</th>
                                    <th class="text-left py-3 px-4 text-sm font-semibold text-gray-300">Latest Price</th>
                                    <th class="text-left py-3 px-4 text-sm font-semibold text-gray-300">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr 
                                    v-for="(crop, index) in filteredCrops" 
                                    :key="crop.id"
                                    class="border-b border-gray-100 hover:bg-blue-900/20"
                                >
                                    <td class="py-4 px-4">
                                        <div class="flex items-start">
                                            <div class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600 mr-3">
                                                {{ index + 1 }}
                                            </div>
                                            <div>
                                                <div class="font-semibold text-gray-400">{{ crop.name}}</div>
                                                <div class="text-sm text-gray-400 mt-1 truncate max-w-xs">{{ crop.description ||"No description available"}}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-4 px-4">
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium border" 
                                              :class="getCategoryColor(crop.category)">
                                            {{ crop.category || "Unkown Category"}}
                                        </span>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="text-gray-400">{{ crop.unit }}</div>
                                        <!-- <div class="text-xs text-gray-500">per unit</div> -->
                                    </td>
                                    <td class="py-4 px-4">
                                        <div v-if="crop.prices.length > 0">
                                            <div class="font-bold text-green-300">
                                                {{ formatPrice(getLatestPrice(crop.prices)!.price) }}
                                            </div>
                                            <div class="text-sm text-gray-400 mt-1">
                                                {{ getLatestPrice(crop.prices)!.market }}
                                                <span class="text-gray-400 mx-1">•</span>
                                                {{ formatDate(getLatestPrice(crop.prices)!.updated_at) }}
                                            </div>
                                        </div>
                                        <div v-else class="text-gray-400 italic">
                                            No price data
                                        </div>
                                    </td>
                                    <td class="py-4 px-4">
                                        <div class="flex gap-2">
                                            <button 
                                                @click="openCropDetails(crop)"
                                                class="rounded-md p-2 text-gray-400 hover:bg-blue-50 hover:text-blue-600 hover:cursor-pointer"
                                                title="View crop details"
                                            >
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </button>
                                            <button 
                                                @click="openPriceModal(crop)"
                                                class="rounded-md p-2 text-gray-400 hover:bg-green-50 hover:text-green-600 hover:cursor-pointer"
                                                title="View price history"
                                            >
                                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                                
                                <!-- Empty State -->
                                <tr v-if="filteredCrops.length === 0">
                                    <td colspan="5" class="py-12 px-4 text-center">
                                        <div class="text-gray-500">
                                            <svg class="w-12 h-12 mx-auto text-gray-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z" />
                                            </svg>
                                            <div class="text-lg font-medium text-gray-700 mb-2">No crops found</div>
                                            <p class="text-gray-500 max-w-md mx-auto">
                                                {{ searchQuery || selectedCategory !== 'all' ? 'Try adjusting your search or filter' : 'Start by adding your first crop' }}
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
        <div class="flex min-h-full items-center justify-center p-4 dark:bg-gray-900/20">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-gray-900/20 shadow-2xl"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-300"
                        >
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
                            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium  bg-purple-900/20 text-gray-400" 
                                  :class="getCategoryColor(selectedCrop.category)">
                                {{ selectedCrop.category || "Unknown Category"}}
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-300"
                            >
                                Crop Name
                            </label>
                            <div
                                class="rounded-lg bg-gray-50 p-4"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900"
                                >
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
                            <div
                                class="rounded-lg bg-gray-50 p-4"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700"
                                >
                                    {{ selectedCrop.description || 'No description provided' }}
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
                                    <p
                                        class="text-gray-400"
                                    >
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
                                    <p
                                        class="text-gray-400"
                                    >
                                        {{ selectedCrop.season || "Unavailable"}}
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
                                        <div class="text-2xl font-bold text-green-700">
                                            {{`${ formatPrice(getLatestPrice(selectedCrop.prices)!.price) } / ${selectedCrop.unit}`}}
                                        </div>
                                        <div class="text-sm text-gray-600 mt-1">
                                            {{ getLatestPrice(selectedCrop.prices)!.market || "Unknown Market"}}
                                            <span class="mx-2">•</span>
                                            {{ getLatestPrice(selectedCrop.prices)!.region || "Unkown Region" }}
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <div class="text-sm text-gray-500">
                                            Updated : {{ formatDate(getLatestPrice(selectedCrop.prices)!.updated_at) }}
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
                                <div class="w-full bg-gray-200 rounded-full h-1">
                                    <div class="bg-blue-600 h-1 rounded-full" 
                                         :style="{ width: Math.min(selectedCrop.prices.length / 10 * 100, 100) + '%' }"></div>
                                </div>
                                <span class="ml-3 text-sm font-medium text-gray-400">
                                    {{ selectedCrop.prices.length || "Unknown"}} records
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4"
                >
                    <div class="flex justify-end gap-3">
                        <!-- View Price History Button -->
                        <button
                            v-if="selectedCrop?.prices.length > 0"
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
            class="fixed inset-0 dark:bg-gray-900/20 backdrop-blur-lg transition-opacity"
            @click="showPriceModal = false"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-4xl transform overflow-hidden rounded-2xl dark:bg-gray-700/90 shadow-2xl max-h-[90vh]"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4"
                >
                    <div class="flex items-center justify-between">
                        <div>
                            <h3
                                class="text-xl font-semibold text-gray-200"
                            >
                                {{ selectedCrop?.name }} Price History
                            </h3>
                            <p class="text-gray-400 mt-1">Market price records across different markets</p>
                        </div>
                        <button
                            @click="showPriceModal = false"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-red-100 hover:text-gray-900 hover:cursor-pointer"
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
                <div class="px-6 py-4 overflow-y-auto max-h-[calc(90vh-155px)]">
                    <div v-if="selectedCrop?.prices && selectedCrop.prices.length > 0">
                        <!-- Stats -->
                        <div class="mb-6 grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="rounded-lg bg-blue-900/20 p-4">
                                <div class="text-sm font-medium text-blue-600">
                                    Total Records
                                </div>
                                <div class="mt-1 text-2xl font-semibold text-gray-300">
                                    {{ selectedCrop.prices.length }}
                                </div>
                            </div>
                            <div class="rounded-lg bg-green-900/20 p-4">
                                <div class="text-sm font-medium text-green-600">
                                    Markets Covered
                                </div>
                                <div class="mt-1 text-2xl font-semibold text-gray-300">
                                    {{ new Set(selectedCrop.prices.map(p => p.market)).size }}
                                </div>
                            </div>
                            <div class="rounded-lg bg-purple-900/20 p-4">
                                <div class="text-sm font-medium text-purple-600">
                                    Regions
                                </div>
                                <div class="mt-1 text-2xl font-semibold text-gray-300">
                                    {{ new Set(selectedCrop.prices.map(p => p.region)).size }}
                                </div>
                            </div>
                        </div>

                        <!-- Price Table -->
                        <div class="overflow-x-auto rounded-lg border border-gray-300">
                            <table class="w-full">
                                <thead class="bg-gray-50">
                                    <tr>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Date</th>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Market</th>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Region</th>
                                        <th class="text-left py-3 px-4 text-sm font-semibold text-gray-700">Price (MWK)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr 
                                        v-for="price in selectedCrop.prices" 
                                        :key="price.id"
                                        class="border-t border-gray-300 hover:bg-gray-900/20"
                                    >
                                        <td class="py-3 px-4 text-gray-400">
                                            <div class="font-medium">{{ formatDate(price.updated_at) }}</div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <div class="font-medium text-gray-400">{{ price.market }}</div>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="text-sm text-gray-400">{{ price.region || "Unkwon Region" }}</span>
                                        </td>
                                        <td class="py-3 px-4">
                                            <span class="font-bold text-green-700">{{ formatPrice(price.price) }}</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    
                    <!-- Empty Price State -->
                    <div v-else class="text-center py-12">
                        <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                        </svg>
                        <div class="text-lg font-medium text-gray-700 mb-2">No price records available</div>
                        <p class="text-gray-500 mb-6">Add price records to track market trends for this crop</p>
                        <button class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 text-white rounded-lg font-medium transition">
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