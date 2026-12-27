<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SavePackageRequest;
use App\Http\Requests\Admin\UpdateChannelFlagsRequest;
use App\Http\Resources\PackageResource;
use App\Models\Package;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PackageController extends Controller
{
    public function index(Request $request): Response
    {
        return Inertia::render('admin/packages/index', [
            'packages' => PackageResource::collection(Package::query()->ordered()->get())->resolve($request),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/packages/create', ['nextOrder' => Package::nextSortOrder()]);
    }

    public function store(SavePackageRequest $request): RedirectResponse
    {
        $package = Package::query()->create($request->validated());

        return to_route('admin.packages.index')->with('success', "{$package->name} has been added.");
    }

    public function edit(Request $request, Package $package): Response
    {
        return Inertia::render('admin/packages/edit', ['package' => PackageResource::make($package)->resolve($request)]);
    }

    public function update(SavePackageRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return to_route('admin.packages.index')->with('success', "{$package->name} has been updated.");
    }

    public function updateFlags(UpdateChannelFlagsRequest $request, Package $package): RedirectResponse
    {
        $package->update($request->validated());

        return back()->with('success', "{$package->name} has been updated.");
    }

    public function destroy(Package $package): RedirectResponse
    {
        $package->delete();

        return back()->with('success', "{$package->name} has been deleted.");
    }
}
