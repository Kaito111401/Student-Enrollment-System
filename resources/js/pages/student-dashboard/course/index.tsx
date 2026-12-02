import { useState, type FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle, DialogTrigger } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Course, PaginatedData } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { BookOpen, Search } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Available Courses', href: '/student/courses' },
];

type Props = {
    courses: PaginatedData<Course>;
    activeEnrollments: Record<string, 'Pending' | 'Approved'>;
    availableSchoolYears: string[];
    filters: {
        search: string;
        school_year: string;
        year_level: string;
        semester: string;
    };
    hasStudentProfile: boolean;
};

const yearLevels = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
const semesters = ['1st Semester', '2nd Semester'];

export default function CourseIndex({ courses, activeEnrollments, availableSchoolYears, filters, hasStudentProfile }: Props) {
    const { flash } = usePage<SharedData>().props;
    const [dialogOpen, setDialogOpen] = useState(false);
    const [search, setSearch] = useState(filters.search);
    const [schoolYear, setSchoolYear] = useState(filters.school_year);
    const [yearLevel, setYearLevel] = useState(filters.year_level);
    const [semester, setSemester] = useState(filters.semester);

    function searchCourses(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.get(
            route('student.courses.index'),
            {
                search: search.trim() || undefined,
                school_year: schoolYear || undefined,
                year_level: yearLevel || undefined,
                semester,
            },
            {
                preserveScroll: true,
                onSuccess: () => setDialogOpen(false),
            },
        );
    }

    const hasCourseFilters = Boolean(filters.search || filters.school_year || filters.year_level);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Available Courses" />

            <main className="space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Available Courses</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Browse available courses below, or find one by name or code and filter by year level or school year.
                        </p>
                    </div>

                    <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                        <DialogTrigger asChild>
                            <Button size="lg" className="gap-2 px-6 text-base shadow-md">
                                <Search className="size-4" aria-hidden="true" />
                                Find a Course
                            </Button>
                        </DialogTrigger>
                        <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                            <DialogHeader>
                                <DialogTitle>Find a Course</DialogTitle>
                                <DialogDescription>Search by course name or code, then filter by year level and school year.</DialogDescription>
                            </DialogHeader>

                            <form onSubmit={searchCourses} className="space-y-4">
                                <div className="space-y-2">
                                    <Label htmlFor="course-search">Course name or code</Label>
                                    <Input
                                        id="course-search"
                                        value={search}
                                        onChange={(event) => setSearch(event.target.value)}
                                        placeholder="e.g. BSCS"
                                        maxLength={255}
                                    />
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="course-school-year">School year</Label>
                                    <select
                                        id="course-school-year"
                                        value={schoolYear}
                                        onChange={(event) => setSchoolYear(event.target.value)}
                                        className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                                    >
                                        <option value="">All school years</option>
                                        {availableSchoolYears.map((year) => (
                                            <option key={year} value={year}>
                                                {year}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="course-year-level">Year level</Label>
                                    <select
                                        id="course-year-level"
                                        value={yearLevel}
                                        onChange={(event) => setYearLevel(event.target.value)}
                                        className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                                    >
                                        <option value="">All year levels</option>
                                        {yearLevels.map((level) => (
                                            <option key={level} value={level}>
                                                {level}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="space-y-2">
                                    <Label htmlFor="course-semester">Semester</Label>
                                    <select
                                        id="course-semester"
                                        value={semester}
                                        onChange={(event) => setSemester(event.target.value)}
                                        required
                                        className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                                    >
                                        <option value="" disabled>
                                            Select semester
                                        </option>
                                        {semesters.map((term) => (
                                            <option key={term} value={term}>
                                                {term}
                                            </option>
                                        ))}
                                    </select>
                                </div>

                                <div className="flex justify-end pt-2">
                                    <Button type="submit">Search courses</Button>
                                </div>
                            </form>
                        </DialogContent>
                    </Dialog>
                </header>

                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}
                {flash.error && <p className="bg-destructive/10 text-destructive rounded-lg p-3 text-sm">{flash.error}</p>}

                {!hasStudentProfile && (
                    <div className="border-primary/20 bg-primary/5 rounded-xl border p-4 text-sm">
                        <p className="font-medium">Set up your student profile before enrolling.</p>
                        <Link href={route('student.profile.edit')} className="text-primary mt-2 inline-block font-medium underline">
                            Complete student profile
                        </Link>
                    </div>
                )}

                {courses.data.length ? (
                    <section className="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                        {courses.data.map((course) => {
                            const status = filters.semester ? activeEnrollments[`${course.id}:${filters.semester}`] : undefined;
                            const enrollParams = filters.semester ? { course: course.id, semester: filters.semester } : { course: course.id };

                            return (
                                <article key={course.id} className="bg-card flex flex-col rounded-2xl border p-5 shadow-sm">
                                    <div className="flex items-start gap-3">
                                        <span className="bg-primary/10 text-primary grid size-10 shrink-0 place-items-center rounded-xl">
                                            <BookOpen className="size-5" aria-hidden="true" />
                                        </span>
                                        <div>
                                            <p className="text-muted-foreground text-sm font-medium">
                                                {course.course_code} {course.section}
                                            </p>
                                            <h2 className="mt-1 font-semibold">{course.course_name}</h2>
                                            <p className="text-muted-foreground mt-1 text-xs">
                                                {[course.year_level, filters.semester, course.school_year].filter(Boolean).join(' · ')}
                                            </p>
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
                                            <Button size="sm" asChild>
                                                <Link href={route('student.courses.enroll.create', enrollParams)}>Enroll now</Link>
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
                    <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center">
                        {hasCourseFilters ? 'No courses matched your selection.' : 'There are no courses available yet.'}
                    </p>
                )}

                {courses.last_page > 1 && (
                    <nav className="flex items-center justify-between" aria-label="Course pages">
                        {courses.current_page > 1 ? (
                            <Link
                                href={route('student.courses.index', {
                                    ...filters,
                                    page: courses.current_page - 1,
                                })}
                                className="text-primary text-sm font-medium hover:underline"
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
                                href={route('student.courses.index', {
                                    ...filters,
                                    page: courses.current_page + 1,
                                })}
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
