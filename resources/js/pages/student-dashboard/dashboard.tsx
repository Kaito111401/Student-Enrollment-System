import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, BookOpen, Clock3, FileText } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Dashboard',
        href: '/student/dashboard',
    },
];

type CourseSummary = {
    id: number | null;
    code: string | null;
    section: string | null;
    name: string;
    units: number | null;
    yearLevel: string | null;
    semester: string | null;
    schoolYear: string | null;
};

type RecentActivity = {
    id: number;
    courseName: string;
    courseCode: string;
    status: 'Pending' | 'Approved' | 'Cancelled';
    createdAt: string | null;
};

type Props = {
    studentName: string;
    hasStudentProfile: boolean;
    currentCourseCount: number;
    pendingCount: number;
    currentCourses: CourseSummary[];
    recentActivities: RecentActivity[];
};

function formatDate(date: string | null) {
    if (!date) return 'Date unavailable';

    return new Intl.DateTimeFormat('en', {
        month: 'short',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(date));
}

export default function StudentDashboard({
    studentName,
    hasStudentProfile,
    currentCourseCount,
    pendingCount,
    currentCourses,
    recentActivities,
}: Props) {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Student Dashboard" />

            <main className="space-y-6 p-4 md:p-8">
                <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <div>
                        <p className="text-primary text-sm font-medium">Student Portal</p>
                        <h1 className="mt-1 text-3xl font-semibold tracking-tight">Welcome back, {studentName}</h1>
                        <p className="text-muted-foreground mt-2">Here’s an overview of your courses and enrollment activity.</p>
                    </div>
                    <Link
                        href={route('student.profile.edit')}
                        className="hover:bg-muted inline-flex min-h-10 items-center justify-center gap-2 rounded-lg border px-4 py-2 text-sm font-medium transition"
                    >
                        {hasStudentProfile ? 'Edit your Profile' : 'Set up your account'}
                        <ArrowRight className="size-4" aria-hidden="true" />
                    </Link>
                </header>

                {!hasStudentProfile && (
                    <section className="border-primary/20 bg-primary/5 rounded-2xl border p-5">
                        <h2 className="font-semibold">Complete your student profile</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Add your student and guardian details to start enrolling in courses.</p>
                    </section>
                )}

                <section aria-label="Enrollment summary" className="grid gap-4 sm:grid-cols-2">
                    <article className="bg-card rounded-2xl border p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-muted-foreground text-sm font-medium">Currently enrolled</p>
                                <p className="mt-2 text-3xl font-semibold tabular-nums">{currentCourseCount}</p>
                            </div>
                            <span className="bg-primary/10 text-primary grid size-11 place-items-center rounded-xl">
                                <BookOpen className="size-5" aria-hidden="true" />
                            </span>
                        </div>
                    </article>
                    <article className="bg-card rounded-2xl border p-5 shadow-sm">
                        <div className="flex items-center justify-between">
                            <div>
                                <p className="text-muted-foreground text-sm font-medium">Pending enrollments</p>
                                <p className="mt-2 text-3xl font-semibold tabular-nums">{pendingCount}</p>
                            </div>
                            <span className="grid size-11 place-items-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300">
                                <Clock3 className="size-5" aria-hidden="true" />
                            </span>
                        </div>
                    </article>
                </section>

                <section className="grid gap-6 xl:grid-cols-2">
                    <article className="bg-card rounded-2xl border p-5 shadow-sm md:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="font-semibold">My courses</h2>
                                <p className="text-muted-foreground mt-1 text-sm">Courses with approved enrollment</p>
                            </div>
                            <Link href="/student/courses" className="text-primary text-sm font-medium hover:underline">
                                Browse courses
                            </Link>
                        </div>

                        {currentCourses.length > 0 ? (
                            <ul className="mt-4 divide-y">
                                {currentCourses.map((course) => (
                                    <li key={course.id} className="flex items-center justify-between gap-3 py-3">
                                        <div>
                                            <p className="font-medium">{course.name}</p>
                                            <p className="text-muted-foreground text-sm">
                                                {course.code} {course.section}
                                                {course.units ? `· ${course.units} units` : ''}
                                            </p>
                                            <p className="text-muted-foreground text-xs">
                                                {[course.yearLevel, course.semester, course.schoolYear].filter(Boolean).join(' · ')}
                                            </p>
                                        </div>
                                        <span className="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-medium text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300">
                                            Enrolled
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <div className="mt-5 rounded-xl border border-dashed p-6 text-center">
                                <p className="font-medium">You’re not enrolled in any courses yet.</p>
                                <Link
                                    href={hasStudentProfile ? '/student/courses' : route('student.profile.edit')}
                                    className="bg-primary text-primary-foreground mt-3 inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium hover:opacity-90"
                                >
                                    Enroll now
                                    <ArrowRight className="size-4" aria-hidden="true" />
                                </Link>
                            </div>
                        )}
                    </article>

                    <article className="bg-card rounded-2xl border p-5 shadow-sm md:p-6">
                        <div className="flex items-start justify-between gap-4">
                            <div>
                                <h2 className="font-semibold">Recent activity</h2>
                                <p className="text-muted-foreground mt-1 text-sm">Your latest enrollment updates</p>
                            </div>
                            <FileText className="text-muted-foreground size-5" aria-hidden="true" />
                        </div>

                        {recentActivities.length > 0 ? (
                            <ul className="mt-4 divide-y">
                                {recentActivities.map((activity) => (
                                    <li key={activity.id} className="flex items-center justify-between gap-4 py-3">
                                        <div>
                                            <p className="font-medium">{activity.courseName}</p>
                                            <p className="text-muted-foreground text-sm">
                                                {activity.courseCode} · {formatDate(activity.createdAt)}
                                            </p>
                                        </div>
                                        <span
                                            className={`shrink-0 rounded-full px-2.5 py-1 text-xs font-medium ${
                                                activity.status === 'Approved'
                                                    ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-300'
                                                    : activity.status === 'Pending'
                                                      ? 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'
                                                      : 'bg-muted text-muted-foreground'
                                            }`}
                                        >
                                            {activity.status}
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        ) : (
                            <p className="text-muted-foreground mt-5 rounded-xl border border-dashed p-6 text-center text-sm">
                                Your enrollment activity will appear here.
                            </p>
                        )}
                    </article>
                </section>
            </main>
        </AppLayout>
    );
}
