import { Input } from '@/components/ui/input';
import { useState } from 'react';

export function getPhilippinePhoneDigits(phone: string | null | undefined): string {
    const digits = (phone ?? '').replace(/\D/g, '');

    if (phone?.startsWith('+63') || (digits.startsWith('63') && digits.length > 10)) {
        return digits.slice(2, 12);
    }

    if (digits.startsWith('0') && digits.length > 10) {
        return digits.slice(1, 11);
    }

    return digits.slice(0, 10);
}

export function formatPhilippinePhoneNumber(digits: string): string {
    const phoneDigits = getPhilippinePhoneDigits(digits);

    return phoneDigits ? `+63${phoneDigits}` : '';
}

export function PhilippinePhoneInput({
    id,
    value,
    onChange,
    error,
}: {
    id: string;
    value: string;
    onChange: (value: string) => void;
    error?: string;
}) {
    const [touched, setTouched] = useState(false);
    const validationError =
        error ||
        (touched && value.length > 0 && !value.startsWith('9')
            ? 'Phone number must start with 9.'
            : touched && value.length > 0 && value.length !== 10
              ? 'Enter all 10 digits.'
              : undefined);

    return (
        <div className="space-y-2">
            <div className="flex">
                <span
                    aria-hidden="true"
                    className="border-input bg-muted text-muted-foreground inline-flex h-10 items-center rounded-l-md border border-r-0 px-3 text-sm"
                >
                    +63
                </span>
                <Input
                    id={id}
                    type="tel"
                    inputMode="numeric"
                    maxLength={10}
                    pattern="9[0-9]{9}"
                    title="Enter 10 digits starting with 9."
                    value={value}
                    onChange={(event) => onChange(getPhilippinePhoneDigits(event.target.value))}
                    onBlur={() => setTouched(true)}
                    onInvalid={() => setTouched(true)}
                    aria-invalid={Boolean(validationError)}
                    aria-describedby={validationError ? `${id}-error` : undefined}
                    className="rounded-l-none"
                />
            </div>
            {validationError && (
                <p id={`${id}-error`} className="text-destructive text-sm">
                    {validationError}
                </p>
            )}
        </div>
    );
}
