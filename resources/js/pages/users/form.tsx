import { Form, Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { NativeSelect } from '@/components/ui/native-select';

type EditableUser = { id: number; name: string; email: string; role: string };

export default function UserForm({
    title,
    user,
    roles,
    roleLocked,
    submit,
    cancelUrl,
}: {
    title: string;
    user: EditableUser | null;
    roles: { value: string; label: string }[];
    roleLocked: boolean;
    submit: { url: string; method: 'post' | 'put' };
    cancelUrl: string;
}) {
    return (
        <>
            <Head title={title} />
            <div className="flex max-w-xl flex-col gap-6 p-4">
                <Heading title={title} />
                <Form
                    action={submit.url}
                    method={submit.method}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    defaultValue={user?.name ?? ''}
                                    aria-invalid={
                                        errors.name ? true : undefined
                                    }
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    name="email"
                                    type="email"
                                    defaultValue={user?.email ?? ''}
                                    aria-invalid={
                                        errors.email ? true : undefined
                                    }
                                />
                                <InputError message={errors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="role">Role</Label>
                                {roleLocked && (
                                    <input
                                        type="hidden"
                                        name="role"
                                        value={user?.role}
                                    />
                                )}
                                <NativeSelect
                                    id="role"
                                    name={roleLocked ? undefined : 'role'}
                                    defaultValue={user?.role ?? 'staff'}
                                    disabled={roleLocked}
                                >
                                    {roles.map((role) => (
                                        <option
                                            key={role.value}
                                            value={role.value}
                                        >
                                            {role.label}
                                        </option>
                                    ))}
                                </NativeSelect>
                                <p className="text-sm text-muted-foreground">
                                    {roleLocked
                                        ? "You can't change your own role."
                                        : 'Admins can manage users. Staff can do everything else.'}
                                </p>
                                <InputError message={errors.role} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    {user ? 'New password' : 'Password'}
                                </Label>
                                <Input
                                    id="password"
                                    name="password"
                                    type="password"
                                    autoComplete="new-password"
                                    aria-invalid={
                                        errors.password ? true : undefined
                                    }
                                />
                                <p className="text-sm text-muted-foreground">
                                    {user
                                        ? 'Leave blank to keep the current password.'
                                        : 'Share it with them securely. They can change it in their settings.'}
                                </p>
                                <InputError message={errors.password} />
                            </div>
                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    {user ? 'Save changes' : 'Add user'}
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={cancelUrl}>Cancel</Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
