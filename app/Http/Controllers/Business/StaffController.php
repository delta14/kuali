<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    // Mismo helper que en OrderController/ReportController
    protected function currentBusiness(Request $request): Business
    {
        $user = $request->user();

        $businessId = app()->bound('currentBusinessId') ? app('currentBusinessId') : null;
        $business = $businessId ? Business::find($businessId) : null;

        if (! $business || (! $user->is_super_admin && ! $user->isActiveInBusiness($business->id))) {
            abort(403, 'No tienes un comercio asignado o activo.');
        }

        return $business;
    }

    public function index(Request $request)
    {
        $business = $this->currentBusiness($request);

        $staff = $business->meseros()
            ->orderBy('name')
            ->get()
            ->map(function (User $u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'email' => $u->email,
                    'phone' => $u->phone,
                    'is_active' => (bool) $u->pivot->is_active,
                ];
            });

        return view('business.staff.index', [
            'business' => $business,
            'staff' => $staff,
        ]);
    }

    public function store(Request $request)
    {
        $business = $this->currentBusiness($request);

        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\D+/', '', $request->input('phone')),
            ]);
        }

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['nullable', 'email', 'max:190', 'unique:users,email'],
            'phone'    => ['nullable', 'digits:10', 'unique:users,phone'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'phone.digits' => 'El celular debe tener 10 dígitos.',
            // Mensajes genéricos a propósito: no confirmamos que el correo o
            // celular ya tenga cuenta en otro negocio (evita filtrar a qué
            // negocios está dado de alta un usuario ajeno).
            'email.unique' => 'No se pudo usar ese correo. Verifica que esté bien escrito o usa otro.',
            'phone.unique' => 'No se pudo usar ese celular. Verifica que esté bien escrito o usa otro.',
        ]);

        if (empty($data['email']) && empty($data['phone'])) {
            return back()->withInput()->withErrors([
                'email' => 'Captura un correo o un celular para que el mesero pueda iniciar sesión.',
            ]);
        }

        $meseroRoleId = Role::idFor('mesero');

        DB::transaction(function () use ($business, $data, $meseroRoleId) {
            $user = User::create([
                'name'     => $data['name'],
                'email'    => $data['email'] ?? null,
                'phone'    => $data['phone'] ?? null,
                'password' => Hash::make($data['password']),
            ]);

            DB::table('business_user')->insert([
                'business_id' => $business->id,
                'user_id'     => $user->id,
                'role_id'     => $meseroRoleId,
                'is_active'   => true,
                'created_at'  => now(),
                'updated_at'  => now(),
            ]);
        });

        return redirect()->route('staff.index')->with('success', 'Mesero creado correctamente.');
    }

    public function update(Request $request, int $staff)
    {
        $business = $this->currentBusiness($request);

        $pivot = $this->findMeseroPivot($business, $staff);
        $user = User::findOrFail($staff);

        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\D+/', '', $request->input('phone')),
            ]);
        }

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['nullable', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone'    => ['nullable', 'digits:10', Rule::unique('users', 'phone')->ignore($user->id)],
            'password' => ['nullable', 'string', 'min:8'],
        ], [
            'phone.digits' => 'El celular debe tener 10 dígitos.',
            'email.unique' => 'No se pudo usar ese correo. Verifica que esté bien escrito o usa otro.',
            'phone.unique' => 'No se pudo usar ese celular. Verifica que esté bien escrito o usa otro.',
        ]);

        if (empty($data['email']) && empty($data['phone'])) {
            return back()->withInput()->withErrors([
                'email' => 'Captura un correo o un celular para que el mesero pueda iniciar sesión.',
            ]);
        }

        $user->name = $data['name'];
        $user->email = $data['email'] ?? null;
        $user->phone = $data['phone'] ?? null;

        if (! empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }

        $user->save();

        return redirect()->route('staff.index')->with('success', 'Mesero actualizado correctamente.');
    }

    public function toggleActive(Request $request, int $staff)
    {
        $business = $this->currentBusiness($request);

        $pivot = $this->findMeseroPivot($business, $staff);

        DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $staff)
            ->update(['is_active' => ! $pivot->is_active]);

        return redirect()->route('staff.index')->with('success', $pivot->is_active
            ? 'Mesero desactivado. Ya no podrá iniciar sesión.'
            : 'Mesero reactivado.');
    }

    /**
     * Fila de business_user del mesero dado, validando que exista, que
     * pertenezca a este negocio y que de verdad sea un mesero (no se puede
     * desactivar/editar por esta pantalla a un admin).
     */
    protected function findMeseroPivot(Business $business, int $staffId): object
    {
        $pivot = DB::table('business_user')
            ->where('business_id', $business->id)
            ->where('user_id', $staffId)
            ->first();

        abort_unless($pivot && (int) $pivot->role_id === Role::idFor('mesero'), 403);

        return $pivot;
    }
}
