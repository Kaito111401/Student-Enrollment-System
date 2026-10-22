
import { Head, Link, router, useForm } from '@inertiajs/react';
import AppLayout from '@/layouts/app-layout';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

export default function CreateCourse() {
    const { data, setData, errors, processing } = useForm({
        course_code: '',
        course_name: '',
        course_description: '',
        units: '3',
    });

    function submit(event: React.FormEvent<HTMLFormElement>) {
        event.preventDefault();

        router.post(route('courses.store'), {
            ...data,
            units: Number(data.units),
        });
    }

    return (
        <AppLayout>
            <Head title="Add Course" />

            <div className="w-full min-w-0 space-y-6 p-6">
                {/* Header */}
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Add Course
                    </h1>

                    <p className="text-sm text-muted-foreground">
                        Enter the details of the new course.
                    </p>
                </div>

                {/* Form */}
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
                                placeholder="e.g. BSCS-101"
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
                                placeholder="Enter course name"
                                required
                            />

                            {errors.course_name && (
                                <p className="text-sm text-destructive">
                                    {errors.course_name}
                                </p>
                            )}
                        </div>

                        {/* Course Description */}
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
                                placeholder="Describe the course"
                                required
                                rows={4}
                            />

                            {errors.course_description && (
                                <p className="text-sm text-destructive">
                                    {errors.course_description}
                                </p>
                            )}
                        </div>

                        {/* Units */}
                        <div className="space-y-2">
                            <Label htmlFor="units">
                                Units
                            </Label>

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

                        {/* Buttons */}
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
                                {processing ? 'Saving...' : 'Save Course'}
                            </Button>
                        </div>

                    </form>
                </div>
            </div>
        </AppLayout>
    );
}
