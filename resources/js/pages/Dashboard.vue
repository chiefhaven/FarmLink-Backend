<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';

const page= usePage();
const user=page.props.auth.user;

defineProps({
    app_version:Object,
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: `Dashboard (${user.name})`,
        href: dashboard().url,
    },
];
</script>

<template>
    <Head title="Dashboard" />

    <AppLayout :breadcrumbs="breadcrumbs">
       <div class="main-content">
        <h1 class="text-4xl">Hello and welcome {{ user.name }}!</h1>
        <p class="text-sm"><Link href="topics">Browse topics</Link></p>
       </div>
    </AppLayout>
</template>

<style scoped lang="css">
    .main-content{
        align-items: center;
        display:flex;
        flex:1;
        flex-direction:column;
        justify-content:center;
    }
</style>
