/* ===== SIGMA · Pase de lista (conectado al backend y RBAC) ===== */
(async function () {
  const user = await SigmaAuth.guardPermission("Reportes", "Ver");
  if (!user) return;
  if (user.rol === "estudiante") {
    location.replace(SigmaAuth.homeFor(user.rol));
    return;
  }

  SigmaUI.renderAcademicNav(user);

  const f = document.getElementById("asistenciaForm");
  const tb = document.getElementById("listaEstudiantes");
  if (!f || !tb) return;

  const canSave = SigmaAuth.can(user, "Reportes", "Crear");
  const submitBtn = f.querySelector('button[type="submit"]');
  if (submitBtn && !canSave) submitBtn.disabled = true;

  f.elements.fecha.valueAsDate = new Date();
  let estudiantes = [];

  function resumen() {
    const c = { presente: 0, ausente: 0, justificado: 0 };
    estudiantes.forEach((e) => {
      const checked = f.querySelector(`input[name="estado[${e.id}]"]:checked`);
      if (checked) c[checked.value]++;
    });
    Object.keys(c).forEach((k) => {
      const el = document.getElementById("n-" + k);
      if (el) el.textContent = c[k];
    });
  }

  function renderEstudiantes(savedStates = {}) {
    tb.innerHTML = estudiantes
      .map(
        (e) => `
        <tr>
          <td><span class="avatar">${SigmaUI.iniciales(e.nombre)}</span>${SigmaUI.escapeHtml(e.nombre)}</td>
          <td>${SigmaUI.escapeHtml(e.cedula)}</td>
          <td>
            <div class="estado-group">
              ${[
                ["presente", "Presente", "success"],
                ["ausente", "Ausente", "danger"],
                ["justificado", "Justificado", "warning"],
              ]
                .map(([v, t, c]) => {
                  const chosen = savedStates[e.id] || "presente";
                  return `<input type="radio" class="btn-check" name="estado[${e.id}]" id="e${e.id}${v}" value="${v}" ${chosen === v ? "checked" : ""}>
                          <label class="btn btn-outline-${c}" for="e${e.id}${v}">${t}</label>`;
                })
                .join("")}
            </div>
          </td>
        </tr>`
      )
      .join("");
    resumen();
  }

  async function loadAsistencia() {
    const params = new URLSearchParams({
      periodo: f.elements.periodo.value,
      materia_id: f.elements.materia_id.value,
      seccion: f.elements.seccion.value,
      fecha: f.elements.fecha.value,
    });
    try {
      const data = await SigmaAPI.get(`/api/asistencias?${params.toString()}`);
      estudiantes = data.estudiantes || [];
      renderEstudiantes(data.record?.estados || {});
      f.elements.observacion.value = data.record?.observacion || "";
    } catch (err) {
      SigmaUI.mostrarAlertaBootstrap("danger", err.message || "Error al cargar la lista.");
    }
  }

  f.addEventListener("change", (e) => {
    if (["periodo", "materia_id", "seccion", "fecha"].includes(e.target.name)) {
      loadAsistencia();
    } else {
      resumen();
    }
  });

  document.getElementById("marcarTodos")?.addEventListener("click", () => {
    estudiantes.forEach((e) => {
      const el = document.getElementById(`e${e.id}presente`);
      if (el) el.checked = true;
    });
    resumen();
  });

  f.addEventListener("submit", async (ev) => {
    ev.preventDefault();
    if (!f.elements.materia_id.value || !f.elements.seccion.value || !f.elements.fecha.value) {
      return SigmaUI.mostrarAlertaBootstrap(
        "danger",
        "Selecciona materia, sección y fecha antes de guardar."
      );
    }

    const estados = {};
    estudiantes.forEach((e) => {
      const checked = f.querySelector(`input[name="estado[${e.id}]"]:checked`);
      if (checked) estados[e.id] = checked.value;
    });

    try {
      await SigmaAPI.post("/api/asistencias", {
        periodo: f.elements.periodo.value,
        materia_id: f.elements.materia_id.value,
        seccion: f.elements.seccion.value,
        fecha: f.elements.fecha.value,
        observacion: f.elements.observacion.value.trim(),
        estados,
      });
      SigmaUI.mostrarAlertaBootstrap(
        "success",
        "Asistencia guardada correctamente para el " + f.elements.fecha.value + "."
      );
    } catch (err) {
      SigmaUI.mostrarAlertaBootstrap("danger", err.message || "No se pudo guardar la asistencia.");
    }
  });

  await loadAsistencia();
})();
