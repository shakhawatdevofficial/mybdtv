import { MessageImages } from '@/components/support/image-viewer';
import { Avatar } from '@/components/ui/avatar';
import type { SupportMessageData } from '@/types';

interface ConversationProps {
    messages: SupportMessageData[];
    /** Whether the support team is looking. Everyone sees their own messages on the right. */
    isSupport?: boolean;
}

export function Conversation({ messages, isSupport = false }: ConversationProps) {
    return (
        <ol className="space-y-5 p-4 sm:p-6">
            {messages.map((message) => {
                const isOwn = message.is_from_support === isSupport;

                return (
                    <li key={message.id} className={`flex animate-fade-up gap-3 ${isOwn ? 'flex-row-reverse' : ''}`}>
                        <Avatar name={message.sender_name} photoUrl={message.sender_photo_url} className="size-9 text-sm max-sm:hidden" />
                        <div className="max-w-[88%] min-w-0 sm:max-w-[75%]">
                            <p className={`mb-1 text-xs text-slate-500 ${isOwn ? 'text-right' : ''}`}>
                                <span className="font-semibold text-slate-700">{message.sender_name}</span>, {message.sent_at}
                            </p>
                            <div className={`rounded-xl px-4 py-3 ${isOwn ? 'bg-accent-50' : 'bg-slate-100'}`}>
                                <p className="text-sm leading-6 break-words whitespace-pre-line text-slate-800">{message.body}</p>
                                <MessageImages images={message.images} />
                            </div>
                        </div>
                    </li>
                );
            })}
        </ol>
    );
}
