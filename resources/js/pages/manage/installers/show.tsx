import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import InstallerController from '@/actions/App/Http/Controllers/Manage/InstallerController';
import LeadController from '@/actions/App/Http/Controllers/Manage/LeadController';
import Heading from '@/components/heading';
import { LeadStatusBadge } from '@/components/lead-status-badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
    DialogTrigger,
} from '@/components/ui/dialog';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { InstallerDetails, LeadStatus } from '@/types';

type InstallerUser = { id: number; name: string; email: string; role: string };

type InstallerLead = {
    id: number;
    customer: string;
    postcode: string;
    product: string;
    status: LeadStatus;
    received_at: string;
};

export default function InstallerShow({
    installer,
    users,
    leads,
}: {
    installer: InstallerDetails;
    users: InstallerUser[];
    leads: InstallerLead[];
}) {
    return (
        <>
            <Head title={installer.business_name} />
            <div className="flex flex-col gap-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <Heading
                        title={installer.business_name}
                        description={`Contact: ${installer.contact_name}`}
                    />
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={InstallerController.edit(installer.id)}>
                                <Pencil /> Edit
                            </Link>
                        </Button>
                        <DeleteInstallerButton installer={installer} />
                    </div>
                </div>

                <dl className="grid max-w-3xl gap-x-8 gap-y-3 sm:grid-cols-2">
                    <Detail label="Email" value={installer.email} />
                    <Detail label="Phone" value={installer.phone} />
                    <Detail label="Address" value={installer.address} />
                    <Detail label="Postcode" value={installer.postcode} />
                </dl>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">
                        Users ({users.length})
                    </h2>
                    {users.length === 0 ? (
                        <p className="text-muted-foreground">
                            This installer has no users yet.
                        </p>
                    ) : (
                        <div className="rounded-xl border">
                            <Table>
                                <TableHeader>
                                    <TableRow>
                                        <TableHead>Name</TableHead>
                                        <TableHead>Email</TableHead>
                                        <TableHead>Role</TableHead>
                                    </TableRow>
                                </TableHeader>
                                <TableBody>
                                    {users.map((user) => (
                                        <TableRow key={user.id}>
                                            <TableCell className="font-medium">
                                                {user.name}
                                            </TableCell>
                                            <TableCell>{user.email}</TableCell>
                                            <TableCell>{user.role}</TableCell>
                                        </TableRow>
                                    ))}
                                </TableBody>
                            </Table>
                        </div>
                    )}
                </section>

                <section className="flex flex-col gap-3">
                    <h2 className="text-lg font-semibold">
                        Allocated leads ({leads.length})
                    </h2>
                    {leads.length === 0 ? (
                        <p className="text-muted-foreground">
                            No leads are allocated to this installer.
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
                                    {leads.map((lead) => (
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
                                            <TableCell>
                                                {lead.postcode}
                                            </TableCell>
                                            <TableCell>
                                                {lead.product}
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
                </section>
            </div>
        </>
    );
}

function Detail({ label, value }: { label: string; value: string }) {
    return (
        <div>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-medium">{value}</dd>
        </div>
    );
}

function DeleteInstallerButton({ installer }: { installer: InstallerDetails }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive">
                    <Trash2 /> Delete
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Delete {installer.business_name}?</DialogTitle>
                <DialogDescription>
                    Its users will no longer be able to log in. Leads that are
                    still open go back to New and become unallocated. Won and
                    lost leads keep their history.
                </DialogDescription>
                <Form {...InstallerController.destroy.form(installer.id)}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                Delete installer
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

InstallerShow.layout = {
    breadcrumbs: [{ title: 'Installers', href: InstallerController.index() }],
};
