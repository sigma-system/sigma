/* ===== SIGMA · Notas por corte y Boletín (conectado al backend y RBAC) ===== */
(async function () {
  const user = await SigmaAuth.guardPermission("Notas", "Ver");
  if (!user) return;

  SigmaUI.renderAcademicNav(user);

  const PESOS = [0.25, 0.25, 0.25, 0.25];
  const MIN_APROBATORIA = 10;
  const clamp = (v) => Math.min(20, Math.max(0, v));
  const definitiva = (vals) =>
    PESOS.reduce(
      (s, peso, i) => s + (vals[i] === "" || vals[i] == null ? 0 : clamp(parseFloat(vals[i]))) * peso,
      0
    );

  const isStudent = user.rol === "estudiante";
  const tabDocenteLi = document.getElementById("tabDocenteLi");
  const tabDocenteBtn = document.getElementById("tabDocenteBtn");
  const tabEstBtn = document.getElementById("tabEstudianteBtn");
  const paneDocente = document.getElementById("vistaDocente");
  const paneEst = document.getElementById("vistaEstudiante");

  // Estudiantes solo ven su boletín (el backend también bloquea POST/GET /api/notas)
  if (isStudent) {
    if (tabDocenteLi) tabDocenteLi.style.display = "none";
    paneDocente?.classList.remove("show", "active");
    tabEstBtn?.classList.add("active");
    paneEst?.classList.add("show", "active");
  }

  // ---- Vista docente ----
  const f = document.getElementById("notasForm");
  const tb = document.getElementById("tablaNotas");
  let estudiantes = [];

  function renderDocenteRows(saved = {}, canEdit = false) {
    if (!tb) return;
    tb.innerHTML = estudiantes
      .map((e) => {
        const vals = Array.isArray(saved[e.id]) ? saved[e.id] : [null, null, null, null];
        const def = definitiva(vals);
        return `
          <tr data-id="${e.id}">
            <td><span class="avatar">${SigmaUI.iniciales(e.nombre)}</span>${SigmaUI.escapeHtml(e.nombre)}</td>
            ${[0, 1, 2, 3]
              .map(
                (idx) =>
                  `<td><input type="number" class="form-control sigma-input nota-input" name="nota_corte${idx + 1}[${e.id}]" min="0" max="20" step="0.1" value="${vals[idx] ?? ""}" ${canEdit ? "" : "readonly"}></td>`
              )
              .join("")}
            <td class="nota-def ${def >= MIN_APROBATORIA ? "ok" : "bad"}">${def.toFixed(1)}</td>
          </tr>
        `;
      })
      .join("");
  }

  async function loadNotasDocente() {
    if (isStudent || !f) return;
    const params = new URLSearchParams({
      periodo: f.elements.periodo.value,
      materia_id: f.elements.materia_id.value,
    });
    try {
      const data = await SigmaAPI.get(`/api/notas?${params.toString()}`);
      estudiantes = data.estudiantes || [];
      const submitBtn = f.querySelector('button[type="submit"]');
      if (submitBtn) submitBtn.disabled = !data.canEdit;
      renderDocenteRows(data.notas || {}, Boolean(data.canEdit));
    } catch (err) {
      SigmaUI.mostrarAlertaBootstrap("danger", err.message || "Error al cargar calificaciones.");
    }
  }

  if (!isStudent && f && tb) {
    tb.addEventListener("input", (ev) => {
      const i = ev.target;
      if (i.value !== "" && (Number(i.value) < 0 || Number(i.value) > 20)) {
        i.value = clamp(Number(i.value));
      }
      const tr = i.closest("tr");
      const d = definitiva([...tr.querySelectorAll("input")].map((x) => x.value));
      const c = tr.querySelector(".nota-def");
      c.textContent = d.toFixed(1);
      c.className = "nota-def " + (d >= MIN_APROBATORIA ? "ok" : "bad");
    });

    f.elements.periodo?.addEventListener("change", loadNotasDocente);
    f.elements.materia_id?.addEventListener("change", loadNotasDocente);

    f.addEventListener("submit", async (ev) => {
      ev.preventDefault();
      if (!f.elements.materia_id.value) {
        return SigmaUI.mostrarAlertaBootstrap(
          "danger",
          "Selecciona la materia para registrar las notas."
        );
      }

      const notas = {};
      tb.querySelectorAll("tr[data-id]").forEach((tr) => {
        notas[tr.dataset.id] = [...tr.querySelectorAll("input")].map((x) =>
          x.value === "" ? null : Number(x.value)
        );
      });

      try {
        await SigmaAPI.post("/api/notas", {
          periodo: f.elements.periodo.value,
          materia_id: f.elements.materia_id.value,
          notas,
        });
        SigmaUI.mostrarAlertaBootstrap(
          "success",
          "Notas guardadas. Las definitivas se calcularon con 25 % en cada uno de los 4 cortes."
        );
      } catch (err) {
        SigmaUI.mostrarAlertaBootstrap("danger", err.message || "No se pudieron guardar las notas.");
      }
    });

    await loadNotasDocente();
  }

  // ---- Vista estudiante (Boletín) ----
  const selBoletin = document.getElementById("periodoBoletin");
  const tbBoletin = document.getElementById("tablaBoletin");
  const promEl = document.getElementById("promedioGeneral");

  async function pintarBoletin() {
    if (!selBoletin || !tbBoletin) return;
    try {
      const data = await SigmaAPI.get(
        `/api/notas/boletin?periodo=${encodeURIComponent(selBoletin.value)}`
      );
      const rows = data.rows || [];
      tbBoletin.innerHTML = rows
        .map((r) => {
          const cortes = PESOS.map((_, i) => r.cortes?.[i] ?? "—");
          return `
          <tr>
            <td>${SigmaUI.escapeHtml(r.materia)}</td>
            ${cortes.map((x) => `<td>${x}</td>`).join("")}
            <td class="nota-def ${r.aprobada ? "ok" : "bad"}">${r.definitiva.toFixed(1)}</td>
            <td>${
              r.aprobada
                ? '<span class="badge text-bg-success">Aprobada</span>'
                : '<span class="badge text-bg-danger">Reprobada</span>'
            }</td>
          </tr>`;
        })
        .join("");
      if (promEl) promEl.textContent = Number(data.promedio || 0).toFixed(2);
    } catch (err) {
      SigmaUI.mostrarAlertaBootstrap("danger", err.message || "No se pudo cargar el boletín.");
    }
  }

  selBoletin?.addEventListener("change", pintarBoletin);
  await pintarBoletin();

  // Si es docente y no puede editar pero sí ver, mantener tab docente activo sin bloqueo
  if (!isStudent && tabDocenteBtn && !tabDocenteBtn.classList.contains("active")) {
    tabDocenteBtn.classList.add("active");
  }
})();
