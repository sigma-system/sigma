/* ===== SIGMA · Módulo AJAX: Períodos Académicos ===== */
window.initModuloPeriodos = async function (container, ctx) {
  const { signal, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canEdit = tienePermiso(moduloNombre, "editar");
  const canDelete = tienePermiso(moduloNombre, "eliminar");

  const alertEl = container.querySelector("#periodosAlert");
  const tbody = container.querySelector("#periodosTableBody");
  const searchInput = container.querySelector("#periodosSearch");
  const estatusFilter = container.querySelector("#periodosEstatusFilter");
  const countLabel = container.querySelector("#periodosCountLabel");
  const btnNuevo = container.querySelector("#btnNuevoPeriodo");
  const btnLimpiar = container.querySelector("#btnLimpiarFiltrosPeriodos");

  const modalEl = container.querySelector("#modalPeriodo");
  const modalDelEl = container.querySelector("#modalEliminarPeriodo");
  const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
  const modalDel = modalDelEl ? new bootstrap.Modal(modalDelEl) : null;
  const form = container.querySelector("#formPeriodo");
  const btnGuardar = container.querySelector("#btnGuardarPeriodo");
  const btnConfirmarDel = container.querySelector("#btnConfirmarEliminarPeriodo");

  let periodosCache = [];
  let periodoADesactivar = null;

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-periodos><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-periodos]")?.addEventListener("click", cargarPeriodos, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (!canView) {
    if (btnNuevo) btnNuevo.classList.add("d-none");
    tbody.innerHTML = `<tr><td colspan="5" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver Períodos.</td></tr>`;
    return () => {
      modal?.dispose();
      modalDel?.dispose();
    };
  }

  if (btnNuevo && !canCreate) btnNuevo.classList.add("d-none");

  function actualizarResumen() {
    const activos = periodosCache.filter((p) => p.estatus === "Activo").length;
    const inactivos = periodosCache.length - activos;
    const actual = periodosCache.find((p) => p.esActual) || periodosCache.find((p) => p.estatus === "Activo");

    container.querySelector("#statPeriodosTotal").textContent = periodosCache.length;
    container.querySelector("#statPeriodosActivos").textContent = activos;
    container.querySelector("#statPeriodosInactivos").textContent = inactivos;
    container.querySelector("#statPeriodoActual").textContent = actual ? actual.nombre : "—";
  }

  function renderTabla() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    const est = (estatusFilter?.value || "").trim();

    const filtrados = periodosCache.filter((p) => {
      const matchQ = !q || String(p.nombre || "").toLowerCase().includes(q);
      const matchEst = !est || p.estatus === est;
      return matchQ && matchEst;
    });

    countLabel.textContent = `${filtrados.length} ${filtrados.length === 1 ? "registro" : "registros"}`;

    if (!filtrados.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="5" class="sigma-empty-state">
            <i class="bi bi-calendar-x d-block mb-2"></i>
            No se encontraron resultados.
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = filtrados
      .map((p) => {
        const esActivo = p.estatus === "Activo";
        const btns = [];
        if (canEdit && !esActivo) {
          btns.push(
            `<button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3" data-activate-id="${escapeHtml(p.id)}" title="Activar"><i class="bi bi-check-lg"></i></button>`
          );
        }
        if (canEdit) {
          btns.push(
            `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-id="${escapeHtml(p.id)}" title="Editar"><i class="bi bi-pencil"></i></button>`
          );
        }
        if (canDelete && esActivo) {
          btns.push(
            `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-id="${escapeHtml(p.id)}" title="Desactivar"><i class="bi bi-slash-circle"></i></button>`
          );
        }

        return `
          <tr>
            <td class="fw-semibold">
              ${escapeHtml(p.nombre)}
              ${p.esActual ? `<span class="badge rounded-pill text-bg-info ms-1">Vigente</span>` : ""}
            </td>
            <td class="text-nowrap">${escapeHtml(p.fecha_inicio || "—")}</td>
            <td class="text-nowrap">${escapeHtml(p.fecha_culminacion || "—")}</td>
            <td>
              <span class="badge rounded-pill ${esActivo ? "text-bg-success" : "text-bg-secondary"}">${escapeHtml(p.estatus)}</span>
            </td>
            <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${btns.join("") || `<span class="text-muted small">—</span>`}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  async function cargarPeriodos() {
    hideAlert();
    tbody.innerHTML = `
      <tr>
        <td colspan="5" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando períodos…
        </td>
      </tr>
    `;

    try {
      const data = await apiRequest("/periodos");
      periodosCache = Array.isArray(data.periodos) ? data.periodos : [];
      actualizarResumen();
      renderTabla();
    } catch (err) {
      periodosCache = [];
      actualizarResumen();
      tbody.innerHTML = `
        <tr>
          <td colspan="5" class="sigma-empty-state">
            <i class="bi bi-cloud-slash d-block mb-2"></i>
            No se pudieron cargar los períodos.
          </td>
        </tr>
      `;
      showAlert("warning", `No se pudo conectar con /api/periodos: ${err.message}`, true);
    }
  }

  btnNuevo?.addEventListener("click", () => {
    if (!canCreate || !modal) return;
    form.reset();
    container.querySelector("#periodoId").value = "";
    container.querySelector("#modalPeriodoTitle").textContent = "Nuevo período";
    modal.show();
  }, { signal });

  btnLimpiar?.addEventListener("click", () => {
    if (searchInput) searchInput.value = "";
    if (estatusFilter) estatusFilter.value = "";
    renderTabla();
  }, { signal });

  searchInput?.addEventListener("input", renderTabla, { signal });
  estatusFilter?.addEventListener("change", renderTabla, { signal });

  tbody.addEventListener("click", async (e) => {
    const actBtn = e.target.closest("[data-activate-id]");
    if (actBtn && canEdit) {
      actBtn.disabled = true;
      try {
        await apiRequest(`/periodos/${encodeURIComponent(actBtn.dataset.activateId)}/activar`, {
          method: "PATCH",
        });
        toast("Período activado correctamente.", "success");
        await cargarPeriodos();
      } catch (err) {
        toast(err.message || "No se pudo activar el período.", "danger");
      } finally {
        actBtn.disabled = false;
      }
      return;
    }

    const editBtn = e.target.closest("[data-edit-id]");
    if (editBtn && canEdit) {
      const p = periodosCache.find((x) => String(x.id) === editBtn.dataset.editId);
      if (!p || !modal) return;
      container.querySelector("#periodoId").value = p.id;
      container.querySelector("#periodoNombre").value = p.nombre || "";
      container.querySelector("#periodoInicio").value = p.fecha_inicio || "";
      container.querySelector("#periodoFin").value = p.fecha_culminacion || "";
      container.querySelector("#periodoEstatus").value = p.estatus || "Activo";
      container.querySelector("#modalPeriodoTitle").textContent = "Editar período";
      modal.show();
      return;
    }

    const delBtn = e.target.closest("[data-del-id]");
    if (delBtn && canDelete) {
      const p = periodosCache.find((x) => String(x.id) === delBtn.dataset.delId);
      if (!p || !modalDel) return;
      periodoADesactivar = p;
      container.querySelector("#textoEliminarPeriodo").textContent =
        `El período "${p.nombre}" pasará a estatus Inactivo y podrás reactivarlo luego.`;
      modalDel.show();
    }
  }, { signal });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = container.querySelector("#periodoId").value;
    const esEdicion = Boolean(id);
    if (esEdicion && !canEdit) return;
    if (!esEdicion && !canCreate) return;

    const payload = {
      nombre: container.querySelector("#periodoNombre").value.trim(),
      fecha_inicio: container.querySelector("#periodoInicio").value,
      fecha_culminacion: container.querySelector("#periodoFin").value,
      estatus: container.querySelector("#periodoEstatus").value,
    };

    if (!payload.nombre || !payload.fecha_inicio || !payload.fecha_culminacion) {
      toast("Completa nombre, fecha de inicio y fecha de culminación.", "warning");
      return;
    }
    if (payload.fecha_culminacion <= payload.fecha_inicio) {
      toast("La fecha de culminación debe ser posterior a la fecha de inicio.", "warning");
      return;
    }

    btnGuardar.disabled = true;
    try {
      if (esEdicion) {
        await apiRequest(`/periodos/${encodeURIComponent(id)}`, {
          method: "PUT",
          body: JSON.stringify(payload),
        });
        toast(`Período "${payload.nombre}" actualizado.`, "success");
      } else {
        await apiRequest("/periodos", {
          method: "POST",
          body: JSON.stringify(payload),
        });
        toast(`Período "${payload.nombre}" creado.`, "success");
      }
      modal?.hide();
      await cargarPeriodos();
    } catch (err) {
      toast(err.message || "No se pudo guardar el período.", "danger");
    } finally {
      btnGuardar.disabled = false;
    }
  }, { signal });

  btnConfirmarDel?.addEventListener("click", async () => {
    if (!periodoADesactivar || !canDelete) return;
    btnConfirmarDel.disabled = true;
    try {
      await apiRequest(`/periodos/${encodeURIComponent(periodoADesactivar.id)}`, {
        method: "DELETE",
      });
      toast(`Período "${periodoADesactivar.nombre}" desactivado.`, "success");
      periodoADesactivar = null;
      modalDel?.hide();
      await cargarPeriodos();
    } catch (err) {
      toast(err.message || "No se pudo desactivar el período.", "danger");
    } finally {
      btnConfirmarDel.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = cargarPeriodos;
  await cargarPeriodos();

  return () => {
    modal?.dispose();
    modalDel?.dispose();
  };
};
