import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

import { Button } from '@/components/ui/button';
import type { Student, PaginatedData } from '@/types/models';

import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';


type Props = {
    students: Student[];
};

export default function StudentIndex({ students }: Props) {

    function deleteStudent(student: Student) {
        if (
            !window.confirm(
                `Are you sure you want to delete this User?`,
            )
        ) {
            return;
        }

        router.delete(route('students.destroy', student.id));
    }

    return (
        <AppLayout>
            <Head title="Student Management" />

            <div className="w-full space-y-6 p-6">

                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Students
                        </h1>

                        <p className="text-sm text-muted-foreground">
                            Manage the students offered by the school.
                        </p>
                    </div>

                    {/* Students Table */}
                    <div className="w-full min-w-0 overflow-hidden rounded-2xl border bg-card text-card-foreground shadow-sm">
                        <Table className="w-full table-fixed">
                            <TableHeader>
                                <TableRow>
                                    <TableHead className="w-[14%]">Student Name</TableHead>
                                    <TableHead className="w-[20%]">Course</TableHead>
                                    <TableHead className="w-[46%]">Year</TableHead>

                                    <TableHead className="w-[12%] text-right">
                                        Actions
                                    </TableHead>
                                </TableRow>
                            </TableHeader>

                            <TableBody>
                                {students.length > 0 ? (
                                    students.map((student) => (
                                        <TableRow key={student.id}>
                                            <TableCell className="break-words">
                                                {student.fullName}
                                            </TableCell>

                                            <TableCell className="break-words">
                                                {student.student_program}
                                            </TableCell>

                                            <TableCell className="whitespace-normal break-words">
                                                {student.student_year}
                                            </TableCell>

                                            <TableCell>
                                                <div className="flex flex-wrap justify-end gap-2">
                                                    <Button
                                                        variant="outline"
                                                        size="sm"
                                                        asChild
                                                    >
                                                        <Link href={route('students.edit', student.id)}>
                                                            Edit
                                                        </Link>
                                                    </Button>

                                                    <Button
                                                        variant="destructive"
                                                        size="sm"
                                                        onClick={() => deleteStudent(student)}
                                                    >
                                                        Delete
                                                    </Button>
                                                </div>
                                            </TableCell>
                                        </TableRow>
                                    ))
                                ) : (
                                    <TableRow>
                                        <TableCell
                                            colSpan={5}
                                            className="h-24 text-center text-muted-foreground"
                                        >
                                            No students found.
                                        </TableCell>
                                    </TableRow>
                                )}
                            </TableBody>
                        </Table>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
