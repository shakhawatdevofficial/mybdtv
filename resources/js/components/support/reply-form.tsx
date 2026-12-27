import { useForm } from '@inertiajs/react';
import { Send } from 'lucide-react';
import type { SyntheticEvent } from 'react';
import { ImagePicker } from '@/components/support/image-picker';
import { Button } from '@/components/ui/button';
import { Textarea } from '@/components/ui/input';
import { imageError } from '@/lib/image-error';

export function ReplyForm({ url }: { url: string }) {
    const { data, setData, post, processing, errors, reset } = useForm({ body: '', images: [] as File[] });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post(url, { preserveScroll: true, onSuccess: (page) => !page.props.flash.error && reset() });
    };

    return (
        <form onSubmit={submit} className="space-y-4 border-t border-slate-100 p-4 sm:p-6">
            <Textarea
                label="Your reply"
                rows={4}
                maxLength={5000}
                required
                value={data.body}
                error={errors.body}
                onChange={(event) => setData('body', event.target.value)}
            />
            <ImagePicker images={data.images} error={imageError(errors)} onChange={(images) => setData('images', images)} />
            <Button disabled={processing} className="max-sm:w-full">
                <Send className="size-4" />
                {processing ? 'Sending…' : 'Send reply'}
            </Button>
        </form>
    );
}
