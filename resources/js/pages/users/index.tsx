import { Head, Link } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { UserTable } from '@/components/user-table';
import type { UserRow } from '@/types';

export default function UsersIndex({
    title,
    description,
    createUrl,
    users,
}: {
    title: string;
    description: string;
    createUrl: string;
    users: UserRow[];
}) {
    return (
        <>
            <Head title={title} />
            <div className="flex flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading title={title} description={description} />
                    <Button asChild>
                        <Link href={createUrl}>
                            <Plus /> Add user
                        </Link>
                    </Button>
                </div>
                <UserTable users={users} manageable />
            </div>
        </>
    );
}
