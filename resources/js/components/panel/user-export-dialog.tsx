import { Download } from 'lucide-react';
import { useId } from 'react';
import { Button } from '@/components/ui/button';
import { Modal } from '@/components/ui/modal';
import type { RoleOption } from '@/types';

interface UserExportDialogProps {
    isOpen: boolean;
    roles: RoleOption[];
    /** The filters of the list, chosen in advance. */
    role: string;
    active: string;
    onClose: () => void;
}

const selectClass =
    'mt-1.5 h-11 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 transition-[border-color,box-shadow] duration-200 hover:border-slate-400 focus:border-accent-500 focus:ring-2 focus:ring-accent-500/20 focus:outline-none';

/** Asks which users to export. The form is a plain one because it downloads a file. */
export function UserExportDialog({ isOpen, roles, role, active, onClose }: UserExportDialogProps) {
    const id = useId();

    return (
        <Modal isOpen={isOpen} onClose={onClose} aria-labelledby={`${id}-title`} aria-describedby={`${id}-description`}>
            <form key={`${role}-${active}`} action="/admin/users/export" method="get" onSubmit={onClose} className="p-6">
                <h2 id={`${id}-title`} className="text-lg font-semibold text-slate-900">
                    Export users
                </h2>
                <p id={`${id}-description`} className="mt-1 text-sm leading-6 text-slate-500">
                    Choose who to include. You get a CSV file that opens in Excel.
                </p>
                <div className="mt-5 grid gap-4 sm:grid-cols-2">
                    <label className="text-sm font-medium text-slate-700">
                        Role
                        <select name="role" defaultValue={role} className={selectClass}>
                            <option value="">All roles</option>
                            {roles.map((option) => (
                                <option key={option.value} value={option.value}>
                                    {option.label}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="text-sm font-medium text-slate-700">
                        Status
                        <select name="active" defaultValue={active} className={selectClass}>
                            <option value="">Any status</option>
                            <option value="1">Active</option>
                            <option value="0">Inactive</option>
                        </select>
                    </label>
                </div>
                <div className="mt-6 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                    <Button type="button" variant="secondary" onClick={onClose}>
                        Cancel
                    </Button>
                    <Button>
                        <Download className="size-4" />
                        Export
                    </Button>
                </div>
            </form>
        </Modal>
    );
}
