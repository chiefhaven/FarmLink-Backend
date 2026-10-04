<script setup lang="ts">
import RoleMembersPage from '@/components/users/RoleMembersPage.vue';
import type { RoleSummary, User } from '@/types';

defineProps<{
    users: User[];
    roles: RoleSummary[];
    pageTitle: string;
    pageDescription: string;
    roleSlug: string;
    stats: {
        totalUsers: number;
        verifiedUsers: number;
        roleOptions: number;
    };
}>();
</script>

<template>
    <RoleMembersPage v-bind="$props" />
</template>
