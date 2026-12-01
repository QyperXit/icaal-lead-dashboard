import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import LeadController from '@/actions/App/Http/Controllers/Manage/LeadController';
import Heading from '@/components/heading';
import { LeadStatusBadge } from '@/components/lead-status-badge';
import { Pagination } from '@/components/pagination';
import { Button } from '@/components/ui/button';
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
    source: string;
    status: LeadStatus;
    installer: string | null;
};

type Filters = { status: string; installer: string };

export default function LeadsIndex({
    leads,
    filters,
    statuses,
    installers,
}: {
    leads: Paginated<LeadRow>;
    filters: Filters;
    statuses: LeadStatus[];
    installers: { id: number; name: string }[];
}) {
    const applyFilter = (changes: Partial<Filters>) => {
        const next = { ...filters, ...changes };
        router.get(
            LeadController.index.url({
                query: {
                    status: next.status || undefined,
                    installer: next.installer || undefined,
                },
            }),
            {},
            { preserveState: true, preserveScroll: true },
        );
    };

    const filtered = filters.status !== '' || filters.installer !== '';

    return (
        <>
            <Head title="Leads" />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Leads"
                        description="Every enquiry, allocated or not"
                    />
                    <Button asChild>
                        <Link href={LeadController.create()}>
                            <Plus /> Add lead
                        </Link>
                    </Button>
                </div>

                <div className="flex flex-wrap items-end gap-4">
                    <div className="grid gap-1.5">
                        <Label htmlFor="filter-status">Status</Label>
                        <NativeSelect
                            id="filter-status"
                            className="w-44"
                            value={filters.status}
                            onChange={(event) =>
                                applyFilter({ status: event.target.value })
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
                    <div className="grid gap-1.5">
                        <Label htmlFor="filter-installer">Installer</Label>
                        <NativeSelect
                            id="filter-installer"
                            className="w-56"
                            value={filters.installer}
                            onChange={(event) =>
                                applyFilter({ installer: event.target.value })
                            }
                        >
                            <option value="">All installers</option>
                            <option value="unallocated">Unallocated</option>
                            {installers.map((installer) => (
                                <option key={installer.id} value={installer.id}>
                                    {installer.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </div>
                    {filtered && (
                        <Button
                            variant="ghost"
                            onClick={() =>
                                applyFilter({ status: '', installer: '' })
                            }
                        >
                            Clear filters
                        </Button>
                    )}
                </div>

                {leads.data.length === 0 ? (
                    <p className="rounded-xl border border-dashed p-8 text-center text-muted-foreground">
                        {filtered
                            ? 'No leads match these filters.'
                            : 'No leads yet.'}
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
                                    <TableHead>Source</TableHead>
                                    <TableHead>Installer</TableHead>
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
                                        <TableCell>{lead.source}</TableCell>
                                        <TableCell
                                            className={
                                                lead.installer
                                                    ? ''
                                                    : 'text-muted-foreground'
                                            }
                                        >
                                            {lead.installer ?? 'Unallocated'}
                                        </TableCell>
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

LeadsIndex.layout = {
    breadcrumbs: [{ title: 'Leads', href: LeadController.index() }],
};
