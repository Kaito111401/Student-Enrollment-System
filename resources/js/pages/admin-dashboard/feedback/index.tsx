import { PaginationControls } from '@/components/pagination-controls';
import AppLayout from '@/layouts/app-layout';
import type { PaginatedData } from '@/types/models';
import { Head } from '@inertiajs/react';
import { Star } from 'lucide-react';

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
    return (
        <AppLayout>
            <Head title="Student Feedback" />

            <main className="w-full space-y-6 p-6">
                <header>
                    <h1 className="text-2xl font-semibold tracking-tight">Student Feedback</h1>
                    <p className="text-muted-foreground mt-1 text-sm">Review ratings and comments submitted by students. {feedbacks.total} total.</p>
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
