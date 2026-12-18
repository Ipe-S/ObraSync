/**
 * SGR - Módulo: Auditoría (solo lectura)
 *
 * Lista los registros de sis.Auditoria (quién hizo qué, cuándo y desde
 * dónde), escritos por App\Core\Audit desde los controllers de
 * autenticación y administración (usuarios, roles, módulos, bloques).
 */

'use strict';

const SGR_Auditoria = {
    data: {
        filas: [],
        acciones: [],
        total: 0,
        limite: 50,
        offset: 0,
        filtros: { accion: '', email: '', desde: '', hasta: '' },
    },

    async init() {
        this.render();
        this.bindEvents();
        await this.loadAcciones();
        await this.load();
    },

    render() {
        const contentEl = document.getElementById('dynamic-content')
                       || document.getElementById('app-content');

        contentEl.innerHTML = `
            <div class="card">
                <div class="card-header">
                    <h3>${SGR.getIcon('shield')} Auditoría</h3>
                </div>
                <div class="card-body">
                    <p style="color:var(--gray-500);font-size:0.85rem;margin:-4px 0 14px;">
                        Registro de acciones administrativas y de acceso: inicio/cierre de sesión y
                        cambios sobre usuarios, roles, módulos y bloques del menú.
                    </p>

                    <div class="form-grid" style="grid-template-columns: repeat(4, 1fr); align-items:end; margin-bottom:16px;">
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="aud-accion">Acción</label>
                            <select id="aud-accion" class="form-control">
                                <option value="">Todas</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="aud-email">Usuario (email)</label>
                            <input type="text" id="aud-email" class="form-control" placeholder="Buscar por email...">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="aud-desde">Desde</label>
                            <input type="date" id="aud-desde" class="form-control">
                        </div>
                        <div class="form-group" style="margin-bottom:0;">
                            <label for="aud-hasta">Hasta</label>
                            <input type="date" id="aud-hasta" class="form-control">
                        </div>
                    </div>
                    <div class="form-actions" style="margin-bottom:18px;">
                        <button class="btn btn-primary" id="aud-btn-filtrar">${SGR.getIcon('search')} Filtrar</button>
                        <button class="btn" id="aud-btn-limpiar">Limpiar</button>
                    </div>

                    <div class="table-container">
                        <table>
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Usuario</th>
                                    <th>Acción</th>
                                    <th>Entidad</th>
                                    <th>Detalle</th>
                                    <th>IP</th>
                                </tr>
                            </thead>
                            <tbody id="aud-tbody">
                                <tr><td colspan="6" class="text-center">Cargando...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <div style="display:flex;align-items:center;justify-content:space-between;margin-top:14px;">
                        <span id="aud-resumen" style="color:var(--gray-500);font-size:0.82rem;"></span>
                        <div style="display:flex;gap:8px;">
                            <button class="btn btn-sm" id="aud-btn-prev">&larr; Anterior</button>
                            <button class="btn btn-sm" id="aud-btn-next">Siguiente &rarr;</button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        if (typeof lucide !== 'undefined') lucide.createIcons();
    },

    bindEvents() {
        document.getElementById('aud-btn-filtrar').addEventListener('click', () => {
            this.data.filtros = {
                accion: document.getElementById('aud-accion').value,
                email:  document.getElementById('aud-email').value.trim(),
                desde:  document.getElementById('aud-desde').value,
                hasta:  document.getElementById('aud-hasta').value,
            };
            this.data.offset = 0;
            this.load();
        });

        document.getElementById('aud-btn-limpiar').addEventListener('click', () => {
            document.getElementById('aud-accion').value = '';
            document.getElementById('aud-email').value = '';
            document.getElementById('aud-desde').value = '';
            document.getElementById('aud-hasta').value = '';
            this.data.filtros = { accion: '', email: '', desde: '', hasta: '' };
            this.data.offset = 0;
            this.load();
        });

        document.getElementById('aud-btn-prev').addEventListener('click', () => {
            this.data.offset = Math.max(0, this.data.offset - this.data.limite);
            this.load();
        });

        document.getElementById('aud-btn-next').addEventListener('click', () => {
            if (this.data.offset + this.data.limite >= this.data.total) return;
            this.data.offset += this.data.limite;
            this.load();
        });
    },

    async loadAcciones() {
        const result = await SGR.api('/api/auditoria/acciones');
        if (result && result.success) {
            this.data.acciones = result.data.acciones || [];
            const select = document.getElementById('aud-accion');
            this.data.acciones.forEach(a => {
                select.innerHTML += `<option value="${this.escapeHtml(a)}">${this.escapeHtml(a)}</option>`;
            });
        }
    },

    async load() {
        const tbody = document.getElementById('aud-tbody');
        tbody.innerHTML = '<tr><td colspan="6" class="text-center">Cargando...</td></tr>';

        const params = new URLSearchParams();
        Object.entries(this.data.filtros).forEach(([k, v]) => { if (v) params.set(k, v); });
        params.set('limite', this.data.limite);
        params.set('offset', this.data.offset);

        const result = await SGR.api(`/api/auditoria?${params.toString()}`);

        if (result && result.success) {
            this.data.filas = result.data.filas || [];
            this.data.total = result.data.total || 0;
            this.renderTable();
        } else {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">Error al cargar auditoría.</td></tr>';
        }
    },

    accionBadgeClass(accion) {
        if (/CREADO|ASIGNADO|LOGIN|HABILITADO|ACTIVADO|DESBLOQUEADO/.test(accion)) return 'success';
        if (/ELIMINADO|ELIMINAD|BLOQUEADO|DESACTIVADO|DESHABILITADO|REMOVIDO|REVOCADO|LOGOUT/.test(accion)) return 'danger';
        return 'warning';
    },

    renderTable() {
        const tbody = document.getElementById('aud-tbody');

        if (!this.data.filas.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="text-center">No hay registros para estos filtros.</td></tr>';
        } else {
            tbody.innerHTML = this.data.filas.map(f => {
                const fecha = f.fecha ? new Date(f.fecha).toLocaleString('es-CL') : '-';
                const cls = this.accionBadgeClass(f.accion);
                let detalle = '';
                if (f.detalle) {
                    try {
                        detalle = this.escapeHtml(JSON.stringify(JSON.parse(f.detalle)));
                    } catch (e) {
                        detalle = this.escapeHtml(f.detalle);
                    }
                }
                return `
                    <tr>
                        <td style="white-space:nowrap;">${fecha}</td>
                        <td>${this.escapeHtml(f.email || 'Sistema')}</td>
                        <td><span class="badge badge-${cls}">${this.escapeHtml(f.accion)}</span></td>
                        <td>${f.entidad ? `<code>${this.escapeHtml(f.entidad)}${f.id_entidad ? ' #' + this.escapeHtml(String(f.id_entidad)) : ''}</code>` : '<span style="color:var(--gray-400)">—</span>'}</td>
                        <td style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${detalle}"><code style="font-size:0.75rem;">${detalle || '—'}</code></td>
                        <td>${this.escapeHtml(f.ip || '-')}</td>
                    </tr>
                `;
            }).join('');
        }

        const desde = this.data.total ? this.data.offset + 1 : 0;
        const hasta = Math.min(this.data.offset + this.data.limite, this.data.total);
        document.getElementById('aud-resumen').textContent = `${desde}–${hasta} de ${this.data.total}`;
        document.getElementById('aud-btn-prev').disabled = this.data.offset === 0;
        document.getElementById('aud-btn-next').disabled = this.data.offset + this.data.limite >= this.data.total;
    },

    escapeHtml(str) {
        if (!str) return '';
        const div = document.createElement('div');
        div.textContent = str;
        return div.innerHTML;
    },
};
