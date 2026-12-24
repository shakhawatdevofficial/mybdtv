import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AuthLayout, authLinkClass } from '@/layouts/auth-layout';

export default function Login() {
    return (
        <AuthLayout
            title="Sign in"
            description="Use the email or phone number of your MyBDTV account."
            footer={
                <>
                    New to MyBDTV?{' '}
                    <Link href="/register" className={authLinkClass}>
                        Create an account
                    </Link>
                </>
            }
        >
            <Form action="/login" method="post" resetOnError={['password']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Input label="Email or phone" name="login" autoComplete="username" required autoFocus error={errors.login} />
                        <Input
                            label="Password"
                            name="password"
                            type="password"
                            autoComplete="current-password"
                            required
                            error={errors.password}
                        />
                        <div className="flex items-center justify-between text-sm">
                            <label className="flex items-center gap-2 text-slate-700">
                                <input type="checkbox" name="remember" value="1" className="size-4 accent-emerald-600" />
                                Remember me
                            </label>
                            <Link href="/forgot-password" className={authLinkClass}>
                                Forgot password?
                            </Link>
                        </div>
                        <Button className="w-full" disabled={processing}>
                            {processing ? 'Signing in…' : 'Sign in'}
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
