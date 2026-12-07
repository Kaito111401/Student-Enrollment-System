import { formatPhilippinePhoneNumber, PhilippinePhoneInput } from '@/components/philippine-phone-input';
import { PhilippineAddressFields } from '@/components/philippine-address-fields';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { useMemo } from 'react';

export type StudentDetailsData = {
    student_firstname: string;
    student_middlename: string;
    student_lastname: string;
    student_email: string;
    student_phone: string;
    student_address: string;
    student_region: string;
    student_province: string;
    student_city: string;
    student_barangay: string;
    student_postal_code: string;
    student_gender: string;
    student_birthdate: string;
    student_place_of_birth: string;
    student_nationality: string;
    student_second_nationality: string;
    student_religion: string;
    student_guardian_name: string;
    student_guardian_phone: string;
    student_guardian_address: string;
};

type Props = {
    data: StudentDetailsData;
    setData: (field: keyof StudentDetailsData, value: string) => void;
    errors: Record<string, string>;
    countries: Record<string, string>;
    religions: string[];
    autoFillPostalCode?: boolean;
};

const fields: Array<{
    name: keyof StudentDetailsData;
    label: string;
    type?: string;
    placeholder?: string;
    required?: boolean;
}> = [
    { name: 'student_firstname', label: 'First name', required: true },
    { name: 'student_middlename', label: 'Middle name' },
    { name: 'student_lastname', label: 'Last name', required: true },
    { name: 'student_email', label: 'Email', type: 'email', required: true },
    { name: 'student_phone', label: 'Phone' },
    { name: 'student_address', label: 'Address', required: true },
    { name: 'student_gender', label: 'Gender', required: true },
    { name: 'student_birthdate', label: 'Birthdate', type: 'date', required: true },
    { name: 'student_place_of_birth', label: 'Place of birth', placeholder: 'City, province, country', required: true },
    { name: 'student_nationality', label: 'Nationality', required: true },
    { name: 'student_second_nationality', label: 'Second nationality' },
    { name: 'student_religion', label: 'Religion' },
    { name: 'student_guardian_name', label: 'Guardian name', required: true },
    { name: 'student_guardian_phone', label: 'Guardian phone' },
    { name: 'student_guardian_address', label: 'Guardian address', required: true },
];

const studentGenderOptions = ['Male', 'Female'];

function getLatestBirthdate() {
    return getBirthdateYearsAgo(18);
}

function getEarliestBirthdate() {
    return getBirthdateYearsAgo(100);
}

function getBirthdateYearsAgo(years: number) {
    const today = new Date();
    const year = today.getFullYear() - years;
    const month = today.getMonth();
    const day = Math.min(today.getDate(), new Date(year, month + 1, 0).getDate());

    return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

export function confirmStudentBirthdate(birthdate: string): boolean {
    const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(birthdate);

    if (!match) {
        return true;
    }

    const year = Number(match[1]);
    const month = Number(match[2]);
    const day = Number(match[3]);
    const date = new Date(Date.UTC(year, month - 1, day));

    if (date.getUTCFullYear() !== year || date.getUTCMonth() + 1 !== month || date.getUTCDate() !== day) {
        return true;
    }

    const today = new Date();
    const hasHadBirthday = today.getMonth() + 1 > month || (today.getMonth() + 1 === month && today.getDate() >= day);
    const age = today.getFullYear() - year - (hasHadBirthday ? 0 : 1);

    return age < 65 || window.confirm(`The birthdate you entered indicates an age of ${age} years. Is this correct?`);
}

export function StudentDetailsFields({ data, setData, errors, countries, religions, autoFillPostalCode = false }: Props) {
    const countryOptions = useMemo(() => Object.entries(countries).sort(([, first], [, second]) => first.localeCompare(second)), [countries]);

    return (
        <div className="grid gap-5 sm:grid-cols-2">
            {fields.map((field) => (
                field.name === 'student_address' ? (
                    <PhilippineAddressFields
                        key={field.name}
                        data={data}
                        setData={(name, value) => setData(name, value)}
                        errors={errors}
                        autoFillPostalCode={autoFillPostalCode}
                    />
                ) : (
                    <div key={field.name} className="space-y-2">
                        <Label htmlFor={field.name}>{field.label}</Label>
                        {field.name === 'student_phone' || field.name === 'student_guardian_phone' ? (
                            <PhilippinePhoneInput
                                id={field.name}
                                value={data[field.name]}
                                onChange={(value) => setData(field.name, value)}
                                error={errors[field.name]}
                            />
                        ) : field.name === 'student_gender' ? (
                            <select
                                id={field.name}
                                value={data.student_gender}
                                onChange={(event) => setData('student_gender', event.target.value)}
                                required={field.required}
                                className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="">Select a gender</option>
                                {studentGenderOptions.map((gender) => (
                                    <option key={gender} value={gender}>
                                        {gender}
                                    </option>
                                ))}
                            </select>
                        ) : field.name === 'student_nationality' || field.name === 'student_second_nationality' ? (
                            <select
                                id={field.name}
                                value={data[field.name]}
                                onChange={(event) => setData(field.name, event.target.value)}
                                required={field.required}
                                className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="">{field.name === 'student_nationality' ? 'Select a nationality' : 'No second nationality'}</option>
                                {countryOptions.map(([code, name]) => (
                                    <option key={code} value={code}>
                                        {name}
                                    </option>
                                ))}
                            </select>
                        ) : field.name === 'student_religion' ? (
                            <select
                                id={field.name}
                                value={data.student_religion}
                                onChange={(event) => setData('student_religion', event.target.value)}
                                required={field.required}
                                className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                            >
                                <option value="">Select a religion</option>
                                {religions.map((religion) => (
                                    <option key={religion} value={religion}>
                                        {religion}
                                    </option>
                                ))}
                            </select>
                        ) : (
                            <Input
                                id={field.name}
                                type={field.type ?? 'text'}
                                value={data[field.name]}
                                onChange={(event) => setData(field.name, event.target.value)}
                                required={field.required}
                                placeholder={field.placeholder}
                                maxLength={field.name === 'student_place_of_birth' ? 255 : undefined}
                                min={field.name === 'student_birthdate' ? getEarliestBirthdate() : undefined}
                                max={field.name === 'student_birthdate' ? getLatestBirthdate() : undefined}
                            />
                        )}
                        {field.name !== 'student_phone' && field.name !== 'student_guardian_phone' && errors[field.name] && (
                            <p className="text-destructive text-sm">{errors[field.name]}</p>
                        )}
                    </div>
                )
            ))}
        </div>
    );
}

export function confirmMatchingStudentGuardianPhone(studentPhone: string, guardianPhone: string): boolean {
    const studentDigits = studentPhone.replace(/\D/g, '');
    const guardianDigits = guardianPhone.replace(/\D/g, '');

    return (
        studentDigits.length !== 10 ||
        guardianDigits.length !== 10 ||
        studentDigits !== guardianDigits ||
        window.confirm('The guardian phone number matches the student phone number. Is this correct?')
    );
}

export function formatStudentPhoneFields<T extends StudentDetailsData>(data: T): T {
    return {
        ...data,
        student_phone: formatPhilippinePhoneNumber(data.student_phone),
        student_guardian_phone: formatPhilippinePhoneNumber(data.student_guardian_phone),
    };
}
