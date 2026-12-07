<?php

namespace App\Http\Controllers\Super;

use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;


class BusinessController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->get('q');

        $businesses = Business::withCount('admins')       // para saber cuántos admins tiene
            ->with(['admins' => function ($q2) {          // cargamos los admins ya ordenados
                $q2->orderBy('name');
            }])
            ->when($q, function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('name', 'like', "%{$q}%")
                        ->orWhere('slug', 'like', "%{$q}%")
                        ->orWhere('email_contact', 'like', "%{$q}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        return view('super.businesses.index', [
            'businesses' => $businesses,
            'q'          => $q,
        ]);
    }

    // Alta tradicional no se usa, todo va por modal
    public function create()
    {
        abort(404);
    }

    public function store(Request $request)
    {
        // Normalizamos el teléfono a sólo dígitos antes de validar, para que
        // "55 1234 5678" o "55-1234-5678" se acepten igual que "5512345678".
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\D+/', '', $request->input('phone')),
            ]);
        }

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:190'],
            'slug'          => ['nullable', 'string', 'max:190', 'unique:businesses,slug'],
            'email_contact' => ['nullable', 'string', 'max:190'],
            'phone'         => ['nullable', 'digits:10'],
            'address'       => ['nullable', 'string', 'max:255'],
            'plan'          => ['nullable', 'string', 'max:50'],
            'is_active'     => ['nullable'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'flyer_bg'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'phone.digits' => 'El teléfono debe tener 10 dígitos.',
        ]);

        // si no mandan slug, lo generamos del nombre
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // checkbox
        $data['is_active'] = $request->has('is_active') ? 1 : 0;

        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('businesses', 'public');
        }
        unset($data['logo']); // no existe columna logo

        if ($request->hasFile('flyer_bg')) {
            $data['flyer_bg_path'] = $request->file('flyer_bg')->store('businesses/flyer-bg', 'public');
        }
        unset($data['flyer_bg']); // no existe columna flyer_bg

        Business::create($data);

        return redirect()
            ->route('super.businesses.index')
            ->with('success', 'Comercio creado correctamente.');
    }

    // Edit tradicional no se usa, todo va por modal
    public function edit(Business $business)
    {
        abort(404);
    }

    public function update(Request $request, Business $business)
    {
        // Normalizamos el teléfono a sólo dígitos antes de validar, para que
        // "55 1234 5678" o "55-1234-5678" se acepten igual que "5512345678".
        if ($request->filled('phone')) {
            $request->merge([
                'phone' => preg_replace('/\D+/', '', $request->input('phone')),
            ]);
        }

        $data = $request->validate([
            'name'          => ['required', 'string', 'max:190'],
            'slug'          => ['nullable', 'string', 'max:190', 'unique:businesses,slug,' . $business->id],
            'email_contact' => ['nullable', 'string', 'max:190'],
            'phone'         => ['nullable', 'digits:10'],
            'address'       => ['nullable', 'string', 'max:255'],
            'plan'          => ['nullable', 'string', 'max:50'],
            'is_active'     => ['nullable'],
            'logo'          => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'flyer_bg'      => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
        ], [
            'phone.digits' => 'El teléfono debe tener 10 dígitos.',
        ]);

        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('logo')) {
            if ($business->logo_path) {
                Storage::disk('public')->delete($business->logo_path);
            }
            $data['logo_path'] = $request->file('logo')->store('businesses', 'public');
        }
        unset($data['logo']); // no existe columna logo

        if ($request->hasFile('flyer_bg')) {
            if ($business->flyer_bg_path) {
                Storage::disk('public')->delete($business->flyer_bg_path);
            }
            $data['flyer_bg_path'] = $request->file('flyer_bg')->store('businesses/flyer-bg', 'public');
        }
        unset($data['flyer_bg']); // no existe columna flyer_bg

        $business->update($data);

        return redirect()
            ->route('super.businesses.index')
            ->with('success', 'Comercio actualizado correctamente.');
    }

    public function destroy(Business $business)
    {
        $name = $business->name;

        if ($business->logo_path) {
            Storage::disk('public')->delete($business->logo_path);
        }

        if ($business->flyer_bg_path) {
            Storage::disk('public')->delete($business->flyer_bg_path);
        }

        $business->delete();

        return redirect()
            ->route('super.businesses.index')
            ->with('success', "El comercio \"{$name}\" fue eliminado.");
    }

    /**
     * TAB 2 · crear/asignar admin (por ahora stub para que no truene).
     */
    public function assignAdmin(Request $request)
    {
        // 1. Validar datos del formulario
        $data = $request->validate([
            'business_id'    => ['required', 'exists:businesses,id'],
            'admin_name'     => ['nullable', 'string', 'max:190'],
            'admin_email'    => ['required', 'email', 'max:190'],
            'admin_password' => ['required', 'string', 'min:8'],
        ], [
            // La contraseña es obligatoria también cuando el correo ya existe:
            // si alguien se auto-registró antes con ese correo (p.ej. anticipando
            // que sería dado de alta como admin), reutilizar su cuenta sin forzar
            // una contraseña nueva le dejaría el acceso de admin con una
            // contraseña que ya conocía (secuestro de cuenta). Al exigir y
            // rotar siempre la contraseña, el súper admin es quien la define.
            'admin_password.required' => 'Define una contraseña para esta cuenta (también si el correo ya existe, por seguridad se restablece).',
        ]);

        // 2. Buscar el negocio
        $business = Business::findOrFail($data['business_id']);

        // 3. Buscar usuario por email (si ya existe, lo reutilizamos)
        $user = User::where('email', $data['admin_email'])->first();

        $isNewUser = false;

        if (!$user) {
            $user = new User();
            $user->name  = $data['admin_name'] ?: 'Administrador de ' . $business->name;
            $user->email = $data['admin_email'];
            $user->is_super_admin = false;

            $isNewUser = true;
        } elseif (!empty($data['admin_name'])) {
            $user->name = $data['admin_name'];
        }

        // Rotamos siempre la contraseña al asignar/reasignar admin (nuevo o
        // existente), para que una cuenta pre-registrada por un tercero no
        // conserve una contraseña que el súper admin no controla.
        $user->password = Hash::make($data['admin_password']);
        $user->save();

        // 4. Asignar usuario al negocio en la tabla pivot
        $adminRoleId = Role::idFor('admin');

        $business->users()->syncWithoutDetaching([
            $user->id => ['role_id' => $adminRoleId],
        ]);

        // 5. (Opcional) Si quieres que haya SOLO 1 admin por negocio, podrías
        //    limpiar otros admins aquí, pero por ahora lo dejamos así.

        $msg = $isNewUser
            ? 'Se creó el usuario admin y se asignó al comercio.'
            : 'Se asignó el usuario existente como admin de este comercio.';

        return redirect()
            ->route('super.businesses.index')
            ->with('success', $msg);
    }


    public function dashboard()
    {
        // KPIs principales
        $totalBusinesses   = Business::count();
        $activeBusinesses  = Business::where('is_active', true)->count();
        $businessNoAdmin   = Business::doesntHave('admins')->count();

        // Distintos usuarios que son admin en la tabla pivot
        $totalAdmins = DB::table('business_user')
            ->where('role_id', Role::idFor('admin'))
            ->distinct('user_id')
            ->count('user_id');

        // Comercios recientes con admins cargados
        $recentBusinesses = Business::withCount('admins')
            ->with(['admins' => function ($q) {
                $q->orderBy('name');
            }])
            ->orderBy('created_at', 'desc')
            ->take(8)
            ->get();

        return view('super.dashboard', [
            'totalBusinesses'   => $totalBusinesses,
            'activeBusinesses'  => $activeBusinesses,
            'businessNoAdmin'   => $businessNoAdmin,
            'totalAdmins'       => $totalAdmins,
            'recentBusinesses'  => $recentBusinesses,
        ]);
    }


}
