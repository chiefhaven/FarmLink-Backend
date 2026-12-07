<script setup lang="ts">
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem, type RoleSummary } from '@/types';
import { Head, router } from '@inertiajs/vue3';
import { ChevronDownIcon, ChevronLeftIcon, ChevronRightIcon, ChevronUpIcon } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

type SortKey = 'name' | 'slug' | 'user_count' | 'permission_count';

const props = defineProps<{
    roles: RoleSummary[];
}>();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: dashboard().url },
    { title: 'Users', href: '/users' },
    { title: 'Roles', href: '/users/roles' },
];

const tableSearch = ref('');
const tablePage = ref(1);
const tablePageSize = ref(10);
const tableSortKey = ref<SortKey>('name');
const tableSortDirection = ref<'asc' | 'desc'>('asc');

const filteredRoles = computed(() => {
    const query = tableSearch.value.trim().toLowerCase();
    const filtered = props.roles.filter((role) =>
        [role.name, role.slug, role.description]
            .some((value) => String(value ?? '').toLowerCase().includes(query)),
    );

    return [...filtered].sort((left, right) => {
        const leftValue = tableSortKey.value === 'permission_count'
            ? left.permissions.length
            : left[tableSortKey.value];
        const rightValue = tableSortKey.value === 'permission_count'
            ? right.permissions.length
            : right[tableSortKey.value];
        const comparison = typeof leftValue === 'number' && typeof rightValue === 'number'
            ? leftValue - rightValue
            : String(leftValue ?? '').localeCompare(String(rightValue ?? ''));

        return tableSortDirection.value === 'asc' ? comparison : -comparison;
    });
});

const tablePageCount = computed(() =>
    Math.max(1, Math.ceil(filteredRoles.value.length / tablePageSize.value)),
);

const paginatedRoles = computed(() => {
    const start = (tablePage.value - 1) * tablePageSize.value;
    return filteredRoles.value.slice(start, start + tablePageSize.value);
});

const tableRangeStart = computed(() =>
    filteredRoles.value.length ? (tablePage.value - 1) * tablePageSize.value + 1 : 0,
);

const tableRangeEnd = computed(() =>
    Math.min(tablePage.value * tablePageSize.value, filteredRoles.value.length),
);

const setTableSort = (key: SortKey) => {
    if (tableSortKey.value === key) {
        tableSortDirection.value = tableSortDirection.value === 'asc' ? 'desc' : 'asc';
        return;
    }

    tableSortKey.value = key;
    tableSortDirection.value = 'asc';
};

const openRoleEditor = (role: RoleSummary) => {
    router.visit(`/users/roles/${role.id}/edit`);
};

watch([tableSearch, tablePageSize], () => {
    tablePage.value = 1;
});

watch(tablePageCount, (pageCount) => {
    if (tablePage.value > pageCount) tablePage.value = pageCount;
});
</script>

<template>
    <Head title="Roles" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex min-h-full flex-1 flex-col gap-5 p-4 md:p-6">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">Roles</h1>
                    <p class="mt-1 text-sm text-muted-foreground">Review role assignments and manage permissions.</p>
                </div>
                <Input
                    v-model="tableSearch"
                    class="w-full sm:max-w-xs"
                    aria-label="Search roles"
                    placeholder="Search roles..."
                />
            </div>

            <div class="overflow-hidden rounded-xl border bg-background">
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] text-left text-sm">
                        <thead class="border-b bg-muted/40 text-muted-foreground">
                            <tr>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" @click="setTableSort('name')">
                                        Role
                                        <ChevronUpIcon v-if="tableSortKey === 'name' && tableSortDirection === 'asc'" class="size-4" />
                                        <ChevronDownIcon v-else-if="tableSortKey === 'name'" class="size-4" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" @click="setTableSort('slug')">
                                        Slug
                                        <ChevronUpIcon v-if="tableSortKey === 'slug' && tableSortDirection === 'asc'" class="size-4" />
                                        <ChevronDownIcon v-else-if="tableSortKey === 'slug'" class="size-4" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">Description</th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" @click="setTableSort('user_count')">
                                        Users
                                        <ChevronUpIcon v-if="tableSortKey === 'user_count' && tableSortDirection === 'asc'" class="size-4" />
                                        <ChevronDownIcon v-else-if="tableSortKey === 'user_count'" class="size-4" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 font-medium">
                                    <button class="inline-flex items-center gap-1" @click="setTableSort('permission_count')">
                                        Permissions
                                        <ChevronUpIcon v-if="tableSortKey === 'permission_count' && tableSortDirection === 'asc'" class="size-4" />
                                        <ChevronDownIcon v-else-if="tableSortKey === 'permission_count'" class="size-4" />
                                    </button>
                                </th>
                                <th class="px-4 py-3 text-right font-medium">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="role in paginatedRoles" :key="role.id" class="hover:bg-muted/30">
                                <td class="px-4 py-3 font-medium">{{ role.name }}</td>
                                <td class="px-4 py-3 text-muted-foreground">{{ role.slug }}</td>
                                <td class="max-w-sm truncate px-4 py-3 text-muted-foreground" :title="role.description || ''">
                                    {{ role.description || '-' }}
                                </td>
                                <td class="px-4 py-3">{{ role.user_count }}</td>
                                <td class="px-4 py-3">{{ role.permissions.length }}</td>
                                <td class="px-4 py-3 text-right">
                                    <Button size="sm" variant="outline" @click="openRoleEditor(role)">
                                        Edit
                                    </Button>
                                </td>
                            </tr>
                            <tr v-if="paginatedRoles.length === 0">
                                <td colspan="6" class="h-24 px-4 text-center text-muted-foreground">
                                    No roles match your search.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <div v-if="filteredRoles.length" class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-sm text-muted-foreground">
                    Showing {{ tableRangeStart }}-{{ tableRangeEnd }} of {{ filteredRoles.length }}
                </p>
                <div class="flex items-center justify-between gap-2 sm:justify-end">
                    <label class="sr-only" for="roles-page-size">Rows per page</label>
                    <select
                        id="roles-page-size"
                        v-model.number="tablePageSize"
                        class="h-9 rounded-md border bg-background px-2 text-sm"
                    >
                        <option :value="10">10</option>
                        <option :value="25">25</option>
                        <option :value="50">50</option>
                    </select>
                    <Button variant="outline" size="sm" :disabled="tablePage <= 1" @click="tablePage--">
                        <ChevronLeftIcon class="mr-1 size-4" />
                        Previous
                    </Button>
                    <span class="min-w-24 text-center text-sm text-muted-foreground">
                        Page {{ tablePage }} of {{ tablePageCount }}
                    </span>
                    <Button variant="outline" size="sm" :disabled="tablePage >= tablePageCount" @click="tablePage++">
                        Next
                        <ChevronRightIcon class="ml-1 size-4" />
                    </Button>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
