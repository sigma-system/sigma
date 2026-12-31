/* ===== SIGMA · Módulo AJAX: Pase de Lista (Asistencias en cascada) ===== */
window.initModuloAsistencias = async function (container, ctx) {
  const { signal, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml, iniciales } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canSave = tienePermiso(moduloNombre, "crear") || tienePermiso(moduloNombre, "editar");

  const alertEl = container.querySelector("#asistenciasAlert");
  const form = container.querySelector("#asistenciaForm");
  const tbody = container.querySelector("#asisTableBody");
  const searchInput = container.querySelector("#asisSearch");
  const estadoFilter = container.querySelector("#asisEstadoFilter");
  const countLabel = container.querySelector("#asisCountLabel");
  const btnTodos = container.querySelector("#btnTodosPresentes");
  const btnGuardar = container.querySelector("#btnGuardarAsistencia");

  const selPeriodo = container.querySelector("#asisPeriodo");
  const selCarrera = container.querySelector("#asisCarrera");
  const selMateria = container.querySelector("#asisMateria");
  const selSeccion = container.querySelector("#asisSeccion");
  const inputFecha = container.querySelector("#asisFecha");
  const txtObs = container.querySelector("#asisObservacion");

  let estudiantes = [];
  let estados = {};

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-asis><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-asis]")?.addEventListener("click", cargarAsistencia, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (inputFecha) inputFecha.valueAsDate = new Date();
  if (btnGuardar && !canSave) btnGuardar.disabled = true;
  if (btnTodos && !canSave) btnTodos.disabled = true;

  if (!canView) {
    if (btnGuardar) btnGuardar.classList.add("d-none");
    if (btnTodos) btnTodos.classList.add("d-none");
    tbody.innerHTML = `<tr><td colspan="3" class="sigma-empty-state"><i class="bi bi-lock d-block mb-2"></i>No tienes permiso para ver asistencias.</td></tr>`;
    return;
  }

  function setSelectEmpty(sel, placeholder, disable = true) {
    if (!sel) return;
    sel.innerHTML = `<option value="">${escapeHtml(placeholder)}</option>`;
    sel.value = "";
    sel.disabled = disable;
  }

  function actualizarResumen() {
    const counts = { presente: 0, ausente: 0, justificado: 0 };
    estudiantes.forEach((e) => {
      const est = estados[e.id] || "presente";
      if (counts[est] != null) counts[est]++;
    });
    container.querySelector("#statAsisTotal").textContent = estudiantes.length;
    container.querySelector("#statAsisPresentes").textContent = counts.presente;
    container.querySelector("#statAsisAusentes").textContent = counts.ausente;
    container.querySelector("#statAsisJustificados").textContent = counts.justificado;
  }

  function renderTabla() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    const estFiltro = (estadoFilter?.value || "").trim();

    const filtrados = estudiantes.filter((e) => {
      const matchQ =
        !q ||
        String(e.nombre || "").toLowerCase().includes(q) ||
        String(e.cedula || "").toLowerCase().includes(q);
      const estActual = estados[e.id] || "presente";
      const matchEst = !estFiltro || estActual === estFiltro;
      return matchQ && matchEst;
    });

    countLabel.textContent = `${filtrados.length} ${filtrados.length === 1 ? "estudiante" : "estudiantes"}`;

    if (!estudiantes.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="3" class="sigma-empty-state">
            <i class="bi bi-calendar2-check d-block mb-2"></i>
            Selecciona periodo, carrera, materia, sección y fecha para cargar la lista de estudiantes.
          </td>
        </tr>
      `;
      actualizarResumen();
      return;
    }

    if (!filtrados.length) {
      tbody.innerHTML = `
        <tr>
          <td colspan="3" class="sigma-empty-state">
            <i class="bi bi-search d-block mb-2"></i>
            No se encontraron resultados con los filtros aplicados.
          </td>
        </tr>
      `;
      actualizarResumen();
      return;
    }

    tbody.innerHTML = filtrados
      .map((e) => {
        const chosen = estados[e.id] || "presente";
        const disabledAttr = canSave ? "" : "disabled";
        return `
          <tr>
            <td>
              <div class="d-flex align-items-center gap-2">
                <span class="sigma-avatar">${escapeHtml(iniciales(e.nombre))}</span>
                <span class="fw-semibold">${escapeHtml(e.nombre)}</span>
              </div>
            </td>
            <td class="text-nowrap text-muted">${escapeHtml(e.cedula || "—")}</td>
            <td class="text-end text-nowrap">
              <div class="btn-group btn-group-sm" role="group" aria-label="Estado de ${escapeHtml(e.nombre)}">
                ${[
                  ["presente", "Presente", "success"],
                  ["ausente", "Ausente", "danger"],
                  ["justificado", "Justificado", "warning"],
                ]
                  .map(
                    ([val, label, color]) => `
                      <input type="radio" class="btn-check" name="asis_estado_${escapeHtml(e.id)}"
                        id="asis_${escapeHtml(e.id)}_${val}" value="${val}" data-est-id="${escapeHtml(e.id)}"
                        ${chosen === val ? "checked" : ""} ${disabledAttr} />
                      <label class="btn btn-outline-${color}" for="asis_${escapeHtml(e.id)}_${val}">${label}</label>
                    `
                  )
                  .join("")}
              </div>
            </td>
          </tr>
        `;
      })
      .join("");

    actualizarResumen();
  }

  async function cargarFiltros({ nivel = "periodo" } = {}) {
    hideAlert();
    const params = new URLSearchParams();
    if (selPeriodo.value) params.set("periodo", selPeriodo.value);
    if (nivel !== "periodo" && selCarrera.value) params.set("carrera_id", selCarrera.value);
    if (nivel === "materia" && selMateria.value) params.set("materia_id", selMateria.value);

    try {
      const data = await apiRequest(`/academico/filtros?${params.toString()}`);

      if (nivel === "inicial" || nivel === "periodo") {
        const periodos = Array.isArray(data.periodos) ? data.periodos : [];
        if (!periodos.length) {
          setSelectEmpty(selPeriodo, "Sin períodos activos", true);
          setSelectEmpty(selCarrera, "Sin oferta disponible", true);
          setSelectEmpty(selMateria, "Sin oferta disponible", true);
          setSelectEmpty(selSeccion, "Sin oferta disponible", true);
          showAlert("info", "No hay períodos académicos activos registrados.");
          return;
        }

        if (nivel === "inicial") {
          selPeriodo.innerHTML = periodos
            .map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`)
            .join("");
          selPeriodo.disabled = false;
          const activo = periodos.find((p) => p.nombre === data.periodoActivo) || periodos[0];
          selPeriodo.value = String(activo.id);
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
          setSelectEmpty(selSeccion, "Sin secciones ofertadas", true);
        } else {
          selSeccion.innerHTML =
            `<option value="">Selecciona sección…</option>` +
            secciones.map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
          selSeccion.disabled = false;
        }
      }
    } catch (err) {
      showAlert("warning", `No se pudieron cargar los filtros académicos: ${err.message}`, true);
    }
  }

  async function cargarAsistencia() {
    hideAlert();
    if (!selPeriodo.value || !selCarrera.value || !selMateria.value || !selSeccion.value || !inputFecha.value) {
      estudiantes = [];
      estados = {};
      renderTabla();
      return;
    }

    tbody.innerHTML = `
      <tr>
        <td colspan="3" class="sigma-empty-state">
          <div class="spinner-border spinner-border-sm text-primary me-2" role="status"></div>
          Cargando estudiantes…
        </td>
      </tr>
    `;

    const params = new URLSearchParams({
      periodo: selPeriodo.value,
      carrera_id: selCarrera.value,
      materia_id: selMateria.value,
      seccion: selSeccion.value,
      fecha: inputFecha.value,
    });

    try {
      const data = await apiRequest(`/asistencias?${params.toString()}`);
      estudiantes = Array.isArray(data.estudiantes) ? data.estudiantes : [];
      const saved = data.record?.estados || {};
      estados = {};
      estudiantes.forEach((e) => {
        estados[e.id] = saved[e.id] || "presente";
      });
      txtObs.value = data.record?.observacion || "";
      renderTabla();
      if (data.message && !estudiantes.length) showAlert("info", data.message);
    } catch (err) {
      estudiantes = [];
      estados = {};
      renderTabla();
      showAlert("warning", `No se pudo conectar con /api/asistencias: ${err.message}`, true);
    }
  }

  selPeriodo?.addEventListener("change", async () => {
    estudiantes = [];
    estados = {};
    renderTabla();
    await cargarFiltros({ nivel: "periodo" });
  }, { signal });

  selCarrera?.addEventListener("change", async () => {
    estudiantes = [];
    estados = {};
    renderTabla();
    if (!selCarrera.value) {
      setSelectEmpty(selMateria, "Selecciona carrera…", true);
      setSelectEmpty(selSeccion, "Selecciona materia…", true);
      return;
    }
    await cargarFiltros({ nivel: "carrera" });
  }, { signal });

  selMateria?.addEventListener("change", async () => {
    estudiantes = [];
    estados = {};
    renderTabla();
    if (!selMateria.value) {
      setSelectEmpty(selSeccion, "Selecciona materia…", true);
      return;
    }
    await cargarFiltros({ nivel: "materia" });
  }, { signal });

  selSeccion?.addEventListener("change", cargarAsistencia, { signal });
  inputFecha?.addEventListener("change", cargarAsistencia, { signal });

  tbody.addEventListener("change", (e) => {
    const input = e.target.closest('input[type="radio"][data-est-id]');
    if (!input) return;
    estados[input.dataset.estId] = input.value;
    actualizarResumen();
    if (estadoFilter.value) renderTabla();
  }, { signal });

  searchInput?.addEventListener("input", renderTabla, { signal });
  estadoFilter?.addEventListener("change", renderTabla, { signal });

  btnTodos?.addEventListener("click", () => {
    if (!canSave || !estudiantes.length) return;
    estudiantes.forEach((e) => {
      estados[e.id] = "presente";
    });
    renderTabla();
    toast("Todos los estudiantes marcados como presentes.", "info");
  }, { signal });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    if (!canSave) return;
    if (!selPeriodo.value || !selCarrera.value || !selMateria.value || !selSeccion.value || !inputFecha.value) {
      toast("Selecciona periodo, carrera, materia, sección y fecha antes de guardar.", "warning");
      return;
    }

    btnGuardar.disabled = true;
    try {
      await apiRequest("/asistencias", {
        method: "POST",
        body: JSON.stringify({
          periodo: selPeriodo.value,
          carrera_id: selCarrera.value,
          materia_id: selMateria.value,
          seccion: selSeccion.value,
          fecha: inputFecha.value,
          observacion: txtObs.value.trim(),
          estados,
        }),
      });
      toast(`Asistencia guardada para el ${inputFecha.value}.`, "success");
    } catch (err) {
      toast(err.message || "No se pudo guardar la asistencia.", "danger");
    } finally {
      btnGuardar.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = async () => {
    await cargarFiltros({ nivel: "inicial" });
    await cargarAsistencia();
  };

  renderTabla();
  await cargarFiltros({ nivel: "inicial" });
};
