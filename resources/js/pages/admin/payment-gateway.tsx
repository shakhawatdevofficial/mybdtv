import { GatewayCard } from '@/components/panel/gateway-card';
import { PanelLayout } from '@/layouts/panel-layout';

interface PaymentGatewayProps {
    dgepay: { base_url: string; client_id: string; is_active: boolean } | null;
    moneybag: { base_url: string; is_active: boolean } | null;
}

const URL = '/admin/payment-gateway';
const urlHint = 'This address decides whether payments are sandbox or live.';

export default function PaymentGateway({ dgepay, moneybag }: PaymentGatewayProps) {
    return (
        <PanelLayout title="Payment Gateway" description="Customers can choose between the active gateways at checkout.">
            <div className="space-y-5">
                <GatewayCard
                    name="Moneybag"
                    description="The merchant API key is in the Moneybag merchant panel. Orders under ৳10 cannot be paid with Moneybag."
                    url={`${URL}/moneybag`}
                    saved={moneybag}
                    fields={[
                        {
                            name: 'base_url',
                            label: 'Base URL',
                            type: 'url',
                            isWide: true,
                            initial: 'https://api.moneybag.com.bd/api/v2',
                            placeholder: 'https://…moneybag.com.bd/api/v2',
                            hint: urlHint,
                        },
                        { name: 'api_key', label: 'Merchant API key', isSecret: true, isWide: true },
                    ]}
                />
                <GatewayCard
                    name="Dgepay"
                    description="Use the sandbox details for testing and the live details for real payments."
                    url={URL}
                    saved={dgepay}
                    fields={[
                        { name: 'base_url', label: 'Base URL', type: 'url', isWide: true, placeholder: 'https://…dgepay.net/dipon/v3', hint: urlHint },
                        { name: 'client_id', label: 'Client ID', isWide: true },
                        { name: 'client_secret', label: 'Client secret key', isSecret: true },
                        { name: 'api_key', label: 'Client API key', isSecret: true },
                    ]}
                />
            </div>
        </PanelLayout>
    );
}
