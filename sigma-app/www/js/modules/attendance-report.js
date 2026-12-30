/* ===== SIGMA · Historial y Reporte de Asistencia (conectado al backend) ===== */
(async function () {
  const user = await SigmaAuth.guardPermission("Reportes", "Ver");
  if (!user) return;

  SigmaUI.renderAcademicNav(user);

  const tb = document.getElementById("tablaReporte");
  const sel = document.getElementById("periodoReporte");
  const alertEl = document.getElementById("alertaLimite");
  if (!tb || !sel) return;

  async function pintar() {
    try {
      const data = await SigmaAPI.get(
        `/api/reportes/asistencia?periodo=${encodeURIComponent(sel.value)}`
      );
      const rows = data.rows || [];
      tb.innerHTML = rows
        .map(
          (r) => `
          <tr class="${r.superaLimite ? "row-danger" : ""}">
            <td><b>${SigmaUI.escapeHtml(r.materia)}</b></td>
            <td>${r.clases}</td>
            <td>${r.asistencias}</td>
            <td>${r.inasistencias}</td>
            <td style="min-width:170px">
              <div class="d-flex align-items-center gap-2">
                <div class="progress flex-grow-1">
                  <div class="progress-bar ${r.superaLimite ? "bg-danger" : "bg-success"}" style="width:${r.pctAsistencia}%"></div>
                </div>
                <b>${r.pctAsistencia}%</b>
              </div>
            </td>
            <td>${
              r.superaLimite
                ? '<span class="badge text-bg-danger">Supera el límite</span>'
                : '<span class="badge text-bg-success">Al día</span>'
            }</td>
          </tr>`
        )
        .join("");

      const excede = data.excede || [];
      alertEl.classList.toggle("d-none", !excede.length);
      if (excede.length) {
        alertEl.innerHTML = `<i class="bi bi-exclamation-triangle-fill me-2"></i>Superaste el ${data.limiteInasistencias}% de inasistencias en: ${excede.map(SigmaUI.escapeHtml).join(", ")}.`;
      }
    } catch (err) {
      SigmaUI.mostrarAlertaBootstrap("danger", err.message || "Error al cargar el reporte.");
    }
  }

  sel.addEventListener("change", pintar);
  await pintar();
})();
