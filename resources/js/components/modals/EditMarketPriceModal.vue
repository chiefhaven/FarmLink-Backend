<script setup>
import { formatDate } from '@/lib/functions';
import { useForm } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref, watch } from 'vue';

const props = defineProps({
    showPriceModal: {
        type: Boolean,
        required: true,
    },
    mode: {
        type: String,
        required: true,
        validator: (value) => ['add', 'edit'].includes(value),
    },
    crops: {
        type: Array,
        default: () => [],
    },
    selectedPrice: {
        type: Object,
        default: null,
    },
    selectedCropId: {
        type: Number,
        default: null,
    },
});

const emit = defineEmits(['close', 'delete']);

// Reactive state
const editMode = ref(props.mode === 'add');
const isFetchingPrice = ref(false);
const originalData = ref({});
const markets = ref({});

// Use Inertia's useForm
const form = useForm({
    id: null,
    crop_id: props.selectedCropId || null,
    market: '',
    distributor: '',
    price: '',
    notes: '',
    date_recorded: '',
    is_active: true,
});

// Get selected crop
const selectedCrop = computed(() => {
    if (props.mode === 'edit' && form.data.id) {
        return crops.find((crop) => crop.id === crop_id);
        // return props.selectedPrice;
    } else if (props.mode === 'add' && form.crop_id) {
        return props.crops.find((crop) => crop.id === form.crop_id);
    }
    return null;
});

// Check if there are changes
const hasChanges = computed(() => {
    if (props.mode === 'add') {
        return (
            form.market.trim() !== '' &&
            form.price !== '' &&
            form.crop_id !== null
        );
    } else {
        // Compare with original data
        if (Object.keys(originalData.value).length === 0) return false;

        return (
            form.market !== originalData.value.market ||
            form.distributor !== originalData.value.distributor ||
            form.price !== originalData.value.price ||
            form.notes !== originalData.value.notes ||
            form.is_active !== originalData.value.is_active ||
            form.date_recorded !== originalData.value.date_recorded
        );
    }
});

// Format date for datetime-local input
const formatDateTimeLocal = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    const hours = String(date.getHours()).padStart(2, '0');
    const minutes = String(date.getMinutes()).padStart(2, '0');
    return `${year}-${month}-${day}T${hours}:${minutes}`;
};

// Reset form
const resetForm = () => {
    form.reset();
    form.clearErrors();
    originalData.value = {};
    editMode.value = props.mode === 'add';
};

// Initialize form based on mode
watch(
    () => props.showPriceModal,
    (isOpen) => {
        if (isOpen) {
            editMode.value = props.mode === 'add';
            form.clearErrors();

            if (props.mode === 'edit' && props.selectedPrice) {
                // Populate form with existing data
                form.id = props.selectedPrice.id;
                form.crop_id = props.selectedPrice.crop_id;
                form.market = props.selectedPrice.market || '';
                form.distributor = props.selectedPrice.distributor || '';
                form.price = props.selectedPrice.price?.toString() || '';
                form.notes = props.selectedPrice.notes || '';
                form.date_recorded = formatDateTimeLocal(
                    props.selectedPrice.updated_at,
                );
                form.is_active = props.selectedPrice.is_active !== false;

                // Store original data for change detection
                originalData.value = {
                    market: form.market,
                    distributor: form.distributor,
                    price: form.price,
                    notes: form.notes,
                    is_active: form.is_active,
                    date_recorded: form.date_recorded,
                };

                // Simulate fetching for consistency
                isFetchingPrice.value = true;
                setTimeout(() => {
                    isFetchingPrice.value = false;
                }, 300);
            } else {
                // Add mode
                form.reset();
                form.crop_id = props.selectedCropId || null;
                form.is_active = true;
                originalData.value = {};
            }
        }
    },
    { immediate: true },
);

// Enable edit mode
const enableEditMode = () => {
    editMode.value = true;
};

// Cancel edit mode
const cancelEditMode = () => {
    if (props.mode === 'edit' && Object.keys(originalData.value).length > 0) {
        // Revert to original values but keep ID and crop_id
        const id = form.id;
        const crop_id = form.crop_id;
        form.reset();
        form.id = id;
        form.crop_id = crop_id;

        // Restore original values
        Object.keys(originalData.value).forEach((key) => {
            form[key] = originalData.value[key];
        });
    }
    editMode.value = false;
    form.clearErrors();
};

// Submit form
const submitForm = () => {
    if (form.processing) return;

    // Prepare data
    const submitData = {
        ...form.data(),
        price: parseFloat(form.price) || 0,
        distributor: form.distributor.trim() || 'Local Farmers',
        market: form.market.trim(),
    };

    if (props.mode === 'add') {
        // POST request for adding
        form.post(route('prices.store'), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                // Success message can be shown via Inertia's flash messages
            },
            onError: () => {
                // Errors are automatically available in form.errors
            },
        });
    } else {
        // PUT/PATCH request for updating
        form.put(route('prices.update', { price: form.id }), {
            preserveScroll: true,
            onSuccess: () => {
                closeModal();
                // Update original data
                originalData.value = {
                    market: form.market,
                    distributor: form.distributor,
                    price: form.price,
                    notes: form.notes,
                    is_active: form.is_active,
                    date_recorded: form.date_recorded,
                };
                editMode.value = false;
            },
            onError: () => {
                // Errors are automatically available in form.errors
            },
        });
    }
};

// Confirm delete
const confirmDelete = () => {
    if (
        confirm(
            'Are you sure you want to delete this price record? This action cannot be undone.',
        )
    ) {
        emit('delete', form.id);
    }
};

// Close modal
const closeModal = () => {
    if (!form.processing) {
        emit('close');
        resetForm();
    }
};

// Handle escape key
const handleKeydown = (event) => {
    if (event.key === 'Escape' && props.showPriceModal) {
        closeModal();
    }
};

// Add/remove event listener for escape key
watch(
    () => props.showPriceModal,
    (isOpen) => {
        if (isOpen) {
            window.addEventListener('keydown', handleKeydown);
        } else {
            window.removeEventListener('keydown', handleKeydown);
        }
    },
);

const fetchMarkets = async () => {
    const results = await axios.get('api/markets');
    if (results) {
        markets.value = results.data;
    }
    console.log(results.data);
};

onMounted(() => {
    fetchMarkets();
});
</script>

<template>
    <!-- Price Record View/Edit Modal -->
    <div v-if="showPriceModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeModal"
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
                            {{
                                mode === 'add'
                                    ? 'Add Price Record'
                                    : 'Price Record Details'
                            }}
                        </h3>
                        <button
                            @click="closeModal"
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

                    <!-- Success State -->
                    <div v-else class="space-y-6">
                        <!-- Record ID (edit mode only) -->
                        <div
                            v-if="mode === 'edit' && form.data.id"
                            class="flex items-center gap-3"
                        >
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Record ID: {{ form.data.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                Crop ID: {{ form.data.crop_id }}
                            </span>
                        </div>

                        <!-- Crop Selection (add mode only) -->
                        <div v-if="mode === 'add'">
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Crop</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedCrop?.name || 'Select a crop' }}
                                </p>
                                <p
                                    v-if="selectedCrop"
                                    class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                                >
                                    Unit: {{ selectedCrop.unit }}
                                </p>
                            </div>
                            <div v-else>
                                <select
                                    v-model="form.crop_id"
                                    required
                                    @change="form.errors.crop_id = ''"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.crop_id
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                >
                                    <option value="" disabled>
                                        Select a crop
                                    </option>
                                    <option
                                        v-for="crop in crops"
                                        :key="crop.id"
                                        :value="crop.id"
                                    >
                                        {{ crop.name }} ({{ crop.unit }})
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.crop_id"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.crop_id }}
                                </p>
                            </div>
                        </div>

                        <!-- Market -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Market
                                <span class="text-red-500">*</span></label
                            >
                            <div
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ form.market }}
                                </p>
                            </div>
                            <div v-else>
                                <!-- <input
                                    v-model="form.market"
                                    type="text"
                                    placeholder="e.g., Lilongwe Main Market, Mzuzu Market"
                                    required
                                    @input="form.errors.market = ''"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.market
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                /> -->
                                <select
                                    name="markets"
                                    id=""
                                    required
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.market
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                >
                                    <option value="" disabled>
                                        e.g., Lilongwe Main Market, Mzuzu Market
                                    </option>
                                    <option
                                        v-for="market in markets"
                                        value="market"
                                    >
                                        {{ market.market }}
                                    </option>
                                </select>
                                <p
                                    v-if="form.errors.market"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.market }}
                                </p>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Enter the name of the market where the price
                                    was recorded
                                </p>
                            </div>
                        </div>

                        <!-- Distributor -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Distributor/Supplier</label
                            >
                            <div
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    <!-- need to handle -->
                                    {{
                                        form.distributor.name || 'Local Farmers'
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="form.distributor"
                                    type="text"
                                    placeholder="e.g., Local Farmers, Wholesaler, Retailer"
                                    @input="form.errors.distributor = ''"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.distributor
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                />
                                <p
                                    v-if="form.errors.distributor"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.distributor }}
                                </p>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Leave empty for "Local Farmers"
                                </p>
                            </div>
                        </div>

                        <!-- Price -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Price (MKW)
                                <span class="text-red-500">*</span></label
                            >
                            <div
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <div class="flex items-baseline gap-2">
                                    <p
                                        class="text-2xl font-bold text-gray-900 dark:text-white"
                                    >
                                        {{ form.price }}
                                    </p>
                                    <span
                                        class="text-lg text-gray-600 dark:text-gray-400"
                                    >
                                        /{{
                                            crops.find(
                                                (crop) =>
                                                    crop.id === selectedCropId,
                                            ).unit || 'unit'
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
                                        v-model="form.price"
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        placeholder="0.00"
                                        required
                                        @input="form.errors.price = ''"
                                        :class="[
                                            'w-full rounded-lg border py-3 pr-4 pl-14 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                            form.errors.price
                                                ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                                : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                        ]"
                                        :disabled="form.processing"
                                    />
                                </div>
                                <p
                                    v-if="form.errors.price"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.price }}
                                </p>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Price per unit in Malawian Kwacha
                                </p>
                            </div>
                        </div>

                        <!-- Unit (read-only) -->
                        <div v-if="selectedCrop && mode === 'edit'">
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Unit</label
                            >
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
                                            d="M3 7.5L7.5 3m0 0L12 7.5M7.5 3v13.5m13.5 0L16.5 21m0 0L12 16.5m4.5 4.5V7.5"
                                        />
                                    </svg>
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                        >{{ selectedCrop.unit }}</span
                                    >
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
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <p class="text-gray-700 dark:text-gray-300">
                                    {{ formatDate(form.date_recorded, true) }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="form.date_recorded"
                                    type="datetime-local"
                                    @input="form.errors.date_recorded = ''"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.date_recorded
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                />
                                <p
                                    v-if="form.errors.date_recorded"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.date_recorded }}
                                </p>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Leave empty to use current date and time
                                </p>
                            </div>
                        </div>

                        <!-- Notes -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Additional Notes</label
                            >
                            <div
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{ form.notes || 'No additional notes' }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="form.notes"
                                    rows="3"
                                    placeholder="Any additional information about this price record..."
                                    @input="form.errors.notes = ''"
                                    :class="[
                                        'w-full rounded-lg border px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 focus:outline-none',
                                        form.errors.notes
                                            ? 'border-red-300 bg-red-50 dark:border-red-600 dark:bg-red-900/20'
                                            : 'border-gray-300 bg-white dark:border-gray-600 dark:bg-gray-700',
                                    ]"
                                    :disabled="form.processing"
                                ></textarea>
                                <p
                                    v-if="form.errors.notes"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    {{ form.errors.notes }}
                                </p>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Optional notes about quality, quantity
                                    available, or special conditions
                                </p>
                            </div>
                        </div>

                        <!-- Status -->
                        <div v-if="mode === 'edit'">
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Status</label
                            >
                            <div
                                v-if="!editMode && mode === 'edit'"
                                class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div class="flex items-center gap-2">
                                    <div
                                        :class="[
                                            'h-2 w-2 rounded-full',
                                            form.is_active
                                                ? 'bg-green-500'
                                                : 'bg-gray-400',
                                        ]"
                                    ></div>
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                    >
                                        {{
                                            form.is_active
                                                ? `Active (MKW${form.price})`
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
                                        v-model="form.is_active"
                                        :value="true"
                                        @change="form.errors.is_active = ''"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="form.processing"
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
                                        v-model="form.is_active"
                                        :value="false"
                                        @change="form.errors.is_active = ''"
                                        class="h-4 w-4 border-gray-300 text-blue-600 focus:ring-2 focus:ring-blue-500 dark:border-gray-600 dark:bg-gray-700 dark:focus:ring-blue-500"
                                        :disabled="form.processing"
                                    />
                                    <span
                                        class="font-medium text-gray-900 dark:text-white"
                                        >Inactive (Historical)</span
                                    >
                                </label>
                                <p
                                    v-if="form.errors.is_active"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    <!-- {{ form.errors.is_active }} -->
                                    {{ form.errors.is_active }}
                                </p>
                            </div>
                        </div>

                        <!-- Additional Info (edit mode only) -->
                        <div
                            v-if="mode === 'edit' && form.data.id"
                            class="grid grid-cols-1 gap-4 sm:grid-cols-2"
                        >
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
                                                form.data.created_at,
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
                                                form.data.updated_at,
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
                    <!-- Form Errors -->
                    <div
                        v-if="Object.keys(form.errors).length > 0"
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
                                Please fix the errors in the form.
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode for edit) -->
                        <button
                            v-if="mode === 'edit' && !editMode && form.data.id"
                            @click="confirmDelete"
                            :disabled="form.processing"
                            class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 disabled:opacity-50 dark:bg-red-700 dark:hover:bg-red-800"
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
                            Delete Record
                        </button>
                        <div v-else></div>

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button (only in edit mode for existing records) -->
                            <button
                                v-if="mode === 'edit' && !editMode"
                                @click="enableEditMode"
                                :disabled="form.processing"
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
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Edit
                            </button>
                            <button
                                v-else-if="editMode"
                                @click="cancelEditMode"
                                :disabled="form.processing"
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

                            <!-- Save button (add mode or edit mode) -->
                            <button
                                v-if="mode === 'add' || editMode"
                                @click="submitForm"
                                :disabled="form.processing || !hasChanges"
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="form.processing">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    {{
                                        mode === 'add'
                                            ? 'Adding...'
                                            : 'Saving...'
                                    }}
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
                                    {{
                                        mode === 'add'
                                            ? 'Add Record'
                                            : 'Save Changes'
                                    }}
                                </template>
                            </button>

                            <!-- Close button (view mode for edit) -->
                            <button
                                v-if="mode === 'edit' && !editMode"
                                @click="closeModal"
                                :disabled="form.processing"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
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
