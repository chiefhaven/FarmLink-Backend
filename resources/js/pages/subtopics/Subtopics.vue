<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircleIcon,
    ChevronDownIcon,
    ChevronUpIcon,
    EyeIcon,
    LoaderIcon,
    PenBoxIcon,
    PlusIcon,
    SaveIcon,
    SearchIcon,
    Trash2Icon,
    XIcon,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

export interface SubTopics {
    id: string;
    topic_id: string;
    title: string;
    content: string;
    video_url: string | null;
    order: number;
    created_at: string;
    updated_at: string;
    topics: {
        id: string;
        produce_id: number;
        title: string;
        image_url: string;
        body: string;
        created_at: string;
        updated_at: string;
    };
}

interface FormData {
    title: string;
    topic_id: string;
    content: string;
    video_url: string;
    order: number;
}

const subtopics = ref<SubTopics[]>([]);
const isLoading = ref(true);
const isSubmitting = ref(false);
const isDeleting = ref(false);
const errors = ref<any>(null);
const searchQuery = ref('');
const showEditModal = ref(false);
const showAddModal = ref(false);
const showDeleteModal = ref(false);
const selectedSubtopic = ref<SubTopics | null>(null);
const expandedRows = ref<Set<string>>(new Set());
const sortField = ref<'title' | 'topic' | 'order'>('order');
const sortDirection = ref<'asc' | 'desc'>('asc');
const formErrors = ref<Partial<Record<keyof FormData, string>>>({});

// Form data for editing and adding
const editForm = ref<FormData>({
    title: '',
    topic_id: '',
    content: '',
    video_url: '',
    order: 0,
});

const addForm = ref<FormData>({
    title: '',
    topic_id: '',
    content: '',
    video_url: '',
    order: 0,
});

const fetchSubtopics = async () => {
    try {
        isLoading.value = true;
        errors.value = null;
        const { data } = await axios.get('/api/subtopics');
        subtopics.value = data;
    } catch (error: any) {
        console.warn(error);
        errors.value =
            error.response?.data?.message || 'Failed to load subtopics';
    } finally {
        isLoading.value = false;
    }
};

onMounted(() => {
    fetchSubtopics();
});

// Computed properties
const filteredAndSortedSubtopics = computed(() => {
    let filtered = subtopics.value.filter(
        (subtopic) =>
            subtopic.title
                ?.toLowerCase()
                .includes(searchQuery.value.toLowerCase()) ||
            subtopic.content
                ?.toLowerCase()
                .includes(searchQuery.value.toLowerCase()) ||
            subtopic.topics?.title
                .toLowerCase()
                .includes(searchQuery.value.toLowerCase()),
    );

    return filtered.sort((a, b) => {
        let aValue, bValue;

        switch (sortField.value) {
            case 'title':
                aValue = a.title;
                bValue = b.title;
                break;
            case 'topic':
                aValue = a.topics?.title || '';
                bValue = b.topics?.title || '';
                break;
            case 'order':
                aValue = a.order;
                bValue = b.order;
                break;
            default:
                return 0;
        }

        if (sortDirection.value === 'asc') {
            return aValue > bValue ? 1 : -1;
        } else {
            return aValue < bValue ? 1 : -1;
        }
    });
});

const uniqueTopics = computed(() => {
    const topics = new Map();
    subtopics.value.forEach((subtopic) => {
        if (subtopic.topics) {
            topics.set(subtopic.topics.id, subtopic.topics.title);
        }
    });
    return Array.from(topics.entries()).map(([id, title]) => ({ id, title }));
});

const nextOrderNumber = computed(() => {
    if (subtopics.value.length === 0) return 1;
    return Math.max(...subtopics.value.map((s) => s.order)) + 1;
});

// Actions
const openAddModal = () => {
    addForm.value = {
        title: '',
        topic_id: '',
        content: '',
        video_url: '',
        order: nextOrderNumber.value,
    };
    formErrors.value = {};
    showAddModal.value = true;
};

const openEditModal = (subtopic: SubTopics) => {
    selectedSubtopic.value = subtopic;
    editForm.value = {
        title: subtopic.title,
        topic_id: subtopic.topic_id,
        content: subtopic.content,
        video_url: subtopic.video_url || '',
        order: subtopic.order,
    };
    formErrors.value = {};
    showEditModal.value = true;
};

const openDeleteModal = (subtopic: SubTopics) => {
    selectedSubtopic.value = subtopic;
    showDeleteModal.value = true;
};

const closeModals = () => {
    showEditModal.value = false;
    showAddModal.value = false;
    showDeleteModal.value = false;
    selectedSubtopic.value = null;
    formErrors.value = {};
    isSubmitting.value = false;
};

const validateForm = (form: FormData): boolean => {
    const errors: Partial<Record<keyof FormData, string>> = {};

    if (!form.title.trim()) {
        errors.title = 'Title is required';
    }
    if (!form.topic_id) {
        errors.topic_id = 'Please select a topic';
    }
    if (!form.content.trim()) {
        errors.content = 'Content is required';
    }
    if (form.order < 0) {
        errors.order = 'Order must be a positive number';
    }

    formErrors.value = errors;
    return Object.keys(errors).length === 0;
};

const handleAdd = async () => {
    if (!validateForm(addForm.value)) return;

    try {
        isSubmitting.value = true;
        const { data } = await axios.post('/subtopics', addForm.value);

        if (data) {
            fetchSubtopics();
        }

        closeModals();
    } catch (error: any) {
        console.error('Add failed:', error);
        if (error.response?.data?.errors) {
            formErrors.value = error.response.data.errors;
        } else {
            alert('Failed to add subtopic. Please try again.');
        }
        isSubmitting.value = false;
    }
};

const handleUpdate = async () => {
    if (!selectedSubtopic.value || !validateForm(editForm.value)) return;

    try {
        isSubmitting.value = true;
        const { data } = await axios.put(
            `/subtopics/${selectedSubtopic.value.id}`,
            editForm.value,
        );

        if (data) {
            fetchSubtopics();
        }

        closeModals();
    } catch (error: any) {
        console.error('Update failed:', error);
        if (error.response?.data?.errors) {
            formErrors.value = error.response.data.errors;
        } else {
            alert('Failed to update subtopic. Please try again.');
        }
        isSubmitting.value = false;
    }
};

const handleDelete = async () => {
    if (!selectedSubtopic.value) return;

    try {
        isDeleting.value = true;
        await axios.delete(`/subtopics/${selectedSubtopic.value.id}`);

        subtopics.value = subtopics.value.filter(
            (s) => s.id !== selectedSubtopic.value!.id,
        );

        closeModals();
    } catch (error: any) {
        console.error('Delete failed:', error);
        alert('Failed to delete subtopic. Please try again.');
    } finally {
        isDeleting.value = false;
    }
};

const toggleRowExpand = (id: string) => {
    const newSet = new Set(expandedRows.value);
    if (newSet.has(id)) {
        newSet.delete(id);
    } else {
        newSet.add(id);
    }
    expandedRows.value = newSet;
};

const toggleSort = (field: 'title' | 'topic' | 'order') => {
    if (sortField.value === field) {
        sortDirection.value = sortDirection.value === 'asc' ? 'desc' : 'asc';
    } else {
        sortField.value = field;
        sortDirection.value = 'asc';
    }
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Content',
        href: dashboard.url(),
    },
    {
        title: 'Subtopics',
        href: dashboard.url(),
    },
];
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Subtopic Management" />

        <div class="mx-auto max-w-7xl space-y-6 px-4 pb-20 sm:px-6">
            <!-- Header -->
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl dark:text-white"
                    >
                        Subtopic Management
                    </h1>
                    <p
                        class="text-sm text-gray-600 sm:text-base dark:text-slate-400"
                    >
                        Manage and organize your subtopics
                    </p>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm text-gray-500 dark:text-slate-500">
                        {{ filteredAndSortedSubtopics.length }} of
                        {{ subtopics.length }} subtopics
                    </span>
                    <button
                        @click="openAddModal"
                        class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition-all hover:from-blue-500 hover:to-blue-600 sm:px-5 sm:py-2.5"
                    >
                        <PlusIcon class="h-4 w-4" />
                        <span class="hidden sm:inline">Add Subtopic</span>
                    </button>
                </div>
            </div>

            <!-- Search Bar -->
            <div class="relative">
                <SearchIcon
                    class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500"
                />
                <input
                    v-model="searchQuery"
                    type="text"
                    placeholder="Search by title, content, or topic..."
                    class="w-full rounded-xl border border-gray-200 bg-white/70 py-3 pr-4 pl-10 text-sm text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-900/70 dark:text-slate-200"
                />
            </div>

            <!-- Error State -->
            <div
                v-if="errors"
                class="rounded-xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-900/50 dark:bg-rose-950/20"
            >
                <div
                    class="flex items-center gap-2 text-rose-600 dark:text-rose-400"
                >
                    <AlertCircleIcon class="h-5 w-5" />
                    <span class="text-sm font-medium">{{ errors }}</span>
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="isLoading" class="flex h-64 items-center justify-center">
                <div class="flex flex-col items-center gap-3">
                    <LoaderIcon class="h-8 w-8 animate-spin text-blue-500" />
                    <span class="text-sm text-gray-500 dark:text-slate-400"
                        >Loading subtopics...</span
                    >
                </div>
            </div>

            <!-- Success State - Table -->
            <div
                v-else-if="filteredAndSortedSubtopics.length"
                class="overflow-hidden rounded-2xl border border-gray-200/50 bg-white/30 backdrop-blur-xl dark:border-slate-800/50 dark:bg-slate-900/30"
            >
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[800px] text-left">
                        <!-- Table Header -->
                        <thead
                            class="border-b border-gray-200/50 bg-white/50 text-xs font-medium tracking-wider text-gray-500 uppercase dark:border-slate-800/50 dark:bg-slate-900/50 dark:text-slate-400"
                        >
                            <tr>
                                <th class="w-16 px-4 py-4 lg:px-6">#</th>
                                <th class="px-4 py-4 lg:px-6">
                                    <button
                                        @click="toggleSort('title')"
                                        class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-slate-300"
                                    >
                                        Title
                                        <span
                                            v-if="sortField === 'title'"
                                            class="inline-flex"
                                        >
                                            <ChevronUpIcon
                                                v-if="sortDirection === 'asc'"
                                                class="h-3 w-3"
                                            />
                                            <ChevronDownIcon
                                                v-else
                                                class="h-3 w-3"
                                            />
                                        </span>
                                    </button>
                                </th>
                                <th class="px-4 py-4 lg:px-6">
                                    <button
                                        @click="toggleSort('topic')"
                                        class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-slate-300"
                                    >
                                        Topic
                                        <span
                                            v-if="sortField === 'topic'"
                                            class="inline-flex"
                                        >
                                            <ChevronUpIcon
                                                v-if="sortDirection === 'asc'"
                                                class="h-3 w-3"
                                            />
                                            <ChevronDownIcon
                                                v-else
                                                class="h-3 w-3"
                                            />
                                        </span>
                                    </button>
                                </th>
                                <th class="px-4 py-4 lg:px-6">
                                    Content Preview
                                </th>
                                <th class="px-4 py-4 lg:px-6">
                                    <button
                                        @click="toggleSort('order')"
                                        class="flex items-center gap-1 hover:text-gray-700 dark:hover:text-slate-300"
                                    >
                                        Order
                                        <span
                                            v-if="sortField === 'order'"
                                            class="inline-flex"
                                        >
                                            <ChevronUpIcon
                                                v-if="sortDirection === 'asc'"
                                                class="h-3 w-3"
                                            />
                                            <ChevronDownIcon
                                                v-else
                                                class="h-3 w-3"
                                            />
                                        </span>
                                    </button>
                                </th>
                                <th class="w-24 px-4 py-4 lg:px-6">Actions</th>
                            </tr>
                        </thead>
                        <!-- Table Body -->
                        <tbody
                            class="divide-y divide-gray-200/30 dark:divide-slate-800/30"
                        >
                            <tr
                                v-for="(
                                    subtopic, index
                                ) in filteredAndSortedSubtopics"
                                :key="subtopic.id"
                                class="group transition-all hover:bg-gray-100/20 dark:hover:bg-slate-900/20"
                            >
                                <td class="px-4 py-4 whitespace-nowrap lg:px-6">
                                    <span
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        {{ index + 1 }}
                                    </span>
                                </td>
                                <td class="max-w-xs px-4 py-4 lg:px-6">
                                    <div class="flex items-center gap-2">
                                        <button
                                            @click="
                                                toggleRowExpand(subtopic.id)
                                            "
                                            class="rounded-lg p-1 hover:bg-gray-200/50 dark:hover:bg-slate-800/50"
                                        >
                                            <ChevronDownIcon
                                                v-if="
                                                    !expandedRows.has(
                                                        subtopic.id,
                                                    )
                                                "
                                                class="h-4 w-4 text-gray-500"
                                            />
                                            <ChevronUpIcon
                                                v-else
                                                class="h-4 w-4 text-gray-500"
                                            />
                                        </button>
                                        <span
                                            class="text-sm font-medium text-gray-900 dark:text-white"
                                        >
                                            {{ subtopic.title }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap lg:px-6">
                                    <span
                                        class="text-sm text-gray-700 dark:text-slate-300"
                                    >
                                        {{
                                            subtopic.topics?.title || 'No topic'
                                        }}
                                    </span>
                                </td>
                                <td class="max-w-md px-4 py-4 lg:px-6">
                                    <p
                                        class="truncate text-sm text-gray-600 dark:text-slate-400"
                                    >
                                        {{ subtopic.content }}
                                    </p>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap lg:px-6">
                                    <span
                                        class="inline-flex rounded-full bg-blue-100 px-2.5 py-1 text-xs font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-400"
                                    >
                                        Order {{ subtopic.order }}
                                    </span>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap lg:px-6">
                                    <div class="flex items-center gap-2">
                                        <button
                                            @click="openEditModal(subtopic)"
                                            class="rounded-lg border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-blue-600 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-blue-400"
                                            title="Edit"
                                        >
                                            <PenBoxIcon class="h-4 w-4" />
                                        </button>
                                        <button
                                            @click="openDeleteModal(subtopic)"
                                            class="rounded-lg border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-rose-600 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-rose-400"
                                            title="Delete"
                                        >
                                            <Trash2Icon class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <!-- Expanded Content Row -->
                            <tr
                                v-for="subtopic in filteredAndSortedSubtopics.filter(
                                    (s) => expandedRows.has(s.id),
                                )"
                                :key="`${subtopic.id}-expanded`"
                            >
                                <td
                                    :colspan="6"
                                    class="bg-gray-50/50 px-4 py-4 dark:bg-slate-900/50"
                                >
                                    <div class="space-y-3">
                                        <div
                                            class="flex flex-col gap-4 lg:flex-row"
                                        >
                                            <div class="flex-1">
                                                <h4
                                                    class="mb-2 text-xs font-bold tracking-wider text-gray-500 uppercase dark:text-slate-500"
                                                >
                                                    Full Content
                                                </h4>
                                                <p
                                                    class="text-sm text-gray-700 dark:text-slate-300"
                                                >
                                                    {{ subtopic.content }}
                                                </p>
                                            </div>
                                            <div
                                                v-if="subtopic.video_url"
                                                class="lg:w-80"
                                            >
                                                <h4
                                                    class="mb-2 text-xs font-bold tracking-wider text-gray-500 uppercase dark:text-slate-500"
                                                >
                                                    Video URL
                                                </h4>
                                                <a
                                                    :href="subtopic.video_url"
                                                    target="_blank"
                                                    class="flex items-center gap-1 text-sm text-blue-600 hover:underline dark:text-blue-400"
                                                >
                                                    <EyeIcon class="h-3 w-3" />
                                                    {{ subtopic.video_url }}
                                                </a>
                                            </div>
                                        </div>
                                        <div
                                            class="flex gap-4 text-xs text-gray-500 dark:text-slate-600"
                                        >
                                            <span
                                                >Created:
                                                {{
                                                    new Date(
                                                        subtopic.created_at,
                                                    ).toLocaleDateString()
                                                }}</span
                                            >
                                            <span
                                                >Updated:
                                                {{
                                                    new Date(
                                                        subtopic.updated_at,
                                                    ).toLocaleDateString()
                                                }}</span
                                            >
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="flex flex-col items-center justify-center rounded-2xl border border-gray-200/50 bg-white/20 px-4 py-16 text-center dark:border-slate-800/50 dark:bg-slate-900/20"
            >
                <div
                    class="mb-6 rounded-2xl border border-gray-200 bg-white/50 p-4 dark:border-slate-800 dark:bg-slate-900/50"
                >
                    <SearchIcon
                        class="h-10 w-10 text-gray-400 dark:text-slate-700"
                    />
                </div>
                <h3
                    class="mb-2 text-lg font-bold text-gray-800 dark:text-slate-300"
                >
                    {{
                        searchQuery ? 'No Subtopics Found' : 'No Subtopics Yet'
                    }}
                </h3>
                <p
                    class="mb-6 max-w-md text-sm text-gray-500 dark:text-slate-500"
                >
                    {{
                        searchQuery
                            ? 'Try adjusting your search terms'
                            : 'Get started by creating your first subtopic'
                    }}
                </p>
                <button
                    v-if="!searchQuery"
                    @click="openAddModal"
                    class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition-all hover:from-blue-500 hover:to-blue-600"
                >
                    <PlusIcon class="h-4 w-4" />
                    Add Subtopic
                </button>
            </div>
        </div>

        <!-- Add Modal -->
        <Teleport to="body">
            <div
                v-if="showAddModal"
                class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
                @keydown.esc="closeModals"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="closeModals"
                ></div>

                <!-- Modal Content -->
                <div
                    class="relative w-full max-w-2xl rounded-t-3xl border border-gray-200/50 bg-white/90 p-5 shadow-2xl backdrop-blur-xl sm:rounded-3xl sm:p-6 dark:border-slate-800/50 dark:bg-slate-900/90"
                >
                    <!-- Header -->
                    <div class="mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl border border-green-500/20 bg-green-500/10 p-2"
                            >
                                <PlusIcon class="h-5 w-5 text-green-400" />
                            </div>
                            <div>
                                <h2
                                    class="text-xl font-bold text-gray-900 dark:text-white"
                                >
                                    Add New Subtopic
                                </h2>
                                <p
                                    class="text-sm text-gray-500 dark:text-slate-500"
                                >
                                    Create a new subtopic
                                </p>
                            </div>
                        </div>
                        <button
                            @click="closeModals"
                            class="rounded-xl border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            <XIcon class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="handleAdd" class="space-y-4">
                        <!-- Title -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Title <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="addForm.title"
                                type="text"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.title
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                                placeholder="Enter subtopic title"
                            />
                            <p
                                v-if="formErrors.title"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.title }}
                            </p>
                        </div>

                        <!-- Topic Selection -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Topic <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="addForm.topic_id"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.topic_id
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                            >
                                <option value="" disabled>
                                    Select a topic
                                </option>
                                <option
                                    v-for="topic in uniqueTopics"
                                    :key="topic.id"
                                    :value="topic.id"
                                >
                                    {{ topic.title }}
                                </option>
                            </select>
                            <p
                                v-if="formErrors.topic_id"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.topic_id }}
                            </p>
                        </div>

                        <!-- Content -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Content <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                v-model="addForm.content"
                                rows="4"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.content
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                                placeholder="Enter subtopic content"
                            ></textarea>
                            <p
                                v-if="formErrors.content"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.content }}
                            </p>
                        </div>

                        <!-- Video URL and Order -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                                >
                                    Video URL
                                </label>
                                <input
                                    v-model="addForm.video_url"
                                    type="url"
                                    class="w-full rounded-xl border border-gray-200 bg-white/70 px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200"
                                    placeholder="https://example.com/video"
                                />
                            </div>

                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                                >
                                    Order <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="addForm.order"
                                    type="number"
                                    min="0"
                                    :class="[
                                        'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                        formErrors.order
                                            ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                            : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                    ]"
                                />
                                <p
                                    v-if="formErrors.order"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ formErrors.order }}
                                </p>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div
                            class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                        >
                            <button
                                type="button"
                                @click="closeModals"
                                class="w-full rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-sm font-medium text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 sm:w-auto dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmitting"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-green-600 to-green-700 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-green-500/30 transition-all hover:from-green-500 hover:to-green-600 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                            >
                                <SaveIcon
                                    v-if="!isSubmitting"
                                    class="h-4 w-4"
                                />
                                <LoaderIcon
                                    v-else
                                    class="h-4 w-4 animate-spin"
                                />
                                {{
                                    isSubmitting ? 'Adding...' : 'Add Subtopic'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Edit Modal -->
        <Teleport to="body">
            <div
                v-if="showEditModal && selectedSubtopic"
                class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
                @keydown.esc="closeModals"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="closeModals"
                ></div>

                <!-- Modal Content -->
                <div
                    class="relative w-full max-w-2xl rounded-t-3xl border border-gray-200/50 bg-white/90 p-5 shadow-2xl backdrop-blur-xl sm:rounded-3xl sm:p-6 dark:border-slate-800/50 dark:bg-slate-900/90"
                >
                    <!-- Header -->
                    <div class="mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl border border-blue-500/20 bg-blue-500/10 p-2"
                            >
                                <PenBoxIcon class="h-5 w-5 text-blue-400" />
                            </div>
                            <div>
                                <h2
                                    class="text-xl font-bold text-gray-900 dark:text-white"
                                >
                                    Edit Subtopic
                                </h2>
                                <p
                                    class="text-sm text-gray-500 dark:text-slate-500"
                                >
                                    Update the details below
                                </p>
                            </div>
                        </div>
                        <button
                            @click="closeModals"
                            class="rounded-xl border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            <XIcon class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Form -->
                    <form @submit.prevent="handleUpdate" class="space-y-4">
                        <!-- Title -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Title <span class="text-rose-500">*</span>
                            </label>
                            <input
                                v-model="editForm.title"
                                type="text"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.title
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                                placeholder="Enter subtopic title"
                            />
                            <p
                                v-if="formErrors.title"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.title }}
                            </p>
                        </div>

                        <!-- Topic Selection -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Topic <span class="text-rose-500">*</span>
                            </label>
                            <select
                                v-model="editForm.topic_id"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.topic_id
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                            >
                                <option value="" disabled>
                                    Select a topic
                                </option>
                                <option
                                    v-for="topic in uniqueTopics"
                                    :key="topic.id"
                                    :value="topic.id"
                                >
                                    {{ topic.title }}
                                </option>
                            </select>
                            <p
                                v-if="formErrors.topic_id"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.topic_id }}
                            </p>
                        </div>

                        <!-- Content -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Content <span class="text-rose-500">*</span>
                            </label>
                            <textarea
                                v-model="editForm.content"
                                rows="4"
                                :class="[
                                    'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                    formErrors.content
                                        ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                        : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                ]"
                                placeholder="Enter subtopic content"
                            ></textarea>
                            <p
                                v-if="formErrors.content"
                                class="mt-1 text-xs text-rose-500"
                            >
                                {{ formErrors.content }}
                            </p>
                        </div>

                        <!-- Video URL and Order -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                                >
                                    Video URL
                                </label>
                                <input
                                    v-model="editForm.video_url"
                                    type="url"
                                    class="w-full rounded-xl border border-gray-200 bg-white/70 px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200"
                                    placeholder="https://example.com/video"
                                />
                            </div>

                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                                >
                                    Order <span class="text-rose-500">*</span>
                                </label>
                                <input
                                    v-model="editForm.order"
                                    type="number"
                                    min="0"
                                    :class="[
                                        'w-full rounded-xl border px-4 py-3 text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:text-slate-200',
                                        formErrors.order
                                            ? 'border-rose-300 bg-rose-50 dark:border-rose-800 dark:bg-rose-950/20'
                                            : 'border-gray-200 bg-white/70 dark:border-slate-800 dark:bg-slate-950/70',
                                    ]"
                                />
                                <p
                                    v-if="formErrors.order"
                                    class="mt-1 text-xs text-rose-500"
                                >
                                    {{ formErrors.order }}
                                </p>
                            </div>
                        </div>

                        <!-- Form Actions -->
                        <div
                            class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                        >
                            <button
                                type="button"
                                @click="closeModals"
                                class="w-full rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-sm font-medium text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 sm:w-auto dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                :disabled="isSubmitting"
                                class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-blue-500/30 transition-all hover:from-blue-500 hover:to-blue-600 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                            >
                                <SaveIcon
                                    v-if="!isSubmitting"
                                    class="h-4 w-4"
                                />
                                <LoaderIcon
                                    v-else
                                    class="h-4 w-4 animate-spin"
                                />
                                {{
                                    isSubmitting ? 'Saving...' : 'Save Changes'
                                }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </Teleport>

        <!-- Delete Confirmation Modal -->
        <Teleport to="body">
            <div
                v-if="showDeleteModal && selectedSubtopic"
                class="fixed inset-0 z-50 flex items-end justify-center p-0 sm:items-center sm:p-4"
                @keydown.esc="closeModals"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="closeModals"
                ></div>

                <!-- Modal Content -->
                <div
                    class="relative w-full max-w-md rounded-t-3xl border border-gray-200/50 bg-white/90 p-5 shadow-2xl backdrop-blur-xl sm:rounded-3xl sm:p-6 dark:border-slate-800/50 dark:bg-slate-900/90"
                >
                    <div class="flex items-center gap-3">
                        <div
                            class="rounded-xl border border-rose-500/20 bg-rose-500/10 p-2"
                        >
                            <AlertCircleIcon class="h-5 w-5 text-rose-400" />
                        </div>
                        <h2
                            class="text-xl font-bold text-gray-900 dark:text-white"
                        >
                            Delete Subtopic
                        </h2>
                    </div>

                    <p class="mt-4 text-gray-600 dark:text-slate-400">
                        Are you sure you want to delete "<span
                            class="font-medium text-gray-900 dark:text-white"
                            >{{ selectedSubtopic.title }}</span
                        >"? This action cannot be undone.
                    </p>

                    <div
                        class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end"
                    >
                        <button
                            @click="closeModals"
                            class="w-full rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-sm font-medium text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 sm:w-auto dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            Cancel
                        </button>
                        <button
                            @click="handleDelete"
                            :disabled="isDeleting"
                            class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-rose-600 to-rose-700 px-6 py-3 text-sm font-semibold text-white shadow-lg shadow-rose-500/30 transition-all hover:from-rose-500 hover:to-rose-600 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"
                        >
                            <Trash2Icon v-if="!isDeleting" class="h-4 w-4" />
                            <LoaderIcon v-else class="h-4 w-4 animate-spin" />
                            {{ isDeleting ? 'Deleting...' : 'Delete' }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
    </AppLayout>
</template>

<style scoped>
/* Table text truncation */
.truncate {
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Custom animations */
.fade-enter-active,
.fade-leave-active {
    transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
    opacity: 0;
}
</style>
