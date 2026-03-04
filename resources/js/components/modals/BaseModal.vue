<script setup>
import { onMounted, onUnmounted, watch } from 'vue';

const props = defineProps({
    show: Boolean,
    title: String,
    maxWidth: {
        type: String,
        default: '2xl',
    },
    closeable: {
        type: Boolean,
        default: true,
    },
});

const emit = defineEmits(['close']);

const close = () => {
    if (props.closeable) {
        emit('close');
    }
};

// Handle Escape Key
const onKeyDown = (e) => {
    if (e.key === 'Escape' && props.show) close();
};

watch(
    () => props.show,
    (val) => {
        document.body.style.overflow = val ? 'hidden' : 'auto';
    },
);

onMounted(() => window.addEventListener('keydown', onKeyDown));
onUnmounted(() => window.removeEventListener('keydown', onKeyDown));

const maxWidthClass = {
    sm: 'max-w-sm',
    md: 'max-w-md',
    lg: 'max-w-lg',
    xl: 'max-w-xl',
    '2xl': 'max-w-2xl',
}[props.maxWidth];
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-active-class="duration-300 ease-out"
            enter-from-class="opacity-0"
            enter-to-class="opacity-100"
            leave-active-class="duration-200 ease-in"
            leave-from-class="opacity-100"
            leave-to-class="opacity-0"
        >
            <div v-if="show" class="fixed inset-0 z-50 overflow-y-auto">
                <div
                    class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity dark:bg-gray-900/30"
                    @click="close"
                ></div>

                <div class="flex min-h-full items-center justify-center p-4">
                    <Transition
                        enter-active-class="duration-300 ease-out"
                        enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                        leave-active-class="duration-200 ease-in"
                        leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                        leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    >
                        <div
                            :class="[
                                'relative w-full transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800',
                                maxWidthClass,
                            ]"
                        >
                            <div
                                class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                            >
                                <div class="flex items-center justify-between">
                                    <h3
                                        class="text-xl font-semibold text-gray-900 dark:text-white"
                                    >
                                        <slot name="title">{{ title }}</slot>
                                    </h3>
                                    <button
                                        v-if="closeable"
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
                                <slot />
                            </div>

                            <div
                                v-if="$slots.footer"
                                class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                            >
                                <slot name="footer" />
                            </div>
                        </div>
                    </Transition>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
