import { Head, Link, usePage } from '@inertiajs/react';
import Heading from '@/components/heading';
import { usePortalNavigation } from '@/hooks/use-portal-navigation';

export default function PortalHome({ title }: { title: string }) {
    const { auth } = usePage().props;
    const { items } = usePortalNavigation();
    const sections = items.filter((item) => item.title !== 'Home');
    const role = auth.user.role === 'admin' ? 'Admin' : 'Staff';

    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title={title}
                    description={`Signed in as ${auth.user.name} (${role})`}
                />

                {sections.length > 0 && (
                    <nav
                        aria-label="Sections"
                        className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3"
                    >
                        {sections.map((section) => (
                            <Link
                                key={section.title}
                                href={section.href}
                                className="flex items-center gap-3 rounded-xl border border-sidebar-border/70 p-4 font-medium hover:bg-accent dark:border-sidebar-border"
                            >
                                {section.icon && (
                                    <section.icon className="size-5" />
                                )}
                                {section.title}
                            </Link>
                        ))}
                    </nav>
                )}
            </div>
        </>
    );
}
