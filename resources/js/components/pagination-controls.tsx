import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import type { PaginatedData } from '@/types/models';

type Props<T> = {
    pagination: PaginatedData<T>;
};

function toSameOriginHref(url: string): string {
    const parsedUrl = new URL(url, 'https://pagination.local');

    return `${parsedUrl.pathname}${parsedUrl.search}${parsedUrl.hash}`;
}

export function PaginationControls<T>({ pagination }: Props<T>) {
    if (pagination.last_page <= 1) {
        return null;
    }

    const previousUrl = pagination.prev_page_url;
    const nextUrl = pagination.next_page_url;

    return (
        <nav className="flex items-center justify-between gap-4" aria-label="Pagination">
            <p className="text-muted-foreground text-sm">
                Page {pagination.current_page} of {pagination.last_page} ({pagination.total} records)
            </p>
            <div className="flex gap-2">
                {previousUrl ? (
                    <Button variant="outline" asChild>
                        <Link href={toSameOriginHref(previousUrl)} preserveScroll>
                            Previous
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" disabled>
                        Previous
                    </Button>
                )}
                {nextUrl ? (
                    <Button variant="outline" asChild>
                        <Link href={toSameOriginHref(nextUrl)} preserveScroll>
                            Next
                        </Link>
                    </Button>
                ) : (
                    <Button variant="outline" disabled>
                        Next
                    </Button>
                )}
            </div>
        </nav>
    );
}
