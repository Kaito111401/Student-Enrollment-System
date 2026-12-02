import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import type { Enrollment, PaginatedData } from '@/types/models';
import { Head, Link, usePage } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'My Enrollments', href: '/student/enrollments' },
];

type Props = {
    enrollments: PaginatedData<Enrollment>;
};

export default function EnrollmentIndex({ enrollments }: Props) {
    const { flash } = usePage<{ flash: { success?: string | null } }>().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="My Enrollments" />

            <main className="space-y-6 p-4 md:p-8">
                <header>
                    <h1 className="text-2xl font-semibold tracking-tight">My Enrollments</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Track the status of your course enrollment requests.</p>
                </header>

                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}

                {enrollments.data.length ? (
                    <section className="bg-card overflow-hidden rounded-2xl border shadow-sm">
                        <div className="divide-y">
                            {enrollments.data.map((enrollment) => (
                                <article key={enrollment.id} className="flex flex-col justify-between gap-3 p-5 sm:flex-row sm:items-center">
                                    <div>
                                        <p className="font-semibold">{enrollment.course?.course_name ?? 'Course unavailable'}</p>
                                        <p className="text-muted-foreground mt-1 text-sm">
                                            {enrollment.course?.course_code ?? '-'}
                                            {enrollment.course?.section ? ` ${enrollment.course.section}` : ''} · Requested{' '}
                                            {new Intl.DateTimeFormat('en', { dateStyle: 'medium' }).format(new Date(enrollment.enrollment_date))}
                                        </p>
                                        {(enrollment.semester || enrollment.course?.school_year) && (
                                            <p className="text-muted-foreground mt-1 text-xs">
                                                {[enrollment.semester, enrollment.course?.school_year].filter(Boolean).join(' · ')}
                                            </p>
                                        )}
                                        {enrollment.review_note && (
                                            <p className="mt-2 rounded-lg bg-amber-50 p-3 text-sm text-amber-900 dark:bg-amber-950 dark:text-amber-200">
                                                <span className="font-medium">Modification requested:</span> {enrollment.review_note}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span
                                            className={`w-fit rounded-full px-3 py-1 text-xs font-medium ${
                                                enrollment.enrollment_status === 'Approved'
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                                    : enrollment.enrollment_status === 'Pending'
                                                      ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                                      : 'bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            {enrollment.enrollment_status === 'Cancelled' ? 'Declined' : enrollment.enrollment_status}
                                        </span>
                                        {enrollment.enrollment_status === 'Pending' && (
                                            <Button size="sm" asChild>
                                                <Link href={route('student.enrollments.show', enrollment.id)}>Manage documents</Link>
                                            </Button>
                                        )}
                                    </div>
                                </article>
                            ))}
                        </div>
                    </section>
                ) : (
                    <div className="rounded-2xl border border-dashed p-8 text-center">
                        <p className="font-medium">You haven’t submitted any enrollment requests.</p>
                        <Link href="/student/courses" className="text-primary mt-3 inline-flex text-sm font-medium hover:underline">
                            Browse available courses
                        </Link>
                    </div>
                )}

                {enrollments.last_page > 1 && (
                    <nav className="flex items-center justify-between" aria-label="Enrollment pages">
                        {enrollments.current_page > 1 ? (
                            <Link
                                href={route('student.enrollments.index', { page: enrollments.current_page - 1 })}
                                className="text-primary text-sm font-medium hover:underline"
                            >
                                Previous
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-muted-foreground text-sm">
                            Page {enrollments.current_page} of {enrollments.last_page}
                        </span>
                        {enrollments.current_page < enrollments.last_page ? (
                            <Link
                                href={route('student.enrollments.index', { page: enrollments.current_page + 1 })}
                                className="text-primary text-sm font-medium hover:underline"
                            >
                                Next
                            </Link>
                        ) : (
                            <span />
                        )}
                    </nav>
                )}
            </main>
        </AppLayout>
    );
}
