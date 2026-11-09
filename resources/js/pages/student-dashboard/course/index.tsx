import { Link } from '@inertiajs/react';

export default function CourseIndex() {
    return (
        <div>
            <h1>Course Genre</h1>
            <Link href={route('courses.index')}>Browse courses</Link>
        </div>
    );
}
