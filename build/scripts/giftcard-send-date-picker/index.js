"use strict";
(() => {
  // packages/giftcard-send-date-picker/build-module/display-value.mjs
  var CANONICAL = /^\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}$/;
  function displayValue(value, dateOnly) {
    const trimmed = value.trim();
    if (!CANONICAL.test(trimmed)) {
      return value;
    }
    return dateOnly ? trimmed.slice(0, 10) : trimmed.replace(" ", "T");
  }
  function refillSavedDate(input) {
    const attribute = input.getAttribute("value") ?? "";
    const date = displayValue(attribute, true);
    if (date === attribute) {
      return false;
    }
    if (input.value === "") {
      input.value = date;
    }
    return true;
  }

  // packages/giftcard-send-date-picker/build-module/index.mjs
  var dateOnlyWindow = window.leatGiftcardSendDate;
  var INPUT_TYPE = dateOnlyWindow ? "date" : "datetime-local";
  var REFILL_INTERVAL_MS = 250;
  var refillTimer;
  var SURFACE_PROPS = [
    "background-color",
    "background-image",
    "border-top-width",
    "border-top-style",
    "border-top-color",
    "border-right-width",
    "border-right-style",
    "border-right-color",
    "border-bottom-width",
    "border-bottom-style",
    "border-bottom-color",
    "border-left-width",
    "border-left-style",
    "border-left-color",
    "border-top-left-radius",
    "border-top-right-radius",
    "border-bottom-right-radius",
    "border-bottom-left-radius",
    "color",
    "box-shadow"
  ];
  function matchSurfaceToTheme(input) {
    const reference = document.querySelector(
      '.wc-block-components-text-input input[type="email"], .wc-block-components-text-input input[type="text"], .wc-block-components-text-input input[type="tel"], .wc-block-components-text-input input[type="url"], .wc-block-components-text-input input[type="number"]'
    );
    if (!reference || reference === input) {
      return false;
    }
    const computed = window.getComputedStyle(reference);
    for (const prop of SURFACE_PROPS) {
      input.style.setProperty(prop, computed.getPropertyValue(prop));
    }
    return true;
  }
  function enhance(input) {
    if (input.getAttribute("type") !== INPUT_TYPE) {
      input.setAttribute("type", INPUT_TYPE);
    }
    if (dateOnlyWindow) {
      input.min = dateOnlyWindow.min;
      input.max = dateOnlyWindow.max;
    }
    if (input.dataset.leatSendDateThemed !== "1" && matchSurfaceToTheme(input)) {
      input.dataset.leatSendDateThemed = "1";
    }
    if (dateOnlyWindow) {
      return refillSavedDate(input);
    }
    if (input.dataset.leatSendDateEnhanced === "1") {
      return false;
    }
    input.dataset.leatSendDateEnhanced = "1";
    const display = displayValue(input.value, false);
    if (display !== input.value) {
      input.value = display;
    }
    return false;
  }
  function scan() {
    const inputs = document.querySelectorAll(
      'input[name="giftcard_send_date"], input[id*="giftcard_send_date"]'
    );
    let holdsTime = false;
    for (const input of inputs) {
      holdsTime = enhance(input) || holdsTime;
    }
    if (holdsTime && refillTimer === void 0) {
      refillTimer = window.setInterval(scan, REFILL_INTERVAL_MS);
    } else if (!holdsTime && refillTimer !== void 0) {
      window.clearInterval(refillTimer);
      refillTimer = void 0;
    }
  }
  function init() {
    scan();
    const observer = new MutationObserver(() => scan());
    observer.observe(document.body, { childList: true, subtree: true });
  }
  var leatWp = window.wp;
  if (typeof leatWp !== "undefined" && typeof leatWp.domReady === "function") {
    leatWp.domReady(init);
  } else {
    document.addEventListener("DOMContentLoaded", init);
  }
})();
//# sourceMappingURL=index.js.map
