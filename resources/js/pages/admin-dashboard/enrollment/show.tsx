import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Enrollment } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { useState, type FormEvent } from 'react';

type DocumentInfo = {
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
    { title: 'Dashboard', href: '/admin/dashboard' },
    { title: 'Enrollments', href: '/enrollments' },
    { title: 'Enrollment Details', href: '#' },
];

const countryNames = new Intl.DisplayNames(['en'], { type: 'region' });

export default function EnrollmentShow({ enrollment, documents }: Props) {
    const { flash } = usePage<SharedData>().props;
    const student = enrollment.student;
    const profile = [
        ['Name', student ? `${student.student_firstname} ${student.student_middlename ?? ''} ${student.student_lastname}`.replace(/\s+/g, ' ') : '-'],
        ['Email', student?.student_email],
        ['Phone', student?.student_phone],
        ['Gender', student?.student_gender],
        ['Birthdate', student?.student_birthdate],
        ['Place of Birth', student?.student_place_of_birth],
        ['Nationality', student?.student_nationality ? countryNames.of(student.student_nationality) : undefined],
        ['Second Nationality', student?.student_second_nationality ? countryNames.of(student.student_second_nationality) : undefined],
        ['Religion', student?.student_religion],
        [
            'Address',
            student
                ? [
                      student.student_address,
                      student.student_barangay,
                      student.student_city,
                      student.student_province,
                      student.student_region,
                      student.student_postal_code,
                  ]
                      .filter(Boolean)
                      .join(', ')
                : undefined,
        ],
        ['Guardian', student?.student_guardian_name],
        ['Guardian Phone', student?.student_guardian_phone],
        ['Guardian Address', student?.student_guardian_address],
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Enrollment Details" />

            <main className="space-y-6 p-4 md:p-8">
                <div className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Enrollment #{enrollment.id}</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {enrollment.course?.course_code} {enrollment.course?.section} · {enrollment.course?.course_name}
                        </p>
                        <p className="text-muted-foreground mt-1 text-sm">
                            {[enrollment.year_level, enrollment.semester, enrollment.course?.school_year].filter(Boolean).join(' · ')}
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={route('enrollments.index', { status: 'All' })}>Back to Enrollments</Link>
                    </Button>
                </div>

                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}

                <section className="grid gap-6 lg:grid-cols-[minmax(0,0.75fr)_minmax(0,1.25fr)]">
                    <article className="bg-card rounded-2xl border p-5 shadow-sm">
                        <h2 className="font-semibold">Student Profile</h2>
                        <dl className="mt-4 space-y-3">
                            {profile.map(([label, value]) => (
                                <div key={label} className="grid gap-1 border-b pb-3 sm:grid-cols-[140px_1fr]">
                                    <dt className="text-muted-foreground text-sm">{label}</dt>
                                    <dd className="text-sm font-medium">{value || '-'}</dd>
                                </div>
                            ))}
                        </dl>

                        <div className="bg-muted/50 mt-5 grid gap-3 rounded-xl p-4 sm:grid-cols-2">
                            <div>
                                <p className="text-muted-foreground text-xs">Year Level</p>
                                <p className="mt-1 text-sm font-medium">{enrollment.year_level || '-'}</p>
                            </div>
                            {enrollment.student_type && (
                                <div>
                                    <p className="text-muted-foreground text-xs">Student Type</p>
                                    <p className="mt-1 text-sm font-medium">{enrollment.student_type}</p>
                                </div>
                            )}
                            <div>
                                <p className="text-muted-foreground text-xs">Status</p>
                                <p className="mt-1 text-sm font-medium">
                                    {enrollment.enrollment_status === 'Cancelled' ? 'Declined' : enrollment.enrollment_status}
                                </p>
                            </div>
                            <div>
                                <p className="text-muted-foreground text-xs">Enrollment Date</p>
                                <p className="mt-1 text-sm font-medium">{new Date(enrollment.enrollment_date).toLocaleDateString()}</p>
                            </div>
                        </div>
                    </article>

                    <article className="space-y-5">
                        <h2 className="font-semibold">Uploaded Documents</h2>
                        {documents.length === 0 ? (
                            <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                                No documents were uploaded.
                            </p>
                        ) : (
                            documents.map((document) => (
                                <section key={document.filename} className="bg-card overflow-hidden rounded-2xl border shadow-sm">
                                    <div className="flex items-center justify-between gap-3 border-b px-4 py-3">
                                        <div>
                                            <p className="font-medium">{document.label}</p>
                                            <p className="text-muted-foreground text-xs">{document.filename}</p>
                                        </div>
                                        <Button size="sm" variant="outline" asChild>
                                            <a href={document.url} target="_blank" rel="noreferrer">
                                                Open document
                                            </a>
                                        </Button>
                                    </div>
                                    {document.isImage ? (
                                        <img
                                            src={document.url}
                                            alt={document.label}
                                            className="mx-auto max-h-[520px] max-w-full object-contain p-4"
                                        />
                                    ) : (
                                        <iframe src={document.url} title={document.label} className="h-[520px] w-full border-0 bg-white" />
                                    )}
                                </section>
                            ))
                        )}
                    </article>
                </section>

                <EnrollmentReviewActions enrollment={enrollment} />
            </main>
        </AppLayout>
    );
}

function EnrollmentReviewActions({ enrollment }: { enrollment: Enrollment }) {
    const [requestingChanges, setRequestingChanges] = useState(false);
    const [processing, setProcessing] = useState(false);
    const [noteError, setNoteError] = useState<string | null>(null);
    const [note, setNote] = useState(enrollment.review_note ?? '');
    const isPending = enrollment.enrollment_status === 'Pending';

    function review(action: 'approve' | 'decline' | 'request_changes') {
        setNoteError(null);
        router.post(
            route('enrollments.review', enrollment.id),
            { action, note },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => {
                    if (errors.note) {
                        setNoteError(errors.note);
                    }
                },
                onSuccess: () => setRequestingChanges(false),
            },
        );
    }

    function submitModificationRequest(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        review('request_changes');
    }

    return (
        <section className="bg-card max-w-3xl space-y-4 rounded-2xl border p-5 shadow-sm">
            <div>
                <h2 className="font-semibold">Enrollment review</h2>
                <p className="text-muted-foreground mt-1 text-sm">
                    {isPending ? 'Choose an action for this pending enrollment.' : 'This enrollment has already been reviewed.'}
                </p>
            </div>

            {isPending && (
                <>
                    <div className="flex flex-wrap gap-2">
                        <Button disabled={processing} onClick={() => review('approve')}>
                            Accept
                        </Button>
                        <Button variant="destructive" disabled={processing} onClick={() => review('decline')}>
                            Decline
                        </Button>
                        <Button variant="outline" disabled={processing} onClick={() => setRequestingChanges((visible) => !visible)}>
                            {requestingChanges ? 'Cancel request' : 'Request changes'}
                        </Button>
                    </div>

                    {requestingChanges && (
                        <form onSubmit={submitModificationRequest} className="space-y-2">
                            <Textarea
                                aria-label="Modification request"
                                placeholder="Explain what the student needs to change..."
                                value={note}
                                onChange={(event) => setNote(event.target.value)}
                                maxLength={2000}
                                required
                            />
                            {noteError && <p className="text-destructive text-sm">{noteError}</p>}
                            <Button type="submit" disabled={processing}>
                                {processing ? 'Sending...' : 'Send request'}
                            </Button>
                        </form>
                    )}
                </>
            )}
        </section>
    );
}
