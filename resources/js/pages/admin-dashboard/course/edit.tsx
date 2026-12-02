import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Course } from '@/types/models';

type Props = {
    course: Course;
};

export default function EditCourse({ course }: Props) {
    const { data, setData, put, errors, processing } = useForm({
        course_code: course.course_code,
        course_name: course.course_name,
        course_description: course.course_description ?? '',
        units: String(course.units),
        year_level: course.year_level ?? '',
        school_year: course.school_year ?? '',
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
                    <h1 className="text-2xl font-semibold tracking-tight">Edit Course</h1>

                    <p className="text-muted-foreground text-sm">Update the details of this course.</p>
                </div>

                <div className="bg-card text-card-foreground max-w-2xl rounded-2xl border p-6 shadow-sm">
                    <form onSubmit={submit} className="space-y-6">
                        {/* Course Code */}
                        <div className="space-y-2">
                            <Label htmlFor="course_code">Course Code</Label>

                            <Input
                                id="course_code"
                                value={data.course_code}
                                onChange={(event) => setData('course_code', event.target.value)}
                                required
                            />

                            {errors.course_code && <p className="text-destructive text-sm">{errors.course_code}</p>}
                        </div>

                        {/* Course Name */}
                        <div className="space-y-2">
                            <Label htmlFor="course_name">Course Name</Label>

                            <Input
                                id="course_name"
                                value={data.course_name}
                                onChange={(event) => setData('course_name', event.target.value)}
                                required
                            />

                            {errors.course_name && <p className="text-destructive text-sm">{errors.course_name}</p>}
                        </div>

                        {/* Description */}
                        <div className="space-y-2">
                            <Label htmlFor="course_description">Course Description</Label>

                            <Textarea
                                id="course_description"
                                value={data.course_description}
                                onChange={(event) => setData('course_description', event.target.value)}
                                rows={4}
                                required
                            />

                            {errors.course_description && <p className="text-destructive text-sm">{errors.course_description}</p>}
                        </div>

                        {/* Units */}
                        <div className="space-y-2">
                            <Label htmlFor="units">Units</Label>

                            <Input
                                id="units"
                                type="text"
                                inputMode="numeric"
                                maxLength={2}
                                value={data.units}
                                onChange={(event) => setData('units', event.target.value.replace(/\D/g, '').slice(0, 2))}
                                required
                            />

                            {errors.units && <p className="text-destructive text-sm">{errors.units}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="year_level">Year Level</Label>
                            <select
                                id="year_level"
                                value={data.year_level}
                                onChange={(event) => setData('year_level', event.target.value)}
                                required
                                className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="" disabled>
                                    Select year level
                                </option>
                                <option value="1st Year">1st Year</option>
                                <option value="2nd Year">2nd Year</option>
                                <option value="3rd Year">3rd Year</option>
                                <option value="4th Year">4th Year</option>
                            </select>
                            {errors.year_level && <p className="text-destructive text-sm">{errors.year_level}</p>}
                        </div>

                        <div className="space-y-2">
                            <Label htmlFor="school_year">School Year</Label>
                            <Input
                                id="school_year"
                                value={data.school_year}
                                onChange={(event) => setData('school_year', event.target.value)}
                                placeholder="2026-2027"
                                pattern="[0-9]{4}-[0-9]{4}"
                                maxLength={9}
                                required
                            />
                            {errors.school_year && <p className="text-destructive text-sm">{errors.school_year}</p>}
                        </div>

                        <p className="text-muted-foreground text-sm">
                            Current section: {course.section ?? 'not assigned'}. It will be reassigned automatically if the course, year level, or
                            school year changes.
                        </p>

                        {/* Actions */}
                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="outline" asChild>
                                <Link href={route('courses.index')}>Cancel</Link>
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
