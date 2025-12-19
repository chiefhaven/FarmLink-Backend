<script setup lang="ts">
import EditMarketPriceModal from '@/components/modals/EditMarketPriceModal.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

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

//form helpers for crud
const deleteForm = useForm({});

const page = usePage();
const user = page.props.auth.user;
console.log(page.props);
// const prices = ref(page.props.prices);
defineProps({
    prices: Object,
});

// Reactive state
const expandedCrops = ref([]);

// Methods
const toggleCrop = (cropId: any) => {
    const index = expandedCrops.value.indexOf(cropId);
    if (index > -1) {
        expandedCrops.value.splice(index, 1);
    } else {
        expandedCrops.value.push(cropId);
    }
};

const addNewCrop = () => {
    // Implement add new crop logic
    console.log('Add new crop');
};

const editCrop = (cropId: any) => {
    // Implement edit crop logic
    console.log('Edit crop:', cropId);
};
//New

// Modal state
const showPriceModal = ref(false);
const modalMode = ref('add'); // 'add' or 'edit'
const editingPrice = ref(null);
const selectedCropId = ref(null);

// Methods to open modals from your main component
const addPriceRecord = (cropId) => {
    modalMode.value = 'add';
    selectedCropId.value = cropId;
    editingPrice.value = null;

    nextTick(() => {
        showPriceModal.value = true;
    });
};

const editPriceRecord = (priceId: any, cropId: any) => {
    modalMode.value = 'edit';
    selectedCropId.value = cropId;

    // // Find the price record from your data
    // console.log(prices);
    const crop = prices.find((c) => c.id === cropId);
    if (crop && crop.prices) {
        editingPrice.value = crop.prices.find((p) => p.id === priceId) || null;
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
        if (router.delete(`market-prices/${price.id}`)) {
            prices.value = prices.value.filter((e) => e.id !== price.id);
        }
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
                                            crop.prices?.map((p) => p.market) ||
                                            [],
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
                                                            (p) => p.market,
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
                                    @click.stop="editCrop(crop.id)"
                                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-blue-400"
                                    title="Edit crop"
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
                                <button
                                    @click.stop="deleteCrop(crop.id)"
                                    class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-red-400"
                                    title="Delete crop"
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
                                class="overflow-hidden rounded-lg border border-gray-200 dark:border-gray-700"
                            >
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
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <span
                                                    class="inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-blue-700/10 ring-inset dark:bg-blue-900/30 dark:text-blue-400 dark:ring-blue-400/30"
                                                >
                                                    {{
                                                        price.distributor
                                                            ?.name ||
                                                        'Local Farmers'
                                                    }}
                                                </span>
                                            </td>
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
                                            <td
                                                class="px-6 py-4 whitespace-nowrap"
                                            >
                                                <div
                                                    class="flex items-center gap-2"
                                                >
                                                    <button
                                                        @click="
                                                            editPriceRecord(
                                                                price.id,
                                                                crop.id,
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

            <!-- Modals -->
            <!-- Edit/Add Market Price Modal -->
            <EditMarketPriceModal
                :show-price-modal="showPriceModal"
                :mode="modalMode"
                :crops="prices"
                :selected-price="editingPrice"
                :selected-crop-id="selectedCropId"
                @close="handleModalClose"
                @delete="handlePriceDelete"
            />
        </div>
    </AppLayout>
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
