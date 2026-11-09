import { DataTable } from '@/components/ui/data-table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';
import { ArrowUpRight, BookOpen, CalendarDays, CheckCircle2, Clock3, Plus, Users } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/dashboard',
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
            color: 'bg-[#e4f5ef] text-[#137c65]',
        },
        {
            label: 'Courses',
            value: coursesCount,
            note: 'Available courses',
            icon: BookOpen,
            color: 'bg-[#e8f0fb] text-[#376bad]',
        },
        {
            label: 'Pending',
            value: pendingCount,
            note: 'Awaiting review',
            icon: Clock3,
            color: 'bg-[#fff0df] text-[#b65b24]',
        },
        {
            label: 'Approved',
            value: approvedCount,
            note: 'Active enrollments',
            icon: CheckCircle2,
            color: 'bg-[#fae8e5] text-[#b84c43]',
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
                            ? 'bg-[#e4f5ef] text-[#137c65]'
                            : row.original.status === 'Pending'
                              ? 'bg-[#fff0df] text-[#9b4c1d]'
                              : 'bg-[#fae8e5] text-[#a94038]'
                    }`}
                >
                    {row.original.status}
                </span>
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

            <div className="space-y-6 p-4 md:p-8">
                <header className="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-sm font-medium text-[#16806c]">Academic services</p>
                        <h1 className="text-foreground mt-1 text-2xl font-semibold">Enrollment overview</h1>
                        <p className="text-muted-foreground mt-1 text-sm">A live snapshot of your students, courses, and registration activity.</p>
                    </div>
                    <div className="text-muted-foreground flex items-center gap-2 text-sm">
                        <CalendarDays className="size-4 text-[#16806c]" aria-hidden="true" />
                        <span>{today}</span>
                    </div>
                </header>

                <section className="relative overflow-hidden rounded-lg bg-[#123f3c] px-6 py-6 text-white md:px-8">
                    <div className="absolute inset-y-0 right-0 hidden w-1/3 bg-[#1f6055] [clip-path:polygon(35%_0,100%_0,100%_100%,0_100%)] md:block" />
                    <div className="relative flex flex-col gap-5 sm:flex-row sm:items-center sm:justify-between">
                        <div className="max-w-xl">
                            <p className="text-sm font-medium text-[#a9e3ce]">Your campus, at a glance</p>
                            <h2 className="mt-2 text-xl font-semibold">Keep enrollment moving.</h2>
                            <p className="mt-1 text-sm text-white/75">Review incoming applications and keep student records up to date.</p>
                        </div>
                        <Link
                            href="/student/create"
                            className="inline-flex min-h-10 items-center justify-center gap-2 self-start rounded-md bg-[#f3b64b] px-4 py-2 text-sm font-semibold text-[#30250f] transition-colors hover:bg-[#ffca69] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:self-auto"
                        >
                            <Plus className="size-4" aria-hidden="true" />
                            Add student
                        </Link>
                    </div>
                </section>

                <section aria-label="Academic statistics" className="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                    {stats.map(({ label, value, note, icon: Icon, color }) => (
                        <article key={label} className="bg-card rounded-lg border p-4 shadow-sm">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-muted-foreground text-sm font-medium">{label}</p>
                                    <p className="text-card-foreground mt-2 text-3xl font-semibold tabular-nums">{value.toLocaleString()}</p>
                                    <p className="text-muted-foreground mt-1 text-xs">{note}</p>
                                </div>
                                <span className={`grid size-10 shrink-0 place-items-center rounded-md ${color}`}>
                                    <Icon className="size-5" aria-hidden="true" />
                                </span>
                            </div>
                        </article>
                    ))}
                </section>

                <section className="grid gap-4 xl:grid-cols-[minmax(0,1.7fr)_minmax(250px,0.8fr)]">
                    <article className="bg-card rounded-lg border p-5 shadow-sm md:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="text-card-foreground font-semibold">Enrollment activity</h2>
                                <p className="text-muted-foreground mt-1 text-sm">New records over the last six months</p>
                            </div>
                            <span className="rounded-md bg-[#e4f5ef] px-2.5 py-1 text-xs font-medium text-[#137c65]">Last 6 months</span>
                        </div>

                        <div className="border-border mt-6 grid h-44 grid-cols-6 items-end gap-3 border-b px-1 sm:gap-6">
                            {enrollmentTrend.map((month, index) => {
                                const height = Math.max((month.count / maxTrendCount) * 100, 5);

                                return (
                                    <div key={`${month.label}-${index}`} className="flex h-full flex-col items-center justify-end gap-2">
                                        <span className="text-muted-foreground text-xs font-medium tabular-nums">{month.count}</span>
                                        <div className="flex h-[75%] w-full items-end justify-center">
                                            <div
                                                className={`w-full max-w-12 rounded-t-sm transition-[height] duration-500 ${index === enrollmentTrend.length - 1 ? 'bg-[#16806c]' : 'bg-[#a9d8c8]'}`}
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

                    <article className="bg-card rounded-lg border p-5 shadow-sm md:p-6">
                        <h2 className="text-card-foreground font-semibold">Quick access</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Go straight to common tasks</p>
                        <div className="divide-border mt-4 divide-y">
                            <Link
                                href="/student"
                                className="group text-card-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-[#137c65]"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-md bg-[#e4f5ef] text-[#137c65]">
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
                                className="group text-card-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-[#376bad]"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-md bg-[#e8f0fb] text-[#376bad]">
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
                                className="group text-card-foreground flex items-center justify-between gap-3 py-3 text-sm font-medium transition-colors hover:text-[#b65b24]"
                            >
                                <span className="flex items-center gap-3">
                                    <span className="grid size-9 place-items-center rounded-md bg-[#fff0df] text-[#b65b24]">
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

                <section className="bg-card overflow-hidden rounded-lg border shadow-sm">
                    <div className="flex items-center justify-between gap-4 border-b px-5 py-4 md:px-6">
                        <div>
                            <h2 className="text-card-foreground font-semibold">Recent enrollments</h2>
                            <p className="text-muted-foreground mt-1 text-sm">Latest student course registrations</p>
                        </div>
                        <Link href="/enrollments" className="inline-flex items-center gap-1 text-sm font-medium text-[#137c65] hover:underline">
                            View all <ArrowUpRight className="size-4" aria-hidden="true" />
                        </Link>
                    </div>

                    <div className="p-5 md:px-6">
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
