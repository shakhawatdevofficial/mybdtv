import { Link, useForm, usePoll } from '@inertiajs/react';
import { Send } from 'lucide-react';
import { type SyntheticEvent, useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input, Textarea } from '@/components/ui/input';
import { PanelLayout } from '@/layouts/panel-layout';

interface CampaignData {
    id: number;
    subject: string;
    recipients_count: number;
    sent_count: number;
    failed_count: number;
    created_at: string;
}

interface CampaignsProps {
    campaigns: CampaignData[];
    activeSubscribers: number;
    isMailConfigured: boolean;
}

function CampaignProgress({ campaign }: { campaign: CampaignData }) {
    const done = campaign.sent_count + campaign.failed_count;
    const percent = campaign.recipients_count === 0 ? 100 : Math.min(100, (done / campaign.recipients_count) * 100);

    return (
        <li className="px-5 py-3.5 sm:px-6">
            <div className="flex justify-between gap-4 text-sm">
                <p className="min-w-0 truncate font-medium">{campaign.subject}</p>
                <p className="shrink-0 text-slate-500 tabular-nums">
                    {campaign.sent_count.toLocaleString('en-US')} of {campaign.recipients_count.toLocaleString('en-US')} sent
                </p>
            </div>
            <div className="mt-2 h-1 overflow-hidden rounded-full bg-slate-100">
                <div className="h-full bg-accent-600 transition-[width] duration-500" style={{ width: `${percent}%` }} />
            </div>
            <p className="mt-1.5 text-xs text-slate-500">
                {campaign.created_at}
                {campaign.failed_count > 0 && <span className="text-red-600">, {campaign.failed_count.toLocaleString('en-US')} failed</span>}
            </p>
        </li>
    );
}

export default function Campaigns({ campaigns, activeSubscribers, isMailConfigured }: CampaignsProps) {
    const { data, setData, post, processing, errors, reset } = useForm({ subject: '', body: '', button_label: '', button_url: '' });
    const isSending = campaigns.some((campaign) => campaign.sent_count + campaign.failed_count < campaign.recipients_count);
    const { start, stop } = usePoll(5000, { only: ['campaigns'] }, { autoStart: false });

    useEffect(() => {
        if (isSending) {
            start();
        }

        return stop;
    }, [isSending, start, stop]);

    const send = (event: SyntheticEvent) => {
        event.preventDefault();
        post('/admin/campaigns', {
            preserveScroll: true,
            onSuccess: (page) => {
                if (!page.props.flash.error) {
                    reset();
                }
            },
        });
    };

    return (
        <PanelLayout title="Campaigns" description="Promotional email to everyone who confirmed their subscription.">
            <div className="grid items-start gap-4 lg:grid-cols-5">
                <Card
                    title="New campaign"
                    description={`${activeSubscribers.toLocaleString('en-US')} active ${activeSubscribers === 1 ? 'subscriber' : 'subscribers'}`}
                    className="lg:col-span-3"
                >
                    <form onSubmit={send} className="space-y-4 p-5 sm:p-6">
                        <Input
                            label="Subject"
                            required
                            maxLength={150}
                            value={data.subject}
                            onChange={(event) => setData('subject', event.target.value)}
                            error={errors.subject}
                        />
                        <Textarea
                            label="Message"
                            required
                            rows={9}
                            maxLength={10000}
                            value={data.body}
                            onChange={(event) => setData('body', event.target.value)}
                            error={errors.body}
                        />
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Input
                                label="Button text (optional)"
                                maxLength={40}
                                placeholder="See the offer"
                                value={data.button_label}
                                onChange={(event) => setData('button_label', event.target.value)}
                                error={errors.button_label}
                            />
                            <Input
                                label="Button link (optional)"
                                type="url"
                                placeholder="https://"
                                value={data.button_url}
                                onChange={(event) => setData('button_url', event.target.value)}
                                error={errors.button_url}
                            />
                        </div>
                        <p className="text-sm text-slate-500">The logo, your address and an unsubscribe link are added to every email.</p>
                        {!isMailConfigured && (
                            <p className="text-sm text-red-600">
                                Email cannot be sent yet.{' '}
                                <Link href="/admin/mail-settings" className="font-semibold underline">
                                    Set up the mail account
                                </Link>
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <Button disabled={processing || !isMailConfigured || activeSubscribers === 0}>
                                <Send className="size-4" />
                                Send to subscribers
                            </Button>
                            <Button
                                type="button"
                                variant="secondary"
                                disabled={processing || !isMailConfigured}
                                onClick={() => post('/admin/campaigns/preview', { preserveScroll: true, preserveState: true })}
                            >
                                Send me a preview
                            </Button>
                        </div>
                    </form>
                </Card>

                <Card title="Sent campaigns" className="min-w-0 lg:col-span-2">
                    {campaigns.length === 0 ? (
                        <p className="px-6 py-14 text-center text-sm text-slate-500">Campaigns you send will be listed here with their progress.</p>
                    ) : (
                        <ul className="divide-y divide-slate-100">
                            {campaigns.map((campaign) => (
                                <CampaignProgress key={campaign.id} campaign={campaign} />
                            ))}
                        </ul>
                    )}
                </Card>
            </div>
        </PanelLayout>
    );
}
