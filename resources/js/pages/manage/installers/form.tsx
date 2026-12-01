import { Form, Head, Link } from '@inertiajs/react';
import InstallerController from '@/actions/App/Http/Controllers/Manage/InstallerController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { InstallerDetails } from '@/types';

const fields: {
    name: keyof Omit<InstallerDetails, 'id'>;
    label: string;
    type?: string;
    autoComplete?: string;
}[] = [
    {
        name: 'business_name',
        label: 'Business name',
        autoComplete: 'organization',
    },
    { name: 'contact_name', label: 'Contact name', autoComplete: 'name' },
    { name: 'email', label: 'Email', type: 'email', autoComplete: 'email' },
    { name: 'phone', label: 'Phone', type: 'tel', autoComplete: 'tel' },
    { name: 'address', label: 'Address', autoComplete: 'street-address' },
    { name: 'postcode', label: 'Postcode', autoComplete: 'postal-code' },
];

export default function InstallerForm({
    installer,
}: {
    installer: InstallerDetails | null;
}) {
    const title = installer
        ? `Edit ${installer.business_name}`
        : 'Add installer';
    const action = installer
        ? InstallerController.update.form(installer.id)
        : InstallerController.store.form();
    const cancelHref = installer
        ? InstallerController.show(installer.id)
        : InstallerController.index();

    return (
        <>
            <Head title={title} />
            <div className="flex max-w-2xl flex-col gap-6 p-4">
                <Heading
                    title={title}
                    description="Business details used for allocation and contact"
                />

                <Form {...action} className="space-y-5">
                    {({ processing, errors }) => (
                        <>
                            {fields.map((field) => (
                                <div key={field.name} className="grid gap-2">
                                    <Label htmlFor={field.name}>
                                        {field.label}
                                    </Label>
                                    <Input
                                        id={field.name}
                                        name={field.name}
                                        type={field.type ?? 'text'}
                                        autoComplete={field.autoComplete}
                                        defaultValue={
                                            installer?.[field.name] ?? ''
                                        }
                                        aria-invalid={
                                            errors[field.name]
                                                ? true
                                                : undefined
                                        }
                                    />
                                    <InputError message={errors[field.name]} />
                                </div>
                            ))}

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    {installer
                                        ? 'Save changes'
                                        : 'Add installer'}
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

InstallerForm.layout = {
    breadcrumbs: [{ title: 'Installers', href: InstallerController.index() }],
};
