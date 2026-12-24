import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AuthLayout, authLinkClass } from '@/layouts/auth-layout';

interface ResetPasswordProps {
    token: string;
    email: string;
}

export default function ResetPassword({ token, email }: ResetPasswordProps) {
    return (
        <AuthLayout
            title="Choose a new password"
            description="This signs you out on every device."
            footer={
                <Link href="/forgot-password" className={authLinkClass}>
                    Request a new link
                </Link>
            }
        >
            <Form
                action="/reset-password"
                method="post"
                transform={(data) => ({ ...data, token })}
                resetOnError={['password', 'password_confirmation']}
                className="space-y-5"
            >
                {({ errors, processing }) => (
                    <>
                        <Input
                            label="Email"
                            name="email"
                            type="email"
                            defaultValue={email}
                            autoComplete="email"
                            required
                            error={errors.email}
                        />
                        <Input
                            label="New password"
                            name="password"
                            type="password"
                            autoComplete="new-password"
                            required
                            hint="At least 8 characters, with letters and numbers."
                            error={errors.password}
                        />
                        <Input
                            label="Confirm new password"
                            name="password_confirmation"
                            type="password"
                            autoComplete="new-password"
                            required
                        />
                        <Button className="w-full" disabled={processing}>
                            {processing ? 'Saving…' : 'Reset password'}
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
