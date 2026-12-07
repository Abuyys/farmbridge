<?php

namespace App\Http\Controllers;

use App\Models\BuyerProfile;
use App\Models\FarmerProfile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        $user = $request->user()->load(['farmerProfile', 'buyerProfile']);

        return view('profile.edit', compact('user'));
    }

    public function updateAccount(Request $request)
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'current_password' => 'nullable|required_with:password|string',
            'password' => 'nullable|string|min:8|confirmed',
        ]);

        if (!empty($validated['password'])) {
            if (!Hash::check($validated['current_password'], $user->password)) {
                return back()->withErrors([
                    'current_password' => 'Password saat ini tidak cocok.',
                ])->withInput();
            }
            $user->password = Hash::make($validated['password']);
        }

        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->save();

        return redirect()->route('profile.edit')->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function updateFarmerProfile(Request $request)
    {
        $user = $request->user();

        if (!$user->isFarmer() && !$user->isAdmin()) {
            return redirect()->route('profile.edit')->with('error', 'Profil petani hanya untuk akun Petani atau Admin.');
        }

        $validated = $request->validate([
            'farm_name' => 'nullable|string|max:255',
            'address' => 'required|string|max:1000',
            'village' => 'nullable|string|max:100',
            'district' => 'nullable|string|max:100',
            'city' => 'required|string|max:100',
            'province' => 'required|string|max:100',
            'phone' => 'nullable|string|max:20',
            'latitude' => 'nullable|numeric|between:-90,90',
            'longitude' => 'nullable|numeric|between:-180,180',
        ]);

        FarmerProfile::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return redirect()->route('profile.edit')->with('success', 'Profil kebun/petani berhasil disimpan.');
    }

    public function updateBuyerProfile(Request $request)
    {
        $user = $request->user();

        if (!$user->isBuyer() && !$user->isAdmin()) {
            return redirect()->route('profile.edit')->with('error', 'Profil pembeli hanya untuk akun Pembeli atau Admin.');
        }

        $validated = $request->validate([
            'business_name' => 'required|string|max:255',
            'business_type' => 'nullable|string|max:100',
            'address' => 'required|string|max:1000',
            'phone' => 'nullable|string|max:20',
        ]);

        BuyerProfile::updateOrCreate(
            ['user_id' => $user->id],
            $validated
        );

        return redirect()->route('profile.edit')->with('success', 'Profil usaha pembeli berhasil disimpan.');
    }
}
