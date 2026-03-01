<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import {
    AlertCircle,
    Calendar,
    CheckCircle,
    ChevronDown,
    ChevronUp,
    Clock,
    Filter,
    Globe,
    Lock,
    Search,
    Send,
    Tag,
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

interface QuestionFilters {
    search: string;
    category: string;
    answerStatus: 'all' | 'unanswered' | 'answered';
    open: boolean | null;
    public: boolean | null;
}

// --- State ---
const questions = ref<ExpertQuestion[]>([]);
const filters = ref<QuestionFilters>({
    search: '',
    category: 'All',
    answerStatus: 'all',
    open: null,
    public: null,
});
const expandedIds = ref<Set<number>>(new Set());
const submittingAnswerId = ref<number | null>(null);

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Interactions', href: dashboard().url },
    { title: 'Expert Questions', href: dashboard().url },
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
const categories = computed(() => {
    const cats = questions.value
        .map((q) => q.category || 'General')
        .filter((cat): cat is string => !!cat)
        .sort();
    return ['All', ...new Set(cats)];
});

const filteredQuestions = computed(() => {
    return questions.value.filter((q) => {
        // Search filter
        if (filters.value.search) {
            const searchLower = filters.value.search.toLowerCase();
            const matches =
                q.title.toLowerCase().includes(searchLower) ||
                q.question.toLowerCase().includes(searchLower) ||
                (q.answer?.toLowerCase().includes(searchLower) ?? false);
            if (!matches) return false;
        }

        // Category filter
        if (
            filters.value.category !== 'All' &&
            (q.category || 'General') !== filters.value.category
        ) {
            return false;
        }

        // Answer status filter
        if (filters.value.answerStatus === 'unanswered' && q.answer) {
            return false;
        }
        if (filters.value.answerStatus === 'answered' && !q.answer) {
            return false;
        }

        // Open filter
        if (filters.value.open !== null && q.open !== filters.value.open) {
            return false;
        }

        // Public filter
        if (
            filters.value.public !== null &&
            q.public !== filters.value.public
        ) {
            return false;
        }

        return true;
    });
});

const groupedQuestions = computed(() => {
    const groups: Record<string, ExpertQuestion[]> = {};

    filteredQuestions.value.forEach((question) => {
        const category = question.category || 'General';
        if (!groups[category]) {
            groups[category] = [];
        }
        groups[category].push(question);
    });

    return Object.entries(groups)
        .map(([category, questions]) => ({ category, questions }))
        .sort((a, b) => {
            if (a.category === 'General') return 1;
            if (b.category === 'General') return -1;
            return a.category.localeCompare(b.category);
        });
});

// --- Actions ---
const toggleExpand = (id: number) => {
    const newSet = new Set(expandedIds.value);
    if (newSet.has(id)) {
        newSet.delete(id);
        answerForm.reset('answer');
    } else {
        newSet.add(id);
    }
    expandedIds.value = newSet;
};

const submitAnswer = async (questionId: number) => {
    if (!answerForm.answer.trim() || !answerForm.answered_by.trim()) return;

    submittingAnswerId.value = questionId;

    try {
        const response = await axios.put(`/expert-questions/${questionId}`, {
            answer: answerForm.answer.trim(),
            answered_by: answerForm.answered_by.trim(),
            answered_at: new Date().toISOString(),
            open: false, // Close the question after answering
        });

        // Update the question in local state
        const updatedQuestion = response.data as ExpertQuestion;
        const index = questions.value.findIndex((q) => q.id === questionId);
        if (index !== -1) {
            questions.value[index] = updatedQuestion;
        }

        // Reset form and UI state
        answerForm.reset('answer', 'answered_by');
        expandedIds.value.delete(questionId);

        // Optional: Show success message
        // You could add a toast notification here
        console.log('Answer submitted successfully:', updatedQuestion);
    } catch (error) {
        console.error('Failed to submit answer:', error);

        // Optional: Show error message to user
        // You could add an error state or toast notification here
        alert('Failed to submit answer. Please try again.');

        // Re-expand the question so user doesn't lose their work
        expandedIds.value.add(questionId);
    } finally {
        submittingAnswerId.value = null;
    }
};

const toggleFilter = (key: 'open' | 'public') => {
    filters.value[key] =
        filters.value[key] === null ? true : filters.value[key] ? false : null;
};

const resetFilters = () => {
    filters.value = {
        search: '',
        category: 'All',
        answerStatus: 'all',
        open: null,
        public: null,
    };
};

const getStatusBadgeClass = (question: ExpertQuestion) => {
    if (!question.answer)
        return 'border-amber-500/20 bg-amber-500/10 text-amber-400';
    return 'border-emerald-500/20 bg-emerald-500/10 text-emerald-400';
};

onMounted(fetchExpertQuestions);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Expert Q&A Management" />

        <div class="mx-auto max-w-7xl space-y-8 px-4 pb-20 md:px-6">
            <!-- Header -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="space-y-2">
                        <h1
                            class="text-3xl font-bold tracking-tight text-white"
                        >
                            Expert Q&A Management
                        </h1>
                        <p class="text-slate-400">
                            Review and respond to expert questions
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-slate-500">
                            {{ questions.length }} total
                        </span>
                        <button
                            @click="resetFilters"
                            class="rounded-xl border border-slate-800 bg-slate-900/50 px-4 py-2 text-sm text-slate-400 transition-colors hover:text-slate-300"
                        >
                            Reset Filters
                        </button>
                    </div>
                </div>

                <!-- Category Tabs -->
                <div class="relative">
                    <div
                        class="no-scrollbar flex items-center gap-2 overflow-x-auto pb-2"
                    >
                        <button
                            v-for="cat in categories"
                            :key="cat"
                            @click="filters.category = cat"
                            :class="[
                                'rounded-full border px-5 py-2.5 text-xs font-bold tracking-wider whitespace-nowrap transition-all duration-300',
                                filters.category === cat
                                    ? 'border-blue-400 bg-blue-600 text-white shadow-lg shadow-blue-500/30'
                                    : 'border-slate-800 bg-slate-900 text-slate-500 hover:border-slate-600 hover:text-slate-300',
                            ]"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filters Bar -->
            <div
                class="space-y-6 rounded-3xl border border-slate-800/50 bg-slate-900/40 p-6 backdrop-blur-xl"
            >
                <!-- Main Search -->
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <div class="relative">
                            <Search
                                class="absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-slate-500"
                            />
                            <input
                                v-model="filters.search"
                                type="text"
                                placeholder="Search titles, questions, and answers..."
                                class="w-full rounded-2xl border border-slate-800 bg-slate-950/70 py-3.5 pr-4 pl-12 text-sm text-slate-200 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <select
                            v-model="filters.answerStatus"
                            class="rounded-2xl border border-slate-800 bg-slate-950/70 px-4 py-3.5 text-sm text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/40"
                        >
                            <option value="all">All Status</option>
                            <option value="answered">Answered</option>
                            <option value="unanswered">Unanswered</option>
                        </select>

                        <div class="relative">
                            <Filter
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500"
                            />
                            <select
                                class="w-full rounded-2xl border border-slate-800 bg-slate-950/70 py-3.5 pr-4 pl-10 text-sm text-slate-200 outline-none focus:ring-2 focus:ring-blue-500/40"
                            >
                                <option>Sort by Date</option>
                                <option>Sort by Status</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Toggle Filters -->
                <div class="flex flex-wrap items-center gap-3">
                    <div class="text-sm font-medium text-slate-500">
                        Filter by:
                    </div>
                    <button
                        @click="toggleFilter('open')"
                        class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all"
                        :class="[
                            filters.open === true
                                ? 'border-blue-400 bg-blue-500/10 text-blue-400'
                                : filters.open === false
                                  ? 'border-amber-400 bg-amber-500/10 text-amber-400'
                                  : 'border-slate-800 bg-slate-900/50 text-slate-500 hover:text-slate-300',
                        ]"
                    >
                        <CheckCircle class="h-4 w-4" />
                        <span>{{
                            filters.open === true
                                ? 'Open'
                                : filters.open === false
                                  ? 'Closed'
                                  : 'All Status'
                        }}</span>
                    </button>

                    <button
                        @click="toggleFilter('public')"
                        class="flex items-center gap-2 rounded-xl border px-4 py-2.5 text-sm transition-all"
                        :class="[
                            filters.public === true
                                ? 'border-emerald-400 bg-emerald-500/10 text-emerald-400'
                                : filters.public === false
                                  ? 'border-rose-400 bg-rose-500/10 text-rose-400'
                                  : 'border-slate-800 bg-slate-900/50 text-slate-500 hover:text-slate-300',
                        ]"
                    >
                        <component
                            :is="filters.public === true ? Globe : Lock"
                            class="h-4 w-4"
                        />
                        <span>{{
                            filters.public === true
                                ? 'Public'
                                : filters.public === false
                                  ? 'Private'
                                  : 'All Visibility'
                        }}</span>
                    </button>
                </div>
            </div>

            <!-- Questions by Category -->
            <div v-if="groupedQuestions.length" class="space-y-8">
                <section
                    v-for="group in groupedQuestions"
                    :key="group.category"
                    class="overflow-hidden rounded-3xl border border-slate-800/50 bg-slate-900/30 backdrop-blur-xl"
                >
                    <!-- Category Header -->
                    <div
                        class="border-b border-slate-800/50 bg-slate-900/50 p-6"
                    >
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div
                                    class="rounded-xl border border-slate-800 bg-slate-950/50 p-2"
                                >
                                    <Tag class="h-5 w-5 text-blue-400" />
                                </div>
                                <div>
                                    <h2 class="text-xl font-bold text-white">
                                        {{ group.category }}
                                    </h2>
                                    <p class="text-sm text-slate-500">
                                        {{ group.questions.length }} question{{
                                            group.questions.length !== 1
                                                ? 's'
                                                : ''
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span
                                    v-if="
                                        group.questions.some((q) => !q.answer)
                                    "
                                    class="flex items-center gap-1 text-sm text-amber-400"
                                >
                                    <Clock class="h-4 w-4" />
                                    {{
                                        group.questions.filter((q) => !q.answer)
                                            .length
                                    }}
                                    pending
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Questions List -->
                    <div class="divide-y divide-slate-800/30">
                        <div
                            v-for="q in group.questions"
                            :key="q.id"
                            class="group transition-all hover:bg-slate-900/20"
                        >
                            <!-- Question Header -->
                            <div
                                @click="toggleExpand(q.id)"
                                class="cursor-pointer p-6"
                            >
                                <div
                                    class="flex items-start justify-between gap-4"
                                >
                                    <div class="flex-1 space-y-3">
                                        <div class="flex items-center gap-3">
                                            <span
                                                :class="getStatusBadgeClass(q)"
                                                class="rounded-lg border px-3 py-1 text-xs font-bold uppercase"
                                            >
                                                {{
                                                    q.answer
                                                        ? 'Answered'
                                                        : 'Pending'
                                                }}
                                            </span>
                                            <span
                                                class="rounded-lg border border-slate-800 bg-slate-900/50 px-2.5 py-1 text-xs text-slate-400"
                                            >
                                                #{{ q.id }}
                                            </span>
                                            <component
                                                :is="q.public ? Globe : Lock"
                                                class="h-3.5 w-3.5"
                                                :class="
                                                    q.public
                                                        ? 'text-blue-400'
                                                        : 'text-slate-600'
                                                "
                                            />
                                        </div>

                                        <h3
                                            class="text-lg leading-tight font-semibold text-white transition-colors group-hover:text-blue-400"
                                        >
                                            {{ q.title }}
                                        </h3>

                                        <div
                                            class="flex items-center gap-4 text-sm text-slate-500"
                                        >
                                            <span
                                                class="flex items-center gap-1"
                                            >
                                                <Calendar class="h-4 w-4" />
                                                {{
                                                    formatDate(
                                                        q.created_at,
                                                        true,
                                                    )
                                                }}
                                            </span>
                                            <span
                                                v-if="q.answered_at"
                                                class="flex items-center gap-1"
                                            >
                                                <CheckCircle
                                                    class="h-4 w-4 text-emerald-500"
                                                />
                                                {{ formatDate(q.answered_at) }}
                                            </span>
                                        </div>
                                    </div>

                                    <component
                                        :is="
                                            expandedIds.has(q.id)
                                                ? ChevronUp
                                                : ChevronDown
                                        "
                                        class="mt-2 h-5 w-5 flex-shrink-0 text-slate-600 transition-colors group-hover:text-white"
                                    />
                                </div>
                            </div>

                            <!-- Expanded Content -->
                            <div
                                v-if="expandedIds.has(q.id)"
                                class="animate-in space-y-6 px-6 pb-6 duration-300 fade-in slide-in-from-top-4"
                            >
                                <!-- Question Detail -->
                                <div
                                    class="rounded-2xl border border-slate-800 bg-slate-950/50 p-6"
                                >
                                    <div
                                        class="mb-3 flex items-center gap-2 text-xs font-bold tracking-wide text-slate-600 uppercase"
                                    >
                                        <AlertCircle class="h-3.5 w-3.5" />
                                        Question Detail
                                    </div>
                                    <p class="leading-relaxed text-slate-300">
                                        {{ q.question }}
                                    </p>
                                </div>

                                <!-- Answer Section -->
                                <div v-if="!q.answer" class="space-y-6">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-2"
                                        >
                                            <Clock
                                                class="h-5 w-5 text-amber-400"
                                            />
                                        </div>
                                        <div>
                                            <h4
                                                class="font-bold text-amber-400"
                                            >
                                                Pending Expert Response
                                            </h4>
                                            <p class="text-sm text-slate-500">
                                                Provide a detailed answer below
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        class="grid grid-cols-1 gap-6 lg:grid-cols-3"
                                    >
                                        <div class="space-y-4 lg:col-span-2">
                                            <div>
                                                <label
                                                    class="mb-2 block text-sm font-medium text-slate-400"
                                                >
                                                    Expert Response
                                                </label>
                                                <textarea
                                                    v-model="answerForm.answer"
                                                    placeholder="Provide a comprehensive, professional answer..."
                                                    rows="5"
                                                    class="w-full rounded-2xl border border-slate-800 bg-slate-950 p-4 text-slate-200 placeholder-slate-600 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40"
                                                />
                                            </div>
                                        </div>
                                        <div class="space-y-4">
                                            <div>
                                                <label
                                                    class="mb-2 block text-sm font-medium text-slate-400"
                                                >
                                                    Expert Name
                                                </label>
                                                <input
                                                    v-model="
                                                        answerForm.answered_by
                                                    "
                                                    type="text"
                                                    placeholder="Enter your name"
                                                    class="w-full rounded-2xl border border-slate-800 bg-slate-950 px-4 py-3 text-slate-200 placeholder-slate-600 transition-all outline-none focus:ring-2 focus:ring-blue-500/40"
                                                />
                                            </div>
                                            <button
                                                @click="submitAnswer(q.id)"
                                                :disabled="
                                                    !answerForm.answer.trim() ||
                                                    !answerForm.answered_by.trim() ||
                                                    submittingAnswerId === q.id
                                                "
                                                class="flex w-full items-center justify-center gap-3 rounded-2xl bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3.5 font-bold text-white shadow-lg shadow-blue-900/30 transition-all hover:from-blue-500 hover:to-blue-600 disabled:cursor-not-allowed disabled:opacity-50"
                                            >
                                                <Send
                                                    v-if="
                                                        submittingAnswerId !==
                                                        q.id
                                                    "
                                                    class="h-4 w-4"
                                                />
                                                <span
                                                    v-else
                                                    class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                                                />
                                                {{
                                                    submittingAnswerId === q.id
                                                        ? 'Saving...'
                                                        : 'Submit Answer'
                                                }}
                                            </button>
                                        </div>
                                    </div>
                                </div>

                                <!-- Existing Answer -->
                                <div v-else class="space-y-4">
                                    <div class="flex items-center gap-3">
                                        <div
                                            class="rounded-xl border border-emerald-500/20 bg-emerald-500/10 p-2"
                                        >
                                            <CheckCircle
                                                class="h-5 w-5 text-emerald-400"
                                            />
                                        </div>
                                        <div>
                                            <h4
                                                class="font-bold text-emerald-400"
                                            >
                                                Expert Response
                                            </h4>
                                            <p class="text-sm text-slate-500">
                                                Answered by {{ q.answered_by }}
                                            </p>
                                        </div>
                                    </div>

                                    <div
                                        class="rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-6"
                                    >
                                        <div
                                            class="mb-4 flex items-center justify-between"
                                        >
                                            <div
                                                class="flex items-center gap-3"
                                            >
                                                <div
                                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500/20"
                                                >
                                                    <User
                                                        class="h-4 w-4 text-emerald-400"
                                                    />
                                                </div>
                                                <div>
                                                    <p
                                                        class="font-bold text-emerald-400"
                                                    >
                                                        {{ q.answered_by }}
                                                    </p>
                                                    <p
                                                        class="text-xs text-slate-500"
                                                    >
                                                        {{
                                                            formatDate(
                                                                q.answered_at,
                                                                true,
                                                            )
                                                        }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>
                                        <p
                                            class="leading-relaxed text-slate-200"
                                        >
                                            {{ q.answer }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </section>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="flex flex-col items-center justify-center rounded-3xl border border-slate-800/50 bg-slate-900/20 py-24 text-center"
            >
                <div
                    class="mb-6 rounded-2xl border border-slate-800 bg-slate-900/50 p-6"
                >
                    <Search class="h-12 w-12 text-slate-700" />
                </div>
                <h3 class="mb-2 text-xl font-bold text-slate-300">
                    No Questions Found
                </h3>
                <p class="mb-6 max-w-md text-slate-500">
                    Try adjusting your filters or search terms to find relevant
                    questions.
                </p>
                <button
                    @click="resetFilters"
                    class="rounded-xl border border-slate-800 bg-slate-900/50 px-6 py-3 text-slate-400 transition-colors hover:text-slate-300"
                >
                    Reset All Filters
                </button>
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

/* Custom animations */
.animate-in {
    animation-duration: 300ms;
    animation-timing-function: cubic-bezier(0.16, 1, 0.3, 1);
}

.fade-in {
    animation-name: fadeIn;
}

.slide-in-from-top-4 {
    animation-name: slideInFromTop4;
}

@keyframes fadeIn {
    from {
        opacity: 0;
    }
    to {
        opacity: 1;
    }
}

@keyframes slideInFromTop4 {
    from {
        transform: translateY(-0.5rem);
    }
    to {
        transform: translateY(0);
    }
}
</style>
