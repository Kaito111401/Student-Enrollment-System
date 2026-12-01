import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, useForm, usePage } from '@inertiajs/react';
import { Star } from 'lucide-react';
import { type FormEvent } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Feedback', href: '/student/feedback' },
];

export default function StudentFeedback() {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, post, processing, errors, reset } = useForm({
        rating: 0,
        comments: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        post(route('student.feedback.store'), {
            onSuccess: () => reset('rating', 'comments'),
        });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Feedback" />

            <main className="space-y-6 p-4 md:p-8">
                <header>
                    <p className="text-primary text-sm font-medium">Student Portal</p>
                    <h1 className="mt-1 text-3xl font-semibold tracking-tight">Share your feedback</h1>
                    <p className="text-muted-foreground mt-2">Tell us about your experience so we can keep improving.</p>
                </header>

                {flash.success && (
                    <p role="status" className="max-w-2xl rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">
                        {flash.success}
                    </p>
                )}

                <form onSubmit={submit} className="bg-card max-w-2xl space-y-6 rounded-2xl border p-6 shadow-sm">
                    <fieldset className="space-y-2">
                        <legend className="text-sm leading-none font-medium">Star rating</legend>
                        <div className="flex items-center gap-1" role="radiogroup" aria-label="Rating out of 5">
                            {[1, 2, 3, 4, 5].map((rating) => (
                                <label
                                    key={rating}
                                    className="focus-within:ring-ring cursor-pointer rounded-sm p-1 text-amber-500 transition-colors focus-within:ring-2 hover:text-amber-600"
                                >
                                    <input
                                        className="sr-only"
                                        type="radio"
                                        name="rating"
                                        value={rating}
                                        checked={data.rating === rating}
                                        onChange={() => setData('rating', rating)}
                                        required
                                        aria-label={`${rating} ${rating === 1 ? 'star' : 'stars'}`}
                                    />
                                    <Star className={`size-7 ${data.rating >= rating ? 'fill-current' : ''}`} aria-hidden="true" />
                                </label>
                            ))}
                            <span className="text-muted-foreground ml-2 text-sm">
                                {data.rating > 0 ? `${data.rating} out of 5` : 'Select a rating'}
                            </span>
                        </div>
                        {errors.rating && <p className="text-destructive text-sm">{errors.rating}</p>}
                    </fieldset>

                    <div className="space-y-2">
                        <Label htmlFor="comments">Comments</Label>
                        <Textarea
                            id="comments"
                            value={data.comments}
                            onChange={(event) => setData('comments', event.target.value)}
                            maxLength={5000}
                            rows={6}
                            placeholder="Share any comments or suggestions..."
                            required
                        />
                        {errors.comments && <p className="text-destructive text-sm">{errors.comments}</p>}
                    </div>

                    <Button type="submit" disabled={processing || data.rating === 0}>
                        {processing ? 'Submitting...' : 'Submit feedback'}
                    </Button>
                </form>
            </main>
        </AppLayout>
    );
}
