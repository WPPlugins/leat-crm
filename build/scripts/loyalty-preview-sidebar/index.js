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

  // package-external:@wordpress/plugins
  var require_plugins = __commonJS({
    "package-external:@wordpress/plugins"(exports, module) {
      module.exports = window.wp.plugins;
    }
  });

  // package-external:@wordpress/editor
  var require_editor = __commonJS({
    "package-external:@wordpress/editor"(exports, module) {
      module.exports = window.wp.editor;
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

  // packages/loyalty-preview-sidebar/build-module/index.mjs
  var import_plugins = __toESM(require_plugins(), 1);
  var import_editor = __toESM(require_editor(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_i18n = __toESM(require_i18n(), 1);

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
  function useLoyaltyPreviewActions() {
    return (0, import_data2.useDispatch)(LOYALTY_PREVIEW_STORE_NAME);
  }

  // packages/loyalty-preview-sidebar/build-module/index.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var PREVIEW_CONFIGS = [
    {
      state: "guest",
      label: (0, import_i18n.__)("Guest user", "leat-crm"),
      description: (0, import_i18n.__)("Viewing as guest user", "leat-crm")
    },
    {
      state: "loggedInNotEnrolled",
      label: (0, import_i18n.__)("Logged In (Not enrolled)", "leat-crm"),
      description: (0, import_i18n.__)("Viewing as logged in but not enrolled", "leat-crm")
    },
    {
      state: "enrolled",
      label: (0, import_i18n.__)("Enrolled member", "leat-crm"),
      description: (0, import_i18n.__)("Viewing as enrolled member", "leat-crm")
    }
  ];
  var LeatIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
    "div",
    {
      style: {
        width: "20px",
        height: "20px",
        background: "#000",
        borderRadius: "4px",
        display: "flex",
        alignItems: "center",
        justifyContent: "center",
        padding: "2px"
      },
      children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        "svg",
        {
          xmlns: "http://www.w3.org/2000/svg",
          width: "16",
          height: "16",
          viewBox: "0 0 331 297",
          fill: "none",
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            "path",
            {
              fill: "#fff",
              d: "M260.633 120.234c-4.381 21.742-10.951 32.565-19.712 32.565-6.337 0-11.834-3.945-16.448-11.929-4.614-7.938-10.812-20.636-18.593-38-9.274-21.02-17.802-38.192-25.583-51.613-7.781-13.372-17.754-25.157-29.916-35.306-12.21-10.1-26.796-15.2-43.85-15.2-40.4 0-68.966 27.706-85.788 83.118C8.57 124.043 1.843 172.38.554 228.78c-.12 5.298-.181 7.947.845 10.043a9.681 9.681 0 0 0 4.194 4.291c2.072 1.074 4.764 1.074 10.148 1.074h34.242c5.176 0 7.764 0 9.742-.959a9.406 9.406 0 0 0 4.144-3.876c1.088-1.91 1.265-4.567 1.62-9.881 1.37-20.542 3.859-37.764 7.49-51.662 5.826-22.463 13.609-33.67 23.346-33.67 6.805 0 12.676 3.992 17.523 11.929 4.845 7.985 11.416 21.357 19.71 40.213 12.676 31.121 25.816 55.556 39.424 73.305 13.652 17.749 32.153 26.6 55.498 26.6 39.468 0 67.056-27.514 82.899-82.541 11.496-40.044 17.928-88.53 19.269-145.457.125-5.314.188-7.972-.838-10.07a9.667 9.667 0 0 0-4.195-4.294c-2.072-1.074-4.769-1.074-10.164-1.074h-33.699c-5.231 0-7.846 0-9.844.982a9.453 9.453 0 0 0-4.157 3.963c-1.076 1.95-1.204 4.616-1.458 9.95-1.021 21.386-2.906 38.917-5.66 52.588Z"
            }
          )
        }
      )
    }
  );
  var LoyaltyPreviewSidebar = () => {
    const previewState = useLoyaltyPreviewState();
    const { setPreviewState } = useLoyaltyPreviewActions();
    const currentConfig = PREVIEW_CONFIGS.find((config) => config.state === previewState);
    return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_editor.PluginSidebarMoreMenuItem, { target: "loyalty-preview-sidebar", icon: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeatIcon, {}), children: (0, import_i18n.__)("Leat", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
        import_editor.PluginSidebar,
        {
          name: "loyalty-preview-sidebar",
          title: (0, import_i18n.__)("Leat", "leat-crm"),
          icon: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(LeatIcon, {}),
          children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Preview As", "leat-crm"), initialOpen: true, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { style: { marginBottom: "12px", fontSize: "13px", color: "#757575" }, children: (0, import_i18n.__)(
              "Choose which user type to preview loyalty blocks as. All loyalty blocks will update to show the selected view.",
              "leat"
            ) }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(import_components.ButtonGroup, { style: { display: "flex", flexDirection: "column", gap: "8px" }, children: PREVIEW_CONFIGS.map((config) => /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.Button,
              {
                variant: previewState === config.state ? "primary" : "secondary",
                onClick: () => setPreviewState(config.state),
                style: { justifyContent: "flex-start" },
                children: config.label
              },
              config.state
            )) }),
            currentConfig && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
              "div",
              {
                style: {
                  marginTop: "16px",
                  padding: "12px",
                  background: "#f0f0f0",
                  borderRadius: "4px",
                  fontSize: "12px"
                },
                children: [
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)("strong", { children: (0, import_i18n.__)("Current preview:", "leat-crm") }),
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { style: { margin: "4px 0 0", color: "#1e1e1e" }, children: currentConfig.description })
                ]
              }
            )
          ] })
        }
      )
    ] });
  };
  (0, import_plugins.registerPlugin)("leat-loyalty-preview-sidebar", {
    render: LoyaltyPreviewSidebar
  });
})();
//# sourceMappingURL=index.js.map
