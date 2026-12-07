<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Antes de esta migración, Super\BusinessController::assignAdmin() y
     * Business::admins() usaban el literal 2 como "role_id de admin", pero
     * el id real de 'admin' en la tabla roles es 1 (2 es 'mesero'). Esto
     * dejó a todos los dueños de comercio ya creados etiquetados en
     * business_user como si fueran mesero. Lo corregimos aquí antes de
     * activar cualquier restricción de acceso basada en rol.
     */
    public function up(): void
    {
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        $meseroRoleId = DB::table('roles')->where('name', 'mesero')->value('id');

        if (! $adminRoleId || ! $meseroRoleId) {
            return;
        }

        DB::table('business_user')
            ->where('role_id', $meseroRoleId)
            ->update(['role_id' => $adminRoleId]);
    }

    public function down(): void
    {
        // No se puede distinguir de forma confiable cuáles filas eran
        // originalmente "mesero" vs "admin mal etiquetado", así que no
        // revertimos el dato.
    }
};
