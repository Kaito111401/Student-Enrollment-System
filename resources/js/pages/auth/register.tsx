import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight, BookOpenCheck, GraduationCap, LoaderCircle, ShieldCheck } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface RegisterForm {
    [key: string]: string;
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register', {}, false), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    const highlights = [
        { icon: BookOpenCheck, title: 'Explore college programs', description: 'Discover course options and find a path that fits your goals.' },
        { icon: ShieldCheck, title: 'A secure first step', description: 'Create a protected account to begin your online enrollment journey.' },
    ];

    return (
        <>
            <Head title="Create Your Student Account" />

            <div className="min-h-svh bg-slate-950 text-slate-100">
                <div className="mx-auto grid min-h-svh max-w-7xl lg:grid-cols-[1.15fr_0.85fr]">
                    <aside className="relative hidden overflow-hidden bg-[radial-gradient(circle_at_top_left,_rgba(56,189,248,0.25),_transparent_35%),linear-gradient(135deg,_#0f172a_0%,_#111827_40%,_#0b1120_100%)] lg:flex">
                        <div className="absolute inset-0 bg-[linear-gradient(120deg,rgba(15,23,42,0.2),rgba(15,23,42,0.7))]" />

                        <div className="relative z-10 flex w-full flex-col justify-between p-10 xl:p-12">
                            <div className="flex items-center gap-3">
                                <div className="flex h-12 w-12 items-center justify-center rounded-2xl border border-white/15 bg-white/10 backdrop-blur-sm">
                                    <GraduationCap className="h-6 w-6 text-cyan-300" />
                                </div>
                                <div>
                                    <p className="text-xs font-medium tracking-[0.28em] text-cyan-100/75 uppercase">Student portal</p>
                                    <h2 className="text-2xl font-semibold text-white">Student Hub</h2>
                                </div>
                            </div>

                            <div className="space-y-8">
                                <div className="space-y-4">
                                    <p className="text-sm font-medium tracking-[0.2em] text-cyan-200/80 uppercase">Start your college journey</p>
                                    <h1 className="max-w-lg text-4xl leading-tight font-semibold text-white xl:text-5xl">
                                        Your future starts with a first step.
                                    </h1>
                                    <p className="max-w-lg text-base leading-relaxed text-slate-300">
                                        Create your account to explore college programs and begin your enrollment online.
                                    </p>
                                </div>

                                <div className="space-y-4">
                                    {highlights.map(({ icon: Icon, title, description }) => (
                                        <div
                                            key={title}
                                            className="flex items-start gap-3 rounded-2xl border border-white/10 bg-white/5 p-4 backdrop-blur-sm"
                                        >
                                            <div className="mt-0.5 flex h-10 w-10 items-center justify-center rounded-xl bg-cyan-400/15 text-cyan-200 ring-1 ring-cyan-300/20">
                                                <Icon className="h-5 w-5" />
                                            </div>
                                            <div>
                                                <p className="text-base font-medium text-white">{title}</p>
                                                <p className="mt-1 text-sm text-slate-300">{description}</p>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>

                            <div className="rounded-2xl border border-cyan-400/20 bg-cyan-400/10 p-4 text-sm text-cyan-50 shadow-lg shadow-cyan-950/25">
                                <p className="font-medium">One account is your first step toward enrolling in college.</p>
                            </div>
                        </div>
                    </aside>

                    <main className="flex items-center justify-center bg-slate-950 px-5 py-8 sm:px-8 lg:bg-slate-900/80">
                        <div className="w-full max-w-md rounded-[28px] border border-slate-700/70 bg-white p-6 shadow-2xl shadow-slate-950/50 sm:p-8">
                            <Link href={route('home')} className="mb-6 inline-flex items-center gap-3 text-slate-900">
                                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-sm">
                                    <GraduationCap className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-[11px] font-medium tracking-[0.25em] text-slate-500 uppercase">Student portal</p>
                                    <span className="text-lg font-semibold">Student hub</span>
                                </div>
                            </Link>

                            <div className="mb-6 space-y-2">
                                <span className="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-2.5 py-1 text-[11px] font-medium tracking-[0.2em] text-cyan-700 uppercase">
                                    Your college journey
                                </span>
                                <h2 className="text-3xl font-semibold tracking-tight text-slate-900">Create your student account</h2>
                                <p className="text-sm text-slate-600">Enter your details to get started with your online college enrollment.</p>
                            </div>

                            <form className="space-y-4" onSubmit={submit}>
                                <div className="grid gap-4">
                                    <div className="grid gap-2">
                                        <Label htmlFor="name" className="text-sm font-medium text-slate-700">
                                            Full name
                                        </Label>
                                        <Input
                                            id="name"
                                            type="text"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="name"
                                            value={data.name}
                                            onChange={(e) => setData('name', e.target.value)}
                                            disabled={processing}
                                            placeholder="Your full name"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.name} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="email" className="text-sm font-medium text-slate-700">
                                            Email address
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            required
                                            tabIndex={2}
                                            autoComplete="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            disabled={processing}
                                            placeholder="name@example.com"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password" className="text-sm font-medium text-slate-700">
                                            Password
                                        </Label>
                                        <Input
                                            id="password"
                                            type="password"
                                            required
                                            tabIndex={3}
                                            autoComplete="new-password"
                                            value={data.password}
                                            onChange={(e) => setData('password', e.target.value)}
                                            disabled={processing}
                                            placeholder="Create a password"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="grid gap-2">
                                        <Label htmlFor="password_confirmation" className="text-sm font-medium text-slate-700">
                                            Confirm password
                                        </Label>
                                        <Input
                                            id="password_confirmation"
                                            type="password"
                                            required
                                            tabIndex={4}
                                            autoComplete="new-password"
                                            value={data.password_confirmation}
                                            onChange={(e) => setData('password_confirmation', e.target.value)}
                                            disabled={processing}
                                            placeholder="Re-enter your password"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.password_confirmation} />
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    className="mt-2 h-11 w-full rounded-xl bg-slate-900 text-sm font-medium text-white hover:bg-slate-800"
                                    tabIndex={5}
                                    disabled={processing}
                                >
                                    {processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <ArrowRight className="h-4 w-4" />}
                                    <span>{processing ? 'Creating account...' : 'Create student account'}</span>
                                </Button>
                            </form>

                            <div className="mt-6 text-center text-sm text-slate-600">
                                Already have an account?{' '}
                                <TextLink href={route('login')} tabIndex={6} className="font-medium text-cyan-700 hover:text-cyan-800">
                                    Log in
                                </TextLink>
                            </div>
                        </div>
                    </main>
                </div>
            </div>
        </>
    );
}
