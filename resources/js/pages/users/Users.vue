<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem, type RoleSummary, type User } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, ref } from 'vue';

import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

type UsersStats = {
    totalUsers: number;
    verifiedUsers: number;
    memberRoles: number;
    roleOptions: number;
};

const props = defineProps<{
    users: User[];
    roles: RoleSummary[];
    stats: UsersStats;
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
];

const users = ref<User[]>([...props.users]);
const statusMessage = ref('');
const statusError = ref('');
const updatingUserId = ref<number | null>(null);

const roleOptions = computed(() => props.roles);

const verifiedUsers = computed(
    () => users.value.filter((user) => user.email_verified_at).length,
);

const roleCounts = computed(() =>
    users.value.reduce<Record<string, number>>((counts, user) => {
        const role = user.role || 'member';
        counts[role] = (counts[role] ?? 0) + 1;

        return counts;
    }, {}),
);

const updateUserRole = async (user: User, role: string) => {
    const previousRole = user.role || 'member';

    if (previousRole === role || updatingUserId.value === user.id) {
        return;
    }

    user.role = role;
    updatingUserId.value = user.id;
    statusMessage.value = '';
    statusError.value = '';

    try {
        await axios.put(`/users/${user.id}/role`, {
            role,
        });

        statusMessage.value = `${user.name}'s role was updated.`;
    } catch (error: any) {
        user.role = previousRole;
        statusError.value =
            error.response?.data?.message ||
            error.response?.data?.errors?.role?.[0] ||
            'Failed to update the user role.';
    } finally {
        updatingUserId.value = null;
    }
};
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <section class="grid gap-4 md:grid-cols-4">
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Total users</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.totalUsers }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">All accounts in the platform.</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Verified users</p>
                    <p class="mt-2 text-3xl font-semibold">{{ verifiedUsers }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Accounts with verified email addresses.</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Role types</p>
                    <p class="mt-2 text-3xl font-semibold">{{ stats.roleOptions }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Available access levels.</p>
                </div>
                <div class="rounded-2xl border border-sidebar-border/70 bg-background p-4 shadow-sm dark:border-sidebar-border">
                    <p class="text-sm text-muted-foreground">Default members</p>
                    <p class="mt-2 text-3xl font-semibold">{{ roleCounts.member ?? 0 }}</p>
                    <p class="mt-1 text-xs text-muted-foreground">Users still on the default role.</p>
                </div>
            </section>

            <section class="rounded-2xl border border-sidebar-border/70 bg-background shadow-sm dark:border-sidebar-border">
                <div class="flex flex-col gap-3 border-b px-5 py-4 md:flex-row md:items-center md:justify-between">
                    <div>
                        <h1 class="text-2xl font-semibold tracking-tight">User management</h1>
                        <p class="mt-1 text-sm text-muted-foreground">
                            Review accounts and assign application roles inline.
                        </p>
                    </div>
                    <Button as="a" href="/users/roles" variant="outline">
                        View roles
                    </Button>
                </div>

                <div v-if="statusMessage || statusError" class="border-b px-5 py-3 text-sm">
                    <p v-if="statusMessage" class="text-emerald-600 dark:text-emerald-400">
                        {{ statusMessage }}
                    </p>
                    <p v-if="statusError" class="text-destructive">
                        {{ statusError }}
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[900px] text-left text-sm">
                        <thead class="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th class="px-5 py-3 font-medium">Name</th>
                                <th class="px-5 py-3 font-medium">Email</th>
                                <th class="px-5 py-3 font-medium">Role</th>
                                <th class="px-5 py-3 font-medium">Verification</th>
                                <th class="px-5 py-3 font-medium">Updated</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="user in users"
                                :key="user.id"
                                class="border-b last:border-b-0"
                            >
                                <td class="px-5 py-4">
                                    <div>
                                        <p class="font-medium">{{ user.name }}</p>
                                        <p class="text-xs text-muted-foreground">ID {{ user.id }}</p>
                                    </div>
                                </td>
                                <td class="px-5 py-4 text-muted-foreground">{{ user.email }}</td>
                                <td class="px-5 py-4">
                                    <div class="flex flex-col gap-2">
                                        <select
                                            :value="user.role || 'member'"
                                            :disabled="updatingUserId === user.id"
                                            class="h-10 rounded-md border border-input bg-background px-3 text-sm outline-none transition focus:border-ring"
                                            @change="updateUserRole(user, ($event.target as HTMLSelectElement).value)"
                                        >
                                            <option
                                                v-for="option in roleOptions"
                                                :key="option.slug"
                                                :value="option.slug"
                                            >
                                                {{ option.name }}
                                            </option>
                                        </select>
                                        <p class="text-xs text-muted-foreground">
                                            {{ roleOptions.find((option) => option.slug === (user.role || 'member'))?.description }}
                                        </p>
                                    </div>
                                </td>
                                <td class="px-5 py-4">
                                    <Badge :variant="user.email_verified_at ? 'default' : 'secondary'">
                                        {{ user.email_verified_at ? 'Verified' : 'Pending' }}
                                    </Badge>
                                </td>
                                <td class="px-5 py-4 text-muted-foreground">
                                    {{ user.updated_at }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </AppLayout>
</template>
