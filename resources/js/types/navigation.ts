import type { InertiaLinkProps } from '@inertiajs/vue3';
import type { LucideIcon } from '@lucide/vue';

export type BreadcrumbItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
};

export type NavItem = {
    title: string;
    href: NonNullable<InertiaLinkProps['href']>;
    icon?: LucideIcon;
    isActive?: boolean;
    /** Path prefix: any page under it marks the item as current. */
    section?: string;
};

export type NavGroup = {
    key: string;
    /** Translation key of the heading; a group without one is always open. */
    label?: string;
    items: NavItem[];
};
