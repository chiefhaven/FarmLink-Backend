<script setup lang="ts">
import { Button } from '@/components/ui/button';
import Card from '@/components/ui/card/Card.vue';
import CardAction from '@/components/ui/card/CardAction.vue';
import CardContent from '@/components/ui/card/CardContent.vue';
import CardDescription from '@/components/ui/card/CardDescription.vue';
import CardFooter from '@/components/ui/card/CardFooter.vue';
import CardHeader from '@/components/ui/card/CardHeader.vue';
import CardTitle from '@/components/ui/card/CardTitle.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { ref } from 'vue';

import { onMounted } from 'vue';

// Reactive states
const financialInstitutions = ref<FinancialInstitution[]>([]);

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'StakeHolders',
        href: dashboard().url,
    },
    {
        title: 'Financial Institutions',
        href: '',
    },
];

const fetchFinancialInstitutions = async () => {
    const res = await axios.get('api/financial-institutions');
    financialInstitutions.value.push(...res.data.data);
    console.log(financialInstitutions.value);
};

onMounted(() => {
    fetchFinancialInstitutions();
});
</script>

<template>
    <Head title="Financial institutions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Stats -->
        <div class="flex justify-end-safe p-2">
            <Button
                ><span class="text-2xl">+</span> Add a
                FinancialInstitution</Button
            >
        </div>
        <!-- Finincial institutions cards -->
        <Card v-for="fin in financialInstitutions">
            <CardHeader>
                <CardTitle>{{ fin.name }}</CardTitle>
                <!-- <img :src="fin.logo_image" class="h-20 w-20" alt="" /> -->
            </CardHeader>
            <CardContent>
                <p>{{ fin.address || 'No address info' }}</p>
                <p>{{ fin.contact || 'No contact info' }}</p>
                <CardDescription>{{
                    fin.description ? fin.description : fin.name
                }}</CardDescription>
            </CardContent>
            <CardFooter>
                <CardAction>
                    <Button class="mr-5">Akwaba</Button>
                    <Button>Akwaba</Button>
                </CardAction>
            </CardFooter>
        </Card>
    </AppLayout>
</template>

<script lang="ts">
export interface FinancialInstitution {
    id: number;
    name: string;
    address: string;
    contact: string;
    description: string;
    logo_image: string;
    created_at: string;
    updated_at: string;
}
</script>
