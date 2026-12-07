{{-- resources/views/business/staff/index.blade.php --}}
@extends('layouts.app')

@section('title', 'Meseros')

@section('content')
    <div class="k-main-inner">
        @if ($errors->any())
            <div class="k-table-card" style="margin-bottom:1rem; border-color:#fecaca; background:#fef2f2;">
                <strong style="color:#b91c1c; font-size:0.9rem;">Revisa los datos del formulario:</strong>
                <ul style="margin:0.3rem 0 0; padding-left:1.2rem; font-size:0.82rem; color:#991b1b;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- TOOLBAR --}}
        <div class="k-page-toolbar">
            <div>
                <h1 class="k-page-toolbar-title">Meseros</h1>
                <p class="k-page-toolbar-subtitle">
                    Crea cuentas de acceso para tu personal. Ellos sólo pueden usar el POS y ver Pedidos/Cuentas abiertas.
                </p>
            </div>

            <button type="button" class="k-main-cta" id="btnOpenCreateStaff">
                <i class="ri-add-line" style="margin-right:.3rem;"></i>
                Nuevo mesero
            </button>
        </div>

        {{-- CARD TABLA --}}
        <div class="k-table-card">
            <div class="k-table-header">
                <div class="k-table-meta">
                    Total: {{ $staff->count() }} meseros
                </div>
            </div>

            <table class="k-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Correo</th>
                        <th>Celular</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($staff as $mesero)
                        <tr>
                            <td data-label="Nombre">{{ $mesero['name'] }}</td>

                            <td data-label="Correo">
                                {{ $mesero['email'] ?? '—' }}
                            </td>

                            <td data-label="Celular">
                                {{ $mesero['phone'] ?? '—' }}
                            </td>

                            <td data-label="Estado">
                                @if ($mesero['is_active'])
                                    <span class="k-pill k-pill--success">Activo</span>
                                @else
                                    <span class="k-pill">Inactivo</span>
                                @endif
                            </td>

                            <td data-label="Acciones">
                                <div class="k-table-actions">
                                    <button type="button" class="k-link-ghost js-edit-staff"
                                        data-id="{{ $mesero['id'] }}"
                                        data-name="{{ $mesero['name'] }}"
                                        data-email="{{ $mesero['email'] }}"
                                        data-phone="{{ $mesero['phone'] }}">
                                        Editar
                                    </button>

                                    <form method="POST"
                                        action="{{ route('staff.toggle-active', $mesero['id']) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="k-link-ghost">
                                            {{ $mesero['is_active'] ? 'Desactivar' : 'Reactivar' }}
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">Todavía no has dado de alta a ningún mesero.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- =========================
         MODAL · NUEVO MESERO
       ========================= --}}
    <div class="k-modal" id="modalCreateStaff">
        <div class="k-modal__backdrop js-close-modal"></div>
        <div class="k-modal__dialog">
            <div class="k-modal__header">
                <h2>Nuevo mesero</h2>
                <button type="button" class="k-modal__close js-close-modal">
                    <i class="ri-close-line"></i>
                </button>
            </div>

            <form method="POST" action="{{ route('staff.store') }}">
                @csrf
                <div class="k-modal__body">
                    <div class="k-field">
                        <label class="k-label">Nombre</label>
                        <input type="text" name="name" class="k-input" placeholder="Nombre del mesero" required>
                    </div>

                    <div class="k-grid-2">
                        <div class="k-field">
                            <label class="k-label">Correo (opcional)</label>
                            <input type="email" name="email" class="k-input" placeholder="correo@ejemplo.com">
                        </div>

                        <div class="k-field">
                            <label class="k-label">Celular (opcional)</label>
                            <input type="tel" name="phone" class="k-input" placeholder="10 dígitos" inputmode="numeric"
                                maxlength="10" pattern="[0-9]{10}"
                                oninput="this.value=this.value.replace(/\D+/g,'').slice(0,10)">
                        </div>
                    </div>

                    <div class="k-field-message">
                        Captura al menos un correo o un celular: con eso el mesero inicia sesión.
                    </div>

                    <div class="k-field">
                        <label class="k-label">Contraseña</label>
                        <input type="password" name="password" class="k-input" placeholder="Mínimo 8 caracteres"
                            minlength="8" required>
                        <div class="k-field-message">
                            Tú defines esta contraseña y se la compartes al mesero.
                        </div>
                    </div>
                </div>

                <div class="k-modal__footer">
                    <button type="button" class="k-btn-secondary js-close-modal">Cancelar</button>
                    <button type="submit" class="k-btn-primary">Guardar mesero</button>
                </div>
            </form>
        </div>
    </div>

    {{-- =========================
         MODAL · EDITAR MESERO
       ========================= --}}
    <div class="k-modal" id="modalEditStaff">
        <div class="k-modal__backdrop js-close-modal"></div>
        <div class="k-modal__dialog">
            <div class="k-modal__header">
                <h2>Editar mesero</h2>
                <button type="button" class="k-modal__close js-close-modal">
                    <i class="ri-close-line"></i>
                </button>
            </div>

            <form method="POST" action="" id="formEditStaff">
                @csrf
                @method('PUT')
                <div class="k-modal__body">
                    <div class="k-field">
                        <label class="k-label">Nombre</label>
                        <input type="text" name="name" class="k-input" required>
                    </div>

                    <div class="k-grid-2">
                        <div class="k-field">
                            <label class="k-label">Correo (opcional)</label>
                            <input type="email" name="email" class="k-input">
                        </div>

                        <div class="k-field">
                            <label class="k-label">Celular (opcional)</label>
                            <input type="tel" name="phone" class="k-input" inputmode="numeric" maxlength="10"
                                pattern="[0-9]{10}" oninput="this.value=this.value.replace(/\D+/g,'').slice(0,10)">
                        </div>
                    </div>

                    <div class="k-field-message">
                        Captura al menos un correo o un celular.
                    </div>

                    <div class="k-field">
                        <label class="k-label">Nueva contraseña (opcional)</label>
                        <input type="password" name="password" class="k-input" placeholder="Déjalo en blanco para no cambiarla"
                            minlength="8">
                    </div>
                </div>

                <div class="k-modal__footer">
                    <button type="button" class="k-btn-secondary js-close-modal">Cerrar</button>
                    <button type="submit" class="k-btn-primary">Guardar cambios</button>
                </div>
            </form>
        </div>
    </div>

    {{-- =========================
         TOASTS (mensajes tipo card)
       ========================= --}}
    <div class="k-toast-stack" id="kToastStack">
        @if (session('success'))
            <div class="k-toast k-toast--success">
                <div class="k-toast__icon"><i class="ri-check-line"></i></div>
                <div class="k-toast__content">
                    <strong>Acción exitosa</strong>
                    <span>{{ session('success') }}</span>
                </div>
                <button class="k-toast__close">&times;</button>
            </div>
        @endif

        @if (session('error'))
            <div class="k-toast k-toast--error">
                <div class="k-toast__icon"><i class="ri-error-warning-line"></i></div>
                <div class="k-toast__content">
                    <strong>Ocurrió un error</strong>
                    <span>{{ session('error') }}</span>
                </div>
                <button class="k-toast__close">&times;</button>
            </div>
        @endif
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/business-staff.js') }}"></script>
@endpush
