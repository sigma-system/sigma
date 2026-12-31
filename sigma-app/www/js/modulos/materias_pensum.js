/* ===== SIGMA · Módulo AJAX: Materias, Carreras, Pensum y Oferta de Secciones ===== */
window.initModuloMateriasPensum = async function (container, ctx) {
  const { signal, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canEdit = tienePermiso(moduloNombre, "editar");
  const canDelete = tienePermiso(moduloNombre, "eliminar");

  const alertEl = container.querySelector("#mpAlert");

  const modalCarrera = new bootstrap.Modal(container.querySelector("#modalMpCarrera"));
  const modalMateria = new bootstrap.Modal(container.querySelector("#modalMpMateria"));
  const modalPensum = new bootstrap.Modal(container.querySelector("#modalMpPensum"));
  const modalPrelacion = new bootstrap.Modal(container.querySelector("#modalMpPrelacion"));
  const modalOferta = new bootstrap.Modal(container.querySelector("#modalMpOferta"));

  const modals = [modalCarrera, modalMateria, modalPensum, modalPrelacion, modalOferta];

  let carreras = [];
  let materias = [];
  let tiposMateria = [];
  let semestres = [];
  let pensums = [];
  let prelaciones = [];
  let ofertas = [];
  let catalogos = { periodos: [], secciones: [], profesores: [] };

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-mp><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-mp]")?.addEventListener("click", cargarTodo, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (!canCreate) {
    ["#btnNuevaCarrera", "#btnNuevaMateria", "#btnAgregarPensum", "#btnNuevaPrelacion", "#btnNuevaOferta"].forEach((id) => {
      container.querySelector(id)?.classList.add("d-none");
    });
  }

  if (!canView) {
    showAlert("warning", "No tienes permiso para ver Materias y Pensum.");
    return () => modals.forEach((m) => m.dispose());
  }

  function actualizarResumen() {
    container.querySelector("#statMpCarreras").textContent = carreras.length;
    container.querySelector("#statMpMaterias").textContent = materias.length;
    container.querySelector("#statMpPensum").textContent = pensums.length;
    container.querySelector("#statMpOfertas").textContent = ofertas.filter((o) => o.estatus).length;
  }

  function poblarSelects() {
    const tipoFilter = container.querySelector("#mpMateriasTipoFilter");
    const tipoModal = container.querySelector("#mpMateriaTipo");
    const optsTipos = tiposMateria.map((t) => `<option value="${escapeHtml(t.id)}">${escapeHtml(t.nombre)}</option>`).join("");
    if (tipoFilter) tipoFilter.innerHTML = `<option value="">Todos los tipos</option>${optsTipos}`;
    if (tipoModal) tipoModal.innerHTML = `<option value="">Seleccionar…</option>${optsTipos}`;

    const optsCarreras = carreras.map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.nombre)}</option>`).join("");
    ["#mpPensumCarreraFilter", "#mpOfertaCarreraFilter"].forEach((sel) => {
      const el = container.querySelector(sel);
      if (el) {
        const prev = el.value;
        el.innerHTML = `<option value="">Todas las carreras</option>${optsCarreras}`;
        el.value = prev;
      }
    });
    ["#mpPenCarrera", "#mpPreCarrera", "#mpOfCarrera"].forEach((sel) => {
      const el = container.querySelector(sel);
      if (el) el.innerHTML = `<option value="">Seleccionar…</option>${optsCarreras}`;
    });

    const optsSem = semestres.map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
    const semFilter = container.querySelector("#mpPensumSemestreFilter");
    if (semFilter) semFilter.innerHTML = `<option value="">Todos</option>${optsSem}`;
    const semModal = container.querySelector("#mpPenSemestre");
    if (semModal) semModal.innerHTML = `<option value="">Seleccionar…</option>${optsSem}`;

    const optsMat = materias
      .map((m) => `<option value="${escapeHtml(m.id)}">${escapeHtml(`${m.codigo} · ${m.nombre}`)}</option>`)
      .join("");
    ["#mpPenMateria", "#mpPrePreladora", "#mpPrePrelada", "#mpOfMateria"].forEach((sel) => {
      const el = container.querySelector(sel);
      if (el) el.innerHTML = `<option value="">Seleccionar…</option>${optsMat}`;
    });

    const optsPer = (catalogos.periodos || [])
      .map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`)
      .join("");
    const perFilter = container.querySelector("#mpOfertaPeriodoFilter");
    if (perFilter) perFilter.innerHTML = `<option value="">Todos los períodos</option>${optsPer}`;
    const perModal = container.querySelector("#mpOfPeriodo");
    if (perModal) perModal.innerHTML = `<option value="">Seleccionar…</option>${optsPer}`;

    const secModal = container.querySelector("#mpOfSeccion");
    if (secModal) {
      secModal.innerHTML =
        `<option value="">Seleccionar…</option>` +
        (catalogos.secciones || []).map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
    }

    const profModal = container.querySelector("#mpOfProfesor");
    if (profModal) {
      profModal.innerHTML =
        `<option value="">Seleccionar…</option>` +
        (catalogos.profesores || [])
          .map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(`${p.nombre} (${p.cedula})`)}</option>`)
          .join("");
    }
  }

  function renderCarreras() {
    const q = (container.querySelector("#mpCarrerasSearch")?.value || "").trim().toLowerCase();
    const lista = carreras.filter(
      (c) =>
        !q ||
        String(c.codigo || "").toLowerCase().includes(q) ||
        String(c.nombre || "").toLowerCase().includes(q)
    );
    const tbody = container.querySelector("#mpCarrerasBody");
    if (!lista.length) {
      tbody.innerHTML = `<tr><td colspan="4" class="sigma-empty-state"><i class="bi bi-search d-block mb-2"></i>No se encontraron carreras.</td></tr>`;
      return;
    }
    tbody.innerHTML = lista
      .map((c) => {
        const btns = [];
        if (canEdit) btns.push(`<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-carrera="${escapeHtml(c.id)}"><i class="bi bi-pencil"></i></button>`);
        if (canDelete) btns.push(`<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-carrera="${escapeHtml(c.id)}"><i class="bi bi-slash-circle"></i></button>`);
        return `
          <tr>
            <td class="fw-semibold text-nowrap">${escapeHtml(c.codigo)}</td>
            <td>${escapeHtml(c.nombre)}</td>
            <td><span class="badge rounded-pill ${c.estatus ? "text-bg-success" : "text-bg-secondary"}">${c.estatus ? "Activa" : "Inactiva"}</span></td>
            <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${btns.join("") || "—"}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  function renderMaterias() {
    const q = (container.querySelector("#mpMateriasSearch")?.value || "").trim().toLowerCase();
    const tipoId = container.querySelector("#mpMateriasTipoFilter")?.value || "";
    const lista = materias.filter((m) => {
      const matchQ =
        !q ||
        String(m.codigo || "").toLowerCase().includes(q) ||
        String(m.nombre || "").toLowerCase().includes(q);
      const matchT = !tipoId || String(m.id_tipo_materia) === String(tipoId);
      return matchQ && matchT;
    });
    const tbody = container.querySelector("#mpMateriasBody");
    if (!lista.length) {
      tbody.innerHTML = `<tr><td colspan="5" class="sigma-empty-state"><i class="bi bi-search d-block mb-2"></i>No se encontraron materias.</td></tr>`;
      return;
    }
    tbody.innerHTML = lista
      .map((m) => {
        const btns = [];
        if (canEdit) btns.push(`<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-materia="${escapeHtml(m.id)}"><i class="bi bi-pencil"></i></button>`);
        if (canDelete) btns.push(`<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-materia="${escapeHtml(m.id)}"><i class="bi bi-slash-circle"></i></button>`);
        return `
          <tr>
            <td class="fw-semibold text-nowrap">${escapeHtml(m.codigo)}</td>
            <td>${escapeHtml(m.nombre)}</td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(m.unidades_creditos)}</span></td>
            <td class="text-muted">${escapeHtml(m.tipo || "—")}</td>
            <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${btns.join("") || "—"}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  function renderPensum() {
    const idCarrera = container.querySelector("#mpPensumCarreraFilter")?.value || "";
    const idSemestre = container.querySelector("#mpPensumSemestreFilter")?.value || "";
    const lista = pensums.filter((p) => {
      const mC = !idCarrera || String(p.id_carrera) === String(idCarrera);
      const mS = !idSemestre || String(p.id_semestre) === String(idSemestre);
      return mC && mS;
    });

    const tbody = container.querySelector("#mpPensumBody");
    if (!lista.length) {
      tbody.innerHTML = `<tr><td colspan="5" class="sigma-empty-state"><i class="bi bi-diagram-3 d-block mb-2"></i>No hay materias asignadas al pensum con esos filtros.</td></tr>`;
    } else {
      tbody.innerHTML = lista
        .map(
          (p) => `
            <tr>
              <td class="fw-semibold">${escapeHtml(p.carrera?.nombre || "—")}</td>
              <td><span class="badge text-bg-light border">${escapeHtml(p.semestre || "—")}</span></td>
              <td>${escapeHtml(`${p.materia?.codigo || ""} · ${p.materia?.nombre || "—"}`)}</td>
              <td class="text-center">${escapeHtml(p.materia?.unidades_creditos ?? "—")}</td>
              <td class="text-end">${
                canDelete
                  ? `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-pensum="${escapeHtml(p.id)}"><i class="bi bi-trash3"></i></button>`
                  : "—"
              }</td>
            </tr>
          `
        )
        .join("");
    }

    const preLista = prelaciones.filter((pr) => !idCarrera || String(pr.id_carrera) === String(idCarrera));
    const preBody = container.querySelector("#mpPrelacionesBody");
    if (!preLista.length) {
      preBody.innerHTML = `<tr><td colspan="4" class="sigma-empty-state">No hay prelaciones registradas para esta selección.</td></tr>`;
    } else {
      preBody.innerHTML = preLista
        .map(
          (pr) => `
            <tr>
              <td class="fw-semibold">${escapeHtml(pr.carrera?.nombre || "—")}</td>
              <td>${escapeHtml(`${pr.materia_preladora?.codigo || ""} · ${pr.materia_preladora?.nombre || ""}`)}</td>
              <td>${escapeHtml(`${pr.materia_prelada?.codigo || ""} · ${pr.materia_prelada?.nombre || ""}`)}</td>
              <td class="text-end">${
                canDelete
                  ? `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-prelacion="${escapeHtml(pr.id)}"><i class="bi bi-trash3"></i></button>`
                  : "—"
              }</td>
            </tr>
          `
        )
        .join("");
    }
  }

  function renderOfertas() {
    const idPer = container.querySelector("#mpOfertaPeriodoFilter")?.value || "";
    const idCar = container.querySelector("#mpOfertaCarreraFilter")?.value || "";
    const q = (container.querySelector("#mpOfertaSearch")?.value || "").trim().toLowerCase();

    const lista = ofertas.filter((o) => {
      const mP = !idPer || String(o.id_periodo_academico) === String(idPer);
      const mC = !idCar || String(o.id_carrera) === String(idCar);
      const mQ =
        !q ||
        String(o.materia || "").toLowerCase().includes(q) ||
        String(o.profesor || "").toLowerCase().includes(q) ||
        String(o.codigo_materia || "").toLowerCase().includes(q);
      return mP && mC && mQ;
    });

    const tbody = container.querySelector("#mpOfertaBody");
    if (!lista.length) {
      tbody.innerHTML = `<tr><td colspan="7" class="sigma-empty-state"><i class="bi bi-easel d-block mb-2"></i>No hay secciones ofertadas con esos filtros.</td></tr>`;
      return;
    }

    tbody.innerHTML = lista
      .map(
        (o) => `
          <tr>
            <td class="text-nowrap fw-semibold">${escapeHtml(o.periodo)}</td>
            <td>${escapeHtml(o.carrera)}</td>
            <td>${escapeHtml(`${o.codigo_materia ? o.codigo_materia + " · " : ""}${o.materia}`)}</td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(o.seccion)}</span></td>
            <td>${escapeHtml(o.profesor)}</td>
            <td><span class="badge rounded-pill ${o.estatus ? "text-bg-success" : "text-bg-secondary"}">${o.estatus ? "Activa" : "Inactiva"}</span></td>
            <td class="text-end">${
              canDelete && o.estatus
                ? `<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-oferta="${escapeHtml(o.id)}"><i class="bi bi-slash-circle"></i></button>`
                : "—"
            }</td>
          </tr>
        `
      )
      .join("");
  }

  async function cargarTodo() {
    hideAlert();
    try {
      const [resCar, resMat, resTip, resSem, resPen, resPre, resCat, resOf] = await Promise.all([
        apiRequest("/carreras"),
        apiRequest("/materias"),
        apiRequest("/tipos-materia"),
        apiRequest("/semestres"),
        apiRequest("/pensum"),
        apiRequest("/prelaciones"),
        apiRequest("/oferta-secciones/catalogos"),
        apiRequest("/oferta-secciones"),
      ]);

      carreras = Array.isArray(resCar.data) ? resCar.data : [];
      materias = Array.isArray(resMat.data) ? resMat.data : [];
      tiposMateria = Array.isArray(resTip.data) ? resTip.data : [];
      semestres = Array.isArray(resSem.data) ? resSem.data : [];
      pensums = Array.isArray(resPen.data) ? resPen.data : [];
      prelaciones = Array.isArray(resPre.data) ? resPre.data : [];
      catalogos = resCat || { periodos: [], secciones: [], profesores: [] };
      ofertas = Array.isArray(resOf.datos) ? resOf.datos : [];

      poblarSelects();
      actualizarResumen();
      renderCarreras();
      renderMaterias();
      renderPensum();
      renderOfertas();
    } catch (err) {
      showAlert("warning", `No se pudo cargar la estructura académica: ${err.message}`, true);
    }
  }

  // Filtros en vivo
  container.querySelector("#mpCarrerasSearch")?.addEventListener("input", renderCarreras, { signal });
  container.querySelector("#mpMateriasSearch")?.addEventListener("input", renderMaterias, { signal });
  container.querySelector("#mpMateriasTipoFilter")?.addEventListener("change", renderMaterias, { signal });
  container.querySelector("#mpPensumCarreraFilter")?.addEventListener("change", renderPensum, { signal });
  container.querySelector("#mpPensumSemestreFilter")?.addEventListener("change", renderPensum, { signal });
  container.querySelector("#mpOfertaPeriodoFilter")?.addEventListener("change", renderOfertas, { signal });
  container.querySelector("#mpOfertaCarreraFilter")?.addEventListener("change", renderOfertas, { signal });
  container.querySelector("#mpOfertaSearch")?.addEventListener("input", renderOfertas, { signal });

  // Botones abrir modales
  container.querySelector("#btnNuevaCarrera")?.addEventListener("click", () => {
    container.querySelector("#formMpCarrera").reset();
    container.querySelector("#mpCarreraId").value = "";
    container.querySelector("#modalMpCarreraTitle").textContent = "Nueva carrera";
    modalCarrera.show();
  }, { signal });

  container.querySelector("#btnNuevaMateria")?.addEventListener("click", () => {
    container.querySelector("#formMpMateria").reset();
    container.querySelector("#mpMateriaId").value = "";
    container.querySelector("#modalMpMateriaTitle").textContent = "Nueva materia";
    modalMateria.show();
  }, { signal });

  container.querySelector("#btnAgregarPensum")?.addEventListener("click", () => {
    container.querySelector("#formMpPensum").reset();
    modalPensum.show();
  }, { signal });

  container.querySelector("#btnNuevaPrelacion")?.addEventListener("click", () => {
    container.querySelector("#formMpPrelacion").reset();
    modalPrelacion.show();
  }, { signal });

  container.querySelector("#btnNuevaOferta")?.addEventListener("click", () => {
    container.querySelector("#formMpOferta").reset();
    modalOferta.show();
  }, { signal });

  // Formularios
  container.querySelector("#formMpCarrera")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = container.querySelector("#mpCarreraId").value;
    const payload = {
      codigo: container.querySelector("#mpCarreraCodigo").value.trim().toUpperCase(),
      nombre: container.querySelector("#mpCarreraNombre").value.trim(),
    };
    try {
      await apiRequest(id ? `/carreras/${id}` : "/carreras", {
        method: id ? "PUT" : "POST",
        body: JSON.stringify(payload),
      });
      modalCarrera.hide();
      toast(id ? "Carrera actualizada." : "Carrera registrada.", "success");
      await cargarTodo();
    } catch (err) {
      toast(err.message || "Error al guardar carrera.", "danger");
    }
  }, { signal });

  container.querySelector("#formMpMateria")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const id = container.querySelector("#mpMateriaId").value;
    const payload = {
      codigo: container.querySelector("#mpMateriaCodigo").value.trim().toUpperCase(),
      nombre: container.querySelector("#mpMateriaNombre").value.trim(),
      unidades_creditos: Number(container.querySelector("#mpMateriaUC").value),
      id_tipo_materia: Number(container.querySelector("#mpMateriaTipo").value),
    };
    try {
      await apiRequest(id ? `/materias/${id}` : "/materias", {
        method: id ? "PUT" : "POST",
        body: JSON.stringify(payload),
      });
      modalMateria.hide();
      toast(id ? "Materia actualizada." : "Materia registrada.", "success");
      await cargarTodo();
    } catch (err) {
      toast(err.message || "Error al guardar materia.", "danger");
    }
  }, { signal });

  container.querySelector("#formMpPensum")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      await apiRequest("/pensum", {
        method: "POST",
        body: JSON.stringify({
          id_carrera: Number(container.querySelector("#mpPenCarrera").value),
          id_semestre: Number(container.querySelector("#mpPenSemestre").value),
          id_materia: Number(container.querySelector("#mpPenMateria").value),
        }),
      });
      modalPensum.hide();
      toast("Materia agregada al pensum.", "success");
      await cargarTodo();
    } catch (err) {
      toast(err.message || "No se pudo agregar al pensum.", "danger");
    }
  }, { signal });

  container.querySelector("#formMpPrelacion")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      await apiRequest("/prelaciones", {
        method: "POST",
        body: JSON.stringify({
          id_carrera: Number(container.querySelector("#mpPreCarrera").value),
          id_materia_preladora: Number(container.querySelector("#mpPrePreladora").value),
          id_materia_prelada: Number(container.querySelector("#mpPrePrelada").value),
        }),
      });
      modalPrelacion.hide();
      toast("Prelación registrada.", "success");
      await cargarTodo();
    } catch (err) {
      toast(err.message || "No se pudo guardar la prelación.", "danger");
    }
  }, { signal });

  container.querySelector("#formMpOferta")?.addEventListener("submit", async (e) => {
    e.preventDefault();
    try {
      await apiRequest("/oferta-secciones", {
        method: "POST",
        body: JSON.stringify({
          id_periodo_academico: Number(container.querySelector("#mpOfPeriodo").value),
          id_carrera: Number(container.querySelector("#mpOfCarrera").value),
          id_materia: Number(container.querySelector("#mpOfMateria").value),
          id_seccion: Number(container.querySelector("#mpOfSeccion").value),
          id_usuario: Number(container.querySelector("#mpOfProfesor").value),
        }),
      });
      modalOferta.hide();
      toast("Sección ofertada correctamente.", "success");
      await cargarTodo();
    } catch (err) {
      toast(err.message || "No se pudo ofertar la sección.", "danger");
    }
  }, { signal });

  // Acciones en tablas (delegación)
  container.addEventListener("click", async (e) => {
    const editCar = e.target.closest("[data-edit-carrera]");
    if (editCar && canEdit) {
      const c = carreras.find((x) => String(x.id) === editCar.dataset.editCarrera);
      if (!c) return;
      container.querySelector("#mpCarreraId").value = c.id;
      container.querySelector("#mpCarreraCodigo").value = c.codigo;
      container.querySelector("#mpCarreraNombre").value = c.nombre;
      container.querySelector("#modalMpCarreraTitle").textContent = "Editar carrera";
      modalCarrera.show();
      return;
    }

    const delCar = e.target.closest("[data-del-carrera]");
    if (delCar && canDelete) {
      try {
        await apiRequest(`/carreras/${delCar.dataset.delCarrera}`, { method: "DELETE" });
        toast("Carrera desactivada.", "success");
        await cargarTodo();
      } catch (err) {
        toast(err.message, "danger");
      }
      return;
    }

    const editMat = e.target.closest("[data-edit-materia]");
    if (editMat && canEdit) {
      const m = materias.find((x) => String(x.id) === editMat.dataset.editMateria);
      if (!m) return;
      container.querySelector("#mpMateriaId").value = m.id;
      container.querySelector("#mpMateriaCodigo").value = m.codigo;
      container.querySelector("#mpMateriaNombre").value = m.nombre;
      container.querySelector("#mpMateriaUC").value = m.unidades_creditos;
      container.querySelector("#mpMateriaTipo").value = m.id_tipo_materia;
      container.querySelector("#modalMpMateriaTitle").textContent = "Editar materia";
      modalMateria.show();
      return;
    }

    const delMat = e.target.closest("[data-del-materia]");
    if (delMat && canDelete) {
      try {
        await apiRequest(`/materias/${delMat.dataset.delMateria}`, { method: "DELETE" });
        toast("Materia desactivada.", "success");
        await cargarTodo();
      } catch (err) {
        toast(err.message, "danger");
      }
      return;
    }

    const delPen = e.target.closest("[data-del-pensum]");
    if (delPen && canDelete) {
      try {
        await apiRequest(`/pensum/${delPen.dataset.delPensum}`, { method: "DELETE" });
        toast("Materia removida del pensum.", "success");
        await cargarTodo();
      } catch (err) {
        toast(err.message, "danger");
      }
      return;
    }

    const delPre = e.target.closest("[data-del-prelacion]");
    if (delPre && canDelete) {
      try {
        await apiRequest(`/prelaciones/${delPre.dataset.delPrelacion}`, { method: "DELETE" });
        toast("Prelación desactivada.", "success");
        await cargarTodo();
      } catch (err) {
        toast(err.message, "danger");
      }
      return;
    }

    const delOf = e.target.closest("[data-del-oferta]");
    if (delOf && canDelete) {
      try {
        await apiRequest(`/oferta-secciones/${delOf.dataset.delOferta}`, { method: "DELETE" });
        toast("Oferta de sección desactivada.", "success");
        await cargarTodo();
      } catch (err) {
        toast(err.message, "danger");
      }
    }
  }, { signal });

  window.__sigmaModuleRefresh = cargarTodo;
  await cargarTodo();

  return () => modals.forEach((m) => m.dispose());
};
