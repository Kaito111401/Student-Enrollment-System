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
    semester: string;
};

export default function EnrollmentCreate({ course, semester }: Props) {
    const isFirstYear = course.year_level === '1st Year';
    const { data, setData, post, processing, errors } = useForm({
        semester,
        student_type: '',
        document_1: null as File | null,
        document_2: null as File | null,
        document_3: null as File | null,
        picture_2x2: null as File | null,
    });

    const isFreshman = data.student_type === 'Freshman';
    const isTransferee = data.student_type === 'Transferee';
    const academicDocuments = isTransferee
        ? [
              { field: 'document_1' as const, label: 'Official Transcript of Records (TOR) / Certified Copy of Grades' },
              { field: 'document_2' as const, label: 'Honorable Dismissal / Certificate of Transfer Credentials' },
              { field: 'document_3' as const, label: 'Certificate of Good Moral Character' },
          ]
        : [
              { field: 'document_1' as const, label: 'Form 137 / Grade 12 Report Card' },
              { field: 'document_2' as const, label: 'PSA Birth Certificate' },
              { field: 'document_3' as const, label: 'Certificate of Good Moral Character' },
          ];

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
                        {course.course_code} {course.section} · {course.units} units
                    </p>
                    <p className="text-muted-foreground mt-1 text-sm">
                        {course.year_level} · {course.school_year}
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
                        <Label htmlFor="semester">Semester</Label>
                        <select
                            id="semester"
                            value={data.semester}
                            onChange={(event) => setData('semester', event.target.value)}
                            required
                            className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                        >
                            <option value="" disabled>
                                Select semester
                            </option>
                            <option value="1st Semester">1st Semester</option>
                            <option value="2nd Semester">2nd Semester</option>
                        </select>
                        {errors.semester && <p className="text-destructive text-sm">{errors.semester}</p>}
                    </div>

                    <div className="space-y-5">
                        <h2 className="font-semibold">Required Documents</h2>

                        <div className="space-y-2">
                            <Label htmlFor="student_type">{isFirstYear ? 'Enrollment category' : 'Student type'}</Label>
                            <select
                                id="student_type"
                                value={data.student_type}
                                onChange={(event) => {
                                    setData('student_type', event.target.value);
                                    setData('document_1', null);
                                    setData('document_2', null);
                                    setData('document_3', null);
                                }}
                                required
                                className="border-input bg-background h-9 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="">{isFirstYear ? 'Select an enrollment category' : 'Select student type'}</option>
                                {isFirstYear ? (
                                    <>
                                        <option value="Freshman">Freshman</option>
                                        <option value="Transferee">Transferee</option>
                                    </>
                                ) : (
                                    <option value="Transferee">Transferee</option>
                                )}
                                {!isFirstYear && <option value="Continuing">Continuing</option>}
                            </select>
                            {errors.student_type && <p className="text-destructive text-sm">{errors.student_type}</p>}
                        </div>

                        {(isFreshman || isTransferee) &&
                            academicDocuments.map(({ field, label }) => (
                                <div key={field} className="space-y-2">
                                    <Label htmlFor={field}>{label}</Label>
                                    <Input
                                        id={field}
                                        type="file"
                                        accept=".pdf,application/pdf"
                                        onChange={(event) => setData(field, event.target.files?.[0] ?? null)}
                                        required
                                    />
                                    {errors[field] && <p className="text-destructive text-sm">{errors[field]}</p>}
                                </div>
                            ))}

                        {!isFirstYear && data.student_type === 'Continuing' && (
                            <p className="rounded-lg border border-emerald-300/70 bg-emerald-50/70 px-4 py-3 text-sm text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100">
                                As a continuing student, you do not need to upload academic documents. The college can handle those records. A 2x2
                                picture is still required.
                            </p>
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

                    <div className="flex gap-3 border-t pt-5">
                        <Button type="submit" disabled={processing}>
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
