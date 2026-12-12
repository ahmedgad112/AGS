<script setup lang="ts">
import { Head, usePage } from '@inertiajs/vue3';
import { Contact, ShieldCheck, UserCheck, Users } from '@lucide/vue';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { useFormat } from '@/composables/useFormat';
import { dashboard } from '@/routes/admin';

const props = defineProps<{
    stats: { users: number; activeUsers: number; roles: number };
    clients: { total: number; active: number } | null;
}>();

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'nav.dashboard', href: dashboard() }],
    },
});

const page = usePage();
const { number } = useFormat();

const cards = [
    ...(props.clients
        ? [
              {
                  key: 'clients',
                  icon: Contact,
                  value: () => props.clients!.total,
              },
              {
                  key: 'active_clients',
                  icon: Contact,
                  value: () => props.clients!.active,
              },
          ]
        : []),
    { key: 'users', icon: Users, value: () => props.stats.users },
    {
        key: 'active_users',
        icon: UserCheck,
        value: () => props.stats.activeUsers,
    },
    { key: 'roles', icon: ShieldCheck, value: () => props.stats.roles },
];
</script>

<template>
    <Head :title="$t('dashboard.title')" />

    <div class="flex flex-col gap-6 p-4 md:p-6">
        <h1 class="text-2xl font-semibold tracking-tight">
            {{ $t('dashboard.welcome', { name: page.props.auth.user.name }) }}
        </h1>
        <div class="grid gap-4 sm:grid-cols-3 lg:grid-cols-5">
            <Card v-for="card in cards" :key="card.key">
                <CardHeader class="flex flex-row items-center justify-between">
                    <CardTitle
                        class="text-sm font-medium text-muted-foreground"
                    >
                        {{ $t(`dashboard.${card.key}`) }}
                    </CardTitle>
                    <component
                        :is="card.icon"
                        class="size-4 text-muted-foreground"
                    />
                </CardHeader>
                <CardContent class="text-3xl font-semibold tabular-nums">
                    {{ number(card.value()) }}
                </CardContent>
            </Card>
        </div>
    </div>
</template>
