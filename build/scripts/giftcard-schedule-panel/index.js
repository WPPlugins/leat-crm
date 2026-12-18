"use strict";
(() => {
  // packages/giftcard-schedule-panel/build-module/index.mjs
  function getConfig() {
    return window.leatGiftcardSchedule;
  }
  function init() {
    const panel = document.querySelector(".leat-giftcard-schedule");
    if (!panel) {
      return;
    }
    const orderId = panel.dataset.orderId || "";
    const cfg = getConfig();
    const fallbackAjax = window.ajaxurl;
    const ajaxUrl = cfg?.ajaxUrl || fallbackAjax || "/wp-admin/admin-ajax.php";
    const nonce = cfg?.nonce || "";
    const result = panel.querySelector(".leat-schedule-result");
    for (const btn of panel.querySelectorAll(
      ".leat-schedule-btn"
    )) {
      btn.addEventListener("click", async () => {
        const action = btn.dataset.action || "";
        const body = new URLSearchParams();
        body.set("action", "leat_giftcard_schedule_action");
        body.set("nonce", nonce);
        body.set("order_id", orderId);
        body.set("schedule_action", action);
        if (action === "reschedule") {
          const value = panel.querySelector(".leat-reschedule-value")?.value || "";
          body.set("send_date", value.replace("T", " "));
        }
        if (action === "update_recipient") {
          const value = panel.querySelector(".leat-recipient-value")?.value || "";
          body.set("recipient_email", value.trim());
        }
        const line = btn.closest(".leat-giftcard-line");
        if (line) {
          body.set("item_id", line.dataset.itemId || "");
        }
        if (action === "reschedule_item" && line) {
          const value = line.querySelector(".leat-line-reschedule-value")?.value || "";
          body.set("send_date", value.replace("T", " "));
        }
        if (action === "update_item_recipient" && line) {
          const value = line.querySelector(".leat-line-recipient-value")?.value || "";
          body.set("recipient_email", value.trim());
        }
        const details = btn.closest(".leat-giftcard-details");
        if ((action === "update_details" || action === "update_item_details") && details) {
          const name = details.querySelector(".leat-details-name");
          if (name) {
            body.set("recipient_name", name.value.trim());
          }
          const message = details.querySelector(
            ".leat-details-message"
          );
          if (message) {
            body.set("recipient_message", message.value);
          }
        }
        if (result) {
          result.textContent = "\u2026";
        }
        try {
          const res = await fetch(ajaxUrl, {
            method: "POST",
            body,
            credentials: "same-origin"
          });
          const json = await res.json();
          if (result) {
            result.textContent = json?.data?.message || (json.success ? "Done" : "Error");
          }
          if (json?.success && json?.data?.reload) {
            window.location.reload();
            return;
          }
          const saved = json?.data?.details;
          if (json?.success && details && saved && typeof saved === "object") {
            const name = details.querySelector(".leat-details-name");
            if (name && typeof saved.name === "string") {
              name.value = saved.name;
            }
            const message = details.querySelector(
              ".leat-details-message"
            );
            if (message && typeof saved.message === "string") {
              message.value = saved.message;
            }
            return;
          }
          const updated = json?.data?.recipient;
          if (json?.success && typeof updated === "string" && updated && action === "update_item_recipient" && line) {
            const display = line.querySelector(
              ".leat-line-recipient-display"
            );
            if (display) {
              display.textContent = updated;
            }
            const lineSource = line.querySelector(
              ".leat-line-recipient-source"
            );
            if (lineSource && typeof json?.data?.source === "string") {
              lineSource.textContent = json.data.source;
            }
          } else if (json?.success && typeof updated === "string" && updated) {
            const display = panel.querySelector(
              ".leat-giftcard-recipient-value"
            );
            if (display) {
              display.textContent = updated;
            }
            const source = panel.querySelector(
              ".leat-giftcard-recipient-source"
            );
            if (source && typeof json?.data?.source === "string") {
              source.textContent = json.data.source;
            }
          }
        } catch (e) {
          if (result) {
            result.textContent = "Request failed";
          }
        }
      });
    }
  }
  document.addEventListener("DOMContentLoaded", init);
})();
//# sourceMappingURL=index.js.map
