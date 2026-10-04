<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem, type RoleSummary, type User } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, reactive, ref } from 'vue';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';

type RoleMember = User & {
    role_label?: string | null;
    role_description?: string | null;
};

type RolePageStats = {
    totalUsers: number;
    verifiedUsers: number;
    roleOptions: number;
};

const props = defineProps<{
    users: RoleMember[];
    roles: RoleSummary[];
    pageTitle: string;
    pageDescription: string;
    roleSlug: string;
    stats: RolePageStats;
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
        title: props.pageTitle,
        href: `/${props.roleSlug === 'expert' ? 'experts' : props.roleSlug === 'administrator' ? 'administrators' : 'farmers'}`,
    },
];

const users = ref<RoleMember[]>([...props.users]);
const statusMessage = ref('');
const statusError = ref('');
const savingUserId = ref<number | null>(null);
const deletingUserId = ref<number | null>(null);
const editOpen = ref(false);
const selectedUserId = ref<number | null>(null);
const searchQuery = ref('');
const verificationFilter = ref<'all' | 'verified' | 'pending'>('all');

const editingUser = reactive({
    id: 0,
    name: '',
    email: '',
    role: props.roleSlug,
});

const roleOptions = computed(() => props.roles);
const verifiedUsers = computed(() => users.value.filter((user) => user.email_verified_at).length);

const filteredUsers = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return users.value.filter((user) => {
        const matchesSearch =
            !query ||
            user.name.toLowerCase().includes(query) ||
            user.email.toLowerCase().includes(query) ||
            (user.role_label || user.role || '').toLowerCase().includes(query);

        const isVerified = Boolean(user.email_verified_at);
        const matchesVerification =
            verificationFilter.value === 'all' ||
            (verificationFilter.value === 'verified' && isVerified) ||
            (verificationFilter.value === 'pending' && !isVerified);

        return matchesSearch && matchesVerification;
    });
});

const openEdit = (user: RoleMember) => {
    selectedUserId.value = user.id;
    editingUser.id = user.id;
    editingUser.name = user.name;
    editingUser.email = user.email;
    editingUser.role = user.role || props.roleSlug;
    editOpen.value = true;
    statusMessage.value = '';
    statusError.value = '';
};

const saveUser = async () => {
    if (!selectedUserId.value) {
        return;
    }

    savingUserId.value = selectedUserId.value;
    statusMessage.value = '';
    statusError.value = '';

    try {
        const { data } = await axios.put(`/users/${selectedUserId.value}`, {
            name: editingUser.name,
            email: editingUser.email,
            role: editingUser.role,
        });

        const updatedUser = data.user as RoleMember;

        users.value = users.value
            .filter((user) => user.id !== updatedUser.id || updatedUser.role === props.roleSlug)
            .map((user) => (user.id === updatedUser.id ? { ...user, ...updatedUser } : user));

        editOpen.value = false;
        statusMessage.value = 'User updated successfully.';
    } catch (error: any) {
        statusError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.email?.[0] ||
            error.response?.data?.errors?.name?.[0] ||
            'Failed to update user.';
    } finally {
        savingUserId.value = null;
    }
};

const deleteUser = async (user: RoleMember) => {
    if (!window.confirm(`Delete ${user.name}? This cannot be undone.`)) {
        return;
    }

    deletingUserId.value = user.id;
    statusMessage.value = '';
    statusError.value = '';

    try {
        await axios.delete(`/users/${user.id}`);
        users.value = users.value.filter((currentUser) => currentUser.id !== user.id);
        statusMessage.value = 'User deleted successfully.';
    } catch (error: any) {
        statusError.value = error.response?.data?.message || 'Failed to delete user.';
    } finally {
        deletingUserId.value = null;
    }
};

const pageRoleBadge = computed(() => props.pageTitle.replace(/s$/, ''));

const clearFilters = () => {
    searchQuery.value = '';
    verificationFilter.value = 'all';
};
</script>

<template>
    <Head :title="pageTitle" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <section class="grid gap-4 md:grid-cols-4">
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border md:col-span-2">
                    <p class="text-sm text-muted-foreground">{{ pageTitle }}</p>
                    <h1 class="mt-2 text-3xl font-semibold tracking-tight">{{ pageTitle }} management</h1>
                    <p class="mt-3 text-sm text-muted-foreground">{{ pageDescription }}</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Total users</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.totalUsers }}</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Verified users</p>
                    <p class="mt-2 text-3xl font-semibold">{{ verifiedUsers }}</p>
                </div>
            </section>

            <section class="rounded-2xl border border-sidebar-border/70 bg-background shadow-sm dark:border-sidebar-border">
                <div class="flex flex-col gap-3 border-b px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h2 class="text-2xl font-semibold tracking-tight">{{ pageTitle }} accounts</h2>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Edit account details or delete records from this page.
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <Badge variant="secondary">{{ pageRoleBadge }}</Badge>
                        <Badge variant="outline">{{ filteredUsers.length }} shown</Badge>
                    </div>
                </div>

                <div class="grid gap-3 border-b px-5 py-4 md:grid-cols-[minmax(0,1fr)_220px_auto] md:items-end">
                    <div class="space-y-1">
                        <label class="text-sm font-medium text-foreground">Search</label>
                        <Input
                            v-model="searchQuery"
                            placeholder="Search by name, email, or role"
                        />
                    </div>
                    <div class="space-y-1">
                        <label class="text-sm font-medium text-foreground">Status</label>
                        <select
                            v-model="verificationFilter"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none transition focus:border-ring"
                        >
                            <option value="all">All users</option>
                            <option value="verified">Verified only</option>
                            <option value="pending">Pending only</option>
                        </select>
                    </div>
                    <Button type="button" variant="outline" @click="clearFilters">Clear filters</Button>
                </div>

                <div v-if="statusMessage || statusError" class="border-b px-5 py-3 text-sm">
                    <p v-if="statusMessage" class="text-emerald-600 dark:text-emerald-400">{{ statusMessage }}</p>
                    <p v-if="statusError" class="text-destructive">{{ statusError }}</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th class="px-5 py-3 font-medium">Name</th>
                                <th class="px-5 py-3 font-medium">Email</th>
                                <th class="px-5 py-3 font-medium">Role</th>
                                <th class="px-5 py-3 font-medium">Updated</th>
                                <th class="px-5 py-3 font-medium text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="user in filteredUsers" :key="user.id" class="border-b last:border-b-0">
                                <td class="px-5 py-4">
                                    <div>
                                        <p class="font-medium">{{ user.name }}</p>
                                        <p class="text-xs text-muted-foreground">ID {{ user.id }}</p>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-muted-foreground">{{ user.email }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col gap-1">
                                        <span>{{ user.role_label || user.role }}</span>
                                        <span class="text-xs text-muted-foreground">{{ user.role_description }}</span>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-muted-foreground">{{ user.updated_at }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex justify-end gap-2">
                                        <Button size="sm" variant="outline" type="button" @click="openEdit(user)">
                                            Edit
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="destructive"
                                            type="button"
                                            :disabled="deletingUserId === user.id"
                                            @click="deleteUser(user)"
                                        >
                                            Delete
                                        </Button>
                                    </div>
                                </td>
                            </tr>
                            <tr v-if="filteredUsers.length === 0">
                                <td colspan="5" class="px-5 py-10 text-center text-sm text-muted-foreground">
                                    No users match the current search or filter.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <Dialog v-model:open="editOpen">
                <DialogContent class="sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Edit user</DialogTitle>
                        <DialogDescription>
                            Update the name, email, or role for this account.
                        </DialogDescription>
                    </DialogHeader>

                    <div class="grid gap-4 py-4">
                        <Input v-model="editingUser.name" placeholder="Name" />
                        <Input v-model="editingUser.email" placeholder="Email" />
                        <select
                            v-model="editingUser.role"
                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none transition focus:border-ring"
                        >
                            <option v-for="role in roleOptions" :key="role.id" :value="role.slug">
                                {{ role.name }}
                            </option>
                        </select>
                    </div>

                    <DialogFooter>
                        <Button variant="outline" type="button" @click="editOpen = false">Cancel</Button>
                        <Button type="button" :disabled="savingUserId === selectedUserId" @click="saveUser">
                            Save changes
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    </AppLayout>
</template>
