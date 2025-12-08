<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head,usePage,Link } from '@inertiajs/vue3';
import PlaceholderPattern from '../components/PlaceholderPattern.vue';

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
        <div class="quickActions">
            <div class="context-container">
                <p class="text-lg">Your quick actions will be rendered here</p>
                <p class="text-sm">for now, browse throught the <span>
                    <Link href="topics">content</Link>
                    
                </span> menu (topics)</p>
            </div>
        </div>
       </div>
    </AppLayout>
</template>

<style scoped lang="css">
    p>span{
        color:royalblue
    }
    .main-content,.context-container{
        align-items: center;
        display:flex;
        flex:1;
        flex-direction:column;
        justify-content:center;
    }
</style>
