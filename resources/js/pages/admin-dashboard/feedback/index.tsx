import { PaginationControls } from '@/components/pagination-controls';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import type { SharedData } from '@/types';
import type { PaginatedData } from '@/types/models';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Star, Trash2 } from 'lucide-react';

type FeedbackEntry = {
    id: number;
    full_name: string;
    email: string;
    rating: number;
    comments: string;
};

type Props = {
    feedbacks: PaginatedData<FeedbackEntry>;
};

export default function FeedbackIndex({ feedbacks }: Props) {
    const { flash } = usePage<SharedData>().props;

    function deleteFeedback(feedback: FeedbackEntry) {
        if (!window.confirm(`Move feedback from ${feedback.full_name} to Trash? It will be permanently deleted after 7 days.`)) {
            return;
        }

        router.delete(route('feedback.destroy', feedback.id));
    }

    return (
        <AppLayout>
            <Head title="Student Feedback" />

            <main className="w-full space-y-6 p-6">
                {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}

                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h1 className="text-2xl font-semibold tracking-tight">Student Feedback</h1>
                        <p className="text-muted-foreground mt-1 text-sm">
                            Review ratings and comments submitted by students. {feedbacks.total} total.
                        </p>
                    </div>
                    <Button variant="outline" asChild>
                        <Link href={route('feedback.trash')}>
                            <Trash2 aria-hidden="true" />
                            Trash
                        </Link>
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
                                    </div>
                                    <div className="flex items-center justify-between gap-4 sm:flex-col sm:items-end">
                                        <div className="flex shrink-0 items-center gap-1" role="img" aria-label={`${feedback.rating} out of 5 stars`}>
                                            {Array.from({ length: 5 }, (_, index) => (
                                                <Star
                                                    key={index}
                                                    className={`size-5 ${index < feedback.rating ? 'fill-amber-400 text-amber-500' : 'text-muted-foreground/40'}`}
                                                    aria-hidden="true"
                                                />
                                            ))}
                                            <span className="text-muted-foreground ml-2 text-sm">{feedback.rating}/5</span>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="destructive"
                                            size="sm"
                                            aria-label={`Delete feedback from ${feedback.full_name}`}
                                            onClick={() => deleteFeedback(feedback)}
                                        >
                                            <Trash2 aria-hidden="true" />
                                            Move to trash
                                        </Button>
                                    </div>
                                </div>

                                <details open className="mt-4 border-t pt-4">
                                    <summary className="cursor-pointer text-sm font-medium">Comments</summary>
                                    <p className="text-muted-foreground mt-2 text-sm break-words whitespace-pre-wrap">{feedback.comments}</p>
                                </details>
                            </li>
                        ))}
                    </ul>
                ) : (
                    <p className="text-muted-foreground rounded-xl border border-dashed p-8 text-center text-sm">
                        No student feedback has been submitted yet.
                    </p>
                )}

                <PaginationControls pagination={feedbacks} />
            </main>
        </AppLayout>
    );
}
