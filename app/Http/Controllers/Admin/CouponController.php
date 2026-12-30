<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveCouponRequest;
use App\Http\Resources\CouponResource;
use App\Models\Coupon;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CouponController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/coupons/index', [
            'coupons' => CouponResource::collection(Coupon::query()->with('packages')->withCount('paidOrders')->latest('id')->paginate(20)),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/coupons/create', $this->options());
    }

    public function store(SaveCouponRequest $request): RedirectResponse
    {
        $coupon = $this->save($request, new Coupon);

        return to_route('admin.coupons.index')->with('success', "{$coupon->code} has been added.");
    }

    public function edit(Request $request, Coupon $coupon): Response
    {
        return Inertia::render('admin/coupons/edit', [
            'coupon' => CouponResource::make($coupon->load('packages'))->resolve($request),
            ...$this->options(),
        ]);
    }

    public function update(SaveCouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $this->save($request, $coupon);

        return to_route('admin.coupons.index')->with('success', "{$coupon->code} has been updated.");
    }

    public function updateFlags(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->validate(['is_active' => ['required', 'boolean']]));

        return back()->with('success', "{$coupon->code} has been updated.");
    }

    /**
     * Orders keep the code and the discount they were made with.
     */
    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();

        return back()->with('success', "{$coupon->code} has been deleted.");
    }

    private function save(SaveCouponRequest $request, Coupon $coupon): Coupon
    {
        DB::transaction(function () use ($request, $coupon): void {
            $coupon->fill($request->details())->save();
            $coupon->packages()->sync($request->validated('packages') ?? []);
        });

        return $coupon;
    }

    /**
     * @return array{types: list<array{value: string, label: string}>, packages: list<array{id: int, name: string}>}
     */
    private function options(): array
    {
        return [
            'types' => CouponType::options(),
            'packages' => Package::query()->ordered()->get(['id', 'name'])->map->only(['id', 'name'])->all(),
        ];
    }
}
