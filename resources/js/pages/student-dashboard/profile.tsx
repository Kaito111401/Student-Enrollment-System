import HeadingSmall from '@/components/heading-small';
import { getPhilippinePhoneDigits } from '@/components/philippine-phone-input';
import {
    confirmStudentBirthdate,
    confirmMatchingStudentGuardianPhone,
    formatStudentPhoneFields,
    StudentDetailsFields,
    type StudentDetailsData,
} from '@/components/student-details-fields';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import type { Student } from '@/types/models';
import { Head, useForm, usePage } from '@inertiajs/react';
import { type FormEventHandler } from 'react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'Student Details', href: '/settings/student-profile' },
];

function getNameParts(fullName: string) {
    const parts = fullName.trim().split(/\s+/).filter(Boolean);

    return {
        firstName: parts[0] ?? '',
        middleName: parts.length > 2 ? parts.slice(1, -1).join(' ') : '',
        lastName: parts.length > 1 ? parts[parts.length - 1] : '',
    };
}

type Props = {
    student: Student | null;
    countries: Record<string, string>;
    religions: string[];
};

export default function StudentProfile({ student, countries, religions }: Props) {
    const { auth, flash } = usePage<SharedData>().props;
    const registeredName = getNameParts(auth.user.name);
    const { data, setData, transform, patch, errors, processing } = useForm<StudentDetailsData>({
        student_firstname: student?.student_firstname ?? registeredName.firstName,
        student_middlename: student?.student_middlename ?? registeredName.middleName,
        student_lastname: student?.student_lastname ?? registeredName.lastName,
        student_email: student?.student_email ?? auth.user.email,
        student_phone: getPhilippinePhoneDigits(student?.student_phone),
        student_address: student?.student_address ?? '',
        student_region: student?.student_region ?? '',
        student_province: student?.student_province ?? '',
        student_city: student?.student_city ?? '',
        student_barangay: student?.student_barangay ?? '',
        student_postal_code: student?.student_postal_code ?? '',
        student_gender: student?.student_gender ?? '',
        student_birthdate: student?.student_birthdate ?? '',
        student_place_of_birth: student?.student_place_of_birth ?? '',
        student_nationality: student?.student_nationality ?? '',
        student_second_nationality: student?.student_second_nationality ?? '',
        student_religion: student?.student_religion ?? '',
        student_guardian_name: student?.student_guardian_name ?? '',
        student_guardian_phone: getPhilippinePhoneDigits(student?.student_guardian_phone),
        student_guardian_address: student?.student_guardian_address ?? '',
    });

    const submit: FormEventHandler = (event) => {
        event.preventDefault();
        if (!confirmMatchingStudentGuardianPhone(data.student_phone, data.student_guardian_phone)) return;
        if (!confirmStudentBirthdate(data.student_birthdate)) return;

        transform((formData) => formatStudentPhoneFields(formData));
        patch(route('student.profile.update'));
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="User Profile" />

            <SettingsLayout>
                <div className="space-y-6">
                    <HeadingSmall title="Profile Details" description="Complete or update the information associated with your record to start enrolling in courses." />

                    {flash.success && <p className="rounded-lg bg-emerald-100 p-3 text-sm text-emerald-900">{flash.success}</p>}
                    {flash.error && <p className="bg-destructive/10 text-destructive rounded-lg p-3 text-sm">{flash.error}</p>}

                    <form onSubmit={submit} className="space-y-5">
                        <StudentDetailsFields
                            data={data}
                            setData={(field, value) => setData(field, value)}
                            errors={errors}
                            countries={countries}
                            religions={religions}
                            autoFillPostalCode
                        />

                        <Button disabled={processing}>{student ? 'Save changes' : 'Create student profile'}</Button>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
