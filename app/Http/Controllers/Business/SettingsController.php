<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    protected function currentBusiness(Request $request): ?Business
    {
        $user = $request->user();

        $businessId = app()->bound('currentBusinessId') ? app('currentBusinessId') : null;
        $business = $businessId ? Business::find($businessId) : null;

        if ($business && ! $user->is_super_admin && ! $user->isActiveInBusiness($business->id)) {
            $business = null;
        }

        return $business;
    }

    public function edit(Request $request)
    {
        $user = $request->user();

        if ($user->is_super_admin) {
            return redirect()->route('super.dashboard');
        }

        $business = $this->currentBusiness($request);

        if (!$business) {
            return redirect()->route('dashboard');
        }

        return view('business.settings.edit', [
            'business' => $business,
        ]);
    }

    public function update(Request $request)
    {
        $business = $this->currentBusiness($request);

        abort_unless($business, 404);

        // Normalizamos el teléfono a sólo dígitos antes de validar, para que
        // "55 1234 5678" o "55-1234-5678" se acepten igual que "5512345678".
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\D+/', '', $request->input('phone')),
            ]);
        }

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:190'],
            'email_contact' => ['nullable', 'email', 'max:190'],
            'phone'         => ['nullable', 'digits:10'],
            'address'       => ['nullable', 'string', 'max:255'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'flyer_bg'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'phone.digits' => 'El teléfono debe tener 10 dígitos.',
        ]);

        if ($request->hasFile('logo')) {
            if ($business->logo_path) {
                Storage::disk('public')->delete($business->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('businesses', 'public');
        }
        unset($data['logo']);

        if ($request->hasFile('flyer_bg')) {
            if ($business->flyer_bg_path) {
                Storage::disk('public')->delete($business->flyer_bg_path);
            }
            $data['flyer_bg_path'] = $request->file('flyer_bg')->store('businesses/flyer-bg', 'public');
        }
        unset($data['flyer_bg']);

        $business->update($data);

        return redirect()
            ->route('settings.edit')
            ->with('success', 'Los datos de tu negocio se actualizaron correctamente.');
    }
}
