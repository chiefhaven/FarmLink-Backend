<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { Price, type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, reactive, ref } from 'vue';

import { formatDate } from '@/lib/functions';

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
const marketPricesCount = ref<number | undefined>(0);
const error = ref<string | null>(null);
const prices = ref<Price[] | null>(null);
const expandedPriceListings = ref<number[]>([]);

//loaders
const loadingMetrics = ref(false);
const loading = ref(false);

//hsandle togglle price listings content
const togglePriceListing = (buyer_supplier_id: number) => {
    const index = expandedPriceListings.value.indexOf(buyer_supplier_id);
    if (index > -1) {
        expandedPriceListings.value.splice(index, 1);
    } else {
        expandedPriceListings.value.push(buyer_supplier_id);
    }
};

// fetch all buyers-suppliers
const fetchBuyersSuppliers = async () => {
    try {
        loadingMetrics.value = true; //Note this gets reset to false in fetchMarketPrices finally block
        loading.value = true;
        const { data } = await axios.get('/buyers-suppliers/all');
        buyersSuppliers.value = data;
        console.log('Buyers-Suppliers:', buyersSuppliers.value);
        loading.value = false; //reset the Main loader
    } catch (error: any) {
        error.value = error.message;
        console.error('Error fetching buyers-suppliers:', error);
    }
};

//fetch marketPrices

const fetchPrices = async () => {
    try {
        const { data } = await axios.get('/api/market-prices');
        prices.value = data.reduce(
            (acc: Price[], curr: Price & { prices: string[] }) => {
                const exists = acc.find((price) => price.id === curr.id);
                if (!exists) {
                    acc.push(curr.prices);
                }
                return acc;
            },
            [],
        )[0];
        marketPricesCount.value = prices.value?.length;
        // console.log('Prices Details:', prices.value);
    } catch (error: any) {
        console.error('Error fetching prices details:', error);
    } finally {
        loadingMetrics.value = false;
    }
};

// MODALS
// Modal state
const showAddBuyerSupplierModal = ref(false);
const isCreatingBuyerSupplier = ref(false);
const buyerSupplierError = ref('');

// Buyer-Supplier form data
const newBuyerSupplier = reactive({
    type: '', // 'buyer' or 'supplier'
    name: '',
    description: '',
    email: '',
    phone: '',
    location: '',
    is_active: true,
});

// Form validation
const isBuyerSupplierFormValid = computed(() => {
    return (
        newBuyerSupplier.type.trim() &&
        newBuyerSupplier.name.trim() &&
        newBuyerSupplier.description.trim()
    );
});

// Open modal function
const openAddBuyerSupplierModal = () => {
    showAddBuyerSupplierModal.value = true;
    // Reset form
    resetBuyerSupplierForm();
    buyerSupplierError.value = '';
};

// Close modal function
const closeAddBuyerSupplierModal = () => {
    if (!isCreatingBuyerSupplier.value) {
        showAddBuyerSupplierModal.value = false;
    }
};

// Reset form
const resetBuyerSupplierForm = () => {
    newBuyerSupplier.type = '';
    newBuyerSupplier.name = '';
    newBuyerSupplier.description = '';
    newBuyerSupplier.email = '';
    newBuyerSupplier.phone = '';
    newBuyerSupplier.location = '';
    newBuyerSupplier.is_active = true;
};

// Create buyer-supplier function
const createBuyerSupplier = async () => {
    if (!isBuyerSupplierFormValid.value) return;

    isCreatingBuyerSupplier.value = true;
    buyerSupplierError.value = '';

    try {
        // Prepare buyer-supplier data
        const buyerSupplierData = {
            type: newBuyerSupplier.type,
            name: newBuyerSupplier.name.trim(),
            description: newBuyerSupplier.description.trim(),
            email: newBuyerSupplier.email.trim() || null,
            phone: newBuyerSupplier.phone.trim() || null,
            location: newBuyerSupplier.location.trim() || null,
            is_active: newBuyerSupplier.is_active,
        };

        console.log('Creating buyer-supplier:', buyerSupplierData);
        const { data } = await axios.post(
            'buyers-suppliers',
            buyerSupplierData,
        );

        if (data.success || data.data) {
            // Add to local array if needed
            // buyersSuppliers.value.push(data.data)

            // Or reload the page to get fresh data
            // window.location.reload()

            // Or use Inertia to refresh
            // router.reload({ only: ['buyersSuppliers'] })

            // Reset and close
            resetBuyerSupplierForm();
            showAddBuyerSupplierModal.value = false;

            // Optional: Show success message
            // successMessage.value = 'Buyer-Supplier created successfully!'
        }
    } catch (error: any) {
        buyerSupplierError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.name?.[0] ||
            error.message ||
            'Failed to create buyer-supplier';
    } finally {
        isCreatingBuyerSupplier.value = false;
    }
};

// Add this to your main component script
const addNewBuyerSupplier = () => {
    openAddBuyerSupplierModal();
};

onMounted(() => {
    //keep the order inOrder to show loading state correctly
    fetchBuyersSuppliers();
    // fetchMarketPrices();
    fetchPrices();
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
                            {{ marketPricesCount }}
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

            <!-- Buyers-Suppliers List -->
            <div
                v-else-if="loading === false"
                class="flex-1 rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="p-6">
                    <!-- Buyers Suppliers List -->
                    <div class="space-y-4">
                        <!-- empty state -->
                        <div
                            v-if="buyersSuppliers.length === 0"
                            class="rounded-lg border-2 border-dashed border-gray-300 p-8 text-center dark:border-gray-600"
                        >
                            <svg
                                class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                />
                            </svg>
                            <h3
                                class="mt-2 text-sm font-medium text-gray-900 dark:text-white"
                            >
                                No buyers-suppliers yet.
                            </h3>
                            <p
                                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                            >
                                Get started by creating your first buyer
                                supplier.
                            </p>
                            <div class="mt-6">
                                <button
                                    @click="addNewBuyerSupplier"
                                    class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    <svg
                                        class="mr-1.5 -ml-0.5 h-5 w-5"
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
                                    New Buyer-Supplier
                                </button>
                            </div>
                        </div>

                        <!-- Buyers_Suppliers Cards -->
                        <div
                            v-for="(buyer_supplier, index) in buyersSuppliers"
                            :key="buyer_supplier.id"
                            class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-gray-700 dark:bg-gray-800"
                        >
                            <!-- Buyers_Suppliers Header -->
                            <div
                                class="cursor-pointer p-5"
                                @click="togglePriceListing(buyer_supplier.id)"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3">
                                            <!-- Count -->
                                            <span
                                                class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400"
                                            >
                                                {{ index + 1 }}
                                            </span>
                                            <div>
                                                <h3
                                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                                >
                                                    {{ buyer_supplier.name }}
                                                </h3>
                                                <p
                                                    class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                                                >
                                                    {{
                                                        buyer_supplier.description
                                                    }}
                                                </p>
                                                <div
                                                    class="mt-2 flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400"
                                                >
                                                    <span
                                                        class="inline-flex items-center gap-1"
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
                                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                                            />
                                                        </svg>
                                                        {{
                                                            buyer_supplier
                                                                .produce_prices
                                                                ?.length || 0
                                                        }}
                                                        <!-- grammar -->
                                                        {{
                                                            buyer_supplier
                                                                .produce_prices
                                                                .length == 1
                                                                ? 'market price listing'
                                                                : 'market price listings'
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- main category actions -->
                                    <div class="ml-4 flex items-center gap-2">
                                        <!-- edit category action button -->
                                        <button
                                            @click.stop="() => {}"
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-blue-400"
                                            title="Edit Buyer/Supplier"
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
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                />
                                            </svg>
                                        </button>
                                        <!-- delete buyers suppliers action button -->
                                        <button
                                            @click.stop="() => {}"
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-red-400"
                                            title="Delete Buyer/Supplier"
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
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                />
                                            </svg>
                                        </button>
                                        <!-- collapse and expand produce_prices -->
                                        <button
                                            class="rounded-lg p-2 text-gray-500 transition-transform duration-200 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700"
                                            :class="{
                                                'rotate-180':
                                                    expandedPriceListings.includes(
                                                        buyer_supplier.id,
                                                    ),
                                            }"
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
                                                    d="M19 9l-7 7-7-7"
                                                />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Market Price Content //to be decided wether we keep  the list action in or not-->

                            <div
                                v-if="
                                    expandedPriceListings.includes(
                                        buyer_supplier.id,
                                    )
                                "
                                class="border-t border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50"
                            >
                                <div class="p-5">
                                    <div
                                        class="mb-4 flex items-center justify-between"
                                    >
                                        <h4
                                            class="text-sm font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                        >
                                            Market Price Listings
                                        </h4>
                                        <!-- add a market place listing inside a buyer_supplier -->
                                        <button
                                            @click="() => {}"
                                            class="inline-flex items-center gap-1 rounded-md bg-green-50 px-3 py-1.5 text-sm font-medium text-green-700 hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400 dark:hover:bg-green-900/50"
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
                                                    d="M12 4v16m8-8H4"
                                                />
                                            </svg>
                                            Add Market Price Listing
                                        </button>
                                    </div>

                                    <div
                                        v-if="
                                            buyer_supplier.produce_prices
                                                .length > 0
                                        "
                                        class="space-y-2"
                                    >
                                        <div
                                            v-for="(
                                                price, subIndex
                                            ) in buyer_supplier.produce_prices"
                                            :key="price.id"
                                            class="group flex items-center justify-between rounded-md border border-gray-200 bg-white p-3 hover:border-blue-200 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-blue-800"
                                        >
                                            <div
                                                class="flex items-center gap-3"
                                            >
                                                <span
                                                    class="text-sm font-medium text-gray-500 dark:text-gray-400"
                                                    >{{ subIndex + 1 }}.</span
                                                >
                                                <div>
                                                    <h5
                                                        class="font-medium text-gray-900 dark:text-white"
                                                    >
                                                        {{ price.market }}
                                                    </h5>
                                                    <div
                                                        class="mt-1 flex flex-wrap gap-2 text-xs text-gray-500 dark:text-gray-400"
                                                    >
                                                        <span
                                                            class="rounded bg-blue-100 px-2 py-0.5 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"
                                                        >
                                                            Price:
                                                            {{ price.price }}
                                                        </span>
                                                        <span
                                                            class="rounded bg-gray-100 px-2 py-0.5 dark:bg-gray-700"
                                                            >Created:
                                                            {{
                                                                formatDate(
                                                                    price.created_at,
                                                                )
                                                            }}</span
                                                        >
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Market Prices actions -->
                                            <div
                                                class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                                            >
                                                <!-- view and edit market prices -->
                                                <button
                                                    @click.stop="() => {}"
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-600 dark:text-gray-500 dark:hover:bg-blue-900/30 dark:hover:text-blue-400"
                                                    title="View/Edit produce"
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
                                                <!-- delete produce -->
                                                <button
                                                    @click.stop="() => {}"
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:text-gray-500 dark:hover:bg-red-900/30 dark:hover:text-red-400"
                                                    title="Delete produce"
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
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                        />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        v-else
                                        class="rounded-lg border-2 border-dashed border-gray-300 p-6 text-center dark:border-gray-600"
                                    >
                                        <svg
                                            class="mx-auto h-10 w-10 text-gray-400 dark:text-gray-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                            />
                                        </svg>
                                        <p
                                            class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                        >
                                            No Market Price Listings created yet
                                        </p>
                                        <button
                                            @click="() => {}"
                                            class="mt-3 inline-flex items-center rounded-md bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50"
                                        >
                                            Create first market price listing
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Category Button -->
                    <div class="mt-6 flex justify-center">
                        <button
                            @click="addNewBuyerSupplier"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-medium text-white shadow-md hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none dark:focus:ring-offset-gray-800"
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
                            Add New Buyer-Supplier
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Add Buyer-Supplier Modal -->
    <div
        v-if="showAddBuyerSupplierModal"
        class="fixed inset-0 z-50 overflow-y-auto"
    >
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeAddBuyerSupplierModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Add New Buyer-Supplier
                        </h3>
                        <button
                            @click="closeAddBuyerSupplierModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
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
                    <!-- Error State -->
                    <div
                        v-if="buyerSupplierError"
                        class="mb-6 rounded-lg bg-red-50 p-4 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-5 w-5 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ buyerSupplierError }}
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Type Selection -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Type
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.type"
                                        value="buyer"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-full bg-blue-100 p-2 dark:bg-blue-900/30"
                                        >
                                            <svg
                                                class="h-5 w-5 text-blue-600 dark:text-blue-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"
                                                />
                                            </svg>
                                        </div>
                                        <div>
                                            <span
                                                class="font-medium text-gray-900 dark:text-white"
                                                >Buyer</span
                                            >
                                            <p
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                Purchases produce from suppliers
                                            </p>
                                        </div>
                                    </div>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.type"
                                        value="supplier"
                                        class="h-4 w-4 border-gray-300 text-green-600 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-green-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-full bg-green-100 p-2 dark:bg-green-900/30"
                                        >
                                            <svg
                                                class="h-5 w-5 text-green-600 dark:text-green-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"
                                                />
                                            </svg>
                                        </div>
                                        <div>
                                            <span
                                                class="font-medium text-gray-900 dark:text-white"
                                                >Supplier</span
                                            >
                                            <p
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                Sells produce to buyers
                                            </p>
                                        </div>
                                    </div>
                                </label>
                            </div>
                            <div
                                v-if="!newBuyerSupplier.type"
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                Type is required
                            </div>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                for="buyerSupplierName"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Name
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="buyerSupplierName"
                                    v-model="newBuyerSupplier.name"
                                    type="text"
                                    placeholder="Enter buyer/supplier name"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !newBuyerSupplier.name.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingBuyerSupplier"
                                />
                                <div
                                    v-if="!newBuyerSupplier.name.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Name is required
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                for="buyerSupplierDescription"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Description
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <textarea
                                    id="buyerSupplierDescription"
                                    v-model="newBuyerSupplier.description"
                                    rows="3"
                                    placeholder="Enter description about this buyer/supplier"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-base transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !newBuyerSupplier.description.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingBuyerSupplier"
                                ></textarea>
                                <div
                                    v-if="!newBuyerSupplier.description.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Description is required
                                </div>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    for="buyerSupplierEmail"
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Email Address
                                </label>
                                <input
                                    id="buyerSupplierEmail"
                                    v-model="newBuyerSupplier.email"
                                    type="email"
                                    placeholder="email@example.com"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingBuyerSupplier"
                                />
                            </div>
                            <div>
                                <label
                                    for="buyerSupplierPhone"
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Phone Number
                                </label>
                                <input
                                    id="buyerSupplierPhone"
                                    v-model="newBuyerSupplier.phone"
                                    type="tel"
                                    placeholder="+265 XXX XXX XXX"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingBuyerSupplier"
                                />
                            </div>
                        </div>

                        <!-- Location -->
                        <div>
                            <label
                                for="buyerSupplierLocation"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Location/Address
                            </label>
                            <input
                                id="buyerSupplierLocation"
                                v-model="newBuyerSupplier.location"
                                type="text"
                                placeholder="e.g., Lilongwe, Area 3 Market"
                                :class="[
                                    'w-full rounded-lg border bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    'border-gray-300 dark:border-gray-600',
                                ]"
                                :disabled="isCreatingBuyerSupplier"
                            />
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Optional: Primary business location or operating
                                area
                            </p>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </label>
                            <div class="space-y-3">
                                <label
                                    class="flex cursor-pointer items-center gap-3"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.is_active"
                                        :value="true"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Active</span
                                        >
                                        <span
                                            class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-400"
                                        >
                                            Currently Operating
                                        </span>
                                    </div>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-3"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.is_active"
                                        :value="false"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                        >Inactive</span
                                    >
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex justify-end gap-3">
                        <!-- Cancel button -->
                        <button
                            @click="closeAddBuyerSupplierModal"
                            :disabled="isCreatingBuyerSupplier"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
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
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                            Cancel
                        </button>

                        <!-- Create button -->
                        <button
                            @click="createBuyerSupplier"
                            :disabled="
                                !isBuyerSupplierFormValid ||
                                isCreatingBuyerSupplier
                            "
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreatingBuyerSupplier">
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                ></div>
                                Creating...
                            </template>
                            <template v-else>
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
                                        d="M12 4v16m8-8H4"
                                    />
                                </svg>
                                Create Buyer-Supplier
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
