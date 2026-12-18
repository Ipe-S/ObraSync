/**
 * SGR - Módulo: Gestor de Módulos (Switchboard)
 * 
 * Interfaz para:
 * - Listar todos los módulos/rutas en tabla jerárquica
 * - Habilitar/Deshabilitar módulos con toggle switch
 * - Crear nuevos módulos
 * - Editar módulos existentes
 * - Eliminar módulos
 */

'use strict';

const SGR_Modulos = {
    data: {
        modulos: [],
        padres: [],
        bloques: [],
    },

    /**
     * Inicializar módulo
     */
    async init() {
        this.render();
        await this.loadData();
    },

    /**
     * Renderizar estructura base del módulo
     */
    render() {
        const contentEl = document.getElementById('dynamic-content')
                       || document.getElementById('app-content');

        contentEl.innerHTML = `
            <div class="card">
                <div class="card-header">
                    <h3>Bloques del Menú</h3>
                    ${SGR.hasPermission('/admin/modulos', 'POST') ? '<button class="btn btn-primary" id="btn-nuevo-bloque">+ Nuevo Bloque</button>' : ''}
                </div>
                <div class="card-body">
                    <p style="color:var(--gray-500);font-size:0.85rem;margin:-4px 0 12px;">
                        Agrupan los módulos raíz del menú lateral en secciones (por ejemplo, para separar
                        procesos que trabajan contra distintos orígenes de base de datos). Un módulo sin
                        bloque asignado se muestra sin separador.
                    </p>
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Bloque</th>
                                    <th>Orden</th>
                                    <th>Módulos asignados</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-bloques">
                                <tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">Cargando bloques...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Gestor de Módulos</h3>
                    ${SGR.hasPermission('/admin/modulos', 'POST') ? '<button class="btn btn-primary" id="btn-nuevo-modulo">+ Nuevo Módulo</button>' : ''}
                </div>
                <div class="card-body">
                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Módulo</th>
                                    <th>Bloque</th>
                                    <th>Ruta</th>
                                    <th>Endpoint</th>
                                    <th>Orden</th>
                                    <th>Estado</th>
                                    <th>Acciones</th>
                                </tr>
                            </thead>
                            <tbody id="tabla-modulos">
                                <tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-400);">Cargando módulos...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Modal crear/editar módulo -->
            <div class="modal-overlay" id="modal-modulo">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="modal-titulo">Nuevo Módulo</h3>
                        <button class="modal-close" id="modal-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="form-modulo">
                            <input type="hidden" id="mod-id">
                            <div class="form-group">
                                <label for="mod-nombre">Nombre *</label>
                                <input type="text" id="mod-nombre" class="form-control" required
                                       placeholder="Ej: Gestión de Inventarios">
                            </div>
                            <div class="form-group">
                                <label for="mod-ruta">Ruta *</label>
                                <input type="text" id="mod-ruta" class="form-control" required
                                       placeholder="Ej: /inventarios">
                            </div>
                            <div class="form-group">
                                <label for="mod-endpoint">Endpoint API</label>
                                <input type="text" id="mod-endpoint" class="form-control"
                                       placeholder="Ej: /api/inventarios">
                            </div>
                            <div class="form-group">
                                <label for="mod-icono">Icono</label>
                                <input type="text" id="mod-icono" class="form-control"
                                       placeholder="Ej: box">
                            </div>
                            <div class="form-group">
                                <label for="mod-padre">Módulo Padre</label>
                                <select id="mod-padre" class="form-control">
                                    <option value="">— Ninguno (Raíz) —</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="mod-bloque">Bloque del menú</label>
                                <select id="mod-bloque" class="form-control">
                                    <option value="">— Sin bloque —</option>
                                </select>
                                <small style="color:var(--gray-500);">Solo aplica a módulos raíz (sin padre).</small>
                            </div>
                            <div class="form-group">
                                <label for="mod-orden">Orden</label>
                                <input type="number" id="mod-orden" class="form-control" value="0" min="0">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-cancelar">Cancelar</button>
                        <button class="btn btn-primary" id="btn-guardar">Guardar</button>
                    </div>
                </div>
            </div>

            <!-- Modal crear/editar bloque -->
            <div class="modal-overlay" id="modal-bloque">
                <div class="modal">
                    <div class="modal-header">
                        <h3 id="modal-bloque-titulo">Nuevo Bloque</h3>
                        <button class="modal-close" id="modal-bloque-cerrar" aria-label="Cerrar">&times;</button>
                    </div>
                    <div class="modal-body">
                        <form id="form-bloque">
                            <input type="hidden" id="bloque-id">
                            <div class="form-group">
                                <label for="bloque-nombre">Nombre *</label>
                                <input type="text" id="bloque-nombre" class="form-control" required
                                       placeholder="Ej: Sistema Escritorio">
                            </div>
                            <div class="form-group">
                                <label for="bloque-orden">Orden</label>
                                <input type="number" id="bloque-orden" class="form-control" value="0" min="0">
                            </div>
                        </form>
                    </div>
                    <div class="modal-footer">
                        <button class="btn" id="btn-bloque-cancelar">Cancelar</button>
                        <button class="btn btn-primary" id="btn-bloque-guardar">Guardar</button>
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
        // Nuevo módulo
        const btnNuevo = document.getElementById('btn-nuevo-modulo');
        if (btnNuevo) btnNuevo.addEventListener('click', () => this.openModal());

        // Modal módulo
        document.getElementById('modal-cerrar').addEventListener('click', () => this.closeModal());
        document.getElementById('btn-cancelar').addEventListener('click', () => this.closeModal());
        document.getElementById('btn-guardar').addEventListener('click', () => this.save());

        document.getElementById('modal-modulo').addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) this.closeModal();
        });

        // Nuevo bloque
        const btnNuevoBloque = document.getElementById('btn-nuevo-bloque');
        if (btnNuevoBloque) btnNuevoBloque.addEventListener('click', () => this.openBloqueModal());

        // Modal bloque
        document.getElementById('modal-bloque-cerrar').addEventListener('click', () => this.closeBloqueModal());
        document.getElementById('btn-bloque-cancelar').addEventListener('click', () => this.closeBloqueModal());
        document.getElementById('btn-bloque-guardar').addEventListener('click', () => this.saveBloque());

        document.getElementById('modal-bloque').addEventListener('click', (e) => {
            if (e.target.classList.contains('modal-overlay')) this.closeBloqueModal();
        });

        // Cerrar modales con Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                this.closeModal();
                this.closeBloqueModal();
            }
        });
    },

    /**
     * Cargar datos del servidor
     */
    async loadData() {
        const [result, resultBloques] = await Promise.all([
            SGR.api('/api/admin/modulos'),
            SGR.api('/api/admin/modulos/bloques'),
        ]);

        if (result && result.success) {
            this.data.modulos = result.data.modulos;
            this.data.padres = result.data.padres;
            this.renderTable();
        } else {
            SGR.toast('Error al cargar módulos.', 'error');
        }

        if (resultBloques && resultBloques.success) {
            this.data.bloques = resultBloques.data.bloques;
            this.renderBloques();
        } else {
            SGR.toast('Error al cargar bloques.', 'error');
        }
    },

    /**
     * Renderizar tabla de módulos
     */
    renderTable() {
        const tbody = document.getElementById('tabla-modulos');

        if (!this.data.modulos.length) {
            tbody.innerHTML = `<tr><td colspan="7" style="text-align:center;padding:40px;color:var(--gray-400);">No hay módulos registrados.</td></tr>`;
            return;
        }

        tbody.innerHTML = this.data.modulos.map(mod => `
            <tr data-id="${mod.id}">
                <td>
                    <div class="module-name indent-${mod.nivel}">
                        <span class="icon">${mod.nivel > 0 ? '└' : '●'}</span>
                        <span>${this.escapeHtml(mod.nombre)}</span>
                        ${mod.total_hijos > 0 ? `<span class="badge badge-warning">${mod.total_hijos}</span>` : ''}
                    </div>
                </td>
                <td>${mod.bloque_nombre ? this.escapeHtml(mod.bloque_nombre) : '<span style="color:var(--gray-400)">—</span>'}</td>
                <td><code>${this.escapeHtml(mod.ruta)}</code></td>
                <td>${mod.endpoint ? `<code>${this.escapeHtml(mod.endpoint)}</code>` : '<span style="color:var(--gray-400)">—</span>'}</td>
                <td style="text-align:center">${mod.orden}</td>
                <td>
                    <label class="switch" title="${mod.habilitado == 1 ? 'Deshabilitar' : 'Habilitar'}">
                        <input type="checkbox" ${mod.habilitado == 1 ? 'checked' : ''} 
                               onchange="SGR_Modulos.toggle('${mod.id}')"
                               ${SGR.hasPermission('/admin/modulos', 'PATCH') ? '' : 'disabled'}>
                        <span class="switch-slider"></span>
                    </label>
                </td>
                <td>
                    ${SGR.permBtn('/admin/modulos', 'PUT', `<button class="btn btn-sm btn-primary btn-icon" onclick="SGR_Modulos.edit('${mod.id}')" title="Editar">✎</button>`)}
                    ${SGR.permBtn('/admin/modulos', 'DELETE', `<button class="btn btn-sm btn-danger btn-icon" onclick="SGR_Modulos.remove('${mod.id}')" title="Eliminar">✕</button>`)}
                </td>
                </td>
            </tr>
        `).join('');
    },

    /**
     * Abrir modal para crear o editar
     */
    openModal(modulo = null) {
        const modal = document.getElementById('modal-modulo');
        const titulo = document.getElementById('modal-titulo');
        const select = document.getElementById('mod-padre');
        const selectBloque = document.getElementById('mod-bloque');

        // Llenar selector de padres
        select.innerHTML = '<option value="">— Ninguno (Raíz) —</option>';
        this.data.padres.forEach(p => {
            select.innerHTML += `<option value="${p.id}">${this.escapeHtml(p.nombre)} (${p.ruta})</option>`;
        });

        // Llenar selector de bloques (solo los activos)
        selectBloque.innerHTML = '<option value="">— Sin bloque —</option>';
        this.data.bloques.filter(b => b.activo == 1).forEach(b => {
            selectBloque.innerHTML += `<option value="${b.id}">${this.escapeHtml(b.nombre)}</option>`;
        });

        if (modulo) {
            // Editar
            titulo.textContent = 'Editar Módulo';
            document.getElementById('mod-id').value = modulo.id;
            document.getElementById('mod-nombre').value = modulo.nombre;
            document.getElementById('mod-ruta').value = modulo.ruta;
            document.getElementById('mod-endpoint').value = modulo.endpoint || '';
            document.getElementById('mod-icono').value = modulo.icono || '';
            document.getElementById('mod-padre').value = modulo.padre_id || '';
            document.getElementById('mod-bloque').value = modulo.bloque_id || '';
            document.getElementById('mod-orden').value = modulo.orden || 0;
        } else {
            // Crear
            titulo.textContent = 'Nuevo Módulo';
            document.getElementById('form-modulo').reset();
            document.getElementById('mod-id').value = '';
        }

        modal.classList.add('active');
        document.getElementById('mod-nombre').focus();
    },

    /**
     * Cerrar modal
     */
    closeModal() {
        document.getElementById('modal-modulo').classList.remove('active');
    },

    /**
     * Guardar (crear o actualizar)
     */
    async save() {
        const id = document.getElementById('mod-id').value;
        const data = {
            nombre:   document.getElementById('mod-nombre').value.trim(),
            ruta:     document.getElementById('mod-ruta').value.trim(),
            endpoint: document.getElementById('mod-endpoint').value.trim() || null,
            icono:    document.getElementById('mod-icono').value.trim() || null,
            padre_id:  document.getElementById('mod-padre').value || null,
            bloque_id: document.getElementById('mod-bloque').value || null,
            orden:     parseInt(document.getElementById('mod-orden').value) || 0,
        };

        // Validación básica del lado cliente
        if (!data.nombre || !data.ruta) {
            SGR.toast('Nombre y Ruta son obligatorios.', 'warning');
            return;
        }

        if (!/^\/[a-z0-9\-\/]+$/.test(data.ruta)) {
            SGR.toast('Ruta inválida. Use formato /segmento/segmento (minúsculas).', 'warning');
            return;
        }

        let result;

        if (id) {
            // Actualizar
            data.id = id;
            result = await SGR.api('/api/admin/modulos', { method: 'PUT', body: data });
        } else {
            // Crear
            result = await SGR.api('/api/admin/modulos', { method: 'POST', body: data });
        }

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closeModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al guardar.', 'error');
        }
    },

    /**
     * Editar módulo
     */
    edit(id) {
        const modulo = this.data.modulos.find(m => m.id === id);
        if (modulo) {
            this.openModal(modulo);
        }
    },

    /**
     * Toggle habilitar/deshabilitar
     */
    async toggle(id) {
        const result = await SGR.api('/api/admin/modulos', {
            method: 'PATCH',
            body: { id },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al cambiar estado.', 'error');
            await this.loadData(); // Revertir visualmente
        }
    },

    /**
     * Eliminar módulo
     */
    async remove(id) {
        const modulo = this.data.modulos.find(m => m.id === id);
        const nombre = modulo ? modulo.nombre : 'este módulo';

        if (!confirm(`¿Eliminar "${nombre}"? Esta acción no se puede deshacer y eliminará todos los submódulos.`)) {
            return;
        }

        const result = await SGR.api('/api/admin/modulos', {
            method: 'DELETE',
            body: { id },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al eliminar.', 'error');
        }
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

    // ========================================================
    // BLOQUES DEL MENÚ (sis.BloquesModulos)
    // ========================================================

    /**
     * Renderizar tabla de bloques
     */
    renderBloques() {
        const tbody = document.getElementById('tabla-bloques');

        if (!this.data.bloques.length) {
            tbody.innerHTML = `<tr><td colspan="5" style="text-align:center;padding:40px;color:var(--gray-400);">No hay bloques registrados.</td></tr>`;
            return;
        }

        tbody.innerHTML = this.data.bloques.map(b => `
            <tr data-id="${b.id}">
                <td>${this.escapeHtml(b.nombre)}</td>
                <td style="text-align:center">${b.orden}</td>
                <td style="text-align:center">
                    ${b.total_modulos > 0 ? `<span class="badge badge-warning">${b.total_modulos}</span>` : '<span style="color:var(--gray-400)">0</span>'}
                </td>
                <td>
                    <label class="switch" title="${b.activo == 1 ? 'Desactivar' : 'Activar'}">
                        <input type="checkbox" ${b.activo == 1 ? 'checked' : ''}
                               onchange="SGR_Modulos.toggleBloque('${b.id}')"
                               ${SGR.hasPermission('/admin/modulos', 'PATCH') ? '' : 'disabled'}>
                        <span class="switch-slider"></span>
                    </label>
                </td>
                <td>
                    ${SGR.permBtn('/admin/modulos', 'PUT', `<button class="btn btn-sm btn-primary btn-icon" onclick="SGR_Modulos.editBloque('${b.id}')" title="Editar">✎</button>`)}
                </td>
            </tr>
        `).join('');
    },

    /**
     * Abrir modal de bloque para crear o editar
     */
    openBloqueModal(bloque = null) {
        const modal = document.getElementById('modal-bloque');
        const titulo = document.getElementById('modal-bloque-titulo');

        if (bloque) {
            titulo.textContent = 'Editar Bloque';
            document.getElementById('bloque-id').value = bloque.id;
            document.getElementById('bloque-nombre').value = bloque.nombre;
            document.getElementById('bloque-orden').value = bloque.orden || 0;
        } else {
            titulo.textContent = 'Nuevo Bloque';
            document.getElementById('form-bloque').reset();
            document.getElementById('bloque-id').value = '';
        }

        modal.classList.add('active');
        document.getElementById('bloque-nombre').focus();
    },

    /**
     * Cerrar modal de bloque
     */
    closeBloqueModal() {
        document.getElementById('modal-bloque').classList.remove('active');
    },

    /**
     * Guardar bloque (crear o actualizar)
     */
    async saveBloque() {
        const id = document.getElementById('bloque-id').value;
        const data = {
            nombre: document.getElementById('bloque-nombre').value.trim(),
            orden:  parseInt(document.getElementById('bloque-orden').value) || 0,
        };

        if (!data.nombre) {
            SGR.toast('El nombre del bloque es obligatorio.', 'warning');
            return;
        }

        let result;

        if (id) {
            data.id = id;
            result = await SGR.api('/api/admin/modulos/bloques', { method: 'PUT', body: data });
        } else {
            result = await SGR.api('/api/admin/modulos/bloques', { method: 'POST', body: data });
        }

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            this.closeBloqueModal();
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al guardar el bloque.', 'error');
        }
    },

    /**
     * Editar bloque
     */
    editBloque(id) {
        const bloque = this.data.bloques.find(b => b.id === id);
        if (bloque) this.openBloqueModal(bloque);
    },

    /**
     * Activar/desactivar bloque
     */
    async toggleBloque(id) {
        const result = await SGR.api('/api/admin/modulos/bloques', {
            method: 'PATCH',
            body: { id },
        });

        if (result && result.success) {
            SGR.toast(result.message, 'success');
            await this.loadData();
        } else {
            SGR.toast(result?.message || 'Error al cambiar estado del bloque.', 'error');
            await this.loadData();
        }
    },
};
