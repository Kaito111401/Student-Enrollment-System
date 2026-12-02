import { FormEvent } from 'react';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Enrollment } from '@/types/models';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';

type DocumentInfo = {
    field: 'document_1' | 'document_2' | 'document_3' | 'picture_2x2';
    label: string;
    url: string;
    filename: string;
    isImage: boolean;
};

type Props = {
    enrollment: Enrollment;
    documents: DocumentInfo[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'My Enrollments', href: '/student/enrollments' },
    { title: 'Enrollment Status', href: '#' },
];

export default function EnrollmentShow({ enrollment, documents }: Props) {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors } = useForm({
        document_1: null as File | null,
        document_2: null as File | null,
        document_3: null as File | null,
        picture_2x2: null as File | null,
    });
    const canManageDocuments = enrollment.enrollment_status === 'Pending';
    const hasReplacement = Boolean(data.document_1 || data.document_2 || data.document_3 || data.picture_2x2);
    const firstYearDocuments = enrollment.year_level === '1st Year';
    const isTransferee = enrollment.student_type === 'Transferee';
    const isContinuing = enrollment.student_type === 'Continuing';
    const documentsToReplace: { field: 'document_1' | 'document_2' | 'document_3' | 'picture_2x2'; label: string }[] = isContinuing
        ? [{ field: 'picture_2x2', label: '2x2 Picture' }]
        : isTransferee
          ? [
                { field: 'document_1', label: 'Official Transcript of Records (TOR) / Certified Copy of Grades' },
                { field: 'document_2', label: 'Honorable Dismissal / Certificate of Transfer Credentials' },
                { field: 'document_3', label: 'Certificate of Good Moral Character' },
                { field: 'picture_2x2', label: '2x2 Picture' },
            ]
          : firstYearDocuments
            ? [
                  { field: 'document_1', label: 'Form 137 / Grade 12 Report Card' },
                  { field: 'document_2', label: 'PSA Birth Certificate' },
                  { field: 'document_3', label: 'Certificate of Good Moral Character' },
                  { field: 'picture_2x2', label: '2x2 Picture' },
              ]
            : [
                  { field: 'document_1', label: 'Document 1' },
                  { field: 'document_2', label: 'Document 2' },
                  { field: 'picture_2x2', label: '2x2 Picture' },
              ];

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post(route('student.enrollments.documents.update', enrollment.id), {
            forceFormData: true,
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Enrollment Status" />

            <main className="space-y-6 p-4 md:p-8">
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Enrollment Status</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {enrollment.course?.course_code} {enrollment.course?.section} · {enrollment.course?.course_name}
                        </p>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {[enrollment.year_level, enrollment.semester, enrollment.course?.school_year].filter(Boolean).join(' · ')}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={route('student.enrollments.index')}>Back to My Enrollments</Link>
                    </Button>
                </header>

                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}

                <section className="grid gap-6 lg:grid-cols-[minmax(0,0.65fr)_minmax(0,1.35fr)]">
                    <article className="bg-card space-y-5 rounded-2xl border p-5 shadow-sm">
                        <div>
                            <h2 className="font-semibold">Request details</h2>
                            <dl className="mt-4 space-y-3">
                                <div className="flex justify-between gap-3 border-b pb-3">
                                    <dt className="text-muted-foreground text-sm">Status</dt>
                                    <dd className="text-sm font-medium">
                                        {enrollment.enrollment_status === 'Cancelled' ? 'Declined' : enrollment.enrollment_status}
                                    </dd>
                                </div>
                                <div className="flex justify-between gap-3 border-b pb-3">
                                    <dt className="text-muted-foreground text-sm">Year level</dt>
                                    <dd className="text-sm font-medium">{enrollment.year_level || '-'}</dd>
                                </div>
                                {enrollment.student_type && (
                                    <div className="flex justify-between gap-3 border-b pb-3">
                                        <dt className="text-muted-foreground text-sm">Student type</dt>
                                        <dd className="text-sm font-medium">{enrollment.student_type}</dd>
                                    </div>
                                )}
                                <div className="flex justify-between gap-3 border-b pb-3">
                                    <dt className="text-muted-foreground text-sm">Requested</dt>
                                    <dd className="text-sm font-medium">
                                        {new Intl.DateTimeFormat('en', { dateStyle: 'medium' }).format(new Date(enrollment.enrollment_date))}
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {enrollment.review_note && (
                            <div className="rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-900 dark:bg-amber-950/50 dark:text-amber-100">
                                <p className="font-semibold">Document changes requested</p>
                                <p className="mt-1 whitespace-pre-wrap">{enrollment.review_note}</p>
                            </div>
                        )}
                    </article>

                    <article className="space-y-4">
                        <h2 className="font-semibold">Your uploaded documents</h2>
                        {documents.length === 0 ? (
                            <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                                No documents are available for this enrollment.
                            </p>
                        ) : (
                            documents.map((document) => (
                                <section key={document.filename} className="bg-card overflow-hidden rounded-2xl border shadow-sm">
                                    <div className="flex items-center justify-between gap-3 border-b px-4 py-3">
                                        <p className="text-sm font-medium">{document.label}</p>
                                        {canManageDocuments && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="destructive"
                                                onClick={() => {
                                                    if (window.confirm(`Remove your current ${document.label}?`)) {
                                                        router.delete(
                                                            route('student.enrollments.documents.remove', {
                                                                enrollment: enrollment.id,
                                                                document: document.field,
                                                            }),
                                                            { preserveScroll: true },
                                                        );
                                                    }
                                                }}
                                            >
                                                Remove upload
                                            </Button>
                                        )}
                                    </div>
                                    {document.isImage ? (
                                        <img
                                            src={document.url}
                                            alt={document.label}
                                            className="mx-auto max-h-[420px] max-w-full object-contain p-4"
                                        />
                                    ) : (
                                        <iframe src={document.url} title={document.label} className="h-[420px] w-full border-0 bg-white" />
                                    )}
                                </section>
                            ))
                        )}
                    </article>
                </section>

                {canManageDocuments && (
                    <section className="border-primary/20 bg-card max-w-3xl space-y-5 rounded-2xl border p-5 shadow-sm">
                        <div>
                            <h2 className="font-semibold">{enrollment.review_note ? 'Update requested documents' : 'Manage your documents'}</h2>
                            <p className="text-muted-foreground mt-1 text-sm">
                                {isContinuing
                                    ? 'As a continuing student, academic documents are handled by the college. You can replace your required 2x2 picture here.'
                                    : 'Upload at least one PDF document or replace your 2x2 picture (JPG, JPEG, or PNG). Any upload you leave empty will stay unchanged. You can also remove an existing upload above.'}
                            </p>
                        </div>

                        <form onSubmit={submit} className="space-y-5">
                            {documentsToReplace.map(({ field, label }) => {
                                return (
                                    <div key={field} className="space-y-2">
                                        <Label htmlFor={`replacement_${field}`}>{label}</Label>
                                        <Input
                                            id={`replacement_${field}`}
                                            type="file"
                                            accept={field === 'picture_2x2' ? '.jpg,.jpeg,.png,image/jpeg,image/png' : '.pdf,application/pdf'}
                                            onChange={(event) => setData(field, event.target.files?.[0] ?? null)}
                                        />
                                        {errors[field] && <p className="text-destructive text-sm">{errors[field]}</p>}
                                    </div>
                                );
                            })}

                            <Button type="submit" disabled={!hasReplacement || processing}>
                                {processing ? 'Submitting...' : 'Resubmit uploads'}
                            </Button>
                        </form>
                    </section>
                )}
            </main>
        </AppLayout>
    );
}
