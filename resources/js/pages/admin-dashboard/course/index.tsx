
import { Head, Link, router } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

import { Button } from '@/components/ui/button';
import type { Course, PaginatedData } from '@/types/models';

import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';


type Props = {
    courses: Course[];
};

function paginationlabel(label: string): string {
    return label.replace(/\s+/g, '-').toLowerCase();
}

export default function CourseIndex({ courses }: Props) {

    // Delete a course
    function deleteCourse(course: Course) {
        if (
            !window.confirm(
                `Are you sure you want to delete ${course.course_name}?`,
            )
        ) {
            return;
        }

        router.delete(route('courses.destroy', course.id));
    }

    return (
        <AppLayout>
            <Head title="Course Management" />

            <div className="w-full space-y-6 p-6">

                {/* Header */}
                <div className="flex items-center justify-between">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Courses
                        </h1>

                        <p className="text-sm text-muted-foreground">
                            Manage the courses offered by the school.
                        </p>
                    </div>

                    <Button asChild>
                        <Link href={route('courses.create')}>
                            Add Course
                        </Link>
                    </Button>
                </div>

                {/* Courses Table */}
                <div className="w-full min-w-0 overflow-hidden rounded-2xl border bg-card text-card-foreground shadow-sm">
                    <Table className="w-full table-fixed">
                        <TableHeader>
                            <TableRow>
                                <TableHead className="w-[14%]">Course Code</TableHead>
                                <TableHead className="w-[20%]">Course Name</TableHead>
                                <TableHead className="w-[46%]">Description</TableHead>
                                <TableHead className="w-[8%]">Units</TableHead>
                                <TableHead className="w-[12%] text-right">
                                    Actions
                                </TableHead>
                            </TableRow>
                        </TableHeader>

                        <TableBody>
                            {courses.length > 0 ? (
                                courses.map((course) => (
                                    <TableRow key={course.id}>
                                        <TableCell className="break-words">
                                            {course.course_code}
                                        </TableCell>

                                        <TableCell className="break-words">
                                            {course.course_name}
                                        </TableCell>

                                        <TableCell className="whitespace-normal break-words">
                                            {course.course_description}
                                        </TableCell>

                                        <TableCell>{course.units}</TableCell>

                                        <TableCell>
                                            <div className="flex flex-wrap justify-end gap-2">
                                                <Button
                                                    variant="outline"
                                                    size="sm"
                                                    asChild
                                                >
                                                    <Link href={route('courses.edit', course.id)}>
                                                        Edit
                                                    </Link>
                                                </Button>

                                                <Button
                                                    variant="destructive"
                                                    size="sm"
                                                    onClick={() => deleteCourse(course)}
                                                >
                                                    Delete
                                                </Button>
                                            </div>
                                        </TableCell>
                                    </TableRow>
                                ))
                            ) : (
                                <TableRow>
                                    <TableCell
                                        colSpan={5}
                                        className="h-24 text-center text-muted-foreground"
                                    >
                                        No courses found.
                                    </TableCell>
                                </TableRow>
                            )}
                        </TableBody>
                    </Table>
                </div>
            </div>
        </AppLayout>
    );
}
