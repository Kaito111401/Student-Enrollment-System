import { getPhilippinePhoneDigits } from '@/components/philippine-phone-input';
import { formatStudentPhoneFields, StudentDetailsFields, type StudentDetailsData } from '@/components/student-details-fields';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import type { User } from '@/types';
import type { Student } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function EditStudent({ user, student }: { user: User; student: Student | null }) {
    const registeredNameParts = user.name.trim().split(/\s+/).filter(Boolean);
    const registeredFirstName = registeredNameParts[0] ?? '';
    const registeredMiddleName = registeredNameParts.length > 2 ? registeredNameParts.slice(1, -1).join(' ') : '';
    const registeredLastName = registeredNameParts.length > 1 ? registeredNameParts[registeredNameParts.length - 1] : '';
    const { data, setData, transform, put, processing, errors } = useForm<StudentDetailsData>({
        student_firstname: student?.student_firstname ?? registeredFirstName,
        student_middlename: student?.student_middlename ?? registeredMiddleName,
        student_lastname: student?.student_lastname ?? registeredLastName,
        student_email: student?.student_email ?? user.email,
        student_phone: getPhilippinePhoneDigits(student?.student_phone),
        student_address: student?.student_address ?? '',
        student_gender: student?.student_gender ?? '',
        student_birthdate: student?.student_birthdate ?? '',
        student_nationality: student?.student_nationality ?? '',
        student_religion: student?.student_religion ?? '',
        student_guardian_name: student?.student_guardian_name ?? '',
        student_guardian_phone: getPhilippinePhoneDigits(student?.student_guardian_phone),
        student_guardian_address: student?.student_guardian_address ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        transform((formData) => formatStudentPhoneFields(formData));
        put(route('students.update', user.id));
    }

    return (
        <AppLayout>
            <Head title="Edit User Profile" />
            <div className="w-full space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Edit User Profile</h1>
                    <p className="text-muted-foreground text-sm">
                        {user.name} · {user.email}
                    </p>
                </div>

                <form onSubmit={submit} className="bg-card text-card-foreground max-w-3xl space-y-6 rounded-2xl border p-6 shadow-sm">
                    <StudentDetailsFields data={data} setData={(field, value) => setData(field, value)} errors={errors} />

                    <div className="flex justify-end gap-3">
                        <Button type="button" variant="outline" asChild>
                            <Link href={route('students.index')}>Cancel</Link>
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing ? 'Saving...' : student ? 'Save Profile' : 'Create Profile'}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
