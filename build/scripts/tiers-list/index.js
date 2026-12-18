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

  // package-external:@wordpress/element
  var require_element = __commonJS({
    "package-external:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

  // package-external:@wordpress/api-fetch
  var require_api_fetch = __commonJS({
    "package-external:@wordpress/api-fetch"(exports, module) {
      module.exports = window.wp.apiFetch;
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

  // vendor-external:react
  var require_react = __commonJS({
    "vendor-external:react"(exports, module) {
      module.exports = window.React;
    }
  });

  // vendor-external:react-dom
  var require_react_dom = __commonJS({
    "vendor-external:react-dom"(exports, module) {
      module.exports = window.ReactDOM;
    }
  });

  // packages/tiers-list/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/tiers-list/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/tiers-list",
    title: "Tiers List",
    category: "leat",
    icon: "awards",
    description: "Display loyalty program tier levels",
    keywords: ["loyalty", "tiers", "levels", "vip"],
    textdomain: "leat-crm",
    attributes: {
      columns: {
        type: "number",
        default: 3
      },
      cardLabelLevel: {
        type: "number",
        default: 4
      },
      buttonTextJoin: {
        type: "string",
        default: "Join Program"
      },
      buttonTextSignIn: {
        type: "string",
        default: "Sign In to Join"
      },
      badgeTextActive: {
        type: "string",
        default: "Active tier"
      },
      badgeTextAchieved: {
        type: "string",
        default: "Achieved"
      },
      showDescription: {
        type: "boolean",
        default: true,
        description: "Show tier description text"
      },
      showPerks: {
        type: "boolean",
        default: true,
        description: "Show tier perks list"
      },
      imageHeight: {
        type: "number",
        default: 200
      },
      imageFit: {
        type: "string",
        default: "cover"
      },
      tierOrder: {
        type: "string",
        default: "lowToHigh",
        description: "Tier display order: lowToHigh (entry tier first) or highToLow"
      },
      buttonTextColor: {
        type: "string",
        description: "Action button text color (guest/join states)"
      },
      buttonBackgroundColor: {
        type: "string",
        description: "Action button background color (guest/join states)"
      },
      badgeActiveBackgroundColor: {
        type: "string",
        description: "Background color for the active tier badge"
      },
      badgeActiveTextColor: {
        type: "string",
        description: "Text color for the active tier badge"
      },
      badgeAchievedBackgroundColor: {
        type: "string",
        description: "Background color for achieved tier badges"
      },
      badgeAchievedTextColor: {
        type: "string",
        description: "Text color for achieved tier badges"
      }
    },
    supports: {
      anchor: true,
      html: false,
      align: ["wide", "full"],
      color: {
        text: true,
        background: true,
        link: false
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
        margin: true,
        padding: true
      }
    },
    selectors: {
      root: ".wp-block-leat-tiers-list"
    },
    editorScript: "leat-tiers-list",
    style: "leat-frontend-init",
    editorStyle: "leat-tiers-list"
  };

  // packages/tiers-list/build-module/index.mjs
  var import_block_editor3 = __toESM(require_block_editor(), 1);
  var import_components5 = __toESM(require_components(), 1);
  var import_i18n9 = __toESM(require_i18n(), 1);
  var import_element = __toESM(require_element(), 1);
  var import_api_fetch = __toESM(require_api_fetch(), 1);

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

  // packages/block-components/src/components/variable-autocomplete.tsx
  var import_components = __toESM(require_components(), 1);
  var import_i18n = __toESM(require_i18n(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-badge.tsx
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-rich-text.tsx
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/insert-variable-toolbar.tsx
  var import_components2 = __toESM(require_components(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_react = __toESM(require_react(), 1);

  // node_modules/.pnpm/clsx@2.1.1/node_modules/clsx/dist/clsx.mjs
  function r(e) {
    var t, f, n = "";
    if ("string" == typeof e || "number" == typeof e) n += e;
    else if ("object" == typeof e) if (Array.isArray(e)) {
      var o = e.length;
      for (t = 0; t < o; t++) e[t] && (f = r(e[t])) && (n && (n += " "), n += f);
    } else for (f in e) e[f] && (n && (n += " "), n += f);
    return n;
  }
  function clsx() {
    for (var e, t, f = 0, n = "", o = arguments.length; f < o; f++) (e = arguments[f]) && (t = r(e)) && (n && (n += " "), n += t);
    return n;
  }
  var clsx_default = clsx;

  // packages/block-components/src/skeleton/index.tsx
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
  var Skeleton = ({
    tag: Tag = "div",
    width = "100%",
    height = "8px",
    maxWidth = "",
    className = "",
    borderRadius = "",
    isStatic = false,
    ariaMessage,
    style
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
      Tag,
      {
        className: clsx_default(
          "leat-block-components-skeleton__element",
          {
            "leat-block-components-skeleton__element--static": isStatic
          },
          className
        ),
        ...ariaMessage ? {
          "aria-live": "polite",
          "aria-label": ariaMessage
        } : {
          "aria-hidden": "true"
        },
        style: {
          width,
          height,
          borderRadius,
          maxWidth,
          ...style
        }
      }
    );
  };

  // packages/block-components/src/skeleton/patterns/paragraph.tsx
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
  var ParagraphSkeleton = ({
    width = "100%",
    ariaMessage = "Loading paragraph...",
    className = "",
    lines = 1
  }) => {
    if (lines === 1) {
      return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
        Skeleton,
        {
          width,
          height: "1em",
          ariaMessage,
          className
        }
      );
    }
    return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("div", { className, style: { display: "flex", flexDirection: "column", gap: "0.5em" }, children: Array.from({ length: lines }).map((_, index) => /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
      Skeleton,
      {
        width: index === lines - 1 ? "80%" : "100%",
        height: "1em",
        ariaMessage: index === 0 ? ariaMessage : void 0
      },
      index
    )) });
  };

  // packages/block-components/src/components/item/index.tsx
  var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);
  var ItemContext = (0, import_react.createContext)(null);
  var Item = ({
    children,
    variant = "default",
    size = "default",
    className,
    style,
    onClick
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemContext.Provider, { value: { variant, size }, children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
      "div",
      {
        className: clsx_default(
          "leat-item",
          `leat-item--${variant}`,
          `leat-item--${size}`,
          className
        ),
        style,
        onKeyDown: (e) => {
          if (onClick && (e.key === "Enter" || e.key === " ")) {
            e.preventDefault();
            onClick();
          }
        },
        tabIndex: onClick ? 0 : void 0,
        onClick,
        children
      }
    ) });
  };
  var ItemMedia = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { className: clsx_default("leat-item__media", className), "data-slot": "item-media", children });
  };
  var ItemContent = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { className: clsx_default("leat-item__content", className), "data-slot": "item-content", children });
  };
  var ItemLabel = ({
    children,
    as: Component = "h4",
    className
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Component, { className: clsx_default("leat-item__label", className), "data-slot": "item-label", children });
  };
  var ItemMeta = ({
    children,
    variant = "default",
    className,
    style
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
      "div",
      {
        className: clsx_default("leat-item__meta", `leat-item__meta--${variant}`, className),
        "data-slot": "item-meta",
        style,
        children
      }
    );
  };
  var ItemActions = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { className: clsx_default("leat-item__actions", className), "data-slot": "item-actions", children });
  };
  var ItemSkeleton = ({
    showMeta = true,
    ariaMessage = "Loading...",
    variant = "default"
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsxs)(Item, { variant, children: [
      /* @__PURE__ */ (0, import_jsx_runtime7.jsxs)(ItemContent, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Skeleton, { width: "48px", height: "48px", borderRadius: "50%" }) }),
        /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemLabel, { as: "div", children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ParagraphSkeleton, { lines: 2, ariaMessage }) }),
        showMeta && /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemMeta, { variant: "default", children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Skeleton, { width: "80px", height: "20px", borderRadius: "12px" }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemActions, { children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(Skeleton, { width: "100%", height: "36px", borderRadius: "4px" }) })
    ] });
  };
  var ItemGridSkeleton = ({
    columns = 3,
    count,
    showMeta = true,
    ariaMessage = "Loading...",
    className = ""
  }) => {
    const skeletonCount = count ?? columns;
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
      "div",
      {
        className,
        style: {
          display: "grid",
          gridTemplateColumns: `repeat(${columns}, 1fr)`,
          gap: "1rem"
        },
        "aria-live": "polite",
        "aria-label": ariaMessage,
        children: Array.from({ length: skeletonCount }).map((_, i) => /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(ItemSkeleton, { showMeta, ariaMessage: i === 0 ? ariaMessage : void 0 }, i))
      }
    );
  };

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_components4 = __toESM(require_components(), 1);
  var import_i18n5 = __toESM(require_i18n(), 1);

  // packages/block-components/src/components/item-card-controls/button-text-controls.tsx
  var import_components3 = __toESM(require_components(), 1);
  var import_i18n3 = __toESM(require_i18n(), 1);
  var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);
  var BUTTON_CONFIG = {
    join: {
      label: (0, import_i18n3.__)("Join Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the button for non-enrolled users", "leat-crm"),
      default: "Join Program"
    },
    signIn: {
      label: (0, import_i18n3.__)("Sign In Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the button for guest users", "leat-crm"),
      default: "Sign In to Claim"
    },
    claim: {
      label: (0, import_i18n3.__)("Claim Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the button for claimable actions", "leat-crm"),
      default: "Claim"
    },
    claimed: {
      label: (0, import_i18n3.__)("Claimed Status Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown when an action has been claimed", "leat-crm"),
      default: "Claimed"
    },
    automatic: {
      label: (0, import_i18n3.__)("Automatic Status Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown for automatically tracked actions", "leat-crm"),
      default: "Automatic"
    },
    birthday: {
      label: (0, import_i18n3.__)("Birthday Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown when a customer can add their birthday", "leat-crm"),
      default: "Add your birthday"
    },
    subscribe: {
      label: (0, import_i18n3.__)("Subscribe Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown when a member can sign up for the newsletter", "leat-crm"),
      default: "Subscribe"
    },
    redeem: {
      label: (0, import_i18n3.__)("Redeem Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the redeem button", "leat-crm"),
      default: "Redeem"
    },
    insufficientCredits: {
      label: (0, import_i18n3.__)("Insufficient Points Message", "leat-crm"),
      help: (0, import_i18n3.__)("Message shown when user cannot afford a reward", "leat-crm"),
      default: "Insufficient credits"
    },
    viewDetails: {
      label: (0, import_i18n3.__)("View Details Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the view details button", "leat-crm"),
      default: "View Details"
    },
    voucherTerms: {
      label: (0, import_i18n3.__)("Reward Terms Link Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the reward terms link in the card header", "leat-crm"),
      default: "Reward terms"
    },
    copyCode: {
      label: (0, import_i18n3.__)("Copy Code Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the copy-to-clipboard button", "leat-crm"),
      default: "Copy code"
    },
    addToCart: {
      label: (0, import_i18n3.__)("Add to Cart Button Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the button that adds the reward product + coupon to the cart", "leat-crm"),
      default: "Add to cart"
    },
    current: {
      label: (0, import_i18n3.__)("Current Tier Status Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on the current tier indicator", "leat-crm"),
      default: "Current Tier"
    },
    locationOnly: {
      label: (0, import_i18n3.__)("Location Only Text", "leat-crm"),
      help: (0, import_i18n3.__)("Text shown on rewards that can only be claimed at a physical location", "leat-crm"),
      default: "Claimable on location only"
    }
  };

  // packages/block-components/src/components/item-card-controls/button-color-controls.tsx
  var import_i18n4 = __toESM(require_i18n(), 1);
  var import_block_editor2 = __toESM(require_block_editor(), 1);
  var import_jsx_runtime9 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_jsx_runtime10 = __toESM(require_jsx_runtime(), 1);
  var ItemCardToolbar = ({
    labelLevel,
    onChangeLabelLevel
  }) => {
    const handleClick = () => {
      const nextLevel = labelLevel >= 6 ? 1 : labelLevel + 1;
      onChangeLabelLevel(nextLevel);
    };
    return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(import_components4.ToolbarGroup, { children: /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
      import_components4.ToolbarButton,
      {
        icon: "editor-textcolor",
        label: (0, import_i18n5.__)("Card Label Level", "leat-crm"),
        onClick: handleClick,
        children: `H${labelLevel}`
      }
    ) });
  };
  var ItemCardPanel = ({
    labelLevel,
    onChangeLabelLevel,
    columns,
    onChangeColumns,
    size,
    onChangeSize,
    showSizeControl = false,
    initialOpen = true
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime10.jsxs)(
      import_components4.PanelBody,
      {
        title: (0, import_i18n5.__)("Card Settings", "leat-crm"),
        initialOpen,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
            import_components4.RangeControl,
            {
              label: (0, import_i18n5.__)("Label Heading Level", "leat-crm"),
              value: labelLevel,
              onChange: (value) => onChangeLabelLevel(value || 4),
              min: 1,
              max: 6,
              help: (0, import_i18n5.__)("Semantic heading level for card titles (H1-H6)", "leat-crm"),
              __nextHasNoMarginBottom: true
            }
          ),
          showSizeControl && size && onChangeSize && /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
            import_components4.SelectControl,
            {
              label: (0, import_i18n5.__)("Card Size", "leat-crm"),
              value: size,
              options: [
                { label: (0, import_i18n5.__)("Default", "leat-crm"), value: "default" },
                { label: (0, import_i18n5.__)("Compact", "leat-crm"), value: "compact" }
              ],
              onChange: (value) => onChangeSize(value),
              help: (0, import_i18n5.__)("Choose between default or compact card sizing", "leat-crm"),
              __nextHasNoMarginBottom: true
            }
          ),
          columns !== void 0 && onChangeColumns && /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
            import_components4.RangeControl,
            {
              label: (0, import_i18n5.__)("Grid Columns", "leat-crm"),
              value: columns,
              onChange: (value) => onChangeColumns(value ?? 3),
              min: 1,
              max: 4,
              help: (0, import_i18n5.__)("Number of columns in the grid layout", "leat-crm"),
              __nextHasNoMarginBottom: true
            }
          )
        ]
      }
    );
  };

  // packages/block-components/src/components/coupon-code.tsx
  var import_react10 = __toESM(require_react(), 1);
  var import_i18n6 = __toESM(require_i18n(), 1);

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/3YLGPPWQ.js
  var __defProp2 = Object.defineProperty;
  var __defProps = Object.defineProperties;
  var __getOwnPropDescs = Object.getOwnPropertyDescriptors;
  var __getOwnPropSymbols = Object.getOwnPropertySymbols;
  var __hasOwnProp2 = Object.prototype.hasOwnProperty;
  var __propIsEnum = Object.prototype.propertyIsEnumerable;
  var __defNormalProp = (obj, key, value) => key in obj ? __defProp2(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
  var __spreadValues = (a, b) => {
    for (var prop in b || (b = {}))
      if (__hasOwnProp2.call(b, prop))
        __defNormalProp(a, prop, b[prop]);
    if (__getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(b)) {
        if (__propIsEnum.call(b, prop))
          __defNormalProp(a, prop, b[prop]);
      }
    return a;
  };
  var __spreadProps = (a, b) => __defProps(a, __getOwnPropDescs(b));
  var __objRest = (source, exclude) => {
    var target = {};
    for (var prop in source)
      if (__hasOwnProp2.call(source, prop) && exclude.indexOf(prop) < 0)
        target[prop] = source[prop];
    if (source != null && __getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(source)) {
        if (exclude.indexOf(prop) < 0 && __propIsEnum.call(source, prop))
          target[prop] = source[prop];
      }
    return target;
  };

  // node_modules/.pnpm/@ariakit+core@0.4.16/node_modules/@ariakit/core/esm/__chunks/PBFD2E7P.js
  function hasOwnProperty(object, prop) {
    if (typeof Object.hasOwn === "function") {
      return Object.hasOwn(object, prop);
    }
    return Object.prototype.hasOwnProperty.call(object, prop);
  }
  function disabledFromProps(props) {
    return props.disabled || props["aria-disabled"] === true || props["aria-disabled"] === "true";
  }
  function removeUndefinedValues(obj) {
    const result = {};
    for (const key in obj) {
      if (obj[key] !== void 0) {
        result[key] = obj[key];
      }
    }
    return result;
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/SK3NAZA3.js
  var import_react2 = __toESM(require_react(), 1);
  function setRef(ref, value) {
    if (typeof ref === "function") {
      ref(value);
    } else if (ref) {
      ref.current = value;
    }
  }
  function isValidElementWithRef(element) {
    if (!element) return false;
    if (!(0, import_react2.isValidElement)(element)) return false;
    if ("ref" in element.props) return true;
    if ("ref" in element) return true;
    return false;
  }
  function getRefProperty(element) {
    if (!isValidElementWithRef(element)) return null;
    const props = __spreadValues({}, element.props);
    return props.ref || element.ref;
  }
  function mergeProps(base, overrides) {
    const props = __spreadValues({}, base);
    for (const key in overrides) {
      if (!hasOwnProperty(overrides, key)) continue;
      if (key === "className") {
        const prop = "className";
        props[prop] = base[prop] ? `${base[prop]} ${overrides[prop]}` : overrides[prop];
        continue;
      }
      if (key === "style") {
        const prop = "style";
        props[prop] = base[prop] ? __spreadValues(__spreadValues({}, base[prop]), overrides[prop]) : overrides[prop];
        continue;
      }
      const overrideValue = overrides[key];
      if (typeof overrideValue === "function" && key.startsWith("on")) {
        const baseValue = base[key];
        if (typeof baseValue === "function") {
          props[key] = (...args) => {
            overrideValue(...args);
            baseValue(...args);
          };
          continue;
        }
      }
      props[key] = overrideValue;
    }
    return props;
  }

  // node_modules/.pnpm/@ariakit+core@0.4.16/node_modules/@ariakit/core/esm/__chunks/37JWRFYW.js
  var canUseDOM = checkIsBrowser();
  function checkIsBrowser() {
    var _a;
    return typeof window !== "undefined" && !!((_a = window.document) == null ? void 0 : _a.createElement);
  }
  function getDocument(node) {
    if (!node) return document;
    if ("self" in node) return node.document;
    return node.ownerDocument || document;
  }
  function getActiveElement(node, activeDescendant = false) {
    const { activeElement } = getDocument(node);
    if (!(activeElement == null ? void 0 : activeElement.nodeName)) {
      return null;
    }
    if (isFrame(activeElement) && activeElement.contentDocument) {
      return getActiveElement(
        activeElement.contentDocument.body,
        activeDescendant
      );
    }
    if (activeDescendant) {
      const id = activeElement.getAttribute("aria-activedescendant");
      if (id) {
        const element = getDocument(activeElement).getElementById(id);
        if (element) {
          return element;
        }
      }
    }
    return activeElement;
  }
  function contains(parent, child) {
    return parent === child || parent.contains(child);
  }
  function isFrame(element) {
    return element.tagName === "IFRAME";
  }
  function isButton(element) {
    const tagName = element.tagName.toLowerCase();
    if (tagName === "button") return true;
    if (tagName === "input" && element.type) {
      return buttonInputTypes.indexOf(element.type) !== -1;
    }
    return false;
  }
  var buttonInputTypes = [
    "button",
    "color",
    "file",
    "image",
    "reset",
    "submit"
  ];
  function isVisible(element) {
    if (typeof element.checkVisibility === "function") {
      return element.checkVisibility();
    }
    const htmlElement = element;
    return htmlElement.offsetWidth > 0 || htmlElement.offsetHeight > 0 || element.getClientRects().length > 0;
  }
  function isTextField(element) {
    try {
      const isTextInput = element instanceof HTMLInputElement && element.selectionStart !== null;
      const isTextArea = element.tagName === "TEXTAREA";
      return isTextInput || isTextArea || false;
    } catch (_error) {
      return false;
    }
  }

  // node_modules/.pnpm/@ariakit+core@0.4.16/node_modules/@ariakit/core/esm/__chunks/O6E4ZWCP.js
  function isApple() {
    if (!canUseDOM) return false;
    return /mac|iphone|ipad|ipod/i.test(navigator.platform);
  }
  function isSafari() {
    return canUseDOM && isApple() && /apple/i.test(navigator.vendor);
  }
  function isFirefox() {
    return canUseDOM && /firefox\//i.test(navigator.userAgent);
  }

  // node_modules/.pnpm/@ariakit+core@0.4.16/node_modules/@ariakit/core/esm/utils/events.js
  function isPortalEvent(event) {
    return Boolean(
      event.currentTarget && !contains(event.currentTarget, event.target)
    );
  }
  function isSelfTarget(event) {
    return event.target === event.currentTarget;
  }
  function fireClickEvent(element, eventInit) {
    const event = new MouseEvent("click", eventInit);
    return element.dispatchEvent(event);
  }
  function isFocusEventOutside(event, container) {
    const containerElement = container || event.currentTarget;
    const relatedTarget = event.relatedTarget;
    return !relatedTarget || !contains(containerElement, relatedTarget);
  }
  function queueBeforeEvent(element, type, callback, timeout) {
    const createTimer = (callback2) => {
      if (timeout) {
        const timerId2 = setTimeout(callback2, timeout);
        return () => clearTimeout(timerId2);
      }
      const timerId = requestAnimationFrame(callback2);
      return () => cancelAnimationFrame(timerId);
    };
    const cancelTimer = createTimer(() => {
      element.removeEventListener(type, callSync, true);
      callback();
    });
    const callSync = () => {
      cancelTimer();
      callback();
    };
    element.addEventListener(type, callSync, { once: true, capture: true });
    return cancelTimer;
  }
  function addGlobalEventListener(type, listener, options, scope = window) {
    const children = [];
    try {
      scope.document.addEventListener(type, listener, options);
      for (const frame of Array.from(scope.frames)) {
        children.push(addGlobalEventListener(type, listener, options, frame));
      }
    } catch (e) {
    }
    const removeEventListener = () => {
      try {
        scope.document.removeEventListener(type, listener, options);
      } catch (e) {
      }
      for (const remove of children) {
        remove();
      }
    };
    return removeEventListener;
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/5GGHRIN3.js
  var React = __toESM(require_react(), 1);
  var import_react3 = __toESM(require_react(), 1);
  var _React = __spreadValues({}, React);
  var useReactId = _React.useId;
  var useReactDeferredValue = _React.useDeferredValue;
  var useReactInsertionEffect = _React.useInsertionEffect;
  var useSafeLayoutEffect = canUseDOM ? import_react3.useLayoutEffect : import_react3.useEffect;
  function useEvent(callback) {
    const ref = (0, import_react3.useRef)(() => {
      throw new Error("Cannot call an event handler while rendering.");
    });
    if (useReactInsertionEffect) {
      useReactInsertionEffect(() => {
        ref.current = callback;
      });
    } else {
      ref.current = callback;
    }
    return (0, import_react3.useCallback)((...args) => {
      var _a;
      return (_a = ref.current) == null ? void 0 : _a.call(ref, ...args);
    }, []);
  }
  function useMergeRefs(...refs) {
    return (0, import_react3.useMemo)(() => {
      if (!refs.some(Boolean)) return;
      return (value) => {
        for (const ref of refs) {
          setRef(ref, value);
        }
      };
    }, refs);
  }
  function useTagName(refOrElement, type) {
    const stringOrUndefined = (type2) => {
      if (typeof type2 !== "string") return;
      return type2;
    };
    const [tagName, setTagName] = (0, import_react3.useState)(() => stringOrUndefined(type));
    useSafeLayoutEffect(() => {
      const element = refOrElement && "current" in refOrElement ? refOrElement.current : refOrElement;
      setTagName((element == null ? void 0 : element.tagName.toLowerCase()) || stringOrUndefined(type));
    }, [refOrElement, type]);
    return tagName;
  }
  function useMetadataProps(props, key, value) {
    const parent = props.onLoadedMetadataCapture;
    const onLoadedMetadataCapture = (0, import_react3.useMemo)(() => {
      return Object.assign(() => {
      }, __spreadProps(__spreadValues({}, parent), { [key]: value }));
    }, [parent, key, value]);
    return [parent == null ? void 0 : parent[key], { onLoadedMetadataCapture }];
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/VOQWLFSQ.js
  var React2 = __toESM(require_react(), 1);
  var import_jsx_runtime11 = __toESM(require_jsx_runtime(), 1);
  function forwardRef2(render) {
    const Role = React2.forwardRef((props, ref) => render(__spreadProps(__spreadValues({}, props), { ref })));
    Role.displayName = render.displayName || render.name;
    return Role;
  }
  function createElement(Type, props) {
    const _a = props, { wrapElement, render } = _a, rest = __objRest(_a, ["wrapElement", "render"]);
    const mergedRef = useMergeRefs(props.ref, getRefProperty(render));
    let element;
    if (React2.isValidElement(render)) {
      const renderProps = __spreadProps(__spreadValues({}, render.props), { ref: mergedRef });
      element = React2.cloneElement(render, mergeProps(rest, renderProps));
    } else if (render) {
      element = render(rest);
    } else {
      element = /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(Type, __spreadValues({}, rest));
    }
    if (wrapElement) {
      return wrapElement(element);
    }
    return element;
  }
  function createHook(useProps) {
    const useRole = (props = {}) => {
      return useProps(props);
    };
    useRole.displayName = useProps.name;
    return useRole;
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/SWN3JYXT.js
  var import_react4 = __toESM(require_react(), 1);
  var FocusableContext = (0, import_react4.createContext)(true);

  // node_modules/.pnpm/@ariakit+core@0.4.16/node_modules/@ariakit/core/esm/utils/focus.js
  var selector = "input:not([type='hidden']):not([disabled]), select:not([disabled]), textarea:not([disabled]), a[href], button:not([disabled]), [tabindex], summary, iframe, object, embed, area[href], audio[controls], video[controls], [contenteditable]:not([contenteditable='false'])";
  function isFocusable(element) {
    if (!element.matches(selector)) return false;
    if (!isVisible(element)) return false;
    if (element.closest("[inert]")) return false;
    return true;
  }
  function getClosestFocusable(element) {
    while (element && !isFocusable(element)) {
      element = element.closest(selector);
    }
    return element || null;
  }
  function hasFocus(element) {
    const activeElement = getActiveElement(element);
    if (!activeElement) return false;
    if (activeElement === element) return true;
    const activeDescendant = activeElement.getAttribute("aria-activedescendant");
    if (!activeDescendant) return false;
    return activeDescendant === element.id;
  }
  function hasFocusWithin(element) {
    const activeElement = getActiveElement(element);
    if (!activeElement) return false;
    if (contains(element, activeElement)) return true;
    const activeDescendant = activeElement.getAttribute("aria-activedescendant");
    if (!activeDescendant) return false;
    if (!("id" in element)) return false;
    if (activeDescendant === element.id) return true;
    return !!element.querySelector(`#${CSS.escape(activeDescendant)}`);
  }
  function focusIfNeeded(element) {
    if (!hasFocusWithin(element) && isFocusable(element)) {
      element.focus();
    }
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/OE2EFRVA.js
  var import_react5 = __toESM(require_react(), 1);
  var TagName = "div";
  var isSafariBrowser = isSafari();
  var alwaysFocusVisibleInputTypes = [
    "text",
    "search",
    "url",
    "tel",
    "email",
    "password",
    "number",
    "date",
    "month",
    "week",
    "time",
    "datetime",
    "datetime-local"
  ];
  var safariFocusAncestorSymbol = /* @__PURE__ */ Symbol("safariFocusAncestor");
  function markSafariFocusAncestor(element, value) {
    if (!element) return;
    element[safariFocusAncestorSymbol] = value;
  }
  function isAlwaysFocusVisible(element) {
    const { tagName, readOnly, type } = element;
    if (tagName === "TEXTAREA" && !readOnly) return true;
    if (tagName === "SELECT" && !readOnly) return true;
    if (tagName === "INPUT" && !readOnly) {
      return alwaysFocusVisibleInputTypes.includes(type);
    }
    if (element.isContentEditable) return true;
    const role = element.getAttribute("role");
    if (role === "combobox" && element.dataset.name) {
      return true;
    }
    return false;
  }
  function getLabels(element) {
    if ("labels" in element) {
      return element.labels;
    }
    return null;
  }
  function isNativeCheckboxOrRadio(element) {
    const tagName = element.tagName.toLowerCase();
    if (tagName === "input" && element.type) {
      return element.type === "radio" || element.type === "checkbox";
    }
    return false;
  }
  function isNativeTabbable(tagName) {
    if (!tagName) return true;
    return tagName === "button" || tagName === "summary" || tagName === "input" || tagName === "select" || tagName === "textarea" || tagName === "a";
  }
  function supportsDisabledAttribute(tagName) {
    if (!tagName) return true;
    return tagName === "button" || tagName === "input" || tagName === "select" || tagName === "textarea";
  }
  function getTabIndex(focusable, trulyDisabled, nativeTabbable, supportsDisabled, tabIndexProp) {
    if (!focusable) {
      return tabIndexProp;
    }
    if (trulyDisabled) {
      if (nativeTabbable && !supportsDisabled) {
        return -1;
      }
      return;
    }
    if (nativeTabbable) {
      return tabIndexProp;
    }
    return tabIndexProp || 0;
  }
  function useDisableEvent(onEvent, disabled) {
    return useEvent((event) => {
      onEvent == null ? void 0 : onEvent(event);
      if (event.defaultPrevented) return;
      if (disabled) {
        event.stopPropagation();
        event.preventDefault();
      }
    });
  }
  var hasInstalledGlobalEventListeners = false;
  var isKeyboardModality = true;
  function onGlobalMouseDown(event) {
    const target = event.target;
    if (target && "hasAttribute" in target) {
      if (!target.hasAttribute("data-focus-visible")) {
        isKeyboardModality = false;
      }
    }
  }
  function onGlobalKeyDown(event) {
    if (event.metaKey) return;
    if (event.ctrlKey) return;
    if (event.altKey) return;
    isKeyboardModality = true;
  }
  var useFocusable = createHook(
    function useFocusable2(_a) {
      var _b = _a, {
        focusable = true,
        accessibleWhenDisabled,
        autoFocus,
        onFocusVisible
      } = _b, props = __objRest(_b, [
        "focusable",
        "accessibleWhenDisabled",
        "autoFocus",
        "onFocusVisible"
      ]);
      const ref = (0, import_react5.useRef)(null);
      (0, import_react5.useEffect)(() => {
        if (!focusable) return;
        if (hasInstalledGlobalEventListeners) return;
        addGlobalEventListener("mousedown", onGlobalMouseDown, true);
        addGlobalEventListener("keydown", onGlobalKeyDown, true);
        hasInstalledGlobalEventListeners = true;
      }, [focusable]);
      if (isSafariBrowser) {
        (0, import_react5.useEffect)(() => {
          if (!focusable) return;
          const element = ref.current;
          if (!element) return;
          if (!isNativeCheckboxOrRadio(element)) return;
          const labels = getLabels(element);
          if (!labels) return;
          const onMouseUp = () => queueMicrotask(() => element.focus());
          for (const label of labels) {
            label.addEventListener("mouseup", onMouseUp);
          }
          return () => {
            for (const label of labels) {
              label.removeEventListener("mouseup", onMouseUp);
            }
          };
        }, [focusable]);
      }
      const disabled = focusable && disabledFromProps(props);
      const trulyDisabled = !!disabled && !accessibleWhenDisabled;
      const [focusVisible, setFocusVisible] = (0, import_react5.useState)(false);
      (0, import_react5.useEffect)(() => {
        if (!focusable) return;
        if (trulyDisabled && focusVisible) {
          setFocusVisible(false);
        }
      }, [focusable, trulyDisabled, focusVisible]);
      (0, import_react5.useEffect)(() => {
        if (!focusable) return;
        if (!focusVisible) return;
        const element = ref.current;
        if (!element) return;
        if (typeof IntersectionObserver === "undefined") return;
        const observer = new IntersectionObserver(() => {
          if (!isFocusable(element)) {
            setFocusVisible(false);
          }
        });
        observer.observe(element);
        return () => observer.disconnect();
      }, [focusable, focusVisible]);
      const onKeyPressCapture = useDisableEvent(
        props.onKeyPressCapture,
        disabled
      );
      const onMouseDownCapture = useDisableEvent(
        props.onMouseDownCapture,
        disabled
      );
      const onClickCapture = useDisableEvent(props.onClickCapture, disabled);
      const onMouseDownProp = props.onMouseDown;
      const onMouseDown = useEvent((event) => {
        onMouseDownProp == null ? void 0 : onMouseDownProp(event);
        if (event.defaultPrevented) return;
        if (!focusable) return;
        const element = event.currentTarget;
        if (!isSafariBrowser) return;
        if (isPortalEvent(event)) return;
        if (!isButton(element) && !isNativeCheckboxOrRadio(element)) return;
        let receivedFocus = false;
        const onFocus = () => {
          receivedFocus = true;
        };
        const options = { capture: true, once: true };
        element.addEventListener("focusin", onFocus, options);
        const focusableContainer = getClosestFocusable(element.parentElement);
        markSafariFocusAncestor(focusableContainer, true);
        queueBeforeEvent(element, "mouseup", () => {
          element.removeEventListener("focusin", onFocus, true);
          markSafariFocusAncestor(focusableContainer, false);
          if (receivedFocus) return;
          focusIfNeeded(element);
        });
      });
      const handleFocusVisible = (event, currentTarget) => {
        if (currentTarget) {
          event.currentTarget = currentTarget;
        }
        if (!focusable) return;
        const element = event.currentTarget;
        if (!element) return;
        if (!hasFocus(element)) return;
        onFocusVisible == null ? void 0 : onFocusVisible(event);
        if (event.defaultPrevented) return;
        element.dataset.focusVisible = "true";
        setFocusVisible(true);
      };
      const onKeyDownCaptureProp = props.onKeyDownCapture;
      const onKeyDownCapture = useEvent((event) => {
        onKeyDownCaptureProp == null ? void 0 : onKeyDownCaptureProp(event);
        if (event.defaultPrevented) return;
        if (!focusable) return;
        if (focusVisible) return;
        if (event.metaKey) return;
        if (event.altKey) return;
        if (event.ctrlKey) return;
        if (!isSelfTarget(event)) return;
        const element = event.currentTarget;
        const applyFocusVisible = () => handleFocusVisible(event, element);
        queueBeforeEvent(element, "focusout", applyFocusVisible);
      });
      const onFocusCaptureProp = props.onFocusCapture;
      const onFocusCapture = useEvent((event) => {
        onFocusCaptureProp == null ? void 0 : onFocusCaptureProp(event);
        if (event.defaultPrevented) return;
        if (!focusable) return;
        if (!isSelfTarget(event)) {
          setFocusVisible(false);
          return;
        }
        const element = event.currentTarget;
        const applyFocusVisible = () => handleFocusVisible(event, element);
        if (isKeyboardModality || isAlwaysFocusVisible(event.target)) {
          queueBeforeEvent(event.target, "focusout", applyFocusVisible);
        } else {
          setFocusVisible(false);
        }
      });
      const onBlurProp = props.onBlur;
      const onBlur = useEvent((event) => {
        onBlurProp == null ? void 0 : onBlurProp(event);
        if (!focusable) return;
        if (!isFocusEventOutside(event)) return;
        event.currentTarget.removeAttribute("data-focus-visible");
        setFocusVisible(false);
      });
      const autoFocusOnShow = (0, import_react5.useContext)(FocusableContext);
      const autoFocusRef = useEvent((element) => {
        if (!focusable) return;
        if (!autoFocus) return;
        if (!element) return;
        if (!autoFocusOnShow) return;
        queueMicrotask(() => {
          if (hasFocus(element)) return;
          if (!isFocusable(element)) return;
          element.focus();
        });
      });
      const tagName = useTagName(ref);
      const nativeTabbable = focusable && isNativeTabbable(tagName);
      const supportsDisabled = focusable && supportsDisabledAttribute(tagName);
      const styleProp = props.style;
      const style = (0, import_react5.useMemo)(() => {
        if (trulyDisabled) {
          return __spreadValues({ pointerEvents: "none" }, styleProp);
        }
        return styleProp;
      }, [trulyDisabled, styleProp]);
      props = __spreadProps(__spreadValues({
        "data-focus-visible": focusable && focusVisible || void 0,
        "data-autofocus": autoFocus || void 0,
        "aria-disabled": disabled || void 0
      }, props), {
        ref: useMergeRefs(ref, autoFocusRef, props.ref),
        style,
        tabIndex: getTabIndex(
          focusable,
          trulyDisabled,
          nativeTabbable,
          supportsDisabled,
          props.tabIndex
        ),
        disabled: supportsDisabled && trulyDisabled ? true : void 0,
        // TODO: Test Focusable contentEditable.
        contentEditable: disabled ? void 0 : props.contentEditable,
        onKeyPressCapture,
        onClickCapture,
        onMouseDownCapture,
        onMouseDown,
        onKeyDownCapture,
        onFocusCapture,
        onBlur
      });
      return removeUndefinedValues(props);
    }
  );
  var Focusable = forwardRef2(function Focusable2(props) {
    const htmlProps = useFocusable(props);
    return createElement(TagName, htmlProps);
  });

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/2W3RN7C5.js
  var import_react6 = __toESM(require_react(), 1);
  var TagName2 = "button";
  function isNativeClick(event) {
    if (!event.isTrusted) return false;
    const element = event.currentTarget;
    if (event.key === "Enter") {
      return isButton(element) || element.tagName === "SUMMARY" || element.tagName === "A";
    }
    if (event.key === " ") {
      return isButton(element) || element.tagName === "SUMMARY" || element.tagName === "INPUT" || element.tagName === "SELECT";
    }
    return false;
  }
  var symbol = /* @__PURE__ */ Symbol("command");
  var useCommand = createHook(
    function useCommand2(_a) {
      var _b = _a, { clickOnEnter = true, clickOnSpace = true } = _b, props = __objRest(_b, ["clickOnEnter", "clickOnSpace"]);
      const ref = (0, import_react6.useRef)(null);
      const [isNativeButton, setIsNativeButton] = (0, import_react6.useState)(false);
      (0, import_react6.useEffect)(() => {
        if (!ref.current) return;
        setIsNativeButton(isButton(ref.current));
      }, []);
      const [active, setActive] = (0, import_react6.useState)(false);
      const activeRef = (0, import_react6.useRef)(false);
      const disabled = disabledFromProps(props);
      const [isDuplicate, metadataProps] = useMetadataProps(props, symbol, true);
      const onKeyDownProp = props.onKeyDown;
      const onKeyDown = useEvent((event) => {
        onKeyDownProp == null ? void 0 : onKeyDownProp(event);
        const element = event.currentTarget;
        if (event.defaultPrevented) return;
        if (isDuplicate) return;
        if (disabled) return;
        if (!isSelfTarget(event)) return;
        if (isTextField(element)) return;
        if (element.isContentEditable) return;
        const isEnter = clickOnEnter && event.key === "Enter";
        const isSpace = clickOnSpace && event.key === " ";
        const shouldPreventEnter = event.key === "Enter" && !clickOnEnter;
        const shouldPreventSpace = event.key === " " && !clickOnSpace;
        if (shouldPreventEnter || shouldPreventSpace) {
          event.preventDefault();
          return;
        }
        if (isEnter || isSpace) {
          const nativeClick = isNativeClick(event);
          if (isEnter) {
            if (!nativeClick) {
              event.preventDefault();
              const _a2 = event, { view } = _a2, eventInit = __objRest(_a2, ["view"]);
              const click = () => fireClickEvent(element, eventInit);
              if (isFirefox()) {
                queueBeforeEvent(element, "keyup", click);
              } else {
                queueMicrotask(click);
              }
            }
          } else if (isSpace) {
            activeRef.current = true;
            if (!nativeClick) {
              event.preventDefault();
              setActive(true);
            }
          }
        }
      });
      const onKeyUpProp = props.onKeyUp;
      const onKeyUp = useEvent((event) => {
        onKeyUpProp == null ? void 0 : onKeyUpProp(event);
        if (event.defaultPrevented) return;
        if (isDuplicate) return;
        if (disabled) return;
        if (event.metaKey) return;
        const isSpace = clickOnSpace && event.key === " ";
        if (activeRef.current && isSpace) {
          activeRef.current = false;
          if (!isNativeClick(event)) {
            event.preventDefault();
            setActive(false);
            const element = event.currentTarget;
            const _a2 = event, { view } = _a2, eventInit = __objRest(_a2, ["view"]);
            queueMicrotask(() => fireClickEvent(element, eventInit));
          }
        }
      });
      props = __spreadProps(__spreadValues(__spreadValues({
        "data-active": active || void 0,
        type: isNativeButton ? "button" : void 0
      }, metadataProps), props), {
        ref: useMergeRefs(ref, props.ref),
        onKeyDown,
        onKeyUp
      });
      props = useFocusable(props);
      return props;
    }
  );
  var Command = forwardRef2(function Command2(props) {
    const htmlProps = useCommand(props);
    return createElement(TagName2, htmlProps);
  });

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/XCKGTAUF.js
  var import_react7 = __toESM(require_react(), 1);
  var TagName3 = "button";
  var useButton = createHook(
    function useButton2(props) {
      const ref = (0, import_react7.useRef)(null);
      const tagName = useTagName(ref, TagName3);
      const [isNativeButton, setIsNativeButton] = (0, import_react7.useState)(
        () => !!tagName && isButton({ tagName, type: props.type })
      );
      (0, import_react7.useEffect)(() => {
        if (!ref.current) return;
        setIsNativeButton(isButton(ref.current));
      }, []);
      props = __spreadProps(__spreadValues({
        role: !isNativeButton && tagName !== "a" ? "button" : void 0
      }, props), {
        ref: useMergeRefs(ref, props.ref)
      });
      props = useCommand(props);
      return props;
    }
  );
  var Button = forwardRef2(function Button2(props) {
    const htmlProps = useButton(props);
    return createElement(TagName3, htmlProps);
  });

  // packages/block-components/src/button/index.tsx
  var import_react9 = __toESM(require_react(), 1);
  var import_jsx_runtime12 = __toESM(require_jsx_runtime(), 1);
  var Button3 = (0, import_react9.forwardRef)(
    (props, ref) => {
      const {
        className,
        children,
        variant = "contained",
        // To maintain backward compat we render a wrapper for button text by default,
        // but you can opt in to removing it by setting removeTextWrap to true.
        removeTextWrap = false,
        renderAs,
        ...rest
      } = props;
      const buttonClassName = clsx_default(
        "leat-block-components-button",
        "wp-element-button wp-block-button__link",
        // Add wp-block-button__link for theme compatibility (makes buttons inherit theme colors)
        variant === "contained" && "wp-block-button__link",
        className,
        variant,
        renderAs && "is-display-only"
      );
      const buttonChildren = removeTextWrap ? props.children : /* @__PURE__ */ (0, import_jsx_runtime12.jsx)("div", { className: "leat-block-components-button__text", children: props.children });
      if (renderAs === "span") {
        return /* @__PURE__ */ (0, import_jsx_runtime12.jsx)(
          "span",
          {
            ref,
            className: buttonClassName,
            ...rest,
            children: buttonChildren
          }
        );
      }
      if ("href" in props) {
        return /* @__PURE__ */ (0, import_jsx_runtime12.jsx)(
          Button,
          {
            render: /* @__PURE__ */ (0, import_jsx_runtime12.jsx)(
              "a",
              {
                ref,
                href: props.href,
                target: props.target,
                rel: props.rel,
                children: /* @__PURE__ */ (0, import_jsx_runtime12.jsx)("div", { className: "leat-block-components-button__text", children })
              }
            ),
            className: buttonClassName,
            ...rest
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime12.jsx)(
        Button,
        {
          ref,
          className: buttonClassName,
          ...rest,
          children: buttonChildren
        }
      );
    }
  );

  // packages/block-components/src/components/coupon-code.tsx
  var import_jsx_runtime13 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/reward-giftcard.tsx
  var import_i18n7 = __toESM(require_i18n(), 1);
  var import_jsx_runtime14 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/modal.tsx
  var import_i18n8 = __toESM(require_i18n(), 1);
  var import_react11 = __toESM(require_react(), 1);
  var import_react_dom = __toESM(require_react_dom(), 1);
  var import_jsx_runtime15 = __toESM(require_jsx_runtime(), 1);

  // packages/tiers-list/build-module/index.mjs
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);
  var CollapsiblePanelColorSettings = import_block_editor3.PanelColorSettings;
  var sortTiers = (tiers, order) => {
    const highestFirst = [...tiers].sort((a, b) => a.position - b.position);
    return order === "highToLow" ? highestFirst : highestFirst.reverse();
  };
  var determineBadge = (tierPosition, currentTierPosition) => {
    if (currentTierPosition === null) return null;
    if (tierPosition === currentTierPosition) return "active";
    if (tierPosition > currentTierPosition) return "achieved";
    return null;
  };
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor3.useBlockProps)({ className: "leat-tiers-list" });
      const [tiers, setTiers] = (0, import_element.useState)([]);
      const [isLoading, setIsLoading] = (0, import_element.useState)(true);
      const [error, setError] = (0, import_element.useState)(null);
      (0, import_element.useEffect)(() => {
        (0, import_api_fetch.default)({ path: "/leat/v1/tiers" }).then((response) => {
          setTiers(response.tiers);
          setIsLoading(false);
        }).catch((err) => {
          setError(err.message || "Failed to load tiers");
          setIsLoading(false);
        });
      }, []);
      const activeBadgeStyle = {};
      if (attributes.badgeActiveBackgroundColor)
        activeBadgeStyle.backgroundColor = attributes.badgeActiveBackgroundColor;
      if (attributes.badgeActiveTextColor)
        activeBadgeStyle.color = attributes.badgeActiveTextColor;
      const achievedBadgeStyle = {};
      if (attributes.badgeAchievedBackgroundColor)
        achievedBadgeStyle.backgroundColor = attributes.badgeAchievedBackgroundColor;
      if (attributes.badgeAchievedTextColor)
        achievedBadgeStyle.color = attributes.badgeAchievedTextColor;
      const renderPreview = () => {
        if (isLoading) {
          return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
            ItemGridSkeleton,
            {
              columns: attributes.columns,
              showMeta: attributes.showDescription,
              ariaMessage: (0, import_i18n9.__)("Loading tiers\u2026", "leat-crm"),
              className: "leat-tiers-list__grid"
            }
          );
        }
        if (error) {
          return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(import_components5.Notice, { status: "error", isDismissible: false, children: error });
        }
        if (tiers.length === 0) {
          return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(import_components5.Notice, { status: "warning", isDismissible: false, children: (0, import_i18n9.__)("No tiers found. Create some in the admin panel.", "leat-crm") });
        }
        const orderedTiers = sortTiers(tiers, attributes.tierOrder);
        const simulatedPosition = previewState === "enrolled" && orderedTiers.length > 1 ? orderedTiers[1].position : null;
        return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
          "div",
          {
            className: "leat-tiers-list__grid",
            style: {
              gridTemplateColumns: `repeat(${attributes.columns}, 1fr)`
            },
            children: orderedTiers.map((tier) => {
              const badge = determineBadge(tier.position, simulatedPosition);
              return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                EditorTierCard,
                {
                  tier,
                  badge,
                  labelLevel: attributes.cardLabelLevel,
                  showDescription: attributes.showDescription,
                  showPerks: attributes.showPerks,
                  imageHeight: attributes.imageHeight,
                  imageFit: attributes.imageFit,
                  badgeTexts: {
                    active: attributes.badgeTextActive,
                    achieved: attributes.badgeTextAchieved
                  },
                  badgeStyles: {
                    active: activeBadgeStyle,
                    achieved: achievedBadgeStyle
                  }
                },
                tier.id
              );
            })
          }
        );
      };
      return /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(import_jsx_runtime16.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(import_block_editor3.BlockControls, { group: "block", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
          ItemCardToolbar,
          {
            labelLevel: attributes.cardLabelLevel,
            onChangeLabelLevel: (level) => setAttributes({ cardLabelLevel: level })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(import_block_editor3.InspectorControls, { group: "styles", children: [
          /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
            CollapsiblePanelColorSettings,
            {
              title: (0, import_i18n9.__)("Active Badge Colors", "leat-crm"),
              initialOpen: false,
              colorSettings: [
                {
                  value: attributes.badgeActiveBackgroundColor ?? "",
                  onChange: (color) => setAttributes({ badgeActiveBackgroundColor: color }),
                  label: (0, import_i18n9.__)("Background", "leat-crm")
                },
                {
                  value: attributes.badgeActiveTextColor ?? "",
                  onChange: (color) => setAttributes({ badgeActiveTextColor: color }),
                  label: (0, import_i18n9.__)("Text", "leat-crm")
                }
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
            CollapsiblePanelColorSettings,
            {
              title: (0, import_i18n9.__)("Achieved Badge Colors", "leat-crm"),
              initialOpen: false,
              colorSettings: [
                {
                  value: attributes.badgeAchievedBackgroundColor ?? "",
                  onChange: (color) => setAttributes({ badgeAchievedBackgroundColor: color }),
                  label: (0, import_i18n9.__)("Background", "leat-crm")
                },
                {
                  value: attributes.badgeAchievedTextColor ?? "",
                  onChange: (color) => setAttributes({ badgeAchievedTextColor: color }),
                  label: (0, import_i18n9.__)("Text", "leat-crm")
                }
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
            CollapsiblePanelColorSettings,
            {
              title: (0, import_i18n9.__)("Action Button Colors", "leat-crm"),
              initialOpen: false,
              colorSettings: [
                {
                  value: attributes.buttonTextColor ?? "",
                  onChange: (color) => setAttributes({ buttonTextColor: color }),
                  label: (0, import_i18n9.__)("Button Text", "leat-crm")
                },
                {
                  value: attributes.buttonBackgroundColor ?? "",
                  onChange: (color) => setAttributes({ buttonBackgroundColor: color }),
                  label: (0, import_i18n9.__)("Button Background", "leat-crm")
                }
              ]
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(import_block_editor3.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
            ItemCardPanel,
            {
              labelLevel: attributes.cardLabelLevel,
              onChangeLabelLevel: (level) => setAttributes({ cardLabelLevel: level }),
              columns: attributes.columns,
              onChangeColumns: (cols) => setAttributes({ columns: cols })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
            import_components5.PanelBody,
            {
              title: (0, import_i18n9.__)("Button & Badge Text", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.TextControl,
                  {
                    label: (0, import_i18n9.__)("Sign In Button", "leat-crm"),
                    value: attributes.buttonTextSignIn,
                    onChange: (value) => setAttributes({ buttonTextSignIn: value }),
                    help: (0, import_i18n9.__)("Shown to guests prompting them to log in", "leat-crm"),
                    __nextHasNoMarginBottom: true
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.TextControl,
                  {
                    label: (0, import_i18n9.__)("Join Button", "leat-crm"),
                    value: attributes.buttonTextJoin,
                    onChange: (value) => setAttributes({ buttonTextJoin: value }),
                    help: (0, import_i18n9.__)(
                      "Shown to logged-in users who haven\u2019t joined yet",
                      "leat-crm"
                    ),
                    __nextHasNoMarginBottom: true
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.TextControl,
                  {
                    label: (0, import_i18n9.__)("Active Tier Badge", "leat-crm"),
                    value: attributes.badgeTextActive,
                    onChange: (value) => setAttributes({ badgeTextActive: value }),
                    help: (0, import_i18n9.__)(
                      "Badge text shown on the user\u2019s current tier",
                      "leat-crm"
                    ),
                    __nextHasNoMarginBottom: true
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.TextControl,
                  {
                    label: (0, import_i18n9.__)("Achieved Badge", "leat-crm"),
                    value: attributes.badgeTextAchieved,
                    onChange: (value) => setAttributes({ badgeTextAchieved: value }),
                    help: (0, import_i18n9.__)(
                      "Badge text shown on tiers the user has already reached",
                      "leat-crm"
                    ),
                    __nextHasNoMarginBottom: true
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
            import_components5.__experimentalToolsPanel,
            {
              label: (0, import_i18n9.__)("Images", "leat-crm"),
              resetAll: () => {
                setAttributes({
                  imageHeight: 200,
                  imageFit: "cover"
                });
              },
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.__experimentalToolsPanelItem,
                  {
                    hasValue: () => attributes.imageHeight !== 200,
                    label: (0, import_i18n9.__)("Image Height", "leat-crm"),
                    onDeselect: () => setAttributes({ imageHeight: 200 }),
                    isShownByDefault: true,
                    children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                      import_components5.__experimentalUnitControl,
                      {
                        label: (0, import_i18n9.__)("Image Height", "leat-crm"),
                        value: attributes.imageHeight,
                        onChange: (value) => {
                          const numValue = parseInt(value, 10);
                          if (!isNaN(numValue)) {
                            setAttributes({ imageHeight: numValue });
                          }
                        },
                        units: [{ value: "px", label: "px", default: 200 }],
                        min: 40,
                        max: 400
                      }
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.__experimentalToolsPanelItem,
                  {
                    hasValue: () => attributes.imageFit !== "cover",
                    label: (0, import_i18n9.__)("Image Fit", "leat-crm"),
                    onDeselect: () => setAttributes({ imageFit: "cover" }),
                    isShownByDefault: true,
                    children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                      import_components5.SelectControl,
                      {
                        label: (0, import_i18n9.__)("Image Fit", "leat-crm"),
                        value: attributes.imageFit,
                        options: [
                          { label: (0, import_i18n9.__)("Contain", "leat-crm"), value: "contain" },
                          { label: (0, import_i18n9.__)("Cover", "leat-crm"), value: "cover" },
                          { label: (0, import_i18n9.__)("Fill", "leat-crm"), value: "fill" }
                        ],
                        onChange: (imageFit) => setAttributes({
                          imageFit
                        }),
                        help: (0, import_i18n9.__)(
                          "Control how the tier image is sized inside the card",
                          "leat-crm"
                        )
                      }
                    )
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
            import_components5.PanelBody,
            {
              title: (0, import_i18n9.__)("Display Settings", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.SelectControl,
                  {
                    label: (0, import_i18n9.__)("Tier order", "leat-crm"),
                    value: attributes.tierOrder,
                    options: [
                      {
                        label: (0, import_i18n9.__)("Lowest tier first", "leat-crm"),
                        value: "lowToHigh"
                      },
                      {
                        label: (0, import_i18n9.__)("Highest tier first", "leat-crm"),
                        value: "highToLow"
                      }
                    ],
                    onChange: (tierOrder) => setAttributes({
                      tierOrder
                    }),
                    help: (0, import_i18n9.__)(
                      "Order tiers from the entry level up, or from the top tier down.",
                      "leat-crm"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.ToggleControl,
                  {
                    label: (0, import_i18n9.__)("Show Tier Description", "leat-crm"),
                    checked: attributes.showDescription,
                    onChange: (showDescription) => setAttributes({ showDescription })
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                  import_components5.ToggleControl,
                  {
                    label: (0, import_i18n9.__)("Show Tier Perks", "leat-crm"),
                    checked: attributes.showPerks,
                    onChange: (showPerks) => setAttributes({ showPerks })
                  }
                )
              ]
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { ...blockProps, children: renderPreview() })
      ] });
    },
    save: () => null
  });
  var EditorTierCard = ({
    tier,
    badge,
    labelLevel,
    showDescription,
    showPerks,
    imageHeight,
    imageFit,
    badgeTexts,
    badgeStyles
  }) => {
    const LabelTag = `h${labelLevel}`;
    const renderMedia = () => {
      if (!tier.media || !tier.media.value) {
        return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("span", { className: "leat-tier-card__media-fallback", children: "\u{1F3C6}" }) });
      }
      if (tier.media.type === "svg") {
        return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
          "div",
          {
            className: "leat-tier-card__media-icon",
            dangerouslySetInnerHTML: { __html: tier.media.value }
          }
        );
      }
      if (tier.media.type === "emoji") {
        return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("span", { className: "leat-tier-card__media-emoji", children: tier.media.value }) });
      }
      return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
        "img",
        {
          className: "leat-tier-card__media-image",
          src: tier.media.value,
          alt: ""
        }
      );
    };
    const cardStyle = {
      "--leat-tier-image-height": `${imageHeight}px`,
      "--leat-tier-image-fit": imageFit
    };
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
      "article",
      {
        className: "leat-tier-card",
        "data-state": badge ?? "upcoming",
        style: cardStyle,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-tier-card__media", children: renderMedia() }),
          /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)("header", { className: "leat-tier-card__header", children: [
            /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)("div", { className: "leat-tier-card__heading", children: [
              /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(LabelTag, { className: "leat-tier-card__name", children: tier.name }),
              showDescription && tier.description && /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("p", { className: "leat-tier-card__subtitle", children: tier.description })
            ] }),
            badge && /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
              "span",
              {
                className: `leat-tier-card__badge leat-tier-card__badge--${badge}`,
                style: badge === "active" ? badgeStyles.active : badgeStyles.achieved,
                children: [
                  /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(CheckIcon, {}),
                  /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("span", { children: badge === "active" ? badgeTexts.active : badgeTexts.achieved })
                ]
              }
            )
          ] }),
          showPerks && tier.perks && tier.perks.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(import_jsx_runtime16.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-tier-card__separator", "aria-hidden": "true" }),
            /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("ul", { className: "leat-tier-card__perks", children: tier.perks.map((perk) => /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)("li", { className: "leat-tier-card__perk", children: [
              /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(CheckIcon, {}),
              /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("span", { children: perk.label })
            ] }, perk.id)) })
          ] })
        ]
      }
    );
  };
  var CheckIcon = () => /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
    "svg",
    {
      width: "14",
      height: "14",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );
})();
//# sourceMappingURL=index.js.map
