"use strict";
(() => {
  var __create = Object.create;
  var __defProp = Object.defineProperty;
  var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
  var __getOwnPropNames = Object.getOwnPropertyNames;
  var __getProtoOf = Object.getPrototypeOf;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __commonJS = (cb, mod) => function __require() {
    return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
  };
  var __copyProps = (to, from, except, desc) => {
    if (from && typeof from === "object" || typeof from === "function") {
      for (let key of __getOwnPropNames(from))
        if (!__hasOwnProp.call(to, key) && key !== except)
          __defProp(to, key, { get: () => from[key], enumerable: !(desc = __getOwnPropDesc(from, key)) || desc.enumerable });
    }
    return to;
  };
  var __toESM = (mod, isNodeMode, target) => (target = mod != null ? __create(__getProtoOf(mod)) : {}, __copyProps(
    // If the importer is in node compatibility mode or this is not an ESM
    // file that has been converted to a CommonJS file using a Babel-
    // compatible transform (i.e. "__esModule" has not been set), then set
    // "default" to the CommonJS "module.exports" for node compatibility.
    isNodeMode || !mod || !mod.__esModule ? __defProp(target, "default", { value: mod, enumerable: true }) : target,
    mod
  ));

  // vendor-external:react
  var require_react = __commonJS({
    "vendor-external:react"(exports, module) {
      module.exports = window.React;
    }
  });

  // package-external:@wordpress/element
  var require_element = __commonJS({
    "package-external:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // package-external:@wordpress/plugins
  var require_plugins = __commonJS({
    "package-external:@wordpress/plugins"(exports, module) {
      module.exports = window.wp.plugins;
    }
  });

  // package-external:@wordpress/data
  var require_data = __commonJS({
    "package-external:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // package-external:@wordpress/hooks
  var require_hooks = __commonJS({
    "package-external:@wordpress/hooks"(exports, module) {
      module.exports = window.wp.hooks;
    }
  });

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/giftcard-line-editor/build-module/index.mjs
  var import_react2 = __toESM(require_react(), 1);
  var import_element = __toESM(require_element(), 1);
  var import_plugins = __toESM(require_plugins(), 1);
  var import_data = __toESM(require_data(), 1);
  var import_hooks = __toESM(require_hooks(), 1);

  // packages/giftcard-line-editor/build-module/line-editor-modal.mjs
  var import_react = __toESM(require_react(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  function errorMessage(error, fallback) {
    if (error && typeof error === "object" && "message" in error) {
      const message = error.message;
      if (typeof message === "string" && message !== "") {
        return message;
      }
    }
    return fallback;
  }
  var CHECKED_AMOUNT = 'input[type="radio"]:checked';
  function errorField(error) {
    const { field, data } = error ?? {};
    const name = field || data?.field;
    return typeof name === "string" ? name : "";
  }
  function LineEditorModal({
    line,
    strings,
    onSave,
    onSplit,
    onClose
  }) {
    const dialog = (0, import_react.useRef)(null);
    const saveButton = (0, import_react.useRef)(null);
    const id = (0, import_react.useId)();
    const field = (suffix) => `${id}-${suffix}`;
    const [values, setValues] = (0, import_react.useState)({
      amount: line.amount.current,
      email: line.personalization.email,
      name: line.personalization.name,
      message: line.personalization.message,
      send_date: line.personalization.sendDate
    });
    const [busy, setBusy] = (0, import_react.useState)(false);
    const [failure, setFailure] = (0, import_react.useState)(null);
    const startsCustom = line.amount.mode === "presets_custom" && !line.amount.options.some((option) => option.value === line.amount.current);
    const [customSelected, setCustomSelected] = (0, import_react.useState)(startsCustom);
    const [customAmount, setCustomAmount] = (0, import_react.useState)(
      startsCustom ? line.amount.current : ""
    );
    (0, import_react.useEffect)(() => {
      const element = dialog.current;
      if (element && !element.open && typeof element.showModal === "function") {
        element.showModal();
      }
      const first = element?.querySelector(CHECKED_AMOUNT) ?? element?.querySelector("input, textarea");
      first?.focus();
      return () => element?.close();
    }, []);
    const controlFor = (name) => {
      if (name === "amount" && !customSelected && line.amount.mode !== "custom") {
        return dialog.current?.querySelector(CHECKED_AMOUNT) ?? null;
      }
      const suffixes = {
        amount: customSelected ? "custom-amount" : "amount",
        email: "email",
        name: "name",
        message: "message",
        send_date: "date"
      };
      return document.getElementById(field(suffixes[name] ?? ""));
    };
    (0, import_react.useLayoutEffect)(() => {
      if (failure && !busy) {
        (controlFor(failure.field) ?? failure.button ?? saveButton.current)?.focus();
      }
    }, [failure, busy]);
    const set = (field2) => (event) => setValues((current) => ({ ...current, [field2]: event.target.value }));
    const run = async (action, button) => {
      setBusy(true);
      setFailure(null);
      try {
        await action();
        onClose();
      } catch (e) {
        setFailure({ message: errorMessage(e, strings.error), field: errorField(e), button });
        setBusy(false);
      }
    };
    const selectCustom = () => {
      setCustomSelected(true);
      setValues((current) => ({ ...current, amount: customAmount }));
    };
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
      "dialog",
      {
        ref: dialog,
        className: "leat-gc-editor",
        "aria-labelledby": field("title"),
        onCancel: (event) => {
          event.preventDefault();
          if (!busy) {
            onClose();
          }
        },
        children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
          "form",
          {
            className: "leat-gc-editor__form",
            onSubmit: (event) => {
              event.preventDefault();
              void run(() => onSave(values));
            },
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("h2", { id: field("title"), className: "leat-gc-editor__title", children: [
                strings.modalTitle,
                ": ",
                line.name
              ] }),
              line.amount.mode === "fixed" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("strong", { children: [
                  strings.amount,
                  ":"
                ] }),
                " ",
                line.amount.label
              ] }),
              (line.amount.mode === "presets" || line.amount.mode === "presets_custom") && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("fieldset", { className: "leat-gc-editor__row leat-gc-editor__amounts", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("legend", { children: strings.amount }),
                line.amount.options.map((option) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("label", { className: "leat-gc-editor__amount", children: [
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                    "input",
                    {
                      type: "radio",
                      name: field("amount"),
                      value: option.value,
                      checked: !customSelected && values.amount === option.value,
                      onChange: (event) => {
                        setCustomSelected(false);
                        setCustomAmount("");
                        set("amount")(event);
                      }
                    }
                  ),
                  " ",
                  option.label
                ] }, option.value)),
                line.amount.mode === "presets_custom" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("label", { className: "leat-gc-editor__amount", children: [
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                    "input",
                    {
                      type: "radio",
                      name: field("amount"),
                      value: "custom",
                      checked: customSelected,
                      onChange: selectCustom
                    }
                  ),
                  " ",
                  strings.customAmount
                ] })
              ] }),
              line.amount.mode === "presets_custom" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("custom-amount"), children: line.amount.rangeLabel || strings.customAmount }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "input",
                  {
                    id: field("custom-amount"),
                    type: "number",
                    required: customSelected,
                    min: line.amount.min,
                    max: line.amount.max,
                    step: line.amount.step,
                    value: customAmount,
                    onClick: selectCustom,
                    onChange: (event) => {
                      setCustomSelected(true);
                      setCustomAmount(event.target.value);
                      setValues((current) => ({ ...current, amount: event.target.value }));
                    }
                  }
                )
              ] }),
              line.amount.mode === "custom" && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("amount"), children: line.amount.rangeLabel || strings.amount }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "input",
                  {
                    id: field("amount"),
                    type: "number",
                    required: true,
                    min: line.amount.min,
                    max: line.amount.max,
                    step: line.amount.step,
                    value: values.amount,
                    onChange: set("amount")
                  }
                )
              ] }),
              line.fields.email && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("email"), children: strings.recipientEmail }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "input",
                  {
                    id: field("email"),
                    type: "email",
                    value: values.email,
                    onChange: set("email"),
                    "aria-describedby": field("email-help")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("small", { id: field("email-help"), children: line.checkoutRecipient ? strings.emailCheckout : strings.emailHelp })
              ] }),
              line.fields.name && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("name"), children: strings.recipientName }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "input",
                  {
                    id: field("name"),
                    type: "text",
                    value: values.name,
                    onChange: set("name")
                  }
                )
              ] }),
              line.fields.message && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("message"), children: strings.message }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "textarea",
                  {
                    id: field("message"),
                    rows: 3,
                    value: values.message,
                    onChange: set("message")
                  }
                )
              ] }),
              line.fields.schedule && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("p", { className: "leat-gc-editor__row", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("label", { htmlFor: field("date"), children: strings.deliveryDate }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "input",
                  {
                    id: field("date"),
                    type: line.fields.schedule.dateOnly ? "date" : "datetime-local",
                    min: line.fields.schedule.min,
                    max: line.fields.schedule.max,
                    value: values.send_date,
                    onChange: set("send_date"),
                    "aria-describedby": field("date-help")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("small", { id: field("date-help"), children: strings.deliveryHelp })
              ] }),
              line.quantity > 1 && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-gc-editor__row leat-gc-editor__split", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { children: strings.sharedNote.replace("%d", String(line.quantity)) }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "button",
                  {
                    type: "button",
                    className: "leat-gc-editor__secondary",
                    disabled: busy,
                    onClick: (event) => void run(() => onSplit(values), event.currentTarget),
                    children: strings.split
                  }
                )
              ] }),
              failure && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-gc-editor__error", role: "alert", children: failure.message }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-gc-editor__actions", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "button",
                  {
                    type: "button",
                    className: "leat-gc-editor__secondary",
                    disabled: busy,
                    onClick: onClose,
                    children: strings.cancel
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  "button",
                  {
                    ref: saveButton,
                    type: "submit",
                    className: "leat-gc-editor__primary",
                    disabled: busy,
                    children: busy ? strings.saving : strings.save
                  }
                )
              ] })
            ]
          }
        )
      }
    );
  }

  // packages/giftcard-line-editor/build-module/index.mjs
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  if (typeof document !== "undefined" && true && !document.head.querySelector("style[data-wp-hash='0100f9505e']")) {
    const style = document.createElement("style");
    style.setAttribute("data-wp-hash", "0100f9505e");
    style.appendChild(document.createTextNode(".leat-gc-lines{margin:0;padding:16px 0}.leat-gc-lines__title{font-size:1em;font-weight:600;margin:0 0 8px}.leat-gc-lines__list{list-style:none;margin:0;padding:0}.leat-gc-lines__line{align-items:center;border-top:1px solid rgba(0,0,0,.1);display:grid;gap:2px 12px;grid-template-columns:1fr auto;padding:8px 0}.leat-gc-lines__line:first-child{border-top:0}.leat-gc-lines__name{font-weight:500}.leat-gc-lines__summary{font-size:.875em;grid-column:1;opacity:.75;overflow-wrap:anywhere}.leat-gc-lines__edit{background:none;border:0;color:inherit;cursor:pointer;font:inherit;font-size:.875em;grid-column:2;grid-row:1/span 2;padding:4px 0;text-decoration:underline}.wp-block-woocommerce-checkout-order-summary-block .wc-block-components-totals-wrapper.slot-wrapper>.wc-block-components-order-meta>.leat-gc-lines{padding:16px}.leat-giftcard-line-edit{background:none;border:0;color:inherit;cursor:pointer;display:block;font:inherit;font-size:.875em;margin:4px 0 0;padding:0;text-decoration:underline}.leat-gc-editor{background:#fff;border:0;border-radius:8px;box-shadow:0 12px 48px rgba(0,0,0,.25);color:inherit;max-height:calc(100vh - 32px);padding:0;width:min(480px,100vw - 32px)}.leat-gc-editor::backdrop{background:rgba(0,0,0,.45)}.leat-gc-editor__form{display:flex;flex-direction:column;gap:12px;padding:24px}.leat-gc-editor__title{font-size:1.125em;margin:0}.leat-gc-editor__row{border:0;display:flex;flex-direction:column;gap:4px;margin:0;padding:0}.leat-gc-editor__row label,.leat-gc-editor__row legend{font-weight:500}.leat-gc-editor__row input[type=date],.leat-gc-editor__row input[type=datetime-local],.leat-gc-editor__row input[type=email],.leat-gc-editor__row input[type=number],.leat-gc-editor__row input[type=text],.leat-gc-editor__row textarea{border:1px solid rgba(0,0,0,.3);border-radius:4px;box-sizing:border-box;font:inherit;padding:8px 10px;width:100%}.leat-gc-editor__row small{opacity:.75}.leat-gc-editor__amounts{flex-direction:row;flex-wrap:wrap;gap:8px 16px}.leat-gc-editor__amounts legend{margin-bottom:4px;width:100%}.leat-gc-editor__amount{font-weight:400!important}.leat-gc-editor__split p{font-size:.875em;margin:0}.leat-gc-editor__split button{align-self:flex-start}.leat-gc-editor__error{color:#b32d2e;margin:0}.leat-gc-editor__actions{display:flex;gap:8px;justify-content:flex-end;margin-top:4px}.leat-gc-editor__primary,.leat-gc-editor__secondary{border-radius:4px;cursor:pointer;font:inherit;padding:8px 16px}.leat-gc-editor__primary:disabled,.leat-gc-editor__secondary:disabled{cursor:default;opacity:.6}.leat-gc-editor__primary{background:#111;border:1px solid #111;color:#fff}.leat-gc-editor__secondary{background:transparent;border:1px solid rgba(0,0,0,.3);color:inherit}"));
    document.head.appendChild(style);
  }
  var config = window.leatGiftcardLineEditor;
  function editableLines(items, itemKey) {
    return items.map((item) => item.extensions?.[itemKey]).filter((line) => !!line && typeof line.key === "string");
  }
  var savingKey = null;
  function holdBackOwnNotices(itemKey) {
    (0, import_hooks.addFilter)(
      "woocommerce_show_cart_item_removed_notice",
      "leat/giftcard-line-editor",
      (show, item) => savingKey !== null && item?.key === savingKey ? false : show
    );
    (0, import_hooks.addFilter)(
      "woocommerce_show_cart_item_quantity_changed_notice",
      "leat/giftcard-line-editor",
      (show, item) => savingKey !== null && item?.extensions?.[itemKey] ? false : show
    );
  }
  function BlocksPanel({ cfg }) {
    const storeKey = window.wc?.wcBlocksData?.CART_STORE_KEY || "wc/store/cart";
    const items = (0, import_data.useSelect)(
      (select) => select(storeKey).getCartData().items || [],
      [storeKey]
    );
    const [editing, setEditing] = (0, import_react2.useState)(
      null
    );
    const lines = editableLines(items, cfg.itemKey);
    if (lines.length === 0) {
      return null;
    }
    const update = (data) => {
      savingKey = String(data.key);
      return window.wc.blocksCheckout.extensionCartUpdate({ namespace: cfg.namespace, data }).then(() => void 0).finally(() => {
        savingKey = null;
      });
    };
    const refocus = (index) => window.setTimeout(() => {
      const buttons = document.querySelectorAll(".leat-gc-lines__edit");
      (buttons[index] || buttons[0])?.focus();
    }, 50);
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "leat-gc-lines", children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("h3", { className: "leat-gc-lines__title", children: cfg.i18n.panelTitle }),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("ul", { className: "leat-gc-lines__list", children: lines.map((line, index) => /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("li", { className: "leat-gc-lines__line", children: [
        /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("span", { className: "leat-gc-lines__name", children: [
          line.name,
          line.quantity > 1 ? ` \xD7 ${line.quantity}` : ""
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("span", { className: "leat-gc-lines__summary", children: line.summary }),
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          "button",
          {
            type: "button",
            className: "leat-gc-lines__edit",
            "aria-label": line.label,
            onClick: () => setEditing({ line, index }),
            children: cfg.i18n.edit
          }
        )
      ] }, line.key)) }),
      editing && /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        LineEditorModal,
        {
          line: editing.line,
          strings: cfg.i18n,
          onSave: (values) => update({ key: editing.line.key, action: "update", ...values }),
          onSplit: (values) => update({ key: editing.line.key, action: "split", ...values }),
          onClose: () => {
            const index = editing.index;
            setEditing(null);
            refocus(index);
          }
        }
      )
    ] });
  }
  function initBlocks(cfg) {
    const blocksCheckout = window.wc?.blocksCheckout;
    if (!blocksCheckout?.ExperimentalOrderMeta || !blocksCheckout.extensionCartUpdate) {
      return false;
    }
    const { ExperimentalOrderMeta } = blocksCheckout;
    holdBackOwnNotices(cfg.itemKey);
    (0, import_plugins.registerPlugin)("leat-giftcard-line-editor", {
      scope: "woocommerce-checkout",
      render: () => /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(ExperimentalOrderMeta, { children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(BlocksPanel, { cfg }) })
    });
    return true;
  }
  async function classicSave(cfg, data) {
    const body = new URLSearchParams({ ...data, nonce: cfg.nonce });
    const response = await fetch(cfg.ajaxUrl, {
      method: "POST",
      body,
      credentials: "same-origin"
    });
    const json = await response.json().catch(() => null);
    if (!json?.success) {
      throw Object.assign(new Error(json?.data?.message || cfg.i18n.error), {
        field: json?.data?.field
      });
    }
    return json.data || {};
  }
  var RECIPIENT_FIELDS = "#giftcard_recipient_email_field, #giftcard_recipient_name_field, #giftcard_recipient_message_field, #giftcard_send_date_field, .giftcard-notice";
  var FOCUS_KEY = "leatGiftcardLineEditorFocus";
  function focusEditButton(index) {
    const buttons = document.querySelectorAll(".leat-giftcard-line-edit");
    (buttons[index] || buttons[0])?.focus();
  }
  function refreshClassic(needsRecipient, index) {
    const $ = window.jQuery;
    if ($ && document.querySelector("form.checkout")) {
      $(document.body).one("updated_checkout", () => focusEditButton(index));
      if (needsRecipient === false) {
        document.querySelectorAll(RECIPIENT_FIELDS).forEach((field) => {
          field.hidden = true;
          field.querySelectorAll("input, textarea, select").forEach((input) => {
            input.disabled = true;
          });
        });
      }
      $(document.body).trigger("update_checkout");
      return;
    }
    try {
      window.sessionStorage.setItem(FOCUS_KEY, String(index));
    } catch {
    }
    const url = new URL(window.location.href);
    ["add-to-cart", "quantity", "variation_id", "removed_item", "undo_item"].forEach(
      (param) => url.searchParams.delete(param)
    );
    window.location.replace(url.toString());
  }
  function initClassic(cfg) {
    let host = null;
    try {
      const index = window.sessionStorage.getItem(FOCUS_KEY);
      if (index !== null) {
        window.sessionStorage.removeItem(FOCUS_KEY);
        const restore = () => focusEditButton(Number(index));
        if (document.readyState === "loading") {
          document.addEventListener("DOMContentLoaded", restore, { once: true });
        } else {
          restore();
        }
      }
    } catch {
    }
    let root = null;
    document.addEventListener("click", (event) => {
      const trigger = event.target?.closest(
        ".leat-giftcard-line-edit"
      );
      if (!trigger?.dataset.leatLine) {
        return;
      }
      event.preventDefault();
      let line;
      try {
        line = JSON.parse(trigger.dataset.leatLine);
      } catch {
        return;
      }
      if (!host) {
        host = document.createElement("div");
        document.body.appendChild(host);
        root = (0, import_element.createRoot)(host);
      }
      const index = Array.from(
        document.querySelectorAll(".leat-giftcard-line-edit")
      ).indexOf(trigger);
      let saved = null;
      const close = () => {
        root?.render(/* @__PURE__ */ (0, import_jsx_runtime2.jsx)(import_jsx_runtime2.Fragment, {}));
        if (saved) {
          refreshClassic(saved.needsRecipient, index);
          return;
        }
        window.setTimeout(() => trigger.focus(), 0);
      };
      const save = (data) => classicSave(cfg, { key: line.key, ...data }).then((result) => {
        saved = result;
      });
      root?.render(
        /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          LineEditorModal,
          {
            line,
            strings: cfg.i18n,
            onSave: (values) => save({ action: "update", ...values }),
            onSplit: (values) => save({ action: "split", ...values }),
            onClose: close
          },
          `${line.key}-${Date.now()}`
        )
      );
    });
  }
  if (config?.mode === "blocks") {
    initBlocks(config);
  } else if (config) {
    initClassic(config);
  }
})();
//# sourceMappingURL=index.js.map
