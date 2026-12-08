@extends('layouts.app')

@section('content')
<style>
*{box-sizing:border-box}
.sup-page{padding:22px;background:#f4f7fb;min-height:100vh;font-family:Inter,'Segoe UI',-apple-system,sans-serif;color:#172033}
.sup-erpbar{height:38px;display:flex;align-items:center;justify-content:space-between;padding:0 4px;margin:-20px 0 14px}
.sup-module{color:#2563eb;font-size:11px;font-weight:800;text-transform:uppercase;letter-spacing:.08em}
.sup-sep{width:4px;height:18px;border-radius:5px;background:#3b82f6}
.sup-breadcrumb{font-size:11px;color:#94a3b8}
.sup-header{background:#fff;border:1px solid #e2e8f0;border-radius:14px;padding:20px 22px;margin-bottom:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;box-shadow:0 3px 12px rgba(15,23,42,.035)}
.sup-title{font-size:20px;font-weight:850;color:#172033;letter-spacing:-.025em}
.sup-subtitle{font-size:12px;color:#64748b;margin-top:5px;line-height:1.5}
.sup-tag{display:inline-flex;align-items:center;gap:7px;background:#eff6ff;border:1px solid #dbeafe;color:#1d4ed8;padding:8px 13px;border-radius:9px;font-size:11px;font-weight:800}
.sup-alert{padding:12px 15px;border-radius:10px;margin-bottom:14px;font-size:12px;font-weight:650;line-height:1.5}
.sup-alert-success{background:#f0fdf4;border:1px solid #bbf7d0;color:#166534}
.sup-alert-error{background:#fef2f2;border:1px solid #fecaca;color:#b91c1c}
.sup-card{background:#fff;border:1px solid #e2e8f0;border-radius:14px;overflow:hidden;margin-bottom:16px;box-shadow:0 3px 12px rgba(15,23,42,.035)}
.sup-card-head{background:linear-gradient(135deg,#f8fbff,#f1f6ff);border-bottom:1px solid #e5edf8;padding:15px 18px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
.sup-card-title{display:flex;align-items:center;gap:9px;font-size:13px;font-weight:850;color:#24324a}
.sup-card-icon{width:28px;height:28px;display:grid;place-items:center;border-radius:9px;background:#dbeafe;color:#1d4ed8;font-size:14px}
.sup-card-note{font-size:10px;color:#64748b;font-weight:700}
.sup-card-body{padding:19px 20px}
.sup-form-grid{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:13px;align-items:end}
.sup-field{display:flex;flex-direction:column;gap:6px;min-width:0}
.sup-label{font-size:11px;font-weight:750;color:#475569}
.sup-input{width:100%;min-height:42px;padding:10px 12px;border:1px solid #d7dfeb;border-radius:9px;font:inherit;font-size:12px;color:#172033;background:#fff;outline:none;transition:border-color .15s,box-shadow .15s}
.sup-input::placeholder{color:#a0aaba}
.sup-input:focus{border-color:#60a5fa;box-shadow:0 0 0 3px rgba(59,130,246,.12)}
.sup-submit{min-height:42px;padding:10px 16px;border:1px solid #2563eb;border-radius:9px;background:#2563eb;color:#fff;font-size:12px;font-weight:800;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:7px;box-shadow:0 4px 10px rgba(37,99,235,.16);transition:.15s;white-space:nowrap}
.sup-submit:hover{background:#1d4ed8;transform:translateY(-1px)}
.sup-table-wrap{width:100%;overflow-x:auto}
.sup-table{width:100%;border-collapse:separate;border-spacing:0;min-width:760px}
.sup-table thead th{padding:13px 15px;background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#64748b;text-align:left;font-size:10px;font-weight:850;text-transform:uppercase;letter-spacing:.055em;white-space:nowrap}
.sup-table tbody td{padding:13px 15px;border-bottom:1px solid #edf1f6;color:#475569;font-size:12px;vertical-align:middle}
.sup-table tbody tr:last-child td{border-bottom:0}
.sup-table tbody tr:hover{background:#f8fbff}
.sup-company{font-weight:800;color:#1e293b}
.sup-ruc{font-family:Consolas,monospace;font-weight:700;color:#334155;letter-spacing:.02em}
.sup-status{display:inline-flex;align-items:center;gap:6px;padding:5px 9px;border-radius:7px;font-size:10px;font-weight:800;white-space:nowrap}
.sup-status:before{content:'';width:6px;height:6px;border-radius:50%;background:currentColor}
.sup-status-active{background:#dcfce7;color:#15803d}
.sup-status-inactive{background:#f1f5f9;color:#64748b}
.sup-empty{padding:34px 16px!important;text-align:center!important;color:#94a3b8!important;font-size:12px!important}
.sup-pagination{padding:14px 18px;border-top:1px solid #edf1f6;background:#fff}
.sup-pagination nav{display:flex;justify-content:flex-end}
.sup-pagination nav>div:first-child{display:none}
.sup-pagination nav>div:last-child{display:flex;align-items:center;gap:4px;flex-wrap:wrap}
.sup-pagination a,.sup-pagination span[aria-current],.sup-pagination span[aria-disabled]{display:inline-flex;align-items:center;justify-content:center;min-width:32px;height:32px;padding:0 9px;border:1px solid #e2e8f0;border-radius:8px;background:#fff;color:#475569;font-size:11px;text-decoration:none}
.sup-pagination span[aria-current]{background:#2563eb;border-color:#2563eb;color:#fff;font-weight:800}
.sup-pagination a:hover{background:#eff6ff;border-color:#bfdbfe;color:#1d4ed8}
@media(max-width:1000px){.sup-form-grid{grid-template-columns:repeat(3,minmax(0,1fr))}}
@media(max-width:760px){.sup-page{padding:12px}.sup-erpbar{margin:-8px 0 12px;padding:0}.sup-breadcrumb{display:none}.sup-header{padding:16px}.sup-title{font-size:17px}.sup-card-body{padding:15px}.sup-form-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
@media(max-width:480px){.sup-form-grid{grid-template-columns:1fr}.sup-submit{width:100%}.sup-card-head{padding:12px}.sup-pagination{padding:12px}.sup-pagination nav{justify-content:center}}
</style>

<div class="sup-erpbar">
    <div style="display:flex;align-items:center;gap:10px;">
        <div class="sup-sep"></div>
        <div class="sup-module">Suministros · Proveedores</div>
    </div>
    <span class="sup-breadcrumb">Suministros › Catálogo de proveedores</span>
</div>

<div class="sup-page">
    <div class="sup-header">
        <div>
            <div class="sup-title">Proveedores de suministros</div>
            <div class="sup-subtitle">Administra los datos de contacto y el estado de los proveedores registrados</div>
        </div>
        <span class="sup-tag">🏢 Catálogo de proveedores</span>
    </div>

    @if(session('success'))
        <div class="sup-alert sup-alert-success">✓ {{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="sup-alert sup-alert-error">⚠ {{ $errors->first() }}</div>
    @endif

    <section class="sup-card">
        <div class="sup-card-head">
            <div class="sup-card-title"><span class="sup-card-icon">＋</span> Registrar proveedor</div>
            <span class="sup-card-note">Completa la información del nuevo proveedor</span>
        </div>
        <div class="sup-card-body">
            <form method="POST" action="{{ route('supply-suppliers.store') }}">
                @csrf
                <div class="sup-form-grid">
                    <div class="sup-field">
                        <label class="sup-label" for="sup_razon_social">Razón social *</label>
                        <input id="sup_razon_social" name="razon_social" class="sup-input" placeholder="Nombre o razón social" value="{{ old('razon_social') }}" required>
                    </div>
                    <div class="sup-field">
                        <label class="sup-label" for="sup_ruc">RUC</label>
                        <input id="sup_ruc" name="ruc" class="sup-input" placeholder="11 dígitos" value="{{ old('ruc') }}" maxlength="11" inputmode="numeric">
                    </div>
                    <div class="sup-field">
                        <label class="sup-label" for="sup_contacto">Contacto</label>
                        <input id="sup_contacto" name="contacto" class="sup-input" placeholder="Nombre de contacto" value="{{ old('contacto') }}">
                    </div>
                    <div class="sup-field">
                        <label class="sup-label" for="sup_telefono">Teléfono</label>
                        <input id="sup_telefono" name="telefono" class="sup-input" placeholder="Número telefónico" value="{{ old('telefono') }}">
                    </div>
                    <div class="sup-field">
                        <label class="sup-label" for="sup_correo">Correo</label>
                        <input id="sup_correo" name="correo" type="email" class="sup-input" placeholder="correo@empresa.com" value="{{ old('correo') }}">
                    </div>
                    <button type="submit" class="sup-submit">💾 Guardar proveedor</button>
                </div>
            </form>
        </div>
    </section>

    <section class="sup-card">
        <div class="sup-card-head">
            <div class="sup-card-title"><span class="sup-card-icon">▤</span> Proveedores registrados</div>
            <span class="sup-card-note">{{ $suppliers->total() }} registro(s)</span>
        </div>
        <div class="sup-table-wrap">
            <table class="sup-table">
                <thead>
                    <tr>
                        <th>Razón social</th>
                        <th>RUC</th>
                        <th>Contacto</th>
                        <th>Teléfono</th>
                        <th>Correo</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($suppliers as $s)
                        <tr>
                            <td class="sup-company">{{ $s->razon_social }}</td>
                            <td class="sup-ruc">{{ $s->ruc ?? '—' }}</td>
                            <td>{{ $s->contacto ?? '—' }}</td>
                            <td>{{ $s->telefono ?? '—' }}</td>
                            <td>{{ $s->correo ?? '—' }}</td>
                            <td>
                                <span class="sup-status {{ $s->activo ? 'sup-status-active' : 'sup-status-inactive' }}">
                                    {{ $s->activo ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="sup-empty">Todavía no hay proveedores registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if(method_exists($suppliers, 'links'))
            <div class="sup-pagination">{{ $suppliers->links() }}</div>
        @endif
    </section>
</div>
@endsection
