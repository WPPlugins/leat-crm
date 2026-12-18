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

  // package-external:@wordpress/data
  var require_data = __commonJS({
    "package-external:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // vendor-external:react
  var require_react = __commonJS({
    "vendor-external:react"(exports, module) {
      module.exports = window.React;
    }
  });

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/referral-rewards/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/referral-rewards/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/referral-rewards",
    title: "Referral Rewards",
    category: "leat",
    icon: "share",
    description: "Display referral program rewards and sharing options",
    keywords: ["loyalty", "referral", "rewards", "share"],
    textdomain: "leat-crm",
    attributes: {
      friendHeading: {
        type: "string",
        default: "Your friend gets"
      },
      friendValue: {
        type: "string",
        default: "75 points"
      },
      friendDescription: {
        type: "string",
        default: "Complete your first purchase to receive 75 points"
      },
      yourHeading: {
        type: "string",
        default: "You get"
      },
      yourValue: {
        type: "string",
        default: "25% discount"
      },
      yourDescription: {
        type: "string",
        default: "Receive a 25% discount when your friends make their first purchase"
      },
      referralLinkLabel: {
        type: "string",
        default: "Your referral link"
      },
      buttonText: {
        type: "string",
        default: "Share with friends"
      },
      buttonTextJoin: {
        type: "string",
        default: "Join Program"
      },
      buttonTextSignIn: {
        type: "string",
        default: "Sign In"
      },
      shareMessage: {
        type: "string",
        default: "Check out this loyalty program!"
      },
      cardLabelLevel: {
        type: "number",
        default: 4
      },
      buttonTextColor: {
        type: "string"
      },
      buttonBackgroundColor: {
        type: "string"
      }
    },
    supports: {
      anchor: true,
      html: false,
      align: ["wide", "full"],
      color: {
        text: true,
        background: true,
        gradients: true,
        link: false,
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
        margin: true,
        padding: true
      }
    },
    selectors: {
      root: ".wp-block-leat-referral-rewards"
    },
    editorScript: "leat-referral-rewards",
    style: "leat-frontend-init",
    editorStyle: "leat-referral-rewards"
  };

  // packages/referral-rewards/build-module/index.mjs
  var import_block_editor = __toESM(require_block_editor(), 1);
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
  var import_react = __toESM(require_react(), 1);
  function setRef(ref, value) {
    if (typeof ref === "function") {
      ref(value);
    } else if (ref) {
      ref.current = value;
    }
  }
  function isValidElementWithRef(element) {
    if (!element) return false;
    if (!(0, import_react.isValidElement)(element)) return false;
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
  var import_react2 = __toESM(require_react(), 1);
  var _React = __spreadValues({}, React);
  var useReactId = _React.useId;
  var useReactDeferredValue = _React.useDeferredValue;
  var useReactInsertionEffect = _React.useInsertionEffect;
  var useSafeLayoutEffect = canUseDOM ? import_react2.useLayoutEffect : import_react2.useEffect;
  function useEvent(callback) {
    const ref = (0, import_react2.useRef)(() => {
      throw new Error("Cannot call an event handler while rendering.");
    });
    if (useReactInsertionEffect) {
      useReactInsertionEffect(() => {
        ref.current = callback;
      });
    } else {
      ref.current = callback;
    }
    return (0, import_react2.useCallback)((...args) => {
      var _a;
      return (_a = ref.current) == null ? void 0 : _a.call(ref, ...args);
    }, []);
  }
  function useMergeRefs(...refs) {
    return (0, import_react2.useMemo)(() => {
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
    const [tagName, setTagName] = (0, import_react2.useState)(() => stringOrUndefined(type));
    useSafeLayoutEffect(() => {
      const element = refOrElement && "current" in refOrElement ? refOrElement.current : refOrElement;
      setTagName((element == null ? void 0 : element.tagName.toLowerCase()) || stringOrUndefined(type));
    }, [refOrElement, type]);
    return tagName;
  }
  function useMetadataProps(props, key, value) {
    const parent = props.onLoadedMetadataCapture;
    const onLoadedMetadataCapture = (0, import_react2.useMemo)(() => {
      return Object.assign(() => {
      }, __spreadProps(__spreadValues({}, parent), { [key]: value }));
    }, [parent, key, value]);
    return [parent == null ? void 0 : parent[key], { onLoadedMetadataCapture }];
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/VOQWLFSQ.js
  var React2 = __toESM(require_react(), 1);
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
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
      element = /* @__PURE__ */ (0, import_jsx_runtime.jsx)(Type, __spreadValues({}, rest));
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
  var import_react3 = __toESM(require_react(), 1);
  var FocusableContext = (0, import_react3.createContext)(true);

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
  var import_react4 = __toESM(require_react(), 1);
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
      const ref = (0, import_react4.useRef)(null);
      (0, import_react4.useEffect)(() => {
        if (!focusable) return;
        if (hasInstalledGlobalEventListeners) return;
        addGlobalEventListener("mousedown", onGlobalMouseDown, true);
        addGlobalEventListener("keydown", onGlobalKeyDown, true);
        hasInstalledGlobalEventListeners = true;
      }, [focusable]);
      if (isSafariBrowser) {
        (0, import_react4.useEffect)(() => {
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
      const [focusVisible, setFocusVisible] = (0, import_react4.useState)(false);
      (0, import_react4.useEffect)(() => {
        if (!focusable) return;
        if (trulyDisabled && focusVisible) {
          setFocusVisible(false);
        }
      }, [focusable, trulyDisabled, focusVisible]);
      (0, import_react4.useEffect)(() => {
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
      const autoFocusOnShow = (0, import_react4.useContext)(FocusableContext);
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
      const style = (0, import_react4.useMemo)(() => {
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
  var import_react5 = __toESM(require_react(), 1);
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
      const ref = (0, import_react5.useRef)(null);
      const [isNativeButton, setIsNativeButton] = (0, import_react5.useState)(false);
      (0, import_react5.useEffect)(() => {
        if (!ref.current) return;
        setIsNativeButton(isButton(ref.current));
      }, []);
      const [active, setActive] = (0, import_react5.useState)(false);
      const activeRef = (0, import_react5.useRef)(false);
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
  var import_react6 = __toESM(require_react(), 1);
  var TagName3 = "button";
  var useButton = createHook(
    function useButton2(props) {
      const ref = (0, import_react6.useRef)(null);
      const tagName = useTagName(ref, TagName3);
      const [isNativeButton, setIsNativeButton] = (0, import_react6.useState)(
        () => !!tagName && isButton({ tagName, type: props.type })
      );
      (0, import_react6.useEffect)(() => {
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

  // packages/block-components/src/button/index.tsx
  var import_react8 = __toESM(require_react(), 1);
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  var Button3 = (0, import_react8.forwardRef)(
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
      const buttonChildren = removeTextWrap ? props.children : /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "leat-block-components-button__text", children: props.children });
      if (renderAs === "span") {
        return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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
        return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
          Button,
          {
            render: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
              "a",
              {
                ref,
                href: props.href,
                target: props.target,
                rel: props.rel,
                children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "leat-block-components-button__text", children })
              }
            ),
            className: buttonClassName,
            ...rest
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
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

  // packages/referral-rewards/build-module/index.mjs
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
  var CollapsiblePanelColorSettings = import_block_editor.PanelColorSettings;
  var StarIcon = () => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
    "svg",
    {
      width: "40",
      height: "40",
      viewBox: "0 0 40 40",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "1.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("path", { d: "M19.2083 3.825C19.2814 3.67743 19.3942 3.55322 19.5341 3.46638C19.674 3.37953 19.8353 3.33351 20 3.33351C20.1647 3.33351 20.326 3.37953 20.4659 3.46638C20.6058 3.55322 20.7186 3.67743 20.7917 3.825L24.6417 11.6233C24.8953 12.1366 25.2697 12.5807 25.7327 12.9174C26.1957 13.2542 26.7335 13.4735 27.3 13.5567L35.91 14.8167C36.0731 14.8403 36.2264 14.9091 36.3525 15.0153C36.4786 15.1215 36.5724 15.2609 36.6234 15.4177C36.6743 15.5744 36.6805 15.7423 36.641 15.9024C36.6015 16.0624 36.518 16.2083 36.4 16.3233L30.1733 22.3867C29.7627 22.7868 29.4555 23.2808 29.2781 23.826C29.1007 24.3713 29.0584 24.9515 29.155 25.5167L30.625 34.0833C30.6538 34.2464 30.6362 34.4143 30.5742 34.5678C30.5121 34.7213 30.4082 34.8543 30.2742 34.9517C30.1403 35.049 29.9816 35.1067 29.8164 35.1182C29.6513 35.1297 29.4862 35.0945 29.34 35.0167L21.6433 30.97C21.1362 30.7037 20.572 30.5646 19.9992 30.5646C19.4264 30.5646 18.8621 30.7037 18.355 30.97L10.66 35.0167C10.5139 35.094 10.349 35.1288 10.1841 35.1171C10.0192 35.1054 9.86086 35.0476 9.72716 34.9504C9.59345 34.8531 9.48972 34.7203 9.42776 34.567C9.3658 34.4138 9.3481 34.2462 9.37667 34.0833L10.845 25.5183C10.942 24.9529 10.9 24.3723 10.7226 23.8267C10.5452 23.2812 10.2377 22.7869 9.82667 22.3867L3.6 16.325C3.48099 16.2101 3.39666 16.064 3.3566 15.9035C3.31655 15.7429 3.32239 15.5744 3.37346 15.417C3.42453 15.2596 3.51878 15.1197 3.64546 15.0133C3.77214 14.9069 3.92617 14.8382 4.09 14.815L12.6983 13.5567C13.2654 13.4742 13.804 13.2551 14.2676 12.9183C14.7313 12.5815 15.1062 12.1371 15.36 11.6233L19.2083 3.825Z" })
    }
  );
  var TagIcon = () => /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
    "svg",
    {
      width: "40",
      height: "40",
      viewBox: "0 0 40 40",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "1.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("path", { d: "M20.9767 4.31C20.3517 3.68484 19.504 3.33352 18.62 3.33333H6.66667C5.78261 3.33333 4.93477 3.68452 4.30964 4.30964C3.68452 4.93477 3.33333 5.78261 3.33333 6.66667V18.62C3.33352 19.504 3.68484 20.3517 4.31 20.9767L18.8167 35.4833C19.5742 36.2361 20.5987 36.6586 21.6667 36.6586C22.7346 36.6586 23.7591 36.2361 24.5167 35.4833L35.4833 24.5167C36.2361 23.7591 36.6586 22.7346 36.6586 21.6667C36.6586 20.5987 36.2361 19.5742 35.4833 18.8167L20.9767 4.31Z" }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("path", { d: "M13.1667 14.6667C13.9951 14.6667 14.6667 13.9951 14.6667 13.1667C14.6667 12.3382 13.9951 11.6667 13.1667 11.6667C12.3382 11.6667 11.6667 12.3382 11.6667 13.1667C11.6667 13.9951 12.3382 14.6667 13.1667 14.6667Z" })
      ]
    }
  );
  var CopyIcon = () => /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
    "svg",
    {
      width: "16",
      height: "16",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("rect", { width: "14", height: "14", x: "8", y: "8", rx: "2", ry: "2" }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("path", { d: "M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" })
      ]
    }
  );
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const previewState = useLoyaltyPreviewState();
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: "leat-referral-rewards"
      });
      const LabelTag = `h${attributes.cardLabelLevel}`;
      const buttonStyles = {};
      if (attributes.buttonTextColor) {
        buttonStyles.color = attributes.buttonTextColor;
      }
      if (attributes.buttonBackgroundColor) {
        buttonStyles.backgroundColor = attributes.buttonBackgroundColor;
      }
      const showEnrolled = previewState === "enrolled";
      const showJoin = previewState === "loggedInNotEnrolled";
      const showSignIn = previewState === "guest";
      const renderBenefit = (icon, heading, value, description) => /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "leat-referral-rewards__benefit", children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "leat-referral-rewards__benefit-icon", children: icon }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "leat-referral-rewards__benefit-content", children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(LabelTag, { className: "leat-referral-rewards__benefit-heading", children: [
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "leat-referral-rewards__benefit-heading-label", children: heading }),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "leat-referral-rewards__benefit-heading-value", children: value })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "leat-referral-rewards__benefit-description", children: description })
        ] })
      ] });
      return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(import_jsx_runtime3.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(import_block_editor.InspectorControls, { group: "styles", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
          CollapsiblePanelColorSettings,
          {
            title: (0, import_i18n.__)("Button Colors", "leat-crm"),
            initialOpen: false,
            colorSettings: [
              {
                value: attributes.buttonTextColor ?? "",
                onChange: (color) => setAttributes({ buttonTextColor: color }),
                label: (0, import_i18n.__)("Button Text", "leat-crm")
              },
              {
                value: attributes.buttonBackgroundColor ?? "",
                onChange: (color) => setAttributes({ buttonBackgroundColor: color }),
                label: (0, import_i18n.__)("Button Background", "leat-crm")
              }
            ]
          }
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(import_block_editor.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("Friend Benefit", "leat-crm"),
              initialOpen: true,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Heading", "leat-crm"),
                    value: attributes.friendHeading,
                    onChange: (friendHeading) => setAttributes({ friendHeading })
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Value", "leat-crm"),
                    value: attributes.friendValue,
                    onChange: (friendValue) => setAttributes({ friendValue }),
                    help: (0, import_i18n.__)('e.g. "75 points"', "leat-crm")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Description", "leat-crm"),
                    value: attributes.friendDescription,
                    onChange: (friendDescription) => setAttributes({ friendDescription })
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Your Benefit", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Heading", "leat-crm"),
                value: attributes.yourHeading,
                onChange: (yourHeading) => setAttributes({ yourHeading })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Value", "leat-crm"),
                value: attributes.yourValue,
                onChange: (yourValue) => setAttributes({ yourValue }),
                help: (0, import_i18n.__)('e.g. "25% discount"', "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Description", "leat-crm"),
                value: attributes.yourDescription,
                onChange: (yourDescription) => setAttributes({ yourDescription })
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("Share Section", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Referral Link Label", "leat-crm"),
                    value: attributes.referralLinkLabel,
                    onChange: (referralLinkLabel) => setAttributes({ referralLinkLabel })
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Share Button Text", "leat-crm"),
                    value: attributes.buttonText,
                    onChange: (buttonText) => setAttributes({ buttonText })
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Share Message", "leat-crm"),
                    value: attributes.shareMessage,
                    onChange: (shareMessage) => setAttributes({ shareMessage }),
                    help: (0, import_i18n.__)(
                      "Message that will be shared via social platforms",
                      "leat-crm"
                    )
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("CTA Fallbacks", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Join Button Text", "leat-crm"),
                    value: attributes.buttonTextJoin,
                    onChange: (buttonTextJoin) => setAttributes({ buttonTextJoin }),
                    help: (0, import_i18n.__)(
                      "Shown to logged-in users who are not enrolled",
                      "leat-crm"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Sign In Button Text", "leat-crm"),
                    value: attributes.buttonTextSignIn,
                    onChange: (buttonTextSignIn) => setAttributes({ buttonTextSignIn }),
                    help: (0, import_i18n.__)("Shown to guests", "leat-crm")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(import_components.Notice, { status: "info", isDismissible: false, children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { style: { margin: 0, fontSize: "12px" }, children: (0, import_i18n.__)(
                  "Use the Loyalty Preview sidebar to switch between user states.",
                  "leat-crm"
                ) }) })
              ]
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { ...blockProps, children: [
          /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "leat-referral-rewards__benefits", children: [
            renderBenefit(
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(StarIcon, {}),
              attributes.friendHeading,
              attributes.friendValue,
              attributes.friendDescription
            ),
            renderBenefit(
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(TagIcon, {}),
              attributes.yourHeading,
              attributes.yourValue,
              attributes.yourDescription
            )
          ] }),
          showEnrolled ? /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "leat-referral-rewards__panel", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "leat-referral-rewards__panel-row", children: [
            /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("div", { className: "leat-referral-rewards__link-info", children: [
              /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "leat-referral-rewards__link-label", children: attributes.referralLinkLabel }),
              /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("span", { className: "leat-referral-rewards__link-value", children: [
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "leat-referral-rewards__link-text", children: "https://example.com/?ref=ABC123" }),
                /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("span", { className: "leat-referral-rewards__link-icon", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(CopyIcon, {}) })
              ] })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-referral-rewards__pill leat-referral-rewards__share-toggle leat-button--pill",
                disabled: true,
                style: buttonStyles,
                children: attributes.buttonText
              }
            )
          ] }) }) : /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className: "leat-referral-rewards__cta", children: /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
            button_default,
            {
              type: "button",
              variant: "contained",
              className: "leat-referral-rewards__pill leat-button--pill",
              disabled: true,
              style: buttonStyles,
              children: showSignIn ? attributes.buttonTextSignIn : showJoin ? attributes.buttonTextJoin : attributes.buttonText
            }
          ) })
        ] })
      ] });
    },
    save: () => null
  });
})();
//# sourceMappingURL=index.js.map
