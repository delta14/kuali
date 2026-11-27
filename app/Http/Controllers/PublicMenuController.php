<?php

namespace App\Http\Controllers;

use App\Models\Business;
use App\Models\Order;
use App\Models\Table;
use Illuminate\Http\Request;

class PublicMenuController extends Controller
{
    /**
     * Token firmado que certifica que el pedido viene de un escaneo reciente
     * del QR/menú (no de un link viejo guardado o compartido). Se valida en
     * PublicOrderController::store contra self::SCAN_EXPIRY_MINUTES.
     */
    private function buildScanToken(int $businessId, ?int $tableId): string
    {
        return encrypt([
            'business_id' => $businessId,
            'table_id'    => $tableId,
            'issued_at'   => now()->timestamp,
        ]);
    }

    /**
     * Pedido abierto de esta mesa (si lo hay), usando el mismo criterio de
     * "abierto" que PublicOrderController::store para decidir si un pedido
     * nuevo se mezcla con uno existente. Null si no hay mesa o no hay un
     * pedido abierto todavía.
     */
    private function openOrder(int $businessId, ?int $tableId): ?Order
    {
        if (! $tableId) {
            return null;
        }

        return Order::where('business_id', $businessId)
            ->where('table_id', $tableId)
            ->where('status', 'pending')
            ->where('placed_at', '>=', now()->subMinutes(PublicOrderController::SCAN_EXPIRY_MINUTES))
            ->first();
    }

    // Splash por slug: /m/{slug}
    public function splash(Request $request, string $slug)
    {
        $business = Business::where('slug', $slug)->firstOrFail();

        $tableLabel = null;

        if ($request->filled('table')) {
            $table = Table::where('business_id', $business->id)
                ->where('qr_token', $request->string('table'))
                ->first();

            if ($table) {
                $tableLabel = $table->label
                    ?? $table->name
                    ?? ('Mesa ' . $table->id);
            }
        }

        return view('public.menu.splash', [
            'business'   => $business,
            'tableLabel' => $tableLabel,
        ]);
    }

    /**
     * Menú por slug: /m/{slug}/menu?table=TOKEN
     */
    public function menu(Request $request, string $slug)
    {
        $business = Business::where('slug', $slug)->firstOrFail();

        $categories = $business->categories()
            ->with(['products' => function ($q) {
                $q->where('is_active', true)->orderBy('name');
            }, 'products.variants' => function ($q) {
                $q->where('is_active', true);
            }])
            ->get();

        $table      = null;
        $tableLabel = null;

        if ($request->filled('table')) {
            $table = Table::where('business_id', $business->id)
                ->where('qr_token', $request->string('table'))
                ->first();

            if ($table) {
                $tableLabel = $table->label
                    ?? $table->name
                    ?? ('Mesa ' . $table->id);
            }
        }

        $openOrder = $this->openOrder($business->id, $table?->id);

        return view('public.menu.index', [
            'business'   => $business,
            'categories' => $categories,
            'table'      => $table,
            'tableLabel' => $tableLabel,
            'scanToken'  => $this->buildScanToken($business->id, $table?->id),
            'openOrderTotal' => $openOrder?->total,
            'openOrderId' => $openOrder?->id,
        ]);
    }

    /**
     * Menú por QR de mesa: /qr/{token}
     */
    public function showByTable(string $token)
    {
        $table = Table::where('qr_token', $token)
            ->with('business')
            ->firstOrFail();

        $business = $table->business;

        $categories = $business->categories()
            ->with(['products' => function ($q) {
                $q->where('is_active', true)->orderBy('name');
            }, 'products.variants' => function ($q) {
                $q->where('is_active', true);
            }])
            ->get();

        $tableLabel = $table->label
            ?? $table->name
            ?? ('Mesa ' . $table->id);

        $openOrder = $this->openOrder($business->id, $table->id);

        return view('public.menu.index', [
            'business'   => $business,
            'categories' => $categories,
            'table'      => $table,
            'tableLabel' => $tableLabel,
            'scanToken'  => $this->buildScanToken($business->id, $table->id),
            'openOrderTotal' => $openOrder?->total,
            'openOrderId' => $openOrder?->id,
        ]);
    }
}
