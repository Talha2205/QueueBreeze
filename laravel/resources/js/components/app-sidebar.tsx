import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { useLocale } from '@/lib/locale';
import { tr } from '@/lib/tr';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BarChart3, BellRing, LayoutGrid, MessageSquareText, QrCode, Settings2, Stethoscope, Users } from 'lucide-react';
import AppLogo from './app-logo';

const mainNavItems: NavItem[] = [
    { title: 'Dashboard', url: '/dashboard', icon: LayoutGrid },
    { title: 'Notifications', url: '/notifications', icon: BellRing },
    { title: 'Check-in', url: '/check-in', icon: QrCode },
];

const adminNavItems: NavItem[] = [
    { title: 'Doctors', url: '/admin/doctors', icon: Stethoscope },
    { title: 'Staff', url: '/admin/staff', icon: Users },
    { title: 'Reports', url: '/admin/reports', icon: BarChart3 },
    { title: 'Patient messages', url: '/admin/notifications', icon: MessageSquareText },
    { title: 'Clinic settings', url: '/admin/settings', icon: Settings2 },
];

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;
    const { dir } = useLocale();

    return (
        <Sidebar side={dir === 'rtl' ? 'right' : 'left'} collapsible="icon" variant="sidebar">
            <SidebarHeader className="border-sidebar-border border-b py-3">
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href="/dashboard" prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
                {auth.user.role === 'admin' && <NavMain label={tr('Administration')} items={adminNavItems} />}
            </SidebarContent>

            <SidebarFooter>
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
