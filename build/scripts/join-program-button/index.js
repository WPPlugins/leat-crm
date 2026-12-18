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

  // packages/join-program-button/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/join-program-button/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/join-program-button",
    version: "1.0.0",
    title: "Join Button",
    category: "leat",
    icon: "star-filled",
    description: "Button to join the loyalty program",
    keywords: [
      "loyalty",
      "join",
      "enroll",
      "button"
    ],
    textdomain: "leat-crm",
    editorScript: "leat-join-program-button",
    style: "leat-frontend-init",
    editorStyle: "leat-join-program-button",
    attributes: {
      text: {
        type: "string",
        default: "Join Loyalty Program"
      },
      loginText: {
        type: "string",
        default: "Login to Join"
      },
      enrolledText: {
        type: "string",
        default: "You're already a member!"
      },
      showFirstName: {
        type: "boolean",
        default: true
      },
      showLastName: {
        type: "boolean",
        default: true
      },
      firstNameLabel: {
        type: "string",
        default: "First name"
      },
      lastNameLabel: {
        type: "string",
        default: "Last name"
      },
      emailLabel: {
        type: "string",
        default: "Email address"
      },
      modalTitle: {
        type: "string",
        default: "Join our loyalty program"
      },
      submitText: {
        type: "string",
        default: "Join now"
      },
      accountCreationNote: {
        type: "string",
        default: "A free account will be created for you automatically."
      },
      successTitle: {
        type: "string",
        default: "Welcome"
      },
      successMessage: {
        type: "string",
        default: "You've successfully joined our loyalty program."
      }
    },
    supports: {
      anchor: true,
      align: false,
      alignWide: false,
      html: false,
      reusable: false,
      color: {
        gradients: true,
        text: true,
        background: true,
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
      border: {
        color: true,
        radius: true,
        style: true,
        width: true
      },
      spacing: {
        padding: [
          "horizontal",
          "vertical"
        ],
        margin: true
      },
      shadow: true
    }
  };

  // packages/join-program-button/build-module/index.mjs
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

  // packages/join-program-button/build-module/index.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: "wp-block-button__link wp-element-button"
      });
      const getCurrentTextConfig = (state) => {
        switch (state) {
          case "guest":
            return {
              value: attributes.loginText,
              onChange: (value) => setAttributes({ loginText: value }),
              placeholder: (0, import_i18n.__)("Add guest text\u2026", "leat-crm")
            };
          case "loggedInNotEnrolled":
            return {
              value: attributes.text,
              onChange: (value) => setAttributes({ text: value }),
              placeholder: (0, import_i18n.__)("Add logged in text\u2026", "leat-crm")
            };
          case "enrolled":
            return {
              value: attributes.enrolledText,
              onChange: (value) => setAttributes({ enrolledText: value }),
              placeholder: (0, import_i18n.__)("Add enrolled text\u2026", "leat-crm")
            };
        }
      };
      const textConfig = getCurrentTextConfig(previewState);
      return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_block_editor.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Button Text", "leat-crm"), initialOpen: true, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Guest User Text", "leat-crm"),
                value: attributes.loginText,
                onChange: (loginText) => setAttributes({ loginText }),
                help: (0, import_i18n.__)("Shown to logged out users", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Logged In (Not Enrolled) Text", "leat-crm"),
                value: attributes.text,
                onChange: (text) => setAttributes({ text }),
                help: (0, import_i18n.__)("Shown to logged in users who haven't joined", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Enrolled User Text", "leat-crm"),
                value: attributes.enrolledText,
                onChange: (enrolledText) => setAttributes({ enrolledText }),
                help: (0, import_i18n.__)("Shown when already enrolled (usually hidden)", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_components.Notice, { status: "info", isDismissible: false, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { style: { margin: 0, fontSize: "12px" }, children: (0, import_i18n.__)("Button is typically hidden for enrolled users. Use the Loyalty Preview sidebar to switch between states.", "leat-crm") }) })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Modal Settings", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.ToggleControl,
              {
                label: (0, import_i18n.__)("Show first name field", "leat-crm"),
                checked: attributes.showFirstName,
                onChange: (showFirstName) => setAttributes({ showFirstName })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.ToggleControl,
              {
                label: (0, import_i18n.__)("Show last name field", "leat-crm"),
                checked: attributes.showLastName,
                onChange: (showLastName) => setAttributes({ showLastName })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Modal title", "leat-crm"),
                value: attributes.modalTitle,
                onChange: (modalTitle) => setAttributes({ modalTitle })
              }
            ),
            attributes.showFirstName && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("First name label", "leat-crm"),
                value: attributes.firstNameLabel,
                onChange: (firstNameLabel) => setAttributes({ firstNameLabel })
              }
            ),
            attributes.showLastName && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Last name label", "leat-crm"),
                value: attributes.lastNameLabel,
                onChange: (lastNameLabel) => setAttributes({ lastNameLabel })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Email label", "leat-crm"),
                value: attributes.emailLabel,
                onChange: (emailLabel) => setAttributes({ emailLabel })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Submit button text", "leat-crm"),
                value: attributes.submitText,
                onChange: (submitText) => setAttributes({ submitText })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Account creation note", "leat-crm"),
                value: attributes.accountCreationNote,
                onChange: (accountCreationNote) => setAttributes({ accountCreationNote }),
                help: (0, import_i18n.__)("Shown to guest users only", "leat-crm")
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Success", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Success title", "leat-crm"),
                value: attributes.successTitle,
                onChange: (successTitle) => setAttributes({ successTitle })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Success message", "leat-crm"),
                value: attributes.successMessage,
                onChange: (successMessage) => setAttributes({ successMessage })
              }
            )
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
          import_block_editor.RichText,
          {
            ...blockProps,
            "aria-label": (0, import_i18n.__)("Button text", "leat-crm"),
            placeholder: textConfig.placeholder,
            value: textConfig.value,
            onChange: textConfig.onChange,
            withoutInteractiveFormatting: true,
            identifier: "text"
          }
        )
      ] });
    },
    save: () => null
    // Dynamic block
  });
})();
//# sourceMappingURL=index.js.map
