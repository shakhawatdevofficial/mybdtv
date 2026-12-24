import { Form, Link } from '@inertiajs/react';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, PhoneInput, Select } from '@/components/ui/input';
import type { RoleOption, UserData } from '@/types';

interface UserFormProps {
    user?: UserData;
    roles: RoleOption[];
}

export function UserForm({ user, roles }: UserFormProps) {
    return (
        <Card className="max-w-3xl">
            <Form
                action={user ? `/admin/users/${user.id}` : '/admin/users'}
                method={user ? 'put' : 'post'}
                resetOnError={['password', 'password_confirmation']}
                className="p-5 sm:p-6"
            >
                {({ errors, processing }) => (
                    <>
                        <div className="grid gap-5 sm:grid-cols-2">
                            <Input label="Full name" name="name" defaultValue={user?.name} required error={errors.name} />
                            <Select label="Role" name="role" defaultValue={user?.role ?? 'user'} options={roles} error={errors.role} />
                            <Select
                                label="Status"
                                name="is_active"
                                defaultValue={(user?.is_active ?? true) ? '1' : '0'}
                                options={[
                                    { value: '1', label: 'Active' },
                                    { value: '0', label: 'Inactive' },
                                ]}
                                error={errors.is_active}
                            />
                            <Input label="Email" name="email" type="email" defaultValue={user?.email} required error={errors.email} />
                            <PhoneInput
                                label="Phone number"
                                name="phone"
                                defaultValue={user?.phone}
                                required
                                error={errors.phone}
                            />
                            <Input
                                label={user ? 'New password' : 'Password'}
                                name="password"
                                type="password"
                                autoComplete="new-password"
                                required={!user}
                                hint={user ? 'Leave empty to keep the current one.' : 'At least 8 characters, with letters and numbers.'}
                                error={errors.password}
                            />
                            <Input
                                label="Confirm password"
                                name="password_confirmation"
                                type="password"
                                autoComplete="new-password"
                                required={!user}
                            />
                        </div>
                        {user && (
                            <p className="mt-5 text-sm text-slate-500">Only active users can sign in. Changing the role, status or password signs this user out everywhere.</p>
                        )}
                        <div className="mt-6 flex gap-3">
                            <Button disabled={processing}>{processing ? 'Saving…' : user ? 'Save changes' : 'Create user'}</Button>
                            <Link href="/admin/users" className={buttonClass('secondary')}>
                                Cancel
                            </Link>
                        </div>
                    </>
                )}
            </Form>
        </Card>
    );
}
