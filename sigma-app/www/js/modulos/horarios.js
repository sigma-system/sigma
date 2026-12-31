/* ===== SIGMA · Módulo AJAX: Horarios Semanales ===== */
window.initModuloHorarios = async function (container, ctx) {
  const { signal, usuario, rolActivo, moduloNombre, tienePermiso, apiRequest, toast, escapeHtml } = ctx;

  const canView = tienePermiso(moduloNombre, "ver");
  const canCreate = tienePermiso(moduloNombre, "crear");
  const canEdit = tienePermiso(moduloNombre, "editar");
  const canDelete = tienePermiso(moduloNombre, "eliminar");

  const esEstudiante = rolActivo === "estudiante";
  const esProfesor = rolActivo === "profesor";
  const esGestor = !esEstudiante && !esProfesor;

  const DIAS = [
    { key: "Lunes", label: "Lunes" },
    { key: "Martes", label: "Martes" },
    { key: "Miercoles", label: "Miércoles" },
    { key: "Jueves", label: "Jueves" },
    { key: "Viernes", label: "Viernes" },
    { key: "Sabado", label: "Sábado" },
  ];

  const normalizarDiaKey = (dia) => {
    const t = String(dia || "").trim().toLowerCase();
    if (t === "miércoles" || t === "miercoles") return "Miercoles";
    if (t === "sábado" || t === "sabado") return "Sabado";
    if (t === "lunes") return "Lunes";
    if (t === "martes") return "Martes";
    if (t === "jueves") return "Jueves";
    if (t === "viernes") return "Viernes";
    return String(dia || "");
  };

  const formatearHora = (h) => String(h || "").slice(0, 5);

  const alertEl = container.querySelector("#horariosAlert");
  const selModo = container.querySelector("#horModo");
  const selPeriodo = container.querySelector("#horPeriodo");
  const selCarrera = container.querySelector("#horCarrera");
  const selSemestre = container.querySelector("#horSemestre");
  const selSeccion = container.querySelector("#horSeccion");
  const selProfesor = container.querySelector("#horProfesor");
  const selEstudiante = container.querySelector("#horEstudiante");
  const searchInput = container.querySelector("#horSearch");
  const btnNuevo = container.querySelector("#btnNuevoHorario");

  const modalEl = container.querySelector("#modalHorario");
  const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
  const form = container.querySelector("#formHorario");
  const btnGuardar = container.querySelector("#btnGuardarHorario");

  let catalogos = { periodos: [], carreras: [], semestres: [], secciones: [], profesores: [], estudiantes: [] };
  let bloques = [];
  let ofertas = [];
  let horariosCache = [];

  function showAlert(type, msg, showRetry = false) {
    if (!alertEl) return;
    alertEl.className = `alert alert-${type} rounded-4 mb-0 d-flex align-items-center justify-content-between gap-2 flex-wrap`;
    alertEl.innerHTML = `
      <span>${escapeHtml(msg)}</span>
      ${showRetry ? `<button type="button" class="btn btn-sm btn-outline-${type} rounded-pill px-3" data-retry-hor><i class="bi bi-arrow-clockwise me-1"></i>Reintentar</button>` : ""}
    `;
    if (showRetry) {
      alertEl.querySelector("[data-retry-hor]")?.addEventListener("click", recargarTodo, { signal });
    }
  }

  function hideAlert() {
    if (!alertEl) return;
    alertEl.className = "alert d-none rounded-4 mb-0";
    alertEl.innerHTML = "";
  }

  if (!canCreate) btnNuevo?.classList.add("d-none");

  if (!esGestor) {
    container.querySelector("#horModoWrap")?.classList.add("d-none");
    container.querySelector("#horCarreraWrap")?.classList.add("d-none");
    container.querySelector("#horSemestreWrap")?.classList.add("d-none");
    container.querySelector("#horSeccionWrap")?.classList.add("d-none");
    container.querySelector("#horProfesorWrap")?.classList.add("d-none");
    container.querySelector("#horEstudianteWrap")?.classList.add("d-none");
    const sub = container.querySelector("#horariosSubtitle");
    if (sub) {
      sub.textContent = esEstudiante
        ? "Consulta tu horario semanal del período seleccionado."
        : "Consulta tus clases asignadas para el período seleccionado.";
    }
  }

  if (!canView) {
    showAlert("warning", "No tienes permiso para ver Horarios.");
    return () => modal?.dispose();
  }

  function actualizarVisibilidadFiltros() {
    if (!esGestor) return;
    const modo = selModo?.value || "seccion";
    container.querySelector("#horCarreraWrap")?.classList.toggle("d-none", modo !== "seccion");
    container.querySelector("#horSemestreWrap")?.classList.toggle("d-none", modo !== "seccion");
    container.querySelector("#horSeccionWrap")?.classList.toggle("d-none", modo !== "seccion");
    container.querySelector("#horProfesorWrap")?.classList.toggle("d-none", modo !== "profesor");
    container.querySelector("#horEstudianteWrap")?.classList.toggle("d-none", modo !== "estudiante");
  }

  function obtenerFiltrados() {
    const q = (searchInput?.value || "").trim().toLowerCase();
    return horariosCache.filter((h) => {
      if (!q) return true;
      return (
        String(h.materia || "").toLowerCase().includes(q) ||
        String(h.codigo_materia || "").toLowerCase().includes(q) ||
        String(h.seccion || "").toLowerCase().includes(q) ||
        String(h.profesor || "").toLowerCase().includes(q)
      );
    });
  }

  function actualizarResumen(lista) {
    const materiasUnicas = new Set(lista.map((h) => h.codigo_materia || h.materia).filter(Boolean)).size;
    const diasUnicos = new Set(lista.map((h) => normalizarDiaKey(h.dia_semana)).filter(Boolean)).size;
    const perLabel = selPeriodo?.options[selPeriodo.selectedIndex]?.text || "—";

    container.querySelector("#statHorBloques").textContent = lista.length;
    container.querySelector("#statHorMaterias").textContent = materiasUnicas;
    container.querySelector("#statHorDias").textContent = diasUnicos;
    container.querySelector("#statHorPeriodo").textContent = selPeriodo?.value ? perLabel : "—";
  }

  function renderVistas() {
    const lista = obtenerFiltrados();
    actualizarResumen(lista);

    // 1. Cuadrícula semanal
    const gridBody = container.querySelector("#horGridBody");
    if (!bloques.length) {
      gridBody.innerHTML = `<tr><td colspan="7" class="sigma-empty-state">No hay bloques horarios configurados en la base de datos.</td></tr>`;
    } else {
      const mapa = new Map();
      lista.forEach((h) => {
        const key = `${h.id_bloque_horario}-${normalizarDiaKey(h.dia_semana)}`;
        if (!mapa.has(key)) mapa.set(key, []);
        mapa.get(key).push(h);
      });

      gridBody.innerHTML = bloques
        .map((b) => {
          const celdas = DIAS.map((d) => {
            const items = mapa.get(`${b.id}-${d.key}`) || [];
            if (!items.length) return `<td class="bg-light-subtle text-center text-muted small">—</td>`;

            return `<td class="p-1 align-top">${items
              .map((h) => {
                const editable = Boolean(h.id_horario) && (canEdit || canDelete) && esGestor;
                return `
                  <div class="p-2 rounded-3 mb-1 border" style="background: var(--sigma-soft); border-color: var(--sigma-border) !important;">
                    <div class="fw-bold small text-primary">${escapeHtml(h.materia || "—")}</div>
                    <div class="small text-muted" style="font-size: 0.72rem;">
                      Sec. ${escapeHtml(h.seccion || "—")} · ${escapeHtml(h.profesor || "—")}
                    </div>
                    ${
                      editable
                        ? `<div class="d-flex gap-1 mt-1">
                             ${canEdit ? `<button type="button" class="btn btn-sm btn-link p-0 text-primary" data-edit-hor="${escapeHtml(h.id_horario)}" title="Editar"><i class="bi bi-pencil"></i></button>` : ""}
                             ${canDelete ? `<button type="button" class="btn btn-sm btn-link p-0 text-danger" data-del-hor="${escapeHtml(h.id_horario)}" title="Quitar"><i class="bi bi-trash3"></i></button>` : ""}
                           </div>`
                        : ""
                    }
                  </div>
                `;
              })
              .join("")}</td>`;
          }).join("");

          return `
            <tr>
              <td class="text-center text-nowrap bg-light">
                <div class="fw-semibold small">${escapeHtml(b.nombre || `Bloque ${b.id}`)}</div>
                <div class="text-muted" style="font-size: 0.72rem;">${escapeHtml(formatearHora(b.hora_inicio))} – ${escapeHtml(formatearHora(b.hora_fin))}</div>
              </td>
              ${celdas}
            </tr>
          `;
        })
        .join("");
    }

    // 2. Listado
    const listBody = container.querySelector("#horListaBody");
    if (!lista.length) {
      listBody.innerHTML = `<tr><td colspan="6" class="sigma-empty-state"><i class="bi bi-calendar-x d-block mb-2"></i>No se encontraron bloques horarios para este filtro.</td></tr>`;
      return;
    }

    listBody.innerHTML = lista
      .map((h) => {
        const diaLabel = DIAS.find((d) => d.key === normalizarDiaKey(h.dia_semana))?.label || h.dia_semana;
        const btns = [];
        if (esGestor && h.id_horario && canEdit) {
          btns.push(`<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" data-edit-hor="${escapeHtml(h.id_horario)}"><i class="bi bi-pencil"></i></button>`);
        }
        if (esGestor && h.id_horario && canDelete) {
          btns.push(`<button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3" data-del-hor="${escapeHtml(h.id_horario)}"><i class="bi bi-trash3"></i></button>`);
        }

        return `
          <tr>
            <td class="fw-semibold text-nowrap">${escapeHtml(diaLabel)}</td>
            <td class="text-nowrap text-muted">${escapeHtml(formatearHora(h.hora_inicio))} – ${escapeHtml(formatearHora(h.hora_fin))}</td>
            <td>
              <div class="fw-semibold">${escapeHtml(h.materia || "—")}</div>
              ${h.carrera ? `<div class="small text-muted">${escapeHtml(h.carrera)}</div>` : ""}
            </td>
            <td class="text-center"><span class="badge text-bg-light border">${escapeHtml(h.seccion || "—")}</span></td>
            <td>${escapeHtml(h.profesor || "—")}</td>
            <td class="text-end text-nowrap"><div class="d-inline-flex gap-1">${btns.join("") || "—"}</div></td>
          </tr>
        `;
      })
      .join("");
  }

  function poblarSelectOfertasModal() {
    const sel = container.querySelector("#horModalOferta");
    if (!sel) return;
    const perId = selPeriodo?.value;
    const carId = selCarrera?.value;
    const filtradas = ofertas.filter((o) => {
      if (!o.estatus) return false;
      if (perId && String(o.id_periodo_academico) !== String(perId)) return false;
      if (carId && String(o.id_carrera) !== String(carId)) return false;
      return true;
    });

    sel.innerHTML =
      `<option value="">Selecciona una oferta…</option>` +
      filtradas
        .map(
          (o) =>
            `<option value="${escapeHtml(o.id)}">${escapeHtml(`${o.materia} · Sec. ${o.seccion} (${o.profesor})`)}</option>`
        )
        .join("");
  }

  async function cargarCatalogosYBloques() {
    const [resCat, resBloq] = await Promise.all([
      apiRequest("/oferta-secciones/catalogos"),
      apiRequest("/horarios/bloques"),
    ]);

    catalogos = resCat || { periodos: [], carreras: [], semestres: [], secciones: [], profesores: [], estudiantes: [] };
    bloques = Array.isArray(resBloq.data) ? resBloq.data : [];

    const prevPer = selPeriodo.value;
    selPeriodo.innerHTML = (catalogos.periodos || []).length
      ? catalogos.periodos.map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`).join("")
      : `<option value="">Sin períodos</option>`;
    if (prevPer && (catalogos.periodos || []).some((p) => String(p.id) === String(prevPer))) {
      selPeriodo.value = prevPer;
    }

    if (esGestor) {
      selCarrera.innerHTML =
        `<option value="">Todas</option>` +
        (catalogos.carreras || []).map((c) => `<option value="${escapeHtml(c.id)}">${escapeHtml(c.nombre)}</option>`).join("");
      selSemestre.innerHTML =
        `<option value="">Todos</option>` +
        (catalogos.semestres || []).map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
      selSeccion.innerHTML =
        `<option value="">Todas</option>` +
        (catalogos.secciones || []).map((s) => `<option value="${escapeHtml(s.id)}">${escapeHtml(s.nombre)}</option>`).join("");
      selProfesor.innerHTML =
        `<option value="">Todos</option>` +
        (catalogos.profesores || []).map((p) => `<option value="${escapeHtml(p.id)}">${escapeHtml(p.nombre)}</option>`).join("");
      selEstudiante.innerHTML =
        `<option value="">Selecciona estudiante…</option>` +
        (catalogos.estudiantes || []).map((e) => `<option value="${escapeHtml(e.id)}">${escapeHtml(`${e.nombre} (${e.cedula})`)}</option>`).join("");

      const resOf = await apiRequest("/oferta-secciones");
      ofertas = Array.isArray(resOf.datos) ? resOf.datos : [];
      poblarSelectOfertasModal();
    }

    const modalBloque = container.querySelector("#horModalBloque");
    if (modalBloque) {
      modalBloque.innerHTML = bloques
        .map(
          (b) =>
            `<option value="${escapeHtml(b.id)}">${escapeHtml(`${b.nombre || "Bloque " + b.id} (${formatearHora(b.hora_inicio)} – ${formatearHora(b.hora_fin)})`)}</option>`
        )
        .join("");
    }
  }

  async function cargarHorarios() {
    hideAlert();
    const perId = selPeriodo?.value;
    if (!perId) {
      horariosCache = [];
      renderVistas();
      return;
    }

    try {
      if (esEstudiante) {
        const res = await apiRequest(
          `/horarios/estudiante/${encodeURIComponent(usuario.id)}/periodo/${encodeURIComponent(perId)}`
        );
        horariosCache = Array.isArray(res.data) ? res.data : [];
      } else if (esProfesor) {
        const res = await apiRequest(
          `/horarios/profesor/${encodeURIComponent(usuario.id)}/periodo/${encodeURIComponent(perId)}`
        );
        horariosCache = Array.isArray(res.data) ? res.data : [];
      } else {
        const modo = selModo?.value || "seccion";
        if (modo === "estudiante") {
          const estId = selEstudiante?.value;
          if (!estId) {
            horariosCache = [];
            renderVistas();
            return;
          }
          const res = await apiRequest(
            `/horarios/estudiante/${encodeURIComponent(estId)}/periodo/${encodeURIComponent(perId)}`
          );
          horariosCache = Array.isArray(res.data) ? res.data : [];
        } else {
          const qs = new URLSearchParams({ id_periodo_academico: perId });
          if (modo === "profesor" && selProfesor?.value) {
            qs.set("id_profesor", selProfesor.value);
          } else if (modo === "seccion") {
            if (selCarrera?.value) qs.set("id_carrera", selCarrera.value);
            if (selSemestre?.value) qs.set("id_semestre", selSemestre.value);
            if (selSeccion?.value) qs.set("id_seccion", selSeccion.value);
          }
          const res = await apiRequest(`/horarios?${qs.toString()}`);
          horariosCache = Array.isArray(res.data) ? res.data : [];
        }
      }
      renderVistas();
    } catch (err) {
      horariosCache = [];
      renderVistas();
      showAlert("warning", `No se pudieron cargar los horarios: ${err.message}`, true);
    }
  }

  async function recargarTodo() {
    hideAlert();
    try {
      await cargarCatalogosYBloques();
      await cargarHorarios();
    } catch (err) {
      showAlert("warning", `Error cargando módulo de Horarios: ${err.message}`, true);
    }
  }

  selModo?.addEventListener("change", () => {
    actualizarVisibilidadFiltros();
    cargarHorarios();
  }, { signal });

  [selPeriodo, selCarrera, selSemestre, selSeccion, selProfesor, selEstudiante].forEach((el) => {
    el?.addEventListener("change", () => {
      if (esGestor && (el === selPeriodo || el === selCarrera)) poblarSelectOfertasModal();
      cargarHorarios();
    }, { signal });
  });

  searchInput?.addEventListener("input", renderVistas, { signal });

  btnNuevo?.addEventListener("click", () => {
    if (!canCreate || !modal) return;
    form.reset();
    poblarSelectOfertasModal();
    container.querySelector("#horBloqueId").value = "";
    container.querySelector("#modalHorarioTitle").textContent = "Asignar bloque horario";
    modal.show();
  }, { signal });

  container.addEventListener("click", async (e) => {
    const editBtn = e.target.closest("[data-edit-hor]");
    if (editBtn && canEdit && modal) {
      const h = horariosCache.find((x) => String(x.id_horario) === editBtn.dataset.editHor);
      if (!h) return;
      poblarSelectOfertasModal();
      container.querySelector("#horBloqueId").value = h.id_horario;
      container.querySelector("#horModalOferta").value = h.id_profesor_seccion;
      container.querySelector("#horModalDia").value = normalizarDiaKey(h.dia_semana);
      container.querySelector("#horModalBloque").value = h.id_bloque_horario;
      container.querySelector("#modalHorarioTitle").textContent = "Editar bloque horario";
      modal.show();
      return;
    }

    const delBtn = e.target.closest("[data-del-hor]");
    if (delBtn && canDelete) {
      delBtn.disabled = true;
      try {
        await apiRequest(`/horarios/bloque/${encodeURIComponent(delBtn.dataset.delHor)}`, {
          method: "DELETE",
        });
        toast("Bloque horario desactivado.", "success");
        await cargarHorarios();
      } catch (err) {
        toast(err.message || "No se pudo desactivar el bloque.", "danger");
      } finally {
        delBtn.disabled = false;
      }
    }
  }, { signal });

  form?.addEventListener("submit", async (e) => {
    e.preventDefault();
    const idHorario = container.querySelector("#horBloqueId").value;
    const idOferta = Number(container.querySelector("#horModalOferta").value);
    const dia = container.querySelector("#horModalDia").value;
    const idBloque = Number(container.querySelector("#horModalBloque").value);

    if (!idOferta || !dia || !idBloque) {
      toast("Completa oferta, día y bloque horario.", "warning");
      return;
    }

    btnGuardar.disabled = true;
    try {
      if (idHorario) {
        await apiRequest(`/horarios/bloque/${encodeURIComponent(idHorario)}`, {
          method: "PUT",
          body: JSON.stringify({
            id_profesor_seccion: idOferta,
            dia_semana: dia,
            id_bloque_horario: idBloque,
          }),
        });
        toast("Bloque horario actualizado.", "success");
      } else {
        await apiRequest("/horarios/asignar", {
          method: "POST",
          body: JSON.stringify({
            id_profesor_seccion: idOferta,
            bloques: [{ dia_semana: dia, id_bloque_horario: idBloque }],
          }),
        });
        toast("Bloque horario asignado correctamente.", "success");
      }
      modal?.hide();
      await cargarHorarios();
    } catch (err) {
      toast(err.message || "Choque de horario o error al guardar.", "danger");
    } finally {
      btnGuardar.disabled = false;
    }
  }, { signal });

  window.__sigmaModuleRefresh = recargarTodo;
  actualizarVisibilidadFiltros();
  await recargarTodo();

  return () => modal?.dispose();
};
