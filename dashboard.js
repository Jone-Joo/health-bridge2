/* Patient dashboard behavior. */

"use strict";

/* Patient profile, appointments, and messages. */

async function initDashboard() {
  requireAuth();

  const user = getUser();
  if (!user) return;

  if (user.role === "admin") {
    window.location.href = "admin.html";
    return;
  }

  if (user.role === "doctor") {
    window.location.href = "doctor.html";
    return;
  }

  const nameEl = document.getElementById("dashboard-user-name");
  const emailEl = document.getElementById("dashboard-user-email");
  const profileNameEl = document.getElementById("dashboard-profile-name");
  const profileEmailEl = document.getElementById("dashboard-profile-email");
  if (nameEl) nameEl.textContent = user.name || "Patient";
  if (emailEl) emailEl.textContent = user.email || "";
  if (profileNameEl) profileNameEl.textContent = user.name || "Patient";
  if (profileEmailEl) profileEmailEl.textContent = user.email || "";

  await Promise.all([
    loadDashboardAppointments(),
    loadDashboardNotifications(),
  ]);
}

async function loadDashboardAppointments() {
  const totalEl = document.getElementById("total-appointments");
  const upcomingEl = document.getElementById("upcoming-appointments");
  if (upcomingEl) {
    upcomingEl.innerHTML =
      '<div class="card"><p style="color:var(--text-muted)">Loading appointments...</p></div>';
  }

  try {
    // Load appointment summary.
    const res = await fetch("php/get_appointments.php");
    const data = await res.json();
    const appointments = Array.isArray(data) ? data : [];
    if (totalEl) totalEl.textContent = appointments.length;

    const today = new Date().toISOString().split("T")[0];
    const upcoming = appointments
      .filter(
        (a) => (a.date || "") >= today && (a.status || "") !== "Cancelled",
      )
      .sort((a, b) =>
        `${a.date} ${a.time}`.localeCompare(`${b.date} ${b.time}`),
      )
      .slice(0, 3);

    if (!upcomingEl) return;
    if (!upcoming.length) {
      upcomingEl.innerHTML =
        '<div class="card"><p style="color:var(--text-muted)">No upcoming appointments.</p></div>';
      return;
    }

    upcomingEl.innerHTML = upcoming
      .map(
        (a) => `
      <div class="card" style="margin-bottom:var(--s4)">
        <div class="flex-between flex-wrap gap-4">
          <div>
            <span class="badge" style="margin-bottom:var(--s2)">${escapeHTML(a.department || "Appointment")}</span>
            <h4>${escapeHTML(a.doctor || "-")}</h4>
            <p style="font-size:0.85rem;margin-top:var(--s2);color:var(--text-secondary)">
              ${escapeHTML(a.date || "-")} at ${escapeHTML(a.time || "-")}
            </p>
          </div>
          <span class="status status-${escapeHTML((a.status || "pending").toLowerCase())}">${escapeHTML(a.status || "Pending")}</span>
        </div>
      </div>
    `,
      )
      .join("");
  } catch {
    if (upcomingEl)
      upcomingEl.innerHTML =
        '<div class="card"><p style="color:var(--danger)">Error loading appointments.</p></div>';
  }
}

async function loadDashboardNotifications() {
  const container = document.getElementById("patient-notifications");
  if (!container) return;

  container.innerHTML =
    '<div class="card"><p style="color:var(--text-muted)">Loading messages...</p></div>';

  try {
    // Load patient messages.
    const res = await fetch("php/get_patient_notifications.php", {
      credentials: "same-origin",
    });
    const data = await res.json();
    const notifications = Array.isArray(data)
      ? data
      : data.success && Array.isArray(data.notifications)
        ? data.notifications
        : [];

    if (!notifications.length) {
      container.innerHTML =
        '<div class="card"><p style="color:var(--text-muted)">No doctor messages yet.</p></div>';
      return;
    }

    container.innerHTML = notifications
      .map(
        (n) => `
      <div class="card" style="margin-bottom:var(--s4)">
        <h4>${escapeHTML(n.title || "Message")}</h4>
        <p style="font-size:0.9rem;margin-top:var(--s2)">${escapeHTML(n.message || "")}</p>
        <p style="font-size:0.78rem;color:var(--text-muted);margin-top:var(--s2)">${escapeHTML(n.created_at || "")}</p>
      </div>
    `,
      )
      .join("");
  } catch {
    container.innerHTML =
      '<div class="card"><p style="color:var(--danger)">Error loading messages.</p></div>';
  }
}

/* Start dashboard setup. */
document.addEventListener("DOMContentLoaded", () => {
  initDashboard();
});
