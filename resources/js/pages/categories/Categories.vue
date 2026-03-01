<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { formatDate } from '@/lib/functions';
import { dashboard } from '@/routes';
import { Category, Produce, type BreadcrumbItem } from '@/types';
import { Head, usePage } from '@inertiajs/vue3';
import axios from 'axios';
import { computed, reactive, ref, watch } from 'vue';

//props
const page = usePage();
const categories = ref<Category[]>(
    Array.isArray(page.props.categories)
        ? (page.props.categories as Category[])
        : [],
);
const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Categories',
        href: '#',
    },
];

// Constants
const createError = ref<string | null>(null);
const editingCategoryId = ref<number | null>(null);
const editingProduce = ref<Produce | null>(null);
const editingProduceId = ref<number | null>(null);
const editMode = ref(false);
const error = ref<string | null>(null);
const expandedCategories = ref<number[]>([]);
const isCreating = ref(false);
const isFetchingProduce = ref(false);
const isSaving = ref(false);
const loading = ref(false);
const produceError = ref<string | null>(null);
const saveError = ref<string | null>(null);
const selectedProduce = ref<Produce | null>(null);
const showCreateModal = ref(false);
const showViewModal = ref(false);
const cropBluePrint = selectedProduce.value;
// Modal state
const showViewCategoryModal = ref(false);
const isFetchingCategory = ref(false);
const isSavingCategory = ref(false);
const editCategoryMode = ref(false);
const saveCategoryError = ref('');
// Category data
const selectedCategory = ref<Category | null>(null);
const editingCategory = ref<Category | null>(null);

//ASSIGNABLE TO FUNCTIONS
// Create Modal state
const creatingProduce = ref<{
    category_id: number | null;
    name: string;
    unit: string;
    created_at: string;
    updated_at: string;
}>({
    category_id: null,
    name: '',
    unit: '',
    created_at: new Date().toLocaleString(),
    updated_at: new Date().toLocaleString(),
});

// Check if there are changes in edit mode
const hasChanges = computed(() => {
    if (!selectedProduce.value || !editingProduce.value) return false;
    return (
        editingProduce?.value?.name !== selectedProduce.value?.name ||
        editingProduce?.value?.unit !== selectedProduce.value?.unit
    );
});

// Computed properties
const hasCategoryChanges = computed(() => {
    if (!selectedCategory.value || !editingCategory.value) return false;
    return (
        selectedCategory.value.name !== editingCategory.value.name ||
        selectedCategory.value.description !== editingCategory.value.description
    );
});

// Validate create form
const isCreateFormValid = computed(() => {
    return (
        creatingProduce.value.category_id !== null &&
        creatingProduce.value.name.trim() !== '' &&
        creatingProduce.value.unit.trim() !== ''
    );
});

const closeCategoryViewModal = () => {
    showViewCategoryModal.value = false;
};
//END OF ASSIGNABLE TO FUNCTIONS

// Open modal with category data
const openCategoryViewModal = async (categoryId: number) => {
    showViewCategoryModal.value = true;
    editCategoryMode.value = false;
    categoryError.value = '';
    saveCategoryError.value = '';
    selectedCategory.value = null;
    editingCategory.value = null;

    isFetchingCategory.value = true;

    try {
        const { data } = await axios.get(`categories/${categoryId}`);
        selectedCategory.value = data.data;
        editingCategory.value = { ...data.data }; // Create a copy for editing
    } catch (error: any) {
        categoryError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to load category';
    } finally {
        isFetchingCategory.value = false;
    }
};

// Enable edit mode
const enableCategoryEditMode = () => {
    editCategoryMode.value = true;
};

// Cancel edit mode
const cancelCategoryEditMode = () => {
    editCategoryMode.value = false;
    if (selectedCategory.value) {
        editingCategory.value = { ...selectedCategory.value }; // Reset to original
    }
    saveCategoryError.value = '';
};

// Save changes
const saveCategoryChanges = async () => {
    if (!editingCategory.value || !hasCategoryChanges.value) return;

    isSavingCategory.value = true;
    saveCategoryError.value = '';

    try {
        const { data } = await axios.put(
            `categories/${editingCategory.value.id}`,
            {
                name: editingCategory.value.name.trim(),
                description: editingCategory.value.description.trim(),
                updated_at: new Date().toISOString(),
            },
        );

        // Update selected category
        selectedCategory.value = data.data;

        // Exit edit mode
        editCategoryMode.value = false;

        // Optional: Update parent categories list
        // emit('category-updated', data.data)
    } catch (error: any) {
        saveCategoryError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSavingCategory.value = false;
    }
};

// Watch for modal close to reset
watch(showViewCategoryModal, (newVal) => {
    if (!newVal) {
        // Reset everything when modal closes
        setTimeout(() => {
            selectedCategory.value = null;
            editingCategory.value = null;
            editCategoryMode.value = false;
            categoryError.value = '';
            saveCategoryError.value = '';
        }, 300);
    }
});

const addNewCategory = () => {
    // Navigate to create category page
    // router.visit('/categories/create');
    // alert('Navigate to create category page');
    showAddCategoryModal.value = true;
};

// Old method kept for compatibility
const addNewProduce = (categoryId: number) => {
    openCreateModal(categoryId);
};

const cancelEditMode = () => {
    editMode.value = false;
    if (selectedProduce.value) {
        editingProduce.value = { ...selectedProduce.value };
    }
    saveError.value = null;
};

// Close create modal
const closeCreateModal = () => {
    showCreateModal.value = false;
    creatingProduce.value = {
        category_id: null,
        name: '',
        unit: '',
        created_at: '',
        updated_at: '',
    };
    createError.value = null;
    isCreating.value = false;
};

const closeViewModal = () => {
    showViewModal.value = false;
    selectedProduce.value = null;
    editingProduce.value = null;
    editMode.value = false;
    produceError.value = null;
    saveError.value = null;
};

// Create new produce
const createProduce = async () => {
    if (!isCreateFormValid.value || isCreating.value) return;

    isCreating.value = true;
    createError.value = null;
    // asign  current time stamps on creation
    creatingProduce.value.created_at = new Date().toLocaleString();
    creatingProduce.value.updated_at = new Date().toLocaleString();
    try {
        const response = await axios.post('/crops', {
            ...creatingProduce.value,
            category_id: creatingProduce.value.category_id?.toString()!,
            created_at: creatingProduce.value.created_at!,
            updated_at: creatingProduce.value.updated_at!,
        });

        const newProduce = response.data.data;

        // Update the categories list
        if (categories.value) {
            const categoryIndex = categories.value.findIndex(
                (c: Category) => c.id === creatingProduce.value.category_id,
            );
            if (categoryIndex !== -1) {
                if (!categories.value[categoryIndex].produces) {
                    categories.value[categoryIndex].produces = [];
                }
                categories.value[categoryIndex].produces!.push(newProduce);
            }
        }

        // Close modal and reset form
        closeCreateModal();
    } catch (error: any) {
        createError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to create produce';
    } finally {
        isCreating.value = false;
    }
};

const deleteCategory = async (categoryId: number) => {
    const category = await categories.value.filter((cat: any) => {
        return cat.id == categoryId;
    })[0];
    if (
        confirm(`Are you sure you want to delete category "${category.name}"?`)
    ) {
        try {
            await axios.delete(`categories/${categoryId}`);
            categories.value = categories.value.filter(
                (category: Category) => category.id !== categoryId,
            ) as Category;
        } catch (err) {
            alert('Failed to delete category');
        }
    }
};

const deleteProduce = async (produceId: number, categoryId: number) => {
    if (
        confirm(
            `Are you sure you want to delete this produce "${
                //Calculate the Produce name
                categories.value
                    .reduce((acc, currentCategory) => {
                        return acc.concat(currentCategory.produces);
                    }, [])
                    .filter((produce: any) => {
                        return produce.id == produceId;
                    })[0].name
            }" ?`,
        )
    ) {
        try {
            await axios.delete(`/crops/${produceId}`);
            // Update the specific category's produces
            const categoryIndex = categories.value.findIndex(
                (c: Category) => c.id === categoryId,
            );
            if (
                categoryIndex !== -1 &&
                categories.value[categoryIndex].produces
            ) {
                categories.value[categoryIndex].produces = categories.value[
                    categoryIndex
                ].produces!.filter(
                    (produce: Produce) => produce.id !== produceId,
                );
            }
        } catch (err) {
            alert('Failed to delete produce');
        }
    }
};

const editCategory = (categoryId: number) => {
    editingCategoryId.value = categoryId;
    confirm(`edit category : ${categoryId} ??`);
    // router.visit(`/categories/${categoryId}/edit`);
};

// Edit produce (old method - now opens modal)
const editProduce = async (produceId: number) => {
    editingProduceId.value = produceId;
    const data = await fetchProduceDetails(produceId);
    if (data) {
        openViewModal(data);
    }
};

const enableEditMode = () => {
    editMode.value = true;
    saveError.value = null;
};

// Fetch categories if not provided via props
const fetchCategories = async () => {
    // Only fetch if categories not already passed via props
    if (categories.value.length === 0) {
        loading.value = true;
        error.value = null;

        try {
            const res = await axios.get('/api/categories');
            categories.value = res.data.data;
        } catch (err) {
            error.value = (err as Error).message || 'Error fetching categories';
        } finally {
            loading.value = false;
        }
    }
};

// Fetch produce for modal
const fetchProduce = async (id: number) => {
    const all_produces = categories.value.reduce(
        (combinedProduces, currentCategory) => {
            return combinedProduces.concat(currentCategory.produces);
        },
        [],
    );

    isFetchingProduce.value = true;
    produceError.value = null;
    const produce = all_produces.filter((produce: any) => {
        return produce.id == id;
    })[0];

    if (produce) {
        console.log('Produce : ', produce);
        editingProduce.value = { ...produce }; //clone to avoid same reference
        selectedProduce.value = produce; // to know what we are realy editing
        isFetchingProduce.value = false;
    }
};

// fetch produce details
const fetchProduceDetails = async (produceId: number) => {
    return (await axios.get(`api/produces/${produceId}`)).data.data;
};

// Handle produce deletion from modal
const handleDeleteProduce = async (produce: Produce) => {
    if (confirm(`Are you sure you want to delete this produce?`)) {
        try {
            await axios.delete(`/crops/${produce.id}`);

            // Update the categories list
            if (categories.value) {
                const categoryIndex = categories.value.findIndex(
                    (c: Category) => c.id === produce.category_id,
                );
                if (
                    categoryIndex !== -1 &&
                    categories.value[categoryIndex].produces
                ) {
                    categories.value[categoryIndex].produces = categories.value[
                        categoryIndex
                    ].produces!.filter((p: Produce) => p.id !== produce.id);
                }
            }

            closeViewModal();
        } catch (error: any) {
            alert(
                'Failed to delete produce: ' +
                    (error.response?.data?.message || error.message),
            );
        }
    }
};

// Open create produce modal
const openCreateModal = (categoryId: number) => {
    showCreateModal.value = true;
    creatingProduce.value = {
        category_id: categoryId,
        name: '',
        unit: '',
        created_at: '',
        updated_at: '',
    };
    createError.value = null;
};

// Open modal for viewing/editing produce
const openViewModal = async (produce: Produce) => {
    showViewModal.value = true;
    editMode.value = false;
    await fetchProduce(produce.id);
};

// Save produce changes
const saveProduceChanges = async () => {
    if (!hasChanges.value || isSaving.value) return;

    isSaving.value = true;
    saveError.value = null;

    try {
        // Set updated_at to current time
        const updateData = {
            ...editingProduce.value,
            updated_at: new Date().toISOString(), // Set current time
        };

        // Remove fields that shouldn't be updated
        delete updateData.id;
        delete updateData.created_at;
        delete updateData.category_id;

        // API call to update produce
        const response = await axios.put(
            `/crops/${selectedProduce.value!.id}`,
            updateData,
        );

        // Update the selected produce with response data
        selectedProduce.value = response.data.data;
        editingProduce.value = { ...response.data.data };
        editMode.value = false;

        // Update the produce in the categories list
        if (categories.value && selectedProduce.value) {
            const categoryIndex = categories.value.findIndex(
                (c: Category) => c.id === selectedProduce.value!.category_id,
            );
            if (
                categoryIndex !== -1 &&
                categories.value[categoryIndex].produces
            ) {
                const produceIndex = categories.value[
                    categoryIndex
                ].produces!.findIndex(
                    (p: Produce) => p.id === selectedProduce.value!.id,
                );
                if (produceIndex !== -1) {
                    categories.value[categoryIndex].produces![produceIndex] = {
                        ...selectedProduce.value,
                    };
                }
            }
        }
    } catch (error: any) {
        saveError.value =
            error.response?.data?.message ||
            error.message ||
            'Failed to save changes';
    } finally {
        isSaving.value = false;
    }
};

const toggleCategory = (categoryId: number) => {
    const index = expandedCategories.value.indexOf(categoryId);
    if (index > -1) {
        expandedCategories.value.splice(index, 1);
    } else {
        expandedCategories.value.push(categoryId);
    }
};

//category
// Modal state
const showAddCategoryModal = ref(false);
const isCreatingCategory = ref(false);
const categoryError = ref('');

// Category form data
const newCategory = reactive({
    name: '',
    description: '',
});

// Form validation
const isCategoryFormValid = computed(() => {
    return newCategory.name.trim() && newCategory.description.trim();
});

// Open modal function
const openCategoryModal = () => {
    showAddCategoryModal.value = true;
    // Reset form
    newCategory.name = '';
    newCategory.description = '';
    categoryError.value = '';
};

// Close modal function
const closeCategoryModal = () => {
    if (!isCreatingCategory.value) {
        showAddCategoryModal.value = false;
    }
};

// Create category function
const createCategory = async () => {
    if (!isCategoryFormValid.value) return;

    isCreatingCategory.value = true;
    categoryError.value = '';

    try {
        // Prepare category data (only name and description as fillables)
        const categoryData = {
            name: newCategory.name.trim(),
            description: newCategory.description.trim(),
            created_at: new Date().toLocaleString(),
            updated_at: new Date().toLocaleString(),
        };

        // Call your API here
        const res = await axios.post('categories', categoryData);

        // Reset and close
        newCategory.name = '';
        newCategory.description = '';
        showAddCategoryModal.value = false;
    } catch (error: any) {
        if (error.status === 422) {
            categoryError.value =
                'Failed to create Category. This Category name already exists';
        } else {
            categoryError.value = error.message || 'Failed to create category';
        }
    } finally {
        isCreatingCategory.value = false;
    }
};
</script>

<template>
    <Head title="Categories" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Main Content Container -->
        <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6">
            <!-- Header Section -->
            <div
                class="rounded-xl border border-sidebar-border/70 bg-white p-6 shadow-sm dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="mb-2">
                    <h1
                        class="text-2xl font-bold text-gray-800 dark:text-white"
                    >
                        Categories
                    </h1>
                    <p class="text-gray-600 dark:text-gray-300">
                        Manage product categories and their produces
                    </p>
                </div>

                <!-- Stats Overview -->
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div class="rounded-lg bg-blue-50 p-4 dark:bg-blue-900/20">
                        <div
                            class="text-sm font-medium text-blue-600 dark:text-blue-400"
                        >
                            Total Categories
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{ categories.length }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-green-50 p-4 dark:bg-green-900/20"
                    >
                        <div
                            class="text-sm font-medium text-green-600 dark:text-green-400"
                        >
                            Total Produces
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{
                                categories.reduce(
                                    (acc, category) =>
                                        acc + (category.produces?.length || 0),
                                    0,
                                )
                            }}
                        </div>
                    </div>
                    <div
                        class="rounded-lg bg-purple-50 p-4 dark:bg-purple-900/20"
                    >
                        <div
                            class="text-sm font-medium text-purple-600 dark:text-purple-400"
                        >
                            Active Categories (with Produces)
                        </div>
                        <div
                            class="mt-1 text-2xl font-semibold text-gray-800 dark:text-white"
                        >
                            {{
                                categories.filter((c) => c.produces?.length)
                                    .length
                            }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loading State -->
            <div
                v-if="loading"
                class="rounded-xl border border-sidebar-border/70 bg-white p-8 text-center dark:border-sidebar-border dark:bg-gray-800"
            >
                <div
                    class="inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                ></div>
                <p class="mt-4 text-gray-600 dark:text-gray-300">
                    Loading categories...
                </p>
            </div>

            <!-- Error State -->
            <div
                v-else-if="error"
                class="rounded-xl border border-red-200 bg-red-50 p-6 dark:border-red-800 dark:bg-red-900/20"
            >
                <div class="flex items-center">
                    <svg
                        class="h-5 w-5 text-red-400"
                        fill="currentColor"
                        viewBox="0 0 20 20"
                    >
                        <path
                            fill-rule="evenodd"
                            d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z"
                            clip-rule="evenodd"
                        />
                    </svg>
                    <h3
                        class="ml-3 text-sm font-medium text-red-800 dark:text-red-300"
                    >
                        Error loading categories
                    </h3>
                </div>
                <p class="mt-2 text-sm text-red-700 dark:text-red-400">
                    {{ error }}
                </p>
                <button
                    @click="fetchCategories"
                    class="mt-4 inline-flex items-center rounded-md bg-red-100 px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-200 dark:bg-red-800/30 dark:text-red-300 dark:hover:bg-red-800/50"
                >
                    Try Again
                </button>
            </div>

            <!-- Main Content - Categories List -->
            <div
                v-else
                class="flex-1 rounded-xl border border-sidebar-border/70 bg-white dark:border-sidebar-border dark:bg-gray-800"
            >
                <div class="p-6">
                    <!-- Categories List -->
                    <div class="space-y-4">
                        <!-- Empty State -->
                        <div
                            v-if="categories.length === 0"
                            class="rounded-lg border-2 border-dashed border-gray-300 p-8 text-center dark:border-gray-600"
                        >
                            <svg
                                class="mx-auto h-12 w-12 text-gray-400 dark:text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="1.5"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"
                                />
                            </svg>
                            <h3
                                class="mt-2 text-sm font-medium text-gray-900 dark:text-white"
                            >
                                No categories yet
                            </h3>
                            <p
                                class="mt-1 text-sm text-gray-500 dark:text-gray-400"
                            >
                                Get started by creating your first category.
                            </p>
                            <div class="mt-6">
                                <button
                                    @click="addNewCategory"
                                    class="inline-flex items-center rounded-md bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-blue-500 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
                                >
                                    <svg
                                        class="mr-1.5 -ml-0.5 h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M12 4v16m8-8H4"
                                        />
                                    </svg>
                                    New Category
                                </button>
                            </div>
                        </div>

                        <!-- Categories Cards -->
                        <div
                            v-for="(category, index) in categories"
                            :key="category.id"
                            class="overflow-hidden rounded-lg border border-gray-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md dark:border-gray-700 dark:bg-gray-800"
                        >
                            <!-- Category Header -->
                            <div
                                class="cursor-pointer p-5"
                                @click="toggleCategory(category.id)"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3">
                                            <span
                                                class="flex h-8 w-8 items-center justify-center rounded-full bg-blue-100 text-sm font-semibold text-blue-600 dark:bg-blue-900/30 dark:text-blue-400"
                                            >
                                                {{ index + 1 }}
                                            </span>
                                            <div>
                                                <h3
                                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                                >
                                                    {{ category.name }}
                                                </h3>
                                                <p
                                                    class="mt-1 text-sm text-gray-600 dark:text-gray-400"
                                                >
                                                    {{ category.description }}
                                                </p>
                                                <div
                                                    class="mt-2 flex flex-wrap items-center gap-3 text-sm text-gray-500 dark:text-gray-400"
                                                >
                                                    <span
                                                        class="inline-flex items-center gap-1"
                                                    >
                                                        <svg
                                                            class="h-4 w-4"
                                                            fill="none"
                                                            stroke="currentColor"
                                                            viewBox="0 0 24 24"
                                                        >
                                                            <path
                                                                stroke-linecap="round"
                                                                stroke-linejoin="round"
                                                                stroke-width="2"
                                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                                            />
                                                        </svg>
                                                        {{
                                                            category.produces
                                                                ?.length || 0
                                                        }}
                                                        <!-- grammar -->
                                                        {{
                                                            category.produces
                                                                .length == 1
                                                                ? 'produce'
                                                                : 'produces'
                                                        }}
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <!-- main category actions -->
                                    <div class="ml-4 flex items-center gap-2">
                                        <!-- edit category action button -->
                                        <button
                                            @click.stop="
                                                openCategoryViewModal(
                                                    category.id,
                                                )
                                            "
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-blue-400"
                                            title="Edit category"
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                                />
                                            </svg>
                                        </button>
                                        <!-- delete category action button -->
                                        <button
                                            @click.stop="
                                                deleteCategory(category.id)
                                            "
                                            class="rounded-lg p-2 text-gray-500 hover:bg-gray-100 hover:text-red-600 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-red-400"
                                            title="Delete category"
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                />
                                            </svg>
                                        </button>
                                        <!-- collapse and expand produces -->
                                        <button
                                            class="rounded-lg p-2 text-gray-500 transition-transform duration-200 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700"
                                            :class="{
                                                'rotate-180':
                                                    expandedCategories.includes(
                                                        category.id,
                                                    ),
                                            }"
                                        >
                                            <svg
                                                class="h-5 w-5"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M19 9l-7 7-7-7"
                                                />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Produces Content -->
                            <div
                                v-if="expandedCategories.includes(category.id)"
                                class="border-t border-gray-100 bg-gray-50 dark:border-gray-700 dark:bg-gray-900/50"
                            >
                                <div class="p-5">
                                    <div
                                        class="mb-4 flex items-center justify-between"
                                    >
                                        <h4
                                            class="text-sm font-medium tracking-wider text-gray-500 uppercase dark:text-gray-400"
                                        >
                                            Produces
                                        </h4>
                                        <!-- add a produce inside a category -->
                                        <button
                                            @click="
                                                openCreateModal(category.id)
                                            "
                                            class="inline-flex items-center gap-1 rounded-md bg-green-50 px-3 py-1.5 text-sm font-medium text-green-700 hover:bg-green-100 dark:bg-green-900/30 dark:text-green-400 dark:hover:bg-green-900/50"
                                        >
                                            <svg
                                                class="h-4 w-4"
                                                fill="none"
                                                stroke="currentColor"
                                                viewBox="0 0 24 24"
                                            >
                                                <path
                                                    stroke-linecap="round"
                                                    stroke-linejoin="round"
                                                    stroke-width="2"
                                                    d="M12 4v16m8-8H4"
                                                />
                                            </svg>
                                            Add Produce
                                        </button>
                                    </div>

                                    <div
                                        v-if="
                                            category.produces &&
                                            category.produces.length > 0
                                        "
                                        class="space-y-2"
                                    >
                                        <div
                                            v-for="(
                                                produce, subIndex
                                            ) in category.produces"
                                            :key="produce.id"
                                            class="group flex items-center justify-between rounded-md border border-gray-200 bg-white p-3 hover:border-blue-200 dark:border-gray-700 dark:bg-gray-800 dark:hover:border-blue-800"
                                        >
                                            <div
                                                class="flex items-center gap-3"
                                            >
                                                <span
                                                    class="text-sm font-medium text-gray-500 dark:text-gray-400"
                                                    >{{ subIndex + 1 }}.</span
                                                >
                                                <div>
                                                    <h5
                                                        class="font-medium text-gray-900 dark:text-white"
                                                    >
                                                        {{ produce.name }}
                                                    </h5>
                                                    <div
                                                        class="mt-1 flex flex-wrap gap-2 text-xs text-gray-500 dark:text-gray-400"
                                                    >
                                                        <span
                                                            class="rounded bg-blue-100 px-2 py-0.5 text-blue-700 dark:bg-blue-900/30 dark:text-blue-400"
                                                        >
                                                            Unit:
                                                            {{ produce.unit }}
                                                        </span>
                                                        <span
                                                            class="rounded bg-gray-100 px-2 py-0.5 dark:bg-gray-700"
                                                            >Created:
                                                            {{
                                                                formatDate(
                                                                    produce.created_at,
                                                                )
                                                            }}</span
                                                        >
                                                    </div>
                                                </div>
                                            </div>

                                            <!-- Category.produce actions -->
                                            <div
                                                class="flex items-center gap-1 opacity-0 transition-opacity group-hover:opacity-100"
                                            >
                                                <!-- view and edit produce -->
                                                <button
                                                    @click.stop="
                                                        openViewModal(produce)
                                                    "
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-blue-50 hover:text-blue-600 dark:text-gray-500 dark:hover:bg-blue-900/30 dark:hover:text-blue-400"
                                                    title="View/Edit produce"
                                                >
                                                    <svg
                                                        class="h-4 w-4"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        viewBox="0 0 24 24"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"
                                                        />
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"
                                                        />
                                                    </svg>
                                                </button>
                                                <!-- delete produce -->
                                                <button
                                                    @click.stop="
                                                        deleteProduce(
                                                            produce.id,
                                                            category.id,
                                                        )
                                                    "
                                                    class="rounded-md p-1.5 text-gray-400 hover:bg-red-50 hover:text-red-600 dark:text-gray-500 dark:hover:bg-red-900/30 dark:hover:text-red-400"
                                                    title="Delete produce"
                                                >
                                                    <svg
                                                        class="h-4 w-4"
                                                        fill="none"
                                                        stroke="currentColor"
                                                        viewBox="0 0 24 24"
                                                    >
                                                        <path
                                                            stroke-linecap="round"
                                                            stroke-linejoin="round"
                                                            stroke-width="2"
                                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                                                        />
                                                    </svg>
                                                </button>
                                            </div>
                                        </div>
                                    </div>

                                    <div
                                        v-else
                                        class="rounded-lg border-2 border-dashed border-gray-300 p-6 text-center dark:border-gray-600"
                                    >
                                        <svg
                                            class="mx-auto h-10 w-10 text-gray-400 dark:text-gray-500"
                                            fill="none"
                                            stroke="currentColor"
                                            viewBox="0 0 24 24"
                                        >
                                            <path
                                                stroke-linecap="round"
                                                stroke-linejoin="round"
                                                stroke-width="1.5"
                                                d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                            />
                                        </svg>
                                        <p
                                            class="mt-2 text-sm text-gray-500 dark:text-gray-400"
                                        >
                                            No produces created yet
                                        </p>
                                        <button
                                            @click="
                                                openCreateModal(category.id)
                                            "
                                            class="mt-3 inline-flex items-center rounded-md bg-blue-50 px-3 py-1.5 text-sm font-medium text-blue-700 hover:bg-blue-100 dark:bg-blue-900/30 dark:text-blue-400 dark:hover:bg-blue-900/50"
                                        >
                                            Create first produce
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Add Category Button -->
                    <div class="mt-6 flex justify-center">
                        <button
                            @click="addNewCategory"
                            class="inline-flex items-center gap-2 rounded-lg bg-blue-600 px-6 py-3 font-medium text-white shadow-md hover:bg-blue-700 focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 focus:outline-none dark:focus:ring-offset-gray-800"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 4v16m8-8H4"
                                />
                            </svg>
                            Add New Category
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>

    <!-- Produce View/Edit Modal -->
    <div v-if="showViewModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeViewModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Produce Details
                        </h3>
                        <button
                            @click="closeViewModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <!-- Loading State -->
                    <div
                        v-if="isFetchingProduce"
                        class="flex h-64 items-center justify-center"
                    >
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading produce details...
                            </p>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="produceError"
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-red-100 p-3 dark:bg-red-900/20"
                        >
                            <svg
                                class="h-8 w-8 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                        </div>
                        <p
                            class="mb-4 text-center text-red-700 dark:text-red-400"
                        >
                            {{ produceError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedProduce" class="space-y-6">
                        <!-- Produce ID -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Produce ID:
                                {{ selectedProduce.id }}
                            </span>
                            <span
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                Category ID:
                                {{ selectedProduce.category_id }}
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Name</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedProduce.name }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingProduce!.name"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                />
                            </div>
                        </div>

                        <!-- Unit -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Unit</label
                            >
                            <div
                                v-if="!editMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedProduce.unit }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingProduce!.unit"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSaving"
                                />
                            </div>
                        </div>

                        <!-- Additional Info -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Created</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedProduce.created_at,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Last Updated</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedProduce.updated_at,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Produce Selected -->
                    <div
                        v-else
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-gray-100 p-4 dark:bg-gray-700"
                        >
                            <svg
                                class="h-10 w-10 text-gray-400 dark:text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4"
                                />
                            </svg>
                        </div>
                        <p class="text-gray-600 dark:text-gray-400">
                            No produce selected
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="editMode && saveError"
                        class="mb-4 rounded-lg bg-red-50 p-3 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-4 w-4 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ saveError }}
                            </p>
                        </div>
                        s
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="!editMode && selectedProduce"
                            @click="handleDeleteProduce(selectedProduce)"
                            class="rounded-lg bg-red-600 px-4 py-2.5 text-sm font-medium text-white transition-colors hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800"
                        >
                            Delete Produce
                        </button>
                        <div v-else></div>
                        <!-- Empty div for spacing -->

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button -->
                            <button
                                v-if="!editMode"
                                @click="enableEditMode"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Edit
                            </button>
                            <button
                                v-else
                                @click="cancelEditMode"
                                :disabled="isSaving"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                                Cancel
                            </button>

                            <!-- Save button (only in edit mode) -->
                            <button
                                v-if="editMode"
                                @click="saveProduceChanges"
                                :disabled="!hasChanges || isSaving"
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSaving">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    Saving...
                                </template>
                                <template v-else>
                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M5 13l4 4L19 7"
                                        />
                                    </svg>
                                    Save Changes
                                </template>
                            </button>

                            <!-- Close button (only in view mode) -->
                            <button
                                v-if="!editMode"
                                @click="closeViewModal"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Produce Modal -->
    <div v-if="showCreateModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeCreateModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Create New Produce
                        </h3>
                        <button
                            @click="closeCreateModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <!-- Error State -->
                    <div
                        v-if="createError"
                        class="mb-6 rounded-lg bg-red-50 p-4 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-5 w-5 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ createError }}
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Category Info -->
                        <div
                            v-if="creatingProduce.category_id"
                            class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                        >
                            <div class="flex items-center gap-3">
                                <span
                                    class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                                >
                                    Category ID:
                                    {{ creatingProduce.category_id }}
                                </span>
                                <span class="text-gray-600 dark:text-gray-400">
                                    Creating produce for:
                                    <strong
                                        class="text-gray-900 dark:text-white"
                                    >
                                        {{
                                            categories.find(
                                                (c) =>
                                                    c.id ===
                                                    creatingProduce.category_id,
                                            )?.name
                                        }}
                                    </strong>
                                </span>
                            </div>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                for="name"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Name
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <!-- <input
                                    type="hidden"
                                    v-model="creatingProduce.created_at"
                                    :value="new Date().toLocaleString()"
                                /> -->
                                <input
                                    id="name"
                                    v-model="creatingProduce.name"
                                    type="text"
                                    placeholder="Enter produce name"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !creatingProduce.name.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreating"
                                />
                                <div
                                    v-if="!creatingProduce.name.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Name is required
                                </div>
                            </div>
                        </div>

                        <!-- Unit -->
                        <div>
                            <label
                                for="unit"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Unit
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="unit"
                                    v-model="creatingProduce.unit"
                                    type="text"
                                    placeholder="e.g., kg, pieces, liters"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !creatingProduce.unit.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreating"
                                />
                                <div
                                    v-if="!creatingProduce.unit.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Unit is required
                                </div>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Enter the unit of measurement for this
                                    produce
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex justify-end gap-3">
                        <!-- Cancel button -->
                        <button
                            @click="closeCreateModal"
                            :disabled="isCreating"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                            Cancel
                        </button>

                        <!-- Create button -->
                        <button
                            @click="createProduce"
                            :disabled="!isCreateFormValid || isCreating"
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-green-600 to-green-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-green-700 hover:to-green-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreating">
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                ></div>
                                Creating...
                            </template>
                            <template v-else>
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 4v16m8-8H4"
                                    />
                                </svg>
                                Create Produce
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Category Modal -->
    <div v-if="showAddCategoryModal" class="fixed inset-0 z-50 overflow-y-auto">
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeCategoryModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Add New Category
                        </h3>
                        <button
                            @click="closeCategoryModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <!-- Error State -->
                    <div
                        v-if="categoryError"
                        class="mb-6 rounded-lg bg-red-50 p-4 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-5 w-5 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ categoryError }}
                            </p>
                        </div>
                    </div>

                    <!-- Form -->
                    <div class="space-y-6">
                        <!-- Name -->
                        <div>
                            <label
                                for="categoryName"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Category Name
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <input
                                    id="categoryName"
                                    v-model="newCategory.name"
                                    type="text"
                                    placeholder="Enter category name"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !newCategory.name.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingCategory"
                                />
                                <div
                                    v-if="!newCategory.name.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Category name is required
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                for="categoryDescription"
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Description
                                <span class="text-red-500">*</span>
                            </label>
                            <div class="relative">
                                <textarea
                                    id="categoryDescription"
                                    v-model="newCategory.description"
                                    rows="4"
                                    placeholder="Enter category description"
                                    :class="[
                                        'w-full rounded-lg border bg-white px-4 py-3 text-base transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500',
                                        !newCategory.description.trim()
                                            ? 'border-red-300 dark:border-red-500'
                                            : 'border-gray-300 dark:border-gray-600',
                                    ]"
                                    :disabled="isCreatingCategory"
                                ></textarea>
                                <div
                                    v-if="!newCategory.description.trim()"
                                    class="mt-1 text-sm text-red-600 dark:text-red-400"
                                >
                                    Description is required
                                </div>
                                <p
                                    class="mt-1 text-xs text-gray-500 dark:text-gray-400"
                                >
                                    Provide a detailed description of what this
                                    category contains
                                </p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex justify-end gap-3">
                        <!-- Cancel button -->
                        <button
                            @click="closeCategoryModal"
                            :disabled="isCreatingCategory"
                            class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                        >
                            <svg
                                class="h-4 w-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                            Cancel
                        </button>

                        <!-- Create button -->
                        <button
                            @click="createCategory"
                            :disabled="
                                !isCategoryFormValid || isCreatingCategory
                            "
                            class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <template v-if="isCreatingCategory">
                                <div
                                    class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                ></div>
                                Creating...
                            </template>
                            <template v-else>
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M12 4v16m8-8H4"
                                    />
                                </svg>
                                Create Category
                            </template>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- View/Edit Category  Modal-->
    <div
        v-if="showViewCategoryModal"
        class="fixed inset-0 z-50 overflow-y-auto"
    >
        <!-- Backdrop -->
        <div
            class="fixed inset-0 bg-white/10 backdrop-blur-lg transition-opacity"
            @click="closeCategoryViewModal"
        ></div>

        <!-- Modal Container -->
        <div class="flex min-h-full items-center justify-center p-4">
            <!-- Modal Content -->
            <div
                class="relative w-full max-w-2xl transform overflow-hidden rounded-2xl bg-white shadow-2xl transition-all dark:bg-gray-800"
            >
                <!-- Modal Header -->
                <div
                    class="border-b border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <div class="flex items-center justify-between">
                        <h3
                            class="text-xl font-semibold text-gray-900 dark:text-white"
                        >
                            Category Details
                        </h3>
                        <button
                            @click="closeCategoryViewModal"
                            class="rounded-lg p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-900 dark:hover:bg-gray-700 dark:hover:text-white"
                        >
                            <svg
                                class="h-5 w-5"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M6 18L18 6M6 6l12 12"
                                />
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Modal Body -->
                <div class="px-6 py-4">
                    <!-- Loading State -->
                    <div
                        v-if="isFetchingCategory"
                        class="flex h-64 items-center justify-center"
                    >
                        <div class="text-center">
                            <div
                                class="mb-4 inline-block h-8 w-8 animate-spin rounded-full border-4 border-solid border-blue-600 border-r-transparent"
                            ></div>
                            <p class="text-gray-600 dark:text-gray-400">
                                Loading category details...
                            </p>
                        </div>
                    </div>

                    <!-- Error State -->
                    <div
                        v-else-if="categoryError"
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-red-100 p-3 dark:bg-red-900/20"
                        >
                            <svg
                                class="h-8 w-8 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                        </div>
                        <p
                            class="mb-4 text-center text-red-700 dark:text-red-400"
                        >
                            {{ categoryError }}
                        </p>
                    </div>

                    <!-- Success State -->
                    <div v-else-if="selectedCategory" class="space-y-6">
                        <!-- Category ID -->
                        <div class="flex items-center gap-3">
                            <span
                                class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800 dark:bg-blue-900/30 dark:text-blue-300"
                            >
                                Category ID:
                                {{ selectedCategory.id }}
                            </span>
                            <span
                                v-if="
                                    selectedCategory.produces &&
                                    selectedCategory.produces.length > 0
                                "
                                class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800 dark:bg-green-900/30 dark:text-green-300"
                            >
                                {{ selectedCategory.produces.length }} Produces
                            </span>
                        </div>

                        <!-- Name -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Name</label
                            >
                            <div
                                v-if="!editCategoryMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="text-lg font-semibold text-gray-900 dark:text-white"
                                >
                                    {{ selectedCategory.name }}
                                </p>
                            </div>
                            <div v-else>
                                <input
                                    v-model="editingCategory!.name"
                                    type="text"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-lg font-semibold transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingCategory"
                                />
                            </div>
                        </div>

                        <!-- Description -->
                        <div>
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                >Description</label
                            >
                            <div
                                v-if="!editCategoryMode"
                                class="rounded-lg bg-gray-50 p-4 dark:bg-gray-700/50"
                            >
                                <p
                                    class="whitespace-pre-line text-gray-700 dark:text-gray-300"
                                >
                                    {{ selectedCategory.description }}
                                </p>
                            </div>
                            <div v-else>
                                <textarea
                                    v-model="editingCategory!.description"
                                    rows="4"
                                    class="w-full rounded-lg border border-gray-300 bg-white px-4 py-3 text-base transition-colors focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-gray-600 dark:bg-gray-700 dark:text-white dark:focus:border-blue-500"
                                    :disabled="isSavingCategory"
                                ></textarea>
                            </div>
                        </div>

                        <!-- Produces List (View Mode Only) -->
                        <div
                            v-if="
                                !editCategoryMode &&
                                selectedCategory.produces &&
                                selectedCategory.produces.length > 0
                            "
                        >
                            <label
                                class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                            >
                                Produces in this Category
                            </label>
                            <div
                                class="max-h-60 space-y-2 overflow-y-auto rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                            >
                                <div
                                    v-for="produce in selectedCategory.produces"
                                    :key="produce.id"
                                    class="flex items-center justify-between rounded-lg bg-gray-50 p-3 hover:bg-gray-100 dark:bg-gray-700/50 dark:hover:bg-gray-700"
                                >
                                    <div>
                                        <p
                                            class="font-medium text-gray-900 dark:text-white"
                                        >
                                            {{ produce.name }}
                                        </p>
                                        <p
                                            class="text-sm text-gray-500 dark:text-gray-400"
                                        >
                                            Unit: {{ produce.unit }}
                                        </p>
                                    </div>
                                    <span class="text-xs text-gray-400">
                                        ID: {{ produce.id }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Additional Info -->
                        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Created</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedCategory.created_at,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                            <div>
                                <label
                                    class="mb-2 block text-sm font-medium text-gray-500 dark:text-gray-400"
                                    >Last Updated</label
                                >
                                <div
                                    class="rounded-lg border border-gray-200 p-3 dark:border-gray-700"
                                >
                                    <p class="text-gray-700 dark:text-gray-300">
                                        {{
                                            formatDate(
                                                selectedCategory.updated_at,
                                            )
                                        }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- No Category Selected -->
                    <div
                        v-else
                        class="flex h-64 flex-col items-center justify-center p-6"
                    >
                        <div
                            class="mb-4 rounded-full bg-gray-100 p-4 dark:bg-gray-700"
                        >
                            <svg
                                class="h-10 w-10 text-gray-400 dark:text-gray-500"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"
                                />
                            </svg>
                        </div>
                        <p class="text-gray-600 dark:text-gray-400">
                            No category selected
                        </p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div
                    class="border-t border-gray-200 px-6 py-4 dark:border-gray-700"
                >
                    <!-- Save Error Message -->
                    <div
                        v-if="editCategoryMode && saveCategoryError"
                        class="mb-4 rounded-lg bg-red-50 p-3 dark:bg-red-900/20"
                    >
                        <div class="flex items-center gap-2">
                            <svg
                                class="h-4 w-4 text-red-600 dark:text-red-400"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <p class="text-sm text-red-700 dark:text-red-400">
                                {{ saveCategoryError }}
                            </p>
                        </div>
                    </div>

                    <div class="flex justify-between">
                        <!-- Left side: Delete button (only in view mode) -->
                        <button
                            v-if="!editCategoryMode && selectedCategory"
                            @click="handleDeleteCategory(selectedCategory)"
                            :disabled="
                                selectedCategory.produces &&
                                selectedCategory.produces.length > 0
                            "
                            class="rounded-lg px-4 py-2.5 text-sm font-medium transition-colors"
                            :class="
                                selectedCategory.produces &&
                                selectedCategory.produces.length > 0
                                    ? 'cursor-not-allowed bg-gray-300 text-gray-500 dark:bg-gray-700 dark:text-gray-400'
                                    : 'bg-red-600 text-white hover:bg-red-700 dark:bg-red-700 dark:hover:bg-red-800'
                            "
                        >
                            Delete Category
                            <span
                                v-if="
                                    selectedCategory.produces &&
                                    selectedCategory.produces.length > 0
                                "
                                class="ml-2 text-xs"
                            >
                                ({{ selectedCategory.produces.length }} produces
                                exist)
                            </span>
                        </button>
                        <div v-else></div>
                        <!-- Empty div for spacing -->

                        <!-- Right side: Action buttons -->
                        <div class="flex gap-3">
                            <!-- Edit/Cancel button -->
                            <button
                                v-if="!editCategoryMode"
                                @click="enableCategoryEditMode"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"
                                    />
                                </svg>
                                Edit
                            </button>
                            <button
                                v-else
                                @click="cancelCategoryEditMode"
                                :disabled="isSavingCategory"
                                class="inline-flex items-center gap-2 rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:opacity-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                <svg
                                    class="h-4 w-4"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                                Cancel
                            </button>

                            <!-- Save button (only in edit mode) -->
                            <button
                                v-if="editCategoryMode"
                                @click="saveCategoryChanges"
                                :disabled="
                                    !hasCategoryChanges || isSavingCategory
                                "
                                class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-blue-600 to-blue-700 px-4 py-2.5 text-sm font-medium text-white shadow-sm transition-all hover:from-blue-700 hover:to-blue-800 hover:shadow-md disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <template v-if="isSavingCategory">
                                    <div
                                        class="h-4 w-4 animate-spin rounded-full border-2 border-solid border-white border-t-transparent"
                                    ></div>
                                    Saving...
                                </template>
                                <template v-else>
                                    <svg
                                        class="h-4 w-4"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M5 13l4 4L19 7"
                                        />
                                    </svg>
                                    Save Changes
                                </template>
                            </button>

                            <!-- Close button (only in view mode) -->
                            <button
                                v-if="!editCategoryMode"
                                @click="closeCategoryViewModal"
                                class="rounded-lg border border-gray-300 px-4 py-2.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 dark:border-gray-600 dark:text-gray-300 dark:hover:bg-gray-700"
                            >
                                Close
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
