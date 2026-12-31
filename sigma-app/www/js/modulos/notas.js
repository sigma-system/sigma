/* ===== SIGMA · Módulo AJAX: Notas y Boletín (Filtros en cascada) ===== */
window.initModuloNotas = async function (container, ctx) {
  const { signal, rolActivo, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml, iniciales } = ctx;

  const PESOS = [0.25, 0.25, 0.25, 0.25];
  const MIN_APROBATORIA = 10;
  const clamp = (v) => Math.min(20, Math.max(0, v));
  const calcDef = (vals) =>
    PESOS.reduce(
      (sum, peso, i) => sum + (vals[i] === "" || vals[i] == null || Number.isNaN(Number(vals[i])) ? 0 : clamp(Number(vals[i]))) * peso,
      0
    );

  const canView = tienePermiso(moduloNombre, "ver");
  const canWrite = tienePermiso(moduloNombre, "crear") || tienePermiso(moduloNombre, "editar");
  const esEstudiante = rolActivo === "estudiante";

  const alertEl = container.querySelector("#notasAlert");
  const tabDocenteLi = container.querySelector("#notasTabDocenteLi");
  const tabDocenteBtn = container.querySelector("#notasTabDocenteBtn");
  const tabEstBtn = container.querySelector("#notasTabEstBtn");
  const paneDocente = container.querySelector("#paneNotasDocente");
  const paneEst = container.querySelector("#paneNotasEstudiante");

  const formDocente = container.querySelector("#notasForm");
  const selPeriodo = container.querySelector("#notasPeriodo");
  const selCarrera = container.querySelector("#notasCarrera");
  const selMateria = container.querySelector("#notasMateria");
  const selSeccion = container.querySelector("#notasSeccion");
  const searchDocente = container.querySelector("#notasSearch");
  const estadoDocente = container.querySelector("#notasEstadoFilter");
  const contextLabel = container.querySelector("#notasContextLabel");
  const tbodyDocente = container.querySelector("#notasTableBody");
  const btnGuardar = container.querySelector("#btnGuardarNotas");
  const permisoHint = container.querySelector("#notasPermisoHint");

  const selBolPeriodo = container.querySelector("#bolPeriodo");
  const searchBol = container.querySelector("#bolSearch");
  const estadoBol = container.querySelector("#bolEstadoFilter");
  const tbodyBol = container.querySelector("#bolTableBody");

  const modalEl = container.querySelector("#modalDetalleNota");
  const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
  const formDetalle = container.querySelector("#formDetalleNota");
  const btnAplicarDet = container.querySelector("#btnAplicarDetalleNota");

  let estudiantes = [];
  let notasMap = {};
  let canEditBackend = canWrite;
  let boletinRows = [];

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-notas><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-notas]")?.addEventListener("click", recargarTodo, { signal });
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

  function actualizarContextLabel() {
    if (!contextLabel) return;
    const parts = [];
    if (selCarrera?.value) parts.push(selCarrera.options[selCarrera.selectedIndex]?.text || "");
    if (selMateria?.value) parts.push(selMateria.options[selMateria.selectedIndex]?.text || "");
    if (selSeccion?.value) parts.push(`Sección ${selSeccion.options[selSeccion.selectedIndex]?.text || ""}`);
    contextLabel.textContent = parts.length ? parts.join(" · ") : "Selecciona periodo, carrera y materia";
  }

  if (!canView) {
    tbodyDocente.innerHTML = `<tr><td colspan="7" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver Notas.</td></tr>`;
    tbodyBol.innerHTML = `<tr><td colspan="7" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver el boletín.</td></tr>`;
    if (btnGuardar) btnGuardar.classList.add("d-none");
    return () => modal?.dispose();
  }

  if (esEstudiante) {
    tabDocenteLi?.classList.add("d-none");
    tabDocenteBtn?.classList.remove("active");
    paneDocente?.classList.remove("show", "active");
    tabEstBtn?.classList.add("active");
    paneEst?.classList.add("show", "active");
  }

  function actualizarStatsDocente() {
    let aprobados = 0;
    let suma = 0;
    estudiantes.forEach((e) => {
      const d = calcDef(notasMap[e.id] || [null, null, null, null]);
      suma += d;
      if (d >= MIN_APROBATORIA) aprobados++;
    });
    const reprobados = estudiantes.length - aprobados;
    const prom = estudiantes.length ? suma / estudiantes.length : 0;

    container.querySelector("#statNotasTotal").textContent = estudiantes.length;
    container.querySelector("#statNotasAprobados").textContent = aprobados;
    container.querySelector("#statNotasReprobados").textContent = reprobados;
    container.querySelector("#statNotasPromedio").textContent = prom.toFixed(2);
  }

  function renderDocente() {
    actualizarContextLabel();
    const editable = canWrite && canEditBackend;
    if (btnGuardar) btnGuardar.disabled = !editable || !estudiantes.length;
    if (permisoHint) {
      permisoHint.textContent = editable
        ? "Modo edición activo: los cambios se recalculan al instante."
        : "Solo lectura: no tienes permisos para modificar calificaciones.";
    }

    if (!selMateria.value) {
      tbodyDocente.innerHTML = `
        <tr>
          <td colspan="7" class="sigma-empty-state">
            <i class="bi bi-journal-text d-block mb-2"></i>
            Selecciona periodo, carrera y materia para cargar las calificaciones.
          </td>
        </tr>
      `;
      actualizarStatsDocente();
      return;
    }

    const q = (searchDocente?.value || "").trim().toLowerCase();
    const est = (estadoDocente?.value || "").trim();

    const filtrados = estudiantes.filter((e) => {
      const vals = notasMap[e.id] || [null, null, null, null];
      const def = calcDef(vals);
      const matchQ =
        !q ||
        String(e.nombre || "").toLowerCase().includes(q) ||
        String(e.cedula || "").toLowerCase().includes(q);
      const matchEst =
        !est ||
        (est === "aprobado" && def >= MIN_APROBATORIA) ||
        (est === "reprobado" && def < MIN_APROBATORIA);
      return matchQ && matchEst;
    });

    if (!filtrados.length) {
      tbodyDocente.innerHTML = `
        <tr>
          <td colspan="7" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            No se encontraron resultados.
          </td>
        </tr>
      `;
      actualizarStatsDocente();
      return;
    }

    tbodyDocente.innerHTML = filtrados
      .map((e) => {
        const vals = notasMap[e.id] || [null, null, null, null];
        const def = calcDef(vals);
        return `
          <tr data-est-id="${escapeHtml(e.id)}">
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="sigma-avatar">${escapeHtml(iniciales(e.nombre))}</span>
                <span class="fw-semibold">${escapeHtml(e.nombre)}</span>
              </div>
            </td>
            ${[0, 1, 2, 3]
              .map(
                (i) => `
                  <td class="text-center">
                    <input type="number" class="form-control form-control-sm sigma-nota-input mx-auto"
                      min="0" max="20" step="0.1" data-corte="${i}"
                      value="${vals[i] ?? ""}" ${editable ? "" : "readonly"} />
                  </td>
                `
              )
              .join("")}
            <td class="text-center fw-bold ${def >= MIN_APROBATORIA ? "text-success" : "text-danger"}" data-def-cell>${def.toFixed(1)}</td>
            <td class="text-end">
              <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-open-detalle="${escapeHtml(e.id)}" title="Ver detalle">
                <i class="bi bi-sliders2"></i>
              </button>
            </td>
          </tr>
        `;
      })
      .join("");

    actualizarStatsDocente();
  }

  function renderBoletin() {
    const q = (searchBol?.value || "").trim().toLowerCase();
    const est = (estadoBol?.value || "").trim();

    const filtrados = boletinRows.filter((r) => {
      const matchQ =
        !q ||
        String(r.materia || "").toLowerCase().includes(q) ||
        String(r.carrera || "").toLowerCase().includes(q);
      const aprobada = Boolean(r.aprobada);
      const matchEst =
        !est ||
        (est === "aprobada" && aprobada) ||
        (est === "reprobada" && !aprobada);
      return matchQ && matchEst;
    });

    const aprobadas = boletinRows.filter((r) => r.aprobada).length;
    const reprobadas = boletinRows.length - aprobadas;
    const prom = boletinRows.length
      ? boletinRows.reduce((s, r) => s + Number(r.definitiva || 0), 0) / boletinRows.length
      : 0;

    container.querySelector("#statBolTotal").textContent = boletinRows.length;
    container.querySelector("#statBolAprobadas").textContent = aprobadas;
    container.querySelector("#statBolReprobadas").textContent = reprobadas;
    container.querySelector("#statBolPromedio").textContent = prom.toFixed(2);

    if (!filtrados.length) {
      tbodyBol.innerHTML = `
        <tr>
          <td colspan="7" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            No se encontraron resultados.
          </td>
        </tr>
      `;
      return;
    }

    tbodyBol.innerHTML = filtrados
      .map((r) => {
        const cortes = PESOS.map((_, i) => r.cortes?.[i] ?? "—");
        const def = Number(r.definitiva || 0);
        return `
          <tr>
            <td>
              <div class="fw-semibold">${escapeHtml(r.materia)}</div>
              ${r.carrera ? `<div class="small text-muted">${escapeHtml(r.carrera)}</div>` : ""}
            </td>
            ${cortes.map((x) => `<td class="text-center">${escapeHtml(x)}</td>`).join("")}
            <td class="text-center fw-bold ${r.aprobada ? "text-success" : "text-danger"}">${def.toFixed(1)}</td>
            <td class="text-end">
              ${
                r.aprobada
                  ? '<span class="badge rounded-pill text-bg-success">Aprobada</span>'
                  : '<span class="badge rounded-pill text-bg-danger">Reprobada</span>'
              }
            </td>
          </tr>
        `;
      })
      .join("");
  }

  async function cargarFiltros({ nivel = "inicial" } = {}) {
    hideAlert();
    const params = new URLSearchParams();
    if (selPeriodo?.value) params.set("periodo", selPeriodo.value);
    if (nivel !== "periodo" && selCarrera?.value) params.set("carrera_id", selCarrera.value);
    if (nivel === "materia" && selMateria?.value) params.set("materia_id", selMateria.value);

    try {
      const data = await apiRequest(`/academico/filtros?${params.toString()}`);

      if (nivel === "inicial" || nivel === "periodo") {
        const periodos = Array.isArray(data.periodos) ? data.periodos : [];
        if (!periodos.length) {
          setSelectEmpty(selPeriodo, "Sin períodos activos", true);
          setSelectEmpty(selBolPeriodo, "Sin períodos activos", true);
          setSelectEmpty(selCarrera, "Sin oferta disponible", true);
          setSelectEmpty(selMateria, "Sin oferta disponible", true);
          setSelectEmpty(selSeccion, "Sin oferta disponible", true);
          return;
        }

        if (nivel === "inicial") {
          const opts = periodos.map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`).join("");
          const activo = periodos.find((p) => p.nombre === data.periodoActivo) || periodos[0];
          if (selPeriodo) {
            selPeriodo.innerHTML = opts;
            selPeriodo.disabled = false;
            selPeriodo.value = String(activo.id);
          }
          if (selBolPeriodo) {
            selBolPeriodo.innerHTML = opts;
            selBolPeriodo.disabled = false;
            selBolPeriodo.value = String(activo.id);
          }
        }

        const carreras = Array.isArray(data.carreras) ? data.carreras : [];
        if (!carreras.length) {
          setSelectEmpty(selCarrera, "Sin carreras ofertadas", true);
        } else {
          selCarrera.innerHTML =
            `<option value="">Selecciona carrera…</option>` +
            carreras.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.nombre)}</option>`).join("");
          selCarrera.disabled = false;
        }
        setSelectEmpty(selMateria, "Selecciona carrera…", true);
        setSelectEmpty(selSeccion, "Selecciona materia…", true);
      }

      if (nivel === "carrera") {
        const materias = Array.isArray(data.materias) ? data.materias : [];
        if (!materias.length) {
          setSelectEmpty(selMateria, "Sin materias ofertadas", true);
        } else {
          selMateria.innerHTML =
            `<option value="">Selecciona materia…</option>` +
            materias
              .map((m) => `<option value="${escapeHtml(m.id)}">${escapeHtml(m.codigo ? `${m.codigo} · ${m.nombre}` : m.nombre)}</option>`)
              .join("");
          selMateria.disabled = false;
        }
        setSelectEmpty(selSeccion, "Selecciona materia…", true);
      }

      if (nivel === "materia") {
        const secciones = Array.isArray(data.secciones) ? data.secciones : [];
        if (!secciones.length) {
          setSelectEmpty(selSeccion, "Sin secciones", true);
        } else {
          selSeccion.innerHTML =
            `<option value="">Todas</option>` +
            secciones.map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
          selSeccion.disabled = false;
        }
      }
    } catch (err) {
      showAlert("warning", `No se pudieron cargar los filtros académicos: ${err.message}`, true);
    }
  }

  async function cargarNotasDocente() {
    if (esEstudiante || !selPeriodo.value || !selCarrera.value || !selMateria.value) {
      estudiantes = [];
      notasMap = {};
      renderDocente();
      return;
    }

    hideAlert();
    tbodyDocente.innerHTML = `
      <tr>
        <td colspan="7" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando calificaciones…
        </td>
      </tr>
    `;

    const params = new URLSearchParams({
      periodo: selPeriodo.value,
      carrera_id: selCarrera.value,
      materia_id: selMateria.value,
    });
    if (selSeccion?.value) params.set("seccion", selSeccion.value);

    try {
      const data = await apiRequest(`/notas?${params.toString()}`);
      estudiantes = Array.isArray(data.estudiantes) ? data.estudiantes : [];
      const saved = data.notas || {};
      notasMap = {};
      estudiantes.forEach((e) => {
        notasMap[e.id] = Array.isArray(saved[e.id]) ? [...saved[e.id]] : [null, null, null, null];
      });
      canEditBackend = data.canEdit !== undefined ? Boolean(data.canEdit) : canWrite;
      renderDocente();
      if (data.message && !estudiantes.length) showAlert("info", data.message);
    } catch (err) {
      estudiantes = [];
      notasMap = {};
      renderDocente();
      showAlert("warning", `No se pudo conectar con /api/notas: ${err.message}`, true);
    }
  }

  async function cargarBoletin() {
    if (!selBolPeriodo?.value) {
      boletinRows = [];
      renderBoletin();
      return;
    }

    tbodyBol.innerHTML = `
      <tr>
        <td colspan="7" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando boletín…
        </td>
      </tr>
    `;

    try {
      const data = await apiRequest(
        `/notas/boletin?periodo=${encodeURIComponent(selBolPeriodo.value)}`
      );
      boletinRows = Array.isArray(data.rows) ? data.rows : [];
      renderBoletin();
    } catch (err) {
      boletinRows = [];
      renderBoletin();
      if (esEstudiante) {
        showAlert("warning", `No se pudo conectar con /api/notas/boletin: ${err.message}`, true);
      }
    }
  }

  async function recargarTodo() {
    await cargarFiltros({ nivel: "inicial" });
    await Promise.all([
      esEstudiante ? Promise.resolve() : cargarNotasDocente(),
      cargarBoletin(),
    ]);
  }

  selPeriodo?.addEventListener("change", async () => {
    estudiantes = [];
    notasMap = {};
    await cargarFiltros({ nivel: "periodo" });
    renderDocente();
  }, { signal });

  selCarrera?.addEventListener("change", async () => {
    estudiantes = [];
    notasMap = {};
    if (!selCarrera.value) {
      setSelectEmpty(selMateria, "Selecciona carrera…", true);
      setSelectEmpty(selSeccion, "Selecciona materia…", true);
      renderDocente();
      return;
    }
    await cargarFiltros({ nivel: "carrera" });
    renderDocente();
  }, { signal });

  selMateria?.addEventListener("change", async () => {
    estudiantes = [];
    notasMap = {};
    if (!selMateria.value) {
      setSelectEmpty(selSeccion, "Selecciona materia…", true);
      renderDocente();
      return;
    }
    await cargarFiltros({ nivel: "materia" });
    await cargarNotasDocente();
  }, { signal });

  selSeccion?.addEventListener("change", cargarNotasDocente, { signal });

  tbodyDocente.addEventListener("input", (e) => {
    const input = e.target.closest("input[data-corte]");
    if (!input) return;
    const tr = input.closest("tr[data-est-id]");
    if (!tr) return;

    if (input.value !== "" && (Number(input.value) < 0 || Number(input.value) > 20)) {
      input.value = clamp(Number(input.value));
    }

    const estId = tr.dataset.estId;
    const corteIdx = Number(input.dataset.corte);
    if (!notasMap[estId]) notasMap[estId] = [null, null, null, null];
    notasMap[estId][corteIdx] = input.value === "" ? null : Number(input.value);

    const def = calcDef(notasMap[estId]);
    const defCell = tr.querySelector("[data-def-cell]");
    if (defCell) {
      defCell.textContent = def.toFixed(1);
      defCell.className = `text-center fw-bold ${def >= MIN_APROBATORIA ? "text-success" : "text-danger"}`;
    }
    actualizarStatsDocente();
  }, { signal });

  tbodyDocente.addEventListener("click", (e) => {
    const btn = e.target.closest("[data-open-detalle]");
    if (!btn || !modal) return;
    const estId = btn.dataset.openDetalle;
    const est = estudiantes.find((x) => String(x.id) === String(estId));
    if (!est) return;

    const editable = canWrite && canEditBackend;
    const vals = notasMap[estId] || [null, null, null, null];
    container.querySelector("#detalleNotaEstId").value = estId;
    container.querySelector("#modalDetalleNotaTitle").textContent = est.nombre || "Calificaciones";
    [1, 2, 3, 4].forEach((n) => {
      const inp = container.querySelector(`#detCorte${n}`);
      inp.value = vals[n - 1] ?? "";
      inp.readOnly = !editable;
    });
    const def = calcDef(vals);
    const prev = container.querySelector("#detDefPreview");
    prev.textContent = def.toFixed(1);
    prev.className = `h5 fw-bold mb-0 ${def >= MIN_APROBATORIA ? "text-success" : "text-danger"}`;
    if (btnAplicarDet) btnAplicarDet.classList.toggle("d-none", !editable);
    modal.show();
  }, { signal });

  formDetalle?.addEventListener("input", () => {
    const vals = [1, 2, 3, 4].map((n) => container.querySelector(`#detCorte${n}`).value);
    const def = calcDef(vals);
    const prev = container.querySelector("#detDefPreview");
    prev.textContent = def.toFixed(1);
    prev.className = `h5 fw-bold mb-0 ${def >= MIN_APROBATORIA ? "text-success" : "text-danger"}`;
  }, { signal });

  formDetalle?.addEventListener("submit", (e) => {
    e.preventDefault();
    if (!(canWrite && canEditBackend)) return;
    const estId = container.querySelector("#detalleNotaEstId").value;
    notasMap[estId] = [1, 2, 3, 4].map((n) => {
      const val = container.querySelector(`#detCorte${n}`).value;
      return val === "" ? null : clamp(Number(val));
    });
    modal?.hide();
    renderDocente();
    toast("Notas actualizadas en pantalla. Pulsa «Guardar notas» para confirmar.", "info");
  }, { signal });

  formDocente?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!(canWrite && canEditBackend)) return;
    if (!selPeriodo.value || !selCarrera.value || !selMateria.value) {
      toast("Selecciona periodo, carrera y materia antes de guardar.", "warning");
      return;
    }

    btnGuardar.disabled = true;
    try {
      await apiRequest("/notas", {
        method: "POST",
        body: JSON.stringify({
          periodo: selPeriodo.value,
          carrera_id: selCarrera.value,
          materia_id: selMateria.value,
          seccion: selSeccion?.value || null,
          notas: notasMap,
        }),
      });
      toast("Notas guardadas correctamente (25 % cada corte).", "success");
    } catch (err) {
      toast(err.message || "No se pudieron guardar las notas.", "danger");
    } finally {
      btnGuardar.disabled = false;
    }
  }, { signal });

  searchDocente?.addEventListener("input", renderDocente, { signal });
  estadoDocente?.addEventListener("change", renderDocente, { signal });

  selBolPeriodo?.addEventListener("change", cargarBoletin, { signal });
  searchBol?.addEventListener("input", renderBoletin, { signal });
  estadoBol?.addEventListener("change", renderBoletin, { signal });

  window.__sigmaModuleRefresh = recargarTodo;

  await cargarFiltros({ nivel: "inicial" });
  renderDocente();
  await cargarBoletin();

  return () => modal?.dispose();
};
