<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircle,
    Calendar,
    Check,
    CheckCircle,
    ChevronDown,
    ChevronUp,
    Clock,
    Search,
    Send,
    User,
} from 'lucide-vue-next';
import { computed, onMounted, ref } from 'vue';

// --- Types ---
export interface ExpertQuestion {
    id: number;
    user_id: number | null;
    category: string;
    title: string;
    question: string;
    answer: string | null;
    answered_by: string | null;
    answered_at: string | null;
    open: boolean;
    public: boolean;
    created_at: string;
    updated_at: string;
}

// --- State ---
const questions = ref<ExpertQuestion[]>([]);
const searchQuery = ref('');
const selectedCategory = ref('All');
const statusFilter = ref<'all' | 'unanswered' | 'answered'>('all');
const expandedIds = ref<Set<number>>(new Set());

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Interactions', href: dashboard().url },
    { title: 'Expert-Questions', href: dashboard().url },
];

// --- Inertia Form for Answering ---
const answerForm = useForm({
    answer: '',
    answered_by: usePage().props.auth?.user?.name || '',
});

// --- Data Fetching ---
const fetchExpertQuestions = async () => {
    try {
        const { data } = await axios.get('/expert-questions/all');
        questions.value = data;
    } catch (error) {
        console.error('API Fetch Error:', error);
    }
};

// --- Computed Logic ---
const availableCategories = computed(() => {
    const cats = questions.value.map((q) => q.category || 'General');
    return ['All', ...new Set(cats)];
});

const filteredQuestions = computed(() => {
    return questions.value.filter((q) => {
        const matchesCategory =
            selectedCategory.value === 'All' ||
            (q.category || 'General') === selectedCategory.value;
        const matchesStatus =
            statusFilter.value === 'all'
                ? true
                : statusFilter.value === 'unanswered'
                  ? !q.answer
                  : !!q.answer;
        const matchesSearch =
            q.title.toLowerCase().includes(searchQuery.value.toLowerCase()) ||
            q.question.toLowerCase().includes(searchQuery.value.toLowerCase());
        return matchesCategory && matchesStatus && matchesSearch;
    });
});

// --- Actions ---
const toggleExpand = (id: number) => {
    if (expandedIds.value.has(id)) expandedIds.value.delete(id);
    else expandedIds.value.add(id);
};

const submitAnswer = (id: number) => {
    answerForm.put(`/expert-questions/${id}/answer`, {
        preserveScroll: true,
        onSuccess: () => {
            fetchExpertQuestions(); // Refresh local state
            answerForm.reset('answer');
            expandedIds.value.delete(id);
        },
    });
};

const formatDate = (date: string | null) => {
    if (!date) return 'N/A';
    return new Date(date).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    });
};

onMounted(fetchExpertQuestions);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Expert Q&A Management" />

        <div class="mx-auto max-w-6xl space-y-8 pb-20">
            <div
                class="sticky top-0 z-40 -mx-4 border-b border-slate-800/50 bg-[#0F172A]/90 px-4 py-4 backdrop-blur-2xl"
            >
                <div
                    class="no-scrollbar flex items-center gap-2 overflow-x-auto scroll-smooth"
                >
                    <button
                        v-for="cat in availableCategories"
                        :key="cat"
                        @click="selectedCategory = cat"
                        :class="[
                            'rounded-full border px-6 py-2.5 text-xs font-black tracking-widest whitespace-nowrap uppercase transition-all duration-300',
                            selectedCategory === cat
                                ? 'border-blue-400 bg-blue-600 text-white shadow-lg shadow-blue-500/30'
                                : 'border-slate-800 bg-slate-900 text-slate-500 hover:border-slate-600 hover:text-slate-300',
                        ]"
                    >
                        {{ cat }}
                    </button>
                </div>
            </div>

            <div
                class="flex flex-col items-center gap-4 rounded-[2rem] border border-slate-800/50 bg-slate-900/30 p-4 backdrop-blur-md lg:flex-row"
            >
                <div class="relative w-full flex-1">
                    <Search
                        class="absolute top-1/2 left-4 h-4 w-4 -translate-y-1/2 text-slate-500"
                    />
                    <input
                        v-model="searchQuery"
                        type="text"
                        placeholder="Search by title or question content..."
                        class="w-full rounded-2xl border border-slate-800 bg-slate-950/50 py-3 pr-4 pl-12 text-sm text-slate-200 transition-all outline-none focus:ring-2 focus:ring-blue-500/40"
                    />
                </div>

                <div
                    class="flex w-full rounded-2xl border border-slate-800 bg-slate-950 p-1 lg:w-auto"
                >
                    <button
                        v-for="status in [
                            'all',
                            'unanswered',
                            'answered',
                        ] as const"
                        :key="status"
                        @click="statusFilter = status"
                        :class="[
                            statusFilter === status
                                ? 'bg-slate-800 text-white shadow-md'
                                : 'text-slate-500 hover:text-slate-300',
                            'flex-1 rounded-xl px-5 py-2 text-[10px] font-black tracking-wider uppercase transition-all',
                        ]"
                    >
                        {{ status }}
                    </button>
                </div>
            </div>

            <div class="space-y-4">
                <div
                    v-for="q in filteredQuestions"
                    :key="q.id"
                    class="group relative overflow-hidden rounded-[2.5rem] border border-slate-800/60 bg-slate-900/20 transition-all duration-500 hover:border-slate-700/80"
                >
                    <div
                        @click="toggleExpand(q.id)"
                        class="flex cursor-pointer items-start justify-between gap-6 p-8"
                    >
                        <div class="flex gap-6">
                            <div class="mt-1 flex-shrink-0">
                                <div
                                    v-if="q.answer"
                                    class="flex h-12 w-12 items-center justify-center rounded-2xl border border-emerald-500/20 bg-emerald-500/10 text-emerald-400"
                                >
                                    <Check class="h-6 w-6" />
                                </div>
                                <div
                                    v-else
                                    class="relative flex h-12 w-12 items-center justify-center rounded-2xl border border-amber-500/20 bg-amber-500/10 text-amber-400"
                                >
                                    <Clock class="h-6 w-6" />
                                    <span
                                        class="absolute top-0 right-0 h-3 w-3 animate-pulse rounded-full border-2 border-slate-900 bg-amber-500"
                                    ></span>
                                </div>
                            </div>
                            <div class="space-y-2">
                                <div class="flex items-center gap-3">
                                    <span
                                        class="rounded border border-blue-400/20 bg-blue-400/10 px-2 py-0.5 text-[10px] font-black tracking-tighter text-blue-400 uppercase"
                                    >
                                        {{ q.category || 'General' }}
                                    </span>
                                    <span
                                        class="text-xs font-medium text-slate-500"
                                        >Ref: #{{ q.id }}</span
                                    >
                                </div>
                                <h3
                                    class="text-xl leading-tight font-bold text-slate-100 transition-colors group-hover:text-blue-400"
                                >
                                    {{ q.title }}
                                </h3>
                                <p
                                    class="flex items-center gap-2 text-sm text-slate-500"
                                >
                                    <Calendar class="h-3.5 w-3.5" />
                                    {{ formatDate(q.created_at) }}
                                </p>
                            </div>
                        </div>
                        <component
                            :is="
                                expandedIds.has(q.id) ? ChevronUp : ChevronDown
                            "
                            class="h-6 w-6 text-slate-600 group-hover:text-white"
                        />
                    </div>

                    <div
                        v-if="expandedIds.has(q.id)"
                        class="animate-in space-y-6 px-8 pb-8 duration-300 fade-in slide-in-from-top-4"
                    >
                        <div
                            class="rounded-3xl border border-slate-800 bg-slate-950/50 p-6 leading-relaxed text-slate-300 shadow-inner"
                        >
                            <div
                                class="mb-2 flex items-center gap-2 text-xs font-black text-slate-600 uppercase"
                            >
                                <AlertCircle class="h-3 w-3" /> Question Detail
                            </div>
                            {{ q.question }}
                        </div>

                        <div v-if="!q.answer" class="space-y-4">
                            <div
                                class="flex items-center gap-2 text-xs font-black text-amber-400 uppercase"
                            >
                                <Send class="h-4 w-4" /> Pending Expert Action
                            </div>
                            <div class="grid grid-cols-1 gap-4 md:grid-cols-4">
                                <div class="md:col-span-3">
                                    <textarea
                                        v-model="answerForm.answer"
                                        placeholder="Type your professional response here..."
                                        class="min-h-[120px] w-full rounded-2xl border border-slate-800 bg-slate-950 p-4 text-slate-200 transition-all outline-none focus:ring-2 focus:ring-blue-500/40"
                                    ></textarea>
                                </div>
                                <div class="space-y-4">
                                    <input
                                        v-model="answerForm.answered_by"
                                        type="text"
                                        placeholder="Expert Name"
                                        class="w-full rounded-xl border border-slate-800 bg-slate-950 px-4 py-3 text-sm text-slate-200"
                                    />
                                    <button
                                        @click="submitAnswer(q.id)"
                                        :disabled="
                                            answerForm.processing ||
                                            !answerForm.answer
                                        "
                                        class="flex w-full items-center justify-center gap-2 rounded-2xl bg-gradient-to-br from-blue-600 to-blue-700 py-4 font-bold text-white shadow-lg shadow-blue-900/20 transition-all hover:from-blue-500 hover:to-blue-600 disabled:opacity-30 disabled:grayscale"
                                    >
                                        <Send
                                            v-if="!answerForm.processing"
                                            class="h-4 w-4"
                                        />
                                        <span
                                            v-else
                                            class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                                        ></span>
                                        {{
                                            answerForm.processing
                                                ? 'Saving...'
                                                : 'Post Answer'
                                        }}
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div
                            v-else
                            class="relative overflow-hidden rounded-[2rem] border border-emerald-500/20 bg-emerald-500/5 p-6"
                        >
                            <div class="absolute top-0 right-0 p-4 opacity-10">
                                <CheckCircle
                                    class="h-16 w-16 text-emerald-500"
                                />
                            </div>
                            <div class="mb-4 flex items-center gap-3">
                                <div
                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500/20 text-emerald-400"
                                >
                                    <User class="h-4 w-4" />
                                </div>
                                <div>
                                    <p
                                        class="text-xs font-black tracking-tighter text-emerald-400 uppercase"
                                    >
                                        {{ q.answered_by }}
                                    </p>
                                    <p class="text-[10px] text-slate-500">
                                        {{ formatDate(q.answered_at) }}
                                    </p>
                                </div>
                            </div>
                            <p
                                class="text-sm leading-relaxed text-slate-200 italic"
                            >
                                "{{ q.answer }}"
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div
                v-if="filteredQuestions.length === 0"
                class="py-32 text-center"
            >
                <div
                    class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full border border-slate-800 bg-slate-900"
                >
                    <Search class="h-8 w-8 text-slate-700" />
                </div>
                <h3 class="text-xl font-bold text-slate-300">
                    No Questions Found
                </h3>
                <p class="mt-2 text-slate-500">
                    Adjust your filters or try a different search term.
                </p>
            </div>
        </div>
    </AppLayout>
</template>

<style scoped>
.no-scrollbar::-webkit-scrollbar {
    display: none;
}
.no-scrollbar {
    -ms-overflow-style: none;
    scrollbar-width: none;
}
</style>
