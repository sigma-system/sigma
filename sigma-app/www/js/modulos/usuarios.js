/* ===== SIGMA · Módulo AJAX: Gestión de Usuarios (Multi-Rol) ===== */
window.initModuloUsuarios = async function (container, ctx) {
  const { signal, usuario, rolActivo, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml, iniciales } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canEdit = tienePermiso(moduloNombre, "editar");
  const canDelete = tienePermiso(moduloNombre, "eliminar");

  const alertEl = container.querySelector("#usuariosAlert");
  const tbody = container.querySelector("#usuariosTableBody");
  const searchInput = container.querySelector("#usuariosSearch");
  const rolFilter = container.querySelector("#usuariosRolFilter");
  const estatusFilter = container.querySelector("#usuariosEstatusFilter");
  const countLabel = container.querySelector("#usuariosCountLabel");
  const btnNuevo = container.querySelector("#btnNuevoUsuario");
  const btnLimpiar = container.querySelector("#btnLimpiarFiltrosUsuarios");
  const rolesChecksContainer = container.querySelector("#usuarioRolesChecks");

  const modalEl = container.querySelector("#modalUsuario");
  const modalDelEl = container.querySelector("#modalEliminarUsuario");
  const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
  const modalDel = modalDelEl ? new bootstrap.Modal(modalDelEl) : null;
  const form = container.querySelector("#formUsuario");
  const btnGuardar = container.querySelector("#btnGuardarUsuario");
  const btnConfirmarDel = container.querySelector("#btnConfirmarEliminarUsuario");

  let usuariosCache = [];
  let rolesOptions = [];
  let usuarioAEliminar = null;

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-usuarios><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-usuarios]")?.addEventListener("click", cargarUsuarios, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (!canView) {
    if (btnNuevo) btnNuevo.classList.add("d-none");
    tbody.innerHTML = `<tr><td colspan="6" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver usuarios con el rol activo.</td></tr>`;
    return () => {
      modal?.dispose();
      modalDel?.dispose();
    };
  }

  if (btnNuevo && !canCreate) {
    btnNuevo.classList.add("d-none");
  }

  function normalizarEstatus(valor) {
    if (valor === true || valor === 1 || String(valor).toLowerCase() === "activo") return "Activo";
    if (valor === false || valor === 0 || String(valor).toLowerCase() === "inactivo") return "Inactivo";
    return String(valor || "Inactivo");
  }

  function rolesDeUsuario(u) {
    if (Array.isArray(u.roles) && u.roles.length) return u.roles;
    if (u.rolNombre) return [{ id: Number(u.id_rol || 0), nombre: u.rolNombre }];
    if (u.rol) return [{ id: Number(u.id_rol || 0), nombre: u.rol }];
    return [];
  }

  function idsRolesDeUsuario(u) {
    if (Array.isArray(u.rolesIds) && u.rolesIds.length) return u.rolesIds.map(Number);
    return rolesDeUsuario(u).map((r) => Number(r.id)).filter((n) => n > 0);
  }

  function renderRolesUI(selectedIds = []) {
    const selectedSet = new Set(selectedIds.map(Number));

    if (rolesChecksContainer) {
      if (!rolesOptions.length) {
        rolesChecksContainer.innerHTML = `<span class="text-muted small">No hay roles activos disponibles.</span>`;
      } else {
        rolesChecksContainer.innerHTML = rolesOptions
          .map((r) => {
            const rid = Number(r.id_rol ?? r.id);
            const checked = selectedSet.has(rid) ? "checked" : "";
            return `
              <label class="form-check form-check-inline bg-white border rounded-pill px-3 py-1 mb-0 d-inline-flex align-items-center gap-1" style="cursor:pointer;">
                <input class="form-check-input m-0" type="checkbox" name="roles[]" value="${escapeHtml(rid)}" ${checked} />
                <span class="form-check-label small fw-semibold">${escapeHtml(r.nombre)}</span>
              </label>
            `;
          })
          .join("");
      }
    }

    if (rolFilter) {
      const actual = rolFilter.value;
      rolFilter.innerHTML =
        `<option value="">Todos los roles</option>` +
        rolesOptions
          .map((r) => `<option value="${escapeHtml(String(r.nombre).toLowerCase())}">${escapeHtml(r.nombre)}</option>`)
          .join("");
      rolFilter.value = actual;
    }
  }

  function actualizarResumen(lista) {
    const activos = lista.filter((u) => normalizarEstatus(u.estatus) === "Activo").length;
    const inactivos = lista.length - activos;
    const rolesUnicos = new Set();
    lista.forEach((u) => {
      rolesDeUsuario(u).forEach((r) => rolesUnicos.add(String(r.nombre || "").toLowerCase()));
    });

    container.querySelector("#statUsuariosTotal").textContent = lista.length;
    container.querySelector("#statUsuariosActivos").textContent = activos;
    container.querySelector("#statUsuariosInactivos").textContent = inactivos;
    container.querySelector("#statUsuariosRoles").textContent = rolesUnicos.size;
  }

  function aplicarFiltros() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    const rol = (rolFilter?.value || "").trim().toLowerCase();
    const estatus = (estatusFilter?.value || "").trim();

    const filtrados = usuariosCache.filter((u) => {
      const nombreCompleto = `${u.nombres || ""} ${u.apellidos || ""}`.toLowerCase();
      const matchQ =
        !q ||
        nombreCompleto.includes(q) ||
        String(u.cedula || "").toLowerCase().includes(q) ||
        String(u.correo || "").toLowerCase().includes(q);
      const matchRol =
        !rol ||
        rolesDeUsuario(u).some((r) => String(r.nombre || "").trim().toLowerCase() === rol);
      const matchEstatus = !estatus || normalizarEstatus(u.estatus) === estatus;
      return matchQ && matchRol && matchEstatus;
    });

    renderTabla(filtrados);
  }

  function renderTabla(lista) {
    countLabel.textContent = `${lista.length} ${lista.length === 1 ? "registro" : "registros"}`;

    if (!lista.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            No se encontraron resultados con los filtros aplicados.
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = lista
      .map((u) => {
        const nombreCompleto = `${u.nombres || ""} ${u.apellidos || ""}`.trim() || u.correo || "Sin nombre";
        const estatusTxt = normalizarEstatus(u.estatus);
        const esActivo = estatusTxt === "Activo";
        const userRoles = rolesDeUsuario(u);
        const targetEsAdmin = userRoles.some((r) => String(r.nombre || "").toLowerCase() === "administrador");
        const soyAdmin = rolActivo === "administrador";

        const allowEdit = canEdit && (soyAdmin || !targetEsAdmin);
        const allowDelete = canDelete && u.id !== usuario?.id && (soyAdmin || !targetEsAdmin);

        const badgesRoles = userRoles.length
          ? userRoles.map((r) => `<span class="badge text-bg-light border">${escapeHtml(r.nombre)}</span>`).join(" ")
          : `<span class="text-muted small">Sin rol</span>`;

        const acciones = [];
        if (allowEdit) {
          acciones.push(
            `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-id="${escapeHtml(u.id)}" title="Editar"><i class="bi bi-pencil"></i><span class="d-none d-xl-inline ms-1">Editar</span></button>`
          );
        }
        if (allowDelete && esActivo) {
          acciones.push(
            `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-id="${escapeHtml(u.id)}" title="Desactivar"><i class="bi bi-slash-circle"></i><span class="d-none d-xl-inline ms-1">Desactivar</span></button>`
          );
        }

        return `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="sigma-avatar">${escapeHtml(iniciales(nombreCompleto))}</span>
                <span class="fw-semibold">${escapeHtml(nombreCompleto)}</span>
              </div>
            </td>
            <td class="text-nowrap">${escapeHtml(u.cedula || "—")}</td>
            <td class="text-muted">${escapeHtml(u.correo || "—")}</td>
            <td><div class="d-flex flex-wrap gap-1">${badgesRoles}</div></td>
            <td>
              <span class="badge rounded-pill ${esActivo ? "text-bg-success" : "text-bg-secondary"}">
                ${escapeHtml(estatusTxt)}
              </span>
            </td>
            <td class="text-end text-nowrap">
              <div class="d-inline-flex gap-1">
                ${acciones.join("") || `<span class="text-muted small">—</span>`}
              </div>
            </td>
          </tr>
        `;
      })
      .join("");
  }

  async function cargarOpcionesRoles() {
    try {
      const data = await apiRequest("/roles/options");
      rolesOptions = Array.isArray(data.roles) ? data.roles : [];
    } catch {
      rolesOptions = [];
    }
    renderRolesUI([]);
  }

  async function cargarUsuarios() {
    hideAlert();
    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando usuarios…
        </td>
      </tr>
    `;

    try {
      const data = await apiRequest("/usuarios");
      usuariosCache = Array.isArray(data.usuarios) ? data.usuarios : [];
      actualizarResumen(usuariosCache);
      aplicarFiltros();
    } catch (err) {
      usuariosCache = [];
      actualizarResumen([]);
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="sigma-empty-state">
            <i class="bi bi-cloud-slash d-block mb-2"></i>
            No se pudieron cargar los usuarios.
          </td>
        </tr>
      `;
      showAlert("warning", `No se pudo conectar con /api/usuarios: ${err.message}`, true);
    }
  }

  function abrirModalCrear() {
    if (!canCreate || !form || !modal) return;
    form.reset();
    renderRolesUI([]);
    container.querySelector("#usuarioId").value = "";
    container.querySelector("#modalUsuarioTitle").textContent = "Nuevo usuario";
    container.querySelector("#modalUsuarioSubtitle").textContent = "Completa los datos y selecciona uno o varios roles.";
    container.querySelector("#usuarioClave").required = true;
    container.querySelector("#usuarioClaveHelp").textContent = "Requerida al crear la cuenta (mínimo 8 caracteres).";
    modal.show();
  }

  function abrirModalEditar(u) {
    if (!canEdit || !form || !modal) return;
    form.reset();
    renderRolesUI(idsRolesDeUsuario(u));
    container.querySelector("#usuarioId").value = u.id;
    container.querySelector("#usuarioCedula").value = u.cedula || "";
    container.querySelector("#usuarioNombres").value = u.nombres || "";
    container.querySelector("#usuarioApellidos").value = u.apellidos || "";
    container.querySelector("#usuarioCorreo").value = u.correo || "";
    container.querySelector("#usuarioClave").value = "";
    container.querySelector("#usuarioClave").required = false;
    container.querySelector("#usuarioClaveHelp").textContent = "Déjala vacía para conservar la contraseña actual.";
    container.querySelector("#usuarioEstatus").value = normalizarEstatus(u.estatus);
    container.querySelector("#modalUsuarioTitle").textContent = "Editar usuario";
    container.querySelector("#modalUsuarioSubtitle").textContent = `Actualizando la cuenta de ${u.nombres || u.correo}.`;
    modal.show();
  }

  btnNuevo?.addEventListener("click", abrirModalCrear, { signal });

  btnLimpiar?.addEventListener("click", () => {
    if (searchInput) searchInput.value = "";
    if (rolFilter) rolFilter.value = "";
    if (estatusFilter) estatusFilter.value = "";
    aplicarFiltros();
  }, { signal });

  searchInput?.addEventListener("input", aplicarFiltros, { signal });
  rolFilter?.addEventListener("change", aplicarFiltros, { signal });
  estatusFilter?.addEventListener("change", aplicarFiltros, { signal });

  tbody.addEventListener("click", (e) => {
    const editBtn = e.target.closest("[data-edit-id]");
    if (editBtn) {
      const u = usuariosCache.find((x) => String(x.id) === editBtn.dataset.editId);
      if (u) abrirModalEditar(u);
      return;
    }

    const delBtn = e.target.closest("[data-del-id]");
    if (delBtn) {
      const u = usuariosCache.find((x) => String(x.id) === delBtn.dataset.delId);
      if (!u || !modalDel) return;
      usuarioAEliminar = u;
      const nombre = `${u.nombres || ""} ${u.apellidos || ""}`.trim() || u.correo;
      container.querySelector("#textoEliminarUsuario").textContent =
        `La cuenta de "${nombre}" pasará a estatus Inactivo y se cerrarán sus sesiones activas.`;
      modalDel.show();
    }
  }, { signal });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = container.querySelector("#usuarioId").value;
    const esEdicion = Boolean(id);
    if (esEdicion && !canEdit) return;
    if (!esEdicion && !canCreate) return;

    const rolesSeleccionados = [...(rolesChecksContainer?.querySelectorAll('input[type="checkbox"]:checked') || [])]
      .map((chk) => Number(chk.value))
      .filter((n) => n > 0);

    const payload = {
      cedula: container.querySelector("#usuarioCedula").value.trim(),
      nombres: container.querySelector("#usuarioNombres").value.trim(),
      apellidos: container.querySelector("#usuarioApellidos").value.trim(),
      correo: container.querySelector("#usuarioCorreo").value.trim(),
      clave: container.querySelector("#usuarioClave").value,
      roles: rolesSeleccionados,
      estatus: container.querySelector("#usuarioEstatus").value,
    };

    if (!payload.cedula || !payload.nombres || !payload.correo) {
      toast("Completa todos los campos obligatorios.", "warning");
      return;
    }
    if (!payload.roles.length) {
      toast("Selecciona al menos un rol para el usuario.", "warning");
      return;
    }
    if (!esEdicion && payload.clave.length < 8) {
      toast("La contraseña inicial debe tener al menos 8 caracteres.", "warning");
      return;
    }
    if (esEdicion && !payload.clave) {
      delete payload.clave;
    }

    btnGuardar.disabled = true;
    try {
      if (esEdicion) {
        await apiRequest(`/usuarios/${encodeURIComponent(id)}`, {
          method: "PUT",
          body: JSON.stringify(payload),
        });
        toast(`Usuario ${payload.nombres} actualizado correctamente.`, "success");
      } else {
        await apiRequest("/usuarios", {
          method: "POST",
          body: JSON.stringify(payload),
        });
        toast(`Usuario ${payload.nombres} creado correctamente.`, "success");
      }
      modal?.hide();
      await cargarUsuarios();
    } catch (err) {
      toast(err.message || "No se pudo guardar el usuario.", "danger");
    } finally {
      btnGuardar.disabled = false;
    }
  }, { signal });

  btnConfirmarDel?.addEventListener("click", async () => {
    if (!usuarioAEliminar || !canDelete) return;
    btnConfirmarDel.disabled = true;
    try {
      await apiRequest(`/usuarios/${encodeURIComponent(usuarioAEliminar.id)}`, {
        method: "DELETE",
      });
      toast(`Usuario desactivado correctamente.`, "success");
      usuarioAEliminar = null;
      modalDel?.hide();
      await cargarUsuarios();
    } catch (err) {
      toast(err.message || "No se pudo desactivar el usuario.", "danger");
    } finally {
      btnConfirmarDel.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = async () => {
    await cargarOpcionesRoles();
    await cargarUsuarios();
  };

  await cargarOpcionesRoles();
  await cargarUsuarios();

  return () => {
    modal?.dispose();
    modalDel?.dispose();
  };
};
