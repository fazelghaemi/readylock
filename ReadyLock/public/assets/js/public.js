/* ReadyLock Public JS
   Keep it lightweight. No dependencies.
*/

(function () {
    "use strict";
  
    function onReady(fn) {
      if (document.readyState === "loading") {
        document.addEventListener("DOMContentLoaded", fn);
      } else {
        fn();
      }
    }
  
    onReady(function () {
      // Track CTA clicks (optional, safe)
      document.addEventListener("click", function (e) {
        var el = e.target;
        if (!el) return;
  
        // Support clicking on inner spans etc.
        var btn = el.closest && el.closest(".readylock .readylock-btn");
        if (!btn) return;
  
        // Optional: hook for analytics later
        // Example:
        // if (window.gtag) { gtag('event', 'readylock_cta_click', { ... }); }
      });
    });
  })();
  