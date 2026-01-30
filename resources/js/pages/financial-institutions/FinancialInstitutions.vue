<script setup lang="ts">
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
        <div class="" v-for="fin in financialInstitutions">
            <img :src="fin.logo_image" />
            {{ fin.name }}->{{ fin.address || 'No address info' }}->{{
                fin.logo_image
            }}
        </div>
    </AppLayout>
</template>

<script lang="ts">
export interface FinancialInstitution {
    id: number;
    name: string;
    address: string;
    contact: string;
    logo_image: string;
    created_at: string;
    updated_at: string;
}
</script>
