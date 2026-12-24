import { Mail, MapPin, Phone, Send } from 'lucide-react';
import { type FormEvent, type ReactNode, useState } from 'react';
import { supportTopics } from '@/data/home';
import { phoneInputProps } from '@/lib/phone';

interface FieldProps {
    label: string;
    isRequired?: boolean;
    className?: string;
    children: ReactNode;
}

function Field({ label, isRequired = false, className = '', children }: FieldProps) {
    return (
        <label className={`block ${className}`}>
            <span className="mb-1 block text-[10.5px] leading-[15px] font-bold tracking-wide text-slate-200 uppercase">
                {label} {isRequired && <span className="text-red-500">*</span>}
            </span>
            {children}
        </label>
    );
}

const inputClass =
    'h-[34px] w-full rounded-xl border border-white/20 px-3 text-xs text-white placeholder:text-slate-400';

function SupportForm() {
    const [isNoticeVisible, setIsNoticeVisible] = useState(false);

    // TODO: Post to the support request endpoint once it exists.
    const submit = (event: FormEvent) => {
        event.preventDefault();
        setIsNoticeVisible(true);
    };

    return (
        <form
            onSubmit={submit}
            className="rounded-2xl border border-white/15 bg-[#0a2214]/75 p-5 shadow-2xl backdrop-blur-md sm:p-7 sm:pb-[27px] lg:mt-[58px]"
        >
            <h3 className="text-xl leading-7 font-extrabold tracking-tight">Send Us a Support Request</h3>
            <p className="text-xs leading-5 text-slate-300">Fill up the form below and our support team will contact you promptly.</p>
            <div className="mt-3.5 grid gap-x-3 gap-y-[11px] sm:grid-cols-2">
                <Field label="Your Full Name" isRequired>
                    <input name="name" required autoComplete="name" placeholder="e.g. Tanvir Hasan" className={`${inputClass} bg-white/10`} />
                </Field>
                <Field label="Phone Number" isRequired>
                    <input name="phone" {...phoneInputProps} required className={`${inputClass} bg-white/10`} />
                </Field>
                <Field label="Email Address" isRequired>
                    <input name="email" type="email" required autoComplete="email" placeholder="e.g. name@example.com" className={`${inputClass} bg-white/10`} />
                </Field>
                <Field label="Topic / Service">
                    <select name="topic" className={`${inputClass} bg-[#04200f]`}>
                        {supportTopics.map((topic) => (
                            <option key={topic}>{topic}</option>
                        ))}
                    </select>
                </Field>
                <Field label="Message / Details" isRequired className="mt-1.5 sm:col-span-2">
                    <textarea
                        name="message"
                        required
                        placeholder="Tell us about your issue or inquiry..."
                        className={`${inputClass} block bg-white/10 min-h-[82px] py-2`}
                    />
                </Field>
            </div>
            <button
                type="submit"
                className="mt-6 flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-linear-to-r from-[#008f5a] to-[#00b270] text-sm font-bold shadow-lg transition hover:brightness-110"
            >
                <Send className="size-3.5" />
                Submit Request Now
            </button>
            {isNoticeVisible && (
                <p role="status" className="mt-3 text-xs text-slate-200">
                    Online requests are not available yet. Please call or email us instead.
                </p>
            )}
        </form>
    );
}

const cardClass = 'flex items-center gap-4 rounded-2xl border border-white/10 bg-white/5 px-4';
const iconClass = 'flex size-12 shrink-0 items-center justify-center rounded-xl';

export function ContactSection() {
    return (
        <section
            id="support"
            className="relative bg-[#032716] bg-cover bg-right text-white"
            style={{ backgroundImage: "url('/images/home/contact.webp')" }}
        >
            <div className="absolute inset-0 bg-linear-to-r from-[#042412]/92 via-[#042412]/80 via-45% to-[#042412]/46 max-lg:bg-[#042412]/60" />
            <div className="relative mx-auto grid max-w-[1280px] items-start gap-12 px-4 pt-20 pb-[79px] lg:grid-cols-[479fr_576fr] lg:gap-x-10 xl:grid-cols-[479px_576px] xl:gap-x-[104px] lg:px-8">
                <div>
                    <p className="inline-flex h-[27px] items-center gap-2 rounded-full border border-emerald-600/60 bg-emerald-900/50 px-3.5 text-xs font-bold text-emerald-300 uppercase">
                        <span className="size-2 rounded-full bg-emerald-500" />
                        Get in Touch
                    </p>
                    <h2 className="mt-6 text-5xl leading-[60px] font-extrabold tracking-tight">
                        Contact <span className="text-[#62e648]">Support</span>
                    </h2>
                    <span className="mt-3 block h-1 w-20 rounded-full bg-brand-red" />
                    <p className="mt-[17px] leading-6 text-slate-100">Need help? Our support team is always ready to assist you.</p>
                    <address className="mt-[29px] space-y-3.5 not-italic">
                        <div className={`${cardClass} h-[90px]`}>
                            <span className={`${iconClass} bg-[#008f5a]`}>
                                <Phone className="size-5" />
                            </span>
                            <div>
                                <p className="text-xs leading-[18px] font-bold">Support &amp; Hotline</p>
                                <a href="tel:+8801700000000" className="block text-sm leading-[21px] font-bold text-[#0bd08c]">
                                    +8801700000000
                                </a>
                                <p className="text-[11px] leading-4 text-slate-400">Available 9:00 AM - 11:00 PM (Everyday)</p>
                            </div>
                        </div>
                        <div className={`${cardClass} h-[82px]`}>
                            <span className={`${iconClass} bg-[#008f5a]`}>
                                <Mail className="size-5" />
                            </span>
                            <div>
                                <p className="text-xs leading-[18px] font-bold">Email Inquiry</p>
                                <a href="mailto:support@mybdtv.com" className="block text-sm leading-5 font-bold">
                                    support@mybdtv.com
                                </a>
                            </div>
                        </div>
                        <div className={`${cardClass} h-[82px]`}>
                            <span className={`${iconClass} border border-emerald-600/50 bg-emerald-600/30 text-emerald-400`}>
                                <MapPin className="size-5" />
                            </span>
                            <div>
                                <p className="text-xs leading-5 font-bold">Headquarters Office</p>
                                <p className="text-[12.5px] leading-5 text-slate-300">Dhaka, Bangladesh</p>
                            </div>
                        </div>
                    </address>
                </div>
                <SupportForm />
            </div>
        </section>
    );
}
