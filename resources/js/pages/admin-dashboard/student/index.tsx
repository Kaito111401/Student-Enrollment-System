import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';

import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import type { User } from '@/types';
import type { PaginatedData, Student } from '@/types/models';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';

type StudentUser = User & {
    student: Student | null;
};

type Props = {
    users: PaginatedData<StudentUser>;
};

export default function StudentIndex({ users }: Props) {
    function deleteUser(user: StudentUser) {
        if (!window.confirm(`Delete ${user.name}'s account, profile, and enrollments? This cannot be undone.`)) {
            return;
        }

        router.delete(route('students.destroy', user.id));
    }

    const columns: LegacyColumnDef<StudentUser, unknown>[] = [
        { accessorKey: 'name', header: 'Name' },
        { accessorKey: 'email', header: 'Email' },
        { accessorKey: 'role', header: 'Role' },
        {
            id: 'profileStatus',
            header: 'Profile',
            accessorFn: (user) => (user.student ? 'Complete' : 'Incomplete'),
        },
        {
            id: 'actions',
            header: 'Actions',
            enableGlobalFilter: false,
            cell: ({ row }) => {
                const user = row.original;

                return (
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={route('students.edit', user.id)}>Edit profile</Link>
                        </Button>
                        {user.role === 'student' ? (
                            <Button variant="destructive" size="sm" onClick={() => deleteUser(user)}>
                                Delete account
                            </Button>
                        ) : (
                            <span className="text-muted-foreground px-2 text-sm">Admin account</span>
                        )}
                    </div>
                );
            },
        },
    ];

    return (
        <AppLayout>
            <Head title="User Management" />

            <div className="w-full space-y-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Users</h1>
                        <p className="text-muted-foreground text-sm">View registered accounts, roles, and student profile completion status.</p>
                    </div>
                </div>

                <DataTable columns={columns} data={users.data} searchPlaceholder="Search users..." emptyMessage="No users found." />
                <PaginationControls pagination={users} />
            </div>
        </AppLayout>
    );
}
