import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { BookOpenText, CircleHelp, LayoutGrid, ListChecks, MessageSquareText, UserPen } from 'lucide-react';
import AppLogo from './app-logo';

const adminNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        url: '/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Courses',
        url: '/courses',
        icon: BookOpenText,
    },
    {
        title: 'Users',
        url: '/users',
        icon: UserPen,
    },
    {
        title: 'Enrollment',
        url: '/enrollments',
        icon: ListChecks,
    },
    {
        title: 'Feedback',
        url: '/feedback',
        icon: MessageSquareText,
    },
];

const studentNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        url: '/student/dashboard',
        icon: LayoutGrid,
    },
    {
        title: 'Available Courses',
        url: '/student/courses',
        icon: BookOpenText,
    },
    {
        title: 'My Enrollments',
        url: '/student/enrollments',
        icon: ListChecks,
    },
    {
        title: 'Feedback',
        url: '/student/feedback',
        icon: MessageSquareText,
    },
    {
        title: 'About',
        url: '/student/about',
        icon: CircleHelp,
    },
];

const footerNavItems: NavItem[] = [];

export function AppSidebar() {
    const { auth } = usePage<SharedData>().props;
    const mainNavItems: NavItem[] = auth.user.role === 'admin' ? adminNavItems : studentNavItems;

    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg">
                            <Link href="/dashboard" prefetch className="flex w-full items-center">
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
