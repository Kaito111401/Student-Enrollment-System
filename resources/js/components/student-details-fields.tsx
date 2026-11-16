import { formatPhilippinePhoneNumber, PhilippinePhoneInput } from '@/components/philippine-phone-input';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type StudentDetailsData = {
    student_firstname: string;
    student_middlename: string;
    student_lastname: string;
    student_email: string;
    student_phone: string;
    student_address: string;
    student_gender: string;
    student_birthdate: string;
    student_nationality: string;
    student_religion: string;
    student_guardian_name: string;
    student_guardian_phone: string;
    student_guardian_address: string;
    student_program: string;
    student_year: string;
};

export type StudentCourseOption = {
    id: number;
    course_code: string;
    course_name?: string;
};

type Props = {
    data: StudentDetailsData;
    setData: (field: keyof StudentDetailsData, value: string) => void;
    errors: Record<string, string>;
    courses: StudentCourseOption[];
};

const fields: Array<{
    name: keyof StudentDetailsData;
    label: string;
    type?: string;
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
    { name: 'student_nationality', label: 'Nationality', required: true },
    { name: 'student_religion', label: 'Religion' },
    { name: 'student_guardian_name', label: 'Guardian name', required: true },
    { name: 'student_guardian_phone', label: 'Guardian phone' },
    { name: 'student_guardian_address', label: 'Guardian address', required: true },
    { name: 'student_program', label: 'Course' },
    { name: 'student_year', label: 'Year level' },
];

const studentYearOptions = ['1st Year', '2nd Year', '3rd Year', '4th Year'];
const studentGenderOptions = ['Male', 'Female'];

function getLatestBirthdate() {
    const today = new Date();
    const year = today.getFullYear() - 18;
    const month = today.getMonth();
    const day = Math.min(today.getDate(), new Date(year, month + 1, 0).getDate());

    return `${year}-${String(month + 1).padStart(2, '0')}-${String(day).padStart(2, '0')}`;
}

export function StudentDetailsFields({ data, setData, errors, courses }: Props) {
    return (
        <div className="grid gap-5 sm:grid-cols-2">
            {fields.map((field) => (
                <div key={field.name} className="space-y-2">
                    <Label htmlFor={field.name}>{field.label}</Label>
                    {field.name === 'student_phone' || field.name === 'student_guardian_phone' ? (
                        <PhilippinePhoneInput
                            id={field.name}
                            value={data[field.name]}
                            onChange={(value) => setData(field.name, value)}
                            error={errors[field.name]}
                        />
                    ) : field.name === 'student_program' ? (
                        <select
                            id={field.name}
                            value={data.student_program}
                            onChange={(event) => setData('student_program', event.target.value)}
                            className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                        >
                            <option value="">Select a course</option>
                            {courses.map((course) => (
                                <option key={course.id} value={course.course_code}>
                                    {course.course_code}
                                    {course.course_name ? ` - ${course.course_name}` : ''}
                                </option>
                            ))}
                        </select>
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
                    ) : field.name === 'student_year' ? (
                        <select
                            id={field.name}
                            value={data.student_year}
                            onChange={(event) => setData('student_year', event.target.value)}
                            className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                        >
                            <option value="">Select a year level</option>
                            {studentYearOptions.map((year) => (
                                <option key={year} value={year}>
                                    {year}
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
                            max={field.name === 'student_birthdate' ? getLatestBirthdate() : undefined}
                        />
                    )}
                    {field.name !== 'student_phone' && field.name !== 'student_guardian_phone' && errors[field.name] && (
                        <p className="text-destructive text-sm">{errors[field.name]}</p>
                    )}
                </div>
            ))}
        </div>
    );
}

export function formatStudentPhoneFields<T extends StudentDetailsData>(data: T): T {
    return {
        ...data,
        student_phone: formatPhilippinePhoneNumber(data.student_phone),
        student_guardian_phone: formatPhilippinePhoneNumber(data.student_guardian_phone),
    };
}
