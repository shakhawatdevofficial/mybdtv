import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AuthLayout, authLinkClass } from '@/layouts/auth-layout';

export default function Register() {
    return (
        <AuthLayout
            title="Create your account"
            description="You can sign in later with either your email or your phone number."
            footer={
                <>
                    Already have an account?{' '}
                    <Link href="/login" className={authLinkClass}>
                        Sign in
                    </Link>
                </>
            }
        >
            <Form action="/register" method="post" resetOnError={['password', 'password_confirmation']} className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Input label="Full name" name="name" autoComplete="name" required autoFocus error={errors.name} />
                        <Input label="Email" name="email" type="email" autoComplete="email" required error={errors.email} />
                        <Input
                            label="Phone number"
                            name="phone"
                            type="tel"
                            autoComplete="tel"
                            placeholder="01712345678"
                            required
                            error={errors.phone}
                        />
                        <Input
                            label="Password"
                            name="password"
                            type="password"
                            autoComplete="new-password"
                            required
                            hint="At least 8 characters, with letters and numbers."
                            error={errors.password}
                        />
                        <Input
                            label="Confirm password"
                            name="password_confirmation"
                            type="password"
                            autoComplete="new-password"
                            required
                        />
                        <Button className="w-full" disabled={processing}>
                            {processing ? 'Creating account…' : 'Create account'}
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
