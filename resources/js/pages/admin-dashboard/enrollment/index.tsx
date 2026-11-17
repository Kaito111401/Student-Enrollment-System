import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { Enrollment, PaginatedData } from '@/types/models';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { useState, type FormEvent } from 'react';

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
        cell: ({ row }) => (row.original.enrollment_status === 'Cancelled' ? 'Declined' : row.original.enrollment_status),
    },
    {
        accessorKey: 'review_note',
        header: 'Modification request',
        cell: ({ row }) => row.original.review_note ?? '—',
    },
    {
        id: 'actions',
        header: 'Review',
        cell: ({ row }) => <EnrollmentReviewActions enrollment={row.original} />,
    },
];

function EnrollmentReviewActions({ enrollment }: { enrollment: Enrollment }) {
    const [requestingChanges, setRequestingChanges] = useState(false);
    const { data, setData, post, processing, errors, reset } = useForm({
        action: 'request_changes' as const,
        note: enrollment.review_note ?? '',
    });

    function submitModificationRequest(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post(route('enrollments.review', enrollment.id), {
            preserveScroll: true,
            onSuccess: () => {
                reset('note');
                setRequestingChanges(false);
            },
        });
    }

    if (enrollment.enrollment_status !== 'Pending') {
        return <span className="text-muted-foreground text-sm">No action needed</span>;
    }

    return (
        <div className="min-w-52 space-y-2">
            <div className="flex flex-wrap gap-2">
                <Button
                    size="sm"
                    disabled={processing}
                    onClick={() => router.post(route('enrollments.review', enrollment.id), { action: 'approve' }, { preserveScroll: true })}
                >
                    Accept
                </Button>
                <Button
                    size="sm"
                    variant="destructive"
                    disabled={processing}
                    onClick={() => router.post(route('enrollments.review', enrollment.id), { action: 'decline' }, { preserveScroll: true })}
                >
                    Decline
                </Button>
                <Button size="sm" variant="outline" disabled={processing} onClick={() => setRequestingChanges((visible) => !visible)}>
                    Request changes
                </Button>
            </div>
            {requestingChanges && (
                <form onSubmit={submitModificationRequest} className="space-y-2">
                    <Textarea
                        aria-label="Modification request"
                        placeholder="Explain what the student needs to change..."
                        value={data.note}
                        onChange={(event) => setData('note', event.target.value)}
                        maxLength={2000}
                        required
                    />
                    {errors.note && <p className="text-destructive text-sm">{errors.note}</p>}
                    <Button type="submit" size="sm" disabled={processing}>
                        {processing ? 'Sending...' : 'Send request'}
                    </Button>
                </form>
            )}
        </div>
    );
}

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
