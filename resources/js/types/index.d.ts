import { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from 'lucide-vue-next';

export interface Auth {
    user: User;
    permissions: string[];
}

export interface BreadcrumbItem {
    title: string;
    href: string;
}

export interface NavItem {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    children?: NavItem[];
    permission?: string;
}

export type AppPageProps<
    T extends Record<string, unknown> = Record<string, unknown>,
> = T & {
    name: string;
    quote: { message: string; author: string };
    auth: Auth;
    sidebarOpen: boolean;
};

export interface User {
    id: number;
    name: string;
    email: string;
    role?: string | null;
    role_label?: string | null;
    role_description?: string | null;
    permissions?: PermissionSummary[];
    avatar?: string;
    email_verified_at: string | null;
    created_at: string;
    updated_at: string;
}

export interface RoleSummary {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    is_system: boolean;
    user_count: number;
    permission_ids: number[];
    permissions: PermissionSummary[];
}

export interface PermissionSummary {
    id: number;
    name: string;
    slug: string;
    description: string | null;
    group_name: string | null;
}

export type BreadcrumbItemType = BreadcrumbItem;

//Crops and related types
export interface Price extends Array<any> {
    id?: number;
    market?: string;
    price?: number;
    date?: string;
    region?: string;
    updated_at?: string;
    buyers_suppliers?: Array;
    buyers_suppliers_id?: number;
}

export interface Crop extends Array<any> {
    id: number;
    name: string;
    unit: string;
    category: string;
    categories: Category;
    description: string;
    season: string;
    prices: Price[];
}

export interface Produce extends Array<any> {
    id: number;
    category_id: number;
    name: string;
    unit: string;
    produces: Produce[];
    created_at: string;
    updated_at: string;
}

export interface Category extends Array<any> {
    id: number;
    name: string;
    description: string;
    created_at: string | null;
    updated_at: string | null;
    produces: Produce[];
}

export interface CategoryMetrics {
    totalProduces?: number;
    lastUpdated?: string;
}

export interface Subtopic {
    id: number;
    title: string;
    content?: string;
    order?: number;
    video_url?: string;
    topic_id: number;
    created_at: string;
    updated_at: string;
}

export interface Topic extends Array<any> {
    id?: number;
    title?: string;
    subtopics?: Subtopic[];
    metrics?: {
        views?: number;
        questions?: number;
        lastUpdated?: string;
    };
}
