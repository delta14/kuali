<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\Order;
use Illuminate\Http\Request;

class MeseroController extends Controller
{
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

    /**
     * Pantalla de inicio del mesero: saludo, acceso a "nuevo pedido" y un
     * contador de sus propios pedidos aún pendientes.
     */
    public function home(Request $request)
    {
        $business = $this->currentBusiness($request);
        $mesero = $request->user();

        $pendingCount = Order::where('business_id', $business->id)
            ->where('user_id', $mesero->id)
            ->where('status', 'pending')
            ->count();

        return view('business.mesero.home', [
            'business' => $business,
            'mesero' => $mesero,
            'pendingCount' => $pendingCount,
        ]);
    }

    /**
     * Flujo de "nuevo pedido" del mesero: catálogo + carrito + confirmación,
     * todo en una sola vista controlada por JS (igual que el menú por QR).
     */
    public function newOrder(Request $request)
    {
        $business = $this->currentBusiness($request);

        $categories = Category::with(['products' => function ($q) use ($business) {
            $q->where('business_id', $business->id)
                ->where('is_active', true);
        }])
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        return view('business.mesero.new-order', [
            'business' => $business,
            'categories' => $categories,
        ]);
    }

    /**
     * Lista plana de los pedidos que este mesero ha levantado (sin agrupar
     * por cuenta), con bandera de atraso de 10 minutos calculada en el cliente.
     */
    public function myOrders(Request $request)
    {
        $business = $this->currentBusiness($request);
        $mesero = $request->user();

        $orders = Order::where('business_id', $business->id)
            ->where('user_id', $mesero->id)
            ->orderByDesc('placed_at')
            ->limit(100)
            ->get();

        return view('business.mesero.orders', [
            'business' => $business,
            'orders' => $orders,
        ]);
    }
}
