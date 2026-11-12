import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';

import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import type { PaginatedData, Student } from '@/types/models';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';

type Props = {
    students: PaginatedData<Student>;
};

export default function StudentIndex({ students }: Props) {
    function deleteStudent(student: Student) {
        if (!window.confirm(`Are you sure you want to delete this User?`)) {
            return;
        }

        router.delete(route('students.destroy', student.id));
    }

    const columns: LegacyColumnDef<Student, unknown>[] = [
        {
            accessorFn: (student) => [student.student_firstname, student.student_middlename, student.student_lastname].filter(Boolean).join(' '),
            id: 'fullName',
            header: 'Student Name',
        },
        { accessorKey: 'student_program', header: 'Course' },
        { accessorKey: 'student_year', header: 'Year' },
        {
            id: 'actions',
            header: 'Actions',
            enableGlobalFilter: false,
            cell: ({ row }) => {
                const student = row.original;

                return (
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={route('students.edit', student.id)}>Edit</Link>
                        </Button>
                        <Button variant="destructive" size="sm" onClick={() => deleteStudent(student)}>
                            Delete
                        </Button>
                    </div>
                );
            },
        },
    ];

    return (
        <AppLayout>
            <Head title="Student Management" />

            <div className="w-full space-y-6 p-6">
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Students</h1>
                        <p className="text-muted-foreground text-sm">Manage the students offered by the school.</p>
                    </div>
                    <Button asChild>
                        <Link href={route('students.create')}>Add Student</Link>
                    </Button>
                </div>

                <DataTable columns={columns} data={students.data} searchPlaceholder="Search students..." emptyMessage="No students found." />
                <PaginationControls pagination={students} />
            </div>
        </AppLayout>
    );
}
