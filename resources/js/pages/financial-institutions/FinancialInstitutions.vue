<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/vue3';
import axios from 'axios';
import { onMounted, ref } from 'vue';

// Shadcn components
import { Textarea } from '@/components/ui/textarea';
import { Badge } from './../../components/ui/badge';
import { Button } from './../../components/ui/button';
import {
    Card,
    CardContent,
    CardFooter,
    CardHeader,
    CardTitle,
} from './../../components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from './../../components/ui/dialog';
import {
    Drawer,
    DrawerContent,
    DrawerDescription,
    DrawerFooter,
    DrawerHeader,
    DrawerTitle,
} from './../../components/ui/drawer';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from './../../components/ui/dropdown-menu';
import { Input } from './../../components/ui/input';
import { Label } from './../../components/ui/label';

// Types
interface FinancialInstitution {
    id: number;
    name: string;
    address: string;
    contact: string;
    description: string;
    logo_image: string;
    created_at: string;
    updated_at: string;
}

// Reactive states
const financialInstitutions = ref<FinancialInstitution[]>([]);
const loading = ref(false);
const isDrawerOpen = ref(false);
const isDeleteDialogOpen = ref(false);
const formMode = ref<'create' | 'edit'>('create');
const selectedInstitution = ref<FinancialInstitution | null>(null);

// Form data
const formData = ref({
    name: '',
    address: '',
    contact: '',
    description: '',
    logo_image: '',
});

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: dashboard().url,
    },
    {
        title: 'Financial Institutions',
        href: '',
    },
];

// Fetch institutions
const fetchFinancialInstitutions = async () => {
    loading.value = true;
    try {
        const res = await axios.get('api/financial-institutions');
        financialInstitutions.value = res.data.data;
    } catch (error) {
        console.error('Error fetching institutions:', error);
    } finally {
        loading.value = false;
    }
};

// Open create modal
const openCreateModal = () => {
    formMode.value = 'create';
    resetForm();
    isDrawerOpen.value = true;
};

// Open edit modal
const openEditModal = (institution: FinancialInstitution) => {
    formMode.value = 'edit';
    selectedInstitution.value = institution;
    formData.value = {
        name: institution.name,
        address: institution.address || '',
        contact: institution.contact || '',
        description: institution.description || '',
        logo_image: institution.logo_image || '',
    };
    isDrawerOpen.value = true;
};

// Open delete confirmation
const openDeleteDialog = (institution: FinancialInstitution) => {
    selectedInstitution.value = institution;
    isDeleteDialogOpen.value = true;
};

// Reset form
const resetForm = () => {
    formData.value = {
        name: '',
        address: '',
        contact: '',
        description: '',
        logo_image: '',
    };
    selectedInstitution.value = null;
};

// Handle form submission
const handleSubmit = async () => {
    try {
        if (formMode.value === 'create') {
            await axios.post('api/financial-institutions', formData.value);
        } else if (selectedInstitution.value) {
            await axios.put(
                `api/financial-institutions/${selectedInstitution.value.id}`,
                formData.value,
            );
        }

        await fetchFinancialInstitutions();
        isDrawerOpen.value = false;
        resetForm();
    } catch (error) {
        console.error('Error saving institution:', error);
    }
};

// Handle delete
const handleDelete = async () => {
    if (!selectedInstitution.value) return;

    try {
        await axios.delete(
            `api/financial-institutions/${selectedInstitution.value.id}`,
        );
        await fetchFinancialInstitutions();
        isDeleteDialogOpen.value = false;
        selectedInstitution.value = null;
    } catch (error) {
        console.error('Error deleting institution:', error);
    }
};

// Format date
const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};

onMounted(() => {
    fetchFinancialInstitutions();
});
</script>

<template>
    <Head title="Financial Institutions" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <!-- Header Section -->
        <div class="mb-8">
            <div
                class="flex flex-col items-start justify-between gap-4 sm:flex-row sm:items-center"
            >
                <div>
                    <h1 class="text-3xl font-bold tracking-tight">
                        Financial Institutions
                    </h1>
                    <p class="mt-2 text-muted-foreground">
                        Manage financial institutions and their information
                    </p>
                </div>
                <Button @click="openCreateModal" class="gap-2">
                    <span class="text-lg">+</span>
                    Add Institution
                </Button>
            </div>
        </div>

        <!-- Loading State -->
        <div v-if="loading" class="flex items-center justify-center py-12">
            <div class="space-y-4 text-center">
                <div
                    class="mx-auto h-8 w-8 animate-spin rounded-full border-b-2 border-primary"
                ></div>
                <p class="text-muted-foreground">Loading institutions...</p>
            </div>
        </div>

        <!-- Empty State -->
        <div
            v-else-if="financialInstitutions.length === 0"
            class="rounded-lg border border-dashed p-8 text-center"
        >
            <div class="mx-auto max-w-md space-y-4">
                <div
                    class="mx-auto flex h-20 w-20 items-center justify-center rounded-full bg-muted"
                >
                    <svg
                        class="h-10 w-10 text-muted-foreground"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            stroke-width="1.5"
                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"
                        />
                    </svg>
                </div>
                <div>
                    <h3 class="text-lg font-semibold">No institutions found</h3>
                    <p class="mt-1 text-muted-foreground">
                        Get started by adding your first financial institution.
                    </p>
                </div>
                <Button @click="openCreateModal" class="mt-4">
                    Add Institution
                </Button>
            </div>
        </div>

        <!-- Institutions Grid -->
        <div
            v-else
            class="grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3"
        >
            <Card
                v-for="institution in financialInstitutions"
                :key="institution.id"
                class="overflow-hidden"
            >
                <CardHeader class="pb-3">
                    <div class="flex items-start justify-between">
                        <div class="space-y-1">
                            <CardTitle class="text-lg">{{
                                institution.name
                            }}</CardTitle>
                            <Badge variant="secondary" class="mt-1">
                                {{ `${institution.name} PLC` }}
                            </Badge>
                        </div>
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    class="h-8 w-8"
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
                                            d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"
                                        />
                                    </svg>
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuItem
                                    @click="openEditModal(institution)"
                                >
                                    <svg
                                        class="mr-2 h-4 w-4"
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
                                </DropdownMenuItem>
                                <DropdownMenuItem
                                    @click="openDeleteDialog(institution)"
                                    class="text-destructive"
                                >
                                    <svg
                                        class="mr-2 h-4 w-4"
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
                                    Delete
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </div>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div v-if="institution.address" class="space-y-1">
                        <div class="flex items-center gap-2 text-sm">
                            <svg
                                class="h-4 w-4 text-muted-foreground"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                />
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                />
                            </svg>
                            <span class="font-medium">Address:</span>
                        </div>
                        <p class="ml-6 text-sm text-muted-foreground">
                            {{ institution.address || 'No info' }}
                        </p>
                    </div>

                    <div v-if="institution.contact" class="space-y-1">
                        <div class="flex items-center gap-2 text-sm">
                            <svg
                                class="h-4 w-4 text-muted-foreground"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                />
                            </svg>
                            <span class="font-medium">Contact:</span>
                        </div>
                        <p class="ml-6 text-sm text-muted-foreground">
                            {{ institution.contact }}
                        </p>
                    </div>

                    <div v-if="institution.description" class="space-y-1">
                        <div class="flex items-center gap-2 text-sm">
                            <svg
                                class="h-4 w-4 text-muted-foreground"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"
                                />
                            </svg>
                            <span class="font-medium">Description:</span>
                        </div>
                        <p
                            class="ml-6 line-clamp-2 text-sm text-muted-foreground"
                        >
                            {{ institution.description }}
                        </p>
                    </div>
                </CardContent>
                <CardFooter
                    class="flex justify-between border-t pt-3 text-xs text-muted-foreground"
                >
                    <span
                        >Desc :
                        {{
                            institution.description || 'No description provided'
                        }}</span
                    >
                </CardFooter>
            </Card>
        </div>

        <!-- Create/Edit Drawer -->
        <Drawer v-model:open="isDrawerOpen">
            <DrawerContent>
                <div class="mx-auto w-full max-w-2xl">
                    <DrawerHeader>
                        <DrawerTitle>
                            {{
                                formMode === 'create'
                                    ? 'Add New Financial Institution'
                                    : 'Edit Financial Institution'
                            }}
                        </DrawerTitle>
                        <DrawerDescription>
                            {{
                                formMode === 'create'
                                    ? 'Add a new financial institution to the system'
                                    : 'Update the institution information'
                            }}
                        </DrawerDescription>
                    </DrawerHeader>

                    <div class="space-y-6 p-6">
                        <div class="space-y-4">
                            <div class="space-y-2">
                                <Label for="name">Institution Name *</Label>
                                <Input
                                    id="name"
                                    v-model="formData.name"
                                    placeholder="Enter institution name"
                                    required
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="address">Address</Label>
                                <Input
                                    id="address"
                                    v-model="formData.address"
                                    placeholder="Enter physical address"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="contact">Contact Information</Label>
                                <Input
                                    id="contact"
                                    v-model="formData.contact"
                                    placeholder="Phone number or email"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="description">Description</Label>
                                <Textarea
                                    id="description"
                                    v-model="formData.description"
                                    placeholder="Enter description"
                                    rows="3"
                                />
                            </div>

                            <div class="space-y-2">
                                <Label for="logo_image">Logo Image URL</Label>
                                <Input
                                    id="logo_image"
                                    v-model="formData.logo_image"
                                    placeholder="https://example.com/logo.png"
                                    type="url"
                                />
                            </div>
                        </div>
                    </div>

                    <DrawerFooter class="gap-3">
                        <Button @click="handleSubmit" class="w-full">
                            {{
                                formMode === 'create'
                                    ? 'Create Institution'
                                    : 'Save Changes'
                            }}
                        </Button>
                        <Button
                            variant="outline"
                            @click="isDrawerOpen = false"
                            class="w-full"
                        >
                            Cancel
                        </Button>
                    </DrawerFooter>
                </div>
            </DrawerContent>
        </Drawer>

        <!-- Delete Confirmation Dialog -->
        <Dialog v-model:open="isDeleteDialogOpen">
            <DialogContent class="sm:max-w-md">
                <DialogHeader>
                    <DialogTitle>Delete Institution</DialogTitle>
                    <DialogDescription>
                        Are you sure you want to delete
                        <strong>{{ selectedInstitution?.name }}</strong
                        >? This action cannot be undone.
                    </DialogDescription>
                </DialogHeader>
                <DialogFooter class="gap-2">
                    <Button
                        variant="outline"
                        @click="isDeleteDialogOpen = false"
                    >
                        Cancel
                    </Button>
                    <Button variant="destructive" @click="handleDelete">
                        Delete
                    </Button>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    </AppLayout>
</template>

<style scoped>
.line-clamp-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>
