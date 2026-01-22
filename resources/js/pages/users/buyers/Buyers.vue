<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'FarmLink Admin',
        href: dashboard().url,
    },
    {
        title: 'Users',
        href: dashboard().url,
    },
    {
        title: 'Buyers-Suppliers',
        href: dashboard().url,
    },
];

//reactive states
const buyersSuppliers = ref([]);
const marketPrices = ref(0);
const error = ref<string | null>(null);

//loaders
const loadingMetrics = ref(false);
const loading = ref(false);

// fetch all buyers-suppliers
const fetchBuyersSuppliers = async () => {
    try {
        loadingMetrics.value = true; //Note this gets reset to false in fetchMarketPrices finally block
        loading.value = true;
        const { data } = await axios.get('/buyers-suppliers/all');
        buyersSuppliers.value = data;
        // console.log('Buyers-Suppliers:', buyersSuppliers.value);
        loading.value = false; //reset the Main loader
    } catch (error: any) {
        error.value = error.message;
        console.error('Error fetching buyers-suppliers:', error);
    }
};
//fetch marketPrices
const fetchMarketPrices = async () => {
    //returns a count as data and status only
    try {
        const { data, status } = await axios.get('/api/market-prices/all');
        if (status === 200) {
            marketPrices.value = data;
        }
        // console.log('Market Prices:', marketPrices.value);
    } catch (error: any) {
        error.value = error;
        console.error('Error fetching market prices:', error);
    } finally {
        loadingMetrics.value = false;
    }
};

onMounted(() => {
    //keep the order inOrder to show loading state correctly
    fetchBuyersSuppliers();
    fetchMarketPrices();
});
</script>

<template>
    <Head title="Buyers_Suppliers" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1
                        class="text-2xl font-bold text-gray-800 dark:text-white"
                    >
                        Buyers-Suppliers
                    </h1>
                    <p class="text-gray-600 dark:text-gray-300">
                        Manage buyers and suppliers and their market listings
                    </p>
                </div>

                <!-- Stats Overview -->
                <!-- Loading State -->
                <div
                    v-if="loadingMetrics"
                    class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3"
                >
                    <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                        <div
                            class="flex items-center gap-2 text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
                            <span
                                class="inline-block h-4 w-4 animate-spin rounded-full border-4 border-solid border-white/80 border-r-transparent"
                            ></span>
                            Loading quick stats ...
                        </div>
                    </div>
                </div>
                <!-- Success State -->
                <div
                    v-if="!loadingMetrics"
                    class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3"
                >
                    <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                        <div
                            class="text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
                            Total Buyers-Suppliers
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{ buyersSuppliers.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-green-50 p-4 dark:bg-green-900/20"
                    >
                        <div
                            class="text-sm font-medium text-green-600 dark:text-green-400"
                        >
                            Total Market-Place Listings
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{ marketPrices }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-purple-50 p-4 dark:bg-purple-900/20"
                    >
                        <div
                            class="text-sm font-medium text-purple-600 dark:text-purple-400"
                        >
                            Active Suppliers (with Market-Place Listings)
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{
                                buyersSuppliers.filter(
                                    (bs: any) =>
                                        bs.produce_prices &&
                                        bs.produce_prices.length > 0,
                                ).length
                            }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div
                v-if="loading"
                class="rounded-xl border border-sidebar-border/70 bg-white p-8 text-center dark:border-sidebar-border dark:bg-gray-800"
            >
                <div
                    class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                ></div>
                <p class="mt-4 text-gray-600 dark:text-gray-300">
                    Loading buyers-suppliers...
                </p>
            </div>

            <!-- Error State -->
            <div
                v-if="error"
                class="rounded-xl border border-red-200 bg-red-50 p-6 dark:border-red-800 dark:bg-red-900/20"
            >
                <div class="flex items-center">
                    <svg
                        class="h-5 w-5 text-red-400"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <h3
                        class="ml-3 text-sm font-medium text-red-800 dark:text-red-300"
                    >
                        Error loading buyers-suppliers data
                    </h3>
                </div>
                <p class="mt-2 text-sm text-red-700 dark:text-red-400">
                    {{ error }}
                </p>
                <button
                    @click="onMounted()"
                    class="mt-4 inline-flex items-center rounded-md bg-red-100 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-200 dark:bg-red-800/30 dark:text-red-300 dark:hover:bg-red-800/50"
                >
                    Try Again
                </button>
            </div>
        </div>
    </AppLayout>
</template>
