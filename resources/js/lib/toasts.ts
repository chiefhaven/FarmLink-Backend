import { ref } from 'vue';

export interface ToastMessage {
    id: number;
    title: string;
    description: string;
    variant: 'error' | 'success';
}

export const toasts = ref<ToastMessage[]>([]);

let nextToastId = 0;
const timers = new Map<number, ReturnType<typeof setTimeout>>();

export const dismissToast = (id: number) => {
    const timer = timers.get(id);
    if (timer) {
        clearTimeout(timer);
        timers.delete(id);
    }

    toasts.value = toasts.value.filter((toast) => toast.id !== id);
};

export const addErrorToast = (description: string) => {
    const id = ++nextToastId;
    toasts.value.push({
        id,
        title: 'Request failed',
        description,
        variant: 'error',
    });
    timers.set(
        id,
        setTimeout(() => dismissToast(id), 7000),
    );
};

export const addSuccessToast = (description: string) => {
    const id = ++nextToastId;
    toasts.value.push({
        id,
        title: 'Success',
        description,
        variant: 'success',
    });
    timers.set(
        id,
        setTimeout(() => dismissToast(id), 5000),
    );
};
