import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowDown, ArrowRight, BookOpenCheck, CalendarDays, Check, ClipboardCheck, GraduationCap, ShieldCheck, Sparkles } from 'lucide-react';

const features = [
    {
        icon: BookOpenCheck,
        title: 'Explore college programs',
        description: 'Discover course options and find a program that fits your goals.',
        color: 'bg-cyan-100 text-cyan-800',
    },
    {
        icon: ClipboardCheck,
        title: 'Apply for enrollment online',
        description: 'Get started on your college enrollment from wherever you are.',
        color: 'bg-indigo-100 text-indigo-800',
    },
    {
        icon: CalendarDays,
        title: 'Know what comes next',
        description: 'Keep track of the steps toward starting your college journey.',
        color: 'bg-amber-100 text-amber-800',
    },
];

const steps = [
    { number: '01', title: 'Create your account', description: 'Sign up with your name and email to begin.' },
    { number: '02', title: 'Choose your program', description: 'Explore college courses and find the right fit for you.' },
    { number: '03', title: 'Start your enrollment', description: 'Complete the next steps toward joining the college.' },
];

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <Head title="Enroll in College Online | Student Hub">
                <meta name="description" content="Explore college programs and take the first steps toward enrollment online with Student Hub." />
            </Head>

            <div className="min-h-screen overflow-hidden bg-[#f7f9fc] text-slate-900">
                <header className="relative z-10 border-b border-slate-200/80 bg-white/90 backdrop-blur">
                    <div className="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-y-3 px-4 py-3 sm:flex-nowrap sm:px-8 sm:py-4 lg:px-10">
                        <Link href={route('home')} className="flex items-center gap-3" aria-label="Student Hub home">
                            <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-slate-900 text-cyan-300 shadow-sm">
                                <GraduationCap className="h-5 w-5" />
                            </span>
                            <span>
                                <span className="block text-[10px] font-semibold tracking-[0.23em] text-slate-500 uppercase">Student portal</span>
                                <span className="block text-base leading-tight font-semibold text-slate-900">Student Hub</span>
                            </span>
                        </Link>

                        <nav aria-label="Main navigation" className="hidden items-center gap-8 md:flex">
                            <a href="#features" className="text-sm font-medium text-slate-600 transition hover:text-slate-950">
                                Features
                            </a>
                            <a href="#how-it-works" className="text-sm font-medium text-slate-600 transition hover:text-slate-950">
                                How it works
                            </a>
                        </nav>

                        <div className="flex w-full items-center justify-end gap-2 sm:w-auto sm:gap-3">
                            {auth.user ? (
                                <Link
                                    href={route('dashboard')}
                                    className="inline-flex h-10 items-center gap-2 rounded-xl bg-slate-900 px-4 text-sm font-medium text-white transition hover:bg-slate-800"
                                >
                                    Go to your portal <ArrowRight className="h-4 w-4" />
                                </Link>
                            ) : (
                                <>
                                    <Link
                                        href={route('login')}
                                        className="inline-flex h-10 items-center rounded-xl px-3 text-sm font-medium text-slate-700 transition hover:bg-slate-100 sm:px-4"
                                    >
                                        Log in
                                    </Link>
                                    <Link
                                        href={route('register')}
                                        className="inline-flex h-10 items-center gap-2 rounded-xl bg-slate-900 px-3 text-sm font-medium text-white transition hover:bg-slate-800 sm:px-5"
                                    >
                                        <span className="sm:hidden">Enroll</span>
                                        <span className="hidden sm:inline">Start your enrollment</span>
                                        <ArrowRight className="h-4 w-4" />
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                </header>

                <main>
                    <section className="relative isolate">
                        <div className="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_75%_20%,rgba(34,211,238,0.12),transparent_35%),linear-gradient(180deg,#ffffff_0%,#f7f9fc_100%)]" />
                        <div className="mx-auto grid max-w-7xl items-center gap-12 px-5 pt-16 pb-20 sm:px-8 sm:pt-20 lg:grid-cols-[1fr_0.95fr] lg:gap-16 lg:px-10 lg:pt-24 lg:pb-28">
                            <div className="max-w-2xl">
                                <div className="mb-6 inline-flex items-center gap-2 rounded-full border border-cyan-200 bg-cyan-50 px-3.5 py-1.5 text-xs font-semibold tracking-wide text-cyan-900">
                                    <Sparkles className="h-3.5 w-3.5" />
                                    Your college journey starts here
                                </div>
                                <h1 className="text-4xl leading-[1.08] font-semibold tracking-tight text-slate-950 sm:text-5xl lg:text-6xl">
                                    Take the first step
                                    <span className="block text-cyan-700">toward college.</span>
                                </h1>
                                <p className="mt-6 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8">
                                    Explore college programs and start your enrollment online—all in one place, at your own pace.
                                </p>

                                <div className="mt-8 flex flex-col gap-3 sm:flex-row">
                                    <Link
                                        href={auth.user ? route('dashboard') : route('register')}
                                        className="inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-slate-900 px-6 text-sm font-semibold text-white shadow-lg shadow-slate-900/10 transition hover:-translate-y-0.5 hover:bg-slate-800"
                                    >
                                        {auth.user ? 'Continue to your portal' : 'Create your account'}
                                        <ArrowRight className="h-4 w-4" />
                                    </Link>
                                    <a
                                        href="#features"
                                        className="inline-flex h-12 items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 text-sm font-semibold text-slate-700 transition hover:border-slate-300 hover:bg-slate-50"
                                    >
                                        See how it works <ArrowDown className="h-4 w-4" />
                                    </a>
                                </div>

                                <div className="mt-8 flex flex-wrap items-center gap-x-6 gap-y-3 text-sm text-slate-600">
                                    <span className="inline-flex items-center gap-2">
                                        <ShieldCheck className="h-4 w-4 text-cyan-700" />
                                        Account-protected access
                                    </span>
                                    <span className="inline-flex items-center gap-2">
                                        <Check className="h-4 w-4 text-cyan-700" />
                                        Your next steps, made clear
                                    </span>
                                </div>
                            </div>

                            <div className="relative mx-auto w-full max-w-xl lg:ml-auto">
                                <div className="absolute -inset-5 rounded-[2.5rem] bg-cyan-200/40 blur-3xl" />
                                <div className="relative overflow-hidden rounded-[1.75rem] border border-slate-200/80 bg-white p-4 shadow-2xl shadow-slate-900/10 sm:p-6">
                                    <div className="flex items-center justify-between border-b border-slate-100 pb-4">
                                        <div className="flex items-center gap-3">
                                            <span className="flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-50 text-cyan-800">
                                                <GraduationCap className="h-5 w-5" />
                                            </span>
                                            <div>
                                                <p className="text-sm font-semibold text-slate-900">Your enrollment journey</p>
                                                <p className="mt-0.5 text-xs text-slate-500">Your path to starting college</p>
                                            </div>
                                        </div>
                                        <span className="rounded-full bg-emerald-50 px-2.5 py-1 text-[11px] font-medium text-emerald-700">
                                            Portal preview
                                        </span>
                                    </div>

                                    <div className="grid gap-3 py-5 sm:grid-cols-2">
                                        <div className="rounded-2xl bg-slate-50 p-4">
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs font-medium text-slate-500">College programs</span>
                                                <BookOpenCheck className="h-4 w-4 text-cyan-700" />
                                            </div>
                                            <p className="mt-5 text-lg font-semibold text-slate-900">Find your program</p>
                                            <p className="mt-1 text-xs text-slate-500">Explore your course options</p>
                                            <div className="mt-4 h-1.5 rounded-full bg-slate-200">
                                                <div className="h-1.5 w-3/4 rounded-full bg-cyan-600" />
                                            </div>
                                        </div>
                                        <div className="rounded-2xl bg-slate-50 p-4">
                                            <div className="flex items-center justify-between">
                                                <span className="text-xs font-medium text-slate-500">Enrollment</span>
                                                <ClipboardCheck className="h-4 w-4 text-indigo-700" />
                                            </div>
                                            <p className="mt-5 text-lg font-semibold text-slate-900">Apply online</p>
                                            <p className="mt-1 text-xs text-slate-500">Take the next step from anywhere</p>
                                            <div className="mt-4 h-1.5 rounded-full bg-slate-200">
                                                <div className="h-1.5 w-2/3 rounded-full bg-indigo-500" />
                                            </div>
                                        </div>
                                    </div>

                                    <div className="rounded-2xl border border-slate-100 bg-white p-4">
                                        <div className="mb-4 flex items-center justify-between">
                                            <div>
                                                <p className="text-sm font-semibold text-slate-900">Your path to college</p>
                                                <p className="mt-1 text-xs text-slate-500">A simple guide to getting started</p>
                                            </div>
                                            <CalendarDays className="h-5 w-5 text-slate-400" />
                                        </div>
                                        <div className="space-y-3">
                                            {['Create your account', 'Choose your program', 'Start your enrollment'].map((item, index) => (
                                                <div key={item} className="flex items-center gap-3">
                                                    <span
                                                        className={`flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-semibold ${
                                                            index === 0 ? 'bg-cyan-100 text-cyan-800' : 'bg-slate-100 text-slate-500'
                                                        }`}
                                                    >
                                                        {`0${index + 1}`}
                                                    </span>
                                                    <span className="text-sm text-slate-700">{item}</span>
                                                    {index === 0 && <span className="ml-auto text-[11px] font-medium text-cyan-800">Start here</span>}
                                                </div>
                                            ))}
                                        </div>
                                    </div>
                                    <p className="mt-4 text-center text-[11px] text-slate-400">A preview of your online enrollment journey</p>
                                </div>
                            </div>
                        </div>
                    </section>

                    <section id="features" className="scroll-mt-20 border-y border-slate-200/80 bg-white py-20 sm:py-24">
                        <div className="mx-auto max-w-7xl px-5 sm:px-8 lg:px-10">
                            <div className="mx-auto max-w-2xl text-center">
                                <p className="text-xs font-semibold tracking-[0.2em] text-cyan-800 uppercase">Made for future students</p>
                                <h2 className="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">
                                    Your first steps, all in one place.
                                </h2>
                                <p className="mt-4 text-base leading-7 text-slate-600">
                                    Find a course, get ready to apply, and take the next step toward college.
                                </p>
                            </div>

                            <div className="mt-12 grid gap-5 md:grid-cols-3">
                                {features.map(({ icon: Icon, title, description, color }) => (
                                    <article
                                        key={title}
                                        className="group rounded-2xl border border-slate-200 bg-white p-6 transition duration-200 hover:-translate-y-1 hover:border-cyan-200 hover:shadow-xl hover:shadow-slate-900/5"
                                    >
                                        <span className={`flex h-12 w-12 items-center justify-center rounded-2xl ${color}`}>
                                            <Icon className="h-5 w-5" />
                                        </span>
                                        <h3 className="mt-5 text-lg font-semibold text-slate-900">{title}</h3>
                                        <p className="mt-2 text-sm leading-6 text-slate-600">{description}</p>
                                        <span className="mt-5 inline-flex items-center gap-1 text-sm font-medium text-cyan-800 transition group-hover:gap-2">
                                            Get started <ArrowRight className="h-4 w-4" />
                                        </span>
                                    </article>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section id="how-it-works" className="scroll-mt-20 py-20 sm:py-24">
                        <div className="mx-auto grid max-w-7xl gap-12 px-5 sm:px-8 lg:grid-cols-[0.8fr_1.2fr] lg:items-center lg:gap-20 lg:px-10">
                            <div>
                                <p className="text-xs font-semibold tracking-[0.2em] text-cyan-800 uppercase">Getting started</p>
                                <h2 className="mt-4 text-3xl font-semibold tracking-tight text-slate-950 sm:text-4xl">
                                    A few steps.
                                    <span className="block text-slate-500">A clearer start.</span>
                                </h2>
                                <p className="mt-5 max-w-md text-base leading-7 text-slate-600">
                                    Create an account, explore your options, and begin your college enrollment online.
                                </p>
                                <Link
                                    href={auth.user ? route('dashboard') : route('register')}
                                    className="mt-7 inline-flex h-11 items-center gap-2 rounded-xl bg-cyan-700 px-5 text-sm font-semibold text-white transition hover:bg-cyan-800"
                                >
                                    {auth.user ? 'Go to your portal' : 'Start your enrollment'} <ArrowRight className="h-4 w-4" />
                                </Link>
                            </div>

                            <div className="space-y-3">
                                {steps.map(({ number, title, description }) => (
                                    <div key={number} className="flex gap-4 rounded-2xl border border-slate-200 bg-white p-5 sm:gap-5 sm:p-6">
                                        <span className="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-slate-100 text-sm font-semibold text-slate-700">
                                            {number}
                                        </span>
                                        <div>
                                            <h3 className="font-semibold text-slate-900">{title}</h3>
                                            <p className="mt-1 text-sm leading-6 text-slate-600">{description}</p>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section className="px-5 pb-20 sm:px-8 sm:pb-24 lg:px-10">
                        <div className="mx-auto max-w-7xl overflow-hidden rounded-[2rem] bg-slate-900 px-6 py-12 text-center sm:px-12 sm:py-16">
                            <div className="mx-auto max-w-2xl">
                                <span className="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-cyan-400/15 text-cyan-300">
                                    <GraduationCap className="h-6 w-6" />
                                </span>
                                <h2 className="mt-5 text-3xl font-semibold tracking-tight text-white sm:text-4xl">Ready to take the next step?</h2>
                                <p className="mt-4 text-base leading-7 text-slate-300">
                                    Create your account and take the next step toward enrolling in college.
                                </p>
                                <Link
                                    href={auth.user ? route('dashboard') : route('register')}
                                    className="mt-7 inline-flex h-12 items-center justify-center gap-2 rounded-xl bg-white px-6 text-sm font-semibold text-slate-900 transition hover:bg-cyan-50"
                                >
                                    {auth.user ? 'Continue to your portal' : 'Create your account'} <ArrowRight className="h-4 w-4" />
                                </Link>
                            </div>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-200 bg-white">
                    <div className="mx-auto flex max-w-7xl flex-col gap-4 px-5 py-6 sm:flex-row sm:items-center sm:justify-between sm:px-8 lg:px-10">
                        <Link href={route('home')} className="inline-flex items-center gap-2.5 text-sm font-semibold text-slate-800">
                            <GraduationCap className="h-5 w-5 text-cyan-800" />
                            Student Hub
                        </Link>
                        <p className="text-xs text-slate-500">Student Enrollment System</p>
                        <div className="flex items-center gap-5 text-sm font-medium text-slate-600">
                            {auth.user ? (
                                <Link href={route('dashboard')} className="transition hover:text-slate-950">
                                    My portal
                                </Link>
                            ) : (
                                <>
                                    <Link href={route('login')} className="transition hover:text-slate-950">
                                        Log in
                                    </Link>
                                    <Link href={route('register')} className="transition hover:text-slate-950">
                                        Register
                                    </Link>
                                </>
                            )}
                        </div>
                    </div>
                </footer>
            </div>
        </>
    );
}
