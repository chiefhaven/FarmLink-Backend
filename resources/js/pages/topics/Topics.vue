<script setup lang="ts">
//UpdateMode
const editMode = ref(false);
const editingTopic = ref<Topic | null>(null);
const isSaving = ref(false);
const saveError = ref<string | null>(null);

// Enable edit mode
const enableEditMode = () => {
    if (!selectedTopic.value) return;

    editingTopic.value = {
        ...selectedTopic.value,
        title: selectedTopic.value.title,
        body: selectedTopic.value.body,
    };
    editMode.value = true;
    saveError.value = null;
};

// Cancel edit mode
const cancelEditMode = () => {
    editMode.value = false;
    editingTopic.value = null;
    saveError.value = null;
};

// Check if changes have been made
const hasChanges = computed(() => {
    if (!selectedTopic.value || !editingTopic.value) return false;

    return (
        editingTopic.value.title !== selectedTopic.value.title ||
        editingTopic.value.body !== selectedTopic.value.body
    );
});
// Save changes
const saveChanges = async () => {
    if (!selectedTopic.value || !editingTopic.value || !hasChanges.value)
        return;

    isSaving.value = true;
    saveError.value = null;

    try {
        // Validate required fields
        if (
            !editingTopic.value.title.trim() ||
            !editingTopic.value.body.trim()
        ) {
            saveError.value = 'Both title and body are required';
            return;
        }
        const tmstmp = Date.now();
        const date = new Date(tmstmp);

        const Y = date.getFullYear();
        const m = (date.getMonth() + 1).toString().padStart(2, '0');
        const d = date.getDate().toString().padStart(2, '0');

        const H = date.getHours().toString().padStart(2, '0');
        const i = date.getMinutes().toString().padStart(2, '0');
        const s = date.getSeconds().toString().padStart(2, '0');

        const customDate = `${Y}-${m}-${d} ${H}:${i}:${s}`;

        await axios.put(`/api/topics/${selectedTopic.value.id}`, {
            title: editingTopic.value.title,
            body: editingTopic.value.body,
            updated_at: customDate,
        });

        // Update the selected topic with edited data
        selectedTopic.value.title = editingTopic.value.title;
        selectedTopic.value.body = editingTopic.value.body;
        selectedTopic.value.updated_at = new Date(customDate).toLocaleString();

        // Also update the topic in the topics list
        const topicIndex = topics.value.findIndex(
            (t) => t.id === selectedTopic.value?.id,
        );
        if (topicIndex !== -1) {
            topics.value[topicIndex].title = editingTopic.value.title;
            topics.value[topicIndex].body = editingTopic.value.body;
            topics.value[topicIndex].updated_at =
                selectedTopic.value.updated_at;
        }

        // Exit edit mode
        cancelEditMode();
    } catch (err: any) {
        saveError.value = err.response?.data?.message || 'Error updating topic';
    } finally {
        isSaving.value = false;
    }
};
//EndOfUpdateMode
//newTopic
const showNewTopicModal = ref(false);
const newTopicForm = ref({
    title: '',
    body: '',
});
const isSubmitting = ref(false);
const formError = ref<string | null>(null);

// Create topic function
const createTopic = async () => {
    isSubmitting.value = true;
    formError.value = null;

    try {
        // Validate required fields
        if (
            !newTopicForm.value.title.trim() ||
            !newTopicForm.value.body.trim()
        ) {
            formError.value = 'Both title and body are required';
            return;
        }

        await axios.post('/api/topics', {
            title: newTopicForm.value.title,
            body: newTopicForm.value.body,
        });

        // Reset form and close modal
        resetNewTopicForm();
        showNewTopicModal.value = false;

        // Refresh the topics list
        fetchTopics();
    } catch (err: any) {
        formError.value = err.response?.data?.message || 'Error creating topic';
    } finally {
        isSubmitting.value = false;
    }
};

// Reset new topic form
const resetNewTopicForm = () => {
    newTopicForm.value = {
        title: '',
        body: '',
    };
    formError.value = null;
};

// Open new topic modal
const openNewTopicModal = () => {
    resetNewTopicForm();
    showNewTopicModal.value = true;
};

// Close new topic modal
const closeNewTopicModal = () => {
    showNewTopicModal.value = false;
    resetNewTopicForm();
};

// Update the handleKeydown function to handle Escape key for both modals

//end of newTopic

import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, onMounted, ref } from 'vue';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Topics',
        href: '',
    },
];

const topics = ref([]);
const loading = ref(false);
const error = ref<string | null>(null);
let count = 1;

// Filters
const filters = ref({
    search: '',
    sortBy: 'id',
    sortOrder: 'asc',
    perPage: 10,
});

// Modal state
const showViewModal = ref(false);
const selectedTopic = ref<Topic | null>(null);
const isFetchingTopic = ref(false);
const topicError = ref<string | null>(null);

// Computed properties for filtered topics
const filteredTopics = computed(() => {
    let result = [...topics.value];

    // Search filter
    if (filters.value.search) {
        const searchTerm = filters.value.search.toLowerCase();
        result = result.filter(
            (topic) =>
                topic.title.toLowerCase().includes(searchTerm) ||
                topic.body.toLowerCase().includes(searchTerm),
        );
    }

    // Sort
    result.sort((a, b) => {
        let aValue = a[filters.value.sortBy];
        let bValue = b[filters.value.sortBy];

        if (filters.value.sortBy === 'created_at') {
            aValue = new Date(aValue);
            bValue = new Date(bValue);
        }

        if (aValue < bValue) return filters.value.sortOrder === 'asc' ? -1 : 1;
        if (aValue > bValue) return filters.value.sortOrder === 'asc' ? 1 : -1;
        return 0;
    });

    // Pagination
    if (filters.value.perPage) {
        result = result.slice(0, filters.value.perPage);
    }

    return result;
});

const hasActiveFilters = computed(() => {
    return (
        filters.value.search !== '' ||
        filters.value.sortBy !== 'id' ||
        filters.value.sortOrder !== 'asc'
    );
});

//consider making this a service
const fetchTopics = async () => {
    loading.value = true;
    error.value = null;

    try {
        const res = await axios.get('/api/topics');
        topics.value = res.data.data;
        count = 1;
    } catch (err) {
        error.value = (err as Error).message || 'Error fetching topics';
    } finally {
        loading.value = false;
    }
};

// consider making this a service too
const fetchTopicDetails = async (id: number) => {
    isFetchingTopic.value = true;
    topicError.value = null;

    try {
        // fetch the specific topic from  api:show
        const res = await axios.get(`/api/topics/${id}`);
        selectedTopic.value = res.data.data;
    } catch (err) {
        topicError.value =
            (err as Error).message || 'Error fetching topic details';
    } finally {
        isFetchingTopic.value = false;
    }
};

const setSelectedTopic = async (id: number) => {
    // Reset edit mode when opening a new topic
    cancelEditMode();
    await fetchTopicDetails(id);
    showViewModal.value = true;
};

const closeViewModal = () => {
    showViewModal.value = false;
    selectedTopic.value = null;
    topicError.value = null;
    cancelEditMode(); // Reset edit mode
};

// consider making this a service as well
const handleDeleteTopic = async (topic: any) => {
    if (!confirm(`Are you sure you want to delete topic "${topic.title}"?`))
        return;

    try {
        await axios.delete(`/api/topics/${topic.id}`);
        fetchTopics();
        // If the deleted topic is currently being viewed, close the modal
        if (selectedTopic.value?.id === topic.id) {
            closeViewModal();
        }
    } catch (error) {
        console.error('Error deleting topic:', error);
    }
};

const resetFilters = () => {
    filters.value = {
        search: '',
        sortBy: 'id',
        sortOrder: 'asc',
        perPage: 10,
    };
};

const retryLoading = () => {
    fetchTopics();
};

// Close modal when pressing Escape key
const handleKeydown = (event: KeyboardEvent) => {
    if (event.key === 'Escape') {
        if (showViewModal.value && editMode.value) {
            cancelEditMode();
        } else if (showViewModal.value) {
            closeViewModal();
        }
        if (showNewTopicModal.value) {
            closeNewTopicModal();
        }
    }
};

// Add event listener for keyboard events
onMounted(() => {
    fetchTopics();
    document.addEventListener('keydown', handleKeydown);
});

// Clean up event listener
import { onUnmounted } from 'vue';
onUnmounted(() => {
    document.removeEventListener('keydown', handleKeydown);
});
</script>

<template>
    <Head title="Topics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header with new topic button -->
            <div
                class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
            >
                <div>
                    <h1
                        class="text-2xl font-bold text-gray-800 dark:text-gray-100"
                    >
                        Topics Management
                    </h1>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                        Manage and organize your topics
                    </p>
                </div>
                <a @click="openNewTopicModal" class="cursor-pointer">
                    <button @click="openNewTopicModal" class="inline-flex">
                        <div
                            class="flex h-11 items-center justify-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-5 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md active:scale-[0.98]"
                        >
                            <!-- add -->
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
                            New Topic
                        </div>
                    </button>
                </a>
            </div>

            <!-- Filters Section -->
            <div
                class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm dark:border-gray-700 dark:bg-gray-800"
            >
                <div
                    class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <h3
                        class="text-lg font-semibold text-gray-800 dark:text-gray-100"
                    >
                        Filters
                    </h3>
                    <button
                        @click="resetFilters"
                        class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-gray-800 dark:text-gray-400 dark:hover:text-gray-300"
                    >
                        <!-- reset -->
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
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
                            />
                        </svg>
                        Reset Filters
                    </button>
                </div>

                <div
                    class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4"
                >
                    <!-- Search Filter -->
                    <div>
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >Search</label
                        >
                        <div class="relative">
                            <svg
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"
                                />
                            </svg>
                            <input
                                v-model="filters.search"
                                type="text"
                                placeholder="Search topics..."
                                class="w-full rounded-lg border border-gray-300 bg-gray-50 py-2.5 pr-4 pl-10 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                            />
                        </div>
                    </div>

                    <!-- Sort Filter -->
                    <div>
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >Sort By</label
                        >
                        <select
                            v-model="filters.sortBy"
                            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                        >
                            <option value="id">ID</option>
                            <option value="title">Title</option>
                            <option value="created_at">Date Created</option>
                        </select>
                    </div>

                    <!-- Sort Order -->
                    <div>
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >Order</label
                        >
                        <select
                            v-model="filters.sortOrder"
                            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                        >
                            <option value="asc">Ascending</option>
                            <option value="desc">Descending</option>
                        </select>
                    </div>

                    <!-- Items Per Page -->
                    <div>
                        <label
                            class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                            >Items Per Page</label
                        >
                        <select
                            v-model="filters.perPage"
                            class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-2.5 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                    </div>
                </div>

                <!-- Active Filters Badges -->
                <div
                    v-if="hasActiveFilters"
                    class="mt-4 flex flex-wrap items-center gap-2"
                >
                    <span
                        class="text-sm font-medium text-gray-600 dark:text-gray-400"
                        >Active filters:</span
                    >
                    <template v-if="filters.search">
                        <span
                            class="inline-flex items-center gap-1 rounded-full bg-blue-100 px-3 py-1 text-xs font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                        >
                            Search: {{ filters.search }}
                            <button
                                @click="filters.search = ''"
                                class="ml-1 hover:text-blue-600"
                            >
                                <!-- close -->
                                <svg
                                    class="h-3 w-3"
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
                        </span>
                    </template>
                </div>
            </div>

            <!-- Topics Table Section -->
            <div
                class="rounded-xl border border-gray-200 bg-white shadow-sm dark:border-gray-700 dark:bg-gray-800"
            >
                <!-- Table Header -->
                <div
                    class="border-b border-gray-200 px-5 py-4 dark:border-gray-700"
                >
                    <div
                        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
                    >
                        <h3
                            class="text-lg font-semibold text-gray-800 dark:text-gray-100"
                        >
                            Topics List
                        </h3>
                        <div class="text-sm text-gray-500 dark:text-gray-400">
                            Showing {{ filteredTopics.length }} of
                            {{ topics.length }} topic{{
                                topics.length !== 1 ? 's' : ''
                            }}
                        </div>
                    </div>
                </div>

                <!-- Loading State -->
                <template v-if="loading">
                    <div class="flex h-64 items-center justify-center">
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading topics...
                            </p>
                        </div>
                    </div>
                </template>

                <!-- Error State -->
                <template v-else-if="error">
                    <div
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-red-100 p-3 dark:bg-red-900/20"
                        >
                            <!-- alert -->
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
                            {{ error }}
                        </p>
                        <button
                            @click="retryLoading"
                            class="rounded-lg bg-red-600 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                        >
                            Retry Loading
                        </button>
                    </div>
                </template>

                <!-- Success State -->
                <template v-else>
                    <div class="overflow-x-auto">
                        <table
                            class="min-w-full divide-y divide-gray-200 dark:divide-gray-700"
                        >
                            <!-- //table headings -->
                            <thead class="bg-gray-50 dark:bg-gray-700/50">
                                <tr>
                                    <th
                                        class="px-5 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                    >
                                        #
                                    </th>
                                    <th
                                        class="px-5 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                    >
                                        Title
                                    </th>
                                    <th
                                        class="px-5 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                    >
                                        Description
                                    </th>
                                    <th
                                        class="px-5 py-3 text-left text-xs font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                    >
                                        Actions
                                    </th>
                                </tr>
                            </thead>
                            <!-- table body -->
                            <tbody
                                class="divide-y divide-gray-200 bg-white dark:divide-gray-700 dark:bg-gray-800"
                            >
                                <tr
                                    v-for="(topic, index) in filteredTopics"
                                    :key="topic.id"
                                    class="transition-colors hover:bg-gray-50/50 dark:hover:bg-gray-700/30"
                                >
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <span
                                            class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                                        >
                                            {{ index + 1 }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div
                                            class="text-sm font-medium text-gray-900 dark:text-gray-100"
                                        >
                                            {{ topic.title }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div
                                            class="max-w-xs text-sm text-gray-600 dark:text-gray-300"
                                        >
                                            <div class="line-clamp-2">
                                                {{ topic.body }}
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-4 whitespace-nowrap">
                                        <div
                                            class="flex items-center justify-center gap-3"
                                        >
                                            <!-- View button -->
                                            <button
                                                @click="
                                                    setSelectedTopic(topic?.id)
                                                "
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 transition-all hover:bg-blue-100 hover:shadow-sm dark:bg-blue-900/20 dark:text-blue-300 dark:hover:bg-blue-900/30"
                                            >
                                                <!-- eye-outlined -->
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
                                                View
                                            </button>
                                            <!-- Delete button -->
                                            <button
                                                @click="
                                                    handleDeleteTopic(topic)
                                                "
                                                class="inline-flex items-center gap-1.5 rounded-lg bg-red-50 px-3 py-1.5 text-sm font-medium text-red-700 transition-all hover:bg-red-100 hover:shadow-sm dark:bg-red-900/20 dark:text-red-300 dark:hover:bg-red-900/30"
                                            >
                                                <!-- trash -->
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
                                                Delete
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Empty State -->
                    <div
                        v-if="filteredTopics.length === 0 && !loading"
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-gray-100 p-4 dark:bg-gray-700"
                        >
                            <!-- file -->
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
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                />
                            </svg>
                        </div>
                        <p
                            class="mb-2 text-lg font-medium text-gray-700 dark:text-gray-300"
                        >
                            No topics found
                        </p>
                        <p
                            class="mb-4 text-center text-sm text-gray-500 dark:text-gray-400"
                        >
                            {{
                                hasActiveFilters
                                    ? 'Try adjusting your filters or'
                                    : ''
                            }}
                            <a
                                href=""
                                class="font-medium text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
                            >
                                create a new topic
                            </a>
                        </p>
                    </div>

                    <!-- Pagination -->
                    <div
                        v-if="filteredTopics.length > 0"
                        class="border-t border-gray-200 px-5 py-4 dark:border-gray-700"
                    >
                        <div
                            class="flex flex-col items-center justify-between gap-4 sm:flex-row"
                        >
                            <div
                                class="text-sm text-gray-500 dark:text-gray-400"
                            >
                                Showing
                                {{
                                    Math.min(
                                        filteredTopics.length,
                                        filters.perPage,
                                    )
                                }}
                                of {{ topics.length }} entries
                            </div>
                            <div class="flex gap-2">
                                <button
                                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    <!-- chevron-left -->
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
                                            d="M15 19l-7-7 7-7"
                                        />
                                    </svg>
                                    Previous
                                </button>
                                <button
                                    class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-3 py-2 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                                >
                                    Next
                                    <!-- chevron-right -->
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
                                            d="M9 5l7 7-7 7"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- View Modal -->
        <div v-if="showViewModal" class="fixed inset-0 z-50 overflow-y-auto">
            <!-- Backdrop -->
            <div
                class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
                @click="closeViewModal"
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
                                Topic Details
                            </h3>
                            <button
                                @click="closeViewModal"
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
                            v-if="isFetchingTopic"
                            class="flex h-64 items-center justify-center"
                        >
                            <div class="text-center">
                                <div
                                    class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                                ></div>
                                <p class="text-gray-600 dark:text-gray-400">
                                    Loading topic details...
                                </p>
                            </div>
                        </div>

                        <!-- Error State -->
                        <div
                            v-else-if="topicError"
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
                                {{ topicError }}
                            </p>
                        </div>

                        <!-- Success State -->
                        <div v-else-if="selectedTopic" class="space-y-6">
                            <!-- Topic ID -->
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                                >
                                    Topic ID: {{ selectedTopic.id }}
                                </span>
                            </div>

                            <!-- Topic Title -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Title</label
                                >
                                <div
                                    v-if="!editMode"
                                    class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                                >
                                    <p
                                        class="text-lg font-semibold text-gray-900 dark:text-white"
                                    >
                                        {{ selectedTopic.title }}
                                    </p>
                                </div>
                                <div v-else>
                                    <input
                                        v-model="editingTopic.title"
                                        type="text"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isSaving"
                                    />
                                </div>
                            </div>

                            <!-- Topic Description -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Description</label
                                >
                                <div
                                    v-if="!editMode"
                                    class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                                >
                                    <p
                                        class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                    >
                                        {{ selectedTopic.body }}
                                    </p>
                                </div>
                                <div v-else>
                                    <textarea
                                        v-model="editingTopic.body"
                                        rows="6"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isSaving"
                                    ></textarea>
                                </div>
                            </div>

                            <!-- Additional Info (placeholder for more fields) -->
                            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div>
                                    <label
                                        class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                        >Created</label
                                    >
                                    <div
                                        class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                    >
                                        <p
                                            class="text-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                new Date(
                                                    selectedTopic.created_at,
                                                ).toLocaleDateString()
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
                                        <p
                                            class="text-gray-700 dark:text-gray-300"
                                        >
                                            {{
                                                new Date(
                                                    selectedTopic.updated_at,
                                                ).toLocaleString()
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- No Topic Selected -->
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
                                        d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                    />
                                </svg>
                            </div>
                            <p class="text-gray-600 dark:text-gray-400">
                                No topic selected
                            </p>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div
                        class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                    >
                        <!-- Save Error Message -->
                        <div
                            v-if="editMode && saveError"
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
                                <p
                                    class="text-sm text-red-700 dark:text-red-400"
                                >
                                    {{ saveError }}
                                </p>
                            </div>
                        </div>

                        <div class="flex justify-between">
                            <!-- Left side: Delete button (only in view mode) -->
                            <button
                                v-if="!editMode && selectedTopic"
                                @click="handleDeleteTopic(selectedTopic)"
                                class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                            >
                                Delete Topic
                            </button>
                            <div v-else></div>
                            <!-- Empty div for spacing -->

                            <!-- Right side: Action buttons -->
                            <div class="flex gap-3">
                                <!-- Edit/Cancel button -->
                                <button
                                    v-if="!editMode"
                                    @click="enableEditMode"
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
                                    @click="cancelEditMode"
                                    :disabled="isSaving"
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
                                    v-if="editMode"
                                    @click="saveChanges"
                                    :disabled="!hasChanges || isSaving"
                                    class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <template v-if="isSaving">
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
                                    v-if="!editMode"
                                    @click="closeViewModal"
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

        <!-- New Topic Modal -->
        <div
            v-if="showNewTopicModal"
            class="fixed inset-0 z-50 overflow-y-auto"
        >
            <!-- Backdrop -->
            <div
                class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
                @click="closeNewTopicModal"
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
                                Create New Topic
                            </h3>
                            <button
                                @click="closeNewTopicModal"
                                class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                            >
                                <!-- close -->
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
                        <!-- Error Message -->
                        <div
                            v-if="formError"
                            class="mb-4 rounded-lg bg-red-50 p-4 dark:bg-red-900/20"
                        >
                            <div class="flex items-center gap-2">
                                <!-- alert -->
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
                                <p
                                    class="text-sm text-red-700 dark:text-red-400"
                                >
                                    {{ formError }}
                                </p>
                            </div>
                        </div>

                        <!-- Form Fields -->
                        <div class="space-y-6">
                            <!-- Title Field -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    Title
                                    <span class="text-red-500">*</span>
                                </label>
                                <input
                                    v-model="newTopicForm.title"
                                    type="text"
                                    placeholder="Enter topic title"
                                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSubmitting"
                                />
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Enter a descriptive title for your topic
                                </p>
                            </div>

                            <!-- Body Field -->
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-700 dark:text-gray-300"
                                >
                                    Description
                                    <span class="text-red-500">*</span>
                                </label>
                                <textarea
                                    v-model="newTopicForm.body"
                                    placeholder="Enter topic description"
                                    rows="6"
                                    class="w-full rounded-lg border border-gray-300 bg-gray-50 px-4 py-3 text-sm transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSubmitting"
                                ></textarea>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Provide detailed information about your
                                    topic
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Modal Footer -->
                    <div
                        class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                    >
                        <div class="flex justify-end gap-3">
                            <button
                                @click="closeNewTopicModal"
                                :disabled="isSubmitting"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Cancel
                            </button>
                            <button
                                @click="createTopic"
                                :disabled="isSubmitting"
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSubmitting">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    Creating...
                                </template>
                                <template v-else>
                                    <!-- add -->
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
                                    Create Topic
                                </template>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
