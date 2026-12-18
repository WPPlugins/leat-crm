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

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // package-external:@wordpress/block-editor
  var require_block_editor = __commonJS({
    "package-external:@wordpress/block-editor"(exports, module) {
      module.exports = window.wp.blockEditor;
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

  // package-external:@wordpress/blocks
  var require_blocks = __commonJS({
    "package-external:@wordpress/blocks"(exports, module) {
      module.exports = window.wp.blocks;
    }
  });

  // package-external:@wordpress/element
  var require_element = __commonJS({
    "package-external:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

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
  var ItemError = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("div", { className: clsx_default("leat-item__error", className), "data-slot": "item-error", children });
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

  // packages/giftcard-balance/build-module/index.mjs
  var import_block_editor3 = __toESM(require_block_editor(), 1);
  var import_blocks = __toESM(require_blocks(), 1);
  var import_components7 = __toESM(require_components(), 1);
  var import_element2 = __toESM(require_element(), 1);
  var import_i18n10 = __toESM(require_i18n(), 1);

  // blocks/giftcard-balance/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/giftcard-balance",
    version: "1.0.0",
    title: "Gift Card Balance",
    category: "leat",
    icon: "money-alt",
    description: "Let customers check the balance and expiry date of a gift card by entering its code",
    keywords: [
      "gift card",
      "giftcard",
      "balance",
      "check"
    ],
    textdomain: "leat-crm",
    editorScript: "leat-giftcard-balance",
    style: "leat-frontend-init",
    editorStyle: "leat-giftcard-balance",
    attributes: {
      title: {
        type: "string"
      },
      description: {
        type: "string"
      },
      cardLabelLevel: {
        type: "number",
        default: 4
      },
      inputLabel: {
        type: "string"
      },
      inputPlaceholder: {
        type: "string"
      },
      buttonText: {
        type: "string"
      },
      expiresLabel: {
        type: "string"
      },
      expiredMessage: {
        type: "string"
      },
      inactiveMessage: {
        type: "string"
      },
      buttonTextColor: {
        type: "string",
        description: "Button text color"
      },
      buttonBackgroundColor: {
        type: "string",
        description: "Button background color"
      }
    },
    supports: {
      anchor: true,
      html: false,
      align: [
        "wide",
        "full"
      ],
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
      root: ".wp-block-leat-giftcard-balance"
    }
  };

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

  // packages/giftcard-balance/build-module/balance-form.mjs
  var import_element = __toESM(require_element(), 1);
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);
  function buttonStyle(attributes) {
    const style = {};
    if (attributes.buttonTextColor) {
      style.color = attributes.buttonTextColor;
    }
    if (attributes.buttonBackgroundColor) {
      style.backgroundColor = attributes.buttonBackgroundColor;
    }
    return style;
  }
  var GiftBoxIcon = () => /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
    "svg",
    {
      viewBox: "0 0 44 44",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: 0.9,
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      focusable: "false",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("rect", { x: "6", y: "14", width: "32", height: "7", rx: "1.5" }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("path", { d: "M8.5 21v14.5A1.5 1.5 0 0 0 10 37h24a1.5 1.5 0 0 0 1.5-1.5V21" }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("path", { d: "M22 14v23" }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("path", { d: "M22 14c-1.6-3.6-4.6-6.5-7.2-6.5-1.6 0-2.6 1-2.6 2.4 0 2.6 4 4.1 9.8 4.1Z" }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("path", { d: "M22 14c1.6-3.6 4.6-6.5 7.2-6.5 1.6 0 2.6 1 2.6 2.4 0 2.6-4 4.1-9.8 4.1Z" })
      ]
    }
  );
  function Summary({
    attributes,
    result
  }) {
    if (!result) {
      return attributes.description ? /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemDescription, { children: attributes.description }) : null;
    }
    if (result.status === "inactive") {
      return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemDescription, { className: "leat-giftcard-balance__status", children: attributes.inactiveMessage });
    }
    if (result.status === "expired") {
      return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemDescription, { className: "leat-giftcard-balance__status", children: replaceStrings(attributes.expiredMessage, [
        { date: result.expires_at_formatted ?? "" }
      ]) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(import_jsx_runtime16.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemMeta, { className: "leat-giftcard-balance__amount", children: result.balance_formatted }),
      result.expires_at_formatted && /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(ItemDescription, { children: [
        attributes.expiresLabel,
        " ",
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("time", { dateTime: result.expires_at ?? void 0, children: result.expires_at_formatted })
      ] })
    ] });
  }
  function BalanceForm({
    attributes,
    code,
    onCodeChange,
    onSubmit,
    isLoading = false,
    error = null,
    result = null
  }) {
    const inputId = (0, import_element.useId)();
    const errorId = `${inputId}-error`;
    const LabelTag = `h${attributes.cardLabelLevel || 4}`;
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(Item, { variant: "default", className: "leat-giftcard-balance__card", children: [
      /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(GiftBoxIcon, {}) }),
      /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(ItemContent, { children: [
        attributes.title && /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemLabel, { as: LabelTag, children: attributes.title }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-giftcard-balance__summary", "aria-live": "polite", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(Summary, { attributes, result }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(
        "form",
        {
          className: "leat-giftcard-balance__form",
          onSubmit: (event) => {
            event.preventDefault();
            onSubmit();
          },
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("label", { className: "leat-giftcard-balance__sr-only", htmlFor: inputId, children: attributes.inputLabel }),
            /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)("div", { className: "leat-coupon-code leat-giftcard-balance__entry", children: [
              /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: "leat-coupon-code__code-section", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                "input",
                {
                  id: inputId,
                  className: "leat-coupon-code__value leat-giftcard-balance__input",
                  type: "text",
                  autoComplete: "off",
                  autoCapitalize: "characters",
                  spellCheck: false,
                  maxLength: 64,
                  placeholder: attributes.inputPlaceholder,
                  value: code,
                  onChange: (event) => onCodeChange(event.target.value),
                  "aria-invalid": error ? true : void 0,
                  "aria-describedby": error ? errorId : void 0
                }
              ) }),
              /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
                button_default,
                {
                  type: "submit",
                  variant: "contained",
                  disabled: isLoading || code.trim() === "",
                  "aria-busy": isLoading || void 0,
                  style: buttonStyle(attributes),
                  children: attributes.buttonText
                }
              )
            ] }),
            error && /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { id: errorId, role: "alert", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemError, { children: error }) })
          ]
        }
      )
    ] });
  }

  // packages/giftcard-balance/build-module/index.mjs
  var import_jsx_runtime17 = __toESM(require_jsx_runtime(), 1);
  var CollapsiblePanelColorSettings = import_block_editor3.PanelColorSettings;
  var SAMPLE_EXPIRY = {
    active: "2027-12-31T12:00:00+00:00",
    expired: "2025-12-31T12:00:00+00:00",
    inactive: "2027-12-31T12:00:00+00:00"
  };
  function sampleResult(state) {
    if (state === "form") {
      return null;
    }
    const expiresAt = SAMPLE_EXPIRY[state];
    return {
      status: state,
      balance_cents: 2500,
      balance_formatted: "\u20AC25.00",
      expires_at: expiresAt,
      expires_at_formatted: new Date(expiresAt).toLocaleDateString()
    };
  }
  var isRequiredText = (key) => window.leatGiftcardBalance?.requiredTexts.includes(key) ?? false;
  var defaultText = (key) => window.leatGiftcardBalance?.defaults[key] ?? "";
  function resolveTexts(attributes) {
    const resolved = { ...attributes };
    for (const key of Object.keys(
      window.leatGiftcardBalance?.defaults ?? {}
    )) {
      const value = attributes[key];
      if (value === void 0 || value.trim() === "" && isRequiredText(key)) {
        resolved[key] = defaultText(key);
      }
    }
    return resolved;
  }
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const blockProps = (0, import_block_editor3.useBlockProps)();
      const [preview, setPreview] = (0, import_element2.useState)("active");
      const isConnected = window.leatGiftcardBalance?.connected ?? true;
      const text = (key, label, help) => /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
        import_components7.TextControl,
        {
          label,
          help,
          value: attributes[key] ?? defaultText(key),
          placeholder: isRequiredText(key) ? defaultText(key) : void 0,
          onChange: (value) => setAttributes({ [key]: value }),
          __nextHasNoMarginBottom: true
        }
      );
      return /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(import_jsx_runtime17.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(import_block_editor3.BlockControls, { children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
          ItemCardToolbar,
          {
            labelLevel: attributes.cardLabelLevel,
            onChangeLabelLevel: (level) => setAttributes({ cardLabelLevel: level })
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(import_block_editor3.InspectorControls, { group: "styles", children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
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
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(import_block_editor3.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(import_components7.PanelBody, { title: (0, import_i18n10.__)("Preview", "leat-crm"), initialOpen: true, children: /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
            import_components7.SelectControl,
            {
              label: (0, import_i18n10.__)("Show", "leat-crm"),
              value: preview,
              options: [
                { label: (0, import_i18n10.__)("Form only", "leat-crm"), value: "form" },
                { label: (0, import_i18n10.__)("Active gift card", "leat-crm"), value: "active" },
                {
                  label: (0, import_i18n10.__)("Expired gift card", "leat-crm"),
                  value: "expired"
                },
                {
                  label: (0, import_i18n10.__)("Inactive gift card", "leat-crm"),
                  value: "inactive"
                }
              ],
              onChange: (value) => setPreview(value),
              __nextHasNoMarginBottom: true
            }
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(import_components7.PanelBody, { title: (0, import_i18n10.__)("Form Text", "leat-crm"), initialOpen: false, children: [
            text("title", (0, import_i18n10.__)("Title", "leat-crm")),
            text(
              "description",
              (0, import_i18n10.__)("Intro text", "leat-crm"),
              (0, import_i18n10.__)("Shown under the title until a code is checked.", "leat-crm")
            ),
            text(
              "inputLabel",
              (0, import_i18n10.__)("Code field label", "leat-crm"),
              (0, import_i18n10.__)("Read out by screen readers.", "leat-crm")
            ),
            text("inputPlaceholder", (0, import_i18n10.__)("Code field placeholder", "leat-crm")),
            text("buttonText", (0, import_i18n10.__)("Button text", "leat-crm"))
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(import_components7.PanelBody, { title: (0, import_i18n10.__)("Result Text", "leat-crm"), initialOpen: false, children: [
            text("expiresLabel", (0, import_i18n10.__)("Expiry date label", "leat-crm")),
            text(
              "expiredMessage",
              (0, import_i18n10.__)("Expired message", "leat-crm"),
              (0, import_i18n10.__)("{{ date }} is replaced with the expiry date.", "leat-crm")
            ),
            text("inactiveMessage", (0, import_i18n10.__)("Inactive message", "leat-crm"))
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { ...blockProps, children: [
          !isConnected && /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(import_components7.Notice, { status: "warning", isDismissible: false, children: (0, import_i18n10.__)(
            "Connect your store to Leat in the Leat settings. Until then this block is hidden from customers.",
            "leat-crm"
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
            BalanceForm,
            {
              attributes: resolveTexts(attributes),
              code: preview === "form" ? "" : "ABC123XYZ",
              onCodeChange: () => {
              },
              onSubmit: () => {
              },
              result: sampleResult(preview)
            }
          )
        ] })
      ] });
    },
    save: () => null
    // Dynamic block
  });
})();
//# sourceMappingURL=index.js.map
