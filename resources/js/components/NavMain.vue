<script setup lang="ts">
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { urlIsActive } from '@/lib/utils';
import { type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';
import { ChevronDown, ChevronRight } from 'lucide-vue-next';

defineProps<{
    items: NavItem[];
}>();

const page = usePage();
const openItems = ref<string[]>([]);

const toggleItem = (title: string) => {
    if (openItems.value.includes(title)) {
        openItems.value = openItems.value.filter(t => t !== title);
    } else {
        openItems.value.push(title);
    }
};
</script>

<template>
    <SidebarGroup class="px-2 py-0">

        <SidebarMenu>
            <SidebarMenuItem
                v-for="item in items"
                :key="item.title"
                class="transition-all duration-200"
            >
                <!-- Main Menu Button -->
                <SidebarMenuButton
                    as-child
                    :is-active="urlIsActive(item.href, page.url)"
                    :tooltip="item.title"
                    @click="item.children ? toggleItem(item.title) : null"
                    class="flex items-center justify-left w-full"
                >
                    <!-- Title + Icon -->
                    <div class="flex items-center gap-2">
                        <component :is="item.icon" class="w-4 h-4" />
                        <span>{{ item.title }}</span>
                        <span><ChevronDown
                        v-if="item.children && openItems.includes(item.title)"
                        class="w-4 h-4 transition-transform duration-300 rotate-180"
                        />
                        <ChevronRight
                        v-else-if="item.children"
                        class="w-4 h-4 transition-transform duration-300"
                        /></span>
                    </div>


                </SidebarMenuButton>



                <!-- Animated Submenu -->
                <transition
                    enter-active-class="transition-all duration-300 ease-in-out"
                    enter-from-class="max-h-0 opacity-0"
                    enter-to-class="max-h-40 opacity-100"
                    leave-active-class="transition-all duration-200 ease-in-out"
                    leave-from-class="max-h-40 opacity-100"
                    leave-to-class="max-h-0 opacity-0"
                >
                    <SidebarMenu
                        v-if="item.children && openItems.includes(item.title)"
                        class="pl-5 border-l border-gray-200 dark:border-gray-700 overflow-hidden"
                    >
                        <SidebarMenuItem
                            v-for="child in item.children"
                            :key="child.title"
                        >
                            <SidebarMenuButton
                                as-child
                                :is-active="urlIsActive(child.href, page.url)"
                            >
                                <Link :href="child.href">
                                    <component :is="child.icon" v-if="child.icon" class="w-4 h-4" />
                                    <span>{{ child.title }}</span>
                                </Link>
                            </SidebarMenuButton>
                        </SidebarMenuItem>
                    </SidebarMenu>
                </transition>
            </SidebarMenuItem>
        </SidebarMenu>
    </SidebarGroup>
</template>
