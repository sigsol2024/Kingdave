const nav = document.querySelector("[data-nav]");
const navToggle = document.querySelector("[data-nav-toggle]");
const navPanel = document.querySelector("[data-nav-panel]");

const onScroll = () => {
  if (!nav) return;
  nav.classList.toggle("is-scrolled", window.scrollY > 24);
};

onScroll();
window.addEventListener("scroll", onScroll, { passive: true });

if (navToggle && nav && navPanel) {
  navToggle.addEventListener("click", () => {
    const open = !nav.classList.contains("is-open");
    nav.classList.toggle("is-open", open);
    navToggle.setAttribute("aria-expanded", open ? "true" : "false");
  });

  navPanel.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      nav.classList.remove("is-open");
      navToggle.setAttribute("aria-expanded", "false");
    });
  });
}

const observeReveals = (root = document) => {
  const revealTargets = root.querySelectorAll(
    ".section h2, .ticket-panel, .kicker, .hero-bar div, .sponsor-strip li, .bio p, .event-facts li, .pull, .stamp"
  );
  if (!("IntersectionObserver" in window)) {
    revealTargets.forEach((el) => el.classList.add("is-visible"));
    return;
  }
  const observer = new IntersectionObserver(
    (entries) => {
      entries.forEach((entry) => {
        if (!entry.isIntersecting) return;
        entry.target.classList.add("is-visible");
        observer.unobserve(entry.target);
      });
    },
    { threshold: 0.16, rootMargin: "0px 0px -6% 0px" }
  );
  revealTargets.forEach((el, index) => {
    el.classList.add("reveal");
    el.style.transitionDelay = `${Math.min(index % 4, 3) * 70}ms`;
    observer.observe(el);
  });
};

observeReveals();

const countdownRoot = document.querySelector("[data-countdown]");
if (countdownRoot) {
  const target = new Date(countdownRoot.getAttribute("data-countdown") || "");
  const daysEl = countdownRoot.querySelector("[data-days]");
  const hoursEl = countdownRoot.querySelector("[data-hours]");
  const minsEl = countdownRoot.querySelector("[data-mins]");
  const secsEl = countdownRoot.querySelector("[data-secs]");

  const pad = (n) => String(Math.max(0, n)).padStart(2, "0");

  const tick = () => {
    if (Number.isNaN(target.getTime())) return;
    const diff = Math.max(0, target.getTime() - Date.now());
    const totalSecs = Math.floor(diff / 1000);
    const days = Math.floor(totalSecs / 86400);
    const hours = Math.floor((totalSecs % 86400) / 3600);
    const mins = Math.floor((totalSecs % 3600) / 60);
    const secs = totalSecs % 60;
    if (daysEl) daysEl.textContent = pad(days);
    if (hoursEl) hoursEl.textContent = pad(hours);
    if (minsEl) minsEl.textContent = pad(mins);
    if (secsEl) secsEl.textContent = pad(secs);
  };

  tick();
  setInterval(tick, 1000);
}

const escapeHtml = (value) =>
  String(value)
    .replace(/&/g, "&amp;")
    .replace(/</g, "&lt;")
    .replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;");

const ticketPresentation = (title) => {
  const key = String(title || "").toLowerCase();
  if (key.includes("platinum")) return { className: "platinum", cta: "Book Platinum" };
  if (key.includes("gold")) return { className: "gold", cta: "Book Gold" };
  if (/\bvip\b/.test(key)) return { className: "vip", cta: "Get VIP Ticket" };
  if (key.includes("regular")) return { className: "regular", cta: "Get Regular Ticket" };
  return { className: "regular", cta: "Get Ticket" };
};

const renderTicketCard = (ticket) => {
  const presentation = ticketPresentation(ticket.title);
  let pricesHtml = "";
  if (ticket.pricing_mode === "tiered" && ticket.prices.length > 1) {
    pricesHtml = `<div class="price-split">${ticket.prices
      .map(
        (p) => `<div>
        <span class="price-label">${escapeHtml(p.label || "Option")}</span>
        <span class="price">${escapeHtml(p.display)}</span>
      </div>`
      )
      .join("")}</div>`;
  } else {
    const display = ticket.prices[0]?.display || "";
    pricesHtml = `<span class="price">${escapeHtml(display)}</span>`;
  }

  return `<article class="ticket-panel ticket-${presentation.className}">
    <p class="ticket-tier">${escapeHtml(String(ticket.title || "").toUpperCase())}</p>
    <h3>${escapeHtml(ticket.title)}</h3>
    <p class="ticket-note">${escapeHtml(ticket.description || "")}</p>
    ${pricesHtml}
    <a class="btn btn-ticket" href="${escapeHtml(ticket.book_url)}">${escapeHtml(presentation.cta)}</a>
  </article>`;
};

const loadTickets = async () => {
  const root = document.querySelector("[data-tickets-root]");
  if (!root) return;
  if (root.getAttribute("data-tickets-ready") === "1" && root.querySelector(".ticket-panel")) {
    return;
  }

  const controller = typeof AbortController !== "undefined" ? new AbortController() : null;
  const timer = controller ? setTimeout(() => controller.abort(), 8000) : null;

  try {
    const endpoint = new URL("api/tickets.php", window.location.href).toString();
    const res = await fetch(endpoint, {
      headers: { Accept: "application/json" },
      signal: controller ? controller.signal : undefined,
      cache: "no-store",
    });
    if (!res.ok) throw new Error("Failed to load tickets");
    const data = await res.json();
    const tickets = Array.isArray(data.tickets) ? data.tickets : [];
    if (!tickets.length) {
      root.innerHTML = `<p class="ticket-note" style="grid-column:1/-1;">Tickets will appear here once published.</p>`;
      return;
    }
    root.innerHTML = tickets.map(renderTicketCard).join("");
    root.setAttribute("data-tickets-ready", "1");
    observeReveals(root);
  } catch (err) {
    if (!root.querySelector(".ticket-panel")) {
      root.innerHTML = `<p class="ticket-note" style="grid-column:1/-1;">Unable to load live ticket prices. Please refresh or try again shortly.</p>`;
    }
  } finally {
    if (timer) clearTimeout(timer);
  }
};

loadTickets();
