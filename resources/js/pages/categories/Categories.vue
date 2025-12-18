<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { nameToSentenceCase } from '@/lib/functions';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const user = page.props.auth.user;
const categories = page.props.categories;
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Categories',
        href: dashboard().url,
    },
];
</script>

<template>
    <Head title="Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="main-content">
            <h1 class="text-4xl">
                Hello and welcome {{ nameToSentenceCase(user.name) }}!
            </h1>
            <div class="quickActions">
                <div class="context-container">
                    <p class="text-lg">
                        Your {{ breadcrumbs[0].title }} will be rendered here
                    </p>
                    <p class="text-sm">
                        for now, browse throught the
                        <span>
                            <Link class="hover:cursor-pointer" href="topics"
                                >content</Link
                            >
                        </span>
                        menu (topics)
                    </p>
                </div>
            </div>
        </div>
        {{ categories }}
    </AppLayout>
</template>

<style scoped lang="css">
p > span {
    color: royalblue;
}
.main-content,
.context-container {
    align-items: center;
    display: flex;
    flex: 1;
    flex-direction: column;
    justify-content: center;
}
</style>
