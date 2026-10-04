<script setup lang="ts">
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';

import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { type NavItem } from '@/types';
import { Link } from '@inertiajs/vue3';
import {
    BookOpen,
    Landmark,
    LayoutGrid,
    MessageCircleQuestionIcon,
    MessageSquare,
    PcCase,
    ShieldCheck,
    User,
    UsersIcon,
} from 'lucide-vue-next';
import AppLogo from './AppLogo.vue';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Content',
        icon: BookOpen,
        children: [
            //disabled topics for now and concentrate on Detailed topics
            // {
            //     title: 'Topics',
            //     href: '/topics',
            // },
            {
                //renamed to Topics after disabling Topics
                title: 'Topics',
                href: '/subtopics',
            },
            {
                title: 'SubTopics',
                href: '/subtopics/management',
            },
            {
                title: 'Crops',
                href: '/crops',
            },
            {
                title: 'Market prices',
                href: '/market-prices',
            },
            {
                title: 'Categories',
                href: '/categories',
            },
        ],
        href: '',
    },

    {
        title: 'Users',
        icon: UsersIcon,
        children: [
            {
                title: 'Users',
                href: '/users',
            },
            {
                title: 'Roles',
                href: '/users/roles',
            },
            {
                title: 'Buyers-Suppliers',
                href: '/buyers-suppliers',
            },
            {
                title: 'Experts',
                href: '/experts',
            },
            {
                title: 'Administrators',
                href: '/administrators',
            },
            {
                title: 'Farmers',
                href: '/farmers',
            },
        ],
        href: '',
    },
    {
        title: 'StakeHolders',
        href: '',
        icon: Landmark,
        children: [
            {
                title: 'Financial Institutions',
                href: 'financial-institutions',
            },
        ],
    },
    {
        title: 'Interactions',
        href: '',
        icon: MessageSquare,
        children: [
            {
                icon: MessageCircleQuestionIcon,
                title: 'Expert Questions',
                href: 'expert-questions',
            },
        ],
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'HavenPlus Technologies',
        href: 'https://havenplustechnologies.co.mw',
        icon: PcCase,
    },
    {
        title: 'Support',
        href: 'mailto:support@havenplustechnologies.co.mw',
        icon: User,
    },
    {
        title: 'Privacy Policy',
        href: '/privacy',
        icon: ShieldCheck,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
