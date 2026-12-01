import { Form, Head, Link } from '@inertiajs/react';
import LeadController from '@/actions/App/Http/Controllers/Manage/LeadController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';
import type { Customer, LeadDetails, LeadStatus } from '@/types';

type EditableLead = LeadDetails & { customerLeadCount: number };

const customerFields: {
    name: keyof Omit<Customer, 'id'>;
    label: string;
    type?: string;
}[] = [
    { name: 'name', label: 'Name' },
    { name: 'email', label: 'Email', type: 'email' },
    { name: 'phone', label: 'Phone', type: 'tel' },
    { name: 'address', label: 'Address' },
    { name: 'postcode', label: 'Postcode' },
];

export default function LeadForm({
    lead,
    statusOptions,
    now,
}: {
    lead: EditableLead | null;
    statusOptions: LeadStatus[];
    now: string;
}) {
    const title = lead ? `Edit lead #${lead.id}` : 'Add lead';
    const action = lead
        ? LeadController.update.form(lead.id)
        : LeadController.store.form();
    const cancelHref = lead
        ? LeadController.show(lead.id)
        : LeadController.index();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <Heading title={title} />

                <Form {...action} className="space-y-8">
                    {({ processing, errors }) => (
                        <>
                            <fieldset className="space-y-5">
                                <legend className="mb-1 text-lg font-semibold">
                                    Customer
                                </legend>
                                {lead === null ? (
                                    <p className="text-sm text-muted-foreground">
                                        If a customer with this email already
                                        exists, the lead is added to them and
                                        their stored details are kept.
                                    </p>
                                ) : (
                                    lead.customerLeadCount > 1 && (
                                        <p className="text-sm text-muted-foreground">
                                            This customer has{' '}
                                            {lead.customerLeadCount} leads.
                                            Changes to their details apply to
                                            all of them.
                                        </p>
                                    )
                                )}
                                {customerFields.map((field) => (
                                    <div
                                        key={field.name}
                                        className="grid gap-2"
                                    >
                                        <Label
                                            htmlFor={`customer-${field.name}`}
                                        >
                                            {field.label}
                                        </Label>
                                        <Input
                                            id={`customer-${field.name}`}
                                            name={`customer[${field.name}]`}
                                            type={field.type ?? 'text'}
                                            defaultValue={
                                                lead?.customer[field.name] ?? ''
                                            }
                                            aria-invalid={
                                                errors[`customer.${field.name}`]
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                        <InputError
                                            message={
                                                errors[`customer.${field.name}`]
                                            }
                                        />
                                    </div>
                                ))}
                            </fieldset>

                            <fieldset className="space-y-5">
                                <legend className="mb-1 text-lg font-semibold">
                                    Enquiry
                                </legend>
                                <div className="grid gap-2">
                                    <Label htmlFor="product">
                                        Product or service
                                    </Label>
                                    <Input
                                        id="product"
                                        name="product"
                                        defaultValue={lead?.product ?? ''}
                                        aria-invalid={
                                            errors.product ? true : undefined
                                        }
                                    />
                                    <InputError message={errors.product} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="notes">Notes</Label>
                                    <textarea
                                        id="notes"
                                        name="notes"
                                        rows={4}
                                        defaultValue={lead?.notes ?? ''}
                                        className="w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                    />
                                    <InputError message={errors.notes} />
                                </div>
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="source">Source</Label>
                                        <Input
                                            id="source"
                                            name="source"
                                            placeholder="Phone call, show home, website form"
                                            defaultValue={lead?.source ?? ''}
                                            aria-invalid={
                                                errors.source ? true : undefined
                                            }
                                        />
                                        <InputError message={errors.source} />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="received_at">
                                            Date received
                                        </Label>
                                        <Input
                                            id="received_at"
                                            name="received_at"
                                            type="datetime-local"
                                            max={now}
                                            defaultValue={
                                                lead?.received_at ?? now
                                            }
                                            aria-invalid={
                                                errors.received_at
                                                    ? true
                                                    : undefined
                                            }
                                        />
                                        <InputError
                                            message={errors.received_at}
                                        />
                                    </div>
                                </div>
                                {lead !== null && (
                                    <div className="grid gap-2">
                                        <Label htmlFor="status">Status</Label>
                                        <NativeSelect
                                            id="status"
                                            name="status"
                                            defaultValue={lead.status.value}
                                        >
                                            {statusOptions.map((status) => (
                                                <option
                                                    key={status.value}
                                                    value={status.value}
                                                >
                                                    {status.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                        <p className="text-sm text-muted-foreground">
                                            To move a lead between New and
                                            Allocated, use Allocate or
                                            Unallocate on the lead page.
                                        </p>
                                        <InputError message={errors.status} />
                                    </div>
                                )}
                            </fieldset>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    {lead ? 'Save changes' : 'Add lead'}
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={cancelHref}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

LeadForm.layout = {
    breadcrumbs: [{ title: 'Leads', href: LeadController.index() }],
};
