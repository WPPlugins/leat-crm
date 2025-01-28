var __defProp = Object.defineProperty;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __publicField = (obj, key, value) => {
  __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);
  return value;
};
var _a;
import { d as derived, w as writable, S as SvelteComponent, i as init, s as safe_not_equal, e as element, a as space, t as text, b as attr, c as toggle_class, f as insert, g as append, h as group_outros, j as transition_out, k as check_outros, l as transition_in, m as set_data, n as detach, o as component_subscribe, p as onMount, q as listen, G as Gift, r as create_component, u as mount_component, v as noop, x as destroy_component, y as src_url_equal, C as Copy, z as Check, A as empty, B as createQuery, D as ensure_array_like, E as destroy_each, F as clsx, H as assign, I as Button$1, J as get_spread_update, K as get_spread_object, L as compute_rest_props, M as exclude_internal_props, N as bubble, O as create_slot, P as update_slot_base, Q as get_all_dirty_from_scope, R as get_slot_changes, T as svg_element, U as useQueryClient, V as createMutation, W as HtmlTag, X as CheckCircle, Y as set_style, Z as Tag, _ as BadgeEuro, $ as ShoppingBag, a0 as construct_svelte_component, a1 as tweened, a2 as cubicOut, a3 as QueryClientProvider, a4 as MutationCache, a5 as QueryClient } from "./vendor-c51cf506.js";
function replaceStrings(text2, obj) {
  return obj.reduce((acc, replacementObj) => {
    Object.entries(replacementObj).forEach(([key, value]) => {
      const regex = new RegExp(`{{\\s*${key.slice(2, -2).trim()}\\s*}}`, "g");
      acc = acc.replace(regex, value ?? "");
    });
    return acc;
  }, text2);
}
const localStorageKey = "leat:storeApiNonce";
let currentNonce = "";
let currentTimestamp = 0;
try {
  const storedNonceValue = window.localStorage.getItem(localStorageKey);
  const parsedNonce = storedNonceValue ? JSON.parse(storedNonceValue) : null;
  currentNonce = (parsedNonce == null ? void 0 : parsedNonce.nonce) ?? "";
  currentTimestamp = (parsedNonce == null ? void 0 : parsedNonce.timestamp) ?? 0;
} catch {
}
function isStoreApiRequest(options) {
  const url = options.url ?? options.path;
  if (!url) {
    return false;
  }
  if (!options.method || options.method === "GET") {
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
    localStorageKey,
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
const wcStoreApiNonceMiddleware = (options, next) => {
  var _a2;
  if (isStoreApiRequest(options)) {
    options = appendNonceHeader(options);
    if (Array.isArray((_a2 = options == null ? void 0 : options.data) == null ? void 0 : _a2.requests)) {
      options.data.requests = options.data.requests.map(appendNonceHeader);
    }
  }
  return next(options);
};
wp.apiFetch.use(wcStoreApiNonceMiddleware);
wp.apiFetch.setNonce = setNonce;
updateNonce(
  window.leatMiddlewareConfig.storeApiNonce,
  window.leatMiddlewareConfig.wcStoreApiNonceTimestamp
);
async function request(method = "GET", path, data, options) {
  return wp.apiFetch({ path, method, data, ...options }).then((data2) => {
    var _a2;
    if (data2 == null ? void 0 : data2.error_code) {
      const error = data2;
      return {
        data: null,
        error: {
          status: 200,
          statusText: error.error_code,
          data: ((_a2 = error == null ? void 0 : error.additional_data) == null ? void 0 : _a2.message) ?? "Unknown error"
        }
      };
    }
    return {
      data: data2,
      error: null
    };
  }).catch((e) => {
    var _a2;
    const err = e;
    return {
      data: null,
      error: {
        status: ((_a2 = err == null ? void 0 : err.data) == null ? void 0 : _a2.status) ? err.data.status : 500,
        statusText: err ? err.code : "unknown",
        data: err ? err.message : "unknown"
      }
    };
  });
}
const api = {
  get: (path, options) => {
    return request("GET", path, void 0, options);
  },
  post: (path, data, options) => {
    return request("POST", path, data, options);
  },
  put: (path, data, options) => {
    return request("PUT", path, data, options);
  },
  delete: (path, options) => {
    return request("DELETE", path, void 0, options);
  }
};
const currentLanguage = ((_a = window == null ? void 0 : window.leatMiddlewareConfig) == null ? void 0 : _a.currentLanguage) || "en_US";
const pluginSettings = writable();
const isLoggedIn = window.leatMiddlewareConfig.loggedIn;
const creditsName = derived(pluginSettings, ($pluginSettings) => {
  return getTranslatedText($pluginSettings.credits_name);
});
const defaultStorePage = {
  id: 0,
  permalink: null,
  title: ""
};
const initialWcSettingsState = {
  adminUrl: "",
  countries: [],
  displayCartPricesIncludingTax: false,
  currency: {
    code: "USD",
    precision: 2,
    symbol: "$",
    symbolPosition: "left",
    decimalSeparator: ".",
    priceFormat: "%1$s%2$s",
    thousandSeparator: ","
  },
  currentUserIsAdmin: false,
  homeUrl: "",
  locale: {
    siteLocale: "en_US",
    userLocale: "en_US",
    weekdaysShort: ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"]
  },
  productsSettings: {
    cartRedirectAfterAdd: false
  },
  placeholderImgSrc: "",
  siteTitle: "",
  storePages: {
    cart: defaultStorePage,
    checkout: defaultStorePage,
    myaccount: defaultStorePage,
    privacy: defaultStorePage,
    shop: defaultStorePage,
    terms: defaultStorePage
  },
  wcAssetUrl: "",
  wcVersion: "",
  wpLoginUrl: "",
  wpVersion: "",
  taxTotalDisplayItemized: false,
  shippingCalculatorEnabled: true,
  taxesEnabled: true,
  couponsEnabled: true,
  shippingEnabled: true,
  showCartPricesIncTax: true,
  countryTaxOrVat: "tax",
  endpoints: {
    "order-received": {
      active: false
    }
  }
};
const wcSettings = writable(initialWcSettingsState);
derived(wcSettings, ($opt) => {
  return $opt == null ? void 0 : $opt.locale;
});
const checkoutUrl = derived(wcSettings, ($opt) => {
  var _a2;
  if (!((_a2 = $opt.storePages.checkout) == null ? void 0 : _a2.permalink)) {
    return "/checkout";
  }
  return $opt.storePages.checkout.permalink;
});
const cartUrl = derived(wcSettings, ($opt) => {
  var _a2;
  if (!((_a2 = $opt.storePages.cart) == null ? void 0 : _a2.permalink)) {
    return "/cart";
  }
  return $opt.storePages.cart.permalink;
});
derived([checkoutUrl, cartUrl], ([$checkoutUrl, $cartUrl]) => {
  return {
    checkout: $checkoutUrl,
    cart: $cartUrl
  };
});
derived(wcSettings, ($opt) => {
  return {
    orderReceived: $opt.endpoints["order-received"]
  };
});
derived(wcSettings, ($opt) => {
  const countryTaxOrVat = $opt.countryTaxOrVat;
  const taxesEnabled = $opt.taxesEnabled;
  const showCartPricesIncTax = $opt.showCartPricesIncTax;
  const taxTotalDisplayItemized = $opt.taxTotalDisplayItemized;
  const showCartTax = taxesEnabled && showCartPricesIncTax;
  return {
    countryTaxOrVat,
    showCartTax,
    taxesEnabled,
    showCartPricesIncTax,
    taxTotalDisplayItemized
  };
});
function getTranslatedText(tx) {
  if (!tx)
    return "";
  if (tx[currentLanguage]) {
    return tx[currentLanguage];
  }
  if (tx.default) {
    return tx.default;
  }
  return tx[Object.keys(tx)[0]] ?? "";
}
function getSpendRuleLabel(text2, credits, creditsName2, discount, discountType) {
  if (!text2)
    return "";
  const getDiscountType = () => {
    if (discountType === "percentage") {
      return `${discount}%`;
    } else if (discountType === "fixed") {
      const currency = window.leatWcSettings.currency.symbol;
      return `${currency}${discount}`;
    }
    return `${discount}`;
  };
  return replaceStrings(text2, [
    {
      "{{ credits_currency }}": creditsName2 ?? "",
      "{{ credits }}": (credits == null ? void 0 : credits.toString()) ?? "0",
      "{{ discount }}": getDiscountType()
    }
  ]);
}
const dashboardCouponCard_svelte_svelte_type_style_lang = "";
function create_else_block_1$1(ctx) {
  let gift;
  let current;
  gift = new Gift({ props: { size: 48 } });
  return {
    c() {
      create_component(gift.$$.fragment);
    },
    m(target, anchor) {
      mount_component(gift, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(gift.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(gift.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(gift, detaching);
    }
  };
}
function create_if_block_2$5(ctx) {
  let img;
  let img_src_value;
  let img_alt_value;
  return {
    c() {
      img = element("img");
      if (!src_url_equal(img.src, img_src_value = /*coupon*/
      ctx[0].spend_rule.image.value))
        attr(img, "src", img_src_value);
      attr(img, "alt", img_alt_value = /*coupon*/
      ctx[0].code);
      attr(img, "class", "svelte-1em8wap");
    },
    m(target, anchor) {
      insert(target, img, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*coupon*/
      1 && !src_url_equal(img.src, img_src_value = /*coupon*/
      ctx2[0].spend_rule.image.value)) {
        attr(img, "src", img_src_value);
      }
      if (dirty & /*coupon*/
      1 && img_alt_value !== (img_alt_value = /*coupon*/
      ctx2[0].code)) {
        attr(img, "alt", img_alt_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(img);
      }
    }
  };
}
function create_if_block$7(ctx) {
  let button;
  let current_block_type_index;
  let if_block;
  let current;
  let mounted;
  let dispose;
  const if_block_creators = [create_if_block_1$7, create_else_block$4];
  const if_blocks = [];
  function select_block_type_1(ctx2, dirty) {
    if (
      /*isCopied*/
      ctx2[1]
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type_1(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      button = element("button");
      if_block.c();
      attr(button, "class", "copy-button svelte-1em8wap");
    },
    m(target, anchor) {
      insert(target, button, anchor);
      if_blocks[current_block_type_index].m(button, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          button,
          "click",
          /*click_handler*/
          ctx[6]
        );
        mounted = true;
      }
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_1(ctx2);
      if (current_block_type_index !== previous_block_index) {
        group_outros();
        transition_out(if_blocks[previous_block_index], 1, 1, () => {
          if_blocks[previous_block_index] = null;
        });
        check_outros();
        if_block = if_blocks[current_block_type_index];
        if (!if_block) {
          if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block.c();
        }
        transition_in(if_block, 1);
        if_block.m(button, null);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(button);
      }
      if_blocks[current_block_type_index].d();
      mounted = false;
      dispose();
    }
  };
}
function create_else_block$4(ctx) {
  let copy;
  let current;
  copy = new Copy({ props: { size: 16 } });
  return {
    c() {
      create_component(copy.$$.fragment);
    },
    m(target, anchor) {
      mount_component(copy, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(copy.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(copy.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(copy, detaching);
    }
  };
}
function create_if_block_1$7(ctx) {
  let check;
  let current;
  check = new Check({ props: { size: 16 } });
  return {
    c() {
      create_component(check.$$.fragment);
    },
    m(target, anchor) {
      mount_component(check, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(check.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(check.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(check, detaching);
    }
  };
}
function create_fragment$9(ctx) {
  var _a2;
  let div2;
  let div0;
  let current_block_type_index;
  let if_block0;
  let t0;
  let h4;
  let t1_value = getSpendRuleLabel(
    getTranslatedText(
      /*spend_rule*/
      ctx[3].label.value
    ),
    /*spend_rule*/
    ctx[3].creditCost.value,
    /*$creditsName*/
    ctx[4],
    /*spend_rule*/
    (_a2 = ctx[3].discountValue) == null ? void 0 : _a2.value,
    /*spend_rule*/
    ctx[3].discountType.value
  ) + "";
  let t1;
  let t2;
  let div1;
  let input;
  let input_value_value;
  let t3;
  let current;
  const if_block_creators = [create_if_block_2$5, create_else_block_1$1];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a3, _b;
    if (
      /*coupon*/
      (_b = (_a3 = ctx2[0].spend_rule) == null ? void 0 : _a3.image) == null ? void 0 : _b.value
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  let if_block1 = (
    /*isClipboardSupported*/
    ctx[2] && create_if_block$7(ctx)
  );
  return {
    c() {
      div2 = element("div");
      div0 = element("div");
      if_block0.c();
      t0 = space();
      h4 = element("h4");
      t1 = text(t1_value);
      t2 = space();
      div1 = element("div");
      input = element("input");
      t3 = space();
      if (if_block1)
        if_block1.c();
      attr(div0, "class", "leat-dashboard-coupon-card__icon svelte-1em8wap");
      attr(h4, "class", "leat-dashboard-coupon-card__header svelte-1em8wap");
      attr(input, "class", "coupon-input svelte-1em8wap");
      input.readOnly = true;
      input.value = input_value_value = /*coupon*/
      ctx[0].code;
      toggle_class(
        input,
        "has-copy-button",
        /*isClipboardSupported*/
        ctx[2]
      );
      attr(div1, "class", "coupon-input-wrapper svelte-1em8wap");
      attr(div2, "class", "leat-dashboard-coupon-card svelte-1em8wap");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div0);
      if_blocks[current_block_type_index].m(div0, null);
      append(div2, t0);
      append(div2, h4);
      append(h4, t1);
      append(div2, t2);
      append(div2, div1);
      append(div1, input);
      append(div1, t3);
      if (if_block1)
        if_block1.m(div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      var _a3;
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if_blocks[current_block_type_index].p(ctx2, dirty);
      } else {
        group_outros();
        transition_out(if_blocks[previous_block_index], 1, 1, () => {
          if_blocks[previous_block_index] = null;
        });
        check_outros();
        if_block0 = if_blocks[current_block_type_index];
        if (!if_block0) {
          if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block0.c();
        } else {
          if_block0.p(ctx2, dirty);
        }
        transition_in(if_block0, 1);
        if_block0.m(div0, null);
      }
      if ((!current || dirty & /*spend_rule, $creditsName*/
      24) && t1_value !== (t1_value = getSpendRuleLabel(
        getTranslatedText(
          /*spend_rule*/
          ctx2[3].label.value
        ),
        /*spend_rule*/
        ctx2[3].creditCost.value,
        /*$creditsName*/
        ctx2[4],
        /*spend_rule*/
        (_a3 = ctx2[3].discountValue) == null ? void 0 : _a3.value,
        /*spend_rule*/
        ctx2[3].discountType.value
      ) + ""))
        set_data(t1, t1_value);
      if (!current || dirty & /*coupon*/
      1 && input_value_value !== (input_value_value = /*coupon*/
      ctx2[0].code) && input.value !== input_value_value) {
        input.value = input_value_value;
      }
      if (!current || dirty & /*isClipboardSupported*/
      4) {
        toggle_class(
          input,
          "has-copy-button",
          /*isClipboardSupported*/
          ctx2[2]
        );
      }
      if (
        /*isClipboardSupported*/
        ctx2[2]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*isClipboardSupported*/
          4) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$7(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div1, null);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if_blocks[current_block_type_index].d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function instance$9($$self, $$props, $$invalidate) {
  let spend_rule;
  let $creditsName;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(4, $creditsName = $$value));
  let { coupon } = $$props;
  let isCopied = false;
  let timeoutId;
  let isClipboardSupported;
  onMount(() => {
    return () => {
      if (timeoutId)
        clearTimeout(timeoutId);
    };
  });
  function copyToClipboard() {
    if (isClipboardSupported) {
      navigator.clipboard.writeText(coupon.code).then(() => {
        $$invalidate(1, isCopied = true);
        if (timeoutId)
          clearTimeout(timeoutId);
        timeoutId = setTimeout(
          () => {
            $$invalidate(1, isCopied = false);
          },
          3e3
        );
      }).catch((err) => console.error("Failed to copy: ", err));
    }
  }
  const click_handler = () => copyToClipboard();
  $$self.$$set = ($$props2) => {
    if ("coupon" in $$props2)
      $$invalidate(0, coupon = $$props2.coupon);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*coupon*/
    1) {
      $$invalidate(3, { spend_rule } = coupon, spend_rule);
    }
  };
  $$invalidate(2, isClipboardSupported = !!navigator.clipboard && !!navigator.clipboard.writeText);
  return [
    coupon,
    isCopied,
    isClipboardSupported,
    spend_rule,
    $creditsName,
    copyToClipboard,
    click_handler
  ];
}
class Dashboard_coupon_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$9, create_fragment$9, safe_not_equal, { coupon: 0 });
  }
}
class LeatApiError extends Error {
  constructor(status, statusText, data) {
    super(`LeatApiError: ${statusText}`);
    __publicField(this, "status");
    __publicField(this, "statusText");
    __publicField(this, "data");
    __publicField(this, "message");
    this.status = status;
    this.statusText = statusText;
    this.data = data;
    this.message = data;
  }
}
class LeatFrontendService {
  async getShops() {
    const { data, error } = await api.get("/leat/private/shops");
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async getRewards() {
    const { data, error } = await api.get("/leat/private/rewards");
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async getCoupons(userId) {
    const endpoint = "/leat/v1/coupons";
    const url = userId !== null ? `${endpoint}?userId=${userId}` : endpoint;
    const { data, error } = await api.get(url);
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async getContact(userId) {
    const endpoint = "/leat/v1/contact";
    const url = userId !== null ? `${endpoint}?userId=${userId}` : endpoint;
    const { data, error } = await api.get(url);
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async claimReward(earnRuleId, userId) {
    const { data, error } = await api.post("/leat/v1/earn-reward", {
      userId,
      earnRuleId
    });
    if (error) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async getEarnRules() {
    const { data, error } = await api.get("/leat/v1/earn-rules");
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async getSpendRules(userId) {
    const endpoint = "/leat/v1/spend-rules";
    const url = userId !== null ? `${endpoint}?userId=${userId}` : endpoint;
    const { data, error } = await api.get(url);
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async joinProgram(userId) {
    const { data, error } = await api.post("/leat/v1/join-program?g", {
      userId
    });
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async claimSpendRule(spendRuleId, userId) {
    const { data, error } = await api.post(`/leat/v1/spend-rules-claim`, {
      userId,
      id: spendRuleId
    });
    if (error) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
}
const apiService = new LeatFrontendService();
const QueryKeys = {
  earnRules: "earnRules",
  spendRules: "spendRules",
  coupons: "coupons",
  contact: "contact"
};
const MutationKeys = {
  claimReward: "claimReward",
  claimSpendRule: "claimSpendRule",
  joinProgram: "joinProgram"
};
const dashboardCoupons_svelte_svelte_type_style_lang = "";
function get_each_context$3(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[5] = list[i];
  return child_ctx;
}
function get_if_ctx(ctx) {
  const child_ctx = ctx.slice();
  const constants_0 = (
    /*$query*/
    child_ctx[1].data.filter((coupon) => coupon.spend_rule.status.value === "publish" && coupon.spend_rule.label.value)
  );
  child_ctx[4] = constants_0;
  return child_ctx;
}
function create_if_block$6(ctx) {
  var _a2;
  let div1;
  let div0;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[3](getTranslatedText(
      /*$pluginSettings*/
      (_a2 = ctx[0]) == null ? void 0 : _a2.dashboard_nav_coupons
    )) + ""
  );
  let t0;
  let t1;
  let t2;
  let current;
  let if_block0 = (
    /*$query*/
    ctx[1].isLoading && create_if_block_3$3(ctx)
  );
  let if_block1 = (
    /*$query*/
    ctx[1].isSuccess && /*$query*/
    ctx[1].data && create_if_block_1$6(get_if_ctx(ctx))
  );
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      h3 = element("h3");
      t0 = text(t0_value);
      t1 = space();
      if (if_block0)
        if_block0.c();
      t2 = space();
      if (if_block1)
        if_block1.c();
      attr(h3, "class", "leat-dashboard__header svelte-1290816");
      attr(div1, "class", "leat-dashboard-coupons svelte-1290816");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      append(div0, h3);
      append(h3, t0);
      append(div1, t1);
      if (if_block0)
        if_block0.m(div1, null);
      append(div1, t2);
      if (if_block1)
        if_block1.m(div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      var _a3;
      if ((!current || dirty & /*$pluginSettings*/
      1) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[3](getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[0]) == null ? void 0 : _a3.dashboard_nav_coupons
      )) + ""))
        set_data(t0, t0_value);
      if (
        /*$query*/
        ctx2[1].isLoading
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_3$3(ctx2);
          if_block0.c();
          if_block0.m(div1, t2);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      if (
        /*$query*/
        ctx2[1].isSuccess && /*$query*/
        ctx2[1].data
      ) {
        if (if_block1) {
          if_block1.p(get_if_ctx(ctx2), dirty);
          if (dirty & /*$query*/
          2) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block_1$6(get_if_ctx(ctx2));
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div1, null);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      if (if_block0)
        if_block0.d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function create_if_block_3$3(ctx) {
  var _a2;
  let div;
  let p;
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    (_a2 = ctx[0]) == null ? void 0 : _a2.dashboard_coupons_loading_state
  ) + "";
  let t;
  return {
    c() {
      div = element("div");
      p = element("p");
      t = text(t_value);
      attr(div, "class", "leat-dashboard-coupons__loading");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, p);
      append(p, t);
    },
    p(ctx2, dirty) {
      var _a3;
      if (dirty & /*$pluginSettings*/
      1 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[0]) == null ? void 0 : _a3.dashboard_coupons_loading_state
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_if_block_1$6(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block_2$4, create_else_block$3];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*filteredCoupons*/
      ctx2[4].length > 0
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if_blocks[current_block_type_index].p(ctx2, dirty);
      } else {
        group_outros();
        transition_out(if_blocks[previous_block_index], 1, 1, () => {
          if_blocks[previous_block_index] = null;
        });
        check_outros();
        if_block = if_blocks[current_block_type_index];
        if (!if_block) {
          if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block.c();
        } else {
          if_block.p(ctx2, dirty);
        }
        transition_in(if_block, 1);
        if_block.m(if_block_anchor.parentNode, if_block_anchor);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_else_block$3(ctx) {
  var _a2;
  let div;
  let p;
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    (_a2 = ctx[0]) == null ? void 0 : _a2.dashboard_nav_coupons_empty_state
  ) + "";
  let t;
  return {
    c() {
      div = element("div");
      p = element("p");
      t = text(t_value);
      attr(div, "class", "leat-dashboard-coupons__empty");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, p);
      append(p, t);
    },
    p(ctx2, dirty) {
      var _a3;
      if (dirty & /*$pluginSettings*/
      1 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[0]) == null ? void 0 : _a3.dashboard_nav_coupons_empty_state
      ) + ""))
        set_data(t, t_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_if_block_2$4(ctx) {
  let div;
  let current;
  let each_value = ensure_array_like(
    /*filteredCoupons*/
    ctx[4]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$3(get_each_context$3(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", "leat-dashboard-coupons__cards svelte-1290816");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div, null);
        }
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      2) {
        each_value = ensure_array_like(
          /*filteredCoupons*/
          ctx2[4]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$3(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$3(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(div, null);
          }
        }
        group_outros();
        for (i = each_value.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_each_block$3(ctx) {
  let dashboardcouponcard;
  let current;
  dashboardcouponcard = new Dashboard_coupon_card({ props: { coupon: (
    /*coupon*/
    ctx[5]
  ) } });
  return {
    c() {
      create_component(dashboardcouponcard.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardcouponcard, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dashboardcouponcard_changes = {};
      if (dirty & /*$query*/
      2)
        dashboardcouponcard_changes.coupon = /*coupon*/
        ctx2[5];
      dashboardcouponcard.$set(dashboardcouponcard_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboardcouponcard.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardcouponcard.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dashboardcouponcard, detaching);
    }
  };
}
function create_fragment$8(ctx) {
  let if_block_anchor;
  let current;
  let if_block = isLoggedIn && create_if_block$6(ctx);
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (isLoggedIn)
        if_block.p(ctx2, dirty);
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function instance$8($$self, $$props, $$invalidate) {
  let $pluginSettings;
  let $query;
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(0, $pluginSettings = $$value));
  const query = createQuery({
    queryKey: [QueryKeys.coupons],
    queryFn: async () => await apiService.getCoupons(window.leatMiddlewareConfig.userId),
    enabled: isLoggedIn
  });
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  function getNavItemText(text2) {
    var _a2;
    if (!text2)
      return "";
    const creditsName2 = (_a2 = $pluginSettings == null ? void 0 : $pluginSettings.credits_name) == null ? void 0 : _a2[currentLanguage];
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": creditsName2 ?? ""
      }
    ]);
  }
  return [$pluginSettings, $query, query, getNavItemText];
}
class Dashboard_coupons extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$8, create_fragment$8, safe_not_equal, {});
  }
}
function cn(...inputs) {
  return clsx(...inputs);
}
const button_svelte_svelte_type_style_lang = "";
function create_if_block$5(ctx) {
  let svg;
  let circle;
  let path;
  return {
    c() {
      svg = svg_element("svg");
      circle = svg_element("circle");
      path = svg_element("path");
      attr(circle, "class", "leat-spinner-bg svelte-7cph0x");
      attr(circle, "cx", "12");
      attr(circle, "cy", "12");
      attr(circle, "r", "10");
      attr(circle, "stroke", "currentColor");
      attr(circle, "stroke-width", "4");
      attr(path, "class", "leat-spinner-fr svelte-7cph0x");
      attr(path, "fill", "currentColor");
      attr(path, "d", "M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z");
      attr(svg, "class", "leat-spinner leat-animate-spin svelte-7cph0x");
      attr(svg, "xmlns", "http://www.w3.org/2000/svg");
      attr(svg, "fill", "none");
      attr(svg, "viewBox", "0 0 24 24");
    },
    m(target, anchor) {
      insert(target, svg, anchor);
      append(svg, circle);
      append(svg, path);
    },
    d(detaching) {
      if (detaching) {
        detach(svg);
      }
    }
  };
}
function create_default_slot$4(ctx) {
  let t;
  let span;
  let current;
  let if_block = (
    /*loading*/
    ctx[1] && create_if_block$5()
  );
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[8],
    null
  );
  return {
    c() {
      if (if_block)
        if_block.c();
      t = space();
      span = element("span");
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, t, anchor);
      insert(target, span, anchor);
      if (default_slot) {
        default_slot.m(span, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*loading*/
        ctx2[1]
      ) {
        if (if_block)
          ;
        else {
          if_block = create_if_block$5();
          if_block.c();
          if_block.m(t.parentNode, t);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        256)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[8],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[8]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[8],
              dirty,
              null
            ),
            null
          );
        }
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(default_slot, local);
      current = true;
    },
    o(local) {
      transition_out(default_slot, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(span);
      }
      if (if_block)
        if_block.d(detaching);
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$7(ctx) {
  let buttonprimitive_root;
  let current;
  const buttonprimitive_root_spread_levels = [
    { builders: (
      /*builders*/
      ctx[3]
    ) },
    {
      class: cn("leat-button", `leat-button--${/*variant*/
      ctx[2]}`, {
        "leat-button--disabled": (
          /*$$restProps*/
          ctx[4].disabled
        ),
        className: (
          /*className*/
          ctx[0]
        )
      })
    },
    { type: "button" },
    /*$$restProps*/
    ctx[4]
  ];
  let buttonprimitive_root_props = {
    $$slots: { default: [create_default_slot$4] },
    $$scope: { ctx }
  };
  for (let i = 0; i < buttonprimitive_root_spread_levels.length; i += 1) {
    buttonprimitive_root_props = assign(buttonprimitive_root_props, buttonprimitive_root_spread_levels[i]);
  }
  buttonprimitive_root = new Button$1({ props: buttonprimitive_root_props });
  buttonprimitive_root.$on(
    "click",
    /*click_handler*/
    ctx[6]
  );
  buttonprimitive_root.$on(
    "keydown",
    /*keydown_handler*/
    ctx[7]
  );
  return {
    c() {
      create_component(buttonprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(buttonprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const buttonprimitive_root_changes = dirty & /*builders, variant, $$restProps, className*/
      29 ? get_spread_update(buttonprimitive_root_spread_levels, [
        dirty & /*builders*/
        8 && { builders: (
          /*builders*/
          ctx2[3]
        ) },
        dirty & /*variant, $$restProps, className*/
        21 && {
          class: cn("leat-button", `leat-button--${/*variant*/
          ctx2[2]}`, {
            "leat-button--disabled": (
              /*$$restProps*/
              ctx2[4].disabled
            ),
            className: (
              /*className*/
              ctx2[0]
            )
          })
        },
        buttonprimitive_root_spread_levels[2],
        dirty & /*$$restProps*/
        16 && get_spread_object(
          /*$$restProps*/
          ctx2[4]
        )
      ]) : {};
      if (dirty & /*$$scope, loading*/
      258) {
        buttonprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      buttonprimitive_root.$set(buttonprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(buttonprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(buttonprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(buttonprimitive_root, detaching);
    }
  };
}
function instance$7($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "loading", "variant", "builders"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { loading = false } = $$props;
  let { variant = "primary" } = $$props;
  let { builders = [] } = $$props;
  function click_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("loading" in $$new_props)
      $$invalidate(1, loading = $$new_props.loading);
    if ("variant" in $$new_props)
      $$invalidate(2, variant = $$new_props.variant);
    if ("builders" in $$new_props)
      $$invalidate(3, builders = $$new_props.builders);
    if ("$$scope" in $$new_props)
      $$invalidate(8, $$scope = $$new_props.$$scope);
  };
  return [
    className,
    loading,
    variant,
    builders,
    $$restProps,
    slots,
    click_handler,
    keydown_handler,
    $$scope
  ];
}
class Button extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$7, create_fragment$7, safe_not_equal, {
      class: 0,
      loading: 1,
      variant: 2,
      builders: 3
    });
  }
}
const leatService = new LeatFrontendService();
const contactStore = writable(null);
const hasLeatAccount = derived(contactStore, ($contact) => ($contact == null ? void 0 : $contact.contact) !== null);
const dashboardEarnCard_svelte_svelte_type_style_lang = "";
function create_if_block_3$2(ctx) {
  let html_tag;
  let raw_value = (
    /*getLabel*/
    ctx[7](
      getTranslatedText(
        /*earnRule*/
        ctx[0].label.value
      ),
      /*earnRule*/
      ctx[0].credits.value ?? 0
    ) + ""
  );
  let html_anchor;
  return {
    c() {
      html_tag = new HtmlTag(false);
      html_anchor = empty();
      html_tag.a = html_anchor;
    },
    m(target, anchor) {
      html_tag.m(raw_value, target, anchor);
      insert(target, html_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*earnRule*/
      1 && raw_value !== (raw_value = /*getLabel*/
      ctx2[7](
        getTranslatedText(
          /*earnRule*/
          ctx2[0].label.value
        ),
        /*earnRule*/
        ctx2[0].credits.value ?? 0
      ) + ""))
        html_tag.p(raw_value);
    },
    d(detaching) {
      if (detaching) {
        detach(html_anchor);
        html_tag.d();
      }
    }
  };
}
function create_if_block$4(ctx) {
  let div;
  let current_block_type_index;
  let if_block;
  let current;
  const if_block_creators = [create_if_block_1$5, create_else_block$2];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (!/*hasClaimed*/
    ctx2[1])
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      div = element("div");
      if_block.c();
      attr(div, "class", "leat-dashboard-earn-card__action svelte-1n86gg2");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if_blocks[current_block_type_index].m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if_blocks[current_block_type_index].p(ctx2, dirty);
      } else {
        group_outros();
        transition_out(if_blocks[previous_block_index], 1, 1, () => {
          if_blocks[previous_block_index] = null;
        });
        check_outros();
        if_block = if_blocks[current_block_type_index];
        if (!if_block) {
          if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block.c();
        } else {
          if_block.p(ctx2, dirty);
        }
        transition_in(if_block, 1);
        if_block.m(div, null);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if_blocks[current_block_type_index].d();
    }
  };
}
function create_else_block$2(ctx) {
  let checkcircle;
  let current;
  checkcircle = new CheckCircle({ props: { size: "24", color: "#3da121" } });
  return {
    c() {
      create_component(checkcircle.$$.fragment);
    },
    m(target, anchor) {
      mount_component(checkcircle, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(checkcircle.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(checkcircle.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(checkcircle, detaching);
    }
  };
}
function create_if_block_1$5(ctx) {
  let button;
  let t;
  let if_block_anchor;
  let current;
  button = new Button({
    props: {
      loading: (
        /*$claimRewardMutation*/
        ctx[3].isPending
      ),
      disabled: (
        /*$claimRewardMutation*/
        ctx[3].isPending
      ),
      variant: "primary",
      $$slots: { default: [create_default_slot$3] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*handleClaimAndOpenLink*/
    ctx[8]
  );
  let if_block = (
    /*$claimRewardMutation*/
    ctx[3].isError && create_if_block_2$3(ctx)
  );
  return {
    c() {
      create_component(button.$$.fragment);
      t = space();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      mount_component(button, target, anchor);
      insert(target, t, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$claimRewardMutation*/
      8)
        button_changes.loading = /*$claimRewardMutation*/
        ctx2[3].isPending;
      if (dirty & /*$claimRewardMutation*/
      8)
        button_changes.disabled = /*$claimRewardMutation*/
        ctx2[3].isPending;
      if (dirty & /*$$scope, $pluginSettings*/
      65568) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*$claimRewardMutation*/
        ctx2[3].isError
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_2$3(ctx2);
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block_anchor);
      }
      destroy_component(button, detaching);
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_default_slot$3(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[5].dashboard_earn_cta
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      32 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[5].dashboard_earn_cta
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_2$3(ctx) {
  let div;
  let t_value = (
    /*$claimRewardMutation*/
    ctx[3].error.message + ""
  );
  let t;
  return {
    c() {
      div = element("div");
      t = text(t_value);
      set_style(div, "color", "red");
      set_style(div, "margin-top", "8px");
      set_style(div, "font-size", "13px");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*$claimRewardMutation*/
      8 && t_value !== (t_value = /*$claimRewardMutation*/
      ctx2[3].error.message + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$6(ctx) {
  let div2;
  let div1;
  let div0;
  let raw_value = (
    /*earnRule*/
    ctx[0].svg + ""
  );
  let t0;
  let h4;
  let t1;
  let current;
  let if_block0 = (
    /*earnRule*/
    ctx[0].label.value && create_if_block_3$2(ctx)
  );
  let if_block1 = isLoggedIn && /*isSocial*/
  ctx[2] && /*$hasLeatAccount*/
  ctx[4] && create_if_block$4(ctx);
  return {
    c() {
      div2 = element("div");
      div1 = element("div");
      div0 = element("div");
      t0 = space();
      h4 = element("h4");
      if (if_block0)
        if_block0.c();
      t1 = space();
      if (if_block1)
        if_block1.c();
      attr(div0, "class", "leat-dashboard-earn-card__icon svelte-1n86gg2");
      attr(h4, "class", "leat-dashboard-earn-card__header svelte-1n86gg2");
      attr(div2, "class", "leat-dashboard-earn-card svelte-1n86gg2");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      append(div1, div0);
      div0.innerHTML = raw_value;
      append(div1, t0);
      append(div1, h4);
      if (if_block0)
        if_block0.m(h4, null);
      append(div1, t1);
      if (if_block1)
        if_block1.m(div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      if ((!current || dirty & /*earnRule*/
      1) && raw_value !== (raw_value = /*earnRule*/
      ctx2[0].svg + ""))
        div0.innerHTML = raw_value;
      if (
        /*earnRule*/
        ctx2[0].label.value
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_3$2(ctx2);
          if_block0.c();
          if_block0.m(h4, null);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      if (isLoggedIn && /*isSocial*/
      ctx2[2] && /*$hasLeatAccount*/
      ctx2[4]) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*isSocial, $hasLeatAccount*/
          20) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$4(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div1, null);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if (if_block0)
        if_block0.d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function getSocialLink(type, handle) {
  switch (type) {
    case "LIKE_ON_FACEBOOK":
      return `https://www.facebook.com/${handle}`;
    case "FOLLOW_ON_INSTAGRAM":
      return `https://www.instagram.com/${handle}`;
    case "FOLLOW_ON_TIKTOK":
      return `https://www.tiktok.com/@${handle}`;
    default:
      return "";
  }
}
function instance$6($$self, $$props, $$invalidate) {
  let isSocial;
  let isClaimableOnce;
  let hasClaimed;
  let $contactStore;
  let $claimRewardMutation;
  let $creditsName;
  let $hasLeatAccount;
  let $pluginSettings;
  component_subscribe($$self, contactStore, ($$value) => $$invalidate(10, $contactStore = $$value));
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(12, $creditsName = $$value));
  component_subscribe($$self, hasLeatAccount, ($$value) => $$invalidate(4, $hasLeatAccount = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(5, $pluginSettings = $$value));
  let { earnRule } = $$props;
  let socialLinkToOpen = null;
  const socialTypes = ["LIKE_ON_FACEBOOK", "FOLLOW_ON_INSTAGRAM", "FOLLOW_ON_TIKTOK"];
  const claimableOnceTypes = [...socialTypes, "CREATE_ACCOUNT"];
  const queryClient = useQueryClient();
  const claimRewardMutation = createMutation({
    mutationKey: [MutationKeys.claimReward],
    mutationFn: () => leatService.claimReward(earnRule.id, window.leatMiddlewareConfig.userId),
    onSuccess: () => {
      const handle = earnRule.socialHandle.value;
      if (handle) {
        socialLinkToOpen = getSocialLink(earnRule.type.value, handle);
      }
      queryClient.invalidateQueries({ queryKey: [QueryKeys.contact] });
    }
  });
  component_subscribe($$self, claimRewardMutation, (value) => $$invalidate(3, $claimRewardMutation = value));
  function getLabel(text2, credits) {
    if (!text2)
      return "";
    const handle = earnRule.socialHandle.value;
    return replaceStrings(text2, [
      {
        "{{ credits_currency }}": $creditsName ?? "",
        "{{ credits }}": (credits == null ? void 0 : credits.toString()) ?? "0",
        "{{ handle }}": handle ? `@${handle}` : ""
      }
    ]);
  }
  function handleClaimAndOpenLink() {
    $claimRewardMutation.mutateAsync().then(() => {
      if (socialLinkToOpen) {
        window.open(socialLinkToOpen, "_blank");
        socialLinkToOpen = null;
      }
    });
  }
  $$self.$$set = ($$props2) => {
    if ("earnRule" in $$props2)
      $$invalidate(0, earnRule = $$props2.earnRule);
  };
  $$self.$$.update = () => {
    var _a2;
    if ($$self.$$.dirty & /*earnRule*/
    1) {
      $$invalidate(2, isSocial = socialTypes.includes(earnRule.type.value));
    }
    if ($$self.$$.dirty & /*earnRule*/
    1) {
      $$invalidate(9, isClaimableOnce = claimableOnceTypes.includes(earnRule.type.value));
    }
    if ($$self.$$.dirty & /*$contactStore, earnRule, isClaimableOnce*/
    1537) {
      $$invalidate(1, hasClaimed = (_a2 = $contactStore == null ? void 0 : $contactStore.claimedRewards) == null ? void 0 : _a2.find((reward) => reward.earn_rule_id === earnRule.id.toString() && isClaimableOnce));
    }
  };
  return [
    earnRule,
    hasClaimed,
    isSocial,
    $claimRewardMutation,
    $hasLeatAccount,
    $pluginSettings,
    claimRewardMutation,
    getLabel,
    handleClaimAndOpenLink,
    isClaimableOnce,
    $contactStore
  ];
}
class Dashboard_earn_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$6, create_fragment$6, safe_not_equal, { earnRule: 0 });
  }
}
const dashboardEarn_svelte_svelte_type_style_lang = "";
function get_each_context$2(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[5] = list[i];
  return child_ctx;
}
function create_if_block$3(ctx) {
  let div;
  let current;
  let each_value = ensure_array_like(
    /*$query*/
    ctx[1].data
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$2(get_each_context$2(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", "leat-dashboard-earn__cards svelte-1a0kxx4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div, null);
        }
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      2) {
        each_value = ensure_array_like(
          /*$query*/
          ctx2[1].data
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$2(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$2(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(div, null);
          }
        }
        group_outros();
        for (i = each_value.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_if_block_1$4(ctx) {
  let dashboardearncard;
  let current;
  dashboardearncard = new Dashboard_earn_card({ props: { earnRule: (
    /*earnRule*/
    ctx[5]
  ) } });
  return {
    c() {
      create_component(dashboardearncard.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardearncard, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dashboardearncard_changes = {};
      if (dirty & /*$query*/
      2)
        dashboardearncard_changes.earnRule = /*earnRule*/
        ctx2[5];
      dashboardearncard.$set(dashboardearncard_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboardearncard.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardearncard.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dashboardearncard, detaching);
    }
  };
}
function create_each_block$2(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*earnRule*/
    ctx[5].label.value && create_if_block_1$4(ctx)
  );
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*earnRule*/
        ctx2[5].label.value
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$query*/
          2) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_1$4(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_fragment$5(ctx) {
  let div1;
  let div0;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[3](getTranslatedText(
      /*$pluginSettings*/
      ctx[0].dashboard_nav_earn
    )) + ""
  );
  let t0;
  let t1;
  let current;
  let if_block = (
    /*$query*/
    ctx[1].data && /*$query*/
    ctx[1].data.length > 0 && create_if_block$3(ctx)
  );
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      h3 = element("h3");
      t0 = text(t0_value);
      t1 = space();
      if (if_block)
        if_block.c();
      attr(h3, "class", "leat-dashboard__header svelte-1a0kxx4");
      attr(div1, "class", "leat-dashboard-earn svelte-1a0kxx4");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      append(div0, h3);
      append(h3, t0);
      append(div0, t1);
      if (if_block)
        if_block.m(div0, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      if ((!current || dirty & /*$pluginSettings*/
      1) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[3](getTranslatedText(
        /*$pluginSettings*/
        ctx2[0].dashboard_nav_earn
      )) + ""))
        set_data(t0, t0_value);
      if (
        /*$query*/
        ctx2[1].data && /*$query*/
        ctx2[1].data.length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$query*/
          2) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$3(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div0, null);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      if (if_block)
        if_block.d();
    }
  };
}
function instance$5($$self, $$props, $$invalidate) {
  let $creditsName;
  let $pluginSettings;
  let $query;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(4, $creditsName = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(0, $pluginSettings = $$value));
  const query = createQuery({
    queryKey: [QueryKeys.earnRules],
    queryFn: async () => await apiService.getEarnRules()
  });
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  function getNavItemText(text2) {
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": $creditsName ?? ""
      }
    ]);
  }
  return [$pluginSettings, $query, query, getNavItemText];
}
class Dashboard_earn extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$5, create_fragment$5, safe_not_equal, {});
  }
}
const dashboardHeaderPts_svelte_svelte_type_style_lang = "";
function get_each_context$1(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[10] = list[i].icon;
  child_ctx[11] = list[i].text;
  child_ctx[12] = list[i].id;
  return child_ctx;
}
function create_else_block_1(ctx) {
  let t_value = (
    /*getHeaderTitle*/
    ctx[6](getTranslatedText(
      /*$pluginSettings*/
      ctx[2].dashboard_title_logged_out
    ) ?? "", 400) + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      4 && t_value !== (t_value = /*getHeaderTitle*/
      ctx2[6](getTranslatedText(
        /*$pluginSettings*/
        ctx2[2].dashboard_title_logged_out
      ) ?? "", 400) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_5$1(ctx) {
  let if_block_anchor;
  function select_block_type_1(ctx2, dirty) {
    if (
      /*isContactNull*/
      ctx2[0]
    )
      return create_if_block_6$1;
    return create_else_block$1;
  }
  let current_block_type = select_block_type_1(ctx);
  let if_block = current_block_type(ctx);
  return {
    c() {
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (current_block_type === (current_block_type = select_block_type_1(ctx2)) && if_block) {
        if_block.p(ctx2, dirty);
      } else {
        if_block.d(1);
        if_block = current_block_type(ctx2);
        if (if_block) {
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      }
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if_block.d(detaching);
    }
  };
}
function create_else_block$1(ctx) {
  var _a2, _b, _c;
  let t_value = (
    /*getHeaderTitle*/
    ctx[6](
      getTranslatedText(
        /*$pluginSettings*/
        ctx[2].dashboard_title_logged_in
      ),
      /*$contactStore*/
      ((_c = (_b = (_a2 = ctx[3]) == null ? void 0 : _a2.contact) == null ? void 0 : _b.balance) == null ? void 0 : _c.credits) ?? 0
    ) + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      var _a3, _b2, _c2;
      if (dirty & /*$pluginSettings, $contactStore*/
      12 && t_value !== (t_value = /*getHeaderTitle*/
      ctx2[6](
        getTranslatedText(
          /*$pluginSettings*/
          ctx2[2].dashboard_title_logged_in
        ),
        /*$contactStore*/
        ((_c2 = (_b2 = (_a3 = ctx2[3]) == null ? void 0 : _a3.contact) == null ? void 0 : _b2.balance) == null ? void 0 : _c2.credits) ?? 0
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_6$1(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[2].dashboard_title_join_program
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      4 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[2].dashboard_title_join_program
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_3$1(ctx) {
  let div;
  let button;
  let t;
  let current;
  button = new Button({
    props: {
      variant: "primary",
      loading: (
        /*$joinProgramMutation*/
        ctx[1].isPending
      ),
      $$slots: { default: [create_default_slot_2] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*handleJoinProgram*/
    ctx[8]
  );
  let if_block = (
    /*$joinProgramMutation*/
    ctx[1].isError && create_if_block_4$1(ctx)
  );
  return {
    c() {
      div = element("div");
      create_component(button.$$.fragment);
      t = space();
      if (if_block)
        if_block.c();
      attr(div, "class", "leat-dashboard__cta svelte-118zeiw");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(button, div, null);
      append(div, t);
      if (if_block)
        if_block.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$joinProgramMutation*/
      2)
        button_changes.loading = /*$joinProgramMutation*/
        ctx2[1].isPending;
      if (dirty & /*$$scope, $pluginSettings*/
      32772) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*$joinProgramMutation*/
        ctx2[1].isError
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_4$1(ctx2);
          if_block.c();
          if_block.m(div, null);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(button);
      if (if_block)
        if_block.d();
    }
  };
}
function create_if_block_1$3(ctx) {
  var _a2;
  let div;
  let current;
  let if_block = ((_a2 = window.leatWcSettings.storePages.myaccount) == null ? void 0 : _a2.permalink) && create_if_block_2$2(ctx);
  return {
    c() {
      div = element("div");
      if (if_block)
        if_block.c();
      attr(div, "class", "leat-dashboard__cta svelte-118zeiw");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (if_block)
        if_block.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      var _a3;
      if ((_a3 = window.leatWcSettings.storePages.myaccount) == null ? void 0 : _a3.permalink)
        if_block.p(ctx2, dirty);
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if (if_block)
        if_block.d();
    }
  };
}
function create_default_slot_2(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[2].dashboard_join_program_cta
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      4 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[2].dashboard_join_program_cta
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_4$1(ctx) {
  let p;
  let t_value = (
    /*$joinProgramMutation*/
    ctx[1].error.message + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "leat-dashboard__error");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*$joinProgramMutation*/
      2 && t_value !== (t_value = /*$joinProgramMutation*/
      ctx2[1].error.message + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_2$2(ctx) {
  var _a2, _b;
  let button0;
  let t;
  let button1;
  let current;
  button0 = new Button({
    props: {
      href: (_a2 = window.leatWcSettings.storePages.myaccount) == null ? void 0 : _a2.permalink,
      variant: "primary",
      $$slots: { default: [create_default_slot_1] },
      $$scope: { ctx }
    }
  });
  button1 = new Button({
    props: {
      href: (_b = window.leatWcSettings.storePages.myaccount) == null ? void 0 : _b.permalink,
      variant: "primary",
      $$slots: { default: [create_default_slot$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(button0.$$.fragment);
      t = space();
      create_component(button1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(button0, target, anchor);
      insert(target, t, anchor);
      mount_component(button1, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const button0_changes = {};
      if (dirty & /*$$scope, $pluginSettings*/
      32772) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      const button1_changes = {};
      if (dirty & /*$$scope, $pluginSettings*/
      32772) {
        button1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button1.$set(button1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(button0.$$.fragment, local);
      transition_in(button1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button0.$$.fragment, local);
      transition_out(button1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(button0, detaching);
      destroy_component(button1, detaching);
    }
  };
}
function create_default_slot_1(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[2].dashboard_join_cta
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      4 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[2].dashboard_join_cta
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$2(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[2].dashboard_login_cta
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      4 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[2].dashboard_login_cta
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$2(ctx) {
  let nav;
  let ul;
  let current;
  let each_value = ensure_array_like(
    /*navItems*/
    ctx[5]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$1(get_each_context$1(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      nav = element("nav");
      ul = element("ul");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(ul, "class", "leat-dashboard__list svelte-118zeiw");
      attr(nav, "class", "leat-dashboard__nav svelte-118zeiw");
    },
    m(target, anchor) {
      insert(target, nav, anchor);
      append(nav, ul);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(ul, null);
        }
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*handleScrollNavigation, navItems, getNavItemText*/
      160) {
        each_value = ensure_array_like(
          /*navItems*/
          ctx2[5]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$1(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$1(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(ul, null);
          }
        }
        group_outros();
        for (i = each_value.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(nav);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_each_block$1(ctx) {
  let li;
  let button;
  let switch_instance;
  let t0;
  let t1_value = (
    /*getNavItemText*/
    ctx[7](
      /*text*/
      ctx[11]
    ) + ""
  );
  let t1;
  let t2;
  let current;
  let mounted;
  let dispose;
  var switch_value = (
    /*icon*/
    ctx[10]
  );
  function switch_props(ctx2, dirty) {
    return { props: { size: 24 } };
  }
  if (switch_value) {
    switch_instance = construct_svelte_component(switch_value, switch_props());
  }
  return {
    c() {
      li = element("li");
      button = element("button");
      if (switch_instance)
        create_component(switch_instance.$$.fragment);
      t0 = space();
      t1 = text(t1_value);
      t2 = space();
      attr(button, "class", "leat-dashboard__item svelte-118zeiw");
    },
    m(target, anchor) {
      insert(target, li, anchor);
      append(li, button);
      if (switch_instance)
        mount_component(switch_instance, button, null);
      append(button, t0);
      append(button, t1);
      append(li, t2);
      current = true;
      if (!mounted) {
        dispose = listen(button, "click", handleScrollNavigation(
          /*id*/
          ctx[12]
        ));
        mounted = true;
      }
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      if (switch_value !== (switch_value = /*icon*/
      ctx[10])) {
        if (switch_instance) {
          group_outros();
          const old_component = switch_instance;
          transition_out(old_component.$$.fragment, 1, 0, () => {
            destroy_component(old_component, 1);
          });
          check_outros();
        }
        if (switch_value) {
          switch_instance = construct_svelte_component(switch_value, switch_props());
          create_component(switch_instance.$$.fragment);
          transition_in(switch_instance.$$.fragment, 1);
          mount_component(switch_instance, button, t0);
        } else {
          switch_instance = null;
        }
      }
    },
    i(local) {
      if (current)
        return;
      if (switch_instance)
        transition_in(switch_instance.$$.fragment, local);
      current = true;
    },
    o(local) {
      if (switch_instance)
        transition_out(switch_instance.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(li);
      }
      if (switch_instance)
        destroy_component(switch_instance);
      mounted = false;
      dispose();
    }
  };
}
function create_fragment$4(ctx) {
  let section;
  let h2;
  let t0;
  let current_block_type_index;
  let if_block1;
  let t1;
  let current;
  function select_block_type(ctx2, dirty) {
    if (isLoggedIn)
      return create_if_block_5$1;
    return create_else_block_1;
  }
  let current_block_type = select_block_type();
  let if_block0 = current_block_type(ctx);
  const if_block_creators = [create_if_block_1$3, create_if_block_3$1];
  const if_blocks = [];
  function select_block_type_2(ctx2, dirty) {
    if (!isLoggedIn)
      return 0;
    if (
      /*isContactNull*/
      ctx2[0]
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type_2(ctx))) {
    if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  let if_block2 = isLoggedIn && !/*isContactNull*/
  ctx[0] && create_if_block$2(ctx);
  return {
    c() {
      section = element("section");
      h2 = element("h2");
      if_block0.c();
      t0 = space();
      if (if_block1)
        if_block1.c();
      t1 = space();
      if (if_block2)
        if_block2.c();
      attr(h2, "class", "leat-dashboard__header svelte-118zeiw");
      attr(section, "class", "svelte-118zeiw");
    },
    m(target, anchor) {
      insert(target, section, anchor);
      append(section, h2);
      if_block0.m(h2, null);
      append(section, t0);
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(section, null);
      }
      append(section, t1);
      if (if_block2)
        if_block2.m(section, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      if_block0.p(ctx2, dirty);
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_2(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block1) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block1 = if_blocks[current_block_type_index];
          if (!if_block1) {
            if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block1.c();
          } else {
            if_block1.p(ctx2, dirty);
          }
          transition_in(if_block1, 1);
          if_block1.m(section, t1);
        } else {
          if_block1 = null;
        }
      }
      if (isLoggedIn && !/*isContactNull*/
      ctx2[0]) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
          if (dirty & /*isContactNull*/
          1) {
            transition_in(if_block2, 1);
          }
        } else {
          if_block2 = create_if_block$2(ctx2);
          if_block2.c();
          transition_in(if_block2, 1);
          if_block2.m(section, null);
        }
      } else if (if_block2) {
        group_outros();
        transition_out(if_block2, 1, 1, () => {
          if_block2 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block1);
      transition_in(if_block2);
      current = true;
    },
    o(local) {
      transition_out(if_block1);
      transition_out(if_block2);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(section);
      }
      if_block0.d();
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d();
      }
      if (if_block2)
        if_block2.d();
    }
  };
}
function handleScrollNavigation(id) {
  return () => {
    const element2 = document.querySelector(`.leat-dashboard-${id}`);
    if (element2) {
      element2.scrollIntoView({ behavior: "smooth" });
    }
  };
}
function instance$4($$self, $$props, $$invalidate) {
  let isContactNull;
  let $hasLeatAccount;
  let $joinProgramMutation;
  let $pluginSettings;
  let $contactStore;
  component_subscribe($$self, hasLeatAccount, ($$value) => $$invalidate(9, $hasLeatAccount = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(2, $pluginSettings = $$value));
  component_subscribe($$self, contactStore, ($$value) => $$invalidate(3, $contactStore = $$value));
  const joinProgramMutation = createMutation({
    mutationKey: [MutationKeys.joinProgram],
    mutationFn: () => leatService.joinProgram(window.leatMiddlewareConfig.userId),
    onSuccess: () => {
      location.reload();
    }
  });
  component_subscribe($$self, joinProgramMutation, (value) => $$invalidate(1, $joinProgramMutation = value));
  const navItems = [
    {
      icon: Tag,
      id: "coupons",
      text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_coupons)
    },
    {
      icon: BadgeEuro,
      id: "earn",
      text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_earn)
    },
    {
      icon: ShoppingBag,
      id: "rewards",
      text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_rewards)
    }
  ];
  function getHeaderTitle(text2, credits) {
    if (!text2)
      return "";
    const creditsName2 = getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.credits_name);
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": creditsName2 ?? "",
        "{{credits}}": (credits == null ? void 0 : credits.toString()) ?? "0"
      }
    ]);
  }
  function getNavItemText(text2) {
    if (!text2)
      return "";
    const creditsName2 = getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.credits_name);
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": creditsName2 ?? ""
      }
    ]);
  }
  function handleJoinProgram() {
    $joinProgramMutation.mutate();
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$hasLeatAccount*/
    512) {
      $$invalidate(0, isContactNull = isLoggedIn && !$hasLeatAccount);
    }
  };
  return [
    isContactNull,
    $joinProgramMutation,
    $pluginSettings,
    $contactStore,
    joinProgramMutation,
    navItems,
    getHeaderTitle,
    getNavItemText,
    handleJoinProgram,
    $hasLeatAccount
  ];
}
class Dashboard_header_pts extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$4, create_fragment$4, safe_not_equal, {});
  }
}
const dashboardSpendRuleCard_svelte_svelte_type_style_lang = "";
function create_if_block_7(ctx) {
  let div;
  let t;
  return {
    c() {
      div = element("div");
      t = text(
        /*creditsRequired*/
        ctx[1]
      );
      attr(div, "class", "leat-dashboard-reward-card__badge svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*creditsRequired*/
      2)
        set_data(
          t,
          /*creditsRequired*/
          ctx2[1]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_else_block(ctx) {
  let gift;
  let current;
  gift = new Gift({ props: { size: 48 } });
  return {
    c() {
      create_component(gift.$$.fragment);
    },
    m(target, anchor) {
      mount_component(gift, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(gift.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(gift.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(gift, detaching);
    }
  };
}
function create_if_block_6(ctx) {
  let img;
  let img_src_value;
  return {
    c() {
      img = element("img");
      if (!src_url_equal(img.src, img_src_value = /*rule*/
      ctx[0].image.value))
        attr(img, "src", img_src_value);
      attr(img, "alt", wp.i18n.__("Reward image", "leat-crm"));
      attr(img, "class", "svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, img, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*rule*/
      1 && !src_url_equal(img.src, img_src_value = /*rule*/
      ctx2[0].image.value)) {
        attr(img, "src", img_src_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(img);
      }
    }
  };
}
function create_if_block_5(ctx) {
  let t_value = getSpendRuleLabel(
    getTranslatedText(
      /*rule*/
      ctx[0].label.value
    ),
    /*rule*/
    ctx[0].creditCost.value,
    /*$creditsName*/
    ctx[3],
    /*rule*/
    ctx[0].discountValue.value,
    /*rule*/
    ctx[0].discountType.value
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*rule, $creditsName*/
      9 && t_value !== (t_value = getSpendRuleLabel(
        getTranslatedText(
          /*rule*/
          ctx2[0].label.value
        ),
        /*rule*/
        ctx2[0].creditCost.value,
        /*$creditsName*/
        ctx2[3],
        /*rule*/
        ctx2[0].discountValue.value,
        /*rule*/
        ctx2[0].discountType.value
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_4(ctx) {
  let t_value = (
    /*getDescription*/
    ctx[10](
      getTranslatedText(
        /*rule*/
        ctx[0].description.value
      ),
      /*creditsRequired*/
      ctx[1]
    ) + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*rule, creditsRequired*/
      3 && t_value !== (t_value = /*getDescription*/
      ctx2[10](
        getTranslatedText(
          /*rule*/
          ctx2[0].description.value
        ),
        /*creditsRequired*/
        ctx2[1]
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_2$1(ctx) {
  let div;
  let progress_1;
  let t;
  let if_block = (
    /*$pluginSettings*/
    ctx[5].credits_spend_rule_progress && create_if_block_3(ctx)
  );
  return {
    c() {
      div = element("div");
      progress_1 = element("progress");
      t = space();
      if (if_block)
        if_block.c();
      progress_1.value = /*$progress*/
      ctx[4];
      attr(progress_1, "class", "svelte-1p3mrfx");
      attr(div, "class", "leat-dashboard-reward-card__progress svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, progress_1);
      append(div, t);
      if (if_block)
        if_block.m(div, null);
    },
    p(ctx2, dirty) {
      if (dirty & /*$progress*/
      16) {
        progress_1.value = /*$progress*/
        ctx2[4];
      }
      if (
        /*$pluginSettings*/
        ctx2[5].credits_spend_rule_progress
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_3(ctx2);
          if_block.c();
          if_block.m(div, null);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if (if_block)
        if_block.d();
    }
  };
}
function create_if_block_3(ctx) {
  let p;
  let t_value = (
    /*getProgressText*/
    ctx[11](
      getTranslatedText(
        /*$pluginSettings*/
        ctx[5].credits_spend_rule_progress
      ),
      /*creditsRequired*/
      ctx[1]
    ) + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings, creditsRequired*/
      34 && t_value !== (t_value = /*getProgressText*/
      ctx2[11](
        getTranslatedText(
          /*$pluginSettings*/
          ctx2[5].credits_spend_rule_progress
        ),
        /*creditsRequired*/
        ctx2[1]
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block$1(ctx) {
  let div;
  let button;
  let t;
  let current;
  button = new Button({
    props: {
      loading: (
        /*$claimSpendRuleMutation*/
        ctx[7].isPending
      ),
      disabled: (
        /*$claimSpendRuleMutation*/
        ctx[7].isPending || !/*hasEnoughCredits*/
        ctx[2]
      ),
      variant: "primary",
      $$slots: { default: [create_default_slot$1] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*click_handler*/
    ctx[14]
  );
  let if_block = (
    /*$claimSpendRuleMutation*/
    ctx[7].isError && create_if_block_1$2(ctx)
  );
  return {
    c() {
      div = element("div");
      create_component(button.$$.fragment);
      t = space();
      if (if_block)
        if_block.c();
      attr(div, "class", "leat-dashboard-earn-card__action svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(button, div, null);
      append(div, t);
      if (if_block)
        if_block.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$claimSpendRuleMutation*/
      128)
        button_changes.loading = /*$claimSpendRuleMutation*/
        ctx2[7].isPending;
      if (dirty & /*$claimSpendRuleMutation, hasEnoughCredits*/
      132)
        button_changes.disabled = /*$claimSpendRuleMutation*/
        ctx2[7].isPending || !/*hasEnoughCredits*/
        ctx2[2];
      if (dirty & /*$$scope, $pluginSettings*/
      131104) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*$claimSpendRuleMutation*/
        ctx2[7].isError
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_1$2(ctx2);
          if_block.c();
          if_block.m(div, null);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(button);
      if (if_block)
        if_block.d();
    }
  };
}
function create_default_slot$1(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[5].dashboard_spend_cta
  ) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      32 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[5].dashboard_spend_cta
      ) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_1$2(ctx) {
  let div;
  let t_value = (
    /*$claimSpendRuleMutation*/
    ctx[7].error.message + ""
  );
  let t;
  return {
    c() {
      div = element("div");
      t = text(t_value);
      set_style(div, "color", "red");
      set_style(div, "margin-top", "8px");
      set_style(div, "font-size", "13px");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*$claimSpendRuleMutation*/
      128 && t_value !== (t_value = /*$claimSpendRuleMutation*/
      ctx2[7].error.message + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$3(ctx) {
  let div1;
  let t0;
  let div0;
  let current_block_type_index;
  let if_block1;
  let t1;
  let h4;
  let t2;
  let p;
  let t3;
  let t4;
  let current;
  let if_block0 = (
    /*creditsRequired*/
    ctx[1] && create_if_block_7(ctx)
  );
  const if_block_creators = [create_if_block_6, create_else_block];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a2, _b;
    if (
      /*rule*/
      (_b = (_a2 = ctx2[0]) == null ? void 0 : _a2.image) == null ? void 0 : _b.value
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  let if_block2 = (
    /*rule*/
    ctx[0].label.value && create_if_block_5(ctx)
  );
  let if_block3 = (
    /*rule*/
    ctx[0].description.value && create_if_block_4(ctx)
  );
  let if_block4 = (
    /*creditsRequired*/
    ctx[1] && isLoggedIn && create_if_block_2$1(ctx)
  );
  let if_block5 = isLoggedIn && /*$hasLeatAccount*/
  ctx[6] && create_if_block$1(ctx);
  return {
    c() {
      div1 = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      div0 = element("div");
      if_block1.c();
      t1 = space();
      h4 = element("h4");
      if (if_block2)
        if_block2.c();
      t2 = space();
      p = element("p");
      if (if_block3)
        if_block3.c();
      t3 = space();
      if (if_block4)
        if_block4.c();
      t4 = space();
      if (if_block5)
        if_block5.c();
      attr(div0, "class", "leat-dashboard-reward-card__icon svelte-1p3mrfx");
      attr(h4, "class", "leat-dashboard-reward-card__header svelte-1p3mrfx");
      attr(p, "class", "leat-dashboard-reward-card__description svelte-1p3mrfx");
      attr(div1, "class", "leat-dashboard-reward-card svelte-1p3mrfx");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      if (if_block0)
        if_block0.m(div1, null);
      append(div1, t0);
      append(div1, div0);
      if_blocks[current_block_type_index].m(div0, null);
      append(div1, t1);
      append(div1, h4);
      if (if_block2)
        if_block2.m(h4, null);
      append(div1, t2);
      append(div1, p);
      if (if_block3)
        if_block3.m(p, null);
      append(div1, t3);
      if (if_block4)
        if_block4.m(div1, null);
      append(div1, t4);
      if (if_block5)
        if_block5.m(div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*creditsRequired*/
        ctx2[1]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_7(ctx2);
          if_block0.c();
          if_block0.m(div1, t0);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if_blocks[current_block_type_index].p(ctx2, dirty);
      } else {
        group_outros();
        transition_out(if_blocks[previous_block_index], 1, 1, () => {
          if_blocks[previous_block_index] = null;
        });
        check_outros();
        if_block1 = if_blocks[current_block_type_index];
        if (!if_block1) {
          if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block1.c();
        } else {
          if_block1.p(ctx2, dirty);
        }
        transition_in(if_block1, 1);
        if_block1.m(div0, null);
      }
      if (
        /*rule*/
        ctx2[0].label.value
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
        } else {
          if_block2 = create_if_block_5(ctx2);
          if_block2.c();
          if_block2.m(h4, null);
        }
      } else if (if_block2) {
        if_block2.d(1);
        if_block2 = null;
      }
      if (
        /*rule*/
        ctx2[0].description.value
      ) {
        if (if_block3) {
          if_block3.p(ctx2, dirty);
        } else {
          if_block3 = create_if_block_4(ctx2);
          if_block3.c();
          if_block3.m(p, null);
        }
      } else if (if_block3) {
        if_block3.d(1);
        if_block3 = null;
      }
      if (
        /*creditsRequired*/
        ctx2[1] && isLoggedIn
      ) {
        if (if_block4) {
          if_block4.p(ctx2, dirty);
        } else {
          if_block4 = create_if_block_2$1(ctx2);
          if_block4.c();
          if_block4.m(div1, t4);
        }
      } else if (if_block4) {
        if_block4.d(1);
        if_block4 = null;
      }
      if (isLoggedIn && /*$hasLeatAccount*/
      ctx2[6]) {
        if (if_block5) {
          if_block5.p(ctx2, dirty);
          if (dirty & /*$hasLeatAccount*/
          64) {
            transition_in(if_block5, 1);
          }
        } else {
          if_block5 = create_if_block$1(ctx2);
          if_block5.c();
          transition_in(if_block5, 1);
          if_block5.m(div1, null);
        }
      } else if (if_block5) {
        group_outros();
        transition_out(if_block5, 1, 1, () => {
          if_block5 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block1);
      transition_in(if_block5);
      current = true;
    },
    o(local) {
      transition_out(if_block1);
      transition_out(if_block5);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      if (if_block0)
        if_block0.d();
      if_blocks[current_block_type_index].d();
      if (if_block2)
        if_block2.d();
      if (if_block3)
        if_block3.d();
      if (if_block4)
        if_block4.d();
      if (if_block5)
        if_block5.d();
    }
  };
}
function instance$3($$self, $$props, $$invalidate) {
  let creditsAccumulated;
  let creditsRequired;
  let hasEnoughCredits;
  let $creditsName;
  let $contactStore;
  let $progress;
  let $pluginSettings;
  let $hasLeatAccount;
  let $claimSpendRuleMutation;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(3, $creditsName = $$value));
  component_subscribe($$self, contactStore, ($$value) => $$invalidate(13, $contactStore = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(5, $pluginSettings = $$value));
  component_subscribe($$self, hasLeatAccount, ($$value) => $$invalidate(6, $hasLeatAccount = $$value));
  let { rule } = $$props;
  const progress = tweened(0, { duration: 450, easing: cubicOut });
  component_subscribe($$self, progress, (value) => $$invalidate(4, $progress = value));
  const client = useQueryClient();
  const claimSpendRuleMutation = createMutation({
    mutationKey: [MutationKeys.claimSpendRule],
    mutationFn: () => handleClaim(rule.id),
    onSuccess: async () => {
      await client.invalidateQueries({ queryKey: [QueryKeys.coupons] });
      await client.refetchQueries({ queryKey: [QueryKeys.coupons] });
    }
  });
  component_subscribe($$self, claimSpendRuleMutation, (value) => $$invalidate(7, $claimSpendRuleMutation = value));
  function handleClaim(id) {
    return leatService.claimSpendRule(id, window.leatMiddlewareConfig.userId);
  }
  function getDescription(text2, credits) {
    var _a2, _b;
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{ credits_currency }}": $creditsName ?? "",
        "{{ credits }}": (credits == null ? void 0 : credits.toString()) ?? "0",
        "{{ discount }}": ((_b = (_a2 = rule.discountValue) == null ? void 0 : _a2.value) == null ? void 0 : _b.toString()) ?? "0"
      }
    ]);
  }
  function getProgressText(text2, creditsRecuired) {
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{ credits }}": (creditsAccumulated == null ? void 0 : creditsAccumulated.toString()) ?? "0",
        "{{ credits_currency }}": $creditsName ?? "",
        "{{ credits_required }}": (creditsRecuired == null ? void 0 : creditsRecuired.toString()) ?? "0"
      }
    ]);
  }
  const click_handler = () => $claimSpendRuleMutation.mutateAsync();
  $$self.$$set = ($$props2) => {
    if ("rule" in $$props2)
      $$invalidate(0, rule = $$props2.rule);
  };
  $$self.$$.update = () => {
    var _a2, _b;
    if ($$self.$$.dirty & /*$contactStore*/
    8192) {
      $$invalidate(12, creditsAccumulated = ((_b = (_a2 = $contactStore == null ? void 0 : $contactStore.contact) == null ? void 0 : _a2.balance) == null ? void 0 : _b.credits) ?? 0);
    }
    if ($$self.$$.dirty & /*rule*/
    1) {
      $$invalidate(1, creditsRequired = rule.creditCost.value);
    }
    if ($$self.$$.dirty & /*creditsRequired, creditsAccumulated*/
    4098) {
      if (creditsRequired) {
        progress.set(creditsAccumulated / creditsRequired);
      }
    }
    if ($$self.$$.dirty & /*creditsAccumulated, creditsRequired*/
    4098) {
      $$invalidate(2, hasEnoughCredits = creditsAccumulated >= (creditsRequired ?? 0));
    }
  };
  return [
    rule,
    creditsRequired,
    hasEnoughCredits,
    $creditsName,
    $progress,
    $pluginSettings,
    $hasLeatAccount,
    $claimSpendRuleMutation,
    progress,
    claimSpendRuleMutation,
    getDescription,
    getProgressText,
    creditsAccumulated,
    $contactStore,
    click_handler
  ];
}
class Dashboard_spend_rule_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$3, create_fragment$3, safe_not_equal, { rule: 0 });
  }
}
const dashboardRewards_svelte_svelte_type_style_lang = "";
function get_each_context(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[6] = list[i];
  return child_ctx;
}
function create_if_block(ctx) {
  let div2;
  let div1;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[3](getTranslatedText(
      /*$pluginSettings*/
      ctx[1].dashboard_nav_rewards
    )) + ""
  );
  let t0;
  let t1;
  let div0;
  let current;
  let if_block = (
    /*filteredRules*/
    ctx[0] && /*filteredRules*/
    ctx[0].length > 0 && create_if_block_1$1(ctx)
  );
  return {
    c() {
      div2 = element("div");
      div1 = element("div");
      h3 = element("h3");
      t0 = text(t0_value);
      t1 = space();
      div0 = element("div");
      if (if_block)
        if_block.c();
      attr(h3, "class", "leat-dashboard__header svelte-1e4svto");
      attr(div0, "class", "leat-dashboard-rewards__cards svelte-1e4svto");
      attr(div2, "class", "leat-dashboard-rewards svelte-1e4svto");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      append(div1, h3);
      append(h3, t0);
      append(div1, t1);
      append(div1, div0);
      if (if_block)
        if_block.m(div0, null);
      current = true;
    },
    p(ctx2, dirty) {
      if ((!current || dirty & /*$pluginSettings*/
      2) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[3](getTranslatedText(
        /*$pluginSettings*/
        ctx2[1].dashboard_nav_rewards
      )) + ""))
        set_data(t0, t0_value);
      if (
        /*filteredRules*/
        ctx2[0] && /*filteredRules*/
        ctx2[0].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*filteredRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_1$1(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div0, null);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if (if_block)
        if_block.d();
    }
  };
}
function create_if_block_1$1(ctx) {
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*filteredRules*/
    ctx[0]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block(get_each_context(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      each_1_anchor = empty();
    },
    m(target, anchor) {
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(target, anchor);
        }
      }
      insert(target, each_1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*filteredRules*/
      1) {
        each_value = ensure_array_like(
          /*filteredRules*/
          ctx2[0]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(each_1_anchor.parentNode, each_1_anchor);
          }
        }
        group_outros();
        for (i = each_value.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(each_1_anchor);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_each_block(ctx) {
  let dashboardspendrulecard;
  let current;
  dashboardspendrulecard = new Dashboard_spend_rule_card({ props: { rule: (
    /*rule*/
    ctx[6]
  ) } });
  return {
    c() {
      create_component(dashboardspendrulecard.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardspendrulecard, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dashboardspendrulecard_changes = {};
      if (dirty & /*filteredRules*/
      1)
        dashboardspendrulecard_changes.rule = /*rule*/
        ctx2[6];
      dashboardspendrulecard.$set(dashboardspendrulecard_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboardspendrulecard.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardspendrulecard.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dashboardspendrulecard, detaching);
    }
  };
}
function create_fragment$2(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*filteredRules*/
    ctx[0] && /*filteredRules*/
    ctx[0].length > 0 && create_if_block(ctx)
  );
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*filteredRules*/
        ctx2[0] && /*filteredRules*/
        ctx2[0].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*filteredRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function instance$2($$self, $$props, $$invalidate) {
  let filteredRules;
  let $query;
  let $creditsName;
  let $pluginSettings;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(5, $creditsName = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(1, $pluginSettings = $$value));
  const query = createQuery({
    queryKey: [QueryKeys.spendRules],
    queryFn: async () => await apiService.getSpendRules(window.leatMiddlewareConfig.userId),
    enabled: isLoggedIn
  });
  component_subscribe($$self, query, (value) => $$invalidate(4, $query = value));
  function getNavItemText(text2) {
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": $creditsName ?? ""
      }
    ]);
  }
  $$self.$$.update = () => {
    var _a2;
    if ($$self.$$.dirty & /*$query*/
    16) {
      $$invalidate(0, filteredRules = (_a2 = $query.data) == null ? void 0 : _a2.filter((rule) => rule.status.value === "publish" && rule.label.value));
    }
  };
  return [filteredRules, $pluginSettings, query, getNavItemText, $query];
}
class Dashboard_rewards extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$2, create_fragment$2, safe_not_equal, {});
  }
}
function create_fragment$1(ctx) {
  let dashboardheaderpts;
  let t0;
  let dashboardcoupons;
  let t1;
  let dashboardearn;
  let t2;
  let dashboardrewards;
  let current;
  dashboardheaderpts = new Dashboard_header_pts({});
  dashboardcoupons = new Dashboard_coupons({});
  dashboardearn = new Dashboard_earn({});
  dashboardrewards = new Dashboard_rewards({});
  return {
    c() {
      create_component(dashboardheaderpts.$$.fragment);
      t0 = space();
      create_component(dashboardcoupons.$$.fragment);
      t1 = space();
      create_component(dashboardearn.$$.fragment);
      t2 = space();
      create_component(dashboardrewards.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardheaderpts, target, anchor);
      insert(target, t0, anchor);
      mount_component(dashboardcoupons, target, anchor);
      insert(target, t1, anchor);
      mount_component(dashboardearn, target, anchor);
      insert(target, t2, anchor);
      mount_component(dashboardrewards, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(dashboardheaderpts.$$.fragment, local);
      transition_in(dashboardcoupons.$$.fragment, local);
      transition_in(dashboardearn.$$.fragment, local);
      transition_in(dashboardrewards.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardheaderpts.$$.fragment, local);
      transition_out(dashboardcoupons.$$.fragment, local);
      transition_out(dashboardearn.$$.fragment, local);
      transition_out(dashboardrewards.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
      destroy_component(dashboardheaderpts, detaching);
      destroy_component(dashboardcoupons, detaching);
      destroy_component(dashboardearn, detaching);
      destroy_component(dashboardrewards, detaching);
    }
  };
}
function instance$1($$self, $$props, $$invalidate) {
  let $query;
  const query = createQuery({
    queryKey: [QueryKeys.contact],
    queryFn: async () => await apiService.getContact(window.leatMiddlewareConfig.userId),
    enabled: window.leatMiddlewareConfig.userId !== null
  });
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    2) {
      contactStore.set($query.data ?? null);
    }
  };
  return [query, $query];
}
class Dashboard extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1, create_fragment$1, safe_not_equal, {});
  }
}
const isDev = false;
class WooCommerceStoreApiError extends Error {
  constructor(status, statusText, data) {
    super(`WooCommerceStoreApiError: ${statusText}`);
    __publicField(this, "status");
    __publicField(this, "statusText");
    __publicField(this, "data");
    __publicField(this, "message");
    this.status = status;
    this.statusText = statusText;
    this.data = data;
    this.message = data;
  }
}
const NAMESPACE = "leat";
const hooks = {
  doAction: (hookname, ...args) => {
    window.wp.hooks.doAction(hookname, ...args);
  },
  addAction: (hookname, callback, priority) => {
    window.wp.hooks.addAction(hookname, NAMESPACE, callback, priority);
  },
  doingAction: (hookname) => {
    return window.wp.hooks.doingAction(hookname);
  }
};
const global = "";
const customerDashboard_svelte_svelte_type_style_lang = "";
function create_if_block_1(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*$settingsState*/
    ctx[0].plugin_enable && create_if_block_2()
  );
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*$settingsState*/
        ctx2[0].plugin_enable
      ) {
        if (if_block) {
          if (dirty & /*$settingsState*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_2();
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_if_block_2(ctx) {
  let div;
  let dashboard;
  let current;
  dashboard = new Dashboard({});
  return {
    c() {
      div = element("div");
      create_component(dashboard.$$.fragment);
      attr(div, "class", "leat-dashboard svelte-15vpnc3");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(dashboard, div, null);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboard.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboard.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(dashboard);
    }
  };
}
function create_default_slot(ctx) {
  let t;
  let if_block1_anchor;
  let current;
  let if_block0 = (
    /*$settingsState*/
    ctx[0] && create_if_block_1(ctx)
  );
  let if_block1 = isDev;
  return {
    c() {
      if (if_block0)
        if_block0.c();
      t = space();
      if_block1_anchor = empty();
    },
    m(target, anchor) {
      if (if_block0)
        if_block0.m(target, anchor);
      insert(target, t, anchor);
      insert(target, if_block1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*$settingsState*/
        ctx2[0]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*$settingsState*/
          1) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_1(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(t.parentNode, t);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block1_anchor);
      }
      if (if_block0)
        if_block0.d(detaching);
    }
  };
}
function create_fragment(ctx) {
  let queryclientprovider;
  let current;
  queryclientprovider = new QueryClientProvider({
    props: {
      client: (
        /*queryClient*/
        ctx[1]
      ),
      $$slots: { default: [create_default_slot] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(queryclientprovider.$$.fragment);
    },
    m(target, anchor) {
      mount_component(queryclientprovider, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const queryclientprovider_changes = {};
      if (dirty & /*$$scope, $settingsState*/
      33) {
        queryclientprovider_changes.$$scope = { dirty, ctx: ctx2 };
      }
      queryclientprovider.$set(queryclientprovider_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(queryclientprovider.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(queryclientprovider.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(queryclientprovider, detaching);
    }
  };
}
function instance($$self, $$props, $$invalidate) {
  let $settingsState;
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(0, $settingsState = $$value));
  let { wcSettings: wcSettings$1 } = $$props;
  let { pluginSettings: pluginSettings$1 } = $$props;
  wcSettings.set(wcSettings$1);
  pluginSettings.set(pluginSettings$1);
  const mutationCache = new MutationCache({
    onError: (error) => {
      if (error instanceof WooCommerceStoreApiError) {
        const { message, status, statusText } = error;
        console.error(message, status, statusText);
      }
    }
  });
  onMount(async () => {
    hooks.doAction("on.init", $settingsState);
  });
  const queryClient = new QueryClient({
    mutationCache,
    defaultOptions: { queries: { staleTime: 2 * 60 * 1e3 } }
  });
  $$self.$$set = ($$props2) => {
    if ("wcSettings" in $$props2)
      $$invalidate(2, wcSettings$1 = $$props2.wcSettings);
    if ("pluginSettings" in $$props2)
      $$invalidate(3, pluginSettings$1 = $$props2.pluginSettings);
  };
  return [$settingsState, queryClient, wcSettings$1, pluginSettings$1];
}
class Customer_dashboard extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance, create_fragment, safe_not_equal, { wcSettings: 2, pluginSettings: 3 });
  }
}
const leatConfig = window.leatConfig;
const leatWcSettingsConfig = window.leatWcSettings;
const leatMiddlewareConfig = window.leatMiddlewareConfig;
const frontendMounts = document.getElementsByClassName("leat-customer-dashboard");
function mountFrontend() {
  if (!leatConfig) {
    console.warn("[leat] window.leatConfig is not defined. This is needed to run the app.");
    return;
  }
  if (!leatWcSettingsConfig) {
    console.warn(
      "[leat] window.leatWcSettingsConfig is not defined. This is needed to run the app."
    );
    return;
  }
  if (!leatMiddlewareConfig) {
    console.warn(
      "[leat] window.leatMiddlewareConfig is not defined. This is needed to run the app."
    );
    return;
  }
  if (frontendMounts.length > 0) {
    Array.from(frontendMounts).forEach((frontendMount) => {
      new Customer_dashboard({
        target: frontendMount,
        props: {
          pluginSettings: leatConfig,
          wcSettings: leatWcSettingsConfig
        }
      });
    });
  }
}
mountFrontend();
