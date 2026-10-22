import type { User } from './index';

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

export interface Student {
    id: number;
    user_id: number;
    student_firstname: string;
    student_lastname: string;
    student_middlename: string | null;
    student_email: string;
    student_phone: string | null;
    student_address: string;
    student_gender: string;
    student_birthdate: string;
    student_nationality: string;
    student_religion: string | null;
    student_guardian_name: string;
    student_guardian_phone: string | null;
    student_guardian_address: string;
    student_program: string | null;
    student_year: number | null;
    fullName: string;
    created_at: string;
    updated_at: string;
    user?: User;
    enrollments?: Enrollment[];
}

export interface Course {
    id: number;
    course_code: string;
    course_name: string;
    course_description: string | null;
    units: number;
    created_at: string;
    updated_at: string;
    enrollments?: Enrollment[];
}

export interface Enrollment {
    id: number;
    student_id: number;
    course_id: number;
    enrollment_date: string;
    enrollment_status: 'Pending' | 'Approved' | 'Cancelled';
    created_at: string;
    updated_at: string;
    student?: Student;
    course?: Course;
}
