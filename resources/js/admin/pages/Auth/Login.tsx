import { Head, useForm, usePage } from '@inertiajs/react';
import type { FormEvent } from 'react';
import { Toasts } from '../../components/Toasts';
import { Button } from '../../components/ui/button';
import { Field } from '../../components/ui/field';
import { Input } from '../../components/ui/input';

export default function Login() {
    const { props } = usePage();
    const form = useForm({ email: '', password: '' });

    function submit(event: FormEvent) {
        event.preventDefault();
        form.post('/admin/login', { onFinish: () => form.reset('password') });
    }

    return (
        <>
            <Head title="Log in" />
            <Toasts />
            <main className="flex min-h-dvh items-center justify-center px-4 py-10">
                <div className="w-full max-w-sm">
                    <div className="mb-6 text-center">
                        <div aria-hidden className="text-5xl">
                            🥫
                        </div>
                        <h1 className="mt-2 text-2xl font-bold text-brand-800">{props.appName}</h1>
                        <p className="text-muted">Coordinator login</p>
                    </div>
                    <form
                        onSubmit={submit}
                        className="space-y-4 rounded-xl border border-line bg-white p-5 shadow-sm"
                        noValidate
                    >
                        <Field label="Email" htmlFor="email" error={form.errors.email}>
                            <Input
                                id="email"
                                type="email"
                                autoComplete="username"
                                inputMode="email"
                                autoFocus
                                required
                                value={form.data.email}
                                onChange={(e) => form.setData('email', e.target.value)}
                                aria-invalid={form.errors.email ? true : undefined}
                                aria-describedby={form.errors.email ? 'email-error' : undefined}
                            />
                        </Field>
                        <Field label="Password" htmlFor="password" error={form.errors.password}>
                            <Input
                                id="password"
                                type="password"
                                autoComplete="current-password"
                                required
                                value={form.data.password}
                                onChange={(e) => form.setData('password', e.target.value)}
                                aria-invalid={form.errors.password ? true : undefined}
                                aria-describedby={form.errors.password ? 'password-error' : undefined}
                            />
                        </Field>
                        <Button type="submit" className="w-full" disabled={form.processing}>
                            {form.processing ? 'Logging in…' : 'Log in'}
                        </Button>
                    </form>
                    <p className="mt-6 text-center text-sm">
                        <a href="/" className="font-semibold text-brand-700 underline underline-offset-2">
                            Go to the public page
                        </a>
                    </p>
                </div>
            </main>
        </>
    );
}
