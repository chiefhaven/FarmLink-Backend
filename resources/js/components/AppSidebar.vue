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
import { type AppPageProps, type NavItem } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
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
import { computed } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<AppPageProps>();

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
        icon: LayoutGrid,
        permission: 'view-dashboard',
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
                permission: 'manage-content',
            },
            {
                title: 'SubTopics',
                href: '/subtopics/management',
                permission: 'manage-content',
            },
            {
                title: 'Crops',
                href: '/crops',
                permission: 'manage-crops',
            },
            {
                title: 'Market prices',
                href: '/market-prices',
                permission: 'manage-market-prices',
            },
            {
                title: 'Categories',
                href: '/categories',
                permission: 'manage-content',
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
                permission: 'manage-users',
            },
            {
                title: 'Roles',
                href: '/users/roles',
                permission: 'manage-roles',
            },
            {
                title: 'Buyers-Suppliers',
                href: '/buyers-suppliers',
                permission: 'manage-buyers-suppliers',
            },
            {
                title: 'Experts',
                href: '/experts',
                permission: 'manage-users',
            },
            {
                title: 'Administrators',
                href: '/administrators',
                permission: 'manage-users',
            },
            {
                title: 'Farmers',
                href: '/farmers',
                permission: 'manage-users',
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
                href: '/financial-institutions',
                permission: 'manage-financial-institutions',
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
                href: '/expert-questions',
                permission: 'manage-expert-questions',
            },
        ],
    },
];

const hasPermission = (item: NavItem) =>
    !item.permission ||
    page.props.auth.permissions.includes(item.permission);

const visibleMainNavItems = computed(() =>
    mainNavItems.flatMap((item) => {
        if (!item.children) {
            return hasPermission(item) ? [item] : [];
        }

        const children = item.children.filter(hasPermission);
        return children.length ? [{ ...item, children }] : [];
    }),
);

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
            <NavMain :items="visibleMainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
