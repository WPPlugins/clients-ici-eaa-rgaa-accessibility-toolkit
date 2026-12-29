(function () {
  "use strict";
  var cfg = window.ciEaaConfig || {};

  function applyFixes() {
    if (cfg.blankWarning) {
      var links = document.querySelectorAll('a[target="_blank"]');
      for (var i = 0; i < links.length; i++) {
        var a = links[i];
        if (!a.getAttribute("aria-label") && !a.getAttribute("title")) {
          var txt = (a.textContent || "").replace(/\s+/g, " ").trim();
          if (txt && txt.toLowerCase().indexOf("nouvel onglet") === -1 && txt.toLowerCase().indexOf("new tab") === -1) {
            a.setAttribute("aria-label", txt + " " + (cfg.newTabNotice || "(opens in a new tab)"));
          }
        }
      }
    }

    if (cfg.wcAriaFix) {
      var buttons = document.querySelectorAll("button, a.cart-contents, a.search-submit, .menu-toggle");
      for (var j = 0; j < buttons.length; j++) {
        var el = buttons[j];
        var label = (el.textContent || "").replace(/\s+/g, " ").trim();
        if (label || el.getAttribute("aria-label") || el.getAttribute("title")) {
          continue;
        }
        var cls = (el.className || "").toLowerCase();
        if (cls.indexOf("cart") !== -1) {
          el.setAttribute("aria-label", cfg.cartLabel || "View cart");
        } else if (cls.indexOf("search") !== -1) {
          el.setAttribute("aria-label", cfg.searchLabel || "Search");
        } else if (cls.indexOf("menu") !== -1 || cls.indexOf("toggle") !== -1) {
          el.setAttribute("aria-label", cfg.menuLabel || "Toggle menu");
        }
      }
    }
  }

  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", applyFixes);
  } else {
    applyFixes();
  }
})();
