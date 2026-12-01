import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import type { SharedData } from '@/types';
import type { PaginatedData } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { RotateCcw } from 'lucide-react';

type DeletedFeedbackEntry = {
    id: number;
    full_name: string;
    email: string;
    rating: number;
    comments: string;
    deleted_at: string;
    deleted_by_name: string | null;
};

type Props = {
    feedbacks: PaginatedData<DeletedFeedbackEntry>;
};

export default function FeedbackTrash({ feedbacks }: Props) {
    const { flash } = usePage<SharedData>().props;

    function restoreFeedback(feedback: DeletedFeedbackEntry) {
        router.patch(route('feedback.restore', feedback.id));
    }

    return (
        <AppLayout>
            <Head title="Deleted Feedback" />

            <main className="w-full space-y-6 p-6">
                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}

                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Deleted Feedback</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Items are permanently removed 7 days after deletion. {feedbacks.total} in trash.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={route('feedback.index')}>Back to Feedback</Link>
                    </Button>
                </header>

                {feedbacks.data.length > 0 ? (
                    <ul className="space-y-4">
                        {feedbacks.data.map((feedback) => (
                            <li key={feedback.id} className="bg-card rounded-2xl border p-5 shadow-sm">
                                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                                    <div className="min-w-0">
                                        <h2 className="font-semibold">{feedback.full_name}</h2>
                                        <p className="text-muted-foreground mt-1 text-sm break-all">{feedback.email}</p>
                                        <p className="text-muted-foreground mt-2 text-sm">
                                            Deleted{' '}
                                            {new Intl.DateTimeFormat('en', { dateStyle: 'medium', timeStyle: 'short' }).format(
                                                new Date(feedback.deleted_at),
                                            )}
                                            {' by '}
                                            {feedback.deleted_by_name ?? 'Unknown admin'}
                                        </p>
                                    </div>
                                    <div className="flex flex-wrap gap-2">
                                        <Button type="button" variant="outline" size="sm" onClick={() => restoreFeedback(feedback)}>
                                            <RotateCcw aria-hidden="true" />
                                            Restore
                                        </Button>
                                    </div>
                                </div>

                                <div className="mt-4 border-t pt-4">
                                    <p className="text-sm font-medium">{feedback.rating}/5 stars</p>
                                    <p className="text-muted-foreground mt-2 text-sm break-words whitespace-pre-wrap">{feedback.comments}</p>
                                </div>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">The trash is empty.</p>
                )}

                <PaginationControls pagination={feedbacks} />
            </main>
        </AppLayout>
    );
}
