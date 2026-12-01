import { Link } from '@inertiajs/react';
import { RemoveUserButton } from '@/components/remove-user-button';
import { Button } from '@/components/ui/button';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import type { UserRow } from '@/types';

export function UserTable({
    users,
    manageable,
}: {
    users: UserRow[];
    manageable: boolean;
}) {
    return (
        <div className="rounded-xl border">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead>Name</TableHead>
                        <TableHead>Email</TableHead>
                        <TableHead>Role</TableHead>
                        {manageable && (
                            <TableHead className="text-right">
                                Actions
                            </TableHead>
                        )}
                    </TableRow>
                </TableHeader>
                <TableBody>
                    {users.map((user) => (
                        <TableRow key={user.id}>
                            <TableCell className="font-medium">
                                {user.name}
                                {user.isSelf && (
                                    <span className="ml-2 text-sm text-muted-foreground">
                                        (you)
                                    </span>
                                )}
                            </TableCell>
                            <TableCell>{user.email}</TableCell>
                            <TableCell>{user.role}</TableCell>
                            {manageable && (
                                <TableCell className="text-right">
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link href={user.editUrl}>Edit</Link>
                                    </Button>
                                    {!user.isSelf && (
                                        <RemoveUserButton user={user} />
                                    )}
                                </TableCell>
                            )}
                        </TableRow>
                    ))}
                </TableBody>
            </Table>
        </div>
    );
}
