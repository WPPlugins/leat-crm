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

  // packages/loyalty-heading/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/loyalty-heading/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/loyalty-heading",
    version: "1.0.0",
    title: "Loyalty Heading",
    category: "leat",
    icon: "heading",
    description: "Dynamic heading that changes based on user enrollment status",
    keywords: ["loyalty", "heading", "title", "dynamic", "personalized"],
    textdomain: "leat-crm",
    editorScript: "leat-loyalty-heading",
    style: "leat-frontend-init",
    editorStyle: "leat-loyalty-heading",
    attributes: {
      guestText: {
        type: "string",
        default: "Join our rewards program"
      },
      loggedInNotEnrolledText: {
        type: "string",
        default: "Ready to start earning rewards?"
      },
      enrolledText: {
        type: "string",
        default: "Welcome back! You have {{credits}} {{credits_currency}}"
      },
      level: {
        type: "number",
        default: 2
      },
      textAlign: {
        type: "string"
      },
      enableAnimation: {
        type: "boolean",
        default: true
      }
    },
    supports: {
      anchor: true,
      align: ["wide", "full"],
      html: false,
      color: {
        gradients: true,
        text: true,
        background: true,
        link: true,
        __experimentalDefaultControls: {
          text: true,
          background: true
        }
      },
      typography: {
        fontSize: true,
        lineHeight: true,
        fontFamily: true,
        fontWeight: true,
        fontStyle: true,
        textTransform: true,
        textDecoration: true,
        letterSpacing: true
      },
      spacing: {
        padding: true,
        margin: true
      }
    }
  };

  // packages/loyalty-heading/build-module/index.mjs
  var import_i18n = __toESM(require_i18n(), 1);
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components = __toESM(require_components(), 1);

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

  // packages/block-components/src/skeleton/index.tsx
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/heading.tsx
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/paragraph.tsx
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/spend-rules.tsx
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/earn-rules.tsx
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/utils/text-config.ts
  function getCurrentTextConfig(state, attributes, setAttributes, placeholders) {
    const stateMap = {
      guest: "guestText",
      loggedInNotEnrolled: "loggedInNotEnrolledText",
      enrolled: "enrolledText"
    };
    const key = stateMap[state];
    return {
      value: attributes[key],
      onChange: (value) => setAttributes({ [key]: value }),
      placeholder: placeholders[state]
    };
  }
  function getPreviewText(text, previewState, replacements = {}) {
    if (previewState !== "enrolled") {
      return text;
    }
    const defaults = {
      credits: 500,
      credits_currency: "points",
      tier_name: "Gold"
    };
    const values = { ...defaults, ...replacements };
    let result = text;
    for (const [key, value] of Object.entries(values)) {
      result = result.replace(new RegExp(`{{${key}}}`, "g"), String(value));
    }
    return result;
  }

  // packages/loyalty-heading/build-module/index.mjs
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: `has-text-align-${attributes.textAlign || "left"}`
      });
      const TagName = `h${attributes.level}`;
      const textConfig = getCurrentTextConfig(
        previewState,
        attributes,
        setAttributes,
        {
          guest: (0, import_i18n.__)("Add guest heading\u2026", "leat-crm"),
          loggedInNotEnrolled: (0, import_i18n.__)("Add logged in heading\u2026", "leat-crm"),
          enrolled: (0, import_i18n.__)("Add enrolled heading\u2026", "leat-crm")
        }
      );
      const previewText = getPreviewText(attributes.enrolledText, previewState);
      return /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_jsx_runtime6.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_block_editor.BlockControls, { group: "block", children: [
          /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(import_components.ToolbarGroup, { children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
            import_components.ToolbarButton,
            {
              icon: "heading",
              label: (0, import_i18n.__)("Heading Level", "leat-crm"),
              onClick: () => {
                const nextLevel = attributes.level >= 6 ? 1 : attributes.level + 1;
                setAttributes({ level: nextLevel });
              },
              children: `H${attributes.level}`
            }
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
            import_block_editor.AlignmentToolbar,
            {
              value: attributes.textAlign,
              onChange: (textAlign) => setAttributes({ textAlign })
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_block_editor.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Heading Settings", "leat-crm"), initialOpen: true, children: [
            /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              import_components.RangeControl,
              {
                label: (0, import_i18n.__)("Heading Level", "leat-crm"),
                value: attributes.level,
                onChange: (level) => setAttributes({ level: level || 2 }),
                min: 1,
                max: 6,
                help: (0, import_i18n.__)("Choose heading level (H1-H6)", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              import_components.ToggleControl,
              {
                label: (0, import_i18n.__)("Enable Number Animation", "leat-crm"),
                checked: attributes.enableAnimation ?? true,
                onChange: (enableAnimation) => setAttributes({ enableAnimation }),
                help: (0, import_i18n.__)("Animate the points number when it changes", "leat-crm")
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Text Content", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Guest User Text", "leat-crm"),
                value: attributes.guestText,
                onChange: (guestText) => setAttributes({ guestText }),
                help: (0, import_i18n.__)("Text shown to logged out users", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Logged In (Not Enrolled) Text", "leat-crm"),
                value: attributes.loggedInNotEnrolledText,
                onChange: (loggedInNotEnrolledText) => setAttributes({ loggedInNotEnrolledText }),
                help: (0, import_i18n.__)("Text shown to logged in users who haven't joined", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Enrolled User Text", "leat-crm"),
                value: attributes.enrolledText,
                onChange: (enrolledText) => setAttributes({ enrolledText }),
                help: (0, import_i18n.__)("Text shown to enrolled members", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(import_components.Notice, { status: "info", isDismissible: false, children: [
              /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("p", { style: { margin: 0, fontSize: "12px" }, children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("strong", { children: (0, import_i18n.__)("Available variables (for enrolled text):", "leat-crm") }) }),
              /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)("ul", { style: { margin: "8px 0 0", paddingLeft: "20px", fontSize: "12px" }, children: [
                /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)("li", { children: [
                  /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("code", { children: "{{credits}}" }),
                  " - ",
                  (0, import_i18n.__)("User's point balance", "leat-crm")
                ] }),
                /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)("li", { children: [
                  /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("code", { children: "{{credits_currency}}" }),
                  " - ",
                  (0, import_i18n.__)("Points currency name", "leat-crm")
                ] })
              ] })
            ] })
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)(TagName, { ...blockProps, children: [
          /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
            import_block_editor.RichText,
            {
              tagName: "span",
              value: textConfig.value,
              onChange: textConfig.onChange,
              placeholder: textConfig.placeholder,
              withoutInteractiveFormatting: true
            }
          ),
          previewState === "enrolled" && /* @__PURE__ */ (0, import_jsx_runtime6.jsxs)("div", { style: {
            fontSize: "11px",
            color: "#757575",
            marginTop: "4px",
            fontStyle: "italic"
          }, children: [
            (0, import_i18n.__)("Preview: ", "leat-crm"),
            previewText
          ] })
        ] })
      ] });
    },
    save: () => null
    // Dynamic block
  });
})();
//# sourceMappingURL=index.js.map
