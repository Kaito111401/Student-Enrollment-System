import React from 'react';
import { Link } from '@inertiajs/react';
import { Course } from '@/types/models';

export default function index(){
    return (
        <div>
            <h1>Book Genre</h1>
            <Link href={route('book_genres.create')}>Create Book Genre</Link>
        </div>
    )
}