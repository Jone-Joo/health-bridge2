/* Admin panel behavior. */

"use strict";

/* Admin appointments and stats. */

async function initAdminPage() {
  const adminUser = await requireServerRole("admin", "login.html");
  if (!adminUser) return;

  // Load all appointments.
  fetch("php/get_appointments.php", { credentials: "same-origin" })
    .then((r) => r.json())
    .then((data) => {
      const all = Array.isArray(data) ? data : [];
      renderAdminTable(all);
      renderAdminStats(all);
    })
    .catch(() => {
      // Use saved local data if loading fails.
      const all = JSON.parse(localStorage.getItem("hb_appointments") || "[]");
      renderAdminTable(all);
      renderAdminStats(all);
    });
}

/* Render the admin appointment table. */
function renderAdminTable(all) {
  const tbody = document.getElementById("admin-appointments");
  if (!tbody) return;

  if (all.length === 0) {
    tbody.innerHTML = `<tr><td colspan="6" class="text-center" style="padding:var(--s8);color:var(--text-muted)">No appointments.</td></tr>`;
    return;
  }

  tbody.innerHTML = all
    .map(
      (a) => `
    <tr>
      <td>${a.patient_name || a.patientName || "—"}</td>
      <td>${a.doctor || "—"}</td>
      <td>${a.department || "—"}</td>
      <td>${a.date || "—"} ${a.time || ""}</td>
      <td><span class="status status-${(a.status || "pending").toLowerCase()}">${a.status || "Pending"}</span></td>
      <td>
        ${
          (a.status || "Pending") === "Pending"
            ? `<button class="btn btn-outline btn-sm" onclick="adminApprove(${a.id})">Approve</button>`
            : '<span style="color:var(--text-muted)">-</span>'
        }
      </td>
    </tr>
  `,
    )
    .join("");
}

/* Update admin counters. */
function renderAdminStats(all) {
  const totalEl = document.getElementById("admin-total");
  const pendingEl = document.getElementById("admin-pending");
  if (totalEl) totalEl.textContent = all.length;
  if (pendingEl)
    pendingEl.textContent = all.filter((a) => a.status === "Pending").length;
}

/* Approve an appointment. */
function adminApprove(id) {
  if (!confirm("Approve this appointment?")) return;

  // Send approval to the backend.
  fetch("php/approve_appointment.php", {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify({ id }),
  })
    .then((r) => r.json())
    .then((result) => {
      if (result.success) {
        showToast("Appointment confirmed!", "success");
      } else {
        showToast(result.message || "Approval failed.", "error");
      }
      initAdminPage(); // Refresh the table.
    })
    .catch(() => {
      // Update local data if loading fails.
      const key = "hb_appointments";
      const list = JSON.parse(localStorage.getItem(key) || "[]");
      const updated = list.map((a) =>
        a.id === id ? { ...a, status: "Confirmed" } : a,
      );
      localStorage.setItem(key, JSON.stringify(updated));
      showToast("Appointment confirmed! (Offline mode)", "info");
      initAdminPage();
    });
}

/* Start admin setup. */
document.addEventListener("DOMContentLoaded", () => {
  initAdminPage();
});
