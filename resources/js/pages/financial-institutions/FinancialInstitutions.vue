<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

// Types
interface FinancialInstitution {
    id: number;
    name: string;
    address: string;
    contact: string;
    description: string;
    logo_image: string;
    created_at: string;
    updated_at: string;
}

// Reactive states
const financialInstitutions = ref<FinancialInstitution[]>([]);
const loading = ref(false);
const isDrawerOpen = ref(false);
const showDeleteModal = ref(false);
const itemToDelete = ref<FinancialInstitution | null>(null);
const activeItem = ref({
    id: null as number | null,
    name: '',
    contact: '',
    address: '',
    description: '',
    logo_image: '',
});
const isEditMode = ref(false);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Financial Institutions',
        href: '',
    },
];

// Fetch institutions
const fetchFinancialInstitutions = async () => {
    loading.value = true;
    try {
        const res = await axios.get('api/financial-institutions');
        financialInstitutions.value = res.data.data;
    } catch (error) {
        console.error('Error fetching institutions:', error);
    } finally {
        loading.value = false;
    }
};

// Open drawer for create/edit
const openDrawer = (item: FinancialInstitution | null = null) => {
    if (item) {
        activeItem.value = { ...item };
        isEditMode.value = true;
    } else {
        activeItem.value = {
            id: null,
            name: '',
            contact: '',
            address: '',
            description: '',
            logo_image: '',
        };
        isEditMode.value = false;
    }
    isDrawerOpen.value = true;
};

// Confirm delete
const confirmDelete = (item: FinancialInstitution) => {
    itemToDelete.value = item;
    showDeleteModal.value = true;
};

// Execute delete
const executeDelete = async () => {
    if (!itemToDelete.value) return;

    try {
        await axios.delete(`financial-institutions/${itemToDelete.value.id}`);
        await fetchFinancialInstitutions();
        showDeleteModal.value = false;
        itemToDelete.value = null;
    } catch (error) {
        console.error('Error deleting institution:', error);
    }
};

// Handle save::Note this handles both create and Edit
const handleSave = async () => {
    try {
        if (isEditMode.value && activeItem.value.id) {
            //remove unwanted data for the update
            //copy the id before deleting it
            //update the Updated_at value
            activeItem.value.updated_at = new Date().toISOString();
            // console.log('Updating', { ...activeItem.value });//use this line for debug only
            await axios.put(`financial-institutions/${activeItem.value.id}`, {
                ...activeItem.value,
            });
        } else {
            await axios.post('financial-institutions', {
                ...activeItem.value, //to capture single attributes
                created_at: new Date().toISOString(),
                updated_at: new Date().toISOString(),
            });
        }

        await fetchFinancialInstitutions();
        isDrawerOpen.value = false;
        activeItem.value = {
            id: null,
            name: '',
            contact: '',
            address: '',
            description: '',
            logo_image: '',
        };
    } catch (error) {
        console.error('Error saving institution:', error);
    }
};

// Format date
const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};

onMounted(() => {
    fetchFinancialInstitutions();
});
</script>

<template>
    <Head title="Financial Institutions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="relative min-h-[calc(100vh-100px)] overflow-hidden bg-gradient-to-br from-[#0F172A] via-[#1e293b] to-[#0F172A]"
        >
            <div class="p-8">
                <!-- Header -->
                <header
                    class="mb-10 flex flex-col justify-between gap-4 md:flex-row md:items-center"
                >
                    <div>
                        <h1
                            class="text-3xl font-black tracking-tight text-white"
                        >
                            Financial Institutions
                        </h1>
                        <p class="text-sm text-gray-400">
                            Manage institutional partners and assets
                        </p>
                    </div>
                    <button
                        @click="openDrawer()"
                        class="rounded-2xl bg-gradient-to-r from-[#4299e1] to-[#2c5282] px-8 py-3.5 font-bold text-white shadow-lg shadow-[#4299e1]/20 transition-all hover:scale-[1.02] hover:shadow-xl hover:shadow-[#4299e1]/30"
                    >
                        + New Institution
                    </button>
                </header>

                <!-- Loading State -->
                <div
                    v-if="loading"
                    class="flex items-center justify-center py-20"
                >
                    <div class="space-y-4 text-center">
                        <div
                            class="mx-auto h-12 w-12 animate-spin rounded-full border-b-2 border-[#4299e1]"
                        ></div>
                        <p class="text-gray-400">Loading institutions...</p>
                    </div>
                </div>

                <!-- Empty State -->
                <div
                    v-else-if="financialInstitutions.length === 0"
                    class="rounded-[2rem] border border-gray-800/50 bg-gradient-to-br from-gray-900/50 to-gray-900/30 p-12 text-center backdrop-blur-sm"
                >
                    <div class="mx-auto max-w-md space-y-6">
                        <div
                            class="mx-auto flex h-24 w-24 items-center justify-center rounded-full bg-gradient-to-br from-gray-800 to-gray-900"
                        >
                            <svg
                                class="h-12 w-12 text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                                />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-white">
                                No institutions found
                            </h3>
                            <p class="mt-2 text-gray-400">
                                Start by adding your first financial institution
                            </p>
                        </div>
                        <button
                            @click="openDrawer()"
                            class="mt-4 rounded-2xl bg-gradient-to-r from-[#4299e1] to-[#2c5282] px-8 py-3 font-bold text-white transition-all hover:shadow-lg hover:shadow-[#4299e1]/20"
                        >
                            Add Institution
                        </button>
                    </div>
                </div>

                <!-- Institutions Grid -->
                <div
                    v-else
                    class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3"
                >
                    <div
                        v-for="institution in financialInstitutions"
                        :key="institution.id"
                        class="group rounded-[2rem] border border-gray-800/50 bg-gradient-to-br from-gray-900/50 to-gray-900/30 p-6 backdrop-blur-sm transition-all duration-500 hover:border-gray-700 hover:shadow-2xl hover:shadow-[#4299e1]/10"
                    >
                        <!-- Card Header -->
                        <div class="mb-6 flex items-start justify-between">
                            <div
                                class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl border border-gray-800 bg-gradient-to-br from-gray-800 to-gray-900"
                            >
                                <img
                                    :src="institution.logo_image"
                                    class="h-full w-full bg-white object-contain"
                                    @error="
                                        (e) =>
                                            (e.target.src = `https://ui-avatars.com/api/?name=${institution.name}&background=4299e1&color=fff&bold=true`)
                                    "
                                />
                            </div>
                            <div
                                class="flex gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                            >
                                <button
                                    @click="openDrawer(institution)"
                                    class="rounded-xl p-2 text-gray-400 backdrop-blur-sm hover:bg-gray-800/50 hover:text-[#4299e1]"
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
                                            d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
                                        />
                                    </svg>
                                </button>
                                <button
                                    @click="confirmDelete(institution)"
                                    class="rounded-xl p-2 text-gray-400 backdrop-blur-sm hover:bg-red-900/20 hover:text-red-400"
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
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <!-- Card Content -->
                        <h3 class="text-lg font-bold text-white">
                            {{ institution.name }}
                        </h3>
                        <p
                            class="mt-1 text-xs font-semibold tracking-widest text-[#4299e1] uppercase"
                        >
                            {{ institution.contact || 'No contact info' }}
                        </p>
                        <p class="mt-3 line-clamp-2 text-sm text-gray-400">
                            {{ institution.description || institution.name }}
                        </p>

                        <!-- Additional Info -->
                        <div class="mt-6 space-y-2">
                            <div
                                v-if="institution.address"
                                class="flex items-center gap-2 text-xs text-gray-500"
                            >
                                <svg
                                    class="h-3.5 w-3.5"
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
                                <span class="truncate">{{
                                    institution.address
                                }}</span>
                            </div>
                        </div>

                        <!-- Card Footer -->
                        <div
                            class="mt-6 flex justify-between border-t border-gray-800/50 pt-4 text-xs text-gray-500"
                        >
                            <span
                                >Created
                                {{ formatDate(institution.created_at) }}</span
                            >
                            <span
                                >Updated
                                {{ formatDate(institution.updated_at) }}</span
                            >
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create/Edit Drawer -->
            <Transition name="slide">
                <div
                    v-if="isDrawerOpen"
                    class="absolute inset-y-0 right-0 z-40 flex w-full max-w-md flex-col border-l border-gray-800/50 bg-gradient-to-b from-[#0F172A] to-[#1e293b] p-10 shadow-[-20px_0_50px_rgba(0,0,0,0.3)] backdrop-blur-xl"
                >
                    <button
                        @click="isDrawerOpen = false"
                        class="absolute top-8 right-8 text-gray-400 hover:text-white"
                    >
                        <svg
                            class="h-6 w-6"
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

                    <h2 class="mb-2 text-2xl font-black text-white">
                        {{ isEditMode ? 'Update' : 'Register' }} Institution
                    </h2>
                    <p class="mb-10 text-sm text-gray-400">
                        {{ isEditMode ? 'Edit ' : 'Register ' }}Financial
                        Institution Details
                    </p>

                    <div class="space-y-8">
                        <!-- Name -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Name
                            </label>
                            <input
                                v-model="activeItem.name"
                                placeholder="Enter institution name"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>

                        <!-- Email -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Email
                            </label>
                            <input
                                type="email"
                                v-model="activeItem.email"
                                placeholder="Company email address"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>
                        <!-- Contact -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Contact
                            </label>
                            <input
                                v-model="activeItem.contact"
                                placeholder="Phone number or email"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>

                        <!-- Address -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Address
                            </label>
                            <input
                                v-model="activeItem.address"
                                placeholder="Physical address"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>

                        <!-- Description -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Description
                            </label>
                            <textarea
                                v-model="activeItem.description"
                                placeholder="enter description"
                                rows="3"
                                class="w-full resize-none border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            ></textarea>
                        </div>

                        <!-- Website URL -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Website URL
                            </label>
                            <input
                                v-model="activeItem.website"
                                :placeholder="
                                    'https://' + activeItem.name + '.com'
                                "
                                type="url"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>
                        <!-- Logo URL -->
                        <div
                            class="border-b border-gray-800 pb-2 transition-all focus-within:border-[#4299e1]"
                        >
                            <label
                                class="block text-[10px] font-bold tracking-tighter text-gray-400 uppercase"
                            >
                                Logo URL
                            </label>
                            <input
                                v-model="activeItem.logo_image"
                                placeholder="https://example.com/logo.png"
                                type="url"
                                class="w-full border-none bg-transparent p-0 text-lg font-medium text-white placeholder-gray-600 focus:ring-0"
                            />
                        </div>
                    </div>

                    <button
                        @click="handleSave"
                        class="mt-auto rounded-2xl bg-gradient-to-r from-[#4299e1] to-[#2c5282] py-4 font-bold text-white transition-all hover:shadow-lg hover:shadow-[#4299e1]/20"
                    >
                        {{
                            isEditMode ? 'Save Changes' : 'Complete Onboarding'
                        }}
                    </button>
                </div>
            </Transition>

            <!-- Delete Confirmation Modal -->
            <Transition name="fade">
                <div
                    v-if="showDeleteModal"
                    class="absolute inset-0 z-50 flex items-center justify-center bg-black/60 p-6 backdrop-blur-md"
                >
                    <div
                        class="w-full max-w-sm rounded-[2.5rem] border border-gray-800/50 bg-gradient-to-br from-gray-900 to-gray-900/90 p-10 text-center shadow-2xl backdrop-blur-xl"
                    >
                        <div
                            class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-red-900/20 text-red-400"
                        >
                            <svg
                                class="h-10 w-10"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-4v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                />
                            </svg>
                        </div>
                        <h3 class="mb-2 text-2xl font-black text-white">
                            Are you sure?
                        </h3>
                        <p class="mb-8 text-sm text-gray-400">
                            This action is permanent. <br /><b
                                class="text-[#4299e1]"
                                >{{ itemToDelete?.name }}</b
                            >
                            will be removed.
                        </p>
                        <div class="flex gap-3">
                            <button
                                @click="showDeleteModal = false"
                                class="flex-1 rounded-2xl border border-gray-700/50 bg-gray-800/50 py-4 font-bold text-gray-300 transition-all hover:bg-gray-800"
                            >
                                Cancel
                            </button>
                            <button
                                @click="executeDelete"
                                class="flex-1 rounded-2xl border border-red-700/50 bg-gradient-to-r from-red-600 to-red-700 py-4 font-bold text-white transition-all hover:shadow-lg hover:shadow-red-600/20"
                            >
                                Delete
                            </button>
                        </div>
                    </div>
                </div>
            </Transition>
        </div>
    </AppLayout>
</template>

<style scoped>
/* Smooth slide transition for drawer */
.slide-enter-active,
.slide-leave-active {
    transition: all 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.slide-enter-from,
.slide-leave-to {
    transform: translateX(100%);
    opacity: 0;
}

/* Fade transition for modal */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.3s ease;
}
.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}

/* Custom scrollbar */
::-webkit-scrollbar {
    width: 8px;
}

::-webkit-scrollbar-track {
    background: rgba(255, 255, 255, 0.05);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb {
    background: rgba(255, 255, 255, 0.1);
    border-radius: 4px;
}

::-webkit-scrollbar-thumb:hover {
    background: rgba(255, 255, 255, 0.2);
}

/* Line clamp utility */
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

/* Glassmorphism effect */
.backdrop-blur-xl {
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
}

/* Gradient text utility */
.gradient-text {
    background: linear-gradient(135deg, #4299e1 0%, #2c5282 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
}
</style>
