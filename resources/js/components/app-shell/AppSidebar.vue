<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    CalendarDays,
    CircleQuestionMark,
    ClipboardList,
    FolderGit2,
    History,
    LayoutGrid,
    ListPlus,
    Theater,
    UserCog,
    Users,
} from '@lucide/vue';
import { computed } from 'vue';
import AppLogo from '@/components/app-shell/AppLogo.vue';
import NavCollapse from '@/components/app-shell/nav/NavCollapse.vue';
import NavFooter from '@/components/app-shell/nav/NavFooter.vue';
import NavMain from '@/components/app-shell/nav/NavMain.vue';
import NavUser from '@/components/app-shell/nav/NavUser.vue';
import TeamSwitcher from '@/components/app-shell/nav/TeamSwitcher.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { t } from '@/lib/i18n';
import { dashboard, manual } from '@/routes';
import { index as adminAuditLog } from '@/routes/admin/audit-log';
import { index as adminPerformances } from '@/routes/admin/performances';
import { index as adminTeams } from '@/routes/admin/teams';
import { index as adminUsers } from '@/routes/admin/users';
import { index as formats } from '@/routes/formats';
import { index as technicalPlan } from '@/routes/technical-plan';
import { index as technicalPlans } from '@/routes/technical-plans';
import type { NavItem } from '@/types';

const page = usePage();

const dashboardUrl = computed(() => dashboard().url);

const mainNavItems = computed<NavItem[]>(() => [
    {
        title: t('nav.dashboard'),
        href: dashboardUrl.value,
        icon: LayoutGrid,
    },
    {
        title: t('nav.newPlan'),
        href: technicalPlan().url,
        icon: ListPlus,
    },
    // Everyone manages their own groups' formats; the list is empty rather than
    // shut for a user whose groups have staged nothing yet.
    {
        title: t('nav.formats'),
        href: formats().url,
        icon: Theater,
    },
    // The plan overview is everybody's door: the technical crew find the whole
    // house behind it, everyone else their own plans and their groups'. Nobody
    // is shut out, so nothing is hidden here.
    {
        title: t('nav.submittedPlans'),
        href: technicalPlans().url,
        icon: ClipboardList,
    },
    // The house-wide performance overview, next to the plans it feeds. Reading
    // the bill is its own right, held by the crew and the house's own people;
    // correcting a night is not, and stays on the format. A user without the
    // permission reaches their own groups' dates through Formaadid and is not
    // shown a door the server would shut.
    ...(page.props.auth?.can?.viewAllPerformances
        ? [
              {
                  title: t('nav.performances'),
                  href: adminPerformances().url,
                  icon: CalendarDays,
              },
          ]
        : []),
    // Likewise the group overview: everybody keeps their own teams straight
    // under Seaded, the crew keeps the whole house's.
    ...(page.props.auth?.can?.manageAllTeams
        ? [
              {
                  title: t('nav.teams'),
                  href: adminTeams().url,
                  icon: Users,
              },
          ]
        : []),
    // The accounts themselves, and the roles they hold. Only the technicians
    // hand out rights.
    ...(page.props.auth?.can?.manageUsers
        ? [
              {
                  title: t('nav.users'),
                  href: adminUsers().url,
                  icon: UserCog,
              },
          ]
        : []),
    // The audit trail: every creation and state change the house keeps a
    // record of. The narrowest door of all, and the last.
    ...(page.props.auth?.can?.viewAuditLog
        ? [
              {
                  title: t('nav.auditLog'),
                  href: adminAuditLog().url,
                  icon: History,
              },
          ]
        : []),
]);

// Reference links, opened in a tab of their own by NavFooter — the manual is
// read alongside the screen it explains, not instead of it.
const footerNavItems: NavItem[] = [
    {
        title: t('nav.help'),
        href: manual().url,
        icon: CircleQuestionMark,
    },
    {
        title: 'GitHub',
        href: 'https://github.com/ruutu10/plaan',
        icon: FolderGit2,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <SidebarMenu>
                <SidebarMenuItem>
                    <TeamSwitcher />
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavCollapse />
            <NavFooter :items="footerNavItems" />
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
