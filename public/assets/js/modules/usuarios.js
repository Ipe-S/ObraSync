/**
 * SGR - Módulo: Gestión de Usuarios
 * 
 * Interfaz completa para:
 * - Listar usuarios con sus roles
 * - Crear nuevos usuarios con asignación de roles
 * - Editar datos personales y credenciales
 * - Bloquear/Desbloquear usuarios (toggle activo)
 * - Eliminar usuarios
 * - Asignar/revocar roles a usuarios existentes
 */

'use strict';

const SGR_Usuarios = {
    data: {
        usuarios: [],
        roles: [],
    },

    /**
     * Inicializar módulo
     */
    async init() {
        this.render();
        await this.loadData();
    },

    /**
     * Renderizar estructura base
     */
    render() {
        const contentEl = document.getElementById('dynamic-content')
                       || document.getElementById('app-content');

        contentEl.innerHTML = `
            <div class="card">
                <div class="card-header">
                    <h3>Gestión de Usuarios</h3>
                    ${SGR.hasPermission('/admin/usuarios', 'POST') ? '<button class="btn btn-primary" id="btn-nuevo-usuario">+ Nuevo Usuario</button>' : ''}
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Usuario</th>
                                    <th>Email</th>
                                    <th>Roles</th>
                                    <th>Estado</th>
                                    <th>Creado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-usuarios">
                                <tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">Cargando usuarios...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal Crear/Editar Usuario -->
            <div class="modal-overlay" id="modal-usuario">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="modal-usuario-titulo">Nuevo Usuario</h3>
                        <button class="modal-close" id="modal-usuario-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="form-usuario">
                            <input type="hidden" id="usr-id">
                            <div class="form-group">
                                <label for="usr-nombres">Nombres *</label>
                                <input type="text" id="usr-nombres" class="form-control" required
                                       placeholder="Ej: Juan Carlos">
                            </div>
                            <div class="form-group">
                                <label for="usr-apellidos">Apellidos *</label>
                                <input type="text" id="usr-apellidos" class="form-control" required
                                       placeholder="Ej: Pérez López">
                            </div>
                            <div class="form-group">
                                <label for="usr-email">Correo electrónico *</label>
                                <input type="email" id="usr-email" class="form-control" required
                                       placeholder="Ej: juan.perez@empresa.com">
                            </div>
                            <div class="form-group">
                                <label for="usr-password">Contraseña <span id="pwd-hint">(mín. 6 caracteres) *</span></label>
                                <input type="password" id="usr-password" class="form-control"
                                       placeholder="••••••••" autocomplete="new-password">
                            </div>
                            <div class="form-group">
                                <label for="usr-telefono">Teléfono</label>
                                <input type="tel" id="usr-telefono" class="form-control"
                                       placeholder="Ej: +56 9 1234 5678">
                            </div>
                            <div class="form-group">
                                <label>Roles</label>
                                <div id="usr-roles-checkboxes" class="roles-checkboxes">
                                    <!-- Se llena dinámicamente -->
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-usuario-cancelar">Cancelar</button>
                        <button class="btn btn-primary" id="btn-usuario-guardar">Guardar</button>
                    </div>
                </div>
            </div>

            <!-- Modal Asignar Roles -->
            <div class="modal-overlay" id="modal-roles">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="modal-roles-titulo">Asignar Roles</h3>
                        <button class="modal-close" id="modal-roles-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p id="roles-usuario-nombre" style="margin-bottom:16px;color:var(--gray-600);"></p>
                        <input type="hidden" id="roles-usuario-id">
                        <div id="roles-checkboxes-list" class="roles-checkboxes">
                            <!-- Se llena dinámicamente -->
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-roles-cancelar">Cancelar</button>
                        <button class="btn btn-primary" id="btn-roles-guardar">Guardar Roles</button>
                    </div>
                </div>
            </div>

            <!-- Modal resultado: contraseña temporal generada -->
            <div class="modal-overlay" id="modal-temp-password">
                <div class="modal">
                    <div class="modal-header">
                        <h3>Contraseña temporal generada</h3>
                        <button class="modal-close" id="modal-temp-password-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <p id="temp-password-usuario" style="margin-bottom:12px;color:var(--gray-600);"></p>
                        <div style="display:flex;gap:8px;align-items:center;">
                            <code id="temp-password-valor" style="flex:1;font-size:1.1rem;font-weight:600;padding:10px 14px;background:var(--gray-50);border:1px solid var(--gray-200);border-radius:var(--radius);letter-spacing:0.5px;"></code>
                            <button class="btn btn-sm" id="btn-temp-password-copiar" title="Copiar">📋</button>
                        </div>
                        <p style="margin-top:14px;color:var(--warning);font-size:0.85rem;">
                            ⚠ Esta contraseña no se vuelve a mostrar. Comunicásela al usuario por fuera del sistema
                            (teléfono, chat, en persona) — deberá cambiarla en su próximo inicio de sesión.
                        </p>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-primary" id="btn-temp-password-listo">Listo</button>
                    </div>
                </div>
            </div>
        `;

        this.bindEvents();
    },

    /**
     * Vincular eventos
     */
    bindEvents() {
        // Nuevo usuario
        const btnNuevo = document.getElementById('btn-nuevo-usuario');
        if (btnNuevo) btnNuevo.addEventListener('click', () => this.openUserModal());

        // Modal usuario
        document.getElementById('modal-usuario-cerrar').addEventListener('click', () => this.closeUserModal());
        document.getElementById('btn-usuario-cancelar').addEventListener('click', () => this.closeUserModal());
        document.getElementById('btn-usuario-guardar').addEventListener('click', () => this.saveUser());

        // Modal roles
        document.getElementById('modal-roles-cerrar').addEventListener('click', () => this.closeRolesModal());
        document.getElementById('btn-roles-cancelar').addEventListener('click', () => this.closeRolesModal());
        document.getElementById('btn-roles-guardar').addEventListener('click', () => this.saveRoles());

        // Modal contraseña temporal
        document.getElementById('modal-temp-password-cerrar').addEventListener('click', () => this.closeTempPasswordModal());
        document.getElementById('btn-temp-password-listo').addEventListener('click', () => this.closeTempPasswordModal());
        document.getElementById('btn-temp-password-copiar').addEventListener('click', () => {
            const valor = document.getElementById('temp-password-valor').textContent;
            navigator.clipboard?.writeText(valor).then(() => SGR.toast('Contraseña copiada al portapapeles.', 'success'))
                .catch(() => SGR.toast('No se pudo copiar automáticamente. Seleccionala manualmente.', 'warning'));
        });

        // Cerrar modales con Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeUserModal();
                this.closeRolesModal();
            }
        });

        // Cerrar al click fuera
        document.getElementById('modal-usuario').addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) this.closeUserModal();
        });
        document.getElementById('modal-roles').addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) this.closeRolesModal();
        });
    },

    /**
     * Cargar datos del servidor
     */
    async loadData() {
        const result = await SGR.api('/api/admin/usuarios');

        if (result && result.success) {
            this.data.usuarios = result.data.usuarios;
            this.data.roles = result.data.roles;
            this.renderTable();
        } else {
            SGR.toast('Error al cargar usuarios.', 'error');
        }
    },

    /**
     * Renderizar tabla de usuarios
     */
    renderTable() {
        const tbody = document.getElementById('tabla-usuarios');

        if (!this.data.usuarios.length) {
            tbody.innerHTML = `<tr><td colspan="6" style="text-align:center;padding:40px;color:var(--gray-400);">No hay usuarios registrados.</td></tr>`;
            return;
        }

        tbody.innerHTML = this.data.usuarios.map(usr => {
            const nombre = `${this.escapeHtml(usr.nombres || '')} ${this.escapeHtml(usr.apellidos || '')}`.trim() || 'Sin nombre';
            const rolesBadges = (usr.roles || []).map(r =>
                `<span class="badge badge-info">${this.escapeHtml(r.nombre)}</span>`
            ).join(' ') || '<span style="color:var(--gray-400)">Sin rol</span>';

            const estadoBadge = usr.activo
                ? '<span class="badge badge-success">Activo</span>'
                : '<span class="badge badge-danger">Bloqueado</span>';

            const fechaCreado = new Date(usr.creado_en).toLocaleDateString('es-CL');

            return `
                <tr data-id="${usr.id}">
                    <td>
                        <div class="user-cell">
                            <span class="user-cell-name">${nombre}</span>
                        </div>
                    </td>
                    <td><code>${this.escapeHtml(usr.email)}</code></td>
                    <td>${rolesBadges}</td>
                    <td>${estadoBadge}</td>
                    <td>${fechaCreado}</td>
                    <td class="actions-cell">
                        ${SGR.permBtn('/admin/usuarios', 'PUT', `<button class="btn btn-sm btn-primary btn-icon" onclick="SGR_Usuarios.edit('${usr.id}')" title="Editar">✎</button>`)}
                        ${SGR.permBtn('/admin/usuarios', 'POST', `<button class="btn btn-sm btn-icon" style="background:var(--warning);color:white;" onclick="SGR_Usuarios.openRolesModal('${usr.id}')" title="Asignar Roles">🔑</button>`)}
                        ${SGR.permBtn('/admin/usuarios', 'POST', `<button class="btn btn-sm btn-icon" style="background:var(--gray-700);color:white;" onclick="SGR_Usuarios.confirmResetPassword('${usr.id}', '${nombre.replace(/'/g, "\\'")}')" title="Restablecer contraseña">🔁</button>`)}
                        ${SGR.permBtn('/admin/usuarios', 'PATCH', `<button class="btn btn-sm btn-icon ${usr.activo ? '' : 'btn-success'}" style="${usr.activo ? 'background:var(--gray-500);color:white;' : ''}" onclick="SGR_Usuarios.toggleBlock('${usr.id}')" title="${usr.activo ? 'Bloquear' : 'Desbloquear'}">${usr.activo ? '🔒' : '🔓'}</button>`)}
                        ${SGR.permBtn('/admin/usuarios', 'DELETE', `<button class="btn btn-sm btn-danger btn-icon" onclick="SGR_Usuarios.remove('${usr.id}')" title="Eliminar">✕</button>`)}
                    </td>
                </tr>
            `;
        }).join('');
    },

    // ========================================================
    // MODAL CREAR/EDITAR USUARIO
    // ========================================================

    openUserModal(usuario = null) {
        const modal = document.getElementById('modal-usuario');
        const titulo = document.getElementById('modal-usuario-titulo');
        const pwdHint = document.getElementById('pwd-hint');

        // Llenar checkboxes de roles
        this.renderRolesCheckboxes('usr-roles-checkboxes', usuario?.roles || []);

        if (usuario) {
            titulo.textContent = 'Editar Usuario';
            pwdHint.textContent = '(dejar vacío para no cambiar)';
            document.getElementById('usr-id').value = usuario.id;
            document.getElementById('usr-nombres').value = usuario.nombres || '';
            document.getElementById('usr-apellidos').value = usuario.apellidos || '';
            document.getElementById('usr-email').value = usuario.email || '';
            document.getElementById('usr-password').value = '';
            document.getElementById('usr-password').removeAttribute('required');
            document.getElementById('usr-telefono').value = usuario.telefono || '';
        } else {
            titulo.textContent = 'Nuevo Usuario';
            pwdHint.textContent = '(mín. 6 caracteres) *';
            document.getElementById('form-usuario').reset();
            document.getElementById('usr-id').value = '';
            document.getElementById('usr-password').setAttribute('required', 'required');
        }

        modal.classList.add('active');
        document.getElementById('usr-nombres').focus();
    },

    closeUserModal() {
        document.getElementById('modal-usuario').classList.remove('active');
    },

    /**
     * Guardar usuario (crear o actualizar)
     */
    async saveUser() {
        const id = document.getElementById('usr-id').value;
        const data = {
            nombres:   document.getElementById('usr-nombres').value.trim(),
            apellidos: document.getElementById('usr-apellidos').value.trim(),
            email:     document.getElementById('usr-email').value.trim(),
            password:  document.getElementById('usr-password').value,
            telefono:  document.getElementById('usr-telefono').value.trim() || null,
            roles:     this.getSelectedRoles('usr-roles-checkboxes'),
        };

        // Validación cliente
        if (!data.nombres || !data.apellidos || !data.email) {
            SGR.toast('Nombres, apellidos y email son obligatorios.', 'warning');
            return;
        }

        if (!id && !data.password) {
            SGR.toast('La contraseña es obligatoria para nuevos usuarios.', 'warning');
            return;
        }

        if (data.password && data.password.length < 6) {
            SGR.toast('La contraseña debe tener al menos 6 caracteres.', 'warning');
            return;
        }

        // Limpiar password vacío en edición
        if (!data.password) {
            delete data.password;
        }

        let result;

        if (id) {
            data.id = id;
            result = await SGR.api('/api/admin/usuarios', { method: 'PUT', body: data });
        } else {
            result = await SGR.api('/api/admin/usuarios', { method: 'POST', body: data });
        }

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closeUserModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al guardar usuario.', 'error');
        }
    },

    /**
     * Abrir modal para editar usuario
     */
    edit(id) {
        const usuario = this.data.usuarios.find(u => u.id === id);
        if (usuario) {
            this.openUserModal(usuario);
        }
    },

    // ========================================================
    // BLOQUEAR / DESBLOQUEAR
    // ========================================================

    async toggleBlock(id) {
        const usuario = this.data.usuarios.find(u => u.id === id);
        if (!usuario) return;

        const nombre = `${usuario.nombres} ${usuario.apellidos}`;
        const accion = usuario.activo ? 'bloquear' : 'desbloquear';

        if (!confirm(`¿Desea ${accion} al usuario "${nombre}"?`)) {
            return;
        }

        const result = await SGR.api('/api/admin/usuarios', {
            method: 'PATCH',
            body: { id },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al cambiar estado.', 'error');
        }
    },

    // ========================================================
    // RESTABLECER CONTRASEÑA (asistido por admin, sin correo)
    // ========================================================

    async confirmResetPassword(id, nombre) {
        if (!confirm(`¿Restablecer la contraseña de "${nombre}"?\n\nSe generará una contraseña temporal nueva; la actual dejará de funcionar de inmediato.`)) {
            return;
        }

        const result = await SGR.api('/api/admin/usuarios/reset-password', {
            method: 'POST',
            body: { id },
        });

        if (result && result.success) {
            this.showTempPasswordModal(nombre, result.data.passwordTemporal);
        } else {
            SGR.toast(result?.message || 'Error al restablecer la contraseña.', 'error');
        }
    },

    showTempPasswordModal(nombre, passwordTemporal) {
        document.getElementById('temp-password-usuario').textContent = `Usuario: ${nombre}`;
        document.getElementById('temp-password-valor').textContent = passwordTemporal;
        document.getElementById('modal-temp-password').classList.add('active');
    },

    closeTempPasswordModal() {
        document.getElementById('modal-temp-password').classList.remove('active');
        document.getElementById('temp-password-valor').textContent = '';
    },

    // ========================================================
    // ELIMINAR
    // ========================================================

    async remove(id) {
        const usuario = this.data.usuarios.find(u => u.id === id);
        if (!usuario) return;

        const nombre = `${usuario.nombres} ${usuario.apellidos}`;

        if (!confirm(`¿Eliminar al usuario "${nombre}"?\n\nEsta acción no se puede deshacer. Se eliminarán todos sus datos y roles asociados.`)) {
            return;
        }

        const result = await SGR.api('/api/admin/usuarios', {
            method: 'DELETE',
            body: { id },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al eliminar usuario.', 'error');
        }
    },

    // ========================================================
    // MODAL ASIGNAR ROLES
    // ========================================================

    openRolesModal(id) {
        const usuario = this.data.usuarios.find(u => u.id === id);
        if (!usuario) return;

        const modal = document.getElementById('modal-roles');
        const titulo = document.getElementById('modal-roles-titulo');
        const nombre = document.getElementById('roles-usuario-nombre');

        titulo.textContent = 'Asignar Roles';
        nombre.textContent = `Usuario: ${usuario.nombres} ${usuario.apellidos} (${usuario.email})`;
        document.getElementById('roles-usuario-id').value = id;

        // Renderizar checkboxes con roles actuales marcados
        this.renderRolesCheckboxes('roles-checkboxes-list', usuario.roles || []);

        modal.classList.add('active');
    },

    closeRolesModal() {
        document.getElementById('modal-roles').classList.remove('active');
    },

    /**
     * Guardar roles del usuario
     */
    async saveRoles() {
        const userId = document.getElementById('roles-usuario-id').value;
        const roles = this.getSelectedRoles('roles-checkboxes-list');

        const result = await SGR.api('/api/admin/usuarios/roles', {
            method: 'POST',
            body: { id: userId, roles },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closeRolesModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al actualizar roles.', 'error');
        }
    },

    // ========================================================
    // UTILIDADES DE ROLES
    // ========================================================

    /**
     * Renderizar checkboxes de roles en un contenedor
     */
    renderRolesCheckboxes(containerId, selectedRoles = []) {
        const container = document.getElementById(containerId);
        const selectedIds = selectedRoles.map(r => r.id);

        container.innerHTML = this.data.roles.map(rol => `
            <label class="role-checkbox">
                <input type="checkbox" value="${rol.id}" 
                       ${selectedIds.includes(rol.id) ? 'checked' : ''}>
                <span class="role-checkbox-label">
                    <strong>${this.escapeHtml(rol.nombre)}</strong>
                    ${rol.descripcion ? `<small>${this.escapeHtml(rol.descripcion)}</small>` : ''}
                </span>
            </label>
        `).join('');
    },

    /**
     * Obtener IDs de roles seleccionados en un contenedor
     */
    getSelectedRoles(containerId) {
        const container = document.getElementById(containerId);
        const checkboxes = container.querySelectorAll('input[type="checkbox"]:checked');
        return Array.from(checkboxes).map(cb => cb.value);
    },

    /**
     * Escapar HTML para prevenir XSS
     */
    escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },
};
