import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Course, PaginatedData } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { BookOpen } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Available Courses', href: '/student/courses' },
];

type Props = {
    courses: PaginatedData<Course>;
    activeEnrollments: Record<number, 'Pending' | 'Approved'>;
    hasStudentProfile: boolean;
};

export default function CourseIndex({ courses, activeEnrollments, hasStudentProfile }: Props) {
    const { flash } = usePage<SharedData>().props;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Available Courses" />

            <main className="space-y-6 p-4 md:p-8">
                <header>
                    <h1 className="text-2xl font-semibold tracking-tight">Available Courses</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Explore courses and submit an enrollment request.</p>
                </header>

                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}
                {flash.error && <p className="rounded-lg bg-destructive/10 p-3 text-sm text-destructive">{flash.error}</p>}

                {!hasStudentProfile && (
                    <div className="rounded-xl border border-primary/20 bg-primary/5 p-4 text-sm">
                        <p className="font-medium">Set up your student profile before enrolling.</p>
                        <Link href={route('student.profile.edit')} className="mt-2 inline-block font-medium text-primary underline">
                            Complete student profile
                        </Link>
                    </div>
                )}

                {courses.data.length ? (
                    <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {courses.data.map((course) => {
                            const status = activeEnrollments[course.id];

                            return (
                                <article key={course.id} className="flex flex-col rounded-2xl border bg-card p-5 shadow-sm">
                                    <div className="flex items-start gap-3">
                                        <span className="grid size-10 shrink-0 place-items-center rounded-xl bg-primary/10 text-primary">
                                            <BookOpen className="size-5" aria-hidden="true" />
                                        </span>
                                        <div>
                                            <p className="text-muted-foreground text-sm font-medium">{course.course_code}</p>
                                            <h2 className="mt-1 font-semibold">{course.course_name}</h2>
                                        </div>
                                    </div>
                                    <p className="text-muted-foreground mt-4 flex-1 text-sm">{course.course_description}</p>
                                    <div className="mt-5 flex items-center justify-between gap-3 border-t pt-4">
                                        <span className="text-sm">{course.units} units</span>
                                        {status ? (
                                            <span
                                                className={`rounded-full px-3 py-1 text-xs font-medium ${
                                                    status === 'Approved'
                                                        ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                                        : 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                                }`}
                                            >
                                                {status === 'Approved' ? 'Enrolled' : 'Pending'}
                                            </span>
                                        ) : hasStudentProfile ? (
                                            <Button
                                                size="sm"
                                                onClick={() => router.post(route('student.courses.enroll', course.id), {}, { preserveScroll: true })}
                                            >
                                                Enroll now
                                            </Button>
                                        ) : (
                                            <Button size="sm" asChild>
                                                <Link href={route('student.profile.edit')}>Set up profile</Link>
                                            </Button>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </section>
                ) : (
                    <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center">There are no courses available yet.</p>
                )}

                {courses.last_page > 1 && (
                    <nav className="flex items-center justify-between" aria-label="Course pages">
                        {courses.current_page > 1 ? (
                            <Link
                                href={route('student.courses.index', { page: courses.current_page - 1 })}
                                className="text-sm font-medium text-primary hover:underline"
                            >
                                Previous
                            </Link>
                        ) : (
                            <span />
                        )}
                        <span className="text-muted-foreground text-sm">
                            Page {courses.current_page} of {courses.last_page}
                        </span>
                        {courses.current_page < courses.last_page ? (
                            <Link
                                href={route('student.courses.index', { page: courses.current_page + 1 })}
                                className="text-sm font-medium text-primary hover:underline"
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
