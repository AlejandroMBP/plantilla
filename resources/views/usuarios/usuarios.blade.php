@extends('layouts.vertical', ['title' => 'Usuarios y Perfil'])

@section('css')
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['node_modules/tobii/dist/css/tobii.min.css', 'node_modules/sweetalert2/dist/sweetalert2.min.css'])
    <style>
        .user-avatar {
            width: 38px;
            height: 38px;
            object-fit: cover;
            border-radius: 9999px
        }

        .role-badge {
            text-transform: capitalize
        }

        .tab-btn.active {
            border-bottom: 2px solid var(--bs-primary);
            color: var(--bs-primary)
        }

        .pill {
            cursor: pointer
        }

        .perm-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: .5rem
        }

        .sticky-actions {
            position: sticky;
            bottom: 0;
            background: #fff;
            padding: .75rem;
            border-top: 1px solid #eee
        }

        .table thead th {
            vertical-align: middle
        }
    </style>
@endsection

@section('content')
    @php
        use Illuminate\Support\Facades\Auth;
        $me = Auth::user();
        $meRol = $me?->getRoleNames()?->first() ?? 'sin-rol';
    @endphp

    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <h4 class="page-title">Administrar Usuarios y Perfil</h4>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="#">Seguridad</a></li>
                    <li class="breadcrumb-item active">Usuarios y Perfil</li>
                </ol>
            </div>
        </div>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item">
            <a class="nav-link fw-medium active" data-bs-toggle="tab" href="#usuarios" role="tab"
                aria-selected="true">Usuarios</a>
        </li>
        <li class="nav-item">
            <a class="nav-link fw-medium" data-bs-toggle="tab" href="#mi-perfil" role="tab" aria-selected="false">Mi
                perfil</a>
        </li>
    </ul>

    <div class="tab-content">
        {{-- TAB USUARIOS --}}
        <div class="tab-pane active" id="usuarios" role="tabpanel">
            <div class="card">
                <div class="card-body pb-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-3">
                            <div class="input-group">
                                <span class="input-group-text"><i class="iconoir-search"></i></span>
                                <input type="text" id="txtBuscar" class="form-control"
                                    placeholder="Buscar por nombre, email o usuario">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="selEstado" class="form-select">
                                <option value="todos">Estado de usuarios</option>
                                <option value="activo">Activos</option>
                                <option value="inactivo">Inactivos</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="selRol" class="form-select">
                                <option value="todos">Roles</option>
                                @foreach ($roles as $r)
                                    <option value="{{ strtolower($r) }}">{{ $r }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3 text-end">
                            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#mdlCrearUsuario">
                                <i class="fas fa-user-plus me-1"></i>Nuevo usuario
                            </button>
                        </div>
                    </div>
                </div>

                {{-- ACCIONES MASIVAS --}}
                <div class="card-body pt-0">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <button class="btn btn-outline-danger btn-sm" id="btnDesactivarSel" disabled>
                            <i class="iconoir-cancel me-1"></i>Desactivar seleccionados
                        </button>
                        <button class="btn btn-outline-success btn-sm" id="btnActivarSel" disabled>
                            <i class="iconoir-check me-1"></i>Activar seleccionados
                        </button>
                        <span class="ms-auto small text-muted" id="lblSeleccion">0 seleccionados</span>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table mb-0 align-middle" id="tblUsuarios">
                        <thead class="table-light">
                            <tr>
                                <th style="width:36px;"><input type="checkbox" id="chkAll"
                                        class="form-check-input color-bg"></th>
                                <th>Usuario</th>
                                <th>Nombre</th>
                                <th>Email</th>
                                <th>Rol</th>
                                <th>Estado</th>
                                <th class="text-end">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyUsuarios">
                            @forelse($users as $u)
                                @php
                                    $rol = $u->getRoleNames()->first() ?? 'sin-rol';
                                    $rolLower = strtolower($rol);
                                    $estadoEs =
                                        $u->status === 'active' || $u->status === 1 || $u->status === true
                                            ? 'activo'
                                            : 'inactivo';
                                    $avatar = '/images/users/avatar-' . ($u->id % 10 ?: 1) . '.jpg';
                                @endphp
                                <tr data-id="{{ $u->id }}" data-estado="{{ $estadoEs }}"
                                    data-rol="{{ $rolLower }}">
                                    <td><input type="checkbox" class="form-check-input row-check"></td>
                                    <td class="fw-semibold">
                                        {{ isset($u->username) ? '@' . $u->username : '@user' . $u->id }}
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <img src="{{ $avatar }}" class="user-avatar me-2" alt="avatar" />
                                            <span class="cell-nombre">{{ $u->name }}</span>
                                        </div>
                                    </td>
                                    <td class="cell-email">{{ $u->email }}</td>
                                    <td class="cell-rol">
                                        <span
                                            class="badge role-badge
                                          {{ $rolLower === 'admin'
                                              ? 'bg-primary-subtle text-primary'
                                              : ($rolLower === 'editor'
                                                  ? 'bg-success-subtle text-success'
                                                  : 'bg-warning-subtle text-warning') }}">{{ $rol }}</span>
                                    </td>
                                    <td class="td-estado">
                                        {!! $estadoEs === 'activo'
                                            ? '<span class="badge bg-success-subtle text-success">Activo</span>'
                                            : '<span class="badge bg-secondary-subtle text-secondary">Inactivo</span>' !!}
                                    </td>
                                    <td class="text-end">
                                        <div class="btn-group">
                                            <button class="btn btn-light btn-sm btnVer" data-bs-toggle="modal"
                                                data-bs-target="#mdlVerUsuario"><i class="fas fa-eye"></i></button>
                                            <button class="btn btn-light btn-sm btnEditar" data-bs-toggle="modal"
                                                data-bs-target="#mdlEditarUsuario"><i
                                                    class="fas fa-pencil-alt"></i></button>
                                            <button
                                                class="btn btn-danger btn-sm btnSuspender {{ $estadoEs === 'inactivo' ? 'd-none' : '' }}"><i
                                                    class="fas fa-user-slash"></i></button>
                                            <button
                                                class="btn btn-success btn-sm btnActivar {{ $estadoEs === 'activo' ? 'd-none' : '' }}"><i
                                                    class="fas fa-user-check"></i></button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-muted py-4">Sin usuarios</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="card-body pt-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <small class="text-muted" id="lblMostrando">Mostrando {{ $users->count() }} de
                            {{ $users->count() }}</small>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <li class="page-item active"><span class="page-link">1</span></li>
                            </ul>
                        </nav>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB MI PERFIL (con usuario autenticado) --}}
        <div class="tab-pane" id="mi-perfil" role="tabpanel">
            <div class="row">
                <div class="col-md-4">
                    <div class="card">
                        <div class="card-body p-4 rounded text-center img-bg"></div>
                        <div class="position-relative">
                            <div class="shape overflow-hidden text-card-bg">
                                <svg viewBox="0 0 2880 48" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <path d="M0 48H1437.5H2880V0H2160C1442.5 52 720 0 720 0H0V48Z" fill="currentColor">
                                    </path>
                                </svg>
                            </div>
                        </div>
                        <div class="card-body mt-n6">
                            <div class="d-flex align-items-center">
                                <div class="position-relative">
                                    <img src="/images/users/avatar-5.jpg" alt=""
                                        class="rounded-circle img-fluid">
                                </div>
                                <div class="flex-grow-1 ms-3">
                                    <h5 class="m-0 fs-4 fw-bold">{{ $me->name }}</h5>
                                    <p class="text-muted mb-0">
                                        {{ $me->username ? '@' . $me->username : '@user' . $me->id }}
                                    </p>
                                </div>
                            </div>
                            <div class="mt-3">
                                <div class="text-muted d-flex align-items-center mb-2">
                                    <i class="iconoir-mail-out fs-20 me-1"></i>
                                    <span class="text-body fw-semibold me-1">Email:</span>
                                    <a href="mailto:{{ $me->email }}"
                                        class="text-primary text-decoration-underline">{{ $me->email }}</a>
                                </div>
                                <div class="text-muted d-flex align-items-center mb-3">
                                    <i class="iconoir-briefcase fs-20 me-1"></i>
                                    <span class="text-body fw-semibold me-1">Rol:</span>
                                    <span
                                        class="badge {{ strtolower($meRol) === 'admin' ? 'bg-primary-subtle text-primary' : (strtolower($meRol) === 'editor' ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning') }}">{{ $meRol }}</span>
                                </div>
                                <button type="button" class="btn btn-light" data-bs-toggle="modal"
                                    data-bs-target="#mdlEditarPerfil">Editar perfil</button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Ajustes rápidos --}}
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title mb-0">Ajustes</h4>
                        </div>
                        <div class="card-body pt-0">
                            <form id="frmPerfil">
                                <div class="form-group mb-3 row">
                                    <label class="col-md-3 text-end form-label">Nombre</label>
                                    <div class="col-md-9"><input class="form-control" id="pf_nombre" type="text"
                                            value="{{ $me->name }}"></div>
                                </div>
                                <div class="form-group mb-3 row">
                                    <label class="col-md-3 text-end form-label">Usuario</label>
                                    <div class="col-md-9"><input class="form-control" id="pf_username" type="text"
                                            value="{{ $me->username }}"></div>
                                </div>
                                <div class="form-group mb-3 row">
                                    <label class="col-md-3 text-end form-label">Email</label>
                                    <div class="col-md-9"><input class="form-control" id="pf_email" type="email"
                                            value="{{ $me->email }}"></div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-md-9 offset-md-3">
                                        <button type="button" class="btn btn-primary btnGuardarPerfil">Guardar</button>
                                        <button type="button" class="btn btn-danger btnCancelarPerfil">Cancelar</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <h4 class="card-title mb-0">Cambiar contraseña</h4>
                        </div>
                        <div class="card-body pt-0">
                            <form id="frmPass">
                                <div class="form-group mb-3 row">
                                    <label class="col-md-4 text-end form-label">Actual</label>
                                    <div class="col-md-8"><input class="form-control" id="pw_actual" type="password"
                                            placeholder="••••••••"></div>
                                </div>
                                <div class="form-group mb-3 row">
                                    <label class="col-md-4 text-end form-label">Nueva</label>
                                    <div class="col-md-8"><input class="form-control" id="pw_nueva" type="password"
                                            placeholder="Nueva contraseña"></div>
                                </div>
                                <div class="form-group mb-3 row">
                                    <label class="col-md-4 text-end form-label">Confirmar</label>
                                    <div class="col-md-8"><input class="form-control" id="pw_confirm" type="password"
                                            placeholder="Confirmar contraseña"></div>
                                </div>
                                <div class="form-group row">
                                    <div class="col-md-8 offset-md-4">
                                        <button type="button" class="btn btn-primary btnCambiarPass">Cambiar</button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        {{-- MODALES --}}
        <div class="modal fade" id="mdlCrearUsuario" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Crear usuario</h5><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <form id="frmCrearUsuario">
                            <div class="mb-3"><label class="form-label">Nombre completo</label><input id="cu_nombre"
                                    type="text" class="form-control" placeholder="Nombre y apellido"></div>
                            <div class="mb-3"><label class="form-label">Usuario</label><input id="cu_usuario"
                                    type="text" class="form-control" placeholder="@usuario"></div>
                            <div class="mb-3"><label class="form-label">Email</label><input id="cu_email"
                                    type="email" class="form-control" placeholder="correo@dominio.com"></div>
                            <div class="mb-3">
                                <label class="form-label">Rol</label>
                                <select id="cu_rol" class="form-select">
                                    @foreach ($roles as $r)
                                        <option value="{{ strtolower($r) }}">{{ $r }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-0">
                                <label class="form-label">Estado inicial</label>
                                <div class="form-check"><input class="form-check-input" type="radio" name="cu_estado"
                                        id="estAct" value="active" checked><label class="form-check-label"
                                        for="estAct">Activo</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" name="cu_estado"
                                        id="estIna" value="inactive"><label class="form-check-label"
                                        for="estIna">Inactivo</label></div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer"><button class="btn btn-light"
                            data-bs-dismiss="modal">Cancelar</button><button
                            class="btn btn-primary btnCrearConfirm">Crear</button></div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="mdlVerUsuario" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Detalle de usuario</h5><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex align-items-center mb-3">
                            <img src="/images/users/avatar-5.jpg" class="user-avatar me-2" alt="">
                            <div>
                                <div class="fw-bold" id="vu_nombre">Nombre Apellido</div>
                                <div class="text-muted" id="vu_meta">@usuario • correo@dominio.com</div>
                            </div>
                        </div>
                        <div class="perm-grid">
                            <div class="border rounded p-2"><span class="fw-semibold">Rol:</span> <span id="vu_rol"
                                    class="badge bg-primary-subtle text-primary">admin</span></div>
                            <div class="border rounded p-2"><span class="fw-semibold">Estado:</span> <span id="vu_estado"
                                    class="badge bg-success-subtle text-success">Activo</span></div>
                            <div class="border rounded p-2"><span class="fw-semibold">Creado:</span> <span
                                    id="vu_creado">—</span></div>
                            <div class="border rounded p-2"><span class="fw-semibold">Último acceso:</span> <span
                                    id="vu_ultimo">—</span></div>
                        </div>
                    </div>
                    <div class="modal-footer"><button class="btn btn-light" data-bs-dismiss="modal">Cerrar</button></div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="mdlEditarUsuario" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar usuario</h5><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <form id="frmEditarUsuario">
                            <div class="mb-3"><label class="form-label">Nombre completo</label><input id="eu_nombre"
                                    type="text" class="form-control" value=""></div>
                            <div class="mb-3"><label class="form-label">Email</label><input id="eu_email"
                                    type="email" class="form-control" value=""></div>
                            <div class="mb-3">
                                <label class="form-label">Rol</label>
                                <select id="eu_rol" class="form-select">
                                    @foreach ($roles as $r)
                                        <option value="{{ strtolower($r) }}">{{ $r }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="form-label">Estado</label>
                                <div class="form-check"><input class="form-check-input" type="radio" name="eu_estado"
                                        id="estActE" value="active" checked><label class="form-check-label"
                                        for="estActE">Activo</label></div>
                                <div class="form-check"><input class="form-check-input" type="radio" name="eu_estado"
                                        id="estInaE" value="inactive"><label class="form-check-label"
                                        for="estInaE">Inactivo</label></div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer"><button class="btn btn-light"
                            data-bs-dismiss="modal">Cancelar</button><button
                            class="btn btn-primary btnGuardarEdicion">Guardar cambios</button></div>
                </div>
            </div>
        </div>

        <div class="modal fade" id="mdlEditarPerfil" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">Editar mi perfil</h5><button type="button" class="btn-close"
                            data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <form id="frmEditarPerfilModal">
                            <div class="mb-3"><label class="form-label">Nombre</label><input type="text"
                                    class="form-control" id="pfm_nombre" value="{{ $me->name }}"></div>
                            <div class="mb-3"><label class="form-label">Usuario</label><input type="text"
                                    class="form-control" id="pfm_username" value="{{ $me->username }}"></div>
                            <div class="mb-3"><label class="form-label">Email</label><input type="email"
                                    class="form-control" id="pfm_email" value="{{ $me->email }}"></div>
                        </form>
                    </div>
                    <div class="modal-footer"><button class="btn btn-light"
                            data-bs-dismiss="modal">Cancelar</button><button
                            class="btn btn-primary btnGuardarPerfilModal">Guardar</button></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script-bottom')
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    @vite(['node_modules/sweetalert2/dist/sweetalert2.all.min.js'])
    <script>
        /* =================== AXIOS =================== */
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        axios.defaults.headers.common['X-CSRF-TOKEN'] = csrf;
        axios.defaults.headers.common['Accept'] = 'application/json';

        /* =================== REFS =================== */
        const txtBuscar = document.getElementById('txtBuscar');
        const selEstado = document.getElementById('selEstado');
        const selRol = document.getElementById('selRol');
        const tbl = document.getElementById('tblUsuarios');
        const tbody = document.getElementById('tbodyUsuarios');
        const chkAll = document.getElementById('chkAll');
        const lblSeleccion = document.getElementById('lblSeleccion');
        const btnDesactivarSel = document.getElementById('btnDesactivarSel');
        const btnActivarSel = document.getElementById('btnActivarSel');
        const lblMostrando = document.getElementById('lblMostrando');

        /* =================== HELPERS RENDER =================== */
        function roleBadgeClass(rol) {
            const r = (rol || '').toLowerCase();
            if (r === 'admin') return 'bg-primary-subtle text-primary';
            if (r === 'editor') return 'bg-success-subtle text-success';
            return 'bg-warning-subtle text-warning';
        }

        function estadoEsFromApi(status) {
            return (status === 'active' || status === 1 || status === true) ? 'activo' : 'inactivo';
        }

        function rowHTML(u) {
            // Normaliza nombre de rol
            const rol = (u.role_name || u.role || u.roles?.[0]?.name || 'sin-rol');
            const rolLower = (rol || '').toString().toLowerCase();

            const estadoEs = (u.status === 'active' || u.status === 1 || u.status === true) ? 'activo' : 'inactivo';
            const username = u.username ? '@' + u.username : '@user' + u.id;
            const avatar = '/images/users/avatar-' + ((u.id % 10) || 1) + '.jpg';

            return `
    <tr data-id="${u.id}" data-estado="${estadoEs}" data-rol="${rolLower}">
      <td><input type="checkbox" class="form-check-input row-check"></td>
      <td class="fw-semibold">${username}</td>
      <td>
        <div class="d-flex align-items-center">
          <img src="${avatar}" class="user-avatar me-2" alt="avatar" />
          <span class="cell-nombre">${u.name}</span>
        </div>
      </td>
      <td class="cell-email">${u.email}</td>
      <td class="cell-rol">
        <span class="badge role-badge ${roleBadgeClass(rolLower)}">${rol}</span>
      </td>
      <td class="td-estado">
        ${estadoEs==='activo'
          ? '<span class="badge bg-success-subtle text-success">Activo</span>'
          : '<span class="badge bg-secondary-subtle text-secondary">Inactivo</span>'}
      </td>
      <td class="text-end">
        <div class="btn-group">
          <button class="btn btn-light btn-sm btnVer" data-bs-toggle="modal" data-bs-target="#mdlVerUsuario"><i class="fas fa-eye"></i></button>
          <button class="btn btn-light btn-sm btnEditar" data-bs-toggle="modal" data-bs-target="#mdlEditarUsuario"><i class="fas fa-pencil-alt"></i></button>
          <button class="btn btn-danger btn-sm btnSuspender ${estadoEs==='inactivo'?'d-none':''}"><i class="fas fa-user-slash"></i></button>
          <button class="btn btn-success btn-sm btnActivar ${estadoEs==='activo'?'d-none':''}"><i class="fas fa-user-check"></i></button>
        </div>
      </td>
    </tr>`;
        }


        function getRow(id) {
            return tbody.querySelector(`tr[data-id="${id}"]`);
        }

        function updateRowDOM(id, payload) {
            const tr = getRow(id);
            if (!tr) return;
            if (payload.name) tr.querySelector('.cell-nombre').textContent = payload.name;
            if (payload.email) tr.querySelector('.cell-email').textContent = payload.email;
            if (payload.role) {
                const badge = tr.querySelector('.cell-rol .badge');
                const rlow = payload.role.toLowerCase();
                badge.textContent = payload.role;
                badge.className = 'badge role-badge ' + roleBadgeClass(rlow);
                tr.setAttribute('data-rol', rlow);
            }
            if (payload.status) {
                const est = estadoEsFromApi(payload.status);
                setRowEstado(tr, est);
            }
        }

        /* =================== FILTRO Y SELECCIÓN =================== */
        function filas() {
            return Array.from(tbody.querySelectorAll('tr'));
        }

        function aplicaFiltros() {
            const q = (txtBuscar.value || '').toLowerCase();
            const est = (selEstado.value || '').toLowerCase();
            const rol = (selRol.value || '').toLowerCase();
            let vis = 0;
            filas().forEach(tr => {
                const texto = tr.innerText.toLowerCase();
                const estRow = (tr.getAttribute('data-estado') || '').toLowerCase();
                const rolRow = (tr.getAttribute('data-rol') || '').toLowerCase();
                const passTexto = !q || texto.includes(q);
                const passEstado = (est === 'todos') || (est === estRow);
                const passRol = (rol === 'todos') || (rol === rolRow);
                const show = passTexto && passEstado && passRol;
                tr.style.display = show ? '' : 'none';
                if (show) vis++;
            });
            lblMostrando.textContent = `Mostrando ${vis} de ${filas().length}`;
            chkAll.checked = false;
            visibles().forEach(tr => tr.querySelector('.row-check').checked = false);
            updateBulkUI();
        }
        [txtBuscar, selEstado, selRol].forEach(el => el.addEventListener('input', aplicaFiltros));
        selEstado.addEventListener('change', aplicaFiltros);
        selRol.addEventListener('change', aplicaFiltros);

        function visibles() {
            return filas().filter(r => r.style.display !== 'none');
        }

        function seleccionadas() {
            return visibles().filter(tr => tr.querySelector('.row-check').checked);
        }

        function updateBulkUI() {
            const n = seleccionadas().length;
            lblSeleccion.textContent = `${n} seleccionados`;
            btnDesactivarSel.disabled = n === 0;
            btnActivarSel.disabled = n === 0;
        }

        /* Delegación para checkboxes de filas (incluye dinámicas) */
        tbl.addEventListener('change', (e) => {
            if (e.target.matches('.row-check')) {
                chkAll.checked = visibles().every(r => r.querySelector('.row-check').checked);
                updateBulkUI();
            }
        });
        chkAll.addEventListener('change', () => {
            visibles().forEach(tr => tr.querySelector('.row-check').checked = chkAll.checked);
            updateBulkUI();
        });

        /* =================== SWEETALERT =================== */
        function toastOK(msg) {
            Swal.fire({
                icon: 'success',
                title: msg,
                timer: 1600,
                showConfirmButton: false
            });
        }

        function toastERR(msg) {
            Swal.fire({
                icon: 'error',
                title: msg,
                timer: 1800,
                showConfirmButton: false
            });
        }

        function confirmDialog(title, text, confirmText, color = '#0d6efd') {
            return Swal.fire({
                title,
                text,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: confirmText,
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                confirmButtonColor: color
            });
        }

        /* =================== UI ESTADO =================== */
        function setRowEstado(tr, estadoEs) {
            tr.setAttribute('data-estado', estadoEs);
            tr.querySelector('.td-estado').innerHTML = estadoEs === 'activo' ?
                '<span class="badge bg-success-subtle text-success">Activo</span>' :
                '<span class="badge bg-secondary-subtle text-secondary">Inactivo</span>';
            tr.querySelector('.btnSuspender')?.classList.toggle('d-none', estadoEs !== 'activo');
            tr.querySelector('.btnActivar')?.classList.toggle('d-none', estadoEs === 'activo');
        }

        /* =================== API =================== */
        async function apiCreate(payload) {
            return axios.post(`{{ route('usuarios.store') }}`, payload);
        }
        async function apiUpdate(id, payload) {
            return axios.put(`{{ url('/usuarios') }}/${id}`, payload);
        }
        async function apiActivate(id) {
            return axios.patch(`{{ url('/usuarios') }}/${id}/activate`);
        }
        async function apiDeactivate(id) {
            return axios.patch(`{{ url('/usuarios') }}/${id}/deactivate`);
        }
        async function apiBulk(status, ids) {
            return axios.post(`{{ route('usuarios.bulk.status') }}`, {
                status,
                ids
            });
        }
        async function apiResetLink(id) {
            return axios.post(`{{ url('/usuarios') }}/${id}/password/reset-link`);
        }
        async function apiProfileUpdate(payload) {
            return axios.put(`{{ route('profile.update') }}`, payload);
        }
        async function apiProfilePassword(payload) {
            return axios.put(`{{ route('profile.password') }}`, payload);
        }

        /* =================== DELEGACIÓN DE ACCIONES (dinámicas) =================== */
        tbl.addEventListener('click', async (e) => {
            const btn = e.target.closest('button');
            if (!btn) return;
            const tr = e.target.closest('tr');
            if (!tr) return;
            const id = tr.getAttribute('data-id');

            // Ver
            if (btn.classList.contains('btnVer')) {
                const nombre = tr.querySelector('.cell-nombre').textContent.trim();
                const user = tr.querySelector('td:nth-child(2)').innerText.trim();
                const email = tr.querySelector('.cell-email').textContent.trim();
                const rol = tr.getAttribute('data-rol');
                const estadoEs = tr.getAttribute('data-estado');

                document.getElementById('vu_nombre').textContent = nombre;
                document.getElementById('vu_meta').textContent = `${user} • ${email}`;
                const vuRol = document.getElementById('vu_rol');
                vuRol.textContent = rol;
                vuRol.className = 'badge ' + roleBadgeClass(rol);
                const vuEst = document.getElementById('vu_estado');
                vuEst.textContent = estadoEs === 'activo' ? 'Activo' : 'Inactivo';
                vuEst.className = 'badge ' + (estadoEs === 'activo' ? 'bg-success-subtle text-success' :
                    'bg-secondary-subtle text-secondary');
                document.getElementById('vu_creado').textContent = '—';
                document.getElementById('vu_ultimo').textContent = '—';
                return;
            }

            // Editar (preload)
            if (btn.classList.contains('btnEditar')) {
                document.getElementById('eu_nombre').value = tr.querySelector('.cell-nombre').textContent
                    .trim();
                document.getElementById('eu_email').value = tr.querySelector('.cell-email').textContent.trim();
                document.getElementById('eu_rol').value = (tr.getAttribute('data-rol') || '').toLowerCase();
                const est = tr.getAttribute('data-estado') === 'activo' ? 'active' : 'inactive';
                document.getElementById(est === 'active' ? 'estActE' : 'estInaE').checked = true;
                document.getElementById('mdlEditarUsuario').setAttribute('data-id', id);
                return;
            }

            // Suspender
            if (btn.classList.contains('btnSuspender')) {
                const r = await confirmDialog('Suspender usuario', 'Se deshabilitará el acceso.', 'Suspender',
                    'var(--bs-danger)');
                if (!r.isConfirmed) return;
                try {
                    await apiDeactivate(id);
                    setRowEstado(tr, 'inactivo');
                    aplicaFiltros();
                    toastOK('Usuario suspendido');
                } catch (err) {
                    toastERR(err?.response?.data?.message || 'Error al suspender');
                }
                return;
            }

            // Activar
            if (btn.classList.contains('btnActivar')) {
                const r = await confirmDialog('Activar usuario', 'Se habilitará el acceso.', 'Activar',
                    'var(--bs-success)');
                if (!r.isConfirmed) return;
                try {
                    await apiActivate(id);
                    setRowEstado(tr, 'activo');
                    aplicaFiltros();
                    toastOK('Usuario activado');
                } catch (err) {
                    toastERR(err?.response?.data?.message || 'Error al activar');
                }
                return;
            }
        });

        /* =================== MASIVAS =================== */
        btnDesactivarSel.addEventListener('click', async () => {
            const rows = seleccionadas();
            if (!rows.length) return;
            const ids = rows.map(tr => +tr.getAttribute('data-id'));
            const r = await confirmDialog('Desactivar seleccionados',
                `Se deshabilitarán ${ids.length} usuario(s).`, 'Desactivar', 'var(--bs-danger)');
            if (!r.isConfirmed) return;
            try {
                await apiBulk('inactive', ids);
                rows.forEach(tr => setRowEstado(tr, 'inactivo'));
                chkAll.checked = false;
                visibles().forEach(tr => tr.querySelector('.row-check').checked = false);
                updateBulkUI();
                aplicaFiltros();
                toastOK('Usuarios desactivados');
            } catch (err) {
                toastERR(err?.response?.data?.message || 'Error en desactivación masiva');
            }
        });
        btnActivarSel.addEventListener('click', async () => {
            const rows = seleccionadas();
            if (!rows.length) return;
            const ids = rows.map(tr => +tr.getAttribute('data-id'));
            const r = await confirmDialog('Activar seleccionados', `Se habilitarán ${ids.length} usuario(s).`,
                'Activar', 'var(--bs-success)');
            if (!r.isConfirmed) return;
            try {
                await apiBulk('active', ids);
                rows.forEach(tr => setRowEstado(tr, 'activo'));
                chkAll.checked = false;
                visibles().forEach(tr => tr.querySelector('.row-check').checked = false);
                updateBulkUI();
                aplicaFiltros();
                toastOK('Usuarios activados');
            } catch (err) {
                toastERR(err?.response?.data?.message || 'Error en activación masiva');
            }
        });

        /* =================== CREAR (inserta sin recargar) =================== */
        document.querySelector('.btnCrearConfirm').addEventListener('click', async () => {
            const payload = {
                name: document.getElementById('cu_nombre').value.trim(),
                username: document.getElementById('cu_usuario').value.trim(),
                email: document.getElementById('cu_email').value.trim(),
                role: document.getElementById('cu_rol').value, // slug
                status: document.querySelector('input[name="cu_estado"]:checked')?.value || 'active',
            };

            const r = await confirmDialog('Crear usuario', 'Se registrará el nuevo usuario.', 'Crear');
            if (!r.isConfirmed) return;

            try {
                const {
                    data
                } = await apiCreate(payload);

                // Normaliza datos del backend (Spatie)
                const role_name = (data.role_name || data.role || data.user?.roles?.[0]?.name || payload.role ||
                    'sin-rol');
                const user = {
                    id: data.user?.id,
                    name: data.user?.name ?? payload.name,
                    username: data.user?.username ?? payload.username,
                    email: data.user?.email ?? payload.email,
                    status: data.user?.status ?? payload.status,
                    role: role_name, // <- para pintar badge
                    roles: [{
                        name: role_name
                    }], // <- por si rowHTML mira roles[]
                };

                // Inserta al inicio
                tbody.insertAdjacentHTML('afterbegin', rowHTML(user));

                // Refresca UI
                aplicaFiltros();
                updateBulkUI();
                toastOK(data.message || 'Usuario creado');

                // Cierra y limpia modal
                document.getElementById('mdlCrearUsuario').querySelector('.btn-close').click();
                document.getElementById('frmCrearUsuario').reset();
                document.getElementById('cu_rol').value = payload.role;
                document.getElementById('estAct').checked = true;
            } catch (err) {
                toastERR(err?.response?.data?.message || 'Error al crear');
            }
        });


        /* =================== EDITAR (sin recargar) =================== */
        document.querySelector('.btnGuardarEdicion').addEventListener('click', async () => {
            const modal = document.getElementById('mdlEditarUsuario');
            const id = modal.getAttribute('data-id');
            const payload = {
                name: document.getElementById('eu_nombre').value.trim(),
                email: document.getElementById('eu_email').value.trim(),
                role: document.getElementById('eu_rol').value,
                status: document.querySelector('input[name="eu_estado"]:checked')?.value || 'active',
            };
            const r = await confirmDialog('Guardar cambios', 'Se actualizará la información.', 'Guardar');
            if (!r.isConfirmed) return;
            try {
                const {
                    data
                } = await apiUpdate(id, payload);
                updateRowDOM(id, payload);
                aplicaFiltros();
                toastOK(data.message || 'Cambios guardados');
                modal.querySelector('.btn-close').click();
            } catch (err) {
                toastERR(err?.response?.data?.message || 'Error al actualizar');
            }
        });

        /* =================== PERFIL (usuario autenticado) =================== */
        document.querySelector('.btnGuardarPerfil')?.addEventListener('click', async () => {
            const payload = {
                name: document.getElementById('pf_nombre').value.trim(),
                username: document.getElementById('pf_username').value.trim(),
                email: document.getElementById('pf_email').value.trim(),
            };
            try {
                const {
                    data
                } = await apiProfileUpdate(payload);
                toastOK(data.message || 'Perfil actualizado');
                // Sincroniza card superior y modal rápido
                document.querySelector('#mi-perfil .fw-bold').textContent = payload.name || document
                    .querySelector('#mi-perfil .fw-bold').textContent;
                document.querySelector('#mi-perfil .text-muted').textContent = payload.username ? '@' + payload
                    .username : document.querySelector('#mi-perfil .text-muted').textContent;
                document.querySelector('#mi-perfil a[href^="mailto:"]').textContent = payload.email || document
                    .querySelector('#mi-perfil a[href^="mailto:"]').textContent;
                document.querySelector('#pfm_nombre').value = payload.name;
                document.querySelector('#pfm_username').value = payload.username;
                document.querySelector('#pfm_email').value = payload.email;
            } catch (err) {
                toastERR(err?.response?.data?.message || 'No se pudo actualizar el perfil');
            }
        });
        document.querySelector('.btnCambiarPass')?.addEventListener('click', async () => {
            const payload = {
                current_password: document.getElementById('pw_actual').value,
                password: document.getElementById('pw_nueva').value,
                password_confirmation: document.getElementById('pw_confirm').value,
            };
            try {
                const {
                    data
                } = await apiProfilePassword(payload);
                toastOK(data.message || 'Contraseña actualizada');
                document.getElementById('frmPass').reset();
            } catch (err) {
                toastERR(err?.response?.data?.message || 'No se pudo cambiar la contraseña');
            }
        });
        document.querySelector('.btnGuardarPerfilModal')?.addEventListener('click', async () => {
            const payload = {
                name: document.getElementById('pfm_nombre').value.trim(),
                username: document.getElementById('pfm_username').value.trim(),
                email: document.getElementById('pfm_email').value.trim(),
            };
            try {
                const {
                    data
                } = await apiProfileUpdate(payload);
                toastOK(data.message || 'Perfil actualizado');
                // refleja también en el formulario principal y card
                document.getElementById('pf_nombre').value = payload.name;
                document.getElementById('pf_username').value = payload.username;
                document.getElementById('pf_email').value = payload.email;
                document.querySelector('#mi-perfil .fw-bold').textContent = payload.name;
                document.querySelector('#mi-perfil .text-muted').textContent = payload.username ? '@' + payload
                    .username : document.querySelector('#mi-perfil .text-muted').textContent;
                document.querySelector('#mi-perfil a[href^="mailto:"]').textContent = payload.email;
                document.getElementById('mdlEditarPerfil').querySelector('.btn-close').click();
            } catch (err) {
                toastERR(err?.response?.data?.message || 'No se pudo actualizar el perfil');
            }
        });
        document.querySelector('.btnCancelarPerfil')?.addEventListener('click', () => Swal.fire({
            icon: 'info',
            title: 'Edición cancelada',
            timer: 1200,
            showConfirmButton: false
        }));

        /* =================== INIT =================== */
        aplicaFiltros();
        updateBulkUI();
    </script>
@endsection
