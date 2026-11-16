import {
    formatStudentPhoneFields,
    StudentDetailsFields,
    type StudentCourseOption,
    type StudentDetailsData,
} from '@/components/student-details-fields';
import HeadingSmall from '@/components/heading-small';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Student } from '@/types/models';
import { Head, useForm, usePage } from '@inertiajs/react';
import { type FormEventHandler } from 'react';
import { getPhilippinePhoneDigits } from '@/components/philippine-phone-input';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Student Details', href: '/settings/student-profile' },
];

type Props = {
    student: Student | null;
    courses: StudentCourseOption[];
};

export default function StudentProfile({ student, courses }: Props) {
    const { flash } = usePage<SharedData>().props;
    const { data, setData, transform, patch, errors, processing } = useForm<StudentDetailsData>({
        student_firstname: student?.student_firstname ?? '',
        student_middlename: student?.student_middlename ?? '',
        student_lastname: student?.student_lastname ?? '',
        student_email: student?.student_email ?? '',
        student_phone: getPhilippinePhoneDigits(student?.student_phone),
        student_address: student?.student_address ?? '',
        student_gender: student?.student_gender ?? '',
        student_birthdate: student?.student_birthdate ?? '',
        student_nationality: student?.student_nationality ?? '',
        student_religion: student?.student_religion ?? '',
        student_guardian_name: student?.student_guardian_name ?? '',
        student_guardian_phone: getPhilippinePhoneDigits(student?.student_guardian_phone),
        student_guardian_address: student?.student_guardian_address ?? '',
        student_program: student?.student_program ?? '',
        student_year: student?.student_year ?? '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        transform((formData) => formatStudentPhoneFields(formData));
        patch(route('student.profile.update'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Student Details" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall
                        title="Student details"
                        description="Complete or update the information associated with your student record."
                    />

                    {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}
                    {flash.error && <p className="rounded-lg bg-destructive/10 p-3 text-sm text-destructive">{flash.error}</p>}

                    <form onSubmit={submit} className="space-y-5">
                        <StudentDetailsFields
                            data={data}
                            setData={(field, value) => setData(field, value)}
                            errors={errors}
                            courses={courses}
                        />

                        <Button disabled={processing}>{student ? 'Save changes' : 'Create student profile'}</Button>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
