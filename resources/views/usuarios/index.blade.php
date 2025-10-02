@extends('layouts.vertical', ['title' => 'Roles y permisos'])

@section('css')
    @vite(['node_modules/@uppy/core/dist/style.min.css', 'node_modules/@uppy/dashboard/dist/style.min.css'])
    <style>
        .perm-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: .75rem
        }

        .cursor-pointer {
            cursor: pointer
        }

        .sticky-actions {
            position: sticky;
            bottom: 0;
            background: #fff;
            padding: .75rem;
            border-top: 1px solid #eee
        }

        .role-row:hover {
            background: rgba(0, 0, 0, .02)
        }
    </style>
@endsection


@section('content')
    <div class="row">
        <div class="col-sm-12">
            <div class="page-title-box d-md-flex justify-content-md-between align-items-center">
                <h4 class="page-title">Administrar Roles y Permisos</h4>
                <ol class="breadcrumb mb-0">
                    <li class="breadcrumb-item"><a href="#">Seguridad</a></li>
                    <li class="breadcrumb-item active">Roles y permisos</li>
                </ol>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Lado izquierdo: Roles -->
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Roles</h5>
                    <div class="d-flex gap-2">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalCreateRole">
                            <i class="fas fa-plus me-1"></i>Nuevo
                        </button>
                    </div>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @forelse($roles as $r)
                            <div role="button" tabindex="0"
                                class="list-group-item list-group-item-action d-flex justify-content-between align-items-center role-row {{ isset($currentRole) && $currentRole && $currentRole->id === $r->id ? 'active' : '' }}"
                                data-role-id="{{ $r->id }}" data-role-name="{{ $r->name }}">
                                <div>
                                    <div class="fw-semibold">{{ $r->name }}</div>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <button type="button" class="btn btn-xs btn-soft-secondary" data-bs-toggle="modal"
                                        data-bs-target="#modalEditRole" data-role-id="{{ $r->id }}"
                                        data-role-name="{{ $r->name }}">
                                        <i class="fas fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('roles.eliminar', $r->id) }}"
                                        onsubmit="return confirm('Eliminar rol &quot;{{ $r->name }}&quot;?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-soft-danger"><i
                                                class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </div>
                        @empty
                            <div class="p-3 text-muted">Sin roles</div>
                        @endforelse
                    </div>
                </div>
                @if (method_exists($roles, 'links'))
                    <div class="card-footer">{{ $roles->withQueryString()->links() }}</div>
                @endif
            </div>
        </div>

        <!-- Lado derecho -->
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body" id="permContainer">
                    <div class="text-muted">Seleccione un rol para asignar permisos</div>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal: Crear rol -->
    <div class="modal fade" id="modalCreateRole" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Nuevo rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="POST" action="{{ route('roles.store') }}">
                    @csrf
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input type="text" name="name" class="form-control" placeholder="Ej: admin" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-soft-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Crear</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal: Editar rol -->
    <div class="modal fade" id="modalEditRole" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formEditRole" method="POST">
                    @csrf @method('PUT')
                    <div class="modal-body">
                        <div class="mb-3">
                            <label class="form-label">Nombre</label>
                            <input id="editRoleName" type="text" name="name" class="form-control" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-soft-secondary" data-bs-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@section('script')
    @vite(['resources/js/pages/file-upload.init.js', 'resources/js/DynamicSelect.js'])
    <script>
        (function() {
            const qs = (s, el = document) => el.querySelector(s);
            const qsa = (s, el = document) => Array.from(el.querySelectorAll(s));
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const permContainer = document.getElementById('permContainer');

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 2200,
                timerProgressBar: true
            });
            const ok = (msg = 'Operación exitosa') => Toast.fire({
                icon: 'success',
                title: msg
            });
            const fail = (msg = 'Error al procesar la solicitud') => Swal.fire({
                icon: 'error',
                title: 'Error',
                text: msg
            });
            const ask = async (msg = '¿Confirmar acción?') => {
                const r = await Swal.fire({
                    icon: 'question',
                    title: 'Confirmar',
                    text: msg,
                    showCancelButton: true,
                    confirmButtonText: 'Sí',
                    cancelButtonText: 'Cancelar'
                });
                return r.isConfirmed;
            };

            async function postForm(url, formEl, method = 'POST') {
                const fd = new FormData(formEl);
                if (method !== 'POST') fd.append('_method', method);
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrf,
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    },
                    body: fd,
                    credentials: 'same-origin'
                });
                const ct = res.headers.get('content-type') || '';
                const data = ct.includes('application/json') ? await res.json().catch(() => null) : null;
                if (!res.ok) throw new Error(data?.message || 'Error');
                return data ?? {};
            }

            // Crear
            const formCreate = document.querySelector('#modalCreateRole form');
            if (formCreate) formCreate.addEventListener('submit', async (e) => {
                e.preventDefault();
                try {
                    await postForm(formCreate.action, formCreate, 'POST');
                    ok('Rol creado');
                    location.reload();
                } catch (err) {
                    fail(err.message);
                }
            });

            // Editar
            const modalEdit = document.getElementById('modalEditRole');
            if (modalEdit) {
                modalEdit.addEventListener('show.bs.modal', function(event) {
                    const btn = event.relatedTarget;
                    const id = btn.getAttribute('data-role-id');
                    const name = btn.getAttribute('data-role-name');
                    const form = document.getElementById('formEditRole');
                    const input = document.getElementById('editRoleName');
                    form.action = '{{ url('roles') }}/' + id;
                    input.value = name;
                });
                const formEdit = qs('#formEditRole');
                if (formEdit) formEdit.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        await postForm(formEdit.action, formEdit, 'PUT');
                        ok('Rol actualizado');
                        location.reload();
                    } catch (err) {
                        fail(err.message);
                    }
                });
            }

            // Eliminar
            qsa('form').forEach(form => {
                const isDelete = form.querySelector('input[name="_method"][value="DELETE"]');
                if (!isDelete) return;
                form.addEventListener('click', e => e.stopPropagation());
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    const name = form.closest('.role-row')?.getAttribute('data-role-name') || 'rol';
                    if (!(await ask(`¿Eliminar ${name}?`))) return;
                    try {
                        await postForm(form.action, form, 'DELETE');
                        ok('Rol eliminado');
                        location.reload();
                    } catch (err) {
                        fail(err.message);
                    }
                });
            });

            // Selección de rol sin recarga
            function markActive(el) {
                qsa('.role-row').forEach(x => x.classList.remove('active'));
                el.classList.add('active');
            }

            async function loadRole(roleId) {
                const url = `{{ url('roles') }}/${roleId}/permissions/json`;
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json'
                    },
                    credentials: 'same-origin'
                });
                if (!res.ok) throw new Error('No se pudo cargar permisos');
                renderPerms(await res.json());
            }

            function renderPerms({
                role,
                permissions,
                assigned
            }) {
                const set = new Set(assigned);
                const items = permissions.map(p => `
                <label class="border rounded p-2 d-flex align-items-center gap-2 cursor-pointer perm-item"
                    data-name="${p.name.toLowerCase()}">
                <input type="checkbox" name="permissions[]" value="${p.id}" ${set.has(p.id)?'checked':''}>
                <span class="flex-grow-1">${p.name}</span>
                </label>`).join('');

                permContainer.innerHTML = `
                <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="mb-0">Permisos del rol</h6>
                    <small class="text-muted">Editando: ${role.name}</small>
                </div>
                <div class="d-flex gap-2 align-items-center">
                    <div class="input-group input-group-sm" style="width:260px">
                    <span class="input-group-text"><i class="fas fa-search"></i></span>
                    <input id="permSearch" type="text" class="form-control" placeholder="Buscar permiso...">
                    </div>
                    <button id="btnSelectAll" type="button" class="btn btn-sm btn-soft-primary">Marcar visibles</button>
                    <button id="btnUnselectAll" type="button" class="btn btn-sm btn-soft-secondary">Desmarcar visibles</button>
                </div>
                </div>

                <form id="formPerms" class="mt-3" method="POST" action="{{ url('roles') }}/${role.id}/permissions">
                    <input type="hidden" name="_method" value="PUT">
                    <div class="perm-grid" id="permGrid">${items}</div>
                    <div class="sticky-actions d-flex justify-content-between align-items-center mt-3">
                        <div class="text-muted small"><span id="countChecked">${set.size}</span> seleccionados</div>
                        <div><button type="submit" class="btn btn-primary">Guardar cambios</button></div>
                    </div>
                </form>`;
                wirePermForm();
            }

            function wirePermForm() {
                const grid = qs('#permGrid');
                const count = qs('#countChecked');
                const search = qs('#permSearch');

                function update() {
                    count.textContent = grid.querySelectorAll('input[type="checkbox"]:checked').length;
                }

                qs('#btnSelectAll').onclick = () => {
                    qsa('.perm-item', grid).forEach(it => {
                        if (it.style.display !== 'none') it.querySelector('input').checked = true;
                    });
                    update();
                };
                qs('#btnUnselectAll').onclick = () => {
                    qsa('.perm-item', grid).forEach(it => {
                        if (it.style.display !== 'none') it.querySelector('input').checked = false;
                    });
                    update();
                };
                grid.addEventListener('change', e => {
                    if (e.target.type === 'checkbox') update();
                });

                if (search) search.addEventListener('input', function() {
                    const term = this.value.trim().toLowerCase();
                    qsa('.perm-item', grid).forEach(it => {
                        it.style.display = it.dataset.name.includes(term) ? '' : 'none';
                    });
                });

                const form = qs('#formPerms');
                form.addEventListener('submit', async (e) => {
                    e.preventDefault();
                    try {
                        await postForm(form.action, form, 'PUT');
                        ok('Permisos guardados');
                    } catch (err) {
                        fail(err.message);
                    }
                });
            }

            // Click en filas de rol
            qsa('.role-row').forEach(row => {
                qsa('button', row).forEach(btn => btn.addEventListener('click', e => e.stopPropagation()));
                row.addEventListener('click', () => {
                    const id = row.getAttribute('data-role-id');
                    if (!id) return;
                    markActive(row);
                    loadRole(id).catch(err => fail(err.message));
                });
                row.addEventListener('keydown', (e) => {
                    if (e.key === 'Enter' || e.key === ' ') {
                        e.preventDefault();
                        row.click();
                    }
                });
            });

        })();
    </script>
@endsection
