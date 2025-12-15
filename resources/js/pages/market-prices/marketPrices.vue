<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Market Prices',
        href: dashboard().url,
    },
];

const page = usePage();
const user = page.props.auth.user;
const prices = page.props.prices;
</script>

<template>
    <Head title="Market Prices" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 p-6 shadow-sm dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1 class="text-2xl font-bold text-white/80">
                        Price & Markets Management
                    </h1>
                    <p class="text-gray-400">
                        Monitor and manage agricultural crops and market prices
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg p-4 dark:bg-blue-900/20">
                        <div class="text-sm font-medium text-blue-600">
                            Total Crops
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{ prices.length }}
                        </div>
                    </div>
                    <div class="rounded-lg bg-green-900/20 p-4">
                        <div class="text-sm font-medium text-green-600">
                            Total Price Records
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{
                                prices.reduce(
                                    (acc, crop) =>
                                        acc + (crop.prices?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div class="rounded-lg bg-purple-900/20 p-4">
                        <div class="text-sm font-medium text-purple-600">
                            Active Markets
                        </div>
                        <div class="mt-1 text-2xl font-semibold text-gray-300">
                            {{
                                new Set(
                                    prices.flatMap(
                                        (crop) =>
                                            crop.prices?.map((p) => p.market) ||
                                            [],
                                    ),
                                ).size
                            }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Topics Cards -->
            <div class="prices">
                <div v-for="(crop, index) in prices">
                    <h2 class="text-2xl">
                        <span>{{ index + 1 }}</span
                        >. {{ crop.name }} Prices
                    </h2>
                    <table class="w-full border">
                        <thead>
                            <tr>
                                <td
                                    class="border border-2 text-center font-bold"
                                >
                                    #
                                </td>
                                <td
                                    class="border border-2 text-center font-bold"
                                >
                                    Market
                                </td>
                                <td
                                    class="border border-2 text-center font-bold"
                                >
                                    Distributor
                                </td>
                                <td
                                    class="border border-2 text-center font-bold"
                                >
                                    Price (MKW/Unit)
                                </td>
                                <td
                                    class="border border-2 text-center font-bold"
                                >
                                    Last Updated
                                </td>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="price in crop.prices">
                                <td class="border text-center">
                                    {{ price.id }}
                                </td>
                                <td class="border text-center">
                                    {{ price.market }}
                                </td>
                                <td class="border text-center">
                                    {{ price.distributor || 'Local Farmers' }}
                                </td>
                                <td class="border text-center">
                                    {{ price.price }}/{{ crop.unit }}
                                </td>
                                <td class="border text-center">
                                    {{
                                        // `${new Date(price.updated_at).toDateString()} @ ${new Date(price.updated_at).getHours() + ':' + new Date(price.updated_at).getMinutes() + ':' + new Date(price.updated_at).getSeconds()} hrs`
                                        formatDate(price.updated_at, true)
                                    }}
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <!-- simple dump for data visualization -->
        <!-- <p>{{ prices }}</p>  -->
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
