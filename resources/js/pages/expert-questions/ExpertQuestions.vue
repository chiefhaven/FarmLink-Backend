<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { ArrowBigRightDash, MessageCircleQuestionIcon } from 'lucide-vue-next';
import { onMounted, ref } from 'vue';

// ReactiveStates and vars
const page = usePage();
const user = page.props.auth.user;
const questions = ref<ExpertQuestion[]>([]);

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

const fetchExpertQuestions = async () => {
    const { data } = await axios.get('expert-questions/all');
    questions.value = data;
    console.log(questions.value);
};
const ret = ref<ExpertQuestion[]>([]);
onMounted(() => {
    fetchExpertQuestions();
});
</script>
<template lang="html">
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Questions" />
        <div class="" v-for="(question, index) in questions">
            <p class="flex">
                {{ index + 1 }} <MessageCircleQuestionIcon />{{
                    question.title
                }}
                : : {{ formatDate(question.created_at) + ' ' }}({{
                    formatDate(question.updated_at)
                }})
            </p>
            <p class="flex">
                <ArrowBigRightDash />{{ question.answer }} ({{
                    question.answered_by
                }})
            </p>
        </div>
        <div class="extracts">
            {{}}
        </div>
    </AppLayout>
</template>
<style scoped></style>
<script lang="ts">
export interface ExpertQuestion {
    answer: string;
    answered_at: string;
    answered_by: string;
    category: string;
    created_at: string;
    id: number;
    open: boolean;
    public: boolean;
    question: string;
    title: string;
    updated_at: string;
    user_id: number | null;
}
</script>
