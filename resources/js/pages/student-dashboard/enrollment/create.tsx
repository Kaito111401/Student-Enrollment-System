import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import type { Course } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Available Courses', href: '/student/courses' },
    { title: 'Enrollment', href: '#' },
];

type Props = {
    course: Course;
};

export default function EnrollmentCreate({ course }: Props) {
    const { data, setData, post, processing, errors } = useForm({
        year_level: '',
        document_1: null as File | null,
        document_2: null as File | null,
        document_3: null as File | null,
        picture_2x2: null as File | null,
    });

    const isFirstYear = data.year_level === '1st Year';

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post(route('student.courses.enroll', course.id));
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Enroll in ${course.course_name}`} />

            <main className="space-y-6 p-4 md:p-8">
                <header>
                    <h1 className="text-2xl font-semibold tracking-tight">Enroll in {course.course_name}</h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        {course.course_code} · {course.units} units
                    </p>
                </header>

                <p
                    role="note"
                    className="max-w-2xl rounded-lg border border-amber-300/70 bg-amber-50/70 px-4 py-3 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/40 dark:text-amber-100"
                >
                    <span className="font-semibold">Required documents must be PDF files. Your 2x2 picture must be JPG, JPEG, or PNG.</span> Maximum
                    size: 10 MB per upload.
                </p>

                <form onSubmit={submit} className="bg-card max-w-2xl space-y-6 rounded-2xl border p-6 shadow-sm">
                    <div className="space-y-2">
                        <Label htmlFor="year_level">Year Level</Label>
                        <select
                            id="year_level"
                            value={data.year_level}
                            onChange={(event) => {
                                const yearLevel = event.target.value;
                                setData('year_level', yearLevel);
                                if (yearLevel !== '1st Year') {
                                    setData('document_3', null);
                                }
                            }}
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

                    {data.year_level && (
                        <div className="space-y-5">
                            <h2 className="font-semibold">Required Documents</h2>

                            {isFirstYear && (
                                <div className="space-y-2">
                                    <Label htmlFor="document_1">Form 137 / Senior High Report Card</Label>
                                    <Input
                                        id="document_1"
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        onChange={(event) => setData('document_1', event.target.files?.[0] ?? null)}
                                        required
                                    />
                                    {errors.document_1 && <p className="text-destructive text-sm">{errors.document_1}</p>}
                                </div>
                            )}

                            <div className="space-y-2">
                                <Label htmlFor={isFirstYear ? 'document_2' : 'document_1'}>{isFirstYear ? 'Birth Certificate' : 'Document 1'}</Label>
                                <Input
                                    id={isFirstYear ? 'document_2' : 'document_1'}
                                    type="file"
                                    accept=".pdf,application/pdf"
                                    onChange={(event) =>
                                        isFirstYear
                                            ? setData('document_2', event.target.files?.[0] ?? null)
                                            : setData('document_1', event.target.files?.[0] ?? null)
                                    }
                                    required
                                />
                                {errors.document_1 && !isFirstYear && <p className="text-destructive text-sm">{errors.document_1}</p>}
                                {errors.document_2 && isFirstYear && <p className="text-destructive text-sm">{errors.document_2}</p>}
                            </div>

                            {isFirstYear ? (
                                <div className="space-y-2">
                                    <Label htmlFor="document_3">Document 3</Label>
                                    <Input
                                        id="document_3"
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        onChange={(event) => setData('document_3', event.target.files?.[0] ?? null)}
                                        required
                                    />
                                    {errors.document_3 && <p className="text-destructive text-sm">{errors.document_3}</p>}
                                </div>
                            ) : (
                                <div className="space-y-2">
                                    <Label htmlFor="document_2">Document 2</Label>
                                    <Input
                                        id="document_2"
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        onChange={(event) => setData('document_2', event.target.files?.[0] ?? null)}
                                        required
                                    />
                                    {errors.document_2 && <p className="text-destructive text-sm">{errors.document_2}</p>}
                                </div>
                            )}

                            <div className="space-y-2">
                                <Label htmlFor="picture_2x2">2x2 Picture (JPG, JPEG, or PNG)</Label>
                                <Input
                                    id="picture_2x2"
                                    type="file"
                                    accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                                    onChange={(event) => setData('picture_2x2', event.target.files?.[0] ?? null)}
                                    required
                                />
                                {errors.picture_2x2 && <p className="text-destructive text-sm">{errors.picture_2x2}</p>}
                            </div>
                        </div>
                    )}

                    <div className="flex gap-3 border-t pt-5">
                        <Button type="submit" disabled={!data.year_level || processing}>
                            Submit Enrollment
                        </Button>
                        <Button type="button" variant="outline" asChild>
                            <Link href={route('student.courses.index')}>Cancel</Link>
                        </Button>
                    </div>
                </form>
            </main>
        </AppLayout>
    );
}
