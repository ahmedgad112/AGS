<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ChevronDown } from '@lucide/vue';
import { useStorage } from '@vueuse/core';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import {
    SidebarGroup,
    SidebarGroupLabel,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
    useSidebar,
} from '@/components/ui/sidebar';
import { useCurrentUrl } from '@/composables/useCurrentUrl';
import { toUrl } from '@/lib/utils';
import type { NavGroup, NavItem } from '@/types';

defineProps<{
    groups: NavGroup[];
}>();

const { isCurrentUrl, currentUrl } = useCurrentUrl();
const { state, isMobile, setOpenMobile } = useSidebar();

// Only the closed groups are remembered, so a new group starts open.
const closed = useStorage<string[]>('sidebar-closed-groups', []);

/** A page below a section, such as one project, keeps that section lit. */
const isActive = (item: NavItem): boolean => {
    if (!item.section) {
        return isCurrentUrl(item.href);
    }

    return (
        currentUrl.value === item.section ||
        currentUrl.value.startsWith(`${item.section}/`)
    );
};

const holdsCurrentPage = (group: NavGroup) => group.items.some(isActive);

// The icon rail has no headings to click, so it always shows everything.
const isOpen = (group: NavGroup) =>
    (state.value === 'collapsed' && !isMobile.value) ||
    !closed.value.includes(group.key);

const toggle = (key: string, open: boolean) => {
    closed.value = open
        ? closed.value.filter((item) => item !== key)
        : [...closed.value, key];
};

const closeDrawer = () => setOpenMobile(false);
</script>

<template>
    <SidebarGroup
        v-for="group in groups"
        :key="group.key"
        class="px-2 py-0 group-data-[collapsible=icon]:border-b group-data-[collapsible=icon]:py-1 group-data-[collapsible=icon]:last:border-b-0"
    >
        <Collapsible
            :open="!group.label || isOpen(group)"
            @update:open="(open) => toggle(group.key, open)"
        >
            <SidebarGroupLabel v-if="group.label" as-child>
                <CollapsibleTrigger
                    class="flex w-full items-center justify-between group-data-[collapsible=icon]:hidden hover:text-sidebar-foreground"
                >
                    <span class="flex items-center gap-2">
                        {{ $t(group.label) }}
                        <!-- Shows where you are while the group is closed. -->
                        <span
                            v-if="!isOpen(group) && holdsCurrentPage(group)"
                            class="size-1.5 rounded-full bg-sidebar-foreground"
                        />
                    </span>
                    <ChevronDown
                        class="size-4 transition-transform duration-200"
                        :class="isOpen(group) ? '' : '-rotate-90 rtl:rotate-90'"
                    />
                </CollapsibleTrigger>
            </SidebarGroupLabel>
            <CollapsibleContent>
                <SidebarMenu>
                    <SidebarMenuItem
                        v-for="item in group.items"
                        :key="toUrl(item.href)"
                    >
                        <SidebarMenuButton
                            as-child
                            :is-active="isActive(item)"
                            :tooltip="$t(item.title)"
                        >
                            <Link
                                :href="item.href"
                                prefetch
                                @click="closeDrawer"
                            >
                                <component :is="item.icon" />
                                <span>{{ $t(item.title) }}</span>
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </CollapsibleContent>
        </Collapsible>
    </SidebarGroup>
</template>
