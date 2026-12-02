(function () {
  var shell = document.querySelector("[data-admin-shell]");
  if (!shell) return;

  var openBtn = shell.querySelector("[data-admin-open]");
  var closeBtns = shell.querySelectorAll("[data-admin-close]");
  var mq = window.matchMedia("(min-width: 1024px)");

  function setOpen(open) {
    shell.classList.toggle("is-nav-open", open);
    document.documentElement.style.overflow = open && !mq.matches ? "hidden" : "";
    if (openBtn) openBtn.setAttribute("aria-expanded", open ? "true" : "false");
  }

  if (openBtn) {
    openBtn.addEventListener("click", function () {
      setOpen(!shell.classList.contains("is-nav-open"));
    });
  }

  closeBtns.forEach(function (btn) {
    btn.addEventListener("click", function () {
      setOpen(false);
    });
  });

  document.addEventListener("keydown", function (e) {
    if (e.key === "Escape") setOpen(false);
  });

  function onMq() {
    if (mq.matches) setOpen(false);
  }

  if (mq.addEventListener) mq.addEventListener("change", onMq);
  else mq.addListener(onMq);

  shell.querySelectorAll(".admin-nav-link").forEach(function (link) {
    link.addEventListener("click", function () {
      if (!mq.matches) setOpen(false);
    });
  });
})();

(function () {
  function copyText(text) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
      return navigator.clipboard.writeText(text);
    }
    return new Promise(function (resolve, reject) {
      var ta = document.createElement("textarea");
      ta.value = text;
      ta.setAttribute("readonly", "");
      ta.style.position = "fixed";
      ta.style.left = "-9999px";
      document.body.appendChild(ta);
      ta.select();
      try {
        document.execCommand("copy");
        resolve();
      } catch (err) {
        reject(err);
      } finally {
        document.body.removeChild(ta);
      }
    });
  }

  document.querySelectorAll("[data-copy]").forEach(function (btn) {
    btn.addEventListener("click", function () {
      var sel = btn.getAttribute("data-copy");
      var el = sel ? document.querySelector(sel) : null;
      if (!el) return;
      var text = (el.textContent || "").trim();
      var original = btn.textContent;
      copyText(text)
        .then(function () {
          btn.textContent = "Copied";
          setTimeout(function () {
            btn.textContent = original;
          }, 1400);
        })
        .catch(function () {
          btn.textContent = "Failed";
          setTimeout(function () {
            btn.textContent = original;
          }, 1400);
        });
    });
  });
})();
