import { Form, Head } from '@inertiajs/react';
import LeadController from '@/actions/App/Http/Controllers/Installer/LeadController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { LeadStatusBadge } from '@/components/lead-status-badge';
import { Button } from '@/components/ui/button';
import type { LeadStatus } from '@/types';

type InstallerLead = {
    id: number;
    product: string;
    notes: string | null;
    source: string;
    received_at: string;
    status: LeadStatus;
    customer: {
        name: string;
        email: string;
        phone: string;
        address: string;
        postcode: string;
    };
};

const actionLabels: Record<string, string> = {
    contacted: 'Mark as contacted',
    quoted: 'Mark as quoted',
    won: 'Mark as won',
    lost: 'Mark as lost',
    rejected: 'Reject lead',
};

export default function InstallerLeadShow({
    lead,
    nextStatuses,
}: {
    lead: InstallerLead;
    nextStatuses: LeadStatus[];
}) {
    return (
        <>
            <Head title={`Lead #${lead.id}`} />
            <div className="flex max-w-4xl flex-col gap-8 p-4">
                <div className="flex items-start gap-3">
                    <Heading
                        title={`Lead #${lead.id}: ${lead.product}`}
                        description={`Received ${lead.received_at}`}
                    />
                    <LeadStatusBadge status={lead.status} />
                </div>

                <section className="rounded-xl border p-4">
                    <h2 className="mb-3 text-lg font-semibold">Progress</h2>
                    {nextStatuses.length === 0 ? (
                        <p className="text-muted-foreground">
                            This lead is {lead.status.label}. There is nothing
                            more to update.
                        </p>
                    ) : (
                        <Form
                            {...LeadController.updateStatus.form(lead.id)}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing, errors }) => (
                                <div className="flex flex-col gap-2">
                                    <div className="flex flex-wrap gap-2">
                                        {nextStatuses.map((status) => (
                                            <Button
                                                key={status.value}
                                                name="status"
                                                value={status.value}
                                                disabled={processing}
                                                variant={
                                                    [
                                                        'lost',
                                                        'rejected',
                                                    ].includes(status.value)
                                                        ? 'outline'
                                                        : 'default'
                                                }
                                            >
                                                {actionLabels[status.value] ??
                                                    status.label}
                                            </Button>
                                        ))}
                                    </div>
                                    <InputError message={errors.status} />
                                </div>
                            )}
                        </Form>
                    )}
                </section>

                <div className="grid gap-8 md:grid-cols-2">
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">Customer</h2>
                        <dl className="grid gap-3">
                            <Detail label="Name" value={lead.customer.name} />
                            <Detail
                                label="Email"
                                value={lead.customer.email}
                                href={`mailto:${lead.customer.email}`}
                            />
                            <Detail
                                label="Phone"
                                value={lead.customer.phone}
                                href={`tel:${lead.customer.phone.replace(/\s/g, '')}`}
                            />
                            <Detail
                                label="Address"
                                value={`${lead.customer.address}, ${lead.customer.postcode}`}
                            />
                        </dl>
                    </section>
                    <section>
                        <h2 className="mb-3 text-lg font-semibold">Enquiry</h2>
                        <dl className="grid gap-3">
                            <Detail
                                label="Product or service"
                                value={lead.product}
                            />
                            <Detail label="Source" value={lead.source} />
                            <Detail
                                label="Notes"
                                value={lead.notes ?? 'No notes.'}
                            />
                        </dl>
                    </section>
                </div>
            </div>
        </>
    );
}

function Detail({
    label,
    value,
    href,
}: {
    label: string;
    value: string;
    href?: string;
}) {
    return (
        <div>
            <dt className="text-sm text-muted-foreground">{label}</dt>
            <dd className="font-medium whitespace-pre-line">
                {href ? (
                    <a href={href} className="hover:underline">
                        {value}
                    </a>
                ) : (
                    value
                )}
            </dd>
        </div>
    );
}

InstallerLeadShow.layout = {
    breadcrumbs: [{ title: 'Leads', href: LeadController.index() }],
};
