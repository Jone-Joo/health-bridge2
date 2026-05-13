/* Home page stat counters. */

"use strict";

/* Animate stats when they become visible. */

function initHomePage() {
  const statsSection = document.getElementById("stats");
  if (!statsSection) return;

  // Home stats.
  const stats = [
    { icon: "👨‍⚕️", value: 120, label: "Expert Doctors", suffix: "+" },
    { icon: "😊", value: 5000, label: "Happy Patients", suffix: "+" },
    { icon: "⭐", value: 4.8, label: "Average Rating", suffix: "" },
    { icon: "🏥", value: 24, label: "Departments", suffix: "" },
  ];

  // Build stat cards.
  statsSection.innerHTML = stats
    .map(
      (s) => `
    <div class="stat-card">
      <div style="font-size:2rem;margin-bottom:var(--s3)">${s.icon}</div>
      <h4 class="stat-num" data-target="${s.value}" data-suffix="${s.suffix}">0${s.suffix}</h4>
      <p>${s.label}</p>
    </div>
  `,
    )
    .join("");

  // Start counting when visible.
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;

        // Animate each number.
        entry.target.querySelectorAll(".stat-num").forEach((el) => {
          const target = parseFloat(el.dataset.target);
          const suffix = el.dataset.suffix || "";
          const isDecimal = target % 1 !== 0;
          const duration = 1800;
          const start = performance.now();

          function tick(now) {
            const elapsed = now - start;
            const progress = Math.min(elapsed / duration, 1);
            // Slow down near the end.
            const eased = 1 - Math.pow(1 - progress, 3);
            const current = eased * target;
            el.textContent =
              (isDecimal ? current.toFixed(1) : Math.floor(current)) + suffix;
            if (progress < 1) requestAnimationFrame(tick);
          }

          requestAnimationFrame(tick);
        });

        observer.unobserve(entry.target);
      });
    },
    { threshold: 0.3 },
  );

  observer.observe(statsSection);
}

/* Start home page setup. */
document.addEventListener("DOMContentLoaded", () => {
  initHomePage();
});
