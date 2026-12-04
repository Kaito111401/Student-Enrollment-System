import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/student/dashboard' },
    { title: 'About', href: '/student/about' },
];

const teamMembers = [
    {
        name: 'Alexander Benj Claro',
        role: 'Project Leader & System Analyst',
        responsibility:
            'Coordinates team tasks and timelines, gathers system requirements, conceptualizes DFD flows, and oversees GitHub repository integration.',
        image: 'Alexander Benj Claro.jpg',
    },
    {
        name: 'Gedan Arellado',
        role: 'System Designer & Documentation Officer',
        responsibility:
            'Creates high-fidelity Lucidchart diagrams (DFD, UML, ERD), designs UI/UX layouts, and compiles project documentation and presentation slides.',
        image: 'Gedan Arellado.jpg',
    },
    {
        name: 'Prince Kyle Cagayan',
        role: 'Database Designer & Backend Developer',
        responsibility:
            'Designs the 3NF Data Dictionary, manages PostgreSQL schema migrations and seeders, and implements role enum and table relationships.',
        image: 'Prince Kyle Cagayan.jpg',
    },
    {
        name: 'Franz Villanueva',
        role: 'Frontend Focus Development & Tester',
        responsibility:
            'Develops Eloquent models, Student/Admin Dashboard CRUD controllers, Form Request validation, and executes functional test cases.',
        image: 'Franz Villanueva.jpg',
    },
];

export default function StudentAbout() {
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="About" />

            <main className="space-y-8 p-4 md:p-8">
                <header className="max-w-2xl">
                    <p className="text-primary text-sm font-medium">Student Portal</p>
                    <h1 className="mt-1 text-3xl font-semibold tracking-tight">Meet the team</h1>
                    <p className="text-muted-foreground mt-2">
                        The people behind the Student Enrollment System and the work each brings to the project.
                    </p>
                </header>

                <section aria-label="Project team" className="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    {teamMembers.map((member) => (
                        <article key={member.name} className="bg-card flex flex-col items-center rounded-2xl border p-6 text-center shadow-sm">
                            <img
                                src={`/images/${member.image}`}
                                alt={member.name}
                                className="border-background size-28 rounded-full border-4 object-cover shadow-md"
                                loading="lazy"
                            />
                            <h2 className="mt-4 text-lg font-semibold">{member.name}</h2>
                            <p className="text-primary mt-1 text-sm font-medium">{member.role}</p>
                            <p className="text-muted-foreground mt-4 text-sm leading-relaxed">{member.responsibility}</p>
                        </article>
                    ))}
                </section>
            </main>
        </AppLayout>
    );
}
