import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Trash2 } from 'lucide-react';
import InstallerController from '@/actions/App/Http/Controllers/Manage/InstallerController';
import LeadAllocationController from '@/actions/App/Http/Controllers/Manage/LeadAllocationController';
import LeadController from '@/actions/App/Http/Controllers/Manage/LeadController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { LeadDetails, LeadStatus } from '@/types';

type ShownLead = LeadDetails & {
    installer: { id: number; name: string; deleted: boolean } | null;
    closed: boolean;
};

type OtherLead = {
    id: number;
    product: string;
    status: LeadStatus;
    received_at: string;
};

export default function LeadShow({
    lead,
    otherLeads,
    installers,
}: {
    lead: ShownLead;
    otherLeads: OtherLead[];
    installers: { id: number; name: string }[];
}) {
    return (
        <>
            <Head title={`Lead #${lead.id}`} />
            <div className="flex max-w-4xl flex-col gap-8 p-4">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div className="flex items-start gap-3">
                        <Heading
                            title={`Lead #${lead.id}: ${lead.product}`}
                            description={`Received ${lead.received_at.replace('T', ' at ')} from ${lead.source}`}
                        />
                        <LeadStatusBadge status={lead.status} />
                    </div>
                    <div className="flex gap-2">
                        <Button variant="outline" asChild>
                            <Link href={LeadController.edit(lead.id)}>
                                <Pencil /> Edit
                            </Link>
                        </Button>
                        <DeleteLeadButton leadId={lead.id} />
                    </div>
                </div>

                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 text-lg font-semibold">Allocation</h2>
                    <AllocationPanel lead={lead} installers={installers} />
                </section>

                <div className="grid gap-8 md:grid-cols-2">
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">Customer</h2>
                        <dl className="grid gap-3">
                            <Detail label="Name" value={lead.customer.name} />
                            <Detail label="Email" value={lead.customer.email} />
                            <Detail label="Phone" value={lead.customer.phone} />
                            <Detail
                                label="Address"
                                value={`${lead.customer.address}, ${lead.customer.postcode}`}
                            />
                        </dl>
                    </section>
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">Notes</h2>
                        <p className="text-sm whitespace-pre-line">
                            {lead.notes ?? 'No notes.'}
                        </p>
                    </section>
                </div>

                {otherLeads.length > 0 && (
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">
                            Other leads from {lead.customer.name}
                        </h2>
                        <ul className="divide-y rounded-xl border">
                            {otherLeads.map((other) => (
                                <li
                                    key={other.id}
                                    className="flex items-center justify-between gap-4 px-4 py-2.5"
                                >
                                    <Link
                                        href={LeadController.show(other.id)}
                                        className="font-medium hover:underline"
                                    >
                                        #{other.id}: {other.product}
                                    </Link>
                                    <span className="flex items-center gap-3 text-sm text-muted-foreground">
                                        {other.received_at}
                                        <LeadStatusBadge
                                            status={other.status}
                                        />
                                    </span>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}
            </div>
        </>
    );
}

function AllocationPanel({
    lead,
    installers,
}: {
    lead: ShownLead;
    installers: { id: number; name: string }[];
}) {
    const current = lead.installer;

    return (
        <div className="flex flex-col gap-4">
            <p>
                {current === null ? (
                    <span className="text-muted-foreground">
                        Not allocated to an installer.
                    </span>
                ) : (
                    <>
                        Allocated to{' '}
                        {current.deleted ? (
                            <span className="font-medium">{current.name}</span>
                        ) : (
                            <Link
                                href={InstallerController.show(current.id)}
                                className="font-medium hover:underline"
                            >
                                {current.name}
                            </Link>
                        )}
                        .
                    </>
                )}
            </p>

            {lead.closed ? (
                <p className="text-sm text-muted-foreground">
                    This lead is {lead.status.label}, so it can't be moved to
                    another installer.
                </p>
            ) : (
                <div className="flex flex-wrap items-end gap-3">
                    <Form
                        key={current?.id ?? 'unallocated'}
                        {...LeadAllocationController.update.form(lead.id)}
                        options={{ preserveScroll: true }}
                        className="flex flex-wrap items-end gap-3"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="installer_id">
                                        {current
                                            ? 'Reallocate to'
                                            : 'Allocate to'}
                                    </Label>
                                    <NativeSelect
                                        id="installer_id"
                                        name="installer_id"
                                        className="w-64"
                                        defaultValue=""
                                    >
                                        <option value="" disabled>
                                            Choose an installer
                                        </option>
                                        {installers
                                            .filter(
                                                (installer) =>
                                                    installer.id !==
                                                    current?.id,
                                            )
                                            .map((installer) => (
                                                <option
                                                    key={installer.id}
                                                    value={installer.id}
                                                >
                                                    {installer.name}
                                                </option>
                                            ))}
                                    </NativeSelect>
                                    <InputError message={errors.installer_id} />
                                </div>
                                <Button disabled={processing}>
                                    {current ? 'Reallocate' : 'Allocate'}
                                </Button>
                            </>
                        )}
                    </Form>
                    {current && (
                        <Form
                            {...LeadAllocationController.destroy.form(lead.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <Button variant="outline" disabled={processing}>
                                    Unallocate
                                </Button>
                            )}
                        </Form>
                    )}
                </div>
            )}
        </div>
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

function DeleteLeadButton({ leadId }: { leadId: number }) {
    return (
        <Dialog>
            <DialogTrigger asChild>
                <Button variant="destructive">
                    <Trash2 /> Delete
                </Button>
            </DialogTrigger>
            <DialogContent>
                <DialogTitle>Delete lead #{leadId}?</DialogTitle>
                <DialogDescription>
                    The lead is removed for good. The customer record is kept,
                    because it may have other leads.
                </DialogDescription>
                <Form {...LeadController.destroy.form(leadId)}>
                    {({ processing }) => (
                        <DialogFooter className="gap-2">
                            <DialogClose asChild>
                                <Button variant="secondary" type="button">
                                    Cancel
                                </Button>
                            </DialogClose>
                            <Button variant="destructive" disabled={processing}>
                                Delete lead
                            </Button>
                        </DialogFooter>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

LeadShow.layout = {
    breadcrumbs: [{ title: 'Leads', href: LeadController.index() }],
};
