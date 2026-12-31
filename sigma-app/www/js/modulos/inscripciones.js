/* ===== SIGMA · Módulo AJAX: Inscripciones y Horarios ===== */
window.initModuloInscripciones = async function (container, ctx) {
  const { signal, usuario, rolActivo, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canDelete = tienePermiso(moduloNombre, "eliminar");
  const esEstudiante = rolActivo === "estudiante";

  const alertEl = container.querySelector("#insAlert");
  const selPeriodo = container.querySelector("#insPeriodo");
  const selCarrera = container.querySelector("#insCarrera");
  const selSemestre = container.querySelector("#insSemestre");
  const selSeccion = container.querySelector("#insSeccion");
  const selEstudiante = container.querySelector("#insEstudiante");
  const estWrap = container.querySelector("#insEstudianteWrap");
  const ofertaSearch = container.querySelector("#insOfertaSearch");
  const btnInscribir = container.querySelector("#btnInscribirSeleccion");
  const selLabel = container.querySelector("#insSeleccionadasLabel");

  let catalogos = { periodos: [], carreras: [], semestres: [], secciones: [], estudiantes: [] };
  let ofertaCache = [];
  let planillaActual = null;
  let horarioCache = [];
  const seleccionadas = new Set();

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-ins><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-ins]")?.addEventListener("click", recargarTodo, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (esEstudiante) {
    estWrap?.classList.add("d-none");
  }

  if (!canCreate) {
    btnInscribir?.classList.add("d-none");
  }

  if (!canView) {
    showAlert("warning", "No tienes permiso para ver Inscripciones.");
    return;
  }

  function estudianteActivoId() {
    if (esEstudiante) return usuario?.id ? Number(usuario.id) : null;
    return selEstudiante?.value ? Number(selEstudiante.value) : null;
  }

  function actualizarResumen() {
    const perLabel = selPeriodo.options[selPeriodo.selectedIndex]?.text || "—";
    const inscritas = planillaActual?.inscripcion_materias || [];
    const totalUC = inscritas.reduce(
      (sum, im) => sum + Number(im.profesor_seccion?.materia?.unidades_creditos || 0),
      0
    );

    container.querySelector("#statInsPeriodo").textContent = selPeriodo.value ? perLabel : "—";
    container.querySelector("#statInsOfertadas").textContent = ofertaCache.length;
    container.querySelector("#statInsInscritas").textContent = inscritas.length;
    container.querySelector("#statInsUC").textContent = totalUC;

    if (selLabel) selLabel.textContent = `${seleccionadas.size} ${seleccionadas.size === 1 ? "seleccionada" : "seleccionadas"}`;
    if (btnInscribir) btnInscribir.disabled = !canCreate || seleccionadas.size === 0 || !estudianteActivoId();
  }

  function renderOferta() {
    const q = (ofertaSearch?.value || "").trim().toLowerCase();
    const idsYaInscritos = new Set(
      (planillaActual?.inscripcion_materias || []).map((im) => Number(im.id_profesor_seccion))
    );

    const lista = ofertaCache.filter((o) => {
      const matNombre = o.materia?.nombre || "";
      const matCod = o.materia?.codigo || "";
      const profNombre = o.usuario ? `${o.usuario.nombres || ""} ${o.usuario.apellidos || ""}` : "";
      const secNombre = o.seccione?.nombre || "";
      return (
        !q ||
        matNombre.toLowerCase().includes(q) ||
        matCod.toLowerCase().includes(q) ||
        profNombre.toLowerCase().includes(q) ||
        secNombre.toLowerCase().includes(q)
      );
    });

    const tbody = container.querySelector("#insOfertaBody");
    if (!selCarrera.value || !selPeriodo.value) {
      tbody.innerHTML = `<tr><td colspan="6" class="sigma-empty-state">Selecciona período y carrera para consultar la oferta disponible.</td></tr>`;
      actualizarResumen();
      return;
    }

    if (!lista.length) {
      tbody.innerHTML = `<tr><td colspan="6" class="sigma-empty-state"><i class="bi bi-search d-block mb-2"></i>No se encontraron secciones ofertadas.</td></tr>`;
      actualizarResumen();
      return;
    }

    tbody.innerHTML = lista
      .map((o) => {
        const yaInscrita = idsYaInscritos.has(Number(o.id));
        const checked = seleccionadas.has(Number(o.id));
        const prof = o.usuario ? `${o.usuario.nombres || ""} ${o.usuario.apellidos || ""}`.trim() : "—";
        const horariosTxt = Array.isArray(o.horarios) && o.horarios.length
          ? o.horarios.map((h) => `${h.dia_semana} (B${h.id_bloque_horario})`).join(", ")
          : "Sin horario";

        return `
          <tr class="${yaInscrita ? "table-success" : ""}">
            <td class="text-center">
              ${
                yaInscrita
                  ? `<i class="bi bi-check-circle-fill text-success" title="Ya inscrita"></i>`
                  : `<input type="checkbox" class="form-check-input" data-oferta-check="${escapeHtml(o.id)}" ${checked ? "checked" : ""} ${canCreate ? "" : "disabled"} />`
              }
            </td>
            <td>
              <div class="fw-semibold">${escapeHtml(o.materia?.nombre || "—")}</div>
              <div class="small text-muted">${escapeHtml(o.materia?.codigo || "")}</div>
            </td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(o.seccione?.nombre || "—")}</span></td>
            <td class="text-center">${escapeHtml(o.materia?.unidades_creditos ?? 0)}</td>
            <td>${escapeHtml(prof)}</td>
            <td class="small text-muted">${escapeHtml(horariosTxt)}</td>
          </tr>
        `;
      })
      .join("");

    actualizarResumen();
  }

  function renderPlanilla() {
    const tbody = container.querySelector("#insPlanillaBody");
    const meta = container.querySelector("#insPlanillaMeta");
    const items = planillaActual?.inscripcion_materias || [];

    if (!planillaActual || !items.length) {
      if (meta) meta.textContent = "No hay materias inscritas para este período.";
      tbody.innerHTML = `<tr><td colspan="5" class="sigma-empty-state"><i class="bi bi-file-earmark-x d-block mb-2"></i>No hay planilla activa para el estudiante en este período.</td></tr>`;
      return;
    }

    if (meta) {
      const car = planillaActual.carrera?.nombre || "";
      const sem = planillaActual.semestre?.nombre || "";
      const sec = planillaActual.seccione?.nombre || "";
      meta.textContent = [car, sem, sec ? `Sección ${sec}` : ""].filter(Boolean).join(" · ");
    }

    tbody.innerHTML = items
      .map((im) => {
        const ps = im.profesor_seccion || {};
        const mat = ps.materia || {};
        const prof = ps.usuario ? `${ps.usuario.nombres || ""} ${ps.usuario.apellidos || ""}`.trim() : "—";
        const sec = ps.seccione?.nombre || "—";
        return `
          <tr>
            <td>
              <div class="fw-semibold">${escapeHtml(mat.nombre || "Materia #" + (ps.id_materia || ""))}</div>
              <div class="small text-muted">${escapeHtml(mat.codigo || "")}</div>
            </td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(sec)}</span></td>
            <td class="text-center">${escapeHtml(mat.unidades_creditos ?? "—")}</td>
            <td>${escapeHtml(prof)}</td>
            <td class="text-end">${
              canDelete
                ? `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-retirar-id="${escapeHtml(im.id)}"><i class="bi bi-x-lg me-1"></i>Retirar</button>`
                : "—"
            }</td>
          </tr>
        `;
      })
      .join("");
  }

  function renderHorario() {
    const tbody = container.querySelector("#insHorarioBody");
    if (!horarioCache.length) {
      tbody.innerHTML = `<tr><td colspan="5" class="sigma-empty-state"><i class="bi bi-calendar-week d-block mb-2"></i>Sin bloques horarios asignados para este período.</td></tr>`;
      return;
    }

    tbody.innerHTML = horarioCache
      .map(
        (h) => `
          <tr>
            <td class="fw-semibold">${escapeHtml(h.dia_semana || "—")}</td>
            <td class="text-nowrap">${escapeHtml(`${h.hora_inicio || ""} - ${h.hora_fin || ""}`)}</td>
            <td>${escapeHtml(h.materia || "—")}</td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(h.seccion || "—")}</span></td>
            <td>${escapeHtml(h.profesor || "—")}</td>
          </tr>
        `
      )
      .join("");
  }

  async function cargarCatalogos() {
    const data = await apiRequest("/oferta-secciones/catalogos");
    catalogos = data || { periodos: [], carreras: [], semestres: [], secciones: [], estudiantes: [] };

    selPeriodo.innerHTML = (catalogos.periodos || []).length
      ? catalogos.periodos.map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`).join("")
      : `<option value="">Sin períodos</option>`;

    selCarrera.innerHTML =
      `<option value="">Selecciona carrera…</option>` +
      (catalogos.carreras || []).map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.nombre)}</option>`).join("");

    selSemestre.innerHTML =
      `<option value="">Todos</option>` +
      (catalogos.semestres || []).map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");

    selSeccion.innerHTML =
      `<option value="">Todas</option>` +
      (catalogos.secciones || []).map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");

    if (!esEstudiante && selEstudiante) {
      selEstudiante.innerHTML =
        `<option value="">Selecciona estudiante…</option>` +
        (catalogos.estudiantes || [])
          .map((e) => `<option value="${escapeHtml(e.id)}">${escapeHtml(`${e.nombre} (${e.cedula})`)}</option>`)
          .join("");
    }
  }

  async function cargarOferta() {
    seleccionadas.clear();
    if (!selPeriodo.value || !selCarrera.value) {
      ofertaCache = [];
      renderOferta();
      return;
    }

    const params = new URLSearchParams({
      id_periodo_academico: selPeriodo.value,
      id_carrera: selCarrera.value,
    });
    if (selSemestre.value) params.set("id_semestre", selSemestre.value);
    if (selSeccion.value) params.set("id_seccion", selSeccion.value);

    try {
      const data = await apiRequest(`/inscripciones/oferta?${params.toString()}`);
      ofertaCache = Array.isArray(data.datos) ? data.datos : [];
    } catch {
      ofertaCache = [];
    }
    renderOferta();
  }

  async function cargarPlanillaYHorario() {
    const estId = estudianteActivoId();
    if (!estId || !selPeriodo.value) {
      planillaActual = null;
      horarioCache = [];
      renderPlanilla();
      renderHorario();
      actualizarResumen();
      return;
    }

    try {
      const resP = await apiRequest(
        `/inscripciones/planilla/${encodeURIComponent(estId)}?id_periodo_academico=${encodeURIComponent(selPeriodo.value)}`
      );
      planillaActual = resP.datos || null;
    } catch {
      planillaActual = null;
    }

    try {
      const resH = await apiRequest(
        `/horarios/estudiante/${encodeURIComponent(estId)}/periodo/${encodeURIComponent(selPeriodo.value)}`
      );
      horarioCache = Array.isArray(resH.data) ? resH.data : [];
    } catch {
      horarioCache = [];
    }

    renderPlanilla();
    renderHorario();
    renderOferta();
  }

  async function recargarTodo() {
    hideAlert();
    try {
      await cargarCatalogos();
      await Promise.all([cargarOferta(), cargarPlanillaYHorario()]);
    } catch (err) {
      showAlert("warning", `No se pudo cargar Inscripciones: ${err.message}`, true);
    }
  }

  [selPeriodo, selCarrera, selSemestre, selSeccion].forEach((el) => {
    el?.addEventListener("change", async () => {
      await cargarOferta();
      if (el === selPeriodo) await cargarPlanillaYHorario();
    }, { signal });
  });

  selEstudiante?.addEventListener("change", cargarPlanillaYHorario, { signal });
  ofertaSearch?.addEventListener("input", renderOferta, { signal });

  container.addEventListener("change", (e) => {
    const chk = e.target.closest("[data-oferta-check]");
    if (!chk) return;
    const id = Number(chk.dataset.ofertaCheck);
    if (chk.checked) seleccionadas.add(id);
    else seleccionadas.delete(id);
    actualizarResumen();
  }, { signal });

  btnInscribir?.addEventListener("click", async () => {
    if (!canCreate || !seleccionadas.size) return;
    const estId = estudianteActivoId();
    if (!estId) {
      toast("Selecciona un estudiante primero.", "warning");
      return;
    }

    const materiasIds = [...seleccionadas];
    btnInscribir.disabled = true;
    try {
      if (planillaActual?.id) {
        await apiRequest(`/inscripciones/${encodeURIComponent(planillaActual.id)}/materias`, {
          method: "POST",
          body: JSON.stringify({ materias: materiasIds }),
        });
      } else {
        const primera = ofertaCache.find((o) => Number(o.id) === materiasIds[0]);
        const idSem = Number(selSemestre.value || catalogos.semestres?.[0]?.id || 0);
        const idSec = Number(selSeccion.value || primera?.id_seccion || catalogos.secciones?.[0]?.id || 0);
        if (!selCarrera.value || !idSem || !idSec) {
          toast("Selecciona carrera, semestre y sección para crear la planilla.", "warning");
          return;
        }
        await apiRequest("/inscripciones", {
          method: "POST",
          body: JSON.stringify({
            id_usuario: estId,
            id_carrera: Number(selCarrera.value),
            id_semestre: idSem,
            id_seccion: idSec,
            id_periodo_academico: Number(selPeriodo.value),
            materias: materiasIds,
          }),
        });
      }
      seleccionadas.clear();
      toast("Inscripción registrada correctamente.", "success");
      await cargarPlanillaYHorario();
    } catch (err) {
      toast(err.message || "No se pudo completar la inscripción.", "danger");
    } finally {
      actualizarResumen();
    }
  }, { signal });

  container.addEventListener("click", async (e) => {
    const retBtn = e.target.closest("[data-retirar-id]");
    if (!retBtn || !canDelete) return;
    retBtn.disabled = true;
    try {
      await apiRequest(`/inscripciones/materias/${encodeURIComponent(retBtn.dataset.retirarId)}/retirar`, {
        method: "PATCH",
      });
      toast("Materia retirada de la planilla.", "success");
      await cargarPlanillaYHorario();
    } catch (err) {
      toast(err.message || "No se pudo retirar la materia.", "danger");
    } finally {
      retBtn.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = recargarTodo;
  await recargarTodo();
};
