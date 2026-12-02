import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import AppLayout from '@/layouts/app-layout';
import type { Enrollment, PaginatedData } from '@/types/models';
import { Head, Link, usePage } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';

const columns: LegacyColumnDef<Enrollment, unknown>[] = [
    {
        id: 'student',
        header: 'Student',
        accessorFn: (enrollment) => enrollment.student?.student_email ?? 'Student unavailable',
        cell: ({ row }) => (
            <div>
                <p className="font-medium">
                    {row.original.student
                        ? `${row.original.student.student_firstname} ${row.original.student.student_lastname}`
                        : 'Student unavailable'}
                </p>
                <p className="text-muted-foreground text-xs">{row.original.student?.student_email}</p>
            </div>
        ),
    },
    {
        id: 'course',
        header: 'Course',
        accessorFn: (enrollment) => {
            if (!enrollment.course) {
                return 'Course unavailable';
            }

            const section = enrollment.course.section ? ` ${enrollment.course.section}` : '';
            const period = [enrollment.semester, enrollment.course.school_year].filter(Boolean).join(' · ');

            return `${enrollment.course.course_code}${section} - ${enrollment.course.course_name}${period ? ` · ${period}` : ''}`;
        },
    },
    {
        accessorKey: 'enrollment_date',
        header: 'Enrollment date',
    },
    {
        accessorKey: 'enrollment_status',
        header: 'Status',
        cell: ({ row }) => (row.original.enrollment_status === 'Cancelled' ? 'Declined' : row.original.enrollment_status),
    },
    {
        accessorKey: 'review_note',
        header: 'Modification request',
        cell: ({ row }) => row.original.review_note ?? '—',
    },
    {
        id: 'actions',
        header: 'Details',
        cell: ({ row }) => (
            <Button size="sm" variant="outline" asChild>
                <Link href={route('enrollments.show', row.original.id)}>Check status</Link>
            </Button>
        ),
    },
];

export default function EnrollmentIndex({
    enrollments,
    statusFilter,
    pendingCount,
    selectedEnrollmentId,
}: {
    enrollments: PaginatedData<Enrollment>;
    statusFilter: 'Pending' | 'All';
    pendingCount: number;
    selectedEnrollmentId: number | null;
}) {
    const { flash } = usePage<{ flash: { success?: string | null } }>().props;

    return (
        <AppLayout>
            <Head title="Enrollment Management" />
            <div className="w-full space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Enrollments</h1>
                    <p className="text-muted-foreground text-sm">Review pending student course requests. {pendingCount} pending.</p>
                </div>
                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}
                <div className="flex gap-2">
                    <Button variant={statusFilter === 'Pending' ? 'default' : 'outline'} asChild>
                        <Link href={route('enrollments.index', { status: 'Pending' })}>Pending ({pendingCount})</Link>
                    </Button>
                    <Button variant={statusFilter === 'All' ? 'default' : 'outline'} asChild>
                        <Link href={route('enrollments.index', { status: 'All' })}>All enrollments</Link>
                    </Button>
                </div>
                {selectedEnrollmentId !== null && (
                    <p className="text-muted-foreground text-sm">
                        Showing enrollment #{selectedEnrollmentId}.{' '}
                        <Link className="text-primary font-medium hover:underline" href={route('enrollments.index', { status: 'All' })}>
                            Clear filter
                        </Link>
                    </p>
                )}
                <DataTable columns={columns} data={enrollments.data} searchPlaceholder="Search enrollments..." emptyMessage="No enrollments found." />
                <PaginationControls pagination={enrollments} />
            </div>
        </AppLayout>
    );
}
