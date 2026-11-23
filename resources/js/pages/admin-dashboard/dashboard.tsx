import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { ArrowUpRight, BookOpen, CalendarDays, CheckCircle2, Clock3, Users } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/admin/dashboard',
    },
];

type EnrollmentTrend = {
    label: string;
    count: number;
};

type RecentEnrollment = {
    id: number;
    studentName: string;
    courseName: string;
    courseCode: string;
    status: 'Pending' | 'Approved' | 'Cancelled';
    createdAt: string | null;
};

type Props = {
    studentsCount: number;
    coursesCount: number;
    pendingCount: number;
    approvedCount: number;
    enrollmentTrend: EnrollmentTrend[];
    recentEnrollments: RecentEnrollment[];
};

export default function Dashboard({ studentsCount, coursesCount, pendingCount, approvedCount, enrollmentTrend, recentEnrollments }: Props) {
    const stats = [
        {
            label: 'Students',
            value: studentsCount,
            note: 'Student records',
            icon: Users,
            color: 'bg-cyan-100 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300',
        },
        {
            label: 'Courses',
            value: coursesCount,
            note: 'Available courses',
            icon: BookOpen,
            color: 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950 dark:text-indigo-300',
        },
        {
            label: 'Pending',
            value: pendingCount,
            note: 'Awaiting review',
            icon: Clock3,
            color: 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300',
        },
        {
            label: 'Approved',
            value: approvedCount,
            note: 'Active enrollments',
            icon: CheckCircle2,
            color: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300',
        },
    ];
    const maxTrendCount = Math.max(...enrollmentTrend.map((month) => month.count), 1);
    const today = new Intl.DateTimeFormat('en', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
    }).format(new Date());
    const enrollmentColumns: LegacyColumnDef<RecentEnrollment, unknown>[] = [
        { accessorKey: 'studentName', header: 'Student' },
        {
            id: 'course',
            header: 'Course',
            accessorFn: (enrollment) => `${enrollment.courseCode} ${enrollment.courseName}`,
            cell: ({ row }) => (
                <>
                    <span className="text-card-foreground font-medium">{row.original.courseCode}</span>
                    <span className="ml-2">{row.original.courseName}</span>
                </>
            ),
        },
        {
            accessorKey: 'createdAt',
            header: 'Date',
            cell: ({ row }) => formatDate(row.original.createdAt),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <span
                    className={`inline-flex rounded-full px-2.5 py-1 text-xs font-medium ${
                        row.original.status === 'Approved'
                            ? 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                            : row.original.status === 'Pending'
                              ? 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                              : 'bg-rose-50 text-rose-800 dark:bg-rose-950 dark:text-rose-300'
                    }`}
                >
                    {row.original.status}
                </span>
            ),
        },
        {
            id: 'actions',
            header: 'Action',
            cell: ({ row }) => (
                <Button asChild size="sm" variant="outline">
                    <Link
                        href={route('enrollments.show', row.original.id)}
                        aria-label={`Check enrollment status for ${row.original.studentName}`}
                    >
                        Check status
                    </Link>
                </Button>
            ),
        },
    ];

    function formatDate(date: string | null) {
        if (!date) return 'Date unavailable';

        return new Intl.DateTimeFormat('en', {
            month: 'short',
            day: 'numeric',
            year: 'numeric',
        }).format(new Date(date));
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Dashboard" />

            <div className="bg-background text-foreground space-y-6 p-4 md:p-8">
                <header className="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-sm font-semibold text-cyan-800 dark:text-cyan-300">Student portal</p>
                        <h1 className="text-foreground mt-1 text-2xl font-semibold tracking-tight">Enrollment overview</h1>
                        <p className="text-muted-foreground mt-1 text-sm">A live snapshot of your students, courses, and registration activity.</p>
                    </div>
                    <div className="flex items-center gap-3">
                        <div className="text-muted-foreground flex items-center gap-2 text-sm">
                            <CalendarDays className="size-4 text-cyan-800 dark:text-cyan-300" aria-hidden="true" />
                            <span>{today}</span>
                        </div>
                        <Button asChild>
                            <Link href={route('enrollments.index')}>Enrollment</Link>
                        </Button>
                    </div>
                </header>

                <section className="relative overflow-hidden rounded-3xl bg-[radial-gradient(circle_at_85%_15%,rgba(34,211,238,0.22),transparent_35%),linear-gradient(120deg,#0f172a_0%,#111827_55%,#164e63_100%)] px-6 py-7 text-white shadow-xl shadow-slate-900/10 md:px-8 md:py-8">
                    <div className="absolute -top-24 -right-10 hidden h-72 w-72 rounded-full border border-cyan-200/10 bg-cyan-300/5 md:block" />
                    <div className="absolute -top-16 -right-2 hidden h-56 w-56 rounded-full border border-cyan-200/10 md:block" />
                    <div className="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="max-w-xl">
                            <p className="text-sm font-medium text-cyan-200">Your campus, at a glance</p>
                            <h2 className="mt-2 text-2xl font-semibold tracking-tight">Keep enrollment moving.</h2>
                            <p className="mt-1 text-sm text-white/75">Review incoming applications and keep student records up to date.</p>
                        </div>
                    </div>
                </section>

                <section aria-label="Academic statistics" className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map(({ label, value, note, icon: Icon, color }) => (
                        <article
                            key={label}
                            className="border-border bg-card text-card-foreground rounded-2xl border p-5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-muted-foreground text-sm font-medium">{label}</p>
                                    <p className="text-foreground mt-2 text-3xl font-semibold tracking-tight tabular-nums">
                                        {value.toLocaleString()}
                                    </p>
                                    <p className="text-muted-foreground mt-1 text-xs">{note}</p>
                                </div>
                                <span className={`grid size-11 shrink-0 place-items-center rounded-xl ${color}`}>
                                    <Icon className="size-5" aria-hidden="true" />
                                </span>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(250px,0.8fr)]">
                    <article className="border-border bg-card text-card-foreground rounded-2xl border p-5 shadow-sm md:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="text-card-foreground font-semibold">Enrollment activity</h2>
                                <p className="text-muted-foreground mt-1 text-sm">New records over the last six months</p>
                            </div>
                            <span className="rounded-full bg-cyan-50 px-3 py-1 text-xs font-medium text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300">
                                Last 6 months
                            </span>
                        </div>

                        <div className="border-border mt-6 grid h-44 grid-cols-6 items-end gap-3 border-b px-1 sm:gap-6">
                            {enrollmentTrend.map((month, index) => {
                                const height = Math.max((month.count / maxTrendCount) * 100, 5);

                                return (
                                    <div key={`${month.label}-${index}`} className="flex h-full flex-col items-center justify-end gap-2">
                                        <span className="text-muted-foreground text-xs font-medium tabular-nums">{month.count}</span>
                                        <div className="flex h-[75%] w-full items-end justify-center">
                                            <div
                                                className={`w-full max-w-12 rounded-t-lg transition-[height] duration-500 ${index === enrollmentTrend.length - 1 ? 'bg-cyan-700' : 'bg-cyan-100 dark:bg-cyan-950'}`}
                                                style={{ height: `${height}%` }}
                                                role="img"
                                                aria-label={`${month.count} enrollments in ${month.label}`}
                                            />
                                        </div>
                                        <span className="text-muted-foreground pb-2 text-xs">{month.label}</span>
                                    </div>
                                );
                            })}
                        </div>
                    </article>

                    <article className="border-border bg-card text-card-foreground rounded-2xl border p-5 shadow-sm md:p-6">
                        <h2 className="text-card-foreground font-semibold">Quick access</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Go straight to common tasks</p>
                        <div className="divide-border mt-4 divide-y">
                            <Link
                                href="/student"
                                className="group text-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-cyan-800 dark:hover:text-cyan-300"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-xl bg-cyan-50 text-cyan-800 dark:bg-cyan-950 dark:text-cyan-300">
                                        <Users className="size-4" aria-hidden="true" />
                                    </span>
                                    Manage students
                                </span>
                                <ArrowUpRight
                                    className="text-muted-foreground size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                    aria-hidden="true"
                                />
                            </Link>
                            <Link
                                href="/courses"
                                className="group text-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-indigo-800 dark:hover:text-indigo-300"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300">
                                        <BookOpen className="size-4" aria-hidden="true" />
                                    </span>
                                    Browse courses
                                </span>
                                <ArrowUpRight
                                    className="text-muted-foreground size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                    aria-hidden="true"
                                />
                            </Link>
                            <Link
                                href="/enrollments"
                                className="group text-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-amber-800 dark:hover:text-amber-300"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-xl bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                        <Clock3 className="size-4" aria-hidden="true" />
                                    </span>
                                    Review enrollments
                                </span>
                                <ArrowUpRight
                                    className="text-muted-foreground size-4 transition-transform group-hover:translate-x-0.5 group-hover:-translate-y-0.5"
                                    aria-hidden="true"
                                />
                            </Link>
                        </div>
                    </article>
                </section>

                <section className="border-border bg-card text-card-foreground overflow-hidden rounded-2xl border shadow-sm">
                    <div className="border-border flex items-center justify-between gap-4 border-b px-5 py-4 md:px-6">
                        <div>
                            <h2 className="text-card-foreground font-semibold">Recent enrollments</h2>
                            <p className="text-muted-foreground mt-1 text-sm">Latest student course registrations</p>
                        </div>
                        <Link
                            href="/enrollments"
                            className="inline-flex items-center gap-1 text-sm font-medium text-cyan-800 hover:underline dark:text-cyan-300"
                        >
                            View all <ArrowUpRight className="size-4" aria-hidden="true" />
                        </Link>
                    </div>

                    <div className="p-4 md:px-6">
                        <DataTable
                            columns={enrollmentColumns}
                            data={recentEnrollments}
                            searchPlaceholder="Search enrollments..."
                            emptyMessage="No enrollments yet."
                            noResultsMessage="No matching enrollments."
                        />
                    </div>
                </section>
            </div>
        </AppLayout>
    );
}
