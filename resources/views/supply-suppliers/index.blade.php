@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <h1 class="h3 mb-3">Proveedores de suministros</h1>
    @if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
    <div class="card mb-3"><div class="card-header">Registrar proveedor</div><div class="card-body">
        <form method="POST" action="{{ route('supply-suppliers.store') }}" class="row g-2">@csrf
            <div class="col-md-3"><input name="razon_social" class="form-control" placeholder="Razón social *" required></div><div class="col-md-2"><input name="ruc" class="form-control" placeholder="RUC (11 dígitos)"></div><div class="col-md-2"><input name="contacto" class="form-control" placeholder="Contacto"></div><div class="col-md-2"><input name="telefono" class="form-control" placeholder="Teléfono"></div><div class="col-md-2"><input name="correo" type="email" class="form-control" placeholder="Correo"></div><div class="col-md-1"><button class="btn btn-primary">Guardar</button></div>
        </form>
    </div></div>
    <div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Razón social</th><th>RUC</th><th>Contacto</th><th>Teléfono</th><th>Correo</th><th>Estado</th></tr></thead><tbody>
    @foreach($suppliers as $s)<tr><td>{{ $s->razon_social }}</td><td>{{ $s->ruc ?? '—' }}</td><td>{{ $s->contacto ?? '—' }}</td><td>{{ $s->telefono ?? '—' }}</td><td>{{ $s->correo ?? '—' }}</td><td>{{ $s->activo ? 'Activo' : 'Inactivo' }}</td></tr>@endforeach
    </tbody></table></div><div class="card-body">{{ $suppliers->links() }}</div></div>
</div>
@endsection
