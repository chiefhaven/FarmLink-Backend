<script setup lang="ts">
interface Topic {
    id: number | string;
    title: string;
    body: string;
    image_url?: string;
    produce_id?: number | string;
    subtopics?: any[];
    created_at: string;
    updated_at: string;
}

const props = defineProps<{
    show: boolean;
    topic: Topic | null;
    editingTopic: Topic | null;
    editMode: boolean;
    isFetching: boolean;
    isSaving: boolean;
    saveError: string | null;
    hasChanges: boolean;
    produces: any[]; // Used for the produce name lookup
}>();

const emit = defineEmits([
    'close',
    'edit',
    'cancel',
    'save',
    'delete',
    'update:editingTopic',
]);

// Helper to find produce name
const getProduceName = (id: any) => {
    const produce = props.produces.find((p) => p.id === id);
    return produce ? produce.name : 'unknown produce';
};

// Handle Backdrop click
const close = () => emit('close');
</script>

<template>
    <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="close"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            {{ editMode ? 'Edit Topic' : 'Topic Details' }}
                        </h3>
                        <button
                            @click="close"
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

                <div class="px-6 py-4">
                    <div
                        v-if="isFetching"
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

                    <div v-else-if="topic" class="space-y-6">
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Topic ID: {{ topic.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-purple-100 px-3 py-1 text-sm font-medium text-purple-800 dark:bg-purple-900/30 dark:text-purple-300"
                            >
                                Subtopics: {{ topic.subtopics?.length || 0 }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                {{ getProduceName(topic.produce_id) }}
                            </span>
                        </div>

                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Image</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p class="truncate">
                                    {{
                                        topic.image_url ||
                                        'https://default-image.png'
                                    }}
                                </p>
                            </div>
                            <input
                                v-else
                                v-model="editingTopic!.image_url"
                                type="text"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :disabled="isSaving"
                            />
                        </div>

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
                                    {{ topic.title }}
                                </p>
                            </div>
                            <input
                                v-else
                                v-model="editingTopic!.title"
                                type="text"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :disabled="isSaving"
                            />
                        </div>

                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Body</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{ topic.body || 'No body provided' }}
                                </p>
                            </div>
                            <textarea
                                v-else
                                v-model="editingTopic!.body"
                                rows="4"
                                class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 dark:border-gray-600 dark:bg-gray-700 dark:text-white"
                                :disabled="isSaving"
                            ></textarea>
                        </div>
                    </div>
                </div>

                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div
                        v-if="editMode && saveError"
                        class="mb-4 rounded-lg bg-red-50 p-3 dark:bg-red-900/20"
                    >
                        <p class="text-sm text-red-700 dark:text-red-400">
                            {{ saveError }}
                        </p>
                    </div>

                    <div class="flex justify-between">
                        <button
                            v-if="!editMode && topic"
                            @click="emit('delete', topic)"
                            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white hover:bg-red-700"
                        >
                            Delete Topic
                        </button>
                        <div v-else></div>

                        <div class="flex gap-3">
                            <button
                                v-if="!editMode"
                                @click="emit('edit')"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium dark:text-gray-300"
                            >
                                Edit
                            </button>
                            <button
                                v-else
                                @click="emit('cancel')"
                                :disabled="isSaving"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium dark:text-gray-300"
                            >
                                Cancel
                            </button>

                            <button
                                v-if="editMode"
                                @click="emit('save')"
                                :disabled="!hasChanges || isSaving"
                                class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-4 py-2.5 text-sm font-medium text-white disabled:opacity-50"
                            >
                                {{ isSaving ? 'Saving...' : 'Save Changes' }}
                            </button>
                            <button
                                v-if="!editMode"
                                @click="close"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium dark:text-gray-300"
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
