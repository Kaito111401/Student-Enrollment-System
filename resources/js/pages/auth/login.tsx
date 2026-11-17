import { Head, Link, useForm } from '@inertiajs/react';
import { ArrowRight, BookOpenCheck, GraduationCap, LoaderCircle, ShieldCheck } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

interface LoginForm {
    [key: string]: string | boolean;
    email: string;
    password: string;
    remember: boolean;
}

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

export default function Login({ status, canResetPassword }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm<LoginForm>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login', {}, false), {
            onFinish: () => reset('password'),
        });
    };

    const highlights = [
        { icon: BookOpenCheck, title: 'Continue your enrollment', description: 'Pick up where you left off on your journey to college.' },
        { icon: ShieldCheck, title: 'Your secure student account', description: 'Sign in to access your student enrollment portal.' },
    ];

    return (
        <>
            <Head title="Student Login" />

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
                                    <p className="text-sm font-medium tracking-[0.2em] text-cyan-200/80 uppercase">Welcome back</p>
                                    <h1 className="max-w-lg text-4xl leading-tight font-semibold text-white xl:text-5xl">
                                        Your college journey is waiting.
                                    </h1>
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
                                <p className="font-medium">“Every step toward college is a step toward your future.”</p>
                            </div>
                        </div>
                    </aside>

                    <main className="flex items-center justify-center bg-slate-950 px-5 py-10 sm:px-8 lg:bg-slate-900/80">
                        <div className="w-full max-w-md rounded-[28px] border border-slate-700/70 bg-white p-6 shadow-2xl shadow-slate-950/50 sm:p-8">
                            <Link href={route('home')} className="mb-8 inline-flex items-center gap-3 text-slate-900">
                                <div className="flex h-11 w-11 items-center justify-center rounded-2xl bg-slate-900 text-white shadow-sm">
                                    <GraduationCap className="h-5 w-5" />
                                </div>
                                <div>
                                    <p className="text-[11px] font-medium tracking-[0.25em] text-slate-500 uppercase">Student portal</p>
                                    <span className="text-lg font-semibold">Student hub</span>
                                </div>
                            </Link>

                            <div className="mb-8 space-y-2">
                                <span className="inline-flex rounded-full border border-cyan-200 bg-cyan-50 px-2.5 py-1 text-[11px] font-medium tracking-[0.2em] text-cyan-700 uppercase">
                                    Continue your enrollment
                                </span>
                                <h2 className="text-3xl font-semibold tracking-tight text-slate-900">Welcome back</h2>
                                <p className="text-sm text-slate-600">Sign in to continue your college enrollment journey.</p>
                            </div>

                            <form className="space-y-5" onSubmit={submit}>
                                <div className="grid gap-5">
                                    <div className="grid gap-2">
                                        <Label htmlFor="email" className="text-sm font-medium text-slate-700">
                                            Email address
                                        </Label>
                                        <Input
                                            id="email"
                                            type="email"
                                            required
                                            autoFocus
                                            tabIndex={1}
                                            autoComplete="email"
                                            value={data.email}
                                            onChange={(e) => setData('email', e.target.value)}
                                            placeholder="name@example.com"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.email} />
                                    </div>

                                    <div className="grid gap-2">
                                        <div className="flex items-center justify-between">
                                            <Label htmlFor="password" className="text-sm font-medium text-slate-700">
                                                Password
                                            </Label>
                                            {canResetPassword && (
                                                <TextLink
                                                    href={route('password.request')}
                                                    className="text-sm text-cyan-700 hover:text-cyan-800"
                                                    tabIndex={5}
                                                >
                                                    Forgot password?
                                                </TextLink>
                                            )}
                                        </div>
                                        <Input
                                            id="password"
                                            type="password"
                                            required
                                            tabIndex={2}
                                            autoComplete="current-password"
                                            value={data.password}
                                            onChange={(e) => setData('password', e.target.value)}
                                            placeholder="Enter your password"
                                            className="h-11 rounded-xl border-slate-200 bg-slate-50 px-3.5 text-slate-900 placeholder:text-slate-400 focus-visible:ring-cyan-500"
                                        />
                                        <InputError message={errors.password} />
                                    </div>

                                    <div className="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5">
                                        <div className="flex items-center gap-3">
                                            <Checkbox
                                                id="remember"
                                                name="remember"
                                                tabIndex={3}
                                                checked={data.remember}
                                                onCheckedChange={(checked) => setData('remember', checked === true)}
                                            />
                                            <Label htmlFor="remember" className="text-sm text-slate-700">
                                                Remember me
                                            </Label>
                                        </div>
                                    </div>
                                </div>

                                <Button
                                    type="submit"
                                    className="mt-2 h-11 w-full rounded-xl bg-slate-900 text-sm font-medium text-white hover:bg-slate-800"
                                    tabIndex={4}
                                    disabled={processing}
                                >
                                    {processing ? <LoaderCircle className="h-4 w-4 animate-spin" /> : <ArrowRight className="h-4 w-4" />}
                                    <span>{processing ? 'Signing in...' : 'Sign in to your portal'}</span>
                                </Button>
                            </form>

                            {status && (
                                <div className="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-center text-sm font-medium text-emerald-700">
                                    {status}
                                </div>
                            )}

                            <div className="mt-6 text-center text-sm text-slate-600">
                                Don&apos;t have an account?{' '}
                                <TextLink href={route('register')} tabIndex={5} className="font-medium text-cyan-700 hover:text-cyan-800">
                                    Create a student account
                                </TextLink>
                            </div>
                        </div>
                    </main>
                </div>
            </div>
        </>
    );
}
