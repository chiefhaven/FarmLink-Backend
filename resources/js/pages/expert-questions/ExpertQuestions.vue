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
    Clock,
    Eye,
    Filter,
    Globe,
    Lock,
    MessageSquare,
    Search,
    Send,
    Tag,
    User,
    X,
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
const submittingAnswerId = ref<number | null>(null);
const selectedQuestion = ref<ExpertQuestion | null>(null);
const showAnswerModal = ref(false);
const showViewModal = ref(false);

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
                (q.answer?.toLowerCase().includes(searchLower) ?? false) ||
                q.id.toString().includes(searchLower);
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

// --- Actions ---
const openAnswerModal = (question: ExpertQuestion) => {
    selectedQuestion.value = question;
    answerForm.reset('answer');
    showAnswerModal.value = true;
};

const openViewModal = (question: ExpertQuestion) => {
    selectedQuestion.value = question;
    showViewModal.value = true;
};

const submitAnswer = async () => {
    if (
        !answerForm.answer.trim() ||
        !answerForm.answered_by.trim() ||
        !selectedQuestion.value
    )
        return;

    submittingAnswerId.value = selectedQuestion.value.id;

    try {
        const response = await axios.put(
            `/expert-questions/${selectedQuestion.value.id}`,
            {
                answer: answerForm.answer.trim(),
                answered_by: answerForm.answered_by.trim(),
                answered_at: new Date().toISOString(),
                open: false, // Close the question after answering
            },
        );

        // Update the question in local state
        const updatedQuestion = response.data as ExpertQuestion;
        const index = questions.value.findIndex(
            (q) => q.id === selectedQuestion.value!.id,
        );
        if (index !== -1) {
            questions.value[index] = updatedQuestion;
        }

        // Close modal and reset form
        showAnswerModal.value = false;
        selectedQuestion.value = null;
        answerForm.reset('answer', 'answered_by');
    } catch (error) {
        console.error('Failed to submit answer:', error);
        alert('Failed to submit answer. Please try again.');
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

const getStatusText = (question: ExpertQuestion) => {
    return question.answer ? 'Answered' : 'Pending';
};

const getVisibilityIcon = (question: ExpertQuestion) => {
    return question.public ? Globe : Lock;
};

const getVisibilityColor = (question: ExpertQuestion) => {
    return question.public
        ? 'text-blue-400'
        : 'text-gray-400 dark:text-slate-600';
};

onMounted(fetchExpertQuestions);
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <Head title="Expert Q&A Management" />

        <div class="flex flex-col p-2">
            <!-- Header -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="space-y-2">
                        <h1
                            class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white"
                        >
                            Expert Q&A Management
                        </h1>
                        <p class="text-gray-600 dark:text-slate-400">
                            Review and respond to expert questions
                        </p>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="text-sm text-gray-500 dark:text-slate-500">
                            {{ questions.length }} total
                        </span>
                        <button
                            @click="resetFilters"
                            class="rounded-xl border border-gray-200 bg-white/50 px-4 py-2 text-sm text-gray-600 transition-colors hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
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
                                    : 'border-gray-200 bg-white text-gray-600 hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-500 dark:hover:border-slate-600 dark:hover:text-slate-300',
                            ]"
                        >
                            {{ cat }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filters Bar -->
            <div
                class="space-y-6 rounded-3xl border border-gray-200/50 bg-white/40 p-6 backdrop-blur-xl dark:border-slate-800/50 dark:bg-slate-900/40"
            >
                <!-- Main Search -->
                <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
                    <div class="lg:col-span-2">
                        <div class="relative">
                            <Search
                                class="absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-gray-400 dark:text-slate-500"
                            />
                            <input
                                v-model="filters.search"
                                type="text"
                                placeholder="Search by ID, title, question, or answer..."
                                class="w-full rounded-2xl border border-gray-200 bg-white/70 py-3.5 pr-4 pl-12 text-sm text-gray-900 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200"
                            />
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <select
                            v-model="filters.answerStatus"
                            class="rounded-2xl border border-gray-200 bg-white/70 px-4 py-3.5 text-sm text-gray-900 outline-none focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200"
                        >
                            <option value="all">All Status</option>
                            <option value="answered">Answered</option>
                            <option value="unanswered">Unanswered</option>
                        </select>

                        <div class="relative">
                            <Filter
                                class="absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-gray-400 dark:text-slate-500"
                            />
                            <select
                                class="w-full rounded-2xl border border-gray-200 bg-white/70 py-3.5 pr-4 pl-10 text-sm text-gray-900 outline-none focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950/70 dark:text-slate-200"
                            >
                                <option>Newest First</option>
                                <option>Oldest First</option>
                                <option>Status</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Toggle Filters -->
                <div class="flex flex-wrap items-center gap-3">
                    <div
                        class="text-sm font-medium text-gray-500 dark:text-slate-500"
                    >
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
                                  : 'border-gray-200 bg-white/50 text-gray-600 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-500 dark:hover:text-slate-300',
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
                                  : 'border-gray-200 bg-white/50 text-gray-600 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-500 dark:hover:text-slate-300',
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

            <!-- Data Table -->
            <div
                v-if="filteredQuestions.length"
                class="overflow-hidden rounded-3xl border border-gray-200/50 bg-white/30 backdrop-blur-xl dark:border-slate-800/50 dark:bg-slate-900/30"
            >
                <div class="overflow-x-auto">
                    <table class="w-full text-left">
                        <!-- Table Header -->
                        <thead
                            class="border-b border-gray-200/50 bg-white/50 text-xs font-medium tracking-wider text-gray-500 uppercase dark:border-slate-800/50 dark:bg-slate-900/50 dark:text-slate-400"
                        >
                            <tr>
                                <th class="px-6 py-4">ID</th>
                                <th class="px-6 py-4">Status</th>
                                <th class="px-6 py-4">Category</th>
                                <th class="px-6 py-4">Title</th>
                                <th class="px-6 py-4">Visibility</th>
                                <th class="px-6 py-4">Created</th>
                                <th class="px-6 py-4">Actions</th>
                            </tr>
                        </thead>
                        <!-- Table Body -->
                        <tbody
                            class="divide-y divide-gray-200/30 dark:divide-slate-800/30"
                        >
                            <tr
                                v-for="q in filteredQuestions"
                                :key="q.id"
                                class="group transition-all hover:bg-gray-100/20 dark:hover:bg-slate-900/20"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        class="text-sm font-medium text-gray-900 dark:text-white"
                                    >
                                        #{{ q.id }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <span
                                        :class="getStatusBadgeClass(q)"
                                        class="rounded-lg border px-3 py-1 text-xs font-bold uppercase"
                                    >
                                        {{ getStatusText(q) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <Tag class="h-4 w-4 text-blue-400" />
                                        <span
                                            class="text-sm text-gray-700 dark:text-slate-300"
                                        >
                                            {{ q.category || 'General' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="max-w-md px-6 py-4">
                                    <p
                                        class="truncate text-sm text-gray-900 dark:text-white"
                                    >
                                        {{ q.title }}
                                    </p>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <component
                                        :is="getVisibilityIcon(q)"
                                        class="h-4 w-4"
                                        :class="getVisibilityColor(q)"
                                    />
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div
                                        class="flex items-center gap-2 text-sm text-gray-500 dark:text-slate-500"
                                    >
                                        <Calendar class="h-4 w-4" />
                                        {{ formatDate(q.created_at, true) }}
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center gap-2">
                                        <button
                                            @click="openViewModal(q)"
                                            class="rounded-xl border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                                            title="View Details"
                                        >
                                            <Eye class="h-4 w-4" />
                                        </button>
                                        <button
                                            v-if="!q.answer"
                                            @click="openAnswerModal(q)"
                                            class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-2 text-amber-400 transition-all hover:bg-amber-500/20"
                                            title="Answer Question"
                                        >
                                            <MessageSquare class="h-4 w-4" />
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="flex flex-col items-center justify-center rounded-3xl border border-gray-200/50 bg-white/20 py-24 text-center dark:border-slate-800/50 dark:bg-slate-900/20"
            >
                <div
                    class="mb-6 rounded-2xl border border-gray-200 bg-white/50 p-6 dark:border-slate-800 dark:bg-slate-900/50"
                >
                    <Search
                        class="h-12 w-12 text-gray-400 dark:text-slate-700"
                    />
                </div>
                <h3
                    class="mb-2 text-xl font-bold text-gray-800 dark:text-slate-300"
                >
                    No Questions Found
                </h3>
                <p class="mb-6 max-w-md text-gray-500 dark:text-slate-500">
                    Try adjusting your filters or search terms to find relevant
                    questions.
                </p>
                <button
                    @click="resetFilters"
                    class="rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-gray-600 transition-colors hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                >
                    Reset All Filters
                </button>
            </div>
        </div>

        <!-- Answer Modal -->
        <Teleport to="body">
            <div
                v-if="showAnswerModal && selectedQuestion"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="showAnswerModal = false"
                ></div>

                <!-- Modal Content -->
                <div
                    class="relative w-full max-w-2xl rounded-3xl border border-gray-200/50 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:border-slate-800/50 dark:bg-slate-900/90"
                >
                    <!-- Header -->
                    <div class="mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl border border-amber-500/20 bg-amber-500/10 p-2"
                            >
                                <MessageSquare class="h-5 w-5 text-amber-400" />
                            </div>
                            <div>
                                <h2
                                    class="text-xl font-bold text-gray-900 dark:text-white"
                                >
                                    Answer Question #{{ selectedQuestion.id }}
                                </h2>
                                <p
                                    class="text-sm text-gray-500 dark:text-slate-500"
                                >
                                    {{ selectedQuestion.title }}
                                </p>
                            </div>
                        </div>
                        <button
                            @click="showAnswerModal = false"
                            class="rounded-xl border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Question Detail -->
                    <div
                        class="mb-6 rounded-2xl border border-gray-200 bg-white/50 p-5 dark:border-slate-800 dark:bg-slate-950/50"
                    >
                        <div
                            class="mb-2 flex items-center gap-2 text-xs font-bold text-gray-500 uppercase dark:text-slate-600"
                        >
                            <AlertCircle class="h-3.5 w-3.5" />
                            Question
                        </div>
                        <p class="text-gray-700 dark:text-slate-300">
                            {{ selectedQuestion.question }}
                        </p>
                    </div>

                    <!-- Answer Form -->
                    <div class="space-y-4">
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Your Answer
                            </label>
                            <textarea
                                v-model="answerForm.answer"
                                placeholder="Provide a comprehensive, professional answer..."
                                rows="5"
                                class="w-full rounded-2xl border border-gray-200 bg-white p-4 text-gray-900 placeholder-gray-400 transition-all outline-none focus:border-blue-500/30 focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200 dark:placeholder-slate-600"
                            />
                        </div>

                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-600 dark:text-slate-400"
                            >
                                Your Name
                            </label>
                            <input
                                v-model="answerForm.answered_by"
                                type="text"
                                placeholder="Enter your name"
                                class="w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 text-gray-900 placeholder-gray-400 transition-all outline-none focus:ring-2 focus:ring-blue-500/40 dark:border-slate-800 dark:bg-slate-950 dark:text-slate-200 dark:placeholder-slate-600"
                            />
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="mt-6 flex justify-end gap-3">
                        <button
                            @click="showAnswerModal = false"
                            class="rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            Cancel
                        </button>
                        <button
                            @click="submitAnswer"
                            :disabled="
                                !answerForm.answer.trim() ||
                                !answerForm.answered_by.trim() ||
                                submittingAnswerId === selectedQuestion.id
                            "
                            class="flex items-center justify-center gap-3 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-bold text-white shadow-lg shadow-blue-900/30 transition-all hover:from-blue-500 hover:to-blue-600 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <Send
                                v-if="
                                    submittingAnswerId !== selectedQuestion.id
                                "
                                class="h-4 w-4"
                            />
                            <span
                                v-else
                                class="h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white"
                            />
                            {{
                                submittingAnswerId === selectedQuestion.id
                                    ? 'Saving...'
                                    : 'Submit Answer'
                            }}
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>

        <!-- View Modal -->
        <Teleport to="body">
            <div
                v-if="showViewModal && selectedQuestion"
                class="fixed inset-0 z-50 flex items-center justify-center p-4"
            >
                <!-- Backdrop -->
                <div
                    class="absolute inset-0 bg-black/50 backdrop-blur-sm"
                    @click="showViewModal = false"
                ></div>

                <!-- Modal Content -->
                <div
                    class="relative w-full max-w-2xl rounded-3xl border border-gray-200/50 bg-white/90 p-6 shadow-2xl backdrop-blur-xl dark:border-slate-800/50 dark:bg-slate-900/90"
                >
                    <!-- Header -->
                    <div class="mb-6 flex items-center justify-between">
                        <div class="flex items-center gap-3">
                            <div
                                class="rounded-xl border p-2"
                                :class="
                                    selectedQuestion.answer
                                        ? 'border-emerald-500/20 bg-emerald-500/10'
                                        : 'border-amber-500/20 bg-amber-500/10'
                                "
                            >
                                <component
                                    :is="
                                        selectedQuestion.answer
                                            ? CheckCircle
                                            : Clock
                                    "
                                    class="h-5 w-5"
                                    :class="
                                        selectedQuestion.answer
                                            ? 'text-emerald-400'
                                            : 'text-amber-400'
                                    "
                                />
                            </div>
                            <div>
                                <h2
                                    class="text-xl font-bold text-gray-900 dark:text-white"
                                >
                                    Question #{{ selectedQuestion.id }}
                                </h2>
                                <p
                                    class="text-sm text-gray-500 dark:text-slate-500"
                                >
                                    {{ selectedQuestion.title }}
                                </p>
                            </div>
                        </div>
                        <button
                            @click="showViewModal = false"
                            class="rounded-xl border border-gray-200 bg-white/50 p-2 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            <X class="h-5 w-5" />
                        </button>
                    </div>

                    <!-- Question Detail -->
                    <div class="mb-6 space-y-4">
                        <div
                            class="rounded-2xl border border-gray-200 bg-white/50 p-5 dark:border-slate-800 dark:bg-slate-950/50"
                        >
                            <div
                                class="mb-2 flex items-center gap-2 text-xs font-bold text-gray-500 uppercase dark:text-slate-600"
                            >
                                <AlertCircle class="h-3.5 w-3.5" />
                                Question
                            </div>
                            <p class="text-gray-700 dark:text-slate-300">
                                {{ selectedQuestion.question }}
                            </p>
                        </div>

                        <!-- Answer -->
                        <div
                            v-if="selectedQuestion.answer"
                            class="rounded-2xl border border-emerald-500/20 bg-emerald-500/5 p-5"
                        >
                            <div class="mb-4 flex items-center justify-between">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="flex h-8 w-8 items-center justify-center rounded-full bg-emerald-500/20"
                                    >
                                        <User
                                            class="h-4 w-4 text-emerald-400"
                                        />
                                    </div>
                                    <div>
                                        <p class="font-bold text-emerald-400">
                                            {{ selectedQuestion.answered_by }}
                                        </p>
                                        <p
                                            class="text-xs text-gray-500 dark:text-slate-500"
                                        >
                                            {{
                                                formatDate(
                                                    selectedQuestion.answered_at,
                                                    true,
                                                )
                                            }}
                                        </p>
                                    </div>
                                </div>
                            </div>
                            <p class="text-gray-700 dark:text-slate-200">
                                {{ selectedQuestion.answer }}
                            </p>
                        </div>

                        <!-- Metadata -->
                        <div
                            class="flex flex-wrap gap-4 rounded-2xl border border-gray-200 bg-white/50 p-4 text-sm dark:border-slate-800 dark:bg-slate-950/50"
                        >
                            <div class="flex items-center gap-2">
                                <Tag class="h-4 w-4 text-blue-400" />
                                <span class="text-gray-600 dark:text-slate-400"
                                    >Category:</span
                                >
                                <span
                                    class="font-medium text-gray-900 dark:text-white"
                                    >{{
                                        selectedQuestion.category || 'General'
                                    }}</span
                                >
                            </div>
                            <div class="flex items-center gap-2">
                                <Calendar class="h-4 w-4 text-blue-400" />
                                <span class="text-gray-600 dark:text-slate-400"
                                    >Created:</span
                                >
                                <span
                                    class="font-medium text-gray-900 dark:text-white"
                                    >{{
                                        formatDate(
                                            selectedQuestion.created_at,
                                            true,
                                        )
                                    }}</span
                                >
                            </div>
                            <div class="flex items-center gap-2">
                                <component
                                    :is="getVisibilityIcon(selectedQuestion)"
                                    class="h-4 w-4"
                                    :class="
                                        getVisibilityColor(selectedQuestion)
                                    "
                                />
                                <span class="text-gray-600 dark:text-slate-400"
                                    >Visibility:</span
                                >
                                <span
                                    class="font-medium text-gray-900 dark:text-white"
                                    >{{
                                        selectedQuestion.public
                                            ? 'Public'
                                            : 'Private'
                                    }}</span
                                >
                            </div>
                            <div class="flex items-center gap-2">
                                <CheckCircle class="h-4 w-4 text-blue-400" />
                                <span class="text-gray-600 dark:text-slate-400"
                                    >Status:</span
                                >
                                <span
                                    class="font-medium text-gray-900 dark:text-white"
                                    >{{
                                        selectedQuestion.open
                                            ? 'Open'
                                            : 'Closed'
                                    }}</span
                                >
                            </div>
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="flex justify-end gap-3">
                        <button
                            v-if="!selectedQuestion.answer"
                            @click="
                                showViewModal = false;
                                openAnswerModal(selectedQuestion);
                            "
                            class="flex items-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-6 py-3 font-bold text-white shadow-lg shadow-blue-900/30 transition-all hover:from-blue-500 hover:to-blue-600"
                        >
                            <MessageSquare class="h-4 w-4" />
                            Answer This Question
                        </button>
                        <button
                            @click="showViewModal = false"
                            class="rounded-xl border border-gray-200 bg-white/50 px-6 py-3 text-gray-600 transition-all hover:border-gray-300 hover:text-gray-900 dark:border-slate-800 dark:bg-slate-900/50 dark:text-slate-400 dark:hover:text-slate-300"
                        >
                            Close
                        </button>
                    </div>
                </div>
            </div>
        </Teleport>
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
