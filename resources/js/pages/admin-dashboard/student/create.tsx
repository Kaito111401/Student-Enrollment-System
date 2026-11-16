import { formatStudentPhoneFields, StudentDetailsFields, type StudentCourseOption, type StudentDetailsData } from '@/components/student-details-fields';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import { Head, Link, useForm } from '@inertiajs/react';
import type { FormEvent } from 'react';

type UserOption = {
    id: number;
    name: string;
    email: string;
};

type StudentForm = StudentDetailsData & {
    user_id: string;
};

export default function CreateStudent({ users, courses }: { users: UserOption[]; courses: StudentCourseOption[] }) {
    const { data, setData, transform, post, processing, errors } = useForm<StudentForm>({
        user_id: '',
        student_firstname: '',
        student_middlename: '',
        student_lastname: '',
        student_email: '',
        student_phone: '',
        student_address: '',
        student_gender: '',
        student_birthdate: '',
        student_nationality: '',
        student_religion: '',
        student_guardian_name: '',
        student_guardian_phone: '',
        student_guardian_address: '',
        student_program: '',
        student_year: '',
    });

    function submit(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        transform((formData) => formatStudentPhoneFields(formData));
        post(route('students.store'));
    }

    return (
        <AppLayout>
            <Head title="Add Student" />
            <div className="w-full space-y-6 p-6">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">Add Student</h1>
                    <p className="text-muted-foreground text-sm">Enter the student and guardian details.</p>
                </div>

                <form onSubmit={submit} className="bg-card text-card-foreground max-w-3xl space-y-6 rounded-2xl border p-6 shadow-sm">
                    <div className="space-y-2">
                        <Label htmlFor="user_id">Account</Label>
                        <select
                            id="user_id"
                            value={data.user_id}
                            onChange={(event) => setData('user_id', event.target.value)}
                            required
                            className="border-input bg-background h-10 w-full rounded-md border px-3 text-sm"
                        >
                            <option value="">Select an account</option>
                            {users.map((user) => (
                                <option key={user.id} value={user.id}>
                                    {user.name} ({user.email})
                                </option>
                            ))}
                        </select>
                        {errors.user_id && <p className="text-destructive text-sm">{errors.user_id}</p>}
                        {users.length === 0 && <p className="text-muted-foreground text-sm">No unassigned accounts are available.</p>}
                    </div>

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
                        <Button type="submit" disabled={processing || users.length === 0}>
                            {processing ? 'Saving...' : 'Save Student'}
                        </Button>
                    </div>
                </form>
            </div>
        </AppLayout>
    );
}
