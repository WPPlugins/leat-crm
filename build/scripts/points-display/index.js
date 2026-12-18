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

  // package-external:@wordpress/blocks
  var require_blocks = __commonJS({
    "package-external:@wordpress/blocks"(exports, module) {
      module.exports = window.wp.blocks;
    }
  });

  // package-external:@wordpress/i18n
  var require_i18n = __commonJS({
    "package-external:@wordpress/i18n"(exports, module) {
      module.exports = window.wp.i18n;
    }
  });

  // vendor-external:react
  var require_react = __commonJS({
    "vendor-external:react"(exports, module) {
      module.exports = window.React;
    }
  });

  // package-external:@wordpress/block-editor
  var require_block_editor = __commonJS({
    "package-external:@wordpress/block-editor"(exports, module) {
      module.exports = window.wp.blockEditor;
    }
  });

  // package-external:@wordpress/components
  var require_components = __commonJS({
    "package-external:@wordpress/components"(exports, module) {
      module.exports = window.wp.components;
    }
  });

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/points-display/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);

  // packages/points-display/build-module/edit.mjs
  var import_react = __toESM(require_react(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var Edit = ({ attributes, setAttributes }) => {
    const blockProps = (0, import_block_editor.useBlockProps)({
      className: "leat-points-display"
    });
    const replacePlaceholders = (text) => {
      return text.replace(/\{\{\s*points\s*\}\}/g, "150").replace(/\{\{\s*credits_currency\s*\}\}/g, "points");
    };
    const renderPreview = () => {
      if (!attributes.enabled) {
        return /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { style: { padding: "1rem", textAlign: "center", opacity: 0.6 }, children: (0, import_i18n.__)(
          "Points display is disabled. Enable it in the sidebar settings to show the preview.",
          "leat"
        ) });
      }
      return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "wc-block-components-totals-wrapper", style: { padding: "1rem", border: "1px solid #e0e0e0", borderRadius: "4px" }, children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-points-text", style: { display: "flex", alignItems: "center", gap: "8px", marginBottom: "12px" }, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
            "svg",
            {
              className: "leat-points-icon",
              width: "18",
              height: "18",
              viewBox: "0 0 24 24",
              fill: "none",
              stroke: "currentColor",
              strokeWidth: "2",
              strokeLinecap: "round",
              strokeLinejoin: "round",
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("polyline", { points: "20 12 20 22 4 22 4 12" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("rect", { x: "2", y: "7", width: "20", height: "5" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("line", { x1: "12", y1: "22", x2: "12", y2: "7" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z" })
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)("span", { children: replacePlaceholders(attributes.invitationText || attributes.pointsText) })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          "button",
          {
            type: "button",
            className: `wc-block-components-button wp-element-button ${attributes.buttonVariant}`,
            style: {
              width: attributes.buttonFullWidth ? "100%" : "auto",
              padding: "10px 20px",
              cursor: "pointer",
              ...attributes.buttonBackgroundColor && { backgroundColor: attributes.buttonBackgroundColor },
              ...attributes.buttonTextColor && { color: attributes.buttonTextColor },
              ...attributes.buttonBorderColor && { borderColor: attributes.buttonBorderColor }
            },
            disabled: true,
            children: attributes.invitationCta
          }
        )
      ] });
    };
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_block_editor.InspectorControls, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Display Settings", "leat-crm"), initialOpen: true, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.ToggleControl,
            {
              label: (0, import_i18n.__)("Enable points display", "leat-crm"),
              help: (0, import_i18n.__)(
                "Show customers how many points they will earn from their order on the checkout page.",
                "leat"
              ),
              checked: attributes.enabled,
              onChange: (enabled) => setAttributes({ enabled })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.ToggleControl,
            {
              label: (0, import_i18n.__)("Show zero points", "leat-crm"),
              help: (0, import_i18n.__)(
                "If enabled, the points display will show even when the customer will earn 0 points.",
                "leat"
              ),
              checked: attributes.showZeroPoints,
              onChange: (showZeroPoints) => setAttributes({ showZeroPoints })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Text Settings", "leat-crm"), initialOpen: false, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.TextControl,
            {
              label: (0, import_i18n.__)("Points display text", "leat-crm"),
              help: (0, import_i18n.__)(
                "The text displayed on checkout showing points the customer will earn. You can use: {{ points }}, {{ credits_currency }}",
                "leat"
              ),
              value: attributes.pointsText,
              onChange: (pointsText) => setAttributes({ pointsText })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.TextControl,
            {
              label: (0, import_i18n.__)("Points invitation text", "leat-crm"),
              help: (0, import_i18n.__)(
                "Text shown to non-members who could earn points by joining. Placeholders: {{ points }}, {{ credits_currency }}",
                "leat"
              ),
              value: attributes.invitationText,
              onChange: (invitationText) => setAttributes({ invitationText })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.TextControl,
            {
              label: (0, import_i18n.__)("Invitation button text", "leat-crm"),
              help: (0, import_i18n.__)(
                "The text for the 'join program' call-to-action button shown to non-members.",
                "leat"
              ),
              value: attributes.invitationCta,
              onChange: (invitationCta) => setAttributes({ invitationCta })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Button Settings", "leat-crm"), initialOpen: false, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.SelectControl,
            {
              label: (0, import_i18n.__)("Button style", "leat-crm"),
              help: (0, import_i18n.__)(
                "Choose the visual style for the join program button.",
                "leat"
              ),
              value: attributes.buttonVariant,
              options: [
                { label: (0, import_i18n.__)("Outlined", "leat-crm"), value: "outlined" },
                { label: (0, import_i18n.__)("Contained", "leat-crm"), value: "contained" },
                { label: (0, import_i18n.__)("Text", "leat-crm"), value: "text" }
              ],
              onChange: (buttonVariant) => setAttributes({ buttonVariant })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.ToggleControl,
            {
              label: (0, import_i18n.__)("Full width button", "leat-crm"),
              help: (0, import_i18n.__)(
                "If enabled, the button will stretch to fill the full width of the container.",
                "leat"
              ),
              checked: attributes.buttonFullWidth,
              onChange: (buttonFullWidth) => setAttributes({ buttonFullWidth })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          import_block_editor.PanelColorSettings,
          {
            title: (0, import_i18n.__)("Button Colors", "leat-crm"),
            colorSettings: [
              {
                value: attributes.buttonBackgroundColor,
                onChange: (buttonBackgroundColor) => setAttributes({ buttonBackgroundColor }),
                label: (0, import_i18n.__)("Background Color", "leat-crm")
              },
              {
                value: attributes.buttonTextColor,
                onChange: (buttonTextColor) => setAttributes({ buttonTextColor }),
                label: (0, import_i18n.__)("Text Color", "leat-crm")
              },
              {
                value: attributes.buttonBorderColor,
                onChange: (buttonBorderColor) => setAttributes({ buttonBorderColor }),
                label: (0, import_i18n.__)("Border Color", "leat-crm")
              }
            ]
          }
        )
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { ...blockProps, children: renderPreview() })
    ] });
  };
  var edit_default = Edit;

  // blocks/points-display/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/points-display",
    version: "1.0.0",
    title: "Points Display",
    category: "woocommerce",
    icon: "gift",
    description: "Display points that customers will earn from their order in the checkout.",
    keywords: [
      "points",
      "loyalty",
      "leat",
      "rewards"
    ],
    parent: [
      "woocommerce/checkout-fields-block",
      "woocommerce/checkout-shipping-address-block",
      "woocommerce/checkout-shipping-method-block",
      "woocommerce/checkout-billing-address-block",
      "woocommerce/checkout-contact-information-block",
      "woocommerce/checkout-totals-block",
      "woocommerce/checkout-order-summary-totals-block"
    ],
    supports: {
      html: false,
      multiple: false,
      color: {
        background: true,
        text: true,
        gradients: true,
        link: false
      },
      spacing: {
        padding: true,
        margin: true,
        blockGap: false
      },
      border: {
        color: true,
        radius: true,
        width: true,
        style: true
      },
      typography: {
        fontSize: true,
        lineHeight: true,
        fontWeight: true
      }
    },
    attributes: {
      lock: {
        type: "object",
        default: {
          remove: false,
          move: true
        }
      },
      enabled: {
        type: "boolean",
        default: true
      },
      pointsText: {
        type: "string",
        default: "You will earn {{ points }} {{ credits_currency }} from this order"
      },
      showZeroPoints: {
        type: "boolean",
        default: false
      },
      invitationText: {
        type: "string",
        default: "Join our loyalty program and earn {{ points }} {{ credits_currency }} from this order!"
      },
      invitationCta: {
        type: "string",
        default: "Join Now"
      },
      buttonVariant: {
        type: "string",
        default: "contained",
        enum: [
          "text",
          "contained",
          "outlined"
        ]
      },
      buttonFullWidth: {
        type: "boolean",
        default: true
      },
      buttonBackgroundColor: {
        type: "string",
        default: ""
      },
      buttonTextColor: {
        type: "string",
        default: ""
      },
      buttonBorderColor: {
        type: "string",
        default: ""
      },
      style: {
        type: "object",
        default: {
          spacing: {
            padding: {
              top: "16px",
              right: "16px",
              bottom: "16px",
              left: "16px"
            },
            margin: {
              top: "16px",
              right: "16px",
              bottom: "16px",
              left: "16px"
            }
          },
          border: {
            radius: "4px",
            width: "1px",
            color: "#e0e0e0"
          },
          color: {
            background: "#f9f9f9",
            text: "#333333"
          },
          typography: {
            fontSize: "16px",
            fontWeight: "600",
            lineHeight: "1.5"
          }
        }
      }
    },
    textdomain: "leat-crm",
    editorScript: "leat-points-display",
    viewScript: "leat-points-display-view",
    style: "leat-points-display-view",
    editorStyle: "leat-points-display"
  };

  // packages/block-components/src/constants/wc-checkout.ts
  var WC_CHECKOUT_ALLOWED_PARENTS = [
    "woocommerce/checkout-fields-block",
    "woocommerce/checkout-totals-block",
    "woocommerce/checkout-contact-information-block",
    "woocommerce/checkout-shipping-address-block",
    "woocommerce/checkout-billing-address-block",
    "woocommerce/checkout-shipping-method-block",
    "woocommerce/checkout-order-summary-totals-block"
  ];
  function registerAsCheckoutInnerBlock(blockName, filterNamespace) {
    if (typeof window.wc?.blocksCheckout?.registerCheckoutFilters !== "function") {
      return;
    }
    window.wc.blocksCheckout.registerCheckoutFilters(filterNamespace, {
      additionalCartCheckoutInnerBlockTypes: (value, _extensions, args) => {
        const valueArray = value;
        const argsObj = args;
        if (argsObj?.block && WC_CHECKOUT_ALLOWED_PARENTS.includes(argsObj.block)) {
          return [...valueArray, blockName];
        }
        return value;
      }
    });
  }

  // packages/points-display/build-module/index.mjs
  var BLOCK_NAME = "leat/points-display";
  registerAsCheckoutInnerBlock(BLOCK_NAME, "leat-points-display");
  (0, import_blocks.registerBlockType)(block_default.name, {
    title: block_default.title,
    category: block_default.category,
    icon: block_default.icon,
    description: block_default.description,
    parent: block_default.parent,
    supports: block_default.supports,
    attributes: block_default.attributes,
    edit: edit_default,
    save: () => null
    // Dynamic block - rendered via PHP callback
  });
})();
//# sourceMappingURL=index.js.map
