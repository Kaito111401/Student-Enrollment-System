import React from 'react';
import { Link } from '@inertiajs/react';
import { Course } from '@/types/models';

export default function index(){
    return (
        <div>
            <h1>Course Genre</h1>
            <Link href={route('course.create')}>Create Course Genre</Link>
        </div>
    )
}