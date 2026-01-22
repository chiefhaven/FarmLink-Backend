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

//loaders
const loadingMetrics = ref(false);

// fetch all buyers-suppliers
const fetchBuyersSuppliers = async () => {
    try {
        loadingMetrics.value = true; //Note this gets reset to false in fetchMarketPrices finally block
        const { data } = await axios.get('/buyers-suppliers/all');
        buyersSuppliers.value = data;
        // console.log('Buyers-Suppliers:', buyersSuppliers.value);
    } catch (error: any) {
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
                <div
                    v-if="loadingMetrics"
                    class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3"
                >
                    <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                        <div
                            class="text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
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
        </div>
    </AppLayout>
</template>
