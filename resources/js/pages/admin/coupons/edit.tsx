import { CouponForm, type CouponOptions } from '@/components/panel/coupon-form';
import { PanelLayout } from '@/layouts/panel-layout';
import type { CouponData } from '@/types';

export default function EditCoupon({ coupon, types, packages }: CouponOptions & { coupon: CouponData }) {
    return (
        <PanelLayout title="Edit coupon" description={coupon.code}>
            <CouponForm coupon={coupon} types={types} packages={packages} />
        </PanelLayout>
    );
}
