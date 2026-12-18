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

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/add-to-wallet-button/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/add-to-wallet-button/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/add-to-wallet-button",
    title: "Add to Wallet Button",
    category: "leat",
    icon: "id-alt",
    description: "Link or button to add the loyalty card to a mobile wallet (enrolled members only)",
    keywords: ["loyalty", "wallet", "apple", "google", "card", "link"],
    textdomain: "leat-crm",
    attributes: {
      text: { type: "string", default: "Add to wallet" },
      variant: { type: "string", default: "link" }
    },
    supports: {
      html: false,
      align: false,
      color: { background: true, text: true, link: true },
      typography: { fontSize: true, fontWeight: true },
      spacing: { margin: true, padding: true }
    },
    editorScript: "leat-add-to-wallet-button",
    editorStyle: "leat-add-to-wallet-button",
    style: "leat-frontend-init"
  };

  // packages/add-to-wallet-button/build-module/index.mjs
  var import_i18n = __toESM(require_i18n(), 1);
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const isButton = attributes.variant === "button";
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: isButton ? "wp-block-button__link wp-element-button" : "leat-add-to-wallet-button leat-add-to-wallet-button--link"
      });
      const richText = /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        import_block_editor.RichText,
        {
          ...blockProps,
          "aria-label": (0, import_i18n.__)("Add to wallet link text", "leat-crm"),
          placeholder: (0, import_i18n.__)("Add to wallet\u2026", "leat-crm"),
          value: attributes.text,
          onChange: (text) => setAttributes({ text }),
          withoutInteractiveFormatting: true,
          identifier: "text"
        }
      );
      return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_block_editor.InspectorControls, { children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Wallet Link", "leat-crm"), initialOpen: true, children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.SelectControl,
            {
              label: (0, import_i18n.__)("Style", "leat-crm"),
              value: attributes.variant,
              options: [
                { label: (0, import_i18n.__)("Link", "leat-crm"), value: "link" },
                { label: (0, import_i18n.__)("Button", "leat-crm"), value: "button" }
              ],
              onChange: (variant) => setAttributes({ variant }),
              help: (0, import_i18n.__)("Display as a text link or a full button.", "leat-crm")
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_components.Notice, { status: "info", isDismissible: false, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { style: { margin: 0, fontSize: "12px" }, children: (0, import_i18n.__)("Only shown to enrolled members. The wallet link is generated per member on the frontend.", "leat-crm") }) })
        ] }) }),
        isButton ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "wp-block-button", children: richText }) : richText
      ] });
    },
    save: () => null
    // Dynamic block
  });
})();
//# sourceMappingURL=index.js.map
