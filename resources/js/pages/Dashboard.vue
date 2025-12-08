<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head,usePage } from '@inertiajs/vue3';
import PlaceholderPattern from '../components/PlaceholderPattern.vue';

const page= usePage();
const user=page.props.auth.user;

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
        <div class="quickActions">
            <p>Your quick actions will be rendered here</p>
        </div>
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
