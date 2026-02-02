<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;

defineProps({
    app_version: Object,
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: `Interactions`,
        href: dashboard().url,
    },
    {
        title: `Expert-Questions`,
        href: dashboard().url,
    },
];
</script>
<template lang="html">
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Qestions" />
    </AppLayout>
</template>
<style scoped></style>
