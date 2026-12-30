/* ===== SIGMA · Gestión de Usuarios (CRUD + búsqueda + filtros + RBAC) ===== */
(async function () {
  const actor = await SigmaAuth.guardPermission("Usuarios", "Ver");
  if (!actor) return;

  SigmaUI.renderSecuritySidebarUser(actor);

  const canCreate = SigmaAuth.can(actor, "Usuarios", "Crear");
  const canEdit = SigmaAuth.can(actor, "Usuarios", "Editar");
  const canDelete = SigmaAuth.can(actor, "Usuarios", "Eliminar");

  const tbody = document.getElementById("usuariosBody");
  const feedback = document.getElementById("feedback");
  const searchForm = document.getElementById("searchForm");
  const qInput = document.getElementById("q");
  const rolFilter = document.getElementById("rolFilter");
  const estatusFilter = document.getElementById("estatusFilter");
  const btnNuevo = document.getElementById("btnNuevoUsuario");

  const modalNuevo = document.getElementById("modal-nuevo-usuario");
  const modalEditar = document.getElementById("modal-editar-usuario");
  const formNuevo = document.getElementById("formNuevoUsuario");
  const formEditar = document.getElementById("formEditarUsuario");

  if (btnNuevo && !canCreate) btnNuevo.hidden = true;

  let usuariosCache = [];
  let rolesOptions = [];

  function openModal(modal) {
    modal?.classList.add("is-open");
  }
  function closeModal(modal) {
    modal?.classList.remove("is-open");
    if (location.hash) history.replaceState(null, "", location.pathname);
  }

  document.querySelectorAll("[data-close-modal]").forEach((el) => {
    el.addEventListener("click", (e) => {
      e.preventDefault();
      closeModal(el.closest(".modal"));
    });
  });

  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal.is-open").forEach(closeModal);
    }
  });

  async function loadRoleOptions() {
    try {
      const data = await SigmaAPI.get("/api/roles/options");
      rolesOptions = data.roles || [];
    } catch {
      rolesOptions = [];
    }

    const optsHtml = rolesOptions
      .map((r) => `<option value="${SigmaUI.escapeHtml(r.id)}">${SigmaUI.escapeHtml(r.nombre)}</option>`)
      .join("");

    const nuevoRol = document.getElementById("nuevo-rol");
    const editarRol = document.getElementById("editar-rol");
    if (nuevoRol) nuevoRol.innerHTML = `<option value="">Seleccionar rol</option>${optsHtml}`;
    if (editarRol) editarRol.innerHTML = `<option value="">Seleccionar rol</option>${optsHtml}`;

    // El filtro incluye todos los roles conocidos para búsqueda
    if (rolFilter) {
      const allLabels = [
        ["administrador", "Administrador"],
        ["secretaria", "Secretaría"],
        ["coordinador", "Coordinador"],
        ["profesor", "Profesor"],
        ["estudiante", "Estudiante"],
      ];
      rolFilter.innerHTML =
        `<option value="">Todos los roles</option>` +
        allLabels.map(([id, label]) => `<option value="${id}">${label}</option>`).join("");
    }
  }

  function renderTable(list) {
    if (!list.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="empty-row">No se encontraron usuarios con los filtros aplicados.</td></tr>`;
      return;
    }

    tbody.innerHTML = list
      .map((u) => {
        const badgeClass = u.estatus === "Activo" ? "badge-on" : "badge-off";
        const canModifyTarget = canEdit && (actor.rol === "administrador" || u.rol !== "administrador");
        const canRemoveTarget = canDelete && u.id !== actor.id && (actor.rol === "administrador" || u.rol !== "administrador");

        const actions = [];
        if (canModifyTarget) {
          actions.push(
            `<button type="button" class="btn btn-soft btn-sm" data-edit="${u.id}">Editar</button>`
          );
        }
        if (canRemoveTarget) {
          actions.push(
            `<button type="button" class="btn btn-soft btn-danger-soft btn-sm" data-delete="${u.id}">Eliminar</button>`
          );
        }

        return `
          <tr>
            <td data-label="Cédula" class="cell-strong">${SigmaUI.escapeHtml(u.cedula)}</td>
            <td data-label="Nombres">${SigmaUI.escapeHtml(u.nombres)}</td>
            <td data-label="Correo" class="cell-muted">${SigmaUI.escapeHtml(u.correo)}</td>
            <td data-label="Rol">${SigmaUI.escapeHtml(u.rolNombre || u.rol)}</td>
            <td data-label="Estatus"><span class="badge ${badgeClass}">${SigmaUI.escapeHtml(u.estatus)}</span></td>
            <td class="cell-actions">
              <div class="actions">${actions.join("") || `<span class="cell-muted">—</span>`}</div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  async function loadUsuarios() {
    const params = new URLSearchParams();
    if (qInput?.value.trim()) params.set("q", qInput.value.trim());
    if (rolFilter?.value) params.set("rol", rolFilter.value);
    if (estatusFilter?.value) params.set("estatus", estatusFilter.value);

    try {
      const data = await SigmaAPI.get(`/api/usuarios?${params.toString()}`);
      usuariosCache = data.usuarios || [];
      renderTable(usuariosCache);
    } catch (err) {
      SigmaUI.showAlert(feedback, "error", err.message || "Error al cargar usuarios.");
    }
  }

  // Botón Nuevo Usuario
  btnNuevo?.addEventListener("click", (e) => {
    e.preventDefault();
    formNuevo.reset();
    openModal(modalNuevo);
  });

  // Acciones Editar / Eliminar en tabla
  tbody.addEventListener("click", async (e) => {
    const editBtn = e.target.closest("[data-edit]");
    if (editBtn) {
      const id = Number(editBtn.dataset.edit);
      const u = usuariosCache.find((x) => x.id === id);
      if (!u) return;
      formEditar.elements.id.value = u.id;
      formEditar.elements.cedula.value = u.cedula;
      formEditar.elements.nombres.value = u.nombres;
      formEditar.elements.correo.value = u.correo;
      formEditar.elements.clave.value = "";
      formEditar.elements.rol.value = u.rol;
      formEditar.elements.estatus.value = u.estatus;
      openModal(modalEditar);
      return;
    }

    const delBtn = e.target.closest("[data-delete]");
    if (delBtn) {
      const id = Number(delBtn.dataset.delete);
      const u = usuariosCache.find((x) => x.id === id);
      if (!u) return;
      if (!confirm(`¿Eliminar definitivamente la cuenta de ${u.nombres}?`)) return;
      try {
        await SigmaAPI.del(`/api/usuarios/${id}`);
        SigmaUI.showAlert(feedback, "success", `Usuario ${u.nombres} eliminado.`);
        await loadUsuarios();
      } catch (err) {
        SigmaUI.showAlert(feedback, "error", err.message || "No se pudo eliminar el usuario.");
      }
    }
  });

  // Crear usuario
  formNuevo?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const payload = {
      cedula: formNuevo.elements.cedula.value.trim(),
      nombres: formNuevo.elements.nombres.value.trim(),
      correo: formNuevo.elements.correo.value.trim(),
      clave: formNuevo.elements.clave.value,
      rol: formNuevo.elements.rol.value,
      estatus: formNuevo.elements.estatus.value,
    };

    try {
      await SigmaAPI.post("/api/usuarios", payload);
      closeModal(modalNuevo);
      SigmaUI.showAlert(feedback, "success", `Usuario ${payload.nombres} creado correctamente.`);
      await loadUsuarios();
    } catch (err) {
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudo crear el usuario.");
      closeModal(modalNuevo);
    }
  });

  // Editar usuario
  formEditar?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = Number(formEditar.elements.id.value);
    const payload = {
      cedula: formEditar.elements.cedula.value.trim(),
      nombres: formEditar.elements.nombres.value.trim(),
      correo: formEditar.elements.correo.value.trim(),
      clave: formEditar.elements.clave.value,
      rol: formEditar.elements.rol.value,
      estatus: formEditar.elements.estatus.value,
    };

    try {
      await SigmaAPI.put(`/api/usuarios/${id}`, payload);
      closeModal(modalEditar);
      SigmaUI.showAlert(feedback, "success", `Usuario ${payload.nombres} actualizado.`);
      await loadUsuarios();
    } catch (err) {
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudo actualizar el usuario.");
      closeModal(modalEditar);
    }
  });

  // Filtros en vivo
  let debounceTimer;
  qInput?.addEventListener("input", () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(loadUsuarios, 180);
  });
  rolFilter?.addEventListener("change", loadUsuarios);
  estatusFilter?.addEventListener("change", loadUsuarios);
  searchForm?.addEventListener("submit", (e) => {
    e.preventDefault();
    loadUsuarios();
  });

  await loadRoleOptions();
  await loadUsuarios();
})();
