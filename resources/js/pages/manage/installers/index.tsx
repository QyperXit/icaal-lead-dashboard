import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import InstallerController from '@/actions/App/Http/Controllers/Manage/InstallerController';
import Heading from '@/components/heading';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { Paginated } from '@/types';

type InstallerRow = {
    id: number;
    business_name: string;
    contact_name: string;
    postcode: string;
    users_count: number;
    active_leads_count: number;
};

export default function InstallersIndex({
    installers,
}: {
    installers: Paginated<InstallerRow>;
}) {
    return (
        <>
            <Head title="Installers" />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Installers"
                        description="Businesses that can be allocated leads"
                    />
                    <Button asChild>
                        <Link href={InstallerController.create()}>
                            <Plus /> Add installer
                        </Link>
                    </Button>
                </div>

                {installers.data.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-8 text-center text-muted-foreground">
                        No installers yet. Add the first one to start allocating
                        leads.
                    </p>
                ) : (
                    <div className="rounded-xl border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Business</TableHead>
                                    <TableHead>Contact</TableHead>
                                    <TableHead>Postcode</TableHead>
                                    <TableHead className="text-right">
                                        Users
                                    </TableHead>
                                    <TableHead className="text-right">
                                        Active leads
                                    </TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {installers.data.map((installer) => (
                                    <TableRow key={installer.id}>
                                        <TableCell className="font-medium">
                                            <Link
                                                href={InstallerController.show(
                                                    installer.id,
                                                )}
                                                className="hover:underline"
                                            >
                                                {installer.business_name}
                                            </Link>
                                        </TableCell>
                                        <TableCell>
                                            {installer.contact_name}
                                        </TableCell>
                                        <TableCell>
                                            {installer.postcode}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {installer.users_count}
                                        </TableCell>
                                        <TableCell className="text-right">
                                            {installer.active_leads_count}
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <Pagination page={installers} />
            </div>
        </>
    );
}

InstallersIndex.layout = {
    breadcrumbs: [{ title: 'Installers', href: InstallerController.index() }],
};
