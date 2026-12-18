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

  // vendor-external:react
  var require_react = __commonJS({
    "vendor-external:react"(exports, module) {
      module.exports = window.React;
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

  // vendor-external:react-dom
  var require_react_dom = __commonJS({
    "vendor-external:react-dom"(exports, module) {
      module.exports = window.ReactDOM;
    }
  });

  // package-external:@wordpress/components
  var require_components = __commonJS({
    "package-external:@wordpress/components"(exports, module) {
      module.exports = window.wp.components;
    }
  });

  // package-external:@wordpress/block-editor
  var require_block_editor = __commonJS({
    "package-external:@wordpress/block-editor"(exports, module) {
      module.exports = window.wp.blockEditor;
    }
  });

  // packages/spend-rules-checkout/src/view.tsx
  var import_react19 = __toESM(require_react(), 1);
  var import_element = __toESM(require_element(), 1);

  // packages/spend-rules-checkout/src/spend-rules-manager.tsx
  var import_api_fetch5 = __toESM(require_api_fetch(), 1);
  var import_data8 = __toESM(require_data(), 1);
  var import_i18n14 = __toESM(require_i18n(), 1);
  var import_react18 = __toESM(require_react(), 1);

  // packages/block-components/src/auth/use-auth-modal.ts
  var import_data2 = __toESM(require_data(), 1);

  // packages/block-components/src/auth/auth-store.ts
  var import_data = __toESM(require_data(), 1);

  // packages/block-components/src/auth/auth-state-machine.ts
  var import_i18n = __toESM(require_i18n(), 1);
  function initialStageForIntent(intent, status, hasPrefillEmail = false, signupAllowed = true) {
    if (intent === "join") return "joinExisting";
    if (intent === "signup")
      return hasPrefillEmail && signupAllowed ? "createAccount" : "emailEntry";
    if (intent === "auto" && status === "loggedInNotEnrolled")
      return "joinExisting";
    return "emailEntry";
  }

  // packages/block-components/src/auth/auth-utils.ts
  var import_api_fetch = __toESM(require_api_fetch(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  function isSignupAllowed() {
    return window.leat?.allow_signup_from_modal !== "off";
  }

  // packages/block-components/src/auth/auth-store.ts
  var AUTH_STORE_NAME = "leat/auth";
  var DEFAULT_STATE = {
    isOpen: false,
    intent: "auto",
    stage: "emailEntry",
    email: "",
    prefillFirstName: "",
    prefillLastName: "",
    error: null,
    isSubmitting: false,
    canFlipToSignup: false,
    copy: {}
  };
  function reducer(state = DEFAULT_STATE, action) {
    switch (action.type) {
      case "OPEN":
        return {
          ...DEFAULT_STATE,
          isOpen: true,
          intent: action.opts.intent,
          stage: action.initialStage,
          email: action.opts.prefillEmail ?? "",
          copy: action.opts.copy ?? {}
        };
      case "CLOSE":
        return { ...state, isOpen: false };
      case "NOOP":
        return state;
      case "SET_STAGE":
        return {
          ...state,
          stage: action.stage,
          canFlipToSignup: action.stage === "emailEntry" ? state.canFlipToSignup : false
        };
      case "SET_EMAIL":
        return { ...state, email: action.email };
      case "SET_ERROR":
        return { ...state, error: action.error };
      case "SET_SUBMITTING":
        return { ...state, isSubmitting: action.isSubmitting };
      case "SET_CAN_FLIP_TO_SIGNUP":
        return { ...state, canFlipToSignup: action.can };
      case "SET_PREFILL_NAMES":
        return {
          ...state,
          prefillFirstName: action.first,
          prefillLastName: action.last
        };
      default:
        return state;
    }
  }
  function getEnrollmentStatus() {
    if (window.leat?.loggedIn !== "1") return "guest";
    if (window.leatEnrollmentData?.status === "enrolled") return "enrolled";
    return "loggedInNotEnrolled";
  }
  var actions = {
    openModal(opts) {
      const status = getEnrollmentStatus();
      if (status === "enrolled") {
        return { type: "NOOP" };
      }
      return {
        type: "OPEN",
        opts,
        initialStage: initialStageForIntent(
          opts.intent,
          status,
          Boolean(opts.prefillEmail?.trim()),
          isSignupAllowed()
        )
      };
    },
    closeModal() {
      return { type: "CLOSE" };
    },
    setStage(stage) {
      return { type: "SET_STAGE", stage };
    },
    setEmail(email) {
      return { type: "SET_EMAIL", email };
    },
    setError(error) {
      return { type: "SET_ERROR", error };
    },
    setSubmitting(isSubmitting) {
      return { type: "SET_SUBMITTING", isSubmitting };
    },
    setCanFlipToSignup(can) {
      return { type: "SET_CAN_FLIP_TO_SIGNUP", can };
    },
    setPrefillNames(first, last) {
      return { type: "SET_PREFILL_NAMES", first, last };
    }
  };
  var selectors = {
    isOpen: (state) => state.isOpen,
    getIntent: (state) => state.intent,
    getStage: (state) => state.stage,
    getEmail: (state) => state.email,
    getError: (state) => state.error,
    isSubmitting: (state) => state.isSubmitting,
    getCopy: (state) => state.copy,
    getPrefillFirstName: (state) => state.prefillFirstName,
    getPrefillLastName: (state) => state.prefillLastName,
    getCanFlipToSignup: (state) => state.canFlipToSignup
  };
  var storeConfig = { reducer, actions, selectors };
  var authStore = (0, import_data.createReduxStore)(
    AUTH_STORE_NAME,
    storeConfig
  );
  if (!(0, import_data.select)(authStore)) {
    (0, import_data.register)(authStore);
  }

  // packages/block-components/src/auth/use-auth-modal.ts
  function openAuthModal(opts) {
    (0, import_data2.dispatch)(authStore).openModal(opts);
  }

  // packages/shared/src/queries/client.ts
  var import_api_fetch2 = __toESM(require_api_fetch(), 1);
  var currentNonce = "";
  var currentTimestamp = 0;
  try {
    const storedNonceValue = window.localStorage.getItem("cpops:storeApiNonce");
    const parsedNonce = storedNonceValue ? JSON.parse(storedNonceValue) : null;
    currentNonce = parsedNonce?.nonce ?? "";
    currentTimestamp = parsedNonce?.timestamp ?? 0;
  } catch {
  }
  function isStoreApiRequest(options) {
    const url = options.url ?? options.path;
    if (!url) {
      return false;
    }
    if (options.method === "GET") {
      return false;
    }
    return /wc\/store\/v1\//.exec(url) !== null;
  }
  function setNonce(headers) {
    let nonce = null;
    let timestamp = null;
    if (headers instanceof Headers) {
      nonce = headers.get("Nonce");
      timestamp = headers.get("Nonce-Timestamp");
    } else if (typeof headers === "object" && headers !== null) {
      nonce = headers.Nonce;
      timestamp = headers["Nonce-Timestamp"];
    }
    if (nonce) {
      updateNonce(nonce, timestamp);
    }
  }
  function updateNonce(nonce, timestamp) {
    if (nonce === currentNonce) {
      return;
    }
    if (currentTimestamp && timestamp && Number(timestamp) < currentTimestamp) {
      return;
    }
    currentNonce = nonce;
    currentTimestamp = Number(timestamp) ?? Date.now() / 1e3;
    window.localStorage.setItem(
      "cpops:storeApiNonce",
      JSON.stringify({
        nonce: currentNonce,
        timestamp: currentTimestamp
      })
    );
  }
  function appendNonceHeader(request2) {
    const headers = request2.headers ?? {};
    request2.headers = {
      ...headers,
      Nonce: currentNonce
    };
    return request2;
  }
  var wcStoreApiNonceMiddleware = (options, next) => {
    if (isStoreApiRequest(options)) {
      const modifiedOptions = appendNonceHeader(options);
      if (Array.isArray(modifiedOptions?.data?.requests)) {
        modifiedOptions.data.requests = modifiedOptions.data.requests.map(appendNonceHeader);
      }
      return next(modifiedOptions);
    }
    return next(options);
  };
  var nonceResponseMiddleware = (options, next) => {
    const originalParse = options.parse ?? true;
    options.parse = false;
    const result = next(options);
    return result.then(async (response) => {
      if (response instanceof Response) {
        setNonce(response.headers);
        if (!response.ok) {
          const contentType = response.headers.get("content-type");
          let errorData;
          if (contentType?.includes("application/json")) {
            errorData = await response.json();
          } else {
            errorData = await response.text();
          }
          throw errorData;
        }
        if (originalParse) {
          const contentType = response.headers.get("content-type");
          const contentLength = response.headers.get("content-length");
          if (contentLength === "0" || contentLength === null) {
            const clonedResponse = response.clone();
            const text = await clonedResponse.text();
            if (!text || text.trim() === "") {
              return null;
            }
          }
          if (contentType?.includes("application/json")) {
            return response.json();
          }
          return response.text();
        }
        return response;
      }
      return response;
    }).catch(async (error) => {
      if (error && typeof error === "object") {
        if ("headers" in error && error.headers instanceof Headers) {
          setNonce(error.headers);
        }
      }
      throw error;
    });
  };
  var logMiddleware = (options, next) => {
    const start = Date.now();
    const result = next(options);
    result.then(() => {
      console.info(
        `[api: ${options.method}] ${options.path} ${Date.now() - start}ms`
      );
    }).catch((e) => {
      console.error(
        `[api: ${options.method}] ${options.path} ${Date.now() - start}ms`,
        e
      );
    });
    return result;
  };
  import_api_fetch2.default.use(nonceResponseMiddleware);
  import_api_fetch2.default.use(wcStoreApiNonceMiddleware);
  import_api_fetch2.default.use(logMiddleware);
  if (window.leat?.nonce) {
    import_api_fetch2.default.use(import_api_fetch2.default.createNonceMiddleware(window.leat.nonce));
  } else {
    console.warn(
      "Leat: No REST nonce found. Authenticated leat/v1 requests may fail."
    );
  }
  import_api_fetch2.default.setNonce = setNonce;
  if (window.leat?.wc_store_api_nonce) {
    updateNonce(
      window.leat.wc_store_api_nonce,
      window.leat.wc_store_api_nonce_timestamp?.toString()
    );
  } else {
    console.warn(
      "Leat: No Store API nonce found. Authenticated requests may fail."
    );
  }
  async function request(path, data, options, method = "GET") {
    return (0, import_api_fetch2.default)({ path, method, data, ...options }).then((data2) => {
      return {
        data: data2,
        error: null
      };
    }).catch(async (e) => {
      if (e instanceof Response) {
        try {
          const errorData = await e.json();
          return {
            data: null,
            error: {
              status: errorData?.data?.status ?? e.status ?? 500,
              statusText: errorData?.code ?? "unknown",
              data: errorData?.message ?? "Unknown error occurred"
            }
          };
        } catch (jsonError) {
          return {
            data: null,
            error: {
              status: e.status ?? 500,
              statusText: e.statusText ?? "unknown",
              data: e.statusText ?? "Unknown error occurred"
            }
          };
        }
      }
      const err = e;
      const unknownErr = e;
      const status = err?.data?.status ?? unknownErr?.status ?? 500;
      const statusText = err?.code ?? unknownErr?.code ?? "unknown";
      const errorMessage = err?.message ?? unknownErr?.message ?? "Unknown error occurred";
      return {
        data: null,
        error: {
          status,
          statusText,
          data: errorMessage
        }
      };
    });
  }
  var api = {
    get: (path, options) => {
      return request(path, void 0, options, "GET");
    },
    post: (path, data, options) => {
      return request(path, data, options, "POST");
    },
    put: (path, data, options) => {
      return request(path, data, options, "PUT");
    },
    delete: (path, options) => {
      return request(path, void 0, options, "DELETE");
    }
  };

  // packages/shared/src/queries/errors.ts
  var LeatApiError = class extends Error {
    status;
    statusText;
    data;
    message;
    constructor(status, statusText, data) {
      super(`LeatApiError: ${statusText}`);
      this.status = status;
      this.statusText = statusText;
      this.data = data;
      this.message = data;
    }
  };

  // packages/shared/src/queries/leat/queries.ts
  async function joinProgram(userId) {
    const { data, error } = await api.post("/leat/v1/join-program?g", {
      userId
    });
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async function customApplyCoupon(couponCode, productId, options = {}) {
    const { data, error } = await api.post(
      "/leat/v1/apply-coupon",
      {
        couponCode,
        ...productId !== void 0 ? { productId } : {},
        ...options.replaceCoupons ? { replaceCoupons: true } : {}
      }
    );
    if (error || !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No cart data returned");
    }
    return data;
  }

  // packages/shared/src/queries/wc-store-api/queries.ts
  var baseUrl = "/wc/store/v1";
  async function getCart() {
    try {
      const { data, error } = await api.get(`${baseUrl}/cart`);
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      if (!data) {
        throw new LeatApiError(400, "Bad Request", "No data returned from API");
      }
      return data;
    } catch (error) {
      console.error("Store API error getting cart:", error);
      throw error;
    }
  }
  async function removeCoupon(code) {
    try {
      const { error } = await api.delete(`${baseUrl}/cart/coupons/${code}`);
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      return true;
    } catch (error) {
      console.error("Store API error removing coupon:", error);
      throw error;
    }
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

  // packages/block-components/src/cart-integration/use-cart-integration.ts
  var import_react9 = __toESM(require_react(), 1);
  var import_data3 = __toESM(require_data(), 1);
  var syncWooCommerceCart = (cart) => {
    try {
      const cartStoreKey = window.wc?.wcBlocksData?.CART_STORE_KEY;
      if (cartStoreKey) {
        window.wp?.data?.dispatch?.(cartStoreKey)?.invalidateResolutionForStore?.();
      }
    } catch {
    }
    try {
      if (cart && (0, import_data3.select)("leat/cart")) {
        (0, import_data3.dispatch)("leat/cart").setCart?.(cart);
      }
    } catch {
    }
    try {
      const jq = window.jQuery;
      jq?.(document.body).trigger("wc_fragment_refresh");
    } catch {
    }
  };

  // packages/block-components/src/cart-integration/cart-result-body.tsx
  var import_i18n3 = __toESM(require_i18n(), 1);
  var import_react10 = __toESM(require_react(), 1);
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/cart-integration/product-choice-picker.tsx
  var import_i18n4 = __toESM(require_i18n(), 1);
  var import_react11 = __toESM(require_react(), 1);
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
  var ProductChoicePicker = ({
    choices,
    value,
    onChange,
    heading
  }) => {
    const groupName = (0, import_react11.useId)();
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)("fieldset", { className: "leat-product-choice-picker", children: [
      /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("legend", { className: "leat-product-choice-picker__heading", children: heading ?? (0, import_i18n4.__)("Choose your product", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { className: "leat-product-choice-picker__list", children: choices.map((choice) => {
        const inputId = `${groupName}-${choice.id}`;
        return /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)(
          "label",
          {
            htmlFor: inputId,
            className: "leat-product-choice-picker__option",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
                "input",
                {
                  type: "radio",
                  id: inputId,
                  name: groupName,
                  className: "leat-product-choice-picker__input",
                  value: choice.id,
                  checked: value === choice.id,
                  onChange: () => onChange(choice.id)
                }
              ),
              choice.image && /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("span", { className: "leat-product-choice-picker__media", children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("img", { src: choice.image, alt: "" }) }),
              /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("span", { className: "leat-product-choice-picker__name", children: choice.name })
            ]
          },
          choice.id
        );
      }) })
    ] });
  };

  // packages/block-components/src/components/variable-autocomplete.tsx
  var import_components = __toESM(require_components(), 1);
  var import_i18n5 = __toESM(require_i18n(), 1);
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-badge.tsx
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-rich-text.tsx
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/insert-variable-toolbar.tsx
  var import_components2 = __toESM(require_components(), 1);
  var import_i18n6 = __toESM(require_i18n(), 1);
  var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_react12 = __toESM(require_react(), 1);

  // packages/block-components/src/skeleton/index.tsx
  var import_jsx_runtime9 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/paragraph.tsx
  var import_jsx_runtime10 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_jsx_runtime11 = __toESM(require_jsx_runtime(), 1);
  var ItemContext = (0, import_react12.createContext)(null);

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_components4 = __toESM(require_components(), 1);
  var import_i18n9 = __toESM(require_i18n(), 1);

  // packages/block-components/src/components/item-card-controls/button-text-controls.tsx
  var import_components3 = __toESM(require_components(), 1);
  var import_i18n7 = __toESM(require_i18n(), 1);
  var import_jsx_runtime12 = __toESM(require_jsx_runtime(), 1);
  var BUTTON_CONFIG = {
    join: {
      label: (0, import_i18n7.__)("Join Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the button for non-enrolled users", "leat-crm"),
      default: "Join Program"
    },
    signIn: {
      label: (0, import_i18n7.__)("Sign In Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the button for guest users", "leat-crm"),
      default: "Sign In to Claim"
    },
    claim: {
      label: (0, import_i18n7.__)("Claim Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the button for claimable actions", "leat-crm"),
      default: "Claim"
    },
    claimed: {
      label: (0, import_i18n7.__)("Claimed Status Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown when an action has been claimed", "leat-crm"),
      default: "Claimed"
    },
    automatic: {
      label: (0, import_i18n7.__)("Automatic Status Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown for automatically tracked actions", "leat-crm"),
      default: "Automatic"
    },
    birthday: {
      label: (0, import_i18n7.__)("Birthday Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown when a customer can add their birthday", "leat-crm"),
      default: "Add your birthday"
    },
    subscribe: {
      label: (0, import_i18n7.__)("Subscribe Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown when a member can sign up for the newsletter", "leat-crm"),
      default: "Subscribe"
    },
    redeem: {
      label: (0, import_i18n7.__)("Redeem Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the redeem button", "leat-crm"),
      default: "Redeem"
    },
    insufficientCredits: {
      label: (0, import_i18n7.__)("Insufficient Points Message", "leat-crm"),
      help: (0, import_i18n7.__)("Message shown when user cannot afford a reward", "leat-crm"),
      default: "Insufficient credits"
    },
    viewDetails: {
      label: (0, import_i18n7.__)("View Details Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the view details button", "leat-crm"),
      default: "View Details"
    },
    voucherTerms: {
      label: (0, import_i18n7.__)("Reward Terms Link Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the reward terms link in the card header", "leat-crm"),
      default: "Reward terms"
    },
    copyCode: {
      label: (0, import_i18n7.__)("Copy Code Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the copy-to-clipboard button", "leat-crm"),
      default: "Copy code"
    },
    addToCart: {
      label: (0, import_i18n7.__)("Add to Cart Button Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the button that adds the reward product + coupon to the cart", "leat-crm"),
      default: "Add to cart"
    },
    current: {
      label: (0, import_i18n7.__)("Current Tier Status Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on the current tier indicator", "leat-crm"),
      default: "Current Tier"
    },
    locationOnly: {
      label: (0, import_i18n7.__)("Location Only Text", "leat-crm"),
      help: (0, import_i18n7.__)("Text shown on rewards that can only be claimed at a physical location", "leat-crm"),
      default: "Claimable on location only"
    }
  };

  // packages/block-components/src/components/item-card-controls/button-color-controls.tsx
  var import_i18n8 = __toESM(require_i18n(), 1);
  var import_block_editor2 = __toESM(require_block_editor(), 1);
  var import_jsx_runtime13 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_jsx_runtime14 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/coupon-code.tsx
  var import_react13 = __toESM(require_react(), 1);
  var import_i18n10 = __toESM(require_i18n(), 1);
  var import_jsx_runtime15 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/reward-giftcard.tsx
  var import_i18n11 = __toESM(require_i18n(), 1);
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/modal.tsx
  var import_i18n12 = __toESM(require_i18n(), 1);
  var import_react14 = __toESM(require_react(), 1);
  var import_react_dom = __toESM(require_react_dom(), 1);
  var import_jsx_runtime17 = __toESM(require_jsx_runtime(), 1);
  var FOCUSABLE_SELECTOR = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, object, embed, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';
  var Modal = ({
    isOpen,
    onClose,
    title,
    children,
    className = "",
    closeAriaLabel
  }) => {
    const dialogRef = (0, import_react14.useRef)(null);
    const previouslyFocused = (0, import_react14.useRef)(null);
    const onCloseRef = (0, import_react14.useRef)(onClose);
    onCloseRef.current = onClose;
    (0, import_react14.useEffect)(() => {
      if (!isOpen) return;
      previouslyFocused.current = document.activeElement;
      const { body } = document;
      const htmlEl = document.documentElement;
      const previousBodyOverflow = body.style.overflow;
      const previousHtmlOverflow = htmlEl.style.overflow;
      body.style.overflow = "hidden";
      htmlEl.style.overflow = "hidden";
      const handleKey = (e) => {
        if (e.key === "Escape") {
          onCloseRef.current();
          return;
        }
        if (e.key !== "Tab") return;
        const root = dialogRef.current;
        if (!root) return;
        const focusable = Array.from(
          root.querySelectorAll(FOCUSABLE_SELECTOR)
        ).filter((el) => !el.hasAttribute("disabled") && el.tabIndex !== -1);
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (e.shiftKey && document.activeElement === first) {
          e.preventDefault();
          last.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
          e.preventDefault();
          first.focus();
        }
      };
      document.addEventListener("keydown", handleKey);
      dialogRef.current?.focus();
      return () => {
        document.removeEventListener("keydown", handleKey);
        body.style.overflow = previousBodyOverflow;
        htmlEl.style.overflow = previousHtmlOverflow;
        previouslyFocused.current?.focus?.();
      };
    }, [isOpen]);
    if (!isOpen) return null;
    const dialog = /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
      "div",
      {
        className: "leat-modal__overlay",
        onClick: (e) => {
          if (e.target === e.currentTarget) {
            onClose();
          }
        },
        role: "presentation",
        children: /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(
          "div",
          {
            ref: dialogRef,
            className: `leat-modal ${className}`.trim(),
            role: "dialog",
            "aria-modal": "true",
            "aria-label": typeof title === "string" ? title : void 0,
            tabIndex: -1,
            children: [
              title && /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)("div", { className: "leat-modal__header", children: [
                /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("h2", { className: "leat-modal__title", children: title }),
                /* @__PURE__ */ (0, import_jsx_runtime17.jsx)(
                  "button",
                  {
                    type: "button",
                    className: "leat-modal__close",
                    onClick: onClose,
                    "aria-label": closeAriaLabel ?? (0, import_i18n12.__)("Close", "leat-crm"),
                    children: /* @__PURE__ */ (0, import_jsx_runtime17.jsxs)(
                      "svg",
                      {
                        width: "17",
                        height: "17",
                        viewBox: "0 0 24 24",
                        fill: "none",
                        stroke: "currentColor",
                        strokeWidth: "2",
                        strokeLinecap: "round",
                        strokeLinejoin: "round",
                        "aria-hidden": "true",
                        children: [
                          /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("line", { x1: "18", y1: "6", x2: "6", y2: "18" }),
                          /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("line", { x1: "6", y1: "6", x2: "18", y2: "18" })
                        ]
                      }
                    )
                  }
                )
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime17.jsx)("div", { className: "leat-modal__body", children })
            ]
          }
        )
      }
    );
    return (0, import_react_dom.createPortal)(dialog, document.body);
  };

  // packages/block-components/src/hooks/use-cart.ts
  var import_data5 = __toESM(require_data(), 1);

  // packages/block-components/src/store/cart-store.ts
  var import_data4 = __toESM(require_data(), 1);
  var DEFAULT_STATE2 = {
    cart: null,
    isLoading: false,
    error: null
  };
  var actions2 = {
    setCart(cart) {
      return {
        type: "SET_CART",
        cart
      };
    },
    setLoading(isLoading) {
      return {
        type: "SET_LOADING",
        isLoading
      };
    },
    setError(error) {
      return {
        type: "SET_ERROR",
        error
      };
    },
    /**
     * Refetch cart data - triggers resolver again
     */
    *refetchCart() {
      yield {
        type: "INVALIDATE_RESOLUTION",
        selectorName: "getCart",
        args: []
      };
    }
  };
  var selectors2 = {
    getCart(state) {
      return state.cart;
    },
    getCoupons(state) {
      return state.cart?.coupons || [];
    },
    isCouponApplied(state, code) {
      return state.cart?.coupons?.some((c) => c.code === code) ?? false;
    },
    getCartItemsCount(state) {
      return state.cart?.items_count ?? 0;
    },
    isLoading(state) {
      return state.isLoading;
    },
    getError(state) {
      return state.error;
    }
  };
  var createResolvers = (storeDispatch, storeSelect) => {
    const getStoreActions = () => storeDispatch(CART_STORE_NAME);
    return {
      /**
       * Fetch cart data from the WooCommerce Store API
       * This resolver is automatically called when getCart is used in useSelect.
       *
       * A plain async function: @wordpress/data never runs the body of an async
       * generator, so the store used to stay empty.
       */
      async getCart() {
        const { setLoading, setError, setCart } = getStoreActions();
        setLoading(true);
        setError(null);
        try {
          const cartData = await getCart();
          setCart(cartData);
        } catch (error) {
          console.error("[Leat Cart Store] Error fetching cart:", error);
          const errorMessage = error instanceof Error ? error.message : "Failed to load cart";
          setError(errorMessage);
        } finally {
          setLoading(false);
        }
      }
    };
  };
  function reducer2(state = DEFAULT_STATE2, action) {
    switch (action.type) {
      case "SET_CART":
        return {
          ...state,
          cart: action.cart
        };
      case "SET_LOADING":
        return {
          ...state,
          isLoading: action.isLoading
        };
      case "SET_ERROR":
        return {
          ...state,
          error: action.error
        };
      default:
        return state;
    }
  }
  var CART_STORE_NAME = "leat/cart";
  var storeConfig2 = {
    reducer: reducer2,
    actions: actions2,
    selectors: selectors2,
    resolvers: createResolvers(import_data4.dispatch, import_data4.select)
  };
  var cartStore = (0, import_data4.createReduxStore)(
    CART_STORE_NAME,
    storeConfig2
  );
  if (!(0, import_data4.select)(cartStore)) {
    (0, import_data4.register)(cartStore);
  }

  // packages/block-components/src/hooks/use-cart.ts
  function selectWooCartCoupons(select5) {
    const key = window.wc?.wcBlocksData?.CART_STORE_KEY;
    if (!key) {
      return null;
    }
    try {
      const store = select5(key);
      if (!store?.getCartData || !store.hasFinishedResolution?.("getCartData", [])) {
        return null;
      }
      const coupons = store.getCartData()?.coupons;
      return Array.isArray(coupons) ? coupons : null;
    } catch {
      return null;
    }
  }
  function useAppliedCoupons(enabled = true) {
    return (0, import_data5.useSelect)(
      (select5) => {
        if (!enabled) {
          return EMPTY_COUPONS;
        }
        return selectWooCartCoupons(select5) ?? // getCart (not getCoupons) is the selector with the resolver that loads the cart.
        select5(CART_STORE_NAME).getCart()?.coupons ?? EMPTY_COUPONS;
      },
      [enabled]
    );
  }
  var EMPTY_COUPONS = [];
  var sameCode = (a, b) => a.toLowerCase() === b.toLowerCase();
  function useCart() {
    const cart = (0, import_data5.useSelect)(
      (select5) => select5(CART_STORE_NAME).getCart(),
      []
    );
    const coupons = (0, import_data5.useSelect)(
      (select5) => select5(CART_STORE_NAME).getCoupons(),
      []
    );
    const isLoading = (0, import_data5.useSelect)(
      (select5) => select5(CART_STORE_NAME).isLoading(),
      []
    );
    const error = (0, import_data5.useSelect)(
      (select5) => select5(CART_STORE_NAME).getError(),
      []
    );
    const itemsCount = (0, import_data5.useSelect)(
      (select5) => select5(CART_STORE_NAME).getCartItemsCount(),
      []
    );
    const appliedCoupons = useAppliedCoupons();
    const isCouponApplied = (code) => appliedCoupons.some((c) => sameCode(c.code, code));
    return {
      cart,
      coupons,
      isCouponApplied,
      itemsCount,
      isLoading,
      error,
      hasCart: cart !== null
    };
  }
  function useCartActions() {
    const { setCart, refetchCart, setLoading, setError } = (0, import_data5.useDispatch)(
      CART_STORE_NAME
    );
    return {
      setCart,
      refetchCart,
      setLoading,
      setError
    };
  }

  // packages/block-components/src/hooks/use-enrollment.ts
  var import_react15 = __toESM(require_react(), 1);
  var import_data7 = __toESM(require_data(), 1);

  // packages/block-components/src/store/enrollment-store.ts
  var import_data6 = __toESM(require_data(), 1);
  var import_api_fetch3 = __toESM(require_api_fetch(), 1);

  // packages/block-components/src/utils/enrollment-errors.ts
  var UNAUTHORIZED_CODES = /* @__PURE__ */ new Set([
    "rest_forbidden",
    "leat_rest_invalid_user"
  ]);
  var NOT_ENROLLED_CODES = /* @__PURE__ */ new Set([
    "no_contact_uuid",
    "rest_post_invalid_id",
    "spend-rules-claim"
    // Spend rules API returns this when user is not enrolled
  ]);
  function parseEnrollmentError(error) {
    const errorMessage = getErrorMessage(error);
    const errorCode = getErrorCode(error);
    if (isUnauthorizedError(errorMessage, errorCode)) {
      return {
        type: "unauthorized",
        message: errorMessage || "User is not authenticated"
      };
    }
    if (isNotEnrolledError(errorMessage, errorCode, error)) {
      return {
        type: "not_enrolled",
        message: errorMessage || "User is not enrolled in the loyalty program"
      };
    }
    return {
      type: "unknown",
      message: errorMessage || "An unexpected error occurred"
    };
  }
  function isUnauthorizedError(message, code) {
    const messageLower = message.toLowerCase();
    return UNAUTHORIZED_CODES.has(code) || messageLower.includes("401") || messageLower.includes("403") || messageLower.includes("unauthorized") || messageLower.includes("forbidden");
  }
  function isNotEnrolledError(message, code, error) {
    const messageLower = message.toLowerCase();
    if (error && typeof error === "object" && "status" in error) {
      const response = error;
      if (response.status === 404) {
        return true;
      }
    }
    return NOT_ENROLLED_CODES.has(code) || messageLower.includes("404") || messageLower.includes("not found");
  }
  function getErrorMessage(error) {
    if (!error) return "";
    if (typeof error === "object" && error !== null) {
      const err = error;
      if (typeof err.message === "string") {
        return err.message;
      }
      if (typeof err.data === "object" && err.data !== null && typeof err.data.message === "string") {
        return err.data.message;
      }
    }
    if (error instanceof Error) {
      return error.message;
    }
    return String(error);
  }
  function getErrorCode(error) {
    if (!error || typeof error !== "object") return "";
    const err = error;
    if (typeof err.code === "string") {
      return err.code;
    }
    if (typeof err.data === "object" && err.data !== null && typeof err.data.code === "string") {
      return err.data.code;
    }
    return "";
  }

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

  // packages/block-components/src/store/enrollment-store.ts
  function getInitialState() {
    const serverData = window.leatEnrollmentData;
    if (serverData) {
      return {
        contact: serverData.contact || null,
        tier: null,
        // Tier is fetched separately
        claimedRewards: serverData.claimedRewards || [],
        status: serverData.status || "guest",
        isLoading: false,
        error: null,
        hasHydrated: false
      };
    }
    return {
      contact: null,
      tier: null,
      claimedRewards: [],
      status: "guest",
      isLoading: false,
      error: null,
      hasHydrated: false
    };
  }
  var DEFAULT_STATE3 = getInitialState();
  var actions3 = {
    setContact(contact) {
      return {
        type: "SET_CONTACT",
        contact
      };
    },
    setTier(tier) {
      return {
        type: "SET_TIER",
        tier
      };
    },
    setClaimedRewards(claimedRewards) {
      return {
        type: "SET_CLAIMED_REWARDS",
        claimedRewards
      };
    },
    setEnrollmentStatus(status) {
      return {
        type: "SET_ENROLLMENT_STATUS",
        status
      };
    },
    setLoading(isLoading) {
      return {
        type: "SET_LOADING",
        isLoading
      };
    },
    setError(error) {
      return {
        type: "SET_ERROR",
        error
      };
    },
    setHasHydrated(hasHydrated) {
      return {
        type: "SET_HAS_HYDRATED",
        hasHydrated
      };
    }
  };
  var selectors3 = {
    getContact(state) {
      return state.contact;
    },
    getTier(state) {
      return state.tier;
    },
    getClaimedRewards(state) {
      return state.claimedRewards;
    },
    getEnrollmentStatus(state) {
      return state.status;
    },
    isEnrolled(state) {
      return state.status === "enrolled";
    },
    isLoggedIn(state) {
      return state.status !== "guest";
    },
    isGuest(state) {
      return state.status === "guest";
    },
    isLoading(state) {
      return state.isLoading;
    },
    getError(state) {
      return state.error;
    },
    getCredits(state) {
      return state.contact?.balance?.credits ?? 0;
    },
    getCreditsCurrency(state) {
      const serverCurrency = window.leatEnrollmentData?.creditsCurrency;
      if (serverCurrency) {
        return serverCurrency;
      }
      const creditsNameSetting = window.leat?.settings?.credits_name;
      if (creditsNameSetting) {
        return getTranslatedText(creditsNameSetting) || "Credits";
      }
      return "Credits";
    },
    getHasHydrated(state) {
      return state.hasHydrated;
    }
  };
  var createResolvers2 = (storeDispatch, storeSelect) => {
    const getStoreActions = () => storeDispatch(ENROLLMENT_STORE_NAME);
    const getStoreSelectors = () => storeSelect(ENROLLMENT_STORE_NAME);
    const shouldUseServerData = () => {
      const serverData = window.leatEnrollmentData;
      const hasHydrated = getStoreSelectors().getHasHydrated();
      return Boolean(serverData?.contact && !hasHydrated);
    };
    const useServerRenderedData = () => {
      const { setHasHydrated } = getStoreActions();
      setHasHydrated(true);
    };
    const isUserLoggedIn = () => {
      return window.leat?.loggedIn === "1";
    };
    const setGuestStatus = () => {
      const { setContact, setTier, setClaimedRewards, setEnrollmentStatus } = getStoreActions();
      setContact(null);
      setTier(null);
      setClaimedRewards([]);
      setEnrollmentStatus("guest");
    };
    const fetchAndSetContactData = async () => {
      const { setContact, setTier, setClaimedRewards, setEnrollmentStatus } = getStoreActions();
      try {
        const response = await (0, import_api_fetch3.default)({
          path: "/leat/v1/contact"
        });
        setContact(response.contact);
        setTier(response.tier);
        setClaimedRewards(response.claimedRewards);
        setEnrollmentStatus("enrolled");
      } catch (error) {
        if (error instanceof Response) {
          const errorData = await error.json();
          throw errorData;
        }
        throw error;
      }
    };
    const handleEnrollmentError = (error) => {
      const { setContact, setTier, setClaimedRewards, setEnrollmentStatus, setError } = getStoreActions();
      const parsedError = parseEnrollmentError(error);
      switch (parsedError.type) {
        case "unauthorized":
          setGuestStatus();
          break;
        case "not_enrolled":
          setContact(null);
          setTier(null);
          setClaimedRewards([]);
          setEnrollmentStatus("loggedInNotEnrolled");
          break;
        default:
          console.error("[Leat Enrollment Store] Unexpected error:", error);
          setError(parsedError.message);
          break;
      }
    };
    return {
      /**
       * Fetch contact data from the REST API
       * This resolver is automatically called when getContact is used in useSelect
       */
      async getContact() {
        const { setLoading, setError } = getStoreActions();
        if (shouldUseServerData()) {
          useServerRenderedData();
        } else {
          setLoading(true);
        }
        setError(null);
        try {
          if (!isUserLoggedIn()) {
            setGuestStatus();
            return;
          }
          await fetchAndSetContactData();
        } catch (error) {
          handleEnrollmentError(error);
        } finally {
          setLoading(false);
        }
      },
      /**
       * Fetch enrollment status
       * This is a convenience resolver that calls getContact internally
       */
      async getEnrollmentStatus() {
        return this.getContact();
      }
    };
  };
  function reducer3(state = DEFAULT_STATE3, action) {
    switch (action.type) {
      case "SET_CONTACT":
        return {
          ...state,
          contact: action.contact
        };
      case "SET_TIER":
        return {
          ...state,
          tier: action.tier
        };
      case "SET_CLAIMED_REWARDS":
        return {
          ...state,
          claimedRewards: action.claimedRewards
        };
      case "SET_ENROLLMENT_STATUS":
        return {
          ...state,
          status: action.status
        };
      case "SET_LOADING":
        return {
          ...state,
          isLoading: action.isLoading
        };
      case "SET_ERROR":
        return {
          ...state,
          error: action.error
        };
      case "SET_HAS_HYDRATED":
        return {
          ...state,
          hasHydrated: action.hasHydrated
        };
      default:
        return state;
    }
  }
  var ENROLLMENT_STORE_NAME = "leat/enrollment";
  var storeConfig3 = {
    reducer: reducer3,
    actions: actions3,
    selectors: selectors3,
    resolvers: createResolvers2(import_data6.dispatch, import_data6.select)
  };
  var enrollmentStore = (0, import_data6.createReduxStore)(
    ENROLLMENT_STORE_NAME,
    storeConfig3
  );
  if (!(0, import_data6.select)(enrollmentStore)) {
    (0, import_data6.register)(enrollmentStore);
  }

  // packages/block-components/src/hooks/use-enrollment.ts
  function useEnrollment() {
    const data = (0, import_data7.useSelect)((select5) => {
      const {
        getEnrollmentStatus: getEnrollmentStatus2,
        getContact,
        getTier,
        isEnrolled,
        isLoggedIn,
        isGuest,
        isLoading,
        getError,
        getCredits,
        getCreditsCurrency,
        getClaimedRewards
      } = select5(ENROLLMENT_STORE_NAME);
      return {
        status: getEnrollmentStatus2(),
        contact: getContact(),
        tier: getTier(),
        isEnrolled: isEnrolled(),
        isLoggedIn: isLoggedIn(),
        isGuest: isGuest(),
        isLoading: isLoading(),
        error: getError(),
        credits: getCredits(),
        creditsCurrency: getCreditsCurrency(),
        claimedRewards: getClaimedRewards()
      };
    }, []);
    const { invalidateResolution } = (0, import_data7.useDispatch)("core/data");
    const refetch = () => {
      invalidateResolution(ENROLLMENT_STORE_NAME, "getContact", []);
    };
    return {
      ...data,
      refetch
    };
  }

  // packages/block-components/src/skeleton/patterns/heading.tsx
  var import_jsx_runtime18 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/spend-rules.tsx
  var import_jsx_runtime19 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/earn-rules.tsx
  var import_jsx_runtime20 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/utils/replacers.ts
  var import_i18n13 = __toESM(require_i18n(), 1);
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

  // packages/block-components/src/utils/reward-button-text.ts
  function resolveRewardButtonText(ruleText, blockText) {
    const text = typeof ruleText === "string" ? ruleText : ruleText ? getTranslatedText(ruleText) : "";
    return text.trim() !== "" ? text : blockText;
  }

  // packages/block-components/src/rewards/spend-rules.ts
  var import_api_fetch4 = __toESM(require_api_fetch(), 1);
  var import_react16 = __toESM(require_react(), 1);
  var GIFTCARD_REWARD_TYPES = ["STORE_CREDIT", "GIFT_CARD"];
  function isGiftcardReward(rule) {
    return GIFTCARD_REWARD_TYPES.includes(
      rule.type?.value ?? ""
    );
  }

  // packages/spend-rules-checkout/src/checkout-rules.ts
  function selectCheckoutRules(rules) {
    return rules.filter((rule) => !isGiftcardReward(rule)).sort((a, b) => (b.creditCost.value ?? 0) - (a.creditCost.value ?? 0));
  }

  // packages/spend-rules-checkout/src/components/tabs.tsx
  var import_react17 = __toESM(require_react(), 1);
  var import_jsx_runtime21 = __toESM(require_jsx_runtime(), 1);
  var TabsContext = (0, import_react17.createContext)(void 0);
  function useTabsContext() {
    const context = (0, import_react17.useContext)(TabsContext);
    if (!context) {
      throw new Error("Tabs components must be used within a Tabs provider");
    }
    return context;
  }
  var Tabs = ({
    children,
    defaultValue: defaultValue2,
    value,
    onValueChange,
    className = ""
  }) => {
    const [internalValue, setInternalValue] = (0, import_react17.useState)(defaultValue2);
    const activeTab = value ?? internalValue;
    const setActiveTab = (0, import_react17.useCallback)(
      (newValue) => {
        if (value === void 0) {
          setInternalValue(newValue);
        }
        onValueChange?.(newValue);
      },
      [value, onValueChange]
    );
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(TabsContext.Provider, { value: { activeTab, setActiveTab }, children: /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
      "div",
      {
        className: `leat-rewards-checkout-tabs ${className}`.trim(),
        "data-orientation": "horizontal",
        children
      }
    ) });
  };
  var TabsList = ({ children, className = "" }) => {
    const handleKeyDown = (0, import_react17.useCallback)((e) => {
      const target = e.target;
      const triggers = Array.from(
        target.parentElement?.querySelectorAll('[role="tab"]:not([disabled])') || []
      );
      const currentIndex = triggers.indexOf(target);
      if (currentIndex === -1) return;
      let nextIndex = null;
      switch (e.key) {
        case "ArrowLeft":
          e.preventDefault();
          nextIndex = currentIndex === 0 ? triggers.length - 1 : currentIndex - 1;
          break;
        case "ArrowRight":
          e.preventDefault();
          nextIndex = currentIndex === triggers.length - 1 ? 0 : currentIndex + 1;
          break;
        case "Home":
          e.preventDefault();
          nextIndex = 0;
          break;
        case "End":
          e.preventDefault();
          nextIndex = triggers.length - 1;
          break;
      }
      if (nextIndex !== null) {
        triggers[nextIndex].focus();
        triggers[nextIndex].click();
      }
    }, []);
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
      "div",
      {
        role: "tablist",
        "aria-orientation": "horizontal",
        className: `leat-rewards-checkout-tabs__list ${className}`.trim(),
        onKeyDown: handleKeyDown,
        children
      }
    );
  };
  var TabsTrigger = ({
    children,
    value,
    className = "",
    disabled = false
  }) => {
    const { activeTab, setActiveTab } = useTabsContext();
    const isActive = activeTab === value;
    const handleClick = (0, import_react17.useCallback)(() => {
      if (!disabled) {
        setActiveTab(value);
      }
    }, [disabled, setActiveTab, value]);
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
      "button",
      {
        type: "button",
        role: "tab",
        "aria-selected": isActive,
        "aria-controls": `tabpanel-${value}`,
        id: `tab-${value}`,
        tabIndex: isActive ? 0 : -1,
        disabled,
        "data-state": isActive ? "active" : "inactive",
        className: `leat-rewards-checkout-tabs__trigger ${className}`.trim(),
        onClick: handleClick,
        children
      }
    );
  };
  var TabsContent = ({
    children,
    value,
    className = ""
  }) => {
    const { activeTab } = useTabsContext();
    const isActive = activeTab === value;
    if (!isActive) {
      return null;
    }
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
      "div",
      {
        role: "tabpanel",
        id: `tabpanel-${value}`,
        "aria-labelledby": `tab-${value}`,
        tabIndex: 0,
        "data-state": isActive ? "active" : "inactive",
        className: `leat-rewards-checkout-tabs__content ${className}`.trim(),
        children
      }
    );
  };

  // packages/spend-rules-checkout/src/spend-rules-manager.tsx
  var import_jsx_runtime22 = __toESM(require_jsx_runtime(), 1);
  async function isCouponGoneFromCart(code) {
    try {
      const cart = await getCart();
      return !cart.coupons.some(
        (applied) => applied.code.toLowerCase() === code.toLowerCase()
      );
    } catch {
      return false;
    }
  }
  var GuestState = ({ attributes, message }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-spend-rules-checkout__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: message || attributes.messageGuest }),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          children: attributes.buttonTextSignIn
        }
      )
    ] });
  };
  var NotEnrolledEmptyState = ({ attributes }) => {
    const [isJoining, setIsJoining] = (0, import_react18.useState)(false);
    const [joinError, setJoinError] = (0, import_react18.useState)(null);
    const handleJoinProgram = async () => {
      setIsJoining(true);
      setJoinError(null);
      try {
        const userId = window.leat?.userId ?? null;
        if (!userId) {
          throw new Error("User ID not found");
        }
        await joinProgram(userId);
        window.location.reload();
      } catch (err) {
        const message = err instanceof Error ? err.message : "Failed to join program";
        setJoinError(message);
        setIsJoining(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-spend-rules-checkout__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: attributes.messageNotEnrolled }),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        button_default,
        {
          onClick: handleJoinProgram,
          disabled: isJoining,
          variant: "contained",
          children: isJoining ? attributes.buttonTextJoining : attributes.emptyStateButtonTextNotEnrolled
        }
      ),
      joinError && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { className: "leat-spend-rules-checkout__error", children: joinError })
    ] });
  };
  var CompactListItem = ({
    media,
    label,
    meta,
    action,
    variant = "default",
    error,
    success,
    progress
  }) => {
    const className = [
      "leat-checkout-list-item",
      variant === "disabled" && "leat-checkout-list-item--disabled",
      variant === "applied" && "leat-checkout-list-item--applied"
    ].filter(Boolean).join(" ");
    const progressPercentage = progress ? Math.min(progress.current / progress.required * 100, 100) : 0;
    const canAfford = progress ? progress.current >= progress.required : true;
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className, children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__media", children: media }),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-checkout-list-item__content", children: [
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { className: "leat-checkout-list-item__label", children: label }),
        meta && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { className: "leat-checkout-list-item__meta", children: meta }),
        progress && /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-checkout-list-item__progress", children: [
          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__progress-bar", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            "div",
            {
              className: "leat-checkout-list-item__progress-fill",
              style: {
                width: `${progressPercentage}%`,
                backgroundColor: canAfford ? "var(--wp--preset--color--vivid-green-cyan, #00d084)" : "var(--wp--preset--color--vivid-cyan-blue, #0693e3)"
              }
            }
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__progress-text", children: progress.text })
        ] }),
        error && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__error", children: error }),
        success && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__success", children: success })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__action", children: action })
    ] });
  };
  var WC_CHECKOUT_CONTEXT = "wc/checkout";
  function showWooNotice(message, type = "success") {
    if (typeof window.wp?.data?.dispatch !== "function") return;
    const noticesStore = window.wp.data.dispatch("core/notices");
    if (!noticesStore?.createNotice) return;
    const noticeType = type === "info" ? "warning" : type;
    noticesStore.createNotice(noticeType, message, {
      context: WC_CHECKOUT_CONTEXT,
      isDismissible: true
    });
  }
  var CompactCouponItem = ({
    coupon,
    creditsCurrency,
    buttonInlineStyles,
    buttonTextApply,
    buttonTextRemove,
    messageCouponApplied,
    messageCouponRemoved
  }) => {
    const [isApplying, setIsApplying] = (0, import_react18.useState)(false);
    const [isChoiceModalOpen, setIsChoiceModalOpen] = (0, import_react18.useState)(false);
    const [selectedChoiceId, setSelectedChoiceId] = (0, import_react18.useState)(
      null
    );
    const { isCouponApplied } = useCart();
    const { refetchCart } = useCartActions();
    const isApplied = isCouponApplied(coupon.code);
    const productChoices = coupon.cart_item_choices ?? [];
    const hasProductChoices = productChoices.length > 1;
    const labelValue = coupon.rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const creditCost = coupon.rule.creditCost?.value;
    const discount = coupon.rule.discount?.value;
    const replacementVariables = {
      "{{credits}}": creditCost?.toString() || "0",
      "{{credits_currency}}": creditsCurrency,
      "{{discount}}": discount?.toString() || "0"
    };
    const displayLabel = replaceStrings(label, [replacementVariables]);
    function getErrorMessage2(err) {
      if (err instanceof LeatApiError) {
        if (err.message && err.message !== "LeatApiError: unknown") {
          return err.message;
        }
        if (err.data && typeof err.data === "string" && err.data !== "Unknown error occurred") {
          return err.data;
        }
        return (0, import_i18n14.__)("Error applying coupon", "leat-crm");
      }
      if (err instanceof Error) {
        return err.message;
      }
      return (0, import_i18n14.__)("An unknown error occurred", "leat-crm");
    }
    const handleApply = async (productId) => {
      setIsApplying(true);
      try {
        const cart = await customApplyCoupon(coupon.code, productId);
        syncWooCommerceCart(cart);
        refetchCart();
        showWooNotice(messageCouponApplied, "success");
      } catch (err) {
        showWooNotice(getErrorMessage2(err), "error");
      } finally {
        setIsApplying(false);
      }
    };
    const handleApplyClick = () => {
      if (isApplied) {
        showWooNotice((0, import_i18n14.__)("This coupon is already applied", "leat-crm"), "info");
        return;
      }
      if (hasProductChoices) {
        setSelectedChoiceId(productChoices[0].id);
        setIsChoiceModalOpen(true);
        return;
      }
      void handleApply();
    };
    const handleConfirmChoice = () => {
      setIsChoiceModalOpen(false);
      void handleApply(selectedChoiceId ?? void 0);
    };
    const handleRemove = async () => {
      setIsApplying(true);
      try {
        await removeCoupon(coupon.code);
        syncWooCommerceCart();
        refetchCart();
        showWooNotice(messageCouponRemoved, "success");
      } catch (err) {
        if (await isCouponGoneFromCart(coupon.code)) {
          syncWooCommerceCart();
          refetchCart();
        } else {
          showWooNotice(getErrorMessage2(err), "error");
        }
      } finally {
        setIsApplying(false);
      }
    };
    const mediaContent = coupon.rule.image?.value ? /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("img", { src: coupon.rule.image.value, alt: "" }) : coupon.rule.svg ? (
      // biome-ignore lint/security/noDangerouslySetInnerHtml: Controlled SVG from backend
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { dangerouslySetInnerHTML: { __html: coupon.rule.svg } })
    ) : /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CouponIcon, {});
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(import_jsx_runtime22.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        CompactListItem,
        {
          media: mediaContent,
          label: displayLabel,
          meta: coupon.code,
          variant: isApplied ? "applied" : "default",
          action: isApplied ? /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            button_default,
            {
              onClick: handleRemove,
              disabled: isApplying,
              variant: "outlined",
              className: "leat-button--compact",
              style: buttonInlineStyles,
              children: isApplying ? (0, import_i18n14.__)("...", "leat-crm") : buttonTextRemove
            }
          ) : /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            button_default,
            {
              onClick: handleApplyClick,
              disabled: isApplying,
              variant: "contained",
              className: "leat-button--compact",
              style: buttonInlineStyles,
              children: isApplying ? (0, import_i18n14.__)("...", "leat-crm") : buttonTextApply
            }
          )
        }
      ),
      hasProductChoices && /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
        Modal,
        {
          isOpen: isChoiceModalOpen,
          onClose: () => setIsChoiceModalOpen(false),
          title: (0, import_i18n14.__)("Choose your product", "leat-crm"),
          className: "leat-redeem-modal",
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
              ProductChoicePicker,
              {
                choices: productChoices,
                value: selectedChoiceId,
                onChange: setSelectedChoiceId
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-redeem-modal__cta leat-button--pill",
                onClick: handleConfirmChoice,
                disabled: isApplying,
                style: buttonInlineStyles,
                children: isApplying ? (0, import_i18n14.__)("...", "leat-crm") : buttonTextApply
              }
            )
          ]
        }
      )
    ] });
  };
  var CompactSpendRuleItem = ({
    rule,
    userCredits,
    creditsCurrency,
    buttonInlineStyles,
    buttonTextRedeem,
    buttonTextDone,
    messageInsufficientCredits,
    messageRewardRedeemed,
    progressMeterText,
    onRedeemSuccess,
    onRefetchCoupons
  }) => {
    const [isRedeeming, setIsRedeeming] = (0, import_react18.useState)(false);
    const [redeemed, setRedeemed] = (0, import_react18.useState)(false);
    const [isChoiceModalOpen, setIsChoiceModalOpen] = (0, import_react18.useState)(false);
    const [selectedChoiceId, setSelectedChoiceId] = (0, import_react18.useState)(
      null
    );
    const { refetchCart } = useCartActions();
    const productChoices = rule.productChoices ?? [];
    const hasProductChoices = productChoices.length > 1;
    (0, import_react18.useEffect)(() => {
      if (!redeemed) return;
      const timer = setTimeout(() => setRedeemed(false), 5e3);
      return () => clearTimeout(timer);
    }, [redeemed]);
    const labelValue = rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const creditCost = rule.creditCost.value;
    const canAfford = userCredits >= creditCost;
    const replacementVariables = {
      "{{credits}}": creditCost?.toString() || "0",
      "{{credits_currency}}": creditsCurrency,
      "{{discount}}": rule.discount?.value?.toString() || "0"
    };
    const displayLabel = replaceStrings(label, [replacementVariables]);
    const redeemButtonText = resolveRewardButtonText(
      rule.buttonText?.value,
      buttonTextRedeem
    );
    const progressText = replaceStrings(progressMeterText, [
      {
        "{{current_balance}}": userCredits.toString(),
        "{{credits_currency}}": creditsCurrency,
        "{{required_credits}}": creditCost.toString()
      }
    ]);
    const handleRedeem = async (productId) => {
      if (!canAfford || isRedeeming) return;
      setIsRedeeming(true);
      try {
        const response = await (0, import_api_fetch5.default)({
          path: `/leat/v1/spend-rules/${rule.id}/redeem`,
          method: "POST",
          ...productId !== void 0 ? { data: { productId } } : {}
        });
        if (response.coupon) {
          setRedeemed(true);
          showWooNotice(messageRewardRedeemed, "success");
          try {
            const contactResponse = await (0, import_api_fetch5.default)({
              path: "/leat/v1/contact"
            });
            const storeDispatch = (0, import_data8.dispatch)(ENROLLMENT_STORE_NAME);
            storeDispatch.setContact(contactResponse.contact);
            storeDispatch.setTier(contactResponse.tier);
            storeDispatch.setClaimedRewards(contactResponse.claimedRewards);
          } catch {
          }
          try {
            await customApplyCoupon(
              response.coupon,
              response.cart_item?.id ?? productId
            );
          } catch (applyErr) {
            const applyErrMsg = applyErr instanceof Error ? applyErr.message : (0, import_i18n14.__)("Could not auto-apply coupon", "leat-crm");
            showWooNotice(applyErrMsg, "info");
          }
          syncWooCommerceCart();
          refetchCart();
          if (onRefetchCoupons) {
            onRefetchCoupons();
          }
          if (onRedeemSuccess) {
            await onRedeemSuccess();
          }
        }
      } catch (err) {
        let errorMessage = (0, import_i18n14.__)(
          "Failed to redeem reward. Please try again.",
          "leat-crm"
        );
        if (err && typeof err === "object") {
          if ("message" in err && typeof err.message === "string") {
            errorMessage = err.message;
          }
        }
        showWooNotice(errorMessage, "error");
      } finally {
        setIsRedeeming(false);
      }
    };
    const handleRedeemClick = () => {
      if (!canAfford || isRedeeming) return;
      if (hasProductChoices) {
        setSelectedChoiceId(productChoices[0].id);
        setIsChoiceModalOpen(true);
        return;
      }
      void handleRedeem();
    };
    const handleConfirmChoice = () => {
      if (selectedChoiceId === null) return;
      setIsChoiceModalOpen(false);
      void handleRedeem(selectedChoiceId);
    };
    const mediaContent = rule.image?.value ? /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("img", { src: rule.image.value, alt: "" }) : rule.svg ? (
      // biome-ignore lint/security/noDangerouslySetInnerHtml: Controlled SVG from backend
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } })
    ) : /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(RewardIcon, {});
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(import_jsx_runtime22.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        CompactListItem,
        {
          media: mediaContent,
          label: displayLabel,
          meta: `${creditCost} ${creditsCurrency}`,
          variant: !canAfford ? "disabled" : "default",
          progress: {
            current: userCredits,
            required: creditCost,
            text: progressText
          },
          action: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            button_default,
            {
              onClick: handleRedeemClick,
              disabled: !canAfford || isRedeeming || redeemed,
              variant: "contained",
              className: "leat-button--compact",
              style: buttonInlineStyles,
              title: !canAfford ? messageInsufficientCredits : void 0,
              children: isRedeeming ? (0, import_i18n14.__)("...", "leat-crm") : redeemed ? buttonTextDone : redeemButtonText
            }
          )
        }
      ),
      hasProductChoices && /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
        Modal,
        {
          isOpen: isChoiceModalOpen,
          onClose: () => setIsChoiceModalOpen(false),
          title: (0, import_i18n14.__)("Choose your product", "leat-crm"),
          className: "leat-redeem-modal",
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
              ProductChoicePicker,
              {
                choices: productChoices,
                value: selectedChoiceId,
                onChange: setSelectedChoiceId
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-redeem-modal__cta leat-button--pill",
                onClick: handleConfirmChoice,
                disabled: isRedeeming || selectedChoiceId === null,
                style: buttonInlineStyles,
                children: isRedeeming ? (0, import_i18n14.__)("...", "leat-crm") : redeemButtonText
              }
            )
          ]
        }
      )
    ] });
  };
  var CouponIcon = () => /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
    "svg",
    {
      width: "24",
      height: "24",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("path", { d: "M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" }),
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("path", { d: "M13 5v2" }),
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("path", { d: "M13 17v2" }),
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("path", { d: "M13 11v2" })
      ]
    }
  );
  var RewardIcon = () => /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
    "svg",
    {
      width: "24",
      height: "24",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("circle", { cx: "12", cy: "8", r: "6" }),
        /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("path", { d: "M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" })
      ]
    }
  );
  var CouponsTabContent = ({
    attributes,
    status,
    creditsCurrency,
    coupons,
    isLoadingCoupons,
    couponsError,
    buttonInlineStyles
  }) => {
    if (isLoadingCoupons) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
        "div",
        {
          className: "leat-checkout-list",
          "aria-busy": "true",
          "aria-label": (0, import_i18n14.__)("Loading coupons...", "leat-crm"),
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {}),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {})
          ]
        }
      );
    }
    if (couponsError) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-spend-rules-checkout__error", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: couponsError }) });
    }
    if (status === "guest") {
      if (!attributes.showCouponsToGuests) {
        return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
          GuestState,
          {
            attributes,
            message: attributes.messageCouponsGuest
          }
        );
      }
    }
    if (status === "loggedInNotEnrolled") {
      if (!attributes.showRulesToNotEnrolled) {
        return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(NotEnrolledEmptyState, { attributes });
      }
    }
    if (coupons.length === 0) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-spend-rules-checkout__empty", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: attributes.couponsEmptyMessage }) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list", children: coupons.map((coupon, index) => /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      CompactCouponItem,
      {
        coupon,
        creditsCurrency,
        buttonInlineStyles,
        buttonTextApply: attributes.buttonTextApply,
        buttonTextRemove: attributes.buttonTextRemove,
        messageCouponApplied: attributes.messageCouponApplied,
        messageCouponRemoved: attributes.messageCouponRemoved
      },
      `${coupon.type}-${coupon.code}-${index}`
    )) });
  };
  var SpendRulesTabContent = ({
    attributes,
    status,
    credits,
    creditsCurrency,
    spendRules,
    isLoadingRules,
    hasReceivedData,
    error,
    buttonInlineStyles,
    fetchSpendRules,
    onRefetchCoupons
  }) => {
    if (isLoadingRules) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
        "div",
        {
          className: "leat-checkout-list",
          "aria-busy": "true",
          "aria-label": (0, import_i18n14.__)("Loading rewards...", "leat-crm"),
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {}),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {})
          ]
        }
      );
    }
    if (error) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-spend-rules-checkout__error", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: error }) });
    }
    if (status === "guest") {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(GuestState, { attributes });
    }
    if (status === "loggedInNotEnrolled") {
      if (!attributes.showRulesToNotEnrolled || spendRules.length === 0) {
        return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(NotEnrolledEmptyState, { attributes });
      }
    }
    if (spendRules.length === 0 && hasReceivedData && status === "enrolled") {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-spend-rules-checkout__empty", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { children: attributes.emptyStateMessage }) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list", children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      CompactSpendRuleItem,
      {
        rule,
        userCredits: credits ?? 0,
        creditsCurrency: creditsCurrency ?? "points",
        buttonInlineStyles,
        buttonTextRedeem: attributes.buttonTextRedeem,
        buttonTextDone: attributes.buttonTextDone,
        messageInsufficientCredits: attributes.messageInsufficientCredits,
        messageRewardRedeemed: attributes.messageRewardRedeemed,
        progressMeterText: attributes.progressMeterText,
        onRedeemSuccess: fetchSpendRules,
        onRefetchCoupons
      },
      rule.id
    )) });
  };
  var CompactListItemSkeleton = () => /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-checkout-list-item", style: { opacity: 0.6 }, children: [
    /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      "div",
      {
        className: "leat-checkout-list-item__media",
        style: {
          background: "#e0e0e0",
          animation: "pulse 1.5s ease-in-out infinite"
        }
      }
    ),
    /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-checkout-list-item__content", children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        "div",
        {
          style: {
            height: "14px",
            width: "60%",
            background: "#e0e0e0",
            borderRadius: "2px",
            animation: "pulse 1.5s ease-in-out infinite"
          }
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        "div",
        {
          style: {
            height: "12px",
            width: "40%",
            background: "#e0e0e0",
            borderRadius: "2px",
            marginTop: "4px",
            animation: "pulse 1.5s ease-in-out infinite"
          }
        }
      )
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-checkout-list-item__action", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      "div",
      {
        style: {
          height: "32px",
          width: "70px",
          background: "#e0e0e0",
          borderRadius: "4px",
          animation: "pulse 1.5s ease-in-out infinite"
        }
      }
    ) })
  ] });
  var SpendRulesCheckout = ({
    blockAttributes
  }) => {
    const {
      status,
      credits,
      creditsCurrency,
      isLoading: enrollmentLoading,
      refetch
    } = useEnrollment();
    const [activeTab, setActiveTab] = (0, import_react18.useState)(
      blockAttributes.defaultTab || "coupons"
    );
    const [spendRules, setSpendRules] = (0, import_react18.useState)([]);
    const [isLoadingRules, setIsLoadingRules] = (0, import_react18.useState)(true);
    const [error, setError] = (0, import_react18.useState)(null);
    const [hasReceivedData, setHasReceivedData] = (0, import_react18.useState)(false);
    const [coupons, setCoupons] = (0, import_react18.useState)([]);
    const [isLoadingCoupons, setIsLoadingCoupons] = (0, import_react18.useState)(false);
    const [couponsError, setCouponsError] = (0, import_react18.useState)(null);
    const [couponsFetched, setCouponsFetched] = (0, import_react18.useState)(false);
    const fetchSpendRules = (0, import_react18.useCallback)(async () => {
      if (enrollmentLoading) return;
      if (status === "guest") {
        setIsLoadingRules(false);
        setHasReceivedData(true);
        return;
      }
      if (status === "loggedInNotEnrolled" && !blockAttributes.showRulesToNotEnrolled) {
        setIsLoadingRules(false);
        setHasReceivedData(true);
        return;
      }
      try {
        const rules = await (0, import_api_fetch5.default)({
          path: "/leat/v1/spend-rules"
        });
        const orderedRules = selectCheckoutRules(rules);
        setSpendRules(orderedRules);
        setIsLoadingRules(false);
        setHasReceivedData(true);
      } catch (err) {
        const isNotEnrolledError3 = err.status === 404 || err.code === "spend-rules-claim" || err.code === "no_contact_uuid" || err.data?.status === 404;
        if (isNotEnrolledError3) {
          setSpendRules([]);
          setIsLoadingRules(false);
          setHasReceivedData(true);
        } else {
          setError(err.message || "Failed to load rewards");
          setIsLoadingRules(false);
        }
      }
    }, [status, enrollmentLoading, blockAttributes.showRulesToNotEnrolled]);
    const couponsLoadingRef = import_react18.default.useRef(false);
    const fetchCoupons = (0, import_react18.useCallback)(async () => {
      if (couponsLoadingRef.current) return;
      if (status === "guest" && !blockAttributes.showCouponsToGuests) {
        setCouponsFetched(true);
        return;
      }
      if (status === "loggedInNotEnrolled" && !blockAttributes.showRulesToNotEnrolled) {
        setCouponsFetched(true);
        return;
      }
      couponsLoadingRef.current = true;
      setIsLoadingCoupons(true);
      setCouponsError(null);
      try {
        const response = await (0, import_api_fetch5.default)({
          path: "/leat/v1/coupons"
        });
        const allCoupons = [
          ...response.spend_rules_coupons,
          ...response.promotion_rules_coupons
        ].filter(
          (coupon) => coupon.rule.status.value === "publish" && coupon.rule.label.value
        );
        setCoupons(allCoupons);
        setCouponsFetched(true);
      } catch (err) {
        const isNotEnrolledError3 = err.status === 404 || err.code === "no_contact_uuid" || err.data?.status === 404;
        if (isNotEnrolledError3) {
          setCoupons([]);
          setCouponsFetched(true);
        } else {
          setCouponsError(err.message || "Failed to load coupons");
          setCouponsFetched(true);
        }
      } finally {
        setIsLoadingCoupons(false);
        couponsLoadingRef.current = false;
      }
    }, [
      status,
      blockAttributes.showCouponsToGuests,
      blockAttributes.showRulesToNotEnrolled
    ]);
    const refetchCoupons = (0, import_react18.useCallback)(() => {
      couponsLoadingRef.current = false;
      setCouponsFetched(false);
      fetchCoupons();
    }, [fetchCoupons]);
    (0, import_react18.useEffect)(() => {
      if (enrollmentLoading) return;
      fetchSpendRules();
      fetchCoupons();
    }, [enrollmentLoading, status, fetchSpendRules, fetchCoupons]);
    const handleRefresh = (0, import_react18.useCallback)(() => {
      if (refetch) {
        refetch();
      }
    }, [refetch]);
    if (!blockAttributes.enabled) {
      return null;
    }
    const buttonInlineStyles = {};
    buttonInlineStyles.borderColor = "transparent";
    if (blockAttributes.buttonStyle?.color?.text) {
      buttonInlineStyles.color = blockAttributes.buttonStyle.color.text;
    } else if (blockAttributes.buttonTextColor) {
      buttonInlineStyles.color = `var(--wp--preset--color--${blockAttributes.buttonTextColor})`;
    }
    if (blockAttributes.buttonStyle?.color?.background) {
      buttonInlineStyles.backgroundColor = blockAttributes.buttonStyle.color.background;
    } else if (blockAttributes.buttonBackgroundColor) {
      buttonInlineStyles.backgroundColor = `var(--wp--preset--color--${blockAttributes.buttonBackgroundColor})`;
    }
    if (enrollmentLoading) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
        "div",
        {
          className: "leat-checkout-list",
          "aria-busy": "true",
          "aria-label": (0, import_i18n14.__)("Loading...", "leat-crm"),
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {}),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CompactListItemSkeleton, {})
          ]
        }
      );
    }
    if (!blockAttributes.showTabs) {
      return /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
        SpendRulesTabContent,
        {
          attributes: blockAttributes,
          status,
          credits,
          creditsCurrency: creditsCurrency ?? "points",
          spendRules,
          isLoadingRules,
          hasReceivedData,
          error,
          buttonInlineStyles,
          fetchSpendRules,
          onRefetchCoupons: refetchCoupons
        }
      );
    }
    return /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
      Tabs,
      {
        defaultValue: blockAttributes.defaultTab,
        value: activeTab,
        onValueChange: (value) => setActiveTab(value),
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(TabsList, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(TabsTrigger, { value: "coupons", children: blockAttributes.tabLabelCoupons }),
            /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(TabsTrigger, { value: "spend", children: blockAttributes.tabLabelSpend })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(TabsContent, { value: "coupons", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            CouponsTabContent,
            {
              attributes: blockAttributes,
              status,
              creditsCurrency: creditsCurrency ?? "points",
              coupons,
              isLoadingCoupons,
              couponsError,
              buttonInlineStyles
            }
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(TabsContent, { value: "spend", children: /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
            SpendRulesTabContent,
            {
              attributes: blockAttributes,
              status,
              credits,
              creditsCurrency: creditsCurrency ?? "points",
              spendRules,
              isLoadingRules,
              hasReceivedData,
              error,
              buttonInlineStyles,
              fetchSpendRules,
              onRefetchCoupons: refetchCoupons
            }
          ) })
        ]
      }
    );
  };

  // packages/spend-rules-checkout/src/types.ts
  var DEFAULT_ATTRIBUTES = {
    enabled: true,
    columns: 1,
    showRulesToNotEnrolled: true,
    cardLabelLevel: 4,
    buttonTextSignIn: "Sign In",
    buttonTextJoin: "Join Program",
    buttonTextRedeem: "Redeem",
    messageInsufficientCredits: "Insufficient credits",
    messageRedeemSuccess: "Coupon code: {{coupon}}",
    messageGuest: "Please sign in to see available rewards",
    messageNotEnrolled: "Join our program to unlock exclusive rewards",
    emptyStateMessage: "No rewards available at this time",
    emptyStateButtonTextGuest: "Sign In",
    emptyStateButtonTextNotEnrolled: "Join Program",
    progressMeterText: "You have {{current_balance}} {{credits_currency}} out of {{required_credits}}",
    imageHeight: 150,
    imageFit: "cover",
    showCostBadge: true,
    // Tab attributes
    showTabs: true,
    defaultTab: "coupons",
    tabLabelCoupons: "My Coupons",
    tabLabelSpend: "Redeem Rewards",
    // Coupons attributes
    showCouponsToGuests: false,
    couponsEmptyMessage: "No coupons available",
    // Coupon action button text
    buttonTextApply: "Apply",
    buttonTextRemove: "Remove",
    // Status labels
    buttonTextDone: "Done",
    buttonTextJoining: "Joining...",
    // Notice messages
    messageCouponApplied: "Coupon applied!",
    messageCouponRemoved: "Coupon removed",
    messageRewardRedeemed: "Reward redeemed & applied!",
    messageCouponsGuest: "Sign in to see your coupons"
  };

  // packages/spend-rules-checkout/src/view.tsx
  var import_jsx_runtime23 = __toESM(require_jsx_runtime(), 1);
  function initializeSpendRulesCheckout() {
    const containers = document.querySelectorAll(".wp-block-leat-spend-rules-checkout");
    if (containers.length === 0) {
      return;
    }
    for (const container of containers) {
      const attributesJson = container.getAttribute("data-block-attributes");
      let blockAttributes = null;
      if (attributesJson) {
        try {
          blockAttributes = JSON.parse(attributesJson);
        } catch (error) {
          console.error("[Spend Rules Checkout] Failed to parse block attributes:", error);
        }
      }
      if (!blockAttributes) {
        blockAttributes = DEFAULT_ATTRIBUTES;
      }
      const root = (0, import_element.createRoot)(container);
      root.render(/* @__PURE__ */ (0, import_jsx_runtime23.jsx)(SpendRulesCheckout, { blockAttributes }));
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initializeSpendRulesCheckout);
  } else {
    initializeSpendRulesCheckout();
  }
})();
//# sourceMappingURL=index.js.map
