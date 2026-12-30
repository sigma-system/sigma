/* ===== SIGMA · Roles y Matriz de Permisos (CRUD + persistencia + RBAC) ===== */
(async function () {
  const actor = await SigmaAuth.guardPermission("Roles y Permisos", "Ver");
  if (!actor) return;

  SigmaUI.renderSecuritySidebarUser(actor);

  const canCreate = SigmaAuth.can(actor, "Roles y Permisos", "Crear");
  const canEdit = SigmaAuth.can(actor, "Roles y Permisos", "Editar");
  const canDelete = SigmaAuth.can(actor, "Roles y Permisos", "Eliminar");

  const feedback = document.getElementById("feedback");
  const rolesBody = document.getElementById("rolesBody");
  const matrizRol = document.getElementById("matriz-rol");
  const matrizBody = document.getElementById("matrizBody");
  const matrizForm = document.getElementById("matrizForm");
  const btnGuardarPermisos = document.getElementById("btnGuardarPermisos");
  const btnNuevoRol = document.getElementById("btnNuevoRol");

  const modalNuevo = document.getElementById("modal-nuevo-rol");
  const modalEditar = document.getElementById("modal-editar-rol");
  const modalEliminar = document.getElementById("modal-eliminar-rol");
  const formNuevo = document.getElementById("formNuevoRol");
  const formEditar = document.getElementById("formEditarRol");
  const formEliminar = document.getElementById("formEliminarRol");

  if (btnNuevoRol && !canCreate) btnNuevoRol.hidden = true;
  if (btnGuardarPermisos && !canEdit) btnGuardarPermisos.hidden = true;

  let roles = [];
  let modules = [];
  let actions = [];
  let roleToDelete = null;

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

  function renderRolesTable() {
    rolesBody.innerHTML = roles
      .map((r) => {
        const badgeClass = r.estatus === "Activo" ? "badge-on" : "badge-off";
        const btns = [];
        if (canEdit) {
          btns.push(
            `<button type="button" class="btn btn-soft btn-sm" data-edit-role="${SigmaUI.escapeHtml(r.id)}">Editar</button>`
          );
        }
        if (canDelete && !r.isSystem) {
          btns.push(
            `<button type="button" class="btn btn-soft btn-danger-soft btn-sm" data-del-role="${SigmaUI.escapeHtml(r.id)}">Eliminar</button>`
          );
        }
        return `
          <tr>
            <td data-label="Rol" class="cell-strong">${SigmaUI.escapeHtml(r.nombre)}</td>
            <td data-label="Descripción" class="cell-muted">${SigmaUI.escapeHtml(r.descripcion)}</td>
            <td data-label="Estatus"><span class="badge ${badgeClass}">${SigmaUI.escapeHtml(r.estatus)}</span></td>
            <td class="cell-actions"><div class="actions">${btns.join("") || `<span class="cell-muted">Base</span>`}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  function renderRoleSelector(selectedId) {
    const target = selectedId && roles.some((r) => r.id === selectedId)
      ? selectedId
      : (roles.find((r) => r.id === "secretaria")?.id || roles[0]?.id || "");
    matrizRol.innerHTML = roles
      .map(
        (r) =>
          `<option value="${SigmaUI.escapeHtml(r.id)}" ${r.id === target ? "selected" : ""}>${SigmaUI.escapeHtml(r.nombre)}</option>`
      )
      .join("");
    renderMatrix(target);
  }

  function renderMatrix(roleId) {
    const role = roles.find((r) => r.id === roleId);
    if (!role) {
      matrizBody.innerHTML = "";
      return;
    }

    matrizBody.innerHTML = modules
      .map((mod) => {
        const perms = role.permisos?.[mod] || {};
        return `
          <tr>
            <td data-label="Módulo" class="cell-strong">${SigmaUI.escapeHtml(mod)}</td>
            ${actions
              .map((act) => {
                const lockedAdmin =
                  role.id === "administrador" &&
                  (mod === "Roles y Permisos" || (mod === "Usuarios" && act === "Ver"));
                const checked = perms[act] ? "checked" : "";
                const disabled = !canEdit || lockedAdmin ? "disabled" : "";
                return `
                  <td data-label="${SigmaUI.escapeHtml(act)}">
                    <label class="switch">
                      <input type="checkbox" data-mod="${SigmaUI.escapeHtml(mod)}" data-act="${SigmaUI.escapeHtml(act)}" ${checked} ${disabled}>
                      <span class="switch-track"></span>
                      <span class="visually-hidden">${SigmaUI.escapeHtml(act)} en ${SigmaUI.escapeHtml(mod)}</span>
                    </label>
                  </td>
                `;
              })
              .join("")}
          </tr>
        `;
      })
      .join("");
  }

  async function loadRoles(keepSelected) {
    try {
      const data = await SigmaAPI.get("/api/roles");
      roles = data.roles || [];
      modules = data.modules || [];
      actions = data.actions || [];
      renderRolesTable();
      renderRoleSelector(keepSelected || matrizRol.value);
    } catch (err) {
      SigmaUI.showAlert(feedback, "error", err.message || "Error al cargar roles.");
    }
  }

  matrizRol?.addEventListener("change", () => renderMatrix(matrizRol.value));

  matrizForm?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!canEdit) return;
    const roleId = matrizRol.value;
    const permisos = {};
    for (const mod of modules) {
      permisos[mod] = {};
      for (const act of actions) permisos[mod][act] = false;
    }
    matrizBody.querySelectorAll('input[type="checkbox"]').forEach((chk) => {
      permisos[chk.dataset.mod][chk.dataset.act] = chk.checked;
    });

    btnGuardarPermisos.disabled = true;
    try {
      await SigmaAPI.put(`/api/roles/${encodeURIComponent(roleId)}/permisos`, { permisos });
      SigmaUI.showAlert(feedback, "success", "Matriz de permisos guardada correctamente.");
      await loadRoles(roleId);
    } catch (err) {
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudieron guardar los permisos.");
    } finally {
      btnGuardarPermisos.disabled = false;
    }
  });

  btnNuevoRol?.addEventListener("click", (e) => {
    e.preventDefault();
    formNuevo.reset();
    openModal(modalNuevo);
  });

  rolesBody.addEventListener("click", (e) => {
    const editBtn = e.target.closest("[data-edit-role]");
    if (editBtn) {
      const role = roles.find((r) => r.id === editBtn.dataset.editRole);
      if (!role) return;
      formEditar.elements.id.value = role.id;
      formEditar.elements.nombre.value = role.nombre;
      formEditar.elements.descripcion.value = role.descripcion || "";
      formEditar.elements.estatus.value = role.estatus;
      openModal(modalEditar);
      return;
    }

    const delBtn = e.target.closest("[data-del-role]");
    if (delBtn) {
      const role = roles.find((r) => r.id === delBtn.dataset.delRole);
      if (!role) return;
      roleToDelete = role;
      const msg = document.getElementById("deleteRoleText");
      if (msg) {
        msg.textContent = `Se eliminará el rol "${role.nombre}" y sus permisos asignados. Esta acción no se puede deshacer.`;
      }
      openModal(modalEliminar);
    }
  });

  formNuevo?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      const data = await SigmaAPI.post("/api/roles", {
        nombre: formNuevo.elements.nombre.value.trim(),
        descripcion: formNuevo.elements.descripcion.value.trim(),
        estatus: formNuevo.elements.estatus.value,
      });
      closeModal(modalNuevo);
      SigmaUI.showAlert(feedback, "success", `Rol "${data.role.nombre}" creado.`);
      await loadRoles(data.role.id);
    } catch (err) {
      closeModal(modalNuevo);
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudo crear el rol.");
    }
  });

  formEditar?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = formEditar.elements.id.value;
    try {
      const data = await SigmaAPI.put(`/api/roles/${encodeURIComponent(id)}`, {
        nombre: formEditar.elements.nombre.value.trim(),
        descripcion: formEditar.elements.descripcion.value.trim(),
        estatus: formEditar.elements.estatus.value,
      });
      closeModal(modalEditar);
      SigmaUI.showAlert(feedback, "success", `Rol "${data.role.nombre}" actualizado.`);
      await loadRoles(id);
    } catch (err) {
      closeModal(modalEditar);
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudo actualizar el rol.");
    }
  });

  formEliminar?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!roleToDelete) return;
    try {
      await SigmaAPI.del(`/api/roles/${encodeURIComponent(roleToDelete.id)}`);
      closeModal(modalEliminar);
      SigmaUI.showAlert(feedback, "success", `Rol "${roleToDelete.nombre}" eliminado.`);
      roleToDelete = null;
      await loadRoles();
    } catch (err) {
      closeModal(modalEliminar);
      SigmaUI.showAlert(feedback, "error", err.message || "No se pudo eliminar el rol.");
    }
  });

  await loadRoles("secretaria");
})();
