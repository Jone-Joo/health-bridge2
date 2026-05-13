/* Doctors page behavior. */

"use strict";

/* Doctor cards, search, filter, and sort. */

function initDoctorsPage() {
  const grid = document.getElementById("doctors-list");
  if (!grid) return;

  let doctors = [...DOCTORS]; // Default doctor list.
  const searchInput = document.getElementById("search-input");
  const specialtyFilter = document.getElementById("specialty-filter");
  const sortFilter = document.getElementById("sort-filter");
  const initialQuery = new URLSearchParams(window.location.search).get("q");

  if (searchInput && initialQuery) {
    searchInput.value = initialQuery;
  }

  // Load doctors from the backend.
  fetch("php/get_doctors.php")
    .then((r) => r.json())
    .then((data) => {
      if (Array.isArray(data) && data.length > 0) {
        doctors = data;
        applyFilters();
      }
    })
    .catch(() => {
      // Use the default list if loading fails.
      applyFilters();
    });

  applyFilters(); // Show the default list first.

  // Search filter.
  if (searchInput) {
    searchInput.addEventListener("input", () => applyFilters());
  }

  // Specialty filter.
  if (specialtyFilter) {
    specialtyFilter.addEventListener("change", () => applyFilters());
  }

  // Sort filter.
  if (sortFilter) {
    sortFilter.addEventListener("change", () => applyFilters());
  }

  /* Apply search, filter, and sort. */
  function applyFilters() {
    const query = (searchInput?.value || "").toLowerCase();
    const specialty = specialtyFilter?.value || "all";
    const sort = sortFilter?.value || "default";

    // Filter by text and specialty.
    let filtered = doctors.filter((d) => {
      const matchSearch =
        d.name.toLowerCase().includes(query) ||
        d.specialty.toLowerCase().includes(query);
      const matchSpecialty = specialty === "all" || d.specialty === specialty;
      return matchSearch && matchSpecialty;
    });

    // Sort the result.
    if (sort === "rating-high") filtered.sort((a, b) => b.rating - a.rating);
    if (sort === "rating-low") filtered.sort((a, b) => a.rating - b.rating);
    if (sort === "exp") filtered.sort((a, b) => b.exp - a.exp);

    renderDoctors(filtered);
  }

  /* Render doctor cards. */
  function renderDoctors(list) {
    if (list.length === 0) {
      grid.innerHTML = `
        <p class="text-center" style="grid-column:1/-1;padding:var(--s10);color:var(--text-muted)">
          😔 No doctors found. Try a different search.
        </p>`;
      return;
    }

    // Build one card per doctor.
    grid.innerHTML = list
      .map(
        (d) => `
      <div class="doctor-card fade-in">
        <div class="doctor-avatar">${d.emoji || "👨‍⚕️"}</div>
        <h3>${d.name}</h3>
        <span class="badge">${d.specialty}</span>
        <div class="rating">
          ${"★".repeat(Math.round(d.rating))}${"☆".repeat(5 - Math.round(d.rating))}
          <span style="color:var(--text-muted);margin-left:4px">${d.rating}</span>
        </div>
        <p style="font-size:0.82rem;color:var(--text-muted)">
          ${d.exp} yrs experience
        </p>
        <p style="font-size:0.8rem;margin-top:var(--s2)">
          ${
            d.available
              ? '<span style="color:var(--success)">● Available Now</span>'
              : '<span style="color:var(--text-muted)">● Not Available</span>'
          }
        </p>
        <a href="appointments.html?doctor=${encodeURIComponent(d.name)}" class="btn btn-outline btn-sm" style="width:100%;margin-top:var(--s4);justify-content:center">
          Book Appointment
        </a>
      </div>
    `,
      )
      .join("");
  }
}

/* Start doctors page setup. */
document.addEventListener("DOMContentLoaded", () => {
  initDoctorsPage();
});
