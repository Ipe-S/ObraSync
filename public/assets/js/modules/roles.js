/**
 * SGR - Módulo: Gestión de Roles
 * 
 * Interfaz completa para:
 * - Listar roles con estadísticas (usuarios, permisos)
 * - Crear/Editar/Eliminar roles
 * - Activar/Desactivar roles
 * - Matriz de permisos interactiva (módulos × métodos HTTP)
 * - Asignar/remover usuarios a roles
 */

'use strict';

const SGR_Roles = {
    data: {
        roles: [],
        currentRoleId: null,
    },

    // ========================================================
    // INICIALIZACIÓN
    // ========================================================

    async init() {
        this.render();
        await this.loadData();
    },

    render() {
        const contentEl = document.getElementById('dynamic-content')
                       || document.getElementById('app-content');

        contentEl.innerHTML = `
            <div class="card">
                <div class="card-header">
                    <h3>Gestión de Roles</h3>
                    <button class="btn btn-primary" id="btn-nuevo-rol" ${SGR.hasPermission('/admin/roles', 'POST') ? '' : 'style="display:none"'}>+ Nuevo Rol</button>
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Rol</th>
                                    <th>Descripción</th>
                                    <th>Usuarios</th>
                                    <th>Permisos</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-roles">
                                <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Cargando roles...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Crear/Editar Rol -->
            <div class="modal-overlay" id="modal-rol">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="modal-rol-titulo">Nuevo Rol</h3>
                        <button class="modal-close" id="modal-rol-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="form-rol">
                            <input type="hidden" id="rol-id">
                            <div class="form-group">
                                <label for="rol-nombre">Nombre del Rol *</label>
                                <input type="text" id="rol-nombre" class="form-control" required
                                       placeholder="Ej: supervisor">
                            </div>
                            <div class="form-group">
                                <label for="rol-descripcion">Descripción</label>
                                <textarea id="rol-descripcion" class="form-control" rows="3"
                                          placeholder="Descripción del rol y sus responsabilidades..."></textarea>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-rol-cancelar">Cancelar</button>
                        <button class="btn btn-primary" id="btn-rol-guardar">Guardar</button>
                    </div>
                </div>
            </div>

            <!-- Modal Matriz de Permisos -->
            <div class="modal-overlay" id="modal-permisos">
                <div class="modal" style="max-width:750px;">
                    <div class="modal-header">
                        <h3 id="modal-permisos-titulo">Permisos</h3>
                        <button class="modal-close" id="modal-permisos-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body" style="max-height:60vh;overflow-y:auto;">
                        <div id="permisos-matrix-container">
                            <p style="text-align:center;color:var(--gray-400);">Cargando permisos...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-permisos-cerrar2">Cerrar</button>
                        <button class="btn btn-primary" id="btn-permisos-guardar">Guardar Permisos</button>
                    </div>
                </div>
            </div>

            <!-- Modal Usuarios del Rol -->
            <div class="modal-overlay" id="modal-usuarios-rol">
                <div class="modal" style="max-width:600px;">
                    <div class="modal-header">
                        <h3 id="modal-usuarios-rol-titulo">Usuarios del Rol</h3>
                        <button class="modal-close" id="modal-usuarios-rol-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body" style="max-height:60vh;overflow-y:auto;">
                        <div id="usuarios-rol-container">
                            <p style="text-align:center;color:var(--gray-400);">Cargando usuarios...</p>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-usuarios-rol-cerrar2">Cerrar</button>
                    </div>
                </div>
            </div>
        `;

        this.bindEvents();
    },

    bindEvents() {
        // CRUD Rol
        document.getElementById('btn-nuevo-rol').addEventListener('click', () => this.openRolModal());
        document.getElementById('modal-rol-cerrar').addEventListener('click', () => this.closeRolModal());
        document.getElementById('btn-rol-cancelar').addEventListener('click', () => this.closeRolModal());
        document.getElementById('btn-rol-guardar').addEventListener('click', () => this.saveRol());

        // Permisos
        document.getElementById('modal-permisos-cerrar').addEventListener('click', () => this.closePermisosModal());
        document.getElementById('btn-permisos-cerrar2').addEventListener('click', () => this.closePermisosModal());
        document.getElementById('btn-permisos-guardar').addEventListener('click', () => this.savePermisos());

        // Usuarios
        document.getElementById('modal-usuarios-rol-cerrar').addEventListener('click', () => this.closeUsuariosModal());
        document.getElementById('btn-usuarios-rol-cerrar2').addEventListener('click', () => this.closeUsuariosModal());

        // Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeRolModal();
                this.closePermisosModal();
                this.closeUsuariosModal();
            }
        });

        // Click fuera
        ['modal-rol', 'modal-permisos', 'modal-usuarios-rol'].forEach(id => {
            document.getElementById(id).addEventListener('click', (e) => {
                if (e.target.classList.contains('modal-overlay')) {
                    this.closeRolModal();
                    this.closePermisosModal();
                    this.closeUsuariosModal();
                }
            });
        });
    },

    // ========================================================
    // DATOS
    // ========================================================

    async loadData() {
        const result = await SGR.api('/api/admin/roles');
        if (result && result.success) {
            this.data.roles = result.data.roles;
            this.renderTable();
        } else {
            SGR.toast('Error al cargar roles.', 'error');
        }
    },

    renderTable() {
        const tbody = document.getElementById('tabla-roles');

        if (!this.data.roles.length) {
            tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">No hay roles registrados.</td></tr>`;
            return;
        }

        tbody.innerHTML = this.data.roles.map(rol => {
            const estadoBadge = rol.activo
                ? '<span class="badge badge-success">Activo</span>'
                : '<span class="badge badge-danger">Inactivo</span>';

            return `
                <tr data-id="${rol.id}">
                    <td><strong style="text-transform:capitalize;">${this.esc(rol.nombre)}</strong></td>
                    <td>${this.esc(rol.descripcion) || '<span style="color:var(--gray-400)">—</span>'}</td>
                    <td style="text-align:center;">
                        <span class="badge badge-info" style="cursor:pointer;" onclick="SGR_Roles.openUsuariosModal('${rol.id}')" title="Ver usuarios">
                            ${rol.total_usuarios} usuarios
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <span class="badge badge-warning" style="cursor:pointer;" onclick="SGR_Roles.openPermisosModal('${rol.id}')" title="Configurar permisos">
                            ${rol.total_permisos} permisos
                        </span>
                    </td>
                    <td>${estadoBadge}</td>
                    <td class="actions-cell">
                        ${SGR.permBtn('/admin/roles', 'PUT', `<button class="btn btn-sm btn-primary btn-icon" onclick="SGR_Roles.editRol('${rol.id}')" title="Editar">✎</button>`)}
                        ${SGR.permBtn('/admin/roles', 'PUT', `<button class="btn btn-sm btn-icon" style="background:var(--warning);color:white;" onclick="SGR_Roles.openPermisosModal('${rol.id}')" title="Permisos">🛡</button>`)}
                        <button class="btn btn-sm btn-icon" style="background:var(--gray-500);color:white;" onclick="SGR_Roles.openUsuariosModal('${rol.id}')" title="Usuarios">👤</button>
                        ${SGR.permBtn('/admin/roles', 'PATCH', `<button class="btn btn-sm btn-icon ${rol.activo ? '' : 'btn-success'}" style="${rol.activo ? 'background:var(--gray-400);color:white;' : ''}" onclick="SGR_Roles.toggleRol('${rol.id}')" title="${rol.activo ? 'Desactivar' : 'Activar'}">${rol.activo ? '⏸' : '▶'}</button>`)}
                        ${SGR.permBtn('/admin/roles', 'DELETE', `<button class="btn btn-sm btn-danger btn-icon" onclick="SGR_Roles.removeRol('${rol.id}')" title="Eliminar">✕</button>`)}
                    </td>
                </tr>
            `;
        }).join('');
    },

    // ========================================================
    // CRUD MODAL
    // ========================================================

    openRolModal(rol = null) {
        const modal = document.getElementById('modal-rol');
        const titulo = document.getElementById('modal-rol-titulo');

        if (rol) {
            titulo.textContent = 'Editar Rol';
            document.getElementById('rol-id').value = rol.id;
            document.getElementById('rol-nombre').value = rol.nombre;
            document.getElementById('rol-descripcion').value = rol.descripcion || '';
        } else {
            titulo.textContent = 'Nuevo Rol';
            document.getElementById('form-rol').reset();
            document.getElementById('rol-id').value = '';
        }

        modal.classList.add('active');
        document.getElementById('rol-nombre').focus();
    },

    closeRolModal() {
        document.getElementById('modal-rol').classList.remove('active');
    },

    async saveRol() {
        const id = document.getElementById('rol-id').value;
        const data = {
            nombre:      document.getElementById('rol-nombre').value.trim(),
            descripcion: document.getElementById('rol-descripcion').value.trim() || null,
        };

        if (!data.nombre) {
            SGR.toast('El nombre del rol es obligatorio.', 'warning');
            return;
        }

        let result;
        if (id) {
            data.id = id;
            result = await SGR.api('/api/admin/roles', { method: 'PUT', body: data });
        } else {
            result = await SGR.api('/api/admin/roles', { method: 'POST', body: data });
        }

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closeRolModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al guardar rol.', 'error');
        }
    },

    editRol(id) {
        const rol = this.data.roles.find(r => r.id === id);
        if (rol) this.openRolModal(rol);
    },

    async toggleRol(id) {
        const result = await SGR.api('/api/admin/roles', { method: 'PATCH', body: { id } });
        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error.', 'error');
        }
    },

    async removeRol(id) {
        const rol = this.data.roles.find(r => r.id === id);
        if (!rol) return;

        const msg = rol.total_usuarios > 0
            ? `¿Eliminar rol "${rol.nombre}"?\n\nATENCIÓN: Tiene ${rol.total_usuarios} usuario(s) asignado(s). Se les removerá este rol.`
            : `¿Eliminar rol "${rol.nombre}"?`;

        if (!confirm(msg)) return;

        const result = await SGR.api('/api/admin/roles', { method: 'DELETE', body: { id } });
        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al eliminar.', 'error');
        }
    },

    // ========================================================
    // MATRIZ DE PERMISOS
    // ========================================================

    async openPermisosModal(roleId) {
        this.data.currentRoleId = roleId;
        const rol = this.data.roles.find(r => r.id === roleId);

        document.getElementById('modal-permisos-titulo').textContent = `Permisos: ${rol?.nombre || ''}`;
        document.getElementById('modal-permisos').classList.add('active');
        document.getElementById('permisos-matrix-container').innerHTML = '<p style="text-align:center;color:var(--gray-400);">Cargando...</p>';

        const result = await SGR.api(`/api/admin/roles/permisos?id=${roleId}`);
        if (result && result.success) {
            this.renderPermissionsMatrix(result.data.matrix);
        } else {
            document.getElementById('permisos-matrix-container').innerHTML = '<p style="color:var(--danger);">Error al cargar permisos.</p>';
        }
    },

    closePermisosModal() {
        document.getElementById('modal-permisos').classList.remove('active');
        this.data.currentRoleId = null;
    },

    renderPermissionsMatrix(matrix) {
        const container = document.getElementById('permisos-matrix-container');

        if (!matrix.length) {
            container.innerHTML = '<p style="text-align:center;color:var(--gray-400);">No hay módulos con permisos configurados.</p>';
            return;
        }

        const methods = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
        const methodLabels = {
            GET: 'Ver',
            POST: 'Crear',
            PUT: 'Editar',
            PATCH: 'Cambiar',
            DELETE: 'Eliminar',
        };

        let html = `
            <table class="permissions-table">
                <thead>
                    <tr>
                        <th>Módulo</th>
                        ${methods.map(m => `<th class="method-col method-${m.toLowerCase()}" title="${m}">${methodLabels[m]}</th>`).join('')}
                    </tr>
                </thead>
                <tbody>
        `;

        matrix.forEach(mod => {
            html += `<tr>`;
            html += `<td class="module-cell">
                        <strong>${this.esc(mod.modulo_nombre)}</strong>
                        <small>${this.esc(mod.modulo_ruta)}</small>
                     </td>`;

            methods.forEach(method => {
                const permiso = mod.permisos.find(p => p.metodo_http === method);
                if (permiso) {
                    const checked = permiso.asignado ? 'checked' : '';
                    html += `<td class="method-col">
                        <label class="permission-check">
                            <input type="checkbox" ${checked}
                                   data-permiso-id="${permiso.permiso_id}"
                                   data-modulo="${mod.modulo_nombre}"
                                   data-metodo="${method}"
                                   title="${permiso.descripcion || method}">
                            <span class="checkmark"></span>
                        </label>
                    </td>`;
                } else {
                    html += `<td class="method-col"><span class="no-permission">—</span></td>`;
                }
            });

            html += `</tr>`;
        });

        html += `</tbody></table>`;

        // Acciones rápidas
        html += `
            <div class="permissions-actions">
                <button class="btn btn-sm" onclick="SGR_Roles.selectAllPermisos(true)">Seleccionar todos</button>
                <button class="btn btn-sm" onclick="SGR_Roles.selectAllPermisos(false)">Deseleccionar todos</button>
            </div>
        `;

        container.innerHTML = html;
    },

    selectAllPermisos(checked) {
        const checkboxes = document.querySelectorAll('#permisos-matrix-container input[type="checkbox"]');
        checkboxes.forEach(cb => cb.checked = checked);
    },

    async savePermisos() {
        const roleId = this.data.currentRoleId;
        if (!roleId) return;

        const checkboxes = document.querySelectorAll('#permisos-matrix-container input[type="checkbox"]:checked');
        const permisos = Array.from(checkboxes).map(cb => cb.dataset.permisoId);

        const result = await SGR.api('/api/admin/roles/permisos', {
            method: 'POST',
            body: { id: roleId, permisos },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closePermisosModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al guardar permisos.', 'error');
        }
    },

    // ========================================================
    // USUARIOS DEL ROL
    // ========================================================

    async openUsuariosModal(roleId) {
        this.data.currentRoleId = roleId;
        const rol = this.data.roles.find(r => r.id === roleId);

        document.getElementById('modal-usuarios-rol-titulo').textContent = `Usuarios: ${rol?.nombre || ''}`;
        document.getElementById('modal-usuarios-rol').classList.add('active');
        document.getElementById('usuarios-rol-container').innerHTML = '<p style="text-align:center;color:var(--gray-400);">Cargando...</p>';

        const result = await SGR.api(`/api/admin/roles/usuarios?id=${roleId}`);
        if (result && result.success) {
            this.renderUsuariosRol(result.data);
        } else {
            document.getElementById('usuarios-rol-container').innerHTML = '<p style="color:var(--danger);">Error al cargar usuarios.</p>';
        }
    },

    closeUsuariosModal() {
        document.getElementById('modal-usuarios-rol').classList.remove('active');
        this.data.currentRoleId = null;
    },

    renderUsuariosRol(data) {
        const container = document.getElementById('usuarios-rol-container');
        const { asignados, disponibles } = data;

        let html = '';

        // Selector para agregar usuario
        if (disponibles.length > 0) {
            html += `
                <div class="add-user-section">
                    <label>Agregar usuario al rol:</label>
                    <div style="display:flex;gap:8px;">
                        <select id="select-usuario-disponible" class="form-control" style="flex:1;">
                            <option value="">— Seleccionar usuario —</option>
                            ${disponibles.map(u => `<option value="${u.id}">${this.esc(u.nombres || '')} ${this.esc(u.apellidos || '')} (${u.email})</option>`).join('')}
                        </select>
                        <button class="btn btn-primary btn-sm" onclick="SGR_Roles.assignUserToRole()">Agregar</button>
                    </div>
                </div>
            `;
        }

        // Lista de usuarios asignados
        if (asignados.length > 0) {
            html += `<div class="assigned-users-list">
                <h4 style="margin:16px 0 8px;font-size:0.9rem;color:var(--gray-600);">Usuarios asignados (${asignados.length})</h4>`;

            asignados.forEach(u => {
                const nombre = `${u.nombres || ''} ${u.apellidos || ''}`.trim() || u.email;
                const estadoClass = u.activo ? 'badge-success' : 'badge-danger';
                const estadoText = u.activo ? 'Activo' : 'Bloqueado';

                html += `
                    <div class="user-row">
                        <div class="user-row-info">
                            <span class="user-row-name">${this.esc(nombre)}</span>
                            <span class="user-row-email">${this.esc(u.email)}</span>
                        </div>
                        <span class="badge ${estadoClass}" style="font-size:0.7rem;">${estadoText}</span>
                        <button class="btn btn-sm btn-danger btn-icon" onclick="SGR_Roles.removeUserFromRole('${u.id}')" title="Remover del rol">✕</button>
                    </div>
                `;
            });

            html += `</div>`;
        } else {
            html += `<p style="text-align:center;color:var(--gray-400);margin-top:16px;">No hay usuarios asignados a este rol.</p>`;
        }

        container.innerHTML = html;
    },

    async assignUserToRole() {
        const roleId = this.data.currentRoleId;
        const select = document.getElementById('select-usuario-disponible');
        const userId = select?.value;

        if (!userId) {
            SGR.toast('Seleccione un usuario.', 'warning');
            return;
        }

        const result = await SGR.api('/api/admin/roles/usuarios', {
            method: 'POST',
            body: { rol_id: roleId, usuario_id: userId },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.openUsuariosModal(roleId); // Recargar
            await this.loadData(); // Actualizar conteo
        } else {
            SGR.toast(result?.message || 'Error.', 'error');
        }
    },

    async removeUserFromRole(userId) {
        const roleId = this.data.currentRoleId;

        if (!confirm('¿Remover este usuario del rol?')) return;

        const result = await SGR.api('/api/admin/roles/usuarios', {
            method: 'DELETE',
            body: { rol_id: roleId, usuario_id: userId },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.openUsuariosModal(roleId); // Recargar
            await this.loadData(); // Actualizar conteo
        } else {
            SGR.toast(result?.message || 'Error.', 'error');
        }
    },

    // ========================================================
    // UTIL
    // ========================================================

    esc(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },
};
