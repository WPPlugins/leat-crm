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

  // packages/spend-rules-list/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/spend-rules-list/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/spend-rules-list",
    version: "1.0.0",
    title: "Rewards List",
    category: "leat",
    icon: "awards",
    description: "Display available rewards that users can redeem with their points",
    keywords: [
      "loyalty",
      "rewards",
      "spend",
      "redeem",
      "redemptions"
    ],
    textdomain: "leat-crm",
    editorScript: "leat-spend-rules-list",
    style: "leat-frontend-init",
    editorStyle: "leat-spend-rules-list",
    attributes: {
      columns: {
        type: "number",
        default: 3
      },
      showRulesToNotEnrolled: {
        type: "boolean",
        default: true
      },
      cardLabelLevel: {
        type: "number",
        default: 4
      },
      buttonTextSignIn: {
        type: "string",
        default: "Sign In"
      },
      buttonTextJoin: {
        type: "string",
        default: "Join Program"
      },
      buttonTextRedeem: {
        type: "string",
        default: "Redeem"
      },
      messageInsufficientCredits: {
        type: "string",
        default: "Insufficient credits"
      },
      messageRedeemSuccess: {
        type: "string",
        default: "Coupon code: {{coupon}}"
      },
      messageGuest: {
        type: "string",
        default: "Please sign in to see available rewards"
      },
      messageNotEnrolled: {
        type: "string",
        default: "Join our program to unlock exclusive rewards"
      },
      emptyStateMessage: {
        type: "string",
        default: "No rewards available at this time"
      },
      emptyStateButtonTextGuest: {
        type: "string",
        default: "Sign In"
      },
      emptyStateButtonTextNotEnrolled: {
        type: "string",
        default: "Join Program"
      },
      progressMeterText: {
        type: "string",
        default: "Earn {{remaining_credits}} more {{credits_currency}} to unlock"
      },
      imageHeight: {
        type: "number",
        default: 200
      },
      imageFit: {
        type: "string",
        default: "cover"
      },
      imageAspectRatio: {
        type: "string",
        default: "1:1"
      },
      buttonBackground: {
        type: "string"
      },
      buttonText: {
        type: "string"
      },
      buttonBackgroundHover: {
        type: "string"
      },
      buttonTextHover: {
        type: "string"
      },
      buttonTextColor: {
        type: "string",
        description: "Button text color"
      },
      buttonBackgroundColor: {
        type: "string",
        description: "Button background color"
      },
      buttonTextLocationOnly: {
        type: "string",
        default: "Claimable on location only"
      },
      showProductPhoto: {
        type: "boolean",
        default: true
      }
    },
    supports: {
      anchor: true,
      html: false,
      align: [
        "wide",
        "full"
      ],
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
        padding: true,
        margin: true
      }
    },
    selectors: {
      root: ".wp-block-leat-spend-rules-list"
    }
  };

  // packages/spend-rules-list/build-module/index.mjs
  var import_block_editor3 = __toESM(require_block_editor(), 1);
  var import_components5 = __toESM(require_components(), 1);
  var import_i18n10 = __toESM(require_i18n(), 1);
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
  var ItemActions = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { className: clsx_default("leat-item__actions", className), "data-slot": "item-actions", children });
  };
  var ItemDescription = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
      "div",
      {
        className: clsx_default("leat-item__description", className),
        "data-slot": "item-description",
        children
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
  var ButtonTextPanel = ({
    buttonTexts,
    onChangeButtonTexts,
    availableButtons,
    initialOpen = false
  }) => {
    const handleChange = (key, value) => {
      onChangeButtonTexts({ [key]: value });
    };
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
      import_components3.PanelBody,
      {
        title: (0, import_i18n3.__)("Button Text", "leat-crm"),
        initialOpen,
        children: availableButtons.map((buttonType) => {
          const config = BUTTON_CONFIG[buttonType];
          const value = buttonTexts[buttonType] || config.default;
          return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
            import_components3.TextControl,
            {
              label: config.label,
              value,
              onChange: (newValue) => handleChange(buttonType, newValue),
              help: config.help,
              __nextHasNoMarginBottom: true
            },
            buttonType
          );
        })
      }
    );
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
  var button_default = Button3;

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

  // packages/block-components/src/skeleton/patterns/heading.tsx
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/spend-rules.tsx
  var import_jsx_runtime17 = __toESM(require_jsx_runtime(), 1);
  var SpendRulesGridSkeleton = ({
    columns = 3,
    ariaMessage = "Loading rewards..."
  }) => /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
    "div",
    {
      className: "leat-spend-rules-list__grid",
      style: { gridTemplateColumns: `repeat(${columns}, 1fr)` },
      "aria-live": "polite",
      "aria-label": ariaMessage,
      children: Array.from({ length: columns }).map((_, i) => /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(SpendRuleCardSkeleton, {}, i))
    }
  );
  var SpendRuleCardSkeleton = () => /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { className: "leat-item leat-item--skeleton", children: [
    /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("div", { style: { position: "absolute", top: "12px", right: "12px" }, children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "80px", height: "24px", borderRadius: "12px" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { className: "leat-item__content", children: [
      /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("div", { style: { width: "100%", height: "200px", marginBottom: "0.25rem" }, children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "100%", height: "100%", borderRadius: "6px" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("div", { style: { marginBottom: "8px", textAlign: "center" }, children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "80%", height: "20px", style: { margin: "0 auto" } }) }),
      /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { style: { marginBottom: "8px", textAlign: "center" }, children: [
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "90%", height: "14px", style: { margin: "0 auto 4px" } }),
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "70%", height: "14px", style: { margin: "0 auto" } })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { style: { width: "100%", marginTop: "16px", padding: "12px 0" }, children: [
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "100%", height: "8px", borderRadius: "4px", style: { marginBottom: "8px" } }),
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "60%", height: "13px", style: { margin: "0 auto" } })
      ] })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("div", { className: "leat-item__actions", style: { marginTop: "1rem" }, children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(Skeleton, { width: "100%", height: "40px", borderRadius: "4px" }) })
  ] });

  // packages/block-components/src/skeleton/patterns/earn-rules.tsx
  var import_jsx_runtime18 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/utils/translated-text.ts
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

  // packages/block-components/src/utils/replacers.ts
  var import_i18n9 = __toESM(require_i18n(), 1);
  function replaceStrings(text, config) {
    return config.reduce((result, replacementObj) => {
      Object.entries(replacementObj).forEach(([key, value]) => {
        const variableName = key.replace(/^\{\{\s*|\s*\}\}$/g, "").trim();
        const regex = new RegExp(`\\{\\{\\s*${variableName}\\s*\\}\\}`, "g");
        result = result.replace(regex, value ?? "");
      });
      return result;
    }, text);
  }

  // packages/spend-rules-list/build-module/index.mjs
  var import_jsx_runtime19 = __toESM(require_jsx_runtime(), 1);
  var CollapsiblePanelColorSettings = import_block_editor3.PanelColorSettings;
  var aspectRatioToCss = (ratio) => ratio.replace(":", " / ");
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor3.useBlockProps)({
        className: "leat-spend-rules-list"
      });
      const buttonStyles = {};
      if (attributes.buttonTextColor) {
        buttonStyles.color = attributes.buttonTextColor;
      }
      if (attributes.buttonBackgroundColor) {
        buttonStyles.backgroundColor = attributes.buttonBackgroundColor;
      }
      const [spendRules, setSpendRules] = (0, import_element.useState)([]);
      const [isLoading, setIsLoading] = (0, import_element.useState)(true);
      const [error, setError] = (0, import_element.useState)(null);
      (0, import_element.useEffect)(() => {
        (0, import_api_fetch.default)({ path: "/leat/v1/spend-rules" }).then((rules) => {
          const orderedRules = rules.sort(
            (a, b) => (b.creditCost.value ?? 0) - (a.creditCost.value ?? 0)
          );
          setSpendRules(orderedRules);
          setIsLoading(false);
        }).catch((err) => {
          setError(err.message || "Failed to load spend rules");
          setIsLoading(false);
        });
      }, []);
      const renderPreview = () => {
        if (isLoading) {
          return /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            SpendRulesGridSkeleton,
            {
              columns: 3,
              ariaMessage: (0, import_i18n10.__)("Loading rewards...", "leat-crm")
            }
          );
        }
        if (error) {
          return /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(import_components5.Notice, { status: "error", isDismissible: false, children: error });
        }
        if (spendRules.length === 0) {
          let emptyMessage = attributes.emptyStateMessage;
          let emptyButtonText = attributes.emptyStateButtonTextNotEnrolled;
          if (previewState === "guest") {
            emptyMessage = attributes.messageGuest;
            emptyButtonText = attributes.emptyStateButtonTextGuest;
          } else if (previewState === "loggedInNotEnrolled") {
            emptyMessage = attributes.messageNotEnrolled;
            emptyButtonText = attributes.emptyStateButtonTextNotEnrolled;
          } else if (previewState === "enrolled") {
            return /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("div", { className: "leat-spend-rules-list__empty-state", children: /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(import_components5.Notice, { status: "info", isDismissible: false, children: attributes.emptyStateMessage }) });
          }
          return /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)("div", { className: "leat-spend-rules-list__empty-state", children: [
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(import_components5.Notice, { status: "info", isDismissible: false, children: emptyMessage }),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              button_default,
              {
                variant: "contained",
                className: "leat-button--small",
                disabled: true,
                title: (0, import_i18n10.__)("Preview only - button disabled in editor", "leat-crm"),
                style: {
                  ...buttonStyles,
                  marginTop: "16px"
                },
                children: emptyButtonText
              }
            )
          ] });
        }
        const showJoinButton = previewState === "loggedInNotEnrolled" && attributes.showRulesToNotEnrolled;
        return /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
          "div",
          {
            className: "leat-spend-rules-list__grid",
            style: {
              gridTemplateColumns: "repeat(3, 1fr)"
            },
            children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              EditorSpendRuleCard,
              {
                rule,
                showJoinButton,
                labelLevel: attributes.cardLabelLevel,
                buttonTextJoin: attributes.buttonTextJoin,
                buttonTextRedeem: attributes.buttonTextRedeem,
                buttonTextLocationOnly: attributes.buttonTextLocationOnly,
                buttonStyles,
                imageAspectRatio: attributes.imageAspectRatio,
                showProductPhoto: attributes.showProductPhoto
              },
              rule.id
            ))
          }
        );
      };
      return /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(import_jsx_runtime19.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(import_block_editor3.BlockControls, { group: "block", children: /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
          ItemCardToolbar,
          {
            labelLevel: attributes.cardLabelLevel,
            onChangeLabelLevel: (level) => setAttributes({ cardLabelLevel: level })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(import_block_editor3.InspectorControls, { group: "styles", children: [
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            CollapsiblePanelColorSettings,
            {
              title: (0, import_i18n10.__)("Button Colors", "leat-crm"),
              initialOpen: false,
              colorSettings: [
                {
                  value: attributes.buttonTextColor ?? "",
                  onChange: (color) => setAttributes({ buttonTextColor: color }),
                  label: (0, import_i18n10.__)("Button Text", "leat-crm")
                },
                {
                  value: attributes.buttonBackgroundColor ?? "",
                  onChange: (color) => setAttributes({ buttonBackgroundColor: color }),
                  label: (0, import_i18n10.__)("Button Background", "leat-crm")
                }
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            import_components5.__experimentalToolsPanel,
            {
              label: (0, import_i18n10.__)("Image", "leat-crm"),
              resetAll: () => {
                setAttributes({
                  imageAspectRatio: "1:1"
                });
              },
              children: /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
                import_components5.__experimentalToolsPanelItem,
                {
                  hasValue: () => attributes.imageAspectRatio !== "1:1",
                  label: (0, import_i18n10.__)("Aspect Ratio", "leat-crm"),
                  onDeselect: () => setAttributes({ imageAspectRatio: "1:1" }),
                  isShownByDefault: true,
                  children: /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
                    import_components5.SelectControl,
                    {
                      label: (0, import_i18n10.__)("Aspect Ratio", "leat-crm"),
                      value: attributes.imageAspectRatio,
                      options: [
                        { label: (0, import_i18n10.__)("Square (1:1)", "leat-crm"), value: "1:1" },
                        { label: (0, import_i18n10.__)("Landscape (4:3)", "leat-crm"), value: "4:3" },
                        { label: (0, import_i18n10.__)("Portrait (3:4)", "leat-crm"), value: "3:4" }
                      ],
                      onChange: (value) => setAttributes({
                        imageAspectRatio: value
                      }),
                      help: (0, import_i18n10.__)(
                        "Reward images are always cropped to fill the chosen ratio so the grid stays visually consistent.",
                        "leat-crm"
                      )
                    }
                  )
                }
              )
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(import_block_editor3.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            ItemCardPanel,
            {
              labelLevel: attributes.cardLabelLevel,
              onChangeLabelLevel: (level) => setAttributes({ cardLabelLevel: level })
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            ButtonTextPanel,
            {
              buttonTexts: {
                signIn: attributes.buttonTextSignIn,
                join: attributes.buttonTextJoin,
                redeem: attributes.buttonTextRedeem,
                insufficientCredits: attributes.messageInsufficientCredits,
                locationOnly: attributes.buttonTextLocationOnly
              },
              onChangeButtonTexts: (texts) => {
                const updates = {};
                if (texts.signIn !== void 0)
                  updates.buttonTextSignIn = texts.signIn;
                if (texts.join !== void 0) updates.buttonTextJoin = texts.join;
                if (texts.redeem !== void 0)
                  updates.buttonTextRedeem = texts.redeem;
                if (texts.insufficientCredits !== void 0)
                  updates.messageInsufficientCredits = texts.insufficientCredits;
                if (texts.locationOnly !== void 0)
                  updates.buttonTextLocationOnly = texts.locationOnly;
                setAttributes(updates);
              },
              availableButtons: [
                "signIn",
                "join",
                "redeem",
                "insufficientCredits",
                "locationOnly"
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(
            import_components5.PanelBody,
            {
              title: (0, import_i18n10.__)("Display Settings", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
                  import_components5.ToggleControl,
                  {
                    label: (0, import_i18n10.__)("Show Rewards to Non-Enrolled Users", "leat-crm"),
                    checked: attributes.showRulesToNotEnrolled,
                    onChange: (showRulesToNotEnrolled) => setAttributes({ showRulesToNotEnrolled }),
                    help: (0, import_i18n10.__)(
                      `Display available rewards to logged-in users who haven't joined the program yet, with a "Join Program" button on each reward`,
                      "leat"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
                  import_components5.ToggleControl,
                  {
                    label: (0, import_i18n10.__)(
                      "Show product photo for free/discounted product rewards",
                      "leat-crm"
                    ),
                    checked: attributes.showProductPhoto,
                    onChange: (showProductPhoto) => setAttributes({ showProductPhoto }),
                    help: (0, import_i18n10.__)(
                      "When a reward is a Free / Discounted Product and has no reward image set, fall back to the selected product's photo.",
                      "leat-crm"
                    )
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(import_components5.PanelBody, { title: (0, import_i18n10.__)("Messages", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Guest Message", "leat-crm"),
                value: attributes.messageGuest,
                onChange: (messageGuest) => setAttributes({ messageGuest }),
                help: (0, import_i18n10.__)(
                  "Message shown to guests who are not signed in",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Not Enrolled Message", "leat-crm"),
                value: attributes.messageNotEnrolled,
                onChange: (messageNotEnrolled) => setAttributes({ messageNotEnrolled }),
                help: (0, import_i18n10.__)(
                  "Message shown to logged-in users who haven't joined the program",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Success Message", "leat-crm"),
                value: attributes.messageRedeemSuccess,
                onChange: (messageRedeemSuccess) => setAttributes({ messageRedeemSuccess }),
                help: (0, import_i18n10.__)(
                  "Message shown after successful redemption. Use {{coupon}} to display the coupon code.",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Progress Meter Text", "leat-crm"),
                value: attributes.progressMeterText,
                onChange: (progressMeterText) => setAttributes({ progressMeterText }),
                help: (0, import_i18n10.__)(
                  "Text shown next to the progress percentage when a customer cannot yet redeem. Placeholders: {{remaining_credits}}, {{current_balance}}, {{required_credits}}, {{credits_currency}}.",
                  "leat-crm"
                )
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(import_components5.PanelBody, { title: (0, import_i18n10.__)("Empty State", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Empty State Message", "leat-crm"),
                value: attributes.emptyStateMessage,
                onChange: (emptyStateMessage) => setAttributes({ emptyStateMessage }),
                help: (0, import_i18n10.__)(
                  "Message shown when no rewards are available",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Guest Button Text", "leat-crm"),
                value: attributes.emptyStateButtonTextGuest,
                onChange: (emptyStateButtonTextGuest) => setAttributes({ emptyStateButtonTextGuest }),
                help: (0, import_i18n10.__)("Button text for guest users", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
              import_components5.TextControl,
              {
                label: (0, import_i18n10.__)("Not Enrolled Button Text", "leat-crm"),
                value: attributes.emptyStateButtonTextNotEnrolled,
                onChange: (emptyStateButtonTextNotEnrolled) => setAttributes({ emptyStateButtonTextNotEnrolled }),
                help: (0, import_i18n10.__)(
                  "Button text for logged-in users who haven't joined",
                  "leat-crm"
                )
              }
            )
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("div", { ...blockProps, children: renderPreview() })
      ] });
    },
    save: () => null
    // Dynamic block - rendered by PHP/React
  });
  var EditorSpendRuleCard = ({
    rule,
    showJoinButton = false,
    labelLevel = 4,
    buttonTextJoin,
    buttonTextRedeem,
    buttonTextLocationOnly,
    buttonStyles = {},
    imageAspectRatio = "1:1",
    showProductPhoto = false
  }) => {
    const labelValue = rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const creditCost = rule.creditCost.value;
    const descriptionValue = rule.description?.value;
    const description = descriptionValue ? typeof descriptionValue === "string" ? descriptionValue : getTranslatedText(descriptionValue) : null;
    const displayLabel = creditCost !== null ? replaceStrings(label, [
      {
        "{{credits}}": creditCost.toString(),
        "{{credits_currency}}": "points"
      }
    ]) : replaceStrings(label, [{ "{{credits_currency}}": "points" }]);
    const displayDescription = description ? replaceStrings(description, [
      {
        "{{credits}}": creditCost?.toString() || "0",
        "{{credits_currency}}": "points"
      }
    ]) : null;
    const LabelTag = `h${labelLevel}`;
    return /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(
      Item,
      {
        variant: "default",
        style: {
          "--leat-image-aspect-ratio": aspectRatioToCss(imageAspectRatio)
        },
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(ItemMedia, { children: (() => {
            const photoUrl = rule.image?.value || (showProductPhoto ? rule.productImage?.value : null);
            return photoUrl ? /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("img", { src: photoUrl, alt: (0, import_i18n10.__)("Reward image", "leat-crm") }) : /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } });
          })() }),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(ItemContent, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
            creditCost !== null && /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)("p", { className: "leat-spend-rule-card__cost", children: [
              creditCost,
              " points"
            ] }),
            displayDescription && /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(ItemDescription, { children: displayDescription })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(ItemActions, { children: rule.offlineOnly?.value === "on" ? /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            button_default,
            {
              renderAs: "span",
              variant: "contained",
              className: "leat-spend-rule-card__redeem-button leat-button--location",
              children: buttonTextLocationOnly
            }
          ) : showJoinButton ? /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            button_default,
            {
              variant: "contained",
              className: "leat-spend-rule-card__redeem-button leat-button--pill",
              disabled: true,
              title: (0, import_i18n10.__)(
                "Preview only - join functionality disabled in editor",
                "leat-crm"
              ),
              style: buttonStyles,
              children: buttonTextJoin
            }
          ) : /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
            button_default,
            {
              variant: "contained",
              className: "leat-spend-rule-card__redeem-button leat-button--pill",
              disabled: true,
              title: (0, import_i18n10.__)(
                "Preview only - redeem functionality disabled in editor",
                "leat-crm"
              ),
              style: buttonStyles,
              children: buttonTextRedeem
            }
          ) })
        ]
      }
    );
  };
})();
//# sourceMappingURL=index.js.map
