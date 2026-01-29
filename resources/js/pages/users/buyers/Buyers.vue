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
const error = ref<string | null>('');
const prices = ref<Price[] | null>(null);
const expandedPriceListings = ref<number[]>([]);
//-> View/Edit Buyer-Supplier Modal
const showViewBuyerSupplierModal = ref(false);
const isFetchingBuyerSupplier = ref(false);
const isSavingBuyerSupplier = ref(false);
const isDeletingBuyerSupplier = ref(false);
const deletingBuyerSupplierMsg = ref('');
const editBuyerSupplierMode = ref(false);
const saveBuyerSupplierError = ref('');
const selectedBuyerSupplier = ref<any>(null);
const editingBuyerSupplier = ref<any>(null);
const originalBuyerSupplierData = ref({});

//loaders
const loadingMetrics = ref(false);
const loading = ref(false);

// modal
// Check if there are changes
const hasBuyerSupplierChanges = computed(() => {
    if (!selectedBuyerSupplier.value || !editingBuyerSupplier.value)
        return false;

    return (
        selectedBuyerSupplier.value.name !== editingBuyerSupplier.value.name ||
        selectedBuyerSupplier.value.description !==
            editingBuyerSupplier.value.description ||
        selectedBuyerSupplier.value.email !==
            editingBuyerSupplier.value.email ||
        selectedBuyerSupplier.value.contact !==
            editingBuyerSupplier.value.contact ||
        selectedBuyerSupplier.value.address !==
            editingBuyerSupplier.value.address ||
        selectedBuyerSupplier.value.type !== editingBuyerSupplier.value.type ||
        selectedBuyerSupplier.value.is_active !==
            editingBuyerSupplier.value.is_active
    );
});

// Open modal with buyer-supplier data
const openBuyerSupplierViewModal = async (buyerSupplierId: number) => {
    // console.log('Open Buyer/Supplier ID:', buyersSuppliers.value);//debug
    showViewBuyerSupplierModal.value = true;
    editBuyerSupplierMode.value = false;
    buyerSupplierError.value = '';
    saveBuyerSupplierError.value = '';
    selectedBuyerSupplier.value = null;
    editingBuyerSupplier.value = null;
    originalBuyerSupplierData.value = {};

    isFetchingBuyerSupplier.value = true;

    try {
        const { data } = await axios.get(
            `/api/buyer-suppliers/${buyerSupplierId}`,
        );
        selectedBuyerSupplier.value = data.data;
        editingBuyerSupplier.value = { ...data.data }; // Create a copy for editing

        // Store original data for change detection
        originalBuyerSupplierData.value = {
            name: editingBuyerSupplier.value.name,
            description: editingBuyerSupplier.value.description,
            email: editingBuyerSupplier.value.email,
            phone: editingBuyerSupplier.value.phone,
            location: editingBuyerSupplier.value.location,
            type: editingBuyerSupplier.value.type,
            is_active: editingBuyerSupplier.value.is_active,
        };
    } catch (error: any) {
        buyerSupplierError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to load buyer-supplier';
    } finally {
        isFetchingBuyerSupplier.value = false;
    }
};

// Close modal
const closeBuyerSupplierViewModal = () => {
    if (!isSavingBuyerSupplier.value) {
        showViewBuyerSupplierModal.value = false;
    }
};

// Enable edit mode
const enableBuyerSupplierEditMode = () => {
    editBuyerSupplierMode.value = true;
};

// Cancel edit mode
const cancelBuyerSupplierEditMode = () => {
    editBuyerSupplierMode.value = false;
    if (
        selectedBuyerSupplier.value &&
        Object.keys(originalBuyerSupplierData.value).length > 0
    ) {
        editingBuyerSupplier.value = { ...selectedBuyerSupplier.value };
        Object.keys(originalBuyerSupplierData.value).forEach((key) => {
            editingBuyerSupplier.value[key] =
                originalBuyerSupplierData.value[key];
        });
    }
    saveBuyerSupplierError.value = '';
};

const editBuyerSupplier = (buyerSupplier: any) => {
    // console.log('Edit Buyer/Supplier ID:', buyerSupplier);//debug
    //use angle brackets to get the id
    openBuyerSupplierViewModal(buyerSupplier); //pass the id to the modal
};

// Save changes
const saveBuyerSupplierChanges = async () => {
    if (
        !editingBuyerSupplier.value ||
        !hasBuyerSupplierChanges.value ||
        isSavingBuyerSupplier.value
    )
        return;

    isSavingBuyerSupplier.value = true;
    saveBuyerSupplierError.value = '';

    try {
        const { data } = await axios.put(
            `buyers-suppliers/${editingBuyerSupplier.value.id}`,
            {
                name: editingBuyerSupplier.value.name.trim(),
                // description: editingBuyerSupplier.value.description.trim(),
                // email: editingBuyerSupplier.value.email?.trim() || null,
                contact: editingBuyerSupplier.value.contact?.trim() || null,
                address: editingBuyerSupplier.value.address?.trim() || null,
                type: editingBuyerSupplier.value.type,
                updated_at: new Date().toISOString(),
                // is_active: editingBuyerSupplier.value.is_active, //not in db
            },
        );

        // Update selected buyer-supplier
        selectedBuyerSupplier.value = data.data;
        editingBuyerSupplier.value = { ...data.data };

        // Exit edit mode
        editBuyerSupplierMode.value = false;

        // Update original data
        originalBuyerSupplierData.value = {
            name: editingBuyerSupplier.value.name,
            description: editingBuyerSupplier.value.description,
            email: editingBuyerSupplier.value.email,
            contact: editingBuyerSupplier.value.contact,
            address: editingBuyerSupplier.value.address,
            type: editingBuyerSupplier.value.type,
            is_active: editingBuyerSupplier.value.is_active,
        };
    } catch (error: any) {
        saveBuyerSupplierError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.name?.[0] ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSavingBuyerSupplier.value = false;
    }
};

//delete
const handleDeleteBuyerSupplier = async (buyersSupplier: any) => {
    try {
        //some code
        if (
            confirm(
                `Are you sure you want to delete ${
                    buyersSuppliers.value.filter((bc: any) => {
                        return bc.id === buyersSupplier;
                    })[0].name
                }?`,
            )
        ) {
            // console.log('Deleting Buyer/Supplier ID:', buyersSupplier); //debug
            const { data } = await axios.delete(
                `buyers-suppliers/${buyersSupplier}`,
            );
            if (data.status === 'success') {
                confirm(`${data.message}`);
                //remove from local array
                buyersSuppliers.value = buyersSuppliers.value.filter(
                    (bs: any) => bs.id !== buyersSupplier,
                );
            }
        }
    } catch (error: any) {
        //throws some warnings
        if (error.response.data.message) {
            error.value = error.response.data.message;
        }
        console.warn(error.response.data.message);
    }
};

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
        // console.log('Buyers-Suppliers:', buyersSuppliers.value);use this line for debugging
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

// Modal state
const showAddBuyerSupplierModal = ref(false);
const isCreatingBuyerSupplier = ref(false);
const isGettingLocation = ref(false);
const buyerSupplierError = ref('');

// Buyer-Supplier form data with coordinates
const newBuyerSupplier = reactive({
    type: '', // 'buyer', 'supplier', or 'both'
    name: '',
    description: '',
    email: '',
    phone: '',
    location: '', // Text location/address
    latitude: null as number | null,
    longitude: null as number | null,
    is_active: true,
});

// Form validation
const isBuyerSupplierFormValid = computed(() => {
    return (
        newBuyerSupplier.type.trim() &&
        ['buyer', 'supplier', 'both'].includes(newBuyerSupplier.type) &&
        newBuyerSupplier.name.trim() &&
        newBuyerSupplier.description.trim()
    );
});

// Validate coordinates if provided
const hasValidCoordinates = computed(() => {
    if (
        newBuyerSupplier.latitude === null &&
        newBuyerSupplier.longitude === null
    ) {
        return true; // Both null is okay (optional)
    }

    const lat = newBuyerSupplier.latitude;
    const lng = newBuyerSupplier.longitude;

    // If one is provided, both must be provided
    if ((lat !== null && lng === null) || (lat === null && lng !== null)) {
        return false;
    }

    // Validate ranges
    if (lat !== null && (lat < -90 || lat > 90)) {
        return false;
    }

    if (lng !== null && (lng < -180 || lng > 180)) {
        return false;
    }

    return true;
});

// Get current location using browser geolocation
const getCurrentLocation = () => {
    if (!navigator.geolocation) {
        buyerSupplierError.value =
            'Geolocation is not supported by your browser';
        return;
    }

    isGettingLocation.value = true;
    buyerSupplierError.value = '';

    navigator.geolocation.getCurrentPosition(
        (position) => {
            newBuyerSupplier.latitude = parseFloat(
                position.coords.latitude.toFixed(6),
            );
            newBuyerSupplier.longitude = parseFloat(
                position.coords.longitude.toFixed(6),
            );
            isGettingLocation.value = false;

            // Optionally reverse geocode to get location name
            // reverseGeocode(position.coords.latitude, position.coords.longitude)
        },
        (error) => {
            isGettingLocation.value = false;
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    buyerSupplierError.value =
                        'Location access denied. Please enable location services.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    buyerSupplierError.value =
                        'Location information is unavailable.';
                    break;
                case error.TIMEOUT:
                    buyerSupplierError.value = 'Location request timed out.';
                    break;
                default:
                    buyerSupplierError.value = 'Unable to get your location.';
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0,
        },
    );
};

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
    newBuyerSupplier.latitude = null;
    newBuyerSupplier.longitude = null;
    newBuyerSupplier.is_active = true;
};

// Get type display label
const getTypeLabel = (type: string) => {
    const labels: Record<string, string> = {
        buyer: 'Buyer',
        supplier: 'Supplier',
        both: 'Both (Buyer & Supplier)',
    };
    return labels[type] || type;
};

// Get type badge class
const getTypeBadgeClass = (type: string) => {
    const classes: Record<string, string> = {
        buyer: 'bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-400',
        supplier:
            'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-400',
        both: 'bg-purple-100 text-purple-800 dark:bg-purple-900/30 dark:text-purple-400',
    };
    return (
        classes[type] ||
        'bg-gray-100 text-gray-800 dark:bg-gray-900/30 dark:text-gray-400'
    );
};

// Create buyer-supplier function
const createBuyerSupplier = async () => {
    if (!isBuyerSupplierFormValid.value) return;

    // Validate coordinates
    if (!hasValidCoordinates.value) {
        buyerSupplierError.value =
            'Please provide valid coordinates or leave both fields empty';
        return;
    }

    isCreatingBuyerSupplier.value = true;
    buyerSupplierError.value = '';

    try {
        // Prepare buyer-supplier data
        const buyerSupplierData = {
            type: newBuyerSupplier.type,
            name: newBuyerSupplier.name.trim(),
            description: newBuyerSupplier.description.trim(),
            email: newBuyerSupplier.email.trim() || null,
            contact: newBuyerSupplier.phone.trim() || null,
            address: newBuyerSupplier.location.trim() || null,
            latitude: newBuyerSupplier.latitude,
            longitude: newBuyerSupplier.longitude,
            is_active: newBuyerSupplier.is_active,
            created_at: new Date().toISOString(),
            updated_at: new Date().toISOString(),
        };

        console.log('Creating buyer-supplier:', buyerSupplierData);
        const { data } = await axios.post(
            'buyers-suppliers',
            buyerSupplierData,
        );

        if (data.success || data.data) {
            // Add to local array if needed
            buyersSuppliers.value.push(data.data);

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
        showAddBuyerSupplierModal.value = false;
    }
};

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
                                    <!-- main buyer-suppliers actions -->
                                    <div class="ml-4 flex items-center gap-2">
                                        <!-- edit buyer-suppliers action button -->
                                        <button
                                            @click.stop="
                                                () =>
                                                    editBuyerSupplier(
                                                        buyer_supplier['id'],
                                                    )
                                            "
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
                                            @click.stop="
                                                () =>
                                                    handleDeleteBuyerSupplier(
                                                        buyer_supplier.id,
                                                    )
                                            "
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
    <!-- Consider company email and a description field? -->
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
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <!-- Buyer Option -->
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-blue-300 bg-blue-50 dark:border-blue-600 dark:bg-blue-900/20':
                                            newBuyerSupplier.type === 'buyer',
                                    }"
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
                                                Purchases produce
                                            </p>
                                        </div>
                                    </div>
                                </label>

                                <!-- Supplier Option -->
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-green-300 bg-green-50 dark:border-green-600 dark:bg-green-900/20':
                                            newBuyerSupplier.type ===
                                            'supplier',
                                    }"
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
                                                Sells produce
                                            </p>
                                        </div>
                                    </div>
                                </label>

                                <!-- Both Option -->
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-purple-300 bg-purple-50 dark:border-purple-600 dark:bg-purple-900/20':
                                            newBuyerSupplier.type === 'both',
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.type"
                                        value="both"
                                        class="h-4 w-4 border-gray-300 text-purple-600 focus:ring-2 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-purple-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-full bg-purple-100 p-2 dark:bg-purple-900/30"
                                        >
                                            <svg
                                                class="h-5 w-5 text-purple-600 dark:text-purple-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"
                                                />
                                            </svg>
                                        </div>
                                        <div>
                                            <span
                                                class="font-medium text-gray-900 dark:text-white"
                                                >Both</span
                                            >
                                            <p
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                Buys & sells produce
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
                            <p
                                class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Select the role this entity plays in the
                                marketplace
                            </p>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                for="buyerSupplierName"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Name / Business Name
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="buyerSupplierName"
                                    v-model="newBuyerSupplier.name"
                                    type="text"
                                    placeholder="e.g., John Doe, Fresh Produce Co., Market Vendor"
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
                                Description / Business Details
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <textarea
                                    id="buyerSupplierDescription"
                                    v-model="newBuyerSupplier.description"
                                    rows="3"
                                    placeholder="Describe the business, products, or services..."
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
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Include business type, specialization, or
                                    any relevant details
                                </p>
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
                                <div class="relative">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                    >
                                        <svg
                                            class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                            />
                                        </svg>
                                    </div>
                                    <input
                                        id="buyerSupplierEmail"
                                        v-model="newBuyerSupplier.email"
                                        type="email"
                                        placeholder="email@example.com"
                                        class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                </div>
                            </div>
                            <div>
                                <label
                                    for="buyerSupplierPhone"
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Phone Number
                                </label>
                                <div class="relative">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                    >
                                        <svg
                                            class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                            />
                                        </svg>
                                    </div>
                                    <input
                                        id="buyerSupplierPhone"
                                        v-model="newBuyerSupplier.phone"
                                        type="tel"
                                        placeholder="+265 XXX XXX XXX"
                                        class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Location Text (Optional) -->
                        <div>
                            <label
                                for="buyerSupplierLocation"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Location / Address (Optional)
                            </label>
                            <div class="relative">
                                <div
                                    class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                >
                                    <svg
                                        class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                        />
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                        />
                                    </svg>
                                </div>
                                <input
                                    id="buyerSupplierLocation"
                                    v-model="newBuyerSupplier.location"
                                    type="text"
                                    placeholder="e.g., Lilongwe Main Market, Blantyre City"
                                    class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isCreatingBuyerSupplier"
                                />
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Primary business location or area of operation
                            </p>
                        </div>

                        <!-- Coordinates Section -->
                        <div
                            class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-900/30"
                        >
                            <div class="mb-3 flex items-center gap-2">
                                <svg
                                    class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"
                                    />
                                </svg>
                                <span
                                    class="text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >Geographic Coordinates</span
                                >
                                <span
                                    class="ml-auto rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600 dark:bg-gray-800 dark:text-gray-400"
                                    >Optional</span
                                >
                            </div>

                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <!-- Latitude -->
                                <div>
                                    <label
                                        for="buyerSupplierLatitude"
                                        class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >
                                        Latitude
                                    </label>
                                    <div class="relative">
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        >
                                            <span
                                                class="text-sm text-gray-500 dark:text-gray-400"
                                                >°</span
                                            >
                                        </div>
                                        <input
                                            id="buyerSupplierLatitude"
                                            v-model="newBuyerSupplier.latitude"
                                            type="number"
                                            step="0.000001"
                                            min="-90"
                                            max="90"
                                            placeholder="e.g., -13.9626"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                            :disabled="isCreatingBuyerSupplier"
                                        />
                                    </div>
                                    <p
                                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        Range: -90° to 90° (e.g., -13.9626 for
                                        Lilongwe)
                                    </p>
                                </div>

                                <!-- Longitude -->
                                <div>
                                    <label
                                        for="buyerSupplierLongitude"
                                        class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >
                                        Longitude
                                    </label>
                                    <div class="relative">
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        >
                                            <span
                                                class="text-sm text-gray-500 dark:text-gray-400"
                                                >°</span
                                            >
                                        </div>
                                        <input
                                            id="buyerSupplierLongitude"
                                            v-model="newBuyerSupplier.longitude"
                                            type="number"
                                            step="0.000001"
                                            min="-180"
                                            max="180"
                                            placeholder="e.g., 33.7741"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                            :disabled="isCreatingBuyerSupplier"
                                        />
                                    </div>
                                    <p
                                        class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        Range: -180° to 180° (e.g., 33.7741 for
                                        Lilongwe)
                                    </p>
                                </div>
                            </div>

                            <!-- Get Current Location Button -->
                            <div class="mt-4">
                                <button
                                    type="button"
                                    @click="getCurrentLocation"
                                    :disabled="
                                        isCreatingBuyerSupplier ||
                                        isGettingLocation
                                    "
                                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 dark:hover:bg-gray-600"
                                >
                                    <template v-if="isGettingLocation">
                                        <div
                                            class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-gray-400 border-t-transparent"
                                        ></div>
                                        Getting location...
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
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                        </svg>
                                        Use Current Location
                                    </template>
                                </button>
                                <p
                                    class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Note: Coordinates are optional but useful
                                    for map integration
                                </p>
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-green-300 bg-green-50 dark:border-green-600 dark:bg-green-900/20':
                                            newBuyerSupplier.is_active,
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.is_active"
                                        :value="true"
                                        class="h-4 w-4 border-gray-300 text-green-600 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-green-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="h-2 w-2 rounded-full bg-green-500"
                                        ></div>
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Active</span
                                        >
                                    </div>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-gray-300 bg-gray-100 dark:border-gray-600 dark:bg-gray-700':
                                            !newBuyerSupplier.is_active,
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="newBuyerSupplier.is_active"
                                        :value="false"
                                        class="h-4 w-4 border-gray-300 text-gray-600 focus:ring-2 focus:ring-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-gray-500"
                                        :disabled="isCreatingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="h-2 w-2 rounded-full bg-gray-400"
                                        ></div>
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Inactive</span
                                        >
                                    </div>
                                </label>
                            </div>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Active entities appear in marketplace listings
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

    <!-- View/Edit Buyer-Supplier Modal -->
    <div
        v-if="showViewBuyerSupplierModal"
        class="fixed inset-0 z-50 overflow-y-auto"
    >
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeBuyerSupplierViewModal"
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
                            Buyer-Supplier Details
                        </h3>
                        <button
                            @click="closeBuyerSupplierViewModal"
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
                        v-if="isFetchingBuyerSupplier"
                        class="flex h-64 items-center justify-center"
                    >
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading buyer-supplier details...
                            </p>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="buyerSupplierError"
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
                            {{ buyerSupplierError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedBuyerSupplier" class="space-y-6">
                        <!-- Buyer-Supplier ID -->
                        <div class="flex flex-wrap items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                ID: {{ selectedBuyerSupplier.id }}
                            </span>
                            <span
                                :class="[
                                    'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium',
                                    getTypeBadgeClass(
                                        selectedBuyerSupplier.type,
                                    ),
                                ]"
                            >
                                {{ getTypeLabel(selectedBuyerSupplier.type) }}
                            </span>
                            <span
                                v-if="
                                    selectedBuyerSupplier.produce_prices &&
                                    selectedBuyerSupplier.produce_prices
                                        .length > 0
                                "
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                {{
                                    selectedBuyerSupplier.produce_prices.length
                                }}
                                Market Listings
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Name</label
                            >
                            <div
                                v-if="!editBuyerSupplierMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedBuyerSupplier.name }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingBuyerSupplier!.name"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingBuyerSupplier"
                                />
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Description</label
                            >
                            <div
                                v-if="!editBuyerSupplierMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{ selectedBuyerSupplier.description }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="editingBuyerSupplier!.description"
                                    rows="3"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-base transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingBuyerSupplier"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Email -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Email Address</label
                                >
                                <div
                                    v-if="!editBuyerSupplierMode"
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <div class="flex items-center gap-2">
                                        <svg
                                            class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                            />
                                        </svg>
                                        <p
                                            class="text-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                selectedBuyerSupplier.email ||
                                                'Not provided'
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <div v-else>
                                    <div class="relative">
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        >
                                            <svg
                                                class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 8l7.89 4.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"
                                                />
                                            </svg>
                                        </div>
                                        <input
                                            v-model="
                                                editingBuyerSupplier!.email
                                            "
                                            type="email"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                            :disabled="isSavingBuyerSupplier"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Phone -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Phone Number</label
                                >
                                <div
                                    v-if="!editBuyerSupplierMode"
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <div class="flex items-center gap-2">
                                        <svg
                                            class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                            />
                                        </svg>
                                        <p
                                            class="text-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                selectedBuyerSupplier.contact ||
                                                'Not provided'
                                            }}
                                        </p>
                                    </div>
                                </div>
                                <div v-else>
                                    <div class="relative">
                                        <div
                                            class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                        >
                                            <svg
                                                class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                                />
                                            </svg>
                                        </div>
                                        <input
                                            v-model="
                                                editingBuyerSupplier!.contact
                                            "
                                            type="tel"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                            :disabled="isSavingBuyerSupplier"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Location -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Location / Address</label
                            >
                            <div
                                v-if="!editBuyerSupplierMode"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div class="flex items-center gap-2">
                                    <svg
                                        class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                        />
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                        />
                                    </svg>
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            selectedBuyerSupplier.address ||
                                            'Not provided'
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div v-else>
                                <div class="relative">
                                    <div
                                        class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3"
                                    >
                                        <svg
                                            class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                            />
                                        </svg>
                                    </div>
                                    <input
                                        v-model="editingBuyerSupplier!.address"
                                        type="text"
                                        class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isSavingBuyerSupplier"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Coordinates -->
                        <div
                            v-if="
                                selectedBuyerSupplier.latitude &&
                                selectedBuyerSupplier.longitude
                            "
                        >
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Coordinates</label
                            >
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <div
                                        class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                    >
                                        <div class="flex items-center gap-2">
                                            <svg
                                                class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"
                                                />
                                            </svg>
                                            <p
                                                class="text-gray-700 dark:text-gray-300"
                                            >
                                                Latitude:
                                                {{
                                                    selectedBuyerSupplier.latitude
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div>
                                    <div
                                        class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                    >
                                        <div class="flex items-center gap-2">
                                            <svg
                                                class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"
                                                />
                                            </svg>
                                            <p
                                                class="text-gray-700 dark:text-gray-300"
                                            >
                                                Longitude:
                                                {{
                                                    selectedBuyerSupplier.longitude
                                                }}
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Type Selection (Edit Mode Only) -->
                        <div v-if="editBuyerSupplierMode">
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Type</label
                            >
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-blue-300 bg-blue-50 dark:border-blue-600 dark:bg-blue-900/20':
                                            editingBuyerSupplier!.type ===
                                            'buyer',
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="editingBuyerSupplier!.type"
                                        value="buyer"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="isSavingBuyerSupplier"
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
                                                Purchases produce
                                            </p>
                                        </div>
                                    </div>
                                </label>

                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-green-300 bg-green-50 dark:border-green-600 dark:bg-green-900/20':
                                            editingBuyerSupplier!.type ===
                                            'supplier',
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="editingBuyerSupplier!.type"
                                        value="supplier"
                                        class="h-4 w-4 border-gray-300 text-green-600 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-green-500"
                                        :disabled="isSavingBuyerSupplier"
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
                                                Sells produce
                                            </p>
                                        </div>
                                    </div>
                                </label>

                                <label
                                    class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-4 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-purple-300 bg-purple-50 dark:border-purple-600 dark:bg-purple-900/20':
                                            editingBuyerSupplier!.type ===
                                            'both',
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="editingBuyerSupplier!.type"
                                        value="both"
                                        class="h-4 w-4 border-gray-300 text-purple-600 focus:ring-2 focus:ring-purple-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-purple-500"
                                        :disabled="isSavingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-full bg-purple-100 p-2 dark:bg-purple-900/30"
                                        >
                                            <svg
                                                class="h-5 w-5 text-purple-600 dark:text-purple-400"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"
                                                />
                                            </svg>
                                        </div>
                                        <div>
                                            <span
                                                class="font-medium text-gray-900 dark:text-white"
                                                >Both</span
                                            >
                                            <p
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                Buys & sells produce
                                            </p>
                                        </div>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Status</label
                            >
                            <div
                                v-if="!editBuyerSupplierMode"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div class="flex items-center gap-2">
                                    <div
                                        :class="[
                                            'h-2 w-2 rounded-full',
                                            selectedBuyerSupplier.is_active
                                                ? 'bg-green-500'
                                                : 'bg-gray-400',
                                        ]"
                                    ></div>
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                    >
                                        {{
                                            selectedBuyerSupplier.is_active
                                                ? 'Active'
                                                : 'Inactive'
                                        }}
                                    </span>
                                    <span
                                        v-if="selectedBuyerSupplier.is_active"
                                        class="ml-2 rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/30 dark:text-green-400"
                                    >
                                        Currently Operating
                                    </span>
                                </div>
                            </div>
                            <div v-else class="grid grid-cols-2 gap-3">
                                <label
                                    class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-green-300 bg-green-50 dark:border-green-600 dark:bg-green-900/20':
                                            editingBuyerSupplier!.is_active,
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="
                                            editingBuyerSupplier!.is_active
                                        "
                                        :value="true"
                                        class="h-4 w-4 border-gray-300 text-green-600 focus:ring-2 focus:ring-green-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-green-500"
                                        :disabled="isSavingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="h-2 w-2 rounded-full bg-green-500"
                                        ></div>
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Active</span
                                        >
                                    </div>
                                </label>
                                <label
                                    class="flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-gray-200 p-3 hover:bg-gray-50 dark:border-gray-700 dark:hover:bg-gray-700/50"
                                    :class="{
                                        'border-gray-300 bg-gray-100 dark:border-gray-600 dark:bg-gray-700':
                                            !editingBuyerSupplier!.is_active,
                                    }"
                                >
                                    <input
                                        type="radio"
                                        v-model="
                                            editingBuyerSupplier!.is_active
                                        "
                                        :value="false"
                                        class="h-4 w-4 border-gray-300 text-gray-600 focus:ring-2 focus:ring-gray-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-gray-500"
                                        :disabled="isSavingBuyerSupplier"
                                    />
                                    <div class="flex items-center gap-2">
                                        <div
                                            class="h-2 w-2 rounded-full bg-gray-400"
                                        ></div>
                                        <span
                                            class="font-medium text-gray-900 dark:text-white"
                                            >Inactive</span
                                        >
                                    </div>
                                </label>
                            </div>
                        </div>

                        <!-- Market Listings (View Mode Only) -->
                        <div
                            v-if="
                                !editBuyerSupplierMode &&
                                selectedBuyerSupplier.produce_prices &&
                                selectedBuyerSupplier.produce_prices.length > 0
                            "
                        >
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Market Price Listings
                            </label>
                            <div
                                class="max-h-60 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div
                                    v-for="price in selectedBuyerSupplier.produce_prices"
                                    :key="price.id"
                                    class="flex items-center justify-between rounded-lg bg-gray-50 p-3 hover:bg-gray-100 dark:bg-gray-700/50 dark:hover:bg-gray-700"
                                >
                                    <div>
                                        <p
                                            class="font-medium text-gray-900 dark:text-white"
                                        >
                                            {{ price.market }}
                                        </p>
                                        <div
                                            class="mt-1 flex flex-wrap gap-2 text-xs text-gray-500 dark:text-gray-400"
                                        >
                                            <span
                                                class="rounded bg-blue-100 px-2 py-0.5 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"
                                            >
                                                Price: {{ price.price }}
                                            </span>
                                            <span
                                                class="rounded bg-gray-100 px-2 py-0.5 dark:bg-gray-700"
                                            >
                                                Created:
                                                {{
                                                    formatDate(price.created_at)
                                                }}
                                            </span>
                                        </div>
                                    </div>
                                    <span class="text-xs text-gray-400">
                                        ID: {{ price.id }}
                                    </span>
                                </div>
                            </div>
                        </div>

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
                                                selectedBuyerSupplier.created_at,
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
                                                selectedBuyerSupplier.updated_at,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Buyer-Supplier Selected -->
                    <div
                        v-else
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-gray-100 p-4 dark:bg-gray-700"
                        >
                            <svg
                                class="h-10 w-10 text-gray-400 dark:text-gray-500"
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
                        </div>
                        <p class="text-gray-600 dark:text-gray-400">
                            No buyer-supplier selected
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="editBuyerSupplierMode && saveBuyerSupplierError"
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
                                {{ saveBuyerSupplierError }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="
                                !editBuyerSupplierMode && selectedBuyerSupplier
                            "
                            @click="
                                handleDeleteBuyerSupplier(selectedBuyerSupplier)
                            "
                            :disabled="
                                selectedBuyerSupplier.produce_prices &&
                                selectedBuyerSupplier.produce_prices.length > 0
                            "
                            class="rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                            :class="
                                selectedBuyerSupplier.produce_prices &&
                                selectedBuyerSupplier.produce_prices.length > 0
                                    ? 'cursor-not-allowed bg-gray-300 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                    : 'bg-red-600 text-white hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800'
                            "
                        >
                            Delete Buyer-Supplier
                            <span
                                v-if="
                                    selectedBuyerSupplier.produce_prices &&
                                    selectedBuyerSupplier.produce_prices
                                        .length > 0
                                "
                                class="ml-2 text-xs"
                            >
                                ({{
                                    selectedBuyerSupplier.produce_prices.length
                                }}
                                listings exist)
                            </span>
                        </button>
                        <div v-else></div>
                        <!-- Empty div for spacing -->

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button -->
                            <button
                                v-if="!editBuyerSupplierMode"
                                @click="enableBuyerSupplierEditMode"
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
                                @click="cancelBuyerSupplierEditMode"
                                :disabled="isSavingBuyerSupplier"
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
                                v-if="editBuyerSupplierMode"
                                @click="saveBuyerSupplierChanges"
                                :disabled="
                                    !hasBuyerSupplierChanges ||
                                    isSavingBuyerSupplier
                                "
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSavingBuyerSupplier">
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
                                v-if="!editBuyerSupplierMode"
                                @click="closeBuyerSupplierViewModal"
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
