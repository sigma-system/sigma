/* ===== SIGMA · Módulo AJAX: Roles y Permisos ===== */
window.initModuloRoles = async function (container, ctx) {
  const { signal, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canEdit = tienePermiso(moduloNombre, "editar");
  const canDelete = tienePermiso(moduloNombre, "eliminar");

  const alertEl = container.querySelector("#rolesAlert");
  const rolesBody = container.querySelector("#rolesTableBody");
  const rolesSearch = container.querySelector("#rolesSearch");
  const rolesEstatusFilter = container.querySelector("#rolesEstatusFilter");
  const rolesCountLabel = container.querySelector("#rolesCountLabel");
  const btnNuevoRol = container.querySelector("#btnNuevoRol");

  const matrizForm = container.querySelector("#matrizForm");
  const matrizRolSelect = container.querySelector("#matrizRolSelect");
  const matrizModuloSearch = container.querySelector("#matrizModuloSearch");
  const matrizTableHead = container.querySelector("#matrizTableHead");
  const matrizTableBody = container.querySelector("#matrizTableBody");
  const btnGuardarPermisos = container.querySelector("#btnGuardarPermisos");

  const modalRolEl = container.querySelector("#modalRol");
  const modalDelEl = container.querySelector("#modalEliminarRol");
  const modalRol = modalRolEl ? new bootstrap.Modal(modalRolEl) : null;
  const modalDel = modalDelEl ? new bootstrap.Modal(modalDelEl) : null;
  const formRol = container.querySelector("#formRol");
  const btnGuardarRol = container.querySelector("#btnGuardarRol");
  const btnConfirmarDel = container.querySelector("#btnConfirmarEliminarRol");

  let roles = [];
  let modules = [];
  let actions = ["ver", "crear", "editar", "eliminar"];
  let rolAEliminar = null;

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-roles><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-roles]")?.addEventListener("click", () => cargarRoles(), { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  function normalizarEstatus(valor) {
    if (valor === true || valor === 1 || String(valor).toLowerCase() === "activo") return "Activo";
    if (valor === false || valor === 0 || String(valor).toLowerCase() === "inactivo") return "Inactivo";
    return String(valor || "Inactivo");
  }

  if (!canView) {
    if (btnNuevoRol) btnNuevoRol.classList.add("d-none");
    if (btnGuardarPermisos) btnGuardarPermisos.classList.add("d-none");
    rolesBody.innerHTML = `<tr><td colspan="4" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver Roles y Permisos.</td></tr>`;
    return () => {
      modalRol?.dispose();
      modalDel?.dispose();
    };
  }

  if (btnNuevoRol && !canCreate) btnNuevoRol.classList.add("d-none");
  if (btnGuardarPermisos && !canEdit) btnGuardarPermisos.classList.add("d-none");

  function actualizarStats() {
    const activos = roles.filter((r) => normalizarEstatus(r.estatus) === "Activo").length;
    container.querySelector("#statRolesTotal").textContent = roles.length;
    container.querySelector("#statRolesActivos").textContent = activos;
    container.querySelector("#statRolesModulos").textContent = modules.length;
    actualizarContadorPermisosMatriz();
  }

  function actualizarContadorPermisosMatriz() {
    const checks = matrizTableBody.querySelectorAll('input[type="checkbox"]:checked').length;
    container.querySelector("#statPermisosActivos").textContent = checks;
  }

  function renderRolesFiltrados() {
    const q = (rolesSearch?.value || "").trim().toLowerCase();
    const est = (rolesEstatusFilter?.value || "").trim();

    const lista = roles.filter((r) => {
      const matchQ =
        !q ||
        String(r.nombre || "").toLowerCase().includes(q) ||
        String(r.descripcion || "").toLowerCase().includes(q);
      const matchEst = !est || normalizarEstatus(r.estatus) === est;
      return matchQ && matchEst;
    });

    rolesCountLabel.textContent = `${lista.length} ${lista.length === 1 ? "rol" : "roles"}`;

    if (!lista.length) {
      rolesBody.innerHTML = `
        <tr>
          <td colspan="5" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            No se encontraron resultados.
          </td>
        </tr>
      `;
      return;
    }

    rolesBody.innerHTML = lista
      .map((r) => {
        const estTxt = normalizarEstatus(r.estatus);
        const esActivo = estTxt === "Activo";
        const uCount = Number(r.usuariosCount || 0);
        const btns = [
          `<button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" data-select-role="${escapeHtml(r.id)}" title="Ver matriz"><i class="bi bi-sliders"></i></button>`,
        ];
        if (canEdit) {
          btns.push(
            `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-role="${escapeHtml(r.id)}" title="Editar"><i class="bi bi-pencil"></i></button>`
          );
        }
        if (canDelete && !r.isSystem && esActivo) {
          const bloqueado = uCount > 0;
          const title = bloqueado
            ? `No se puede desactivar: tiene ${uCount} usuario(s) activo(s) asignado(s)`
            : "Desactivar rol";
          btns.push(
            `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-role="${escapeHtml(r.id)}" title="${escapeHtml(title)}" ${bloqueado ? "disabled" : ""}><i class="bi bi-slash-circle"></i></button>`
          );
        }

        return `
          <tr>
            <td class="fw-semibold">${escapeHtml(r.nombre)}</td>
            <td class="text-muted">${escapeHtml(r.descripcion || "Sin descripción")}</td>
            <td class="text-center">
              <span class="badge rounded-pill ${uCount > 0 ? "text-bg-primary" : "text-bg-light border text-muted"}">
                ${uCount}
              </span>
            </td>
            <td><span class="badge rounded-pill ${esActivo ? "text-bg-success" : "text-bg-secondary"}">${escapeHtml(estTxt)}</span></td>
            <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${btns.join("")}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  function renderSelectorRoles(selectedId) {
    const target =
      selectedId && roles.some((r) => String(r.id) === String(selectedId))
        ? selectedId
        : roles[0]?.id || "";

    matrizRolSelect.innerHTML = roles
      .map(
        (r) =>
          `<option value="${escapeHtml(r.id)}" ${String(r.id) === String(target) ? "selected" : ""}>${escapeHtml(r.nombre)}</option>`
      )
      .join("");

    renderMatrizHead();
    renderMatriz(target);
  }

  function renderMatrizHead() {
    matrizTableHead.innerHTML = `
      <tr>
        <th scope="col">Módulo</th>
        ${actions.map((act) => `<th scope="col" class="text-center text-capitalize">${escapeHtml(act)}</th>`).join("")}
      </tr>
    `;
  }

  function renderMatriz(roleId) {
    const role = roles.find((r) => String(r.id) === String(roleId));
    if (!role) {
      matrizTableBody.innerHTML = `
        <tr>
          <td colspan="${actions.length + 1}" class="sigma-empty-state">No hay roles disponibles para configurar.</td>
        </tr>
      `;
      actualizarContadorPermisosMatriz();
      return;
    }

    const qMod = (matrizModuloSearch?.value || "").trim().toLowerCase();
    const modsFiltrados = modules.filter((m) => !qMod || String(m).toLowerCase().includes(qMod));

    if (!modsFiltrados.length) {
      matrizTableBody.innerHTML = `
        <tr>
          <td colspan="${actions.length + 1}" class="sigma-empty-state">No se encontraron módulos con ese filtro.</td>
        </tr>
      `;
      actualizarContadorPermisosMatriz();
      return;
    }

    const isAdminRole = String(role.nombre || role.id).trim().toLowerCase() === "administrador";

    matrizTableBody.innerHTML = modsFiltrados
      .map((mod) => {
        const modPerms = role.permisos?.[mod] || {};
        return `
          <tr>
            <td class="fw-semibold">${escapeHtml(mod)}</td>
            ${actions
              .map((act) => {
                const actLower = String(act).toLowerCase();
                const checked = Array.isArray(modPerms)
                  ? modPerms.map((x) => String(x).toLowerCase()).includes(actLower)
                  : Boolean(modPerms[act] ?? modPerms[actLower]);
                const locked =
                  isAdminRole &&
                  (String(mod).toLowerCase() === "roles y permisos" ||
                    (String(mod).toLowerCase() === "usuarios" && actLower === "ver"));
                const disabled = !canEdit || locked ? "disabled" : "";
                return `
                  <td class="text-center">
                    <div class="form-check form-switch d-inline-flex justify-content-center mb-0">
                      <input class="form-check-input" type="checkbox" role="switch"
                        data-mod="${escapeHtml(mod)}" data-act="${escapeHtml(act)}"
                        ${checked ? "checked" : ""} ${disabled}
                        aria-label="${escapeHtml(act)} en ${escapeHtml(mod)}" />
                    </div>
                  </td>
                `;
              })
              .join("")}
          </tr>
        `;
      })
      .join("");

    actualizarContadorPermisosMatriz();
  }

  async function cargarRoles(keepSelectedId) {
    hideAlert();
    try {
      const data = await apiRequest("/roles");
      roles = Array.isArray(data.roles) ? data.roles : [];
      modules = Array.isArray(data.modules) ? data.modules : [];
      actions = Array.isArray(data.actions) && data.actions.length ? data.actions : ["ver", "crear", "editar", "eliminar"];

      renderRolesFiltrados();
      renderSelectorRoles(keepSelectedId || matrizRolSelect.value);
      actualizarStats();
    } catch (err) {
      roles = [];
      modules = [];
      renderRolesFiltrados();
      renderMatriz("");
      actualizarStats();
      showAlert("warning", `No se pudo conectar con /api/roles: ${err.message}`, true);
    }
  }

  rolesSearch?.addEventListener("input", renderRolesFiltrados, { signal });
  rolesEstatusFilter?.addEventListener("change", renderRolesFiltrados, { signal });
  matrizRolSelect?.addEventListener("change", () => renderMatriz(matrizRolSelect.value), { signal });
  matrizModuloSearch?.addEventListener("input", () => renderMatriz(matrizRolSelect.value), { signal });
  matrizTableBody?.addEventListener("change", actualizarContadorPermisosMatriz, { signal });

  btnNuevoRol?.addEventListener("click", () => {
    if (!canCreate || !modalRol) return;
    formRol.reset();
    container.querySelector("#rolId").value = "";
    container.querySelector("#modalRolTitle").textContent = "Nuevo rol";
    modalRol.show();
  }, { signal });

  rolesBody.addEventListener("click", (e) => {
    const selBtn = e.target.closest("[data-select-role]");
    if (selBtn) {
      matrizRolSelect.value = selBtn.dataset.selectRole;
      renderMatriz(selBtn.dataset.selectRole);
      matrizForm.scrollIntoView({ behavior: "smooth", block: "nearest" });
      return;
    }

    const editBtn = e.target.closest("[data-edit-role]");
    if (editBtn && canEdit) {
      const role = roles.find((r) => String(r.id) === editBtn.dataset.editRole);
      if (!role || !modalRol) return;
      container.querySelector("#rolId").value = role.id;
      container.querySelector("#rolNombre").value = role.nombre || "";
      container.querySelector("#rolDescripcion").value = role.descripcion || "";
      container.querySelector("#rolEstatus").value = normalizarEstatus(role.estatus);
      container.querySelector("#modalRolTitle").textContent = "Editar rol";
      modalRol.show();
      return;
    }

    const delBtn = e.target.closest("[data-del-role]");
    if (delBtn && canDelete) {
      const role = roles.find((r) => String(r.id) === delBtn.dataset.delRole);
      if (!role || !modalDel) return;
      if (Number(role.usuariosCount || 0) > 0) {
        toast(`No se puede desactivar "${role.nombre}" porque tiene ${role.usuariosCount} usuario(s) activo(s).`, "warning");
        return;
      }
      rolAEliminar = role;
      container.querySelector("#textoEliminarRol").textContent =
        `El rol "${role.nombre}" pasará a estatus Inactivo y podrás reactivarlo luego desde Editar.`;
      modalDel.show();
    }
  }, { signal });

  formRol?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = container.querySelector("#rolId").value;
    const esEdicion = Boolean(id);
    if (esEdicion && !canEdit) return;
    if (!esEdicion && !canCreate) return;

    const payload = {
      nombre: container.querySelector("#rolNombre").value.trim(),
      descripcion: container.querySelector("#rolDescripcion").value.trim(),
      estatus: container.querySelector("#rolEstatus").value,
    };
    if (!payload.nombre) {
      toast("Ingresa un nombre para el rol.", "warning");
      return;
    }

    btnGuardarRol.disabled = true;
    try {
      let resp;
      if (esEdicion) {
        resp = await apiRequest(`/roles/${encodeURIComponent(id)}`, {
          method: "PUT",
          body: JSON.stringify(payload),
        });
        toast(`Rol "${payload.nombre}" actualizado.`, "success");
      } else {
        resp = await apiRequest("/roles", {
          method: "POST",
          body: JSON.stringify(payload),
        });
        toast(`Rol "${payload.nombre}" creado.`, "success");
      }
      modalRol?.hide();
      await cargarRoles(resp?.role?.id || id);
    } catch (err) {
      toast(err.message || "No se pudo guardar el rol.", "danger");
    } finally {
      btnGuardarRol.disabled = false;
    }
  }, { signal });

  btnConfirmarDel?.addEventListener("click", async () => {
    if (!rolAEliminar || !canDelete) return;
    btnConfirmarDel.disabled = true;
    try {
      await apiRequest(`/roles/${encodeURIComponent(rolAEliminar.id)}`, {
        method: "DELETE",
      });
      toast(`Rol "${rolAEliminar.nombre}" desactivado.`, "success");
      rolAEliminar = null;
      modalDel?.hide();
      await cargarRoles();
    } catch (err) {
      toast(err.message || "No se pudo desactivar el rol.", "danger");
    } finally {
      btnConfirmarDel.disabled = false;
    }
  }, { signal });

  matrizForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!canEdit) return;
    const roleId = matrizRolSelect.value;
    if (!roleId) return;

    const roleActual = roles.find((r) => String(r.id) === String(roleId));
    const permisos = {};
    modules.forEach((mod) => {
      permisos[mod] = {};
      const prev = roleActual?.permisos?.[mod] || {};
      actions.forEach((act) => {
        permisos[mod][act] = Array.isArray(prev)
          ? prev.map((x) => String(x).toLowerCase()).includes(String(act).toLowerCase())
          : Boolean(prev[act]);
      });
    });

    matrizTableBody.querySelectorAll('input[type="checkbox"]').forEach((chk) => {
      permisos[chk.dataset.mod][chk.dataset.act] = chk.checked;
    });

    btnGuardarPermisos.disabled = true;
    try {
      await apiRequest(`/roles/${encodeURIComponent(roleId)}/permisos`, {
        method: "PUT",
        body: JSON.stringify({ permisos }),
      });
      toast("Matriz de permisos guardada correctamente.", "success");
      await cargarRoles(roleId);
    } catch (err) {
      toast(err.message || "No se pudieron guardar los permisos.", "danger");
    } finally {
      btnGuardarPermisos.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = () => cargarRoles(matrizRolSelect.value);

  await cargarRoles();

  return () => {
    modalRol?.dispose();
    modalDel?.dispose();
  };
};
