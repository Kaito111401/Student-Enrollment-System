import { getPhilippinePhoneDigits } from '@/components/philippine-phone-input';
import {
    confirmStudentBirthdate,
    confirmMatchingStudentGuardianPhone,
    formatStudentPhoneFields,
    StudentDetailsFields,
    type StudentDetailsData,
} from '@/components/student-details-fields';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import type { User } from '@/types';
import type { Student } from '@/types/models';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

export default function EditStudent({
    user,
    student,
    canChangeRole,
    countries,
    religions,
}: {
    user: User;
    student: Student | null;
    canChangeRole: boolean;
    countries: Record<string, string>;
    religions: string[];
}) {
    const registeredNameParts = user.name.trim().split(/\s+/).filter(Boolean);
    const registeredFirstName = registeredNameParts[0] ?? '';
    const registeredMiddleName = registeredNameParts.length > 2 ? registeredNameParts.slice(1, -1).join(' ') : '';
    const registeredLastName = registeredNameParts.length > 1 ? registeredNameParts[registeredNameParts.length - 1] : '';
    const {
        data,
        setData,
        transform,
        put,
        processing: profileProcessing,
        errors: profileErrors,
    } = useForm<StudentDetailsData>({
        student_firstname: student?.student_firstname ?? registeredFirstName,
        student_middlename: student?.student_middlename ?? registeredMiddleName,
        student_lastname: student?.student_lastname ?? registeredLastName,
        student_email: student?.student_email ?? user.email,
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
    const roleForm = useForm<{ role: User['role'] }>({ role: user.role });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!confirmMatchingStudentGuardianPhone(data.student_phone, data.student_guardian_phone)) return;
        if (!confirmStudentBirthdate(data.student_birthdate)) return;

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

                <section className="bg-card text-card-foreground max-w-3xl space-y-5 rounded-2xl border p-6 shadow-sm">
                    <div>
                        <h2 className="font-semibold">Role</h2>
                        <p className="text-muted-foreground mt-1 text-sm">Role changes are saved separately from student profile details.</p>
                    </div>
                    <form
                        onSubmit={(event) => {
                            event.preventDefault();
                            roleForm.patch(route('students.role.update', user.id));
                        }}
                        className="flex flex-col gap-3 sm:flex-row sm:items-end"
                    >
                        <div className="w-full max-w-sm space-y-2">
                            <Label htmlFor="role">Role</Label>
                            <select
                                id="role"
                                value={roleForm.data.role}
                                onChange={(event) => roleForm.setData('role', event.target.value === 'admin' ? 'admin' : 'student')}
                                disabled={!canChangeRole || roleForm.processing}
                                className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                            >
                                <option value="student">Student</option>
                                <option value="admin">Admin</option>
                            </select>
                            {roleForm.errors.role && <p className="text-destructive text-sm">{roleForm.errors.role}</p>}
                            {!canChangeRole && <p className="text-muted-foreground text-sm">You cannot change your own role.</p>}
                        </div>
                        <Button type="submit" disabled={!canChangeRole || roleForm.processing}>
                            {roleForm.processing ? 'Updating...' : 'Save role'}
                        </Button>
                    </form>
                </section>

                {user.role === 'student' || student ? (
                    <form onSubmit={submit} className="bg-card text-card-foreground max-w-3xl space-y-6 rounded-2xl border p-6 shadow-sm">
                        <div>
                            <h2 className="font-semibold">Student profile</h2>
                            <p className="text-muted-foreground mt-1 text-sm">Update the student and guardian details.</p>
                        </div>
                        <StudentDetailsFields
                            data={data}
                            setData={(field, value) => setData(field, value)}
                            errors={profileErrors}
                            countries={countries}
                            religions={religions}
                        />
                        <div className="flex justify-end gap-3">
                            <Button type="button" variant="outline" asChild>
                                <Link href={route('students.index')}>Cancel</Link>
                            </Button>
                            <Button type="submit" disabled={profileProcessing}>
                                {profileProcessing ? 'Saving...' : student ? 'Save Profile' : 'Create Profile'}
                            </Button>
                        </div>
                    </form>
                ) : (
                    <p className="text-muted-foreground max-w-3xl rounded-xl border border-dashed p-5 text-sm">
                        This admin account has no student profile. Change the role to Student and save it to enable student profile setup.
                    </p>
                )}
            </div>
        </AppLayout>
    );
}
