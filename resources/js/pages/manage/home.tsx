import PortalHome from '@/components/portal-home';
import { home } from '@/routes/manage';

export default function ManageHome() {
    return <PortalHome title="Management portal" />;
}

ManageHome.layout = {
    breadcrumbs: [{ title: 'Home', href: home() }],
};
