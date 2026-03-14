<script setup lang="ts">
import { computed } from 'vue';
import AlertError from './../AlertError.vue'; // Adjust path as needed

interface Props {
    title: string;
    description?: string;
    items: any[];
    labelPlural?: string;
    subLabelPlural?: string;
    childrenKey?: string;
    // Status Props
    loading?: boolean;
    errors?: string[];
}

const props = withDefaults(defineProps<Props>(), {
    labelPlural: 'Items',
    subLabelPlural: 'Sub-items',
    childrenKey: 'subtopics',
    loading: false,
    errors: () => [],
});

defineEmits(['retry']);

const totalSubItems = computed(() => {
    return props.items.data.reduce(
        (acc: any, item: any) => acc + (item[props.childrenKey]?.length || 0),
        0,
    );
});

const activeItemsCount = computed(() => {
    return props.items.data.filter(
        (item: any) => item[props.childrenKey]?.length > 0,
    ).length;
});
</script>

<template>
    <div class="space-y-4">
        <AlertError
            v-if="errors.length > 0"
            :errors="errors"
            :title="`Issue loading ${labelPlural.toLowerCase()}`"
        />

        <div
            v-if="loading"
            class="animate-pulse rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700"
        >
            <div class="mb-2 h-7 w-1/4 rounded bg-gray-200"></div>
            <div class="mb-6 h-4 w-1/3 rounded bg-gray-100"></div>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div
                    v-for="i in 3"
                    :key="i"
                    class="h-24 rounded-lg bg-gray-50"
                ></div>
            </div>
        </div>

        <div
            v-else
            class="rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:bg-background"
        >
            <div class="mb-2">
                <h1 class="text-2xl font-bold text-brand-green dark:text-white">
                    {{ title }}
                </h1>
                <p
                    v-if="description"
                    class="text-gray-600 dark:text-brand-yellow-lighter"
                >
                    {{ description }}
                </p>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div
                    class="border-gray rounded-lg border-1 p-4 shadow-sm dark:border dark:border-white"
                >
                    <div
                        class="text-sm font-medium text-brand-green dark:text-white"
                    >
                        Total {{ labelPlural }}
                    </div>
                    <div
                        class="text-brand-white mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                    >
                        {{ items.total }}
                    </div>
                </div>

                <div
                    class="border-gray rounded-lg border-1 p-4 shadow-sm dark:border dark:border-white"
                >
                    <div
                        class="text-sm font-medium text-brand-green dark:text-white"
                    >
                        {{ subLabelPlural }} (on this page)
                    </div>
                    <div
                        class="mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                    >
                        {{ totalSubItems }}
                    </div>
                </div>

                <div
                    class="border-gray rounded-lg border-1 p-4 shadow-sm dark:border dark:border-white"
                >
                    <div
                        class="text-sm font-medium text-brand-green dark:text-white"
                    >
                        {{ labelPlural }} with {{ subLabelPlural }} (on this
                        page)
                    </div>
                    <div
                        class="mt-1 text-2xl font-semibold text-brand-yellow dark:text-white"
                    >
                        {{ activeItemsCount }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
