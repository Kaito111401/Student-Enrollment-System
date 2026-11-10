import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import type { Student } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type StudentForm = {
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

const fields: Array<{
    name: keyof StudentForm;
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
    { name: 'student_guardian_phone', label: 'Guardian Phone Number' },
    { name: 'student_guardian_address', label: 'Guardian address', required: true },
    { name: 'student_program', label: 'Program' },
    { name: 'student_year', label: 'Year level' },
];

export default function EditStudent({ student }: { student: Student }) {
    const { data, setData, put, processing, errors } = useForm<StudentForm>({
        student_firstname: student.student_firstname,
        student_middlename: student.student_middlename ?? '',
        student_lastname: student.student_lastname,
        student_email: student.student_email,
        student_phone: student.student_phone ?? '',
        student_address: student.student_address,
        student_gender: student.student_gender,
        student_birthdate: student.student_birthdate,
        student_nationality: student.student_nationality,
        student_religion: student.student_religion ?? '',
        student_guardian_name: student.student_guardian_name,
        student_guardian_phone: student.student_guardian_phone ?? '',
        student_guardian_address: student.student_guardian_address,
        student_program: student.student_program ?? '',
        student_year: student.student_year ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        put(route('students.update', student.id));
    }

    return (
        <AppLayout>
            <Head title="Edit Student" />
            <div className="w-full space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Edit Student</h1>
                    <p className="text-muted-foreground text-sm">Update the student and guardian details.</p>
                </div>

                <form onSubmit={submit} className="bg-card text-card-foreground max-w-3xl space-y-6 rounded-2xl border p-6 shadow-sm">
                    <div className="grid gap-5 sm:grid-cols-2">
                        {fields.map((field) => (
                            <div key={field.name} className="space-y-2">
                                <Label htmlFor={field.name}>{field.label}</Label>
                                <Input
                                    id={field.name}
                                    type={field.type ?? 'text'}
                                    value={data[field.name]}
                                    onChange={(event) => setData(field.name, event.target.value)}
                                    required={field.required}
                                />
                                {errors[field.name] && <p className="text-destructive text-sm">{errors[field.name]}</p>}
                            </div>
                        ))}
                    </div>

                    <div className="flex justify-end gap-3">
                        <Button type="button" variant="outline" asChild>
                            <Link href={route('students.index')}>Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Updating...' : 'Update Student'}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
