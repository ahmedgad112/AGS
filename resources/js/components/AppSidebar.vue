<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Globe,
    Briefcase,
    FolderKanban,
    ListTodo,
    Contact,
    Inbox,
    LayoutGrid,
    Mail,
    PanelsTopLeft,
    ScrollText,
    Settings2,
    ShieldCheck,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import AppLogo from '@/components/AppLogo.vue';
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
import { useCan } from '@/composables/useCan';
import { dashboard, home } from '@/routes';
import { dashboard as adminDashboard } from '@/routes/admin';
import { index as auditLogs } from '@/routes/admin/audit-logs';
import { index as clients } from '@/routes/admin/clients';
import { index as employees } from '@/routes/admin/employees';
import { index as content } from '@/routes/admin/content';
import { index as leads } from '@/routes/admin/leads';
import { index as messages } from '@/routes/admin/messages';
import { index as projects } from '@/routes/admin/projects';
import { index as tasks } from '@/routes/admin/tasks';
import { index as roles } from '@/routes/admin/roles';
import { edit as companySettings } from '@/routes/admin/settings';
import { index as users } from '@/routes/admin/users';
import type { NavItem } from '@/types';

const { t, locale } = useI18n();
const can = useCan();
const page = usePage();

const items = computed<NavItem[]>(() => {
    const isStaff = page.props.auth.permissions.includes('admin.access');

    return [
        {
            title: t('nav.dashboard'),
            href: isStaff ? adminDashboard() : dashboard(),
            icon: LayoutGrid,
            permission: null,
        },
        {
            title: t('nav.projects'),
            href: projects(),
            icon: FolderKanban,
            permission: 'projects.view',
        },
        {
            title: t('nav.tasks'),
            href: tasks(),
            icon: ListTodo,
            permission: 'projects.view',
        },
        {
            title: t('nav.clients'),
            href: clients(),
            icon: Contact,
            permission: 'clients.view',
        },
        {
            title: t('nav.employees'),
            href: employees(),
            icon: Briefcase,
            permission: 'employees.view',
        },
        {
            title: t('nav.content'),
            href: content('services'),
            icon: PanelsTopLeft,
            permission: 'content.view',
        },
        {
            title: t('nav.leads'),
            href: leads(),
            icon: Inbox,
            permission: 'leads.view',
        },
        {
            title: t('nav.messages'),
            href: messages(),
            icon: Mail,
            permission: 'leads.view',
        },
        {
            title: t('nav.users'),
            href: users(),
            icon: Users,
            permission: 'users.view',
        },
        {
            title: t('nav.roles'),
            href: roles(),
            icon: ShieldCheck,
            permission: 'roles.view',
        },
        {
            title: t('nav.company_settings'),
            href: companySettings(),
            icon: Settings2,
            permission: 'settings.view',
        },
        {
            title: t('nav.audit_log'),
            href: auditLogs(),
            icon: ScrollText,
            permission: 'audit.view',
        },
        {
            title: t('nav.view_site'),
            href: home(),
            icon: Globe,
            permission: null,
        },
    ].filter(
        (item) => item.permission === null || (isStaff && can(item.permission)),
    );
});
</script>

<template>
    <Sidebar
        collapsible="icon"
        variant="inset"
        :side="locale === 'ar' ? 'right' : 'left'"
    >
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
            <NavMain :items="items" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
