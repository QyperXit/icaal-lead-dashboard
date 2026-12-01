import { usePage } from '@inertiajs/react';
import { Building2, House, Inbox, Users } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { NavItem, PortalNavIcon } from '@/types';

const icons: Record<PortalNavIcon, LucideIcon> = {
    home: House,
    installers: Building2,
    leads: Inbox,
    users: Users,
};

export function usePortalNavigation(): { label: string; items: NavItem[] } {
    const { auth, navigation } = usePage().props;

    const label =
        auth.user.portal === 'management'
            ? 'Management portal'
            : (auth.businessName ?? 'Installer portal');

    return {
        label,
        items: navigation.map((item) => ({
            title: item.title,
            href: item.href,
            icon: icons[item.icon],
        })),
    };
}
