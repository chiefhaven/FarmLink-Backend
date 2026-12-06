<script setup lang="ts">
import { dismissToast, toasts } from '@/lib/toasts';
import { X } from 'lucide-vue-next';
</script>

<template>
    <div
        class="pointer-events-none fixed top-4 right-4 z-[100] flex w-[min(24rem,calc(100vw-2rem))] flex-col gap-3"
        aria-live="assertive"
        aria-atomic="false"
    >
        <div
            v-for="toast in toasts"
            :key="toast.id"
            class="pointer-events-auto rounded-lg border bg-white p-4 text-gray-900 shadow-lg dark:bg-gray-900 dark:text-white"
            :class="
                toast.variant === 'success'
                    ? 'border-green-300 dark:border-green-900'
                    : 'border-red-300 dark:border-red-900'
            "
            :role="toast.variant === 'success' ? 'status' : 'alert'"
        >
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="font-semibold">{{ toast.title }}</p>
                    <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                        {{ toast.description }}
                    </p>
                </div>
                <button
                    type="button"
                    class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-800 dark:hover:text-white"
                    :aria-label="`Dismiss ${toast.title}`"
                    @click="dismissToast(toast.id)"
                >
                    <X class="size-4" />
                </button>
            </div>
        </div>
    </div>
</template>
