<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    Briefcase,
    Contact,
    FileSignature,
    FileText,
    FolderKanban,
    Globe,
    Handshake,
    Inbox,
    MailOpen,
    LayoutGrid,
    ListTodo,
    Mail,
    Send,
    PanelsTopLeft,
    Receipt,
    Wallet,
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
import { index as content } from '@/routes/admin/content';
import { index as contracts } from '@/routes/admin/contracts';
import { index as emails } from '@/routes/admin/emails';
import { index as employees } from '@/routes/admin/employees';
import { index as expenses } from '@/routes/admin/expenses';
import { index as inbox } from '@/routes/admin/inbox';
import { index as invoices } from '@/routes/admin/invoices';
import { index as leads } from '@/routes/admin/leads';
import { index as messages } from '@/routes/admin/messages';
import { index as partners } from '@/routes/admin/partners';
import { index as projects } from '@/routes/admin/projects';
import { index as quotations } from '@/routes/admin/quotations';
import { index as roles } from '@/routes/admin/roles';
import { edit as companySettings } from '@/routes/admin/settings';
import { index as tasks } from '@/routes/admin/tasks';
import { index as users } from '@/routes/admin/users';
import type { NavGroup, NavItem } from '@/types';

const { locale } = useI18n();
const can = useCan();
const page = usePage();

type Entry = NavItem & { permission?: string };

const groups = computed<NavGroup[]>(() => {
    const isStaff = page.props.auth.permissions.includes('admin.access');

    const all: { key: string; label?: string; items: Entry[] }[] = [
        {
            key: 'home',
            items: [
                {
                    title: 'nav.dashboard',
                    href: isStaff ? adminDashboard() : dashboard(),
                    icon: LayoutGrid,
                },
            ],
        },
        {
            key: 'work',
            label: 'nav.groups.work',
            items: [
                {
                    title: 'nav.projects',
                    href: projects(),
                    section: '/admin/projects',
                    icon: FolderKanban,
                    permission: 'projects.view',
                },
                {
                    title: 'nav.partners',
                    href: partners(),
                    section: '/admin/partners',
                    icon: Handshake,
                    permission: 'projects.financials',
                },
                {
                    title: 'nav.tasks',
                    href: tasks(),
                    section: '/admin/tasks',
                    icon: ListTodo,
                    permission: 'projects.view',
                },
            ],
        },
        {
            key: 'money',
            label: 'nav.groups.money',
            items: [
                {
                    title: 'nav.quotations',
                    href: quotations(),
                    section: '/admin/quotations',
                    icon: FileText,
                    permission: 'quotations.view',
                },
                {
                    title: 'nav.contracts',
                    href: contracts(),
                    section: '/admin/contracts',
                    icon: FileSignature,
                    permission: 'contracts.view',
                },
                {
                    title: 'nav.invoices',
                    href: invoices(),
                    section: '/admin/invoices',
                    icon: Receipt,
                    permission: 'invoices.view',
                },
                {
                    title: 'nav.expenses',
                    href: expenses(),
                    section: '/admin/expenses',
                    icon: Wallet,
                    permission: 'expenses.view',
                },
            ],
        },
        {
            key: 'customers',
            label: 'nav.groups.customers',
            items: [
                {
                    title: 'nav.clients',
                    href: clients(),
                    section: '/admin/clients',
                    icon: Contact,
                    permission: 'clients.view',
                },
                {
                    title: 'nav.leads',
                    href: leads(),
                    section: '/admin/leads',
                    icon: Inbox,
                    permission: 'leads.view',
                },
                {
                    title: 'nav.inbox',
                    href: inbox(),
                    section: '/admin/inbox',
                    icon: MailOpen,
                    permission: 'users.update',
                },
                {
                    title: 'nav.emails',
                    href: emails(),
                    section: '/admin/emails',
                    icon: Send,
                    permission: 'users.update',
                },
                {
                    title: 'nav.messages',
                    href: messages(),
                    section: '/admin/messages',
                    icon: Mail,
                    permission: 'leads.view',
                },
            ],
        },
        {
            key: 'team',
            label: 'nav.groups.team',
            items: [
                {
                    title: 'nav.employees',
                    href: employees(),
                    section: '/admin/employees',
                    icon: Briefcase,
                    permission: 'employees.view',
                },
                {
                    title: 'nav.users',
                    href: users(),
                    section: '/admin/users',
                    icon: Users,
                    permission: 'users.view',
                },
                {
                    title: 'nav.roles',
                    href: roles(),
                    section: '/admin/roles',
                    icon: ShieldCheck,
                    permission: 'roles.view',
                },
            ],
        },
        {
            key: 'website',
            label: 'nav.groups.website',
            items: [
                {
                    title: 'nav.content',
                    href: content('services'),
                    section: '/admin/content',
                    icon: PanelsTopLeft,
                    permission: 'content.view',
                },
                { title: 'nav.view_site', href: home(), icon: Globe },
            ],
        },
        {
            key: 'system',
            label: 'nav.groups.system',
            items: [
                {
                    title: 'nav.company_settings',
                    href: companySettings(),
                    section: '/admin/settings',
                    icon: Settings2,
                    permission: 'settings.view',
                },
                {
                    title: 'nav.audit_log',
                    href: auditLogs(),
                    section: '/admin/audit-logs',
                    icon: ScrollText,
                    permission: 'audit.view',
                },
            ],
        },
    ];

    return all
        .map((group) => ({
            ...group,
            items: group.items.filter(
                (item) => !item.permission || (isStaff && can(item.permission)),
            ),
        }))
        .filter((group) => group.items.length > 0);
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

        <!-- The icon rail scrolls too, so nothing is cut off on short screens. -->
        <SidebarContent
            class="[scrollbar-width:thin] gap-3 group-data-[collapsible=icon]:gap-0 group-data-[collapsible=icon]:overflow-y-auto"
        >
            <NavMain :groups="groups" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
