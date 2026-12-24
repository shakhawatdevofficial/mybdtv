import { Form, Link } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { AuthLayout, authLinkClass } from '@/layouts/auth-layout';

export default function ForgotPassword() {
    return (
        <AuthLayout
            title="Reset your password"
            description="Enter your account email and we will send you a link to choose a new password."
            footer={
                <Link href="/login" className={authLinkClass}>
                    Back to sign in
                </Link>
            }
        >
            <Form action="/forgot-password" method="post" resetOnSuccess className="space-y-5">
                {({ errors, processing }) => (
                    <>
                        <Input label="Email" name="email" type="email" autoComplete="email" required autoFocus error={errors.email} />
                        <Button className="w-full" disabled={processing}>
                            {processing ? 'Sending…' : 'Send reset link'}
                        </Button>
                    </>
                )}
            </Form>
        </AuthLayout>
    );
}
