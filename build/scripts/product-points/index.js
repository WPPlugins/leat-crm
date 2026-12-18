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

  // packages/product-points/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/product-points/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/product-points",
    title: "Product Points Display",
    category: "leat",
    icon: "star-filled",
    description: "Display points customers can earn on product pages",
    keywords: ["loyalty", "points", "product", "earn", "credits"],
    textdomain: "leat-crm",
    attributes: {
      memberText: {
        type: "string",
        default: "Earn {{ points }} {{ credits_currency }} with this purchase"
      },
      invitationText: {
        type: "string",
        default: "{{ join_link }}Join our program{{ /join_link }} to earn {{ points }} {{ credits_currency }} with this purchase"
      },
      showZeroPoints: { type: "boolean", default: false },
      textColor: { type: "string" },
      backgroundColor: { type: "string" },
      style: { type: "object" }
    },
    supports: {
      anchor: true,
      align: ["wide", "full"],
      html: false,
      color: { text: true, background: true, link: true },
      typography: {
        fontSize: true,
        lineHeight: true,
        fontFamily: true,
        fontWeight: true,
        fontStyle: true
      },
      spacing: { padding: true, margin: true }
    },
    editorScript: "leat-product-points",
    editorStyle: "leat-product-points",
    style: "leat-frontend-init"
  };

  // packages/product-points/build-module/index.mjs
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_i18n = __toESM(require_i18n(), 1);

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

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/icons/gift.js
  var __iconNode = [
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
  var Gift = createLucideIcon("gift", __iconNode);

  // packages/block-components/src/store/hooks.ts
  var import_data2 = __toESM(require_data(), 1);

  // packages/block-components/src/store/loyalty-preview-store.ts
  var import_data = __toESM(require_data(), 1);
  var DEFAULT_STATE = {
    previewAs: "guest"
  };
  var actions = {
    setPreviewState(previewAs) {
      return {
        type: "SET_PREVIEW_STATE",
        previewAs
      };
    }
  };
  var selectors = {
    getPreviewState(state) {
      return state.previewAs;
    }
  };
  function reducer(state = DEFAULT_STATE, action) {
    switch (action.type) {
      case "SET_PREVIEW_STATE":
        return {
          ...state,
          previewAs: action.previewAs
        };
      default:
        return state;
    }
  }
  var LOYALTY_PREVIEW_STORE_NAME = "leat/loyalty-preview";
  var storeConfig = {
    reducer,
    actions,
    selectors
  };
  var loyaltyPreviewStore = (0, import_data.createReduxStore)(
    LOYALTY_PREVIEW_STORE_NAME,
    storeConfig
  );
  if (!(0, import_data.select)(loyaltyPreviewStore)) {
    (0, import_data.register)(loyaltyPreviewStore);
  }

  // packages/block-components/src/store/hooks.ts
  function useLoyaltyPreviewState() {
    return (0, import_data2.useSelect)(
      (select2) => {
        const { getPreviewState } = select2(LOYALTY_PREVIEW_STORE_NAME);
        return getPreviewState();
      },
      []
    );
  }

  // packages/product-points/build-module/index.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  function replacePreviewPlaceholders(text) {
    return text.replace(/{{ points }}/g, "150").replace(/{{ credits_currency }}/g, "points").replace(/{{ join_link }}/g, '<a href="#">').replace(/{{ \/join_link }}/g, "</a>");
  }
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: "leat-product-points"
      });
      const showMemberText = previewState === "enrolled";
      const showInvitationText = previewState === "guest" || previewState === "loggedInNotEnrolled";
      const previewText = showMemberText ? replacePreviewPlaceholders(attributes.memberText) : replacePreviewPlaceholders(attributes.invitationText);
      return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_block_editor.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Text Settings", "leat-crm"), initialOpen: true, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Member Text", "leat-crm"),
                value: attributes.memberText,
                onChange: (memberText) => setAttributes({ memberText }),
                help: (0, import_i18n.__)(
                  "Text shown to enrolled members. Placeholders: {{ points }}, {{ credits_currency }}",
                  "leat"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Invitation Text", "leat-crm"),
                value: attributes.invitationText,
                onChange: (invitationText) => setAttributes({ invitationText }),
                help: (0, import_i18n.__)(
                  "Text shown to guests/non-members. Placeholders: {{ points }}, {{ credits_currency }}, {{ join_link }}...{{ /join_link }}",
                  "leat"
                )
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Display Settings", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.ToggleControl,
              {
                label: (0, import_i18n.__)("Show Zero Points", "leat-crm"),
                checked: attributes.showZeroPoints,
                onChange: (showZeroPoints) => setAttributes({ showZeroPoints }),
                help: (0, import_i18n.__)("Show the block even when the product earns 0 points", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_components.Notice, { status: "info", isDismissible: false, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { style: { margin: 0, fontSize: "12px" }, children: (0, import_i18n.__)("Use the Loyalty Preview sidebar to switch between user states.", "leat-crm") }) })
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { ...blockProps, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-product-points__content", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Gift, { className: "leat-product-points__icon", size: 20 }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              "p",
              {
                className: "leat-product-points__text",
                dangerouslySetInnerHTML: { __html: previewText }
              }
            )
          ] }),
          showInvitationText && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-product-points__preview-note", children: (0, import_i18n.__)("Preview: Join link disabled in editor", "leat-crm") })
        ] })
      ] });
    },
    save: () => null
    // Dynamic block - rendered by PHP/React
  });
})();
/*! Bundled license information:

lucide-react/dist/esm/shared/src/utils.js:
lucide-react/dist/esm/defaultAttributes.js:
lucide-react/dist/esm/Icon.js:
lucide-react/dist/esm/createLucideIcon.js:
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
