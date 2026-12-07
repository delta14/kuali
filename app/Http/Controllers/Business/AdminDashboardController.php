<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use Illuminate\Http\Request;

class AdminDashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Si es súper admin, mándalo a su propio dashboard
        if ($user->is_super_admin) {
            return redirect()->route('super.dashboard');
        }
        // Mismo criterio que el resto del panel: el negocio actual según
        // currentBusinessId (fijado por SetCurrentBusiness a partir de la
        // sesión), no simplemente el primero del pivote.
        $businessId = app()->bound('currentBusinessId') ? app('currentBusinessId') : null;
        $business = $businessId ? Business::find($businessId) : null;

        if ($business && ! $user->isActiveInBusiness($business->id)) {
            $business = null;
        }

        if (!$business) {
            // Si por alguna razón no tiene negocio asignado
            return view('business.dashboard_empty');
        }

        // Métricas reales
        $categoriesCount = $business->categories()->count();
        $productsCount   = $business->products()->count();
        $tablesCount     = $business->tables()->count();
        
        // Obtenemos los pedidos scoped al negocio actual
        $ordersQuery = \App\Models\Order::where('business_id', $business->id);
        
        $ordersCount = (clone $ordersQuery)->count();
        $pendingOrdersCount = (clone $ordersQuery)->whereIn('status', ['pending', 'in_progress', 'ready'])->count();
        // Misma definición de "venta" que Reportes de Ventas: sólo pedidos
        // completados (cuenta cerrada), para que ambas pantallas coincidan.
        $totalSales = (clone $ordersQuery)->where('status', 'completed')->sum('total');
        
        $recentOrders = (clone $ordersQuery)
            ->with(['table'])
            ->latest('placed_at')
            ->take(5)
            ->get();

        $popularDishes = \App\Models\OrderItem::where('business_id', $business->id)
            ->select('product_id', \DB::raw('SUM(quantity) as qty_sum'), \DB::raw('COUNT(*) as order_count'), \DB::raw('SUM(total_price) as total_sales'))
            ->groupBy('product_id')
            ->with('product')
            ->orderByDesc('qty_sum')
            ->take(5)
            ->get();

        return view('business.dashboard', [
            'business'           => $business,
            'categoriesCount'    => $categoriesCount,
            'productsCount'      => $productsCount,
            'tablesCount'        => $tablesCount,
            'ordersCount'        => $ordersCount,
            'pendingOrdersCount' => $pendingOrdersCount,
            'totalSales'         => $totalSales,
            'recentOrders'       => $recentOrders,
            'popularDishes'      => $popularDishes,
        ]);
    }
}
