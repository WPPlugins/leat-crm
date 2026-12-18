"use strict";
(() => {
  // packages/block-components/src/referral/referral-link.ts
  function buildReferralLink(homeUrl, referralCode) {
    const code = referralCode || "";
    return {
      referralCode: code,
      referralUrl: homeUrl ? `${homeUrl}?ref=${code}` : ""
    };
  }

  // packages/order-referral-prompt/build-module/prompt.mjs
  var FETCH_TIMEOUT_MS = 1e4;
  var COPIED_MS = 2e3;
  async function fetchReferralCode(restUrl, nonce, timeoutMs = FETCH_TIMEOUT_MS) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), timeoutMs);
    try {
      const response = await fetch(restUrl, {
        credentials: "same-origin",
        headers: { "X-WP-Nonce": nonce },
        signal: controller.signal
      });
      if (!response.ok) {
        return "";
      }
      const data = await response.json();
      const code = data?.contact?.attributes?.referral_code;
      return typeof code === "string" ? code : "";
    } catch {
      return "";
    } finally {
      clearTimeout(timer);
    }
  }
  async function copyLink(input) {
    try {
      await navigator.clipboard.writeText(input.value);
      return true;
    } catch {
      input.select();
      return document.execCommand("copy");
    }
  }
  async function mountPrompt(root) {
    const { restUrl = "", nonce = "", homeUrl = "", copied = "" } = root.dataset;
    const code = await fetchReferralCode(restUrl, nonce);
    const url = buildReferralLink(homeUrl, code).referralUrl;
    const input = root.querySelector(".leat-order-referral__link");
    const button = root.querySelector(".leat-order-referral__copy");
    const status = root.querySelector(".leat-order-referral__status");
    if (code === "" || url === "" || !input || !button) {
      return;
    }
    input.value = url;
    root.hidden = false;
    let clearStatus;
    button.addEventListener("click", () => {
      void copyLink(input).then((done) => {
        if (!done || !status) {
          return;
        }
        status.textContent = copied;
        clearTimeout(clearStatus);
        clearStatus = setTimeout(() => {
          status.textContent = "";
        }, COPIED_MS);
      });
    });
  }
  function mountAll() {
    document.querySelectorAll("[data-leat-order-referral]").forEach((root) => void mountPrompt(root));
  }

  // packages/order-referral-prompt/build-module/index.mjs
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", mountAll);
  } else {
    mountAll();
  }
})();
//# sourceMappingURL=index.js.map
