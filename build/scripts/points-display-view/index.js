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

  // package-external:@wordpress/i18n
  var require_i18n = __commonJS({
    "package-external:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // package-external:@wordpress/data
  var require_data = __commonJS({
    "package-external:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/points-display/src/view.tsx
  var import_react4 = __toESM(require_react(), 1);
  var import_element = __toESM(require_element(), 1);

  // packages/points-display/src/points-manager.tsx
  var import_react3 = __toESM(require_react(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/createLucideIcon.js
  var import_react2 = __toESM(require_react());

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/shared/src/utils.js
  var toKebabCase = (string) => string.replace(/([a-z0-9])([A-Z])/g, "$1-$2").toLowerCase();
  var toCamelCase = (string) => string.replace(
    /^([A-Z])|[\s-_]+(\w)/g,
    (match, p1, p2) => p2 ? p2.toUpperCase() : p1.toLowerCase()
  );
  var toPascalCase = (string) => {
    const camelCase = toCamelCase(string);
    return camelCase.charAt(0).toUpperCase() + camelCase.slice(1);
  };
  var mergeClasses = (...classes) => classes.filter((className, index, array) => {
    return Boolean(className) && className.trim() !== "" && array.indexOf(className) === index;
  }).join(" ").trim();
  var hasA11yProp = (props) => {
    for (const prop in props) {
      if (prop.startsWith("aria-") || prop === "role" || prop === "title") {
        return true;
      }
    }
  };

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/Icon.js
  var import_react = __toESM(require_react());

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/defaultAttributes.js
  var defaultAttributes = {
    xmlns: "http://www.w3.org/2000/svg",
    width: 24,
    height: 24,
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 2,
    strokeLinecap: "round",
    strokeLinejoin: "round"
  };

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/Icon.js
  var Icon = (0, import_react.forwardRef)(
    ({
      color = "currentColor",
      size = 24,
      strokeWidth = 2,
      absoluteStrokeWidth,
      className = "",
      children,
      iconNode,
      ...rest
    }, ref) => (0, import_react.createElement)(
      "svg",
      {
        ref,
        ...defaultAttributes,
        width: size,
        height: size,
        stroke: color,
        strokeWidth: absoluteStrokeWidth ? Number(strokeWidth) * 24 / Number(size) : strokeWidth,
        className: mergeClasses("lucide", className),
        ...!children && !hasA11yProp(rest) && { "aria-hidden": "true" },
        ...rest
      },
      [
        ...iconNode.map(([tag, attrs]) => (0, import_react.createElement)(tag, attrs)),
        ...Array.isArray(children) ? children : [children]
      ]
    )
  );

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/createLucideIcon.js
  var createLucideIcon = (iconName, iconNode) => {
    const Component = (0, import_react2.forwardRef)(
      ({ className, ...props }, ref) => (0, import_react2.createElement)(Icon, {
        ref,
        iconNode,
        className: mergeClasses(
          `lucide-${toKebabCase(toPascalCase(iconName))}`,
          `lucide-${iconName}`,
          className
        ),
        ...props
      })
    );
    Component.displayName = toPascalCase(iconName);
    return Component;
  };

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/icons/check.js
  var __iconNode = [["path", { d: "M20 6 9 17l-5-5", key: "1gmf2c" }]];
  var Check = createLucideIcon("check", __iconNode);

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/icons/gift.js
  var __iconNode2 = [
    ["rect", { x: "3", y: "8", width: "18", height: "4", rx: "1", key: "bkv52" }],
    ["path", { d: "M12 8v13", key: "1c76mn" }],
    ["path", { d: "M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7", key: "6wjy6b" }],
    [
      "path",
      {
        d: "M7.5 8a2.5 2.5 0 0 1 0-5A4.8 8 0 0 1 12 8a4.8 8 0 0 1 4.5-5 2.5 2.5 0 0 1 0 5",
        key: "1ihvrl"
      }
    ]
  ];
  var Gift = createLucideIcon("gift", __iconNode2);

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

  // packages/points-display/src/points-manager.tsx
  var import_data = __toESM(require_data(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var CART_STORE_KEY = window.wc?.wcBlocksData?.CART_STORE_KEY || "wc/store/cart";
  function checkEligibility(config, isKnownContact) {
    const {
      isAuthenticated,
      isMember,
      includeGuests,
      onlyRewardKnown,
      autoEnrollOnReg,
      optInEnabled
    } = config;
    if (isAuthenticated) {
      if (isMember) return true;
      if (autoEnrollOnReg) return true;
      return false;
    }
    if (!includeGuests) return false;
    if (onlyRewardKnown) {
      return isKnownContact;
    }
    if (optInEnabled) {
      return false;
    }
    return true;
  }
  function determineDisplayMode(config, points, isKnownContact) {
    const { isAuthenticated, isMember, includeGuests } = config;
    const isEligible = checkEligibility(config, isKnownContact);
    if (isEligible) {
      return "show_points";
    }
    const canJoinAsAuth = isAuthenticated && !isMember;
    const canJoinAsGuest = !isAuthenticated && includeGuests;
    if (canJoinAsAuth || canJoinAsGuest) {
      return "show_invitation";
    }
    return "hide";
  }
  async function enrollUserInProgram() {
    try {
      const response = await fetch("/wp-json/leat/v1/enroll", {
        method: "POST",
        headers: {
          "Content-Type": "application/json",
          "X-WP-Nonce": window.leatPointsConfig?.restNonce || ""
        }
      });
      if (!response.ok) {
        throw new Error("Enrollment failed");
      }
      const data = await response.json();
      if (data.success) {
        if (window.leatPointsConfig) {
          window.leatPointsConfig.isMember = true;
        }
        const message = (0, import_i18n2.__)("Welcome to our loyalty program!", "leat-crm");
        if (typeof window.wp?.data?.dispatch === "function") {
          window.wp.data.dispatch("core/notices")?.createNotice("success", message, {
            type: "snackbar",
            isDismissible: true
          });
        } else {
          alert(message);
        }
        if (typeof window.wp?.data?.dispatch === "function") {
          window.wp.data.dispatch("wc/store/cart")?.invalidateResolutionForStore();
        }
        return true;
      }
      return false;
    } catch (error) {
      console.error("Failed to enroll user:", error);
      const errorMessage = (0, import_i18n2.__)(
        "Sorry, something went wrong. Please try again.",
        "leat"
      );
      if (typeof window.wp?.data?.dispatch === "function") {
        window.wp.data.dispatch("core/notices")?.createNotice("error", errorMessage, {
          type: "snackbar",
          isDismissible: true
        });
      } else {
        alert(errorMessage);
      }
      return false;
    }
  }
  function handleJoinProgram() {
    const { isAuthenticated, optInEnabled } = window.leatPointsConfig || {};
    if (!isAuthenticated) {
      if (optInEnabled) {
        try {
          if (typeof window.wp?.data?.dispatch === "function") {
            const checkoutStore = window.wp.data.dispatch("wc/store/checkout");
            if (checkoutStore && typeof checkoutStore.setAdditionalFields === "function") {
              checkoutStore.setAdditionalFields({
                "leat/loyalty-opt-in": true
              });
            }
          }
        } catch (error) {
          console.error("Failed to update opt-in checkbox:", error);
        }
      }
      const message = (0, import_i18n2.__)(
        "Great! Complete your order and you'll be enrolled in our loyalty program.",
        "leat"
      );
      if (typeof window.wp?.data?.dispatch === "function") {
        window.wp.data.dispatch("core/notices")?.createNotice("success", message, {
          type: "snackbar",
          isDismissible: true
        });
      } else {
        alert(message);
      }
    } else {
      enrollUserInProgram();
    }
  }
  var PointsDisplay = ({ blockAttributes }) => {
    const { Button } = window.wc.blocksComponents;
    const [hasJoined, setHasJoined] = (0, import_react3.useState)(false);
    if (!window.leatPointsConfig) {
      return null;
    }
    const config = window.leatPointsConfig;
    const settings = {
      enabled: blockAttributes?.enabled ?? true,
      pointsText: blockAttributes?.pointsText ?? "",
      showZeroPoints: blockAttributes?.showZeroPoints ?? "",
      invitationText: blockAttributes?.invitationText ?? "",
      invitationCta: blockAttributes?.invitationCta ?? "",
      buttonVariant: blockAttributes?.buttonVariant ?? "contained",
      buttonFullWidth: blockAttributes?.buttonFullWidth ?? true,
      buttonBackgroundColor: blockAttributes?.buttonBackgroundColor ?? "",
      buttonTextColor: blockAttributes?.buttonTextColor ?? "",
      buttonBorderColor: blockAttributes?.buttonBorderColor ?? ""
    };
    if (!settings.enabled) {
      return null;
    }
    const cartData = (0, import_data.useSelect)((select) => {
      try {
        const store = select(CART_STORE_KEY);
        if (!store) {
          return null;
        }
        const data = store.getCartData();
        return data;
      } catch (error2) {
        console.error("[Leat Points Display] Error getting cart data:", error2);
        return null;
      }
    }, []);
    const points = cartData?.extensions?.leat?.points ?? null;
    const error = cartData?.extensions?.leat?.error ?? null;
    const isKnownContact = cartData?.extensions?.leat?.isKnownContact ?? false;
    if (error) {
      return null;
    }
    if (points === null) {
      return null;
    }
    if (points === 0 && !settings.showZeroPoints) {
      return null;
    }
    const displayMode = determineDisplayMode(config, points, isKnownContact);
    if (displayMode === "hide") {
      return null;
    }
    const handleJoinClick = () => {
      handleJoinProgram();
      setHasJoined(true);
    };
    (0, import_react3.useEffect)(() => {
      if (!config.optInEnabled || config.isAuthenticated) {
        return;
      }
      const checkCheckboxState = () => {
        const checkbox2 = document.querySelector(
          "#order-leat-loyalty-opt-in"
        );
        if (checkbox2) {
          if (!checkbox2.checked && hasJoined) {
            setHasJoined(false);
          } else if (checkbox2.checked && !hasJoined) {
            setHasJoined(true);
          }
        }
      };
      const initialCheckTimeout = setTimeout(checkCheckboxState, 100);
      const checkbox = document.querySelector(
        "#order-leat-loyalty-opt-in"
      );
      if (checkbox) {
        checkbox.addEventListener("change", checkCheckboxState);
      }
      const observer = new MutationObserver(() => {
        checkCheckboxState();
      });
      if (checkbox) {
        observer.observe(checkbox, {
          attributes: true,
          attributeFilter: ["checked"]
        });
      }
      return () => {
        clearTimeout(initialCheckTimeout);
        observer.disconnect();
        if (checkbox) {
          checkbox.removeEventListener("change", checkCheckboxState);
        }
      };
    }, [config.optInEnabled, config.isAuthenticated, hasJoined]);
    const getCurrentLanguage = () => {
      return window.leat?.current_language || "default";
    };
    const getCreditsNameText = () => {
      if (config.creditsName && typeof config.creditsName === "object") {
        const currentLang = getCurrentLanguage();
        return config.creditsName[currentLang] || config.creditsName.default || "";
      }
      return "";
    };
    const getTextValue = (value) => {
      if (typeof value === "string") {
        return value;
      }
      if (typeof value === "object") {
        const currentLang = getCurrentLanguage();
        return value[currentLang] || value.default || "";
      }
      return "";
    };
    const replacePlaceholders = (text) => {
      return replaceStrings(text, [
        { "{{ points }}": String(points) },
        { "{{ credits_currency }}": getCreditsNameText() }
      ]);
    };
    if (displayMode === "show_invitation") {
      const invitationText = getTextValue(settings.invitationText) || (0, import_i18n2.__)(
        "Join our loyalty program and earn {{ points }} {{ credits_currency }} from this order!",
        "leat"
      );
      const ctaText = getTextValue(settings.invitationCta) || (0, import_i18n2.__)("Join Now", "leat-crm");
      const joinedText = (0, import_i18n2.__)("Joined!", "leat-crm");
      return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-points-display leat-points-invitation", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "wc-block-components-totals-wrapper", children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-points-text", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Gift, { className: "leat-points-icon", size: 18 }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { children: replacePlaceholders(invitationText) })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          Button,
          {
            type: "button",
            style: {
              width: settings.buttonFullWidth ? "100%" : "auto",
              ...settings.buttonBackgroundColor && { backgroundColor: settings.buttonBackgroundColor },
              ...settings.buttonTextColor && { color: settings.buttonTextColor },
              ...settings.buttonBorderColor && { borderColor: settings.buttonBorderColor }
            },
            variant: settings.buttonVariant,
            removeTextWrap: true,
            onClick: handleJoinClick,
            disabled: hasJoined,
            children: hasJoined ? /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Check, { size: 16, style: { marginRight: "4px" } }),
              joinedText
            ] }) : ctaText
          }
        )
      ] }) });
    }
    const pointsText = getTextValue(settings.pointsText) || (0, import_i18n2.__)("You will earn {{ points }} points from this order", "leat-crm");
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-points-display", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "wc-block-components-totals-wrapper", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-points-text", children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Gift, { className: "leat-points-icon", size: 18 }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { children: replacePlaceholders(pointsText) })
    ] }) }) });
  };

  // packages/points-display/src/view.tsx
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  function initializePointsDisplay() {
    const containers = document.querySelectorAll(".wp-block-leat-points-display");
    if (containers.length === 0) {
      return;
    }
    for (const container of containers) {
      const attributesJson = container.getAttribute("data-block-attributes");
      let blockAttributes = null;
      if (attributesJson) {
        try {
          blockAttributes = JSON.parse(attributesJson);
        } catch (error) {
          console.error("[Leat Points Display] Failed to parse block attributes:", error);
        }
      }
      try {
        const root = (0, import_element.createRoot)(container);
        root.render(/* @__PURE__ */ (0, import_jsx_runtime2.jsx)(PointsDisplay, { blockAttributes }));
      } catch (error) {
        console.error("[Leat Points Display] Failed to render React component:", error);
      }
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializePointsDisplay);
  } else {
    initializePointsDisplay();
  }
})();
/*! Bundled license information:

lucide-react/dist/esm/shared/src/utils.js:
lucide-react/dist/esm/defaultAttributes.js:
lucide-react/dist/esm/Icon.js:
lucide-react/dist/esm/createLucideIcon.js:
lucide-react/dist/esm/icons/check.js:
lucide-react/dist/esm/icons/gift.js:
lucide-react/dist/esm/lucide-react.js:
  (**
   * @license lucide-react v0.546.0 - ISC
   *
   * This source code is licensed under the ISC license.
   * See the LICENSE file in the root directory of this source tree.
   *)
*/
//# sourceMappingURL=index.js.map
