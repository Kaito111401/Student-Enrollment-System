import { Link } from '@inertiajs/react';

import { Button } from '@/components/ui/button';
import type { PaginatedData } from '@/types/models';

type Props<T> = {
    pagination: PaginatedData<T>;
};

export function PaginationControls<T>({ pagination }: Props<T>) {
    if (pagination.last_page <= 1) {
        return null;
    }

    const previousUrl = pagination.links[0]?.url;
    const nextUrl = pagination.links[pagination.links.length - 1]?.url;

    return (
        <nav className="flex items-center justify-between gap-4" aria-label="Pagination">
            <p className="text-muted-foreground text-sm">
                Page {pagination.current_page} of {pagination.last_page} ({pagination.total} records)
            </p>
            <div className="flex gap-2">
                {previousUrl ? (
                    <Button variant="outline" asChild>
                        <Link href={previousUrl} preserveScroll>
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
                        <Link href={nextUrl} preserveScroll>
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
