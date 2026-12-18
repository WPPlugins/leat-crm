"use strict";
(() => {
  var __create = Object.create;
  var __defProp = Object.defineProperty;
  var __getOwnPropDesc = Object.getOwnPropertyDescriptor;
  var __getOwnPropNames = Object.getOwnPropertyNames;
  var __getProtoOf = Object.getPrototypeOf;
  var __hasOwnProp = Object.prototype.hasOwnProperty;
  var __esm = (fn, res) => function __init() {
    return fn && (res = (0, fn[__getOwnPropNames(fn)[0]])(fn = 0)), res;
  };
  var __commonJS = (cb, mod) => function __require() {
    return mod || (0, cb[__getOwnPropNames(cb)[0]])((mod = { exports: {} }).exports, mod), mod.exports;
  };
  var __export = (target, all) => {
    for (var name in all)
      __defProp(target, name, { get: all[name], enumerable: true });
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
  var __toCommonJS = (mod) => __copyProps(__defProp({}, "__esModule", { value: true }), mod);

  // package-external:@wordpress/data
  var require_data = __commonJS({
    "package-external:@wordpress/data"(exports, module) {
      module.exports = window.wp.data;
    }
  });

  // package-external:@wordpress/api-fetch
  var require_api_fetch = __commonJS({
    "package-external:@wordpress/api-fetch"(exports, module) {
      module.exports = window.wp.apiFetch;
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

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // package-external:@wordpress/element
  var require_element = __commonJS({
    "package-external:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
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

  // node_modules/.pnpm/@emotion+memoize@0.9.0/node_modules/@emotion/memoize/dist/emotion-memoize.esm.js
  function memoize(fn) {
    var cache = /* @__PURE__ */ Object.create(null);
    return function(arg) {
      if (cache[arg] === void 0) cache[arg] = fn(arg);
      return cache[arg];
    };
  }
  var init_emotion_memoize_esm = __esm({
    "node_modules/.pnpm/@emotion+memoize@0.9.0/node_modules/@emotion/memoize/dist/emotion-memoize.esm.js"() {
    }
  });

  // node_modules/.pnpm/@emotion+is-prop-valid@1.3.1/node_modules/@emotion/is-prop-valid/dist/emotion-is-prop-valid.esm.js
  var emotion_is_prop_valid_esm_exports = {};
  __export(emotion_is_prop_valid_esm_exports, {
    default: () => isPropValid
  });
  var reactPropsRegex, isPropValid;
  var init_emotion_is_prop_valid_esm = __esm({
    "node_modules/.pnpm/@emotion+is-prop-valid@1.3.1/node_modules/@emotion/is-prop-valid/dist/emotion-is-prop-valid.esm.js"() {
      init_emotion_memoize_esm();
      reactPropsRegex = /^((children|dangerouslySetInnerHTML|key|ref|autoFocus|defaultValue|defaultChecked|innerHTML|suppressContentEditableWarning|suppressHydrationWarning|valueLink|abbr|accept|acceptCharset|accessKey|action|allow|allowUserMedia|allowPaymentRequest|allowFullScreen|allowTransparency|alt|async|autoComplete|autoPlay|capture|cellPadding|cellSpacing|challenge|charSet|checked|cite|classID|className|cols|colSpan|content|contentEditable|contextMenu|controls|controlsList|coords|crossOrigin|data|dateTime|decoding|default|defer|dir|disabled|disablePictureInPicture|disableRemotePlayback|download|draggable|encType|enterKeyHint|fetchpriority|fetchPriority|form|formAction|formEncType|formMethod|formNoValidate|formTarget|frameBorder|headers|height|hidden|high|href|hrefLang|htmlFor|httpEquiv|id|inputMode|integrity|is|keyParams|keyType|kind|label|lang|list|loading|loop|low|marginHeight|marginWidth|max|maxLength|media|mediaGroup|method|min|minLength|multiple|muted|name|nonce|noValidate|open|optimum|pattern|placeholder|playsInline|poster|preload|profile|radioGroup|readOnly|referrerPolicy|rel|required|reversed|role|rows|rowSpan|sandbox|scope|scoped|scrolling|seamless|selected|shape|size|sizes|slot|span|spellCheck|src|srcDoc|srcLang|srcSet|start|step|style|summary|tabIndex|target|title|translate|type|useMap|value|width|wmode|wrap|about|datatype|inlist|prefix|property|resource|typeof|vocab|autoCapitalize|autoCorrect|autoSave|color|incremental|fallback|inert|itemProp|itemScope|itemType|itemID|itemRef|on|option|results|security|unselectable|accentHeight|accumulate|additive|alignmentBaseline|allowReorder|alphabetic|amplitude|arabicForm|ascent|attributeName|attributeType|autoReverse|azimuth|baseFrequency|baselineShift|baseProfile|bbox|begin|bias|by|calcMode|capHeight|clip|clipPathUnits|clipPath|clipRule|colorInterpolation|colorInterpolationFilters|colorProfile|colorRendering|contentScriptType|contentStyleType|cursor|cx|cy|d|decelerate|descent|diffuseConstant|direction|display|divisor|dominantBaseline|dur|dx|dy|edgeMode|elevation|enableBackground|end|exponent|externalResourcesRequired|fill|fillOpacity|fillRule|filter|filterRes|filterUnits|floodColor|floodOpacity|focusable|fontFamily|fontSize|fontSizeAdjust|fontStretch|fontStyle|fontVariant|fontWeight|format|from|fr|fx|fy|g1|g2|glyphName|glyphOrientationHorizontal|glyphOrientationVertical|glyphRef|gradientTransform|gradientUnits|hanging|horizAdvX|horizOriginX|ideographic|imageRendering|in|in2|intercept|k|k1|k2|k3|k4|kernelMatrix|kernelUnitLength|kerning|keyPoints|keySplines|keyTimes|lengthAdjust|letterSpacing|lightingColor|limitingConeAngle|local|markerEnd|markerMid|markerStart|markerHeight|markerUnits|markerWidth|mask|maskContentUnits|maskUnits|mathematical|mode|numOctaves|offset|opacity|operator|order|orient|orientation|origin|overflow|overlinePosition|overlineThickness|panose1|paintOrder|pathLength|patternContentUnits|patternTransform|patternUnits|pointerEvents|points|pointsAtX|pointsAtY|pointsAtZ|preserveAlpha|preserveAspectRatio|primitiveUnits|r|radius|refX|refY|renderingIntent|repeatCount|repeatDur|requiredExtensions|requiredFeatures|restart|result|rotate|rx|ry|scale|seed|shapeRendering|slope|spacing|specularConstant|specularExponent|speed|spreadMethod|startOffset|stdDeviation|stemh|stemv|stitchTiles|stopColor|stopOpacity|strikethroughPosition|strikethroughThickness|string|stroke|strokeDasharray|strokeDashoffset|strokeLinecap|strokeLinejoin|strokeMiterlimit|strokeOpacity|strokeWidth|surfaceScale|systemLanguage|tableValues|targetX|targetY|textAnchor|textDecoration|textRendering|textLength|to|transform|u1|u2|underlinePosition|underlineThickness|unicode|unicodeBidi|unicodeRange|unitsPerEm|vAlphabetic|vHanging|vIdeographic|vMathematical|values|vectorEffect|version|vertAdvY|vertOriginX|vertOriginY|viewBox|viewTarget|visibility|widths|wordSpacing|writingMode|x|xHeight|x1|x2|xChannelSelector|xlinkActuate|xlinkArcrole|xlinkHref|xlinkRole|xlinkShow|xlinkTitle|xlinkType|xmlBase|xmlns|xmlnsXlink|xmlLang|xmlSpace|y|y1|y2|yChannelSelector|z|zoomAndPan|for|class|autofocus)|(([Dd][Aa][Tt][Aa]|[Aa][Rr][Ii][Aa]|x)-.*))$/;
      isPropValid = /* @__PURE__ */ memoize(
        function(prop) {
          return reactPropsRegex.test(prop) || prop.charCodeAt(0) === 111 && prop.charCodeAt(1) === 110 && prop.charCodeAt(2) < 91;
        }
        /* Z+1 */
      );
    }
  });

  // packages/block-components/src/store/enrollment-store.ts
  var import_data = __toESM(require_data(), 1);
  var import_api_fetch = __toESM(require_api_fetch(), 1);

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
    const errorMessage2 = getErrorMessage(error);
    const errorCode = getErrorCode(error);
    if (isUnauthorizedError(errorMessage2, errorCode)) {
      return {
        type: "unauthorized",
        message: errorMessage2 || "User is not authenticated"
      };
    }
    if (isNotEnrolledError(errorMessage2, errorCode, error)) {
      return {
        type: "not_enrolled",
        message: errorMessage2 || "User is not enrolled in the loyalty program"
      };
    }
    return {
      type: "unknown",
      message: errorMessage2 || "An unexpected error occurred"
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
  var DEFAULT_STATE = getInitialState();
  var actions = {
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
  var selectors = {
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
  var createResolvers = (storeDispatch, storeSelect) => {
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
        const response = await (0, import_api_fetch.default)({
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
  function reducer(state = DEFAULT_STATE, action) {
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
  var storeConfig = {
    reducer,
    actions,
    selectors,
    resolvers: createResolvers(import_data.dispatch, import_data.select)
  };
  var enrollmentStore = (0, import_data.createReduxStore)(
    ENROLLMENT_STORE_NAME,
    storeConfig
  );
  if (!(0, import_data.select)(enrollmentStore)) {
    (0, import_data.register)(enrollmentStore);
  }

  // packages/block-components/src/store/cart-store.ts
  var import_data2 = __toESM(require_data(), 1);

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
      const errorMessage2 = err?.message ?? unknownErr?.message ?? "Unknown error occurred";
      return {
        data: null,
        error: {
          status,
          statusText,
          data: errorMessage2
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

  // packages/block-components/src/store/cart-store.ts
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
  var createResolvers2 = (storeDispatch, storeSelect) => {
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
          const errorMessage2 = error instanceof Error ? error.message : "Failed to load cart";
          setError(errorMessage2);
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
    resolvers: createResolvers2(import_data2.dispatch, import_data2.select)
  };
  var cartStore = (0, import_data2.createReduxStore)(
    CART_STORE_NAME,
    storeConfig2
  );
  if (!(0, import_data2.select)(cartStore)) {
    (0, import_data2.register)(cartStore);
  }

  // packages/block-components/src/auth/auth-store.ts
  var import_data3 = __toESM(require_data(), 1);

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
  function transition(state, event, intent, signupAllowed = true) {
    switch (state.stage) {
      case "emailEntry":
        if (event.type === "emailLookupResult" && event.exists) {
          return {
            ...state,
            stage: "password",
            error: null,
            canFlipToSignup: false
          };
        }
        if (event.type === "emailLookupResult" && !event.exists) {
          if (!signupAllowed) {
            return {
              ...state,
              stage: "emailEntry",
              error: (0, import_i18n.__)(
                "Creating an account is not available on this site right now.",
                "leat-crm"
              ),
              canFlipToSignup: false
            };
          }
          if (intent === "signin") {
            return {
              ...state,
              stage: "emailEntry",
              error: (0, import_i18n.__)(
                "We couldn't find an account with that email.",
                "leat-crm"
              ),
              canFlipToSignup: true
            };
          }
          return {
            ...state,
            stage: "createAccount",
            error: null,
            canFlipToSignup: false
          };
        }
        if (event.type === "flipToSignup" && signupAllowed) {
          return {
            ...state,
            stage: "createAccount",
            error: null,
            canFlipToSignup: false
          };
        }
        return state;
      case "password":
        if (event.type === "loginSuccess" && event.isEnrolled) {
          return { ...state, stage: "success", error: null };
        }
        if (event.type === "loginSuccess" && !event.isEnrolled) {
          return {
            ...state,
            stage: "joinExisting",
            prefillFirstName: event.firstName,
            prefillLastName: event.lastName,
            error: null
          };
        }
        if (event.type === "backToEmail") {
          return { ...state, stage: "emailEntry", email: "", error: null };
        }
        return state;
      case "createAccount":
        if (event.type === "registerSuccess") {
          return { ...state, stage: "success", error: null };
        }
        if (event.type === "checkEmailRequired") {
          return { ...state, stage: "checkEmail", error: null };
        }
        if (event.type === "emailExistsError") {
          return { ...state, stage: "password", error: null };
        }
        if (event.type === "backToEmail") {
          return { ...state, stage: "emailEntry", email: "", error: null };
        }
        return state;
      case "joinExisting":
        if (event.type === "joinSuccess") {
          return { ...state, stage: "success", error: null };
        }
        return state;
      case "checkEmail":
        return state;
      case "success":
        return state;
      default:
        return state;
    }
  }

  // packages/block-components/src/auth/auth-utils.ts
  var import_api_fetch3 = __toESM(require_api_fetch(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  function isSignupAllowed() {
    return window.leat?.allow_signup_from_modal !== "off";
  }
  var EMAIL_REGEX = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  function validateEmail(email) {
    if (!email.trim()) {
      return (0, import_i18n2.__)("Email address is required.", "leat-crm");
    }
    if (!EMAIL_REGEX.test(email)) {
      return (0, import_i18n2.__)("Please enter a valid email address.", "leat-crm");
    }
    return null;
  }
  var FRIENDLY = {
    invalid_email: () => (0, import_i18n2.__)("Please enter a valid email address.", "leat-crm"),
    invalid_credentials: () => (0, import_i18n2.__)("Email or password is incorrect.", "leat-crm")
  };
  function extractApiError(err) {
    if (err instanceof TypeError) {
      return (0, import_i18n2.__)(
        "Couldn't reach the server. Check your connection and try again.",
        "leat-crm"
      );
    }
    if (err instanceof Error) {
      return (0, import_i18n2.__)("Something went wrong. Please try again.", "leat-crm");
    }
    const apiErr = err;
    if (apiErr?.code === "too_many_attempts") {
      if (apiErr.data?.scope === "account") {
        return (0, import_i18n2.__)(
          "Too many failed attempts on this account. Please try again in an hour or reset your password.",
          "leat-crm"
        );
      }
      return (0, import_i18n2.__)(
        "Too many sign-in attempts. Please wait a minute and try again.",
        "leat-crm"
      );
    }
    if (apiErr?.code && FRIENDLY[apiErr.code]) {
      return FRIENDLY[apiErr.code]();
    }
    if (apiErr?.message) {
      return apiErr.message;
    }
    return (0, import_i18n2.__)("Something went wrong. Please try again.", "leat-crm");
  }
  function handleApiErrorOrReload(err) {
    const code = err?.code;
    if (code === "rest_cookie_invalid_nonce") {
      if (typeof window !== "undefined") window.location.reload();
      return null;
    }
    return extractApiError(err);
  }
  function applyNewNonce(nonce) {
    if (!nonce) return;
    if (typeof window !== "undefined") {
      window.wpApiSettings = { ...window.wpApiSettings ?? {}, nonce };
    }
    const middleware = import_api_fetch3.default.nonceMiddleware;
    if (middleware) {
      middleware.nonce = nonce;
    }
  }

  // packages/block-components/src/auth/auth-store.ts
  var AUTH_STORE_NAME = "leat/auth";
  var DEFAULT_STATE3 = {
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
  function reducer3(state = DEFAULT_STATE3, action) {
    switch (action.type) {
      case "OPEN":
        return {
          ...DEFAULT_STATE3,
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
  var actions3 = {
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
  var selectors3 = {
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
  var storeConfig3 = { reducer: reducer3, actions: actions3, selectors: selectors3 };
  var authStore = (0, import_data3.createReduxStore)(
    AUTH_STORE_NAME,
    storeConfig3
  );
  if (!(0, import_data3.select)(authStore)) {
    (0, import_data3.register)(authStore);
  }

  // packages/loyalty-heading/src/view.tsx
  var import_react4 = __toESM(require_react(), 1);

  // packages/block-components/src/hooks/use-enrollment.ts
  var import_react = __toESM(require_react(), 1);
  var import_data4 = __toESM(require_data(), 1);
  function useEnrollment() {
    const data = (0, import_data4.useSelect)((select5) => {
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
    const { invalidateResolution } = (0, import_data4.useDispatch)("core/data");
    const refetch = () => {
      invalidateResolution(ENROLLMENT_STORE_NAME, "getContact", []);
    };
    return {
      ...data,
      refetch
    };
  }
  function useHasEnrollmentData() {
    const { isLoading, status, credits } = useEnrollment();
    const [hasData, setHasData] = import_react.default.useState(false);
    import_react.default.useEffect(() => {
      if (!isLoading && status === "enrolled" && credits !== void 0) {
        setHasData(true);
      }
    }, [isLoading, status, credits]);
    return hasData;
  }

  // node_modules/.pnpm/clsx@2.1.1/node_modules/clsx/dist/clsx.mjs
  function r(e) {
    var t, f2, n = "";
    if ("string" == typeof e || "number" == typeof e) n += e;
    else if ("object" == typeof e) if (Array.isArray(e)) {
      var o = e.length;
      for (t = 0; t < o; t++) e[t] && (f2 = r(e[t])) && (n && (n += " "), n += f2);
    } else for (f2 in e) e[f2] && (n && (n += " "), n += f2);
    return n;
  }
  function clsx() {
    for (var e, t, f2 = 0, n = "", o = arguments.length; f2 < o; f2++) (e = arguments[f2]) && (t = r(e)) && (n && (n += " "), n += t);
    return n;
  }
  var clsx_default = clsx;

  // packages/block-components/src/skeleton/index.tsx
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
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
    return /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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

  // packages/block-components/src/skeleton/patterns/heading.tsx
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  var HeadingSkeleton = ({
    level = 2,
    width = "60%",
    ariaMessage = "Loading heading...",
    className = ""
  }) => {
    const headingSizes = {
      1: "2.5em",
      // h1
      2: "2em",
      // h2
      3: "1.75em",
      // h3
      4: "1.5em",
      // h4
      5: "1.25em",
      // h5
      6: "1em"
      // h6
    };
    const height = headingSizes[level] || headingSizes[2];
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
      Skeleton,
      {
        width,
        height,
        ariaMessage,
        className
      }
    );
  };

  // packages/block-components/src/skeleton/patterns/paragraph.tsx
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
  var ParagraphSkeleton = ({
    width = "100%",
    ariaMessage = "Loading paragraph...",
    className = "",
    lines = 1
  }) => {
    if (lines === 1) {
      return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
        Skeleton,
        {
          width,
          height: "1em",
          ariaMessage,
          className
        }
      );
    }
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("div", { className, style: { display: "flex", flexDirection: "column", gap: "0.5em" }, children: Array.from({ length: lines }).map((_, index) => /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
      Skeleton,
      {
        width: index === lines - 1 ? "80%" : "100%",
        height: "1em",
        ariaMessage: index === 0 ? ariaMessage : void 0
      },
      index
    )) });
  };

  // packages/block-components/src/skeleton/patterns/spend-rules.tsx
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
  var SpendRulesGridSkeleton = ({
    columns = 3,
    ariaMessage = "Loading rewards..."
  }) => /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(
    "div",
    {
      className: "leat-spend-rules-list__grid",
      style: { gridTemplateColumns: `repeat(${columns}, 1fr)` },
      "aria-live": "polite",
      "aria-label": ariaMessage,
      children: Array.from({ length: columns }).map((_, i) => /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(SpendRuleCardSkeleton, {}, i))
    }
  );
  var SpendRuleCardSkeleton = () => /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)("div", { className: "leat-item leat-item--skeleton", children: [
    /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { style: { position: "absolute", top: "12px", right: "12px" }, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "80px", height: "24px", borderRadius: "12px" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)("div", { className: "leat-item__content", children: [
      /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { style: { width: "100%", height: "200px", marginBottom: "0.25rem" }, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "100%", height: "100%", borderRadius: "6px" }) }),
      /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { style: { marginBottom: "8px", textAlign: "center" }, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "80%", height: "20px", style: { margin: "0 auto" } }) }),
      /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)("div", { style: { marginBottom: "8px", textAlign: "center" }, children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "90%", height: "14px", style: { margin: "0 auto 4px" } }),
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "70%", height: "14px", style: { margin: "0 auto" } })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime4.jsxs)("div", { style: { width: "100%", marginTop: "16px", padding: "12px 0" }, children: [
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "100%", height: "8px", borderRadius: "4px", style: { marginBottom: "8px" } }),
        /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "60%", height: "13px", style: { margin: "0 auto" } })
      ] })
    ] }),
    /* @__PURE__ */ (0, import_jsx_runtime4.jsx)("div", { className: "leat-item__actions", style: { marginTop: "1rem" }, children: /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(Skeleton, { width: "100%", height: "40px", borderRadius: "4px" }) })
  ] });

  // packages/block-components/src/skeleton/patterns/earn-rules.tsx
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
  var EarnRulesGridSkeleton = ({
    columns = 3,
    ariaMessage = "Loading earn rules..."
  }) => /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(
    "div",
    {
      className: "leat-earn-rules-list__grid",
      style: { gridTemplateColumns: `repeat(${columns}, 1fr)` },
      "aria-live": "polite",
      "aria-label": ariaMessage,
      children: Array.from({ length: columns }).map((_, i) => /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(EarnRuleCardSkeleton, {}, i))
    }
  );
  var EarnRuleCardSkeleton = () => /* @__PURE__ */ (0, import_jsx_runtime5.jsxs)("div", { className: "leat-earn-rule-card leat-earn-rule-card--skeleton", children: [
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("div", { className: "leat-earn-rule-card__icon", children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Skeleton, { width: "64px", height: "64px", borderRadius: "50%" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("div", { className: "leat-earn-rule-card__label", children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(ParagraphSkeleton, { lines: 2 }) }),
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("div", { className: "leat-earn-rule-card__credits", children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Skeleton, { width: "80px", height: "24px" }) }),
    /* @__PURE__ */ (0, import_jsx_runtime5.jsx)("div", { className: "leat-earn-rule-card__action", children: /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Skeleton, { width: "100%", height: "36px", borderRadius: "4px" }) })
  ] });

  // packages/block-components/src/dynamic-text/index.tsx
  var import_react2 = __toESM(require_react(), 1);

  // node_modules/.pnpm/@number-flow+react@0.5.10_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@number-flow/react/dist/index.mjs
  var React3 = __toESM(require_react(), 1);

  // node_modules/.pnpm/esm-env@1.2.2/node_modules/esm-env/true.js
  var true_default = true;

  // node_modules/.pnpm/esm-env@1.2.2/node_modules/esm-env/dev-fallback.js
  var node_env = globalThis.process?.env?.NODE_ENV;
  var dev_fallback_default = node_env && !node_env.toLowerCase().startsWith("prod");

  // node_modules/.pnpm/number-flow@0.5.8/node_modules/number-flow/dist/lite-BTIaQdTe.mjs
  var u = (n, t, e) => {
    const i = document.createElement(n), [s, a] = Array.isArray(t) ? [void 0, t] : [t, e];
    return s && Object.assign(i, s), a == null || a.forEach((r2) => i.appendChild(r2)), i;
  };
  var F = (n, t) => {
    var e;
    return t === "left" ? n.offsetLeft : (((e = n.offsetParent instanceof HTMLElement ? n.offsetParent : null) == null ? void 0 : e.offsetWidth) ?? 0) - n.offsetWidth - n.offsetLeft;
  };
  var H = (n) => n.offsetWidth > 0 && n.offsetHeight > 0;
  var st = (n, t) => {
    true_default && !customElements.get(n) && customElements.define(n, t);
  };
  function X(n, t, { reverse: e = false } = {}) {
    const i = n.length;
    for (let s = e ? i - 1 : 0; e ? s >= 0 : s < i; e ? s-- : s++)
      t(n[s], s);
  }
  function nt(n, t, e, i) {
    const s = t.formatToParts(n);
    e && s.unshift({ type: "prefix", value: e }), i && s.push({ type: "suffix", value: i });
    const a = [], r2 = [], o = [], c = [], d = {}, p = (h) => `${h}:${d[h] = (d[h] ?? -1) + 1}`;
    let x = "", g = false, y = false;
    for (const h of s) {
      x += h.value;
      const l2 = h.type === "minusSign" || h.type === "plusSign" ? "sign" : h.type;
      l2 === "integer" ? (g = true, r2.push(...h.value.split("").map((C) => ({ type: l2, value: parseInt(C) })))) : l2 === "group" ? r2.push({ type: l2, value: h.value }) : l2 === "decimal" ? (y = true, o.push({ type: l2, value: h.value, key: p(l2) })) : l2 === "fraction" ? o.push(...h.value.split("").map((C) => ({
        type: l2,
        value: parseInt(C),
        key: p(l2),
        pos: -1 - d[l2]
      }))) : (g || y ? c : a).push({
        type: l2,
        value: h.value,
        key: p(l2)
      });
    }
    const T = [];
    for (let h = r2.length - 1; h >= 0; h--) {
      const l2 = r2[h];
      T.unshift(l2.type === "integer" ? {
        ...l2,
        key: p(l2.type),
        pos: d[l2.type]
      } : {
        ...l2,
        key: p(l2.type)
      });
    }
    return {
      pre: a,
      integer: T,
      fraction: o,
      post: c,
      valueAsString: x,
      value: typeof n == "string" ? parseFloat(n) : n
    };
  }
  var I = String.raw;
  var V = String.raw;
  var O = true_default && (() => {
    try {
      document.createElement("div").animate({ opacity: 0 }, { easing: "linear(0, 1)" });
    } catch {
      return false;
    }
    return true;
  })();
  var z = true_default && typeof CSS < "u" && CSS.supports && CSS.supports("line-height", "mod(1,1)");
  var A = true_default && typeof matchMedia < "u" ? matchMedia("(prefers-reduced-motion: reduce)") : null;
  var $ = "--_number-flow-d-opacity";
  var U = "--_number-flow-d-width";
  var S = "--_number-flow-dx";
  var j = "--_number-flow-d";
  var Y = (() => {
    try {
      return CSS.registerProperty({
        name: $,
        syntax: "<number>",
        inherits: false,
        initialValue: "0"
      }), CSS.registerProperty({
        name: S,
        syntax: "<length>",
        inherits: true,
        initialValue: "0px"
      }), CSS.registerProperty({
        name: U,
        syntax: "<number>",
        inherits: false,
        initialValue: "0"
      }), CSS.registerProperty({
        name: j,
        syntax: "<number>",
        inherits: true,
        initialValue: "0"
      }), true;
    } catch {
      return false;
    }
  })();
  var P = "var(--number-flow-char-height, 1em)";
  var f = "var(--number-flow-mask-height, 0.25em)";
  var k = `calc(${f} / 2)`;
  var E = "var(--number-flow-mask-width, 0.5em)";
  var m = `calc(${E} / var(--scale-x))`;
  var w = "#000 0, transparent 71%";
  var M = V`:host{display:inline-block;direction:ltr;white-space:nowrap;isolation:isolate;line-height:${P} !important}.number,.number__inner{display:inline-block;transform-origin:left top}:host([data-will-change]) :is(.number,.number__inner,.section,.digit,.digit__num,.symbol){will-change:transform}.number{--scale-x:calc(1 + var(${U}) / var(--width));transform:translateX(var(${S})) scaleX(var(--scale-x));margin:0 calc(-1 * ${E});position:relative;-webkit-mask-image:linear-gradient(to right,transparent 0,#000 ${m},#000 calc(100% - ${m}),transparent ),linear-gradient(to bottom,transparent 0,#000 ${f},#000 calc(100% - ${f}),transparent 100% ),radial-gradient(at bottom right,${w}),radial-gradient(at bottom left,${w}),radial-gradient(at top left,${w}),radial-gradient(at top right,${w});-webkit-mask-size:100% calc(100% - ${f} * 2),calc(100% - ${m} * 2) 100%,${m} ${f},${m} ${f},${m} ${f},${m} ${f};-webkit-mask-position:center,center,top left,top right,bottom right,bottom left;-webkit-mask-repeat:no-repeat}.number__inner{padding:${k} ${E};transform:scaleX(calc(1 / var(--scale-x))) translateX(calc(-1 * var(${S})))}:host > :not(.number){z-index:5}.section,.symbol{display:inline-block;position:relative;isolation:isolate}.section::after{content:'\200b';display:inline-block}.section--justify-left{transform-origin:center left}.section--justify-right{transform-origin:center right}.section > [inert],.symbol > [inert]{margin:0 !important;position:absolute !important;z-index:-1}.digit{display:inline-block;position:relative;--c:var(--current) + var(${j})}.digit__num,.number .section::after{padding:${k} 0}.digit__num{display:inline-block;--offset-raw:mod(var(--length) + var(--n) - mod(var(--c),var(--length)),var(--length));--offset:calc( var(--offset-raw) - var(--length) * round(down,var(--offset-raw) / (var(--length) / 2),1) );--y:clamp(-100%,var(--offset) * 100%,100%);transform:translateY(var(--y))}.digit__num[inert]{position:absolute;top:0;left:50%;transform:translateX(-50%) translateY(var(--y))}.digit:not(.is-spinning) .digit__num[inert]{display:none}.symbol__value{display:inline-block;mix-blend-mode:plus-lighter;white-space:pre}.section--justify-left .symbol > [inert]{left:0}.section--justify-right .symbol > [inert]{right:0}.animate-presence{opacity:calc(1 + var(${$}))}`;
  var G = true_default ? HTMLElement : class {
  };
  var K = V`:host{display:inline-block;direction:ltr;white-space:nowrap;line-height:${P} !important}span{display:inline-block}:host([data-will-change]) span{will-change:transform}.number,.digit{padding:${k} 0}.symbol{white-space:pre}`;
  var Z = (n) => `<span class="${n.type === "integer" || n.type === "fraction" ? "digit" : "symbol"}" part="${n.type === "integer" || n.type === "fraction" ? `digit ${n.type}-digit` : `symbol ${n.type}`}">${n.value}</span>`;
  var v = (n, t) => `<span part="${t}">${n.reduce((e, i) => e + Z(i), "")}</span>`;
  var at = (n) => (
    // shadowroot="open" non-standard attribute for old Chrome:
    I`<template shadowroot="open" shadowrootmode="open"
			><style>
				${K}</style
			><span role="img" aria-label="${n.valueAsString}"
				>${v(n.pre, "left")}<span part="number" class="number"
					>${v(n.integer, "integer")}${v(n.fraction, "fraction")}</span
				>${v(n.post, "right")}</span
			></template
		><span
			style="font-kerning: none; display: inline-block; line-height: ${P} !important; padding: ${f} 0;"
			>${n.valueAsString}</span
		>`
  );
  var q = z && O && Y;
  var b;
  var J = class extends G {
    constructor() {
      super(), this.created = false, this.batched = false;
      const { animated: t, ...e } = this.constructor.defaultProps;
      this._animated = this.computedAnimated = t, Object.assign(this, e);
    }
    get animated() {
      return this._animated;
    }
    set animated(t) {
      var e;
      this.animated !== t && (this._animated = t, (e = this.shadowRoot) == null || e.getAnimations().forEach((i) => i.finish()));
    }
    /**
     * @internal
     */
    set data(t) {
      var o;
      if (t == null)
        return;
      const { pre: e, integer: i, fraction: s, post: a, value: r2 } = t;
      if (this.created) {
        const c = this._data;
        this._data = t, this.computedTrend = typeof this.trend == "function" ? this.trend(c.value, r2) : this.trend, this.computedAnimated = q && this._animated && (!this.respectMotionPreference || !(A != null && A.matches)) && // https://github.com/barvian/number-flow/issues/9
        H(this), (o = this.plugins) == null || o.forEach((d) => {
          var p;
          return (p = d.onUpdate) == null ? void 0 : p.call(d, t, c, this);
        }), this.batched || this.willUpdate(), this._pre.update(e), this._num.update({ integer: i, fraction: s }), this._post.update(a), this.batched || this.didUpdate();
      } else {
        this._data = t, this.attachShadow({ mode: "open" });
        try {
          this._internals ?? (this._internals = this.attachInternals()), this._internals.role = "img";
        } catch {
        }
        if (typeof CSSStyleSheet < "u" && this.shadowRoot.adoptedStyleSheets)
          b || (b = new CSSStyleSheet(), b.replaceSync(M)), this.shadowRoot.adoptedStyleSheets = [b];
        else {
          const c = document.createElement("style");
          c.textContent = M, this.shadowRoot.appendChild(c);
        }
        this._pre = new N(this, e, {
          justify: "right",
          part: "left"
        }), this.shadowRoot.appendChild(this._pre.el), this._num = new Q(this, i, s), this.shadowRoot.appendChild(this._num.el), this._post = new N(this, a, {
          justify: "left",
          part: "right"
        }), this.shadowRoot.appendChild(this._post.el), this.created = true;
      }
      try {
        this._internals.ariaLabel = t.valueAsString;
      } catch {
      }
    }
    /**
     * @internal
     */
    willUpdate() {
      this._pre.willUpdate(), this._num.willUpdate(), this._post.willUpdate();
    }
    /**
     * @internal
     */
    didUpdate() {
      if (!this.computedAnimated)
        return;
      this._abortAnimationsFinish ? this._abortAnimationsFinish.abort() : this.dispatchEvent(new Event("animationsstart")), this._pre.didUpdate(), this._num.didUpdate(), this._post.didUpdate();
      const t = new AbortController();
      Promise.all(this.shadowRoot.getAnimations().map((e) => e.finished)).then(() => {
        t.signal.aborted || (this.dispatchEvent(new Event("animationsfinish")), this._abortAnimationsFinish = void 0);
      }), this._abortAnimationsFinish = t;
    }
  };
  J.defaultProps = {
    transformTiming: {
      duration: 900,
      // Make sure to keep this minified:
      easing: "linear(0,.005,.019,.039,.066,.096,.129,.165,.202,.24,.278,.316,.354,.39,.426,.461,.494,.526,.557,.586,.614,.64,.665,.689,.711,.731,.751,.769,.786,.802,.817,.831,.844,.856,.867,.877,.887,.896,.904,.912,.919,.925,.931,.937,.942,.947,.951,.955,.959,.962,.965,.968,.971,.973,.976,.978,.98,.981,.983,.984,.986,.987,.988,.989,.99,.991,.992,.992,.993,.994,.994,.995,.995,.996,.996,.9963,.9967,.9969,.9972,.9975,.9977,.9979,.9981,.9982,.9984,.9985,.9987,.9988,.9989,1)"
    },
    spinTiming: void 0,
    opacityTiming: { duration: 450, easing: "ease-out" },
    animated: true,
    trend: (n, t) => Math.sign(t - n),
    respectMotionPreference: true,
    plugins: void 0,
    digits: void 0
  };
  var Q = class {
    constructor(t, e, i, { className: s, ...a } = {}) {
      this.flow = t, this._integer = new L(t, e, {
        justify: "right",
        part: "integer"
      }), this._fraction = new L(t, i, {
        justify: "left",
        part: "fraction"
      }), this._inner = u("span", {
        className: "number__inner"
      }, [this._integer.el, this._fraction.el]), this.el = u("span", {
        ...a,
        part: "number",
        className: `number ${s ?? ""}`
      }, [this._inner]);
    }
    willUpdate() {
      this._prevWidth = this.el.offsetWidth, this._prevLeft = this.el.getBoundingClientRect().left, this._integer.willUpdate(), this._fraction.willUpdate();
    }
    update({ integer: t, fraction: e }) {
      this._integer.update(t), this._fraction.update(e);
    }
    didUpdate() {
      const t = this.el.getBoundingClientRect();
      this._integer.didUpdate(), this._fraction.didUpdate();
      const e = this._prevLeft - t.left, i = this.el.offsetWidth, s = this._prevWidth - i;
      this.el.style.setProperty("--width", String(i)), this.el.animate({
        [S]: [`${e}px`, "0px"],
        [U]: [s, 0]
      }, {
        ...this.flow.transformTiming,
        composite: "accumulate"
      });
    }
  };
  var W = class {
    constructor(t, e, { justify: i, className: s, ...a }, r2) {
      this.flow = t, this.children = /* @__PURE__ */ new Map(), this.onCharRemove = (c) => () => {
        this.children.delete(c);
      }, this.justify = i;
      const o = e.map((c) => this.addChar(c).el);
      this.el = u("span", {
        ...a,
        className: `section section--justify-${i} ${s ?? ""}`
      }, r2 ? r2(o) : o);
    }
    addChar(t, { startDigitsAtZero: e = false, ...i } = {}) {
      const s = t.type === "integer" || t.type === "fraction" ? new D(this, t.type, e ? 0 : t.value, t.pos, {
        ...i,
        onRemove: this.onCharRemove(t.key)
      }) : new tt(this, t.type, t.value, {
        ...i,
        onRemove: this.onCharRemove(t.key)
      });
      return this.children.set(t.key, s), s;
    }
    unpop(t) {
      t.el.removeAttribute("inert"), t.el.style.top = "", t.el.style[this.justify] = "";
    }
    pop(t) {
      t.forEach((e) => {
        e.el.style.top = `${e.el.offsetTop}px`, e.el.style[this.justify] = `${F(e.el, this.justify)}px`;
      }), t.forEach((e) => {
        e.el.setAttribute("inert", ""), e.present = false;
      });
    }
    addNewAndUpdateExisting(t) {
      const e = /* @__PURE__ */ new Map(), i = /* @__PURE__ */ new Map(), s = this.justify === "left", a = s ? "prepend" : "append";
      if (X(t, (r2) => {
        let o;
        this.children.has(r2.key) ? (o = this.children.get(r2.key), i.set(r2, o), this.unpop(o), o.present = true) : (o = this.addChar(r2, { startDigitsAtZero: true, animateIn: true }), e.set(r2, o)), this.el[a](o.el);
      }, { reverse: s }), this.flow.computedAnimated) {
        const r2 = this.el.getBoundingClientRect();
        e.forEach((o) => {
          o.willUpdate(r2);
        });
      }
      e.forEach((r2, o) => {
        r2.update(o.value);
      }), i.forEach((r2, o) => {
        r2.update(o.value);
      });
    }
    willUpdate() {
      const t = this.el.getBoundingClientRect();
      this._prevOffset = t[this.justify], this.children.forEach((e) => e.willUpdate(t));
    }
    didUpdate() {
      const t = this.el.getBoundingClientRect();
      this.children.forEach((s) => s.didUpdate(t));
      const e = t[this.justify], i = this._prevOffset - e;
      i && this.children.size && this.el.animate({
        transform: [`translateX(${i}px)`, "none"]
      }, {
        ...this.flow.transformTiming,
        composite: "accumulate"
      });
    }
  };
  var L = class extends W {
    update(t) {
      const e = /* @__PURE__ */ new Map();
      this.children.forEach((i, s) => {
        t.find((a) => a.key === s) || e.set(s, i), this.unpop(i);
      }), this.addNewAndUpdateExisting(t), e.forEach((i) => {
        i instanceof D && i.update(0);
      }), this.pop(e);
    }
  };
  var N = class extends W {
    update(t) {
      const e = /* @__PURE__ */ new Map();
      this.children.forEach((i, s) => {
        t.find((a) => a.key === s) || e.set(s, i);
      }), this.pop(e), this.addNewAndUpdateExisting(t);
    }
  };
  var R = class {
    constructor(t, e, { onRemove: i, animateIn: s = false } = {}) {
      this.flow = t, this.el = e, this._present = true, this._remove = () => {
        var a;
        this.el.remove(), (a = this._onRemove) == null || a.call(this);
      }, this.el.classList.add("animate-presence"), this.flow.computedAnimated && s && this.el.animate({
        [$]: [-0.9999, 0]
      }, {
        ...this.flow.opacityTiming,
        composite: "accumulate"
      }), this._onRemove = i;
    }
    get present() {
      return this._present;
    }
    set present(t) {
      if (this._present !== t) {
        if (this._present = t, t ? this.el.removeAttribute("inert") : this.el.setAttribute("inert", ""), !this.flow.computedAnimated) {
          t || this._remove();
          return;
        }
        this.el.style.setProperty("--_number-flow-d-opacity", t ? "0" : "-.999"), this.el.animate({
          [$]: t ? [-0.9999, 0] : [0.999, 0]
        }, {
          ...this.flow.opacityTiming,
          composite: "accumulate"
        }), t ? this.flow.removeEventListener("animationsfinish", this._remove) : this.flow.addEventListener("animationsfinish", this._remove, {
          once: true
        });
      }
    }
  };
  var B = class extends R {
    constructor(t, e, i, s) {
      super(t.flow, i, s), this.section = t, this.value = e, this.el = i;
    }
  };
  var D = class extends B {
    constructor(t, e, i, s, a) {
      var d, p;
      const r2 = (((p = (d = t.flow.digits) == null ? void 0 : d[s]) == null ? void 0 : p.max) ?? 9) + 1, o = Array.from({ length: r2 }).map((x, g) => {
        const y = u("span", { className: "digit__num" }, [
          document.createTextNode(String(g))
        ]);
        return g !== i && y.setAttribute("inert", ""), y.style.setProperty("--n", String(g)), y;
      }), c = u("span", {
        part: `digit ${e}-digit`,
        className: "digit"
      }, o);
      c.style.setProperty("--current", String(i)), c.style.setProperty("--length", String(r2)), super(t, i, c, a), this.pos = s, this._onAnimationsFinish = () => {
        this.el.classList.remove("is-spinning");
      }, this._numbers = o, this.length = r2;
    }
    willUpdate(t) {
      const e = this.el.getBoundingClientRect();
      this._prevValue = this.value;
      const i = e[this.section.justify] - t[this.section.justify], s = e.width / 2;
      this._prevCenter = this.section.justify === "left" ? i + s : i - s;
    }
    update(t) {
      this.el.style.setProperty("--current", String(t)), this._numbers.forEach((e, i) => i === t ? e.removeAttribute("inert") : e.setAttribute("inert", "")), this.value = t;
    }
    didUpdate(t) {
      const e = this.el.getBoundingClientRect(), i = e[this.section.justify] - t[this.section.justify], s = e.width / 2, a = this.section.justify === "left" ? i + s : i - s, r2 = this._prevCenter - a;
      r2 && this.el.animate({
        transform: [`translateX(${r2}px)`, "none"]
      }, {
        ...this.flow.transformTiming,
        composite: "accumulate"
      });
      const o = this.getDelta();
      o && (this.el.classList.add("is-spinning"), this.el.animate({
        [j]: [-o, 0]
      }, {
        ...this.flow.spinTiming ?? this.flow.transformTiming,
        composite: "accumulate"
      }), this.flow.addEventListener("animationsfinish", this._onAnimationsFinish, { once: true }));
    }
    getDelta() {
      var i;
      if (this.flow.plugins)
        for (const s of this.flow.plugins) {
          const a = (i = s.getDelta) == null ? void 0 : i.call(s, this.value, this._prevValue, this);
          if (a != null)
            return a;
        }
      const t = this.value - this._prevValue, e = this.flow.computedTrend || Math.sign(t);
      return e < 0 && this.value > this._prevValue ? this.value - this.length - this._prevValue : e > 0 && this.value < this._prevValue ? this.length - this._prevValue + this.value : t;
    }
  };
  var tt = class extends B {
    constructor(t, e, i, s) {
      const a = u("span", {
        className: "symbol__value",
        textContent: i
      });
      super(t, i, u("span", {
        part: `symbol ${e}`,
        className: "symbol"
      }, [a]), s), this.type = e, this._children = /* @__PURE__ */ new Map(), this._onChildRemove = (r2) => () => {
        this._children.delete(r2);
      }, this._children.set(i, new R(this.flow, a, {
        onRemove: this._onChildRemove(i)
      }));
    }
    willUpdate(t) {
      if (this.type === "decimal")
        return;
      const e = this.el.getBoundingClientRect();
      this._prevOffset = e[this.section.justify] - t[this.section.justify];
    }
    update(t) {
      if (this.value !== t) {
        const e = this._children.get(this.value);
        e && (e.present = false);
        const i = this._children.get(t);
        if (i)
          i.present = true;
        else {
          const s = u("span", {
            className: "symbol__value",
            textContent: t
          });
          this.el.appendChild(s), this._children.set(t, new R(this.flow, s, {
            animateIn: true,
            onRemove: this._onChildRemove(t)
          }));
        }
      }
      this.value = t;
    }
    didUpdate(t) {
      if (this.type === "decimal")
        return;
      const i = this.el.getBoundingClientRect()[this.section.justify] - t[this.section.justify], s = this._prevOffset - i;
      s && this.el.animate({
        transform: [`translateX(${s}px)`, "none"]
      }, { ...this.flow.transformTiming, composite: "accumulate" });
    }
  };

  // node_modules/.pnpm/@number-flow+react@0.5.10_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@number-flow/react/dist/NumberFlow-client-48rw3j0J.mjs
  var React2 = __toESM(require_react(), 1);
  var REACT_MAJOR = parseInt(React2.version.match(/^(\d+)\./)?.[1]);
  var isReact19 = REACT_MAJOR >= 19;
  var OBSERVED_ATTRIBUTES = [
    "data",
    "digits"
  ];
  var NumberFlowElement = class extends J {
    attributeChangedCallback(attr, _oldValue, newValue) {
      this[attr] = JSON.parse(newValue);
    }
  };
  NumberFlowElement.observedAttributes = isReact19 ? [] : OBSERVED_ATTRIBUTES;
  st("number-flow-react", NumberFlowElement);
  var formatters = {};
  var serialize = isReact19 ? (p) => p : JSON.stringify;
  function splitProps(props) {
    const { transformTiming, spinTiming, opacityTiming, animated, respectMotionPreference, trend, plugins, ...rest } = props;
    return [
      {
        transformTiming,
        spinTiming,
        opacityTiming,
        animated,
        respectMotionPreference,
        trend,
        plugins
      },
      rest
    ];
  }
  var NumberFlowImpl = class extends React2.Component {
    // Update the non-`data` props to avoid JSON serialization
    // Data needs to be set in render still:
    updateProperties(prevProps) {
      if (!this.el) return;
      this.el.batched = !this.props.isolate;
      const [nonData] = splitProps(this.props);
      Object.entries(nonData).forEach(([k2, v2]) => {
        this.el[k2] = v2 ?? NumberFlowElement.defaultProps[k2];
      });
      if (prevProps?.onAnimationsStart) this.el.removeEventListener("animationsstart", prevProps.onAnimationsStart);
      if (this.props.onAnimationsStart) this.el.addEventListener("animationsstart", this.props.onAnimationsStart);
      if (prevProps?.onAnimationsFinish) this.el.removeEventListener("animationsfinish", prevProps.onAnimationsFinish);
      if (this.props.onAnimationsFinish) this.el.addEventListener("animationsfinish", this.props.onAnimationsFinish);
    }
    componentDidMount() {
      this.updateProperties();
      if (isReact19 && this.el) {
        this.el.digits = this.props.digits;
        this.el.data = this.props.data;
      }
    }
    getSnapshotBeforeUpdate(prevProps) {
      this.updateProperties(prevProps);
      if (prevProps.data !== this.props.data) {
        if (this.props.group) {
          this.props.group.willUpdate();
          return () => this.props.group?.didUpdate();
        }
        if (!this.props.isolate) {
          this.el?.willUpdate();
          return () => this.el?.didUpdate();
        }
      }
      return null;
    }
    componentDidUpdate(_, __28, didUpdate) {
      didUpdate?.();
    }
    handleRef(el) {
      if (this.props.innerRef) this.props.innerRef.current = el;
      this.el = el;
    }
    render() {
      const [_, { innerRef, className, data, willChange, isolate, group, digits, onAnimationsStart, onAnimationsFinish, ...rest }] = splitProps(this.props);
      return (
        // @ts-expect-error missing types
        /* @__PURE__ */ React2.createElement("number-flow-react", {
          ref: this.handleRef,
          "data-will-change": willChange ? "" : void 0,
          // Have to rename this:
          class: className,
          ...rest,
          dangerouslySetInnerHTML: {
            __html: true_default ? "" : at(data)
          },
          suppressHydrationWarning: true,
          digits: serialize(digits),
          // Make sure data is set last, everything else is updated:
          data: serialize(data)
        })
      );
    }
    constructor(props) {
      super(props);
      this.handleRef = this.handleRef.bind(this);
    }
  };
  var NumberFlow = /* @__PURE__ */ React2.forwardRef(function NumberFlow2({ value, locales, format, prefix, suffix, ...props }, _ref) {
    React2.useImperativeHandle(_ref, () => ref.current, []);
    const ref = React2.useRef();
    const group = React2.useContext(NumberFlowGroupContext);
    group?.useRegister(ref);
    const localesString = React2.useMemo(() => locales ? JSON.stringify(locales) : "", [
      locales
    ]);
    const formatString = React2.useMemo(() => format ? JSON.stringify(format) : "", [
      format
    ]);
    const data = React2.useMemo(() => {
      const formatter = formatters[`${localesString}:${formatString}`] ??= new Intl.NumberFormat(locales, format);
      return nt(value, formatter, prefix, suffix);
    }, [
      value,
      localesString,
      formatString,
      prefix,
      suffix
    ]);
    return /* @__PURE__ */ React2.createElement(NumberFlowImpl, {
      ...props,
      group,
      data,
      innerRef: ref
    });
  });
  var NumberFlowGroupContext = /* @__PURE__ */ React2.createContext(void 0);

  // packages/block-components/src/utils/replacers.ts
  var import_i18n3 = __toESM(require_i18n(), 1);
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

  // packages/block-components/src/dynamic-text/index.tsx
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
  function parseTextSegments(text, replacements, animatedKeys) {
    const segments = [];
    let remainingText = text;
    let lastIndex = 0;
    const variableRegex = /{{\s*(\w+)\s*}}/g;
    let match;
    while ((match = variableRegex.exec(text)) !== null) {
      const [fullMatch, variableName] = match;
      const startIndex = match.index;
      if (startIndex > lastIndex) {
        segments.push({
          type: "text",
          content: text.substring(lastIndex, startIndex)
        });
      }
      const value = replacements[variableName];
      const shouldAnimate = animatedKeys.includes(variableName) && typeof value === "number";
      if (shouldAnimate) {
        segments.push({
          type: "animated",
          content: variableName,
          value
        });
      } else {
        segments.push({
          type: "static",
          content: String(value ?? "")
        });
      }
      lastIndex = startIndex + fullMatch.length;
    }
    if (lastIndex < text.length) {
      segments.push({
        type: "text",
        content: text.substring(lastIndex)
      });
    }
    return segments;
  }
  var DynamicText = ({
    text,
    replacements,
    animatedKeys = [],
    enableAnimation = true,
    initialContent,
    as: Wrapper = "span",
    wrapperProps = {}
  }) => {
    const [renderCount, setRenderCount] = (0, import_react2.useState)(0);
    const hasInitialContent = Boolean(initialContent);
    (0, import_react2.useEffect)(() => {
      setRenderCount((prev) => prev + 1);
    }, [replacements]);
    if (hasInitialContent && renderCount === 0) {
      return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Wrapper, { ...wrapperProps, children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("span", { dangerouslySetInnerHTML: { __html: initialContent || "" } }) });
    }
    if (!enableAnimation || animatedKeys.length === 0) {
      const replacementConfig = Object.entries(replacements).map(([key, value]) => ({
        [`{{${key}}}`]: String(value)
      }));
      const replacedText = replaceStrings(text, replacementConfig);
      return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Wrapper, { ...wrapperProps, children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("span", { dangerouslySetInnerHTML: { __html: replacedText } }) });
    }
    const segments = parseTextSegments(text, replacements, animatedKeys);
    const shouldAnimate = enableAnimation && renderCount > 1;
    return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(Wrapper, { ...wrapperProps, children: segments.map((segment, index) => {
      if (segment.type === "animated" && segment.value !== void 0) {
        return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
          NumberFlow,
          {
            value: segment.value,
            animated: shouldAnimate
          },
          `${segment.content}-${index}`
        );
      }
      if (segment.type === "text" || segment.type === "static") {
        return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
          "span",
          {
            dangerouslySetInnerHTML: { __html: segment.content }
          },
          `text-${index}`
        );
      }
      return null;
    }) });
  };

  // packages/block-components/src/utils/block-hydration.ts
  var import_element = __toESM(require_element(), 1);
  function createBlockHydrator(options) {
    const {
      selector: selector2,
      extractAttributes,
      render,
      waitForStores = true,
      preserveInitialContent = true,
      hydrateAll = false
    } = options;
    return function hydrateBlocks() {
      const blocks = document.querySelectorAll(selector2);
      if (blocks.length === 0) {
        return;
      }
      const hydrateBlock = (block) => {
        const initialContent = preserveInitialContent ? block.innerHTML : "";
        const attributes = extractAttributes(block);
        const root = (0, import_element.createRoot)(block);
        root.render(
          render(block, attributes, initialContent)
        );
      };
      if (waitForStores) {
        waitForDataStores(() => {
          blocks.forEach(hydrateBlock);
        });
      } else {
        blocks.forEach(hydrateBlock);
      }
    };
  }
  function waitForDataStores(callback) {
    if (typeof window.wp?.data?.select === "function") {
      callback();
      return;
    }
    let unsubscribe;
    let timeoutId;
    const checkAndRun = () => {
      if (typeof window.wp?.data?.select === "function") {
        if (unsubscribe) unsubscribe();
        if (timeoutId) clearTimeout(timeoutId);
        callback();
      }
    };
    if (typeof window.wp?.data?.subscribe === "function") {
      unsubscribe = window.wp.data.subscribe(checkAndRun);
    }
    timeoutId = setTimeout(() => {
      if (unsubscribe) unsubscribe();
      console.warn(
        "[Block Hydration] WordPress data stores not ready after 5 seconds. Hydrating anyway."
      );
      callback();
    }, 5e3);
    checkAndRun();
  }
  function datasetToBoolean(value, defaultValue2 = false) {
    if (value === void 0) return defaultValue2;
    return value === "true";
  }
  function datasetToNumber(value, defaultValue2) {
    if (value === void 0) return defaultValue2;
    const parsed = Number.parseInt(value, 10);
    return Number.isNaN(parsed) ? defaultValue2 : parsed;
  }
  function autoInitialize(initFn) {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", initFn);
    } else {
      initFn();
    }
  }

  // packages/loyalty-heading/src/view.tsx
  var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);
  var LoyaltyHeadingView = ({ attributes, initialContent }) => {
    const { credits, creditsCurrency } = useEnrollment();
    const hasData = useHasEnrollmentData();
    if (!hasData && !initialContent) {
      return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)("span", { style: { display: "inline-block", minHeight: "1em", width: "100%" }, children: /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
        HeadingSkeleton,
        {
          level: attributes.level,
          ariaMessage: "Loading your rewards balance..."
        }
      ) });
    }
    const enableAnimation = attributes.enableAnimation ?? true;
    const enrolledText = attributes.enrolledText || "Welcome back!";
    return /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(
      DynamicText,
      {
        text: enrolledText,
        replacements: {
          credits,
          credits_currency: creditsCurrency
        },
        animatedKeys: ["credits"],
        enableAnimation,
        initialContent: !hasData ? initialContent : void 0
      }
    );
  };
  var initLoyaltyHeadingBlocks = createBlockHydrator({
    // Only hydrate enrolled user blocks (with dynamic credits)
    selector: '[data-enrollment-status="enrolled"][data-enrolled-text]',
    extractAttributes: (element) => ({
      guestText: element.dataset.guestText || "",
      loggedInNotEnrolledText: element.dataset.loggedInNotEnrolledText || "",
      enrolledText: element.dataset.enrolledText || "",
      level: datasetToNumber(element.dataset.level, 2),
      textAlign: element.dataset.textAlign || "left",
      enableAnimation: datasetToBoolean(element.dataset.enableAnimation, true)
    }),
    render: (_element, attributes, initialContent) => /* @__PURE__ */ (0, import_jsx_runtime7.jsx)(LoyaltyHeadingView, { attributes, initialContent }),
    waitForStores: true,
    preserveInitialContent: true
  });
  autoInitialize(initLoyaltyHeadingBlocks);

  // packages/loyalty-paragraph/src/view.tsx
  var import_react5 = __toESM(require_react(), 1);
  var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);
  var LoyaltyParagraphView = ({ attributes, initialContent }) => {
    const { status, credits, creditsCurrency, isLoading } = useEnrollment();
    const [hasReceivedData, setHasReceivedData] = import_react5.default.useState(false);
    import_react5.default.useEffect(() => {
      if (!isLoading && status === "enrolled" && credits !== void 0) {
        setHasReceivedData(true);
      }
    }, [isLoading, status, credits]);
    if (isLoading && !hasReceivedData && !initialContent) {
      return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)("span", { style: { display: "inline-block", minHeight: "1em", width: "100%" }, children: /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(ParagraphSkeleton, { ariaMessage: "Loading your rewards balance..." }) });
    }
    const enableAnimation = attributes.enableAnimation ?? true;
    const enrolledText = attributes.enrolledText || "";
    return /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(
      DynamicText,
      {
        text: enrolledText,
        replacements: {
          credits,
          credits_currency: creditsCurrency
        },
        animatedKeys: ["credits"],
        enableAnimation,
        initialContent: !hasReceivedData ? initialContent : void 0
      }
    );
  };
  var initLoyaltyParagraphBlocks = createBlockHydrator({
    // Only hydrate enrolled user blocks (with dynamic credits)
    selector: '[data-enrollment-status="enrolled"][data-enrolled-text]',
    extractAttributes: (element) => ({
      guestText: element.dataset.guestText || "",
      loggedInNotEnrolledText: element.dataset.loggedInNotEnrolledText || "",
      enrolledText: element.dataset.enrolledText || "",
      enableAnimation: datasetToBoolean(element.dataset.enableAnimation, true)
    }),
    render: (_element, attributes, initialContent) => /* @__PURE__ */ (0, import_jsx_runtime8.jsx)(LoyaltyParagraphView, { attributes, initialContent }),
    waitForStores: true,
    preserveInitialContent: true
  });
  autoInitialize(initLoyaltyParagraphBlocks);

  // packages/block-components/src/auth/use-auth-modal.ts
  var import_data5 = __toESM(require_data(), 1);
  function openAuthModal(opts) {
    (0, import_data5.dispatch)(authStore).openModal(opts);
  }

  // packages/join-program-button/src/view.tsx
  function initJoinProgramButtonBlocks() {
    const buttons = document.querySelectorAll(
      "button.wp-block-leat-join-program-button[data-text]"
    );
    for (const button of buttons) {
      if (button.dataset.leatJoinBound === "1") continue;
      button.dataset.leatJoinBound = "1";
      const enrollmentStatus = button.dataset.enrollmentStatus || "guest";
      const prefillEmail = button.dataset.email || "";
      const copy = {
        modalTitle: button.dataset.modalTitle || "",
        submitText: button.dataset.submitText || "",
        successTitle: button.dataset.successTitle || "",
        successMessage: button.dataset.successMessage || "",
        accountCreationNote: button.dataset.accountCreationNote || ""
      };
      button.addEventListener("click", (e) => {
        e.preventDefault();
        openAuthModal({
          intent: enrollmentStatus === "guest" ? "signup" : "join",
          prefillEmail,
          copy
        });
      });
    }
  }
  if (typeof document !== "undefined") {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", initJoinProgramButtonBlocks);
    } else {
      initJoinProgramButtonBlocks();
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
  var __spreadValues = (a, b2) => {
    for (var prop in b2 || (b2 = {}))
      if (__hasOwnProp2.call(b2, prop))
        __defNormalProp(a, prop, b2[prop]);
    if (__getOwnPropSymbols)
      for (var prop of __getOwnPropSymbols(b2)) {
        if (__propIsEnum.call(b2, prop))
          __defNormalProp(a, prop, b2[prop]);
      }
    return a;
  };
  var __spreadProps = (a, b2) => __defProps(a, __getOwnPropDescs(b2));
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
  var import_react6 = __toESM(require_react(), 1);
  function setRef(ref, value) {
    if (typeof ref === "function") {
      ref(value);
    } else if (ref) {
      ref.current = value;
    }
  }
  function isValidElementWithRef(element) {
    if (!element) return false;
    if (!(0, import_react6.isValidElement)(element)) return false;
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
      const id3 = activeElement.getAttribute("aria-activedescendant");
      if (id3) {
        const element = getDocument(activeElement).getElementById(id3);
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
      for (const frame2 of Array.from(scope.frames)) {
        children.push(addGlobalEventListener(type, listener, options, frame2));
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
  var React7 = __toESM(require_react(), 1);
  var import_react7 = __toESM(require_react(), 1);
  var _React = __spreadValues({}, React7);
  var useReactId = _React.useId;
  var useReactDeferredValue = _React.useDeferredValue;
  var useReactInsertionEffect = _React.useInsertionEffect;
  var useSafeLayoutEffect = canUseDOM ? import_react7.useLayoutEffect : import_react7.useEffect;
  function useEvent(callback) {
    const ref = (0, import_react7.useRef)(() => {
      throw new Error("Cannot call an event handler while rendering.");
    });
    if (useReactInsertionEffect) {
      useReactInsertionEffect(() => {
        ref.current = callback;
      });
    } else {
      ref.current = callback;
    }
    return (0, import_react7.useCallback)((...args) => {
      var _a;
      return (_a = ref.current) == null ? void 0 : _a.call(ref, ...args);
    }, []);
  }
  function useMergeRefs(...refs) {
    return (0, import_react7.useMemo)(() => {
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
    const [tagName, setTagName] = (0, import_react7.useState)(() => stringOrUndefined(type));
    useSafeLayoutEffect(() => {
      const element = refOrElement && "current" in refOrElement ? refOrElement.current : refOrElement;
      setTagName((element == null ? void 0 : element.tagName.toLowerCase()) || stringOrUndefined(type));
    }, [refOrElement, type]);
    return tagName;
  }
  function useMetadataProps(props, key, value) {
    const parent = props.onLoadedMetadataCapture;
    const onLoadedMetadataCapture = (0, import_react7.useMemo)(() => {
      return Object.assign(() => {
      }, __spreadProps(__spreadValues({}, parent), { [key]: value }));
    }, [parent, key, value]);
    return [parent == null ? void 0 : parent[key], { onLoadedMetadataCapture }];
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/VOQWLFSQ.js
  var React8 = __toESM(require_react(), 1);
  var import_jsx_runtime9 = __toESM(require_jsx_runtime(), 1);
  function forwardRef22(render) {
    const Role = React8.forwardRef((props, ref) => render(__spreadProps(__spreadValues({}, props), { ref })));
    Role.displayName = render.displayName || render.name;
    return Role;
  }
  function createElement2(Type, props) {
    const _a = props, { wrapElement, render } = _a, rest = __objRest(_a, ["wrapElement", "render"]);
    const mergedRef = useMergeRefs(props.ref, getRefProperty(render));
    let element;
    if (React8.isValidElement(render)) {
      const renderProps = __spreadProps(__spreadValues({}, render.props), { ref: mergedRef });
      element = React8.cloneElement(render, mergeProps(rest, renderProps));
    } else if (render) {
      element = render(rest);
    } else {
      element = /* @__PURE__ */ (0, import_jsx_runtime9.jsx)(Type, __spreadValues({}, rest));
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
  var import_react8 = __toESM(require_react(), 1);
  var FocusableContext = (0, import_react8.createContext)(true);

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
  var import_react9 = __toESM(require_react(), 1);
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
      const ref = (0, import_react9.useRef)(null);
      (0, import_react9.useEffect)(() => {
        if (!focusable) return;
        if (hasInstalledGlobalEventListeners) return;
        addGlobalEventListener("mousedown", onGlobalMouseDown, true);
        addGlobalEventListener("keydown", onGlobalKeyDown, true);
        hasInstalledGlobalEventListeners = true;
      }, [focusable]);
      if (isSafariBrowser) {
        (0, import_react9.useEffect)(() => {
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
      const [focusVisible, setFocusVisible] = (0, import_react9.useState)(false);
      (0, import_react9.useEffect)(() => {
        if (!focusable) return;
        if (trulyDisabled && focusVisible) {
          setFocusVisible(false);
        }
      }, [focusable, trulyDisabled, focusVisible]);
      (0, import_react9.useEffect)(() => {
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
      const autoFocusOnShow = (0, import_react9.useContext)(FocusableContext);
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
      const style = (0, import_react9.useMemo)(() => {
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
  var Focusable = forwardRef22(function Focusable2(props) {
    const htmlProps = useFocusable(props);
    return createElement2(TagName, htmlProps);
  });

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/2W3RN7C5.js
  var import_react10 = __toESM(require_react(), 1);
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
      const ref = (0, import_react10.useRef)(null);
      const [isNativeButton, setIsNativeButton] = (0, import_react10.useState)(false);
      (0, import_react10.useEffect)(() => {
        if (!ref.current) return;
        setIsNativeButton(isButton(ref.current));
      }, []);
      const [active, setActive] = (0, import_react10.useState)(false);
      const activeRef = (0, import_react10.useRef)(false);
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
  var Command = forwardRef22(function Command2(props) {
    const htmlProps = useCommand(props);
    return createElement2(TagName2, htmlProps);
  });

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/XCKGTAUF.js
  var import_react11 = __toESM(require_react(), 1);
  var TagName3 = "button";
  var useButton = createHook(
    function useButton2(props) {
      const ref = (0, import_react11.useRef)(null);
      const tagName = useTagName(ref, TagName3);
      const [isNativeButton, setIsNativeButton] = (0, import_react11.useState)(
        () => !!tagName && isButton({ tagName, type: props.type })
      );
      (0, import_react11.useEffect)(() => {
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
  var Button = forwardRef22(function Button2(props) {
    const htmlProps = useButton(props);
    return createElement2(TagName3, htmlProps);
  });

  // packages/block-components/src/button/index.tsx
  var import_react13 = __toESM(require_react(), 1);
  var import_jsx_runtime10 = __toESM(require_jsx_runtime(), 1);
  var Button3 = (0, import_react13.forwardRef)(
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
      const buttonChildren = removeTextWrap ? props.children : /* @__PURE__ */ (0, import_jsx_runtime10.jsx)("div", { className: "leat-block-components-button__text", children: props.children });
      if (renderAs === "span") {
        return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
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
        return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
          Button,
          {
            render: /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
              "a",
              {
                ref,
                href: props.href,
                target: props.target,
                rel: props.rel,
                children: /* @__PURE__ */ (0, import_jsx_runtime10.jsx)("div", { className: "leat-block-components-button__text", children })
              }
            ),
            className: buttonClassName,
            ...rest
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime10.jsx)(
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

  // packages/block-components/src/earn-rules/earn-rules.ts
  var import_api_fetch4 = __toESM(require_api_fetch(), 1);
  var import_react14 = __toESM(require_react(), 1);

  // packages/block-components/src/rewards/not-enrolled-error.ts
  function isNotEnrolledError2(err) {
    if (!err || typeof err !== "object") {
      return false;
    }
    const error = err;
    const message = typeof error.message === "string" ? error.message.toLowerCase() : "";
    return error.status === 404 || error.code === "spend-rules-claim" || error.code === "no_contact_uuid" || error.data?.status === 404 || message.includes("not found");
  }

  // packages/block-components/src/earn-rules/rule-types.ts
  var CLICK_TO_CLAIM_TYPES = [
    "LIKE_ON_FACEBOOK",
    "FOLLOW_ON_INSTAGRAM",
    "FOLLOW_ON_TIKTOK",
    "FOLLOW_ON_X",
    "VISIT_LINK",
    "NEWSLETTER_SIGNUP",
    "CREATE_ACCOUNT"
  ];
  var ONCE_ONLY_TYPES = [
    ...CLICK_TO_CLAIM_TYPES,
    "CELEBRATE_BIRTHDAY",
    "CUSTOM_EVENT"
  ];
  var isNewsletterRuleHidden = (rule, contact, hasClaimed) => {
    if (rule.type.value !== "NEWSLETTER_SIGNUP" || hasClaimed) {
      return false;
    }
    const typeUuid = rule.subscriptionTypeUuid?.value;
    if (!typeUuid) {
      return true;
    }
    return Boolean(
      contact?.subscriptions?.some(
        (subscription) => subscription.type?.uuid === typeUuid && subscription.is_subscribed
      )
    );
  };
  var getRuleLink = (rule) => {
    if (rule.type.value === "VISIT_LINK") {
      return toHttpUrl(rule.linkUrl?.value ?? "");
    }
    const handle = (rule.socialHandle?.value ?? "").trim().replace(/^@+/, "");
    if (!handle) {
      return "";
    }
    switch (rule.type.value) {
      case "LIKE_ON_FACEBOOK":
        return `https://www.facebook.com/${handle}`;
      case "FOLLOW_ON_INSTAGRAM":
        return `https://www.instagram.com/${handle}`;
      case "FOLLOW_ON_TIKTOK":
        return `https://www.tiktok.com/@${handle}`;
      case "FOLLOW_ON_X":
        return `https://x.com/${handle}`;
      default:
        return "";
    }
  };
  var LINKED_AUTOMATIC_TYPES = [
    "PLACE_ORDER",
    "CUSTOM_EVENT"
  ];
  var getRuleButtonLink = (rule) => {
    if (!LINKED_AUTOMATIC_TYPES.includes(rule.type.value)) {
      return "";
    }
    return toHttpUrl(rule.linkUrl?.value ?? "");
  };
  var toHttpUrl = (value) => {
    const candidate = value.trim();
    if (!candidate) {
      return "";
    }
    try {
      const url = new URL(candidate);
      return url.protocol === "http:" || url.protocol === "https:" ? url.href : "";
    } catch {
      return "";
    }
  };

  // packages/block-components/src/earn-rules/earn-rules.ts
  function resolveEarnRuleLabel(rule, creditsCurrency) {
    const labelValue = rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const credits = rule.credits.value;
    return credits !== null ? replaceStrings(label, [
      {
        "{{credits}}": credits.toString(),
        "{{credits_currency}}": creditsCurrency
      }
    ]) : replaceStrings(label, [{ "{{credits_currency}}": creditsCurrency }]);
  }
  function withoutUnavailableRules(rules, claimedRewards, contact) {
    return rules.filter(
      (rule) => !isNewsletterRuleHidden(
        rule,
        contact,
        claimedRewards.some((r2) => r2.earn_rule_id === rule.id.toString())
      )
    );
  }
  function isRuleForMemberTier(rule, memberTierId) {
    const tiers = Array.isArray(rule.leatTierUuids) ? rule.leatTierUuids.filter((uuid) => typeof uuid === "string" && uuid !== "") : [];
    if (tiers.length === 0 || rule.type.value === "PLACE_ORDER") {
      return true;
    }
    return Boolean(memberTierId) && tiers.includes(memberTierId);
  }
  function withoutOtherTierRules(rules, memberTierId, claimedRewards) {
    return rules.filter(
      (rule) => isRuleForMemberTier(rule, memberTierId) || claimedRewards.some((r2) => r2.earn_rule_id === rule.id.toString())
    );
  }
  function resolveEarnRuleText(value) {
    if (typeof value === "string") {
      return value.trim();
    }
    if (!value) {
      return "";
    }
    return (value[currentLanguage] || value.default || "").trim();
  }
  function resolveEarnRuleButtonText(rule, blockText) {
    return resolveEarnRuleText(rule.buttonText?.value) || blockText;
  }
  function resolveEarnRuleInstructions(rule) {
    return resolveEarnRuleText(rule.instructions?.value);
  }
  function withoutCompletedRules(rules, claimedRewards, contact) {
    return rules.filter((rule) => {
      if (!ONCE_ONLY_TYPES.includes(rule.type.value)) return true;
      const loggedAsClaimed = claimedRewards.find(
        (r2) => r2.earn_rule_id === rule.id.toString()
      );
      const hasBirthday = Boolean(contact?.attributes?.birthdate) && contact?.birthdayRewardPendingRuleId !== rule.id;
      return !loggedAsClaimed && !(rule.type.value === "CELEBRATE_BIRTHDAY" && hasBirthday);
    });
  }
  function useEarnRules(enabled, refreshKey) {
    const [earnRules, setEarnRules] = (0, import_react14.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react14.useState)(true);
    const [error, setError] = (0, import_react14.useState)(null);
    const [hasLoaded, setHasLoaded] = (0, import_react14.useState)(false);
    (0, import_react14.useEffect)(() => {
      if (!enabled) {
        setIsLoading(false);
        return;
      }
      (0, import_api_fetch4.default)({ path: "/leat/v1/earn-rules" }).then(setEarnRules).catch((err) => {
        if (isNotEnrolledError2(err)) {
          setEarnRules([]);
        } else {
          console.error("[Earn Rules] API Error:", err);
          setError(err.message || "Failed to load earn rules");
        }
      }).finally(() => {
        setIsLoading(false);
        setHasLoaded(true);
      });
    }, [enabled, refreshKey]);
    return { earnRules, isLoading, hasLoaded, error };
  }

  // packages/earn-rules-list/src/view.tsx
  var import_element2 = __toESM(require_element(), 1);

  // packages/earn-rules-list/src/context.tsx
  var import_react15 = __toESM(require_react(), 1);
  var import_jsx_runtime11 = __toESM(require_jsx_runtime(), 1);
  var EarnRulesContext = (0, import_react15.createContext)(void 0);
  var EarnRulesProvider = ({ children, value }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime11.jsx)(EarnRulesContext.Provider, { value, children });
  };
  function useEarnRulesContext() {
    const context = (0, import_react15.useContext)(EarnRulesContext);
    if (context === void 0) {
      throw new Error("useEarnRulesContext must be used within an EarnRulesProvider");
    }
    return context;
  }

  // packages/block-components/src/components/variable-autocomplete.tsx
  var import_components = __toESM(require_components(), 1);
  var import_i18n4 = __toESM(require_i18n(), 1);
  var import_jsx_runtime12 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-badge.tsx
  var import_jsx_runtime13 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-rich-text.tsx
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_jsx_runtime14 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/insert-variable-toolbar.tsx
  var import_components2 = __toESM(require_components(), 1);
  var import_i18n5 = __toESM(require_i18n(), 1);
  var import_jsx_runtime15 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_react16 = __toESM(require_react(), 1);
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);
  var ItemContext = (0, import_react16.createContext)(null);
  var Item = ({
    children,
    variant = "default",
    size = "default",
    className,
    style,
    onClick
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemContext.Provider, { value: { variant, size }, children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: clsx_default("leat-item__media", className), "data-slot": "item-media", children });
  };
  var ItemContent = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: clsx_default("leat-item__content", className), "data-slot": "item-content", children });
  };
  var ItemLabel = ({
    children,
    as: Component4 = "h4",
    className
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(Component4, { className: clsx_default("leat-item__label", className), "data-slot": "item-label", children });
  };
  var ItemMeta = ({
    children,
    variant = "default",
    className,
    style
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: clsx_default("leat-item__actions", className), "data-slot": "item-actions", children });
  };
  var ItemError = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)("div", { className: clsx_default("leat-item__error", className), "data-slot": "item-error", children });
  };
  var ItemDescription = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
      "div",
      {
        className: clsx_default("leat-item__description", className),
        "data-slot": "item-description",
        children
      }
    );
  };
  var ItemSkeleton = ({
    showMeta = true,
    ariaMessage = "Loading...",
    variant = "default"
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(Item, { variant, children: [
      /* @__PURE__ */ (0, import_jsx_runtime16.jsxs)(ItemContent, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(Skeleton, { width: "48px", height: "48px", borderRadius: "50%" }) }),
        /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemLabel, { as: "div", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ParagraphSkeleton, { lines: 2, ariaMessage }) }),
        showMeta && /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemMeta, { variant: "default", children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(Skeleton, { width: "80px", height: "20px", borderRadius: "12px" }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemActions, { children: /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(Skeleton, { width: "100%", height: "36px", borderRadius: "4px" }) })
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
    return /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(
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
        children: Array.from({ length: skeletonCount }).map((_, i) => /* @__PURE__ */ (0, import_jsx_runtime16.jsx)(ItemSkeleton, { showMeta, ariaMessage: i === 0 ? ariaMessage : void 0 }, i))
      }
    );
  };

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_components4 = __toESM(require_components(), 1);
  var import_i18n8 = __toESM(require_i18n(), 1);

  // packages/block-components/src/components/item-card-controls/button-text-controls.tsx
  var import_components3 = __toESM(require_components(), 1);
  var import_i18n6 = __toESM(require_i18n(), 1);
  var import_jsx_runtime17 = __toESM(require_jsx_runtime(), 1);
  var BUTTON_CONFIG = {
    join: {
      label: (0, import_i18n6.__)("Join Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the button for non-enrolled users", "leat-crm"),
      default: "Join Program"
    },
    signIn: {
      label: (0, import_i18n6.__)("Sign In Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the button for guest users", "leat-crm"),
      default: "Sign In to Claim"
    },
    claim: {
      label: (0, import_i18n6.__)("Claim Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the button for claimable actions", "leat-crm"),
      default: "Claim"
    },
    claimed: {
      label: (0, import_i18n6.__)("Claimed Status Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown when an action has been claimed", "leat-crm"),
      default: "Claimed"
    },
    automatic: {
      label: (0, import_i18n6.__)("Automatic Status Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown for automatically tracked actions", "leat-crm"),
      default: "Automatic"
    },
    birthday: {
      label: (0, import_i18n6.__)("Birthday Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown when a customer can add their birthday", "leat-crm"),
      default: "Add your birthday"
    },
    subscribe: {
      label: (0, import_i18n6.__)("Subscribe Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown when a member can sign up for the newsletter", "leat-crm"),
      default: "Subscribe"
    },
    redeem: {
      label: (0, import_i18n6.__)("Redeem Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the redeem button", "leat-crm"),
      default: "Redeem"
    },
    insufficientCredits: {
      label: (0, import_i18n6.__)("Insufficient Points Message", "leat-crm"),
      help: (0, import_i18n6.__)("Message shown when user cannot afford a reward", "leat-crm"),
      default: "Insufficient credits"
    },
    viewDetails: {
      label: (0, import_i18n6.__)("View Details Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the view details button", "leat-crm"),
      default: "View Details"
    },
    voucherTerms: {
      label: (0, import_i18n6.__)("Reward Terms Link Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the reward terms link in the card header", "leat-crm"),
      default: "Reward terms"
    },
    copyCode: {
      label: (0, import_i18n6.__)("Copy Code Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the copy-to-clipboard button", "leat-crm"),
      default: "Copy code"
    },
    addToCart: {
      label: (0, import_i18n6.__)("Add to Cart Button Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the button that adds the reward product + coupon to the cart", "leat-crm"),
      default: "Add to cart"
    },
    current: {
      label: (0, import_i18n6.__)("Current Tier Status Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on the current tier indicator", "leat-crm"),
      default: "Current Tier"
    },
    locationOnly: {
      label: (0, import_i18n6.__)("Location Only Text", "leat-crm"),
      help: (0, import_i18n6.__)("Text shown on rewards that can only be claimed at a physical location", "leat-crm"),
      default: "Claimable on location only"
    }
  };

  // packages/block-components/src/components/item-card-controls/button-color-controls.tsx
  var import_i18n7 = __toESM(require_i18n(), 1);
  var import_block_editor2 = __toESM(require_block_editor(), 1);
  var import_jsx_runtime18 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_jsx_runtime19 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/coupon-code.tsx
  var import_react17 = __toESM(require_react(), 1);
  var import_i18n9 = __toESM(require_i18n(), 1);
  var import_jsx_runtime20 = __toESM(require_jsx_runtime(), 1);
  var CouponCode = ({
    code,
    label = (0, import_i18n9.__)("Code:", "leat-crm"),
    className = "",
    onCopy,
    buttonStyles,
    onApply,
    onRemove,
    isApplied = false,
    isLoading = false,
    error = null
  }) => {
    const [copied, setCopied] = (0, import_react17.useState)(false);
    const handleCopyCode = async () => {
      try {
        if (navigator.clipboard && navigator.clipboard.writeText) {
          await navigator.clipboard.writeText(code);
        } else {
          const textarea = document.createElement("textarea");
          textarea.value = code;
          textarea.style.position = "fixed";
          textarea.style.opacity = "0";
          document.body.appendChild(textarea);
          textarea.select();
          document.execCommand("copy");
          document.body.removeChild(textarea);
        }
        setCopied(true);
        if (onCopy) {
          onCopy();
        }
        setTimeout(() => {
          setCopied(false);
        }, 2e3);
      } catch (err) {
        console.error("Failed to copy coupon code:", err);
        setCopied(true);
        setTimeout(() => {
          setCopied(false);
        }, 2e3);
      }
    };
    if (onApply) {
      return /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)("div", { className: `leat-coupon-code leat-coupon-code--apply-mode ${className}`.trim(), children: [
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("div", { className: "leat-coupon-code__code-section", children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("code", { className: "leat-coupon-code__value", children: code }) }),
        !isApplied ? /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
          button_default,
          {
            variant: "contained",
            className: "leat-button--small",
            onClick: onApply,
            disabled: isLoading,
            style: buttonStyles,
            children: isLoading ? (0, import_i18n9.__)("Applying...", "leat-crm") : (0, import_i18n9.__)("Apply", "leat-crm")
          }
        ) : /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)("div", { className: "leat-coupon-code__split-button", children: [
          /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(
            button_default,
            {
              variant: "contained",
              className: "leat-button--small leat-coupon-code__applied-button",
              disabled: true,
              style: buttonStyles,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(CheckIcon, {}),
                /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("span", { className: "leat-sr-only", children: (0, import_i18n9.__)("Applied", "leat-crm") })
              ]
            }
          ),
          onRemove && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
            "button",
            {
              className: "leat-coupon-code__remove-button",
              onClick: onRemove,
              disabled: isLoading,
              "aria-label": (0, import_i18n9.__)("Remove coupon", "leat-crm"),
              style: {
                backgroundColor: buttonStyles?.backgroundColor,
                borderColor: buttonStyles?.backgroundColor
              },
              children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(XIcon, {})
            }
          )
        ] })
      ] });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)("div", { className: `leat-coupon-code ${className}`.trim(), children: [
      /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("div", { className: "leat-coupon-code__code-section", children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("code", { className: "leat-coupon-code__value", children: code }) }),
      /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
        button_default,
        {
          variant: "contained",
          className: "leat-button--small",
          onClick: handleCopyCode,
          title: copied ? (0, import_i18n9.__)("Copied!", "leat-crm") : (0, import_i18n9.__)("Copy code", "leat-crm"),
          "aria-label": copied ? (0, import_i18n9.__)("Copied!", "leat-crm") : (0, import_i18n9.__)("Copy code", "leat-crm"),
          style: buttonStyles,
          children: copied ? (0, import_i18n9.__)("Copied!", "leat-crm") : (0, import_i18n9.__)("Copy Code", "leat-crm")
        }
      )
    ] });
  };
  var CheckIcon = () => /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
    "svg",
    {
      width: "16",
      height: "16",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );
  var XIcon = () => /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(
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
      children: [
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("line", { x1: "18", y1: "6", x2: "6", y2: "18" }),
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("line", { x1: "6", y1: "6", x2: "18", y2: "18" })
      ]
    }
  );

  // packages/block-components/src/components/reward-giftcard.tsx
  var import_i18n10 = __toESM(require_i18n(), 1);
  var import_jsx_runtime21 = __toESM(require_jsx_runtime(), 1);
  function getRewardGiftcardKind(giftcard) {
    return giftcard.type === "STORE_CREDIT" ? (0, import_i18n10.__)("Store credit", "leat-crm") : (0, import_i18n10.__)("Gift card", "leat-crm");
  }
  function getRewardGiftcardHint(giftcard) {
    return giftcard.type === "STORE_CREDIT" ? (0, import_i18n10.__)(
      "Pay with your store credit by entering this code in the gift card field at checkout.",
      "leat-crm"
    ) : (0, import_i18n10.__)(
      "Pay with it by entering this code in the gift card field at checkout, or give the code to someone else.",
      "leat-crm"
    );
  }
  var formatExpiry = (expiresAt) => {
    if (!expiresAt) {
      return null;
    }
    const date = new Date(expiresAt);
    return Number.isNaN(date.getTime()) ? null : date.toLocaleDateString();
  };
  var RewardGiftcard = ({
    giftcard,
    title,
    className = "",
    buttonStyles
  }) => {
    const amount = giftcard.formatted_balance ?? giftcard.formatted_value;
    const expiry = formatExpiry(giftcard.expires_at);
    const modifier = giftcard.type === "STORE_CREDIT" ? "store-credit" : "gift-card";
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsxs)(
      "div",
      {
        className: `leat-reward-giftcard leat-reward-giftcard--${modifier} ${className}`.trim(),
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("p", { className: "leat-reward-giftcard__kind", children: getRewardGiftcardKind(giftcard) }),
          title && /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("p", { className: "leat-reward-giftcard__title", children: title }),
          /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("p", { className: "leat-reward-giftcard__amount", children: amount }),
          /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(CouponCode, { code: giftcard.code, buttonStyles }),
          /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("p", { className: "leat-reward-giftcard__hint", children: getRewardGiftcardHint(giftcard) }),
          expiry && /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("p", { className: "leat-reward-giftcard__expiry", children: (0, import_i18n10.sprintf)(
            /* translators: %s: the date the gift card expires */
            (0, import_i18n10.__)("Valid until %s", "leat-crm"),
            expiry
          ) })
        ]
      }
    );
  };

  // packages/block-components/src/components/modal.tsx
  var import_i18n11 = __toESM(require_i18n(), 1);
  var import_react18 = __toESM(require_react(), 1);
  var import_react_dom = __toESM(require_react_dom(), 1);
  var import_jsx_runtime22 = __toESM(require_jsx_runtime(), 1);
  var FOCUSABLE_SELECTOR = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, object, embed, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';
  var Modal = ({
    isOpen,
    onClose,
    title,
    children,
    className = "",
    closeAriaLabel
  }) => {
    const dialogRef = (0, import_react18.useRef)(null);
    const previouslyFocused = (0, import_react18.useRef)(null);
    const onCloseRef = (0, import_react18.useRef)(onClose);
    onCloseRef.current = onClose;
    (0, import_react18.useEffect)(() => {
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
    const dialog = /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      "div",
      {
        className: "leat-modal__overlay",
        onClick: (e) => {
          if (e.target === e.currentTarget) {
            onClose();
          }
        },
        role: "presentation",
        children: /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
          "div",
          {
            ref: dialogRef,
            className: `leat-modal ${className}`.trim(),
            role: "dialog",
            "aria-modal": "true",
            "aria-label": typeof title === "string" ? title : void 0,
            tabIndex: -1,
            children: [
              title && /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("div", { className: "leat-modal__header", children: [
                /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("h2", { className: "leat-modal__title", children: title }),
                /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
                  "button",
                  {
                    type: "button",
                    className: "leat-modal__close",
                    onClick: onClose,
                    "aria-label": closeAriaLabel ?? (0, import_i18n11.__)("Close", "leat-crm"),
                    children: /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)(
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
                          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("line", { x1: "18", y1: "6", x2: "6", y2: "18" }),
                          /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("line", { x1: "6", y1: "6", x2: "18", y2: "18" })
                        ]
                      }
                    )
                  }
                )
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("div", { className: "leat-modal__body", children })
            ]
          }
        )
      }
    );
    return (0, import_react_dom.createPortal)(dialog, document.body);
  };

  // packages/block-components/src/utils/birthday-date.ts
  var MAX_BIRTHDAY_AGE_YEARS = 125;
  var toHtmlDate = (date) => date.toISOString().slice(0, 10);
  var getBirthdayDateRange = (today = /* @__PURE__ */ new Date()) => {
    const oldest = new Date(today.getTime());
    oldest.setUTCFullYear(oldest.getUTCFullYear() - MAX_BIRTHDAY_AGE_YEARS);
    return {
      min: toHtmlDate(oldest),
      max: toHtmlDate(today)
    };
  };

  // packages/earn-rules-list/src/earn-rule-card.tsx
  var import_api_fetch5 = __toESM(require_api_fetch(), 1);
  var import_i18n12 = __toESM(require_i18n(), 1);
  var import_react19 = __toESM(require_react(), 1);
  var import_jsx_runtime23 = __toESM(require_jsx_runtime(), 1);
  var EarnRuleCard = ({
    rule,
    showJoinButton = false
  }) => {
    const {
      claimedRewards,
      creditsCurrency,
      labelLevel,
      isGuest,
      onClaimSuccess,
      buttonTexts,
      onJoinProgram,
      isJoiningProgram = false,
      joinProgramError,
      birthdate,
      birthdayRewardPendingRuleId,
      birthdayRewardPendingDate
    } = useEarnRulesContext();
    const [isClaiming, setIsClaiming] = (0, import_react19.useState)(false);
    const [claimError, setClaimError] = (0, import_react19.useState)(null);
    const [localHasClaimed, setLocalHasClaimed] = (0, import_react19.useState)(false);
    const [isBirthdayModalOpen, setIsBirthdayModalOpen] = (0, import_react19.useState)(false);
    const [birthdayValue, setBirthdayValue] = (0, import_react19.useState)(
      (birthdayRewardPendingDate || birthdate || "").slice(0, 10)
    );
    const birthdayDateRange = getBirthdayDateRange();
    const isSocial = CLICK_TO_CLAIM_TYPES.includes(rule.type.value);
    const isAutomaticOnceOnly = !isSocial && rule.type.value !== "CELEBRATE_BIRTHDAY" && ONCE_ONLY_TYPES.includes(rule.type.value);
    const isBirthday = rule.type.value === "CELEBRATE_BIRTHDAY";
    const hasCompletedBirthday = isBirthday && Boolean(birthdate) && birthdayRewardPendingRuleId !== rule.id;
    const hasClaimed = localHasClaimed || hasCompletedBirthday || claimedRewards.find((r2) => r2.earn_rule_id === rule.id.toString());
    const handleClaim = async () => {
      setIsClaiming(true);
      setClaimError(null);
      const link = getRuleLink(rule);
      if (link) {
        window.open(link, "_blank", "noopener,noreferrer");
      }
      try {
        await (0, import_api_fetch5.default)({
          path: "/leat/v1/earn-reward",
          method: "POST",
          data: {
            earnRuleId: rule.id
          }
        });
        setLocalHasClaimed(true);
        onClaimSuccess();
      } catch (err) {
        const message = err instanceof Error ? err.message : "Failed to claim reward";
        setClaimError(message);
      } finally {
        setIsClaiming(false);
      }
    };
    const handleBirthdayClaim = async (event) => {
      event.preventDefault();
      setIsClaiming(true);
      setClaimError(null);
      try {
        await (0, import_api_fetch5.default)({
          path: "/leat/v1/earn-reward",
          method: "POST",
          data: {
            earnRuleId: rule.id,
            birthdate: birthdayValue
          }
        });
        setLocalHasClaimed(true);
        setIsBirthdayModalOpen(false);
        onClaimSuccess();
      } catch (err) {
        setClaimError(
          err instanceof Error ? err.message : (0, import_i18n12.__)("Failed to save birthday", "leat-crm")
        );
      } finally {
        setIsClaiming(false);
      }
    };
    const credits = rule.credits.value;
    const displayLabel = resolveEarnRuleLabel(rule, creditsCurrency);
    const LabelTag = `h${labelLevel}`;
    const actionText = (blockText) => resolveEarnRuleButtonText(rule, blockText);
    const instructions = resolveEarnRuleInstructions(rule);
    const buttonLink = getRuleButtonLink(rule);
    return /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(Item, { variant: "default", children: [
      /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } }) }),
      /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(ItemContent, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
        credits !== null && /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(ItemMeta, { variant: "credits", children: [
          credits,
          " ",
          creditsCurrency
        ] }),
        instructions && /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemDescription, { className: "leat-earn-rule__instructions", children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("span", { style: { whiteSpace: "pre-line" }, children: instructions }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemActions, { children: showJoinButton ? /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(import_jsx_runtime23.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
          button_default,
          {
            onClick: onJoinProgram,
            disabled: isJoiningProgram,
            variant: "contained",
            children: isJoiningProgram ? "Joining..." : buttonTexts.join
          }
        ),
        joinProgramError && /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemError, { children: joinProgramError })
      ] }) : isSocial || isBirthday ? isGuest ? /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          children: buttonTexts.signIn
        }
      ) : hasClaimed ? /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(
        button_default,
        {
          renderAs: "span",
          variant: "contained",
          className: "leat-button--claimed",
          removeTextWrap: true,
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(CheckIcon2, {}),
            /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("span", { children: buttonTexts.claimed })
          ]
        }
      ) : isBirthday ? /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
        button_default,
        {
          onClick: () => setIsBirthdayModalOpen(true),
          variant: "contained",
          children: actionText(buttonTexts.birthday)
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(import_jsx_runtime23.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
          button_default,
          {
            onClick: handleClaim,
            disabled: isClaiming,
            variant: "contained",
            children: isClaiming ? "Claiming..." : actionText(
              rule.type.value === "NEWSLETTER_SIGNUP" ? buttonTexts.subscribe : buttonTexts.claim
            )
          }
        ),
        claimError && /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(ItemError, { children: claimError })
      ] }) : isAutomaticOnceOnly && hasClaimed && !isGuest ? /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)(
        button_default,
        {
          renderAs: "span",
          variant: "contained",
          className: "leat-button--claimed",
          removeTextWrap: true,
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(CheckIcon2, {}),
            /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("span", { children: buttonTexts.claimed })
          ]
        }
      ) : buttonLink ? /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
        button_default,
        {
          href: buttonLink,
          target: "_blank",
          rel: "noopener noreferrer",
          variant: "contained",
          children: actionText(buttonTexts.automatic)
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(button_default, { renderAs: "span", variant: "contained", removeTextWrap: true, children: actionText(buttonTexts.automatic) }) }),
      isBirthday && /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
        Modal,
        {
          isOpen: isBirthdayModalOpen,
          onClose: () => !isClaiming && setIsBirthdayModalOpen(false),
          title: (0, import_i18n12.__)("Add your birthday", "leat-crm"),
          children: /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("form", { onSubmit: handleBirthdayClaim, children: [
            /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("div", { className: "leat-auth-modal__field", children: [
              /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("label", { htmlFor: `leat-birthday-${rule.id}`, children: (0, import_i18n12.__)("Birthday", "leat-crm") }),
              /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
                "input",
                {
                  id: `leat-birthday-${rule.id}`,
                  type: "date",
                  autoComplete: "bday",
                  min: birthdayDateRange.min,
                  max: birthdayDateRange.max,
                  value: birthdayValue,
                  onChange: (event) => setBirthdayValue(event.target.value),
                  required: true
                }
              )
            ] }),
            claimError && /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: claimError }),
            /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
              button_default,
              {
                type: "submit",
                variant: "contained",
                className: "leat-auth-modal__submit leat-button--pill",
                disabled: isClaiming || !birthdayValue,
                children: isClaiming ? (0, import_i18n12.__)("Saving\u2026", "leat-crm") : (0, import_i18n12.__)("Save birthday", "leat-crm")
              }
            )
          ] })
        }
      )
    ] });
  };
  var CheckIcon2 = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
    "svg",
    {
      width: "18",
      height: "18",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );

  // packages/earn-rules-list/src/view.tsx
  var import_jsx_runtime24 = __toESM(require_jsx_runtime(), 1);
  var EarnRulesListView = ({ attributes }) => {
    const {
      status,
      creditsCurrency,
      claimedRewards,
      contact,
      tier,
      isLoading: isEnrollmentLoading,
      refetch
    } = useEnrollment();
    const shouldFetchRules = status === "enrolled" || status === "guest" && attributes.showToGuests || status === "loggedInNotEnrolled" && attributes.showRulesToNotEnrolled;
    const {
      earnRules,
      isLoading: isLoadingRules,
      error
    } = useEarnRules(shouldFetchRules, status);
    const handleRefreshNeeded = () => {
      if (refetch) {
        refetch();
      }
    };
    if (isEnrollmentLoading || status === "enrolled" && isLoadingRules) {
      return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRulesGridSkeleton, { columns: attributes.columns });
    }
    if (error) {
      return /* @__PURE__ */ (0, import_jsx_runtime24.jsxs)("div", { className: "leat-earn-rules-list__error", children: [
        /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("p", { children: error }),
        /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(button_default, { onClick: () => window.location.reload(), variant: "contained", children: "Try Again" })
      ] });
    }
    switch (status) {
      case "guest":
        if (attributes.showToGuests) {
          return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
            EnrolledState,
            {
              attributes,
              earnRules,
              claimedRewards: [],
              creditsCurrency: creditsCurrency || "points",
              onRefreshNeeded: handleRefreshNeeded,
              isGuest: true
            }
          );
        }
        return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(GuestState, {});
      case "loggedInNotEnrolled":
        return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
          LoggedInNotEnrolledState,
          {
            attributes,
            creditsCurrency: creditsCurrency || "points",
            earnRules
          }
        );
      case "enrolled":
        return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
          EnrolledState,
          {
            attributes,
            earnRules,
            claimedRewards: claimedRewards || [],
            creditsCurrency: creditsCurrency || "points",
            onRefreshNeeded: handleRefreshNeeded,
            isGuest: false,
            contact,
            memberTierId: tier?.id ?? null
          }
        );
      default:
        return null;
    }
  };
  var GuestState = () => /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("div", { className: "leat-earn-rules-list__empty-state", children: /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
    button_default,
    {
      onClick: () => openAuthModal({ intent: "auto" }),
      variant: "contained",
      children: "Sign In"
    }
  ) });
  var LoggedInNotEnrolledState = ({
    attributes,
    creditsCurrency,
    earnRules
  }) => {
    if (attributes.showRulesToNotEnrolled) {
      const contextValue = {
        claimedRewards: [],
        creditsCurrency,
        labelLevel: attributes.cardLabelLevel,
        isGuest: false,
        onClaimSuccess: () => {
        },
        buttonTexts: {
          join: attributes.buttonTextJoin,
          signIn: attributes.buttonTextSignIn,
          claim: attributes.buttonTextClaim,
          claimed: attributes.buttonTextClaimed,
          automatic: attributes.buttonTextAutomatic,
          birthday: attributes.buttonTextBirthday,
          subscribe: attributes.buttonTextSubscribe
        },
        onJoinProgram: () => openAuthModal({ intent: "join" }),
        isJoiningProgram: false,
        joinProgramError: null
      };
      return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRulesProvider, { value: contextValue, children: /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
        "div",
        {
          className: "leat-earn-rules-list__grid",
          style: {
            gridTemplateColumns: `repeat(${attributes.columns}, 1fr)`
          },
          children: earnRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRuleCard, { rule, showJoinButton: true }, rule.id))
        }
      ) });
    }
    return null;
  };
  var EnrolledState = ({
    attributes,
    earnRules,
    claimedRewards,
    creditsCurrency,
    onRefreshNeeded,
    isGuest = false,
    contact,
    memberTierId = null
  }) => {
    const tierRules = isGuest ? earnRules : withoutOtherTierRules(earnRules, memberTierId, claimedRewards);
    const availableRules = withoutUnavailableRules(
      tierRules,
      claimedRewards,
      contact
    );
    if (availableRules.length === 0) {
      return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("div", { className: "leat-earn-rules-list__empty-state", children: /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("p", { children: attributes.emptyStateText }) });
    }
    const displayRules = attributes.showClaimedRules ? availableRules : withoutCompletedRules(availableRules, claimedRewards, contact);
    const contextValue = {
      claimedRewards,
      creditsCurrency,
      labelLevel: attributes.cardLabelLevel,
      isGuest,
      onClaimSuccess: onRefreshNeeded,
      buttonTexts: {
        join: attributes.buttonTextJoin,
        signIn: attributes.buttonTextSignIn,
        claim: attributes.buttonTextClaim,
        claimed: attributes.buttonTextClaimed,
        automatic: attributes.buttonTextAutomatic,
        birthday: attributes.buttonTextBirthday,
        subscribe: attributes.buttonTextSubscribe
      },
      birthdate: typeof contact?.attributes?.birthdate === "string" ? contact.attributes.birthdate : null,
      birthdayRewardPendingRuleId: contact?.birthdayRewardPendingRuleId,
      birthdayRewardPendingDate: contact?.birthdayRewardPendingDate
    };
    const gridStyle = {
      gridTemplateColumns: `repeat(${attributes.columns}, 1fr)`
    };
    return /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRulesProvider, { value: contextValue, children: /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("div", { className: "leat-earn-rules-list__grid", style: gridStyle, children: displayRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRuleCard, { rule }, rule.id)) }) });
  };
  function initEarnRulesListBlocks() {
    const blocks = document.querySelectorAll(
      ".leat-earn-rules-list"
    );
    for (const block of blocks) {
      const attributes = {
        columns: Number(block.dataset.columns) || 2,
        showClaimedRules: block.dataset.showClaimed === "true",
        showToGuests: block.dataset.showToGuests !== "false",
        // Default to true
        showRulesToNotEnrolled: block.dataset.showRulesToNotEnrolled !== "false",
        // Default to true
        cardLabelLevel: Number(block.dataset.cardLabelLevel) || 4,
        buttonTextJoin: block.dataset.buttonTextJoin || "Join Program",
        buttonTextSignIn: block.dataset.buttonTextSignIn || "Sign In to Claim",
        buttonTextClaim: block.dataset.buttonTextClaim || "Claim",
        buttonTextClaimed: block.dataset.buttonTextClaimed || "Completed",
        buttonTextAutomatic: block.dataset.buttonTextAutomatic || "Automatic",
        buttonTextBirthday: block.dataset.buttonTextBirthday || "Add your birthday",
        buttonTextSubscribe: block.dataset.buttonTextSubscribe || "Subscribe",
        emptyStateText: block.dataset.emptyStateText || "No earning opportunities available at this time.",
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0
      };
      (0, import_element2.createRoot)(block).render(/* @__PURE__ */ (0, import_jsx_runtime24.jsx)(EarnRulesListView, { attributes }));
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initEarnRulesListBlocks);
  } else {
    initEarnRulesListBlocks();
  }

  // packages/spend-rules-list/src/view.tsx
  var import_element3 = __toESM(require_element(), 1);
  var import_i18n15 = __toESM(require_i18n(), 1);
  var import_react24 = __toESM(require_react(), 1);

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
  async function getGiftcardBalance(code) {
    const { data, error } = await api.post(
      "/leat/v1/giftcards/balance",
      { code }
    );
    if (error || !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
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

  // packages/block-components/src/cart-integration/use-cart-integration.ts
  var import_react20 = __toESM(require_react(), 1);
  var import_data6 = __toESM(require_data(), 1);
  var cartContainsItem = (cart, item) => item === null || cart.items.some((cartItem) => Number(cartItem.id) === item.id);
  var cartContainsCoupon = (cart, coupon) => cart.coupons.some(
    (cartCoupon) => cartCoupon.code.toLowerCase() === coupon.toLowerCase()
  );
  var syncWooCommerceCart = (cart) => {
    try {
      const cartStoreKey = window.wc?.wcBlocksData?.CART_STORE_KEY;
      if (cartStoreKey) {
        window.wp?.data?.dispatch?.(cartStoreKey)?.invalidateResolutionForStore?.();
      }
    } catch {
    }
    try {
      if (cart && (0, import_data6.select)("leat/cart")) {
        (0, import_data6.dispatch)("leat/cart").setCart?.(cart);
      }
    } catch {
    }
    try {
      const jq = window.jQuery;
      jq?.(document.body).trigger("wc_fragment_refresh");
    } catch {
    }
  };
  function useCartIntegration() {
    const [attempted, setAttempted] = (0, import_react20.useState)(false);
    const [itemAdded, setItemAdded] = (0, import_react20.useState)(false);
    const [couponApplied, setCouponApplied] = (0, import_react20.useState)(false);
    const [isSyncing, setIsSyncing] = (0, import_react20.useState)(false);
    const [blockingCoupons, setBlockingCoupons] = (0, import_react20.useState)([]);
    const [unverified, setUnverified] = (0, import_react20.useState)(false);
    const lastRunRef = (0, import_react20.useRef)(null);
    const apply = (0, import_react20.useCallback)(async (item, coupon, replaceCoupons) => {
      lastRunRef.current = { item, coupon };
      setAttempted(true);
      setIsSyncing(true);
      setBlockingCoupons([]);
      setUnverified(false);
      try {
        const cart = replaceCoupons ? await customApplyCoupon(coupon, item?.id, { replaceCoupons: true }) : await customApplyCoupon(coupon, item?.id);
        setItemAdded(cartContainsItem(cart, item));
        setCouponApplied(cartContainsCoupon(cart, coupon));
        syncWooCommerceCart(cart);
      } catch (cartErr) {
        try {
          const cart = await getCart();
          if (cartContainsItem(cart, item)) {
            setItemAdded(true);
          }
          if (cartContainsCoupon(cart, coupon)) {
            setCouponApplied(true);
          } else {
            setBlockingCoupons(cart.coupons.map((c) => c.code));
          }
        } catch {
          setUnverified(true);
        }
        console.error("[Cart Integration] Cart integration failed:", cartErr);
      } finally {
        setIsSyncing(false);
      }
    }, []);
    const run = (0, import_react20.useCallback)(
      (item, coupon) => apply(item, coupon, false),
      [apply]
    );
    const retry = (0, import_react20.useCallback)(() => {
      if (!lastRunRef.current || isSyncing) return;
      const { item, coupon } = lastRunRef.current;
      void run(item, coupon);
    }, [isSyncing, run]);
    const retryReplacingCoupons = (0, import_react20.useCallback)(async () => {
      if (!lastRunRef.current || isSyncing) return;
      const { item, coupon } = lastRunRef.current;
      await apply(item, coupon, true);
    }, [isSyncing, apply]);
    const reset = (0, import_react20.useCallback)(() => {
      lastRunRef.current = null;
      setAttempted(false);
      setItemAdded(false);
      setCouponApplied(false);
      setIsSyncing(false);
      setBlockingCoupons([]);
      setUnverified(false);
    }, []);
    const fullySynced = attempted && itemAdded && couponApplied;
    const partiallySynced = attempted && itemAdded && !couponApplied && !isSyncing;
    const failed = attempted && !itemAdded && !isSyncing && !unverified && blockingCoupons.length === 0;
    return {
      attempted,
      fullySynced,
      partiallySynced,
      failed,
      unverified,
      isSyncing,
      itemAdded,
      blockingCoupons,
      run,
      retry,
      retryReplacingCoupons,
      reset
    };
  }

  // packages/block-components/src/cart-integration/cart-result-body.tsx
  var import_i18n13 = __toESM(require_i18n(), 1);
  var import_react21 = __toESM(require_react(), 1);
  var import_jsx_runtime25 = __toESM(require_jsx_runtime(), 1);
  var CartResultBody = ({
    photoUrl,
    title,
    couponCode,
    integration,
    cartAttempted,
    buttonInlineStyles,
    cartUrl,
    checkoutUrl
  }) => {
    const [isCopied, setIsCopied] = (0, import_react21.useState)(false);
    const resolvedCartUrl = cartUrl !== void 0 ? cartUrl : window.leat?.storePages?.cart?.permalink ?? null;
    const resolvedCheckoutUrl = checkoutUrl !== void 0 ? checkoutUrl : window.leat?.storePages?.checkout?.permalink ?? null;
    const {
      fullySynced,
      partiallySynced,
      failed,
      unverified,
      isSyncing,
      itemAdded,
      blockingCoupons,
      retry,
      retryReplacingCoupons
    } = integration;
    const hasCouponConflict = !fullySynced && !isSyncing && !unverified && blockingCoupons.length > 0;
    const copyCode = async () => {
      try {
        if (navigator.clipboard?.writeText) {
          await navigator.clipboard.writeText(couponCode);
        } else {
          const textarea = document.createElement("textarea");
          textarea.value = couponCode;
          textarea.style.position = "fixed";
          textarea.style.opacity = "0";
          document.body.appendChild(textarea);
          textarea.select();
          document.execCommand("copy");
          document.body.removeChild(textarea);
        }
      } catch (err) {
        console.error("Failed to copy coupon code:", err);
      }
      setIsCopied(true);
      setTimeout(() => setIsCopied(false), 2e3);
    };
    return /* @__PURE__ */ (0, import_jsx_runtime25.jsxs)(import_jsx_runtime25.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime25.jsxs)("div", { className: "leat-redeem-modal__reward-row", children: [
        photoUrl && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("div", { className: "leat-redeem-modal__reward-media", children: /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("img", { src: photoUrl, alt: "" }) }),
        /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__reward-title", children: title })
      ] }),
      fullySynced && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__success", children: (0, import_i18n13.__)(
        "We've added this to your cart and applied your discount. It's ready at checkout.",
        "leat-crm"
      ) }),
      (!cartAttempted || unverified) && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__success", children: (0, import_i18n13.__)(
        "Your discount code is ready. Copy the discount code below and enter it at checkout.",
        "leat-crm"
      ) }),
      hasCouponConflict && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__notice", children: (0, import_i18n13.sprintf)(
        /* translators: %s: the coupon code(s) currently applied to the cart. */
        (0, import_i18n13.__)(
          "Only one discount can be used per order. Your cart already has \u201C%s\u201D applied. Replace it below, or copy the code and use it on a future order.",
          "leat-crm"
        ),
        blockingCoupons.map((code) => code.toUpperCase()).join(", ")
      ) }),
      partiallySynced && !hasCouponConflict && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__notice", children: (0, import_i18n13.__)(
        "The product is in your cart, but we couldn't apply your discount automatically. Try again, or copy the code below and enter it at checkout.",
        "leat-crm"
      ) }),
      failed && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("p", { className: "leat-redeem-modal__notice", children: (0, import_i18n13.__)(
        "We couldn't add your reward to the cart automatically. Try again, or copy the code below and enter it at checkout.",
        "leat-crm"
      ) }),
      cartAttempted && !fullySynced && !unverified && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)(
        button_default,
        {
          type: "button",
          variant: "contained",
          className: "leat-redeem-modal__cta leat-button--pill",
          onClick: hasCouponConflict ? () => void retryReplacingCoupons() : retry,
          disabled: isSyncing,
          style: buttonInlineStyles,
          children: isSyncing ? (0, import_i18n13.__)("Updating cart\u2026", "leat-crm") : hasCouponConflict ? (0, import_i18n13.__)("Use this discount instead", "leat-crm") : itemAdded ? (0, import_i18n13.__)("Apply discount again", "leat-crm") : (0, import_i18n13.__)("Add to cart again", "leat-crm")
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime25.jsxs)("div", { className: "leat-redeem-modal__code", children: [
        /* @__PURE__ */ (0, import_jsx_runtime25.jsxs)("div", { className: "leat-redeem-modal__code-info", children: [
          /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("span", { className: "leat-redeem-modal__code-label", children: (0, import_i18n13.__)("Discount code", "leat-crm") }),
          /* @__PURE__ */ (0, import_jsx_runtime25.jsx)("code", { className: "leat-redeem-modal__code-value", children: couponCode })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime25.jsx)(
          button_default,
          {
            type: "button",
            variant: "outlined",
            className: "leat-redeem-modal__copy-button leat-button--pill-outline",
            onClick: copyCode,
            "aria-label": isCopied ? (0, import_i18n13.__)("Copied!", "leat-crm") : (0, import_i18n13.__)("Copy", "leat-crm"),
            children: isCopied ? (0, import_i18n13.__)("Copied!", "leat-crm") : (0, import_i18n13.__)("Copy", "leat-crm")
          }
        )
      ] }),
      (fullySynced || partiallySynced || unverified) && (resolvedCartUrl || resolvedCheckoutUrl) && /* @__PURE__ */ (0, import_jsx_runtime25.jsxs)("div", { className: "leat-redeem-modal__cart-actions", children: [
        resolvedCartUrl && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)(
          button_default,
          {
            href: resolvedCartUrl,
            variant: "outlined",
            className: "leat-redeem-modal__cart-link leat-button--pill-outline",
            children: (0, import_i18n13.__)("View cart", "leat-crm")
          }
        ),
        resolvedCheckoutUrl && /* @__PURE__ */ (0, import_jsx_runtime25.jsx)(
          button_default,
          {
            href: resolvedCheckoutUrl,
            variant: "contained",
            className: "leat-redeem-modal__checkout-link leat-button--pill",
            style: buttonInlineStyles,
            children: (0, import_i18n13.__)("Checkout", "leat-crm")
          }
        )
      ] })
    ] });
  };

  // packages/block-components/src/cart-integration/product-choice-picker.tsx
  var import_i18n14 = __toESM(require_i18n(), 1);
  var import_react22 = __toESM(require_react(), 1);
  var import_jsx_runtime26 = __toESM(require_jsx_runtime(), 1);
  var ProductChoicePicker = ({
    choices,
    value,
    onChange,
    heading
  }) => {
    const groupName = (0, import_react22.useId)();
    return /* @__PURE__ */ (0, import_jsx_runtime26.jsxs)("fieldset", { className: "leat-product-choice-picker", children: [
      /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("legend", { className: "leat-product-choice-picker__heading", children: heading ?? (0, import_i18n14.__)("Choose your product", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("div", { className: "leat-product-choice-picker__list", children: choices.map((choice) => {
        const inputId = `${groupName}-${choice.id}`;
        return /* @__PURE__ */ (0, import_jsx_runtime26.jsxs)(
          "label",
          {
            htmlFor: inputId,
            className: "leat-product-choice-picker__option",
            children: [
              /* @__PURE__ */ (0, import_jsx_runtime26.jsx)(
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
              choice.image && /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("span", { className: "leat-product-choice-picker__media", children: /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("img", { src: choice.image, alt: "" }) }),
              /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("span", { className: "leat-product-choice-picker__name", children: choice.name })
            ]
          },
          choice.id
        );
      }) })
    ] });
  };

  // packages/block-components/src/store/refresh-contact.ts
  var import_api_fetch6 = __toESM(require_api_fetch(), 1);
  var import_data7 = __toESM(require_data(), 1);
  async function refreshEnrollmentContact() {
    const contactResponse = await (0, import_api_fetch6.default)({
      path: "/leat/v1/contact"
    });
    const storeDispatch = (0, import_data7.dispatch)(ENROLLMENT_STORE_NAME);
    storeDispatch.setContact(contactResponse.contact);
    storeDispatch.setTier(contactResponse.tier);
    storeDispatch.setClaimedRewards(contactResponse.claimedRewards);
    return contactResponse;
  }

  // packages/block-components/src/rewards/redeem-reward.ts
  var import_api_fetch7 = __toESM(require_api_fetch(), 1);
  var REWARD_REDEEMED_EVENT = "leat:reward-redeemed";
  async function redeemReward(ruleId, productId) {
    const response = await (0, import_api_fetch7.default)({
      path: `/leat/v1/spend-rules/${ruleId}/redeem`,
      method: "POST",
      ...productId !== void 0 ? { data: { productId } } : {}
    });
    window.dispatchEvent(new CustomEvent(REWARD_REDEEMED_EVENT));
    return response;
  }

  // packages/block-components/src/rewards/redeem-flow.ts
  async function redeemRewardFlow({
    ruleId,
    productId,
    cartIntegration,
    applyWithoutProduct = false,
    onRedeemed,
    onApplied
  }) {
    const response = await redeemReward(ruleId, productId);
    const coupon = response.coupon ?? null;
    const giftcard = response.giftcard ?? null;
    const cartItem = response.cart_item ?? null;
    onRedeemed?.(coupon, cartItem);
    if (coupon && (cartItem || applyWithoutProduct)) {
      await cartIntegration.run(cartItem, coupon);
    }
    await onApplied?.(coupon, giftcard);
    try {
      await refreshEnrollmentContact();
    } catch {
    }
    return { coupon, giftcard, cartItem, response };
  }
  async function getRedeemErrorMessage(err, fallback) {
    if (err instanceof Response) {
      try {
        const data = await err.clone().json();
        if (typeof data.message === "string" && data.message) {
          return data.message;
        }
      } catch {
        return fallback;
      }
    }
    if (err && typeof err === "object") {
      if ("message" in err && typeof err.message === "string") {
        return err.message;
      }
      if ("code" in err && typeof err.code === "string") {
        return err.code;
      }
    }
    return fallback;
  }

  // packages/block-components/src/rewards/spend-rules.ts
  var import_api_fetch8 = __toESM(require_api_fetch(), 1);
  var import_react23 = __toESM(require_react(), 1);
  var GIFTCARD_REWARD_TYPES = ["STORE_CREDIT", "GIFT_CARD"];
  function isGiftcardReward(rule) {
    return GIFTCARD_REWARD_TYPES.includes(
      rule.type?.value ?? ""
    );
  }
  var translate = (value) => {
    if (!value) {
      return null;
    }
    return typeof value === "string" ? value : getTranslatedText(value);
  };
  function resolveSpendRuleText(rule, creditsCurrency) {
    const creditCost = rule.creditCost.value;
    const replacementVariables = {
      "{{credits}}": creditCost?.toString() || "0",
      "{{credits_currency}}": creditsCurrency,
      // A store credit or gift card reward's discount is its card value.
      "{{discount}}": (isGiftcardReward(rule) ? rule.giftcardValue?.value?.toString() : rule.discount?.value?.toString()) || "0"
    };
    const label = translate(rule.label.value) ?? "";
    const description = translate(rule.description?.value);
    const rewardTerms = translate(rule.rewardTerms?.value);
    return {
      label: replaceStrings(label, [replacementVariables]),
      description: description ? replaceStrings(description, [replacementVariables]) : null,
      rewardTerms: rewardTerms ? replaceStrings(rewardTerms, [replacementVariables]) : null,
      replacementVariables
    };
  }
  function getRewardProgress(currentBalance, requiredCredits) {
    const remaining = Math.max(requiredCredits - currentBalance, 0);
    const percentage = requiredCredits > 0 ? Math.min(Math.round(currentBalance / requiredCredits * 100), 100) : 100;
    return { remaining, percentage };
  }
  function useSpendRules({
    includeNotEnrolled,
    enabled = true
  }) {
    const { status, isLoading: enrollmentLoading } = useEnrollment();
    const [spendRules, setSpendRules] = (0, import_react23.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react23.useState)(true);
    const [error, setError] = (0, import_react23.useState)(null);
    const [hasReceivedData, setHasReceivedData] = (0, import_react23.useState)(false);
    const refetch = (0, import_react23.useCallback)(async () => {
      if (enrollmentLoading || !enabled) {
        return;
      }
      if (status !== "enrolled" && !includeNotEnrolled) {
        setIsLoading(false);
        setHasReceivedData(true);
        return;
      }
      try {
        const rules = await (0, import_api_fetch8.default)({
          path: "/leat/v1/spend-rules"
        });
        const orderedRules = rules.sort(
          (a, b2) => (b2.creditCost.value ?? 0) - (a.creditCost.value ?? 0)
        );
        setSpendRules(orderedRules);
        setIsLoading(false);
        setHasReceivedData(true);
      } catch (err) {
        if (isNotEnrolledError2(err)) {
          setSpendRules([]);
          setIsLoading(false);
          setHasReceivedData(true);
        } else {
          console.error("[Spend Rules] API Error:", err);
          setError(
            err.message || "Failed to load rewards"
          );
          setIsLoading(false);
        }
      }
    }, [status, enrollmentLoading, includeNotEnrolled, enabled]);
    (0, import_react23.useEffect)(() => {
      void refetch();
    }, [refetch]);
    return { spendRules, isLoading, error, hasReceivedData, refetch };
  }

  // packages/block-components/src/utils/reward-button-text.ts
  function resolveRewardButtonText(ruleText, blockText) {
    const text = typeof ruleText === "string" ? ruleText : ruleText ? getTranslatedText(ruleText) : "";
    return text.trim() !== "" ? text : blockText;
  }

  // packages/spend-rules-list/src/view.tsx
  var import_jsx_runtime27 = __toESM(require_jsx_runtime(), 1);
  var aspectRatioToCss = (ratio) => ratio.replace(":", " / ");
  var resolveRuleImageUrl = (rule, showProductPhoto) => {
    if (rule.image?.value) {
      return rule.image.value;
    }
    if (showProductPhoto && rule.productImage?.value) {
      return rule.productImage.value;
    }
    return null;
  };
  var getButtonInlineStyles = (attributes) => {
    const styles = {};
    if (attributes.buttonTextColor) {
      styles.color = attributes.buttonTextColor;
    }
    if (attributes.buttonBackgroundColor) {
      styles.backgroundColor = attributes.buttonBackgroundColor;
    }
    return styles;
  };
  var GuestState2 = ({ attributes }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-spend-rules-list__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { children: attributes.messageGuest }),
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          children: attributes.buttonTextSignIn
        }
      )
    ] });
  };
  var NotEnrolledEmptyState = ({
    attributes
  }) => {
    const [isJoining, setIsJoining] = (0, import_react24.useState)(false);
    const [joinError, setJoinError] = (0, import_react24.useState)(null);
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
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-spend-rules-list__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { children: attributes.messageNotEnrolled }),
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        button_default,
        {
          onClick: handleJoinProgram,
          disabled: isJoining,
          variant: "contained",
          children: isJoining ? "Joining..." : attributes.emptyStateButtonTextNotEnrolled
        }
      ),
      joinError && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-spend-rules-list__error", children: joinError })
    ] });
  };
  var GuestWithRulesState = ({ attributes, spendRules, creditsCurrency }) => {
    const buttonInlineStyles = getButtonInlineStyles(attributes);
    const gridStyle = {
      gridTemplateColumns: "repeat(3, 1fr)"
    };
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rules-list__grid", style: gridStyle, children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
      GuestSpendRuleCard,
      {
        rule,
        creditsCurrency,
        labelLevel: attributes.cardLabelLevel,
        buttonTextSignIn: attributes.buttonTextSignIn,
        buttonInlineStyles,
        imageAspectRatio: attributes.imageAspectRatio,
        showProductPhoto: attributes.showProductPhoto
      },
      rule.id
    )) });
  };
  var LoggedInNotEnrolledState2 = ({ attributes, spendRules, creditsCurrency }) => {
    const [isJoining, setIsJoining] = (0, import_react24.useState)(false);
    const [joinError, setJoinError] = (0, import_react24.useState)(null);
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
    const buttonInlineStyles = getButtonInlineStyles(attributes);
    const gridStyle = {
      gridTemplateColumns: "repeat(3, 1fr)"
    };
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(import_jsx_runtime27.Fragment, { children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rules-list__grid", style: gridStyle, children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
      NotEnrolledSpendRuleCard,
      {
        rule,
        creditsCurrency,
        labelLevel: attributes.cardLabelLevel,
        buttonTextJoin: attributes.buttonTextJoin,
        buttonInlineStyles,
        imageAspectRatio: attributes.imageAspectRatio,
        showProductPhoto: attributes.showProductPhoto,
        onJoinProgram: handleJoinProgram,
        isJoiningProgram: isJoining,
        joinProgramError: joinError
      },
      rule.id
    )) }) });
  };
  var SpendRulesListView = ({
    attributes,
    initialContent
  }) => {
    const {
      status,
      credits,
      creditsCurrency,
      isLoading: enrollmentLoading
    } = useEnrollment();
    const {
      spendRules,
      isLoading: isLoadingRules,
      error,
      hasReceivedData,
      refetch: fetchSpendRules
    } = useSpendRules({
      includeNotEnrolled: attributes.showRulesToNotEnrolled
    });
    if (!hasReceivedData && initialContent) {
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { dangerouslySetInnerHTML: { __html: initialContent } });
    }
    if (isLoadingRules || enrollmentLoading) {
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        SpendRulesGridSkeleton,
        {
          columns: 3,
          ariaMessage: (0, import_i18n15.__)("Loading rewards...", "leat-crm")
        }
      );
    }
    if (error) {
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rules-list__error", children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { children: error }) });
    }
    if (spendRules.length === 0 && hasReceivedData && status === "enrolled") {
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rules-list__empty", children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { children: attributes.emptyStateMessage }) });
    }
    if (status === "guest") {
      if (attributes.showRulesToNotEnrolled && spendRules.length > 0) {
        return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
          GuestWithRulesState,
          {
            attributes,
            spendRules,
            creditsCurrency: creditsCurrency ?? "points"
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(GuestState2, { attributes });
    }
    if (status === "loggedInNotEnrolled") {
      if (attributes.showRulesToNotEnrolled && spendRules.length > 0) {
        return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
          LoggedInNotEnrolledState2,
          {
            attributes,
            spendRules,
            creditsCurrency: creditsCurrency ?? "points"
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(NotEnrolledEmptyState, { attributes });
    }
    const buttonInlineStyles = getButtonInlineStyles(attributes);
    const gridStyle = {
      gridTemplateColumns: "repeat(3, 1fr)"
    };
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rules-list__grid", style: gridStyle, children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
      SpendRuleCard,
      {
        rule,
        userCredits: credits ?? 0,
        creditsCurrency: creditsCurrency ?? "points",
        labelLevel: attributes.cardLabelLevel,
        buttonTextRedeem: attributes.buttonTextRedeem,
        buttonInlineStyles,
        messageInsufficientCredits: attributes.messageInsufficientCredits,
        messageRedeemSuccess: attributes.messageRedeemSuccess,
        progressMeterText: attributes.progressMeterText,
        imageAspectRatio: attributes.imageAspectRatio,
        buttonTextLocationOnly: attributes.buttonTextLocationOnly,
        showProductPhoto: attributes.showProductPhoto,
        onRedeemSuccess: fetchSpendRules
      },
      rule.id
    )) });
  };
  var ProgressMeter = ({
    currentBalance,
    requiredCredits,
    creditsCurrency,
    progressMeterText
  }) => {
    const { remaining, percentage: progressPercentage2 } = getRewardProgress(
      currentBalance,
      requiredCredits
    );
    const displayText = replaceStrings(progressMeterText, [
      {
        "{{current_balance}}": currentBalance.toString(),
        "{{credits_currency}}": creditsCurrency,
        "{{required_credits}}": requiredCredits.toString(),
        "{{remaining_credits}}": remaining.toString()
      }
    ]);
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-spend-rule-card__progress", children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-spend-rule-card__progress-meta", children: [
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { className: "leat-spend-rule-card__progress-label", children: displayText }),
        /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("span", { className: "leat-spend-rule-card__progress-percentage", children: [
          progressPercentage2,
          "%"
        ] })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-spend-rule-card__progress-bar", children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        "div",
        {
          className: "leat-spend-rule-card__progress-fill",
          style: { width: `${progressPercentage2}%` }
        }
      ) })
    ] });
  };
  var SpendRuleCard = ({
    rule,
    userCredits,
    creditsCurrency,
    labelLevel,
    buttonTextRedeem,
    buttonInlineStyles,
    messageInsufficientCredits,
    messageRedeemSuccess,
    progressMeterText,
    imageAspectRatio,
    buttonTextLocationOnly,
    showProductPhoto = false,
    onRedeemSuccess
  }) => {
    const [isModalOpen, setIsModalOpen] = (0, import_react24.useState)(false);
    const [isRedeeming, setIsRedeeming] = (0, import_react24.useState)(false);
    const [redeemedCoupon, setRedeemedCoupon] = (0, import_react24.useState)(null);
    const [redeemedGiftcard, setRedeemedGiftcard] = (0, import_react24.useState)(null);
    const [redeemError, setRedeemError] = (0, import_react24.useState)(null);
    const [cartItem, setCartItem] = (0, import_react24.useState)(null);
    const cartIntegration = useCartIntegration();
    const productChoices = rule.productChoices ?? [];
    const hasProductChoices = productChoices.length > 1;
    const [selectedProductChoiceId, setSelectedProductChoiceId] = (0, import_react24.useState)(null);
    const selectedProductChoice = productChoices.find((choice) => choice.id === selectedProductChoiceId) ?? null;
    const creditCost = rule.creditCost.value;
    const {
      label: displayLabel,
      description: displayDescription,
      rewardTerms: displayRewardTerms,
      replacementVariables
    } = resolveSpendRuleText(rule, creditsCurrency);
    const canAfford = userCredits >= creditCost;
    const photoUrl = resolveRuleImageUrl(rule, showProductPhoto);
    const cartAttempted = cartItem !== null;
    const LabelTag = `h${labelLevel}`;
    const openModal = (e) => {
      if (e) {
        e.preventDefault();
        e.stopPropagation();
      }
      if (!canAfford) return;
      setRedeemedCoupon(null);
      setRedeemedGiftcard(null);
      setRedeemError(null);
      setCartItem(null);
      setSelectedProductChoiceId(hasProductChoices ? productChoices[0].id : null);
      cartIntegration.reset();
      setIsModalOpen(true);
    };
    const closeModal = () => {
      setIsModalOpen(false);
    };
    const handleRedeem = async () => {
      if (!canAfford || isRedeeming) return;
      setIsRedeeming(true);
      setRedeemError(null);
      setCartItem(null);
      try {
        await redeemRewardFlow({
          ruleId: rule.id,
          productId: selectedProductChoiceId ?? void 0,
          cartIntegration,
          onRedeemed: (_coupon, item) => setCartItem(item),
          onApplied: async (coupon, giftcard) => {
            if (coupon) {
              setRedeemedCoupon(coupon);
            }
            if (giftcard) {
              setRedeemedGiftcard(giftcard);
            }
            if (onRedeemSuccess) {
              await onRedeemSuccess();
            }
          }
        });
      } catch (err) {
        console.error("[Spend Rules] Failed to redeem reward:", err);
        setRedeemError(
          await getRedeemErrorMessage(
            err,
            (0, import_i18n15.__)("Failed to redeem reward. Please try again.", "leat-crm")
          )
        );
      } finally {
        setIsRedeeming(false);
      }
    };
    const redeemButtonText = resolveRewardButtonText(
      rule.buttonText?.value,
      buttonTextRedeem
    );
    const ctaText = replaceStrings(redeemButtonText, [
      { ...replacementVariables, "{{label}}": displayLabel }
    ]);
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(import_jsx_runtime27.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(
        Item,
        {
          variant: !canAfford ? "disabled" : "default",
          style: {
            "--leat-image-aspect-ratio": aspectRatioToCss(imageAspectRatio)
          },
          children: [
            photoUrl && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("img", { src: photoUrl, alt: (0, import_i18n15.__)("Reward image", "leat-crm") }) }),
            /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(ItemContent, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
              creditCost !== null && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("p", { className: "leat-spend-rule-card__cost", children: [
                creditCost,
                " ",
                creditsCurrency
              ] }),
              displayDescription && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemDescription, { children: displayDescription })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemActions, { children: rule.offlineOnly?.value === "on" ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              button_default,
              {
                renderAs: "span",
                variant: "contained",
                className: "leat-spend-rule-card__redeem-button leat-button--location",
                children: buttonTextLocationOnly
              }
            ) : canAfford ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-spend-rule-card__redeem-button leat-button--pill",
                onClick: openModal,
                style: buttonInlineStyles,
                children: redeemButtonText
              }
            ) : creditCost !== null && creditCost > 0 ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              ProgressMeter,
              {
                currentBalance: userCredits,
                requiredCredits: creditCost,
                creditsCurrency,
                progressMeterText
              }
            ) : null })
          ]
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        Modal,
        {
          isOpen: isModalOpen,
          onClose: closeModal,
          title: (0, import_i18n15.__)("Redeem reward", "leat-crm"),
          className: `leat-redeem-modal${redeemedCoupon || redeemedGiftcard ? " leat-redeem-modal--redeemed" : ""}`,
          children: redeemedGiftcard ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
            RewardGiftcard,
            {
              giftcard: redeemedGiftcard,
              title: displayLabel,
              className: "leat-redeem-modal__giftcard",
              buttonStyles: buttonInlineStyles
            }
          ) : redeemedCoupon ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
            CartResultBody,
            {
              photoUrl: selectedProductChoice?.image ?? photoUrl,
              title: selectedProductChoice?.name ?? displayLabel,
              couponCode: redeemedCoupon,
              integration: cartIntegration,
              cartAttempted,
              buttonInlineStyles
            }
          ) : /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(import_jsx_runtime27.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-redeem-modal__preview", children: [
              photoUrl && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-redeem-modal__preview-media", children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("img", { src: photoUrl, alt: "" }) }),
              /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-redeem-modal__preview-info", children: [
                /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-redeem-modal__preview-title", children: displayLabel }),
                creditCost !== null && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("p", { className: "leat-redeem-modal__preview-cost", children: [
                  creditCost,
                  " ",
                  creditsCurrency
                ] })
              ] })
            ] }),
            displayRewardTerms && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-redeem-modal__terms", children: [
              /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-redeem-modal__terms-label", children: (0, import_i18n15.__)("Reward terms", "leat-crm") }),
              /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-redeem-modal__terms-body", children: displayRewardTerms })
            ] }),
            hasProductChoices && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              ProductChoicePicker,
              {
                choices: productChoices,
                value: selectedProductChoiceId,
                onChange: setSelectedProductChoiceId
              }
            ),
            redeemError && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-redeem-modal__error", children: redeemError }),
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-redeem-modal__cta leat-button--pill",
                onClick: handleRedeem,
                disabled: isRedeeming,
                style: buttonInlineStyles,
                children: isRedeeming ? (0, import_i18n15.__)("Redeeming...", "leat-crm") : ctaText
              }
            )
          ] })
        }
      )
    ] });
  };
  var GuestSpendRuleCard = ({
    rule,
    creditsCurrency,
    labelLevel,
    buttonTextSignIn,
    buttonInlineStyles,
    imageAspectRatio,
    showProductPhoto = false
  }) => {
    const labelValue = rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const creditCost = rule.creditCost.value;
    const { label: displayLabel, description: displayDescription } = resolveSpendRuleText(rule, creditsCurrency);
    const photoUrl = resolveRuleImageUrl(rule, showProductPhoto);
    const LabelTag = `h${labelLevel}`;
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(
      Item,
      {
        variant: "default",
        style: {
          "--leat-image-aspect-ratio": aspectRatioToCss(imageAspectRatio)
        },
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemMedia, { children: photoUrl ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("img", { src: photoUrl, alt: label }) : (
            // biome-ignore lint/security/noDangerouslySetInnerHtml: This is controlled SVG content from backend
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } })
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(ItemContent, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
            creditCost !== null && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("p", { className: "leat-spend-rule-card__cost", children: [
              creditCost,
              " ",
              creditsCurrency
            ] }),
            displayDescription && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemDescription, { children: displayDescription })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemActions, { children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
            button_default,
            {
              onClick: () => openAuthModal({ intent: "auto" }),
              variant: "contained",
              className: "leat-spend-rule-card__redeem-button leat-button--pill",
              style: buttonInlineStyles,
              children: buttonTextSignIn
            }
          ) })
        ]
      }
    );
  };
  var NotEnrolledSpendRuleCard = ({
    rule,
    creditsCurrency,
    labelLevel,
    buttonTextJoin,
    buttonInlineStyles,
    imageAspectRatio,
    showProductPhoto = false,
    onJoinProgram,
    isJoiningProgram = false,
    joinProgramError
  }) => {
    const labelValue = rule.label.value;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue);
    const creditCost = rule.creditCost.value;
    const { label: displayLabel, description: displayDescription } = resolveSpendRuleText(rule, creditsCurrency);
    const photoUrl = resolveRuleImageUrl(rule, showProductPhoto);
    const LabelTag = `h${labelLevel}`;
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(
      Item,
      {
        variant: "default",
        style: {
          "--leat-image-aspect-ratio": aspectRatioToCss(imageAspectRatio)
        },
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemMedia, { children: photoUrl ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("img", { src: photoUrl, alt: label }) : (
            // biome-ignore lint/security/noDangerouslySetInnerHtml: This is controlled SVG content from backend
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } })
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(ItemContent, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
            creditCost !== null && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("p", { className: "leat-spend-rule-card__cost", children: [
              creditCost,
              " ",
              creditsCurrency
            ] }),
            displayDescription && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ItemDescription, { children: displayDescription })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(ItemActions, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
              button_default,
              {
                onClick: onJoinProgram,
                disabled: isJoiningProgram,
                variant: "contained",
                className: "leat-spend-rule-card__redeem-button leat-button--pill",
                style: buttonInlineStyles,
                children: isJoiningProgram ? (0, import_i18n15.__)("Joining...", "leat-crm") : buttonTextJoin
              }
            ),
            joinProgramError && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("div", { className: "leat-item__error", children: joinProgramError })
          ] })
        ]
      }
    );
  };
  function initSpendRulesListBlocks() {
    if (typeof window.wp === "undefined" || typeof window.wp.data === "undefined") {
      setTimeout(initSpendRulesListBlocks, 100);
      return;
    }
    const blocks = document.querySelectorAll(
      '[data-block-type="spend-rules-list"]'
    );
    if (blocks.length === 0) {
      return;
    }
    for (const block of blocks) {
      const attributes = {
        columns: Number.parseInt(block.dataset.columns || "3", 10),
        showRulesToNotEnrolled: block.dataset.showRulesToNotEnrolled === "true",
        cardLabelLevel: Number.parseInt(block.dataset.cardLabelLevel || "4", 10),
        buttonTextSignIn: block.dataset.buttonTextSignIn || "Sign In",
        buttonTextJoin: block.dataset.buttonTextJoin || "Join Program",
        buttonTextRedeem: block.dataset.buttonTextRedeem || "Redeem",
        messageInsufficientCredits: block.dataset.messageInsufficientCredits || "Insufficient credits",
        messageRedeemSuccess: block.dataset.messageRedeemSuccess || "Coupon code: {{coupon}}",
        messageGuest: block.dataset.messageGuest || "Please sign in to see available rewards",
        messageNotEnrolled: block.dataset.messageNotEnrolled || "Join our program to unlock exclusive rewards",
        emptyStateMessage: block.dataset.emptyStateMessage || "No rewards available at this time",
        emptyStateButtonTextGuest: block.dataset.emptyStateButtonTextGuest || "Sign In",
        emptyStateButtonTextNotEnrolled: block.dataset.emptyStateButtonTextNotEnrolled || "Join Program",
        progressMeterText: block.dataset.progressMeterText || "Earn {{remaining_credits}} more {{credits_currency}} to unlock",
        imageHeight: Number.parseInt(block.dataset.imageHeight || "200", 10),
        imageFit: block.dataset.imageFit || "cover",
        imageAspectRatio: block.dataset.imageAspectRatio || "1:1",
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0,
        buttonTextLocationOnly: block.dataset.buttonTextLocationOnly || "Claimable on location only",
        showProductPhoto: block.dataset.showProductPhoto === "true"
      };
      const initialContent = block.innerHTML;
      const root = (0, import_element3.createRoot)(block);
      root.render(
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
          SpendRulesListView,
          {
            attributes,
            initialContent
          }
        )
      );
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initSpendRulesListBlocks);
  } else {
    initSpendRulesListBlocks();
  }

  // packages/coupons-list/src/view.tsx
  var import_element4 = __toESM(require_element(), 1);
  var import_i18n16 = __toESM(require_i18n(), 1);
  var import_react26 = __toESM(require_react(), 1);

  // packages/block-components/src/rewards/reward-coupons.ts
  var import_api_fetch9 = __toESM(require_api_fetch(), 1);
  var import_react25 = __toESM(require_react(), 1);
  function useRewardCoupons({
    enabled = true
  } = {}) {
    const { status, isLoading: enrollmentLoading } = useEnrollment();
    const [coupons, setCoupons] = (0, import_react25.useState)([]);
    const [giftcards, setGiftcards] = (0, import_react25.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react25.useState)(true);
    const [error, setError] = (0, import_react25.useState)(null);
    const refetch = (0, import_react25.useCallback)(async () => {
      if (enrollmentLoading) {
        return;
      }
      if (status === "guest" || status === "loggedInNotEnrolled" || !enabled) {
        setIsLoading(false);
        return;
      }
      try {
        const response = await (0, import_api_fetch9.default)({
          path: "/leat/v1/coupons"
        });
        const allCoupons = [
          ...response.spend_rules_coupons,
          ...response.promotion_rules_coupons
        ].filter(
          (coupon) => coupon.rule.status.value === "publish" && (coupon.rule.label.value || coupon.rule.label.default)
        );
        setCoupons(allCoupons);
        setGiftcards(response.reward_giftcards ?? []);
        setIsLoading(false);
      } catch (err) {
        if (isNotEnrolledError2(err)) {
          setCoupons([]);
          setGiftcards([]);
        } else {
          console.error("[Coupons List] API Error:", err);
          setError(
            err.message || "Failed to load coupons"
          );
        }
        setIsLoading(false);
      }
    }, [enrollmentLoading, status, enabled]);
    (0, import_react25.useEffect)(() => {
      void refetch();
    }, [refetch]);
    (0, import_react25.useEffect)(() => {
      const refreshCoupons = () => void refetch();
      window.addEventListener(REWARD_REDEEMED_EVENT, refreshCoupons);
      return () => {
        window.removeEventListener(REWARD_REDEEMED_EVENT, refreshCoupons);
      };
    }, [refetch]);
    return { coupons, giftcards, isLoading, error, refetch };
  }

  // packages/coupons-list/src/view.tsx
  var import_jsx_runtime28 = __toESM(require_jsx_runtime(), 1);
  var GuestState3 = ({ attributes }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupons-list__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { children: attributes.messageGuest }),
      /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          children: attributes.buttonTextSignIn
        }
      )
    ] });
  };
  var NotEnrolledState = ({ attributes }) => {
    const [isJoining, setIsJoining] = (0, import_react26.useState)(false);
    const [joinError, setJoinError] = (0, import_react26.useState)(null);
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
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupons-list__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { children: attributes.messageNotEnrolled }),
      attributes.showEnrollmentPrompt && /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)(import_jsx_runtime28.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
          button_default,
          {
            onClick: handleJoinProgram,
            disabled: isJoining,
            variant: "contained",
            children: isJoining ? "Joining..." : attributes.emptyStateButtonTextNotEnrolled
          }
        ),
        joinError && /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { className: "leat-coupons-list__error", children: joinError })
      ] })
    ] });
  };
  var CouponsListView = ({ attributes }) => {
    const {
      status,
      creditsCurrency,
      isLoading: enrollmentLoading
    } = useEnrollment();
    const {
      coupons,
      giftcards,
      isLoading: isLoadingCoupons,
      error
    } = useRewardCoupons();
    if (isLoadingCoupons || enrollmentLoading) {
      return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        ItemGridSkeleton,
        {
          columns: attributes.columns,
          showMeta: true,
          ariaMessage: (0, import_i18n16.__)("Loading coupons...", "leat-crm"),
          className: "leat-coupons-list__grid"
        }
      );
    }
    if (error) {
      return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupons-list__error", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { children: error }) });
    }
    if (status === "guest") {
      return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(GuestState3, { attributes });
    }
    if (status === "loggedInNotEnrolled") {
      return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(NotEnrolledState, { attributes });
    }
    if (coupons.length === 0 && giftcards.length === 0 && status === "enrolled") {
      return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupons-list__empty", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { children: attributes.emptyStateMessage }) });
    }
    const buttonInlineStyles = {};
    if (attributes.buttonTextColor) {
      buttonInlineStyles.color = attributes.buttonTextColor;
    }
    if (attributes.buttonBackgroundColor) {
      buttonInlineStyles.backgroundColor = attributes.buttonBackgroundColor;
    }
    const gridStyle = {
      gridTemplateColumns: `repeat(${attributes.columns}, 1fr)`
    };
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupons-list__grid", style: gridStyle, children: [
      giftcards.map((giftcard) => /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        RewardGiftcardCard,
        {
          giftcard,
          creditsCurrency: creditsCurrency ?? "points",
          labelLevel: attributes.cardLabelLevel,
          buttonTextCopyCode: attributes.buttonTextCopyCode,
          buttonInlineStyles
        },
        `giftcard-${giftcard.code}`
      )),
      coupons.map((coupon, index) => /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        CouponCard,
        {
          coupon,
          creditsCurrency: creditsCurrency ?? "points",
          labelLevel: attributes.cardLabelLevel,
          discountCodeLabel: attributes.discountCodeLabel,
          buttonTextVoucherTerms: attributes.buttonTextVoucherTerms,
          buttonTextCopyCode: attributes.buttonTextCopyCode,
          buttonTextAddToCart: attributes.buttonTextAddToCart,
          buttonInlineStyles
        },
        `${coupon.type}-${coupon.code}-${index}`
      ))
    ] });
  };
  var copyToClipboard = async (text) => {
    if (navigator.clipboard?.writeText) {
      await navigator.clipboard.writeText(text);
      return;
    }
    const textarea = document.createElement("textarea");
    textarea.value = text;
    textarea.style.position = "fixed";
    textarea.style.opacity = "0";
    document.body.appendChild(textarea);
    textarea.select();
    document.execCommand("copy");
    document.body.removeChild(textarea);
  };
  var RewardGiftcardCard = ({
    giftcard,
    creditsCurrency,
    labelLevel,
    buttonTextCopyCode,
    buttonInlineStyles
  }) => {
    const [copied, setCopied] = (0, import_react26.useState)(false);
    const kind = getRewardGiftcardKind(giftcard);
    const rule = giftcard.rule;
    const labelValue = rule?.label?.value ?? rule?.label?.default ?? null;
    const label = labelValue ? replaceStrings(
      typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue),
      [
        {
          "{{credits}}": rule?.creditCost?.value?.toString() || "0",
          "{{credits_currency}}": creditsCurrency,
          "{{discount}}": giftcard.formatted_value
        }
      ]
    ) : kind;
    const LabelTag = `h${labelLevel}`;
    const balance = giftcard.formatted_balance ?? giftcard.formatted_value;
    const handleCopy = async () => {
      try {
        await copyToClipboard(giftcard.code);
      } catch (err) {
        console.error("Failed to copy gift card code:", err);
      }
      setCopied(true);
      setTimeout(() => setCopied(false), 2e3);
    };
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
      Item,
      {
        variant: "default",
        className: `leat-coupon-card--giftcard leat-coupon-card--${giftcard.type === "STORE_CREDIT" ? "store-credit" : "gift-card"}`,
        children: /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)(ItemContent, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__header", children: [
            rule?.image?.value ? /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupon-card__icon", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("img", { src: rule.image.value, alt: "" }) }) : /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              "div",
              {
                className: "leat-coupon-card__icon leat-coupon-card__icon--placeholder",
                "aria-hidden": "true"
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupon-card__title-row", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(LabelTag, { className: "leat-coupon-card__title", children: label }) })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { className: "leat-coupon-card__giftcard-balance", children: giftcard.type === "STORE_CREDIT" ? (0, import_i18n16.sprintf)(
            /* translators: %s: the store credit's balance, e.g. €25.00 */
            (0, import_i18n16.__)("Store credit balance: %s", "leat-crm"),
            balance
          ) : (0, import_i18n16.sprintf)(
            /* translators: %s: the gift card's balance, e.g. €25.00 */
            (0, import_i18n16.__)("Gift card balance: %s", "leat-crm"),
            balance
          ) }),
          /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__discount-section", children: [
            /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__discount-info", children: [
              /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("span", { className: "leat-coupon-card__discount-label", children: (0, import_i18n16.__)("Gift card code", "leat-crm") }),
              /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("code", { className: "leat-coupon-card__discount-code", children: giftcard.code })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupon-card__discount-actions", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              button_default,
              {
                variant: "contained",
                className: "leat-coupon-card__copy-button leat-button--pill",
                onClick: handleCopy,
                style: buttonInlineStyles,
                "aria-label": copied ? (0, import_i18n16.__)("Copied!", "leat-crm") : buttonTextCopyCode,
                children: copied ? (0, import_i18n16.__)("Copied!", "leat-crm") : buttonTextCopyCode
              }
            ) })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { className: "leat-coupon-card__giftcard-hint", children: getRewardGiftcardHint(giftcard) })
        ] })
      }
    );
  };
  var CouponCard = ({
    coupon,
    creditsCurrency,
    labelLevel,
    discountCodeLabel,
    buttonTextVoucherTerms,
    buttonTextCopyCode,
    buttonTextAddToCart,
    buttonInlineStyles
  }) => {
    const [copied, setCopied] = (0, import_react26.useState)(false);
    const [isTermsOpen, setIsTermsOpen] = (0, import_react26.useState)(false);
    const [isCartModalOpen, setIsCartModalOpen] = (0, import_react26.useState)(false);
    const [selectedChoiceId, setSelectedChoiceId] = (0, import_react26.useState)(null);
    const cartIntegration = useCartIntegration();
    const productChoices = coupon.cart_item_choices ?? [];
    const hasProductChoices = productChoices.length > 1;
    const selectedChoice = productChoices.find((choice) => choice.id === selectedChoiceId) ?? null;
    const labelValue = coupon.rule.label.value ?? coupon.rule.label.default;
    const label = typeof labelValue === "string" ? labelValue : getTranslatedText(labelValue ?? null);
    const descriptionValue = coupon.rule.description?.value ?? coupon.rule.description?.default;
    const description = descriptionValue ? typeof descriptionValue === "string" ? descriptionValue : getTranslatedText(descriptionValue) : null;
    const termsValue = coupon.rule.rewardTerms?.value ?? coupon.rule.rewardTerms?.default;
    const rewardTerms = termsValue ? typeof termsValue === "string" ? termsValue : getTranslatedText(termsValue) : null;
    const creditCost = coupon.rule.creditCost?.value;
    const discount = coupon.rule.discountValue?.value;
    const replacementVariables = {
      "{{credits}}": creditCost?.toString() || "0",
      "{{credits_currency}}": creditsCurrency,
      "{{discount}}": discount?.toString() || "0",
      "{{coupon}}": coupon.code
    };
    const displayLabel = replaceStrings(label, [replacementVariables]);
    const displayDescription = description ? replaceStrings(description, [replacementVariables]) : null;
    const displayRewardTerms = rewardTerms ? replaceStrings(rewardTerms, [replacementVariables]) : null;
    const LabelTag = `h${labelLevel}`;
    const handleCopy = async () => {
      try {
        if (navigator.clipboard?.writeText) {
          await navigator.clipboard.writeText(coupon.code);
        } else {
          const textarea = document.createElement("textarea");
          textarea.value = coupon.code;
          textarea.style.position = "fixed";
          textarea.style.opacity = "0";
          document.body.appendChild(textarea);
          textarea.select();
          document.execCommand("copy");
          document.body.removeChild(textarea);
        }
        setCopied(true);
        setTimeout(() => setCopied(false), 2e3);
      } catch (err) {
        console.error("Failed to copy coupon code:", err);
        setCopied(true);
        setTimeout(() => setCopied(false), 2e3);
      }
    };
    const openCartModal = () => {
      if (!coupon.cart_item) return;
      cartIntegration.reset();
      setSelectedChoiceId(hasProductChoices ? productChoices[0].id : null);
      setIsCartModalOpen(true);
      if (!hasProductChoices) {
        void cartIntegration.run(coupon.cart_item, coupon.code);
      }
    };
    const confirmCartChoice = () => {
      if (!selectedChoice) return;
      void cartIntegration.run(selectedChoice, coupon.code);
    };
    const closeCartModal = () => {
      setIsCartModalOpen(false);
    };
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)(import_jsx_runtime28.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(Item, { variant: "default", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)(ItemContent, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__header", children: [
          coupon.rule.image?.value ? /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("div", { className: "leat-coupon-card__icon", children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("img", { src: coupon.rule.image.value, alt: "" }) }) : coupon.rule.svg ? /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
            "div",
            {
              className: "leat-coupon-card__icon",
              dangerouslySetInnerHTML: { __html: coupon.rule.svg }
            }
          ) : /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
            "div",
            {
              className: "leat-coupon-card__icon leat-coupon-card__icon--placeholder",
              "aria-hidden": "true"
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__title-row", children: [
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(LabelTag, { className: "leat-coupon-card__title", children: displayLabel }),
            displayRewardTerms && /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              "button",
              {
                type: "button",
                className: "leat-coupon-card__terms-link",
                onClick: () => setIsTermsOpen(true),
                "aria-label": buttonTextVoucherTerms,
                children: buttonTextVoucherTerms
              }
            )
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__discount-section", children: [
          /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__discount-info", children: [
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("span", { className: "leat-coupon-card__discount-label", children: discountCodeLabel }),
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("code", { className: "leat-coupon-card__discount-code", children: coupon.code })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)("div", { className: "leat-coupon-card__discount-actions", children: [
            coupon.cart_item && /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              button_default,
              {
                variant: "contained",
                className: "leat-coupon-card__add-to-cart-button leat-button--pill",
                onClick: openCartModal,
                style: buttonInlineStyles,
                children: buttonTextAddToCart
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              button_default,
              {
                variant: coupon.cart_item ? "outlined" : "contained",
                className: `leat-coupon-card__copy-button ${coupon.cart_item ? "leat-button--pill-outline" : "leat-button--pill"}`,
                onClick: handleCopy,
                style: buttonInlineStyles,
                "aria-label": copied ? (0, import_i18n16.__)("Copied!", "leat-crm") : buttonTextCopyCode,
                children: copied ? (0, import_i18n16.__)("Copied!", "leat-crm") : buttonTextCopyCode
              }
            )
          ] })
        ] })
      ] }) }),
      displayRewardTerms && /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        Modal,
        {
          isOpen: isTermsOpen,
          onClose: () => setIsTermsOpen(false),
          title: buttonTextVoucherTerms,
          className: "leat-coupon-terms-modal",
          children: /* @__PURE__ */ (0, import_jsx_runtime28.jsx)("p", { className: "leat-coupon-terms-modal__body", children: displayRewardTerms })
        }
      ),
      coupon.cart_item && /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
        Modal,
        {
          isOpen: isCartModalOpen,
          onClose: closeCartModal,
          title: cartIntegration.attempted ? (0, import_i18n16.__)("Add to cart", "leat-crm") : (0, import_i18n16.__)("Choose your product", "leat-crm"),
          className: `leat-redeem-modal${cartIntegration.attempted ? " leat-redeem-modal--redeemed" : ""}`,
          children: hasProductChoices && !cartIntegration.attempted ? /* @__PURE__ */ (0, import_jsx_runtime28.jsxs)(import_jsx_runtime28.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              ProductChoicePicker,
              {
                choices: productChoices,
                value: selectedChoiceId,
                onChange: setSelectedChoiceId
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
              button_default,
              {
                type: "button",
                variant: "contained",
                className: "leat-redeem-modal__cta leat-button--pill",
                onClick: confirmCartChoice,
                disabled: !selectedChoice,
                style: buttonInlineStyles,
                children: buttonTextAddToCart
              }
            )
          ] }) : /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(
            CartResultBody,
            {
              photoUrl: selectedChoice?.image ?? coupon.rule.image?.value ?? null,
              title: selectedChoice?.name ?? displayLabel,
              couponCode: coupon.code,
              integration: cartIntegration,
              cartAttempted: true,
              buttonInlineStyles
            }
          )
        }
      )
    ] });
  };
  function initCouponsListBlocks() {
    if (typeof window.wp === "undefined" || typeof window.wp.data === "undefined") {
      setTimeout(initCouponsListBlocks, 100);
      return;
    }
    const blocks = document.querySelectorAll(
      '[data-block-type="coupons-list"]'
    );
    if (blocks.length === 0) {
      return;
    }
    for (const block of blocks) {
      const attributes = {
        columns: Number.parseInt(block.dataset.columns || "2", 10),
        cardLabelLevel: Number.parseInt(block.dataset.cardLabelLevel || "4", 10),
        buttonTextSignIn: block.dataset.buttonTextSignIn || "Sign In",
        buttonTextVoucherTerms: block.dataset.buttonTextVoucherTerms || "Reward terms",
        buttonTextCopyCode: block.dataset.buttonTextCopyCode || "Copy code",
        buttonTextAddToCart: block.dataset.buttonTextAddToCart || "Add to cart",
        discountCodeLabel: block.dataset.discountCodeLabel || "Discount code",
        messageGuest: block.dataset.messageGuest || "Please sign in to view your coupons",
        messageNotEnrolled: block.dataset.messageNotEnrolled || "Join our program to earn exclusive coupons",
        emptyStateMessage: block.dataset.emptyStateMessage || "You don't have any coupons yet",
        emptyStateButtonTextGuest: block.dataset.emptyStateButtonTextGuest || "Sign In",
        emptyStateButtonTextNotEnrolled: block.dataset.emptyStateButtonTextNotEnrolled || "Join Program",
        showEnrollmentPrompt: block.dataset.showEnrollmentPrompt !== "false",
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0
      };
      const root = (0, import_element4.createRoot)(block);
      root.render(/* @__PURE__ */ (0, import_jsx_runtime28.jsx)(CouponsListView, { attributes }));
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initCouponsListBlocks);
  } else {
    initCouponsListBlocks();
  }

  // packages/giftcard-balance/src/view.tsx
  var import_element6 = __toESM(require_element(), 1);
  var import_i18n17 = __toESM(require_i18n(), 1);

  // packages/giftcard-balance/src/balance-form.tsx
  var import_element5 = __toESM(require_element(), 1);
  var import_jsx_runtime29 = __toESM(require_jsx_runtime(), 1);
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
  var GiftBoxIcon = () => /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("rect", { x: "6", y: "14", width: "32", height: "7", rx: "1.5" }),
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("path", { d: "M8.5 21v14.5A1.5 1.5 0 0 0 10 37h24a1.5 1.5 0 0 0 1.5-1.5V21" }),
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("path", { d: "M22 14v23" }),
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("path", { d: "M22 14c-1.6-3.6-4.6-6.5-7.2-6.5-1.6 0-2.6 1-2.6 2.4 0 2.6 4 4.1 9.8 4.1Z" }),
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("path", { d: "M22 14c1.6-3.6 4.6-6.5 7.2-6.5 1.6 0 2.6 1 2.6 2.4 0 2.6-4 4.1-9.8 4.1Z" })
      ]
    }
  );
  function Summary({
    attributes,
    result
  }) {
    if (!result) {
      return attributes.description ? /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemDescription, { children: attributes.description }) : null;
    }
    if (result.status === "inactive") {
      return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemDescription, { className: "leat-giftcard-balance__status", children: attributes.inactiveMessage });
    }
    if (result.status === "expired") {
      return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemDescription, { className: "leat-giftcard-balance__status", children: replaceStrings(attributes.expiredMessage, [
        { date: result.expires_at_formatted ?? "" }
      ]) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(import_jsx_runtime29.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemMeta, { className: "leat-giftcard-balance__amount", children: result.balance_formatted }),
      result.expires_at_formatted && /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(ItemDescription, { children: [
        attributes.expiresLabel,
        " ",
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("time", { dateTime: result.expires_at ?? void 0, children: result.expires_at_formatted })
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
    const inputId = (0, import_element5.useId)();
    const errorId = `${inputId}-error`;
    const LabelTag = `h${attributes.cardLabelLevel || 4}`;
    return /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(Item, { variant: "default", className: "leat-giftcard-balance__card", children: [
      /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(GiftBoxIcon, {}) }),
      /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(ItemContent, { children: [
        attributes.title && /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemLabel, { as: LabelTag, children: attributes.title }),
        /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-giftcard-balance__summary", "aria-live": "polite", children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(Summary, { attributes, result }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(
        "form",
        {
          className: "leat-giftcard-balance__form",
          onSubmit: (event) => {
            event.preventDefault();
            onSubmit();
          },
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("label", { className: "leat-giftcard-balance__sr-only", htmlFor: inputId, children: attributes.inputLabel }),
            /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)("div", { className: "leat-coupon-code leat-giftcard-balance__entry", children: [
              /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-coupon-code__code-section", children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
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
              /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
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
            error && /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { id: errorId, role: "alert", children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(ItemError, { children: error }) })
          ]
        }
      )
    ] });
  }

  // packages/giftcard-balance/src/view.tsx
  var import_jsx_runtime30 = __toESM(require_jsx_runtime(), 1);
  function errorMessage(err) {
    if (err && typeof err === "object" && "message" in err && typeof err.message === "string" && err.message !== "") {
      return err.message;
    }
    return (0, import_i18n17.__)("Something went wrong. Please try again.", "leat-crm");
  }
  function GiftcardBalanceView({
    attributes
  }) {
    const [code, setCode] = (0, import_element6.useState)("");
    const [isLoading, setIsLoading] = (0, import_element6.useState)(false);
    const [error, setError] = (0, import_element6.useState)(null);
    const [result, setResult] = (0, import_element6.useState)(null);
    const check = async () => {
      const trimmed = code.trim();
      if (trimmed === "" || isLoading) {
        return;
      }
      setIsLoading(true);
      setError(null);
      setResult(null);
      try {
        setResult(await getGiftcardBalance(trimmed));
      } catch (err) {
        setError(errorMessage(err));
      } finally {
        setIsLoading(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(
      BalanceForm,
      {
        attributes,
        code,
        onCodeChange: (value) => {
          setCode(value);
          setError(null);
        },
        onSubmit: check,
        isLoading,
        error,
        result
      }
    );
  }
  function initGiftcardBalanceBlocks() {
    const blocks = document.querySelectorAll(
      '[data-block-type="giftcard-balance"]'
    );
    for (const block of blocks) {
      if (block.dataset.leatGiftcardBalanceBound === "1") continue;
      block.dataset.leatGiftcardBalanceBound = "1";
      const attributes = {
        title: block.dataset.title ?? "",
        description: block.dataset.description ?? "",
        cardLabelLevel: Number.parseInt(block.dataset.cardLabelLevel || "4", 10),
        inputLabel: block.dataset.inputLabel ?? "",
        inputPlaceholder: block.dataset.inputPlaceholder ?? "",
        buttonText: block.dataset.buttonText ?? "",
        expiresLabel: block.dataset.expiresLabel ?? "",
        expiredMessage: block.dataset.expiredMessage ?? "",
        inactiveMessage: block.dataset.inactiveMessage ?? "",
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0
      };
      (0, import_element6.createRoot)(block).render(/* @__PURE__ */ (0, import_jsx_runtime30.jsx)(GiftcardBalanceView, { attributes }));
    }
  }
  if (typeof document !== "undefined") {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", initGiftcardBalanceBlocks);
    } else {
      initGiftcardBalanceBlocks();
    }
  }

  // packages/referral-rewards/src/view.tsx
  var import_element7 = __toESM(require_element(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/index.mjs
  var import_jsx_runtime33 = __toESM(require_jsx_runtime(), 1);
  var import_react36 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/LayoutGroupContext.mjs
  var import_react27 = __toESM(require_react(), 1);
  var LayoutGroupContext = (0, import_react27.createContext)({});

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/use-constant.mjs
  var import_react28 = __toESM(require_react(), 1);
  function useConstant(init) {
    const ref = (0, import_react28.useRef)(null);
    if (ref.current === null) {
      ref.current = init();
    }
    return ref.current;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/use-isomorphic-effect.mjs
  var import_react29 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/is-browser.mjs
  var isBrowser = typeof window !== "undefined";

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/use-isomorphic-effect.mjs
  var useIsomorphicLayoutEffect = isBrowser ? import_react29.useLayoutEffect : import_react29.useEffect;

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/PresenceChild.mjs
  var import_jsx_runtime32 = __toESM(require_jsx_runtime(), 1);
  var React13 = __toESM(require_react(), 1);
  var import_react33 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/PresenceContext.mjs
  var import_react30 = __toESM(require_react(), 1);
  var PresenceContext = /* @__PURE__ */ (0, import_react30.createContext)(null);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/PopChild.mjs
  var import_jsx_runtime31 = __toESM(require_jsx_runtime(), 1);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/array.mjs
  function addUniqueItem(arr, item) {
    if (arr.indexOf(item) === -1)
      arr.push(item);
  }
  function removeItem(arr, item) {
    const index = arr.indexOf(item);
    if (index > -1)
      arr.splice(index, 1);
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/clamp.mjs
  var clamp = (min, max, v2) => {
    if (v2 > max)
      return max;
    if (v2 < min)
      return min;
    return v2;
  };

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/format-error-message.mjs
  function formatErrorMessage(message, errorCode) {
    return errorCode ? `${message}. For more information and steps for solving, visit https://motion.dev/troubleshooting/${errorCode}` : message;
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/errors.mjs
  var warning = () => {
  };
  var invariant2 = () => {
  };
  if (true) {
    warning = (check, message, errorCode) => {
      if (!check && typeof console !== "undefined") {
        console.warn(formatErrorMessage(message, errorCode));
      }
    };
    invariant2 = (check, message, errorCode) => {
      if (!check) {
        throw new Error(formatErrorMessage(message, errorCode));
      }
    };
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/global-config.mjs
  var MotionGlobalConfig = {};

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/is-numerical-string.mjs
  var isNumericalString = (v2) => /^-?(?:\d+(?:\.\d+)?|\.\d+)$/u.test(v2);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/is-object.mjs
  function isObject2(value) {
    return typeof value === "object" && value !== null;
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/is-zero-value-string.mjs
  var isZeroValueString = (v2) => /^0[^.\s]+$/u.test(v2);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/memo.mjs
  // @__NO_SIDE_EFFECTS__
  function memo2(callback) {
    let result;
    return () => {
      if (result === void 0)
        result = callback();
      return result;
    };
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/noop.mjs
  var noop2 = /* @__NO_SIDE_EFFECTS__ */ (any) => any;

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/pipe.mjs
  var combineFunctions = (a, b2) => (v2) => b2(a(v2));
  var pipe = (...transformers) => transformers.reduce(combineFunctions);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/progress.mjs
  var progress = /* @__NO_SIDE_EFFECTS__ */ (from, to, value) => {
    const toFromDifference = to - from;
    return toFromDifference === 0 ? 1 : (value - from) / toFromDifference;
  };

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/subscription-manager.mjs
  var SubscriptionManager = class {
    constructor() {
      this.subscriptions = [];
    }
    add(handler) {
      addUniqueItem(this.subscriptions, handler);
      return () => removeItem(this.subscriptions, handler);
    }
    notify(a, b2, c) {
      const numSubscriptions = this.subscriptions.length;
      if (!numSubscriptions)
        return;
      if (numSubscriptions === 1) {
        this.subscriptions[0](a, b2, c);
      } else {
        for (let i = 0; i < numSubscriptions; i++) {
          const handler = this.subscriptions[i];
          handler && handler(a, b2, c);
        }
      }
    }
    getSize() {
      return this.subscriptions.length;
    }
    clear() {
      this.subscriptions.length = 0;
    }
  };

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/time-conversion.mjs
  var secondsToMilliseconds = /* @__NO_SIDE_EFFECTS__ */ (seconds) => seconds * 1e3;
  var millisecondsToSeconds = /* @__NO_SIDE_EFFECTS__ */ (milliseconds) => milliseconds / 1e3;

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/velocity-per-second.mjs
  function velocityPerSecond(velocity, frameDuration) {
    return frameDuration ? velocity * (1e3 / frameDuration) : 0;
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/warn-once.mjs
  var warned = /* @__PURE__ */ new Set();
  function warnOnce(condition, message, errorCode) {
    if (condition || warned.has(message))
      return;
    console.warn(formatErrorMessage(message, errorCode));
    warned.add(message);
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/cubic-bezier.mjs
  var calcBezier = (t, a1, a2) => (((1 - 3 * a2 + 3 * a1) * t + (3 * a2 - 6 * a1)) * t + 3 * a1) * t;
  var subdivisionPrecision = 1e-7;
  var subdivisionMaxIterations = 12;
  function binarySubdivide(x, lowerBound, upperBound, mX1, mX2) {
    let currentX;
    let currentT;
    let i = 0;
    do {
      currentT = lowerBound + (upperBound - lowerBound) / 2;
      currentX = calcBezier(currentT, mX1, mX2) - x;
      if (currentX > 0) {
        upperBound = currentT;
      } else {
        lowerBound = currentT;
      }
    } while (Math.abs(currentX) > subdivisionPrecision && ++i < subdivisionMaxIterations);
    return currentT;
  }
  function cubicBezier(mX1, mY1, mX2, mY2) {
    if (mX1 === mY1 && mX2 === mY2)
      return noop2;
    const getTForX = (aX) => binarySubdivide(aX, 0, 1, mX1, mX2);
    return (t) => t === 0 || t === 1 ? t : calcBezier(getTForX(t), mY1, mY2);
  }

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/modifiers/mirror.mjs
  var mirrorEasing = (easing) => (p) => p <= 0.5 ? easing(2 * p) / 2 : (2 - easing(2 * (1 - p))) / 2;

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/modifiers/reverse.mjs
  var reverseEasing = (easing) => (p) => 1 - easing(1 - p);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/back.mjs
  var backOut = /* @__PURE__ */ cubicBezier(0.33, 1.53, 0.69, 0.99);
  var backIn = /* @__PURE__ */ reverseEasing(backOut);
  var backInOut = /* @__PURE__ */ mirrorEasing(backIn);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/anticipate.mjs
  var anticipate = (p) => (p *= 2) < 1 ? 0.5 * backIn(p) : 0.5 * (2 - Math.pow(2, -10 * (p - 1)));

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/circ.mjs
  var circIn = (p) => 1 - Math.sin(Math.acos(p));
  var circOut = reverseEasing(circIn);
  var circInOut = mirrorEasing(circIn);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/ease.mjs
  var easeIn = /* @__PURE__ */ cubicBezier(0.42, 0, 1, 1);
  var easeOut = /* @__PURE__ */ cubicBezier(0, 0, 0.58, 1);
  var easeInOut = /* @__PURE__ */ cubicBezier(0.42, 0, 0.58, 1);

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/utils/is-easing-array.mjs
  var isEasingArray = (ease2) => {
    return Array.isArray(ease2) && typeof ease2[0] !== "number";
  };

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/utils/is-bezier-definition.mjs
  var isBezierDefinition = (easing) => Array.isArray(easing) && typeof easing[0] === "number";

  // node_modules/.pnpm/motion-utils@12.23.6/node_modules/motion-utils/dist/es/easing/utils/map.mjs
  var easingLookup = {
    linear: noop2,
    easeIn,
    easeInOut,
    easeOut,
    circIn,
    circInOut,
    circOut,
    backIn,
    backInOut,
    backOut,
    anticipate
  };
  var isValidEasing = (easing) => {
    return typeof easing === "string";
  };
  var easingDefinitionToFunction = (definition) => {
    if (isBezierDefinition(definition)) {
      invariant2(definition.length === 4, `Cubic bezier arrays must contain four numerical values.`, "cubic-bezier-length");
      const [x1, y1, x2, y2] = definition;
      return cubicBezier(x1, y1, x2, y2);
    } else if (isValidEasing(definition)) {
      invariant2(easingLookup[definition] !== void 0, `Invalid easing type '${definition}'`, "invalid-easing-type");
      return easingLookup[definition];
    }
    return definition;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/order.mjs
  var stepsOrder = [
    "setup",
    // Compute
    "read",
    // Read
    "resolveKeyframes",
    // Write/Read/Write/Read
    "preUpdate",
    // Compute
    "update",
    // Compute
    "preRender",
    // Compute
    "render",
    // Write
    "postRender"
    // Compute
  ];

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/stats/buffer.mjs
  var statsBuffer = {
    value: null,
    addProjectionMetrics: null
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/render-step.mjs
  function createRenderStep(runNextFrame, stepName) {
    let thisFrame = /* @__PURE__ */ new Set();
    let nextFrame = /* @__PURE__ */ new Set();
    let isProcessing = false;
    let flushNextFrame = false;
    const toKeepAlive = /* @__PURE__ */ new WeakSet();
    let latestFrameData = {
      delta: 0,
      timestamp: 0,
      isProcessing: false
    };
    let numCalls = 0;
    function triggerCallback(callback) {
      if (toKeepAlive.has(callback)) {
        step.schedule(callback);
        runNextFrame();
      }
      numCalls++;
      callback(latestFrameData);
    }
    const step = {
      /**
       * Schedule a process to run on the next frame.
       */
      schedule: (callback, keepAlive = false, immediate = false) => {
        const addToCurrentFrame = immediate && isProcessing;
        const queue = addToCurrentFrame ? thisFrame : nextFrame;
        if (keepAlive)
          toKeepAlive.add(callback);
        if (!queue.has(callback))
          queue.add(callback);
        return callback;
      },
      /**
       * Cancel the provided callback from running on the next frame.
       */
      cancel: (callback) => {
        nextFrame.delete(callback);
        toKeepAlive.delete(callback);
      },
      /**
       * Execute all schedule callbacks.
       */
      process: (frameData2) => {
        latestFrameData = frameData2;
        if (isProcessing) {
          flushNextFrame = true;
          return;
        }
        isProcessing = true;
        [thisFrame, nextFrame] = [nextFrame, thisFrame];
        thisFrame.forEach(triggerCallback);
        if (stepName && statsBuffer.value) {
          statsBuffer.value.frameloop[stepName].push(numCalls);
        }
        numCalls = 0;
        thisFrame.clear();
        isProcessing = false;
        if (flushNextFrame) {
          flushNextFrame = false;
          step.process(frameData2);
        }
      }
    };
    return step;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/batcher.mjs
  var maxElapsed = 40;
  function createRenderBatcher(scheduleNextBatch, allowKeepAlive) {
    let runNextFrame = false;
    let useDefaultElapsed = true;
    const state = {
      delta: 0,
      timestamp: 0,
      isProcessing: false
    };
    const flagRunNextFrame = () => runNextFrame = true;
    const steps = stepsOrder.reduce((acc, key) => {
      acc[key] = createRenderStep(flagRunNextFrame, allowKeepAlive ? key : void 0);
      return acc;
    }, {});
    const { setup, read, resolveKeyframes, preUpdate, update, preRender, render, postRender } = steps;
    const processBatch = () => {
      const timestamp = MotionGlobalConfig.useManualTiming ? state.timestamp : performance.now();
      runNextFrame = false;
      if (!MotionGlobalConfig.useManualTiming) {
        state.delta = useDefaultElapsed ? 1e3 / 60 : Math.max(Math.min(timestamp - state.timestamp, maxElapsed), 1);
      }
      state.timestamp = timestamp;
      state.isProcessing = true;
      setup.process(state);
      read.process(state);
      resolveKeyframes.process(state);
      preUpdate.process(state);
      update.process(state);
      preRender.process(state);
      render.process(state);
      postRender.process(state);
      state.isProcessing = false;
      if (runNextFrame && allowKeepAlive) {
        useDefaultElapsed = false;
        scheduleNextBatch(processBatch);
      }
    };
    const wake = () => {
      runNextFrame = true;
      useDefaultElapsed = true;
      if (!state.isProcessing) {
        scheduleNextBatch(processBatch);
      }
    };
    const schedule = stepsOrder.reduce((acc, key) => {
      const step = steps[key];
      acc[key] = (process2, keepAlive = false, immediate = false) => {
        if (!runNextFrame)
          wake();
        return step.schedule(process2, keepAlive, immediate);
      };
      return acc;
    }, {});
    const cancel = (process2) => {
      for (let i = 0; i < stepsOrder.length; i++) {
        steps[stepsOrder[i]].cancel(process2);
      }
    };
    return { schedule, cancel, state, steps };
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/frame.mjs
  var { schedule: frame, cancel: cancelFrame, state: frameData, steps: frameSteps } = /* @__PURE__ */ createRenderBatcher(typeof requestAnimationFrame !== "undefined" ? requestAnimationFrame : noop2, true);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/sync-time.mjs
  var now;
  function clearTime() {
    now = void 0;
  }
  var time = {
    now: () => {
      if (now === void 0) {
        time.set(frameData.isProcessing || MotionGlobalConfig.useManualTiming ? frameData.timestamp : performance.now());
      }
      return now;
    },
    set: (newTime) => {
      now = newTime;
      queueMicrotask(clearTime);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/stats/animation-count.mjs
  var activeAnimations = {
    layout: 0,
    mainThread: 0,
    waapi: 0
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/is-css-variable.mjs
  var checkStringStartsWith = (token) => (key) => typeof key === "string" && key.startsWith(token);
  var isCSSVariableName = /* @__PURE__ */ checkStringStartsWith("--");
  var startsAsVariableToken = /* @__PURE__ */ checkStringStartsWith("var(--");
  var isCSSVariableToken = (value) => {
    const startsWithToken = startsAsVariableToken(value);
    if (!startsWithToken)
      return false;
    return singleCssVariableRegex.test(value.split("/*")[0].trim());
  };
  var singleCssVariableRegex = /var\(--(?:[\w-]+\s*|[\w-]+\s*,(?:\s*[^)(\s]|\s*\((?:[^)(]|\([^)(]*\))*\))+\s*)\)$/iu;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/numbers/index.mjs
  var number = {
    test: (v2) => typeof v2 === "number",
    parse: parseFloat,
    transform: (v2) => v2
  };
  var alpha = {
    ...number,
    transform: (v2) => clamp(0, 1, v2)
  };
  var scale = {
    ...number,
    default: 1
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/sanitize.mjs
  var sanitize = (v2) => Math.round(v2 * 1e5) / 1e5;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/float-regex.mjs
  var floatRegex = /-?(?:\d+(?:\.\d+)?|\.\d+)/gu;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/is-nullish.mjs
  function isNullish(v2) {
    return v2 == null;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/single-color-regex.mjs
  var singleColorRegex = /^(?:#[\da-f]{3,8}|(?:rgb|hsl)a?\((?:-?[\d.]+%?[,\s]+){2}-?[\d.]+%?\s*(?:[,/]\s*)?(?:\b\d+(?:\.\d+)?|\.\d+)?%?\))$/iu;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/utils.mjs
  var isColorString = (type, testProp) => (v2) => {
    return Boolean(typeof v2 === "string" && singleColorRegex.test(v2) && v2.startsWith(type) || testProp && !isNullish(v2) && Object.prototype.hasOwnProperty.call(v2, testProp));
  };
  var splitColor = (aName, bName, cName) => (v2) => {
    if (typeof v2 !== "string")
      return v2;
    const [a, b2, c, alpha2] = v2.match(floatRegex);
    return {
      [aName]: parseFloat(a),
      [bName]: parseFloat(b2),
      [cName]: parseFloat(c),
      alpha: alpha2 !== void 0 ? parseFloat(alpha2) : 1
    };
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/rgba.mjs
  var clampRgbUnit = (v2) => clamp(0, 255, v2);
  var rgbUnit = {
    ...number,
    transform: (v2) => Math.round(clampRgbUnit(v2))
  };
  var rgba = {
    test: /* @__PURE__ */ isColorString("rgb", "red"),
    parse: /* @__PURE__ */ splitColor("red", "green", "blue"),
    transform: ({ red, green, blue, alpha: alpha$1 = 1 }) => "rgba(" + rgbUnit.transform(red) + ", " + rgbUnit.transform(green) + ", " + rgbUnit.transform(blue) + ", " + sanitize(alpha.transform(alpha$1)) + ")"
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/hex.mjs
  function parseHex(v2) {
    let r2 = "";
    let g = "";
    let b2 = "";
    let a = "";
    if (v2.length > 5) {
      r2 = v2.substring(1, 3);
      g = v2.substring(3, 5);
      b2 = v2.substring(5, 7);
      a = v2.substring(7, 9);
    } else {
      r2 = v2.substring(1, 2);
      g = v2.substring(2, 3);
      b2 = v2.substring(3, 4);
      a = v2.substring(4, 5);
      r2 += r2;
      g += g;
      b2 += b2;
      a += a;
    }
    return {
      red: parseInt(r2, 16),
      green: parseInt(g, 16),
      blue: parseInt(b2, 16),
      alpha: a ? parseInt(a, 16) / 255 : 1
    };
  }
  var hex = {
    test: /* @__PURE__ */ isColorString("#"),
    parse: parseHex,
    transform: rgba.transform
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/numbers/units.mjs
  var createUnitType = /* @__NO_SIDE_EFFECTS__ */ (unit) => ({
    test: (v2) => typeof v2 === "string" && v2.endsWith(unit) && v2.split(" ").length === 1,
    parse: parseFloat,
    transform: (v2) => `${v2}${unit}`
  });
  var degrees = /* @__PURE__ */ createUnitType("deg");
  var percent = /* @__PURE__ */ createUnitType("%");
  var px = /* @__PURE__ */ createUnitType("px");
  var vh = /* @__PURE__ */ createUnitType("vh");
  var vw = /* @__PURE__ */ createUnitType("vw");
  var progressPercentage = /* @__PURE__ */ (() => ({
    ...percent,
    parse: (v2) => percent.parse(v2) / 100,
    transform: (v2) => percent.transform(v2 * 100)
  }))();

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/hsla.mjs
  var hsla = {
    test: /* @__PURE__ */ isColorString("hsl", "hue"),
    parse: /* @__PURE__ */ splitColor("hue", "saturation", "lightness"),
    transform: ({ hue, saturation, lightness, alpha: alpha$1 = 1 }) => {
      return "hsla(" + Math.round(hue) + ", " + percent.transform(sanitize(saturation)) + ", " + percent.transform(sanitize(lightness)) + ", " + sanitize(alpha.transform(alpha$1)) + ")";
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/index.mjs
  var color = {
    test: (v2) => rgba.test(v2) || hex.test(v2) || hsla.test(v2),
    parse: (v2) => {
      if (rgba.test(v2)) {
        return rgba.parse(v2);
      } else if (hsla.test(v2)) {
        return hsla.parse(v2);
      } else {
        return hex.parse(v2);
      }
    },
    transform: (v2) => {
      return typeof v2 === "string" ? v2 : v2.hasOwnProperty("red") ? rgba.transform(v2) : hsla.transform(v2);
    },
    getAnimatableNone: (v2) => {
      const parsed = color.parse(v2);
      parsed.alpha = 0;
      return color.transform(parsed);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/color-regex.mjs
  var colorRegex = /(?:#[\da-f]{3,8}|(?:rgb|hsl)a?\((?:-?[\d.]+%?[,\s]+){2}-?[\d.]+%?\s*(?:[,/]\s*)?(?:\b\d+(?:\.\d+)?|\.\d+)?%?\))/giu;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/complex/index.mjs
  function test(v2) {
    return isNaN(v2) && typeof v2 === "string" && (v2.match(floatRegex)?.length || 0) + (v2.match(colorRegex)?.length || 0) > 0;
  }
  var NUMBER_TOKEN = "number";
  var COLOR_TOKEN = "color";
  var VAR_TOKEN = "var";
  var VAR_FUNCTION_TOKEN = "var(";
  var SPLIT_TOKEN = "${}";
  var complexRegex = /var\s*\(\s*--(?:[\w-]+\s*|[\w-]+\s*,(?:\s*[^)(\s]|\s*\((?:[^)(]|\([^)(]*\))*\))+\s*)\)|#[\da-f]{3,8}|(?:rgb|hsl)a?\((?:-?[\d.]+%?[,\s]+){2}-?[\d.]+%?\s*(?:[,/]\s*)?(?:\b\d+(?:\.\d+)?|\.\d+)?%?\)|-?(?:\d+(?:\.\d+)?|\.\d+)/giu;
  function analyseComplexValue(value) {
    const originalValue = value.toString();
    const values = [];
    const indexes = {
      color: [],
      number: [],
      var: []
    };
    const types = [];
    let i = 0;
    const tokenised = originalValue.replace(complexRegex, (parsedValue) => {
      if (color.test(parsedValue)) {
        indexes.color.push(i);
        types.push(COLOR_TOKEN);
        values.push(color.parse(parsedValue));
      } else if (parsedValue.startsWith(VAR_FUNCTION_TOKEN)) {
        indexes.var.push(i);
        types.push(VAR_TOKEN);
        values.push(parsedValue);
      } else {
        indexes.number.push(i);
        types.push(NUMBER_TOKEN);
        values.push(parseFloat(parsedValue));
      }
      ++i;
      return SPLIT_TOKEN;
    });
    const split = tokenised.split(SPLIT_TOKEN);
    return { values, split, indexes, types };
  }
  function parseComplexValue(v2) {
    return analyseComplexValue(v2).values;
  }
  function createTransformer(source) {
    const { split, types } = analyseComplexValue(source);
    const numSections = split.length;
    return (v2) => {
      let output = "";
      for (let i = 0; i < numSections; i++) {
        output += split[i];
        if (v2[i] !== void 0) {
          const type = types[i];
          if (type === NUMBER_TOKEN) {
            output += sanitize(v2[i]);
          } else if (type === COLOR_TOKEN) {
            output += color.transform(v2[i]);
          } else {
            output += v2[i];
          }
        }
      }
      return output;
    };
  }
  var convertNumbersToZero = (v2) => typeof v2 === "number" ? 0 : color.test(v2) ? color.getAnimatableNone(v2) : v2;
  function getAnimatableNone(v2) {
    const parsed = parseComplexValue(v2);
    const transformer = createTransformer(v2);
    return transformer(parsed.map(convertNumbersToZero));
  }
  var complex = {
    test,
    parse: parseComplexValue,
    createTransformer,
    getAnimatableNone
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/color/hsla-to-rgba.mjs
  function hueToRgb(p, q2, t) {
    if (t < 0)
      t += 1;
    if (t > 1)
      t -= 1;
    if (t < 1 / 6)
      return p + (q2 - p) * 6 * t;
    if (t < 1 / 2)
      return q2;
    if (t < 2 / 3)
      return p + (q2 - p) * (2 / 3 - t) * 6;
    return p;
  }
  function hslaToRgba({ hue, saturation, lightness, alpha: alpha2 }) {
    hue /= 360;
    saturation /= 100;
    lightness /= 100;
    let red = 0;
    let green = 0;
    let blue = 0;
    if (!saturation) {
      red = green = blue = lightness;
    } else {
      const q2 = lightness < 0.5 ? lightness * (1 + saturation) : lightness + saturation - lightness * saturation;
      const p = 2 * lightness - q2;
      red = hueToRgb(p, q2, hue + 1 / 3);
      green = hueToRgb(p, q2, hue);
      blue = hueToRgb(p, q2, hue - 1 / 3);
    }
    return {
      red: Math.round(red * 255),
      green: Math.round(green * 255),
      blue: Math.round(blue * 255),
      alpha: alpha2
    };
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/immediate.mjs
  function mixImmediate(a, b2) {
    return (p) => p > 0 ? b2 : a;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/number.mjs
  var mixNumber = (from, to, progress2) => {
    return from + (to - from) * progress2;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/color.mjs
  var mixLinearColor = (from, to, v2) => {
    const fromExpo = from * from;
    const expo = v2 * (to * to - fromExpo) + fromExpo;
    return expo < 0 ? 0 : Math.sqrt(expo);
  };
  var colorTypes = [hex, rgba, hsla];
  var getColorType = (v2) => colorTypes.find((type) => type.test(v2));
  function asRGBA(color2) {
    const type = getColorType(color2);
    warning(Boolean(type), `'${color2}' is not an animatable color. Use the equivalent color code instead.`, "color-not-animatable");
    if (!Boolean(type))
      return false;
    let model = type.parse(color2);
    if (type === hsla) {
      model = hslaToRgba(model);
    }
    return model;
  }
  var mixColor = (from, to) => {
    const fromRGBA = asRGBA(from);
    const toRGBA = asRGBA(to);
    if (!fromRGBA || !toRGBA) {
      return mixImmediate(from, to);
    }
    const blended = { ...fromRGBA };
    return (v2) => {
      blended.red = mixLinearColor(fromRGBA.red, toRGBA.red, v2);
      blended.green = mixLinearColor(fromRGBA.green, toRGBA.green, v2);
      blended.blue = mixLinearColor(fromRGBA.blue, toRGBA.blue, v2);
      blended.alpha = mixNumber(fromRGBA.alpha, toRGBA.alpha, v2);
      return rgba.transform(blended);
    };
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/visibility.mjs
  var invisibleValues = /* @__PURE__ */ new Set(["none", "hidden"]);
  function mixVisibility(origin, target) {
    if (invisibleValues.has(origin)) {
      return (p) => p <= 0 ? origin : target;
    } else {
      return (p) => p >= 1 ? target : origin;
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/complex.mjs
  function mixNumber2(a, b2) {
    return (p) => mixNumber(a, b2, p);
  }
  function getMixer(a) {
    if (typeof a === "number") {
      return mixNumber2;
    } else if (typeof a === "string") {
      return isCSSVariableToken(a) ? mixImmediate : color.test(a) ? mixColor : mixComplex;
    } else if (Array.isArray(a)) {
      return mixArray;
    } else if (typeof a === "object") {
      return color.test(a) ? mixColor : mixObject;
    }
    return mixImmediate;
  }
  function mixArray(a, b2) {
    const output = [...a];
    const numValues = output.length;
    const blendValue = a.map((v2, i) => getMixer(v2)(v2, b2[i]));
    return (p) => {
      for (let i = 0; i < numValues; i++) {
        output[i] = blendValue[i](p);
      }
      return output;
    };
  }
  function mixObject(a, b2) {
    const output = { ...a, ...b2 };
    const blendValue = {};
    for (const key in output) {
      if (a[key] !== void 0 && b2[key] !== void 0) {
        blendValue[key] = getMixer(a[key])(a[key], b2[key]);
      }
    }
    return (v2) => {
      for (const key in blendValue) {
        output[key] = blendValue[key](v2);
      }
      return output;
    };
  }
  function matchOrder(origin, target) {
    const orderedOrigin = [];
    const pointers = { color: 0, var: 0, number: 0 };
    for (let i = 0; i < target.values.length; i++) {
      const type = target.types[i];
      const originIndex = origin.indexes[type][pointers[type]];
      const originValue = origin.values[originIndex] ?? 0;
      orderedOrigin[i] = originValue;
      pointers[type]++;
    }
    return orderedOrigin;
  }
  var mixComplex = (origin, target) => {
    const template = complex.createTransformer(target);
    const originStats = analyseComplexValue(origin);
    const targetStats = analyseComplexValue(target);
    const canInterpolate = originStats.indexes.var.length === targetStats.indexes.var.length && originStats.indexes.color.length === targetStats.indexes.color.length && originStats.indexes.number.length >= targetStats.indexes.number.length;
    if (canInterpolate) {
      if (invisibleValues.has(origin) && !targetStats.values.length || invisibleValues.has(target) && !originStats.values.length) {
        return mixVisibility(origin, target);
      }
      return pipe(mixArray(matchOrder(originStats, targetStats), targetStats.values), template);
    } else {
      warning(true, `Complex values '${origin}' and '${target}' too different to mix. Ensure all colors are of the same type, and that each contains the same quantity of number and color values. Falling back to instant transition.`, "complex-values-different");
      return mixImmediate(origin, target);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/mix/index.mjs
  function mix(from, to, p) {
    if (typeof from === "number" && typeof to === "number" && typeof p === "number") {
      return mixNumber(from, to, p);
    }
    const mixer = getMixer(from);
    return mixer(from, to);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/drivers/frame.mjs
  var frameloopDriver = (update) => {
    const passTimestamp = ({ timestamp }) => update(timestamp);
    return {
      start: (keepAlive = true) => frame.update(passTimestamp, keepAlive),
      stop: () => cancelFrame(passTimestamp),
      /**
       * If we're processing this frame we can use the
       * framelocked timestamp to keep things in sync.
       */
      now: () => frameData.isProcessing ? frameData.timestamp : time.now()
    };
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/utils/linear.mjs
  var generateLinearEasing = (easing, duration, resolution = 10) => {
    let points = "";
    const numPoints = Math.max(Math.round(duration / resolution), 2);
    for (let i = 0; i < numPoints; i++) {
      points += Math.round(easing(i / (numPoints - 1)) * 1e4) / 1e4 + ", ";
    }
    return `linear(${points.substring(0, points.length - 2)})`;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/utils/calc-duration.mjs
  var maxGeneratorDuration = 2e4;
  function calcGeneratorDuration(generator) {
    let duration = 0;
    const timeStep = 50;
    let state = generator.next(duration);
    while (!state.done && duration < maxGeneratorDuration) {
      duration += timeStep;
      state = generator.next(duration);
    }
    return duration >= maxGeneratorDuration ? Infinity : duration;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/utils/create-generator-easing.mjs
  function createGeneratorEasing(options, scale2 = 100, createGenerator) {
    const generator = createGenerator({ ...options, keyframes: [0, scale2] });
    const duration = Math.min(calcGeneratorDuration(generator), maxGeneratorDuration);
    return {
      type: "keyframes",
      ease: (progress2) => {
        return generator.next(duration * progress2).value / scale2;
      },
      duration: millisecondsToSeconds(duration)
    };
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/utils/velocity.mjs
  var velocitySampleDuration = 5;
  function calcGeneratorVelocity(resolveValue, t, current) {
    const prevT = Math.max(t - velocitySampleDuration, 0);
    return velocityPerSecond(current - resolveValue(prevT), t - prevT);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/spring/defaults.mjs
  var springDefaults = {
    // Default spring physics
    stiffness: 100,
    damping: 10,
    mass: 1,
    velocity: 0,
    // Default duration/bounce-based options
    duration: 800,
    // in ms
    bounce: 0.3,
    visualDuration: 0.3,
    // in seconds
    // Rest thresholds
    restSpeed: {
      granular: 0.01,
      default: 2
    },
    restDelta: {
      granular: 5e-3,
      default: 0.5
    },
    // Limits
    minDuration: 0.01,
    // in seconds
    maxDuration: 10,
    // in seconds
    minDamping: 0.05,
    maxDamping: 1
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/spring/find.mjs
  var safeMin = 1e-3;
  function findSpring({ duration = springDefaults.duration, bounce = springDefaults.bounce, velocity = springDefaults.velocity, mass = springDefaults.mass }) {
    let envelope;
    let derivative;
    warning(duration <= secondsToMilliseconds(springDefaults.maxDuration), "Spring duration must be 10 seconds or less", "spring-duration-limit");
    let dampingRatio = 1 - bounce;
    dampingRatio = clamp(springDefaults.minDamping, springDefaults.maxDamping, dampingRatio);
    duration = clamp(springDefaults.minDuration, springDefaults.maxDuration, millisecondsToSeconds(duration));
    if (dampingRatio < 1) {
      envelope = (undampedFreq2) => {
        const exponentialDecay = undampedFreq2 * dampingRatio;
        const delta = exponentialDecay * duration;
        const a = exponentialDecay - velocity;
        const b2 = calcAngularFreq(undampedFreq2, dampingRatio);
        const c = Math.exp(-delta);
        return safeMin - a / b2 * c;
      };
      derivative = (undampedFreq2) => {
        const exponentialDecay = undampedFreq2 * dampingRatio;
        const delta = exponentialDecay * duration;
        const d = delta * velocity + velocity;
        const e = Math.pow(dampingRatio, 2) * Math.pow(undampedFreq2, 2) * duration;
        const f2 = Math.exp(-delta);
        const g = calcAngularFreq(Math.pow(undampedFreq2, 2), dampingRatio);
        const factor = -envelope(undampedFreq2) + safeMin > 0 ? -1 : 1;
        return factor * ((d - e) * f2) / g;
      };
    } else {
      envelope = (undampedFreq2) => {
        const a = Math.exp(-undampedFreq2 * duration);
        const b2 = (undampedFreq2 - velocity) * duration + 1;
        return -safeMin + a * b2;
      };
      derivative = (undampedFreq2) => {
        const a = Math.exp(-undampedFreq2 * duration);
        const b2 = (velocity - undampedFreq2) * (duration * duration);
        return a * b2;
      };
    }
    const initialGuess = 5 / duration;
    const undampedFreq = approximateRoot(envelope, derivative, initialGuess);
    duration = secondsToMilliseconds(duration);
    if (isNaN(undampedFreq)) {
      return {
        stiffness: springDefaults.stiffness,
        damping: springDefaults.damping,
        duration
      };
    } else {
      const stiffness = Math.pow(undampedFreq, 2) * mass;
      return {
        stiffness,
        damping: dampingRatio * 2 * Math.sqrt(mass * stiffness),
        duration
      };
    }
  }
  var rootIterations = 12;
  function approximateRoot(envelope, derivative, initialGuess) {
    let result = initialGuess;
    for (let i = 1; i < rootIterations; i++) {
      result = result - envelope(result) / derivative(result);
    }
    return result;
  }
  function calcAngularFreq(undampedFreq, dampingRatio) {
    return undampedFreq * Math.sqrt(1 - dampingRatio * dampingRatio);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/spring/index.mjs
  var durationKeys = ["duration", "bounce"];
  var physicsKeys = ["stiffness", "damping", "mass"];
  function isSpringType(options, keys) {
    return keys.some((key) => options[key] !== void 0);
  }
  function getSpringOptions(options) {
    let springOptions = {
      velocity: springDefaults.velocity,
      stiffness: springDefaults.stiffness,
      damping: springDefaults.damping,
      mass: springDefaults.mass,
      isResolvedFromDuration: false,
      ...options
    };
    if (!isSpringType(options, physicsKeys) && isSpringType(options, durationKeys)) {
      if (options.visualDuration) {
        const visualDuration = options.visualDuration;
        const root = 2 * Math.PI / (visualDuration * 1.2);
        const stiffness = root * root;
        const damping = 2 * clamp(0.05, 1, 1 - (options.bounce || 0)) * Math.sqrt(stiffness);
        springOptions = {
          ...springOptions,
          mass: springDefaults.mass,
          stiffness,
          damping
        };
      } else {
        const derived = findSpring(options);
        springOptions = {
          ...springOptions,
          ...derived,
          mass: springDefaults.mass
        };
        springOptions.isResolvedFromDuration = true;
      }
    }
    return springOptions;
  }
  function spring(optionsOrVisualDuration = springDefaults.visualDuration, bounce = springDefaults.bounce) {
    const options = typeof optionsOrVisualDuration !== "object" ? {
      visualDuration: optionsOrVisualDuration,
      keyframes: [0, 1],
      bounce
    } : optionsOrVisualDuration;
    let { restSpeed, restDelta } = options;
    const origin = options.keyframes[0];
    const target = options.keyframes[options.keyframes.length - 1];
    const state = { done: false, value: origin };
    const { stiffness, damping, mass, duration, velocity, isResolvedFromDuration } = getSpringOptions({
      ...options,
      velocity: -millisecondsToSeconds(options.velocity || 0)
    });
    const initialVelocity = velocity || 0;
    const dampingRatio = damping / (2 * Math.sqrt(stiffness * mass));
    const initialDelta = target - origin;
    const undampedAngularFreq = millisecondsToSeconds(Math.sqrt(stiffness / mass));
    const isGranularScale = Math.abs(initialDelta) < 5;
    restSpeed || (restSpeed = isGranularScale ? springDefaults.restSpeed.granular : springDefaults.restSpeed.default);
    restDelta || (restDelta = isGranularScale ? springDefaults.restDelta.granular : springDefaults.restDelta.default);
    let resolveSpring;
    if (dampingRatio < 1) {
      const angularFreq = calcAngularFreq(undampedAngularFreq, dampingRatio);
      resolveSpring = (t) => {
        const envelope = Math.exp(-dampingRatio * undampedAngularFreq * t);
        return target - envelope * ((initialVelocity + dampingRatio * undampedAngularFreq * initialDelta) / angularFreq * Math.sin(angularFreq * t) + initialDelta * Math.cos(angularFreq * t));
      };
    } else if (dampingRatio === 1) {
      resolveSpring = (t) => target - Math.exp(-undampedAngularFreq * t) * (initialDelta + (initialVelocity + undampedAngularFreq * initialDelta) * t);
    } else {
      const dampedAngularFreq = undampedAngularFreq * Math.sqrt(dampingRatio * dampingRatio - 1);
      resolveSpring = (t) => {
        const envelope = Math.exp(-dampingRatio * undampedAngularFreq * t);
        const freqForT = Math.min(dampedAngularFreq * t, 300);
        return target - envelope * ((initialVelocity + dampingRatio * undampedAngularFreq * initialDelta) * Math.sinh(freqForT) + dampedAngularFreq * initialDelta * Math.cosh(freqForT)) / dampedAngularFreq;
      };
    }
    const generator = {
      calculatedDuration: isResolvedFromDuration ? duration || null : null,
      next: (t) => {
        const current = resolveSpring(t);
        if (!isResolvedFromDuration) {
          let currentVelocity = t === 0 ? initialVelocity : 0;
          if (dampingRatio < 1) {
            currentVelocity = t === 0 ? secondsToMilliseconds(initialVelocity) : calcGeneratorVelocity(resolveSpring, t, current);
          }
          const isBelowVelocityThreshold = Math.abs(currentVelocity) <= restSpeed;
          const isBelowDisplacementThreshold = Math.abs(target - current) <= restDelta;
          state.done = isBelowVelocityThreshold && isBelowDisplacementThreshold;
        } else {
          state.done = t >= duration;
        }
        state.value = state.done ? target : current;
        return state;
      },
      toString: () => {
        const calculatedDuration = Math.min(calcGeneratorDuration(generator), maxGeneratorDuration);
        const easing = generateLinearEasing((progress2) => generator.next(calculatedDuration * progress2).value, calculatedDuration, 30);
        return calculatedDuration + "ms " + easing;
      },
      toTransition: () => {
      }
    };
    return generator;
  }
  spring.applyToOptions = (options) => {
    const generatorOptions = createGeneratorEasing(options, 100, spring);
    options.ease = generatorOptions.ease;
    options.duration = secondsToMilliseconds(generatorOptions.duration);
    options.type = "keyframes";
    return options;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/inertia.mjs
  function inertia({ keyframes: keyframes2, velocity = 0, power = 0.8, timeConstant = 325, bounceDamping = 10, bounceStiffness = 500, modifyTarget, min, max, restDelta = 0.5, restSpeed }) {
    const origin = keyframes2[0];
    const state = {
      done: false,
      value: origin
    };
    const isOutOfBounds = (v2) => min !== void 0 && v2 < min || max !== void 0 && v2 > max;
    const nearestBoundary = (v2) => {
      if (min === void 0)
        return max;
      if (max === void 0)
        return min;
      return Math.abs(min - v2) < Math.abs(max - v2) ? min : max;
    };
    let amplitude = power * velocity;
    const ideal = origin + amplitude;
    const target = modifyTarget === void 0 ? ideal : modifyTarget(ideal);
    if (target !== ideal)
      amplitude = target - origin;
    const calcDelta = (t) => -amplitude * Math.exp(-t / timeConstant);
    const calcLatest = (t) => target + calcDelta(t);
    const applyFriction = (t) => {
      const delta = calcDelta(t);
      const latest = calcLatest(t);
      state.done = Math.abs(delta) <= restDelta;
      state.value = state.done ? target : latest;
    };
    let timeReachedBoundary;
    let spring$1;
    const checkCatchBoundary = (t) => {
      if (!isOutOfBounds(state.value))
        return;
      timeReachedBoundary = t;
      spring$1 = spring({
        keyframes: [state.value, nearestBoundary(state.value)],
        velocity: calcGeneratorVelocity(calcLatest, t, state.value),
        // TODO: This should be passing * 1000
        damping: bounceDamping,
        stiffness: bounceStiffness,
        restDelta,
        restSpeed
      });
    };
    checkCatchBoundary(0);
    return {
      calculatedDuration: null,
      next: (t) => {
        let hasUpdatedFrame = false;
        if (!spring$1 && timeReachedBoundary === void 0) {
          hasUpdatedFrame = true;
          applyFriction(t);
          checkCatchBoundary(t);
        }
        if (timeReachedBoundary !== void 0 && t >= timeReachedBoundary) {
          return spring$1.next(t - timeReachedBoundary);
        } else {
          !hasUpdatedFrame && applyFriction(t);
          return state;
        }
      }
    };
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/interpolate.mjs
  function createMixers(output, ease2, customMixer) {
    const mixers = [];
    const mixerFactory = customMixer || MotionGlobalConfig.mix || mix;
    const numMixers = output.length - 1;
    for (let i = 0; i < numMixers; i++) {
      let mixer = mixerFactory(output[i], output[i + 1]);
      if (ease2) {
        const easingFunction = Array.isArray(ease2) ? ease2[i] || noop2 : ease2;
        mixer = pipe(easingFunction, mixer);
      }
      mixers.push(mixer);
    }
    return mixers;
  }
  function interpolate(input, output, { clamp: isClamp = true, ease: ease2, mixer } = {}) {
    const inputLength = input.length;
    invariant2(inputLength === output.length, "Both input and output ranges must be the same length", "range-length");
    if (inputLength === 1)
      return () => output[0];
    if (inputLength === 2 && output[0] === output[1])
      return () => output[1];
    const isZeroDeltaRange = input[0] === input[1];
    if (input[0] > input[inputLength - 1]) {
      input = [...input].reverse();
      output = [...output].reverse();
    }
    const mixers = createMixers(output, ease2, mixer);
    const numMixers = mixers.length;
    const interpolator = (v2) => {
      if (isZeroDeltaRange && v2 < input[0])
        return output[0];
      let i = 0;
      if (numMixers > 1) {
        for (; i < input.length - 2; i++) {
          if (v2 < input[i + 1])
            break;
        }
      }
      const progressInRange = progress(input[i], input[i + 1], v2);
      return mixers[i](progressInRange);
    };
    return isClamp ? (v2) => interpolator(clamp(input[0], input[inputLength - 1], v2)) : interpolator;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/offsets/fill.mjs
  function fillOffset(offset, remaining) {
    const min = offset[offset.length - 1];
    for (let i = 1; i <= remaining; i++) {
      const offsetProgress = progress(0, remaining, i);
      offset.push(mixNumber(min, 1, offsetProgress));
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/offsets/default.mjs
  function defaultOffset(arr) {
    const offset = [0];
    fillOffset(offset, arr.length - 1);
    return offset;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/offsets/time.mjs
  function convertOffsetToTimes(offset, duration) {
    return offset.map((o) => o * duration);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/keyframes.mjs
  function defaultEasing(values, easing) {
    return values.map(() => easing || easeInOut).splice(0, values.length - 1);
  }
  function keyframes({ duration = 300, keyframes: keyframeValues, times, ease: ease2 = "easeInOut" }) {
    const easingFunctions = isEasingArray(ease2) ? ease2.map(easingDefinitionToFunction) : easingDefinitionToFunction(ease2);
    const state = {
      done: false,
      value: keyframeValues[0]
    };
    const absoluteTimes = convertOffsetToTimes(
      // Only use the provided offsets if they're the correct length
      // TODO Maybe we should warn here if there's a length mismatch
      times && times.length === keyframeValues.length ? times : defaultOffset(keyframeValues),
      duration
    );
    const mapTimeToKeyframe = interpolate(absoluteTimes, keyframeValues, {
      ease: Array.isArray(easingFunctions) ? easingFunctions : defaultEasing(keyframeValues, easingFunctions)
    });
    return {
      calculatedDuration: duration,
      next: (t) => {
        state.value = mapTimeToKeyframe(t);
        state.done = t >= duration;
        return state;
      }
    };
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/get-final.mjs
  var isNotNull = (value) => value !== null;
  function getFinalKeyframe(keyframes2, { repeat, repeatType = "loop" }, finalKeyframe, speed = 1) {
    const resolvedKeyframes = keyframes2.filter(isNotNull);
    const useFirstKeyframe = speed < 0 || repeat && repeatType !== "loop" && repeat % 2 === 1;
    const index = useFirstKeyframe ? 0 : resolvedKeyframes.length - 1;
    return !index || finalKeyframe === void 0 ? resolvedKeyframes[index] : finalKeyframe;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/replace-transition-type.mjs
  var transitionTypeMap = {
    decay: inertia,
    inertia,
    tween: keyframes,
    keyframes,
    spring
  };
  function replaceTransitionType(transition2) {
    if (typeof transition2.type === "string") {
      transition2.type = transitionTypeMap[transition2.type];
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/WithPromise.mjs
  var WithPromise = class {
    constructor() {
      this.updateFinished();
    }
    get finished() {
      return this._finished;
    }
    updateFinished() {
      this._finished = new Promise((resolve) => {
        this.resolve = resolve;
      });
    }
    notifyFinished() {
      this.resolve();
    }
    /**
     * Allows the animation to be awaited.
     *
     * @deprecated Use `finished` instead.
     */
    then(onResolve, onReject) {
      return this.finished.then(onResolve, onReject);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/JSAnimation.mjs
  var percentToProgress = (percent2) => percent2 / 100;
  var JSAnimation = class extends WithPromise {
    constructor(options) {
      super();
      this.state = "idle";
      this.startTime = null;
      this.isStopped = false;
      this.currentTime = 0;
      this.holdTime = null;
      this.playbackSpeed = 1;
      this.stop = () => {
        const { motionValue: motionValue2 } = this.options;
        if (motionValue2 && motionValue2.updatedAt !== time.now()) {
          this.tick(time.now());
        }
        this.isStopped = true;
        if (this.state === "idle")
          return;
        this.teardown();
        this.options.onStop?.();
      };
      activeAnimations.mainThread++;
      this.options = options;
      this.initAnimation();
      this.play();
      if (options.autoplay === false)
        this.pause();
    }
    initAnimation() {
      const { options } = this;
      replaceTransitionType(options);
      const { type = keyframes, repeat = 0, repeatDelay = 0, repeatType, velocity = 0 } = options;
      let { keyframes: keyframes$1 } = options;
      const generatorFactory = type || keyframes;
      if (generatorFactory !== keyframes) {
        invariant2(keyframes$1.length <= 2, `Only two keyframes currently supported with spring and inertia animations. Trying to animate ${keyframes$1}`, "spring-two-frames");
      }
      if (generatorFactory !== keyframes && typeof keyframes$1[0] !== "number") {
        this.mixKeyframes = pipe(percentToProgress, mix(keyframes$1[0], keyframes$1[1]));
        keyframes$1 = [0, 100];
      }
      const generator = generatorFactory({ ...options, keyframes: keyframes$1 });
      if (repeatType === "mirror") {
        this.mirroredGenerator = generatorFactory({
          ...options,
          keyframes: [...keyframes$1].reverse(),
          velocity: -velocity
        });
      }
      if (generator.calculatedDuration === null) {
        generator.calculatedDuration = calcGeneratorDuration(generator);
      }
      const { calculatedDuration } = generator;
      this.calculatedDuration = calculatedDuration;
      this.resolvedDuration = calculatedDuration + repeatDelay;
      this.totalDuration = this.resolvedDuration * (repeat + 1) - repeatDelay;
      this.generator = generator;
    }
    updateTime(timestamp) {
      const animationTime = Math.round(timestamp - this.startTime) * this.playbackSpeed;
      if (this.holdTime !== null) {
        this.currentTime = this.holdTime;
      } else {
        this.currentTime = animationTime;
      }
    }
    tick(timestamp, sample = false) {
      const { generator, totalDuration, mixKeyframes, mirroredGenerator, resolvedDuration, calculatedDuration } = this;
      if (this.startTime === null)
        return generator.next(0);
      const { delay: delay2 = 0, keyframes: keyframes2, repeat, repeatType, repeatDelay, type, onUpdate, finalKeyframe } = this.options;
      if (this.speed > 0) {
        this.startTime = Math.min(this.startTime, timestamp);
      } else if (this.speed < 0) {
        this.startTime = Math.min(timestamp - totalDuration / this.speed, this.startTime);
      }
      if (sample) {
        this.currentTime = timestamp;
      } else {
        this.updateTime(timestamp);
      }
      const timeWithoutDelay = this.currentTime - delay2 * (this.playbackSpeed >= 0 ? 1 : -1);
      const isInDelayPhase = this.playbackSpeed >= 0 ? timeWithoutDelay < 0 : timeWithoutDelay > totalDuration;
      this.currentTime = Math.max(timeWithoutDelay, 0);
      if (this.state === "finished" && this.holdTime === null) {
        this.currentTime = totalDuration;
      }
      let elapsed = this.currentTime;
      let frameGenerator = generator;
      if (repeat) {
        const progress2 = Math.min(this.currentTime, totalDuration) / resolvedDuration;
        let currentIteration = Math.floor(progress2);
        let iterationProgress = progress2 % 1;
        if (!iterationProgress && progress2 >= 1) {
          iterationProgress = 1;
        }
        iterationProgress === 1 && currentIteration--;
        currentIteration = Math.min(currentIteration, repeat + 1);
        const isOddIteration = Boolean(currentIteration % 2);
        if (isOddIteration) {
          if (repeatType === "reverse") {
            iterationProgress = 1 - iterationProgress;
            if (repeatDelay) {
              iterationProgress -= repeatDelay / resolvedDuration;
            }
          } else if (repeatType === "mirror") {
            frameGenerator = mirroredGenerator;
          }
        }
        elapsed = clamp(0, 1, iterationProgress) * resolvedDuration;
      }
      const state = isInDelayPhase ? { done: false, value: keyframes2[0] } : frameGenerator.next(elapsed);
      if (mixKeyframes) {
        state.value = mixKeyframes(state.value);
      }
      let { done } = state;
      if (!isInDelayPhase && calculatedDuration !== null) {
        done = this.playbackSpeed >= 0 ? this.currentTime >= totalDuration : this.currentTime <= 0;
      }
      const isAnimationFinished = this.holdTime === null && (this.state === "finished" || this.state === "running" && done);
      if (isAnimationFinished && type !== inertia) {
        state.value = getFinalKeyframe(keyframes2, this.options, finalKeyframe, this.speed);
      }
      if (onUpdate) {
        onUpdate(state.value);
      }
      if (isAnimationFinished) {
        this.finish();
      }
      return state;
    }
    /**
     * Allows the returned animation to be awaited or promise-chained. Currently
     * resolves when the animation finishes at all but in a future update could/should
     * reject if its cancels.
     */
    then(resolve, reject) {
      return this.finished.then(resolve, reject);
    }
    get duration() {
      return millisecondsToSeconds(this.calculatedDuration);
    }
    get iterationDuration() {
      const { delay: delay2 = 0 } = this.options || {};
      return this.duration + millisecondsToSeconds(delay2);
    }
    get time() {
      return millisecondsToSeconds(this.currentTime);
    }
    set time(newTime) {
      newTime = secondsToMilliseconds(newTime);
      this.currentTime = newTime;
      if (this.startTime === null || this.holdTime !== null || this.playbackSpeed === 0) {
        this.holdTime = newTime;
      } else if (this.driver) {
        this.startTime = this.driver.now() - newTime / this.playbackSpeed;
      }
      this.driver?.start(false);
    }
    get speed() {
      return this.playbackSpeed;
    }
    set speed(newSpeed) {
      this.updateTime(time.now());
      const hasChanged = this.playbackSpeed !== newSpeed;
      this.playbackSpeed = newSpeed;
      if (hasChanged) {
        this.time = millisecondsToSeconds(this.currentTime);
      }
    }
    play() {
      if (this.isStopped)
        return;
      const { driver = frameloopDriver, startTime } = this.options;
      if (!this.driver) {
        this.driver = driver((timestamp) => this.tick(timestamp));
      }
      this.options.onPlay?.();
      const now2 = this.driver.now();
      if (this.state === "finished") {
        this.updateFinished();
        this.startTime = now2;
      } else if (this.holdTime !== null) {
        this.startTime = now2 - this.holdTime;
      } else if (!this.startTime) {
        this.startTime = startTime ?? now2;
      }
      if (this.state === "finished" && this.speed < 0) {
        this.startTime += this.calculatedDuration;
      }
      this.holdTime = null;
      this.state = "running";
      this.driver.start();
    }
    pause() {
      this.state = "paused";
      this.updateTime(time.now());
      this.holdTime = this.currentTime;
    }
    complete() {
      if (this.state !== "running") {
        this.play();
      }
      this.state = "finished";
      this.holdTime = null;
    }
    finish() {
      this.notifyFinished();
      this.teardown();
      this.state = "finished";
      this.options.onComplete?.();
    }
    cancel() {
      this.holdTime = null;
      this.startTime = 0;
      this.tick(0);
      this.teardown();
      this.options.onCancel?.();
    }
    teardown() {
      this.state = "idle";
      this.stopDriver();
      this.startTime = this.holdTime = null;
      activeAnimations.mainThread--;
    }
    stopDriver() {
      if (!this.driver)
        return;
      this.driver.stop();
      this.driver = void 0;
    }
    sample(sampleTime) {
      this.startTime = 0;
      return this.tick(sampleTime, true);
    }
    attachTimeline(timeline) {
      if (this.options.allowFlatten) {
        this.options.type = "keyframes";
        this.options.ease = "linear";
        this.initAnimation();
      }
      this.driver?.stop();
      return timeline.observe(this);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/utils/fill-wildcards.mjs
  function fillWildcards(keyframes2) {
    for (let i = 1; i < keyframes2.length; i++) {
      keyframes2[i] ?? (keyframes2[i] = keyframes2[i - 1]);
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/render/dom/parse-transform.mjs
  var radToDeg = (rad) => rad * 180 / Math.PI;
  var rotate = (v2) => {
    const angle = radToDeg(Math.atan2(v2[1], v2[0]));
    return rebaseAngle(angle);
  };
  var matrix2dParsers = {
    x: 4,
    y: 5,
    translateX: 4,
    translateY: 5,
    scaleX: 0,
    scaleY: 3,
    scale: (v2) => (Math.abs(v2[0]) + Math.abs(v2[3])) / 2,
    rotate,
    rotateZ: rotate,
    skewX: (v2) => radToDeg(Math.atan(v2[1])),
    skewY: (v2) => radToDeg(Math.atan(v2[2])),
    skew: (v2) => (Math.abs(v2[1]) + Math.abs(v2[2])) / 2
  };
  var rebaseAngle = (angle) => {
    angle = angle % 360;
    if (angle < 0)
      angle += 360;
    return angle;
  };
  var rotateZ = rotate;
  var scaleX = (v2) => Math.sqrt(v2[0] * v2[0] + v2[1] * v2[1]);
  var scaleY = (v2) => Math.sqrt(v2[4] * v2[4] + v2[5] * v2[5]);
  var matrix3dParsers = {
    x: 12,
    y: 13,
    z: 14,
    translateX: 12,
    translateY: 13,
    translateZ: 14,
    scaleX,
    scaleY,
    scale: (v2) => (scaleX(v2) + scaleY(v2)) / 2,
    rotateX: (v2) => rebaseAngle(radToDeg(Math.atan2(v2[6], v2[5]))),
    rotateY: (v2) => rebaseAngle(radToDeg(Math.atan2(-v2[2], v2[0]))),
    rotateZ,
    rotate: rotateZ,
    skewX: (v2) => radToDeg(Math.atan(v2[4])),
    skewY: (v2) => radToDeg(Math.atan(v2[1])),
    skew: (v2) => (Math.abs(v2[1]) + Math.abs(v2[4])) / 2
  };
  function defaultTransformValue(name) {
    return name.includes("scale") ? 1 : 0;
  }
  function parseValueFromTransform(transform, name) {
    if (!transform || transform === "none") {
      return defaultTransformValue(name);
    }
    const matrix3dMatch = transform.match(/^matrix3d\(([-\d.e\s,]+)\)$/u);
    let parsers;
    let match;
    if (matrix3dMatch) {
      parsers = matrix3dParsers;
      match = matrix3dMatch;
    } else {
      const matrix2dMatch = transform.match(/^matrix\(([-\d.e\s,]+)\)$/u);
      parsers = matrix2dParsers;
      match = matrix2dMatch;
    }
    if (!match) {
      return defaultTransformValue(name);
    }
    const valueParser = parsers[name];
    const values = match[1].split(",").map(convertTransformToNumber);
    return typeof valueParser === "function" ? valueParser(values) : values[valueParser];
  }
  var readTransformValue = (instance, name) => {
    const { transform = "none" } = getComputedStyle(instance);
    return parseValueFromTransform(transform, name);
  };
  function convertTransformToNumber(value) {
    return parseFloat(value.trim());
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/render/utils/keys-transform.mjs
  var transformPropOrder = [
    "transformPerspective",
    "x",
    "y",
    "z",
    "translateX",
    "translateY",
    "translateZ",
    "scale",
    "scaleX",
    "scaleY",
    "rotate",
    "rotateX",
    "rotateY",
    "rotateZ",
    "skew",
    "skewX",
    "skewY"
  ];
  var transformProps = /* @__PURE__ */ (() => new Set(transformPropOrder))();

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/utils/unit-conversion.mjs
  var isNumOrPxType = (v2) => v2 === number || v2 === px;
  var transformKeys = /* @__PURE__ */ new Set(["x", "y", "z"]);
  var nonTranslationalTransformKeys = transformPropOrder.filter((key) => !transformKeys.has(key));
  function removeNonTranslationalTransform(visualElement) {
    const removedTransforms = [];
    nonTranslationalTransformKeys.forEach((key) => {
      const value = visualElement.getValue(key);
      if (value !== void 0) {
        removedTransforms.push([key, value.get()]);
        value.set(key.startsWith("scale") ? 1 : 0);
      }
    });
    return removedTransforms;
  }
  var positionalValues = {
    // Dimensions
    width: ({ x }, { paddingLeft = "0", paddingRight = "0" }) => x.max - x.min - parseFloat(paddingLeft) - parseFloat(paddingRight),
    height: ({ y }, { paddingTop = "0", paddingBottom = "0" }) => y.max - y.min - parseFloat(paddingTop) - parseFloat(paddingBottom),
    top: (_bbox, { top }) => parseFloat(top),
    left: (_bbox, { left }) => parseFloat(left),
    bottom: ({ y }, { top }) => parseFloat(top) + (y.max - y.min),
    right: ({ x }, { left }) => parseFloat(left) + (x.max - x.min),
    // Transform
    x: (_bbox, { transform }) => parseValueFromTransform(transform, "x"),
    y: (_bbox, { transform }) => parseValueFromTransform(transform, "y")
  };
  positionalValues.translateX = positionalValues.x;
  positionalValues.translateY = positionalValues.y;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/KeyframesResolver.mjs
  var toResolve = /* @__PURE__ */ new Set();
  var isScheduled = false;
  var anyNeedsMeasurement = false;
  var isForced = false;
  function measureAllKeyframes() {
    if (anyNeedsMeasurement) {
      const resolversToMeasure = Array.from(toResolve).filter((resolver) => resolver.needsMeasurement);
      const elementsToMeasure = new Set(resolversToMeasure.map((resolver) => resolver.element));
      const transformsToRestore = /* @__PURE__ */ new Map();
      elementsToMeasure.forEach((element) => {
        const removedTransforms = removeNonTranslationalTransform(element);
        if (!removedTransforms.length)
          return;
        transformsToRestore.set(element, removedTransforms);
        element.render();
      });
      resolversToMeasure.forEach((resolver) => resolver.measureInitialState());
      elementsToMeasure.forEach((element) => {
        element.render();
        const restore = transformsToRestore.get(element);
        if (restore) {
          restore.forEach(([key, value]) => {
            element.getValue(key)?.set(value);
          });
        }
      });
      resolversToMeasure.forEach((resolver) => resolver.measureEndState());
      resolversToMeasure.forEach((resolver) => {
        if (resolver.suspendedScrollY !== void 0) {
          window.scrollTo(0, resolver.suspendedScrollY);
        }
      });
    }
    anyNeedsMeasurement = false;
    isScheduled = false;
    toResolve.forEach((resolver) => resolver.complete(isForced));
    toResolve.clear();
  }
  function readAllKeyframes() {
    toResolve.forEach((resolver) => {
      resolver.readKeyframes();
      if (resolver.needsMeasurement) {
        anyNeedsMeasurement = true;
      }
    });
  }
  function flushKeyframeResolvers() {
    isForced = true;
    readAllKeyframes();
    measureAllKeyframes();
    isForced = false;
  }
  var KeyframeResolver = class {
    constructor(unresolvedKeyframes, onComplete, name, motionValue2, element, isAsync = false) {
      this.state = "pending";
      this.isAsync = false;
      this.needsMeasurement = false;
      this.unresolvedKeyframes = [...unresolvedKeyframes];
      this.onComplete = onComplete;
      this.name = name;
      this.motionValue = motionValue2;
      this.element = element;
      this.isAsync = isAsync;
    }
    scheduleResolve() {
      this.state = "scheduled";
      if (this.isAsync) {
        toResolve.add(this);
        if (!isScheduled) {
          isScheduled = true;
          frame.read(readAllKeyframes);
          frame.resolveKeyframes(measureAllKeyframes);
        }
      } else {
        this.readKeyframes();
        this.complete();
      }
    }
    readKeyframes() {
      const { unresolvedKeyframes, name, element, motionValue: motionValue2 } = this;
      if (unresolvedKeyframes[0] === null) {
        const currentValue = motionValue2?.get();
        const finalKeyframe = unresolvedKeyframes[unresolvedKeyframes.length - 1];
        if (currentValue !== void 0) {
          unresolvedKeyframes[0] = currentValue;
        } else if (element && name) {
          const valueAsRead = element.readValue(name, finalKeyframe);
          if (valueAsRead !== void 0 && valueAsRead !== null) {
            unresolvedKeyframes[0] = valueAsRead;
          }
        }
        if (unresolvedKeyframes[0] === void 0) {
          unresolvedKeyframes[0] = finalKeyframe;
        }
        if (motionValue2 && currentValue === void 0) {
          motionValue2.set(unresolvedKeyframes[0]);
        }
      }
      fillWildcards(unresolvedKeyframes);
    }
    setFinalKeyframe() {
    }
    measureInitialState() {
    }
    renderEndStyles() {
    }
    measureEndState() {
    }
    complete(isForcedComplete = false) {
      this.state = "complete";
      this.onComplete(this.unresolvedKeyframes, this.finalKeyframe, isForcedComplete);
      toResolve.delete(this);
    }
    cancel() {
      if (this.state === "scheduled") {
        toResolve.delete(this);
        this.state = "pending";
      }
    }
    resume() {
      if (this.state === "pending")
        this.scheduleResolve();
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/render/dom/is-css-var.mjs
  var isCSSVar = (name) => name.startsWith("--");

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/render/dom/style-set.mjs
  function setStyle(element, name, value) {
    isCSSVar(name) ? element.style.setProperty(name, value) : element.style[name] = value;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/supports/scroll-timeline.mjs
  var supportsScrollTimeline = /* @__PURE__ */ memo2(() => window.ScrollTimeline !== void 0);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/supports/flags.mjs
  var supportsFlags = {};

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/supports/memo.mjs
  function memoSupports(callback, supportsFlag) {
    const memoized = memo2(callback);
    return () => supportsFlags[supportsFlag] ?? memoized();
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/supports/linear-easing.mjs
  var supportsLinearEasing = /* @__PURE__ */ memoSupports(() => {
    try {
      document.createElement("div").animate({ opacity: 0 }, { easing: "linear(0, 1)" });
    } catch (e) {
      return false;
    }
    return true;
  }, "linearEasing");

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/easing/cubic-bezier.mjs
  var cubicBezierAsString = ([a, b2, c, d]) => `cubic-bezier(${a}, ${b2}, ${c}, ${d})`;

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/easing/supported.mjs
  var supportedWaapiEasing = {
    linear: "linear",
    ease: "ease",
    easeIn: "ease-in",
    easeOut: "ease-out",
    easeInOut: "ease-in-out",
    circIn: /* @__PURE__ */ cubicBezierAsString([0, 0.65, 0.55, 1]),
    circOut: /* @__PURE__ */ cubicBezierAsString([0.55, 0, 1, 0.45]),
    backIn: /* @__PURE__ */ cubicBezierAsString([0.31, 0.01, 0.66, -0.59]),
    backOut: /* @__PURE__ */ cubicBezierAsString([0.33, 1.53, 0.69, 0.99])
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/easing/map-easing.mjs
  function mapEasingToNativeEasing(easing, duration) {
    if (!easing) {
      return void 0;
    } else if (typeof easing === "function") {
      return supportsLinearEasing() ? generateLinearEasing(easing, duration) : "ease-out";
    } else if (isBezierDefinition(easing)) {
      return cubicBezierAsString(easing);
    } else if (Array.isArray(easing)) {
      return easing.map((segmentEasing) => mapEasingToNativeEasing(segmentEasing, duration) || supportedWaapiEasing.easeOut);
    } else {
      return supportedWaapiEasing[easing];
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/start-waapi-animation.mjs
  function startWaapiAnimation(element, valueName, keyframes2, { delay: delay2 = 0, duration = 300, repeat = 0, repeatType = "loop", ease: ease2 = "easeOut", times } = {}, pseudoElement = void 0) {
    const keyframeOptions = {
      [valueName]: keyframes2
    };
    if (times)
      keyframeOptions.offset = times;
    const easing = mapEasingToNativeEasing(ease2, duration);
    if (Array.isArray(easing))
      keyframeOptions.easing = easing;
    if (statsBuffer.value) {
      activeAnimations.waapi++;
    }
    const options = {
      delay: delay2,
      duration,
      easing: !Array.isArray(easing) ? easing : "linear",
      fill: "both",
      iterations: repeat + 1,
      direction: repeatType === "reverse" ? "alternate" : "normal"
    };
    if (pseudoElement)
      options.pseudoElement = pseudoElement;
    const animation = element.animate(keyframeOptions, options);
    if (statsBuffer.value) {
      animation.finished.finally(() => {
        activeAnimations.waapi--;
      });
    }
    return animation;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/generators/utils/is-generator.mjs
  function isGenerator(type) {
    return typeof type === "function" && "applyToOptions" in type;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/utils/apply-generator.mjs
  function applyGeneratorOptions({ type, ...options }) {
    if (isGenerator(type) && supportsLinearEasing()) {
      return type.applyToOptions(options);
    } else {
      options.duration ?? (options.duration = 300);
      options.ease ?? (options.ease = "easeOut");
    }
    return options;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/NativeAnimation.mjs
  var NativeAnimation = class extends WithPromise {
    constructor(options) {
      super();
      this.finishedTime = null;
      this.isStopped = false;
      if (!options)
        return;
      const { element, name, keyframes: keyframes2, pseudoElement, allowFlatten = false, finalKeyframe, onComplete } = options;
      this.isPseudoElement = Boolean(pseudoElement);
      this.allowFlatten = allowFlatten;
      this.options = options;
      invariant2(typeof options.type !== "string", `Mini animate() doesn't support "type" as a string.`, "mini-spring");
      const transition2 = applyGeneratorOptions(options);
      this.animation = startWaapiAnimation(element, name, keyframes2, transition2, pseudoElement);
      if (transition2.autoplay === false) {
        this.animation.pause();
      }
      this.animation.onfinish = () => {
        this.finishedTime = this.time;
        if (!pseudoElement) {
          const keyframe = getFinalKeyframe(keyframes2, this.options, finalKeyframe, this.speed);
          if (this.updateMotionValue) {
            this.updateMotionValue(keyframe);
          } else {
            setStyle(element, name, keyframe);
          }
          this.animation.cancel();
        }
        onComplete?.();
        this.notifyFinished();
      };
    }
    play() {
      if (this.isStopped)
        return;
      this.animation.play();
      if (this.state === "finished") {
        this.updateFinished();
      }
    }
    pause() {
      this.animation.pause();
    }
    complete() {
      this.animation.finish?.();
    }
    cancel() {
      try {
        this.animation.cancel();
      } catch (e) {
      }
    }
    stop() {
      if (this.isStopped)
        return;
      this.isStopped = true;
      const { state } = this;
      if (state === "idle" || state === "finished") {
        return;
      }
      if (this.updateMotionValue) {
        this.updateMotionValue();
      } else {
        this.commitStyles();
      }
      if (!this.isPseudoElement)
        this.cancel();
    }
    /**
     * WAAPI doesn't natively have any interruption capabilities.
     *
     * In this method, we commit styles back to the DOM before cancelling
     * the animation.
     *
     * This is designed to be overridden by NativeAnimationExtended, which
     * will create a renderless JS animation and sample it twice to calculate
     * its current value, "previous" value, and therefore allow
     * Motion to also correctly calculate velocity for any subsequent animation
     * while deferring the commit until the next animation frame.
     */
    commitStyles() {
      if (!this.isPseudoElement) {
        this.animation.commitStyles?.();
      }
    }
    get duration() {
      const duration = this.animation.effect?.getComputedTiming?.().duration || 0;
      return millisecondsToSeconds(Number(duration));
    }
    get iterationDuration() {
      const { delay: delay2 = 0 } = this.options || {};
      return this.duration + millisecondsToSeconds(delay2);
    }
    get time() {
      return millisecondsToSeconds(Number(this.animation.currentTime) || 0);
    }
    set time(newTime) {
      this.finishedTime = null;
      this.animation.currentTime = secondsToMilliseconds(newTime);
    }
    /**
     * The playback speed of the animation.
     * 1 = normal speed, 2 = double speed, 0.5 = half speed.
     */
    get speed() {
      return this.animation.playbackRate;
    }
    set speed(newSpeed) {
      if (newSpeed < 0)
        this.finishedTime = null;
      this.animation.playbackRate = newSpeed;
    }
    get state() {
      return this.finishedTime !== null ? "finished" : this.animation.playState;
    }
    get startTime() {
      return Number(this.animation.startTime);
    }
    set startTime(newStartTime) {
      this.animation.startTime = newStartTime;
    }
    /**
     * Attaches a timeline to the animation, for instance the `ScrollTimeline`.
     */
    attachTimeline({ timeline, observe }) {
      if (this.allowFlatten) {
        this.animation.effect?.updateTiming({ easing: "linear" });
      }
      this.animation.onfinish = null;
      if (timeline && supportsScrollTimeline()) {
        this.animation.timeline = timeline;
        return noop2;
      } else {
        return observe(this);
      }
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/utils/unsupported-easing.mjs
  var unsupportedEasingFunctions = {
    anticipate,
    backInOut,
    circInOut
  };
  function isUnsupportedEase(key) {
    return key in unsupportedEasingFunctions;
  }
  function replaceStringEasing(transition2) {
    if (typeof transition2.ease === "string" && isUnsupportedEase(transition2.ease)) {
      transition2.ease = unsupportedEasingFunctions[transition2.ease];
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/NativeAnimationExtended.mjs
  var sampleDelta = 10;
  var NativeAnimationExtended = class extends NativeAnimation {
    constructor(options) {
      replaceStringEasing(options);
      replaceTransitionType(options);
      super(options);
      if (options.startTime) {
        this.startTime = options.startTime;
      }
      this.options = options;
    }
    /**
     * WAAPI doesn't natively have any interruption capabilities.
     *
     * Rather than read commited styles back out of the DOM, we can
     * create a renderless JS animation and sample it twice to calculate
     * its current value, "previous" value, and therefore allow
     * Motion to calculate velocity for any subsequent animation.
     */
    updateMotionValue(value) {
      const { motionValue: motionValue2, onUpdate, onComplete, element, ...options } = this.options;
      if (!motionValue2)
        return;
      if (value !== void 0) {
        motionValue2.set(value);
        return;
      }
      const sampleAnimation = new JSAnimation({
        ...options,
        autoplay: false
      });
      const sampleTime = secondsToMilliseconds(this.finishedTime ?? this.time);
      motionValue2.setWithVelocity(sampleAnimation.sample(sampleTime - sampleDelta).value, sampleAnimation.sample(sampleTime).value, sampleDelta);
      sampleAnimation.stop();
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/is-animatable.mjs
  var isAnimatable = (value, name) => {
    if (name === "zIndex")
      return false;
    if (typeof value === "number" || Array.isArray(value))
      return true;
    if (typeof value === "string" && // It's animatable if we have a string
    (complex.test(value) || value === "0") && // And it contains numbers and/or colors
    !value.startsWith("url(")) {
      return true;
    }
    return false;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/can-animate.mjs
  function hasKeyframesChanged(keyframes2) {
    const current = keyframes2[0];
    if (keyframes2.length === 1)
      return true;
    for (let i = 0; i < keyframes2.length; i++) {
      if (keyframes2[i] !== current)
        return true;
    }
  }
  function canAnimate(keyframes2, name, type, velocity) {
    const originKeyframe = keyframes2[0];
    if (originKeyframe === null)
      return false;
    if (name === "display" || name === "visibility")
      return true;
    const targetKeyframe = keyframes2[keyframes2.length - 1];
    const isOriginAnimatable = isAnimatable(originKeyframe, name);
    const isTargetAnimatable = isAnimatable(targetKeyframe, name);
    warning(isOriginAnimatable === isTargetAnimatable, `You are trying to animate ${name} from "${originKeyframe}" to "${targetKeyframe}". "${isOriginAnimatable ? targetKeyframe : originKeyframe}" is not an animatable value.`, "value-not-animatable");
    if (!isOriginAnimatable || !isTargetAnimatable) {
      return false;
    }
    return hasKeyframesChanged(keyframes2) || (type === "spring" || isGenerator(type)) && velocity;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/make-animation-instant.mjs
  function makeAnimationInstant(options) {
    options.duration = 0;
    options.type = "keyframes";
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/waapi/supports/waapi.mjs
  var acceleratedValues = /* @__PURE__ */ new Set([
    "opacity",
    "clipPath",
    "filter",
    "transform"
    // TODO: Could be re-enabled now we have support for linear() easing
    // "background-color"
  ]);
  var supportsWaapi = /* @__PURE__ */ memo2(() => Object.hasOwnProperty.call(Element.prototype, "animate"));
  function supportsBrowserAnimation(options) {
    const { motionValue: motionValue2, name, repeatDelay, repeatType, damping, type } = options;
    const subject = motionValue2?.owner?.current;
    if (!(subject instanceof HTMLElement)) {
      return false;
    }
    const { onUpdate, transformTemplate } = motionValue2.owner.getProps();
    return supportsWaapi() && name && acceleratedValues.has(name) && (name !== "transform" || !transformTemplate) && /**
     * If we're outputting values to onUpdate then we can't use WAAPI as there's
     * no way to read the value from WAAPI every frame.
     */
    !onUpdate && !repeatDelay && repeatType !== "mirror" && damping !== 0 && type !== "inertia";
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/AsyncMotionValueAnimation.mjs
  var MAX_RESOLVE_DELAY = 40;
  var AsyncMotionValueAnimation = class extends WithPromise {
    constructor({ autoplay = true, delay: delay2 = 0, type = "keyframes", repeat = 0, repeatDelay = 0, repeatType = "loop", keyframes: keyframes2, name, motionValue: motionValue2, element, ...options }) {
      super();
      this.stop = () => {
        if (this._animation) {
          this._animation.stop();
          this.stopTimeline?.();
        }
        this.keyframeResolver?.cancel();
      };
      this.createdAt = time.now();
      const optionsWithDefaults = {
        autoplay,
        delay: delay2,
        type,
        repeat,
        repeatDelay,
        repeatType,
        name,
        motionValue: motionValue2,
        element,
        ...options
      };
      const KeyframeResolver$1 = element?.KeyframeResolver || KeyframeResolver;
      this.keyframeResolver = new KeyframeResolver$1(keyframes2, (resolvedKeyframes, finalKeyframe, forced) => this.onKeyframesResolved(resolvedKeyframes, finalKeyframe, optionsWithDefaults, !forced), name, motionValue2, element);
      this.keyframeResolver?.scheduleResolve();
    }
    onKeyframesResolved(keyframes2, finalKeyframe, options, sync) {
      this.keyframeResolver = void 0;
      const { name, type, velocity, delay: delay2, isHandoff, onUpdate } = options;
      this.resolvedAt = time.now();
      if (!canAnimate(keyframes2, name, type, velocity)) {
        if (MotionGlobalConfig.instantAnimations || !delay2) {
          onUpdate?.(getFinalKeyframe(keyframes2, options, finalKeyframe));
        }
        keyframes2[0] = keyframes2[keyframes2.length - 1];
        makeAnimationInstant(options);
        options.repeat = 0;
      }
      const startTime = sync ? !this.resolvedAt ? this.createdAt : this.resolvedAt - this.createdAt > MAX_RESOLVE_DELAY ? this.resolvedAt : this.createdAt : void 0;
      const resolvedOptions = {
        startTime,
        finalKeyframe,
        ...options,
        keyframes: keyframes2
      };
      const animation = !isHandoff && supportsBrowserAnimation(resolvedOptions) ? new NativeAnimationExtended({
        ...resolvedOptions,
        element: resolvedOptions.motionValue.owner.current
      }) : new JSAnimation(resolvedOptions);
      animation.finished.then(() => this.notifyFinished()).catch(noop2);
      if (this.pendingTimeline) {
        this.stopTimeline = animation.attachTimeline(this.pendingTimeline);
        this.pendingTimeline = void 0;
      }
      this._animation = animation;
    }
    get finished() {
      if (!this._animation) {
        return this._finished;
      } else {
        return this.animation.finished;
      }
    }
    then(onResolve, _onReject) {
      return this.finished.finally(onResolve).then(() => {
      });
    }
    get animation() {
      if (!this._animation) {
        this.keyframeResolver?.resume();
        flushKeyframeResolvers();
      }
      return this._animation;
    }
    get duration() {
      return this.animation.duration;
    }
    get iterationDuration() {
      return this.animation.iterationDuration;
    }
    get time() {
      return this.animation.time;
    }
    set time(newTime) {
      this.animation.time = newTime;
    }
    get speed() {
      return this.animation.speed;
    }
    get state() {
      return this.animation.state;
    }
    set speed(newSpeed) {
      this.animation.speed = newSpeed;
    }
    get startTime() {
      return this.animation.startTime;
    }
    attachTimeline(timeline) {
      if (this._animation) {
        this.stopTimeline = this.animation.attachTimeline(timeline);
      } else {
        this.pendingTimeline = timeline;
      }
      return () => this.stop();
    }
    play() {
      this.animation.play();
    }
    pause() {
      this.animation.pause();
    }
    complete() {
      this.animation.complete();
    }
    cancel() {
      if (this._animation) {
        this.animation.cancel();
      }
      this.keyframeResolver?.cancel();
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/css-variables-conversion.mjs
  var splitCSSVariableRegex = (
    // eslint-disable-next-line redos-detector/no-unsafe-regex -- false positive, as it can match a lot of words
    /^var\(--(?:([\w-]+)|([\w-]+), ?([a-zA-Z\d ()%#.,-]+))\)/u
  );
  function parseCSSVariable(current) {
    const match = splitCSSVariableRegex.exec(current);
    if (!match)
      return [,];
    const [, token1, token2, fallback] = match;
    return [`--${token1 ?? token2}`, fallback];
  }
  var maxDepth = 4;
  function getVariableValue(current, element, depth = 1) {
    invariant2(depth <= maxDepth, `Max CSS variable fallback depth detected in property "${current}". This may indicate a circular fallback dependency.`, "max-css-var-depth");
    const [token, fallback] = parseCSSVariable(current);
    if (!token)
      return;
    const resolved = window.getComputedStyle(element).getPropertyValue(token);
    if (resolved) {
      const trimmed = resolved.trim();
      return isNumericalString(trimmed) ? parseFloat(trimmed) : trimmed;
    }
    return isCSSVariableToken(fallback) ? getVariableValue(fallback, element, depth + 1) : fallback;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/utils/get-value-transition.mjs
  function getValueTransition(transition2, key) {
    return transition2?.[key] ?? transition2?.["default"] ?? transition2;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/render/utils/keys-position.mjs
  var positionalKeys = /* @__PURE__ */ new Set([
    "width",
    "height",
    "top",
    "left",
    "right",
    "bottom",
    ...transformPropOrder
  ]);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/auto.mjs
  var auto = {
    test: (v2) => v2 === "auto",
    parse: (v2) => v2
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/test.mjs
  var testValueType = (v2) => (type) => type.test(v2);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/dimensions.mjs
  var dimensionValueTypes = [number, px, percent, degrees, vw, vh, auto];
  var findDimensionValueType = (v2) => dimensionValueTypes.find(testValueType(v2));

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/utils/is-none.mjs
  function isNone(value) {
    if (typeof value === "number") {
      return value === 0;
    } else if (value !== null) {
      return value === "none" || value === "0" || isZeroValueString(value);
    } else {
      return true;
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/complex/filter.mjs
  var maxDefaults = /* @__PURE__ */ new Set(["brightness", "contrast", "saturate", "opacity"]);
  function applyDefaultFilter(v2) {
    const [name, value] = v2.slice(0, -1).split("(");
    if (name === "drop-shadow")
      return v2;
    const [number2] = value.match(floatRegex) || [];
    if (!number2)
      return v2;
    const unit = value.replace(number2, "");
    let defaultValue2 = maxDefaults.has(name) ? 1 : 0;
    if (number2 !== value)
      defaultValue2 *= 100;
    return name + "(" + defaultValue2 + unit + ")";
  }
  var functionRegex = /\b([a-z-]*)\(.*?\)/gu;
  var filter = {
    ...complex,
    getAnimatableNone: (v2) => {
      const functions = v2.match(functionRegex);
      return functions ? functions.map(applyDefaultFilter).join(" ") : v2;
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/int.mjs
  var int = {
    ...number,
    transform: Math.round
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/maps/transform.mjs
  var transformValueTypes = {
    rotate: degrees,
    rotateX: degrees,
    rotateY: degrees,
    rotateZ: degrees,
    scale,
    scaleX: scale,
    scaleY: scale,
    scaleZ: scale,
    skew: degrees,
    skewX: degrees,
    skewY: degrees,
    distance: px,
    translateX: px,
    translateY: px,
    translateZ: px,
    x: px,
    y: px,
    z: px,
    perspective: px,
    transformPerspective: px,
    opacity: alpha,
    originX: progressPercentage,
    originY: progressPercentage,
    originZ: px
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/maps/number.mjs
  var numberValueTypes = {
    // Border props
    borderWidth: px,
    borderTopWidth: px,
    borderRightWidth: px,
    borderBottomWidth: px,
    borderLeftWidth: px,
    borderRadius: px,
    radius: px,
    borderTopLeftRadius: px,
    borderTopRightRadius: px,
    borderBottomRightRadius: px,
    borderBottomLeftRadius: px,
    // Positioning props
    width: px,
    maxWidth: px,
    height: px,
    maxHeight: px,
    top: px,
    right: px,
    bottom: px,
    left: px,
    // Spacing props
    padding: px,
    paddingTop: px,
    paddingRight: px,
    paddingBottom: px,
    paddingLeft: px,
    margin: px,
    marginTop: px,
    marginRight: px,
    marginBottom: px,
    marginLeft: px,
    // Misc
    backgroundPositionX: px,
    backgroundPositionY: px,
    ...transformValueTypes,
    zIndex: int,
    // SVG
    fillOpacity: alpha,
    strokeOpacity: alpha,
    numOctaves: int
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/maps/defaults.mjs
  var defaultValueTypes = {
    ...numberValueTypes,
    // Color props
    color,
    backgroundColor: color,
    outlineColor: color,
    fill: color,
    stroke: color,
    // Border props
    borderColor: color,
    borderTopColor: color,
    borderRightColor: color,
    borderBottomColor: color,
    borderLeftColor: color,
    filter,
    WebkitFilter: filter
  };
  var getDefaultValueType = (key) => defaultValueTypes[key];

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/animatable-none.mjs
  function getAnimatableNone2(key, value) {
    let defaultValueType = getDefaultValueType(key);
    if (defaultValueType !== filter)
      defaultValueType = complex;
    return defaultValueType.getAnimatableNone ? defaultValueType.getAnimatableNone(value) : void 0;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/utils/make-none-animatable.mjs
  var invalidTemplates = /* @__PURE__ */ new Set(["auto", "none", "0"]);
  function makeNoneKeyframesAnimatable(unresolvedKeyframes, noneKeyframeIndexes, name) {
    let i = 0;
    let animatableTemplate = void 0;
    while (i < unresolvedKeyframes.length && !animatableTemplate) {
      const keyframe = unresolvedKeyframes[i];
      if (typeof keyframe === "string" && !invalidTemplates.has(keyframe) && analyseComplexValue(keyframe).values.length) {
        animatableTemplate = unresolvedKeyframes[i];
      }
      i++;
    }
    if (animatableTemplate && name) {
      for (const noneIndex of noneKeyframeIndexes) {
        unresolvedKeyframes[noneIndex] = getAnimatableNone2(name, animatableTemplate);
      }
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/animation/keyframes/DOMKeyframesResolver.mjs
  var DOMKeyframesResolver = class extends KeyframeResolver {
    constructor(unresolvedKeyframes, onComplete, name, motionValue2, element) {
      super(unresolvedKeyframes, onComplete, name, motionValue2, element, true);
    }
    readKeyframes() {
      const { unresolvedKeyframes, element, name } = this;
      if (!element || !element.current)
        return;
      super.readKeyframes();
      for (let i = 0; i < unresolvedKeyframes.length; i++) {
        let keyframe = unresolvedKeyframes[i];
        if (typeof keyframe === "string") {
          keyframe = keyframe.trim();
          if (isCSSVariableToken(keyframe)) {
            const resolved = getVariableValue(keyframe, element.current);
            if (resolved !== void 0) {
              unresolvedKeyframes[i] = resolved;
            }
            if (i === unresolvedKeyframes.length - 1) {
              this.finalKeyframe = keyframe;
            }
          }
        }
      }
      this.resolveNoneKeyframes();
      if (!positionalKeys.has(name) || unresolvedKeyframes.length !== 2) {
        return;
      }
      const [origin, target] = unresolvedKeyframes;
      const originType = findDimensionValueType(origin);
      const targetType = findDimensionValueType(target);
      if (originType === targetType)
        return;
      if (isNumOrPxType(originType) && isNumOrPxType(targetType)) {
        for (let i = 0; i < unresolvedKeyframes.length; i++) {
          const value = unresolvedKeyframes[i];
          if (typeof value === "string") {
            unresolvedKeyframes[i] = parseFloat(value);
          }
        }
      } else if (positionalValues[name]) {
        this.needsMeasurement = true;
      }
    }
    resolveNoneKeyframes() {
      const { unresolvedKeyframes, name } = this;
      const noneKeyframeIndexes = [];
      for (let i = 0; i < unresolvedKeyframes.length; i++) {
        if (unresolvedKeyframes[i] === null || isNone(unresolvedKeyframes[i])) {
          noneKeyframeIndexes.push(i);
        }
      }
      if (noneKeyframeIndexes.length) {
        makeNoneKeyframesAnimatable(unresolvedKeyframes, noneKeyframeIndexes, name);
      }
    }
    measureInitialState() {
      const { element, unresolvedKeyframes, name } = this;
      if (!element || !element.current)
        return;
      if (name === "height") {
        this.suspendedScrollY = window.pageYOffset;
      }
      this.measuredOrigin = positionalValues[name](element.measureViewportBox(), window.getComputedStyle(element.current));
      unresolvedKeyframes[0] = this.measuredOrigin;
      const measureKeyframe = unresolvedKeyframes[unresolvedKeyframes.length - 1];
      if (measureKeyframe !== void 0) {
        element.getValue(name, measureKeyframe).jump(measureKeyframe, false);
      }
    }
    measureEndState() {
      const { element, name, unresolvedKeyframes } = this;
      if (!element || !element.current)
        return;
      const value = element.getValue(name);
      value && value.jump(this.measuredOrigin, false);
      const finalKeyframeIndex = unresolvedKeyframes.length - 1;
      const finalKeyframe = unresolvedKeyframes[finalKeyframeIndex];
      unresolvedKeyframes[finalKeyframeIndex] = positionalValues[name](element.measureViewportBox(), window.getComputedStyle(element.current));
      if (finalKeyframe !== null && this.finalKeyframe === void 0) {
        this.finalKeyframe = finalKeyframe;
      }
      if (this.removedTransforms?.length) {
        this.removedTransforms.forEach(([unsetTransformName, unsetTransformValue]) => {
          element.getValue(unsetTransformName).set(unsetTransformValue);
        });
      }
      this.resolveNoneKeyframes();
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/resolve-elements.mjs
  function resolveElements(elementOrSelector, scope, selectorCache) {
    if (elementOrSelector instanceof EventTarget) {
      return [elementOrSelector];
    } else if (typeof elementOrSelector === "string") {
      let root = document;
      if (scope) {
        root = scope.current;
      }
      const elements = selectorCache?.[elementOrSelector] ?? root.querySelectorAll(elementOrSelector);
      return elements ? Array.from(elements) : [];
    }
    return Array.from(elementOrSelector);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/get-as-type.mjs
  var getValueAsType = (value, type) => {
    return type && typeof value === "number" ? type.transform(value) : value;
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/is-html-element.mjs
  function isHTMLElement(element) {
    return isObject2(element) && "offsetHeight" in element;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/index.mjs
  var MAX_VELOCITY_DELTA = 30;
  var isFloat = (value) => {
    return !isNaN(parseFloat(value));
  };
  var collectMotionValues = {
    current: void 0
  };
  var MotionValue = class {
    /**
     * @param init - The initiating value
     * @param config - Optional configuration options
     *
     * -  `transformer`: A function to transform incoming values with.
     */
    constructor(init, options = {}) {
      this.canTrackVelocity = null;
      this.events = {};
      this.updateAndNotify = (v2) => {
        const currentTime = time.now();
        if (this.updatedAt !== currentTime) {
          this.setPrevFrameValue();
        }
        this.prev = this.current;
        this.setCurrent(v2);
        if (this.current !== this.prev) {
          this.events.change?.notify(this.current);
          if (this.dependents) {
            for (const dependent of this.dependents) {
              dependent.dirty();
            }
          }
        }
      };
      this.hasAnimated = false;
      this.setCurrent(init);
      this.owner = options.owner;
    }
    setCurrent(current) {
      this.current = current;
      this.updatedAt = time.now();
      if (this.canTrackVelocity === null && current !== void 0) {
        this.canTrackVelocity = isFloat(this.current);
      }
    }
    setPrevFrameValue(prevFrameValue = this.current) {
      this.prevFrameValue = prevFrameValue;
      this.prevUpdatedAt = this.updatedAt;
    }
    /**
     * Adds a function that will be notified when the `MotionValue` is updated.
     *
     * It returns a function that, when called, will cancel the subscription.
     *
     * When calling `onChange` inside a React component, it should be wrapped with the
     * `useEffect` hook. As it returns an unsubscribe function, this should be returned
     * from the `useEffect` function to ensure you don't add duplicate subscribers..
     *
     * ```jsx
     * export const MyComponent = () => {
     *   const x = useMotionValue(0)
     *   const y = useMotionValue(0)
     *   const opacity = useMotionValue(1)
     *
     *   useEffect(() => {
     *     function updateOpacity() {
     *       const maxXY = Math.max(x.get(), y.get())
     *       const newOpacity = transform(maxXY, [0, 100], [1, 0])
     *       opacity.set(newOpacity)
     *     }
     *
     *     const unsubscribeX = x.on("change", updateOpacity)
     *     const unsubscribeY = y.on("change", updateOpacity)
     *
     *     return () => {
     *       unsubscribeX()
     *       unsubscribeY()
     *     }
     *   }, [])
     *
     *   return <motion.div style={{ x }} />
     * }
     * ```
     *
     * @param subscriber - A function that receives the latest value.
     * @returns A function that, when called, will cancel this subscription.
     *
     * @deprecated
     */
    onChange(subscription) {
      if (true) {
        warnOnce(false, `value.onChange(callback) is deprecated. Switch to value.on("change", callback).`);
      }
      return this.on("change", subscription);
    }
    on(eventName, callback) {
      if (!this.events[eventName]) {
        this.events[eventName] = new SubscriptionManager();
      }
      const unsubscribe = this.events[eventName].add(callback);
      if (eventName === "change") {
        return () => {
          unsubscribe();
          frame.read(() => {
            if (!this.events.change.getSize()) {
              this.stop();
            }
          });
        };
      }
      return unsubscribe;
    }
    clearListeners() {
      for (const eventManagers in this.events) {
        this.events[eventManagers].clear();
      }
    }
    /**
     * Attaches a passive effect to the `MotionValue`.
     */
    attach(passiveEffect, stopPassiveEffect) {
      this.passiveEffect = passiveEffect;
      this.stopPassiveEffect = stopPassiveEffect;
    }
    /**
     * Sets the state of the `MotionValue`.
     *
     * @remarks
     *
     * ```jsx
     * const x = useMotionValue(0)
     * x.set(10)
     * ```
     *
     * @param latest - Latest value to set.
     * @param render - Whether to notify render subscribers. Defaults to `true`
     *
     * @public
     */
    set(v2) {
      if (!this.passiveEffect) {
        this.updateAndNotify(v2);
      } else {
        this.passiveEffect(v2, this.updateAndNotify);
      }
    }
    setWithVelocity(prev, current, delta) {
      this.set(current);
      this.prev = void 0;
      this.prevFrameValue = prev;
      this.prevUpdatedAt = this.updatedAt - delta;
    }
    /**
     * Set the state of the `MotionValue`, stopping any active animations,
     * effects, and resets velocity to `0`.
     */
    jump(v2, endAnimation = true) {
      this.updateAndNotify(v2);
      this.prev = v2;
      this.prevUpdatedAt = this.prevFrameValue = void 0;
      endAnimation && this.stop();
      if (this.stopPassiveEffect)
        this.stopPassiveEffect();
    }
    dirty() {
      this.events.change?.notify(this.current);
    }
    addDependent(dependent) {
      if (!this.dependents) {
        this.dependents = /* @__PURE__ */ new Set();
      }
      this.dependents.add(dependent);
    }
    removeDependent(dependent) {
      if (this.dependents) {
        this.dependents.delete(dependent);
      }
    }
    /**
     * Returns the latest state of `MotionValue`
     *
     * @returns - The latest state of `MotionValue`
     *
     * @public
     */
    get() {
      if (collectMotionValues.current) {
        collectMotionValues.current.push(this);
      }
      return this.current;
    }
    /**
     * @public
     */
    getPrevious() {
      return this.prev;
    }
    /**
     * Returns the latest velocity of `MotionValue`
     *
     * @returns - The latest velocity of `MotionValue`. Returns `0` if the state is non-numerical.
     *
     * @public
     */
    getVelocity() {
      const currentTime = time.now();
      if (!this.canTrackVelocity || this.prevFrameValue === void 0 || currentTime - this.updatedAt > MAX_VELOCITY_DELTA) {
        return 0;
      }
      const delta = Math.min(this.updatedAt - this.prevUpdatedAt, MAX_VELOCITY_DELTA);
      return velocityPerSecond(parseFloat(this.current) - parseFloat(this.prevFrameValue), delta);
    }
    /**
     * Registers a new animation to control this `MotionValue`. Only one
     * animation can drive a `MotionValue` at one time.
     *
     * ```jsx
     * value.start()
     * ```
     *
     * @param animation - A function that starts the provided animation
     */
    start(startAnimation) {
      this.stop();
      return new Promise((resolve) => {
        this.hasAnimated = true;
        this.animation = startAnimation(resolve);
        if (this.events.animationStart) {
          this.events.animationStart.notify();
        }
      }).then(() => {
        if (this.events.animationComplete) {
          this.events.animationComplete.notify();
        }
        this.clearAnimation();
      });
    }
    /**
     * Stop the currently active animation.
     *
     * @public
     */
    stop() {
      if (this.animation) {
        this.animation.stop();
        if (this.events.animationCancel) {
          this.events.animationCancel.notify();
        }
      }
      this.clearAnimation();
    }
    /**
     * Returns `true` if this value is currently animating.
     *
     * @public
     */
    isAnimating() {
      return !!this.animation;
    }
    clearAnimation() {
      delete this.animation;
    }
    /**
     * Destroy and clean up subscribers to this `MotionValue`.
     *
     * The `MotionValue` hooks like `useMotionValue` and `useTransform` automatically
     * handle the lifecycle of the returned `MotionValue`, so this method is only necessary if you've manually
     * created a `MotionValue` via the `motionValue` function.
     *
     * @public
     */
    destroy() {
      this.dependents?.clear();
      this.events.destroy?.notify();
      this.clearListeners();
      this.stop();
      if (this.stopPassiveEffect) {
        this.stopPassiveEffect();
      }
    }
  };
  function motionValue(init, options) {
    return new MotionValue(init, options);
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/frameloop/microtask.mjs
  var { schedule: microtask, cancel: cancelMicrotask } = /* @__PURE__ */ createRenderBatcher(queueMicrotask, false);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/drag/state/is-active.mjs
  var isDragging = {
    x: false,
    y: false
  };
  function isDragActive() {
    return isDragging.x || isDragging.y;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/drag/state/set-active.mjs
  function setDragLock(axis) {
    if (axis === "x" || axis === "y") {
      if (isDragging[axis]) {
        return null;
      } else {
        isDragging[axis] = true;
        return () => {
          isDragging[axis] = false;
        };
      }
    } else {
      if (isDragging.x || isDragging.y) {
        return null;
      } else {
        isDragging.x = isDragging.y = true;
        return () => {
          isDragging.x = isDragging.y = false;
        };
      }
    }
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/utils/setup.mjs
  function setupGesture(elementOrSelector, options) {
    const elements = resolveElements(elementOrSelector);
    const gestureAbortController = new AbortController();
    const eventOptions = {
      passive: true,
      ...options,
      signal: gestureAbortController.signal
    };
    const cancel = () => gestureAbortController.abort();
    return [elements, eventOptions, cancel];
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/hover.mjs
  function isValidHover(event) {
    return !(event.pointerType === "touch" || isDragActive());
  }
  function hover(elementOrSelector, onHoverStart, options = {}) {
    const [elements, eventOptions, cancel] = setupGesture(elementOrSelector, options);
    const onPointerEnter = (enterEvent) => {
      if (!isValidHover(enterEvent))
        return;
      const { target } = enterEvent;
      const onHoverEnd = onHoverStart(target, enterEvent);
      if (typeof onHoverEnd !== "function" || !target)
        return;
      const onPointerLeave = (leaveEvent) => {
        if (!isValidHover(leaveEvent))
          return;
        onHoverEnd(leaveEvent);
        target.removeEventListener("pointerleave", onPointerLeave);
      };
      target.addEventListener("pointerleave", onPointerLeave, eventOptions);
    };
    elements.forEach((element) => {
      element.addEventListener("pointerenter", onPointerEnter, eventOptions);
    });
    return cancel;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/utils/is-node-or-child.mjs
  var isNodeOrChild = (parent, child) => {
    if (!child) {
      return false;
    } else if (parent === child) {
      return true;
    } else {
      return isNodeOrChild(parent, child.parentElement);
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/utils/is-primary-pointer.mjs
  var isPrimaryPointer = (event) => {
    if (event.pointerType === "mouse") {
      return typeof event.button !== "number" || event.button <= 0;
    } else {
      return event.isPrimary !== false;
    }
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/press/utils/is-keyboard-accessible.mjs
  var focusableElements = /* @__PURE__ */ new Set([
    "BUTTON",
    "INPUT",
    "SELECT",
    "TEXTAREA",
    "A"
  ]);
  function isElementKeyboardAccessible(element) {
    return focusableElements.has(element.tagName) || element.tabIndex !== -1;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/press/utils/state.mjs
  var isPressing = /* @__PURE__ */ new WeakSet();

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/press/utils/keyboard.mjs
  function filterEvents(callback) {
    return (event) => {
      if (event.key !== "Enter")
        return;
      callback(event);
    };
  }
  function firePointerEvent(target, type) {
    target.dispatchEvent(new PointerEvent("pointer" + type, { isPrimary: true, bubbles: true }));
  }
  var enableKeyboardPress = (focusEvent, eventOptions) => {
    const element = focusEvent.currentTarget;
    if (!element)
      return;
    const handleKeydown = filterEvents(() => {
      if (isPressing.has(element))
        return;
      firePointerEvent(element, "down");
      const handleKeyup = filterEvents(() => {
        firePointerEvent(element, "up");
      });
      const handleBlur = () => firePointerEvent(element, "cancel");
      element.addEventListener("keyup", handleKeyup, eventOptions);
      element.addEventListener("blur", handleBlur, eventOptions);
    });
    element.addEventListener("keydown", handleKeydown, eventOptions);
    element.addEventListener("blur", () => element.removeEventListener("keydown", handleKeydown), eventOptions);
  };

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/gestures/press/index.mjs
  function isValidPressEvent(event) {
    return isPrimaryPointer(event) && !isDragActive();
  }
  function press(targetOrSelector, onPressStart, options = {}) {
    const [targets, eventOptions, cancelEvents] = setupGesture(targetOrSelector, options);
    const startPress = (startEvent) => {
      const target = startEvent.currentTarget;
      if (!isValidPressEvent(startEvent))
        return;
      isPressing.add(target);
      const onPressEnd = onPressStart(target, startEvent);
      const onPointerEnd = (endEvent, success) => {
        window.removeEventListener("pointerup", onPointerUp);
        window.removeEventListener("pointercancel", onPointerCancel);
        if (isPressing.has(target)) {
          isPressing.delete(target);
        }
        if (!isValidPressEvent(endEvent)) {
          return;
        }
        if (typeof onPressEnd === "function") {
          onPressEnd(endEvent, { success });
        }
      };
      const onPointerUp = (upEvent) => {
        onPointerEnd(upEvent, target === window || target === document || options.useGlobalTarget || isNodeOrChild(target, upEvent.target));
      };
      const onPointerCancel = (cancelEvent) => {
        onPointerEnd(cancelEvent, false);
      };
      window.addEventListener("pointerup", onPointerUp, eventOptions);
      window.addEventListener("pointercancel", onPointerCancel, eventOptions);
    };
    targets.forEach((target) => {
      const pointerDownTarget = options.useGlobalTarget ? window : target;
      pointerDownTarget.addEventListener("pointerdown", startPress, eventOptions);
      if (isHTMLElement(target)) {
        target.addEventListener("focus", (event) => enableKeyboardPress(event, eventOptions));
        if (!isElementKeyboardAccessible(target) && !target.hasAttribute("tabindex")) {
          target.tabIndex = 0;
        }
      }
    });
    return cancelEvents;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/is-svg-element.mjs
  function isSVGElement(element) {
    return isObject2(element) && "ownerSVGElement" in element;
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/utils/is-svg-svg-element.mjs
  function isSVGSVGElement(element) {
    return isSVGElement(element) && element.tagName === "svg";
  }

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/utils/is-motion-value.mjs
  var isMotionValue = (value) => Boolean(value && value.getVelocity);

  // node_modules/.pnpm/motion-dom@12.23.23/node_modules/motion-dom/dist/es/value/types/utils/find.mjs
  var valueTypes = [...dimensionValueTypes, color, complex];
  var findValueType = (v2) => valueTypes.find(testValueType(v2));

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/PopChild.mjs
  var React12 = __toESM(require_react(), 1);
  var import_react32 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/MotionConfigContext.mjs
  var import_react31 = __toESM(require_react(), 1);
  var MotionConfigContext = (0, import_react31.createContext)({
    transformPagePoint: (p) => p,
    isStatic: false,
    reducedMotion: "never"
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/use-composed-ref.mjs
  var React11 = __toESM(require_react(), 1);
  function setRef2(ref, value) {
    if (typeof ref === "function") {
      return ref(value);
    } else if (ref !== null && ref !== void 0) {
      ref.current = value;
    }
  }
  function composeRefs(...refs) {
    return (node) => {
      let hasCleanup = false;
      const cleanups = refs.map((ref) => {
        const cleanup = setRef2(ref, node);
        if (!hasCleanup && typeof cleanup === "function") {
          hasCleanup = true;
        }
        return cleanup;
      });
      if (hasCleanup) {
        return () => {
          for (let i = 0; i < cleanups.length; i++) {
            const cleanup = cleanups[i];
            if (typeof cleanup === "function") {
              cleanup();
            } else {
              setRef2(refs[i], null);
            }
          }
        };
      }
    };
  }
  function useComposedRefs(...refs) {
    return React11.useCallback(composeRefs(...refs), refs);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/PopChild.mjs
  var PopChildMeasure = class extends React12.Component {
    getSnapshotBeforeUpdate(prevProps) {
      const element = this.props.childRef.current;
      if (element && prevProps.isPresent && !this.props.isPresent) {
        const parent = element.offsetParent;
        const parentWidth = isHTMLElement(parent) ? parent.offsetWidth || 0 : 0;
        const size = this.props.sizeRef.current;
        size.height = element.offsetHeight || 0;
        size.width = element.offsetWidth || 0;
        size.top = element.offsetTop;
        size.left = element.offsetLeft;
        size.right = parentWidth - size.width - size.left;
      }
      return null;
    }
    /**
     * Required with getSnapshotBeforeUpdate to stop React complaining.
     */
    componentDidUpdate() {
    }
    render() {
      return this.props.children;
    }
  };
  function PopChild({ children, isPresent, anchorX, root }) {
    const id3 = (0, import_react32.useId)();
    const ref = (0, import_react32.useRef)(null);
    const size = (0, import_react32.useRef)({
      width: 0,
      height: 0,
      top: 0,
      left: 0,
      right: 0
    });
    const { nonce } = (0, import_react32.useContext)(MotionConfigContext);
    const composedRef = useComposedRefs(ref, children?.ref);
    (0, import_react32.useInsertionEffect)(() => {
      const { width, height, top, left, right } = size.current;
      if (isPresent || !ref.current || !width || !height)
        return;
      const x = anchorX === "left" ? `left: ${left}` : `right: ${right}`;
      ref.current.dataset.motionPopId = id3;
      const style = document.createElement("style");
      if (nonce)
        style.nonce = nonce;
      const parent = root ?? document.head;
      parent.appendChild(style);
      if (style.sheet) {
        style.sheet.insertRule(`
          [data-motion-pop-id="${id3}"] {
            position: absolute !important;
            width: ${width}px !important;
            height: ${height}px !important;
            ${x}px !important;
            top: ${top}px !important;
          }
        `);
      }
      return () => {
        if (parent.contains(style)) {
          parent.removeChild(style);
        }
      };
    }, [isPresent]);
    return (0, import_jsx_runtime31.jsx)(PopChildMeasure, { isPresent, childRef: ref, sizeRef: size, children: React12.cloneElement(children, { ref: composedRef }) });
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/PresenceChild.mjs
  var PresenceChild = ({ children, initial, isPresent, onExitComplete, custom, presenceAffectsLayout, mode, anchorX, root }) => {
    const presenceChildren = useConstant(newChildrenMap);
    const id3 = (0, import_react33.useId)();
    let isReusedContext = true;
    let context = (0, import_react33.useMemo)(() => {
      isReusedContext = false;
      return {
        id: id3,
        initial,
        isPresent,
        custom,
        onExitComplete: (childId) => {
          presenceChildren.set(childId, true);
          for (const isComplete of presenceChildren.values()) {
            if (!isComplete)
              return;
          }
          onExitComplete && onExitComplete();
        },
        register: (childId) => {
          presenceChildren.set(childId, false);
          return () => presenceChildren.delete(childId);
        }
      };
    }, [isPresent, presenceChildren, onExitComplete]);
    if (presenceAffectsLayout && isReusedContext) {
      context = { ...context };
    }
    (0, import_react33.useMemo)(() => {
      presenceChildren.forEach((_, key) => presenceChildren.set(key, false));
    }, [isPresent]);
    React13.useEffect(() => {
      !isPresent && !presenceChildren.size && onExitComplete && onExitComplete();
    }, [isPresent]);
    if (mode === "popLayout") {
      children = (0, import_jsx_runtime32.jsx)(PopChild, { isPresent, anchorX, root, children });
    }
    return (0, import_jsx_runtime32.jsx)(PresenceContext.Provider, { value: context, children });
  };
  function newChildrenMap() {
    return /* @__PURE__ */ new Map();
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/use-presence.mjs
  var import_react34 = __toESM(require_react(), 1);
  function usePresence(subscribe = true) {
    const context = (0, import_react34.useContext)(PresenceContext);
    if (context === null)
      return [true, null];
    const { isPresent, onExitComplete, register: register4 } = context;
    const id3 = (0, import_react34.useId)();
    (0, import_react34.useEffect)(() => {
      if (subscribe) {
        return register4(id3);
      }
    }, [subscribe]);
    const safeToRemove = (0, import_react34.useCallback)(() => subscribe && onExitComplete && onExitComplete(id3), [id3, onExitComplete, subscribe]);
    return !isPresent && onExitComplete ? [false, safeToRemove] : [true];
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/utils.mjs
  var import_react35 = __toESM(require_react(), 1);
  var getChildKey = (child) => child.key || "";
  function onlyElements(children) {
    const filtered = [];
    import_react35.Children.forEach(children, (child) => {
      if ((0, import_react35.isValidElement)(child))
        filtered.push(child);
    });
    return filtered;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/components/AnimatePresence/index.mjs
  var AnimatePresence = ({ children, custom, initial = true, onExitComplete, presenceAffectsLayout = true, mode = "sync", propagate = false, anchorX = "left", root }) => {
    const [isParentPresent, safeToRemove] = usePresence(propagate);
    const presentChildren = (0, import_react36.useMemo)(() => onlyElements(children), [children]);
    const presentKeys = propagate && !isParentPresent ? [] : presentChildren.map(getChildKey);
    const isInitialRender = (0, import_react36.useRef)(true);
    const pendingPresentChildren = (0, import_react36.useRef)(presentChildren);
    const exitComplete = useConstant(() => /* @__PURE__ */ new Map());
    const [diffedChildren, setDiffedChildren] = (0, import_react36.useState)(presentChildren);
    const [renderedChildren, setRenderedChildren] = (0, import_react36.useState)(presentChildren);
    useIsomorphicLayoutEffect(() => {
      isInitialRender.current = false;
      pendingPresentChildren.current = presentChildren;
      for (let i = 0; i < renderedChildren.length; i++) {
        const key = getChildKey(renderedChildren[i]);
        if (!presentKeys.includes(key)) {
          if (exitComplete.get(key) !== true) {
            exitComplete.set(key, false);
          }
        } else {
          exitComplete.delete(key);
        }
      }
    }, [renderedChildren, presentKeys.length, presentKeys.join("-")]);
    const exitingChildren = [];
    if (presentChildren !== diffedChildren) {
      let nextChildren = [...presentChildren];
      for (let i = 0; i < renderedChildren.length; i++) {
        const child = renderedChildren[i];
        const key = getChildKey(child);
        if (!presentKeys.includes(key)) {
          nextChildren.splice(i, 0, child);
          exitingChildren.push(child);
        }
      }
      if (mode === "wait" && exitingChildren.length) {
        nextChildren = exitingChildren;
      }
      setRenderedChildren(onlyElements(nextChildren));
      setDiffedChildren(presentChildren);
      return null;
    }
    if (mode === "wait" && renderedChildren.length > 1) {
      console.warn(`You're attempting to animate multiple children within AnimatePresence, but its mode is set to "wait". This will lead to odd visual behaviour.`);
    }
    const { forceRender } = (0, import_react36.useContext)(LayoutGroupContext);
    return (0, import_jsx_runtime33.jsx)(import_jsx_runtime33.Fragment, { children: renderedChildren.map((child) => {
      const key = getChildKey(child);
      const isPresent = propagate && !isParentPresent ? false : presentChildren === renderedChildren || presentKeys.includes(key);
      const onExit = () => {
        if (exitComplete.has(key)) {
          exitComplete.set(key, true);
        } else {
          return;
        }
        let isEveryExitComplete = true;
        exitComplete.forEach((isExitComplete) => {
          if (!isExitComplete)
            isEveryExitComplete = false;
        });
        if (isEveryExitComplete) {
          forceRender?.();
          setRenderedChildren(pendingPresentChildren.current);
          propagate && safeToRemove?.();
          onExitComplete && onExitComplete();
        }
      };
      return (0, import_jsx_runtime33.jsx)(PresenceChild, { isPresent, initial: !isInitialRender.current || initial ? void 0 : false, custom, presenceAffectsLayout, mode, root, onExitComplete: isPresent ? void 0 : onExit, anchorX, children: child }, key);
    }) });
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/LazyContext.mjs
  var import_react37 = __toESM(require_react(), 1);
  var LazyContext = (0, import_react37.createContext)({ strict: false });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/definitions.mjs
  var featureProps = {
    animation: [
      "animate",
      "variants",
      "whileHover",
      "whileTap",
      "exit",
      "whileInView",
      "whileFocus",
      "whileDrag"
    ],
    exit: ["exit"],
    drag: ["drag", "dragControls"],
    focus: ["whileFocus"],
    hover: ["whileHover", "onHoverStart", "onHoverEnd"],
    tap: ["whileTap", "onTap", "onTapStart", "onTapCancel"],
    pan: ["onPan", "onPanStart", "onPanSessionStart", "onPanEnd"],
    inView: ["whileInView", "onViewportEnter", "onViewportLeave"],
    layout: ["layout", "layoutId"]
  };
  var featureDefinitions = {};
  for (const key in featureProps) {
    featureDefinitions[key] = {
      isEnabled: (props) => featureProps[key].some((name) => !!props[name])
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/load-features.mjs
  function loadFeatures(features) {
    for (const key in features) {
      featureDefinitions[key] = {
        ...featureDefinitions[key],
        ...features[key]
      };
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/valid-prop.mjs
  var validMotionProps = /* @__PURE__ */ new Set([
    "animate",
    "exit",
    "variants",
    "initial",
    "style",
    "values",
    "variants",
    "transition",
    "transformTemplate",
    "custom",
    "inherit",
    "onBeforeLayoutMeasure",
    "onAnimationStart",
    "onAnimationComplete",
    "onUpdate",
    "onDragStart",
    "onDrag",
    "onDragEnd",
    "onMeasureDragConstraints",
    "onDirectionLock",
    "onDragTransitionEnd",
    "_dragX",
    "_dragY",
    "onHoverStart",
    "onHoverEnd",
    "onViewportEnter",
    "onViewportLeave",
    "globalTapTarget",
    "ignoreStrict",
    "viewport"
  ]);
  function isValidMotionProp(key) {
    return key.startsWith("while") || key.startsWith("drag") && key !== "draggable" || key.startsWith("layout") || key.startsWith("onTap") || key.startsWith("onPan") || key.startsWith("onLayout") || validMotionProps.has(key);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/utils/filter-props.mjs
  var shouldForward = (key) => !isValidMotionProp(key);
  function loadExternalIsValidProp(isValidProp) {
    if (typeof isValidProp !== "function")
      return;
    shouldForward = (key) => key.startsWith("on") ? !isValidMotionProp(key) : isValidProp(key);
  }
  try {
    loadExternalIsValidProp((init_emotion_is_prop_valid_esm(), __toCommonJS(emotion_is_prop_valid_esm_exports)).default);
  } catch {
  }
  function filterProps(props, isDom, forwardMotionProps) {
    const filteredProps = {};
    for (const key in props) {
      if (key === "values" && typeof props.values === "object")
        continue;
      if (shouldForward(key) || forwardMotionProps === true && isValidMotionProp(key) || !isDom && !isValidMotionProp(key) || // If trying to use native HTML drag events, forward drag listeners
      props["draggable"] && key.startsWith("onDrag")) {
        filteredProps[key] = props[key];
      }
    }
    return filteredProps;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/index.mjs
  var import_jsx_runtime34 = __toESM(require_jsx_runtime(), 1);
  var import_react47 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/MotionContext/index.mjs
  var import_react38 = __toESM(require_react(), 1);
  var MotionContext = /* @__PURE__ */ (0, import_react38.createContext)({});

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/MotionContext/create.mjs
  var import_react39 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/utils/is-animation-controls.mjs
  function isAnimationControls(v2) {
    return v2 !== null && typeof v2 === "object" && typeof v2.start === "function";
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/is-variant-label.mjs
  function isVariantLabel(v2) {
    return typeof v2 === "string" || Array.isArray(v2);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/variant-props.mjs
  var variantPriorityOrder = [
    "animate",
    "whileInView",
    "whileFocus",
    "whileHover",
    "whileTap",
    "whileDrag",
    "exit"
  ];
  var variantProps = ["initial", ...variantPriorityOrder];

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/is-controlling-variants.mjs
  function isControllingVariants(props) {
    return isAnimationControls(props.animate) || variantProps.some((name) => isVariantLabel(props[name]));
  }
  function isVariantNode(props) {
    return Boolean(isControllingVariants(props) || props.variants);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/MotionContext/utils.mjs
  function getCurrentTreeVariants(props, context) {
    if (isControllingVariants(props)) {
      const { initial, animate } = props;
      return {
        initial: initial === false || isVariantLabel(initial) ? initial : void 0,
        animate: isVariantLabel(animate) ? animate : void 0
      };
    }
    return props.inherit !== false ? context : {};
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/MotionContext/create.mjs
  function useCreateMotionContext(props) {
    const { initial, animate } = getCurrentTreeVariants(props, (0, import_react39.useContext)(MotionContext));
    return (0, import_react39.useMemo)(() => ({ initial, animate }), [variantLabelsAsDependency(initial), variantLabelsAsDependency(animate)]);
  }
  function variantLabelsAsDependency(prop) {
    return Array.isArray(prop) ? prop.join(" ") : prop;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/use-render.mjs
  var import_react42 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/use-props.mjs
  var import_react40 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/styles/scale-correction.mjs
  var scaleCorrectors = {};
  function addScaleCorrector(correctors) {
    for (const key in correctors) {
      scaleCorrectors[key] = correctors[key];
      if (isCSSVariableName(key)) {
        scaleCorrectors[key].isCSSVariable = true;
      }
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/is-forced-motion-value.mjs
  function isForcedMotionValue(key, { layout: layout2, layoutId }) {
    return transformProps.has(key) || key.startsWith("origin") || (layout2 || layoutId !== void 0) && (!!scaleCorrectors[key] || key === "opacity");
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/utils/build-transform.mjs
  var translateAlias = {
    x: "translateX",
    y: "translateY",
    z: "translateZ",
    transformPerspective: "perspective"
  };
  var numTransforms = transformPropOrder.length;
  function buildTransform(latestValues, transform, transformTemplate) {
    let transformString = "";
    let transformIsDefault = true;
    for (let i = 0; i < numTransforms; i++) {
      const key = transformPropOrder[i];
      const value = latestValues[key];
      if (value === void 0)
        continue;
      let valueIsDefault = true;
      if (typeof value === "number") {
        valueIsDefault = value === (key.startsWith("scale") ? 1 : 0);
      } else {
        valueIsDefault = parseFloat(value) === 0;
      }
      if (!valueIsDefault || transformTemplate) {
        const valueAsType = getValueAsType(value, numberValueTypes[key]);
        if (!valueIsDefault) {
          transformIsDefault = false;
          const transformName = translateAlias[key] || key;
          transformString += `${transformName}(${valueAsType}) `;
        }
        if (transformTemplate) {
          transform[key] = valueAsType;
        }
      }
    }
    transformString = transformString.trim();
    if (transformTemplate) {
      transformString = transformTemplate(transform, transformIsDefault ? "" : transformString);
    } else if (transformIsDefault) {
      transformString = "none";
    }
    return transformString;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/utils/build-styles.mjs
  function buildHTMLStyles(state, latestValues, transformTemplate) {
    const { style, vars, transformOrigin } = state;
    let hasTransform2 = false;
    let hasTransformOrigin = false;
    for (const key in latestValues) {
      const value = latestValues[key];
      if (transformProps.has(key)) {
        hasTransform2 = true;
        continue;
      } else if (isCSSVariableName(key)) {
        vars[key] = value;
        continue;
      } else {
        const valueAsType = getValueAsType(value, numberValueTypes[key]);
        if (key.startsWith("origin")) {
          hasTransformOrigin = true;
          transformOrigin[key] = valueAsType;
        } else {
          style[key] = valueAsType;
        }
      }
    }
    if (!latestValues.transform) {
      if (hasTransform2 || transformTemplate) {
        style.transform = buildTransform(latestValues, state.transform, transformTemplate);
      } else if (style.transform) {
        style.transform = "none";
      }
    }
    if (hasTransformOrigin) {
      const { originX = "50%", originY = "50%", originZ = 0 } = transformOrigin;
      style.transformOrigin = `${originX} ${originY} ${originZ}`;
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/utils/create-render-state.mjs
  var createHtmlRenderState = () => ({
    style: {},
    transform: {},
    transformOrigin: {},
    vars: {}
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/use-props.mjs
  function copyRawValuesOnly(target, source, props) {
    for (const key in source) {
      if (!isMotionValue(source[key]) && !isForcedMotionValue(key, props)) {
        target[key] = source[key];
      }
    }
  }
  function useInitialMotionValues({ transformTemplate }, visualState) {
    return (0, import_react40.useMemo)(() => {
      const state = createHtmlRenderState();
      buildHTMLStyles(state, visualState, transformTemplate);
      return Object.assign({}, state.vars, state.style);
    }, [visualState]);
  }
  function useStyle(props, visualState) {
    const styleProp = props.style || {};
    const style = {};
    copyRawValuesOnly(style, styleProp, props);
    Object.assign(style, useInitialMotionValues(props, visualState));
    return style;
  }
  function useHTMLProps(props, visualState) {
    const htmlProps = {};
    const style = useStyle(props, visualState);
    if (props.drag && props.dragListener !== false) {
      htmlProps.draggable = false;
      style.userSelect = style.WebkitUserSelect = style.WebkitTouchCallout = "none";
      style.touchAction = props.drag === true ? "none" : `pan-${props.drag === "x" ? "y" : "x"}`;
    }
    if (props.tabIndex === void 0 && (props.onTap || props.onTapStart || props.whileTap)) {
      htmlProps.tabIndex = 0;
    }
    htmlProps.style = style;
    return htmlProps;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/use-props.mjs
  var import_react41 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/path.mjs
  var dashKeys = {
    offset: "stroke-dashoffset",
    array: "stroke-dasharray"
  };
  var camelKeys = {
    offset: "strokeDashoffset",
    array: "strokeDasharray"
  };
  function buildSVGPath(attrs, length, spacing = 1, offset = 0, useDashCase = true) {
    attrs.pathLength = 1;
    const keys = useDashCase ? dashKeys : camelKeys;
    attrs[keys.offset] = px.transform(-offset);
    const pathLength = px.transform(length);
    const pathSpacing = px.transform(spacing);
    attrs[keys.array] = `${pathLength} ${pathSpacing}`;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/build-attrs.mjs
  function buildSVGAttrs(state, {
    attrX,
    attrY,
    attrScale,
    pathLength,
    pathSpacing = 1,
    pathOffset = 0,
    // This is object creation, which we try to avoid per-frame.
    ...latest
  }, isSVGTag2, transformTemplate, styleProp) {
    buildHTMLStyles(state, latest, transformTemplate);
    if (isSVGTag2) {
      if (state.style.viewBox) {
        state.attrs.viewBox = state.style.viewBox;
      }
      return;
    }
    state.attrs = state.style;
    state.style = {};
    const { attrs, style } = state;
    if (attrs.transform) {
      style.transform = attrs.transform;
      delete attrs.transform;
    }
    if (style.transform || attrs.transformOrigin) {
      style.transformOrigin = attrs.transformOrigin ?? "50% 50%";
      delete attrs.transformOrigin;
    }
    if (style.transform) {
      style.transformBox = styleProp?.transformBox ?? "fill-box";
      delete attrs.transformBox;
    }
    if (attrX !== void 0)
      attrs.x = attrX;
    if (attrY !== void 0)
      attrs.y = attrY;
    if (attrScale !== void 0)
      attrs.scale = attrScale;
    if (pathLength !== void 0) {
      buildSVGPath(attrs, pathLength, pathSpacing, pathOffset, false);
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/create-render-state.mjs
  var createSvgRenderState = () => ({
    ...createHtmlRenderState(),
    attrs: {}
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/is-svg-tag.mjs
  var isSVGTag = (tag) => typeof tag === "string" && tag.toLowerCase() === "svg";

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/use-props.mjs
  function useSVGProps(props, visualState, _isStatic, Component4) {
    const visualProps = (0, import_react41.useMemo)(() => {
      const state = createSvgRenderState();
      buildSVGAttrs(state, visualState, isSVGTag(Component4), props.transformTemplate, props.style);
      return {
        ...state.attrs,
        style: { ...state.style }
      };
    }, [visualState]);
    if (props.style) {
      const rawStyles = {};
      copyRawValuesOnly(rawStyles, props.style, props);
      visualProps.style = { ...rawStyles, ...visualProps.style };
    }
    return visualProps;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/lowercase-elements.mjs
  var lowercaseSVGElements = [
    "animate",
    "circle",
    "defs",
    "desc",
    "ellipse",
    "g",
    "image",
    "line",
    "filter",
    "marker",
    "mask",
    "metadata",
    "path",
    "pattern",
    "polygon",
    "polyline",
    "rect",
    "stop",
    "switch",
    "symbol",
    "svg",
    "text",
    "tspan",
    "use",
    "view"
  ];

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/utils/is-svg-component.mjs
  function isSVGComponent(Component4) {
    if (
      /**
       * If it's not a string, it's a custom React component. Currently we only support
       * HTML custom React components.
       */
      typeof Component4 !== "string" || /**
       * If it contains a dash, the element is a custom HTML webcomponent.
       */
      Component4.includes("-")
    ) {
      return false;
    } else if (
      /**
       * If it's in our list of lowercase SVG tags, it's an SVG component
       */
      lowercaseSVGElements.indexOf(Component4) > -1 || /**
       * If it contains a capital letter, it's an SVG component
       */
      /[A-Z]/u.test(Component4)
    ) {
      return true;
    }
    return false;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/use-render.mjs
  function useRender(Component4, props, ref, { latestValues }, isStatic, forwardMotionProps = false) {
    const useVisualProps = isSVGComponent(Component4) ? useSVGProps : useHTMLProps;
    const visualProps = useVisualProps(props, latestValues, isStatic, Component4);
    const filteredProps = filterProps(props, typeof Component4 === "string", forwardMotionProps);
    const elementProps = Component4 !== import_react42.Fragment ? { ...filteredProps, ...visualProps, ref } : {};
    const { children } = props;
    const renderedChildren = (0, import_react42.useMemo)(() => isMotionValue(children) ? children.get() : children, [children]);
    return (0, import_react42.createElement)(Component4, {
      ...elementProps,
      children: renderedChildren
    });
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-visual-state.mjs
  var import_react43 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/resolve-variants.mjs
  function getValueState(visualElement) {
    const state = [{}, {}];
    visualElement?.values.forEach((value, key) => {
      state[0][key] = value.get();
      state[1][key] = value.getVelocity();
    });
    return state;
  }
  function resolveVariantFromProps(props, definition, custom, visualElement) {
    if (typeof definition === "function") {
      const [current, velocity] = getValueState(visualElement);
      definition = definition(custom !== void 0 ? custom : props.custom, current, velocity);
    }
    if (typeof definition === "string") {
      definition = props.variants && props.variants[definition];
    }
    if (typeof definition === "function") {
      const [current, velocity] = getValueState(visualElement);
      definition = definition(custom !== void 0 ? custom : props.custom, current, velocity);
    }
    return definition;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/value/utils/resolve-motion-value.mjs
  function resolveMotionValue(value) {
    return isMotionValue(value) ? value.get() : value;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-visual-state.mjs
  function makeState({ scrapeMotionValuesFromProps: scrapeMotionValuesFromProps3, createRenderState }, props, context, presenceContext) {
    const state = {
      latestValues: makeLatestValues(props, context, presenceContext, scrapeMotionValuesFromProps3),
      renderState: createRenderState()
    };
    return state;
  }
  function makeLatestValues(props, context, presenceContext, scrapeMotionValues) {
    const values = {};
    const motionValues = scrapeMotionValues(props, {});
    for (const key in motionValues) {
      values[key] = resolveMotionValue(motionValues[key]);
    }
    let { initial, animate } = props;
    const isControllingVariants$1 = isControllingVariants(props);
    const isVariantNode$1 = isVariantNode(props);
    if (context && isVariantNode$1 && !isControllingVariants$1 && props.inherit !== false) {
      if (initial === void 0)
        initial = context.initial;
      if (animate === void 0)
        animate = context.animate;
    }
    let isInitialAnimationBlocked = presenceContext ? presenceContext.initial === false : false;
    isInitialAnimationBlocked = isInitialAnimationBlocked || initial === false;
    const variantToSet = isInitialAnimationBlocked ? animate : initial;
    if (variantToSet && typeof variantToSet !== "boolean" && !isAnimationControls(variantToSet)) {
      const list = Array.isArray(variantToSet) ? variantToSet : [variantToSet];
      for (let i = 0; i < list.length; i++) {
        const resolved = resolveVariantFromProps(props, list[i]);
        if (resolved) {
          const { transitionEnd, transition: transition2, ...target } = resolved;
          for (const key in target) {
            let valueTarget = target[key];
            if (Array.isArray(valueTarget)) {
              const index = isInitialAnimationBlocked ? valueTarget.length - 1 : 0;
              valueTarget = valueTarget[index];
            }
            if (valueTarget !== null) {
              values[key] = valueTarget;
            }
          }
          for (const key in transitionEnd) {
            values[key] = transitionEnd[key];
          }
        }
      }
    }
    return values;
  }
  var makeUseVisualState = (config) => (props, isStatic) => {
    const context = (0, import_react43.useContext)(MotionContext);
    const presenceContext = (0, import_react43.useContext)(PresenceContext);
    const make = () => makeState(config, props, context, presenceContext);
    return isStatic ? make() : useConstant(make);
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/utils/scrape-motion-values.mjs
  function scrapeMotionValuesFromProps(props, prevProps, visualElement) {
    const { style } = props;
    const newValues = {};
    for (const key in style) {
      if (isMotionValue(style[key]) || prevProps.style && isMotionValue(prevProps.style[key]) || isForcedMotionValue(key, props) || visualElement?.getValue(key)?.liveStyle !== void 0) {
        newValues[key] = style[key];
      }
    }
    return newValues;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/use-html-visual-state.mjs
  var useHTMLVisualState = /* @__PURE__ */ makeUseVisualState({
    scrapeMotionValuesFromProps,
    createRenderState: createHtmlRenderState
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/scrape-motion-values.mjs
  function scrapeMotionValuesFromProps2(props, prevProps, visualElement) {
    const newValues = scrapeMotionValuesFromProps(props, prevProps, visualElement);
    for (const key in props) {
      if (isMotionValue(props[key]) || isMotionValue(prevProps[key])) {
        const targetKey = transformPropOrder.indexOf(key) !== -1 ? "attr" + key.charAt(0).toUpperCase() + key.substring(1) : key;
        newValues[targetKey] = props[key];
      }
    }
    return newValues;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/use-svg-visual-state.mjs
  var useSVGVisualState = /* @__PURE__ */ makeUseVisualState({
    scrapeMotionValuesFromProps: scrapeMotionValuesFromProps2,
    createRenderState: createSvgRenderState
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/symbol.mjs
  var motionComponentSymbol = /* @__PURE__ */ Symbol.for("motionComponentSymbol");

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-motion-ref.mjs
  var import_react44 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/is-ref-object.mjs
  function isRefObject(ref) {
    return ref && typeof ref === "object" && Object.prototype.hasOwnProperty.call(ref, "current");
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-motion-ref.mjs
  function useMotionRef(visualState, visualElement, externalRef) {
    return (0, import_react44.useCallback)(
      (instance) => {
        if (instance) {
          visualState.onMount && visualState.onMount(instance);
        }
        if (visualElement) {
          if (instance) {
            visualElement.mount(instance);
          } else {
            visualElement.unmount();
          }
        }
        if (externalRef) {
          if (typeof externalRef === "function") {
            externalRef(instance);
          } else if (isRefObject(externalRef)) {
            externalRef.current = instance;
          }
        }
      },
      /**
       * Include externalRef in dependencies to ensure the callback updates
       * when the ref changes, allowing proper ref forwarding.
       */
      [visualElement]
    );
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-visual-element.mjs
  var import_react46 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/utils/camel-to-dash.mjs
  var camelToDash = (str) => str.replace(/([a-z])([A-Z])/gu, "$1-$2").toLowerCase();

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/optimized-appear/data-id.mjs
  var optimizedAppearDataId = "framerAppearId";
  var optimizedAppearDataAttribute = "data-" + camelToDash(optimizedAppearDataId);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/context/SwitchLayoutGroupContext.mjs
  var import_react45 = __toESM(require_react(), 1);
  var SwitchLayoutGroupContext = (0, import_react45.createContext)({});

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/utils/use-visual-element.mjs
  function useVisualElement(Component4, visualState, props, createVisualElement, ProjectionNodeConstructor) {
    const { visualElement: parent } = (0, import_react46.useContext)(MotionContext);
    const lazyContext = (0, import_react46.useContext)(LazyContext);
    const presenceContext = (0, import_react46.useContext)(PresenceContext);
    const reducedMotionConfig = (0, import_react46.useContext)(MotionConfigContext).reducedMotion;
    const visualElementRef = (0, import_react46.useRef)(null);
    createVisualElement = createVisualElement || lazyContext.renderer;
    if (!visualElementRef.current && createVisualElement) {
      visualElementRef.current = createVisualElement(Component4, {
        visualState,
        parent,
        props,
        presenceContext,
        blockInitialAnimation: presenceContext ? presenceContext.initial === false : false,
        reducedMotionConfig
      });
    }
    const visualElement = visualElementRef.current;
    const initialLayoutGroupConfig = (0, import_react46.useContext)(SwitchLayoutGroupContext);
    if (visualElement && !visualElement.projection && ProjectionNodeConstructor && (visualElement.type === "html" || visualElement.type === "svg")) {
      createProjectionNode(visualElementRef.current, props, ProjectionNodeConstructor, initialLayoutGroupConfig);
    }
    const isMounted = (0, import_react46.useRef)(false);
    (0, import_react46.useInsertionEffect)(() => {
      if (visualElement && isMounted.current) {
        visualElement.update(props, presenceContext);
      }
    });
    const optimisedAppearId = props[optimizedAppearDataAttribute];
    const wantsHandoff = (0, import_react46.useRef)(Boolean(optimisedAppearId) && !window.MotionHandoffIsComplete?.(optimisedAppearId) && window.MotionHasOptimisedAnimation?.(optimisedAppearId));
    useIsomorphicLayoutEffect(() => {
      if (!visualElement)
        return;
      isMounted.current = true;
      window.MotionIsMounted = true;
      visualElement.updateFeatures();
      visualElement.scheduleRenderMicrotask();
      if (wantsHandoff.current && visualElement.animationState) {
        visualElement.animationState.animateChanges();
      }
    });
    (0, import_react46.useEffect)(() => {
      if (!visualElement)
        return;
      if (!wantsHandoff.current && visualElement.animationState) {
        visualElement.animationState.animateChanges();
      }
      if (wantsHandoff.current) {
        queueMicrotask(() => {
          window.MotionHandoffMarkAsComplete?.(optimisedAppearId);
        });
        wantsHandoff.current = false;
      }
      visualElement.enteringChildren = void 0;
    });
    return visualElement;
  }
  function createProjectionNode(visualElement, props, ProjectionNodeConstructor, initialPromotionConfig) {
    const { layoutId, layout: layout2, drag: drag2, dragConstraints, layoutScroll, layoutRoot, layoutCrossfade } = props;
    visualElement.projection = new ProjectionNodeConstructor(visualElement.latestValues, props["data-framer-portal-id"] ? void 0 : getClosestProjectingNode(visualElement.parent));
    visualElement.projection.setOptions({
      layoutId,
      layout: layout2,
      alwaysMeasureLayout: Boolean(drag2) || dragConstraints && isRefObject(dragConstraints),
      visualElement,
      /**
       * TODO: Update options in an effect. This could be tricky as it'll be too late
       * to update by the time layout animations run.
       * We also need to fix this safeToRemove by linking it up to the one returned by usePresence,
       * ensuring it gets called if there's no potential layout animations.
       *
       */
      animationType: typeof layout2 === "string" ? layout2 : "both",
      initialPromotionConfig,
      crossfade: layoutCrossfade,
      layoutScroll,
      layoutRoot
    });
  }
  function getClosestProjectingNode(visualElement) {
    if (!visualElement)
      return void 0;
    return visualElement.options.allowProjection !== false ? visualElement.projection : getClosestProjectingNode(visualElement.parent);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/index.mjs
  function createMotionComponent(Component4, { forwardMotionProps = false } = {}, preloadedFeatures, createVisualElement) {
    preloadedFeatures && loadFeatures(preloadedFeatures);
    const useVisualState = isSVGComponent(Component4) ? useSVGVisualState : useHTMLVisualState;
    function MotionDOMComponent(props, externalRef) {
      let MeasureLayout2;
      const configAndProps = {
        ...(0, import_react47.useContext)(MotionConfigContext),
        ...props,
        layoutId: useLayoutId(props)
      };
      const { isStatic } = configAndProps;
      const context = useCreateMotionContext(props);
      const visualState = useVisualState(props, isStatic);
      if (!isStatic && isBrowser) {
        useStrictMode(configAndProps, preloadedFeatures);
        const layoutProjection = getProjectionFunctionality(configAndProps);
        MeasureLayout2 = layoutProjection.MeasureLayout;
        context.visualElement = useVisualElement(Component4, visualState, configAndProps, createVisualElement, layoutProjection.ProjectionNode);
      }
      return (0, import_jsx_runtime34.jsxs)(MotionContext.Provider, { value: context, children: [MeasureLayout2 && context.visualElement ? (0, import_jsx_runtime34.jsx)(MeasureLayout2, { visualElement: context.visualElement, ...configAndProps }) : null, useRender(Component4, props, useMotionRef(visualState, context.visualElement, externalRef), visualState, isStatic, forwardMotionProps)] });
    }
    MotionDOMComponent.displayName = `motion.${typeof Component4 === "string" ? Component4 : `create(${Component4.displayName ?? Component4.name ?? ""})`}`;
    const ForwardRefMotionComponent = (0, import_react47.forwardRef)(MotionDOMComponent);
    ForwardRefMotionComponent[motionComponentSymbol] = Component4;
    return ForwardRefMotionComponent;
  }
  function useLayoutId({ layoutId }) {
    const layoutGroupId = (0, import_react47.useContext)(LayoutGroupContext).id;
    return layoutGroupId && layoutId !== void 0 ? layoutGroupId + "-" + layoutId : layoutId;
  }
  function useStrictMode(configAndProps, preloadedFeatures) {
    const isStrict = (0, import_react47.useContext)(LazyContext).strict;
    if (preloadedFeatures && isStrict) {
      const strictMessage = "You have rendered a `motion` component within a `LazyMotion` component. This will break tree shaking. Import and render a `m` component instead.";
      configAndProps.ignoreStrict ? warning(false, strictMessage, "lazy-strict-mode") : invariant2(false, strictMessage, "lazy-strict-mode");
    }
  }
  function getProjectionFunctionality(props) {
    const { drag: drag2, layout: layout2 } = featureDefinitions;
    if (!drag2 && !layout2)
      return {};
    const combined = { ...drag2, ...layout2 };
    return {
      MeasureLayout: drag2?.isEnabled(props) || layout2?.isEnabled(props) ? combined.MeasureLayout : void 0,
      ProjectionNode: combined.ProjectionNode
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/components/create-proxy.mjs
  function createMotionProxy(preloadedFeatures, createVisualElement) {
    if (typeof Proxy === "undefined") {
      return createMotionComponent;
    }
    const componentCache = /* @__PURE__ */ new Map();
    const factory = (Component4, options) => {
      return createMotionComponent(Component4, options, preloadedFeatures, createVisualElement);
    };
    const deprecatedFactoryFunction = (Component4, options) => {
      if (true) {
        warnOnce(false, "motion() is deprecated. Use motion.create() instead.");
      }
      return factory(Component4, options);
    };
    return new Proxy(deprecatedFactoryFunction, {
      /**
       * Called when `motion` is referenced with a prop: `motion.div`, `motion.input` etc.
       * The prop name is passed through as `key` and we can use that to generate a `motion`
       * DOM component with that name.
       */
      get: (_target, key) => {
        if (key === "create")
          return factory;
        if (!componentCache.has(key)) {
          componentCache.set(key, createMotionComponent(key, void 0, preloadedFeatures, createVisualElement));
        }
        return componentCache.get(key);
      }
    });
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/create-visual-element.mjs
  var import_react48 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/conversion.mjs
  function convertBoundingBoxToBox({ top, left, right, bottom }) {
    return {
      x: { min: left, max: right },
      y: { min: top, max: bottom }
    };
  }
  function convertBoxToBoundingBox({ x, y }) {
    return { top: y.min, right: x.max, bottom: y.max, left: x.min };
  }
  function transformBoxPoints(point, transformPoint2) {
    if (!transformPoint2)
      return point;
    const topLeft = transformPoint2({ x: point.left, y: point.top });
    const bottomRight = transformPoint2({ x: point.right, y: point.bottom });
    return {
      top: topLeft.y,
      left: topLeft.x,
      bottom: bottomRight.y,
      right: bottomRight.x
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/utils/has-transform.mjs
  function isIdentityScale(scale2) {
    return scale2 === void 0 || scale2 === 1;
  }
  function hasScale({ scale: scale2, scaleX: scaleX2, scaleY: scaleY2 }) {
    return !isIdentityScale(scale2) || !isIdentityScale(scaleX2) || !isIdentityScale(scaleY2);
  }
  function hasTransform(values) {
    return hasScale(values) || has2DTranslate(values) || values.z || values.rotate || values.rotateX || values.rotateY || values.skewX || values.skewY;
  }
  function has2DTranslate(values) {
    return is2DTranslate(values.x) || is2DTranslate(values.y);
  }
  function is2DTranslate(value) {
    return value && value !== "0%";
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/delta-apply.mjs
  function scalePoint(point, scale2, originPoint) {
    const distanceFromOrigin = point - originPoint;
    const scaled = scale2 * distanceFromOrigin;
    return originPoint + scaled;
  }
  function applyPointDelta(point, translate2, scale2, originPoint, boxScale) {
    if (boxScale !== void 0) {
      point = scalePoint(point, boxScale, originPoint);
    }
    return scalePoint(point, scale2, originPoint) + translate2;
  }
  function applyAxisDelta(axis, translate2 = 0, scale2 = 1, originPoint, boxScale) {
    axis.min = applyPointDelta(axis.min, translate2, scale2, originPoint, boxScale);
    axis.max = applyPointDelta(axis.max, translate2, scale2, originPoint, boxScale);
  }
  function applyBoxDelta(box, { x, y }) {
    applyAxisDelta(box.x, x.translate, x.scale, x.originPoint);
    applyAxisDelta(box.y, y.translate, y.scale, y.originPoint);
  }
  var TREE_SCALE_SNAP_MIN = 0.999999999999;
  var TREE_SCALE_SNAP_MAX = 1.0000000000001;
  function applyTreeDeltas(box, treeScale, treePath, isSharedTransition = false) {
    const treeLength = treePath.length;
    if (!treeLength)
      return;
    treeScale.x = treeScale.y = 1;
    let node;
    let delta;
    for (let i = 0; i < treeLength; i++) {
      node = treePath[i];
      delta = node.projectionDelta;
      const { visualElement } = node.options;
      if (visualElement && visualElement.props.style && visualElement.props.style.display === "contents") {
        continue;
      }
      if (isSharedTransition && node.options.layoutScroll && node.scroll && node !== node.root) {
        transformBox(box, {
          x: -node.scroll.offset.x,
          y: -node.scroll.offset.y
        });
      }
      if (delta) {
        treeScale.x *= delta.x.scale;
        treeScale.y *= delta.y.scale;
        applyBoxDelta(box, delta);
      }
      if (isSharedTransition && hasTransform(node.latestValues)) {
        transformBox(box, node.latestValues);
      }
    }
    if (treeScale.x < TREE_SCALE_SNAP_MAX && treeScale.x > TREE_SCALE_SNAP_MIN) {
      treeScale.x = 1;
    }
    if (treeScale.y < TREE_SCALE_SNAP_MAX && treeScale.y > TREE_SCALE_SNAP_MIN) {
      treeScale.y = 1;
    }
  }
  function translateAxis(axis, distance2) {
    axis.min = axis.min + distance2;
    axis.max = axis.max + distance2;
  }
  function transformAxis(axis, axisTranslate, axisScale, boxScale, axisOrigin = 0.5) {
    const originPoint = mixNumber(axis.min, axis.max, axisOrigin);
    applyAxisDelta(axis, axisTranslate, axisScale, originPoint, boxScale);
  }
  function transformBox(box, transform) {
    transformAxis(box.x, transform.x, transform.scaleX, transform.scale, transform.originX);
    transformAxis(box.y, transform.y, transform.scaleY, transform.scale, transform.originY);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/utils/measure.mjs
  function measureViewportBox(instance, transformPoint2) {
    return convertBoundingBoxToBox(transformBoxPoints(instance.getBoundingClientRect(), transformPoint2));
  }
  function measurePageBox(element, rootProjectionNode2, transformPagePoint) {
    const viewportBox = measureViewportBox(element, transformPagePoint);
    const { scroll } = rootProjectionNode2;
    if (scroll) {
      translateAxis(viewportBox.x, scroll.offset.x);
      translateAxis(viewportBox.y, scroll.offset.y);
    }
    return viewportBox;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/models.mjs
  var createAxisDelta = () => ({
    translate: 0,
    scale: 1,
    origin: 0,
    originPoint: 0
  });
  var createDelta = () => ({
    x: createAxisDelta(),
    y: createAxisDelta()
  });
  var createAxis = () => ({ min: 0, max: 0 });
  var createBox = () => ({
    x: createAxis(),
    y: createAxis()
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/reduced-motion/state.mjs
  var prefersReducedMotion = { current: null };
  var hasReducedMotionListener = { current: false };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/reduced-motion/index.mjs
  function initPrefersReducedMotion() {
    hasReducedMotionListener.current = true;
    if (!isBrowser)
      return;
    if (window.matchMedia) {
      const motionMediaQuery = window.matchMedia("(prefers-reduced-motion)");
      const setReducedMotionPreferences = () => prefersReducedMotion.current = motionMediaQuery.matches;
      motionMediaQuery.addEventListener("change", setReducedMotionPreferences);
      setReducedMotionPreferences();
    } else {
      prefersReducedMotion.current = false;
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/store.mjs
  var visualElementStore = /* @__PURE__ */ new WeakMap();

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/motion-values.mjs
  function updateMotionValuesFromProps(element, next, prev) {
    for (const key in next) {
      const nextValue = next[key];
      const prevValue = prev[key];
      if (isMotionValue(nextValue)) {
        element.addValue(key, nextValue);
      } else if (isMotionValue(prevValue)) {
        element.addValue(key, motionValue(nextValue, { owner: element }));
      } else if (prevValue !== nextValue) {
        if (element.hasValue(key)) {
          const existingValue = element.getValue(key);
          if (existingValue.liveStyle === true) {
            existingValue.jump(nextValue);
          } else if (!existingValue.hasAnimated) {
            existingValue.set(nextValue);
          }
        } else {
          const latestValue = element.getStaticValue(key);
          element.addValue(key, motionValue(latestValue !== void 0 ? latestValue : nextValue, { owner: element }));
        }
      }
    }
    for (const key in prev) {
      if (next[key] === void 0)
        element.removeValue(key);
    }
    return next;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/VisualElement.mjs
  var propEventHandlers = [
    "AnimationStart",
    "AnimationComplete",
    "Update",
    "BeforeLayoutMeasure",
    "LayoutMeasure",
    "LayoutAnimationStart",
    "LayoutAnimationComplete"
  ];
  var VisualElement = class {
    /**
     * This method takes React props and returns found MotionValues. For example, HTML
     * MotionValues will be found within the style prop, whereas for Three.js within attribute arrays.
     *
     * This isn't an abstract method as it needs calling in the constructor, but it is
     * intended to be one.
     */
    scrapeMotionValuesFromProps(_props, _prevProps, _visualElement) {
      return {};
    }
    constructor({ parent, props, presenceContext, reducedMotionConfig, blockInitialAnimation, visualState }, options = {}) {
      this.current = null;
      this.children = /* @__PURE__ */ new Set();
      this.isVariantNode = false;
      this.isControllingVariants = false;
      this.shouldReduceMotion = null;
      this.values = /* @__PURE__ */ new Map();
      this.KeyframeResolver = KeyframeResolver;
      this.features = {};
      this.valueSubscriptions = /* @__PURE__ */ new Map();
      this.prevMotionValues = {};
      this.events = {};
      this.propEventSubscriptions = {};
      this.notifyUpdate = () => this.notify("Update", this.latestValues);
      this.render = () => {
        if (!this.current)
          return;
        this.triggerBuild();
        this.renderInstance(this.current, this.renderState, this.props.style, this.projection);
      };
      this.renderScheduledAt = 0;
      this.scheduleRender = () => {
        const now2 = time.now();
        if (this.renderScheduledAt < now2) {
          this.renderScheduledAt = now2;
          frame.render(this.render, false, true);
        }
      };
      const { latestValues, renderState } = visualState;
      this.latestValues = latestValues;
      this.baseTarget = { ...latestValues };
      this.initialValues = props.initial ? { ...latestValues } : {};
      this.renderState = renderState;
      this.parent = parent;
      this.props = props;
      this.presenceContext = presenceContext;
      this.depth = parent ? parent.depth + 1 : 0;
      this.reducedMotionConfig = reducedMotionConfig;
      this.options = options;
      this.blockInitialAnimation = Boolean(blockInitialAnimation);
      this.isControllingVariants = isControllingVariants(props);
      this.isVariantNode = isVariantNode(props);
      if (this.isVariantNode) {
        this.variantChildren = /* @__PURE__ */ new Set();
      }
      this.manuallyAnimateOnMount = Boolean(parent && parent.current);
      const { willChange, ...initialMotionValues } = this.scrapeMotionValuesFromProps(props, {}, this);
      for (const key in initialMotionValues) {
        const value = initialMotionValues[key];
        if (latestValues[key] !== void 0 && isMotionValue(value)) {
          value.set(latestValues[key]);
        }
      }
    }
    mount(instance) {
      this.current = instance;
      visualElementStore.set(instance, this);
      if (this.projection && !this.projection.instance) {
        this.projection.mount(instance);
      }
      if (this.parent && this.isVariantNode && !this.isControllingVariants) {
        this.removeFromVariantTree = this.parent.addVariantChild(this);
      }
      this.values.forEach((value, key) => this.bindToMotionValue(key, value));
      if (!hasReducedMotionListener.current) {
        initPrefersReducedMotion();
      }
      this.shouldReduceMotion = this.reducedMotionConfig === "never" ? false : this.reducedMotionConfig === "always" ? true : prefersReducedMotion.current;
      if (true) {
        warnOnce(this.shouldReduceMotion !== true, "You have Reduced Motion enabled on your device. Animations may not appear as expected.", "reduced-motion-disabled");
      }
      this.parent?.addChild(this);
      this.update(this.props, this.presenceContext);
    }
    unmount() {
      this.projection && this.projection.unmount();
      cancelFrame(this.notifyUpdate);
      cancelFrame(this.render);
      this.valueSubscriptions.forEach((remove) => remove());
      this.valueSubscriptions.clear();
      this.removeFromVariantTree && this.removeFromVariantTree();
      this.parent?.removeChild(this);
      for (const key in this.events) {
        this.events[key].clear();
      }
      for (const key in this.features) {
        const feature = this.features[key];
        if (feature) {
          feature.unmount();
          feature.isMounted = false;
        }
      }
      this.current = null;
    }
    addChild(child) {
      this.children.add(child);
      this.enteringChildren ?? (this.enteringChildren = /* @__PURE__ */ new Set());
      this.enteringChildren.add(child);
    }
    removeChild(child) {
      this.children.delete(child);
      this.enteringChildren && this.enteringChildren.delete(child);
    }
    bindToMotionValue(key, value) {
      if (this.valueSubscriptions.has(key)) {
        this.valueSubscriptions.get(key)();
      }
      const valueIsTransform = transformProps.has(key);
      if (valueIsTransform && this.onBindTransform) {
        this.onBindTransform();
      }
      const removeOnChange = value.on("change", (latestValue) => {
        this.latestValues[key] = latestValue;
        this.props.onUpdate && frame.preRender(this.notifyUpdate);
        if (valueIsTransform && this.projection) {
          this.projection.isTransformDirty = true;
        }
        this.scheduleRender();
      });
      let removeSyncCheck;
      if (window.MotionCheckAppearSync) {
        removeSyncCheck = window.MotionCheckAppearSync(this, key, value);
      }
      this.valueSubscriptions.set(key, () => {
        removeOnChange();
        if (removeSyncCheck)
          removeSyncCheck();
        if (value.owner)
          value.stop();
      });
    }
    sortNodePosition(other) {
      if (!this.current || !this.sortInstanceNodePosition || this.type !== other.type) {
        return 0;
      }
      return this.sortInstanceNodePosition(this.current, other.current);
    }
    updateFeatures() {
      let key = "animation";
      for (key in featureDefinitions) {
        const featureDefinition = featureDefinitions[key];
        if (!featureDefinition)
          continue;
        const { isEnabled, Feature: FeatureConstructor } = featureDefinition;
        if (!this.features[key] && FeatureConstructor && isEnabled(this.props)) {
          this.features[key] = new FeatureConstructor(this);
        }
        if (this.features[key]) {
          const feature = this.features[key];
          if (feature.isMounted) {
            feature.update();
          } else {
            feature.mount();
            feature.isMounted = true;
          }
        }
      }
    }
    triggerBuild() {
      this.build(this.renderState, this.latestValues, this.props);
    }
    /**
     * Measure the current viewport box with or without transforms.
     * Only measures axis-aligned boxes, rotate and skew must be manually
     * removed with a re-render to work.
     */
    measureViewportBox() {
      return this.current ? this.measureInstanceViewportBox(this.current, this.props) : createBox();
    }
    getStaticValue(key) {
      return this.latestValues[key];
    }
    setStaticValue(key, value) {
      this.latestValues[key] = value;
    }
    /**
     * Update the provided props. Ensure any newly-added motion values are
     * added to our map, old ones removed, and listeners updated.
     */
    update(props, presenceContext) {
      if (props.transformTemplate || this.props.transformTemplate) {
        this.scheduleRender();
      }
      this.prevProps = this.props;
      this.props = props;
      this.prevPresenceContext = this.presenceContext;
      this.presenceContext = presenceContext;
      for (let i = 0; i < propEventHandlers.length; i++) {
        const key = propEventHandlers[i];
        if (this.propEventSubscriptions[key]) {
          this.propEventSubscriptions[key]();
          delete this.propEventSubscriptions[key];
        }
        const listenerName = "on" + key;
        const listener = props[listenerName];
        if (listener) {
          this.propEventSubscriptions[key] = this.on(key, listener);
        }
      }
      this.prevMotionValues = updateMotionValuesFromProps(this, this.scrapeMotionValuesFromProps(props, this.prevProps, this), this.prevMotionValues);
      if (this.handleChildMotionValue) {
        this.handleChildMotionValue();
      }
    }
    getProps() {
      return this.props;
    }
    /**
     * Returns the variant definition with a given name.
     */
    getVariant(name) {
      return this.props.variants ? this.props.variants[name] : void 0;
    }
    /**
     * Returns the defined default transition on this component.
     */
    getDefaultTransition() {
      return this.props.transition;
    }
    getTransformPagePoint() {
      return this.props.transformPagePoint;
    }
    getClosestVariantNode() {
      return this.isVariantNode ? this : this.parent ? this.parent.getClosestVariantNode() : void 0;
    }
    /**
     * Add a child visual element to our set of children.
     */
    addVariantChild(child) {
      const closestVariantNode = this.getClosestVariantNode();
      if (closestVariantNode) {
        closestVariantNode.variantChildren && closestVariantNode.variantChildren.add(child);
        return () => closestVariantNode.variantChildren.delete(child);
      }
    }
    /**
     * Add a motion value and bind it to this visual element.
     */
    addValue(key, value) {
      const existingValue = this.values.get(key);
      if (value !== existingValue) {
        if (existingValue)
          this.removeValue(key);
        this.bindToMotionValue(key, value);
        this.values.set(key, value);
        this.latestValues[key] = value.get();
      }
    }
    /**
     * Remove a motion value and unbind any active subscriptions.
     */
    removeValue(key) {
      this.values.delete(key);
      const unsubscribe = this.valueSubscriptions.get(key);
      if (unsubscribe) {
        unsubscribe();
        this.valueSubscriptions.delete(key);
      }
      delete this.latestValues[key];
      this.removeValueFromRenderState(key, this.renderState);
    }
    /**
     * Check whether we have a motion value for this key
     */
    hasValue(key) {
      return this.values.has(key);
    }
    getValue(key, defaultValue2) {
      if (this.props.values && this.props.values[key]) {
        return this.props.values[key];
      }
      let value = this.values.get(key);
      if (value === void 0 && defaultValue2 !== void 0) {
        value = motionValue(defaultValue2 === null ? void 0 : defaultValue2, { owner: this });
        this.addValue(key, value);
      }
      return value;
    }
    /**
     * If we're trying to animate to a previously unencountered value,
     * we need to check for it in our state and as a last resort read it
     * directly from the instance (which might have performance implications).
     */
    readValue(key, target) {
      let value = this.latestValues[key] !== void 0 || !this.current ? this.latestValues[key] : this.getBaseTargetFromProps(this.props, key) ?? this.readValueFromInstance(this.current, key, this.options);
      if (value !== void 0 && value !== null) {
        if (typeof value === "string" && (isNumericalString(value) || isZeroValueString(value))) {
          value = parseFloat(value);
        } else if (!findValueType(value) && complex.test(target)) {
          value = getAnimatableNone2(key, target);
        }
        this.setBaseTarget(key, isMotionValue(value) ? value.get() : value);
      }
      return isMotionValue(value) ? value.get() : value;
    }
    /**
     * Set the base target to later animate back to. This is currently
     * only hydrated on creation and when we first read a value.
     */
    setBaseTarget(key, value) {
      this.baseTarget[key] = value;
    }
    /**
     * Find the base target for a value thats been removed from all animation
     * props.
     */
    getBaseTarget(key) {
      const { initial } = this.props;
      let valueFromInitial;
      if (typeof initial === "string" || typeof initial === "object") {
        const variant = resolveVariantFromProps(this.props, initial, this.presenceContext?.custom);
        if (variant) {
          valueFromInitial = variant[key];
        }
      }
      if (initial && valueFromInitial !== void 0) {
        return valueFromInitial;
      }
      const target = this.getBaseTargetFromProps(this.props, key);
      if (target !== void 0 && !isMotionValue(target))
        return target;
      return this.initialValues[key] !== void 0 && valueFromInitial === void 0 ? void 0 : this.baseTarget[key];
    }
    on(eventName, callback) {
      if (!this.events[eventName]) {
        this.events[eventName] = new SubscriptionManager();
      }
      return this.events[eventName].add(callback);
    }
    notify(eventName, ...args) {
      if (this.events[eventName]) {
        this.events[eventName].notify(...args);
      }
    }
    scheduleRenderMicrotask() {
      microtask.render(this.render);
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/DOMVisualElement.mjs
  var DOMVisualElement = class extends VisualElement {
    constructor() {
      super(...arguments);
      this.KeyframeResolver = DOMKeyframesResolver;
    }
    sortInstanceNodePosition(a, b2) {
      return a.compareDocumentPosition(b2) & 2 ? 1 : -1;
    }
    getBaseTargetFromProps(props, key) {
      return props.style ? props.style[key] : void 0;
    }
    removeValueFromRenderState(key, { vars, style }) {
      delete vars[key];
      delete style[key];
    }
    handleChildMotionValue() {
      if (this.childSubscription) {
        this.childSubscription();
        delete this.childSubscription;
      }
      const { children } = this.props;
      if (isMotionValue(children)) {
        this.childSubscription = children.on("change", (latest) => {
          if (this.current) {
            this.current.textContent = `${latest}`;
          }
        });
      }
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/utils/render.mjs
  function renderHTML(element, { style, vars }, styleProp, projection) {
    const elementStyle = element.style;
    let key;
    for (key in style) {
      elementStyle[key] = style[key];
    }
    projection?.applyProjectionStyles(elementStyle, styleProp);
    for (key in vars) {
      elementStyle.setProperty(key, vars[key]);
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/html/HTMLVisualElement.mjs
  function getComputedStyle2(element) {
    return window.getComputedStyle(element);
  }
  var HTMLVisualElement = class extends DOMVisualElement {
    constructor() {
      super(...arguments);
      this.type = "html";
      this.renderInstance = renderHTML;
    }
    readValueFromInstance(instance, key) {
      if (transformProps.has(key)) {
        return this.projection?.isProjecting ? defaultTransformValue(key) : readTransformValue(instance, key);
      } else {
        const computedStyle = getComputedStyle2(instance);
        const value = (isCSSVariableName(key) ? computedStyle.getPropertyValue(key) : computedStyle[key]) || 0;
        return typeof value === "string" ? value.trim() : value;
      }
    }
    measureInstanceViewportBox(instance, { transformPagePoint }) {
      return measureViewportBox(instance, transformPagePoint);
    }
    build(renderState, latestValues, props) {
      buildHTMLStyles(renderState, latestValues, props.transformTemplate);
    }
    scrapeMotionValuesFromProps(props, prevProps, visualElement) {
      return scrapeMotionValuesFromProps(props, prevProps, visualElement);
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/camel-case-attrs.mjs
  var camelCaseAttributes = /* @__PURE__ */ new Set([
    "baseFrequency",
    "diffuseConstant",
    "kernelMatrix",
    "kernelUnitLength",
    "keySplines",
    "keyTimes",
    "limitingConeAngle",
    "markerHeight",
    "markerWidth",
    "numOctaves",
    "targetX",
    "targetY",
    "surfaceScale",
    "specularConstant",
    "specularExponent",
    "stdDeviation",
    "tableValues",
    "viewBox",
    "gradientTransform",
    "pathLength",
    "startOffset",
    "textLength",
    "lengthAdjust"
  ]);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/utils/render.mjs
  function renderSVG(element, renderState, _styleProp, projection) {
    renderHTML(element, renderState, void 0, projection);
    for (const key in renderState.attrs) {
      element.setAttribute(!camelCaseAttributes.has(key) ? camelToDash(key) : key, renderState.attrs[key]);
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/svg/SVGVisualElement.mjs
  var SVGVisualElement = class extends DOMVisualElement {
    constructor() {
      super(...arguments);
      this.type = "svg";
      this.isSVGTag = false;
      this.measureInstanceViewportBox = createBox;
    }
    getBaseTargetFromProps(props, key) {
      return props[key];
    }
    readValueFromInstance(instance, key) {
      if (transformProps.has(key)) {
        const defaultType = getDefaultValueType(key);
        return defaultType ? defaultType.default || 0 : 0;
      }
      key = !camelCaseAttributes.has(key) ? camelToDash(key) : key;
      return instance.getAttribute(key);
    }
    scrapeMotionValuesFromProps(props, prevProps, visualElement) {
      return scrapeMotionValuesFromProps2(props, prevProps, visualElement);
    }
    build(renderState, latestValues, props) {
      buildSVGAttrs(renderState, latestValues, this.isSVGTag, props.transformTemplate, props.style);
    }
    renderInstance(instance, renderState, styleProp, projection) {
      renderSVG(instance, renderState, styleProp, projection);
    }
    mount(instance) {
      this.isSVGTag = isSVGTag(instance.tagName);
      super.mount(instance);
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/dom/create-visual-element.mjs
  var createDomVisualElement = (Component4, options) => {
    return isSVGComponent(Component4) ? new SVGVisualElement(options) : new HTMLVisualElement(options, {
      allowProjection: Component4 !== import_react48.Fragment
    });
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/resolve-dynamic-variants.mjs
  function resolveVariant(visualElement, definition, custom) {
    const props = visualElement.getProps();
    return resolveVariantFromProps(props, definition, custom !== void 0 ? custom : props.custom, visualElement);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/utils/is-keyframes-target.mjs
  var isKeyframesTarget = (v2) => {
    return Array.isArray(v2);
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/setters.mjs
  function setMotionValue(visualElement, key, value) {
    if (visualElement.hasValue(key)) {
      visualElement.getValue(key).set(value);
    } else {
      visualElement.addValue(key, motionValue(value));
    }
  }
  function resolveFinalValueInKeyframes(v2) {
    return isKeyframesTarget(v2) ? v2[v2.length - 1] || 0 : v2;
  }
  function setTarget(visualElement, definition) {
    const resolved = resolveVariant(visualElement, definition);
    let { transitionEnd = {}, transition: transition2 = {}, ...target } = resolved || {};
    target = { ...target, ...transitionEnd };
    for (const key in target) {
      const value = resolveFinalValueInKeyframes(target[key]);
      setMotionValue(visualElement, key, value);
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/value/use-will-change/is.mjs
  function isWillChangeMotionValue(value) {
    return Boolean(isMotionValue(value) && value.add);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/value/use-will-change/add-will-change.mjs
  function addValueToWillChange(visualElement, key) {
    const willChange = visualElement.getValue("willChange");
    if (isWillChangeMotionValue(willChange)) {
      return willChange.add(key);
    } else if (!willChange && MotionGlobalConfig.WillChange) {
      const newWillChange = new MotionGlobalConfig.WillChange("auto");
      visualElement.addValue("willChange", newWillChange);
      newWillChange.add(key);
    }
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/optimized-appear/get-appear-id.mjs
  function getOptimisedAppearId(visualElement) {
    return visualElement.props[optimizedAppearDataAttribute];
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/animators/waapi/utils/get-final-keyframe.mjs
  var isNotNull2 = (value) => value !== null;
  function getFinalKeyframe2(keyframes2, { repeat, repeatType = "loop" }, finalKeyframe) {
    const resolvedKeyframes = keyframes2.filter(isNotNull2);
    const index = repeat && repeatType !== "loop" && repeat % 2 === 1 ? 0 : resolvedKeyframes.length - 1;
    return !index || finalKeyframe === void 0 ? resolvedKeyframes[index] : finalKeyframe;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/utils/default-transitions.mjs
  var underDampedSpring = {
    type: "spring",
    stiffness: 500,
    damping: 25,
    restSpeed: 10
  };
  var criticallyDampedSpring = (target) => ({
    type: "spring",
    stiffness: 550,
    damping: target === 0 ? 2 * Math.sqrt(550) : 30,
    restSpeed: 10
  });
  var keyframesTransition = {
    type: "keyframes",
    duration: 0.8
  };
  var ease = {
    type: "keyframes",
    ease: [0.25, 0.1, 0.35, 1],
    duration: 0.3
  };
  var getDefaultTransition = (valueKey, { keyframes: keyframes2 }) => {
    if (keyframes2.length > 2) {
      return keyframesTransition;
    } else if (transformProps.has(valueKey)) {
      return valueKey.startsWith("scale") ? criticallyDampedSpring(keyframes2[1]) : underDampedSpring;
    }
    return ease;
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/utils/is-transition-defined.mjs
  function isTransitionDefined({ when, delay: _delay, delayChildren, staggerChildren, staggerDirection, repeat, repeatType, repeatDelay, from, elapsed, ...transition2 }) {
    return !!Object.keys(transition2).length;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/interfaces/motion-value.mjs
  var animateMotionValue = (name, value, target, transition2 = {}, element, isHandoff) => (onComplete) => {
    const valueTransition = getValueTransition(transition2, name) || {};
    const delay2 = valueTransition.delay || transition2.delay || 0;
    let { elapsed = 0 } = transition2;
    elapsed = elapsed - secondsToMilliseconds(delay2);
    const options = {
      keyframes: Array.isArray(target) ? target : [null, target],
      ease: "easeOut",
      velocity: value.getVelocity(),
      ...valueTransition,
      delay: -elapsed,
      onUpdate: (v2) => {
        value.set(v2);
        valueTransition.onUpdate && valueTransition.onUpdate(v2);
      },
      onComplete: () => {
        onComplete();
        valueTransition.onComplete && valueTransition.onComplete();
      },
      name,
      motionValue: value,
      element: isHandoff ? void 0 : element
    };
    if (!isTransitionDefined(valueTransition)) {
      Object.assign(options, getDefaultTransition(name, options));
    }
    options.duration && (options.duration = secondsToMilliseconds(options.duration));
    options.repeatDelay && (options.repeatDelay = secondsToMilliseconds(options.repeatDelay));
    if (options.from !== void 0) {
      options.keyframes[0] = options.from;
    }
    let shouldSkip = false;
    if (options.type === false || options.duration === 0 && !options.repeatDelay) {
      makeAnimationInstant(options);
      if (options.delay === 0) {
        shouldSkip = true;
      }
    }
    if (MotionGlobalConfig.instantAnimations || MotionGlobalConfig.skipAnimations) {
      shouldSkip = true;
      makeAnimationInstant(options);
      options.delay = 0;
    }
    options.allowFlatten = !valueTransition.type && !valueTransition.ease;
    if (shouldSkip && !isHandoff && value.get() !== void 0) {
      const finalKeyframe = getFinalKeyframe2(options.keyframes, valueTransition);
      if (finalKeyframe !== void 0) {
        frame.update(() => {
          options.onUpdate(finalKeyframe);
          options.onComplete();
        });
        return;
      }
    }
    return valueTransition.isSync ? new JSAnimation(options) : new AsyncMotionValueAnimation(options);
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/interfaces/visual-element-target.mjs
  function shouldBlockAnimation({ protectedKeys, needsAnimating }, key) {
    const shouldBlock = protectedKeys.hasOwnProperty(key) && needsAnimating[key] !== true;
    needsAnimating[key] = false;
    return shouldBlock;
  }
  function animateTarget(visualElement, targetAndTransition, { delay: delay2 = 0, transitionOverride, type } = {}) {
    let { transition: transition2 = visualElement.getDefaultTransition(), transitionEnd, ...target } = targetAndTransition;
    if (transitionOverride)
      transition2 = transitionOverride;
    const animations2 = [];
    const animationTypeState = type && visualElement.animationState && visualElement.animationState.getState()[type];
    for (const key in target) {
      const value = visualElement.getValue(key, visualElement.latestValues[key] ?? null);
      const valueTarget = target[key];
      if (valueTarget === void 0 || animationTypeState && shouldBlockAnimation(animationTypeState, key)) {
        continue;
      }
      const valueTransition = {
        delay: delay2,
        ...getValueTransition(transition2 || {}, key)
      };
      const currentValue = value.get();
      if (currentValue !== void 0 && !value.isAnimating && !Array.isArray(valueTarget) && valueTarget === currentValue && !valueTransition.velocity) {
        continue;
      }
      let isHandoff = false;
      if (window.MotionHandoffAnimation) {
        const appearId = getOptimisedAppearId(visualElement);
        if (appearId) {
          const startTime = window.MotionHandoffAnimation(appearId, key, frame);
          if (startTime !== null) {
            valueTransition.startTime = startTime;
            isHandoff = true;
          }
        }
      }
      addValueToWillChange(visualElement, key);
      value.start(animateMotionValue(key, value, valueTarget, visualElement.shouldReduceMotion && positionalKeys.has(key) ? { type: false } : valueTransition, visualElement, isHandoff));
      const animation = value.animation;
      if (animation) {
        animations2.push(animation);
      }
    }
    if (transitionEnd) {
      Promise.all(animations2).then(() => {
        frame.update(() => {
          transitionEnd && setTarget(visualElement, transitionEnd);
        });
      });
    }
    return animations2;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/utils/calc-child-stagger.mjs
  function calcChildStagger(children, child, delayChildren, staggerChildren = 0, staggerDirection = 1) {
    const index = Array.from(children).sort((a, b2) => a.sortNodePosition(b2)).indexOf(child);
    const numChildren = children.size;
    const maxStaggerDuration = (numChildren - 1) * staggerChildren;
    const delayIsFunction = typeof delayChildren === "function";
    return delayIsFunction ? delayChildren(index, numChildren) : staggerDirection === 1 ? index * staggerChildren : maxStaggerDuration - index * staggerChildren;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/interfaces/visual-element-variant.mjs
  function animateVariant(visualElement, variant, options = {}) {
    const resolved = resolveVariant(visualElement, variant, options.type === "exit" ? visualElement.presenceContext?.custom : void 0);
    let { transition: transition2 = visualElement.getDefaultTransition() || {} } = resolved || {};
    if (options.transitionOverride) {
      transition2 = options.transitionOverride;
    }
    const getAnimation = resolved ? () => Promise.all(animateTarget(visualElement, resolved, options)) : () => Promise.resolve();
    const getChildAnimations = visualElement.variantChildren && visualElement.variantChildren.size ? (forwardDelay = 0) => {
      const { delayChildren = 0, staggerChildren, staggerDirection } = transition2;
      return animateChildren(visualElement, variant, forwardDelay, delayChildren, staggerChildren, staggerDirection, options);
    } : () => Promise.resolve();
    const { when } = transition2;
    if (when) {
      const [first, last] = when === "beforeChildren" ? [getAnimation, getChildAnimations] : [getChildAnimations, getAnimation];
      return first().then(() => last());
    } else {
      return Promise.all([getAnimation(), getChildAnimations(options.delay)]);
    }
  }
  function animateChildren(visualElement, variant, delay2 = 0, delayChildren = 0, staggerChildren = 0, staggerDirection = 1, options) {
    const animations2 = [];
    for (const child of visualElement.variantChildren) {
      child.notify("AnimationStart", variant);
      animations2.push(animateVariant(child, variant, {
        ...options,
        delay: delay2 + (typeof delayChildren === "function" ? 0 : delayChildren) + calcChildStagger(visualElement.variantChildren, child, delayChildren, staggerChildren, staggerDirection)
      }).then(() => child.notify("AnimationComplete", variant)));
    }
    return Promise.all(animations2);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/interfaces/visual-element.mjs
  function animateVisualElement(visualElement, definition, options = {}) {
    visualElement.notify("AnimationStart", definition);
    let animation;
    if (Array.isArray(definition)) {
      const animations2 = definition.map((variant) => animateVariant(visualElement, variant, options));
      animation = Promise.all(animations2);
    } else if (typeof definition === "string") {
      animation = animateVariant(visualElement, definition, options);
    } else {
      const resolvedDefinition = typeof definition === "function" ? resolveVariant(visualElement, definition, options.custom) : definition;
      animation = Promise.all(animateTarget(visualElement, resolvedDefinition, options));
    }
    return animation.then(() => {
      visualElement.notify("AnimationComplete", definition);
    });
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/shallow-compare.mjs
  function shallowCompare(next, prev) {
    if (!Array.isArray(prev))
      return false;
    const prevLength = prev.length;
    if (prevLength !== next.length)
      return false;
    for (let i = 0; i < prevLength; i++) {
      if (prev[i] !== next[i])
        return false;
    }
    return true;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/get-variant-context.mjs
  var numVariantProps = variantProps.length;
  function getVariantContext(visualElement) {
    if (!visualElement)
      return void 0;
    if (!visualElement.isControllingVariants) {
      const context2 = visualElement.parent ? getVariantContext(visualElement.parent) || {} : {};
      if (visualElement.props.initial !== void 0) {
        context2.initial = visualElement.props.initial;
      }
      return context2;
    }
    const context = {};
    for (let i = 0; i < numVariantProps; i++) {
      const name = variantProps[i];
      const prop = visualElement.props[name];
      if (isVariantLabel(prop) || prop === false) {
        context[name] = prop;
      }
    }
    return context;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/animation-state.mjs
  var reversePriorityOrder = [...variantPriorityOrder].reverse();
  var numAnimationTypes = variantPriorityOrder.length;
  function animateList(visualElement) {
    return (animations2) => Promise.all(animations2.map(({ animation, options }) => animateVisualElement(visualElement, animation, options)));
  }
  function createAnimationState(visualElement) {
    let animate = animateList(visualElement);
    let state = createState();
    let isInitialRender = true;
    const buildResolvedTypeValues = (type) => (acc, definition) => {
      const resolved = resolveVariant(visualElement, definition, type === "exit" ? visualElement.presenceContext?.custom : void 0);
      if (resolved) {
        const { transition: transition2, transitionEnd, ...target } = resolved;
        acc = { ...acc, ...target, ...transitionEnd };
      }
      return acc;
    };
    function setAnimateFunction(makeAnimator) {
      animate = makeAnimator(visualElement);
    }
    function animateChanges(changedActiveType) {
      const { props } = visualElement;
      const context = getVariantContext(visualElement.parent) || {};
      const animations2 = [];
      const removedKeys = /* @__PURE__ */ new Set();
      let encounteredKeys = {};
      let removedVariantIndex = Infinity;
      for (let i = 0; i < numAnimationTypes; i++) {
        const type = reversePriorityOrder[i];
        const typeState = state[type];
        const prop = props[type] !== void 0 ? props[type] : context[type];
        const propIsVariant = isVariantLabel(prop);
        const activeDelta = type === changedActiveType ? typeState.isActive : null;
        if (activeDelta === false)
          removedVariantIndex = i;
        let isInherited = prop === context[type] && prop !== props[type] && propIsVariant;
        if (isInherited && isInitialRender && visualElement.manuallyAnimateOnMount) {
          isInherited = false;
        }
        typeState.protectedKeys = { ...encounteredKeys };
        if (
          // If it isn't active and hasn't *just* been set as inactive
          !typeState.isActive && activeDelta === null || // If we didn't and don't have any defined prop for this animation type
          !prop && !typeState.prevProp || // Or if the prop doesn't define an animation
          isAnimationControls(prop) || typeof prop === "boolean"
        ) {
          continue;
        }
        const variantDidChange = checkVariantsDidChange(typeState.prevProp, prop);
        let shouldAnimateType = variantDidChange || // If we're making this variant active, we want to always make it active
        type === changedActiveType && typeState.isActive && !isInherited && propIsVariant || // If we removed a higher-priority variant (i is in reverse order)
        i > removedVariantIndex && propIsVariant;
        let handledRemovedValues = false;
        const definitionList = Array.isArray(prop) ? prop : [prop];
        let resolvedValues = definitionList.reduce(buildResolvedTypeValues(type), {});
        if (activeDelta === false)
          resolvedValues = {};
        const { prevResolvedValues = {} } = typeState;
        const allKeys = {
          ...prevResolvedValues,
          ...resolvedValues
        };
        const markToAnimate = (key) => {
          shouldAnimateType = true;
          if (removedKeys.has(key)) {
            handledRemovedValues = true;
            removedKeys.delete(key);
          }
          typeState.needsAnimating[key] = true;
          const motionValue2 = visualElement.getValue(key);
          if (motionValue2)
            motionValue2.liveStyle = false;
        };
        for (const key in allKeys) {
          const next = resolvedValues[key];
          const prev = prevResolvedValues[key];
          if (encounteredKeys.hasOwnProperty(key))
            continue;
          let valueHasChanged = false;
          if (isKeyframesTarget(next) && isKeyframesTarget(prev)) {
            valueHasChanged = !shallowCompare(next, prev);
          } else {
            valueHasChanged = next !== prev;
          }
          if (valueHasChanged) {
            if (next !== void 0 && next !== null) {
              markToAnimate(key);
            } else {
              removedKeys.add(key);
            }
          } else if (next !== void 0 && removedKeys.has(key)) {
            markToAnimate(key);
          } else {
            typeState.protectedKeys[key] = true;
          }
        }
        typeState.prevProp = prop;
        typeState.prevResolvedValues = resolvedValues;
        if (typeState.isActive) {
          encounteredKeys = { ...encounteredKeys, ...resolvedValues };
        }
        if (isInitialRender && visualElement.blockInitialAnimation) {
          shouldAnimateType = false;
        }
        const willAnimateViaParent = isInherited && variantDidChange;
        const needsAnimating = !willAnimateViaParent || handledRemovedValues;
        if (shouldAnimateType && needsAnimating) {
          animations2.push(...definitionList.map((animation) => {
            const options = { type };
            if (typeof animation === "string" && isInitialRender && !willAnimateViaParent && visualElement.manuallyAnimateOnMount && visualElement.parent) {
              const { parent } = visualElement;
              const parentVariant = resolveVariant(parent, animation);
              if (parent.enteringChildren && parentVariant) {
                const { delayChildren } = parentVariant.transition || {};
                options.delay = calcChildStagger(parent.enteringChildren, visualElement, delayChildren);
              }
            }
            return {
              animation,
              options
            };
          }));
        }
      }
      if (removedKeys.size) {
        const fallbackAnimation = {};
        if (typeof props.initial !== "boolean") {
          const initialTransition = resolveVariant(visualElement, Array.isArray(props.initial) ? props.initial[0] : props.initial);
          if (initialTransition && initialTransition.transition) {
            fallbackAnimation.transition = initialTransition.transition;
          }
        }
        removedKeys.forEach((key) => {
          const fallbackTarget = visualElement.getBaseTarget(key);
          const motionValue2 = visualElement.getValue(key);
          if (motionValue2)
            motionValue2.liveStyle = true;
          fallbackAnimation[key] = fallbackTarget ?? null;
        });
        animations2.push({ animation: fallbackAnimation });
      }
      let shouldAnimate = Boolean(animations2.length);
      if (isInitialRender && (props.initial === false || props.initial === props.animate) && !visualElement.manuallyAnimateOnMount) {
        shouldAnimate = false;
      }
      isInitialRender = false;
      return shouldAnimate ? animate(animations2) : Promise.resolve();
    }
    function setActive(type, isActive) {
      if (state[type].isActive === isActive)
        return Promise.resolve();
      visualElement.variantChildren?.forEach((child) => child.animationState?.setActive(type, isActive));
      state[type].isActive = isActive;
      const animations2 = animateChanges(type);
      for (const key in state) {
        state[key].protectedKeys = {};
      }
      return animations2;
    }
    return {
      animateChanges,
      setActive,
      setAnimateFunction,
      getState: () => state,
      reset: () => {
        state = createState();
      }
    };
  }
  function checkVariantsDidChange(prev, next) {
    if (typeof next === "string") {
      return next !== prev;
    } else if (Array.isArray(next)) {
      return !shallowCompare(next, prev);
    }
    return false;
  }
  function createTypeState(isActive = false) {
    return {
      isActive,
      protectedKeys: {},
      needsAnimating: {},
      prevResolvedValues: {}
    };
  }
  function createState() {
    return {
      animate: createTypeState(true),
      whileInView: createTypeState(),
      whileHover: createTypeState(),
      whileTap: createTypeState(),
      whileDrag: createTypeState(),
      whileFocus: createTypeState(),
      exit: createTypeState()
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/Feature.mjs
  var Feature = class {
    constructor(node) {
      this.isMounted = false;
      this.node = node;
    }
    update() {
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/animation/index.mjs
  var AnimationFeature = class extends Feature {
    /**
     * We dynamically generate the AnimationState manager as it contains a reference
     * to the underlying animation library. We only want to load that if we load this,
     * so people can optionally code split it out using the `m` component.
     */
    constructor(node) {
      super(node);
      node.animationState || (node.animationState = createAnimationState(node));
    }
    updateAnimationControlsSubscription() {
      const { animate } = this.node.getProps();
      if (isAnimationControls(animate)) {
        this.unmountControls = animate.subscribe(this.node);
      }
    }
    /**
     * Subscribe any provided AnimationControls to the component's VisualElement
     */
    mount() {
      this.updateAnimationControlsSubscription();
    }
    update() {
      const { animate } = this.node.getProps();
      const { animate: prevAnimate } = this.node.prevProps || {};
      if (animate !== prevAnimate) {
        this.updateAnimationControlsSubscription();
      }
    }
    unmount() {
      this.node.animationState.reset();
      this.unmountControls?.();
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/animation/exit.mjs
  var id = 0;
  var ExitAnimationFeature = class extends Feature {
    constructor() {
      super(...arguments);
      this.id = id++;
    }
    update() {
      if (!this.node.presenceContext)
        return;
      const { isPresent, onExitComplete } = this.node.presenceContext;
      const { isPresent: prevIsPresent } = this.node.prevPresenceContext || {};
      if (!this.node.animationState || isPresent === prevIsPresent) {
        return;
      }
      const exitAnimation = this.node.animationState.setActive("exit", !isPresent);
      if (onExitComplete && !isPresent) {
        exitAnimation.then(() => {
          onExitComplete(this.id);
        });
      }
    }
    mount() {
      const { register: register4, onExitComplete } = this.node.presenceContext || {};
      if (onExitComplete) {
        onExitComplete(this.id);
      }
      if (register4) {
        this.unmount = register4(this.id);
      }
    }
    unmount() {
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/animations.mjs
  var animations = {
    animation: {
      Feature: AnimationFeature
    },
    exit: {
      Feature: ExitAnimationFeature
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/events/add-dom-event.mjs
  function addDomEvent(target, eventName, handler, options = { passive: true }) {
    target.addEventListener(eventName, handler, options);
    return () => target.removeEventListener(eventName, handler);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/events/event-info.mjs
  function extractEventInfo(event) {
    return {
      point: {
        x: event.pageX,
        y: event.pageY
      }
    };
  }
  var addPointerInfo = (handler) => {
    return (event) => isPrimaryPointer(event) && handler(event, extractEventInfo(event));
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/events/add-pointer-event.mjs
  function addPointerEvent(target, eventName, handler, options) {
    return addDomEvent(target, eventName, addPointerInfo(handler), options);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/delta-calc.mjs
  var SCALE_PRECISION = 1e-4;
  var SCALE_MIN = 1 - SCALE_PRECISION;
  var SCALE_MAX = 1 + SCALE_PRECISION;
  var TRANSLATE_PRECISION = 0.01;
  var TRANSLATE_MIN = 0 - TRANSLATE_PRECISION;
  var TRANSLATE_MAX = 0 + TRANSLATE_PRECISION;
  function calcLength(axis) {
    return axis.max - axis.min;
  }
  function isNear(value, target, maxDistance) {
    return Math.abs(value - target) <= maxDistance;
  }
  function calcAxisDelta(delta, source, target, origin = 0.5) {
    delta.origin = origin;
    delta.originPoint = mixNumber(source.min, source.max, delta.origin);
    delta.scale = calcLength(target) / calcLength(source);
    delta.translate = mixNumber(target.min, target.max, delta.origin) - delta.originPoint;
    if (delta.scale >= SCALE_MIN && delta.scale <= SCALE_MAX || isNaN(delta.scale)) {
      delta.scale = 1;
    }
    if (delta.translate >= TRANSLATE_MIN && delta.translate <= TRANSLATE_MAX || isNaN(delta.translate)) {
      delta.translate = 0;
    }
  }
  function calcBoxDelta(delta, source, target, origin) {
    calcAxisDelta(delta.x, source.x, target.x, origin ? origin.originX : void 0);
    calcAxisDelta(delta.y, source.y, target.y, origin ? origin.originY : void 0);
  }
  function calcRelativeAxis(target, relative, parent) {
    target.min = parent.min + relative.min;
    target.max = target.min + calcLength(relative);
  }
  function calcRelativeBox(target, relative, parent) {
    calcRelativeAxis(target.x, relative.x, parent.x);
    calcRelativeAxis(target.y, relative.y, parent.y);
  }
  function calcRelativeAxisPosition(target, layout2, parent) {
    target.min = layout2.min - parent.min;
    target.max = target.min + calcLength(layout2);
  }
  function calcRelativePosition(target, layout2, parent) {
    calcRelativeAxisPosition(target.x, layout2.x, parent.x);
    calcRelativeAxisPosition(target.y, layout2.y, parent.y);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/utils/each-axis.mjs
  function eachAxis(callback) {
    return [callback("x"), callback("y")];
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/get-context-window.mjs
  var getContextWindow = ({ current }) => {
    return current ? current.ownerDocument.defaultView : null;
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/distance.mjs
  var distance = (a, b2) => Math.abs(a - b2);
  function distance2D(a, b2) {
    const xDelta = distance(a.x, b2.x);
    const yDelta = distance(a.y, b2.y);
    return Math.sqrt(xDelta ** 2 + yDelta ** 2);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/pan/PanSession.mjs
  var PanSession = class {
    constructor(event, handlers, { transformPagePoint, contextWindow = window, dragSnapToOrigin = false, distanceThreshold = 3 } = {}) {
      this.startEvent = null;
      this.lastMoveEvent = null;
      this.lastMoveEventInfo = null;
      this.handlers = {};
      this.contextWindow = window;
      this.updatePoint = () => {
        if (!(this.lastMoveEvent && this.lastMoveEventInfo))
          return;
        const info2 = getPanInfo(this.lastMoveEventInfo, this.history);
        const isPanStarted = this.startEvent !== null;
        const isDistancePastThreshold = distance2D(info2.offset, { x: 0, y: 0 }) >= this.distanceThreshold;
        if (!isPanStarted && !isDistancePastThreshold)
          return;
        const { point: point2 } = info2;
        const { timestamp: timestamp2 } = frameData;
        this.history.push({ ...point2, timestamp: timestamp2 });
        const { onStart, onMove } = this.handlers;
        if (!isPanStarted) {
          onStart && onStart(this.lastMoveEvent, info2);
          this.startEvent = this.lastMoveEvent;
        }
        onMove && onMove(this.lastMoveEvent, info2);
      };
      this.handlePointerMove = (event2, info2) => {
        this.lastMoveEvent = event2;
        this.lastMoveEventInfo = transformPoint(info2, this.transformPagePoint);
        frame.update(this.updatePoint, true);
      };
      this.handlePointerUp = (event2, info2) => {
        this.end();
        const { onEnd, onSessionEnd, resumeAnimation } = this.handlers;
        if (this.dragSnapToOrigin)
          resumeAnimation && resumeAnimation();
        if (!(this.lastMoveEvent && this.lastMoveEventInfo))
          return;
        const panInfo = getPanInfo(event2.type === "pointercancel" ? this.lastMoveEventInfo : transformPoint(info2, this.transformPagePoint), this.history);
        if (this.startEvent && onEnd) {
          onEnd(event2, panInfo);
        }
        onSessionEnd && onSessionEnd(event2, panInfo);
      };
      if (!isPrimaryPointer(event))
        return;
      this.dragSnapToOrigin = dragSnapToOrigin;
      this.handlers = handlers;
      this.transformPagePoint = transformPagePoint;
      this.distanceThreshold = distanceThreshold;
      this.contextWindow = contextWindow || window;
      const info = extractEventInfo(event);
      const initialInfo = transformPoint(info, this.transformPagePoint);
      const { point } = initialInfo;
      const { timestamp } = frameData;
      this.history = [{ ...point, timestamp }];
      const { onSessionStart } = handlers;
      onSessionStart && onSessionStart(event, getPanInfo(initialInfo, this.history));
      this.removeListeners = pipe(addPointerEvent(this.contextWindow, "pointermove", this.handlePointerMove), addPointerEvent(this.contextWindow, "pointerup", this.handlePointerUp), addPointerEvent(this.contextWindow, "pointercancel", this.handlePointerUp));
    }
    updateHandlers(handlers) {
      this.handlers = handlers;
    }
    end() {
      this.removeListeners && this.removeListeners();
      cancelFrame(this.updatePoint);
    }
  };
  function transformPoint(info, transformPagePoint) {
    return transformPagePoint ? { point: transformPagePoint(info.point) } : info;
  }
  function subtractPoint(a, b2) {
    return { x: a.x - b2.x, y: a.y - b2.y };
  }
  function getPanInfo({ point }, history) {
    return {
      point,
      delta: subtractPoint(point, lastDevicePoint(history)),
      offset: subtractPoint(point, startDevicePoint(history)),
      velocity: getVelocity(history, 0.1)
    };
  }
  function startDevicePoint(history) {
    return history[0];
  }
  function lastDevicePoint(history) {
    return history[history.length - 1];
  }
  function getVelocity(history, timeDelta) {
    if (history.length < 2) {
      return { x: 0, y: 0 };
    }
    let i = history.length - 1;
    let timestampedPoint = null;
    const lastPoint = lastDevicePoint(history);
    while (i >= 0) {
      timestampedPoint = history[i];
      if (lastPoint.timestamp - timestampedPoint.timestamp > secondsToMilliseconds(timeDelta)) {
        break;
      }
      i--;
    }
    if (!timestampedPoint) {
      return { x: 0, y: 0 };
    }
    const time2 = millisecondsToSeconds(lastPoint.timestamp - timestampedPoint.timestamp);
    if (time2 === 0) {
      return { x: 0, y: 0 };
    }
    const currentVelocity = {
      x: (lastPoint.x - timestampedPoint.x) / time2,
      y: (lastPoint.y - timestampedPoint.y) / time2
    };
    if (currentVelocity.x === Infinity) {
      currentVelocity.x = 0;
    }
    if (currentVelocity.y === Infinity) {
      currentVelocity.y = 0;
    }
    return currentVelocity;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/drag/utils/constraints.mjs
  function applyConstraints(point, { min, max }, elastic) {
    if (min !== void 0 && point < min) {
      point = elastic ? mixNumber(min, point, elastic.min) : Math.max(point, min);
    } else if (max !== void 0 && point > max) {
      point = elastic ? mixNumber(max, point, elastic.max) : Math.min(point, max);
    }
    return point;
  }
  function calcRelativeAxisConstraints(axis, min, max) {
    return {
      min: min !== void 0 ? axis.min + min : void 0,
      max: max !== void 0 ? axis.max + max - (axis.max - axis.min) : void 0
    };
  }
  function calcRelativeConstraints(layoutBox, { top, left, bottom, right }) {
    return {
      x: calcRelativeAxisConstraints(layoutBox.x, left, right),
      y: calcRelativeAxisConstraints(layoutBox.y, top, bottom)
    };
  }
  function calcViewportAxisConstraints(layoutAxis, constraintsAxis) {
    let min = constraintsAxis.min - layoutAxis.min;
    let max = constraintsAxis.max - layoutAxis.max;
    if (constraintsAxis.max - constraintsAxis.min < layoutAxis.max - layoutAxis.min) {
      [min, max] = [max, min];
    }
    return { min, max };
  }
  function calcViewportConstraints(layoutBox, constraintsBox) {
    return {
      x: calcViewportAxisConstraints(layoutBox.x, constraintsBox.x),
      y: calcViewportAxisConstraints(layoutBox.y, constraintsBox.y)
    };
  }
  function calcOrigin(source, target) {
    let origin = 0.5;
    const sourceLength = calcLength(source);
    const targetLength = calcLength(target);
    if (targetLength > sourceLength) {
      origin = progress(target.min, target.max - sourceLength, source.min);
    } else if (sourceLength > targetLength) {
      origin = progress(source.min, source.max - targetLength, target.min);
    }
    return clamp(0, 1, origin);
  }
  function rebaseAxisConstraints(layout2, constraints) {
    const relativeConstraints = {};
    if (constraints.min !== void 0) {
      relativeConstraints.min = constraints.min - layout2.min;
    }
    if (constraints.max !== void 0) {
      relativeConstraints.max = constraints.max - layout2.min;
    }
    return relativeConstraints;
  }
  var defaultElastic = 0.35;
  function resolveDragElastic(dragElastic = defaultElastic) {
    if (dragElastic === false) {
      dragElastic = 0;
    } else if (dragElastic === true) {
      dragElastic = defaultElastic;
    }
    return {
      x: resolveAxisElastic(dragElastic, "left", "right"),
      y: resolveAxisElastic(dragElastic, "top", "bottom")
    };
  }
  function resolveAxisElastic(dragElastic, minLabel, maxLabel) {
    return {
      min: resolvePointElastic(dragElastic, minLabel),
      max: resolvePointElastic(dragElastic, maxLabel)
    };
  }
  function resolvePointElastic(dragElastic, label) {
    return typeof dragElastic === "number" ? dragElastic : dragElastic[label] || 0;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/drag/VisualElementDragControls.mjs
  var elementDragControls = /* @__PURE__ */ new WeakMap();
  var VisualElementDragControls = class {
    constructor(visualElement) {
      this.openDragLock = null;
      this.isDragging = false;
      this.currentDirection = null;
      this.originPoint = { x: 0, y: 0 };
      this.constraints = false;
      this.hasMutatedConstraints = false;
      this.elastic = createBox();
      this.latestPointerEvent = null;
      this.latestPanInfo = null;
      this.visualElement = visualElement;
    }
    start(originEvent, { snapToCursor = false, distanceThreshold } = {}) {
      const { presenceContext } = this.visualElement;
      if (presenceContext && presenceContext.isPresent === false)
        return;
      const onSessionStart = (event) => {
        const { dragSnapToOrigin: dragSnapToOrigin2 } = this.getProps();
        dragSnapToOrigin2 ? this.pauseAnimation() : this.stopAnimation();
        if (snapToCursor) {
          this.snapToCursor(extractEventInfo(event).point);
        }
      };
      const onStart = (event, info) => {
        const { drag: drag2, dragPropagation, onDragStart } = this.getProps();
        if (drag2 && !dragPropagation) {
          if (this.openDragLock)
            this.openDragLock();
          this.openDragLock = setDragLock(drag2);
          if (!this.openDragLock)
            return;
        }
        this.latestPointerEvent = event;
        this.latestPanInfo = info;
        this.isDragging = true;
        this.currentDirection = null;
        this.resolveConstraints();
        if (this.visualElement.projection) {
          this.visualElement.projection.isAnimationBlocked = true;
          this.visualElement.projection.target = void 0;
        }
        eachAxis((axis) => {
          let current = this.getAxisMotionValue(axis).get() || 0;
          if (percent.test(current)) {
            const { projection } = this.visualElement;
            if (projection && projection.layout) {
              const measuredAxis = projection.layout.layoutBox[axis];
              if (measuredAxis) {
                const length = calcLength(measuredAxis);
                current = length * (parseFloat(current) / 100);
              }
            }
          }
          this.originPoint[axis] = current;
        });
        if (onDragStart) {
          frame.postRender(() => onDragStart(event, info));
        }
        addValueToWillChange(this.visualElement, "transform");
        const { animationState } = this.visualElement;
        animationState && animationState.setActive("whileDrag", true);
      };
      const onMove = (event, info) => {
        this.latestPointerEvent = event;
        this.latestPanInfo = info;
        const { dragPropagation, dragDirectionLock, onDirectionLock, onDrag } = this.getProps();
        if (!dragPropagation && !this.openDragLock)
          return;
        const { offset } = info;
        if (dragDirectionLock && this.currentDirection === null) {
          this.currentDirection = getCurrentDirection(offset);
          if (this.currentDirection !== null) {
            onDirectionLock && onDirectionLock(this.currentDirection);
          }
          return;
        }
        this.updateAxis("x", info.point, offset);
        this.updateAxis("y", info.point, offset);
        this.visualElement.render();
        onDrag && onDrag(event, info);
      };
      const onSessionEnd = (event, info) => {
        this.latestPointerEvent = event;
        this.latestPanInfo = info;
        this.stop(event, info);
        this.latestPointerEvent = null;
        this.latestPanInfo = null;
      };
      const resumeAnimation = () => eachAxis((axis) => this.getAnimationState(axis) === "paused" && this.getAxisMotionValue(axis).animation?.play());
      const { dragSnapToOrigin } = this.getProps();
      this.panSession = new PanSession(originEvent, {
        onSessionStart,
        onStart,
        onMove,
        onSessionEnd,
        resumeAnimation
      }, {
        transformPagePoint: this.visualElement.getTransformPagePoint(),
        dragSnapToOrigin,
        distanceThreshold,
        contextWindow: getContextWindow(this.visualElement)
      });
    }
    /**
     * @internal
     */
    stop(event, panInfo) {
      const finalEvent = event || this.latestPointerEvent;
      const finalPanInfo = panInfo || this.latestPanInfo;
      const isDragging2 = this.isDragging;
      this.cancel();
      if (!isDragging2 || !finalPanInfo || !finalEvent)
        return;
      const { velocity } = finalPanInfo;
      this.startAnimation(velocity);
      const { onDragEnd } = this.getProps();
      if (onDragEnd) {
        frame.postRender(() => onDragEnd(finalEvent, finalPanInfo));
      }
    }
    /**
     * @internal
     */
    cancel() {
      this.isDragging = false;
      const { projection, animationState } = this.visualElement;
      if (projection) {
        projection.isAnimationBlocked = false;
      }
      this.panSession && this.panSession.end();
      this.panSession = void 0;
      const { dragPropagation } = this.getProps();
      if (!dragPropagation && this.openDragLock) {
        this.openDragLock();
        this.openDragLock = null;
      }
      animationState && animationState.setActive("whileDrag", false);
    }
    updateAxis(axis, _point, offset) {
      const { drag: drag2 } = this.getProps();
      if (!offset || !shouldDrag(axis, drag2, this.currentDirection))
        return;
      const axisValue = this.getAxisMotionValue(axis);
      let next = this.originPoint[axis] + offset[axis];
      if (this.constraints && this.constraints[axis]) {
        next = applyConstraints(next, this.constraints[axis], this.elastic[axis]);
      }
      axisValue.set(next);
    }
    resolveConstraints() {
      const { dragConstraints, dragElastic } = this.getProps();
      const layout2 = this.visualElement.projection && !this.visualElement.projection.layout ? this.visualElement.projection.measure(false) : this.visualElement.projection?.layout;
      const prevConstraints = this.constraints;
      if (dragConstraints && isRefObject(dragConstraints)) {
        if (!this.constraints) {
          this.constraints = this.resolveRefConstraints();
        }
      } else {
        if (dragConstraints && layout2) {
          this.constraints = calcRelativeConstraints(layout2.layoutBox, dragConstraints);
        } else {
          this.constraints = false;
        }
      }
      this.elastic = resolveDragElastic(dragElastic);
      if (prevConstraints !== this.constraints && layout2 && this.constraints && !this.hasMutatedConstraints) {
        eachAxis((axis) => {
          if (this.constraints !== false && this.getAxisMotionValue(axis)) {
            this.constraints[axis] = rebaseAxisConstraints(layout2.layoutBox[axis], this.constraints[axis]);
          }
        });
      }
    }
    resolveRefConstraints() {
      const { dragConstraints: constraints, onMeasureDragConstraints } = this.getProps();
      if (!constraints || !isRefObject(constraints))
        return false;
      const constraintsElement = constraints.current;
      invariant2(constraintsElement !== null, "If `dragConstraints` is set as a React ref, that ref must be passed to another component's `ref` prop.", "drag-constraints-ref");
      const { projection } = this.visualElement;
      if (!projection || !projection.layout)
        return false;
      const constraintsBox = measurePageBox(constraintsElement, projection.root, this.visualElement.getTransformPagePoint());
      let measuredConstraints = calcViewportConstraints(projection.layout.layoutBox, constraintsBox);
      if (onMeasureDragConstraints) {
        const userConstraints = onMeasureDragConstraints(convertBoxToBoundingBox(measuredConstraints));
        this.hasMutatedConstraints = !!userConstraints;
        if (userConstraints) {
          measuredConstraints = convertBoundingBoxToBox(userConstraints);
        }
      }
      return measuredConstraints;
    }
    startAnimation(velocity) {
      const { drag: drag2, dragMomentum, dragElastic, dragTransition, dragSnapToOrigin, onDragTransitionEnd } = this.getProps();
      const constraints = this.constraints || {};
      const momentumAnimations = eachAxis((axis) => {
        if (!shouldDrag(axis, drag2, this.currentDirection)) {
          return;
        }
        let transition2 = constraints && constraints[axis] || {};
        if (dragSnapToOrigin)
          transition2 = { min: 0, max: 0 };
        const bounceStiffness = dragElastic ? 200 : 1e6;
        const bounceDamping = dragElastic ? 40 : 1e7;
        const inertia2 = {
          type: "inertia",
          velocity: dragMomentum ? velocity[axis] : 0,
          bounceStiffness,
          bounceDamping,
          timeConstant: 750,
          restDelta: 1,
          restSpeed: 10,
          ...dragTransition,
          ...transition2
        };
        return this.startAxisValueAnimation(axis, inertia2);
      });
      return Promise.all(momentumAnimations).then(onDragTransitionEnd);
    }
    startAxisValueAnimation(axis, transition2) {
      const axisValue = this.getAxisMotionValue(axis);
      addValueToWillChange(this.visualElement, axis);
      return axisValue.start(animateMotionValue(axis, axisValue, 0, transition2, this.visualElement, false));
    }
    stopAnimation() {
      eachAxis((axis) => this.getAxisMotionValue(axis).stop());
    }
    pauseAnimation() {
      eachAxis((axis) => this.getAxisMotionValue(axis).animation?.pause());
    }
    getAnimationState(axis) {
      return this.getAxisMotionValue(axis).animation?.state;
    }
    /**
     * Drag works differently depending on which props are provided.
     *
     * - If _dragX and _dragY are provided, we output the gesture delta directly to those motion values.
     * - Otherwise, we apply the delta to the x/y motion values.
     */
    getAxisMotionValue(axis) {
      const dragKey = `_drag${axis.toUpperCase()}`;
      const props = this.visualElement.getProps();
      const externalMotionValue = props[dragKey];
      return externalMotionValue ? externalMotionValue : this.visualElement.getValue(axis, (props.initial ? props.initial[axis] : void 0) || 0);
    }
    snapToCursor(point) {
      eachAxis((axis) => {
        const { drag: drag2 } = this.getProps();
        if (!shouldDrag(axis, drag2, this.currentDirection))
          return;
        const { projection } = this.visualElement;
        const axisValue = this.getAxisMotionValue(axis);
        if (projection && projection.layout) {
          const { min, max } = projection.layout.layoutBox[axis];
          axisValue.set(point[axis] - mixNumber(min, max, 0.5));
        }
      });
    }
    /**
     * When the viewport resizes we want to check if the measured constraints
     * have changed and, if so, reposition the element within those new constraints
     * relative to where it was before the resize.
     */
    scalePositionWithinConstraints() {
      if (!this.visualElement.current)
        return;
      const { drag: drag2, dragConstraints } = this.getProps();
      const { projection } = this.visualElement;
      if (!isRefObject(dragConstraints) || !projection || !this.constraints)
        return;
      this.stopAnimation();
      const boxProgress = { x: 0, y: 0 };
      eachAxis((axis) => {
        const axisValue = this.getAxisMotionValue(axis);
        if (axisValue && this.constraints !== false) {
          const latest = axisValue.get();
          boxProgress[axis] = calcOrigin({ min: latest, max: latest }, this.constraints[axis]);
        }
      });
      const { transformTemplate } = this.visualElement.getProps();
      this.visualElement.current.style.transform = transformTemplate ? transformTemplate({}, "") : "none";
      projection.root && projection.root.updateScroll();
      projection.updateLayout();
      this.resolveConstraints();
      eachAxis((axis) => {
        if (!shouldDrag(axis, drag2, null))
          return;
        const axisValue = this.getAxisMotionValue(axis);
        const { min, max } = this.constraints[axis];
        axisValue.set(mixNumber(min, max, boxProgress[axis]));
      });
    }
    addListeners() {
      if (!this.visualElement.current)
        return;
      elementDragControls.set(this.visualElement, this);
      const element = this.visualElement.current;
      const stopPointerListener = addPointerEvent(element, "pointerdown", (event) => {
        const { drag: drag2, dragListener = true } = this.getProps();
        drag2 && dragListener && this.start(event);
      });
      const measureDragConstraints = () => {
        const { dragConstraints } = this.getProps();
        if (isRefObject(dragConstraints) && dragConstraints.current) {
          this.constraints = this.resolveRefConstraints();
        }
      };
      const { projection } = this.visualElement;
      const stopMeasureLayoutListener = projection.addEventListener("measure", measureDragConstraints);
      if (projection && !projection.layout) {
        projection.root && projection.root.updateScroll();
        projection.updateLayout();
      }
      frame.read(measureDragConstraints);
      const stopResizeListener = addDomEvent(window, "resize", () => this.scalePositionWithinConstraints());
      const stopLayoutUpdateListener = projection.addEventListener("didUpdate", (({ delta, hasLayoutChanged }) => {
        if (this.isDragging && hasLayoutChanged) {
          eachAxis((axis) => {
            const motionValue2 = this.getAxisMotionValue(axis);
            if (!motionValue2)
              return;
            this.originPoint[axis] += delta[axis].translate;
            motionValue2.set(motionValue2.get() + delta[axis].translate);
          });
          this.visualElement.render();
        }
      }));
      return () => {
        stopResizeListener();
        stopPointerListener();
        stopMeasureLayoutListener();
        stopLayoutUpdateListener && stopLayoutUpdateListener();
      };
    }
    getProps() {
      const props = this.visualElement.getProps();
      const { drag: drag2 = false, dragDirectionLock = false, dragPropagation = false, dragConstraints = false, dragElastic = defaultElastic, dragMomentum = true } = props;
      return {
        ...props,
        drag: drag2,
        dragDirectionLock,
        dragPropagation,
        dragConstraints,
        dragElastic,
        dragMomentum
      };
    }
  };
  function shouldDrag(direction, drag2, currentDirection) {
    return (drag2 === true || drag2 === direction) && (currentDirection === null || currentDirection === direction);
  }
  function getCurrentDirection(offset, lockThreshold = 10) {
    let direction = null;
    if (Math.abs(offset.y) > lockThreshold) {
      direction = "y";
    } else if (Math.abs(offset.x) > lockThreshold) {
      direction = "x";
    }
    return direction;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/drag/index.mjs
  var DragGesture = class extends Feature {
    constructor(node) {
      super(node);
      this.removeGroupControls = noop2;
      this.removeListeners = noop2;
      this.controls = new VisualElementDragControls(node);
    }
    mount() {
      const { dragControls } = this.node.getProps();
      if (dragControls) {
        this.removeGroupControls = dragControls.subscribe(this.controls);
      }
      this.removeListeners = this.controls.addListeners() || noop2;
    }
    unmount() {
      this.removeGroupControls();
      this.removeListeners();
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/pan/index.mjs
  var asyncHandler = (handler) => (event, info) => {
    if (handler) {
      frame.postRender(() => handler(event, info));
    }
  };
  var PanGesture = class extends Feature {
    constructor() {
      super(...arguments);
      this.removePointerDownListener = noop2;
    }
    onPointerDown(pointerDownEvent) {
      this.session = new PanSession(pointerDownEvent, this.createPanHandlers(), {
        transformPagePoint: this.node.getTransformPagePoint(),
        contextWindow: getContextWindow(this.node)
      });
    }
    createPanHandlers() {
      const { onPanSessionStart, onPanStart, onPan, onPanEnd } = this.node.getProps();
      return {
        onSessionStart: asyncHandler(onPanSessionStart),
        onStart: asyncHandler(onPanStart),
        onMove: onPan,
        onEnd: (event, info) => {
          delete this.session;
          if (onPanEnd) {
            frame.postRender(() => onPanEnd(event, info));
          }
        }
      };
    }
    mount() {
      this.removePointerDownListener = addPointerEvent(this.node.current, "pointerdown", (event) => this.onPointerDown(event));
    }
    update() {
      this.session && this.session.updateHandlers(this.createPanHandlers());
    }
    unmount() {
      this.removePointerDownListener();
      this.session && this.session.end();
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/layout/MeasureLayout.mjs
  var import_jsx_runtime35 = __toESM(require_jsx_runtime(), 1);
  var import_react49 = __toESM(require_react(), 1);

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/node/state.mjs
  var globalProjectionState = {
    /**
     * Global flag as to whether the tree has animated since the last time
     * we resized the window
     */
    hasAnimatedSinceResize: true,
    /**
     * We set this to true once, on the first update. Any nodes added to the tree beyond that
     * update will be given a `data-projection-id` attribute.
     */
    hasEverUpdated: false
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/styles/scale-border-radius.mjs
  function pixelsToPercent(pixels, axis) {
    if (axis.max === axis.min)
      return 0;
    return pixels / (axis.max - axis.min) * 100;
  }
  var correctBorderRadius = {
    correct: (latest, node) => {
      if (!node.target)
        return latest;
      if (typeof latest === "string") {
        if (px.test(latest)) {
          latest = parseFloat(latest);
        } else {
          return latest;
        }
      }
      const x = pixelsToPercent(latest, node.target.x);
      const y = pixelsToPercent(latest, node.target.y);
      return `${x}% ${y}%`;
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/styles/scale-box-shadow.mjs
  var correctBoxShadow = {
    correct: (latest, { treeScale, projectionDelta }) => {
      const original = latest;
      const shadow = complex.parse(latest);
      if (shadow.length > 5)
        return original;
      const template = complex.createTransformer(latest);
      const offset = typeof shadow[0] !== "number" ? 1 : 0;
      const xScale = projectionDelta.x.scale * treeScale.x;
      const yScale = projectionDelta.y.scale * treeScale.y;
      shadow[0 + offset] /= xScale;
      shadow[1 + offset] /= yScale;
      const averageScale = mixNumber(xScale, yScale, 0.5);
      if (typeof shadow[2 + offset] === "number")
        shadow[2 + offset] /= averageScale;
      if (typeof shadow[3 + offset] === "number")
        shadow[3 + offset] /= averageScale;
      return template(shadow);
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/layout/MeasureLayout.mjs
  var hasTakenAnySnapshot = false;
  var MeasureLayoutWithContext = class extends import_react49.Component {
    /**
     * This only mounts projection nodes for components that
     * need measuring, we might want to do it for all components
     * in order to incorporate transforms
     */
    componentDidMount() {
      const { visualElement, layoutGroup, switchLayoutGroup, layoutId } = this.props;
      const { projection } = visualElement;
      addScaleCorrector(defaultScaleCorrectors);
      if (projection) {
        if (layoutGroup.group)
          layoutGroup.group.add(projection);
        if (switchLayoutGroup && switchLayoutGroup.register && layoutId) {
          switchLayoutGroup.register(projection);
        }
        if (hasTakenAnySnapshot) {
          projection.root.didUpdate();
        }
        projection.addEventListener("animationComplete", () => {
          this.safeToRemove();
        });
        projection.setOptions({
          ...projection.options,
          onExitComplete: () => this.safeToRemove()
        });
      }
      globalProjectionState.hasEverUpdated = true;
    }
    getSnapshotBeforeUpdate(prevProps) {
      const { layoutDependency, visualElement, drag: drag2, isPresent } = this.props;
      const { projection } = visualElement;
      if (!projection)
        return null;
      projection.isPresent = isPresent;
      hasTakenAnySnapshot = true;
      if (drag2 || prevProps.layoutDependency !== layoutDependency || layoutDependency === void 0 || prevProps.isPresent !== isPresent) {
        projection.willUpdate();
      } else {
        this.safeToRemove();
      }
      if (prevProps.isPresent !== isPresent) {
        if (isPresent) {
          projection.promote();
        } else if (!projection.relegate()) {
          frame.postRender(() => {
            const stack = projection.getStack();
            if (!stack || !stack.members.length) {
              this.safeToRemove();
            }
          });
        }
      }
      return null;
    }
    componentDidUpdate() {
      const { projection } = this.props.visualElement;
      if (projection) {
        projection.root.didUpdate();
        microtask.postRender(() => {
          if (!projection.currentAnimation && projection.isLead()) {
            this.safeToRemove();
          }
        });
      }
    }
    componentWillUnmount() {
      const { visualElement, layoutGroup, switchLayoutGroup: promoteContext } = this.props;
      const { projection } = visualElement;
      hasTakenAnySnapshot = true;
      if (projection) {
        projection.scheduleCheckAfterUnmount();
        if (layoutGroup && layoutGroup.group)
          layoutGroup.group.remove(projection);
        if (promoteContext && promoteContext.deregister)
          promoteContext.deregister(projection);
      }
    }
    safeToRemove() {
      const { safeToRemove } = this.props;
      safeToRemove && safeToRemove();
    }
    render() {
      return null;
    }
  };
  function MeasureLayout(props) {
    const [isPresent, safeToRemove] = usePresence();
    const layoutGroup = (0, import_react49.useContext)(LayoutGroupContext);
    return (0, import_jsx_runtime35.jsx)(MeasureLayoutWithContext, { ...props, layoutGroup, switchLayoutGroup: (0, import_react49.useContext)(SwitchLayoutGroupContext), isPresent, safeToRemove });
  }
  var defaultScaleCorrectors = {
    borderRadius: {
      ...correctBorderRadius,
      applyTo: [
        "borderTopLeftRadius",
        "borderTopRightRadius",
        "borderBottomLeftRadius",
        "borderBottomRightRadius"
      ]
    },
    borderTopLeftRadius: correctBorderRadius,
    borderTopRightRadius: correctBorderRadius,
    borderBottomLeftRadius: correctBorderRadius,
    borderBottomRightRadius: correctBorderRadius,
    boxShadow: correctBoxShadow
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/animation/animate/single-value.mjs
  function animateSingleValue(value, keyframes2, options) {
    const motionValue$1 = isMotionValue(value) ? value : motionValue(value);
    motionValue$1.start(animateMotionValue("", motionValue$1, keyframes2, options));
    return motionValue$1.animation;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/compare-by-depth.mjs
  var compareByDepth = (a, b2) => a.depth - b2.depth;

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/utils/flat-tree.mjs
  var FlatTree = class {
    constructor() {
      this.children = [];
      this.isDirty = false;
    }
    add(child) {
      addUniqueItem(this.children, child);
      this.isDirty = true;
    }
    remove(child) {
      removeItem(this.children, child);
      this.isDirty = true;
    }
    forEach(callback) {
      this.isDirty && this.children.sort(compareByDepth);
      this.isDirty = false;
      this.children.forEach(callback);
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/utils/delay.mjs
  function delay(callback, timeout) {
    const start = time.now();
    const checkElapsed = ({ timestamp }) => {
      const elapsed = timestamp - start;
      if (elapsed >= timeout) {
        cancelFrame(checkElapsed);
        callback(elapsed - timeout);
      }
    };
    frame.setup(checkElapsed, true);
    return () => cancelFrame(checkElapsed);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/animation/mix-values.mjs
  var borders = ["TopLeft", "TopRight", "BottomLeft", "BottomRight"];
  var numBorders = borders.length;
  var asNumber = (value) => typeof value === "string" ? parseFloat(value) : value;
  var isPx = (value) => typeof value === "number" || px.test(value);
  function mixValues(target, follow, lead, progress2, shouldCrossfadeOpacity, isOnlyMember) {
    if (shouldCrossfadeOpacity) {
      target.opacity = mixNumber(0, lead.opacity ?? 1, easeCrossfadeIn(progress2));
      target.opacityExit = mixNumber(follow.opacity ?? 1, 0, easeCrossfadeOut(progress2));
    } else if (isOnlyMember) {
      target.opacity = mixNumber(follow.opacity ?? 1, lead.opacity ?? 1, progress2);
    }
    for (let i = 0; i < numBorders; i++) {
      const borderLabel = `border${borders[i]}Radius`;
      let followRadius = getRadius(follow, borderLabel);
      let leadRadius = getRadius(lead, borderLabel);
      if (followRadius === void 0 && leadRadius === void 0)
        continue;
      followRadius || (followRadius = 0);
      leadRadius || (leadRadius = 0);
      const canMix = followRadius === 0 || leadRadius === 0 || isPx(followRadius) === isPx(leadRadius);
      if (canMix) {
        target[borderLabel] = Math.max(mixNumber(asNumber(followRadius), asNumber(leadRadius), progress2), 0);
        if (percent.test(leadRadius) || percent.test(followRadius)) {
          target[borderLabel] += "%";
        }
      } else {
        target[borderLabel] = leadRadius;
      }
    }
    if (follow.rotate || lead.rotate) {
      target.rotate = mixNumber(follow.rotate || 0, lead.rotate || 0, progress2);
    }
  }
  function getRadius(values, radiusName) {
    return values[radiusName] !== void 0 ? values[radiusName] : values.borderRadius;
  }
  var easeCrossfadeIn = /* @__PURE__ */ compress(0, 0.5, circOut);
  var easeCrossfadeOut = /* @__PURE__ */ compress(0.5, 0.95, noop2);
  function compress(min, max, easing) {
    return (p) => {
      if (p < min)
        return 0;
      if (p > max)
        return 1;
      return easing(progress(min, max, p));
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/copy.mjs
  function copyAxisInto(axis, originAxis) {
    axis.min = originAxis.min;
    axis.max = originAxis.max;
  }
  function copyBoxInto(box, originBox) {
    copyAxisInto(box.x, originBox.x);
    copyAxisInto(box.y, originBox.y);
  }
  function copyAxisDeltaInto(delta, originDelta) {
    delta.translate = originDelta.translate;
    delta.scale = originDelta.scale;
    delta.originPoint = originDelta.originPoint;
    delta.origin = originDelta.origin;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/delta-remove.mjs
  function removePointDelta(point, translate2, scale2, originPoint, boxScale) {
    point -= translate2;
    point = scalePoint(point, 1 / scale2, originPoint);
    if (boxScale !== void 0) {
      point = scalePoint(point, 1 / boxScale, originPoint);
    }
    return point;
  }
  function removeAxisDelta(axis, translate2 = 0, scale2 = 1, origin = 0.5, boxScale, originAxis = axis, sourceAxis = axis) {
    if (percent.test(translate2)) {
      translate2 = parseFloat(translate2);
      const relativeProgress = mixNumber(sourceAxis.min, sourceAxis.max, translate2 / 100);
      translate2 = relativeProgress - sourceAxis.min;
    }
    if (typeof translate2 !== "number")
      return;
    let originPoint = mixNumber(originAxis.min, originAxis.max, origin);
    if (axis === originAxis)
      originPoint -= translate2;
    axis.min = removePointDelta(axis.min, translate2, scale2, originPoint, boxScale);
    axis.max = removePointDelta(axis.max, translate2, scale2, originPoint, boxScale);
  }
  function removeAxisTransforms(axis, transforms, [key, scaleKey, originKey], origin, sourceAxis) {
    removeAxisDelta(axis, transforms[key], transforms[scaleKey], transforms[originKey], transforms.scale, origin, sourceAxis);
  }
  var xKeys = ["x", "scaleX", "originX"];
  var yKeys = ["y", "scaleY", "originY"];
  function removeBoxTransforms(box, transforms, originBox, sourceBox) {
    removeAxisTransforms(box.x, transforms, xKeys, originBox ? originBox.x : void 0, sourceBox ? sourceBox.x : void 0);
    removeAxisTransforms(box.y, transforms, yKeys, originBox ? originBox.y : void 0, sourceBox ? sourceBox.y : void 0);
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/geometry/utils.mjs
  function isAxisDeltaZero(delta) {
    return delta.translate === 0 && delta.scale === 1;
  }
  function isDeltaZero(delta) {
    return isAxisDeltaZero(delta.x) && isAxisDeltaZero(delta.y);
  }
  function axisEquals(a, b2) {
    return a.min === b2.min && a.max === b2.max;
  }
  function boxEquals(a, b2) {
    return axisEquals(a.x, b2.x) && axisEquals(a.y, b2.y);
  }
  function axisEqualsRounded(a, b2) {
    return Math.round(a.min) === Math.round(b2.min) && Math.round(a.max) === Math.round(b2.max);
  }
  function boxEqualsRounded(a, b2) {
    return axisEqualsRounded(a.x, b2.x) && axisEqualsRounded(a.y, b2.y);
  }
  function aspectRatio(box) {
    return calcLength(box.x) / calcLength(box.y);
  }
  function axisDeltaEquals(a, b2) {
    return a.translate === b2.translate && a.scale === b2.scale && a.originPoint === b2.originPoint;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/shared/stack.mjs
  var NodeStack = class {
    constructor() {
      this.members = [];
    }
    add(node) {
      addUniqueItem(this.members, node);
      node.scheduleRender();
    }
    remove(node) {
      removeItem(this.members, node);
      if (node === this.prevLead) {
        this.prevLead = void 0;
      }
      if (node === this.lead) {
        const prevLead = this.members[this.members.length - 1];
        if (prevLead) {
          this.promote(prevLead);
        }
      }
    }
    relegate(node) {
      const indexOfNode = this.members.findIndex((member) => node === member);
      if (indexOfNode === 0)
        return false;
      let prevLead;
      for (let i = indexOfNode; i >= 0; i--) {
        const member = this.members[i];
        if (member.isPresent !== false) {
          prevLead = member;
          break;
        }
      }
      if (prevLead) {
        this.promote(prevLead);
        return true;
      } else {
        return false;
      }
    }
    promote(node, preserveFollowOpacity) {
      const prevLead = this.lead;
      if (node === prevLead)
        return;
      this.prevLead = prevLead;
      this.lead = node;
      node.show();
      if (prevLead) {
        prevLead.instance && prevLead.scheduleRender();
        node.scheduleRender();
        node.resumeFrom = prevLead;
        if (preserveFollowOpacity) {
          node.resumeFrom.preserveOpacity = true;
        }
        if (prevLead.snapshot) {
          node.snapshot = prevLead.snapshot;
          node.snapshot.latestValues = prevLead.animationValues || prevLead.latestValues;
        }
        if (node.root && node.root.isUpdating) {
          node.isLayoutDirty = true;
        }
        const { crossfade } = node.options;
        if (crossfade === false) {
          prevLead.hide();
        }
      }
    }
    exitAnimationComplete() {
      this.members.forEach((node) => {
        const { options, resumingFrom } = node;
        options.onExitComplete && options.onExitComplete();
        if (resumingFrom) {
          resumingFrom.options.onExitComplete && resumingFrom.options.onExitComplete();
        }
      });
    }
    scheduleRender() {
      this.members.forEach((node) => {
        node.instance && node.scheduleRender(false);
      });
    }
    /**
     * Clear any leads that have been removed this render to prevent them from being
     * used in future animations and to prevent memory leaks
     */
    removeLeadSnapshot() {
      if (this.lead && this.lead.snapshot) {
        this.lead.snapshot = void 0;
      }
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/styles/transform.mjs
  function buildProjectionTransform(delta, treeScale, latestTransform) {
    let transform = "";
    const xTranslate = delta.x.translate / treeScale.x;
    const yTranslate = delta.y.translate / treeScale.y;
    const zTranslate = latestTransform?.z || 0;
    if (xTranslate || yTranslate || zTranslate) {
      transform = `translate3d(${xTranslate}px, ${yTranslate}px, ${zTranslate}px) `;
    }
    if (treeScale.x !== 1 || treeScale.y !== 1) {
      transform += `scale(${1 / treeScale.x}, ${1 / treeScale.y}) `;
    }
    if (latestTransform) {
      const { transformPerspective, rotate: rotate2, rotateX, rotateY, skewX, skewY } = latestTransform;
      if (transformPerspective)
        transform = `perspective(${transformPerspective}px) ${transform}`;
      if (rotate2)
        transform += `rotate(${rotate2}deg) `;
      if (rotateX)
        transform += `rotateX(${rotateX}deg) `;
      if (rotateY)
        transform += `rotateY(${rotateY}deg) `;
      if (skewX)
        transform += `skewX(${skewX}deg) `;
      if (skewY)
        transform += `skewY(${skewY}deg) `;
    }
    const elementScaleX = delta.x.scale * treeScale.x;
    const elementScaleY = delta.y.scale * treeScale.y;
    if (elementScaleX !== 1 || elementScaleY !== 1) {
      transform += `scale(${elementScaleX}, ${elementScaleY})`;
    }
    return transform || "none";
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/node/create-projection-node.mjs
  var metrics = {
    nodes: 0,
    calculatedTargetDeltas: 0,
    calculatedProjections: 0
  };
  var transformAxes = ["", "X", "Y", "Z"];
  var animationTarget = 1e3;
  var id2 = 0;
  function resetDistortingTransform(key, visualElement, values, sharedAnimationValues) {
    const { latestValues } = visualElement;
    if (latestValues[key]) {
      values[key] = latestValues[key];
      visualElement.setStaticValue(key, 0);
      if (sharedAnimationValues) {
        sharedAnimationValues[key] = 0;
      }
    }
  }
  function cancelTreeOptimisedTransformAnimations(projectionNode) {
    projectionNode.hasCheckedOptimisedAppear = true;
    if (projectionNode.root === projectionNode)
      return;
    const { visualElement } = projectionNode.options;
    if (!visualElement)
      return;
    const appearId = getOptimisedAppearId(visualElement);
    if (window.MotionHasOptimisedAnimation(appearId, "transform")) {
      const { layout: layout2, layoutId } = projectionNode.options;
      window.MotionCancelOptimisedAnimation(appearId, "transform", frame, !(layout2 || layoutId));
    }
    const { parent } = projectionNode;
    if (parent && !parent.hasCheckedOptimisedAppear) {
      cancelTreeOptimisedTransformAnimations(parent);
    }
  }
  function createProjectionNode2({ attachResizeListener, defaultParent, measureScroll, checkIsScrollRoot, resetTransform }) {
    return class ProjectionNode {
      constructor(latestValues = {}, parent = defaultParent?.()) {
        this.id = id2++;
        this.animationId = 0;
        this.animationCommitId = 0;
        this.children = /* @__PURE__ */ new Set();
        this.options = {};
        this.isTreeAnimating = false;
        this.isAnimationBlocked = false;
        this.isLayoutDirty = false;
        this.isProjectionDirty = false;
        this.isSharedProjectionDirty = false;
        this.isTransformDirty = false;
        this.updateManuallyBlocked = false;
        this.updateBlockedByResize = false;
        this.isUpdating = false;
        this.isSVG = false;
        this.needsReset = false;
        this.shouldResetTransform = false;
        this.hasCheckedOptimisedAppear = false;
        this.treeScale = { x: 1, y: 1 };
        this.eventHandlers = /* @__PURE__ */ new Map();
        this.hasTreeAnimated = false;
        this.updateScheduled = false;
        this.scheduleUpdate = () => this.update();
        this.projectionUpdateScheduled = false;
        this.checkUpdateFailed = () => {
          if (this.isUpdating) {
            this.isUpdating = false;
            this.clearAllSnapshots();
          }
        };
        this.updateProjection = () => {
          this.projectionUpdateScheduled = false;
          if (statsBuffer.value) {
            metrics.nodes = metrics.calculatedTargetDeltas = metrics.calculatedProjections = 0;
          }
          this.nodes.forEach(propagateDirtyNodes);
          this.nodes.forEach(resolveTargetDelta);
          this.nodes.forEach(calcProjection);
          this.nodes.forEach(cleanDirtyNodes);
          if (statsBuffer.addProjectionMetrics) {
            statsBuffer.addProjectionMetrics(metrics);
          }
        };
        this.resolvedRelativeTargetAt = 0;
        this.hasProjected = false;
        this.isVisible = true;
        this.animationProgress = 0;
        this.sharedNodes = /* @__PURE__ */ new Map();
        this.latestValues = latestValues;
        this.root = parent ? parent.root || parent : this;
        this.path = parent ? [...parent.path, parent] : [];
        this.parent = parent;
        this.depth = parent ? parent.depth + 1 : 0;
        for (let i = 0; i < this.path.length; i++) {
          this.path[i].shouldResetTransform = true;
        }
        if (this.root === this)
          this.nodes = new FlatTree();
      }
      addEventListener(name, handler) {
        if (!this.eventHandlers.has(name)) {
          this.eventHandlers.set(name, new SubscriptionManager());
        }
        return this.eventHandlers.get(name).add(handler);
      }
      notifyListeners(name, ...args) {
        const subscriptionManager = this.eventHandlers.get(name);
        subscriptionManager && subscriptionManager.notify(...args);
      }
      hasListeners(name) {
        return this.eventHandlers.has(name);
      }
      /**
       * Lifecycles
       */
      mount(instance) {
        if (this.instance)
          return;
        this.isSVG = isSVGElement(instance) && !isSVGSVGElement(instance);
        this.instance = instance;
        const { layoutId, layout: layout2, visualElement } = this.options;
        if (visualElement && !visualElement.current) {
          visualElement.mount(instance);
        }
        this.root.nodes.add(this);
        this.parent && this.parent.children.add(this);
        if (this.root.hasTreeAnimated && (layout2 || layoutId)) {
          this.isLayoutDirty = true;
        }
        if (attachResizeListener) {
          let cancelDelay;
          let innerWidth = 0;
          const resizeUnblockUpdate = () => this.root.updateBlockedByResize = false;
          frame.read(() => {
            innerWidth = window.innerWidth;
          });
          attachResizeListener(instance, () => {
            const newInnerWidth = window.innerWidth;
            if (newInnerWidth === innerWidth)
              return;
            innerWidth = newInnerWidth;
            this.root.updateBlockedByResize = true;
            cancelDelay && cancelDelay();
            cancelDelay = delay(resizeUnblockUpdate, 250);
            if (globalProjectionState.hasAnimatedSinceResize) {
              globalProjectionState.hasAnimatedSinceResize = false;
              this.nodes.forEach(finishAnimation);
            }
          });
        }
        if (layoutId) {
          this.root.registerSharedNode(layoutId, this);
        }
        if (this.options.animate !== false && visualElement && (layoutId || layout2)) {
          this.addEventListener("didUpdate", ({ delta, hasLayoutChanged, hasRelativeLayoutChanged, layout: newLayout }) => {
            if (this.isTreeAnimationBlocked()) {
              this.target = void 0;
              this.relativeTarget = void 0;
              return;
            }
            const layoutTransition = this.options.transition || visualElement.getDefaultTransition() || defaultLayoutTransition;
            const { onLayoutAnimationStart, onLayoutAnimationComplete } = visualElement.getProps();
            const hasTargetChanged = !this.targetLayout || !boxEqualsRounded(this.targetLayout, newLayout);
            const hasOnlyRelativeTargetChanged = !hasLayoutChanged && hasRelativeLayoutChanged;
            if (this.options.layoutRoot || this.resumeFrom || hasOnlyRelativeTargetChanged || hasLayoutChanged && (hasTargetChanged || !this.currentAnimation)) {
              if (this.resumeFrom) {
                this.resumingFrom = this.resumeFrom;
                this.resumingFrom.resumingFrom = void 0;
              }
              const animationOptions = {
                ...getValueTransition(layoutTransition, "layout"),
                onPlay: onLayoutAnimationStart,
                onComplete: onLayoutAnimationComplete
              };
              if (visualElement.shouldReduceMotion || this.options.layoutRoot) {
                animationOptions.delay = 0;
                animationOptions.type = false;
              }
              this.startAnimation(animationOptions);
              this.setAnimationOrigin(delta, hasOnlyRelativeTargetChanged);
            } else {
              if (!hasLayoutChanged) {
                finishAnimation(this);
              }
              if (this.isLead() && this.options.onExitComplete) {
                this.options.onExitComplete();
              }
            }
            this.targetLayout = newLayout;
          });
        }
      }
      unmount() {
        this.options.layoutId && this.willUpdate();
        this.root.nodes.remove(this);
        const stack = this.getStack();
        stack && stack.remove(this);
        this.parent && this.parent.children.delete(this);
        this.instance = void 0;
        this.eventHandlers.clear();
        cancelFrame(this.updateProjection);
      }
      // only on the root
      blockUpdate() {
        this.updateManuallyBlocked = true;
      }
      unblockUpdate() {
        this.updateManuallyBlocked = false;
      }
      isUpdateBlocked() {
        return this.updateManuallyBlocked || this.updateBlockedByResize;
      }
      isTreeAnimationBlocked() {
        return this.isAnimationBlocked || this.parent && this.parent.isTreeAnimationBlocked() || false;
      }
      // Note: currently only running on root node
      startUpdate() {
        if (this.isUpdateBlocked())
          return;
        this.isUpdating = true;
        this.nodes && this.nodes.forEach(resetSkewAndRotation);
        this.animationId++;
      }
      getTransformTemplate() {
        const { visualElement } = this.options;
        return visualElement && visualElement.getProps().transformTemplate;
      }
      willUpdate(shouldNotifyListeners = true) {
        this.root.hasTreeAnimated = true;
        if (this.root.isUpdateBlocked()) {
          this.options.onExitComplete && this.options.onExitComplete();
          return;
        }
        if (window.MotionCancelOptimisedAnimation && !this.hasCheckedOptimisedAppear) {
          cancelTreeOptimisedTransformAnimations(this);
        }
        !this.root.isUpdating && this.root.startUpdate();
        if (this.isLayoutDirty)
          return;
        this.isLayoutDirty = true;
        for (let i = 0; i < this.path.length; i++) {
          const node = this.path[i];
          node.shouldResetTransform = true;
          node.updateScroll("snapshot");
          if (node.options.layoutRoot) {
            node.willUpdate(false);
          }
        }
        const { layoutId, layout: layout2 } = this.options;
        if (layoutId === void 0 && !layout2)
          return;
        const transformTemplate = this.getTransformTemplate();
        this.prevTransformTemplateValue = transformTemplate ? transformTemplate(this.latestValues, "") : void 0;
        this.updateSnapshot();
        shouldNotifyListeners && this.notifyListeners("willUpdate");
      }
      update() {
        this.updateScheduled = false;
        const updateWasBlocked = this.isUpdateBlocked();
        if (updateWasBlocked) {
          this.unblockUpdate();
          this.clearAllSnapshots();
          this.nodes.forEach(clearMeasurements);
          return;
        }
        if (this.animationId <= this.animationCommitId) {
          this.nodes.forEach(clearIsLayoutDirty);
          return;
        }
        this.animationCommitId = this.animationId;
        if (!this.isUpdating) {
          this.nodes.forEach(clearIsLayoutDirty);
        } else {
          this.isUpdating = false;
          this.nodes.forEach(resetTransformStyle);
          this.nodes.forEach(updateLayout);
          this.nodes.forEach(notifyLayoutUpdate);
        }
        this.clearAllSnapshots();
        const now2 = time.now();
        frameData.delta = clamp(0, 1e3 / 60, now2 - frameData.timestamp);
        frameData.timestamp = now2;
        frameData.isProcessing = true;
        frameSteps.update.process(frameData);
        frameSteps.preRender.process(frameData);
        frameSteps.render.process(frameData);
        frameData.isProcessing = false;
      }
      didUpdate() {
        if (!this.updateScheduled) {
          this.updateScheduled = true;
          microtask.read(this.scheduleUpdate);
        }
      }
      clearAllSnapshots() {
        this.nodes.forEach(clearSnapshot);
        this.sharedNodes.forEach(removeLeadSnapshots);
      }
      scheduleUpdateProjection() {
        if (!this.projectionUpdateScheduled) {
          this.projectionUpdateScheduled = true;
          frame.preRender(this.updateProjection, false, true);
        }
      }
      scheduleCheckAfterUnmount() {
        frame.postRender(() => {
          if (this.isLayoutDirty) {
            this.root.didUpdate();
          } else {
            this.root.checkUpdateFailed();
          }
        });
      }
      /**
       * Update measurements
       */
      updateSnapshot() {
        if (this.snapshot || !this.instance)
          return;
        this.snapshot = this.measure();
        if (this.snapshot && !calcLength(this.snapshot.measuredBox.x) && !calcLength(this.snapshot.measuredBox.y)) {
          this.snapshot = void 0;
        }
      }
      updateLayout() {
        if (!this.instance)
          return;
        this.updateScroll();
        if (!(this.options.alwaysMeasureLayout && this.isLead()) && !this.isLayoutDirty) {
          return;
        }
        if (this.resumeFrom && !this.resumeFrom.instance) {
          for (let i = 0; i < this.path.length; i++) {
            const node = this.path[i];
            node.updateScroll();
          }
        }
        const prevLayout = this.layout;
        this.layout = this.measure(false);
        this.layoutCorrected = createBox();
        this.isLayoutDirty = false;
        this.projectionDelta = void 0;
        this.notifyListeners("measure", this.layout.layoutBox);
        const { visualElement } = this.options;
        visualElement && visualElement.notify("LayoutMeasure", this.layout.layoutBox, prevLayout ? prevLayout.layoutBox : void 0);
      }
      updateScroll(phase = "measure") {
        let needsMeasurement = Boolean(this.options.layoutScroll && this.instance);
        if (this.scroll && this.scroll.animationId === this.root.animationId && this.scroll.phase === phase) {
          needsMeasurement = false;
        }
        if (needsMeasurement && this.instance) {
          const isRoot = checkIsScrollRoot(this.instance);
          this.scroll = {
            animationId: this.root.animationId,
            phase,
            isRoot,
            offset: measureScroll(this.instance),
            wasRoot: this.scroll ? this.scroll.isRoot : isRoot
          };
        }
      }
      resetTransform() {
        if (!resetTransform)
          return;
        const isResetRequested = this.isLayoutDirty || this.shouldResetTransform || this.options.alwaysMeasureLayout;
        const hasProjection = this.projectionDelta && !isDeltaZero(this.projectionDelta);
        const transformTemplate = this.getTransformTemplate();
        const transformTemplateValue = transformTemplate ? transformTemplate(this.latestValues, "") : void 0;
        const transformTemplateHasChanged = transformTemplateValue !== this.prevTransformTemplateValue;
        if (isResetRequested && this.instance && (hasProjection || hasTransform(this.latestValues) || transformTemplateHasChanged)) {
          resetTransform(this.instance, transformTemplateValue);
          this.shouldResetTransform = false;
          this.scheduleRender();
        }
      }
      measure(removeTransform = true) {
        const pageBox = this.measurePageBox();
        let layoutBox = this.removeElementScroll(pageBox);
        if (removeTransform) {
          layoutBox = this.removeTransform(layoutBox);
        }
        roundBox(layoutBox);
        return {
          animationId: this.root.animationId,
          measuredBox: pageBox,
          layoutBox,
          latestValues: {},
          source: this.id
        };
      }
      measurePageBox() {
        const { visualElement } = this.options;
        if (!visualElement)
          return createBox();
        const box = visualElement.measureViewportBox();
        const wasInScrollRoot = this.scroll?.wasRoot || this.path.some(checkNodeWasScrollRoot);
        if (!wasInScrollRoot) {
          const { scroll } = this.root;
          if (scroll) {
            translateAxis(box.x, scroll.offset.x);
            translateAxis(box.y, scroll.offset.y);
          }
        }
        return box;
      }
      removeElementScroll(box) {
        const boxWithoutScroll = createBox();
        copyBoxInto(boxWithoutScroll, box);
        if (this.scroll?.wasRoot) {
          return boxWithoutScroll;
        }
        for (let i = 0; i < this.path.length; i++) {
          const node = this.path[i];
          const { scroll, options } = node;
          if (node !== this.root && scroll && options.layoutScroll) {
            if (scroll.wasRoot) {
              copyBoxInto(boxWithoutScroll, box);
            }
            translateAxis(boxWithoutScroll.x, scroll.offset.x);
            translateAxis(boxWithoutScroll.y, scroll.offset.y);
          }
        }
        return boxWithoutScroll;
      }
      applyTransform(box, transformOnly = false) {
        const withTransforms = createBox();
        copyBoxInto(withTransforms, box);
        for (let i = 0; i < this.path.length; i++) {
          const node = this.path[i];
          if (!transformOnly && node.options.layoutScroll && node.scroll && node !== node.root) {
            transformBox(withTransforms, {
              x: -node.scroll.offset.x,
              y: -node.scroll.offset.y
            });
          }
          if (!hasTransform(node.latestValues))
            continue;
          transformBox(withTransforms, node.latestValues);
        }
        if (hasTransform(this.latestValues)) {
          transformBox(withTransforms, this.latestValues);
        }
        return withTransforms;
      }
      removeTransform(box) {
        const boxWithoutTransform = createBox();
        copyBoxInto(boxWithoutTransform, box);
        for (let i = 0; i < this.path.length; i++) {
          const node = this.path[i];
          if (!node.instance)
            continue;
          if (!hasTransform(node.latestValues))
            continue;
          hasScale(node.latestValues) && node.updateSnapshot();
          const sourceBox = createBox();
          const nodeBox = node.measurePageBox();
          copyBoxInto(sourceBox, nodeBox);
          removeBoxTransforms(boxWithoutTransform, node.latestValues, node.snapshot ? node.snapshot.layoutBox : void 0, sourceBox);
        }
        if (hasTransform(this.latestValues)) {
          removeBoxTransforms(boxWithoutTransform, this.latestValues);
        }
        return boxWithoutTransform;
      }
      setTargetDelta(delta) {
        this.targetDelta = delta;
        this.root.scheduleUpdateProjection();
        this.isProjectionDirty = true;
      }
      setOptions(options) {
        this.options = {
          ...this.options,
          ...options,
          crossfade: options.crossfade !== void 0 ? options.crossfade : true
        };
      }
      clearMeasurements() {
        this.scroll = void 0;
        this.layout = void 0;
        this.snapshot = void 0;
        this.prevTransformTemplateValue = void 0;
        this.targetDelta = void 0;
        this.target = void 0;
        this.isLayoutDirty = false;
      }
      forceRelativeParentToResolveTarget() {
        if (!this.relativeParent)
          return;
        if (this.relativeParent.resolvedRelativeTargetAt !== frameData.timestamp) {
          this.relativeParent.resolveTargetDelta(true);
        }
      }
      resolveTargetDelta(forceRecalculation = false) {
        const lead = this.getLead();
        this.isProjectionDirty || (this.isProjectionDirty = lead.isProjectionDirty);
        this.isTransformDirty || (this.isTransformDirty = lead.isTransformDirty);
        this.isSharedProjectionDirty || (this.isSharedProjectionDirty = lead.isSharedProjectionDirty);
        const isShared = Boolean(this.resumingFrom) || this !== lead;
        const canSkip = !(forceRecalculation || isShared && this.isSharedProjectionDirty || this.isProjectionDirty || this.parent?.isProjectionDirty || this.attemptToResolveRelativeTarget || this.root.updateBlockedByResize);
        if (canSkip)
          return;
        const { layout: layout2, layoutId } = this.options;
        if (!this.layout || !(layout2 || layoutId))
          return;
        this.resolvedRelativeTargetAt = frameData.timestamp;
        if (!this.targetDelta && !this.relativeTarget) {
          const relativeParent = this.getClosestProjectingParent();
          if (relativeParent && relativeParent.layout && this.animationProgress !== 1) {
            this.relativeParent = relativeParent;
            this.forceRelativeParentToResolveTarget();
            this.relativeTarget = createBox();
            this.relativeTargetOrigin = createBox();
            calcRelativePosition(this.relativeTargetOrigin, this.layout.layoutBox, relativeParent.layout.layoutBox);
            copyBoxInto(this.relativeTarget, this.relativeTargetOrigin);
          } else {
            this.relativeParent = this.relativeTarget = void 0;
          }
        }
        if (!this.relativeTarget && !this.targetDelta)
          return;
        if (!this.target) {
          this.target = createBox();
          this.targetWithTransforms = createBox();
        }
        if (this.relativeTarget && this.relativeTargetOrigin && this.relativeParent && this.relativeParent.target) {
          this.forceRelativeParentToResolveTarget();
          calcRelativeBox(this.target, this.relativeTarget, this.relativeParent.target);
        } else if (this.targetDelta) {
          if (Boolean(this.resumingFrom)) {
            this.target = this.applyTransform(this.layout.layoutBox);
          } else {
            copyBoxInto(this.target, this.layout.layoutBox);
          }
          applyBoxDelta(this.target, this.targetDelta);
        } else {
          copyBoxInto(this.target, this.layout.layoutBox);
        }
        if (this.attemptToResolveRelativeTarget) {
          this.attemptToResolveRelativeTarget = false;
          const relativeParent = this.getClosestProjectingParent();
          if (relativeParent && Boolean(relativeParent.resumingFrom) === Boolean(this.resumingFrom) && !relativeParent.options.layoutScroll && relativeParent.target && this.animationProgress !== 1) {
            this.relativeParent = relativeParent;
            this.forceRelativeParentToResolveTarget();
            this.relativeTarget = createBox();
            this.relativeTargetOrigin = createBox();
            calcRelativePosition(this.relativeTargetOrigin, this.target, relativeParent.target);
            copyBoxInto(this.relativeTarget, this.relativeTargetOrigin);
          } else {
            this.relativeParent = this.relativeTarget = void 0;
          }
        }
        if (statsBuffer.value) {
          metrics.calculatedTargetDeltas++;
        }
      }
      getClosestProjectingParent() {
        if (!this.parent || hasScale(this.parent.latestValues) || has2DTranslate(this.parent.latestValues)) {
          return void 0;
        }
        if (this.parent.isProjecting()) {
          return this.parent;
        } else {
          return this.parent.getClosestProjectingParent();
        }
      }
      isProjecting() {
        return Boolean((this.relativeTarget || this.targetDelta || this.options.layoutRoot) && this.layout);
      }
      calcProjection() {
        const lead = this.getLead();
        const isShared = Boolean(this.resumingFrom) || this !== lead;
        let canSkip = true;
        if (this.isProjectionDirty || this.parent?.isProjectionDirty) {
          canSkip = false;
        }
        if (isShared && (this.isSharedProjectionDirty || this.isTransformDirty)) {
          canSkip = false;
        }
        if (this.resolvedRelativeTargetAt === frameData.timestamp) {
          canSkip = false;
        }
        if (canSkip)
          return;
        const { layout: layout2, layoutId } = this.options;
        this.isTreeAnimating = Boolean(this.parent && this.parent.isTreeAnimating || this.currentAnimation || this.pendingAnimation);
        if (!this.isTreeAnimating) {
          this.targetDelta = this.relativeTarget = void 0;
        }
        if (!this.layout || !(layout2 || layoutId))
          return;
        copyBoxInto(this.layoutCorrected, this.layout.layoutBox);
        const prevTreeScaleX = this.treeScale.x;
        const prevTreeScaleY = this.treeScale.y;
        applyTreeDeltas(this.layoutCorrected, this.treeScale, this.path, isShared);
        if (lead.layout && !lead.target && (this.treeScale.x !== 1 || this.treeScale.y !== 1)) {
          lead.target = lead.layout.layoutBox;
          lead.targetWithTransforms = createBox();
        }
        const { target } = lead;
        if (!target) {
          if (this.prevProjectionDelta) {
            this.createProjectionDeltas();
            this.scheduleRender();
          }
          return;
        }
        if (!this.projectionDelta || !this.prevProjectionDelta) {
          this.createProjectionDeltas();
        } else {
          copyAxisDeltaInto(this.prevProjectionDelta.x, this.projectionDelta.x);
          copyAxisDeltaInto(this.prevProjectionDelta.y, this.projectionDelta.y);
        }
        calcBoxDelta(this.projectionDelta, this.layoutCorrected, target, this.latestValues);
        if (this.treeScale.x !== prevTreeScaleX || this.treeScale.y !== prevTreeScaleY || !axisDeltaEquals(this.projectionDelta.x, this.prevProjectionDelta.x) || !axisDeltaEquals(this.projectionDelta.y, this.prevProjectionDelta.y)) {
          this.hasProjected = true;
          this.scheduleRender();
          this.notifyListeners("projectionUpdate", target);
        }
        if (statsBuffer.value) {
          metrics.calculatedProjections++;
        }
      }
      hide() {
        this.isVisible = false;
      }
      show() {
        this.isVisible = true;
      }
      scheduleRender(notifyAll = true) {
        this.options.visualElement?.scheduleRender();
        if (notifyAll) {
          const stack = this.getStack();
          stack && stack.scheduleRender();
        }
        if (this.resumingFrom && !this.resumingFrom.instance) {
          this.resumingFrom = void 0;
        }
      }
      createProjectionDeltas() {
        this.prevProjectionDelta = createDelta();
        this.projectionDelta = createDelta();
        this.projectionDeltaWithTransform = createDelta();
      }
      setAnimationOrigin(delta, hasOnlyRelativeTargetChanged = false) {
        const snapshot = this.snapshot;
        const snapshotLatestValues = snapshot ? snapshot.latestValues : {};
        const mixedValues = { ...this.latestValues };
        const targetDelta = createDelta();
        if (!this.relativeParent || !this.relativeParent.options.layoutRoot) {
          this.relativeTarget = this.relativeTargetOrigin = void 0;
        }
        this.attemptToResolveRelativeTarget = !hasOnlyRelativeTargetChanged;
        const relativeLayout = createBox();
        const snapshotSource = snapshot ? snapshot.source : void 0;
        const layoutSource = this.layout ? this.layout.source : void 0;
        const isSharedLayoutAnimation = snapshotSource !== layoutSource;
        const stack = this.getStack();
        const isOnlyMember = !stack || stack.members.length <= 1;
        const shouldCrossfadeOpacity = Boolean(isSharedLayoutAnimation && !isOnlyMember && this.options.crossfade === true && !this.path.some(hasOpacityCrossfade));
        this.animationProgress = 0;
        let prevRelativeTarget;
        this.mixTargetDelta = (latest) => {
          const progress2 = latest / 1e3;
          mixAxisDelta(targetDelta.x, delta.x, progress2);
          mixAxisDelta(targetDelta.y, delta.y, progress2);
          this.setTargetDelta(targetDelta);
          if (this.relativeTarget && this.relativeTargetOrigin && this.layout && this.relativeParent && this.relativeParent.layout) {
            calcRelativePosition(relativeLayout, this.layout.layoutBox, this.relativeParent.layout.layoutBox);
            mixBox(this.relativeTarget, this.relativeTargetOrigin, relativeLayout, progress2);
            if (prevRelativeTarget && boxEquals(this.relativeTarget, prevRelativeTarget)) {
              this.isProjectionDirty = false;
            }
            if (!prevRelativeTarget)
              prevRelativeTarget = createBox();
            copyBoxInto(prevRelativeTarget, this.relativeTarget);
          }
          if (isSharedLayoutAnimation) {
            this.animationValues = mixedValues;
            mixValues(mixedValues, snapshotLatestValues, this.latestValues, progress2, shouldCrossfadeOpacity, isOnlyMember);
          }
          this.root.scheduleUpdateProjection();
          this.scheduleRender();
          this.animationProgress = progress2;
        };
        this.mixTargetDelta(this.options.layoutRoot ? 1e3 : 0);
      }
      startAnimation(options) {
        this.notifyListeners("animationStart");
        this.currentAnimation?.stop();
        this.resumingFrom?.currentAnimation?.stop();
        if (this.pendingAnimation) {
          cancelFrame(this.pendingAnimation);
          this.pendingAnimation = void 0;
        }
        this.pendingAnimation = frame.update(() => {
          globalProjectionState.hasAnimatedSinceResize = true;
          activeAnimations.layout++;
          this.motionValue || (this.motionValue = motionValue(0));
          this.currentAnimation = animateSingleValue(this.motionValue, [0, 1e3], {
            ...options,
            velocity: 0,
            isSync: true,
            onUpdate: (latest) => {
              this.mixTargetDelta(latest);
              options.onUpdate && options.onUpdate(latest);
            },
            onStop: () => {
              activeAnimations.layout--;
            },
            onComplete: () => {
              activeAnimations.layout--;
              options.onComplete && options.onComplete();
              this.completeAnimation();
            }
          });
          if (this.resumingFrom) {
            this.resumingFrom.currentAnimation = this.currentAnimation;
          }
          this.pendingAnimation = void 0;
        });
      }
      completeAnimation() {
        if (this.resumingFrom) {
          this.resumingFrom.currentAnimation = void 0;
          this.resumingFrom.preserveOpacity = void 0;
        }
        const stack = this.getStack();
        stack && stack.exitAnimationComplete();
        this.resumingFrom = this.currentAnimation = this.animationValues = void 0;
        this.notifyListeners("animationComplete");
      }
      finishAnimation() {
        if (this.currentAnimation) {
          this.mixTargetDelta && this.mixTargetDelta(animationTarget);
          this.currentAnimation.stop();
        }
        this.completeAnimation();
      }
      applyTransformsToTarget() {
        const lead = this.getLead();
        let { targetWithTransforms, target, layout: layout2, latestValues } = lead;
        if (!targetWithTransforms || !target || !layout2)
          return;
        if (this !== lead && this.layout && layout2 && shouldAnimatePositionOnly(this.options.animationType, this.layout.layoutBox, layout2.layoutBox)) {
          target = this.target || createBox();
          const xLength = calcLength(this.layout.layoutBox.x);
          target.x.min = lead.target.x.min;
          target.x.max = target.x.min + xLength;
          const yLength = calcLength(this.layout.layoutBox.y);
          target.y.min = lead.target.y.min;
          target.y.max = target.y.min + yLength;
        }
        copyBoxInto(targetWithTransforms, target);
        transformBox(targetWithTransforms, latestValues);
        calcBoxDelta(this.projectionDeltaWithTransform, this.layoutCorrected, targetWithTransforms, latestValues);
      }
      registerSharedNode(layoutId, node) {
        if (!this.sharedNodes.has(layoutId)) {
          this.sharedNodes.set(layoutId, new NodeStack());
        }
        const stack = this.sharedNodes.get(layoutId);
        stack.add(node);
        const config = node.options.initialPromotionConfig;
        node.promote({
          transition: config ? config.transition : void 0,
          preserveFollowOpacity: config && config.shouldPreserveFollowOpacity ? config.shouldPreserveFollowOpacity(node) : void 0
        });
      }
      isLead() {
        const stack = this.getStack();
        return stack ? stack.lead === this : true;
      }
      getLead() {
        const { layoutId } = this.options;
        return layoutId ? this.getStack()?.lead || this : this;
      }
      getPrevLead() {
        const { layoutId } = this.options;
        return layoutId ? this.getStack()?.prevLead : void 0;
      }
      getStack() {
        const { layoutId } = this.options;
        if (layoutId)
          return this.root.sharedNodes.get(layoutId);
      }
      promote({ needsReset, transition: transition2, preserveFollowOpacity } = {}) {
        const stack = this.getStack();
        if (stack)
          stack.promote(this, preserveFollowOpacity);
        if (needsReset) {
          this.projectionDelta = void 0;
          this.needsReset = true;
        }
        if (transition2)
          this.setOptions({ transition: transition2 });
      }
      relegate() {
        const stack = this.getStack();
        if (stack) {
          return stack.relegate(this);
        } else {
          return false;
        }
      }
      resetSkewAndRotation() {
        const { visualElement } = this.options;
        if (!visualElement)
          return;
        let hasDistortingTransform = false;
        const { latestValues } = visualElement;
        if (latestValues.z || latestValues.rotate || latestValues.rotateX || latestValues.rotateY || latestValues.rotateZ || latestValues.skewX || latestValues.skewY) {
          hasDistortingTransform = true;
        }
        if (!hasDistortingTransform)
          return;
        const resetValues = {};
        if (latestValues.z) {
          resetDistortingTransform("z", visualElement, resetValues, this.animationValues);
        }
        for (let i = 0; i < transformAxes.length; i++) {
          resetDistortingTransform(`rotate${transformAxes[i]}`, visualElement, resetValues, this.animationValues);
          resetDistortingTransform(`skew${transformAxes[i]}`, visualElement, resetValues, this.animationValues);
        }
        visualElement.render();
        for (const key in resetValues) {
          visualElement.setStaticValue(key, resetValues[key]);
          if (this.animationValues) {
            this.animationValues[key] = resetValues[key];
          }
        }
        visualElement.scheduleRender();
      }
      applyProjectionStyles(targetStyle, styleProp) {
        if (!this.instance || this.isSVG)
          return;
        if (!this.isVisible) {
          targetStyle.visibility = "hidden";
          return;
        }
        const transformTemplate = this.getTransformTemplate();
        if (this.needsReset) {
          this.needsReset = false;
          targetStyle.visibility = "";
          targetStyle.opacity = "";
          targetStyle.pointerEvents = resolveMotionValue(styleProp?.pointerEvents) || "";
          targetStyle.transform = transformTemplate ? transformTemplate(this.latestValues, "") : "none";
          return;
        }
        const lead = this.getLead();
        if (!this.projectionDelta || !this.layout || !lead.target) {
          if (this.options.layoutId) {
            targetStyle.opacity = this.latestValues.opacity !== void 0 ? this.latestValues.opacity : 1;
            targetStyle.pointerEvents = resolveMotionValue(styleProp?.pointerEvents) || "";
          }
          if (this.hasProjected && !hasTransform(this.latestValues)) {
            targetStyle.transform = transformTemplate ? transformTemplate({}, "") : "none";
            this.hasProjected = false;
          }
          return;
        }
        targetStyle.visibility = "";
        const valuesToRender = lead.animationValues || lead.latestValues;
        this.applyTransformsToTarget();
        let transform = buildProjectionTransform(this.projectionDeltaWithTransform, this.treeScale, valuesToRender);
        if (transformTemplate) {
          transform = transformTemplate(valuesToRender, transform);
        }
        targetStyle.transform = transform;
        const { x, y } = this.projectionDelta;
        targetStyle.transformOrigin = `${x.origin * 100}% ${y.origin * 100}% 0`;
        if (lead.animationValues) {
          targetStyle.opacity = lead === this ? valuesToRender.opacity ?? this.latestValues.opacity ?? 1 : this.preserveOpacity ? this.latestValues.opacity : valuesToRender.opacityExit;
        } else {
          targetStyle.opacity = lead === this ? valuesToRender.opacity !== void 0 ? valuesToRender.opacity : "" : valuesToRender.opacityExit !== void 0 ? valuesToRender.opacityExit : 0;
        }
        for (const key in scaleCorrectors) {
          if (valuesToRender[key] === void 0)
            continue;
          const { correct, applyTo, isCSSVariable } = scaleCorrectors[key];
          const corrected = transform === "none" ? valuesToRender[key] : correct(valuesToRender[key], lead);
          if (applyTo) {
            const num = applyTo.length;
            for (let i = 0; i < num; i++) {
              targetStyle[applyTo[i]] = corrected;
            }
          } else {
            if (isCSSVariable) {
              this.options.visualElement.renderState.vars[key] = corrected;
            } else {
              targetStyle[key] = corrected;
            }
          }
        }
        if (this.options.layoutId) {
          targetStyle.pointerEvents = lead === this ? resolveMotionValue(styleProp?.pointerEvents) || "" : "none";
        }
      }
      clearSnapshot() {
        this.resumeFrom = this.snapshot = void 0;
      }
      // Only run on root
      resetTree() {
        this.root.nodes.forEach((node) => node.currentAnimation?.stop());
        this.root.nodes.forEach(clearMeasurements);
        this.root.sharedNodes.clear();
      }
    };
  }
  function updateLayout(node) {
    node.updateLayout();
  }
  function notifyLayoutUpdate(node) {
    const snapshot = node.resumeFrom?.snapshot || node.snapshot;
    if (node.isLead() && node.layout && snapshot && node.hasListeners("didUpdate")) {
      const { layoutBox: layout2, measuredBox: measuredLayout } = node.layout;
      const { animationType } = node.options;
      const isShared = snapshot.source !== node.layout.source;
      if (animationType === "size") {
        eachAxis((axis) => {
          const axisSnapshot = isShared ? snapshot.measuredBox[axis] : snapshot.layoutBox[axis];
          const length = calcLength(axisSnapshot);
          axisSnapshot.min = layout2[axis].min;
          axisSnapshot.max = axisSnapshot.min + length;
        });
      } else if (shouldAnimatePositionOnly(animationType, snapshot.layoutBox, layout2)) {
        eachAxis((axis) => {
          const axisSnapshot = isShared ? snapshot.measuredBox[axis] : snapshot.layoutBox[axis];
          const length = calcLength(layout2[axis]);
          axisSnapshot.max = axisSnapshot.min + length;
          if (node.relativeTarget && !node.currentAnimation) {
            node.isProjectionDirty = true;
            node.relativeTarget[axis].max = node.relativeTarget[axis].min + length;
          }
        });
      }
      const layoutDelta = createDelta();
      calcBoxDelta(layoutDelta, layout2, snapshot.layoutBox);
      const visualDelta = createDelta();
      if (isShared) {
        calcBoxDelta(visualDelta, node.applyTransform(measuredLayout, true), snapshot.measuredBox);
      } else {
        calcBoxDelta(visualDelta, layout2, snapshot.layoutBox);
      }
      const hasLayoutChanged = !isDeltaZero(layoutDelta);
      let hasRelativeLayoutChanged = false;
      if (!node.resumeFrom) {
        const relativeParent = node.getClosestProjectingParent();
        if (relativeParent && !relativeParent.resumeFrom) {
          const { snapshot: parentSnapshot, layout: parentLayout } = relativeParent;
          if (parentSnapshot && parentLayout) {
            const relativeSnapshot = createBox();
            calcRelativePosition(relativeSnapshot, snapshot.layoutBox, parentSnapshot.layoutBox);
            const relativeLayout = createBox();
            calcRelativePosition(relativeLayout, layout2, parentLayout.layoutBox);
            if (!boxEqualsRounded(relativeSnapshot, relativeLayout)) {
              hasRelativeLayoutChanged = true;
            }
            if (relativeParent.options.layoutRoot) {
              node.relativeTarget = relativeLayout;
              node.relativeTargetOrigin = relativeSnapshot;
              node.relativeParent = relativeParent;
            }
          }
        }
      }
      node.notifyListeners("didUpdate", {
        layout: layout2,
        snapshot,
        delta: visualDelta,
        layoutDelta,
        hasLayoutChanged,
        hasRelativeLayoutChanged
      });
    } else if (node.isLead()) {
      const { onExitComplete } = node.options;
      onExitComplete && onExitComplete();
    }
    node.options.transition = void 0;
  }
  function propagateDirtyNodes(node) {
    if (statsBuffer.value) {
      metrics.nodes++;
    }
    if (!node.parent)
      return;
    if (!node.isProjecting()) {
      node.isProjectionDirty = node.parent.isProjectionDirty;
    }
    node.isSharedProjectionDirty || (node.isSharedProjectionDirty = Boolean(node.isProjectionDirty || node.parent.isProjectionDirty || node.parent.isSharedProjectionDirty));
    node.isTransformDirty || (node.isTransformDirty = node.parent.isTransformDirty);
  }
  function cleanDirtyNodes(node) {
    node.isProjectionDirty = node.isSharedProjectionDirty = node.isTransformDirty = false;
  }
  function clearSnapshot(node) {
    node.clearSnapshot();
  }
  function clearMeasurements(node) {
    node.clearMeasurements();
  }
  function clearIsLayoutDirty(node) {
    node.isLayoutDirty = false;
  }
  function resetTransformStyle(node) {
    const { visualElement } = node.options;
    if (visualElement && visualElement.getProps().onBeforeLayoutMeasure) {
      visualElement.notify("BeforeLayoutMeasure");
    }
    node.resetTransform();
  }
  function finishAnimation(node) {
    node.finishAnimation();
    node.targetDelta = node.relativeTarget = node.target = void 0;
    node.isProjectionDirty = true;
  }
  function resolveTargetDelta(node) {
    node.resolveTargetDelta();
  }
  function calcProjection(node) {
    node.calcProjection();
  }
  function resetSkewAndRotation(node) {
    node.resetSkewAndRotation();
  }
  function removeLeadSnapshots(stack) {
    stack.removeLeadSnapshot();
  }
  function mixAxisDelta(output, delta, p) {
    output.translate = mixNumber(delta.translate, 0, p);
    output.scale = mixNumber(delta.scale, 1, p);
    output.origin = delta.origin;
    output.originPoint = delta.originPoint;
  }
  function mixAxis(output, from, to, p) {
    output.min = mixNumber(from.min, to.min, p);
    output.max = mixNumber(from.max, to.max, p);
  }
  function mixBox(output, from, to, p) {
    mixAxis(output.x, from.x, to.x, p);
    mixAxis(output.y, from.y, to.y, p);
  }
  function hasOpacityCrossfade(node) {
    return node.animationValues && node.animationValues.opacityExit !== void 0;
  }
  var defaultLayoutTransition = {
    duration: 0.45,
    ease: [0.4, 0, 0.1, 1]
  };
  var userAgentContains = (string) => typeof navigator !== "undefined" && navigator.userAgent && navigator.userAgent.toLowerCase().includes(string);
  var roundPoint = userAgentContains("applewebkit/") && !userAgentContains("chrome/") ? Math.round : noop2;
  function roundAxis(axis) {
    axis.min = roundPoint(axis.min);
    axis.max = roundPoint(axis.max);
  }
  function roundBox(box) {
    roundAxis(box.x);
    roundAxis(box.y);
  }
  function shouldAnimatePositionOnly(animationType, snapshot, layout2) {
    return animationType === "position" || animationType === "preserve-aspect" && !isNear(aspectRatio(snapshot), aspectRatio(layout2), 0.2);
  }
  function checkNodeWasScrollRoot(node) {
    return node !== node.root && node.scroll?.wasRoot;
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/node/DocumentProjectionNode.mjs
  var DocumentProjectionNode = createProjectionNode2({
    attachResizeListener: (ref, notify) => addDomEvent(ref, "resize", notify),
    measureScroll: () => ({
      x: document.documentElement.scrollLeft || document.body.scrollLeft,
      y: document.documentElement.scrollTop || document.body.scrollTop
    }),
    checkIsScrollRoot: () => true
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/projection/node/HTMLProjectionNode.mjs
  var rootProjectionNode = {
    current: void 0
  };
  var HTMLProjectionNode = createProjectionNode2({
    measureScroll: (instance) => ({
      x: instance.scrollLeft,
      y: instance.scrollTop
    }),
    defaultParent: () => {
      if (!rootProjectionNode.current) {
        const documentNode = new DocumentProjectionNode({});
        documentNode.mount(window);
        documentNode.setOptions({ layoutScroll: true });
        rootProjectionNode.current = documentNode;
      }
      return rootProjectionNode.current;
    },
    resetTransform: (instance, value) => {
      instance.style.transform = value !== void 0 ? value : "none";
    },
    checkIsScrollRoot: (instance) => Boolean(window.getComputedStyle(instance).position === "fixed")
  });

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/drag.mjs
  var drag = {
    pan: {
      Feature: PanGesture
    },
    drag: {
      Feature: DragGesture,
      ProjectionNode: HTMLProjectionNode,
      MeasureLayout
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/hover.mjs
  function handleHoverEvent(node, event, lifecycle) {
    const { props } = node;
    if (node.animationState && props.whileHover) {
      node.animationState.setActive("whileHover", lifecycle === "Start");
    }
    const eventName = "onHover" + lifecycle;
    const callback = props[eventName];
    if (callback) {
      frame.postRender(() => callback(event, extractEventInfo(event)));
    }
  }
  var HoverGesture = class extends Feature {
    mount() {
      const { current } = this.node;
      if (!current)
        return;
      this.unmount = hover(current, (_element, startEvent) => {
        handleHoverEvent(this.node, startEvent, "Start");
        return (endEvent) => handleHoverEvent(this.node, endEvent, "End");
      });
    }
    unmount() {
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/focus.mjs
  var FocusGesture = class extends Feature {
    constructor() {
      super(...arguments);
      this.isActive = false;
    }
    onFocus() {
      let isFocusVisible = false;
      try {
        isFocusVisible = this.node.current.matches(":focus-visible");
      } catch (e) {
        isFocusVisible = true;
      }
      if (!isFocusVisible || !this.node.animationState)
        return;
      this.node.animationState.setActive("whileFocus", true);
      this.isActive = true;
    }
    onBlur() {
      if (!this.isActive || !this.node.animationState)
        return;
      this.node.animationState.setActive("whileFocus", false);
      this.isActive = false;
    }
    mount() {
      this.unmount = pipe(addDomEvent(this.node.current, "focus", () => this.onFocus()), addDomEvent(this.node.current, "blur", () => this.onBlur()));
    }
    unmount() {
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/gestures/press.mjs
  function handlePressEvent(node, event, lifecycle) {
    const { props } = node;
    if (node.current instanceof HTMLButtonElement && node.current.disabled) {
      return;
    }
    if (node.animationState && props.whileTap) {
      node.animationState.setActive("whileTap", lifecycle === "Start");
    }
    const eventName = "onTap" + (lifecycle === "End" ? "" : lifecycle);
    const callback = props[eventName];
    if (callback) {
      frame.postRender(() => callback(event, extractEventInfo(event)));
    }
  }
  var PressGesture = class extends Feature {
    mount() {
      const { current } = this.node;
      if (!current)
        return;
      this.unmount = press(current, (_element, startEvent) => {
        handlePressEvent(this.node, startEvent, "Start");
        return (endEvent, { success }) => handlePressEvent(this.node, endEvent, success ? "End" : "Cancel");
      }, { useGlobalTarget: this.node.props.globalTapTarget });
    }
    unmount() {
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/viewport/observers.mjs
  var observerCallbacks = /* @__PURE__ */ new WeakMap();
  var observers = /* @__PURE__ */ new WeakMap();
  var fireObserverCallback = (entry) => {
    const callback = observerCallbacks.get(entry.target);
    callback && callback(entry);
  };
  var fireAllObserverCallbacks = (entries) => {
    entries.forEach(fireObserverCallback);
  };
  function initIntersectionObserver({ root, ...options }) {
    const lookupRoot = root || document;
    if (!observers.has(lookupRoot)) {
      observers.set(lookupRoot, {});
    }
    const rootObservers = observers.get(lookupRoot);
    const key = JSON.stringify(options);
    if (!rootObservers[key]) {
      rootObservers[key] = new IntersectionObserver(fireAllObserverCallbacks, { root, ...options });
    }
    return rootObservers[key];
  }
  function observeIntersection(element, options, callback) {
    const rootInteresectionObserver = initIntersectionObserver(options);
    observerCallbacks.set(element, callback);
    rootInteresectionObserver.observe(element);
    return () => {
      observerCallbacks.delete(element);
      rootInteresectionObserver.unobserve(element);
    };
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/viewport/index.mjs
  var thresholdNames = {
    some: 0,
    all: 1
  };
  var InViewFeature = class extends Feature {
    constructor() {
      super(...arguments);
      this.hasEnteredView = false;
      this.isInView = false;
    }
    startObserver() {
      this.unmount();
      const { viewport = {} } = this.node.getProps();
      const { root, margin: rootMargin, amount = "some", once } = viewport;
      const options = {
        root: root ? root.current : void 0,
        rootMargin,
        threshold: typeof amount === "number" ? amount : thresholdNames[amount]
      };
      const onIntersectionUpdate = (entry) => {
        const { isIntersecting } = entry;
        if (this.isInView === isIntersecting)
          return;
        this.isInView = isIntersecting;
        if (once && !isIntersecting && this.hasEnteredView) {
          return;
        } else if (isIntersecting) {
          this.hasEnteredView = true;
        }
        if (this.node.animationState) {
          this.node.animationState.setActive("whileInView", isIntersecting);
        }
        const { onViewportEnter, onViewportLeave } = this.node.getProps();
        const callback = isIntersecting ? onViewportEnter : onViewportLeave;
        callback && callback(entry);
      };
      return observeIntersection(this.node.current, options, onIntersectionUpdate);
    }
    mount() {
      this.startObserver();
    }
    update() {
      if (typeof IntersectionObserver === "undefined")
        return;
      const { props, prevProps } = this.node;
      const hasOptionsChanged = ["amount", "margin", "root"].some(hasViewportOptionChanged(props, prevProps));
      if (hasOptionsChanged) {
        this.startObserver();
      }
    }
    unmount() {
    }
  };
  function hasViewportOptionChanged({ viewport = {} }, { viewport: prevViewport = {} } = {}) {
    return (name) => viewport[name] !== prevViewport[name];
  }

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/gestures.mjs
  var gestureAnimations = {
    inView: {
      Feature: InViewFeature
    },
    tap: {
      Feature: PressGesture
    },
    focus: {
      Feature: FocusGesture
    },
    hover: {
      Feature: HoverGesture
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/motion/features/layout.mjs
  var layout = {
    layout: {
      ProjectionNode: HTMLProjectionNode,
      MeasureLayout
    }
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/components/motion/feature-bundle.mjs
  var featureBundle = {
    ...animations,
    ...gestureAnimations,
    ...drag,
    ...layout
  };

  // node_modules/.pnpm/framer-motion@12.23.24_@emotion+is-prop-valid@1.3.1_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/framer-motion/dist/es/render/components/motion/proxy.mjs
  var motion = /* @__PURE__ */ createMotionProxy(featureBundle, createDomVisualElement);

  // packages/referral-rewards/src/view.tsx
  var import_react51 = __toESM(require_react(), 1);

  // packages/shared/src/components/social-share/index.tsx
  var import_jsx_runtime36 = __toESM(require_jsx_runtime(), 1);
  function getShareUrl(platform, url, message) {
    const encodedUrl = encodeURIComponent(url);
    const encodedMessage = encodeURIComponent(message || "Check this out!");
    switch (platform) {
      case "whatsapp":
        return `https://api.whatsapp.com/send/?text=${encodedMessage}%20${encodedUrl}&type=custom_url&app_absent=0`;
      case "facebook":
        return `https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}`;
      case "x":
        return `https://x.com/intent/tweet?text=${encodedMessage}&url=${encodedUrl}`;
      case "email":
        return `mailto:?subject=${encodedMessage}&body=${encodedMessage}%0A%0A${encodedUrl}`;
      case "linkedin":
        return `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`;
      case "pinterest":
        return `https://pinterest.com/pin/create/button/?url=${encodedUrl}&description=${encodedMessage}`;
      default:
        return url;
    }
  }
  var WhatsAppIcon = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" }) });
  var FacebookIcon = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" }) });
  var XIcon2 = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M4 4l11.733 16h4.267l-11.733 -16z" }),
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772" })
  ] });
  var EmailIcon = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("rect", { width: "20", height: "16", x: "2", y: "4", rx: "2" }),
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "m2 7 8.97 5.7a1.94 1.94 0 0 0 2.06 0L22 7" })
  ] });
  var LinkedInIcon = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" }),
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("rect", { width: "4", height: "12", x: "2", y: "9" }),
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("circle", { cx: "4", cy: "4", r: "2" })
  ] });
  var PinterestIcon = () => /* @__PURE__ */ (0, import_jsx_runtime36.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("line", { x1: "12", x2: "12", y1: "17", y2: "22" }),
    /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("path", { d: "M12 2C6.5 2 2 6.5 2 12c0 4.4 2.9 8.2 7 9.5-.1-.9-.2-2.2 0-3.1.2-.8 1.2-5.2 1.2-5.2s-.3-.6-.3-1.5c0-1.4.8-2.5 1.8-2.5.9 0 1.3.6 1.3 1.4 0 .9-.6 2.2-.9 3.4-.2 1 .5 1.8 1.5 1.8 1.8 0 3.2-1.9 3.2-4.6 0-2.4-1.7-4.1-4.2-4.1-2.9 0-4.6 2.2-4.6 4.4 0 .9.3 1.8.7 2.3a.3.3 0 0 1 .1.3c-.1.3-.2 1-.2 1.1-.1.4-.3.5-.7.3-1.3-.6-2.1-2.5-2.1-4 0-3.2 2.3-6.1 6.7-6.1 3.5 0 6.3 2.5 6.3 5.9 0 3.5-2.2 6.3-5.3 6.3-1 0-2-.5-2.3-1.1l-.6 2.4c-.2.9-.8 2-1.2 2.7 1 .3 2 .5 3 .5 5.5 0 10-4.5 10-10S17.5 2 12 2z" })
  ] });
  var iconMap = {
    whatsapp: WhatsAppIcon,
    facebook: FacebookIcon,
    x: XIcon2,
    email: EmailIcon,
    linkedin: LinkedInIcon,
    pinterest: PinterestIcon
  };
  var SocialShareButton = ({
    platform,
    url,
    message,
    onClick,
    className
  }) => {
    const Icon2 = iconMap[platform];
    const shareUrl = getShareUrl(platform, url, message);
    const handleClick = () => {
      if (onClick) {
        onClick();
      }
      window.open(shareUrl, "_blank", "noopener,noreferrer,width=600,height=600");
    };
    return /* @__PURE__ */ (0, import_jsx_runtime36.jsx)(
      "button",
      {
        type: "button",
        className: clsx_default("leat-social-share-button", `leat-social-share-button--${platform}`, className),
        onClick: handleClick,
        "aria-label": `Share on ${platform}`,
        title: `Share on ${platform}`,
        children: /* @__PURE__ */ (0, import_jsx_runtime36.jsx)(Icon2, {})
      }
    );
  };
  var SocialShareGrid = ({
    url,
    message,
    platforms = ["whatsapp", "facebook", "x", "email", "linkedin", "pinterest"],
    onShare,
    className
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime36.jsx)("div", { className: clsx_default("leat-social-share-grid", className), children: platforms.map((platform) => /* @__PURE__ */ (0, import_jsx_runtime36.jsx)(
      SocialShareButton,
      {
        platform,
        url,
        message,
        onClick: () => onShare?.(platform)
      },
      platform
    )) });
  };

  // packages/block-components/src/referral/referral-link.ts
  function buildReferralLink(homeUrl, referralCode) {
    const code = referralCode || "";
    return {
      referralCode: code,
      referralUrl: homeUrl ? `${homeUrl}?ref=${code}` : ""
    };
  }
  function resolveReferralLink(contact) {
    const config = window.leatReferralConfig;
    if (config) {
      return buildReferralLink(config.homeUrl, config.referralCode);
    }
    const code = contact?.attributes?.referral_code;
    if (typeof code === "string" && code) {
      return buildReferralLink(window.leat?.home_url?.replace(/\/$/, ""), code);
    }
    return null;
  }

  // packages/referral-rewards/src/view.tsx
  var import_jsx_runtime37 = __toESM(require_jsx_runtime(), 1);
  var StarIcon = () => /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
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
      children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("path", { d: "M19.2083 3.825C19.2814 3.67743 19.3942 3.55322 19.5341 3.46638C19.674 3.37953 19.8353 3.33351 20 3.33351C20.1647 3.33351 20.326 3.37953 20.4659 3.46638C20.6058 3.55322 20.7186 3.67743 20.7917 3.825L24.6417 11.6233C24.8953 12.1366 25.2697 12.5807 25.7327 12.9174C26.1957 13.2542 26.7335 13.4735 27.3 13.5567L35.91 14.8167C36.0731 14.8403 36.2264 14.9091 36.3525 15.0153C36.4786 15.1215 36.5724 15.2609 36.6234 15.4177C36.6743 15.5744 36.6805 15.7423 36.641 15.9024C36.6015 16.0624 36.518 16.2083 36.4 16.3233L30.1733 22.3867C29.7627 22.7868 29.4555 23.2808 29.2781 23.826C29.1007 24.3713 29.0584 24.9515 29.155 25.5167L30.625 34.0833C30.6538 34.2464 30.6362 34.4143 30.5742 34.5678C30.5121 34.7213 30.4082 34.8543 30.2742 34.9517C30.1403 35.049 29.9816 35.1067 29.8164 35.1182C29.6513 35.1297 29.4862 35.0945 29.34 35.0167L21.6433 30.97C21.1362 30.7037 20.572 30.5646 19.9992 30.5646C19.4264 30.5646 18.8621 30.7037 18.355 30.97L10.66 35.0167C10.5139 35.094 10.349 35.1288 10.1841 35.1171C10.0192 35.1054 9.86086 35.0476 9.72716 34.9504C9.59345 34.8531 9.48972 34.7203 9.42776 34.567C9.3658 34.4138 9.3481 34.2462 9.37667 34.0833L10.845 25.5183C10.942 24.9529 10.9 24.3723 10.7226 23.8267C10.5452 23.2812 10.2377 22.7869 9.82667 22.3867L3.6 16.325C3.48099 16.2101 3.39666 16.064 3.3566 15.9035C3.31655 15.7429 3.32239 15.5744 3.37346 15.417C3.42453 15.2596 3.51878 15.1197 3.64546 15.0133C3.77214 14.9069 3.92617 14.8382 4.09 14.815L12.6983 13.5567C13.2654 13.4742 13.804 13.2551 14.2676 12.9183C14.7313 12.5815 15.1062 12.1371 15.36 11.6233L19.2083 3.825Z" })
    }
  );
  var TagIcon = () => /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("path", { d: "M20.9767 4.31C20.3517 3.68484 19.504 3.33352 18.62 3.33333H6.66667C5.78261 3.33333 4.93477 3.68452 4.30964 4.30964C3.68452 4.93477 3.33333 5.78261 3.33333 6.66667V18.62C3.33352 19.504 3.68484 20.3517 4.31 20.9767L18.8167 35.4833C19.5742 36.2361 20.5987 36.6586 21.6667 36.6586C22.7346 36.6586 23.7591 36.2361 24.5167 35.4833L35.4833 24.5167C36.2361 23.7591 36.6586 22.7346 36.6586 21.6667C36.6586 20.5987 36.2361 19.5742 35.4833 18.8167L20.9767 4.31Z" }),
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("path", { d: "M13.1667 14.6667C13.9951 14.6667 14.6667 13.9951 14.6667 13.1667C14.6667 12.3382 13.9951 11.6667 13.1667 11.6667C12.3382 11.6667 11.6667 12.3382 11.6667 13.1667C11.6667 13.9951 12.3382 14.6667 13.1667 14.6667Z" })
      ]
    }
  );
  var CopyIcon = () => /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)(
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
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("rect", { width: "14", height: "14", x: "8", y: "8", rx: "2", ry: "2" }),
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("path", { d: "M4 16c-1.1 0-2-.9-2-2V4c0-1.1.9-2 2-2h10c1.1 0 2 .9 2 2" })
      ]
    }
  );
  var CheckIcon3 = () => /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
    "svg",
    {
      width: "16",
      height: "16",
      viewBox: "0 0 24 24",
      fill: "none",
      stroke: "currentColor",
      strokeWidth: "2.5",
      strokeLinecap: "round",
      strokeLinejoin: "round",
      "aria-hidden": "true",
      children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );
  var BenefitCard = ({
    icon,
    heading,
    value,
    description,
    labelTag: LabelTag
  }) => /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__benefit", children: [
    /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("div", { className: "leat-referral-rewards__benefit-icon", children: icon }),
    /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__benefit-content", children: [
      /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)(LabelTag, { className: "leat-referral-rewards__benefit-heading", children: [
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("span", { className: "leat-referral-rewards__benefit-heading-label", children: heading }),
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("span", { className: "leat-referral-rewards__benefit-heading-value", children: value })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("p", { className: "leat-referral-rewards__benefit-description", children: description })
    ] })
  ] });
  var ReferralRewardsView = ({ attributes }) => {
    const { status } = useEnrollment();
    const [isExpanded, setIsExpanded] = (0, import_react51.useState)(false);
    const [referralData, setReferralData] = (0, import_react51.useState)(null);
    const [copied, setCopied] = (0, import_react51.useState)(false);
    import_react51.default.useEffect(() => {
      if (window.leatReferralConfig) {
        setReferralData(resolveReferralLink());
      }
    }, []);
    const LabelTag = `h${attributes.cardLabelLevel}`;
    const buttonInlineStyles = {};
    if (attributes.buttonTextColor) {
      buttonInlineStyles.color = attributes.buttonTextColor;
    }
    if (attributes.buttonBackgroundColor) {
      buttonInlineStyles.backgroundColor = attributes.buttonBackgroundColor;
    }
    const handleCopy = async () => {
      if (!referralData?.referralUrl) return;
      try {
        await navigator.clipboard.writeText(referralData.referralUrl);
        setCopied(true);
        setTimeout(() => setCopied(false), 2e3);
      } catch (err) {
        console.error("Failed to copy:", err);
      }
    };
    const benefits = /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__benefits", children: [
      /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
        BenefitCard,
        {
          icon: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(StarIcon, {}),
          heading: attributes.friendHeading,
          value: attributes.friendValue,
          description: attributes.friendDescription,
          labelTag: LabelTag
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
        BenefitCard,
        {
          icon: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(TagIcon, {}),
          heading: attributes.yourHeading,
          value: attributes.yourValue,
          description: attributes.yourDescription,
          labelTag: LabelTag
        }
      )
    ] });
    if (status === "guest") {
      return /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards", children: [
        benefits,
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("div", { className: "leat-referral-rewards__cta", children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
          button_default,
          {
            onClick: () => openAuthModal({ intent: "auto" }),
            variant: "contained",
            className: "leat-referral-rewards__pill leat-button--pill",
            style: buttonInlineStyles,
            children: attributes.buttonTextSignIn
          }
        ) })
      ] });
    }
    if (status === "loggedInNotEnrolled") {
      return /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards", children: [
        benefits,
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("div", { className: "leat-referral-rewards__cta", children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
          button_default,
          {
            onClick: () => openAuthModal({ intent: "join" }),
            variant: "contained",
            className: "leat-referral-rewards__pill leat-button--pill",
            style: buttonInlineStyles,
            children: attributes.buttonTextJoin
          }
        ) })
      ] });
    }
    if (status !== "enrolled") return null;
    const displayUrl = referralData?.referralUrl || "";
    return /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards", children: [
      benefits,
      /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__panel", children: [
        /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__panel-row", children: [
          /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)("div", { className: "leat-referral-rewards__link-info", children: [
            /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("span", { className: "leat-referral-rewards__link-label", children: attributes.referralLinkLabel }),
            /* @__PURE__ */ (0, import_jsx_runtime37.jsxs)(
              "button",
              {
                type: "button",
                className: "leat-referral-rewards__link-value",
                onClick: handleCopy,
                title: copied ? "Copied!" : displayUrl,
                "aria-label": copied ? "Copied!" : `Copy ${displayUrl}`,
                children: [
                  /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("span", { className: "leat-referral-rewards__link-text", children: displayUrl }),
                  /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
                    "span",
                    {
                      className: "leat-referral-rewards__link-icon",
                      "aria-hidden": "true",
                      children: copied ? /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(CheckIcon3, {}) : /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(CopyIcon, {})
                    }
                  )
                ]
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
            button_default,
            {
              type: "button",
              variant: "contained",
              className: "leat-referral-rewards__pill leat-referral-rewards__share-toggle leat-button--pill",
              onClick: () => setIsExpanded(!isExpanded),
              "aria-expanded": isExpanded,
              style: buttonInlineStyles,
              children: attributes.buttonText
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(AnimatePresence, { initial: false, children: isExpanded && displayUrl && /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
          motion.div,
          {
            className: "leat-referral-rewards__share-row",
            initial: { opacity: 0, height: 0 },
            animate: { opacity: 1, height: "auto" },
            exit: { opacity: 0, height: 0 },
            transition: { duration: 0.25, ease: "easeInOut" },
            children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)("div", { className: "leat-referral-rewards__share-row-inner", children: /* @__PURE__ */ (0, import_jsx_runtime37.jsx)(
              SocialShareGrid,
              {
                url: displayUrl,
                message: attributes.shareMessage,
                className: "leat-referral-rewards__share-grid"
              }
            ) })
          }
        ) })
      ] })
    ] });
  };
  function initReferralRewardsBlocks() {
    const blocks = document.querySelectorAll(
      ".leat-referral-rewards"
    );
    for (const block of blocks) {
      const attributes = {
        friendHeading: block.dataset.friendHeading || "Your friend gets",
        friendValue: block.dataset.friendValue || "75 points",
        friendDescription: block.dataset.friendDescription || "Complete your first purchase to receive 75 points",
        yourHeading: block.dataset.yourHeading || "You get",
        yourValue: block.dataset.yourValue || "25% discount",
        yourDescription: block.dataset.yourDescription || "Receive a 25% discount when your friends make their first purchase",
        referralLinkLabel: block.dataset.referralLinkLabel || "Your referral link",
        buttonText: block.dataset.buttonText || "Share with friends",
        buttonTextJoin: block.dataset.buttonTextJoin || "Join Program",
        buttonTextSignIn: block.dataset.buttonTextSignIn || "Sign In",
        shareMessage: block.dataset.shareMessage || "Check out this loyalty program!",
        cardLabelLevel: Number(block.dataset.cardLabelLevel) || 4,
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0
      };
      (0, import_element7.createRoot)(block).render(/* @__PURE__ */ (0, import_jsx_runtime37.jsx)(ReferralRewardsView, { attributes }));
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initReferralRewardsBlocks);
  } else {
    initReferralRewardsBlocks();
  }

  // packages/block-components/src/tiers/tiers.ts
  var import_api_fetch10 = __toESM(require_api_fetch(), 1);
  var import_react52 = __toESM(require_react(), 1);
  var sortTiers = (tiers, order) => {
    const highestFirst = [...tiers].sort((a, b2) => a.position - b2.position);
    return order === "highToLow" ? highestFirst : highestFirst.reverse();
  };
  var determineTierBadge = (tierPosition, currentTierPosition) => {
    if (currentTierPosition === null) return null;
    if (tierPosition === currentTierPosition) return "active";
    if (tierPosition > currentTierPosition) return "achieved";
    return null;
  };
  function useTiers(enabled, order, refreshKey) {
    const [tiers, setTiers] = (0, import_react52.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react52.useState)(true);
    const [error, setError] = (0, import_react52.useState)(null);
    (0, import_react52.useEffect)(() => {
      if (!enabled) {
        setIsLoading(false);
        return;
      }
      (0, import_api_fetch10.default)({ path: "/leat/v1/tiers" }).then((response) => {
        setTiers(sortTiers(response.tiers, order));
      }).catch((err) => {
        console.error("[Tiers List] API Error:", err);
        setError(err.message || "Failed to load tiers");
      }).finally(() => setIsLoading(false));
    }, [enabled, order, refreshKey]);
    return { tiers, isLoading, error };
  }

  // packages/tiers-list/src/view.tsx
  var import_element8 = __toESM(require_element(), 1);
  var import_i18n19 = __toESM(require_i18n(), 1);
  var import_react54 = __toESM(require_react(), 1);

  // packages/tiers-list/src/context.tsx
  var import_react53 = __toESM(require_react(), 1);
  var import_jsx_runtime38 = __toESM(require_jsx_runtime(), 1);
  var TiersListContext = (0, import_react53.createContext)(void 0);
  var TiersListProvider = ({ children, value }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime38.jsx)(TiersListContext.Provider, { value, children });
  };
  function useTiersListContext() {
    const context = (0, import_react53.useContext)(TiersListContext);
    if (context === void 0) {
      throw new Error("useTiersListContext must be used within a TiersListProvider");
    }
    return context;
  }

  // packages/tiers-list/src/tier-card.tsx
  var import_i18n18 = __toESM(require_i18n(), 1);
  var import_jsx_runtime39 = __toESM(require_jsx_runtime(), 1);
  var TierCard = ({ tier }) => {
    const {
      currentTierPosition,
      labelLevel,
      showDescription,
      showPerks,
      imageHeight,
      imageFit,
      badgeTexts,
      badgeStyles
    } = useTiersListContext();
    const badge = determineTierBadge(tier.position, currentTierPosition);
    const LabelTag = `h${labelLevel}`;
    const cardStyle = {
      "--leat-tier-image-height": `${imageHeight}px`,
      "--leat-tier-image-fit": imageFit
    };
    return /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)(
      "article",
      {
        className: "leat-tier-card",
        "data-state": badge ?? "upcoming",
        style: cardStyle,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("div", { className: "leat-tier-card__media", children: renderTierMedia(tier) }),
          /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)("header", { className: "leat-tier-card__header", children: [
            /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)("div", { className: "leat-tier-card__heading", children: [
              /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(LabelTag, { className: "leat-tier-card__name", children: tier.name }),
              showDescription && tier.description && /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("p", { className: "leat-tier-card__subtitle", children: tier.description })
            ] }),
            badge && /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(
              TierBadge,
              {
                kind: badge,
                label: badge === "active" ? badgeTexts.active : badgeTexts.achieved,
                style: badge === "active" ? badgeStyles.active : badgeStyles.achieved
              }
            )
          ] }),
          showPerks && tier.perks && tier.perks.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)(import_jsx_runtime39.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("div", { className: "leat-tier-card__separator", "aria-hidden": "true" }),
            /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(
              "ul",
              {
                className: "leat-tier-card__perks",
                "aria-label": (0, import_i18n18.__)("Perks included with this tier", "leat-crm"),
                children: tier.perks.map((perk) => /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)("li", { className: "leat-tier-card__perk", children: [
                  /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(CheckIcon4, {}),
                  /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("span", { children: perk.label })
                ] }, perk.id))
              }
            )
          ] })
        ]
      }
    );
  };
  var renderTierMedia = (tier) => {
    if (!tier.media || !tier.media.value) {
      return /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("span", { className: "leat-tier-card__media-fallback", children: "\u{1F3C6}" }) });
    }
    if (tier.media.type === "svg") {
      return /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(
        "div",
        {
          className: "leat-tier-card__media-icon",
          dangerouslySetInnerHTML: { __html: tier.media.value }
        }
      );
    }
    if (tier.media.type === "emoji") {
      return /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("span", { className: "leat-tier-card__media-emoji", children: tier.media.value }) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(
      "img",
      {
        className: "leat-tier-card__media-image",
        src: tier.media.value,
        alt: ""
      }
    );
  };
  var TierBadge = ({
    kind,
    label,
    style
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime39.jsxs)(
      "span",
      {
        className: `leat-tier-card__badge leat-tier-card__badge--${kind}`,
        style,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(CheckIcon4, {}),
          /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("span", { children: label })
        ]
      }
    );
  };
  var CheckIcon4 = () => /* @__PURE__ */ (0, import_jsx_runtime39.jsx)(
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
      children: /* @__PURE__ */ (0, import_jsx_runtime39.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );

  // packages/tiers-list/src/view.tsx
  var import_jsx_runtime40 = __toESM(require_jsx_runtime(), 1);
  var TiersListView = ({ attributes }) => {
    const {
      status,
      tier: currentTier,
      isLoading: isEnrollmentLoading
    } = useEnrollment();
    const {
      tiers,
      isLoading: isLoadingTiers,
      error
    } = useTiers(status !== "guest", attributes.tierOrder, status);
    if (isEnrollmentLoading || status !== "guest" && isLoadingTiers) {
      return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(EarnRulesGridSkeleton, { columns: attributes.columns });
    }
    if (error) {
      return /* @__PURE__ */ (0, import_jsx_runtime40.jsxs)("div", { className: "leat-tiers-list__error", children: [
        /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("p", { children: error }),
        /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(button_default, { onClick: () => window.location.reload(), variant: "contained", children: (0, import_i18n19.__)("Try Again", "leat-crm") })
      ] });
    }
    switch (status) {
      case "guest":
        return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(GuestState4, { attributes });
      case "loggedInNotEnrolled":
        return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(LoggedInNotEnrolledState3, { attributes, tiers });
      case "enrolled":
        return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(
          EnrolledState2,
          {
            attributes,
            tiers,
            currentTierId: currentTier?.id || null
          }
        );
      default:
        return null;
    }
  };
  var buildActionButtonStyles = (attributes) => {
    const styles = {};
    if (attributes.buttonTextColor) styles.color = attributes.buttonTextColor;
    if (attributes.buttonBackgroundColor) {
      styles.backgroundColor = attributes.buttonBackgroundColor;
      styles.borderColor = "transparent";
    }
    return styles;
  };
  var buildBadgeStyles = (attributes) => {
    const active = {};
    if (attributes.badgeActiveBackgroundColor)
      active.backgroundColor = attributes.badgeActiveBackgroundColor;
    if (attributes.badgeActiveTextColor)
      active.color = attributes.badgeActiveTextColor;
    const achieved = {};
    if (attributes.badgeAchievedBackgroundColor)
      achieved.backgroundColor = attributes.badgeAchievedBackgroundColor;
    if (attributes.badgeAchievedTextColor)
      achieved.color = attributes.badgeAchievedTextColor;
    return { active, achieved };
  };
  var GuestState4 = ({ attributes }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime40.jsxs)("div", { className: "leat-tiers-list__empty-state", children: [
      /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("p", { children: (0, import_i18n19.__)(
        "Sign in to view our loyalty tiers and exclusive benefits.",
        "leat-crm"
      ) }),
      /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          style: buildActionButtonStyles(attributes),
          children: attributes.buttonTextSignIn
        }
      )
    ] });
  };
  var LoggedInNotEnrolledState3 = ({
    attributes,
    tiers
  }) => {
    const [isJoining, setIsJoining] = (0, import_react54.useState)(false);
    const [joinError, setJoinError] = (0, import_react54.useState)(null);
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
    const buttonStyles = buildActionButtonStyles(attributes);
    return /* @__PURE__ */ (0, import_jsx_runtime40.jsxs)(import_jsx_runtime40.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime40.jsxs)("div", { className: "leat-tiers-list__cta", children: [
        /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("p", { children: (0, import_i18n19.__)(
          "Join our loyalty program to unlock exclusive tier benefits.",
          "leat-crm"
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(
          button_default,
          {
            onClick: handleJoinProgram,
            disabled: isJoining,
            variant: "contained",
            style: buttonStyles,
            children: isJoining ? (0, import_i18n19.__)("Joining\u2026", "leat-crm") : attributes.buttonTextJoin
          }
        ),
        joinError && /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("p", { className: "leat-tiers-list__error-text", children: joinError })
      ] }),
      tiers.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(
        TierGrid,
        {
          attributes,
          tiers,
          currentTierPosition: null
        }
      )
    ] });
  };
  var EnrolledState2 = ({
    attributes,
    tiers,
    currentTierId
  }) => {
    if (tiers.length === 0) {
      return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("div", { className: "leat-tiers-list__empty-state", children: /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("p", { children: (0, import_i18n19.__)("No tier levels available at this time.", "leat-crm") }) });
    }
    const currentTier = tiers.find((t) => t.id === currentTierId);
    const currentTierPosition = currentTier ? currentTier.position : null;
    return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(
      TierGrid,
      {
        attributes,
        tiers,
        currentTierPosition
      }
    );
  };
  var TierGrid = ({
    attributes,
    tiers,
    currentTierPosition
  }) => {
    const contextValue = {
      currentTierPosition,
      labelLevel: attributes.cardLabelLevel,
      showDescription: attributes.showDescription,
      showPerks: attributes.showPerks,
      imageHeight: attributes.imageHeight,
      imageFit: attributes.imageFit,
      badgeTexts: {
        active: attributes.badgeTextActive,
        achieved: attributes.badgeTextAchieved
      },
      badgeStyles: buildBadgeStyles(attributes)
    };
    const gridStyle = {
      gridTemplateColumns: `repeat(${attributes.columns}, 1fr)`
    };
    return /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(TiersListProvider, { value: contextValue, children: /* @__PURE__ */ (0, import_jsx_runtime40.jsx)("div", { className: "leat-tiers-list__grid", style: gridStyle, children: tiers.map((tier) => /* @__PURE__ */ (0, import_jsx_runtime40.jsx)(TierCard, { tier }, tier.id)) }) });
  };
  function initTiersListBlocks() {
    const blocks = document.querySelectorAll(".leat-tiers-list");
    for (const block of blocks) {
      const attributes = {
        columns: Number(block.dataset.columns) || 3,
        cardLabelLevel: Number(block.dataset.cardLabelLevel) || 4,
        buttonTextJoin: block.dataset.buttonTextJoin || "Join Program",
        buttonTextSignIn: block.dataset.buttonTextSignIn || "Sign In to Join",
        badgeTextActive: block.dataset.badgeTextActive || "Active tier",
        badgeTextAchieved: block.dataset.badgeTextAchieved || "Achieved",
        showDescription: block.dataset.showDescription !== "false",
        showPerks: block.dataset.showPerks !== "false",
        imageHeight: Number(block.dataset.imageHeight) || 200,
        imageFit: block.dataset.imageFit || "cover",
        tierOrder: block.dataset.tierOrder || "lowToHigh",
        buttonTextColor: block.dataset.buttonTextColor || void 0,
        buttonBackgroundColor: block.dataset.buttonBackgroundColor || void 0,
        badgeActiveBackgroundColor: block.dataset.badgeActiveBackgroundColor || void 0,
        badgeActiveTextColor: block.dataset.badgeActiveTextColor || void 0,
        badgeAchievedBackgroundColor: block.dataset.badgeAchievedBackgroundColor || void 0,
        badgeAchievedTextColor: block.dataset.badgeAchievedTextColor || void 0
      };
      (0, import_element8.createRoot)(block).render(/* @__PURE__ */ (0, import_jsx_runtime40.jsx)(TiersListView, { attributes }));
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initTiersListBlocks);
  } else {
    initTiersListBlocks();
  }

  // packages/product-points/src/view.tsx
  var import_element9 = __toESM(require_element(), 1);
  var import_i18n20 = __toESM(require_i18n(), 1);

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/createLucideIcon.js
  var import_react56 = __toESM(require_react());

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
  var import_react55 = __toESM(require_react());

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
  var Icon = (0, import_react55.forwardRef)(
    ({
      color: color2 = "currentColor",
      size = 24,
      strokeWidth = 2,
      absoluteStrokeWidth,
      className = "",
      children,
      iconNode,
      ...rest
    }, ref) => (0, import_react55.createElement)(
      "svg",
      {
        ref,
        ...defaultAttributes,
        width: size,
        height: size,
        stroke: color2,
        strokeWidth: absoluteStrokeWidth ? Number(strokeWidth) * 24 / Number(size) : strokeWidth,
        className: mergeClasses("lucide", className),
        ...!children && !hasA11yProp(rest) && { "aria-hidden": "true" },
        ...rest
      },
      [
        ...iconNode.map(([tag, attrs]) => (0, import_react55.createElement)(tag, attrs)),
        ...Array.isArray(children) ? children : [children]
      ]
    )
  );

  // node_modules/.pnpm/lucide-react@0.546.0_react@19.1.1/node_modules/lucide-react/dist/esm/createLucideIcon.js
  var createLucideIcon = (iconName, iconNode) => {
    const Component4 = (0, import_react56.forwardRef)(
      ({ className, ...props }, ref) => (0, import_react56.createElement)(Icon, {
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
    Component4.displayName = toPascalCase(iconName);
    return Component4;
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

  // packages/product-points/src/view.tsx
  var import_jsx_runtime41 = __toESM(require_jsx_runtime(), 1);
  function getLocalizedText(value, fallback) {
    if (!value) return fallback;
    if (typeof value === "string") return value;
    return value.default || fallback;
  }
  function replacePlaceholders(text, points, creditsName, joinUrl) {
    let result = text.replace(/{{ points }}/g, String(points)).replace(/{{ credits_currency }}/g, creditsName);
    if (joinUrl) {
      result = result.replace(
        /{{ join_link }}/g,
        `<a href="${joinUrl}" class="leat-product-points__join-link">`
      ).replace(/{{ \/join_link }}/g, "</a>");
    } else {
      result = result.replace(/{{ join_link }}/g, "").replace(/{{ \/join_link }}/g, "");
    }
    return result;
  }
  var ProductPointsView = ({
    attributes,
    productData,
    config
  }) => {
    const { status } = useEnrollment();
    if (productData.points <= 0 && !attributes.showZeroPoints) {
      return null;
    }
    const creditsName = productData.creditsName || getLocalizedText(config.creditsName, "points");
    const isMember = status === "enrolled";
    const isLoggedInNotEnrolled = status === "loggedInNotEnrolled";
    const text = isMember ? attributes.memberText : attributes.invitationText;
    const displayText = replacePlaceholders(
      text,
      productData.points,
      creditsName,
      config.joinUrl
    );
    return /* @__PURE__ */ (0, import_jsx_runtime41.jsxs)("div", { className: "leat-product-points__content", children: [
      /* @__PURE__ */ (0, import_jsx_runtime41.jsx)(Gift, { className: "leat-product-points__icon", size: 20 }),
      /* @__PURE__ */ (0, import_jsx_runtime41.jsx)(
        "p",
        {
          className: "leat-product-points__text",
          dangerouslySetInnerHTML: { __html: displayText }
        }
      ),
      isLoggedInNotEnrolled && /* @__PURE__ */ (0, import_jsx_runtime41.jsx)(
        "button",
        {
          type: "button",
          className: "leat-product-points__join-button",
          onClick: () => openAuthModal({ intent: "join" }),
          children: (0, import_i18n20.__)("Join Now", "leat-crm")
        }
      )
    ] });
  };
  function initProductPointsBlocks() {
    const blocks = document.querySelectorAll(
      ".wp-block-leat-product-points"
    );
    const config = window.leatProductPointsConfig || {
      creditsName: "points",
      isAuthenticated: false,
      isMember: false,
      includeGuests: false,
      autoEnrollOnReg: false,
      onlyRewardKnown: false,
      joinUrl: ""
    };
    for (const block of blocks) {
      const attributes = {
        memberText: block.dataset.memberText || "Earn {{ points }} {{ credits_currency }} with this purchase",
        invitationText: block.dataset.invitationText || "{{ join_link }}Join our program{{ /join_link }} to earn {{ points }} {{ credits_currency }} with this purchase",
        showZeroPoints: block.dataset.showZeroPoints === "true"
      };
      const productData = {
        productId: Number(block.dataset.productId) || 0,
        points: Number(block.dataset.points) || 0,
        price: Number(block.dataset.price) || 0,
        isVariable: block.dataset.isVariable === "true",
        creditsName: block.dataset.creditsName || ""
      };
      if (productData.productId > 0) {
        (0, import_element9.createRoot)(block).render(
          /* @__PURE__ */ (0, import_jsx_runtime41.jsx)(
            ProductPointsView,
            {
              attributes,
              productData,
              config
            }
          )
        );
      }
    }
  }
  if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", initProductPointsBlocks);
  } else {
    initProductPointsBlocks();
  }

  // packages/frontend-init/build-module/index.mjs
  var import_element10 = __toESM(require_element(), 1);

  // packages/block-components/src/auth/auth-modal.tsx
  var import_data14 = __toESM(require_data(), 1);

  // packages/block-components/src/auth/default-copy.ts
  var import_i18n21 = __toESM(require_i18n(), 1);
  function defaultCopyForIntent(intent) {
    if (!isSignupAllowed() && (intent === "signup" || intent === "auto")) {
      return defaultCopyForIntent("signin");
    }
    switch (intent) {
      case "signin":
        return {
          modalTitle: (0, import_i18n21.__)("Sign in", "leat-crm"),
          accountCreationNote: "",
          successTitle: (0, import_i18n21.__)("Welcome back", "leat-crm"),
          successMessage: (0, import_i18n21.__)("You're signed in.", "leat-crm")
        };
      case "signup":
        return {
          modalTitle: (0, import_i18n21.__)("Create your account", "leat-crm"),
          accountCreationNote: (0, import_i18n21.__)(
            "We'll create your account so you can start earning rewards.",
            "leat-crm"
          ),
          successTitle: (0, import_i18n21.__)("You're in!", "leat-crm"),
          successMessage: (0, import_i18n21.__)(
            "Your loyalty account is ready. Welcome aboard.",
            "leat-crm"
          )
        };
      case "join":
        return {
          modalTitle: (0, import_i18n21.__)("Join our loyalty program", "leat-crm"),
          accountCreationNote: "",
          successTitle: (0, import_i18n21.__)("You've joined!", "leat-crm"),
          successMessage: (0, import_i18n21.__)(
            "Welcome to the program. Your rewards are unlocked.",
            "leat-crm"
          )
        };
      case "auto":
      default:
        return {
          modalTitle: (0, import_i18n21.__)("Sign in or join", "leat-crm"),
          accountCreationNote: (0, import_i18n21.__)(
            "We'll create your account so you can start earning rewards.",
            "leat-crm"
          ),
          successTitle: (0, import_i18n21.__)("You're in!", "leat-crm"),
          successMessage: (0, import_i18n21.__)(
            "Your loyalty account is ready. Welcome aboard.",
            "leat-crm"
          )
        };
    }
  }
  function defaultSubmitTextForStage(stage) {
    switch (stage) {
      case "emailEntry":
        return (0, import_i18n21.__)("Continue", "leat-crm");
      case "password":
        return (0, import_i18n21.__)("Sign in", "leat-crm");
      case "createAccount":
        return (0, import_i18n21.__)("Create account & join", "leat-crm");
      case "joinExisting":
        return (0, import_i18n21.__)("Join", "leat-crm");
      case "checkEmail":
      case "success":
        return (0, import_i18n21.__)("Close", "leat-crm");
      default: {
        const _exhaustive = stage;
        throw new Error(`Unknown stage: ${_exhaustive}`);
      }
    }
  }

  // packages/block-components/src/auth/stages/check-email-stage.tsx
  var import_data8 = __toESM(require_data(), 1);
  var import_i18n22 = __toESM(require_i18n(), 1);
  var import_jsx_runtime42 = __toESM(require_jsx_runtime(), 1);
  var CheckEmailStage = () => {
    const email = (0, import_data8.useSelect)((select5) => select5(authStore).getEmail(), []);
    const { closeModal } = (0, import_data8.useDispatch)(authStore);
    return /* @__PURE__ */ (0, import_jsx_runtime42.jsxs)("div", { className: "leat-auth-modal__success", children: [
      /* @__PURE__ */ (0, import_jsx_runtime42.jsx)("div", { className: "leat-auth-modal__success-icon", "aria-hidden": "true", children: "\u2709" }),
      /* @__PURE__ */ (0, import_jsx_runtime42.jsx)("p", { className: "leat-auth-modal__success-title", children: (0, import_i18n22.__)("Check your email", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime42.jsx)("p", { className: "leat-auth-modal__success-message", children: (0, import_i18n22.sprintf)(
        /* translators: %s: the email address the message was sent to. */
        (0, import_i18n22.__)(
          "We've sent an email to %s. Follow the link in it to choose a password and finish setting up your account.",
          "leat-crm"
        ),
        email
      ) }),
      /* @__PURE__ */ (0, import_jsx_runtime42.jsx)(
        button_default,
        {
          type: "button",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          onClick: () => closeModal(),
          children: (0, import_i18n22.__)("Close", "leat-crm")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/stages/create-account-stage.tsx
  var import_api_fetch11 = __toESM(require_api_fetch(), 1);
  var import_data9 = __toESM(require_data(), 1);
  var import_i18n23 = __toESM(require_i18n(), 1);
  var import_react57 = __toESM(require_react(), 1);
  var import_jsx_runtime43 = __toESM(require_jsx_runtime(), 1);
  var CreateAccountStage = ({
    copySubmitOverride,
    accountCreationNoteOverride
  }) => {
    const email = (0, import_data9.useSelect)((select5) => select5(authStore).getEmail(), []);
    const intent = (0, import_data9.useSelect)((select5) => select5(authStore).getIntent(), []);
    const error = (0, import_data9.useSelect)((select5) => select5(authStore).getError(), []);
    const isSubmitting = (0, import_data9.useSelect)(
      (select5) => select5(authStore).isSubmitting(),
      []
    );
    const { setError, setSubmitting, setStage } = (0, import_data9.useDispatch)(authStore);
    const [firstName, setFirstName] = (0, import_react57.useState)("");
    const [lastName, setLastName] = (0, import_react57.useState)("");
    const [birthdate, setBirthdate] = (0, import_react57.useState)("");
    const birthdayEnabled = window.leat?.enable_birthdate === "on";
    const birthdayDateRange = getBirthdayDateRange();
    const abortRef = (0, import_react57.useRef)(null);
    const note = accountCreationNoteOverride ?? defaultCopyForIntent(intent).accountCreationNote;
    (0, import_react57.useEffect)(() => () => abortRef.current?.abort(), []);
    const onSubmit = async (e) => {
      e.preventDefault();
      setError(null);
      setSubmitting(true);
      abortRef.current?.abort();
      const ac = new AbortController();
      abortRef.current = ac;
      try {
        const res = await (0, import_api_fetch11.default)({
          path: "/leat/v1/register-and-join",
          method: "POST",
          data: {
            email,
            ...firstName && { firstName },
            ...lastName && { lastName },
            ...birthdayEnabled && birthdate && { birthdate }
          },
          signal: ac.signal
        });
        if (res.status === "check_email") {
          const next2 = transition(
            { stage: "createAccount", email },
            { type: "checkEmailRequired" },
            intent
          );
          setStage(next2.stage);
          return;
        }
        if (res.nonce) applyNewNonce(res.nonce);
        const next = transition(
          { stage: "createAccount", email },
          { type: "registerSuccess" },
          intent
        );
        setStage(next.stage);
      } catch (err) {
        if (err?.name === "AbortError") return;
        const apiErr = err;
        if (apiErr?.code === "email_exists") {
          const next = transition(
            { stage: "createAccount", email },
            { type: "emailExistsError" },
            intent
          );
          setStage(next.stage);
          return;
        }
        const msg = handleApiErrorOrReload(err);
        if (msg) setError(msg);
      } finally {
        if (!ac.signal.aborted) setSubmitting(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime43.jsxs)("form", { onSubmit, children: [
      /* @__PURE__ */ (0, import_jsx_runtime43.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("label", { htmlFor: "leat-auth-fname", children: (0, import_i18n23.__)("First name", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
          "input",
          {
            id: "leat-auth-fname",
            type: "text",
            autoComplete: "given-name",
            value: firstName,
            onChange: (e) => setFirstName(e.target.value)
          }
        )
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime43.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("label", { htmlFor: "leat-auth-lname", children: (0, import_i18n23.__)("Last name", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
          "input",
          {
            id: "leat-auth-lname",
            type: "text",
            autoComplete: "family-name",
            value: lastName,
            onChange: (e) => setLastName(e.target.value)
          }
        )
      ] }),
      birthdayEnabled && /* @__PURE__ */ (0, import_jsx_runtime43.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("label", { htmlFor: "leat-auth-birthdate", children: (0, import_i18n23.__)("Birthday", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
          "input",
          {
            id: "leat-auth-birthdate",
            type: "date",
            autoComplete: "bday",
            min: birthdayDateRange.min,
            max: birthdayDateRange.max,
            value: birthdate,
            onChange: (e) => setBirthdate(e.target.value)
          }
        )
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime43.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("label", { htmlFor: "leat-auth-email-readonly", children: (0, import_i18n23.__)("Email", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
          "input",
          {
            id: "leat-auth-email-readonly",
            type: "email",
            value: email,
            readOnly: true
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
          "button",
          {
            type: "button",
            className: "leat-auth-modal__back-link",
            onClick: () => setStage("emailEntry"),
            children: (0, import_i18n23.__)("Use a different email", "leat-crm")
          }
        )
      ] }),
      note && /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("p", { className: "leat-auth-modal__note", children: note }),
      error && /* @__PURE__ */ (0, import_jsx_runtime43.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: error }),
      /* @__PURE__ */ (0, import_jsx_runtime43.jsx)(
        button_default,
        {
          type: "submit",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          disabled: isSubmitting,
          children: isSubmitting ? (0, import_i18n23.__)("Creating\u2026", "leat-crm") : copySubmitOverride ?? defaultSubmitTextForStage("createAccount")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/stages/email-entry-stage.tsx
  var import_api_fetch12 = __toESM(require_api_fetch(), 1);
  var import_data10 = __toESM(require_data(), 1);
  var import_i18n24 = __toESM(require_i18n(), 1);
  var import_react58 = __toESM(require_react(), 1);
  var import_jsx_runtime44 = __toESM(require_jsx_runtime(), 1);
  var EmailEntryStage = ({ copySubmitOverride }) => {
    const email = (0, import_data10.useSelect)((select5) => select5(authStore).getEmail(), []);
    const intent = (0, import_data10.useSelect)((select5) => select5(authStore).getIntent(), []);
    const error = (0, import_data10.useSelect)((select5) => select5(authStore).getError(), []);
    const isSubmitting = (0, import_data10.useSelect)(
      (select5) => select5(authStore).isSubmitting(),
      []
    );
    const canFlipToSignup = (0, import_data10.useSelect)(
      (select5) => select5(authStore).getCanFlipToSignup(),
      []
    );
    const { setEmail, setError, setSubmitting, setStage, setCanFlipToSignup } = (0, import_data10.useDispatch)(authStore);
    const [localError, setLocalError] = (0, import_react58.useState)(null);
    const abortRef = (0, import_react58.useRef)(null);
    (0, import_react58.useEffect)(() => () => abortRef.current?.abort(), []);
    const onSubmit = async (e) => {
      e.preventDefault();
      const validationErr = validateEmail(email);
      if (validationErr) {
        setLocalError(validationErr);
        return;
      }
      setLocalError(null);
      setError(null);
      setSubmitting(true);
      abortRef.current?.abort();
      const ac = new AbortController();
      abortRef.current = ac;
      try {
        const res = await (0, import_api_fetch12.default)({
          path: "/leat/v1/auth/check-email",
          method: "POST",
          data: { email },
          signal: ac.signal
        });
        const next = transition(
          { stage: "emailEntry", email },
          { type: "emailLookupResult", exists: res.exists },
          intent,
          isSignupAllowed()
        );
        setCanFlipToSignup(Boolean(next.canFlipToSignup));
        if (next.error) setError(next.error);
        else setError(null);
        setStage(next.stage);
      } catch (err) {
        if (err?.name === "AbortError") return;
        const msg = handleApiErrorOrReload(err);
        if (msg) setError(msg);
      } finally {
        if (!ac.signal.aborted) setSubmitting(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime44.jsxs)("form", { onSubmit, noValidate: true, children: [
      /* @__PURE__ */ (0, import_jsx_runtime44.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime44.jsx)("label", { htmlFor: "leat-auth-email", children: (0, import_i18n24.__)("Email", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime44.jsx)(
          "input",
          {
            id: "leat-auth-email",
            type: "email",
            autoComplete: "email",
            value: email,
            onChange: (e) => setEmail(e.target.value),
            "aria-describedby": localError ? "leat-auth-email-error" : void 0
          }
        ),
        localError && /* @__PURE__ */ (0, import_jsx_runtime44.jsx)("span", { id: "leat-auth-email-error", role: "alert", children: localError })
      ] }),
      error && /* @__PURE__ */ (0, import_jsx_runtime44.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: error }),
      canFlipToSignup && /* @__PURE__ */ (0, import_jsx_runtime44.jsx)(
        "button",
        {
          type: "button",
          className: "leat-auth-modal__flip-link",
          onClick: () => {
            setCanFlipToSignup(false);
            setError(null);
            setStage("createAccount");
          },
          children: (0, import_i18n24.__)("Create one instead", "leat-crm")
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime44.jsx)(
        button_default,
        {
          type: "submit",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          disabled: isSubmitting,
          children: isSubmitting ? (0, import_i18n24.__)("Checking\u2026", "leat-crm") : copySubmitOverride ?? defaultSubmitTextForStage("emailEntry")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/stages/join-existing-stage.tsx
  var import_api_fetch13 = __toESM(require_api_fetch(), 1);
  var import_data11 = __toESM(require_data(), 1);
  var import_i18n25 = __toESM(require_i18n(), 1);
  var import_react59 = __toESM(require_react(), 1);
  var import_jsx_runtime45 = __toESM(require_jsx_runtime(), 1);
  var JoinExistingStage = ({ copySubmitOverride }) => {
    const intent = (0, import_data11.useSelect)((select5) => select5(authStore).getIntent(), []);
    const error = (0, import_data11.useSelect)((select5) => select5(authStore).getError(), []);
    const isSubmitting = (0, import_data11.useSelect)(
      (select5) => select5(authStore).isSubmitting(),
      []
    );
    const prefillFirst = (0, import_data11.useSelect)(
      (select5) => select5(authStore).getPrefillFirstName(),
      []
    );
    const prefillLast = (0, import_data11.useSelect)(
      (select5) => select5(authStore).getPrefillLastName(),
      []
    );
    const { setError, setSubmitting, setStage } = (0, import_data11.useDispatch)(authStore);
    const [firstName, setFirstName] = (0, import_react59.useState)(prefillFirst);
    const [lastName, setLastName] = (0, import_react59.useState)(prefillLast);
    const birthdayEnabled = window.leat?.enable_birthdate === "on";
    const birthdayDateRange = getBirthdayDateRange();
    const remoteBirthdate = window.leatEnrollmentData?.contact?.attributes?.birthdate;
    const [birthdate, setBirthdate] = (0, import_react59.useState)(
      typeof remoteBirthdate === "string" ? remoteBirthdate.slice(0, 10) : ""
    );
    const abortRef = (0, import_react59.useRef)(null);
    (0, import_react59.useEffect)(() => () => abortRef.current?.abort(), []);
    const onSubmit = async (e) => {
      e.preventDefault();
      setError(null);
      setSubmitting(true);
      abortRef.current?.abort();
      const ac = new AbortController();
      abortRef.current = ac;
      try {
        await (0, import_api_fetch13.default)({
          path: "/leat/v1/join-program",
          method: "POST",
          data: {
            ...firstName && { firstName },
            ...lastName && { lastName },
            ...birthdayEnabled && birthdate && { birthdate }
          },
          signal: ac.signal
        });
        const next = transition(
          { stage: "joinExisting", email: "" },
          { type: "joinSuccess" },
          intent
        );
        setStage(next.stage);
      } catch (err) {
        if (err?.name === "AbortError") return;
        const msg = handleApiErrorOrReload(err);
        if (msg) setError(msg);
      } finally {
        if (!ac.signal.aborted) setSubmitting(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime45.jsxs)("form", { onSubmit, children: [
      /* @__PURE__ */ (0, import_jsx_runtime45.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)("label", { htmlFor: "leat-auth-fname", children: (0, import_i18n25.__)("First name", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)(
          "input",
          {
            id: "leat-auth-fname",
            type: "text",
            autoComplete: "given-name",
            value: firstName,
            onChange: (e) => setFirstName(e.target.value)
          }
        )
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime45.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)("label", { htmlFor: "leat-auth-lname", children: (0, import_i18n25.__)("Last name", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)(
          "input",
          {
            id: "leat-auth-lname",
            type: "text",
            autoComplete: "family-name",
            value: lastName,
            onChange: (e) => setLastName(e.target.value)
          }
        )
      ] }),
      birthdayEnabled && /* @__PURE__ */ (0, import_jsx_runtime45.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)("label", { htmlFor: "leat-auth-birthdate", children: (0, import_i18n25.__)("Birthday", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime45.jsx)(
          "input",
          {
            id: "leat-auth-birthdate",
            type: "date",
            autoComplete: "bday",
            min: birthdayDateRange.min,
            max: birthdayDateRange.max,
            value: birthdate,
            onChange: (e) => setBirthdate(e.target.value)
          }
        )
      ] }),
      error && /* @__PURE__ */ (0, import_jsx_runtime45.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: error }),
      /* @__PURE__ */ (0, import_jsx_runtime45.jsx)(
        button_default,
        {
          type: "submit",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          disabled: isSubmitting,
          children: isSubmitting ? (0, import_i18n25.__)("Joining\u2026", "leat-crm") : copySubmitOverride ?? defaultSubmitTextForStage("joinExisting")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/stages/password-stage.tsx
  var import_api_fetch14 = __toESM(require_api_fetch(), 1);
  var import_data12 = __toESM(require_data(), 1);
  var import_i18n26 = __toESM(require_i18n(), 1);
  var import_react60 = __toESM(require_react(), 1);
  var import_jsx_runtime46 = __toESM(require_jsx_runtime(), 1);
  var lostPasswordUrl = () => {
    const myAccount = typeof window !== "undefined" && window.leat?.storePages?.myaccount?.permalink || "/my-account/";
    const here = typeof window !== "undefined" ? window.location.href : "/";
    return `${myAccount.replace(/\/$/, "")}/lost-password/?redirect_to=${encodeURIComponent(here)}`;
  };
  var PasswordStage = ({ copySubmitOverride }) => {
    const email = (0, import_data12.useSelect)((select5) => select5(authStore).getEmail(), []);
    const intent = (0, import_data12.useSelect)((select5) => select5(authStore).getIntent(), []);
    const error = (0, import_data12.useSelect)((select5) => select5(authStore).getError(), []);
    const isSubmitting = (0, import_data12.useSelect)(
      (select5) => select5(authStore).isSubmitting(),
      []
    );
    const { setError, setSubmitting, setStage, setPrefillNames } = (0, import_data12.useDispatch)(authStore);
    const [password, setPassword] = (0, import_react60.useState)("");
    const [rateLimitedUntil, setRateLimitedUntil] = (0, import_react60.useState)(null);
    const [now2, setNow] = (0, import_react60.useState)(Date.now());
    const abortRef = (0, import_react60.useRef)(null);
    (0, import_react60.useEffect)(() => {
      return () => {
        abortRef.current?.abort();
      };
    }, []);
    (0, import_react60.useEffect)(() => {
      if (!rateLimitedUntil) return;
      const t = setInterval(() => {
        const current = Date.now();
        setNow(current);
        if (current >= rateLimitedUntil) {
          setRateLimitedUntil(null);
        }
      }, 500);
      return () => clearInterval(t);
    }, [rateLimitedUntil]);
    const remainingSec = rateLimitedUntil ? Math.max(0, Math.ceil((rateLimitedUntil - now2) / 1e3)) : 0;
    const isDisabled = isSubmitting || !password || remainingSec > 0;
    const onSubmit = async (e) => {
      e.preventDefault();
      if (!password) return;
      setError(null);
      setSubmitting(true);
      abortRef.current?.abort();
      const ac = new AbortController();
      abortRef.current = ac;
      try {
        const res = await (0, import_api_fetch14.default)({
          path: "/leat/v1/auth/login",
          method: "POST",
          data: { email, password },
          signal: ac.signal
        });
        applyNewNonce(res.nonce);
        setPassword("");
        const next = transition(
          { stage: "password", email },
          {
            type: "loginSuccess",
            isEnrolled: res.isEnrolled,
            firstName: res.firstName,
            lastName: res.lastName
          },
          intent
        );
        if (next.prefillFirstName !== void 0 && next.prefillLastName !== void 0) {
          setPrefillNames(next.prefillFirstName, next.prefillLastName);
        }
        setStage(next.stage);
      } catch (err) {
        if (err?.name === "AbortError") return;
        const apiErr = err;
        if (apiErr?.code === "too_many_attempts" && apiErr.data?.scope !== "account") {
          setRateLimitedUntil(Date.now() + 6e4);
        }
        const msg = handleApiErrorOrReload(err);
        if (msg) setError(msg);
      } finally {
        setSubmitting(false);
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime46.jsxs)("form", { onSubmit, noValidate: true, children: [
      /* @__PURE__ */ (0, import_jsx_runtime46.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)("label", { htmlFor: "leat-auth-email-readonly", children: (0, import_i18n26.__)("Email", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)(
          "input",
          {
            id: "leat-auth-email-readonly",
            type: "email",
            value: email,
            readOnly: true,
            "aria-readonly": "true"
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)(
          "button",
          {
            type: "button",
            className: "leat-auth-modal__back-link",
            onClick: () => setStage("emailEntry"),
            children: (0, import_i18n26.__)("Use a different email", "leat-crm")
          }
        )
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime46.jsxs)("div", { className: "leat-auth-modal__field", children: [
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)("label", { htmlFor: "leat-auth-password", children: (0, import_i18n26.__)("Password", "leat-crm") }),
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)(
          "input",
          {
            id: "leat-auth-password",
            type: "password",
            autoComplete: "current-password",
            value: password,
            onChange: (e) => setPassword(e.target.value),
            required: true
          }
        ),
        /* @__PURE__ */ (0, import_jsx_runtime46.jsx)("a", { className: "leat-auth-modal__forgot", href: lostPasswordUrl(), children: (0, import_i18n26.__)("Forgot password?", "leat-crm") })
      ] }),
      error && /* @__PURE__ */ (0, import_jsx_runtime46.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: error }),
      remainingSec > 0 && /* @__PURE__ */ (0, import_jsx_runtime46.jsxs)("span", { "aria-live": "polite", className: "leat-auth-modal__countdown", children: [
        remainingSec,
        "s"
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime46.jsx)(
        button_default,
        {
          type: "submit",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          disabled: isDisabled,
          children: isSubmitting ? (0, import_i18n26.__)("Signing in\u2026", "leat-crm") : copySubmitOverride ?? defaultSubmitTextForStage("password")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/stages/success-stage.tsx
  var import_data13 = __toESM(require_data(), 1);
  var import_i18n27 = __toESM(require_i18n(), 1);
  var import_react61 = __toESM(require_react(), 1);
  var import_jsx_runtime47 = __toESM(require_jsx_runtime(), 1);
  var SuccessStage = ({ title, message }) => {
    const { closeModal } = (0, import_data13.useDispatch)(authStore);
    const [isClosing, setIsClosing] = (0, import_react61.useState)(false);
    const onClose = () => {
      if (isClosing) return;
      setIsClosing(true);
      closeModal();
      window.location.reload();
    };
    return /* @__PURE__ */ (0, import_jsx_runtime47.jsxs)("div", { className: "leat-auth-modal__success", children: [
      /* @__PURE__ */ (0, import_jsx_runtime47.jsx)("div", { className: "leat-auth-modal__success-icon", "aria-hidden": "true", children: "\u2713" }),
      /* @__PURE__ */ (0, import_jsx_runtime47.jsx)("p", { className: "leat-auth-modal__success-title", children: title }),
      /* @__PURE__ */ (0, import_jsx_runtime47.jsx)("p", { className: "leat-auth-modal__success-message", children: message }),
      /* @__PURE__ */ (0, import_jsx_runtime47.jsx)(
        button_default,
        {
          type: "button",
          variant: "contained",
          className: "leat-auth-modal__submit leat-button--pill",
          onClick: onClose,
          disabled: isClosing,
          children: isClosing ? (0, import_i18n27.__)("Closing\u2026", "leat-crm") : (0, import_i18n27.__)("Close", "leat-crm")
        }
      )
    ] });
  };

  // packages/block-components/src/auth/auth-modal.tsx
  var import_jsx_runtime48 = __toESM(require_jsx_runtime(), 1);
  var AuthModal = () => {
    const isOpen = (0, import_data14.useSelect)((select5) => select5(authStore).isOpen(), []);
    const stage = (0, import_data14.useSelect)((select5) => select5(authStore).getStage(), []);
    const intent = (0, import_data14.useSelect)((select5) => select5(authStore).getIntent(), []);
    const copy = (0, import_data14.useSelect)((select5) => select5(authStore).getCopy(), []);
    const { closeModal } = (0, import_data14.useDispatch)(authStore);
    if (!isOpen) return null;
    const fallback = defaultCopyForIntent(intent);
    const title = copy?.modalTitle ?? fallback.modalTitle;
    let body = null;
    switch (stage) {
      case "emailEntry":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(EmailEntryStage, { copySubmitOverride: copy?.submitText });
        break;
      case "password":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(PasswordStage, { copySubmitOverride: copy?.submitText });
        break;
      case "createAccount":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(
          CreateAccountStage,
          {
            copySubmitOverride: copy?.submitText,
            accountCreationNoteOverride: copy?.accountCreationNote
          }
        );
        break;
      case "joinExisting":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(JoinExistingStage, { copySubmitOverride: copy?.submitText });
        break;
      case "checkEmail":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(CheckEmailStage, {});
        break;
      case "success":
        body = /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(
          SuccessStage,
          {
            title: copy?.successTitle ?? fallback.successTitle,
            message: copy?.successMessage ?? fallback.successMessage
          }
        );
        break;
    }
    const handleClose = () => {
      closeModal();
      if (stage === "success") {
        window.location.reload();
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime48.jsx)(Modal, { isOpen, onClose: handleClose, title, children: body });
  };

  // packages/frontend-init/build-module/index.mjs
  var AUTH_MOUNT_ID = "leat-auth-modal-root";
  function mountAuthModal() {
    if (typeof document === "undefined") return;
    if (document.getElementById(AUTH_MOUNT_ID)) return;
    const root = document.createElement("div");
    root.id = AUTH_MOUNT_ID;
    document.body.appendChild(root);
    (0, import_element10.createRoot)(root).render(
      (0, import_element10.createElement)(
        AuthModal
      )
    );
  }
  if (typeof document !== "undefined") {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", mountAuthModal);
    } else {
      mountAuthModal();
    }
  }
  if (true) {
    console.log("[Leat] Frontend blocks initialized");
  }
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
