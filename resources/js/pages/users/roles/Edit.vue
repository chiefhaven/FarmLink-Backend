<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type AppPageProps, type BreadcrumbItem, type PermissionSummary, type RoleSummary } from '@/types';
import { Head, router, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { addSuccessToast } from '@/lib/toasts';
import { computed, ref } from 'vue';

const props = defineProps<{
    role: RoleSummary;
    permissions: PermissionSummary[];
}>();

const page = usePage<AppPageProps>();
const form = ref({
    name: props.role.name,
    description: props.role.description || '',
    permissionIds: [...props.role.permission_ids],
});
const isSaving = ref(false);
const statusError = ref('');

const canEditRole = computed(
    () => props.role.slug !== 'super-admin' || page.props.auth.user.role === 'super-admin',
);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Users', href: '/users' },
    { title: 'Roles', href: '/users/roles' },
    { title: 'Edit role', href: `/users/roles/${props.role.id}/edit` },
];

const groupedPermissions = computed(() => {
    const groups: Record<string, PermissionSummary[]> = {};

    props.permissions.forEach((permission) => {
        const group = permission.group_name || 'Other';
        groups[group] ??= [];
        groups[group].push(permission);
    });

    return groups;
});

const togglePermission = (permissionId: number, checked: boolean) => {
    if (checked && !form.value.permissionIds.includes(permissionId)) {
        form.value.permissionIds = [...form.value.permissionIds, permissionId];
    } else if (!checked) {
        form.value.permissionIds = form.value.permissionIds.filter((id) => id !== permissionId);
    }
};

const saveRole = async () => {
    statusError.value = '';
    isSaving.value = true;

    try {
        await axios.put(`/users/roles/${props.role.id}`, {
            name: form.value.name,
            description: form.value.description,
            permission_ids: form.value.permissionIds,
        });
        addSuccessToast('Role permissions saved successfully.');
        router.visit('/users/roles');
    } catch (error: unknown) {
        statusError.value = axios.isAxiosError(error)
            ? error.response?.data?.message || 'Failed to save role permissions.'
            : error instanceof Error
              ? error.message
              : 'Failed to save role permissions.';
    } finally {
        isSaving.value = false;
    }
};
</script>

<template>
    <Head :title="`Edit ${role.name}`" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="mx-auto flex min-h-full w-full max-w-5xl flex-1 flex-col gap-6 p-4 md:p-6">
            <header class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Edit role permissions</h1>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Manage access granted to users assigned to {{ role.name }}.
                    </p>
                </div>
                <Button as="a" href="/users/roles" variant="outline">Back to roles</Button>
            </header>

            <section class="space-y-5 rounded-xl border bg-background p-5">
                <div class="space-y-2">
                    <label for="role-name" class="text-sm font-medium">Role name</label>
                    <Input id="role-name" v-model="form.name" :disabled="!canEditRole" />
                </div>

                <div class="space-y-2">
                    <label for="role-description" class="text-sm font-medium">Description</label>
                    <Input
                        id="role-description"
                        v-model="form.description"
                        :disabled="!canEditRole"
                        placeholder="Describe this role"
                    />
                </div>

                <div
                    v-if="!canEditRole"
                    role="status"
                    class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-200"
                >
                    Only a Super Admin can change Super Admin role permissions.
                </div>

                <div
                    v-for="(groupPermissions, groupName) in groupedPermissions"
                    :key="groupName"
                    class="space-y-3"
                >
                    <h2 class="border-b pb-2 text-sm font-semibold">{{ groupName }}</h2>
                    <div class="grid gap-3 md:grid-cols-2">
                        <label
                            v-for="permission in groupPermissions"
                            :key="permission.id"
                            class="flex items-start gap-3 rounded-lg border p-3 text-sm"
                            :class="canEditRole ? 'cursor-pointer' : 'cursor-not-allowed opacity-60'"
                        >
                            <input
                                class="mt-1 size-4 rounded border-input"
                                type="checkbox"
                                :checked="form.permissionIds.includes(permission.id)"
                                :disabled="!canEditRole"
                                @change="togglePermission(permission.id, ($event.target as HTMLInputElement).checked)"
                            />
                            <span class="min-w-0">
                                <span class="block font-medium">{{ permission.name }}</span>
                                <span class="mt-1 block text-xs text-muted-foreground">{{ permission.description || permission.slug }}</span>
                            </span>
                        </label>
                    </div>
                </div>

                <div v-if="statusError" class="rounded-lg border p-3 text-sm">
                    <p v-if="statusError" class="text-destructive">{{ statusError }}</p>
                </div>

                <footer class="flex justify-end gap-3 border-t pt-4">
                    <Button as="a" href="/users/roles" variant="outline">Cancel</Button>
                    <Button :disabled="!canEditRole || isSaving" @click="saveRole">
                        {{ isSaving ? 'Saving...' : 'Save changes' }}
                    </Button>
                </footer>
            </section>
        </div>
    </AppLayout>
</template>
