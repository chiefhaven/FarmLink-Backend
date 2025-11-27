<script setup lang="ts">
    import AppLayout from '@/layouts/AppLayout.vue';
    import { dashboard } from '@/routes';
    import { type BreadcrumbItem } from '@/types';
    import { Head } from '@inertiajs/vue3';
    import PlaceholderPattern from '../../components/PlaceholderPattern.vue';
    import axios from 'axios'
    import { onMounted, ref } from 'vue'

    const breadcrumbs: BreadcrumbItem[] = [
        {
            title: 'Topics',
            href: dashboard().url,
        },
    ];


    const topics = ref([])
    const loading = ref(false)
    const error = ref<string | null>(null)

    const fetchTopics = async () => {
        loading.value = true
        error.value = null

        try {
            const res = await axios.get('/api/topics')
            topics.value = res.data.data
        } catch (err) {
            error.value = (err as Error).message || 'Error fetching topics'
        } finally {
            loading.value = false
        }
    }

    onMounted(() => {
        fetchTopics()
    })

</script>

<template>
    <Head title="Topics" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div
            class="flex h-full flex-1 flex-col gap-4 overflow-x-auto rounded-xl p-4"
        >
            <div
                class="relative min-h-[10vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border"
            >
                <h3 class="text-2xl font-semibold m-4">Filters</h3>
                <PlaceholderPattern />
            </div>
            <div
    class="relative min-h-[100vh] flex-1 rounded-xl border border-sidebar-border/70 md:min-h-min dark:border-sidebar-border"
>
    <template v-if="loading">
        <p class="p-4">Loading topics...</p>
    </template>

    <template v-else-if="error">
        <p class="p-4 text-red-500">{{ error }}</p>
    </template>

    <template v-else>
        <table class="min-w-full border-collapse">
            <thead>
                <tr>
                    <th class="border p-2">ID</th>
                    <th class="border p-2">Title</th>
                    <th class="border p-2">Description</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="topic in topics" :key="topic.id">
                    <td class="border p-2">{{ topic.id }}</td>
                    <td class="border p-2">{{ topic.title }}</td>
                    <td class="border p-2">{{ topic.body }}</td>
                </tr>
            </tbody>
        </table>
    </template>
            </div>
        </div>
    </AppLayout>
</template>
