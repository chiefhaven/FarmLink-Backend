<script setup>
import BaseModal from './BaseModal.vue';

const props = defineProps({
    show: Boolean,
    isCreatingTopic: Boolean,
    topicCreateError: String,
    creatingTopic: Object, // { image_url, title, body, produce_id }
    produces: Array,
    isCreateTopicFormValid: Boolean,
});

const emit = defineEmits(['close', 'submit']);
</script>

<template>
    <BaseModal :show="show" title="Create New Topic" @close="emit('close')">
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

        <div class="space-y-6">
            <div>
                <label
                    for="icon"
                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                    >Image</label
                >
                <input
                    id="icon"
                    v-model="creatingTopic.image_url"
                    type="text"
                    placeholder="https://example.com/image.png"
                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 dark:bg-gray-700 dark:text-white"
                    :disabled="isCreatingTopic"
                />
            </div>

            <div>
                <label
                    for="topic_title"
                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                    >Title <span class="text-red-500">*</span></label
                >
                <input
                    id="topic_title"
                    v-model="creatingTopic.title"
                    type="text"
                    :class="[
                        !creatingTopic.title?.trim()
                            ? 'border-red-300'
                            : 'border-gray-300',
                        'w-full rounded-lg border px-4 py-3 text-lg font-semibold dark:bg-gray-700 dark:text-white',
                    ]"
                    :disabled="isCreatingTopic"
                />
            </div>
        </div>

        <template #footer>
            <div class="flex justify-end gap-3">
                <button
                    @click="emit('close')"
                    :disabled="isCreatingTopic"
                    class="px-4 py-2.5 text-sm font-medium text-gray-700 dark:text-gray-300"
                >
                    Cancel
                </button>
                <button
                    @click="emit('submit')"
                    :disabled="!isCreateTopicFormValid || isCreatingTopic"
                    class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm"
                >
                    <span
                        v-if="isCreatingTopic"
                        class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"
                    ></span>
                    {{ isCreatingTopic ? 'Creating...' : 'Create Topic' }}
                </button>
            </div>
        </template>
    </BaseModal>
</template>
