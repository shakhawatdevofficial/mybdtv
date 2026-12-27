import { Link, useForm } from '@inertiajs/react';
import { Send } from 'lucide-react';
import type { SyntheticEvent } from 'react';
import { ImagePicker } from '@/components/support/image-picker';
import { Button, buttonClass } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, Textarea } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';
import { imageError } from '@/lib/image-error';

export default function CreateSupportTicket() {
    const { data, setData, post, processing, errors } = useForm({ subject: '', body: '', images: [] as File[] });

    const submit = (event: SyntheticEvent) => {
        event.preventDefault();
        post('/support');
    };

    return (
        <PanelLayout title="New ticket" description="Describe the problem. Screenshots help us to find it faster.">
            <Card className="max-w-3xl">
                <form onSubmit={submit} className="space-y-5 p-5 sm:p-6">
                    <Input
                        label="Subject"
                        maxLength={150}
                        required
                        value={data.subject}
                        error={errors.subject}
                        onChange={(event) => setData('subject', event.target.value)}
                    />
                    <Textarea
                        label="What happens?"
                        rows={6}
                        maxLength={5000}
                        required
                        value={data.body}
                        error={errors.body}
                        onChange={(event) => setData('body', event.target.value)}
                    />
                    <ImagePicker images={data.images} error={imageError(errors)} onChange={(images) => setData('images', images)} />
                    <div className="flex flex-col-reverse gap-3 sm:flex-row">
                        <Link href="/support" className={buttonClass('secondary')}>
                            Cancel
                        </Link>
                        <Button disabled={processing}>
                            <Send className="size-4" />
                            {processing ? 'Sending…' : 'Send ticket'}
                        </Button>
                    </div>
                </form>
            </Card>
        </PanelLayout>
    );
}
