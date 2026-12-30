import { CouponForm, type CouponOptions } from '@/components/panel/coupon-form';
import { PanelLayout } from '@/layouts/panel-layout';

export default function CreateCoupon(options: CouponOptions) {
    return (
        <PanelLayout title="Add coupon" description="Customers enter the code at checkout.">
            <CouponForm types={options.types} packages={options.packages} />
        </PanelLayout>
    );
}
