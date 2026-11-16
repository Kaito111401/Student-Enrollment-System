import {
    formatStudentPhoneFields,
    StudentDetailsFields,
    type StudentCourseOption,
    type StudentDetailsData,
} from '@/components/student-details-fields';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import type { Student } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { getPhilippinePhoneDigits } from '@/components/philippine-phone-input';

export default function EditStudent({ student, courses }: { student: Student; courses: StudentCourseOption[] }) {
    const { data, setData, transform, put, processing, errors } = useForm<StudentDetailsData>({
        student_firstname: student.student_firstname,
        student_middlename: student.student_middlename ?? '',
        student_lastname: student.student_lastname,
        student_email: student.student_email,
        student_phone: getPhilippinePhoneDigits(student.student_phone),
        student_address: student.student_address,
        student_gender: student.student_gender,
        student_birthdate: student.student_birthdate,
        student_nationality: student.student_nationality,
        student_religion: student.student_religion ?? '',
        student_guardian_name: student.student_guardian_name,
        student_guardian_phone: getPhilippinePhoneDigits(student.student_guardian_phone),
        student_guardian_address: student.student_guardian_address,
        student_program: student.student_program ?? '',
        student_year: student.student_year ?? '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        transform((formData) => formatStudentPhoneFields(formData));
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
                    <StudentDetailsFields
                        data={data}
                        setData={(field, value) => setData(field, value)}
                        errors={errors}
                        courses={courses}
                    />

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
