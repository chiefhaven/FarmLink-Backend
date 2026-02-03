<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

// ReactiveStates and vars
const page = usePage();
const user = page.props.auth.user;
const questions = ref<ExpertQuestion[]>([]);
const dictionary = ref<Questions[]>([]);
//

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
    // console.log(questions.value);
    // groupQuestionsByTitle();
    groupQuestionsByCategory();
};

const groupQuestionsByTitle = () => {
    //According to Title
    if (!questions.value) return;
    //Marroniatic Algo
    return questions.value.reduce((acc: Questions[], curr: ExpertQuestion) => {
        const exists = acc.find((title) => title.title === curr.title);
        // console.log(exists, ' Already there');
        if (!exists) {
            ///add the title and question
            // delete curr.title; //only the questions no repetition for the title
            acc.push({ title: curr.title, questions: [curr] });

            // delete the title
            // delete curr.title;
        } else {
            //push the question to the existing data/Key
            exists.questions.push(curr);
            // console.log('Exists', exists.questions);
        }
        dictionary.value = acc;
        return acc;
    }, []);
};
const groupQuestionsByCategory = () => {
    if (!questions.value) return;
    //Marroniatic Algo
    return questions.value.reduce((acc: Questions, curr: ExpertQuestion) => {
        const exists = acc.find((category) => category.title === curr.category);
        console.log(exists);
        // console.log(exists, ' Already there');
        if (!exists) {
            ///add the title and question
            // delete curr.title; //only the questions no repetition for the title
            acc.push({ title: curr.category, questions: [curr] });

            // delete the title
            // delete curr.title;
        } else {
            //push the question to the existing data/Key
            exists.questions.push(curr);
            // console.log('Exists', exists.questions);
        }
        dictionary.value = acc;
        return acc;
    }, []);
};

onMounted(() => {
    fetchExpertQuestions();
});
</script>
<template lang="html">
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Questions" />
        <!-- <div class="" v-for="(question, index) in questions">
            <p class="flex">
                {{ index + 1 }} <MessageCircleQuestionIcon />{{
                    question.title
                }}
                : : {{ formatDate(question.created_at) + ' ' }}({{
                    formatDate(question.updated_at)
                }})
            </p>
            <p class="flex"><ArrowBigRightDash />{{ question.question }}</p>
            <p class="flex">
                <ArrowBigRightDash /><ArrowBigRightDash />{{
                    question.answer
                }}
                ({{ question.answered_by }})
            </p>
        </div> -->
        <div v-for="q in dictionary" class="extracts">
            <h2 class="text-2xl">{{ q.title }}</h2>
            <div v-for="qs in q.questions" class="qs">
                <p>=>{{ qs.question }}</p>
            </div>
        </div>
    </AppLayout>
</template>
<style scoped></style>
<script lang="ts">
export interface ExpertQuestion extends Array<any> {
    answer: string;
    answered_at: string;
    answered_by: string;
    category: string;
    created_at: string;
    id: number;
    open: boolean;
    public: boolean;
    question: string;
    title?: string;
    updated_at: string;
    user_id: number | null;
}
//
export interface Questions extends Array<any> {
    group: {
        title: string; //keep title to match the object
        questions: ExpertQuestion[];
    };
}
</script>
