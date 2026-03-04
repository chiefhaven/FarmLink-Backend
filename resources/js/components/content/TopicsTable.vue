<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuLabel,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Eye, MoreHorizontal, Pencil, Trash2 } from 'lucide-vue-next';

interface Topic {
    id: number;
    name: string;
    description: string;
    subtopics: any[];
    created_at: string;
}

defineProps<{
    topics: Topic[];
}>();

const emit = defineEmits(['edit', 'delete', 'view']);
</script>

<template>
    <div class="rounded-md border bg-white dark:bg-gray-800">
        <Table>
            <TableHeader>
                <TableRow>
                    <TableHead class="w-[250px]">Topic Name</TableHead>
                    <TableHead>Description</TableHead>
                    <TableHead>Subtopics</TableHead>
                    <TableHead class="text-right">Actions</TableHead>
                </TableRow>
            </TableHeader>
            <TableBody>
                <TableRow v-for="topic in topics" :key="topic.id">
                    <TableCell class="font-medium">{{ topic.name }}</TableCell>
                    <TableCell class="max-w-xs truncate text-gray-500">
                        {{ topic.description || 'No description provided' }}
                    </TableCell>
                    <TableCell>
                        <Badge variant="secondary">
                            {{ topic.subtopics?.length || 0 }} Items
                        </Badge>
                    </TableCell>
                    <TableCell class="text-right">
                        <DropdownMenu>
                            <DropdownMenuTrigger as-child>
                                <Button variant="ghost" class="h-8 w-8 p-0">
                                    <span class="sr-only">Open menu</span>
                                    <MoreHorizontal class="h-4 w-4" />
                                </Button>
                            </DropdownMenuTrigger>
                            <DropdownMenuContent align="end">
                                <DropdownMenuLabel>Actions</DropdownMenuLabel>
                                <DropdownMenuItem @click="emit('view', topic)">
                                    <Eye class="mr-2 h-4 w-4" /> View Details
                                </DropdownMenuItem>
                                <DropdownMenuItem @click="emit('edit', topic)">
                                    <Pencil class="mr-2 h-4 w-4" /> Edit Topic
                                </DropdownMenuItem>
                                <DropdownMenuSeparator />
                                <DropdownMenuItem
                                    @click="emit('delete', topic.id)"
                                    class="text-red-600 focus:text-red-600"
                                >
                                    <Trash2 class="mr-2 h-4 w-4" /> Delete
                                </DropdownMenuItem>
                            </DropdownMenuContent>
                        </DropdownMenu>
                    </TableCell>
                </TableRow>
                <TableRow v-if="topics.length === 0">
                    <TableCell colspan="4" class="h-24 text-center">
                        No topics found.
                    </TableCell>
                </TableRow>
            </TableBody>
        </Table>
    </div>
</template>
