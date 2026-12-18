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

  // package-external:@wordpress/plugins
  var require_plugins = __commonJS({
    "package-external:@wordpress/plugins"(exports, module) {
      module.exports = window.wp.plugins;
    }
  });

  // package-external:@wordpress/i18n
  var require_i18n = __commonJS({
    "package-external:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/giftcard-checkout-integration/build-module/giftcard-manager.mjs
  var import_react = __toESM(require_react(), 1);
  var import_react2 = __toESM(require_react(), 1);
  var import_plugins = __toESM(require_plugins(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);

  // packages/shared/src/utils/i18n.ts
  var import_i18n = __toESM(require_i18n(), 1);
  function replaceStrings(text, obj) {
    return obj.reduce((acc, replacementObj) => {
      Object.entries(replacementObj).forEach(([key, value]) => {
        const regex = new RegExp(`{{\\s*${key.slice(2, -2).trim()}\\s*}}`, "g");
        acc = acc.replace(regex, value ?? "");
      });
      return acc;
    }, text);
  }
  var currentLanguage = window?.leat?.current_language || "en_US";
  function getTranslatedText(tx) {
    if (!tx) return "";
    if (tx[currentLanguage]) {
      return tx[currentLanguage] ?? "";
    }
    if (tx.default) {
      return tx.default;
    }
    return tx[Object.keys(tx)[0] ?? ""] ?? "";
  }

  // packages/giftcard-checkout-integration/build-module/giftcard-manager.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var GiftCardAPI = class {
    baseUrl = "/wp-json/leat/v1/giftcards";
    nonce;
    constructor() {
      this.nonce = window.wp?.apiFetch?.nonceMiddleware?.nonce || window.leatGiftCardConfig?.nonce || "";
    }
    async checkBalance(code) {
      try {
        const response = await fetch(`${this.baseUrl}/check`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": this.nonce
          },
          body: JSON.stringify({ code })
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.message || "Failed to check balance");
        }
        return data;
      } catch (error) {
        console.error("Error checking gift card balance:", error);
        throw error;
      }
    }
    async addToSession(code) {
      try {
        const response = await fetch(`${this.baseUrl}/session/add`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": this.nonce
          },
          body: JSON.stringify({ code })
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.message || "Failed to add gift card");
        }
        return data;
      } catch (error) {
        console.error("Error adding gift card:", error);
        throw error;
      }
    }
    async removeFromSession(code) {
      try {
        const response = await fetch(`${this.baseUrl}/session/remove`, {
          method: "POST",
          headers: {
            "Content-Type": "application/json",
            "X-WP-Nonce": this.nonce
          },
          body: JSON.stringify({ code })
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.message || "Failed to remove gift card");
        }
        return data;
      } catch (error) {
        console.error("Error removing gift card:", error);
        throw error;
      }
    }
    async getAppliedCards() {
      try {
        const response = await fetch(`${this.baseUrl}/session`, {
          method: "GET",
          headers: {
            "X-WP-Nonce": this.nonce
          }
        });
        const data = await response.json();
        if (!response.ok) {
          throw new Error(data.message || "Failed to get applied cards");
        }
        return data;
      } catch (error) {
        console.error("Error getting applied gift cards:", error);
        throw error;
      }
    }
  };
  var GiftCardForm = ({ onAdd, isLoading }) => {
    const [code, setCode] = (0, import_react2.useState)("");
    const [isApplying, setIsApplying] = (0, import_react2.useState)(false);
    const handleSubmit = async (e) => {
      e.preventDefault();
      if (!code.trim() || isApplying) return;
      setIsApplying(true);
      try {
        await onAdd(code.trim());
        setCode("");
      } finally {
        setIsApplying(false);
      }
    };
    const config = window.leatGiftCardConfig || {};
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("form", { onSubmit: handleSubmit, className: "leat-giftcard-form", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-giftcard-input-group", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "input",
        {
          type: "text",
          value: code,
          onChange: (e) => setCode(e.target.value),
          placeholder: getTranslatedText(config.inputPlaceholder || null) || (0, import_i18n2.__)("Enter gift card code", "leat-crm"),
          disabled: isApplying || isLoading,
          className: "leat-giftcard-input"
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "button",
        {
          type: "submit",
          disabled: !code.trim() || isApplying || isLoading,
          className: "leat-giftcard-apply-btn wp-element-button",
          children: isApplying ? getTranslatedText(config.checkingText) || (0, import_i18n2.__)("Checking...", "leat-crm") : getTranslatedText(config.applyButtonText || null) || (0, import_i18n2.__)("Apply", "leat-crm")
        }
      )
    ] }) });
  };
  var AppliedGiftCards = ({ cards, onRemove }) => {
    const [removingCard, setRemovingCard] = (0, import_react2.useState)(null);
    if (cards.length === 0) {
      return null;
    }
    const handleRemove = async (code) => {
      setRemovingCard(code);
      try {
        await onRemove(code);
      } finally {
        setRemovingCard(null);
      }
    };
    const config = window.leatGiftCardConfig || {};
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-applied-giftcards", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h4", { children: getTranslatedText(config.appliedSectionTitle || null) || (0, import_i18n2.__)("Applied Gift Cards", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("ul", { className: "leat-giftcard-list", children: cards.map((card) => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("li", { className: "leat-giftcard-item", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { className: "leat-giftcard-code", children: card.code }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "span",
          {
            className: "leat-giftcard-amount",
            dangerouslySetInnerHTML: {
              __html: `-${card.amount_formatted}`
            }
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "span",
          {
            className: "leat-giftcard-balance",
            dangerouslySetInnerHTML: {
              __html: replaceStrings(
                getTranslatedText(config.balanceText || null) || "Balance: {{balance}}",
                [{ "{{balance}}": card.balance_formatted }]
              )
            }
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "button",
          {
            type: "button",
            onClick: () => handleRemove(card.code),
            disabled: removingCard === card.code,
            className: "leat-giftcard-remove",
            "aria-label": (0, import_i18n2.__)("Remove gift card", "leat-crm"),
            children: "\xD7"
          }
        )
      ] }, card.code)) })
    ] });
  };
  var GiftCardManager = () => {
    const [appliedCards, setAppliedCards] = (0, import_react2.useState)([]);
    const [message, setMessage] = (0, import_react2.useState)(null);
    const [isLoading, setIsLoading] = (0, import_react2.useState)(false);
    const api = new GiftCardAPI();
    const config = window.leatGiftCardConfig || {};
    (0, import_react2.useEffect)(() => {
      loadAppliedCards();
    }, []);
    (0, import_react2.useEffect)(() => {
      const handleUpdate = () => {
        loadAppliedCards();
      };
      document.addEventListener("wc-blocks-checkout-update", handleUpdate);
      return () => {
        document.removeEventListener("wc-blocks-checkout-update", handleUpdate);
      };
    }, []);
    (0, import_react2.useEffect)(() => {
      if (message) {
        const timeoutId = setTimeout(() => {
          setMessage(null);
        }, 5e3);
        return () => {
          clearTimeout(timeoutId);
        };
      }
    }, [message]);
    const loadAppliedCards = async () => {
      try {
        const response = await api.getAppliedCards();
        if (response.success && response.cards) {
          setAppliedCards(response.cards);
        }
      } catch (error) {
        console.error("Failed to load applied gift cards:", error);
      }
    };
    const handleAddCard = async (code) => {
      setMessage(null);
      setIsLoading(true);
      try {
        const balanceResponse = await api.checkBalance(code);
        if (balanceResponse.success) {
          const addResponse = await api.addToSession(code);
          if (addResponse.success) {
            setMessage({
              type: "success",
              text: addResponse.message || getTranslatedText(config.successMessage || null) || (0, import_i18n2.__)("Gift card applied successfully", "leat-crm")
            });
            await loadAppliedCards();
            if (window.wc?.blocksCheckout?.extensionCartUpdate) {
              try {
                await window.wc.blocksCheckout.extensionCartUpdate({
                  namespace: "leat-giftcards",
                  data: { action: "refresh" }
                });
              } catch (updateError) {
                console.error("Failed to update cart totals:", updateError);
                window.dispatchEvent(new CustomEvent("wc-blocks_added_to_cart"));
              }
            } else {
              window.dispatchEvent(new CustomEvent("wc-blocks_added_to_cart"));
            }
          }
        }
      } catch (error) {
        const errorMessage = error instanceof Error ? error.message : "Unknown error";
        setMessage({
          type: "error",
          text: errorMessage || config.errorText || (0, import_i18n2.__)("Failed to apply gift card", "leat-crm")
        });
      } finally {
        setIsLoading(false);
      }
    };
    const handleRemoveCard = async (code) => {
      setMessage(null);
      try {
        const response = await api.removeFromSession(code);
        if (response.success) {
          setMessage({
            type: "success",
            text: response.message || (0, import_i18n2.__)("Gift card removed", "leat-crm")
          });
          await loadAppliedCards();
          if (window.wc?.blocksCheckout?.extensionCartUpdate) {
            try {
              await window.wc.blocksCheckout.extensionCartUpdate({
                namespace: "leat-giftcards",
                data: { action: "refresh" }
              });
            } catch (updateError) {
              console.error("Failed to update cart totals:", updateError);
              window.dispatchEvent(new CustomEvent("wc-blocks_added_to_cart"));
            }
          } else {
            window.dispatchEvent(new CustomEvent("wc-blocks_added_to_cart"));
          }
        }
      } catch (error) {
        const errorMessage = error instanceof Error ? error.message : "Unknown error";
        setMessage({
          type: "error",
          text: errorMessage || (0, import_i18n2.__)("Failed to remove gift card", "leat-crm")
        });
      }
    };
    const allowAcceptance = config.allowAcceptance !== "off";
    if (!allowAcceptance) {
      return null;
    }
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-giftcard-manager", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("h3", { children: getTranslatedText(config.formTitle || null) || (0, import_i18n2.__)("Gift Cards", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(GiftCardForm, { onAdd: handleAddCard, isLoading }),
      message && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { id: "gift-card-messages", className: "leat-giftcard-message", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "div",
        {
          className: message.type === "error" ? "woocommerce-error" : "woocommerce-message",
          children: message.text
        }
      ) }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(AppliedGiftCards, { cards: appliedCards, onRemove: handleRemoveCard })
    ] });
  };
  function initGiftCardManager() {
    const { ExperimentalDiscountsMeta } = window.wc?.blocksCheckout || {};
    if (!ExperimentalDiscountsMeta) {
      console.error("WooCommerce Blocks checkout components not found");
      return;
    }
    const render = () => {
      return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(ExperimentalDiscountsMeta, { children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(GiftCardManager, {}) });
    };
    (0, import_plugins.registerPlugin)("leat-giftcard-manager", {
      render,
      scope: "woocommerce-checkout"
    });
  }

  // packages/giftcard-checkout-integration/build-module/index.mjs
  function init() {
    try {
      if (typeof window.wc === "undefined" || typeof window.wc.blocksCheckout === "undefined" || typeof window.wc.blocksCheckout.ExperimentalOrderMeta === "undefined" && typeof window.wc.blocksCheckout.ExperimentalDiscountsMeta === "undefined") {
        console.error("Required WooCommerce Blocks components not found");
        return;
      }
      if (typeof window.leatGiftCardConfig === "undefined") {
        console.error("Gift card configuration not found");
        return;
      }
      if (window.leatGiftCardConfig.allowAcceptance !== "off") {
        initGiftCardManager();
      }
    } catch (error) {
      console.error("Error initializing gift card integration:", error);
    }
  }
  document.addEventListener("DOMContentLoaded", init);
  if (typeof window.wp !== "undefined" && typeof window.wp.domReady === "function") {
    window.wp.domReady(init);
  } else {
    document.addEventListener("DOMContentLoaded", init);
  }
})();
//# sourceMappingURL=index.js.map
