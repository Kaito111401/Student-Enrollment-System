import type { User } from './index';

export interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    next_page_url: string | null;
    per_page: number;
    prev_page_url: string | null;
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
    student_region: string | null;
    student_province: string | null;
    student_city: string | null;
    student_barangay: string | null;
    student_postal_code: string | null;
    student_gender: string;
    student_birthdate: string;
    student_place_of_birth: string | null;
    student_nationality: string;
    student_second_nationality: string | null;
    student_religion: string | null;
    student_guardian_name: string;
    student_guardian_phone: string | null;
    student_guardian_address: string;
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
    course_description: string;
    units: number;
    year_level: '1st Year' | '2nd Year' | '3rd Year' | '4th Year' | null;
    section: string | null;
    school_year: string | null;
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
    year_level: '1st Year' | '2nd Year' | '3rd Year' | '4th Year' | null;
    student_type: 'Freshman' | 'Transferee' | 'Continuing' | null;
    semester: '1st Semester' | '2nd Semester' | null;
    document_1_path: string | null;
    document_2_path: string | null;
    document_3_path: string | null;
    picture_2x2_path: string | null;
    review_note: string | null;
    created_at: string;
    updated_at: string;
    student?: Student;
    course?: Course;
}
