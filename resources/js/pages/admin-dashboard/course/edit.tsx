
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import AppLayout from '@/layouts/app-layout';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Course, PaginatedData } from '@/types/models';

type Props = {
    course: Course;
};

function paginationlabel(label: string): string {
    return label.replace(/\s+/g, '-').toLowerCase();
}

export default function EditCourse({ course }: Props) {
    const { data, setData, put, errors, processing } = useForm({
        course_code: course.course_code,
        course_name: course.course_name,
        course_description: course.course_description ?? '',
        units: String(course.units),
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();

        put(route('courses.update', course.id));
    }

    return (
        <AppLayout>
            <Head title="Edit Course" />

            <div className="w-full min-w-0 space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Edit Course
                    </h1>

                    <p className="text-sm text-muted-foreground">
                        Update the details of this course.
                    </p>
                </div>

                <div className="max-w-2xl rounded-2xl border bg-card p-6 text-card-foreground shadow-sm">
                    <form onSubmit={submit} className="space-y-6">
                        {/* Course Code */}
                        <div className="space-y-2">
                            <Label htmlFor="course_code">
                                Course Code
                            </Label>

                            <Input
                                id="course_code"
                                value={data.course_code}
                                onChange={(event) =>
                                    setData('course_code', event.target.value)
                                }
                                required
                            />

                            {errors.course_code && (
                                <p className="text-sm text-destructive">
                                    {errors.course_code}
                                </p>
                            )}
                        </div>

                        {/* Course Name */}
                        <div className="space-y-2">
                            <Label htmlFor="course_name">
                                Course Name
                            </Label>

                            <Input
                                id="course_name"
                                value={data.course_name}
                                onChange={(event) =>
                                    setData('course_name', event.target.value)
                                }
                                required
                            />

                            {errors.course_name && (
                                <p className="text-sm text-destructive">
                                    {errors.course_name}
                                </p>
                            )}
                        </div>

                        {/* Description */}
                        <div className="space-y-2">
                            <Label htmlFor="course_description">
                                Course Description
                            </Label>

                            <Textarea
                                id="course_description"
                                value={data.course_description}
                                onChange={(event) =>
                                    setData(
                                        'course_description',
                                        event.target.value,
                                    )
                                }
                                rows={4}
                                required
                            />

                            {errors.course_description && (
                                <p className="text-sm text-destructive">
                                    {errors.course_description}
                                </p>
                            )}
                        </div>

                        {/* Units */}
                        <div className="space-y-2">
                            <Label htmlFor="units">Units</Label>

                            <Input
                                id="units"
                                type="number"
                                min="1"
                                step="1"
                                value={data.units}
                                onChange={(event) =>
                                    setData('units', event.target.value)
                                }
                                required
                            />

                            {errors.units && (
                                <p className="text-sm text-destructive">
                                    {errors.units}
                                </p>
                            )}
                        </div>

                        {/* Actions */}
                        <div className="flex justify-end gap-3">
                            <Button
                                type="button"
                                variant="outline"
                                asChild
                            >
                                <Link href={route('courses.index')}>
                                    Cancel
                                </Link>
                            </Button>

                            <Button type="submit" disabled={processing}>
                                {processing ? 'Updating...' : 'Update Course'}
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
