<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem, type PermissionSummary, type RoleSummary } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, reactive, ref } from 'vue';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type RoleStats = {
    totalUsers: number;
    activeRoles: number;
    totalRoles: number;
    totalPermissions: number;
};

const props = defineProps<{
    roles: RoleSummary[];
    permissions: PermissionSummary[];
    stats: RoleStats;
}>();

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Users',
        href: '/users',
    },
    {
        title: 'Roles',
        href: '/users/roles',
    },
];

const highlightedRole = computed(() =>
    [...props.roles].sort((left, right) => right.user_count - left.user_count)[0],
);

const roleForms = reactive<Record<number, { name: string; description: string; permissionIds: number[] }>>(
    Object.fromEntries(
        props.roles.map((role) => [
            role.id,
            {
                name: role.name,
                description: role.description || '',
                permissionIds: [...role.permission_ids],
            },
        ]),
    ),
);

const createRoleForm = ref({
    name: '',
    slug: '',
    description: '',
});

const createPermissionForm = ref({
    name: '',
    slug: '',
    group_name: '',
    description: '',
});

const statusMessage = ref('');
const statusError = ref('');

const groupedPermissions = computed(() => {
    const groups: Record<string, PermissionSummary[]> = {};

    props.permissions.forEach((permission) => {
        const group = permission.group_name || 'other';

        if (!groups[group]) {
            groups[group] = [];
        }

        groups[group].push(permission);
    });

    return groups;
});

const saveRole = async (role: RoleSummary) => {
    statusMessage.value = '';
    statusError.value = '';

    try {
        await axios.put(`/users/roles/${role.id}`, roleForms[role.id]);
        statusMessage.value = `Updated ${role.name}.`;
        router.reload({ preserveScroll: true, preserveState: true });
    } catch (error: any) {
        statusError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.name?.[0] ||
            'Failed to update the role.';
    }
};

const createRole = async () => {
    statusMessage.value = '';
    statusError.value = '';

    try {
        await axios.post('/users/roles', createRoleForm.value);
        createRoleForm.value = { name: '', slug: '', description: '' };
        statusMessage.value = 'Role created successfully.';
        router.reload({ preserveScroll: true, preserveState: true });
    } catch (error: any) {
        statusError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.name?.[0] ||
            'Failed to create the role.';
    }
};

const createPermission = async () => {
    statusMessage.value = '';
    statusError.value = '';

    try {
        await axios.post('/users/roles/permissions', createPermissionForm.value);
        createPermissionForm.value = { name: '', slug: '', group_name: '', description: '' };
        statusMessage.value = 'Permission created successfully.';
        router.reload({ preserveScroll: true, preserveState: true });
    } catch (error: any) {
        statusError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.name?.[0] ||
            'Failed to create the permission.';
    }
};

const togglePermission = (roleId: number, permissionId: number, checked: boolean) => {
    const permissionIds = roleForms[roleId].permissionIds;

    if (checked && !permissionIds.includes(permissionId)) {
        permissionIds.push(permissionId);
    }

    if (!checked) {
        roleForms[roleId].permissionIds = permissionIds.filter((id) => id !== permissionId);
    }
};
</script>

<template>
    <Head title="Roles" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <section class="grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border md:col-span-2">
                    <p class="text-sm text-muted-foreground">Role management</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">Access roles for the platform</h1>
                    <p class="mt-3 max-w-2xl text-sm text-muted-foreground">
                        This screen summarizes the role structure used by the users page. It shows the
                        role catalog, the permissions attached to each role, and how many users are
                        currently assigned.
                    </p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <Button as="a" href="/users">Back to users</Button>
                        <Button as="a" href="/users/roles" variant="outline">Refresh overview</Button>
                    </div>
                </div>

                <div class="rounded-2xl border border-sidebar-border/70 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-700 p-4 text-white shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-white/70">Most assigned role</p>
                    <h2 class="mt-2 text-2xl font-semibold">
                        {{ highlightedRole?.name || 'No role data yet' }}
                    </h2>
                    <p class="mt-2 text-sm text-white/75">
                        {{ highlightedRole?.description || 'Create or assign users to see the breakdown.' }}
                    </p>
                    <Badge class="mt-4 w-fit bg-white/10 text-white" variant="outline">
                        {{ highlightedRole?.user_count ?? 0 }} assigned users
                    </Badge>
                </div>
            </section>

            <section class="grid gap-4 md:grid-cols-3">
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Total users</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.totalUsers }}</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Active roles</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.activeRoles }}</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Role catalog</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.totalRoles }}</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Permissions</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.totalPermissions }}</p>
                </div>
            </section>

            <section class="grid gap-4 lg:grid-cols-2">
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-5 shadow-sm dark:border-sidebar-border">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-semibold">Create role</h2>
                            <p class="text-sm text-muted-foreground">Add a new role and choose its initial permissions.</p>
                        </div>
                    </div>

                    <form class="mt-5 space-y-4" @submit.prevent="createRole">
                        <div class="grid gap-4 md:grid-cols-2">
                            <Input v-model="createRoleForm.name" placeholder="Role name" />
                            <Input v-model="createRoleForm.slug" placeholder="role-slug" />
                        </div>
                        <Input v-model="createRoleForm.description" placeholder="Role description" />
                        <Button type="submit">Create role</Button>
                    </form>
                </div>

                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-5 shadow-sm dark:border-sidebar-border">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-xl font-semibold">Create permission</h2>
                            <p class="text-sm text-muted-foreground">Extend the permission catalog used by roles.</p>
                        </div>
                    </div>

                    <form class="mt-5 space-y-4" @submit.prevent="createPermission">
                        <div class="grid gap-4 md:grid-cols-2">
                            <Input v-model="createPermissionForm.name" placeholder="Permission name" />
                            <Input v-model="createPermissionForm.slug" placeholder="permission-slug" />
                        </div>
                        <div class="grid gap-4 md:grid-cols-2">
                            <Input v-model="createPermissionForm.group_name" placeholder="group" />
                            <Input v-model="createPermissionForm.description" placeholder="Permission description" />
                        </div>
                        <Button type="submit" variant="outline">Create permission</Button>
                    </form>
                </div>
            </section>

            <section v-if="statusMessage || statusError" class="rounded-2xl border border-sidebar-border/70 bg-background p-4 text-sm shadow-sm dark:border-sidebar-border">
                <p v-if="statusMessage" class="text-emerald-600 dark:text-emerald-400">{{ statusMessage }}</p>
                <p v-if="statusError" class="text-destructive">{{ statusError }}</p>
            </section>

            <section class="grid gap-4 lg:grid-cols-2">
                <article
                    v-for="role in props.roles"
                    :key="role.value"
                    class="rounded-2xl border border-sidebar-border/70 bg-background p-5 shadow-sm dark:border-sidebar-border"
                >
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-xs uppercase tracking-[0.2em] text-muted-foreground">Role</p>
                            <h2 class="mt-2 text-xl font-semibold">{{ role.name }}</h2>
                            <p class="mt-2 text-sm text-muted-foreground">{{ role.description }}</p>
                            <p class="mt-1 text-xs text-muted-foreground">Slug: {{ role.slug }}</p>
                        </div>
                        <Badge variant="secondary">{{ role.user_count }} users</Badge>
                    </div>

                    <div class="mt-4 space-y-4">
                        <Input v-model="roleForms[role.id].name" placeholder="Role name" />
                        <Input v-model="roleForms[role.id].description" placeholder="Role description" />

                        <div class="rounded-xl border p-4">
                            <p class="text-sm font-medium">Permissions</p>
                            <div class="mt-3 grid gap-3 md:grid-cols-2">
                                <label
                                    v-for="permission in permissions"
                                    :key="permission.id"
                                    class="flex items-start gap-3 rounded-lg border p-3 text-sm"
                                >
                                    <input
                                        class="mt-1 size-4 rounded border-input"
                                        type="checkbox"
                                        :checked="roleForms[role.id].permissionIds.includes(permission.id)"
                                        @change="togglePermission(role.id, permission.id, ($event.target as HTMLInputElement).checked)"
                                    />
                                    <div>
                                        <p class="font-medium">{{ permission.name }}</p>
                                        <p class="text-xs text-muted-foreground">
                                            {{ permission.group_name || 'other' }} · {{ permission.slug }}
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-wrap gap-2">
                            <Badge
                                v-for="permission in role.permissions"
                                :key="permission.id"
                                variant="outline"
                                class="bg-muted/40"
                            >
                                {{ permission.name }}
                            </Badge>
                        </div>

                        <Button type="button" @click="saveRole(role)">Save role</Button>
                    </div>
                </article>
            </section>
        </div>
    </AppLayout>
</template>
