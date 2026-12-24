import type { UserData } from '@/types';

/** What every account can see about itself on its dashboard. */
export function accountDetails(account: UserData) {
    return [
        { label: 'Email', value: account.email },
        { label: 'Phone', value: account.phone },
        { label: 'Account type', value: account.role_label },
        { label: 'Member since', value: account.joined_at },
    ];
}
