import { PaginationControls } from '@/components/pagination-controls';
import { DataTable } from '@/components/ui/data-table';
import AppLayout from '@/layouts/app-layout';
import type { Enrollment, PaginatedData } from '@/types/models';
import { Head } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';

const columns: LegacyColumnDef<Enrollment, unknown>[] = [
    {
        id: 'student',
        header: 'Student',
        accessorFn: (enrollment) =>
            enrollment.student ? `${enrollment.student.student_firstname} ${enrollment.student.student_lastname}` : 'Student unavailable',
    },
    {
        id: 'course',
        header: 'Course',
        accessorFn: (enrollment) =>
            enrollment.course ? `${enrollment.course.course_code} - ${enrollment.course.course_name}` : 'Course unavailable',
    },
    {
        accessorKey: 'enrollment_date',
        header: 'Enrollment date',
    },
    {
        accessorKey: 'enrollment_status',
        header: 'Status',
    },
];

export default function EnrollmentIndex({ enrollments }: { enrollments: PaginatedData<Enrollment> }) {
    return (
        <AppLayout>
            <Head title="Enrollment Management" />
            <div className="w-full space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Enrollments</h1>
                    <p className="text-muted-foreground text-sm">Review student course enrollments and their current status.</p>
                </div>
                <DataTable columns={columns} data={enrollments.data} searchPlaceholder="Search enrollments..." emptyMessage="No enrollments found." />
                <PaginationControls pagination={enrollments} />
            </div>
        </AppLayout>
    );
}
