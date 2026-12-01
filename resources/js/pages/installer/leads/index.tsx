import { Head, Link, router } from '@inertiajs/react';
import LeadController from '@/actions/App/Http/Controllers/Installer/LeadController';
import Heading from '@/components/heading';
import { LeadStatusBadge } from '@/components/lead-status-badge';
import { Pagination } from '@/components/pagination';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { LeadStatus, Paginated } from '@/types';

type LeadRow = {
    id: number;
    received_at: string;
    customer: string;
    postcode: string;
    product: string;
    status: LeadStatus;
};

export default function InstallerLeadsIndex({
    leads,
    filters,
    statuses,
}: {
    leads: Paginated<LeadRow>;
    filters: { status: string };
    statuses: LeadStatus[];
}) {
    return (
        <>
            <Head title="Leads" />
            <div className="flex flex-col gap-6 p-4">
                <Heading
                    title="Leads"
                    description="Enquiries allocated to your business"
                />

                <div className="grid w-44 gap-1.5">
                    <Label htmlFor="filter-status">Status</Label>
                    <NativeSelect
                        id="filter-status"
                        value={filters.status}
                        onChange={(event) =>
                            router.get(
                                LeadController.index.url({
                                    query: {
                                        status: event.target.value || undefined,
                                    },
                                }),
                                {},
                                { preserveState: true, preserveScroll: true },
                            )
                        }
                    >
                        <option value="">All statuses</option>
                        {statuses.map((status) => (
                            <option key={status.value} value={status.value}>
                                {status.label}
                            </option>
                        ))}
                    </NativeSelect>
                </div>

                {leads.data.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-8 text-center text-muted-foreground">
                        {filters.status
                            ? 'No leads with this status.'
                            : 'No leads have been allocated to your business yet.'}
                    </p>
                ) : (
                    <div className="rounded-xl border">
                        <Table>
                            <TableHeader>
                                <TableRow>
                                    <TableHead>Received</TableHead>
                                    <TableHead>Customer</TableHead>
                                    <TableHead>Postcode</TableHead>
                                    <TableHead>Product</TableHead>
                                    <TableHead>Status</TableHead>
                                </TableRow>
                            </TableHeader>
                            <TableBody>
                                {leads.data.map((lead) => (
                                    <TableRow key={lead.id}>
                                        <TableCell>
                                            {lead.received_at}
                                        </TableCell>
                                        <TableCell className="font-medium">
                                            <Link
                                                href={LeadController.show(
                                                    lead.id,
                                                )}
                                                className="hover:underline"
                                            >
                                                {lead.customer}
                                            </Link>
                                        </TableCell>
                                        <TableCell>{lead.postcode}</TableCell>
                                        <TableCell>{lead.product}</TableCell>
                                        <TableCell>
                                            <LeadStatusBadge
                                                status={lead.status}
                                            />
                                        </TableCell>
                                    </TableRow>
                                ))}
                            </TableBody>
                        </Table>
                    </div>
                )}

                <Pagination page={leads} />
            </div>
        </>
    );
}

InstallerLeadsIndex.layout = {
    breadcrumbs: [{ title: 'Leads', href: LeadController.index() }],
};
