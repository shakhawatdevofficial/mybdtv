<?php

namespace App\Http\Requests\Admin;

use App\Enums\CouponType;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Models\Package;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCouponRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge(['code' => mb_strtoupper(trim($this->string('code')->toString()))]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $isPercent = $this->input('type') === CouponType::Percent->value;
        $date = ['nullable', 'date_format:'.CouponResource::FORM_DATE];

        return [
            'code' => ['required', 'string', 'regex:/\A[A-Z0-9_-]{3,30}\z/', Rule::unique(Coupon::class)->ignore($this->route('coupon'))],
            'type' => ['required', Rule::enum(CouponType::class)],
            'value' => ['required', 'integer', 'min:1', $isPercent ? 'max:100' : 'max:1000000'],
            'max_discount' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'min_amount' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'usage_limit' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'per_user_limit' => ['nullable', 'integer', 'min:1', 'max:1000'],
            'starts_at' => $date,
            'ends_at' => [...$date, ...($this->filled('starts_at') ? ['after:starts_at'] : [])],
            'is_active' => ['required', 'boolean'],
            'packages' => ['array'],
            'packages.*' => ['integer', Rule::exists(Package::class, 'id')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['code.regex' => 'Use 3 to 30 letters, numbers, - or _ without spaces.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['starts_at' => 'start time', 'ends_at' => 'end time', 'value' => 'discount'];
    }

    /**
     * Get the coupon's own columns. A largest discount only makes sense for a percentage.
     *
     * @return array<string, mixed>
     */
    public function details(): array
    {
        $details = $this->safe()->except('packages');

        return $details['type'] === CouponType::Percent->value ? $details : [...$details, 'max_discount' => null];
    }
}
