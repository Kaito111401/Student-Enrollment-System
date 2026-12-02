import AppLayout from '@/layouts/app-layout';
import { Head, Link, router } from '@inertiajs/react';

import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import { DataTable } from '@/components/ui/data-table';
import type { Course, PaginatedData } from '@/types/models';
import type { LegacyColumnDef } from '@tanstack/react-table/legacy';

type Props = {
    courses: PaginatedData<Course>;
};

export default function CourseIndex({ courses }: Props) {
    // Delete a course
    function deleteCourse(course: Course) {
        if (!window.confirm(`Are you sure you want to delete ${course.course_name}?`)) {
            return;
        }

        router.delete(route('courses.destroy', course.id));
    }

    const columns: LegacyColumnDef<Course, unknown>[] = [
        { accessorKey: 'course_code', header: 'Course Code' },
        { accessorKey: 'course_name', header: 'Course Name' },
        { accessorKey: 'year_level', header: 'Year Level' },
        { accessorKey: 'section', header: 'Section' },
        { accessorKey: 'school_year', header: 'School Year' },
        { accessorKey: 'course_description', header: 'Description' },
        { accessorKey: 'units', header: 'Units' },
        {
            id: 'actions',
            header: 'Actions',
            enableGlobalFilter: false,
            cell: ({ row }) => {
                const course = row.original;

                return (
                    <div className="flex flex-wrap justify-end gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <Link href={route('courses.edit', course.id)}>Edit</Link>
                        </Button>
                        <Button variant="destructive" size="sm" onClick={() => deleteCourse(course)}>
                            Delete
                        </Button>
                    </div>
                );
            },
        },
    ];

    return (
        <AppLayout>
            <Head title="Course Management" />

            <div className="w-full space-y-6 p-6">
                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Courses</h1>

                        <p className="text-muted-foreground text-sm">Manage the courses offered by the school.</p>
                    </div>

                    <Button asChild>
                        <Link href={route('courses.create')}>Add Course</Link>
                    </Button>
                </div>

                <DataTable columns={columns} data={courses.data} searchPlaceholder="Search courses..." emptyMessage="No courses found." />
                <PaginationControls pagination={courses} />
            </div>
        </AppLayout>
    );
}
