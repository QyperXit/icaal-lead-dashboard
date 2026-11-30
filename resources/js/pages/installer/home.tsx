import { usePage } from '@inertiajs/react';
import PortalHome from '@/components/portal-home';
import { home } from '@/routes/installer';

export default function InstallerHome() {
    const { auth } = usePage().props;

    return <PortalHome title={auth.businessName ?? 'Installer portal'} />;
}

InstallerHome.layout = {
    breadcrumbs: [{ title: 'Home', href: home() }],
};
