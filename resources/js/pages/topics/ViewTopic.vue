<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem, type Subtopic, type Topic } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

//Props
const page = usePage();
const topics = ref(page.props.topics as Topic);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Topics Management',
        href: '#',
    },
];

// Get topics from props or fetch them
const editingSubtopicId = ref<number | null>(null);
const editingTopicId = ref<number | null>(null);
const error = ref<string | null>(null);
const expandedTopics = ref<number[]>([]);
const loading = ref(false);

// View/Edit Modal state
const editingSubtopic = ref<Subtopic | null>(null);
const editMode = ref(false);
const isFetchingSubtopic = ref(false);
const isSaving = ref(false);
const saveError = ref<string | null>(null);
const selectedSubtopic = ref<Subtopic | null>(null);
const showViewModal = ref(false);
const subtopicError = ref<string | null>(null);

// Create Modal state
const createError = ref<string | null>(null);
const isCreating = ref(false);
const showCreateModal = ref(false);

// ASSIGNABLE TO FUNCTIONS
const creatingSubtopic = ref<{
    topic_id: number | null;
    title: string;
    content: string;
    order: number;
    video_url: string;
}>({
    topic_id: null,
    title: '',
    content: '',
    order: 1,
    video_url: '',
});

// Check if there are changes in edit mode
const hasChanges = computed(() => {
    if (!selectedSubtopic.value || !editingSubtopic.value) return false;
    return (
        editingSubtopic.value.title !== selectedSubtopic.value.title ||
        editingSubtopic.value.content !== selectedSubtopic.value.content ||
        editingSubtopic.value.video_url !== selectedSubtopic.value.video_url ||
        editingSubtopic.value.order !== selectedSubtopic.value.order
    );
});

// Validate create form
const isCreateFormValid = computed(() => {
    return (
        creatingSubtopic.value.topic_id !== null &&
        creatingSubtopic.value.title.trim() !== '' &&
        creatingSubtopic.value.order > 0
    );
});

//END OF ASSIGNABLE TO FUNCTIONS

// ==================== TOPIC MODAL STATES ====================

// View/Edit Topic Modal state
const editingTopic = ref<Topic | null>(null);
const topicEditMode = ref(false);
const isFetchingTopic = ref(false);
const isSavingTopic = ref(false);
const topicSaveError = ref<string | null>(null);
const selectedTopic = ref<Topic | null>(null);
const showTopicViewModal = ref(false);

// Create Topic Modal state
const creatingTopic = ref<{
    title: string;
    description: string;
    order: number;
    icon: string;
    color: string;
    status: string;
}>({
    title: '',
    description: '',
    order: topics.value.length + 1,
    icon: '📚',
    color: '#3B82F6',
    status: 'active',
});

const topicCreateError = ref<string | null>(null);
const isCreatingTopic = ref(false);
const showCreateTopicModal = ref(false);

// Check if there are changes in topic edit mode
const hasTopicChanges = computed(() => {
    if (!selectedTopic.value || !editingTopic.value) return false;
    return (
        editingTopic.value.title !== selectedTopic.value.title ||
        editingTopic.value.description !== selectedTopic.value.description ||
        editingTopic.value.order !== selectedTopic.value.order ||
        editingTopic.value.icon !== selectedTopic.value.icon ||
        editingTopic.value.color !== selectedTopic.value.color ||
        editingTopic.value.status !== selectedTopic.value.status
    );
});

// Validate create topic form
const isCreateTopicFormValid = computed(() => {
    return (
        creatingTopic.value.title.trim() !== '' && creatingTopic.value.order > 0
    );
});

// ==================== TOPIC MODAL FUNCTIONS ====================

// Fetch topic for modal
const fetchTopic = async (id: number) => {
    isFetchingTopic.value = true;
    try {
        const response = await axios.get(`/api/topics/${id}`);
        selectedTopic.value = response.data.data;
        editingTopic.value = { ...response.data.data };
    } catch (error: any) {
        topicSaveError.value = error.message || 'Failed to fetch topic details';
    } finally {
        isFetchingTopic.value = false;
    }
};

// Open modal for viewing/editing topic
const openTopicViewModal = async (topic: Topic) => {
    showTopicViewModal.value = true;
    topicEditMode.value = false;
    await fetchTopic(topic.id);
};

// Open create topic modal
const openCreateTopicModal = () => {
    showCreateTopicModal.value = true;
    creatingTopic.value = {
        title: '',
        description: '',
        order: topics.value.length + 1,
        icon: '📚',
        color: '#3B82F6',
        status: 'active',
    };
    topicCreateError.value = null;
};

// Close create topic modal
const closeCreateTopicModal = () => {
    showCreateTopicModal.value = false;
    creatingTopic.value = {
        title: '',
        description: '',
        order: topics.value.length + 1,
        icon: '📚',
        color: '#3B82F6',
        status: 'active',
    };
    topicCreateError.value = null;
    isCreatingTopic.value = false;
};

// Close topic view modal
const closeTopicViewModal = () => {
    showTopicViewModal.value = false;
    selectedTopic.value = null;
    editingTopic.value = null;
    topicEditMode.value = false;
    topicSaveError.value = null;
};

// Enable topic editing mode
const enableTopicEditMode = () => {
    topicEditMode.value = true;
    topicSaveError.value = null;
};

// Cancel topic edit mode
const cancelTopicEditMode = () => {
    topicEditMode.value = false;
    if (selectedTopic.value) {
        editingTopic.value = { ...selectedTopic.value };
    }
    topicSaveError.value = null;
};

// Create new topic
const createTopic = async () => {
    if (!isCreateTopicFormValid.value || isCreatingTopic.value) return;

    isCreatingTopic.value = true;
    topicCreateError.value = null;

    try {
        const response = await axios.post('/api/topics', creatingTopic.value);
        const newTopic = response.data.data;

        // Add the new topic to the topics list
        topics.value.push(newTopic);

        // Close modal and reset form
        closeCreateTopicModal();
    } catch (error: any) {
        topicCreateError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to create topic';
    } finally {
        isCreatingTopic.value = false;
    }
};

// Save topic changes
const saveTopicChanges = async () => {
    if (!hasTopicChanges.value || isSavingTopic.value) return;

    isSavingTopic.value = true;
    topicSaveError.value = null;

    try {
        // Set updated_at to current time
        const updateData = {
            ...editingTopic.value,
            updated_at: new Date().toISOString(),
        };

        // Remove fields that shouldn't be updated
        delete updateData.id;
        delete updateData.created_at;
        delete updateData.subtopics;
        delete updateData.metrics;

        // API call to update topic
        const response = await axios.put(
            `/api/topics/${selectedTopic.value!.id}`,
            updateData,
        );

        // Update the selected topic with response data
        selectedTopic.value = response.data.data;
        editingTopic.value = { ...response.data.data };
        topicEditMode.value = false;

        // Update the topic in the topics list
        if (topics.value && selectedTopic.value) {
            const topicIndex = topics.value.findIndex(
                (t: Topic) => t.id === selectedTopic.value!.id,
            );
            if (topicIndex !== -1) {
                // Preserve subtopics when updating
                topics.value[topicIndex] = {
                    ...selectedTopic.value,
                    subtopics: topics.value[topicIndex].subtopics,
                    metrics: topics.value[topicIndex].metrics,
                };
            }
        }
    } catch (error: any) {
        topicSaveError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSavingTopic.value = false;
    }
};

// Handle topic deletion from modal
const handleDeleteTopic = async (topic: Topic) => {
    if (confirm(`Are you sure you want to delete topic "${topic.title}"?`)) {
        try {
            await axios.delete(`/api/topics/${topic.id}`);

            // Remove from topics list
            topics.value = topics.value.filter((t: Topic) => t.id !== topic.id);

            closeTopicViewModal();
        } catch (error: any) {
            alert(
                'Failed to delete topic: ' +
                    (error.response?.data?.message || error.message),
            );
        }
    }
};

// ==================== EXISTING FUNCTIONS (UPDATED) ====================

// Old method kept for compatibility
const addNewSubtopic = (topicId: number) => {
    openCreateModal(topicId);
};

//add a new Topic - UPDATED
const addNewTopic = () => {
    openCreateTopicModal();
};

//cancel editing
const cancelEditMode = () => {
    editMode.value = false;
    if (selectedSubtopic.value) {
        editingSubtopic.value = { ...selectedSubtopic.value };
    }
    saveError.value = null;
};

// Close create modal
const closeCreateModal = () => {
    showCreateModal.value = false;
    creatingSubtopic.value = {
        topic_id: null,
        title: '',
        content: '',
        order: 1,
        video_url: '',
    };
    createError.value = null;
    isCreating.value = false;
};

//closeViewModal
const closeViewModal = () => {
    showViewModal.value = false;
    selectedSubtopic.value = null;
    editingSubtopic.value = null;
    editMode.value = false;
    subtopicError.value = null;
    saveError.value = null;
};

// Create new subtopic
const createSubtopic = async () => {
    if (!isCreateFormValid.value || isCreating.value) return;

    isCreating.value = true;
    createError.value = null;

    try {
        const response = await axios.post('/api/subtopics', {
            ...creatingSubtopic.value,
            topic_id: creatingSubtopic.value.topic_id!,
        });

        const newSubtopic = response.data.data;

        // Update the topics list
        if (topics.value) {
            const topicIndex = topics.value.findIndex(
                (t: Topic) => t.id === creatingSubtopic.value.topic_id,
            );
            if (topicIndex !== -1) {
                if (!topics.value[topicIndex].subtopics) {
                    topics.value[topicIndex].subtopics = [];
                }
                topics.value[topicIndex].subtopics!.push(newSubtopic);
            }
        }

        // Close modal and reset form
        closeCreateModal();
    } catch (error: any) {
        createError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to create subtopic';
    } finally {
        isCreating.value = false;
    }
};

//delete subTopic
const deleteSubtopic = async (subtopicId: number, topicId: number) => {
    if (confirm('Are you sure you want to delete this subtopic?')) {
        try {
            await axios.delete(`/api/subtopics/${subtopicId}`);
            // Update the specific topic's subtopics
            const topicIndex = topics.value.findIndex(
                (t: Topic) => t.id === topicId,
            );
            if (topicIndex !== -1 && topics.value[topicIndex].subtopics) {
                topics.value[topicIndex].subtopics = topics.value[
                    topicIndex
                ].subtopics!.filter(
                    (subtopic: Subtopic) => subtopic.id !== subtopicId,
                );
            }
        } catch (err) {
            alert('Failed to delete subtopic');
        }
    }
};

//delete Topic - UPDATED
const deleteTopic = async (topicId: number) => {
    const topic = topics.value.find((t: Topic) => t.id === topicId);
    if (topic) {
        if (
            confirm(`Are you sure you want to delete topic "${topic.title}"?`)
        ) {
            try {
                await axios.delete(`/api/topics/${topicId}`);
                topics.value = topics.value.filter(
                    (t: Topic) => t.id !== topicId,
                );
            } catch (err) {
                alert('Failed to delete topic');
            }
        }
    }
};

// Edit subtopic (old method - now opens modal)
const editSubtopic = async (subtopicId: number) => {
    editingSubtopicId.value = subtopicId;
    const data = await fetchSubTopicDetails(subtopicId);
    if (data) {
        openViewModal(data);
    }
};

//editTopic - UPDATED
const editTopic = (topicId: number) => {
    const topic = topics.value.find((t: Topic) => t.id === topicId);
    if (topic) {
        openTopicViewModal(topic);
    }
};

//Enable editing
const enableEditMode = () => {
    editMode.value = true;
    saveError.value = null;
};

// Fetch subtopic for modal
const fetchSubtopic = async (id: number) => {
    isFetchingSubtopic.value = true;
    subtopicError.value = null;
    try {
        const response = await axios.get(`/api/subtopics/${id}`);
        selectedSubtopic.value = response.data.data;
        editingSubtopic.value = { ...response.data.data };
    } catch (error: any) {
        subtopicError.value =
            error.message || 'Failed to fetch subtopic details';
    } finally {
        isFetchingSubtopic.value = false;
    }
};

// fetch subtopic details
const fetchSubTopicDetails = async (subTopicId: number) => {
    return (await axios.get(`api/subtopics/${subTopicId}`)).data.data;
};

// Fetch topics if not provided via props
const fetchTopics = async () => {
    // Only fetch if topics not already passed via props
    if (topics.value.length === 0) {
        loading.value = true;
        error.value = null;

        try {
            const res = await axios.get('/api/topics');
            topics.value = res.data.data;
        } catch (err) {
            error.value = (err as Error).message || 'Error fetching topics';
        } finally {
            loading.value = false;
        }
    }
};

// Handle subtopic deletion from modal
const handleDeleteSubtopic = async (subtopic: Subtopic) => {
    if (confirm('Are you sure you want to delete this subtopic?')) {
        try {
            await axios.delete(`/api/subtopics/${subtopic.id}`);

            // Update the topics list
            if (topics.value) {
                const topicIndex = topics.value.findIndex(
                    (t: Topic) => t.id === subtopic.topic_id,
                );
                if (topicIndex !== -1 && topics.value[topicIndex].subtopics) {
                    topics.value[topicIndex].subtopics = topics.value[
                        topicIndex
                    ].subtopics!.filter((s: Subtopic) => s.id !== subtopic.id);
                }
            }

            closeViewModal();
        } catch (error: any) {
            alert(
                'Failed to delete subtopic: ' +
                    (error.response?.data?.message || error.message),
            );
        }
    }
};

// Open create subtopic modal
const openCreateModal = (topicId: number) => {
    showCreateModal.value = true;
    creatingSubtopic.value = {
        topic_id: topicId,
        title: '',
        content: '',
        order: 1,
        video_url: '',
    };
    createError.value = null;

    // Find the next available order number
    const topic = topics.value.find((t: Topic) => t.id === topicId);
    if (topic && topic.subtopics && topic.subtopics.length > 0) {
        const maxOrder = Math.max(
            ...topic.subtopics.map((s: Subtopic) => s.order || 0),
        );
        creatingSubtopic.value.order = maxOrder + 1;
    }
};

// Open modal for viewing/editing subtopic
const openViewModal = async (subtopic: Subtopic) => {
    showViewModal.value = true;
    editMode.value = false;
    await fetchSubtopic(subtopic.id);
};

// Save subtopic changes
const saveSubtopicChanges = async () => {
    if (!hasChanges.value || isSaving.value) return;

    isSaving.value = true;
    saveError.value = null;

    try {
        // Set updated_at to current time
        const updateData = {
            ...editingSubtopic.value,
            updated_at: new Date().toISOString(), // Set current time
        };

        // Remove fields that shouldn't be updated
        delete updateData.id;
        delete updateData.created_at;

        // API call to update subtopic
        const response = await axios.put(
            `/api/subtopics/${selectedSubtopic.value!.id}`,
            updateData,
        );

        // Update the selected subtopic with response data
        selectedSubtopic.value = response.data.data;
        editingSubtopic.value = { ...response.data.data };
        editMode.value = false;

        // Update the subtopic in the topics list
        if (topics.value && selectedSubtopic.value) {
            const topicIndex = topics.value.findIndex(
                (t: Topic) => t.id === selectedSubtopic.value!.topic_id,
            );
            if (topicIndex !== -1 && topics.value[topicIndex].subtopics) {
                const subtopicIndex = topics.value[
                    topicIndex
                ].subtopics!.findIndex(
                    (s: Subtopic) => s.id === selectedSubtopic.value!.id,
                );
                if (subtopicIndex !== -1) {
                    topics.value[topicIndex].subtopics![subtopicIndex] = {
                        ...selectedSubtopic.value,
                    };
                }
            }
        }
    } catch (error: any) {
        saveError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSaving.value = false;
    }
};

const toggleTopic = (topicId: number) => {
    const index = expandedTopics.value.indexOf(topicId);
    if (index > -1) {
        expandedTopics.value.splice(index, 1);
    } else {
        expandedTopics.value.push(topicId);
    }
};
</script>

<template>
    <Head title="Topics Management" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Main Content Container -->
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1
                        class="text-2xl font-bold text-gray-800 dark:text-white"
                    >
                        Topics Management
                    </h1>
                    <p class="text-gray-600 dark:text-gray-300">
                        Visualize and manage topics with their subtopics
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                        <div
                            class="text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
                            Total Topics
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{ topics!.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-green-50 p-4 dark:bg-green-900/20"
                    >
                        <div
                            class="text-sm font-medium text-green-600 dark:text-green-400"
                        >
                            Total Subtopics
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{
                                topics.reduce(
                                    (acc: any, topic: any) =>
                                        acc + (topic.subtopics?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-purple-50 p-4 dark:bg-purple-900/20"
                    >
                        <div
                            class="text-sm font-medium text-purple-600 dark:text-purple-400"
                        >
                            Active Topics (topics with Valid Subtopics)
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{
                                topics.filter((t) => t.subtopics?.length).length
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
                    Loading topics...
                </p>
            </div>

            <!-- Error State -->
            <div
                v-else-if="error"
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
                        Error loading topics
                    </h3>
                </div>
                <p class="mt-2 text-sm text-red-700 dark:text-red-400">
                    {{ error }}
                </p>
                <button
                    @click="fetchTopics"
                    class="mt-4 inline-flex items-center rounded-md bg-red-100 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-200 dark:bg-red-800/30 dark:text-red-300 dark:hover:bg-red-800/50"
                >
                    Try Again
                </button>
            </div>

            <!-- Main Content - Topics List -->
            <div
                v-else
                class="flex-1 rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="p-6">
                    <!-- Topics List -->
                    <div class="space-y-4">
                        <!-- Empty State -->
                        <div
                            v-if="topics.length === 0"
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
                                    d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                />
                            </svg>
                            <h3
                                class="mt-2 text-sm font-medium text-gray-900 dark:text-white"
                            >
                                No topics yet
                            </h3>
                            <p
                                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                            >
                                Get started by creating your first topic.
                            </p>
                            <div class="mt-6">
                                <button
                                    @click="addNewTopic"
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
                                    New Topic
                                </button>
                            </div>
                        </div>

                        <!-- Topics Cards -->
                        <div
                            v-for="(topic, index) in topics"
                            :key="topic.id"
                            class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-gray-700 dark:bg-gray-800"
                        >
                            <!-- Topic Header -->
                            <div
                                class="cursor-pointer p-5"
                                @click="toggleTopic(topic.id)"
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
                                                    {{ topic.title }}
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
                                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                                                            />
                                                        </svg>
                                                        {{
                                                            topic.subtopics
                                                                ?.length || 0
                                                        }}
                                                        subtopics
                                                    </span>
                                                    <template
                                                        v-if="topic.metrics"
                                                    >
                                                        <span
                                                            v-if="
                                                                topic.metrics
                                                                    .views
                                                            "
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
                                                                    d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                                />
                                                                <path
                                                                    stroke-linecap="round"
                                                                    stroke-linejoin="round"
                                                                    stroke-width="2"
                                                                    d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                                />
                                                            </svg>
                                                            {{
                                                                topic.metrics
                                                                    .views
                                                            }}
                                                        </span>
                                                        <span
                                                            v-if="
                                                                topic.metrics
                                                                    .questions
                                                            "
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
                                                                    d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                                                />
                                                            </svg>
                                                            {{
                                                                topic.metrics
                                                                    .questions
                                                            }}
                                                            questions
                                                        </span>
                                                    </template>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="ml-4 flex items-center gap-2">
                                        <button
                                            @click.stop="editTopic(topic.id)"
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-blue-400"
                                            title="Edit topic"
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
                                            @click.stop="deleteTopic(topic.id)"
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-red-400"
                                            title="Delete topic"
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
                                                'rotate-180':
                                                    expandedTopics.includes(
                                                        topic.id,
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

                            <!-- Subtopics Content -->
                            <div
                                v-if="expandedTopics.includes(topic.id)"
                                class="border-t border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50"
                            >
                                <div class="p-5">
                                    <div
                                        class="mb-4 flex items-center justify-between"
                                    >
                                        <h4
                                            class="text-sm font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                        >
                                            Subtopics
                                        </h4>
                                        <button
                                            @click="openCreateModal(topic.id)"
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
                                            Add Subtopic
                                        </button>
                                    </div>

                                    <div
                                        v-if="
                                            topic.subtopics &&
                                            topic.subtopics.length > 0
                                        "
                                        class="space-y-2"
                                    >
                                        <div
                                            v-for="(
                                                subtopic, subIndex
                                            ) in topic.subtopics"
                                            :key="subtopic.id"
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
                                                        {{ subtopic.title }}
                                                    </h5>
                                                    <div
                                                        class="mt-1 flex flex-wrap gap-2 text-xs text-gray-500 dark:text-gray-400"
                                                    >
                                                        <span
                                                            v-if="
                                                                subtopic.order
                                                            "
                                                            class="rounded bg-gray-100 px-2 py-0.5 dark:bg-gray-700"
                                                            >Order:
                                                            {{
                                                                subtopic.order
                                                            }}</span
                                                        >
                                                        <span
                                                            v-if="
                                                                subtopic.video_url
                                                            "
                                                            class="rounded bg-blue-100 px-2 py-0.5 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"
                                                        >
                                                            <svg
                                                                class="mr-1 -ml-0.5 inline h-3 w-3"
                                                                fill="currentColor"
                                                                viewBox="0 0 20 20"
                                                            >
                                                                <path
                                                                    d="M2 6a2 2 0 012-2h6a2 2 0 012 2v8a2 2 0 01-2 2H4a2 2 0 01-2-2V6zM14.553 7.106A1 1 0 0014 8v4a1 1 0 00.553.894l2 1A1 1 0 0018 13V7a1 1 0 00-1.447-.894l-2 1z"
                                                                />
                                                            </svg>
                                                            Video Available ->
                                                        </span>
                                                        <a
                                                            v-if="
                                                                subtopic.video_url
                                                            "
                                                            :href="
                                                                subtopic.video_url
                                                            "
                                                            target="_blank"
                                                            class="rounded-2xl bg-purple-500 p-0.5 px-1.5 text-center font-bold text-white/80"
                                                        >
                                                            Watch</a
                                                        >
                                                    </div>
                                                </div>
                                            </div>

                                            <div
                                                class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                                            >
                                                <button
                                                    @click.stop="
                                                        openViewModal(subtopic)
                                                    "
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-600 dark:text-gray-500 dark:hover:bg-blue-900/30 dark:hover:text-blue-400"
                                                    title="View/Edit subtopic"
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
                                                <button
                                                    @click.stop="
                                                        deleteSubtopic(
                                                            subtopic.id,
                                                            topic.id,
                                                        )
                                                    "
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:text-gray-500 dark:hover:bg-red-900/30 dark:hover:text-red-400"
                                                    title="Delete subtopic"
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
                                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                            />
                                        </svg>
                                        <p
                                            class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                        >
                                            No subtopics created yet
                                        </p>
                                        <button
                                            @click="openCreateModal(topic.id)"
                                            class="mt-3 inline-flex items-center rounded-md bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50"
                                        >
                                            Create first subtopic
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Topic Button -->
                    <div class="mt-6 flex justify-center">
                        <button
                            @click="addNewTopic"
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
                            Add New Topic
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- ==================== TOPIC MODALS ==================== -->

    <!-- Topic View/Edit Modal -->
    <div v-if="showTopicViewModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeTopicViewModal"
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
                            @click="closeTopicViewModal"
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

                    <!-- Success State -->
                    <div v-else-if="selectedTopic" class="space-y-6">
                        <!-- Topic ID -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Topic ID: {{ selectedTopic.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-purple-100 px-3 py-1 text-sm font-medium text-purple-800 dark:bg-purple-900/30 dark:text-purple-300"
                            >
                                Subtopics:
                                {{ selectedTopic.subtopics?.length || 0 }}
                            </span>
                        </div>

                        <!-- Icon & Color -->
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Icon</label
                                >
                                <div
                                    v-if="!topicEditMode"
                                    class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                                >
                                    <p class="text-3xl">
                                        {{ selectedTopic.icon || '📚' }}
                                    </p>
                                </div>
                                <div v-else>
                                    <input
                                        v-model="editingTopic!.icon"
                                        type="text"
                                        class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-center text-3xl transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isSavingTopic"
                                    />
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Color</label
                                >
                                <div
                                    v-if="!topicEditMode"
                                    class="rounded-lg p-4"
                                    :style="{
                                        backgroundColor:
                                            selectedTopic.color || '#3B82F6',
                                    }"
                                >
                                    <p
                                        class="text-center font-medium text-white"
                                    >
                                        {{ selectedTopic.color || '#3B82F6' }}
                                    </p>
                                </div>
                                <div v-else class="flex gap-2">
                                    <input
                                        v-model="editingTopic!.color"
                                        type="color"
                                        class="h-12 w-12 cursor-pointer rounded-lg border border-gray-300 dark:border-gray-600"
                                        :disabled="isSavingTopic"
                                    />
                                    <input
                                        v-model="editingTopic!.color"
                                        type="text"
                                        class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isSavingTopic"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Order -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Order</label
                            >
                            <div
                                v-if="!topicEditMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedTopic.order || 'Not set' }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingTopic!.order"
                                    type="number"
                                    min="1"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingTopic"
                                />
                            </div>
                        </div>

                        <!-- Title -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Title</label
                            >
                            <div
                                v-if="!topicEditMode"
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
                                    v-model="editingTopic!.title"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingTopic"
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
                                v-if="!topicEditMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        selectedTopic.description ||
                                        'No description provided'
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="editingTopic!.description"
                                    rows="4"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingTopic"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Status</label
                            >
                            <div
                                v-if="!topicEditMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <span
                                    :class="[
                                        'inline-flex items-center rounded-full px-3 py-1 text-sm font-medium',
                                        selectedTopic.status === 'active'
                                            ? 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300'
                                            : 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-300',
                                    ]"
                                >
                                    {{ selectedTopic.status }}
                                </span>
                            </div>
                            <div v-else>
                                <select
                                    v-model="editingTopic!.status"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingTopic"
                                >
                                    <option value="active">Active</option>
                                    <option value="inactive">Inactive</option>
                                </select>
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
                                    <p class="text-gray-700 dark:text-gray-300">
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
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="topicEditMode && topicSaveError"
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
                                {{ topicSaveError }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="!topicEditMode && selectedTopic"
                            @click="handleDeleteTopic(selectedTopic)"
                            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                        >
                            Delete Topic
                        </button>
                        <div v-else></div>

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button -->
                            <button
                                v-if="!topicEditMode"
                                @click="enableTopicEditMode"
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
                                @click="cancelTopicEditMode"
                                :disabled="isSavingTopic"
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
                                v-if="topicEditMode"
                                @click="saveTopicChanges"
                                :disabled="!hasTopicChanges || isSavingTopic"
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSavingTopic">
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
                                v-if="!topicEditMode"
                                @click="closeTopicViewModal"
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

    <!-- Create Topic Modal -->
    <div v-if="showCreateTopicModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeCreateTopicModal"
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
                            @click="closeCreateTopicModal"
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
                        v-if="topicCreateError"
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
                                {{ topicCreateError }}
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Icon & Color -->
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div>
                                <label
                                    for="icon"
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Icon
                                </label>
                                <input
                                    id="icon"
                                    v-model="creatingTopic.icon"
                                    type="text"
                                    placeholder="📚"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-center text-3xl transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isCreatingTopic"
                                />
                            </div>
                            <div>
                                <label
                                    for="color"
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >
                                    Color
                                </label>
                                <div class="flex gap-2">
                                    <input
                                        id="color"
                                        v-model="creatingTopic.color"
                                        type="color"
                                        class="h-12 w-12 cursor-pointer rounded-lg border border-gray-300 dark:border-gray-600"
                                        :disabled="isCreatingTopic"
                                    />
                                    <input
                                        v-model="creatingTopic.color"
                                        type="text"
                                        placeholder="#3B82F6"
                                        class="flex-1 rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                        :disabled="isCreatingTopic"
                                    />
                                </div>
                            </div>
                        </div>

                        <!-- Order -->
                        <div>
                            <label
                                for="topic_order"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Order
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="topic_order"
                                    v-model="creatingTopic.order"
                                    type="number"
                                    min="1"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        creatingTopic.order <= 0
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingTopic"
                                />
                                <div
                                    v-if="creatingTopic.order <= 0"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Order must be greater than 0
                                </div>
                            </div>
                        </div>

                        <!-- Title -->
                        <div>
                            <label
                                for="topic_title"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Title
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="topic_title"
                                    v-model="creatingTopic.title"
                                    type="text"
                                    placeholder="Enter topic title"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !creatingTopic.title.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingTopic"
                                />
                                <div
                                    v-if="!creatingTopic.title.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Title is required
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                for="topic_description"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Description
                            </label>
                            <textarea
                                id="topic_description"
                                v-model="creatingTopic.description"
                                rows="4"
                                placeholder="Enter topic description (optional)"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                :disabled="isCreatingTopic"
                            ></textarea>
                        </div>

                        <!-- Status -->
                        <div>
                            <label
                                for="topic_status"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Status
                            </label>
                            <select
                                id="topic_status"
                                v-model="creatingTopic.status"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                :disabled="isCreatingTopic"
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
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
                            @click="closeCreateTopicModal"
                            :disabled="isCreatingTopic"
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
                            @click="createTopic"
                            :disabled="
                                !isCreateTopicFormValid || isCreatingTopic
                            "
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-green-700 hover:to-green-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreatingTopic">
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
                                Create Topic
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== EXISTING SUBTOPIC MODALS ==================== -->

    <!-- Subtopic View/Edit Modal -->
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
                            Subtopic Details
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
                        v-if="isFetchingSubtopic"
                        class="flex h-64 items-center justify-center"
                    >
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading subtopic details...
                            </p>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="subtopicError"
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
                            {{ subtopicError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedSubtopic" class="space-y-6">
                        <!-- Subtopic ID -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Subtopic ID: {{ selectedSubtopic.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                Topic ID: {{ selectedSubtopic.topic_id }}
                            </span>
                        </div>

                        <!-- Order -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Order</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedSubtopic.order || 'Not set' }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingSubtopic!.order"
                                    type="number"
                                    min="1"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                />
                            </div>
                        </div>

                        <!-- Title -->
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
                                    {{ selectedSubtopic.title }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingSubtopic!.title"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                />
                            </div>
                        </div>

                        <!-- Content -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Content</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{
                                        selectedSubtopic.content ||
                                        'No content provided'
                                    }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="editingSubtopic!.content"
                                    rows="6"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Video URL -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Video URL</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <div v-if="selectedSubtopic.video_url">
                                    <a
                                        :href="selectedSubtopic.video_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300"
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
                                                d="M14.752 11.168l-3.197-2.132A1 1 0 0010 9.87v4.263a1 1 0 001.555.832l3.197-2.132a1 1 0 000-1.664z"
                                            />
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="2"
                                                d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                            />
                                        </svg>
                                        View Video
                                    </a>
                                    <p
                                        class="mt-2 text-sm break-all text-gray-600 dark:text-gray-400"
                                    >
                                        {{ selectedSubtopic.video_url }}
                                    </p>
                                </div>
                                <div v-else>
                                    <p class="text-gray-500 dark:text-gray-400">
                                        No video URL provided
                                    </p>
                                </div>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingSubtopic!.video_url"
                                    type="url"
                                    placeholder="https://example.com/video"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                />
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
                                            new Date(
                                                selectedSubtopic.created_at,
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
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            new Date(
                                                selectedSubtopic.updated_at,
                                            ).toLocaleString()
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Subtopic Selected -->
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
                            No subtopic selected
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
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ saveError }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="!editMode && selectedSubtopic"
                            @click="handleDeleteSubtopic(selectedSubtopic)"
                            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                        >
                            Delete Subtopic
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
                                @click="saveSubtopicChanges"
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

    <!-- Create Subtopic Modal -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeCreateModal"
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
                            Create New Subtopic
                        </h3>
                        <button
                            @click="closeCreateModal"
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
                        v-if="createError"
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
                                {{ createError }}
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Topic Info -->
                        <div
                            v-if="creatingSubtopic.topic_id"
                            class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                                >
                                    Topic ID: {{ creatingSubtopic.topic_id }}
                                </span>
                                <span class="text-gray-600 dark:text-gray-400">
                                    Creating subtopic for:
                                    <strong
                                        class="text-gray-900 dark:text-white"
                                    >
                                        {{
                                            topics.find(
                                                (t) =>
                                                    t.id ===
                                                    creatingSubtopic.topic_id,
                                            )?.title
                                        }}
                                    </strong>
                                </span>
                            </div>
                        </div>

                        <!-- Order -->
                        <div>
                            <label
                                for="order"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Order
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="order"
                                    v-model="creatingSubtopic.order"
                                    type="number"
                                    min="1"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        creatingSubtopic.order <= 0
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreating"
                                />
                                <div
                                    v-if="creatingSubtopic.order <= 0"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Order must be greater than 0
                                </div>
                            </div>
                        </div>

                        <!-- Title -->
                        <div>
                            <label
                                for="title"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Title
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="title"
                                    v-model="creatingSubtopic.title"
                                    type="text"
                                    placeholder="Enter subtopic title"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !creatingSubtopic.title.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreating"
                                />
                                <div
                                    v-if="!creatingSubtopic.title.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Title is required
                                </div>
                            </div>
                        </div>

                        <!-- Content -->
                        <div>
                            <label
                                for="content"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Content
                            </label>
                            <textarea
                                id="content"
                                v-model="creatingSubtopic.content"
                                rows="6"
                                placeholder="Enter subtopic content (optional)"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                :disabled="isCreating"
                            ></textarea>
                        </div>

                        <!-- Video URL -->
                        <div>
                            <label
                                for="video_url"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Video URL
                            </label>
                            <input
                                id="video_url"
                                v-model="creatingSubtopic.video_url"
                                type="url"
                                placeholder="https://example.com/video (optional)"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                :disabled="isCreating"
                            />
                            <p
                                class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                            >
                                Optional: Include a video URL for this subtopic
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
                            @click="closeCreateModal"
                            :disabled="isCreating"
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
                            @click="createSubtopic"
                            :disabled="!isCreateFormValid || isCreating"
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-green-700 hover:to-green-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreating">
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
                                Create Subtopic
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
