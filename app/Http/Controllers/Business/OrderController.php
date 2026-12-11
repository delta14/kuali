<?php

namespace App\Http\Controllers\Business;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tab;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    // Resuelve el negocio actual a partir de currentBusinessId (fijado por
    // SetCurrentBusiness según la sesión), para que sea consistente con el
    // negocio que el middleware de rol ya validó. Los súper admin pueden
    // "impersonar" cualquier negocio vía sesión sin estar en su pivot.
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

        $status = $request->query('status', 'pending'); // pending|completed|tabs
        $date = $request->query('date', now()->toDateString());

        $tables = Table::where('business_id', $business->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Pestaña "Cuentas abiertas": no es un listado de pedidos, es un
        // listado de cuentas (clientes) con una o más rondas acumuladas.
        if ($status === 'tabs') {
            $tabs = Tab::where('business_id', $business->id)
                ->where('status', 'open')
                ->with(['orders' => function ($q) {
                    $q->with('items')->orderBy('placed_at');
                }])
                ->orderByDesc('opened_at')
                ->get();

            $orders = collect();

            return view('business.orders.index', compact('business', 'orders', 'status', 'date', 'tables', 'tabs'));
        }

        $ordersQuery = Order::where('business_id', $business->id)
            ->with('table')
            ->latest('placed_at');

        if ($status) {
            $ordersQuery->where('status', $status);
        }

        if ($date) {
            $ordersQuery->whereDate('created_at', $date);
            // o ->whereDate('placed_at', $date);
        }

        $orders = $ordersQuery->paginate(15);
        $tabs = collect();

        return view('business.orders.index', compact('business', 'orders', 'status', 'date', 'tables', 'tabs'));
    }

    public function show(Request $request, Order $order)
    {
        $business = $this->currentBusiness($request);
        abort_unless($order->business_id === $business->id, 403);

        $order->load([
            'table',
            'items.product',
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'ok' => true,
                'id' => $order->id,
                'folio' => '#'.$order->order_number,
                'table' => $order->table?->name ?? 'Sin mesa',
                'status' => $order->status,
                'status_label' => ucfirst($order->status),
                'subtotal' => (float) $order->subtotal,
                'discount' => (float) $order->discount,
                'total' => (float) $order->total,
                'placed_at' => optional($order->placed_at)->format('d/m/Y H:i'),
                'items' => $order->items->map(function ($item) {
                    $name = $item->name ?: optional($item->product)->name;

                    $unit = (float) $item->unit_price;
                    $qty = (int) $item->qty;
                    $total = $item->total !== null
                        ? (float) $item->total
                        : $unit * $qty;

                    return [
                        'id' => $item->id,
                        'product_name' => $name,
                        'notes' => $item->notes,
                        'qty' => $qty,
                        'unit_price' => $unit,
                        'total' => $total,
                    ];
                })->values(),
            ]);
        }

        return redirect()->route('orders.index');
    }

    public function updateStatus(Request $request, Order $order)
    {
        $business = $this->currentBusiness($request);
        abort_unless($order->business_id === $business->id, 403);

        $data = $request->validate([
            'status' => ['required', 'in:pending,in_progress,ready,delivered,cancelled'],
        ]);

        $order->status = $data['status'];

        if ($order->status === 'delivered' && ! $order->closed_at) {
            $order->closed_at = now();
        }

        $order->save();

        return redirect()
            ->route('orders.index')
            ->with('success', 'Estado del pedido actualizado correctamente.');
    }

    /**
     * Asignar o cambiar la mesa de un pedido existente. Pensado para el caso
     * de mostrador: el cliente pide en la barra y luego se sienta, y el
     * negocio marca en qué mesa quedó para que un futuro escaneo de QR en
     * esa mesa se fusione con esta misma cuenta.
     */
    public function assignTable(Request $request, Order $order)
    {
        $business = $this->currentBusiness($request);
        abort_unless($order->business_id === $business->id, 403);

        $data = $request->validate([
            'table_id' => ['nullable', 'integer', 'exists:tables,id'],
        ]);

        $tableId = $data['table_id'] ?? null;
        $table = null;

        if ($tableId) {
            $table = Table::where('id', $tableId)
                ->where('business_id', $business->id)
                ->first();

            abort_unless($table, 403, 'Esa mesa no pertenece a tu negocio.');
        }

        $order->table_id = $table?->id;
        $order->save();

        return response()->json([
            'ok' => true,
            'message' => $table
                ? "Pedido asignado a {$table->name}."
                : 'Pedido movido a mostrador (sin mesa).',
            'order' => [
                'id' => $order->id,
                'table_id' => $order->table_id,
                'table_name' => $table?->name ?? 'Sin mesa',
            ],
        ]);
    }

    public function markAsCompleted(Request $request, Order $order)
    {
        $business = $this->currentBusiness($request);
        abort_unless($order->business_id === $business->id, 403);

        if ($order->status === 'completed') {
            if (request()->wantsJson()) {
                return response()->json(['ok' => true, 'already' => true]);
            }

            return back()->with('success', 'Este pedido ya estaba completado.');
        }

        $order->status = 'completed';
        $order->status_label = 'Completado';
        $order->closed_at = $order->closed_at ?? now();
        $order->save();

        if (request()->wantsJson()) {
            return response()->json(['ok' => true]);
        }

        return back()->with('success', 'Pedido marcado como completado.');
    }

    public function complete(Request $request, Order $order)
    {
        $business = $this->currentBusiness($request);
        abort_unless($order->business_id === $business->id, 403);

        // Si quieres, puedes forzar que sea por AJAX
        // if (! $request->ajax()) {
        //     abort(404);
        // }

        // Validar estado actual
        if ($order->status === 'completed') {
            return response()->json([
                'ok' => false,
                'message' => 'La cuenta de este pedido ya está cerrada.',
            ], 422);
        }

        // Marcar como completado
        $order->status = 'completed';
        $order->status_label = 'Completado';
        $order->closed_at = now();
        $order->save();

        $order->refresh();

        // ===== Armar link de WhatsApp si hay teléfono =====
        $whatsappUrl = null;

        if ($order->customer_phone) {
            // Limpiamos a sólo dígitos
            $phone = preg_replace('/\D+/', '', $order->customer_phone);

            // Si no trae lada, asumimos 52 (México)
            if (! Str::startsWith($phone, '52')) {
                $phone = '52'.$phone;
            }

            $businessName = $order->business->name ?? 'nuestro negocio';
            $customerName = $order->customer_name ?: 'cliente';

            $text = urlencode(
                "Hola {$customerName}, tu pedido #{$order->order_number} en {$businessName} ya está listo para recoger. ¡Gracias! 😊"
            );

            $whatsappUrl = "https://wa.me/{$phone}?text={$text}";
        }

        // ===== Respuesta esperada por business-orders.js =====
        return response()->json([
            'ok' => true,
            'message' => 'Se cerró la cuenta del pedido.',
            'order' => [
                'id' => $order->id,
                'status' => $order->status,
                // Si tienes un accessor getStatusLabelAttribute úsalo,
                // si no, usamos ucfirst:
                'status_label' => $order->status_label ?? ucfirst($order->status),
            ],
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    public function createPos(Request $request)
    {
        $business = $this->currentBusiness($request);

        // Traer categorías con productos del negocio
        $categories = Category::with(['products' => function ($q) use ($business) {
            $q->where('business_id', $business->id)
                ->where('is_active', true);
        }])
            ->where('business_id', $business->id)
            ->orderBy('name')
            ->get();

        return view('business.orders.pos', [
            'business' => $business,
            'categories' => $categories,
        ]);
    }

    public function storePos(Request $request)
    {
        $user = $request->user();
        $business = $this->currentBusiness($request); // 👈 usa tu helper

        // Normalizamos el teléfono a sólo dígitos antes de validar, para que
        // "55 1234 5678" o "55-1234-5678" se acepten igual que "5512345678".
        if ($request->filled('customer_phone')) {
            $request->merge([
                'customer_phone' => preg_replace('/\D+/', '', $request->input('customer_phone')),
            ]);
        }

        $data = $request->validate([
            'items'               => ['required', 'array', 'min:1'],
            'items.*.product_id'  => [
                'required',
                'integer',
                Rule::exists('products', 'id')->where('business_id', $business->id)->where('is_active', true),
            ],
            'items.*.qty'         => ['required', 'integer', 'min:1'],
            'items.*.note'        => ['nullable', 'string', 'max:255'],
            'table_name'          => ['nullable', 'string', 'max:50'],
            'order_type'          => ['nullable', 'in:dine_in,take_away'],
            'notes'               => ['nullable', 'string', 'max:500'],
            'customer_name'       => ['nullable', 'string', 'max:150'],
            'customer_phone'      => ['nullable', 'digits:10'],
        ], [
            'customer_phone.digits' => 'El teléfono debe tener 10 dígitos.',
        ]);

        try {
            DB::beginTransaction();

            // Nunca confiamos en el precio que venga del cliente: lo recalculamos
            // siempre contra el precio real del producto en la base de datos
            // (igual que en el flujo público por QR).
            $products = Product::where('business_id', $business->id)
                ->whereIn('id', collect($data['items'])->pluck('product_id')->unique())
                ->get()
                ->keyBy('id');

            $data['items'] = collect($data['items'])->map(function ($item) use ($products) {
                $product = $products->get($item['product_id']);
                $item['price'] = (float) $product->price;
                $item['cost'] = (float) $product->cost;

                return $item;
            })->all();

            $subtotal = collect($data['items'])->sum(fn($item) =>
                $item['price'] * $item['qty']
            );

            $customerName = trim((string) ($data['customer_name'] ?? ''));
            $customerPhone = trim((string) ($data['customer_phone'] ?? '')) ?: null;

            // Si el mesero capturó un cliente, buscamos (con lock) una cuenta
            // abierta que coincida, o abrimos una nueva. Así varias rondas del
            // mismo cliente se acumulan bajo la misma cuenta ("tab").
            $tab = null;

            if ($customerName !== '') {
                $tabQuery = Tab::where('business_id', $business->id)
                    ->where('status', 'open');

                if ($customerPhone) {
                    $tabQuery->where('customer_phone', $customerPhone);
                } else {
                    $tabQuery->whereNull('customer_phone')
                        ->whereRaw('LOWER(customer_name) = ?', [Str::lower($customerName)]);
                }

                $tab = $tabQuery->lockForUpdate()->first();

                if (! $tab) {
                    $tab = Tab::create([
                        'business_id'    => $business->id,
                        'customer_name'  => $customerName,
                        'customer_phone' => $customerPhone,
                        'status'         => 'open',
                        'opened_at'      => now(),
                    ]);
                }
            }

            $order = Order::create([
                'business_id'  => $business->id,
                'user_id'     => $user->id,
                'order_number' => Order::nextNumberFor($business->id),
                'table_name'  => $data['table_name'] ?? 'Mostrador',
                'tab_id'      => $tab?->id,
                'status'      => 'pending',
                'status_label'=> 'En proceso',
                'source'      => 'counter',
                'order_type'  => $data['order_type'] ?? null,
                'notes'       => $data['notes'] ?? null,
                'customer_name'  => $tab?->customer_name ?? ($customerName ?: null),
                'customer_phone' => $tab?->customer_phone ?? $customerPhone,
                'subtotal'    => $subtotal,
                'total'       => $subtotal,
                'placed_at'   => now(),
            ]);

            foreach ($data['items'] as $item) {
                $order->items()->create([
                    'product_id'   => $item['product_id'],
                    'product_name' => $item['name'] ?? null,
                    'quantity'     => $item['qty'],
                    'unit_price'   => $item['price'],
                    'unit_cost'    => $item['cost'],
                    'total_price'  => $item['price'] * $item['qty'],
                    'notes'        => $item['note'] ?? null,
                ]);
            }
    
            DB::commit();
    
            return response()->json([
                'ok'      => true,
                'message' => 'Pedido creado en mostrador correctamente.',
                'order'   => [
                    'id'           => $order->id,
                    'order_number' => $order->order_number,
                    'status'       => $order->status,
                    'status_label' => $order->status_label,
                ],
                'redirect_url' => route('orders.index', ['status' => 'pending']),
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);
    
            return response()->json([
                'ok'      => false,
                'message' => 'No se pudo crear el pedido en mostrador.',
            ], 500);
        }
    }

    /**
     * Autocomplete del POS: buscar cuentas abiertas por nombre o teléfono
     * para que una nueva ronda se acumule en la misma cuenta del cliente.
     */
    public function searchTabs(Request $request)
    {
        $business = $this->currentBusiness($request);
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['ok' => true, 'tabs' => []]);
        }

        $tabs = Tab::where('business_id', $business->id)
            ->where('status', 'open')
            ->where(function ($query) use ($q) {
                $query->where('customer_name', 'like', "%{$q}%")
                    ->orWhere('customer_phone', 'like', "%{$q}%");
            })
            ->with('orders')
            ->orderByDesc('opened_at')
            ->limit(8)
            ->get();

        $results = $tabs->map(function (Tab $tab) {
            return [
                'id'             => $tab->id,
                'customer_name'  => $tab->customer_name,
                'customer_phone' => $tab->customer_phone,
                'rounds_count'   => $tab->orders->count(),
                'total'          => (float) $tab->orders->sum('total'),
                'opened_ago'     => optional($tab->opened_at)->diffForHumans(),
            ];
        });

        return response()->json(['ok' => true, 'tabs' => $results->values()]);
    }

    /**
     * Cerrar una cuenta abierta: fuerza a completado todas las rondas
     * pendientes de la cuenta (igual que complete() hace con un pedido
     * individual) y, si hay teléfono, devuelve un link de WhatsApp.
     */
    public function closeTab(Request $request, Tab $tab)
    {
        $business = $this->currentBusiness($request);
        abort_unless($tab->business_id === $business->id, 403);

        if ($tab->status === 'closed') {
            return response()->json([
                'ok'      => false,
                'message' => 'Esta cuenta ya está cerrada.',
            ], 422);
        }

        try {
            DB::beginTransaction();

            $orders = Order::where('tab_id', $tab->id)->lockForUpdate()->get();

            foreach ($orders as $order) {
                if ($order->status !== 'completed') {
                    $order->status = 'completed';
                    $order->status_label = 'Completado';
                    $order->closed_at = now();
                    $order->save();
                }
            }

            $tab->status = 'closed';
            $tab->closed_at = now();
            $tab->save();

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'ok'      => false,
                'message' => 'No se pudo cerrar la cuenta.',
            ], 500);
        }

        $whatsappUrl = null;

        if ($tab->customer_phone) {
            $phone = preg_replace('/\D+/', '', $tab->customer_phone);

            if (! Str::startsWith($phone, '52')) {
                $phone = '52'.$phone;
            }

            $businessName = $business->name ?? 'nuestro negocio';
            $customerName = $tab->customer_name ?: 'cliente';

            $text = urlencode(
                "Hola {$customerName}, gracias por tu visita a {$businessName}. ¡Te esperamos pronto! 😊"
            );

            $whatsappUrl = "https://wa.me/{$phone}?text={$text}";
        }

        return response()->json([
            'ok'           => true,
            'message'      => "Se cerró la cuenta de {$tab->customer_name}.",
            'whatsapp_url' => $whatsappUrl,
        ]);
    }

    public function checkNew(Request $request)
    {
        try {
            $business = $this->currentBusiness($request);
            // El cliente nos devuelve estos cursores como ISO8601 en UTC (así
            // los serializamos nosotros con toISOString()), pero las columnas
            // de la BD (placed_at/updated_at/closed_at) se guardan como hora
            // local (now() ya usa config('app.timezone')). Si no convertimos
            // aquí, Carbon::parse() conserva el offset "Z" del string y los
            // ->format() usados para las comparaciones crudas del query
            // builder saldrían en UTC, desalineados ~6h contra los valores
            // locales guardados en la BD.
            $since = $request->query('since');
            $sinceAt = $since
                ? \Illuminate\Support\Carbon::parse($since)->setTimezone(config('app.timezone'))
                : null;

            $lateCheckedAtParam = $request->query('late_checked_at');
            $lateCheckedAt = $lateCheckedAtParam
                ? \Illuminate\Support\Carbon::parse($lateCheckedAtParam)->setTimezone(config('app.timezone'))
                : null;
            $now = now();
            $lateThresholdMinutes = 10;

            // El mesero sólo debe enterarse de sus propios pedidos (igual que
            // en su lista "Mis pedidos"); el admin sigue viendo los de todo
            // el negocio.
            $mineOnly = $request->boolean('mine');
            $userId = $request->user()->id;

            $baseQuery = Order::where('business_id', $business->id)
                ->where('status', 'pending');

            if ($mineOnly) {
                $baseQuery->where('user_id', $userId);
            }

            if (! $sinceAt) {
                // Primera llamada: fijamos el cursor en lo más reciente que ya
                // exista (si lo hay), para no notificar algo que ya estaba ahí
                // antes de que el panel estuviera abierto. Usamos el propio
                // updated_at de la BD (no now() de PHP) para que el siguiente
                // ">" compare contra el mismo reloj/precisión que guardamos.
                $latest = (clone $baseQuery)->max('updated_at');

                return response()->json([
                    'ok' => true,
                    'has_new' => false,
                    'since' => $latest ? \Illuminate\Support\Carbon::parse($latest)->toISOString() : now()->toISOString(),
                    'orders' => [],
                    'late_checked_at' => $now->toISOString(),
                    'late_orders' => [],
                    'closed_tabs' => [],
                ]);
            }

            // Pedidos (de cualquier origen) que acaban de cruzar el umbral de
            // "atrasado" (10 min) entre la verificación anterior y ésta. No
            // usamos "está atrasado ahora" porque eso reenviaría el aviso en
            // cada poll mientras siga pendiente; sólo avisamos una vez, en el
            // momento exacto en que cruza el umbral.
            $lateOrders = collect();

            if ($lateCheckedAt) {
                $lateCutoff = $now->copy()->subMinutes($lateThresholdMinutes);
                $previousLateCutoff = $lateCheckedAt->copy()->subMinutes($lateThresholdMinutes);

                $lateOrdersQuery = Order::where('business_id', $business->id)
                    ->where('status', 'pending')
                    ->where('placed_at', '<=', $lateCutoff)
                    ->where('placed_at', '>', $previousLateCutoff);

                if ($mineOnly) {
                    $lateOrdersQuery->where('user_id', $userId);
                }

                $lateOrders = $lateOrdersQuery
                    ->with('table')
                    ->orderBy('placed_at', 'asc')
                    ->get();
            }

            $formattedLateOrders = $lateOrders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'customer_name' => $order->customer_name ?: 'Cliente',
                    'table_name' => $order->table?->name ?? 'Sin mesa',
                    'total' => (float) $order->total,
                    'placed_at_human' => $order->placed_at ? $order->placed_at->diffForHumans() : 'hace un momento',
                ];
            });

            // Cuentas que se cerraron entre la verificación anterior y ésta
            // (mismo cursor que "atrasados": sólo avisamos una vez, en el
            // momento en que se cierran).
            $closedTabs = collect();

            if ($lateCheckedAt) {
                $closedTabsQuery = Tab::where('business_id', $business->id)
                    ->where('status', 'closed')
                    ->where('closed_at', '>', $lateCheckedAt)
                    ->where('closed_at', '<=', $now);

                if ($mineOnly) {
                    $closedTabsQuery->whereHas('orders', function ($q) use ($userId) {
                        $q->where('user_id', $userId);
                    });
                }

                $closedTabs = $closedTabsQuery
                    ->with('orders')
                    ->orderBy('closed_at', 'asc')
                    ->get();
            }

            $formattedClosedTabs = $closedTabs->map(function ($tab) {
                return [
                    'id' => $tab->id,
                    'customer_name' => $tab->customer_name ?: 'Cliente',
                    'total' => (float) $tab->orders->sum('total'),
                ];
            });

            // updated_at (no id) para detectar también cuando una mesa con
            // cuenta ya abierta agrega más productos (se fusiona en el mismo
            // pedido, no genera un id nuevo, pero sí actualiza el registro).
            $updatedOrders = (clone $baseQuery)
                ->where('updated_at', '>', $sinceAt)
                ->with('table')
                ->orderBy('updated_at', 'asc')
                ->get();

            $formattedOrders = $updatedOrders->map(function ($order) {
                return [
                    'id' => $order->id,
                    'customer_name' => $order->customer_name ?: 'Cliente',
                    'table_name' => $order->table?->name ?? 'Sin mesa',
                    'total' => (float) $order->total,
                    'placed_at_human' => $order->placed_at ? $order->placed_at->diffForHumans() : 'hace un momento',
                    'is_new' => $order->created_at->equalTo($order->updated_at),
                ];
            });

            // Avanzamos el cursor hasta el updated_at real más reciente que
            // encontramos (no now()), para no perder una actualización que
            // ocurra justo entre que consultamos y respondemos.
            $nextSinceAt = $updatedOrders->isNotEmpty()
                ? $updatedOrders->last()->updated_at
                : $sinceAt;

            return response()->json([
                'ok' => true,
                'has_new' => $updatedOrders->isNotEmpty(),
                'since' => $nextSinceAt->toISOString(),
                'orders' => $formattedOrders,
                'late_checked_at' => $now->toISOString(),
                'late_orders' => $formattedLateOrders,
                'closed_tabs' => $formattedClosedTabs,
            ]);
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'ok' => false,
                'message' => 'Error al verificar nuevos pedidos.',
            ], 500);
        }
    }
    
}
