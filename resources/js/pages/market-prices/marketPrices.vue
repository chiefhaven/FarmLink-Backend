<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { Crop, type BreadcrumbItem, type Price } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, nextTick, onMounted, ref } from 'vue';

//props
const page = usePage();
const prices = ref(page.props.prices as Price);
const crops = ref(page.props.prices as Crop[]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Market Prices',
        href: '',
    },
];

// Modal state
const editingPrice = ref<
    | (Price & {
          buyers_suppliers: {
              id: number;
              name: string;
          };
          buyers_suppliers_id: number;
          price_date: string;
          notes: string;
          is_active: boolean;
          date_recorded: string;
      })
    | null
>(null);
const selectedCropId = ref(null);
const showPriceModal = ref(false);
// Reactive state
const expandedCrops = ref<Crop[]>([]);

// Add Price Modal
const showAddPriceModal = ref(false);
const creatingPrice = ref<{
    produce_id: number | null;
    market: string;
    buyers_suppliers_id: number | null;
    price: number;
    notes: string;
    price_date: string;
    is_active: boolean;
    created_at: string;
    updated_at: string;
    processing: boolean;
    errors: object;
}>({
    produce_id: null,
    market: '',
    buyers_suppliers_id: null,
    price: 0.0,
    notes: '',
    price_date: '',
    is_active: true,
    created_at: new Date().toISOString(),
    updated_at: new Date().toISOString(),
    processing: false,
    errors: {},
});

// View/Edit Price Modal
const showViewPriceModal = ref(false);
const isFetchingPrice = ref(false);
const isSavingPrice = ref(false);
const editPriceMode = ref(false);
const priceError = ref('');
const savePriceError = ref('');
const selectedPrice = ref<{
    id: number;
    produce_id: number;
    market: string;
    buyers_suppliers: {
        id: number;
        name: string;
    };
    buyers_suppliers_id: number;
    price: number;
    notes: string;
    is_active: boolean;
    date_recorded: string;
    price_date: string;
} | null>(null);
const originalPriceData = ref({});

// Markets
const markets = ref<{ id: number; market: string }[]>([]);
// Suppliers/Distributors
const suppliers = ref<{ id: number; name: string }[]>([]);

// Form validation
const isAddPriceFormValid = computed(() => {
    return (
        creatingPrice.value.produce_id &&
        creatingPrice.value.market.trim() &&
        creatingPrice.value.price
    );
});

const hasPriceChanges = computed(() => {
    if (!selectedPrice.value || !editingPrice.value) return false;
    // console.log('Selected Price:', selectedPrice.value);
    // console.log('Editing Price:', editingPrice.value);

    return (
        selectedPrice.value.market !== editingPrice.value.market ||
        selectedPrice.value.buyers_suppliers_id !==
            editingPrice.value.buyers_suppliers_id ||
        selectedPrice.value.price.toString() !==
            editingPrice.value.price?.toString() ||
        selectedPrice.value.notes !== editingPrice.value.notes || //consider rm
        selectedPrice.value.is_active !== editingPrice.value.is_active || //consider rm
        selectedPrice.value.date_recorded !== editingPrice.value.date_recorded //consider rm
    );
});

// Fetch markets
const fetchMarkets = async () => {
    try {
        const response = await axios.get('api/markets');
        markets.value = response.data;
    } catch (error) {
        console.error('Failed to fetch markets:', error);
    }
};

//Fetch Suppliers/Distributors
const fetchSuppliers = async () => {
    try {
        const response = await axios.get('api/buyer-suppliers/type/supplier');
        // console.log('Suppliers data:', response.data);
        //store in distributors
        suppliers.value = response.data;
    } catch (error: any) {}
};

onMounted(() => {
    fetchMarkets();
    fetchSuppliers();
});
//for closing the Add price modal
const closeAddPriceModal = () => {
    showAddPriceModal.value = false;
};

// add a new price
const submitAddPriceForm = async () => {
    if (!isAddPriceFormValid.value) return;

    try {
        // Set processing state
        creatingPrice.value.processing = true;

        // Prepare data for submission
        const priceData = {
            produce_id: creatingPrice.value.produce_id,
            market: creatingPrice.value.market,
            buyers_suppliers_id: creatingPrice.value.buyers_suppliers_id,
            price: creatingPrice.value.price,
            // notes: creatingPrice.value.notes,
            price_date:
                creatingPrice.value.price_date || new Date().toISOString(),
            created_at: creatingPrice.value.created_at,
            updated_at: creatingPrice.value.updated_at,
        };

        console.log('Submitting add price form with data:', priceData);

        const response = await axios.post('market-prices', priceData);

        if (response.status === 201) {
            // Successfully added price
            closeAddPriceModal();

            // Reset form
            creatingPrice.value = {
                produce_id: null,
                market: '',
                buyers_suppliers_id: null,
                price: 0.0,
                notes: '',
                price_date: '',
                is_active: true,
                created_at: '',
                updated_at: '',
                processing: false,
                errors: {},
            };
        }
    } catch (error: any) {
        console.error('Failed to submit add price form:', error);
        // Handle errors - you might want to set error messages here
        if (error.response?.data?.errors) {
            creatingPrice.value.errors = error.response.data.errors;
        }
    } finally {
        creatingPrice.value.processing = false;
    }
};
// ==================== VIEW/EDIT PRICE MODAL ====================
const openViewPriceModal = async (price: any) => {
    showViewPriceModal.value = true;
    editPriceMode.value = false;
    priceError.value = '';
    savePriceError.value = '';
    // selectedPrice.value = null;
    editingPrice.value = null;
    originalPriceData.value = {};

    isFetchingPrice.value = true;

    try {
        //Just get the whole price object sent by the Madal action button
        editingPrice.value = price;
        selectedPrice.value = { ...price };

        // Store original data for change detection
        originalPriceData.value = {
            market: editingPrice.value!.market,
            distributor: editingPrice.value!.buyers_suppliers,
            price: editingPrice.value!.price,
            notes: editingPrice.value!.notes,
            is_active: editingPrice.value!.is_active,
            date_recorded: editingPrice.value!.date_recorded,
        };
    } catch (error: any) {
        priceError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to load price';
    } finally {
        isFetchingPrice.value = false;
    }
};

const closeViewPriceModal = () => {
    if (!isSavingPrice.value) {
        showViewPriceModal.value = false;
    }
};

const enablePriceEditMode = () => {
    editPriceMode.value = true;
};

const cancelPriceEditMode = () => {
    editPriceMode.value = false;
    if (
        selectedPrice.value &&
        Object.keys(originalPriceData.value).length > 0
    ) {
        editingPrice.value = { ...selectedPrice.value } as unknown as any; //supressing the unassignable error
        Object.keys(originalPriceData.value).forEach((key: any) => {
            editingPrice.value![key] = originalPriceData.value[key]; //consider reviewing this
        }) as any;
    }
};

const savePriceChanges = async () => {
    if (!editingPrice.value || !hasPriceChanges.value || isSavingPrice.value)
        return;

    isSavingPrice.value = true;
    savePriceError.value = '';

    console.log('Saving price changes:', editingPrice.value);

    try {
        const { data } = await axios.put(
            `market-prices/${editingPrice.value.id}`,
            {
                market: editingPrice.value.market?.trim(), //remove extra spaces
                buyers_suppliers_id: editingPrice.value.buyers_suppliers_id,
                price: editingPrice.value.price,
                updated_at: editingPrice.value.updated_at,
            },
        );

        selectedPrice.value = data.data;
        console.log('Updated price data from server:', data.data);
        editingPrice.value = { ...data.data };
        editPriceMode.value = false;

        // Update original data
        originalPriceData.value = {
            market: editingPrice.value.market,
            distributor: editingPrice.value.buyers_suppliers,
            price: editingPrice.value.price,
            notes: editingPrice.value.notes,
            is_active: editingPrice.value.is_active,
            date_recorded: editingPrice.value.date_recorded,
        };
    } catch (error: any) {
        savePriceError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSavingPrice.value = false;
    }
};

const handleDeletePrice = async (price: any) => {
    if (
        !confirm(
            'Are you sure you want to delete this price record? This action cannot be undone.',
        )
    ) {
        return;
    }

    try {
        await axios.delete(`prices/${price.id}`);
        closeViewPriceModal();
        // Emit event or reload prices list
        // emit('price-deleted', price.id);
    } catch (error: any) {
        savePriceError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to delete price';
    }
};

// Use Inertia form for edit mode (optional)
const editPriceForm = useForm({
    market: '',
    buyers_suppliers: '',
    price: '',
    notes: '',
    is_active: true,
    date_recorded: '',
    errors: {},
});

// Methods
const addNewCrop = () => {
    // Implement add new crop logic
    console.log('Add new crop');
};

// Methods to open modals from your main component
const addPriceRecord = (cropId: any) => {
    showAddPriceModal.value = true;
    selectedCropId.value = cropId;
    editingPrice.value = null;

    nextTick(() => {
        showPriceModal.value = true;
    });
};

//Delete a

const editCrop = (cropId: any) => {
    // Implement edit crop logic
    console.log('Edit crop:', cropId);
};

const editPriceRecord = (priceId: any, cropId: any) => {
    // showViewPriceModal.value = true;
    selectedCropId.value = cropId;

    // // Find the price record from your data
    // console.log(prices);
    const crop = prices.value.find((c: any) => c.id === cropId);
    if (crop && crop.prices) {
        editingPrice.value =
            crop.prices.find((p: any) => p.id === priceId) || null;
    }

    nextTick(() => {
        showPriceModal.value = true;
    });
    // confirm('indeed??');
};

// Handle modal close
const handleModalClose = () => {
    showPriceModal.value = false;
    setTimeout(() => {
        editingPrice.value = null;
        selectedCropId.value = null;
    }, 200);
};

// Handle delete
const handlePriceDelete = async (price: any) => {
    if (
        confirm(
            `are you sure yoyu want to delete 'MKW${price.price} price' for '${price.market}'?`,
        )
    ) {
        // deleteForm.delete(route('prices.destroy', price.id));
        router.delete(`market-prices/${price.id}`);
        prices.value = prices.value.filter((e) => e.id !== price.id) as Price;
    }
};

const toggleCrop = (cropId: any) => {
    const index = expandedCrops.value.indexOf(cropId);
    if (index > -1) {
        expandedCrops.value.splice(index, 1);
    } else {
        expandedCrops.value.push(cropId);
    }
};
</script>

<template>
    <Head title="Market Prices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1
                        class="text-2xl font-bold text-gray-900 dark:text-white/80"
                    >
                        Price & Markets Management
                    </h1>
                    <p class="text-gray-600 dark:text-gray-400">
                        Monitor and manage agricultural crops and market prices
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-blue-900/20"
                    >
                        <div
                            class="text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
                            Total Crops
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-300"
                        >
                            {{ prices.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-green-900/20"
                    >
                        <div
                            class="text-sm font-medium text-green-600 dark:text-green-400"
                        >
                            Total Price Records
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-300"
                        >
                            {{
                                prices.reduce(
                                    (acc, crop) =>
                                        acc + (crop.prices?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-purple-900/20"
                    >
                        <div
                            class="text-sm font-medium text-purple-600 dark:text-purple-400"
                        >
                            Active Markets
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-300"
                        >
                            {{
                                new Set(
                                    prices.flatMap(
                                        (crop) =>
                                            crop.prices?.map(
                                                (p: any) => p.market,
                                            ) || [],
                                    ),
                                ).size
                            }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-if="prices.length === 0"
                class="flex-1 rounded-xl border border-sidebar-border/70 bg-white p-6 dark:border-sidebar-border dark:bg-gray-800"
            >
                <div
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
                            d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                        />
                    </svg>
                    <h3
                        class="mt-2 text-sm font-medium text-gray-900 dark:text-white"
                    >
                        No market data available
                    </h3>
                    <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">
                        Get started by adding your first crop and price
                        information.
                    </p>
                    <div class="mt-6">
                        <button
                            @click="addNewCrop"
                            class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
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
                            Add New Crop
                        </button>
                    </div>
                </div>
            </div>

            <!-- Crop Cards -->
            <div class="space-y-4" v-else>
                <div
                    v-for="(crop, index) in prices"
                    :key="crop.id"
                    class="overflow-hidden rounded-xl border border-sidebar-border/70 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-sidebar-border dark:bg-gray-800"
                >
                    <!-- Crop Header -->
                    <div
                        class="cursor-pointer p-5"
                        @click="toggleCrop(crop.id)"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                    <div>
                                        <h3
                                            class="text-lg font-semibold text-gray-900 dark:text-white"
                                        >
                                            {{ crop.name }} Prices
                                        </h3>
                                        <div
                                            class="mt-1 flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400"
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
                                                        d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                                    />
                                                </svg>
                                                {{ crop.prices?.length || 0 }}
                                                price records
                                            </span>
                                            <span
                                                v-if="crop.unit"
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
                                                        d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                                    />
                                                </svg>
                                                Unit: {{ crop.unit }}
                                            </span>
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
                                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                                    />
                                                </svg>
                                                {{
                                                    new Set(
                                                        crop.prices?.map(
                                                            (p: any) =>
                                                                p.market,
                                                        ) || [],
                                                    ).size
                                                }}
                                                markets
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="ml-4 flex items-center gap-2">
                                <button
                                    class="rounded-lg p-2 text-gray-500 transition-transform duration-200 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700"
                                    :class="{
                                        'rotate-180': expandedCrops.includes(
                                            crop.id,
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

                    <!-- Price Records Content -->
                    <div
                        v-if="expandedCrops.includes(crop.id)"
                        class="border-t border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50"
                    >
                        <div class="p-5">
                            <div class="mb-4 flex items-center justify-between">
                                <h4
                                    class="text-sm font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                >
                                    Price Records
                                </h4>
                                <!-- Add Price Record button -->
                                <button
                                    @click="addPriceRecord(crop.id)"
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
                                    Add Price Record
                                </button>
                            </div>

                            <div
                                v-if="crop.prices && crop.prices.length > 0"
                                class="overflow-x-scroll rounded-lg border border-gray-200 dark:border-gray-700"
                            >
                                <!-- Price records Table -->
                                <table
                                    class="min-w-full divide-y divide-gray-200 dark:divide-gray-700"
                                >
                                    <thead class="bg-gray-100 dark:bg-gray-800">
                                        <tr>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase dark:text-gray-300"
                                            >
                                                Market
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase dark:text-gray-300"
                                            >
                                                Distributor
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase dark:text-gray-300"
                                            >
                                                Price (MKW)
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase dark:text-gray-300"
                                            >
                                                Last Updated
                                            </th>
                                            <th
                                                class="px-6 py-3 text-left text-xs font-medium tracking-wider text-gray-700 uppercase dark:text-gray-300"
                                            >
                                                Actions
                                            </th>
                                        </tr>
                                    </thead>
                                    <!-- Table contents -->
                                    <tbody
                                        class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800"
                                    >
                                        <tr
                                            v-for="(
                                                price, priceIndex
                                            ) in crop.prices"
                                            :key="price.id"
                                            class="hover:bg-gray-50 dark:hover:bg-gray-700/50"
                                        >
                                            <!-- Index and Name -->
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <div class="flex items-center">
                                                    <span
                                                        class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-gray-100 text-xs font-medium text-gray-700 dark:bg-gray-700 dark:text-gray-300"
                                                    >
                                                        {{ priceIndex + 1 }}
                                                    </span>
                                                    <span
                                                        class="ml-3 font-medium text-gray-900 dark:text-white"
                                                    >
                                                        {{ price.market }}
                                                    </span>
                                                </div>
                                            </td>
                                            <!-- Distributor/Supplier-->
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <span
                                                    class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-blue-700/10 ring-inset dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30"
                                                >
                                                    {{
                                                        price.buyers_suppliers
                                                            ?.name ||
                                                        'Local Farmers'
                                                    }}
                                                </span>
                                            </td>
                                            <!-- Price/Unit -->
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <span
                                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                                >
                                                    {{ price.price }}
                                                </span>
                                                <span
                                                    class="ml-1 text-sm text-gray-500 dark:text-gray-400"
                                                >
                                                    /{{ crop.unit }}
                                                </span>
                                            </td>
                                            <!-- Last Updated -->
                                            <td
                                                class="px-6 py-4 text-sm whitespace-nowrap text-gray-500 dark:text-gray-400"
                                            >
                                                {{
                                                    formatDate(
                                                        price.updated_at,
                                                        true,
                                                    )
                                                }}
                                            </td>
                                            <!-- Table Actions -->
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <div
                                                    class="flex items-center gap-2"
                                                >
                                                    <!-- Edit -->
                                                    <button
                                                        @click="
                                                            openViewPriceModal(
                                                                price,
                                                            )
                                                        "
                                                        class="rounded-md p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-600 dark:text-gray-500 dark:hover:bg-blue-900/30 dark:hover:text-blue-400"
                                                        title="Edit price"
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
                                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                            />
                                                        </svg>
                                                    </button>
                                                    <!-- Delete -->
                                                    <button
                                                        @click="
                                                            handlePriceDelete(
                                                                price,
                                                            )
                                                        "
                                                        class="rounded-md p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:text-gray-500 dark:hover:bg-red-900/30 dark:hover:text-red-400"
                                                        title="Delete price"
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
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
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
                                        d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                                    />
                                </svg>
                                <p
                                    class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                >
                                    No price records available
                                </p>
                                <button
                                    @click="addPriceRecord(crop.id)"
                                    class="mt-3 inline-flex items-center rounded-md bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50"
                                >
                                    Add first price record
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- <p>{{ prices }}</p> -->
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Modals -->
    <!-- Add Price Modal -->
    <div v-if="showAddPriceModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeAddPriceModal"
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
                            Add Price Record
                        </h3>
                        <button
                            @click="closeAddPriceModal"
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
                    <!-- Form Errors -->
                    <div
                        v-if="
                            creatingPrice.errors &&
                            Object.keys(creatingPrice.errors).length > 0
                        "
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
                                Please fix the errors in the form.
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Crop Selection -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Crop <span class="text-red-500">*</span></label
                            >
                            <select
                                v-model="creatingPrice.produce_id"
                                required
                                :disabled="creatingPrice.processing"
                                :class="[
                                    'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    creatingPrice.errors?.produce_id ||
                                    !creatingPrice.produce_id
                                        ? 'border-red-300 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-600',
                                ]"
                            >
                                <option value="" disabled>Select a crop</option>
                                <option
                                    v-for="crop in crops"
                                    :key="crop.id"
                                    :value="crop.id"
                                >
                                    {{ crop.name }} ({{ crop.unit }})
                                </option>
                            </select>
                            <div
                                v-if="
                                    creatingPrice.errors?.produce_id ||
                                    !creatingPrice.produce_id
                                "
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{
                                    creatingPrice.errors?.produce_id ||
                                    'Crop selection is required'
                                }}
                            </div>
                        </div>

                        <!-- Market -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Market
                                <span class="text-red-500">*</span></label
                            >
                            <select
                                v-model="creatingPrice.market"
                                required
                                :disabled="creatingPrice.processing"
                                :class="[
                                    'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    creatingPrice.errors?.market ||
                                    !creatingPrice.market.trim()
                                        ? 'border-red-300 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-600',
                                ]"
                            >
                                <option value="" disabled>
                                    Select a market
                                </option>
                                <option
                                    v-for="market in markets"
                                    :key="market.id"
                                    :value="market.market"
                                >
                                    {{ market.market }}
                                </option>
                            </select>
                            <div
                                v-if="
                                    creatingPrice.errors?.market ||
                                    !creatingPrice.market.trim()
                                "
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{
                                    creatingPrice.errors?.market ||
                                    'Market selection is required'
                                }}
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Select the market where the price was recorded
                            </p>
                        </div>

                        <!-- Distributor -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Distributor/Supplier</label
                            >
                            <select
                                v-model="creatingPrice.buyers_suppliers_id"
                                :disabled="creatingPrice.processing"
                                :class="[
                                    'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    creatingPrice.errors?.buyers_suppliers_id
                                        ? 'border-red-300 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-600',
                                ]"
                            >
                                <option :value="null">Local Farmers</option>
                                <option
                                    v-for="seller in suppliers"
                                    :key="seller.id"
                                    :value="seller.id"
                                >
                                    {{ seller.name }} ({{ seller.unit }})
                                </option>
                            </select>
                            <div
                                v-if="creatingPrice.errors?.buyers_suppliers_id"
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{ creatingPrice.errors.buyers_suppliers_id }}
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Leave empty or select "Local Farmers" for
                                general market price
                            </p>
                        </div>

                        <!-- Price -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Price (MKW)
                                <span class="text-red-500">*</span></label
                            >
                            <div class="relative">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4"
                                >
                                    <span
                                        class="text-gray-500 dark:text-gray-400"
                                        >MWK</span
                                    >
                                </div>
                                <input
                                    v-model="creatingPrice.price"
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    placeholder="0.00"
                                    required
                                    :disabled="creatingPrice.processing"
                                    :class="[
                                        'w-full rounded-lg border py-3 pr-4 pl-14 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        creatingPrice.errors?.price ||
                                        !creatingPrice.price
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                />
                            </div>
                            <div
                                v-if="
                                    creatingPrice.errors?.price ||
                                    !creatingPrice.price
                                "
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{
                                    creatingPrice.errors?.price ||
                                    'Price is required'
                                }}
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Price per unit in Malawian Kwacha
                            </p>
                        </div>

                        <!-- Date Recorded -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Date Recorded</label
                            >
                            <input
                                v-model="creatingPrice.price_date"
                                type="datetime-local"
                                :disabled="creatingPrice.processing"
                                :class="[
                                    'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    creatingPrice.errors?.price_date
                                        ? 'border-red-300 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-600',
                                ]"
                            />
                            <div
                                v-if="creatingPrice.errors?.price_date"
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{ creatingPrice.errors.price_date }}
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Leave empty to use current date and time
                            </p>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Additional Notes</label
                            >
                            <textarea
                                v-model="creatingPrice.notes"
                                rows="3"
                                placeholder="Any additional information about this price record..."
                                :disabled="creatingPrice.processing"
                                :class="[
                                    'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                    creatingPrice.errors?.notes
                                        ? 'border-red-300 dark:border-red-500'
                                        : 'border-gray-300 dark:border-gray-600',
                                ]"
                            ></textarea>
                            <div
                                v-if="creatingPrice.errors?.notes"
                                class="mt-1 text-sm text-red-600 dark:text-red-400"
                            >
                                {{ creatingPrice.errors.notes }}
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Optional notes about quality, quantity
                                available, or special conditions
                            </p>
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
                            @click="closeAddPriceModal"
                            :disabled="creatingPrice.processing"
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

                        <!-- Add button -->
                        <button
                            @click="submitAddPriceForm"
                            :disabled="
                                !isAddPriceFormValid || creatingPrice.processing
                            "
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="creatingPrice.processing">
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                ></div>
                                Adding...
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
                                Add Record
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Price Record View/Edit Modal -->
    <div v-if="showViewPriceModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeViewPriceModal"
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
                            Price Record Details
                        </h3>
                        <button
                            @click="closeViewPriceModal"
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
                    <!-- Loading State -->
                    <div
                        v-if="isFetchingPrice"
                        class="flex h-64 items-center justify-center"
                    >
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading price details...
                            </p>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="priceError"
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-red-100 p-3 dark:bg-red-900/20"
                        >
                            <svg
                                class="h-8 w-8 text-red-600 dark:text-red-400"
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
                        </div>
                        <p
                            class="mb-4 text-center text-red-700 dark:text-red-400"
                        >
                            {{ priceError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedPrice" class="space-y-6">
                        <!-- Record ID -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Record ID: {{ selectedPrice.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                Crop ID: {{ selectedPrice.produce_id }}
                            </span>
                        </div>

                        <!-- Crop Info -->
                        <div
                            class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                        >
                            <div class="flex items-center justify-between">
                                <div>
                                    <p
                                        class="text-lg font-semibold text-gray-900 dark:text-white"
                                    >
                                        {{
                                            prices.filter((crop: any) => {
                                                return (
                                                    crop.id ==
                                                    selectedPrice?.produce_id
                                                );
                                            })[0].name || 'Crop'
                                        }}
                                    </p>
                                    <p
                                        class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                                    >
                                        Unit:
                                        {{
                                            prices.filter((crop: any) => {
                                                return (
                                                    crop.id ==
                                                    selectedPrice?.produce_id
                                                );
                                            })[0].unit || 'unit'
                                        }}
                                    </p>
                                </div>
                                <span
                                    class="text-sm text-gray-500 dark:text-gray-400"
                                >
                                    Crop
                                </span>
                            </div>
                        </div>

                        <!-- Market -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Market</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedPrice.market }}
                                </p>
                            </div>
                            <div v-else>
                                <select
                                    v-model="editingPrice!.market"
                                    :disabled="isSavingPrice"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        editPriceForm.errors.market ||
                                        !editingPrice!.market?.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                >
                                    <option value="" disabled>
                                        Select a market
                                    </option>
                                    <option
                                        v-for="market in markets"
                                        :key="market.id"
                                        :value="market.market"
                                    >
                                        {{ market.market }}
                                    </option>
                                </select>
                                <div
                                    v-if="
                                        editPriceForm.errors.market ||
                                        !editingPrice!.market?.trim()
                                    "
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{
                                        editPriceForm.errors.market ||
                                        'Market selection is required'
                                    }}
                                </div>
                            </div>
                        </div>

                        <!-- Distributor -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Distributor/Supplier</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{
                                        selectedPrice.buyers_suppliers?.name ||
                                        'Local Farmers'
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <select
                                    v-model="editingPrice!.buyers_suppliers_id"
                                    placeholder="e.g., Local Farmers, Wholesaler, Retailer"
                                    :disabled="isSavingPrice"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        editPriceForm.errors.buyers_suppliers
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                >
                                    <option value="" disabled>
                                        Select a Supplier
                                    </option>
                                    <option
                                        v-for="supplier in suppliers"
                                        :key="supplier.id"
                                        :value="supplier.id"
                                    >
                                        {{ supplier.name }}
                                    </option>
                                </select>
                                <div
                                    v-if="editPriceForm.errors.buyers_suppliers"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ editPriceForm.errors.buyers_suppliers }}
                                </div>
                            </div>
                        </div>

                        <!-- Price -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Price (MKW)</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <div class="flex items-baseline gap-2">
                                    <p
                                        class="text-2xl font-bold text-gray-900 dark:text-white"
                                    >
                                        {{ selectedPrice.price }}
                                    </p>
                                    <span
                                        class="text-lg text-gray-600 dark:text-gray-400"
                                    >
                                        /{{
                                            prices.filter((crop: any) => {
                                                return (
                                                    crop.id ==
                                                    selectedPrice?.produce_id
                                                );
                                            })[0].unit || 'unit'
                                        }}
                                    </span>
                                </div>
                            </div>
                            <div v-else>
                                <div class="relative">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4"
                                    >
                                        <span
                                            class="text-gray-500 dark:text-gray-400"
                                            >MWK</span
                                        >
                                    </div>
                                    <input
                                        v-model="editingPrice.price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        required
                                        :disabled="isSavingPrice"
                                        :class="[
                                            'w-full rounded-lg border py-3 pr-4 pl-14 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                            editPriceForm.errors.price ||
                                            !editingPrice.price
                                                ? 'border-red-300 dark:border-red-500'
                                                : 'border-gray-300 dark:border-gray-600',
                                        ]"
                                    />
                                </div>
                                <div
                                    v-if="
                                        editPriceForm.errors.price ||
                                        !editingPrice.price
                                    "
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{
                                        editPriceForm.errors.price ||
                                        'Price is required'
                                    }}
                                </div>
                            </div>
                        </div>

                        <!-- Date Recorded -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Date Recorded</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <p class="text-gray-700 dark:text-gray-300">
                                    {{
                                        formatDate(
                                            selectedPrice?.price_date,
                                            true,
                                        )
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    readonly
                                    v-model="editingPrice!.price_date"
                                    type="date"
                                    :disabled="isSavingPrice"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        editPriceForm.errors.date_recorded
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                />
                                <div
                                    v-if="editPriceForm.errors.date_recorded"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ editPriceForm.errors.date_recorded }}
                                </div>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Additional Notes</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        selectedPrice.notes ||
                                        'No additional notes'
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="editingPrice.notes"
                                    rows="3"
                                    placeholder="Any additional information about this price record..."
                                    :disabled="isSavingPrice"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        editPriceForm.errors.notes
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                ></textarea>
                                <div
                                    v-if="editPriceForm.errors.notes"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ editPriceForm.errors.notes }}
                                </div>
                            </div>
                        </div>

                        <!-- Status -->
                        <!-- <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Status</label
                            >
                            <div
                                v-if="!editPriceMode"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div class="flex items-center gap-2">
                                    <div
                                        :class="[
                                            'h-2 w-2 rounded-full',
                                            selectedPrice.is_active
                                                ? 'bg-green-500'
                                                : 'bg-gray-400',
                                        ]"
                                    ></div>
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                    >
                                        {{
                                            selectedPrice.is_active
                                                ? `Active (MKW${selectedPrice.price})`
                                                : 'Inactive (Historical)'
                                        }}
                                    </span>
                                </div>
                            </div>
                            <div v-else class="space-y-3">
                                <label
                                    class="flex cursor-pointer items-center gap-3"
                                >
                                    <input
                                        type="radio"
                                        v-model="editingPrice.is_active"
                                        :value="true"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isSavingPrice"
                                    />
                                    <div class="flex items-center gap-2">
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Active</span
                                        >
                                        <span
                                            class="rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-400"
                                        >
                                            Current Price
                                        </span>
                                    </div>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center gap-3"
                                >
                                    <input
                                        type="radio"
                                        v-model="editingPrice.is_active"
                                        :value="false"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isSavingPrice"
                                    />
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                        >Inactive (Historical)</span
                                    >
                                </label>
                            </div>
                        </div> -->

                        <!-- Additional Info -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Created</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedPrice.created_at,
                                                false,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Last Updated</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedPrice.updated_at,
                                                true,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="editPriceMode && savePriceError"
                        class="mb-4 rounded-lg bg-red-50 p-3 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-4 w-4 text-red-600 dark:text-red-400"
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
                                {{ savePriceError }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="!editPriceMode && selectedPrice"
                            @click="handleDeletePrice(selectedPrice)"
                            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                        >
                            Delete Record
                        </button>
                        <div v-else></div>

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button -->
                            <button
                                v-if="!editPriceMode"
                                @click="enablePriceEditMode"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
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
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Edit
                            </button>
                            <button
                                v-else
                                @click="cancelPriceEditMode"
                                :disabled="isSavingPrice"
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

                            <!-- Save button (only in edit mode) -->
                            <button
                                v-if="editPriceMode"
                                @click="savePriceChanges"
                                :disabled="!hasPriceChanges || isSavingPrice"
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSavingPrice">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    Saving...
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
                                            d="M5 13l4 4L19 7"
                                        />
                                    </svg>
                                    Save Changes
                                </template>
                            </button>

                            <!-- Close button (only in view mode) -->
                            <button
                                v-if="!editPriceMode"
                                @click="closeViewPriceModal"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped lang="css">
p > span {
    color: royalblue;
}
.main-content,
.context-container {
    align-items: center;
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: center;
}
</style>
