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

  // package-external:@wordpress/element
  var require_element = __commonJS({
    "package-external:@wordpress/element"(exports, module) {
      module.exports = window.wp.element;
    }
  });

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

  // packages/pulse/build-module/index.mjs
  var import_element = __toESM(require_element(), 1);

  // packages/pulse/build-module/config.mjs
  function readPulseConfig() {
    const raw = typeof window !== "undefined" && window.leatPulseConfig || {};
    const pageType = raw.pageType === "cart" || raw.pageType === "product" ? raw.pageType : "other";
    return {
      position: raw.position === "bottom-left" ? "bottom-left" : "bottom-right",
      brandColor: raw.brandColor ?? "",
      pageType,
      productId: Number(raw.productId) || 0,
      referralText: raw.referralText ?? "",
      shareText: raw.shareText ?? "",
      signupCredits: typeof raw.signupCredits === "number" && raw.signupCredits > 0 ? raw.signupCredits : null
    };
  }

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

  // packages/pulse/build-module/enrollment-cache.mjs
  var import_data2 = __toESM(require_data(), 1);
  var ENROLLMENT_CACHE_KEY = "leat-pulse:contact";
  var ENROLLMENT_CACHE_TTL_MS = 60 * 1e3;
  function readCachedEnrollment(storage, userId, now) {
    if (!storage || !userId) {
      return null;
    }
    try {
      const raw = storage.getItem(ENROLLMENT_CACHE_KEY);
      if (!raw) return null;
      const cached = JSON.parse(raw);
      const age = now - cached.savedAt;
      if (cached.userId !== userId || age < 0 || age > ENROLLMENT_CACHE_TTL_MS) {
        return null;
      }
      return cached;
    } catch {
      return null;
    }
  }
  function writeCachedEnrollment(storage, entry) {
    try {
      storage?.setItem(ENROLLMENT_CACHE_KEY, JSON.stringify(entry));
    } catch {
    }
  }
  function clearCachedEnrollment(storage) {
    try {
      storage?.removeItem(ENROLLMENT_CACHE_KEY);
    } catch {
    }
  }
  var hydratedContact = null;
  var isHydratedContact = (contact) => contact !== null && contact === hydratedContact;
  function pageHasLeatBlocks(doc) {
    return Boolean(window.leatEnrollmentData?.contact) || doc.querySelector(
      '[class*="wp-block-leat-"], [data-block-type], .leat-content-block'
    ) !== null;
  }
  function hydrateEnrollmentFromCache(storage, now) {
    const loggedIn = window.leat?.loggedIn === "1";
    if (!loggedIn) {
      clearCachedEnrollment(storage);
      return false;
    }
    const userId = Number(window.leat?.userId) || null;
    const cached = readCachedEnrollment(storage, userId, now);
    if (!cached || pageHasLeatBlocks(document)) {
      return false;
    }
    const store = (0, import_data2.dispatch)(ENROLLMENT_STORE_NAME);
    hydratedContact = cached.contact;
    store.setContact(cached.contact);
    store.setTier(cached.tier);
    store.setClaimedRewards(cached.claimedRewards);
    store.setEnrollmentStatus(cached.status);
    store.finishResolution("getContact", []);
    store.finishResolution("getEnrollmentStatus", []);
    return true;
  }

  // packages/block-components/src/auth/use-auth-modal.ts
  var import_data4 = __toESM(require_data(), 1);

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

  // packages/block-components/src/auth/auth-utils.ts
  var import_api_fetch2 = __toESM(require_api_fetch(), 1);
  var import_i18n2 = __toESM(require_i18n(), 1);
  function isSignupAllowed() {
    return window.leat?.allow_signup_from_modal !== "off";
  }

  // packages/block-components/src/auth/auth-store.ts
  var AUTH_STORE_NAME = "leat/auth";
  var DEFAULT_STATE2 = {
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
  function reducer2(state = DEFAULT_STATE2, action) {
    switch (action.type) {
      case "OPEN":
        return {
          ...DEFAULT_STATE2,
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
  var actions2 = {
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
  var selectors2 = {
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
  var storeConfig2 = { reducer: reducer2, actions: actions2, selectors: selectors2 };
  var authStore = (0, import_data3.createReduxStore)(
    AUTH_STORE_NAME,
    storeConfig2
  );
  if (!(0, import_data3.select)(authStore)) {
    (0, import_data3.register)(authStore);
  }

  // packages/block-components/src/auth/use-auth-modal.ts
  function openAuthModal(opts) {
    (0, import_data4.dispatch)(authStore).openModal(opts);
  }

  // packages/block-components/src/earn-rules/earn-rules.ts
  var import_api_fetch3 = __toESM(require_api_fetch(), 1);
  var import_react = __toESM(require_react(), 1);

  // packages/block-components/src/rewards/not-enrolled-error.ts
  function isNotEnrolledError2(err) {
    if (!err || typeof err !== "object") {
      return false;
    }
    const error = err;
    const message = typeof error.message === "string" ? error.message.toLowerCase() : "";
    return error.status === 404 || error.code === "spend-rules-claim" || error.code === "no_contact_uuid" || error.data?.status === 404 || message.includes("not found");
  }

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
  function getSignupCredits(rules) {
    const rule = rules.find((r2) => r2.type.value === "CREATE_ACCOUNT");
    const credits = Number(rule?.credits?.value);
    return Number.isFinite(credits) && credits > 0 ? credits : null;
  }
  function useEarnRules(enabled, refreshKey) {
    const [earnRules, setEarnRules] = (0, import_react.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react.useState)(true);
    const [error, setError] = (0, import_react.useState)(null);
    const [hasLoaded, setHasLoaded] = (0, import_react.useState)(false);
    (0, import_react.useEffect)(() => {
      if (!enabled) {
        setIsLoading(false);
        return;
      }
      (0, import_api_fetch3.default)({ path: "/leat/v1/earn-rules" }).then(setEarnRules).catch((err) => {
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

  // packages/block-components/src/hooks/use-cart.ts
  var import_data6 = __toESM(require_data(), 1);

  // packages/block-components/src/store/cart-store.ts
  var import_data5 = __toESM(require_data(), 1);

  // packages/shared/src/queries/client.ts
  var import_api_fetch4 = __toESM(require_api_fetch(), 1);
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
  import_api_fetch4.default.use(nonceResponseMiddleware);
  import_api_fetch4.default.use(wcStoreApiNonceMiddleware);
  import_api_fetch4.default.use(logMiddleware);
  if (window.leat?.nonce) {
    import_api_fetch4.default.use(import_api_fetch4.default.createNonceMiddleware(window.leat.nonce));
  } else {
    console.warn(
      "Leat: No REST nonce found. Authenticated leat/v1 requests may fail."
    );
  }
  import_api_fetch4.default.setNonce = setNonce;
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
    return (0, import_api_fetch4.default)({ path, method, data, ...options }).then((data2) => {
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

  // packages/block-components/src/store/cart-store.ts
  var DEFAULT_STATE3 = {
    cart: null,
    isLoading: false,
    error: null
  };
  var actions3 = {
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
  var selectors3 = {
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
          const errorMessage = error instanceof Error ? error.message : "Failed to load cart";
          setError(errorMessage);
        } finally {
          setLoading(false);
        }
      }
    };
  };
  function reducer3(state = DEFAULT_STATE3, action) {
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
  var storeConfig3 = {
    reducer: reducer3,
    actions: actions3,
    selectors: selectors3,
    resolvers: createResolvers2(import_data5.dispatch, import_data5.select)
  };
  var cartStore = (0, import_data5.createReduxStore)(
    CART_STORE_NAME,
    storeConfig3
  );
  if (!(0, import_data5.select)(cartStore)) {
    (0, import_data5.register)(cartStore);
  }

  // packages/block-components/src/hooks/use-cart.ts
  function selectWooCartCoupons(select6) {
    const key = window.wc?.wcBlocksData?.CART_STORE_KEY;
    if (!key) {
      return null;
    }
    try {
      const store = select6(key);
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
    return (0, import_data6.useSelect)(
      (select6) => {
        if (!enabled) {
          return EMPTY_COUPONS;
        }
        return selectWooCartCoupons(select6) ?? // getCart (not getCoupons) is the selector with the resolver that loads the cart.
        select6(CART_STORE_NAME).getCart()?.coupons ?? EMPTY_COUPONS;
      },
      [enabled]
    );
  }
  var EMPTY_COUPONS = [];

  // packages/block-components/src/hooks/use-enrollment.ts
  var import_react2 = __toESM(require_react(), 1);
  var import_data7 = __toESM(require_data(), 1);
  function useEnrollment() {
    const data = (0, import_data7.useSelect)((select6) => {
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
      } = select6(ENROLLMENT_STORE_NAME);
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

  // packages/block-components/src/rewards/reward-coupons.ts
  var import_api_fetch6 = __toESM(require_api_fetch(), 1);
  var import_react3 = __toESM(require_react(), 1);

  // packages/block-components/src/rewards/redeem-reward.ts
  var import_api_fetch5 = __toESM(require_api_fetch(), 1);
  var REWARD_REDEEMED_EVENT = "leat:reward-redeemed";
  async function redeemReward(ruleId, productId) {
    const response = await (0, import_api_fetch5.default)({
      path: `/leat/v1/spend-rules/${ruleId}/redeem`,
      method: "POST",
      ...productId !== void 0 ? { data: { productId } } : {}
    });
    window.dispatchEvent(new CustomEvent(REWARD_REDEEMED_EVENT));
    return response;
  }

  // packages/block-components/src/rewards/reward-coupons.ts
  function useRewardCoupons({
    enabled = true
  } = {}) {
    const { status, isLoading: enrollmentLoading } = useEnrollment();
    const [coupons, setCoupons] = (0, import_react3.useState)([]);
    const [giftcards, setGiftcards] = (0, import_react3.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react3.useState)(true);
    const [error, setError] = (0, import_react3.useState)(null);
    const refetch = (0, import_react3.useCallback)(async () => {
      if (enrollmentLoading) {
        return;
      }
      if (status === "guest" || status === "loggedInNotEnrolled" || !enabled) {
        setIsLoading(false);
        return;
      }
      try {
        const response = await (0, import_api_fetch6.default)({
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
    (0, import_react3.useEffect)(() => {
      void refetch();
    }, [refetch]);
    (0, import_react3.useEffect)(() => {
      const refreshCoupons = () => void refetch();
      window.addEventListener(REWARD_REDEEMED_EVENT, refreshCoupons);
      return () => {
        window.removeEventListener(REWARD_REDEEMED_EVENT, refreshCoupons);
      };
    }, [refetch]);
    return { coupons, giftcards, isLoading, error, refetch };
  }

  // packages/block-components/src/rewards/spend-rules.ts
  var import_api_fetch7 = __toESM(require_api_fetch(), 1);
  var import_react4 = __toESM(require_react(), 1);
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
    const [spendRules, setSpendRules] = (0, import_react4.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react4.useState)(true);
    const [error, setError] = (0, import_react4.useState)(null);
    const [hasReceivedData, setHasReceivedData] = (0, import_react4.useState)(false);
    const refetch = (0, import_react4.useCallback)(async () => {
      if (enrollmentLoading || !enabled) {
        return;
      }
      if (status !== "enrolled" && !includeNotEnrolled) {
        setIsLoading(false);
        setHasReceivedData(true);
        return;
      }
      try {
        const rules = await (0, import_api_fetch7.default)({
          path: "/leat/v1/spend-rules"
        });
        const orderedRules = rules.sort(
          (a, b) => (b.creditCost.value ?? 0) - (a.creditCost.value ?? 0)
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
    (0, import_react4.useEffect)(() => {
      void refetch();
    }, [refetch]);
    return { spendRules, isLoading, error, hasReceivedData, refetch };
  }

  // packages/block-components/src/tiers/tiers.ts
  var import_api_fetch8 = __toESM(require_api_fetch(), 1);
  var import_react5 = __toESM(require_react(), 1);
  var sortTiers = (tiers, order) => {
    const highestFirst = [...tiers].sort((a, b) => a.position - b.position);
    return order === "highToLow" ? highestFirst : highestFirst.reverse();
  };
  var determineTierBadge = (tierPosition, currentTierPosition) => {
    if (currentTierPosition === null) return null;
    if (tierPosition === currentTierPosition) return "active";
    if (tierPosition > currentTierPosition) return "achieved";
    return null;
  };
  function useTiers(enabled, order, refreshKey) {
    const [tiers, setTiers] = (0, import_react5.useState)([]);
    const [isLoading, setIsLoading] = (0, import_react5.useState)(true);
    const [error, setError] = (0, import_react5.useState)(null);
    (0, import_react5.useEffect)(() => {
      if (!enabled) {
        setIsLoading(false);
        return;
      }
      (0, import_api_fetch8.default)({ path: "/leat/v1/tiers" }).then((response) => {
        setTiers(sortTiers(response.tiers, order));
      }).catch((err) => {
        console.error("[Tiers List] API Error:", err);
        setError(err.message || "Failed to load tiers");
      }).finally(() => setIsLoading(false));
    }, [enabled, order, refreshKey]);
    return { tiers, isLoading, error };
  }

  // packages/pulse/build-module/pulse.mjs
  var import_data11 = __toESM(require_data(), 1);
  var import_i18n24 = __toESM(require_i18n(), 1);
  var import_react29 = __toESM(require_react(), 1);

  // packages/pulse/build-module/drawer.mjs
  var import_i18n4 = __toESM(require_i18n(), 1);
  var import_react6 = __toESM(require_react(), 1);

  // packages/pulse/build-module/icons.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var base = {
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    strokeWidth: 2,
    strokeLinecap: "round",
    strokeLinejoin: "round",
    "aria-hidden": true,
    focusable: false
  };
  var GiftIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("svg", { ...base, width: "16", height: "16", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("rect", { x: "3", y: "8", width: "18", height: "4" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M12 8v13M5 12v9h14v-9M8 8a2.5 2.5 0 110-5c2 0 4 5 4 5s2-5 4-5a2.5 2.5 0 110 5" })
  ] });
  var CloseIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("svg", { ...base, width: "16", height: "16", strokeWidth: 2.4, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M6 6l12 12M18 6L6 18" }) });
  var TagIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("svg", { ...base, width: "16", height: "16", children: [
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M3 12V3h9l9 9-9 9z" }),
    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("circle", { cx: "7.5", cy: "7.5", r: "1.2" })
  ] });
  var CheckIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("svg", { ...base, width: "15", height: "15", strokeWidth: 2.6, children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M5 12l5 5 9-10" }) });
  var CrownIcon = () => /* @__PURE__ */ (0, import_jsx_runtime.jsx)("svg", { ...base, width: "14", height: "14", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M3 8l4.5 4L12 5l4.5 7L21 8l-2 11H5z" }) });

  // packages/pulse/build-module/drawer.mjs
  var import_jsx_runtime2 = __toESM(require_jsx_runtime(), 1);
  var FOCUSABLE = 'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])';
  var Drawer = ({ title, onClose, children }) => {
    const titleId = (0, import_react6.useId)();
    const panelRef = (0, import_react6.useRef)(null);
    const closeRef = (0, import_react6.useRef)(null);
    const onCloseRef = (0, import_react6.useRef)(onClose);
    onCloseRef.current = onClose;
    (0, import_react6.useEffect)(() => {
      closeRef.current?.focus();
      const { body, documentElement } = document;
      const previousBodyOverflow = body.style.overflow;
      const previousHtmlOverflow = documentElement.style.overflow;
      body.style.overflow = "hidden";
      documentElement.style.overflow = "hidden";
      const handleKey = (event) => {
        const panel = panelRef.current;
        if (!panel) return;
        const active = document.activeElement;
        const focusInPanel = Boolean(active && panel.contains(active));
        const focusInOtherDialog = !focusInPanel && Boolean(active?.closest?.('[role="dialog"], [aria-modal="true"]'));
        if (focusInOtherDialog) {
          return;
        }
        if (event.key === "Escape") {
          event.preventDefault();
          onCloseRef.current();
          return;
        }
        if (event.key !== "Tab") return;
        const focusable = Array.from(
          panel.querySelectorAll(FOCUSABLE)
        ).filter((el) => el.tabIndex !== -1 && el.offsetParent !== null);
        if (focusable.length === 0) return;
        const first = focusable[0];
        const last = focusable[focusable.length - 1];
        if (!focusInPanel) {
          event.preventDefault();
          first.focus();
        } else if (event.shiftKey && active === first) {
          event.preventDefault();
          last.focus();
        } else if (!event.shiftKey && active === last) {
          event.preventDefault();
          first.focus();
        }
      };
      document.addEventListener("keydown", handleKey);
      return () => {
        document.removeEventListener("keydown", handleKey);
        body.style.overflow = previousBodyOverflow;
        documentElement.style.overflow = previousHtmlOverflow;
      };
    }, []);
    return /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(import_jsx_runtime2.Fragment, { children: [
      /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
        "div",
        {
          className: "leat-pulse__scrim",
          onClick: () => onCloseRef.current(),
          "aria-hidden": "true"
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)(
        "div",
        {
          ref: panelRef,
          className: "leat-pulse__drawer",
          role: "dialog",
          "aria-modal": "true",
          "aria-labelledby": titleId,
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime2.jsxs)("div", { className: "leat-pulse__drawer-header", children: [
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("h2", { id: titleId, className: "leat-pulse__drawer-title", children: title }),
              /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(
                "button",
                {
                  ref: closeRef,
                  type: "button",
                  className: "leat-pulse__icon-button leat-pulse__drawer-close",
                  onClick: () => onCloseRef.current(),
                  "aria-label": (0, import_i18n4.__)("Close loyalty program", "leat-crm"),
                  children: /* @__PURE__ */ (0, import_jsx_runtime2.jsx)(CloseIcon, {})
                }
              )
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime2.jsx)("div", { className: "leat-pulse__drawer-body", children })
          ]
        }
      )
    ] });
  };

  // packages/shared/src/queries/leat/queries.ts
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
  async function calculateProductPoints(productId) {
    const { data, error } = await api.get(
      `/leat/v1/points/calculate-product?product_id=${productId}`
    );
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data?.points ?? 0;
  }

  // packages/pulse/build-module/hooks.mjs
  var import_data8 = __toESM(require_data(), 1);
  var import_react7 = __toESM(require_react(), 1);
  function useEnrollmentResolved() {
    return (0, import_data8.useSelect)(
      (select6) => Boolean(
        select6(ENROLLMENT_STORE_NAME).hasFinishedResolution("getContact", [])
      ),
      []
    );
  }
  function useRefetchCart() {
    const { invalidateResolution } = (0, import_data8.useDispatch)(CART_STORE_NAME);
    return (0, import_react7.useCallback)(
      () => invalidateResolution("getCart", []),
      [invalidateResolution]
    );
  }
  function useProductPoints(productId) {
    const [points, setPoints] = (0, import_react7.useState)(null);
    (0, import_react7.useEffect)(() => {
      if (!productId) {
        setPoints(null);
        return;
      }
      let cancelled = false;
      calculateProductPoints(productId).then((value) => {
        if (!cancelled) setPoints(value);
      }).catch(() => {
        if (!cancelled) setPoints(null);
      });
      return () => {
        cancelled = true;
      };
    }, [productId]);
    return points;
  }

  // packages/pulse/build-module/sections/balance-card.mjs
  var import_i18n6 = __toESM(require_i18n(), 1);

  // packages/pulse/build-module/state.mjs
  var import_i18n5 = __toESM(require_i18n(), 1);
  function pulseReducer(view, action) {
    switch (action.type) {
      case "open":
        return "drawer";
      case "close":
      case "dismiss":
        return "launcher";
      default:
        return view;
    }
  }
  var DISMISSED_STORAGE_KEY = "leat-pulse:dismissed";
  function readInitialView(storage) {
    try {
      return storage?.getItem(DISMISSED_STORAGE_KEY) === "1" ? "launcher" : "toast";
    } catch {
      return "toast";
    }
  }
  function persistView(storage, view) {
    if (view === "toast") {
      return;
    }
    try {
      storage?.setItem(DISMISSED_STORAGE_KEY, "1");
    } catch {
    }
  }
  var normalizeCode = (code) => code.trim().toLowerCase();
  function findAppliedRewardCoupons(cartCoupons, rewardCoupons) {
    const inCart = new Set(cartCoupons.map((c) => normalizeCode(c.code)));
    const applied = /* @__PURE__ */ new Map();
    for (const coupon of rewardCoupons) {
      if (coupon.type === "spend_rule" && inCart.has(normalizeCode(coupon.code))) {
        applied.set(coupon.rule.id, coupon);
      }
    }
    return applied;
  }
  function findUnappliedRewardCoupons(cartCoupons, rewardCoupons) {
    const inCart = new Set(cartCoupons.map((c) => normalizeCode(c.code)));
    const owned = /* @__PURE__ */ new Map();
    for (const coupon of rewardCoupons) {
      if (coupon.type === "spend_rule" && !inCart.has(normalizeCode(coupon.code)) && !owned.has(coupon.rule.id)) {
        owned.set(coupon.rule.id, coupon);
      }
    }
    return owned;
  }
  function isRedeemable(rule, credits) {
    const cost = getRewardCost(rule);
    return rule.offlineOnly?.value !== "on" && cost > 0 && credits >= cost;
  }
  function getRewardCost(rule) {
    const cost = Number(rule.creditCost?.value);
    return Number.isFinite(cost) ? cost : 0;
  }
  function pickBestReward(rules, credits) {
    const redeemable = rules.filter((rule) => isRedeemable(rule, credits)).sort((a, b) => getRewardCost(b) - getRewardCost(a));
    return redeemable[0] ?? null;
  }
  function isPointsUnavailable(status, signedIn) {
    return signedIn && status === "guest";
  }
  var isSignedIn = () => window.leat?.loggedIn === "1";
  var formatNumber = (value) => Math.round(value).toLocaleString();
  var balanceMessage = ({ credits, creditsCurrency }) => (0, import_i18n5.sprintf)(
    /* translators: 1: number of points, 2: the store's name for points */
    (0, import_i18n5.__)("You have %1$s %2$s", "leat-crm"),
    formatNumber(credits),
    creditsCurrency
  );
  function getToastMessage(input) {
    const {
      status,
      pageType,
      creditsCurrency,
      signupCredits,
      productPoints,
      bestRewardLabel,
      appliedRewardLabel
    } = input;
    if (status !== "enrolled") {
      return signupCredits ? (0, import_i18n5.sprintf)(
        /* translators: 1: number of points, 2: the store's name for points */
        (0, import_i18n5.__)("Join our loyalty program and get %1$s %2$s", "leat-crm"),
        formatNumber(signupCredits),
        creditsCurrency
      ) : (0, import_i18n5.sprintf)(
        /* translators: %s: the store's name for points */
        (0, import_i18n5.__)("Join our loyalty program and earn %s", "leat-crm"),
        creditsCurrency
      );
    }
    if (pageType === "product" && productPoints && productPoints > 0) {
      return (0, import_i18n5.sprintf)(
        /* translators: 1: number of points, 2: the store's name for points */
        (0, import_i18n5.__)("Earn %1$s %2$s on this product", "leat-crm"),
        formatNumber(productPoints),
        creditsCurrency
      );
    }
    if (pageType === "cart") {
      if (appliedRewardLabel) {
        return (0, import_i18n5.sprintf)(
          /* translators: %s: reward name */
          (0, import_i18n5.__)("%s is applied to your cart", "leat-crm"),
          appliedRewardLabel
        );
      }
      if (bestRewardLabel) {
        return (0, import_i18n5.sprintf)(
          /* translators: %s: reward name */
          (0, import_i18n5.__)("You can use %s on this cart", "leat-crm"),
          bestRewardLabel
        );
      }
      return balanceMessage(input);
    }
    if (bestRewardLabel) {
      return (0, import_i18n5.sprintf)(
        /* translators: %s: reward name */
        (0, import_i18n5.__)("You can redeem %s", "leat-crm"),
        bestRewardLabel
      );
    }
    return balanceMessage(input);
  }
  function getLauncherLabel(input) {
    if (input.pointsUnavailable) {
      return (0, import_i18n5.__)("Loyalty Program", "leat-crm");
    }
    if (input.status !== "enrolled") {
      return (0, import_i18n5.__)("Join & earn", "leat-crm");
    }
    return (0, import_i18n5.sprintf)(
      /* translators: 1: number of points, 2: the store's name for points */
      (0, import_i18n5.__)("%1$s %2$s", "leat-crm"),
      formatNumber(input.credits),
      input.creditsCurrency
    );
  }
  function getAlert(input) {
    const {
      status,
      pageType,
      credits,
      creditsCurrency,
      productPoints,
      bestRewardLabel,
      appliedRewardLabel
    } = input;
    if (status !== "enrolled") {
      return null;
    }
    if (pageType === "product" && productPoints && productPoints > 0) {
      return {
        tone: "info",
        text: (0, import_i18n5.sprintf)(
          /* translators: 1: number of points, 2: the store's name for points, 3: the balance after the order */
          (0, import_i18n5.__)(
            "You'll earn %1$s %2$s on this product. Your balance becomes %3$s.",
            "leat-crm"
          ),
          formatNumber(productPoints),
          creditsCurrency,
          formatNumber(credits + productPoints)
        )
      };
    }
    if (pageType === "cart") {
      if (appliedRewardLabel) {
        return {
          tone: "success",
          text: (0, import_i18n5.sprintf)(
            /* translators: %s: reward name */
            (0, import_i18n5.__)("%s is applied to your cart", "leat-crm"),
            appliedRewardLabel
          )
        };
      }
      if (bestRewardLabel) {
        return {
          tone: "info",
          text: (0, import_i18n5.sprintf)(
            /* translators: %s: reward name */
            (0, import_i18n5.__)("%s is available for this cart", "leat-crm"),
            bestRewardLabel
          )
        };
      }
    }
    return null;
  }
  function getGuestPerks(rules, labelFor, creditsCurrency) {
    const perks = [];
    const ordered = [...rules].sort(
      (a, b) => Number(b.type.value === "CREATE_ACCOUNT") - Number(a.type.value === "CREATE_ACCOUNT")
    );
    for (const rule of ordered) {
      const credits = Number(rule.credits?.value) || 0;
      if (rule.type.value === "CREATE_ACCOUNT" && credits) {
        perks.push(
          (0, import_i18n5.sprintf)(
            /* translators: 1: number of points, 2: the store's name for points */
            (0, import_i18n5.__)("%1$s %2$s when you join", "leat-crm"),
            formatNumber(credits),
            creditsCurrency
          )
        );
      } else if (credits) {
        perks.push(
          (0, import_i18n5.sprintf)(
            /* translators: 1: earn rule name, 2: number of points, 3: the store's name for points */
            (0, import_i18n5.__)("%1$s: %2$s %3$s", "leat-crm"),
            labelFor(rule),
            formatNumber(credits),
            creditsCurrency
          )
        );
      } else {
        perks.push(labelFor(rule));
      }
      if (perks.length === 3) {
        break;
      }
    }
    return perks;
  }
  function pickOnBrandColor(computedColor) {
    const match = computedColor.match(/rgba?\(\s*([\d.]+)[,\s]+([\d.]+)[,\s]+([\d.]+)/);
    if (!match) {
      return "#fff";
    }
    const [r2, g, b] = match.slice(1, 4).map((channel) => {
      const c = Number(channel) / 255;
      return c <= 0.03928 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
    });
    const luminance = 0.2126 * r2 + 0.7152 * g + 0.0722 * b;
    return 1.05 / (luminance + 0.05) >= (luminance + 0.05) / 0.063 ? "#fff" : "#1d1d22";
  }

  // packages/pulse/build-module/sections/balance-card.mjs
  var import_jsx_runtime3 = __toESM(require_jsx_runtime(), 1);
  var attribute = (contact, key) => {
    const value = contact?.attributes?.[key];
    return typeof value === "string" ? value.trim() : "";
  };
  var BalanceCard = ({
    contact,
    tier,
    credits,
    creditsCurrency
  }) => {
    const firstName = attribute(contact, "firstname");
    const walletUrl = attribute(contact, "add_to_wallet");
    return /* @__PURE__ */ (0, import_jsx_runtime3.jsxs)("section", { className: "leat-pulse__card leat-pulse__balance", "aria-live": "polite", children: [
      /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "leat-pulse__balance-greeting", children: firstName ? (0, import_i18n6.sprintf)(
        /* translators: %s: the customer's first name */
        (0, import_i18n6.__)("Hey %s, you have", "leat-crm"),
        firstName
      ) : (0, import_i18n6.__)("You have", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "leat-pulse__balance-points", children: (0, import_i18n6.sprintf)(
        /* translators: 1: number of points, 2: the store's name for points */
        (0, import_i18n6.__)("%1$s %2$s", "leat-crm"),
        formatNumber(credits),
        creditsCurrency
      ) }),
      tier?.name && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)("p", { className: "leat-pulse__balance-tier", children: tier.name }),
      walletUrl && /* @__PURE__ */ (0, import_jsx_runtime3.jsx)(
        "a",
        {
          className: "leat-pulse__balance-link",
          href: walletUrl,
          target: "_blank",
          rel: "noopener noreferrer",
          children: (0, import_i18n6.__)("Add Wallet Pass", "leat-crm")
        }
      )
    ] });
  };

  // packages/earn-rules-list/src/context.tsx
  var import_react8 = __toESM(require_react(), 1);
  var import_jsx_runtime4 = __toESM(require_jsx_runtime(), 1);
  var EarnRulesContext = (0, import_react8.createContext)(void 0);
  var EarnRulesProvider = ({ children, value }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime4.jsx)(EarnRulesContext.Provider, { value, children });
  };
  function useEarnRulesContext() {
    const context = (0, import_react8.useContext)(EarnRulesContext);
    if (context === void 0) {
      throw new Error("useEarnRulesContext must be used within an EarnRulesProvider");
    }
    return context;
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
  var import_react9 = __toESM(require_react(), 1);
  function setRef(ref, value) {
    if (typeof ref === "function") {
      ref(value);
    } else if (ref) {
      ref.current = value;
    }
  }
  function isValidElementWithRef(element) {
    if (!element) return false;
    if (!(0, import_react9.isValidElement)(element)) return false;
    if ("ref" in element.props) return true;
    if ("ref" in element) return true;
    return false;
  }
  function getRefProperty(element) {
    if (!isValidElementWithRef(element)) return null;
    const props = __spreadValues({}, element.props);
    return props.ref || element.ref;
  }
  function mergeProps(base2, overrides) {
    const props = __spreadValues({}, base2);
    for (const key in overrides) {
      if (!hasOwnProperty(overrides, key)) continue;
      if (key === "className") {
        const prop = "className";
        props[prop] = base2[prop] ? `${base2[prop]} ${overrides[prop]}` : overrides[prop];
        continue;
      }
      if (key === "style") {
        const prop = "style";
        props[prop] = base2[prop] ? __spreadValues(__spreadValues({}, base2[prop]), overrides[prop]) : overrides[prop];
        continue;
      }
      const overrideValue = overrides[key];
      if (typeof overrideValue === "function" && key.startsWith("on")) {
        const baseValue = base2[key];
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
  var React2 = __toESM(require_react(), 1);
  var import_react10 = __toESM(require_react(), 1);
  var _React = __spreadValues({}, React2);
  var useReactId = _React.useId;
  var useReactDeferredValue = _React.useDeferredValue;
  var useReactInsertionEffect = _React.useInsertionEffect;
  var useSafeLayoutEffect = canUseDOM ? import_react10.useLayoutEffect : import_react10.useEffect;
  function useEvent(callback) {
    const ref = (0, import_react10.useRef)(() => {
      throw new Error("Cannot call an event handler while rendering.");
    });
    if (useReactInsertionEffect) {
      useReactInsertionEffect(() => {
        ref.current = callback;
      });
    } else {
      ref.current = callback;
    }
    return (0, import_react10.useCallback)((...args) => {
      var _a;
      return (_a = ref.current) == null ? void 0 : _a.call(ref, ...args);
    }, []);
  }
  function useMergeRefs(...refs) {
    return (0, import_react10.useMemo)(() => {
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
    const [tagName, setTagName] = (0, import_react10.useState)(() => stringOrUndefined(type));
    useSafeLayoutEffect(() => {
      const element = refOrElement && "current" in refOrElement ? refOrElement.current : refOrElement;
      setTagName((element == null ? void 0 : element.tagName.toLowerCase()) || stringOrUndefined(type));
    }, [refOrElement, type]);
    return tagName;
  }
  function useMetadataProps(props, key, value) {
    const parent = props.onLoadedMetadataCapture;
    const onLoadedMetadataCapture = (0, import_react10.useMemo)(() => {
      return Object.assign(() => {
      }, __spreadProps(__spreadValues({}, parent), { [key]: value }));
    }, [parent, key, value]);
    return [parent == null ? void 0 : parent[key], { onLoadedMetadataCapture }];
  }

  // node_modules/.pnpm/@ariakit+react-core@0.4.19_react-dom@19.1.1_react@19.1.1__react@19.1.1/node_modules/@ariakit/react-core/esm/__chunks/VOQWLFSQ.js
  var React3 = __toESM(require_react(), 1);
  var import_jsx_runtime5 = __toESM(require_jsx_runtime(), 1);
  function forwardRef2(render) {
    const Role = React3.forwardRef((props, ref) => render(__spreadProps(__spreadValues({}, props), { ref })));
    Role.displayName = render.displayName || render.name;
    return Role;
  }
  function createElement(Type, props) {
    const _a = props, { wrapElement, render } = _a, rest = __objRest(_a, ["wrapElement", "render"]);
    const mergedRef = useMergeRefs(props.ref, getRefProperty(render));
    let element;
    if (React3.isValidElement(render)) {
      const renderProps = __spreadProps(__spreadValues({}, render.props), { ref: mergedRef });
      element = React3.cloneElement(render, mergeProps(rest, renderProps));
    } else if (render) {
      element = render(rest);
    } else {
      element = /* @__PURE__ */ (0, import_jsx_runtime5.jsx)(Type, __spreadValues({}, rest));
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
  var import_react11 = __toESM(require_react(), 1);
  var FocusableContext = (0, import_react11.createContext)(true);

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
  var import_react12 = __toESM(require_react(), 1);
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
      const ref = (0, import_react12.useRef)(null);
      (0, import_react12.useEffect)(() => {
        if (!focusable) return;
        if (hasInstalledGlobalEventListeners) return;
        addGlobalEventListener("mousedown", onGlobalMouseDown, true);
        addGlobalEventListener("keydown", onGlobalKeyDown, true);
        hasInstalledGlobalEventListeners = true;
      }, [focusable]);
      if (isSafariBrowser) {
        (0, import_react12.useEffect)(() => {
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
      const [focusVisible, setFocusVisible] = (0, import_react12.useState)(false);
      (0, import_react12.useEffect)(() => {
        if (!focusable) return;
        if (trulyDisabled && focusVisible) {
          setFocusVisible(false);
        }
      }, [focusable, trulyDisabled, focusVisible]);
      (0, import_react12.useEffect)(() => {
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
      const autoFocusOnShow = (0, import_react12.useContext)(FocusableContext);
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
      const style = (0, import_react12.useMemo)(() => {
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
  var import_react13 = __toESM(require_react(), 1);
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
      const ref = (0, import_react13.useRef)(null);
      const [isNativeButton, setIsNativeButton] = (0, import_react13.useState)(false);
      (0, import_react13.useEffect)(() => {
        if (!ref.current) return;
        setIsNativeButton(isButton(ref.current));
      }, []);
      const [active, setActive] = (0, import_react13.useState)(false);
      const activeRef = (0, import_react13.useRef)(false);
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
  var import_react14 = __toESM(require_react(), 1);
  var TagName3 = "button";
  var useButton = createHook(
    function useButton2(props) {
      const ref = (0, import_react14.useRef)(null);
      const tagName = useTagName(ref, TagName3);
      const [isNativeButton, setIsNativeButton] = (0, import_react14.useState)(
        () => !!tagName && isButton({ tagName, type: props.type })
      );
      (0, import_react14.useEffect)(() => {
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
  var import_react16 = __toESM(require_react(), 1);
  var import_jsx_runtime6 = __toESM(require_jsx_runtime(), 1);
  var Button3 = (0, import_react16.forwardRef)(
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
      const buttonChildren = removeTextWrap ? props.children : /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("div", { className: "leat-block-components-button__text", children: props.children });
      if (renderAs === "span") {
        return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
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
        return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
          Button,
          {
            render: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
              "a",
              {
                ref,
                href: props.href,
                target: props.target,
                rel: props.rel,
                children: /* @__PURE__ */ (0, import_jsx_runtime6.jsx)("div", { className: "leat-block-components-button__text", children })
              }
            ),
            className: buttonClassName,
            ...rest
          }
        );
      }
      return /* @__PURE__ */ (0, import_jsx_runtime6.jsx)(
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

  // packages/block-components/src/components/variable-autocomplete.tsx
  var import_components = __toESM(require_components(), 1);
  var import_i18n7 = __toESM(require_i18n(), 1);
  var import_jsx_runtime7 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-badge.tsx
  var import_jsx_runtime8 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/variable-rich-text.tsx
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_jsx_runtime9 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/insert-variable-toolbar.tsx
  var import_components2 = __toESM(require_components(), 1);
  var import_i18n8 = __toESM(require_i18n(), 1);
  var import_jsx_runtime10 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_react17 = __toESM(require_react(), 1);

  // packages/block-components/src/skeleton/index.tsx
  var import_jsx_runtime11 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/skeleton/patterns/paragraph.tsx
  var import_jsx_runtime12 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item/index.tsx
  var import_jsx_runtime13 = __toESM(require_jsx_runtime(), 1);
  var ItemContext = (0, import_react17.createContext)(null);
  var Item = ({
    children,
    variant = "default",
    size = "default",
    className,
    style,
    onClick
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)(ItemContext.Provider, { value: { variant, size }, children: /* @__PURE__ */ (0, import_jsx_runtime13.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)("div", { className: clsx_default("leat-item__media", className), "data-slot": "item-media", children });
  };
  var ItemContent = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)("div", { className: clsx_default("leat-item__content", className), "data-slot": "item-content", children });
  };
  var ItemLabel = ({
    children,
    as: Component = "h4",
    className
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)(Component, { className: clsx_default("leat-item__label", className), "data-slot": "item-label", children });
  };
  var ItemMeta = ({
    children,
    variant = "default",
    className,
    style
  }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)("div", { className: clsx_default("leat-item__actions", className), "data-slot": "item-actions", children });
  };
  var ItemError = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)("div", { className: clsx_default("leat-item__error", className), "data-slot": "item-error", children });
  };
  var ItemDescription = ({ children, className }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime13.jsx)(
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
  var import_i18n11 = __toESM(require_i18n(), 1);

  // packages/block-components/src/components/item-card-controls/button-text-controls.tsx
  var import_components3 = __toESM(require_components(), 1);
  var import_i18n9 = __toESM(require_i18n(), 1);
  var import_jsx_runtime14 = __toESM(require_jsx_runtime(), 1);
  var BUTTON_CONFIG = {
    join: {
      label: (0, import_i18n9.__)("Join Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the button for non-enrolled users", "leat-crm"),
      default: "Join Program"
    },
    signIn: {
      label: (0, import_i18n9.__)("Sign In Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the button for guest users", "leat-crm"),
      default: "Sign In to Claim"
    },
    claim: {
      label: (0, import_i18n9.__)("Claim Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the button for claimable actions", "leat-crm"),
      default: "Claim"
    },
    claimed: {
      label: (0, import_i18n9.__)("Claimed Status Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown when an action has been claimed", "leat-crm"),
      default: "Claimed"
    },
    automatic: {
      label: (0, import_i18n9.__)("Automatic Status Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown for automatically tracked actions", "leat-crm"),
      default: "Automatic"
    },
    birthday: {
      label: (0, import_i18n9.__)("Birthday Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown when a customer can add their birthday", "leat-crm"),
      default: "Add your birthday"
    },
    subscribe: {
      label: (0, import_i18n9.__)("Subscribe Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown when a member can sign up for the newsletter", "leat-crm"),
      default: "Subscribe"
    },
    redeem: {
      label: (0, import_i18n9.__)("Redeem Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the redeem button", "leat-crm"),
      default: "Redeem"
    },
    insufficientCredits: {
      label: (0, import_i18n9.__)("Insufficient Points Message", "leat-crm"),
      help: (0, import_i18n9.__)("Message shown when user cannot afford a reward", "leat-crm"),
      default: "Insufficient credits"
    },
    viewDetails: {
      label: (0, import_i18n9.__)("View Details Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the view details button", "leat-crm"),
      default: "View Details"
    },
    voucherTerms: {
      label: (0, import_i18n9.__)("Reward Terms Link Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the reward terms link in the card header", "leat-crm"),
      default: "Reward terms"
    },
    copyCode: {
      label: (0, import_i18n9.__)("Copy Code Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the copy-to-clipboard button", "leat-crm"),
      default: "Copy code"
    },
    addToCart: {
      label: (0, import_i18n9.__)("Add to Cart Button Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the button that adds the reward product + coupon to the cart", "leat-crm"),
      default: "Add to cart"
    },
    current: {
      label: (0, import_i18n9.__)("Current Tier Status Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on the current tier indicator", "leat-crm"),
      default: "Current Tier"
    },
    locationOnly: {
      label: (0, import_i18n9.__)("Location Only Text", "leat-crm"),
      help: (0, import_i18n9.__)("Text shown on rewards that can only be claimed at a physical location", "leat-crm"),
      default: "Claimable on location only"
    }
  };

  // packages/block-components/src/components/item-card-controls/button-color-controls.tsx
  var import_i18n10 = __toESM(require_i18n(), 1);
  var import_block_editor2 = __toESM(require_block_editor(), 1);
  var import_jsx_runtime15 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/item-card-controls/index.tsx
  var import_jsx_runtime16 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/coupon-code.tsx
  var import_react18 = __toESM(require_react(), 1);
  var import_i18n12 = __toESM(require_i18n(), 1);
  var import_jsx_runtime17 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/reward-giftcard.tsx
  var import_i18n13 = __toESM(require_i18n(), 1);
  var import_jsx_runtime18 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/components/modal.tsx
  var import_i18n14 = __toESM(require_i18n(), 1);
  var import_react19 = __toESM(require_react(), 1);
  var import_react_dom = __toESM(require_react_dom(), 1);
  var import_jsx_runtime19 = __toESM(require_jsx_runtime(), 1);
  var FOCUSABLE_SELECTOR = 'a[href], area[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), iframe, object, embed, [tabindex]:not([tabindex="-1"]), [contenteditable="true"]';
  var Modal = ({
    isOpen,
    onClose,
    title,
    children,
    className = "",
    closeAriaLabel
  }) => {
    const dialogRef = (0, import_react19.useRef)(null);
    const previouslyFocused = (0, import_react19.useRef)(null);
    const onCloseRef = (0, import_react19.useRef)(onClose);
    onCloseRef.current = onClose;
    (0, import_react19.useEffect)(() => {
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
    const dialog = /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
      "div",
      {
        className: "leat-modal__overlay",
        onClick: (e) => {
          if (e.target === e.currentTarget) {
            onClose();
          }
        },
        role: "presentation",
        children: /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(
          "div",
          {
            ref: dialogRef,
            className: `leat-modal ${className}`.trim(),
            role: "dialog",
            "aria-modal": "true",
            "aria-label": typeof title === "string" ? title : void 0,
            tabIndex: -1,
            children: [
              title && /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)("div", { className: "leat-modal__header", children: [
                /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("h2", { className: "leat-modal__title", children: title }),
                /* @__PURE__ */ (0, import_jsx_runtime19.jsx)(
                  "button",
                  {
                    type: "button",
                    className: "leat-modal__close",
                    onClick: onClose,
                    "aria-label": closeAriaLabel ?? (0, import_i18n14.__)("Close", "leat-crm"),
                    children: /* @__PURE__ */ (0, import_jsx_runtime19.jsxs)(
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
                          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("line", { x1: "18", y1: "6", x2: "6", y2: "18" }),
                          /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("line", { x1: "6", y1: "6", x2: "18", y2: "18" })
                        ]
                      }
                    )
                  }
                )
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime19.jsx)("div", { className: "leat-modal__body", children })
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
  var import_api_fetch9 = __toESM(require_api_fetch(), 1);
  var import_i18n15 = __toESM(require_i18n(), 1);
  var import_react20 = __toESM(require_react(), 1);
  var import_jsx_runtime20 = __toESM(require_jsx_runtime(), 1);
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
    const [isClaiming, setIsClaiming] = (0, import_react20.useState)(false);
    const [claimError, setClaimError] = (0, import_react20.useState)(null);
    const [localHasClaimed, setLocalHasClaimed] = (0, import_react20.useState)(false);
    const [isBirthdayModalOpen, setIsBirthdayModalOpen] = (0, import_react20.useState)(false);
    const [birthdayValue, setBirthdayValue] = (0, import_react20.useState)(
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
        await (0, import_api_fetch9.default)({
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
        await (0, import_api_fetch9.default)({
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
          err instanceof Error ? err.message : (0, import_i18n15.__)("Failed to save birthday", "leat-crm")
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
    return /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(Item, { variant: "default", children: [
      /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemMedia, { children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("div", { dangerouslySetInnerHTML: { __html: rule.svg } }) }),
      /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(ItemContent, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemLabel, { as: LabelTag, children: displayLabel }),
        credits !== null && /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(ItemMeta, { variant: "credits", children: [
          credits,
          " ",
          creditsCurrency
        ] }),
        instructions && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemDescription, { className: "leat-earn-rule__instructions", children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("span", { style: { whiteSpace: "pre-line" }, children: instructions }) })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemActions, { children: showJoinButton ? /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(import_jsx_runtime20.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
          button_default,
          {
            onClick: onJoinProgram,
            disabled: isJoiningProgram,
            variant: "contained",
            children: isJoiningProgram ? "Joining..." : buttonTexts.join
          }
        ),
        joinProgramError && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemError, { children: joinProgramError })
      ] }) : isSocial || isBirthday ? isGuest ? /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
        button_default,
        {
          onClick: () => openAuthModal({ intent: "auto" }),
          variant: "contained",
          children: buttonTexts.signIn
        }
      ) : hasClaimed ? /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(
        button_default,
        {
          renderAs: "span",
          variant: "contained",
          className: "leat-button--claimed",
          removeTextWrap: true,
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(CheckIcon2, {}),
            /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("span", { children: buttonTexts.claimed })
          ]
        }
      ) : isBirthday ? /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
        button_default,
        {
          onClick: () => setIsBirthdayModalOpen(true),
          variant: "contained",
          children: actionText(buttonTexts.birthday)
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(import_jsx_runtime20.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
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
        claimError && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(ItemError, { children: claimError })
      ] }) : isAutomaticOnceOnly && hasClaimed && !isGuest ? /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)(
        button_default,
        {
          renderAs: "span",
          variant: "contained",
          className: "leat-button--claimed",
          removeTextWrap: true,
          children: [
            /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(CheckIcon2, {}),
            /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("span", { children: buttonTexts.claimed })
          ]
        }
      ) : buttonLink ? /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
        button_default,
        {
          href: buttonLink,
          target: "_blank",
          rel: "noopener noreferrer",
          variant: "contained",
          children: actionText(buttonTexts.automatic)
        }
      ) : /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(button_default, { renderAs: "span", variant: "contained", removeTextWrap: true, children: actionText(buttonTexts.automatic) }) }),
      isBirthday && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
        Modal,
        {
          isOpen: isBirthdayModalOpen,
          onClose: () => !isClaiming && setIsBirthdayModalOpen(false),
          title: (0, import_i18n15.__)("Add your birthday", "leat-crm"),
          children: /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)("form", { onSubmit: handleBirthdayClaim, children: [
            /* @__PURE__ */ (0, import_jsx_runtime20.jsxs)("div", { className: "leat-auth-modal__field", children: [
              /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("label", { htmlFor: `leat-birthday-${rule.id}`, children: (0, import_i18n15.__)("Birthday", "leat-crm") }),
              /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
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
            claimError && /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("div", { className: "leat-auth-modal__submit-error", role: "alert", children: claimError }),
            /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
              button_default,
              {
                type: "submit",
                variant: "contained",
                className: "leat-auth-modal__submit leat-button--pill",
                disabled: isClaiming || !birthdayValue,
                children: isClaiming ? (0, import_i18n15.__)("Saving\u2026", "leat-crm") : (0, import_i18n15.__)("Save birthday", "leat-crm")
              }
            )
          ] })
        }
      )
    ] });
  };
  var CheckIcon2 = () => /* @__PURE__ */ (0, import_jsx_runtime20.jsx)(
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
      children: /* @__PURE__ */ (0, import_jsx_runtime20.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );

  // packages/pulse/build-module/sections/earn.mjs
  var import_i18n16 = __toESM(require_i18n(), 1);
  var import_react21 = __toESM(require_react(), 1);
  var import_jsx_runtime21 = __toESM(require_jsx_runtime(), 1);
  var EARN_RULES_PREVIEW = 3;
  var EarnSection = ({
    status,
    earnRules,
    claimedRewards,
    contact,
    creditsCurrency,
    onClaimed,
    memberTierId = null
  }) => {
    const [showAll, setShowAll] = (0, import_react21.useState)(false);
    const isMember = status === "enrolled";
    const tierRules = isMember ? withoutOtherTierRules(earnRules, memberTierId, claimedRewards) : earnRules;
    const available = withoutUnavailableRules(
      tierRules,
      isMember ? claimedRewards : [],
      isMember ? contact : null
    );
    const rules = isMember ? withoutCompletedRules(available, claimedRewards, contact) : available;
    if (rules.length === 0) {
      return null;
    }
    const visible = showAll ? rules : rules.slice(0, EARN_RULES_PREVIEW);
    const birthdate = typeof contact?.attributes?.birthdate === "string" ? contact.attributes.birthdate : null;
    return /* @__PURE__ */ (0, import_jsx_runtime21.jsxs)("section", { className: "leat-pulse__section", "aria-labelledby": "leat-pulse-earn", children: [
      /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("h3", { id: "leat-pulse-earn", className: "leat-pulse__section-title", children: isMember ? (0, import_i18n16.__)("Earn more points", "leat-crm") : (0, import_i18n16.__)("Ways to earn", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
        EarnRulesProvider,
        {
          value: {
            claimedRewards: isMember ? claimedRewards : [],
            creditsCurrency,
            labelLevel: 4,
            // Non-members get the block's sign-in/join prompt on actions.
            isGuest: !isMember,
            onClaimSuccess: onClaimed,
            buttonTexts: {
              join: (0, import_i18n16.__)("Join", "leat-crm"),
              signIn: status === "guest" ? (0, import_i18n16.__)("Log in", "leat-crm") : (0, import_i18n16.__)("Join", "leat-crm"),
              claim: (0, import_i18n16.__)("Claim", "leat-crm"),
              claimed: (0, import_i18n16.__)("Completed", "leat-crm"),
              automatic: (0, import_i18n16.__)("Automatic", "leat-crm"),
              birthday: (0, import_i18n16.__)("Add date", "leat-crm"),
              subscribe: (0, import_i18n16.__)("Subscribe", "leat-crm")
            },
            birthdate,
            birthdayRewardPendingRuleId: contact?.birthdayRewardPendingRuleId,
            birthdayRewardPendingDate: contact?.birthdayRewardPendingDate
          },
          children: /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("ul", { className: "leat-pulse__card leat-pulse__earn-list", children: visible.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime21.jsx)("li", { children: /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(EarnRuleCard, { rule }) }, rule.id)) })
        }
      ),
      rules.length > EARN_RULES_PREVIEW && !showAll && /* @__PURE__ */ (0, import_jsx_runtime21.jsx)(
        "button",
        {
          type: "button",
          className: "leat-pulse__text-button",
          onClick: () => setShowAll(true),
          children: (0, import_i18n16.sprintf)(
            /* translators: %d: number of ways to earn */
            (0, import_i18n16.__)("All ways to earn (%d)", "leat-crm"),
            rules.length
          )
        }
      )
    ] });
  };

  // packages/pulse/build-module/sections/join-card.mjs
  var import_i18n17 = __toESM(require_i18n(), 1);
  var import_jsx_runtime22 = __toESM(require_jsx_runtime(), 1);
  var JoinCard = ({
    isGuest,
    perks,
    onJoin,
    onLogIn
  }) => /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("section", { className: "leat-pulse__card leat-pulse__balance leat-pulse__join", children: [
    /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { className: "leat-pulse__join-title", children: (0, import_i18n17.__)("Get rewarded", "leat-crm") }),
    /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("p", { className: "leat-pulse__balance-tier", children: (0, import_i18n17.__)("Join for free and earn on every order.", "leat-crm") }),
    perks.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("ul", { className: "leat-pulse__perks", children: perks.map((perk) => /* @__PURE__ */ (0, import_jsx_runtime22.jsxs)("li", { children: [
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(CheckIcon, {}),
      /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("span", { children: perk })
    ] }, perk)) }),
    /* @__PURE__ */ (0, import_jsx_runtime22.jsx)(
      "button",
      {
        type: "button",
        className: "leat-pulse__button leat-pulse__button--inverse leat-pulse__button--full",
        onClick: onJoin,
        children: (0, import_i18n17.__)("Join for free", "leat-crm")
      }
    ),
    isGuest && /* @__PURE__ */ (0, import_jsx_runtime22.jsx)("button", { type: "button", className: "leat-pulse__balance-link", onClick: onLogIn, children: (0, import_i18n17.__)("Already a member? Log in", "leat-crm") })
  ] });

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

  // packages/shared/src/components/social-share/index.tsx
  var import_jsx_runtime23 = __toESM(require_jsx_runtime(), 1);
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
  var WhatsAppIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z" }) });
  var FacebookIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" }) });
  var XIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M4 4l11.733 16h4.267l-11.733 -16z" }),
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M4 20l6.768 -6.768m2.46 -2.46l6.772 -6.772" })
  ] });
  var EmailIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("rect", { width: "20", height: "16", x: "2", y: "4", rx: "2" }),
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "m2 7 8.97 5.7a1.94 1.94 0 0 0 2.06 0L22 7" })
  ] });
  var LinkedInIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" }),
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("rect", { width: "4", height: "12", x: "2", y: "9" }),
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("circle", { cx: "4", cy: "4", r: "2" })
  ] });
  var PinterestIcon = () => /* @__PURE__ */ (0, import_jsx_runtime23.jsxs)("svg", { width: "24", height: "24", viewBox: "0 0 24 24", fill: "none", stroke: "currentColor", strokeWidth: "2", strokeLinecap: "round", strokeLinejoin: "round", children: [
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("line", { x1: "12", x2: "12", y1: "17", y2: "22" }),
    /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("path", { d: "M12 2C6.5 2 2 6.5 2 12c0 4.4 2.9 8.2 7 9.5-.1-.9-.2-2.2 0-3.1.2-.8 1.2-5.2 1.2-5.2s-.3-.6-.3-1.5c0-1.4.8-2.5 1.8-2.5.9 0 1.3.6 1.3 1.4 0 .9-.6 2.2-.9 3.4-.2 1 .5 1.8 1.5 1.8 1.8 0 3.2-1.9 3.2-4.6 0-2.4-1.7-4.1-4.2-4.1-2.9 0-4.6 2.2-4.6 4.4 0 .9.3 1.8.7 2.3a.3.3 0 0 1 .1.3c-.1.3-.2 1-.2 1.1-.1.4-.3.5-.7.3-1.3-.6-2.1-2.5-2.1-4 0-3.2 2.3-6.1 6.7-6.1 3.5 0 6.3 2.5 6.3 5.9 0 3.5-2.2 6.3-5.3 6.3-1 0-2-.5-2.3-1.1l-.6 2.4c-.2.9-.8 2-1.2 2.7 1 .3 2 .5 3 .5 5.5 0 10-4.5 10-10S17.5 2 12 2z" })
  ] });
  var iconMap = {
    whatsapp: WhatsAppIcon,
    facebook: FacebookIcon,
    x: XIcon,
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
    const Icon = iconMap[platform];
    const shareUrl = getShareUrl(platform, url, message);
    const handleClick = () => {
      if (onClick) {
        onClick();
      }
      window.open(shareUrl, "_blank", "noopener,noreferrer,width=600,height=600");
    };
    return /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
      "button",
      {
        type: "button",
        className: clsx_default("leat-social-share-button", `leat-social-share-button--${platform}`, className),
        onClick: handleClick,
        "aria-label": `Share on ${platform}`,
        title: `Share on ${platform}`,
        children: /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(Icon, {})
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
    return /* @__PURE__ */ (0, import_jsx_runtime23.jsx)("div", { className: clsx_default("leat-social-share-grid", className), children: platforms.map((platform) => /* @__PURE__ */ (0, import_jsx_runtime23.jsx)(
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

  // packages/pulse/build-module/sections/referral.mjs
  var import_i18n18 = __toESM(require_i18n(), 1);
  var import_react22 = __toESM(require_react(), 1);
  var import_jsx_runtime24 = __toESM(require_jsx_runtime(), 1);
  var ReferralSection = ({
    contact,
    referralText,
    shareText
  }) => {
    const [isOpen, setIsOpen] = (0, import_react22.useState)(false);
    const [copied, setCopied] = (0, import_react22.useState)(false);
    const link = resolveReferralLink(contact);
    if (!link?.referralUrl) {
      return null;
    }
    const copy = async () => {
      try {
        await navigator.clipboard.writeText(link.referralUrl);
        setCopied(true);
        setTimeout(() => setCopied(false), 2e3);
      } catch {
      }
    };
    return /* @__PURE__ */ (0, import_jsx_runtime24.jsxs)("section", { className: "leat-pulse__section", "aria-labelledby": "leat-pulse-referral", children: [
      /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("h3", { id: "leat-pulse-referral", className: "leat-pulse__section-title", children: (0, import_i18n18.__)("Refer a friend", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime24.jsxs)("div", { className: "leat-pulse__card leat-pulse__referral", children: [
        referralText && /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("p", { className: "leat-pulse__reward-text", children: referralText }),
        isOpen && /* @__PURE__ */ (0, import_jsx_runtime24.jsxs)("div", { className: "leat-pulse__referral-share", children: [
          /* @__PURE__ */ (0, import_jsx_runtime24.jsxs)(
            "button",
            {
              type: "button",
              className: "leat-pulse__referral-link",
              onClick: copy,
              "aria-label": (0, import_i18n18.__)("Copy your referral link", "leat-crm"),
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("span", { children: link.referralUrl }),
                /* @__PURE__ */ (0, import_jsx_runtime24.jsx)("span", { className: "leat-pulse__referral-copy", children: copied ? (0, import_i18n18.__)("Copied!", "leat-crm") : (0, import_i18n18.__)("Copy", "leat-crm") })
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(SocialShareGrid, { url: link.referralUrl, message: shareText })
        ] })
      ] }),
      /* @__PURE__ */ (0, import_jsx_runtime24.jsx)(
        "button",
        {
          type: "button",
          className: "leat-pulse__button leat-pulse__button--ghost leat-pulse__button--full",
          "aria-expanded": isOpen,
          onClick: () => setIsOpen((open) => !open),
          children: (0, import_i18n18.__)("Share your link", "leat-crm")
        }
      )
    ] });
  };

  // packages/block-components/src/cart-integration/use-cart-integration.ts
  var import_react23 = __toESM(require_react(), 1);
  var import_data9 = __toESM(require_data(), 1);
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
      if (cart && (0, import_data9.select)("leat/cart")) {
        (0, import_data9.dispatch)("leat/cart").setCart?.(cart);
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
    const [attempted, setAttempted] = (0, import_react23.useState)(false);
    const [itemAdded, setItemAdded] = (0, import_react23.useState)(false);
    const [couponApplied, setCouponApplied] = (0, import_react23.useState)(false);
    const [isSyncing, setIsSyncing] = (0, import_react23.useState)(false);
    const [blockingCoupons, setBlockingCoupons] = (0, import_react23.useState)([]);
    const [unverified, setUnverified] = (0, import_react23.useState)(false);
    const lastRunRef = (0, import_react23.useRef)(null);
    const apply = (0, import_react23.useCallback)(async (item, coupon, replaceCoupons) => {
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
    const run = (0, import_react23.useCallback)(
      (item, coupon) => apply(item, coupon, false),
      [apply]
    );
    const retry = (0, import_react23.useCallback)(() => {
      if (!lastRunRef.current || isSyncing) return;
      const { item, coupon } = lastRunRef.current;
      void run(item, coupon);
    }, [isSyncing, run]);
    const retryReplacingCoupons = (0, import_react23.useCallback)(async () => {
      if (!lastRunRef.current || isSyncing) return;
      const { item, coupon } = lastRunRef.current;
      await apply(item, coupon, true);
    }, [isSyncing, apply]);
    const reset = (0, import_react23.useCallback)(() => {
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
  var import_i18n19 = __toESM(require_i18n(), 1);
  var import_react24 = __toESM(require_react(), 1);
  var import_jsx_runtime25 = __toESM(require_jsx_runtime(), 1);

  // packages/block-components/src/cart-integration/product-choice-picker.tsx
  var import_i18n20 = __toESM(require_i18n(), 1);
  var import_react25 = __toESM(require_react(), 1);
  var import_jsx_runtime26 = __toESM(require_jsx_runtime(), 1);
  var ProductChoicePicker = ({
    choices,
    value,
    onChange,
    heading
  }) => {
    const groupName = (0, import_react25.useId)();
    return /* @__PURE__ */ (0, import_jsx_runtime26.jsxs)("fieldset", { className: "leat-product-choice-picker", children: [
      /* @__PURE__ */ (0, import_jsx_runtime26.jsx)("legend", { className: "leat-product-choice-picker__heading", children: heading ?? (0, import_i18n20.__)("Choose your product", "leat-crm") }),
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
  var import_api_fetch10 = __toESM(require_api_fetch(), 1);
  var import_data10 = __toESM(require_data(), 1);
  async function refreshEnrollmentContact() {
    const contactResponse = await (0, import_api_fetch10.default)({
      path: "/leat/v1/contact"
    });
    const storeDispatch = (0, import_data10.dispatch)(ENROLLMENT_STORE_NAME);
    storeDispatch.setContact(contactResponse.contact);
    storeDispatch.setTier(contactResponse.tier);
    storeDispatch.setClaimedRewards(contactResponse.claimedRewards);
    return contactResponse;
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

  // packages/pulse/build-module/sections/rewards.mjs
  var import_i18n21 = __toESM(require_i18n(), 1);
  var import_react26 = __toESM(require_react(), 1);
  var import_jsx_runtime27 = __toESM(require_jsx_runtime(), 1);
  function formatExpiry(expiresAt) {
    const match = expiresAt?.match(/^(\d{4})-(\d{2})-(\d{2})/);
    if (!match) return null;
    const date = new Date(Number(match[1]), Number(match[2]) - 1, Number(match[3]));
    if (Number.isNaN(date.getTime())) return null;
    const locale = document.documentElement.lang || void 0;
    return (0, import_i18n21.sprintf)(
      /* translators: %s: expiry date, such as 19 May */
      (0, import_i18n21.__)("Expires %s", "leat-crm"),
      date.toLocaleDateString(locale, { day: "numeric", month: "short" })
    );
  }
  var RewardsSection = ({
    spendRules,
    pageType,
    featuredRuleId,
    ...rest
  }) => {
    if (spendRules.length === 0) {
      return null;
    }
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("section", { className: "leat-pulse__section", "aria-labelledby": "leat-pulse-rewards", children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("h3", { id: "leat-pulse-rewards", className: "leat-pulse__section-title", children: pageType === "cart" ? (0, import_i18n21.__)("Rewards for this cart", "leat-crm") : (0, import_i18n21.__)("Rewards", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("ul", { className: "leat-pulse__list", children: spendRules.map((rule) => /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("li", { children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        RewardCard,
        {
          rule,
          pageType,
          isFeatured: rule.id === featuredRuleId,
          ...rest
        }
      ) }, rule.id)) })
    ] });
  };
  var RewardCard = ({
    rule,
    isFeatured,
    credits,
    creditsCurrency,
    applied,
    owned,
    onCartChanged,
    announce,
    isCodeInCart
  }) => {
    const cartIntegration = useCartIntegration();
    const [busy, setBusy] = (0, import_react26.useState)(false);
    const [error, setError] = (0, import_react26.useState)(null);
    const [notice, setNotice] = (0, import_react26.useState)(null);
    const [isPicking, setIsPicking] = (0, import_react26.useState)(false);
    const [choiceId, setChoiceId] = (0, import_react26.useState)(null);
    const { label, description } = resolveSpendRuleText(rule, creditsCurrency);
    const cost = getRewardCost(rule);
    const appliedCoupon = applied.get(rule.id) ?? null;
    const ownedCoupon = owned.get(rule.id) ?? null;
    const choices = rule.productChoices ?? [];
    const canRedeem = isRedeemable(rule, credits);
    const costText = (0, import_i18n21.sprintf)(
      /* translators: 1: number of points, 2: the store's name for points */
      (0, import_i18n21.__)("%1$s %2$s", "leat-crm"),
      formatNumber(cost),
      creditsCurrency
    );
    const settle = (coupon) => {
      onCartChanged();
      if (coupon && isCodeInCart(coupon)) {
        announce(
          (0, import_i18n21.sprintf)(
            /* translators: %s: reward name */
            (0, import_i18n21.__)("%s is applied to your cart", "leat-crm"),
            label
          )
        );
      } else if (coupon) {
        const message = (0, import_i18n21.sprintf)(
          /* translators: %s: discount code */
          (0, import_i18n21.__)(
            "Your reward is ready, but it could not be added to this cart, for example because another discount is in it. Use code %s at checkout.",
            "leat-crm"
          ),
          coupon
        );
        setNotice(message);
        announce(message);
      }
    };
    const redeem = async () => {
      if (busy) return;
      if (choices.length > 1 && !isPicking) {
        setChoiceId(choices[0].id);
        setIsPicking(true);
        return;
      }
      setBusy(true);
      setError(null);
      setNotice(null);
      try {
        const { coupon, giftcard } = await redeemRewardFlow({
          ruleId: rule.id,
          productId: isPicking ? choiceId ?? void 0 : void 0,
          cartIntegration,
          applyWithoutProduct: true
        });
        setIsPicking(false);
        if (giftcard) {
          const message = giftcard.type === "STORE_CREDIT" ? (0, import_i18n21.sprintf)(
            /* translators: 1: the store credit's value, e.g. €25.00, 2: the gift card code */
            (0, import_i18n21.__)(
              "Your store credit of %1$s is ready. Enter code %2$s in the gift card field at checkout.",
              "leat-crm"
            ),
            giftcard.formatted_value,
            giftcard.code
          ) : (0, import_i18n21.sprintf)(
            /* translators: 1: the gift card's value, e.g. €25.00, 2: the gift card code */
            (0, import_i18n21.__)(
              "Your gift card of %1$s is ready. Enter code %2$s in the gift card field at checkout, or give it to someone else.",
              "leat-crm"
            ),
            giftcard.formatted_value,
            giftcard.code
          );
          setNotice(message);
          announce(message);
          return;
        }
        settle(coupon);
      } catch (err) {
        setError(
          await getRedeemErrorMessage(
            err,
            (0, import_i18n21.__)("Failed to redeem reward. Please try again.", "leat-crm")
          )
        );
      } finally {
        setBusy(false);
      }
    };
    const applyOwned = async () => {
      if (!ownedCoupon || busy) return;
      setBusy(true);
      setError(null);
      setNotice(null);
      await cartIntegration.run(ownedCoupon.cart_item ?? null, ownedCoupon.code);
      setBusy(false);
      settle(ownedCoupon.code);
    };
    const remove = async () => {
      if (!appliedCoupon || busy) return;
      setBusy(true);
      setError(null);
      try {
        await removeCoupon(appliedCoupon.code);
        syncWooCommerceCart();
        onCartChanged();
        announce((0, import_i18n21.__)("Reward removed from your cart", "leat-crm"));
      } catch {
        setError((0, import_i18n21.__)("The reward could not be removed. Please try again.", "leat-crm"));
      } finally {
        setBusy(false);
      }
    };
    const shownCoupon = appliedCoupon ?? ownedCoupon;
    const state = appliedCoupon ? "applied" : ownedCoupon ? "owned" : canRedeem ? "available" : "locked";
    const { remaining, percentage } = getRewardProgress(credits, cost);
    return /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("article", { className: `leat-pulse__card leat-pulse__reward is-${state}`, children: [
      /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-pulse__reward-top", children: [
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { className: "leat-pulse__reward-icon", children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(TagIcon, {}) }),
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { className: "leat-pulse__reward-name", children: label }),
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { className: "leat-pulse__reward-status", children: state === "applied" ? (0, import_i18n21.__)("In your cart", "leat-crm") : state === "owned" ? (0, import_i18n21.__)("Ready to use", "leat-crm") : costText })
      ] }),
      state === "applied" ? /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__reward-text", children: (0, import_i18n21.__)("Applied to this cart.", "leat-crm") }) : description && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__reward-text", children: description }),
      shownCoupon && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)("div", { className: "leat-pulse__reward-code", children: [
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { children: shownCoupon.code }),
        formatExpiry(shownCoupon.expires_at) && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("span", { children: formatExpiry(shownCoupon.expires_at) })
      ] }),
      isPicking && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(ProductChoicePicker, { choices, value: choiceId, onChange: setChoiceId }),
      state === "applied" && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        "button",
        {
          type: "button",
          className: "leat-pulse__button leat-pulse__button--outline leat-pulse__button--full",
          onClick: remove,
          disabled: busy,
          children: (0, import_i18n21.__)("Remove from cart", "leat-crm")
        }
      ),
      state === "owned" && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        "button",
        {
          type: "button",
          className: "leat-pulse__button leat-pulse__button--full",
          onClick: applyOwned,
          disabled: busy,
          children: (0, import_i18n21.__)("Apply to cart", "leat-crm")
        }
      ),
      state === "available" && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
        "button",
        {
          type: "button",
          className: `leat-pulse__button leat-pulse__button--full${isFeatured ? "" : " leat-pulse__button--outline"}`,
          onClick: redeem,
          disabled: busy || isPicking && choiceId === null,
          "aria-label": (0, import_i18n21.sprintf)(
            /* translators: 1: reward name, 2: its cost in points */
            (0, import_i18n21.__)("Redeem %1$s for %2$s", "leat-crm"),
            label,
            costText
          ),
          children: busy ? (0, import_i18n21.__)("Redeeming...", "leat-crm") : isPicking ? (0, import_i18n21.__)("Redeem this product", "leat-crm") : (0, import_i18n21.__)("Redeem", "leat-crm")
        }
      ),
      state === "locked" && rule.offlineOnly?.value === "on" && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__reward-text", children: (0, import_i18n21.__)("Claimable on location only", "leat-crm") }),
      state === "locked" && rule.offlineOnly?.value !== "on" && cost > 0 && /* @__PURE__ */ (0, import_jsx_runtime27.jsxs)(import_jsx_runtime27.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__reward-text", children: (0, import_i18n21.sprintf)(
          /* translators: 1: number of points, 2: the store's name for points */
          (0, import_i18n21.__)("%1$s more %2$s to go", "leat-crm"),
          formatNumber(remaining),
          creditsCurrency
        ) }),
        /* @__PURE__ */ (0, import_jsx_runtime27.jsx)(
          "div",
          {
            className: "leat-pulse__meter",
            role: "progressbar",
            "aria-valuemin": 0,
            "aria-valuemax": 100,
            "aria-valuenow": percentage,
            "aria-label": label,
            children: /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("i", { style: { width: `${percentage}%` } })
          }
        )
      ] }),
      notice && state !== "applied" && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__reward-text", children: notice }),
      error && /* @__PURE__ */ (0, import_jsx_runtime27.jsx)("p", { className: "leat-pulse__error", role: "alert", children: error })
    ] });
  };

  // packages/tiers-list/src/context.tsx
  var import_react27 = __toESM(require_react(), 1);
  var import_jsx_runtime28 = __toESM(require_jsx_runtime(), 1);
  var TiersListContext = (0, import_react27.createContext)(void 0);
  var TiersListProvider = ({ children, value }) => {
    return /* @__PURE__ */ (0, import_jsx_runtime28.jsx)(TiersListContext.Provider, { value, children });
  };
  function useTiersListContext() {
    const context = (0, import_react27.useContext)(TiersListContext);
    if (context === void 0) {
      throw new Error("useTiersListContext must be used within a TiersListProvider");
    }
    return context;
  }

  // packages/tiers-list/src/tier-card.tsx
  var import_i18n22 = __toESM(require_i18n(), 1);
  var import_jsx_runtime29 = __toESM(require_jsx_runtime(), 1);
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
    return /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(
      "article",
      {
        className: "leat-tier-card",
        "data-state": badge ?? "upcoming",
        style: cardStyle,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-tier-card__media", children: renderTierMedia(tier) }),
          /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)("header", { className: "leat-tier-card__header", children: [
            /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)("div", { className: "leat-tier-card__heading", children: [
              /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(LabelTag, { className: "leat-tier-card__name", children: tier.name }),
              showDescription && tier.description && /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("p", { className: "leat-tier-card__subtitle", children: tier.description })
            ] }),
            badge && /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
              TierBadge,
              {
                kind: badge,
                label: badge === "active" ? badgeTexts.active : badgeTexts.achieved,
                style: badge === "active" ? badgeStyles.active : badgeStyles.achieved
              }
            )
          ] }),
          showPerks && tier.perks && tier.perks.length > 0 && /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(import_jsx_runtime29.Fragment, { children: [
            /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-tier-card__separator", "aria-hidden": "true" }),
            /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
              "ul",
              {
                className: "leat-tier-card__perks",
                "aria-label": (0, import_i18n22.__)("Perks included with this tier", "leat-crm"),
                children: tier.perks.map((perk) => /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)("li", { className: "leat-tier-card__perk", children: [
                  /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(CheckIcon3, {}),
                  /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("span", { children: perk.label })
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
      return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("span", { className: "leat-tier-card__media-fallback", children: "\u{1F3C6}" }) });
    }
    if (tier.media.type === "svg") {
      return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
        "div",
        {
          className: "leat-tier-card__media-icon",
          dangerouslySetInnerHTML: { __html: tier.media.value }
        }
      );
    }
    if (tier.media.type === "emoji") {
      return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("div", { className: "leat-tier-card__media-icon", "aria-hidden": "true", children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("span", { className: "leat-tier-card__media-emoji", children: tier.media.value }) });
    }
    return /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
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
    return /* @__PURE__ */ (0, import_jsx_runtime29.jsxs)(
      "span",
      {
        className: `leat-tier-card__badge leat-tier-card__badge--${kind}`,
        style,
        children: [
          /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(CheckIcon3, {}),
          /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("span", { children: label })
        ]
      }
    );
  };
  var CheckIcon3 = () => /* @__PURE__ */ (0, import_jsx_runtime29.jsx)(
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
      children: /* @__PURE__ */ (0, import_jsx_runtime29.jsx)("polyline", { points: "20 6 9 17 4 12" })
    }
  );

  // packages/pulse/build-module/sections/tiers.mjs
  var import_i18n23 = __toESM(require_i18n(), 1);
  var import_react28 = __toESM(require_react(), 1);
  var import_jsx_runtime30 = __toESM(require_jsx_runtime(), 1);
  var TiersSection = ({ tiers, currentTierId }) => {
    const baseId = (0, import_react28.useId)();
    const tabRefs = (0, import_react28.useRef)([]);
    const currentTier = tiers.find((t) => t.id === currentTierId) ?? null;
    const [selectedId, setSelectedId] = (0, import_react28.useState)(null);
    if (tiers.length === 0) {
      return null;
    }
    const selectedIndex = Math.max(
      0,
      tiers.findIndex((t) => t.id === (selectedId ?? currentTier?.id))
    );
    const selected = tiers[selectedIndex];
    const onKeyDown = (event) => {
      const step = event.key === "ArrowRight" ? 1 : event.key === "ArrowLeft" ? -1 : 0;
      if (!step) return;
      event.preventDefault();
      const next = (selectedIndex + step + tiers.length) % tiers.length;
      setSelectedId(tiers[next].id);
      tabRefs.current[next]?.focus();
    };
    return /* @__PURE__ */ (0, import_jsx_runtime30.jsxs)("section", { className: "leat-pulse__section", "aria-labelledby": `${baseId}-title`, children: [
      /* @__PURE__ */ (0, import_jsx_runtime30.jsx)("h3", { id: `${baseId}-title`, className: "leat-pulse__section-title", children: (0, import_i18n23.__)("VIP Tiers", "leat-crm") }),
      /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(
        "div",
        {
          className: "leat-pulse__tabs",
          role: "tablist",
          "aria-labelledby": `${baseId}-title`,
          onKeyDown,
          children: tiers.map((tier, index) => /* @__PURE__ */ (0, import_jsx_runtime30.jsxs)(
            "button",
            {
              ref: (el) => {
                tabRefs.current[index] = el;
              },
              type: "button",
              role: "tab",
              id: `${baseId}-tab-${index}`,
              "aria-selected": index === selectedIndex,
              "aria-controls": `${baseId}-panel`,
              tabIndex: index === selectedIndex ? 0 : -1,
              className: "leat-pulse__tab",
              onClick: () => setSelectedId(tier.id),
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(CrownIcon, {}),
                /* @__PURE__ */ (0, import_jsx_runtime30.jsx)("span", { children: tier.name })
              ]
            },
            tier.id
          ))
        }
      ),
      /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(
        "div",
        {
          id: `${baseId}-panel`,
          role: "tabpanel",
          "aria-labelledby": `${baseId}-tab-${selectedIndex}`,
          className: "leat-pulse__tier",
          children: /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(
            TiersListProvider,
            {
              value: {
                currentTierPosition: currentTier ? currentTier.position : null,
                labelLevel: 4,
                showDescription: true,
                showPerks: true,
                imageHeight: 40,
                imageFit: "cover",
                badgeTexts: {
                  active: (0, import_i18n23.__)("Active Tier", "leat-crm"),
                  achieved: (0, import_i18n23.__)("Unlocked", "leat-crm")
                },
                badgeStyles: {}
              },
              children: /* @__PURE__ */ (0, import_jsx_runtime30.jsx)(TierCard, { tier: selected })
            }
          )
        }
      )
    ] });
  };

  // packages/pulse/build-module/pulse.mjs
  var import_jsx_runtime31 = __toESM(require_jsx_runtime(), 1);
  var sessionStore = () => {
    try {
      return window.sessionStorage;
    } catch {
      return null;
    }
  };
  var Pulse = ({ config }) => {
    const { pageType, productId } = config;
    const {
      status,
      contact,
      tier,
      credits,
      creditsCurrency,
      claimedRewards,
      refetch: refetchEnrollment
    } = useEnrollment();
    const resolvedNow = useEnrollmentResolved();
    const [resolved, setResolved] = (0, import_react29.useState)(resolvedNow);
    (0, import_react29.useEffect)(() => {
      if (resolvedNow) setResolved(true);
    }, [resolvedNow]);
    const isMember = status === "enrolled";
    const pointsUnavailable = isPointsUnavailable(status, isSignedIn());
    const [view, dispatch7] = (0, import_react29.useReducer)(
      pulseReducer,
      void 0,
      () => readInitialView(sessionStore())
    );
    const isOpen = view === "drawer";
    (0, import_react29.useEffect)(() => persistView(sessionStore(), view), [view]);
    const needsRewards = isMember && (pageType === "cart" || isOpen);
    const { spendRules, hasReceivedData: rulesReady } = useSpendRules({
      includeNotEnrolled: false,
      enabled: needsRewards
    });
    const cartCoupons = useAppliedCoupons(needsRewards);
    const refetchCart = useRefetchCart();
    const { coupons: rewardCoupons } = useRewardCoupons({
      enabled: isMember && (isOpen || cartCoupons.length > 0)
    });
    const { earnRules } = useEarnRules(resolved && isOpen && !pointsUnavailable, status);
    const { tiers } = useTiers(
      resolved && status !== "guest" && isOpen,
      "lowToHigh",
      status
    );
    (0, import_react29.useEffect)(() => {
      if (!resolved) return;
      let storage = null;
      try {
        storage = window.sessionStorage;
      } catch {
        return;
      }
      if (status === "guest") {
        if (!pointsUnavailable) clearCachedEnrollment(storage);
        return;
      }
      if (isHydratedContact(contact)) return;
      const userId = Number(window.leat?.userId) || 0;
      if (!userId) return;
      writeCachedEnrollment(storage, {
        userId,
        savedAt: Date.now(),
        status,
        contact,
        tier,
        claimedRewards
      });
    }, [resolved, status, contact, tier, claimedRewards, pointsUnavailable]);
    const productPoints = useProductPoints(
      isMember && pageType === "product" ? productId : 0
    );
    const applied = (0, import_react29.useMemo)(
      () => findAppliedRewardCoupons(cartCoupons, rewardCoupons),
      [cartCoupons, rewardCoupons]
    );
    const owned = (0, import_react29.useMemo)(
      () => findUnappliedRewardCoupons(cartCoupons, rewardCoupons),
      [cartCoupons, rewardCoupons]
    );
    const appliedRule = spendRules.find((rule) => applied.has(rule.id)) ?? null;
    const bestRule = pickBestReward(
      spendRules.filter((rule) => !applied.has(rule.id) && !owned.has(rule.id)),
      credits
    );
    const copyInput = {
      status,
      pageType,
      credits,
      creditsCurrency,
      signupCredits: config.signupCredits ?? getSignupCredits(earnRules),
      productPoints,
      bestRewardLabel: bestRule ? resolveSpendRuleText(bestRule, creditsCurrency).label : null,
      appliedRewardLabel: appliedRule ? resolveSpendRuleText(appliedRule, creditsCurrency).label : null,
      pointsUnavailable
    };
    const rootRef = (0, import_react29.useRef)(null);
    const [onBrand, setOnBrand] = (0, import_react29.useState)(void 0);
    (0, import_react29.useEffect)(() => {
      const root = rootRef.current;
      if (!root) return;
      const probe = document.createElement("span");
      probe.style.color = "var(--pulse-brand)";
      root.appendChild(probe);
      setOnBrand(pickOnBrandColor(getComputedStyle(probe).color));
      probe.remove();
    });
    const [announcement, setAnnouncement] = (0, import_react29.useState)("");
    const announce = (0, import_react29.useCallback)((message) => {
      setAnnouncement("");
      window.setTimeout(() => setAnnouncement(message), 50);
    }, []);
    const launcherRef = (0, import_react29.useRef)(null);
    const focusLauncher = (0, import_react29.useRef)(false);
    (0, import_react29.useEffect)(() => {
      if (view === "launcher" && focusLauncher.current) {
        focusLauncher.current = false;
        launcherRef.current?.focus();
      }
    }, [view]);
    const close = () => {
      focusLauncher.current = true;
      dispatch7({ type: "close" });
    };
    const dismiss = () => {
      focusLauncher.current = true;
      dispatch7({ type: "dismiss" });
    };
    const join = () => {
      dispatch7({ type: "close" });
      openAuthModal({ intent: status === "guest" ? "signup" : "join" });
    };
    const logIn = () => {
      dispatch7({ type: "close" });
      openAuthModal({ intent: "signin" });
    };
    const ready = resolved && (!(isMember && pageType === "cart") || rulesReady);
    if (!ready) {
      return null;
    }
    const alert = getAlert(copyInput);
    const isCodeInCart = (code) => ((0, import_data11.select)(CART_STORE_NAME).getCart()?.coupons ?? []).some((c) => c.code.toLowerCase() === code.toLowerCase());
    return /* @__PURE__ */ (0, import_jsx_runtime31.jsxs)(
      "div",
      {
        ref: rootRef,
        className: "leat-pulse",
        "data-position": config.position,
        style: onBrand ? { "--pulse-on-brand": onBrand } : void 0,
        children: [
          view === "toast" && !pointsUnavailable && /* @__PURE__ */ (0, import_jsx_runtime31.jsxs)("div", { className: "leat-pulse__toast", children: [
            /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("p", { className: "leat-pulse__toast-message", children: getToastMessage(copyInput) }),
            /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              "button",
              {
                type: "button",
                className: "leat-pulse__button",
                "aria-haspopup": "dialog",
                onClick: () => dispatch7({ type: "open" }),
                children: (0, import_i18n24.__)("View", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              "button",
              {
                type: "button",
                className: "leat-pulse__icon-button leat-pulse__toast-dismiss",
                "aria-label": (0, import_i18n24.__)("Dismiss", "leat-crm"),
                onClick: dismiss,
                children: /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(CloseIcon, {})
              }
            )
          ] }),
          (view === "launcher" || view === "toast" && pointsUnavailable) && /* @__PURE__ */ (0, import_jsx_runtime31.jsxs)(
            "button",
            {
              ref: launcherRef,
              type: "button",
              className: "leat-pulse__launcher",
              "aria-haspopup": "dialog",
              "aria-expanded": false,
              "aria-label": pointsUnavailable ? (0, import_i18n24.__)("Open loyalty program", "leat-crm") : `${(0, import_i18n24.__)("Open loyalty program", "leat-crm")}: ${getLauncherLabel(copyInput)}`,
              onClick: () => dispatch7({ type: "open" }),
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(GiftIcon, {}),
                /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("span", { children: getLauncherLabel(copyInput) })
              ]
            }
          ),
          isOpen && /* @__PURE__ */ (0, import_jsx_runtime31.jsxs)(Drawer, { title: (0, import_i18n24.__)("Loyalty Program", "leat-crm"), onClose: close, children: [
            alert && /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("p", { className: `leat-pulse__alert is-${alert.tone}`, children: alert.text }),
            pointsUnavailable ? /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("section", { className: "leat-pulse__card leat-pulse__balance", children: /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("p", { className: "leat-pulse__balance-tier", children: (0, import_i18n24.__)("Your points are unavailable right now. Please try again later.", "leat-crm") }) }) : isMember ? /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              BalanceCard,
              {
                contact,
                tier,
                credits,
                creditsCurrency
              }
            ) : /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              JoinCard,
              {
                isGuest: status === "guest",
                perks: getGuestPerks(
                  earnRules,
                  (rule) => resolveEarnRuleLabel(rule, creditsCurrency),
                  creditsCurrency
                ),
                onJoin: join,
                onLogIn: logIn
              }
            ),
            isMember && /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              RewardsSection,
              {
                spendRules,
                credits,
                creditsCurrency,
                pageType,
                applied,
                owned,
                onCartChanged: refetchCart,
                announce,
                isCodeInCart,
                featuredRuleId: bestRule?.id ?? null
              }
            ),
            !pointsUnavailable && /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              EarnSection,
              {
                status,
                earnRules,
                claimedRewards,
                contact,
                creditsCurrency,
                onClaimed: () => refetchEnrollment?.(),
                memberTierId: tier?.id ?? null
              }
            ),
            status !== "guest" && /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(TiersSection, { tiers, currentTierId: tier?.id ?? null }),
            isMember && /* @__PURE__ */ (0, import_jsx_runtime31.jsx)(
              ReferralSection,
              {
                contact,
                referralText: config.referralText,
                shareText: config.shareText
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime31.jsx)("div", { className: "leat-pulse__sr-only", "aria-live": "polite", "aria-atomic": "true", children: announcement })
        ]
      }
    );
  };

  // packages/pulse/build-module/index.mjs
  var import_jsx_runtime32 = __toESM(require_jsx_runtime(), 1);
  var MOUNT_ID = "leat-pulse-root";
  function initPulse() {
    const mount = document.getElementById(MOUNT_ID);
    if (!mount || mount.dataset.leatPulseMounted === "1") {
      return;
    }
    mount.dataset.leatPulseMounted = "1";
    let storage = null;
    try {
      storage = window.sessionStorage;
    } catch {
      storage = null;
    }
    hydrateEnrollmentFromCache(storage, Date.now());
    (0, import_element.createRoot)(mount).render(/* @__PURE__ */ (0, import_jsx_runtime32.jsx)(Pulse, { config: readPulseConfig() }));
  }
  if (typeof document !== "undefined") {
    if (document.readyState === "loading") {
      document.addEventListener("DOMContentLoaded", initPulse);
    } else {
      initPulse();
    }
  }
})();
//# sourceMappingURL=index.js.map
