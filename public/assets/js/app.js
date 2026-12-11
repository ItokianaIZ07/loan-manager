/* UEMS — comportements d'interface (sans dépendance) */
(function () {
  "use strict";
  var $ = function (s, c) { return (c || document).querySelector(s); };
  var $$ = function (s, c) { return Array.prototype.slice.call((c || document).querySelectorAll(s)); };

  /* ---------- Sidebar mobile ---------- */
  var sidebar = $("#sidebar"), overlay = $(".sidebar-overlay");
  function closeSidebar() { if (sidebar) sidebar.classList.remove("open"); if (overlay) overlay.classList.remove("open"); }
  document.addEventListener("click", function (e) {
    if (e.target.closest("[data-sidebar-toggle]")) {
      if (sidebar) sidebar.classList.toggle("open");
      if (overlay) overlay.classList.toggle("open");
    } else if (e.target === overlay) { closeSidebar(); }
  });

  /* ---------- Menus déroulants ---------- */
  function closeDropdowns(except) {
    $$("[data-dropdown] .dropdown-menu.open").forEach(function (m) {
      if (m !== except) { m.classList.remove("open"); var t = m.parentElement.querySelector("[data-dropdown-toggle]"); if (t) t.setAttribute("aria-expanded", "false"); }
    });
  }
  document.addEventListener("click", function (e) {
    var toggle = e.target.closest("[data-dropdown-toggle]");
    if (toggle) {
      var menu = toggle.parentElement.querySelector(".dropdown-menu");
      var open = menu.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open ? "true" : "false");
      closeDropdowns(menu);
      return;
    }
    if (!e.target.closest(".dropdown-menu")) closeDropdowns();
  });
  document.addEventListener("keydown", function (e) { if (e.key === "Escape") { closeDropdowns(); closeSidebar(); } });

  /* ---------- Alertes ---------- */
  function dismiss(alert) { alert.classList.add("is-hiding"); setTimeout(function () { alert.remove(); }, 250); }
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-dismiss]");
    if (b) dismiss(b.closest(".alert"));
  });
  $$(".alert-success[data-autohide]").forEach(function (a) { setTimeout(function () { if (a.isConnected) dismiss(a); }, 6000); });

  /* ---------- Afficher / masquer le mot de passe ---------- */
  document.addEventListener("click", function (e) {
    var b = e.target.closest("[data-toggle-password]");
    if (!b) return;
    var input = b.parentElement.querySelector("input");
    if (!input) return;
    var show = input.type === "password";
    input.type = show ? "text" : "password";
    b.setAttribute("aria-label", show ? "Masquer le mot de passe" : "Afficher le mot de passe");
  });

  /* ---------- Jauge de robustesse du mot de passe ---------- */
  $$("[data-password-meter]").forEach(function (input) {
    var bar = document.querySelector(input.getAttribute("data-password-meter"));
    if (!bar) return;
    input.addEventListener("input", function () {
      var v = input.value, score = 0;
      if (v.length >= 8) score++;
      if (/[A-Z]/.test(v) && /[a-z]/.test(v)) score++;
      if (/\d/.test(v)) score++;
      if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) score++;
      var colors = ["#e5eaf1", "#ef4444", "#f59e0b", "#3b82f6", "#16a34a"];
      bar.style.width = (v ? Math.max(score, 1) * 25 : 0) + "%";
      bar.style.background = colors[v ? Math.max(score, 1) : 0];
    });
  });

  /* ---------- Modales (dialog natif) ---------- */
  var confirmDialog = $("#confirm-dialog");
  function openDialog(d) { if (d && typeof d.showModal === "function" && !d.open) d.showModal(); }
  $$("dialog[data-open]").forEach(function (dialog) {
    openDialog(dialog);
    var first = dialog.querySelector("textarea, input:not([type=hidden])");
    if (first) first.focus();
  });
  document.addEventListener("click", function (e) {
    var opener = e.target.closest("[data-modal-open]");
    if (opener) {
      var d = document.getElementById(opener.getAttribute("data-modal-open"));
      if (!d) return;
      var form = d.querySelector("form");
      if (form && opener.hasAttribute("data-action")) form.setAttribute("action", opener.getAttribute("data-action"));
      $$("[data-fill]", d).forEach(function (el) { el.textContent = opener.getAttribute("data-" + el.getAttribute("data-fill")) || ""; });
      openDialog(d);
      var first = d.querySelector("textarea, input:not([type=hidden])");
      if (first) setTimeout(function () { first.focus(); }, 30);
      return;
    }
    var closer = e.target.closest("[data-modal-close]");
    if (closer) { var dd = closer.closest("dialog"); if (dd) dd.close(); return; }
    if (e.target.tagName === "DIALOG" && e.target.classList.contains("modal")) e.target.close();
  });

  /* ---------- Confirmation avant envoi (data-confirm) ---------- */
  var pendingForm = null, pendingSubmitter = null;
  function lockSubmit(form, button) {
    if (form.__submitting) return false;
    form.__submitting = true;
    if (button) {
      button.__originalHtml = button.innerHTML;
      button.__originalDisabled = button.disabled;
      button.textContent = button.getAttribute("data-loading-label") || "Traitement en cours…";
      button.disabled = true;
    }
    return true;
  }
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (form.__confirmed || !form.hasAttribute("data-confirm") || !confirmDialog) return;
    e.preventDefault();
    pendingForm = form; pendingSubmitter = e.submitter || null;
    $("[data-confirm-title]", confirmDialog).textContent = form.getAttribute("data-confirm-title") || "Confirmer l'action";
    $("[data-confirm-text]", confirmDialog).textContent = form.getAttribute("data-confirm");
    var ok = $("[data-confirm-ok]", confirmDialog);
    ok.textContent = form.getAttribute("data-confirm-button") || "Confirmer";
    ok.className = "btn " + (form.getAttribute("data-confirm-tone") === "danger" ? "btn-danger" : "btn-primary");
    var icon = $(".modal-icon", confirmDialog);
    icon.className = "modal-icon" + (form.getAttribute("data-confirm-tone") === "danger" ? " danger" : "");
    openDialog(confirmDialog);
  }, true);
  if (confirmDialog) {
    confirmDialog.addEventListener("click", function (e) {
      if (!e.target.closest("[data-confirm-ok]") || !pendingForm) return;
      var f = pendingForm;
      if (pendingSubmitter && pendingSubmitter.name) {
        var h = document.createElement("input");
        h.type = "hidden"; h.name = pendingSubmitter.name; h.value = pendingSubmitter.value; f.appendChild(h);
      }
      f.__confirmed = true;
      lockSubmit(f, pendingSubmitter || f.querySelector("button[type=submit], button:not([type])"));
      confirmDialog.close();
      f.submit();
    });
    confirmDialog.addEventListener("close", function () { pendingForm = null; pendingSubmitter = null; });
  }

  /* ---------- Bouton « chargement » à l'envoi ---------- */
  document.addEventListener("submit", function (e) {
    var form = e.target;
    if (e.defaultPrevented || form.hasAttribute("data-live-filter") || form.hasAttribute("data-no-loading")) return;
    if (form.method.toLowerCase() === "post") {
      if (!lockSubmit(form, e.submitter || form.querySelector("button[type=submit], button:not([type])"))) {
        e.preventDefault();
        return;
      }
    }
    var btn = e.submitter || form.querySelector("button[type=submit], button:not([type])");
    if (btn && btn.classList) setTimeout(function () { btn.classList.add("is-loading"); }, 0);
  });
  window.addEventListener("pageshow", function () {
    $$(".btn.is-loading").forEach(function (b) { b.classList.remove("is-loading"); });
    $$("form[method=post]").forEach(function (form) {
      form.__submitting = false;
      var btn = form.querySelector("button[type=submit], button:not([type])");
      if (btn && btn.__originalHtml !== undefined) {
        btn.innerHTML = btn.__originalHtml;
        btn.disabled = btn.__originalDisabled;
        delete btn.__originalHtml;
        delete btn.__originalDisabled;
      }
    });
  });

  /* ---------- Envoi automatique d'un select ---------- */
  document.addEventListener("change", function (e) {
    var el = e.target.closest("[data-autosubmit]");
    if (el && el.form) el.form.requestSubmit();
  });

  /* ---------- Filtres « live » (catalogue, utilisateurs…) ---------- */
  $$("form[data-live-filter]").forEach(function (form) {
    var target = document.querySelector(form.getAttribute("data-live-filter"));
    if (!target) return;
    var timer = null, controller = null;
    function urlFrom(page) {
      var url = new URL(form.getAttribute("action") || location.pathname, location.origin);
      new FormData(form).forEach(function (v, k) { if (v !== "" && k !== "page") url.searchParams.set(k, v); });
      if (page && page > 1) url.searchParams.set("page", page);
      return url;
    }
    function load(url) {
      if (controller) controller.abort();
      controller = new AbortController();
      target.classList.add("is-loading-results");
      fetch(url.toString(), { headers: { "X-Requested-With": "XMLHttpRequest" }, signal: controller.signal })
        .then(function (r) { return r.ok ? r.text() : Promise.reject(); })
        .then(function (html) {
          var doc = new DOMParser().parseFromString(html, "text/html");
          var next = doc.querySelector(form.getAttribute("data-live-filter"));
          if (next) target.innerHTML = next.innerHTML;
          history.replaceState({}, "", url);
        })
        .catch(function (err) { if (err && err.name === "AbortError") return; })
        .then(function () { target.classList.remove("is-loading-results"); });
    }
    form.addEventListener("submit", function (e) { e.preventDefault(); clearTimeout(timer); load(urlFrom(1)); });
    form.addEventListener("input", function (e) {
      if (e.target.type === "search" || e.target.type === "text") { clearTimeout(timer); timer = setTimeout(function () { load(urlFrom(1)); }, 300); }
    });
    form.addEventListener("change", function (e) { if (e.target.tagName === "SELECT" || e.target.type === "checkbox") { clearTimeout(timer); load(urlFrom(1)); } });
    var reset = form.querySelector("[data-reset]");
    if (reset) reset.addEventListener("click", function (e) {
      e.preventDefault();
      $$("input[type=search], input[type=text]", form).forEach(function (i) { i.value = ""; });
      $$("select", form).forEach(function (s) { s.selectedIndex = 0; });
      load(urlFrom(1));
    });
    target.addEventListener("click", function (e) {
      var a = e.target.closest(".pagination a");
      if (!a) return;
      e.preventDefault();
      load(new URL(a.href));
      window.scrollTo({ top: 0, behavior: "smooth" });
    });
  });

  /* ---------- Formulaire de demande : lignes de matériel ---------- */
  var list = $("#equipment-list"), addBtn = $("#add-equipment"), tpl = $("#equipment-option-template");
  if (list && addBtn && tpl) {
    var index = $$(".request-item-row", list).length;
    var recap = { lines: $("[data-recap-lines]"), units: $("[data-recap-units]") };
    function rows() { return $$(".request-item-row", list); }
    function refresh() {
      var chosen = {};
      rows().forEach(function (row) { var s = row.querySelector("select"); if (s.value) chosen[s.value] = true; });
      var units = 0, lines = 0;
      rows().forEach(function (row) {
        var s = row.querySelector("select"), q = row.querySelector("input[type=number]"), hint = row.querySelector(".line-hint");
        $$("option", s).forEach(function (o) { o.disabled = !!(o.value && chosen[o.value] && o.value !== s.value); });
        var opt = s.options[s.selectedIndex], avail = opt && opt.value ? parseInt(opt.getAttribute("data-available") || "0", 10) : null;
        if (avail !== null) { q.max = String(Math.max(avail, 1)); }
        var n = parseInt(q.value || "0", 10);
        if (hint) {
          if (avail === null) { hint.textContent = ""; hint.className = "line-hint"; }
          else if (avail === 0) { hint.textContent = "Aucun exemplaire disponible pour le moment."; hint.className = "line-hint warn"; }
          else if (n > avail) { hint.textContent = "Seulement " + avail + " exemplaire(s) disponible(s)."; hint.className = "line-hint warn"; }
          else { hint.textContent = avail + " exemplaire(s) disponible(s)."; hint.className = "line-hint"; }
        }
        if (s.value) { lines++; units += Math.max(n, 0) || 0; }
        var rm = row.querySelector(".remove-line"); if (rm) rm.disabled = rows().length === 1;
      });
      if (recap.lines) recap.lines.textContent = lines;
      if (recap.units) recap.units.textContent = units;
    }
    function buildRow() {
      var row = document.createElement("div"); row.className = "request-item-row";
      row.innerHTML = '<select name="items[' + index + '][id_equipment]" required aria-label="Équipement"><option value="">Choisir un équipement</option>' + tpl.innerHTML + '</select>' +
        '<input type="number" name="items[' + index + '][quantity]" min="1" value="1" required aria-label="Quantité">' +
        '<button type="button" class="remove-line" aria-label="Supprimer cette ligne"><svg class="icon"><use href="#i-x"/></svg></button>' +
        '<div class="line-hint"></div>';
      index++; return row;
    }
    addBtn.addEventListener("click", function () { var r = buildRow(); list.appendChild(r); refresh(); r.querySelector("select").focus(); });
    list.addEventListener("click", function (e) { var rm = e.target.closest(".remove-line"); if (rm && !rm.disabled) { rm.closest(".request-item-row").remove(); refresh(); } });
    list.addEventListener("input", refresh); list.addEventListener("change", refresh);
    refresh();
  }
  /* dates : le retour est toujours après l'emprunt */
  var d1 = $("[data-date-from]"), d2 = $("[data-date-to]");
  if (d1 && d2) {
    var sync = function () {
      if (!d1.value) return;
      var min = new Date(d1.value + "T00:00:00"); min.setDate(min.getDate() + 1);
      var iso = min.toISOString().slice(0, 10);
      d2.min = iso; if (d2.value && d2.value < iso) d2.value = iso;
    };
    d1.addEventListener("change", sync); sync();
  }

  /* ---------- Formulaire de retour ---------- */
  var returnForm = $("[data-return-form]");
  if (returnForm) {
    var lines = $$(".return-line", returnForm), all = $("[data-check-all]"), counter = $("[data-return-count]");
    function updateReturn() {
      var n = 0;
      lines.forEach(function (l) {
        var c = l.querySelector("input[type=checkbox]"), on = c.checked;
        l.classList.toggle("is-off", !on);
        $$("select, input[type=text]", l).forEach(function (i) { i.disabled = !on; });
        if (on) n++;
      });
      if (counter) counter.textContent = n;
      if (all) all.checked = n === lines.length;
      var submit = $("button[type=submit]", returnForm); if (submit) submit.disabled = n === 0;
    }
    lines.forEach(function (l) { l.querySelector("input[type=checkbox]").addEventListener("change", updateReturn); });
    if (all) all.addEventListener("change", function () { lines.forEach(function (l) { l.querySelector("input[type=checkbox]").checked = all.checked; }); updateReturn(); });
    updateReturn();
  }
})();
