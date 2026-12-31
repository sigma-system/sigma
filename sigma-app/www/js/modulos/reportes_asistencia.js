/* ===== SIGMA · Módulo AJAX: Reportes de Asistencia (Por período y carrera real) ===== */
window.initModuloReportes = async function (container, ctx) {
  const { signal, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const alertEl = container.querySelector("#reportesAlert");
  const limiteAlertEl = container.querySelector("#reportesLimiteAlert");
  const selPeriodo = container.querySelector("#repPeriodo");
  const selCarrera = container.querySelector("#repCarrera");
  const searchInput = container.querySelector("#repSearch");
  const estadoFilter = container.querySelector("#repEstadoFilter");
  const tbody = container.querySelector("#repTableBody");
  const btnCsv = container.querySelector("#btnExportarReporteCsv");

  const modalEl = container.querySelector("#modalDetalleReporte");
  const modal = modalEl ? new bootstrap.Modal(modalEl) : null;

  let rowsCache = [];
  let limiteInasistencias = 25;

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-rep><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-rep]")?.addEventListener("click", recargarTodo, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  function setSelectEmpty(sel, placeholder, disable = true) {
    if (!sel) return;
    sel.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>`;
    sel.value = "";
    sel.disabled = disable;
  }

  if (!canView) {
    tbody.innerHTML = `<tr><td colspan="6" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver Reportes de Asistencia.</td></tr>`;
    return () => modal?.dispose();
  }

  function actualizarResumen() {
    const total = rowsCache.length;
    const alerta = rowsCache.filter((r) => Boolean(r.superaLimite)).length;
    const alDia = total - alerta;
    const prom = total
      ? Math.round(rowsCache.reduce((s, r) => s + Number(r.pctAsistencia || 0), 0) / total)
      : 0;

    container.querySelector("#statRepTotal").textContent = total;
    container.querySelector("#statRepAlDia").textContent = alDia;
    container.querySelector("#statRepAlerta").textContent = alerta;
    container.querySelector("#statRepPromedio").textContent = `${prom}%`;

    if (btnCsv) btnCsv.disabled = total === 0;
  }

  function obtenerFiltrados() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    const est = (estadoFilter?.value || "").trim();

    return rowsCache.filter((r) => {
      const matchQ =
        !q ||
        String(r.materia || "").toLowerCase().includes(q) ||
        String(r.carrera || "").toLowerCase().includes(q);
      const matchEst =
        !est ||
        (est === "aldia" && !r.superaLimite) ||
        (est === "alerta" && Boolean(r.superaLimite));
      return matchQ && matchEst;
    });
  }

  function renderTabla() {
    const filtrados = obtenerFiltrados();

    if (!selPeriodo?.value) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="sigma-empty-state">
            <i class="bi bi-calendar-x d-block mb-2"></i>
            No hay períodos académicos registrados para generar el reporte.
          </td>
        </tr>
      `;
      return;
    }

    if (!filtrados.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            ${rowsCache.length ? "No se encontraron resultados con los filtros aplicados." : "No hay registros de asistencia para este período."}
          </td>
        </tr>
      `;
      return;
    }

    tbody.innerHTML = filtrados
      .map(
        (r, idx) => `
          <tr class="${r.superaLimite ? "sigma-row-alert" : ""}" style="cursor:pointer;" data-rep-idx="${idx}">
            <td>
              <div class="fw-semibold">${escapeHtml(r.materia)}</div>
              ${r.carrera ? `<div class="small text-muted">${escapeHtml(r.carrera)}</div>` : ""}
            </td>
            <td class="text-center">${escapeHtml(r.clases ?? 0)}</td>
            <td class="text-center text-success fw-semibold">${escapeHtml(r.asistencias ?? 0)}</td>
            <td class="text-center text-danger fw-semibold">${escapeHtml(r.inasistencias ?? 0)}</td>
            <td>
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1" style="height: 8px;">
                  <div class="progress-bar ${r.superaLimite ? "bg-danger" : "bg-success"}" style="width:${Number(r.pctAsistencia || 0)}%"></div>
                </div>
                <span class="small fw-bold text-nowrap">${Number(r.pctAsistencia || 0)}%</span>
              </div>
            </td>
            <td class="text-end text-nowrap">
              ${
                r.superaLimite
                  ? '<span class="badge rounded-pill text-bg-danger">Supera el límite</span>'
                  : '<span class="badge rounded-pill text-bg-success">Al día</span>'
              }
            </td>
          </tr>
        `
      )
      .join("");
  }

  async function cargarFiltros({ nivel = "inicial" } = {}) {
    hideAlert();
    const params = new URLSearchParams();
    if (nivel === "periodo" && selPeriodo?.value) params.set("periodo", selPeriodo.value);

    try {
      const data = await apiRequest(`/academico/filtros?${params.toString()}`);
      const periodos = Array.isArray(data.periodos) ? data.periodos : [];

      if (!periodos.length) {
        setSelectEmpty(selPeriodo, "Sin períodos registrados", true);
        setSelectEmpty(selCarrera, "Todas las carreras", true);
        rowsCache = [];
        actualizarResumen();
        renderTabla();
        return false;
      }

      if (nivel === "inicial") {
        const prev = selPeriodo.value;
        selPeriodo.innerHTML = periodos
          .map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`)
          .join("");
        selPeriodo.disabled = false;

        const activo =
          periodos.find((p) => String(p.id) === String(prev)) ||
          periodos.find((p) => p.nombre === data.periodoActivo) ||
          periodos[0];
        selPeriodo.value = String(activo.id);
      }

      const carreras = Array.isArray(data.carreras) ? data.carreras : [];
      if (!carreras.length) {
        setSelectEmpty(selCarrera, "Sin carreras en este período", true);
      } else {
        const prevCarrera = nivel === "inicial" ? selCarrera.value : "";
        selCarrera.innerHTML =
          `<option value="">Todas las carreras</option>` +
          carreras.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.nombre)}</option>`).join("");
        selCarrera.disabled = false;
        if (carreras.some((c) => String(c.id) === String(prevCarrera))) {
          selCarrera.value = String(prevCarrera);
        } else {
          selCarrera.value = "";
        }
      }

      return true;
    } catch (err) {
      setSelectEmpty(selPeriodo, "Sin períodos registrados", true);
      setSelectEmpty(selCarrera, "Todas las carreras", true);
      rowsCache = [];
      actualizarResumen();
      renderTabla();
      showAlert("warning", `No se pudieron cargar los filtros académicos: ${err.message}`, true);
      return false;
    }
  }

  async function cargarReporte() {
    hideAlert();
    limiteAlertEl?.classList.add("d-none");

    if (!selPeriodo?.value) {
      rowsCache = [];
      actualizarResumen();
      renderTabla();
      return;
    }

    tbody.innerHTML = `
      <tr>
        <td colspan="6" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando reporte…
        </td>
      </tr>
    `;

    const params = new URLSearchParams({ periodo: selPeriodo.value });
    if (selCarrera?.value) params.set("carrera_id", selCarrera.value);

    try {
      const data = await apiRequest(`/reportes/asistencia?${params.toString()}`);
      rowsCache = Array.isArray(data.rows) ? data.rows : [];
      limiteInasistencias = Number(data.limiteInasistencias ?? 25);

      const excede = Array.isArray(data.excede) ? data.excede : [];
      if (excede.length && limiteAlertEl) {
        limiteAlertEl.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-2"></i>Se superó el ${escapeHtml(limiteInasistencias)}% de inasistencias en: <strong>${excede.map(escapeHtml).join(", ")}</strong>.`;
        limiteAlertEl.classList.remove("d-none");
      }

      actualizarResumen();
      renderTabla();
    } catch (err) {
      rowsCache = [];
      actualizarResumen();
      tbody.innerHTML = `
        <tr>
          <td colspan="6" class="sigma-empty-state">
            <i class="bi bi-cloud-slash d-block mb-2"></i>
            No se pudo cargar el reporte de asistencia.
          </td>
        </tr>
      `;
      showAlert("warning", `No se pudo conectar con /api/reportes/asistencia: ${err.message}`, true);
    }
  }

  async function recargarTodo() {
    const ok = await cargarFiltros({ nivel: "inicial" });
    if (ok) await cargarReporte();
  }

  tbody.addEventListener("click", (e) => {
    const tr = e.target.closest("tr[data-rep-idx]");
    if (!tr || !modal) return;
    const filtrados = obtenerFiltrados();
    const r = filtrados[Number(tr.dataset.repIdx)];
    if (!r) return;

    const periodoLabel = selPeriodo.options[selPeriodo.selectedIndex]?.text || selPeriodo.value;
    const pctInas = r.clases ? ((Number(r.inasistencias || 0) / Number(r.clases)) * 100).toFixed(1) : "0.0";
    container.querySelector("#modalDetalleReporteTitle").textContent = r.materia;
    container.querySelector("#modalDetalleReporteBody").innerHTML = `
      <div class="d-flex flex-column gap-2">
        <div class="d-flex justify-content-between"><span class="text-muted">Periodo</span><strong>${escapeHtml(periodoLabel)}</strong></div>
        ${r.carrera ? `<div class="d-flex justify-content-between"><span class="text-muted">Carrera</span><strong>${escapeHtml(r.carrera)}</strong></div>` : ""}
        <div class="d-flex justify-content-between"><span class="text-muted">Clases impartidas</span><strong>${escapeHtml(r.clases ?? 0)}</strong></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Asistencias</span><strong class="text-success">${escapeHtml(r.asistencias ?? 0)}</strong></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Inasistencias</span><strong class="text-danger">${escapeHtml(r.inasistencias ?? 0)} (${pctInas}%)</strong></div>
        <div class="d-flex justify-content-between"><span class="text-muted">Límite permitido</span><strong>${escapeHtml(limiteInasistencias)}%</strong></div>
      </div>
    `;
    modal.show();
  }, { signal });

  btnCsv?.addEventListener("click", () => {
    if (!rowsCache.length) return;
    const periodoLabel = selPeriodo.options[selPeriodo.selectedIndex]?.text || selPeriodo.value;
    const header = ["Periodo", "Carrera", "Materia", "Clases", "Asistencias", "Inasistencias", "% Asistencia", "Estado"];
    const lines = [header.join(",")];
    rowsCache.forEach((r) => {
      const estado = r.superaLimite ? "Supera el límite" : "Al día";
      lines.push(
        [
          `"${String(periodoLabel).replace(/"/g, '""')}"`,
          `"${String(r.carrera || "").replace(/"/g, '""')}"`,
          `"${String(r.materia || "").replace(/"/g, '""')}"`,
          r.clases ?? 0,
          r.asistencias ?? 0,
          r.inasistencias ?? 0,
          r.pctAsistencia ?? 0,
          `"${estado}"`,
        ].join(",")
      );
    });
    const blob = new Blob([lines.join("\n")], { type: "text/csv;charset=utf-8;" });
    const url = URL.createObjectURL(blob);
    const a = document.createElement("a");
    a.href = url;
    a.download = `reporte_asistencia_${periodoLabel}.csv`;
    a.click();
    URL.revokeObjectURL(url);
    toast("Reporte CSV exportado.", "success");
  }, { signal });

  selPeriodo?.addEventListener("change", async () => {
    const ok = await cargarFiltros({ nivel: "periodo" });
    if (ok) await cargarReporte();
  }, { signal });

  selCarrera?.addEventListener("change", cargarReporte, { signal });
  searchInput?.addEventListener("input", renderTabla, { signal });
  estadoFilter?.addEventListener("change", renderTabla, { signal });

  window.__sigmaModuleRefresh = recargarTodo;

  await recargarTodo();

  return () => modal?.dispose();
};
