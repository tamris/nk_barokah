<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Package;
use App\Models\Addon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class MasterDataController extends Controller
{
    public function index()
    {
        return redirect()->route('admin.bookings.index', ['tab' => 'services']);
    }

    public function storePackage(Request $request)
    {
        if ($request->has('base_price')) {
            $cleanPrice = preg_replace('/[^\d]/', '', (string) $request->input('base_price'));
            $request->merge(['base_price' => $cleanPrice !== '' ? (float) $cleanPrice : 0]);
        }

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'base_price'  => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_public'   => ['nullable', 'boolean'],
        ]);

        $validated['slug'] = Str::slug($validated['name']) . '-' . Str::random(4);
        $validated['is_active'] = true;
        $validated['is_public'] = $request->has('is_public') ? $request->boolean('is_public') : true;

        Package::create($validated);

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
            ->with('success', 'New wedding package created successfully.');
    }

    public function updatePackage(Request $request, $id)
    {
        $package = Package::findOrFail($id);

        if ($request->has('base_price')) {
            $cleanPrice = preg_replace('/[^\d]/', '', (string) $request->input('base_price'));
            $request->merge(['base_price' => $cleanPrice !== '' ? (float) $cleanPrice : 0]);
        }

        $validated = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'base_price'  => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string'],
            'is_public'   => ['nullable', 'boolean'],
        ]);

        if ($request->has('is_public')) {
            $validated['is_public'] = $request->boolean('is_public');
        }

        $package->update($validated);

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
            ->with('success', "Package \"{$package->name}\" updated successfully.");
    }

    public function togglePackage($id)
    {
        $package = Package::findOrFail($id);
        $package->update(['is_active' => !$package->is_active]);

        $status = $package->is_active ? 'restored to active catalog' : 'archived';
        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
            ->with('success', "Package \"{$package->name}\" {$status} successfully.");
    }

    public function destroyPackage($id)
    {
        $package = Package::findOrFail($id);

        if (in_array($package->slug, ['custom-alat-saja', 'custom-paket-vendor'], true)) {
            return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
                ->with('error', 'System packages cannot be deleted.');
        }

        if ($package->bookings()->exists()) {
            return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
                ->with('error', "Package \"{$package->name}\" cannot be permanently deleted because it is used in existing bookings. Please archive it instead.");
        }

        $name = $package->name;
        $package->delete();

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'packages'])
            ->with('success', "Package \"{$name}\" permanently deleted.");
    }

    public function storeAddon(Request $request)
    {
        if ($request->has('unit_price')) {
            $cleanPrice = preg_replace('/[^\d]/', '', (string) $request->input('unit_price'));
            $request->merge(['unit_price' => $cleanPrice !== '' ? (float) $cleanPrice : 0]);
        }

        $validCategories = implode(',', array_keys(Addon::CATEGORIES));

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'category'   => ['nullable', 'string', 'in:' . $validCategories],
            'unit'       => ['required', 'string', 'max:50'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $validated['category'] = !empty($validated['category'])
            ? $validated['category']
            : Addon::inferCategoryFromName($validated['name']);
        $validated['is_active'] = true;

        Addon::create($validated);

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons'])
            ->with('success', 'New add-on item created successfully.');
    }

    public function updateAddon(Request $request, $id)
    {
        $addon = Addon::findOrFail($id);

        if ($request->has('unit_price')) {
            $cleanPrice = preg_replace('/[^\d]/', '', (string) $request->input('unit_price'));
            $request->merge(['unit_price' => $cleanPrice !== '' ? (float) $cleanPrice : 0]);
        }

        $validCategories = implode(',', array_keys(Addon::CATEGORIES));

        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:100'],
            'category'   => ['nullable', 'string', 'in:' . $validCategories],
            'unit'       => ['required', 'string', 'max:50'],
            'unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        if (empty($validated['category'])) {
            $validated['category'] = $addon->category ?: Addon::inferCategoryFromName($validated['name']);
        }

        $addon->update($validated);

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons'])
            ->with('success', "Add-on \"{$addon->name}\" updated successfully.");
    }

    public function toggleAddon($id)
    {
        $addon = Addon::findOrFail($id);
        $addon->update(['is_active' => !$addon->is_active]);

        $status = $addon->is_active ? 'restored to active catalog' : 'archived';
        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons'])
            ->with('success', "Add-on \"{$addon->name}\" is now {$status}.");
    }

    public function destroyAddon($id)
    {
        $addon = Addon::findOrFail($id);

        if ($addon->bookingAddons()->exists()) {
            return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons'])
                ->with('error', "Add-on \"{$addon->name}\" cannot be permanently deleted because it is used in existing bookings. Please archive it instead.");
        }

        $name = $addon->name;
        $addon->delete();

        return redirect()->route('admin.bookings.index', ['tab' => 'services', 'subtab' => 'addons'])
            ->with('success', "Add-on \"{$name}\" permanently deleted.");
    }
}


