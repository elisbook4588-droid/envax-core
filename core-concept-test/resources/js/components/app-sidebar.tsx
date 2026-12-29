import { Link, usePage } from '@inertiajs/react';
import AppLogo from '@/components/app-logo';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { TeamSwitcher } from '@/components/team-switcher';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { visibleModulesFor } from '@/lib/envax-modules';

export function AppSidebar() {
    const { currentTeam, envaxPermissions = [] } = usePage().props;
    const base = currentTeam ? `/${currentTeam.slug}` : '';
    const visibleModules = visibleModulesFor(envaxPermissions, currentTeam?.role);
    const items = visibleModules.map((item) => ({ title: item.title, href: item.key === 'dashboard' ? `${base}/dashboard` : `${base}/${item.href}`, icon: item.icon, group: item.group }));

    return <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu><SidebarMenuItem><SidebarMenuButton size="lg" asChild><Link href={`${base}/dashboard`} prefetch><AppLogo /></Link></SidebarMenuButton></SidebarMenuItem></SidebarMenu>
            <SidebarMenu><SidebarMenuItem><TeamSwitcher /></SidebarMenuItem></SidebarMenu>
        </SidebarHeader>
        <SidebarContent><NavMain items={items} /></SidebarContent>
        <SidebarFooter><NavUser /></SidebarFooter>
    </Sidebar>;
}
