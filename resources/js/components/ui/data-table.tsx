import { flexRender, type RowData } from '@tanstack/react-table';
import {
    getCoreRowModel,
    getFilteredRowModel,
    useLegacyTable,
    type LegacyColumnDef,
} from '@tanstack/react-table/legacy';
import { Search } from 'lucide-react';
import { useState } from 'react';

import { Input } from '@/components/ui/input';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

type DataTableProps<TData extends RowData> = {
    columns: LegacyColumnDef<TData, unknown>[];
    data: TData[];
    searchPlaceholder?: string;
    emptyMessage?: string;
    noResultsMessage?: string;
};

export function DataTable<TData extends RowData>({
    columns,
    data,
    searchPlaceholder = 'Search...',
    emptyMessage = 'No records found.',
    noResultsMessage = 'No matching records.',
}: DataTableProps<TData>) {
    const [globalFilter, setGlobalFilter] = useState('');
    const table = useLegacyTable({
        data,
        columns,
        state: { globalFilter },
        onGlobalFilterChange: setGlobalFilter,
        globalFilterFn: (row, columnId, filterValue) =>
            String(row.getValue(columnId) ?? '')
                .toLowerCase()
                .includes(String(filterValue ?? '').toLowerCase()),
        getCoreRowModel: getCoreRowModel(),
        getFilteredRowModel: getFilteredRowModel(),
    });
    const filteredRows = table.getRowModel().rows;

    return (
        <div className="w-full min-w-0 space-y-3">
            <div className="flex flex-wrap items-center justify-between gap-3">
                <div className="relative w-full max-w-sm">
                    <Search
                        className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground"
                        aria-hidden="true"
                    />
                    <Input
                        aria-label={searchPlaceholder}
                        placeholder={searchPlaceholder}
                        value={globalFilter ?? ''}
                        onChange={(event) => setGlobalFilter(event.target.value)}
                        className="pl-9"
                    />
                </div>
                <p className="text-sm text-muted-foreground" aria-live="polite">
                    {filteredRows.length} of {data.length} records
                </p>
            </div>

            <div className="w-full min-w-0 overflow-hidden rounded-md border bg-card">
                <Table className="w-full table-fixed">
                    <TableHeader>
                        {table.getHeaderGroups().map((headerGroup) => (
                            <TableRow key={headerGroup.id}>
                                {headerGroup.headers.map((header) => (
                                    <TableHead key={header.id}>
                                        {header.isPlaceholder
                                            ? null
                                            : flexRender(
                                                  header.column.columnDef.header,
                                                  header.getContext(),
                                              )}
                                    </TableHead>
                                ))}
                            </TableRow>
                        ))}
                    </TableHeader>
                    <TableBody>
                        {filteredRows.length ? (
                            filteredRows.map((row) => (
                                <TableRow key={row.id}>
                                    {row.getVisibleCells().map((cell) => (
                                        <TableCell key={cell.id} className="whitespace-normal break-words">
                                            {flexRender(
                                                cell.column.columnDef.cell,
                                                cell.getContext(),
                                            )}
                                        </TableCell>
                                    ))}
                                </TableRow>
                            ))
                        ) : (
                            <TableRow>
                                <TableCell
                                    colSpan={Math.max(columns.length, 1)}
                                    className="h-24 text-center text-muted-foreground"
                                >
                                    {data.length ? noResultsMessage : emptyMessage}
                                </TableCell>
                            </TableRow>
                        )}
                    </TableBody>
                </Table>
            </div>
        </div>
    );
}