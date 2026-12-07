<script setup lang="ts">
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { addErrorToast, addSuccessToast } from '@/lib/toasts';
import { dashboard } from '@/routes';
import { Price, type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ArrowRightLeftIcon,
    BookOpenIcon,
    BoxIcon,
    CheckIcon,
    ChevronDownIcon,
    ChevronsLeftRightIcon,
    CuboidIcon,
    EyeIcon,
    FileWarningIcon,
    FolderTreeIcon,
    LucideFileWarning,
    Mail,
    MapIcon,
    MapPinIcon,
    PenSquareIcon,
    PhoneIcon,
    PlusIcon,
    ShoppingBagIcon,
    Trash2Icon,
    XIcon,
} from 'lucide-vue-next';
import { computed, onMounted, reactive, ref, watch } from 'vue';

type BuyerSupplierType = 'buyer' | 'supplier' | 'both';
type SortKey = 'name' | 'type' | 'listings';

interface BuyerSupplier {
    id: number;
    name: string;
    type: BuyerSupplierType | string;
    description?: string | null;
    email?: string | null;
    contact?: string | null;
    phone?: string | null;
    address?: string | null;
    location?: string | null;
    latitude?: number | null;
    longitude?: number | null;
    is_active?: boolean;
    produce_prices?: Price[];
    [key: string]: any;
}

interface BuyerSupplierForm {
    id?: number;
    type: BuyerSupplierType | string;
    name: string;
    description: string;
    email: string;
    contact: string;
    address: string;
    is_active: boolean;
    [key: string]: any;
}

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'FarmLink Admin', href: dashboard().url },
    { title: 'Users', href: dashboard().url },
    { title: 'Buyers-Suppliers', href: dashboard().url },
];

// Listing and dashboard state
const buyersSuppliers = ref<BuyerSupplier[]>([]);
const prices = ref<Price[]>([]);
const marketPricesCount = ref(0);
const expandedPriceListings = ref<number[]>([]);
const tableSearch = ref('');
const tablePage = ref(1);
const tablePageSize = ref(10);
const tableSortKey = ref<SortKey>('name');
const tableSortDirection = ref<'asc' | 'desc'>('asc');
const loading = ref(false);
const loadingMetrics = ref(true);
const error = ref<string | null>(null);

// View and edit modal state
const showViewBuyerSupplierModal = ref(false);
const isFetchingBuyerSupplier = ref(false);
const isSavingBuyerSupplier = ref(false);
const isDeletingBuyerSupplier = ref(false);
const editBuyerSupplierMode = ref(false);
const buyerSupplierError = ref('');
const saveBuyerSupplierError = ref('');
const selectedBuyerSupplier = ref<BuyerSupplier | null>(null);
const editingBuyerSupplier = ref<BuyerSupplierForm | null>(null);

// Create modal state
const showAddBuyerSupplierModal = ref(false);
const isCreatingBuyerSupplier = ref(false);
const isGettingLocation = ref(false);

const newBuyerSupplier = reactive({
    type: '' as BuyerSupplierType | '',
    name: '',
    description: '',
    email: '',
    phone: '',
    location: '',
    latitude: null as number | null,
    longitude: null as number | null,
    is_active: true,
});

const hasBuyerSupplierChanges = computed(() => {
    if (!selectedBuyerSupplier.value || !editingBuyerSupplier.value)
        return false;

    const fields: (keyof BuyerSupplierForm)[] = [
        'name',
        'description',
        'email',
        'contact',
        'address',
        'type',
        'is_active',
    ];

    return fields.some((field) => {
        const selected = selectedBuyerSupplier.value!;
        const originalValue =
            field === 'contact'
                ? (selected.contact ?? selected.phone ?? '')
                : field === 'address'
                  ? (selected.address ?? selected.location ?? '')
                  : (selected[field as keyof BuyerSupplier] ?? '');
        const editedValue = editingBuyerSupplier.value?.[field] ?? '';
        return originalValue !== editedValue;
    });
});

const isBuyerSupplierFormValid = computed(() =>
    Boolean(
        newBuyerSupplier.type &&
            ['buyer', 'supplier', 'both'].includes(newBuyerSupplier.type) &&
            newBuyerSupplier.name.trim() &&
            newBuyerSupplier.description.trim(),
    ),
);

const hasValidCoordinates = computed(() => {
    const { latitude, longitude } = newBuyerSupplier;
    if (latitude === null && longitude === null) return true;
    if (latitude === null || longitude === null) return false;
    return (
        latitude >= -90 &&
        latitude <= 90 &&
        longitude >= -180 &&
        longitude <= 180
    );
});

const getErrorMessage = (exception: unknown, fallback: string): string => {
    if (axios.isAxiosError(exception)) {
        const responseMessage = exception.response?.data?.message;
        const validationErrors = exception.response?.data?.errors;
        const firstValidationError = validationErrors
            ? Object.values(validationErrors).flat()[0]
            : null;
        return String(
            firstValidationError ||
                responseMessage ||
                exception.message ||
                fallback,
        );
    }
    return exception instanceof Error ? exception.message : fallback;
};

const getTypeLabel = (type: string) => {
    const labels: Record<string, string> = {
        buyer: 'Buyer',
        supplier: 'Supplier',
        both: 'Buyer & Supplier',
    };
    return labels[type] || type || 'Not specified';
};

const getTypeBadgeClass = (type: string) => {
    const classes: Record<string, string> = {
        buyer: 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-200 dark:bg-blue-900/30 dark:text-blue-300 dark:ring-blue-800',
        supplier:
            'bg-emerald-50 text-emerald-700 ring-1 ring-inset ring-emerald-200 dark:bg-emerald-900/30 dark:text-emerald-300 dark:ring-emerald-800',
        both: 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-200 dark:bg-violet-900/30 dark:text-violet-300 dark:ring-violet-800',
    };
    return (
        classes[type] ||
        'bg-gray-100 text-gray-700 ring-1 ring-inset ring-gray-200 dark:bg-gray-800 dark:text-gray-300 dark:ring-gray-700'
    );
};

// Search, sorting and pagination are derived from the original collection.
const filteredBuyerSuppliers = computed(() => {
    const query = tableSearch.value.trim().toLowerCase();
    const filtered = buyersSuppliers.value.filter((item) => {
        if (!query) return true;
        return [
            item.name,
            item.description,
            item.type,
            item.contact,
            item.phone,
            item.address,
            item.location,
            item.email,
        ].some((value) =>
            String(value ?? '')
                .toLowerCase()
                .includes(query),
        );
    });

    return [...filtered].sort((a, b) => {
        const aValue =
            tableSortKey.value === 'listings'
                ? (a.produce_prices?.length ?? 0)
                : String(a[tableSortKey.value] ?? '').toLowerCase();
        const bValue =
            tableSortKey.value === 'listings'
                ? (b.produce_prices?.length ?? 0)
                : String(b[tableSortKey.value] ?? '').toLowerCase();
        const comparison =
            typeof aValue === 'number' && typeof bValue === 'number'
                ? aValue - bValue
                : String(aValue).localeCompare(String(bValue));
        return tableSortDirection.value === 'asc' ? comparison : -comparison;
    });
});

const tablePageCount = computed(() =>
    Math.max(
        1,
        Math.ceil(filteredBuyerSuppliers.value.length / tablePageSize.value),
    ),
);

const paginatedBuyerSuppliers = computed(() => {
    const start = (tablePage.value - 1) * tablePageSize.value;
    return filteredBuyerSuppliers.value.slice(
        start,
        start + tablePageSize.value,
    );
});

const tableRangeStart = computed(() =>
    filteredBuyerSuppliers.value.length
        ? (tablePage.value - 1) * tablePageSize.value + 1
        : 0,
);
const tableRangeEnd = computed(() =>
    Math.min(
        tablePage.value * tablePageSize.value,
        filteredBuyerSuppliers.value.length,
    ),
);

const setTableSort = (key: SortKey) => {
    if (tableSortKey.value === key) {
        tableSortDirection.value =
            tableSortDirection.value === 'asc' ? 'desc' : 'asc';
        return;
    }
    tableSortKey.value = key;
    tableSortDirection.value = 'asc';
};

watch([tableSearch, tablePageSize], () => {
    tablePage.value = 1;
});
watch(tablePageCount, (count) => {
    if (tablePage.value > count) tablePage.value = count;
});

const fetchBuyersSuppliers = async () => {
    loading.value = true;
    error.value = null;
    try {
        const { data } = await axios.get('/buyers-suppliers/all');
        const records = Array.isArray(data) ? data : (data?.data ?? []);
        buyersSuppliers.value = Array.isArray(records) ? records : [];
    } catch (exception) {
        error.value = getErrorMessage(
            exception,
            'Unable to load buyers and suppliers.',
        );
        console.error('Error fetching buyers-suppliers:', exception);
    } finally {
        loading.value = false;
    }
};

const fetchPrices = async () => {
    loadingMetrics.value = true;
    try {
        const { data } = await axios.get('/api/market-prices');
        const records = Array.isArray(data) ? data : (data?.data ?? []);
        const allPrices = Array.isArray(records)
            ? records.flatMap((record: any) =>
                  Array.isArray(record?.prices)
                      ? record.prices
                      : record?.id
                        ? [record]
                        : [],
              )
            : [];
        prices.value = allPrices as Price[];
        marketPricesCount.value = allPrices.length;
    } catch (exception) {
        console.error('Error fetching market prices:', exception);
        // Keep the buyers/suppliers page usable if market-price metrics fail.
        prices.value = [];
        marketPricesCount.value = 0;
    } finally {
        loadingMetrics.value = false;
    }
};

const togglePriceListing = (buyerSupplierId: number) => {
    const index = expandedPriceListings.value.indexOf(buyerSupplierId);
    if (index >= 0) expandedPriceListings.value.splice(index, 1);
    else expandedPriceListings.value.push(buyerSupplierId);
};

const openBuyerSupplierViewModal = async (buyerSupplierId: number) => {
    showViewBuyerSupplierModal.value = true;
    editBuyerSupplierMode.value = false;
    buyerSupplierError.value = '';
    saveBuyerSupplierError.value = '';
    selectedBuyerSupplier.value = null;
    editingBuyerSupplier.value = null;
    isFetchingBuyerSupplier.value = true;

    try {
        const { data } = await axios.get(
            `/api/buyer-suppliers/${buyerSupplierId}`,
        );
        const record = data?.data ?? data;
        selectedBuyerSupplier.value = record;
        editingBuyerSupplier.value = {
            ...record,
            contact: record.contact ?? record.phone ?? '',
            address: record.address ?? record.location ?? '',
            email: record.email ?? '',
            description: record.description ?? '',
        };
    } catch (exception) {
        buyerSupplierError.value = getErrorMessage(
            exception,
            'Failed to load buyer/supplier details.',
        );
    } finally {
        isFetchingBuyerSupplier.value = false;
    }
};

const closeBuyerSupplierViewModal = () => {
    if (isSavingBuyerSupplier.value || isDeletingBuyerSupplier.value) return;
    showViewBuyerSupplierModal.value = false;
};

const enableBuyerSupplierEditMode = () => {
    if (!selectedBuyerSupplier.value) return;
    editBuyerSupplierMode.value = true;
    saveBuyerSupplierError.value = '';
};

const cancelBuyerSupplierEditMode = () => {
    if (!selectedBuyerSupplier.value) return;
    editingBuyerSupplier.value = {
        ...selectedBuyerSupplier.value,
        contact:
            selectedBuyerSupplier.value.contact ??
            selectedBuyerSupplier.value.phone ??
            '',
        address:
            selectedBuyerSupplier.value.address ??
            selectedBuyerSupplier.value.location ??
            '',
        email: selectedBuyerSupplier.value.email ?? '',
        description: selectedBuyerSupplier.value.description ?? '',
    };
    editBuyerSupplierMode.value = false;
    saveBuyerSupplierError.value = '';
};

const editBuyerSupplier = async (buyerSupplierId: number) => {
    await openBuyerSupplierViewModal(buyerSupplierId);
    if (selectedBuyerSupplier.value) enableBuyerSupplierEditMode();
};

const saveBuyerSupplierChanges = async () => {
    const form = editingBuyerSupplier.value;
    if (
        !form ||
        !selectedBuyerSupplier.value ||
        !hasBuyerSupplierChanges.value ||
        isSavingBuyerSupplier.value
    )
        return;

    const name = form.name?.trim() ?? '';
    const contact = form.contact?.trim() ?? '';
    const address = form.address?.trim() ?? '';
    if (!name) {
        saveBuyerSupplierError.value = 'Buyer/Supplier name is required.';
        addErrorToast(saveBuyerSupplierError.value);
        return;
    }
    if (name.length > 191 || contact.length > 191 || address.length > 191) {
        saveBuyerSupplierError.value =
            'Name, contact and address must not exceed 191 characters.';
        addErrorToast(saveBuyerSupplierError.value);
        return;
    }

    isSavingBuyerSupplier.value = true;
    saveBuyerSupplierError.value = '';
    try {
        const payload = {
            name,
            description: form.description?.trim() || null,
            email: form.email?.trim() || null,
            contact: contact || null,
            address: address || null,
            type: form.type,
            is_active: form.is_active,
        };
        const { data } = await axios.put(
            `/buyers-suppliers/${form.id ?? selectedBuyerSupplier.value.id}`,
            payload,
        );
        const updated = data?.data ?? data;
        selectedBuyerSupplier.value = updated;
        editingBuyerSupplier.value = {
            ...updated,
            contact: updated.contact ?? updated.phone ?? '',
            address: updated.address ?? updated.location ?? '',
        };
        buyersSuppliers.value = buyersSuppliers.value.map((item) =>
            item.id === updated.id ? updated : item,
        );
        editBuyerSupplierMode.value = false;
        addSuccessToast(
            data?.message || 'Buyer/Supplier updated successfully.',
        );
        showViewBuyerSupplierModal.value = false;
    } catch (exception) {
        saveBuyerSupplierError.value = getErrorMessage(
            exception,
            'Failed to save changes.',
        );
        addErrorToast(saveBuyerSupplierError.value);
    } finally {
        isSavingBuyerSupplier.value = false;
    }
};

const handleDeleteBuyerSupplier = async (value: number | BuyerSupplier) => {
    const buyerSupplier =
        typeof value === 'number'
            ? buyersSuppliers.value.find((item) => item.id === value)
            : value;
    const id = typeof value === 'number' ? value : value?.id;
    if (!id) return;

    if ((buyerSupplier?.produce_prices?.length ?? 0) > 0) {
        addErrorToast(
            'Remove this buyer/supplier’s market listings before deleting it.',
        );
        return;
    }
    const name =
        buyerSupplier?.name ??
        selectedBuyerSupplier.value?.name ??
        'this record';
    if (!window.confirm(`Are you sure you want to delete ${name}?`)) return;

    isDeletingBuyerSupplier.value = true;
    try {
        const { data } = await axios.delete(`/buyers-suppliers/${id}`);
        if (data?.status && data.status !== 'success') {
            throw new Error(
                data.message || 'The server could not delete this record.',
            );
        }
        if (data?.success === false) {
            throw new Error(
                data.message || 'The server could not delete this record.',
            );
        }
        buyersSuppliers.value = buyersSuppliers.value.filter(
            (item) => item.id !== id,
        );
        addSuccessToast(
            data?.message || 'Buyer/Supplier deleted successfully.',
        );
        if (selectedBuyerSupplier.value?.id === id)
            showViewBuyerSupplierModal.value = false;
    } catch (exception) {
        const message = getErrorMessage(
            exception,
            'Failed to delete buyer/supplier.',
        );
        error.value = message;
        addErrorToast(message);
    } finally {
        isDeletingBuyerSupplier.value = false;
    }
};

const resetBuyerSupplierForm = () => {
    Object.assign(newBuyerSupplier, {
        type: '',
        name: '',
        description: '',
        email: '',
        phone: '',
        location: '',
        latitude: null,
        longitude: null,
        is_active: true,
    });
};

const openAddBuyerSupplierModal = () => {
    resetBuyerSupplierForm();
    buyerSupplierError.value = '';
    showAddBuyerSupplierModal.value = true;
};
const addNewBuyerSupplier = openAddBuyerSupplierModal;
const closeAddBuyerSupplierModal = () => {
    if (!isCreatingBuyerSupplier.value) showAddBuyerSupplierModal.value = false;
};

const getCurrentLocation = () => {
    if (!navigator.geolocation) {
        buyerSupplierError.value =
            'Geolocation is not supported by your browser.';
        addErrorToast(buyerSupplierError.value);
        return;
    }

    isGettingLocation.value = true;
    buyerSupplierError.value = '';
    navigator.geolocation.getCurrentPosition(
        ({ coords }) => {
            newBuyerSupplier.latitude = Number(coords.latitude.toFixed(6));
            newBuyerSupplier.longitude = Number(coords.longitude.toFixed(6));
            isGettingLocation.value = false;
        },
        (geoError) => {
            const messages: Record<number, string> = {
                1: 'Location access denied. Please enable location services.',
                2: 'Location information is unavailable.',
                3: 'Location request timed out.',
            };
            buyerSupplierError.value =
                messages[geoError.code] || 'Unable to get your location.';
            isGettingLocation.value = false;
            addErrorToast(buyerSupplierError.value);
        },
        { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
    );
};

const createBuyerSupplier = async () => {
    if (!isBuyerSupplierFormValid.value) {
        buyerSupplierError.value = !newBuyerSupplier.type
            ? 'Please select a buyer/supplier type.'
            : !newBuyerSupplier.name.trim()
              ? 'Buyer/Supplier name is required.'
              : 'Description is required.';
        addErrorToast(buyerSupplierError.value);
        return;
    }
    if (!hasValidCoordinates.value) {
        buyerSupplierError.value =
            'Provide both valid coordinates or leave both fields empty.';
        addErrorToast(buyerSupplierError.value);
        return;
    }

    isCreatingBuyerSupplier.value = true;
    buyerSupplierError.value = '';
    try {
        const payload = {
            type: newBuyerSupplier.type,
            name: newBuyerSupplier.name.trim(),
            description: newBuyerSupplier.description.trim(),
            email: newBuyerSupplier.email.trim() || null,
            contact: newBuyerSupplier.phone.trim() || null,
            address: newBuyerSupplier.location.trim() || null,
            latitude: newBuyerSupplier.latitude,
            longitude: newBuyerSupplier.longitude,
            is_active: newBuyerSupplier.is_active,
        };
        const { data } = await axios.post('/buyers-suppliers', payload);
        const created = data?.data ?? data;
        if (created?.id) {
            buyersSuppliers.value.unshift(created);
        } else {
            await fetchBuyersSuppliers();
        }
        resetBuyerSupplierForm();
        showAddBuyerSupplierModal.value = false;
        addSuccessToast(
            data?.message || 'Buyer/Supplier created successfully.',
        );
    } catch (exception) {
        buyerSupplierError.value = getErrorMessage(
            exception,
            'Failed to create buyer/supplier.',
        );
        addErrorToast(buyerSupplierError.value);
    } finally {
        isCreatingBuyerSupplier.value = false;
    }
};

onMounted(() => {
    void fetchBuyersSuppliers();
    void fetchPrices();
});
</script>

<template>
    <Head title="Buyers_Suppliers" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-6 bg-gray-50/70 p-4 md:p-6 dark:bg-gray-950"
        >
            <!-- Header Section -->
            <div class="space-y-5">
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <h1
                            class="text-2xl font-bold tracking-tight text-gray-900 dark:text-white"
                        >
                            Buyers-Suppliers
                        </h1>
                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            Manage buyers and suppliers and their market
                            listings
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="addNewBuyerSupplier"
                        class="inline-flex items-center justify-center gap-2 rounded-lg bg-brand-green px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-brand-green/90 focus:ring-2 focus:ring-brand-green focus:ring-offset-2 focus:outline-none"
                    >
                        <PlusIcon class="h-5 w-5" />
                        Add New Buyer-Supplier
                    </button>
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
                    class="grid grid-cols-1 gap-4 text-gray-700 sm:grid-cols-3 dark:text-gray-200"
                >
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md dark:border-gray-800 dark:bg-gray-900"
                    >
                        <div class="text-sm font-medium">
                            Total Buyers-Suppliers
                        </div>
                        <div
                            class="mt-2 text-3xl font-semibold tracking-tight text-gray-900 dark:text-white"
                        >
                            {{ buyersSuppliers.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md dark:border-gray-800 dark:bg-gray-900"
                    >
                        <div
                            class="text-sm font-medium text-brand-green dark:text-white"
                        >
                            Total Market-Place Listings
                        </div>
                        <div
                            class="mt-2 text-3xl font-semibold tracking-tight text-gray-900 dark:text-white"
                        >
                            {{ marketPricesCount }}
                        </div>
                    </div>
                    <div
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm transition-shadow hover:shadow-md dark:border-gray-800 dark:bg-gray-900"
                    >
                        <div
                            class="text-sm font-medium text-brand-green dark:text-white"
                        >
                            Active Suppliers (with Market-Place Listings)
                        </div>
                        <div
                            class="mt-2 text-3xl font-semibold tracking-tight text-gray-900 dark:text-white"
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
                class="rounded-xl border border-gray-200 bg-white p-10 text-center shadow-sm dark:border-gray-800 dark:bg-gray-900"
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
                    <LucideFileWarning class="h-5 w-5 text-red-400" />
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
                    @click="fetchBuyersSuppliers"
                    class="mt-4 inline-flex items-center rounded-md bg-red-100 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-200 dark:bg-red-800/30 dark:text-red-300 dark:hover:bg-red-800/50"
                >
                    Try Again
                </button>
            </div>

            <!-- Buyers-Suppliers List -->
            <div v-else-if="loading === false" class="">
                <div
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900"
                >
                    <!-- Buyers Suppliers List -->
                    <div class="space-y-4">
                        <div
                            class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <Input
                                v-model="tableSearch"
                                type="search"
                                placeholder="Search buyers and suppliers..."
                                class="sm:max-w-sm"
                            />
                            <div class="flex items-center gap-2">
                                <label
                                    for="buyer-supplier-page-size"
                                    class="text-sm text-gray-600 dark:text-gray-300"
                                >
                                    Rows per page
                                </label>
                                <select
                                    id="buyer-supplier-page-size"
                                    v-model.number="tablePageSize"
                                    class="h-9 rounded-md border border-input bg-background px-3 text-sm"
                                >
                                    <option :value="10">10</option>
                                    <option :value="25">25</option>
                                    <option :value="50">50</option>
                                </select>
                            </div>
                        </div>

                        <div
                            v-if="buyersSuppliers.length > 0"
                            class="relative w-full overflow-auto rounded-xl border border-gray-200 dark:border-gray-800"
                        >
                            <table class="w-full caption-bottom text-sm">
                                <thead
                                    class="bg-gray-50 text-gray-600 dark:bg-gray-800/70 dark:text-gray-300"
                                >
                                    <tr class="border-b">
                                        <th
                                            class="h-10 w-12 px-4 text-left align-middle font-medium"
                                        >
                                            #
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            <button
                                                type="button"
                                                class="flex items-center gap-1 font-medium"
                                                @click="setTableSort('name')"
                                            >
                                                Name
                                                <ChevronDownIcon
                                                    class="h-4 w-4 transition-transform"
                                                    :class="{
                                                        'rotate-180':
                                                            tableSortKey ===
                                                                'name' &&
                                                            tableSortDirection ===
                                                                'desc',
                                                    }"
                                                />
                                            </button>
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            <button
                                                type="button"
                                                class="flex items-center gap-1 font-medium"
                                                @click="setTableSort('type')"
                                            >
                                                Type
                                                <ChevronDownIcon
                                                    class="h-4 w-4 transition-transform"
                                                    :class="{
                                                        'rotate-180':
                                                            tableSortKey ===
                                                                'type' &&
                                                            tableSortDirection ===
                                                                'desc',
                                                    }"
                                                />
                                            </button>
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            Contact
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            Address
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            <button
                                                type="button"
                                                class="flex items-center gap-1 font-medium"
                                                @click="
                                                    setTableSort('listings')
                                                "
                                            >
                                                Listings
                                                <ChevronDownIcon
                                                    class="h-4 w-4 transition-transform"
                                                    :class="{
                                                        'rotate-180':
                                                            tableSortKey ===
                                                                'listings' &&
                                                            tableSortDirection ===
                                                                'desc',
                                                    }"
                                                />
                                            </button>
                                        </th>
                                        <th
                                            class="h-10 px-4 text-right align-middle font-medium"
                                        >
                                            Actions
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="[&_tr:last-child]:border-0">
                                    <template
                                        v-for="(
                                            buyerSupplier, index
                                        ) in paginatedBuyerSuppliers"
                                        :key="buyerSupplier.id"
                                    >
                                        <tr
                                            class="border-b border-gray-100 transition-colors hover:bg-gray-50/80 dark:border-gray-800 dark:hover:bg-gray-800/50"
                                        >
                                            <td
                                                class="p-4 align-middle font-medium text-gray-500"
                                            >
                                                {{ tableRangeStart + index }}
                                            </td>
                                            <td class="p-4 align-middle">
                                                <div
                                                    class="font-medium text-gray-900 dark:text-white"
                                                >
                                                    {{ buyerSupplier.name }}
                                                </div>
                                                <div
                                                    class="mt-1 max-w-xs truncate text-xs text-gray-500 dark:text-gray-400"
                                                >
                                                    {{
                                                        buyerSupplier.description ||
                                                        'No description'
                                                    }}
                                                </div>
                                            </td>
                                            <td class="p-4 align-middle">
                                                {{
                                                    getTypeLabel(
                                                        buyerSupplier.type,
                                                    )
                                                }}
                                            </td>
                                            <td class="p-4 align-middle">
                                                <div>
                                                    {{
                                                        buyerSupplier.contact ||
                                                        buyerSupplier.phone ||
                                                        '-'
                                                    }}
                                                </div>
                                                <div
                                                    class="text-xs text-gray-500"
                                                >
                                                    {{
                                                        buyerSupplier.email ||
                                                        '-'
                                                    }}
                                                </div>
                                            </td>
                                            <td
                                                class="max-w-[220px] truncate p-4 align-middle"
                                            >
                                                {{
                                                    buyerSupplier.address ||
                                                    buyerSupplier.location ||
                                                    '-'
                                                }}
                                            </td>
                                            <td class="p-4 align-middle">
                                                <button
                                                    type="button"
                                                    class="inline-flex items-center gap-1 text-brand-green hover:underline dark:text-brand-yellow"
                                                    @click="
                                                        togglePriceListing(
                                                            buyerSupplier.id,
                                                        )
                                                    "
                                                >
                                                    {{
                                                        buyerSupplier
                                                            .produce_prices
                                                            ?.length || 0
                                                    }}
                                                    <ChevronDownIcon
                                                        class="h-4 w-4 transition-transform"
                                                        :class="{
                                                            'rotate-180':
                                                                expandedPriceListings.includes(
                                                                    buyerSupplier.id,
                                                                ),
                                                        }"
                                                    />
                                                </button>
                                            </td>
                                            <td
                                                class="p-4 text-right align-middle"
                                            >
                                                <DropdownMenu>
                                                    <DropdownMenuTrigger
                                                        as-child
                                                    >
                                                        <Button
                                                            variant="outline"
                                                            size="sm"
                                                        >
                                                            Action
                                                        </Button>
                                                    </DropdownMenuTrigger>
                                                    <DropdownMenuContent
                                                        align="end"
                                                    >
                                                        <DropdownMenuItem
                                                            @click="
                                                                openBuyerSupplierViewModal(
                                                                    buyerSupplier.id,
                                                                )
                                                            "
                                                        >
                                                            View
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem
                                                            @click="
                                                                editBuyerSupplier(
                                                                    buyerSupplier.id,
                                                                )
                                                            "
                                                        >
                                                            Edit
                                                        </DropdownMenuItem>
                                                        <DropdownMenuItem
                                                            class="text-red-600 focus:text-red-600"
                                                            @click="
                                                                handleDeleteBuyerSupplier(
                                                                    buyerSupplier.id,
                                                                )
                                                            "
                                                        >
                                                            Delete
                                                        </DropdownMenuItem>
                                                    </DropdownMenuContent>
                                                </DropdownMenu>
                                            </td>
                                        </tr>
                                        <tr
                                            v-if="
                                                expandedPriceListings.includes(
                                                    buyerSupplier.id,
                                                )
                                            "
                                            class="border-b"
                                        >
                                            <td
                                                colspan="7"
                                                class="bg-gray-50 p-4 align-middle dark:bg-gray-900/40"
                                            >
                                                <div class="py-2">
                                                    <h4
                                                        class="mb-3 text-sm font-semibold text-gray-700 dark:text-gray-200"
                                                    >
                                                        Market Price Listings
                                                    </h4>
                                                    <div
                                                        v-if="
                                                            buyerSupplier
                                                                .produce_prices
                                                                ?.length
                                                        "
                                                        class="space-y-2"
                                                    >
                                                        <div
                                                            v-for="(
                                                                price,
                                                                priceIndex
                                                            ) in buyerSupplier.produce_prices"
                                                            :key="price.id"
                                                            class="flex items-center justify-between rounded-md border border-gray-200 bg-white p-3 dark:border-gray-700 dark:bg-gray-800"
                                                        >
                                                            <div>
                                                                <span
                                                                    class="mr-2 text-xs text-gray-400"
                                                                    >{{
                                                                        priceIndex +
                                                                        1
                                                                    }}.</span
                                                                >
                                                                <span
                                                                    class="font-medium text-gray-900 dark:text-white"
                                                                    >{{
                                                                        price.market
                                                                    }}</span
                                                                >
                                                                <span
                                                                    class="ml-3 text-sm text-gray-500"
                                                                    >Price:
                                                                    {{
                                                                        price.price
                                                                    }}</span
                                                                >
                                                            </div>
                                                            <span
                                                                class="text-xs text-gray-500"
                                                                >Created:
                                                                {{
                                                                    formatDate(
                                                                        price.created_at,
                                                                    )
                                                                }}</span
                                                            >
                                                        </div>
                                                    </div>
                                                    <p
                                                        v-else
                                                        class="rounded-md border border-dashed p-4 text-center text-sm text-gray-500"
                                                    >
                                                        No market price listings
                                                        created yet
                                                    </p>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                    <tr
                                        v-if="
                                            filteredBuyerSuppliers.length === 0
                                        "
                                        class="border-b"
                                    >
                                        <td
                                            colspan="7"
                                            class="h-24 p-4 text-center text-gray-500"
                                        >
                                            No buyers-suppliers match your
                                            search.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            v-if="filteredBuyerSuppliers.length > 0"
                            class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                Showing {{ tableRangeStart }}-{{
                                    tableRangeEnd
                                }}
                                of {{ filteredBuyerSuppliers.length }}
                            </p>
                            <div class="flex items-center gap-2">
                                <button
                                    type="button"
                                    class="rounded-md border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="tablePage === 1"
                                    @click="tablePage--"
                                >
                                    Previous
                                </button>
                                <span class="text-sm"
                                    >Page {{ tablePage }} of
                                    {{ tablePageCount }}</span
                                >
                                <button
                                    type="button"
                                    class="rounded-md border px-3 py-1.5 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                                    :disabled="tablePage === tablePageCount"
                                    @click="tablePage++"
                                >
                                    Next
                                </button>
                            </div>
                        </div>

                        <!-- empty state -->
                        <div
                            v-if="buyersSuppliers.length === 0"
                            class="rounded-lg border-2 border-dashed border-gray-300 p-8 text-center dark:border-gray-600"
                        >
                            <BookOpenIcon
                                class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500"
                            />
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
                                    <PlusIcon class="mr-1.5 -ml-0.5 h-5 w-5" />
                                    New Buyer-Supplier
                                </button>
                            </div>
                        </div>

                        <!-- Buyers_Suppliers Cards -->
                        <div
                            v-if="false"
                            v-for="(buyer_supplier, index) in buyersSuppliers"
                            :key="buyer_supplier.id"
                            class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-gray-700 dark:bg-background"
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
                                                class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-yellow/40 text-sm font-semibold text-brand-green dark:text-brand-yellow-lighter"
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
                                                        <FolderTreeIcon
                                                            class="h-4 w-4 text-brand-green-lighter"
                                                        />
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
                                            <PenSquareIcon class="h-5 w-5" />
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
                                            <Trash2Icon class="h-5 w-5" />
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
                                            <ChevronDownIcon class="h-5 w-5" />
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
                                            type="button"
                                            disabled
                                            title="Market listing creation is not available here yet"
                                            class="inline-flex cursor-not-allowed items-center gap-1 rounded-md bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-400 dark:bg-gray-800 dark:text-gray-500"
                                        >
                                            <PlusIcon class="h-4 w-4" />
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
                                                    type="button"
                                                    disabled
                                                    class="cursor-not-allowed rounded-md p-1.5 text-gray-300 dark:text-gray-600"
                                                    title="Listing details are not available here yet"
                                                >
                                                    <EyeIcon class="h-4 w-4" />
                                                </button>
                                                <!-- delete produce -->
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="cursor-not-allowed rounded-md p-1.5 text-gray-300 dark:text-gray-600"
                                                    title="Listing deletion is not available here yet"
                                                >
                                                    <Trash2Icon
                                                        class="h-4 w-4"
                                                    />
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        v-else
                                        class="rounded-lg border-2 border-dashed border-gray-300 p-6 text-center dark:border-gray-600"
                                    >
                                        <BookOpenIcon
                                            class="mx-auto h-10 w-10 text-gray-400 dark:text-gray-500"
                                        />
                                        <p
                                            class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                        >
                                            No Market Price Listings created yet
                                        </p>
                                        <button
                                            type="button"
                                            disabled
                                            title="Market listing creation is not available here yet"
                                            class="mt-3 inline-flex cursor-not-allowed items-center rounded-md bg-gray-100 px-3 py-1.5 text-sm font-medium text-gray-400 dark:bg-gray-800 dark:text-gray-500"
                                        >
                                            Create first market price listing
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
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
            class="fixed inset-0 bg-gray-950/50 backdrop-blur-sm transition-opacity"
            @click="closeAddBuyerSupplierModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl transition-all dark:border-gray-700 dark:bg-gray-900"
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
                            <XIcon class="h-5 w-5" />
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
                            <FileWarningIcon
                                class="h-5 w-5 text-red-600 dark:text-red-400"
                            />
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
                                            <ShoppingBagIcon
                                                class="h-5 w-5 text-blue-600 dark:text-blue-400"
                                            />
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
                                            <CuboidIcon
                                                class="h-5 w-5 text-green-600 dark:text-green-400"
                                            />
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
                                            <ArrowRightLeftIcon
                                                class="h-5 w-5 text-purple-600 dark:text-purple-400"
                                            />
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
                                        <Mail
                                            class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                        />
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
                                        <PhoneIcon
                                            class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                        />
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
                                    <MapPinIcon
                                        class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                    />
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
                                <MapIcon
                                    class="h-5 w-5 text-gray-400 dark:text-gray-500"
                                />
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
                                        <MapPinIcon class="h-4 w-4" />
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
                            <XIcon class="h-4 w-4" />
                            Cancel
                        </button>

                        <!-- Create button -->
                        <button
                            @click="createBuyerSupplier"
                            :disabled="isCreatingBuyerSupplier"
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreatingBuyerSupplier">
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                ></div>
                                Creating...
                            </template>
                            <template v-else>
                                <PlusIcon class="h-4 w-4" />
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
            class="fixed inset-0 bg-gray-950/50 backdrop-blur-sm transition-opacity"
            @click="closeBuyerSupplierViewModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative flex max-h-[92vh] w-full max-w-3xl transform flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl transition-all dark:border-gray-700 dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-5 dark:border-gray-700 dark:bg-gray-800"
                >
                    <div>
                        <p
                            class="text-xs font-semibold tracking-wider text-brand-green uppercase dark:text-brand-yellow"
                        >
                            Buyers & suppliers
                        </p>
                        <h3
                            class="mt-1 text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            {{
                                editBuyerSupplierMode
                                    ? 'Edit buyer/supplier'
                                    : 'Buyer/supplier details'
                            }}
                        </h3>
                        <p
                            class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                        >
                            {{
                                editBuyerSupplierMode
                                    ? 'Update organization details and contact information.'
                                    : 'Review organization details and market activity.'
                            }}
                        </p>
                    </div>
                    <button
                        type="button"
                        aria-label="Close"
                        :disabled="isSavingBuyerSupplier"
                        @click="closeBuyerSupplierViewModal"
                        class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-900 disabled:opacity-50 dark:hover:bg-gray-700 dark:hover:text-white"
                    >
                        <XIcon class="h-5 w-5" />
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="min-h-0 flex-1 overflow-y-auto px-6 py-6">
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
                            <FileWarningIcon
                                class="h-8 w-8 text-red-600 dark:text-red-400"
                            />
                        </div>
                        <p
                            class="mb-4 text-center text-red-700 dark:text-red-400"
                        >
                            {{ buyerSupplierError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedBuyerSupplier" class="space-y-5">
                        <div
                            v-if="editBuyerSupplierMode"
                            class="rounded-lg border border-blue-100 bg-blue-50/70 px-4 py-3 dark:border-blue-900/50 dark:bg-blue-900/20"
                        >
                            <p
                                class="text-sm font-medium text-blue-900 dark:text-blue-200"
                            >
                                Editing {{ selectedBuyerSupplier.name }}
                            </p>
                            <p
                                class="mt-0.5 text-xs text-blue-700 dark:text-blue-300"
                            >
                                Fields marked with
                                <span class="font-semibold">*</span> are
                                required.
                            </p>
                        </div>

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

                        <div
                            v-if="editBuyerSupplierMode"
                            class="border-b border-gray-200 pb-2 dark:border-gray-700"
                        >
                            <h4
                                class="text-sm font-semibold text-gray-900 dark:text-white"
                            >
                                Organization information
                            </h4>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Set the name and a short description.
                            </p>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                for="edit-buyer-supplier-name"
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >Name
                                <span
                                    v-if="editBuyerSupplierMode"
                                    class="text-red-500"
                                    >*</span
                                ></label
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
                                    id="edit-buyer-supplier-name"
                                    v-model="editingBuyerSupplier!.name"
                                    type="text"
                                    placeholder="Organization name"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-base font-medium transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                    :disabled="isSavingBuyerSupplier"
                                />
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                for="edit-buyer-supplier-description"
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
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
                                    id="edit-buyer-supplier-description"
                                    v-model="editingBuyerSupplier!.description"
                                    rows="4"
                                    placeholder="Briefly describe this organization"
                                    class="w-full resize-y rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                    :disabled="isSavingBuyerSupplier"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Contact Information -->
                        <div
                            v-if="editBuyerSupplierMode"
                            class="border-b border-gray-200 pb-2 dark:border-gray-700"
                        >
                            <h4
                                class="text-sm font-semibold text-gray-900 dark:text-white"
                            >
                                Contact information
                            </h4>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Keep contact details current so partners can
                                reach you.
                            </p>
                        </div>
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <!-- Email -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >Email Address</label
                                >
                                <div
                                    v-if="!editBuyerSupplierMode"
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <div class="flex items-center gap-2">
                                        <Mail
                                            class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                        />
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
                                            <Mail
                                                class="h-5 w-5 text-gray-400 dark:text-gray-50"
                                            />
                                        </div>
                                        <input
                                            v-model="
                                                editingBuyerSupplier!.email
                                            "
                                            type="email"
                                            placeholder="name@example.com"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                            :disabled="isSavingBuyerSupplier"
                                        />
                                    </div>
                                </div>
                            </div>

                            <!-- Phone -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >Phone Number</label
                                >
                                <div
                                    v-if="!editBuyerSupplierMode"
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <div class="flex items-center gap-2">
                                        <PhoneIcon
                                            class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                        />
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
                                            <PhoneIcon
                                                class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                            />
                                        </div>
                                        <input
                                            v-model="
                                                editingBuyerSupplier!.contact
                                            "
                                            type="tel"
                                            placeholder="Phone number"
                                            class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                            :disabled="isSavingBuyerSupplier"
                                        />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Location -->
                        <div
                            v-if="editBuyerSupplierMode"
                            class="border-b border-gray-200 pb-2 dark:border-gray-700"
                        >
                            <h4
                                class="text-sm font-semibold text-gray-900 dark:text-white"
                            >
                                Location
                            </h4>
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Add the business address or area of operation.
                            </p>
                        </div>
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >Location / Address</label
                            >
                            <div
                                v-if="!editBuyerSupplierMode"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div class="flex items-center gap-2">
                                    <MapPinIcon
                                        class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                    />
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
                                        <MapPinIcon
                                            class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                        />
                                    </div>
                                    <input
                                        v-model="editingBuyerSupplier!.address"
                                        type="text"
                                        placeholder="Town, district, or street address"
                                        class="w-full rounded-lg border border-gray-300 bg-white py-3 pr-4 pl-10 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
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
                                            <MapIcon
                                                class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                            />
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
                                            <MapIcon
                                                class="h-5 w-5 text-gray-500 dark:text-gray-400"
                                            />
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
                            <h4
                                class="mb-1 text-sm font-semibold text-gray-900 dark:text-white"
                            >
                                Business profile
                            </h4>
                            <p
                                class="mb-4 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Choose how this organization participates in the
                                marketplace.
                            </p>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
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
                                            <ShoppingBagIcon
                                                class="h-5 w-5 text-blue-600 dark:text-blue-400"
                                            />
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
                                            <BoxIcon
                                                class="h-5 w-5 text-green-600 dark:text-green-400"
                                            />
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
                                            <ChevronsLeftRightIcon
                                                class="h-5 w-5 text-purple-600 dark:text-purple-400"
                                            />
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
                            <h4
                                v-if="editBuyerSupplierMode"
                                class="mb-1 text-sm font-semibold text-gray-900 dark:text-white"
                            >
                                Status
                            </h4>
                            <p
                                v-if="editBuyerSupplierMode"
                                class="mb-3 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Set whether this organization is currently
                                operating.
                            </p>
                            <label
                                v-if="!editBuyerSupplierMode"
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
                            <FolderTreeIcon
                                class="h-10 w-10 text-gray-400 dark:text-gray-500"
                            />
                        </div>
                        <p class="text-gray-600 dark:text-gray-400">
                            No buyer-supplier selected
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="shrink-0 border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-800"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="editBuyerSupplierMode && saveBuyerSupplierError"
                        class="mb-4 rounded-lg bg-red-50 p-3 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <FileWarningIcon
                                class="h-4 w-4 text-red-600 dark:text-red-400"
                            />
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
                                <PenSquareIcon class="h-4 w-4" />
                                Edit
                            </button>
                            <button
                                v-else
                                @click="cancelBuyerSupplierEditMode"
                                :disabled="isSavingBuyerSupplier"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <XIcon class="h-4 w-4" />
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
                                class="inline-flex items-center gap-2 rounded-lg bg-brand-green px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:opacity-90 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSavingBuyerSupplier">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    Saving...
                                </template>
                                <template v-else>
                                    <CheckIcon class="h-4 w-4" />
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
