/* ReadyLock Admin JS (minimal scaffold) */

(function ($) {
    "use strict";
  
    function onReady(fn) {
      $(document).ready(fn);
    }
  
    onReady(function () {
      // Placeholder:
      // - Build JSON for locks/plans from UI
      // - Add/remove meta keys dynamically
      // - Validate inputs before submit
      //
      // For now, keeping this empty-safe.
      if (window.ReadyLockAdmin && window.ReadyLockAdmin.nonce) {
        // Nonce available for future AJAX endpoints.
      }
    });
  })(jQuery);
  