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
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import {
    ChevronDownIcon,
    ChevronLeftIcon,
    ChevronRightIcon,
    PlusIcon,
    XIcon,
} from 'lucide-vue-next';
import { computed, onMounted, ref, watch } from 'vue';

// Types
interface FinancialInstitution {
    id: string;
    name: string;
    address: string;
    contact: string;
    email: string;
    website: string;
    description: string;
    logo_image: string;
    created_at: string;
    updated_at: string;
}

type SortKey = 'name' | 'contact' | 'address';

// Reactive states
const financialInstitutions = ref<FinancialInstitution[]>([]);
const loading = ref(false);
const isDrawerOpen = ref(false);
const showDeleteModal = ref(false);
const itemToDelete = ref<FinancialInstitution | null>(null);
const isViewMode = ref(false);
const activeItem = ref({
    id: null as string | null,
    name: '',
    contact: '',
    address: '',
    description: '',
    logo_image: '',
    logo_file: null as File | null,
    email: '',
    website: '',
});
const isEditMode = ref(false);
const tableSearch = ref('');
const tablePage = ref(1);
const tablePageSize = ref(10);
const tableSortKey = ref<SortKey>('name');
const tableSortDirection = ref<'asc' | 'desc'>('asc');

const filteredInstitutions = computed(() => {
    const query = tableSearch.value.trim().toLowerCase();
    const filtered = financialInstitutions.value.filter((institution) => {
        if (!query) return true;
        return [
            institution.name,
            institution.contact,
            institution.email,
            institution.website,
            institution.description,
            institution.address,
        ].some((value) =>
            String(value ?? '')
                .toLowerCase()
                .includes(query),
        );
    });

    return [...filtered].sort((a, b) => {
        const comparison = String(a[tableSortKey.value] ?? '')
            .toLowerCase()
            .localeCompare(String(b[tableSortKey.value] ?? '').toLowerCase());
        return tableSortDirection.value === 'asc' ? comparison : -comparison;
    });
});

const tablePageCount = computed(() =>
    Math.max(
        1,
        Math.ceil(filteredInstitutions.value.length / tablePageSize.value),
    ),
);

const paginatedInstitutions = computed(() => {
    const start = (tablePage.value - 1) * tablePageSize.value;
    return filteredInstitutions.value.slice(
        start,
        start + tablePageSize.value,
    );
});

const tableRangeStart = computed(() =>
    filteredInstitutions.value.length
        ? (tablePage.value - 1) * tablePageSize.value + 1
        : 0,
);

const tableRangeEnd = computed(() =>
    Math.min(
        tablePage.value * tablePageSize.value,
        filteredInstitutions.value.length,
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

watch(tablePageCount, (pageCount) => {
    if (tablePage.value > pageCount) tablePage.value = pageCount;
});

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
const openDrawer = (
    item: FinancialInstitution | null = null,
    viewOnly = false,
) => {
    if (item) {
        activeItem.value = { ...item, logo_file: null };
        isEditMode.value = !viewOnly;
        isViewMode.value = viewOnly;
    } else {
        activeItem.value = {
            id: null,
            name: '',
            contact: '',
            address: '',
            description: '',
            logo_image: '',
            logo_file: null,
            email: '',
            website: '',
        };
        isEditMode.value = false;
        isViewMode.value = false;
    }
    isDrawerOpen.value = true;
};

const beginEditing = () => {
    isViewMode.value = false;
    isEditMode.value = true;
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
            const formData = new FormData();
            formData.append('_method', 'PUT');
            formData.append('name', activeItem.value.name);
            formData.append('contact', activeItem.value.contact || '');
            formData.append('address', activeItem.value.address || '');
            formData.append('description', activeItem.value.description || '');
            formData.append('email', activeItem.value.email || '');
            formData.append('website', activeItem.value.website || '');
            if (activeItem.value.logo_file) {
                formData.append('logo_image', activeItem.value.logo_file);
            }

            await axios.post(
                `financial-institutions/${activeItem.value.id}`,
                formData,
                { headers: { 'Content-Type': 'multipart/form-data' } },
            );
        } else {
            const formData = new FormData();
            formData.append('name', activeItem.value.name);
            formData.append('contact', activeItem.value.contact || '');
            formData.append('address', activeItem.value.address || '');
            formData.append('description', activeItem.value.description || '');
            formData.append('email', activeItem.value.email || '');
            formData.append('website', activeItem.value.website || '');
            if (activeItem.value.logo_file) {
                formData.append('logo_image', activeItem.value.logo_file);
            }

            await axios.post('financial-institutions', formData, {
                headers: { 'Content-Type': 'multipart/form-data' },
            });
        }

        await fetchFinancialInstitutions();
        isDrawerOpen.value = false;
        isViewMode.value = false;
        activeItem.value = {
            id: null,
            name: '',
            contact: '',
            address: '',
            description: '',
            logo_image: '',
            logo_file: null,
            email: '',
            website: '',
        };
    } catch (error) {
        console.error('Error saving institution:', error);
    }
};

const handleLogoChange = (event: Event) => {
    const input = event.target as HTMLInputElement;
    activeItem.value.logo_file = input.files?.[0] ?? null;
};

onMounted(() => {
    fetchFinancialInstitutions();
});
</script>

<template>
    <Head title="Financial Institutions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="relative min-h-[calc(100vh-100px)] overflow-hidden">
            <div class="p-8">
                <!-- Header -->
                <header
                    class="mb-10 flex flex-col justify-between gap-4 md:flex-row md:items-center"
                >
                    <div>
                        <h1
                            class="text-3xl font-black tracking-tight text-gray-900 dark:text-white"
                        >
                            Financial Institutions
                        </h1>
                        <p
                            class="text-sm text-gray-600 dark:text-brand-yellow-lighter"
                        >
                            Manage institutional partners and assets
                        </p>
                    </div>
                    <button
                        @click="openDrawer()"
                        class="flex items-center rounded-2xl bg-brand-green/60 px-8 py-3.5 font-bold text-white hover:cursor-pointer hover:bg-brand-green"
                    >
                        <PlusIcon class="h-5 w-5" /> New Institution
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
                <!-- Financial Institutions Table -->
                <div
                    v-else
                    class="rounded-xl border border-gray-200 bg-white p-4 shadow-sm sm:p-6 dark:border-gray-800 dark:bg-gray-900"
                >
                    <div class="space-y-4">
                        <div
                            class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <Input
                                v-model="tableSearch"
                                type="search"
                                placeholder="Search financial institutions..."
                                class="sm:max-w-sm"
                            />
                            <div class="flex items-center gap-2">
                                <label
                                    for="financial-institution-page-size"
                                    class="text-sm text-gray-600 dark:text-gray-300"
                                >
                                    Rows per page
                                </label>
                                <select
                                    id="financial-institution-page-size"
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
                                            class="h-10 w-20 px-4 text-left align-middle font-medium"
                                        >
                                            Logo
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            <button
                                                type="button"
                                                class="flex items-center gap-1 font-medium"
                                                @click="setTableSort('name')"
                                            >
                                                Institution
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
                                                @click="
                                                    setTableSort('contact')
                                                "
                                            >
                                                Contact
                                                <ChevronDownIcon
                                                    class="h-4 w-4 transition-transform"
                                                    :class="{
                                                        'rotate-180':
                                                            tableSortKey ===
                                                                'contact' &&
                                                            tableSortDirection ===
                                                                'desc',
                                                    }"
                                                />
                                            </button>
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            Description
                                        </th>
                                        <th
                                            class="h-10 px-4 text-left align-middle font-medium"
                                        >
                                            <button
                                                type="button"
                                                class="flex items-center gap-1 font-medium"
                                                @click="
                                                    setTableSort('address')
                                                "
                                            >
                                                Address
                                                <ChevronDownIcon
                                                    class="h-4 w-4 transition-transform"
                                                    :class="{
                                                        'rotate-180':
                                                            tableSortKey ===
                                                                'address' &&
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
                                    <tr
                                        v-for="(
                                            institution, index
                                        ) in paginatedInstitutions"
                                        :key="institution.id"
                                        class="border-b border-gray-100 transition-colors hover:bg-gray-50/80 dark:border-gray-800 dark:hover:bg-gray-800/50"
                                    >
                                        <td
                                            class="p-4 align-middle font-medium text-gray-500"
                                        >
                                            {{ tableRangeStart + index }}
                                        </td>
                                        <td class="p-4 align-middle">
                                            <div
                                                class="flex h-10 w-10 items-center justify-center overflow-hidden rounded-lg border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900"
                                            >
                                                <img
                                                    :src="institution.logo_image"
                                                    :alt="`${institution.name} logo`"
                                                    class="h-full w-full object-contain"
                                                    @error="
                                                        (event) => {
                                                            (
                                                                event.target as HTMLImageElement
                                                            ).src = `https://ui-avatars.com/api/?name=${encodeURIComponent(institution.name)}&background=4299e1&color=fff&bold=true&size=48`;
                                                        }
                                                    "
                                                />
                                            </div>
                                        </td>
                                        <td class="p-4 align-middle">
                                            <div
                                                class="font-medium text-gray-900 dark:text-white"
                                            >
                                                {{ institution.name }}
                                            </div>
                                        </td>
                                        <td class="p-4 align-middle">
                                            <div>
                                                {{
                                                    institution.contact || '-'
                                                }}
                                            </div>
                                            <div
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                {{ institution.email || '-' }}
                                            </div>
                                            <div
                                                v-if="institution.website"
                                                class="text-xs text-gray-500 dark:text-gray-400"
                                            >
                                                {{ institution.website }}
                                            </div>
                                        </td>
                                        <td
                                            class="max-w-xs p-4 align-middle"
                                        >
                                            <p
                                                class="line-clamp-2 text-sm text-gray-600 dark:text-gray-300"
                                            >
                                                {{
                                                    institution.description ||
                                                    '-'
                                                }}
                                            </p>
                                        </td>
                                        <td
                                            class="max-w-[220px] truncate p-4 align-middle"
                                            :title="institution.address"
                                        >
                                            {{
                                                institution.address || '-'
                                            }}
                                        </td>
                                        <td
                                            class="p-4 text-right align-middle"
                                        >
                                            <DropdownMenu>
                                                <DropdownMenuTrigger as-child>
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
                                                            openDrawer(
                                                                institution,
                                                                true,
                                                            )
                                                        "
                                                    >
                                                        View
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        @click="
                                                            openDrawer(
                                                                institution,
                                                            )
                                                        "
                                                    >
                                                        Edit
                                                    </DropdownMenuItem>
                                                    <DropdownMenuItem
                                                        class="text-red-600 focus:text-red-600"
                                                        @click="
                                                            confirmDelete(
                                                                institution,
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
                                        v-if="paginatedInstitutions.length === 0"
                                        class="border-b"
                                    >
                                        <td
                                            colspan="7"
                                            class="h-24 p-4 text-center text-gray-500"
                                        >
                                            No financial institutions match
                                            your search.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div
                            v-if="filteredInstitutions.length > 0"
                            class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                        >
                            <p class="text-sm text-gray-600 dark:text-gray-300">
                                Showing {{ tableRangeStart }}-{{
                                    tableRangeEnd
                                }}
                                of {{ filteredInstitutions.length }}
                            </p>
                            <div class="flex items-center gap-2">
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="tablePage <= 1"
                                    @click="tablePage--"
                                >
                                    <ChevronLeftIcon class="mr-1 h-4 w-4" />
                                    Previous
                                </Button>
                                <span
                                    class="min-w-20 text-center text-sm text-gray-600 dark:text-gray-300"
                                >
                                    Page {{ tablePage }} of
                                    {{ tablePageCount }}
                                </span>
                                <Button
                                    variant="outline"
                                    size="sm"
                                    :disabled="tablePage >= tablePageCount"
                                    @click="tablePage++"
                                >
                                    Next
                                    <ChevronRightIcon class="ml-1 h-4 w-4" />
                                </Button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Create/Edit Modal -->
            <Transition name="fade">
                <div
                    v-if="isDrawerOpen"
                    class="fixed inset-0 z-50 overflow-y-auto"
                >
                    <div
                        class="fixed inset-0 bg-gray-950/50 backdrop-blur-sm"
                        @click="isDrawerOpen = false"
                    ></div>
                    <div
                        class="relative flex min-h-full items-center justify-center p-4"
                    >
                        <div
                            class="relative flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 bg-white shadow-2xl dark:border-gray-700 dark:bg-gray-800"
                        >
                            <div
                                class="flex shrink-0 items-center justify-between border-b border-gray-200 bg-gray-50 px-6 py-5 dark:border-gray-700 dark:bg-gray-800"
                            >
                                <h2
                                    class="text-xl font-semibold text-gray-900 dark:text-white"
                                >
                                    {{
                                        isViewMode
                                            ? 'Financial Institution Details'
                                            : isEditMode
                                              ? 'Edit Financial Institution'
                                              : 'Add Financial Institution'
                                    }}
                                </h2>
                                <button
                                    type="button"
                                    aria-label="Close"
                                    @click="isDrawerOpen = false"
                                    class="rounded-lg p-2 text-gray-400 transition-colors hover:bg-gray-200 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                                >
                                    <XIcon class="h-5 w-5" />
                                </button>
                            </div>

                            <div
                                class="min-h-0 flex-1 space-y-5 overflow-y-auto px-6 py-6"
                            >
                                <div>
                                    <label
                                        for="institution-name"
                                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        Institution Name
                                    </label>
                                    <p
                                        v-if="isViewMode"
                                        class="rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                    >
                                        {{ activeItem.name || 'Not provided' }}
                                    </p>
                                    <input
                                        v-else
                                        id="institution-name"
                                        v-model="activeItem.name"
                                        type="text"
                                        placeholder="Enter institution name"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                    />
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label
                                            for="institution-email"
                                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                        >
                                            Email Address
                                        </label>
                                        <p
                                            v-if="isViewMode"
                                            class="rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                activeItem.email ||
                                                'Not provided'
                                            }}
                                        </p>
                                        <input
                                            v-else
                                            id="institution-email"
                                            v-model="activeItem.email"
                                            type="email"
                                            placeholder="name@example.com"
                                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="institution-contact"
                                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                        >
                                            Contact Number
                                        </label>
                                        <p
                                            v-if="isViewMode"
                                            class="rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                activeItem.contact ||
                                                'Not provided'
                                            }}
                                        </p>
                                        <input
                                            v-else
                                            id="institution-contact"
                                            v-model="activeItem.contact"
                                            type="tel"
                                            placeholder="Phone number"
                                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                        />
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div>
                                        <label
                                            for="institution-address"
                                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                        >
                                            Address
                                        </label>
                                        <p
                                            v-if="isViewMode"
                                            class="rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                activeItem.address ||
                                                'Not provided'
                                            }}
                                        </p>
                                        <input
                                            v-else
                                            id="institution-address"
                                            v-model="activeItem.address"
                                            type="text"
                                            placeholder="Physical address"
                                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                        />
                                    </div>
                                    <div>
                                        <label
                                            for="institution-website"
                                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                        >
                                            Website
                                        </label>
                                        <p
                                            v-if="isViewMode"
                                            class="break-all rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                activeItem.website ||
                                                'Not provided'
                                            }}
                                        </p>
                                        <input
                                            v-else
                                            id="institution-website"
                                            v-model="activeItem.website"
                                            type="url"
                                            placeholder="https://example.com"
                                            class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label
                                        for="institution-description"
                                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        Description
                                    </label>
                                    <p
                                        v-if="isViewMode"
                                        class="min-h-12 whitespace-pre-line rounded-lg border border-gray-200 p-3 text-gray-700 dark:border-gray-700 dark:text-gray-300"
                                    >
                                        {{
                                            activeItem.description ||
                                            'Not provided'
                                        }}
                                    </p>
                                    <textarea
                                        v-else
                                        id="institution-description"
                                        v-model="activeItem.description"
                                        placeholder="Describe this institution"
                                        rows="4"
                                        class="w-full resize-y rounded-lg border border-gray-300 bg-white px-4 py-3 text-sm transition-colors placeholder:text-gray-400 focus:border-brand-green focus:ring-2 focus:ring-brand-green/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-brand-yellow"
                                    ></textarea>
                                </div>

                                <div>
                                    <label
                                        for="institution-logo"
                                        class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                    >
                                        {{
                                            isViewMode
                                                ? 'Institution Logo'
                                                : isEditMode
                                                ? 'Replace Institution Logo'
                                                : 'Institution Logo'
                                        }}
                                    </label>
                                    <input
                                        v-if="!isViewMode"
                                        id="institution-logo"
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,image/gif"
                                        @change="handleLogoChange"
                                        class="w-full rounded-lg border border-gray-300 bg-white text-sm text-gray-700 file:mr-4 file:border-0 file:bg-gray-100 file:px-4 file:py-3 file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 dark:file:bg-gray-600 dark:file:text-white dark:hover:file:bg-gray-500"
                                    />
                                    <p
                                        v-if="!isViewMode && activeItem.logo_file"
                                        class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        Selected: {{ activeItem.logo_file.name }}
                                    </p>
                                    <p
                                        v-if="!isViewMode"
                                        class="mt-2 text-xs text-gray-500 dark:text-gray-400"
                                    >
                                        {{
                                            isEditMode
                                                ? 'Choose a new image to replace the current logo, or leave empty to keep it.'
                                                : 'JPEG, PNG, WebP or GIF. Maximum 2 MB.'
                                        }}
                                    </p>
                                    <img
                                        v-if="activeItem.logo_image"
                                        :src="activeItem.logo_image"
                                        alt="Current institution logo"
                                        class="mt-3 h-16 w-16 rounded-lg border border-gray-200 object-contain dark:border-gray-700"
                                    />
                                    <p
                                        v-else-if="isViewMode"
                                        class="text-sm text-gray-500 dark:text-gray-400"
                                    >
                                        No logo provided
                                    </p>
                                </div>
                            </div>

                            <div
                                class="flex shrink-0 justify-end gap-3 border-t border-gray-200 bg-white px-6 py-4 dark:border-gray-700 dark:bg-gray-800"
                            >
                                <button
                                    v-if="!isViewMode"
                                    type="button"
                                    @click="isDrawerOpen = false"
                                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Cancel
                                </button>
                                <button
                                    v-if="isViewMode"
                                    type="button"
                                    @click="isDrawerOpen = false"
                                    class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Close
                                </button>
                                <button
                                    v-if="isViewMode"
                                    type="button"
                                    @click="beginEditing"
                                    class="inline-flex items-center gap-2 rounded-lg bg-brand-green px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-green/90 dark:bg-brand-yellow dark:text-gray-900 dark:hover:bg-brand-yellow/90"
                                >
                                    Edit
                                </button>
                                <button
                                    v-if="!isViewMode"
                                    type="button"
                                    @click="handleSave"
                                    class="inline-flex items-center gap-2 rounded-lg bg-brand-green px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-brand-green/90 dark:bg-brand-yellow dark:text-gray-900 dark:hover:bg-brand-yellow/90"
                                >
                                    {{
                                        isEditMode
                                            ? 'Save Changes'
                                            : 'Create Institution'
                                    }}
                                </button>
                            </div>
                        </div>
                    </div>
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
