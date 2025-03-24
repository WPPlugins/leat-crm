var __defProp = Object.defineProperty;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __publicField = (obj, key, value) => {
  __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);
  return value;
};
var _a;
import { d as derived, w as writable, S as SvelteComponent, i as init, s as safe_not_equal, e as element, a as space, b as attr, t as toggle_class, c as insert, f as append, g as group_outros, h as transition_out, j as check_outros, k as transition_in, l as detach, m as component_subscribe, o as onMount, n as text, p as set_data, q as listen, G as Gift, r as create_component, u as mount_component, v as noop, x as destroy_component, y as src_url_equal, C as Copy, z as Check, A as empty, B as ensure_array_like, D as destroy_each, E as clsx, F as assign, H as Button$1, I as get_spread_update, J as get_spread_object, K as compute_rest_props, L as exclude_internal_props, M as bubble, N as create_slot, O as update_slot_base, P as get_all_dirty_from_scope, Q as get_slot_changes, R as svg_element, T as useQueryClient, U as createMutation, V as HtmlTag, W as CheckCircle, X as set_style, Y as construct_svelte_component, Z as is_function, _ as tweened, $ as cubicOut, a0 as null_to_empty, a1 as createQuery, a2 as Tag, a3 as BadgeEuro, a4 as ShoppingBag, a5 as Layers, a6 as QueryClientProvider, a7 as MutationCache, a8 as QueryClient } from "./vendor-a9b77691.js";
function replaceStrings(text2, obj) {
  return obj.reduce((acc, replacementObj) => {
    Object.entries(replacementObj).forEach(([key, value]) => {
      const regex = new RegExp(`{{\\s*${key.slice(2, -2).trim()}\\s*}}`, "g");
      acc = acc.replace(regex, value ?? "");
    });
    return acc;
  }, text2);
}
async function request(method = "GET", path, data, options) {
  var _a2, _b, _c;
  try {
    const nonce = (_a2 = window == null ? void 0 : window.leatMiddlewareConfig) == null ? void 0 : _a2.wpApiNonce;
    if (!nonce) {
      console.error("WordPress API nonce is missing");
    }
    const response = await fetch(path.startsWith("http") ? path : `/wp-json${path}`, {
      method,
      headers: {
        Accept: "application/json, */*;q=0.1",
        "Cache-Control": "no-cache",
        Pragma: "no-cache",
        "X-WP-Nonce": nonce || "",
        ...method !== "GET" && data ? { "Content-Type": "application/json" } : {},
        ...(options == null ? void 0 : options.headers) || {}
      },
      ...method !== "GET" && data ? { body: JSON.stringify(data) } : {},
      credentials: "same-origin",
      mode: "same-origin",
      // Changed from "cors" to "same-origin"
      referrerPolicy: "strict-origin-when-cross-origin"
    });
    if (!response.ok) {
      const errorText = await response.text();
      let errorData;
      try {
        errorData = JSON.parse(errorText);
      } catch {
        errorData = errorText;
      }
      return {
        data: null,
        error: {
          status: response.status,
          statusText: response.statusText,
          data: (errorData == null ? void 0 : errorData.message) || errorText
        }
      };
    }
    const responseData = await response.json();
    if (responseData == null ? void 0 : responseData.error_code) {
      return {
        data: null,
        error: {
          status: 200,
          statusText: responseData.error_code,
          data: ((_b = responseData == null ? void 0 : responseData.additional_data) == null ? void 0 : _b.message) ?? "Unknown error"
        }
      };
    }
    return {
      data: responseData,
      error: null
    };
  } catch (e) {
    const err = e;
    return {
      data: null,
      error: {
        status: ((_c = err == null ? void 0 : err.data) == null ? void 0 : _c.status) ? err.data.status : 500,
        statusText: err ? err.code : "unknown",
        data: err ? err.message : "unknown"
      }
    };
  }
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
  canUserRegister: false,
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
  const get_discount_type = () => {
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
      "{{ discount }}": get_discount_type()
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
function create_if_block_5$2(ctx) {
  let img;
  let img_src_value;
  let img_alt_value;
  return {
    c() {
      img = element("img");
      if (!src_url_equal(img.src, img_src_value = /*coupon*/
      ctx[0].rule.image.value))
        attr(img, "src", img_src_value);
      attr(img, "alt", img_alt_value = /*coupon*/
      ctx[0].code);
      attr(img, "class", "svelte-q1xf6y");
    },
    m(target, anchor) {
      insert(target, img, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*coupon*/
      1 && !src_url_equal(img.src, img_src_value = /*coupon*/
      ctx2[0].rule.image.value)) {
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
function create_if_block_4$2(ctx) {
  let t_value = getTranslatedText(
    /*coupon*/
    ctx[0].rule.label.value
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
      if (dirty & /*coupon*/
      1 && t_value !== (t_value = getTranslatedText(
        /*coupon*/
        ctx2[0].rule.label.value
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
function create_if_block_3$4(ctx) {
  var _a2;
  let t_value = getSpendRuleLabel(
    getTranslatedText(
      /*coupon*/
      ctx[0].rule.label.value
    ),
    /*coupon*/
    ctx[0].rule.creditCost.value,
    /*$creditsName*/
    ctx[3],
    /*coupon*/
    (_a2 = ctx[0].rule.discountValue) == null ? void 0 : _a2.value,
    /*coupon*/
    ctx[0].rule.discountType.value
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
      var _a3;
      if (dirty & /*coupon, $creditsName*/
      9 && t_value !== (t_value = getSpendRuleLabel(
        getTranslatedText(
          /*coupon*/
          ctx2[0].rule.label.value
        ),
        /*coupon*/
        ctx2[0].rule.creditCost.value,
        /*$creditsName*/
        ctx2[3],
        /*coupon*/
        (_a3 = ctx2[0].rule.discountValue) == null ? void 0 : _a3.value,
        /*coupon*/
        ctx2[0].rule.discountType.value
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
function create_if_block_2$6(ctx) {
  let p;
  let t_value = getTranslatedText(
    /*coupon*/
    ctx[0].rule.instructions.value
  ) + "";
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "leat-dashboard-coupon-card__description svelte-q1xf6y");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*coupon*/
      1 && t_value !== (t_value = getTranslatedText(
        /*coupon*/
        ctx2[0].rule.instructions.value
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
function create_if_block$a(ctx) {
  let button;
  let current_block_type_index;
  let if_block;
  let current;
  let mounted;
  let dispose;
  const if_block_creators = [create_if_block_1$7, create_else_block$4];
  const if_blocks = [];
  function select_block_type_2(ctx2, dirty) {
    if (
      /*isCopied*/
      ctx2[1]
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type_2(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      button = element("button");
      if_block.c();
      attr(button, "class", "copy-button svelte-q1xf6y");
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
          ctx[5]
        );
        mounted = true;
      }
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_2(ctx2);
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
function create_fragment$b(ctx) {
  var _a2;
  let div2;
  let div0;
  let current_block_type_index;
  let if_block0;
  let t0;
  let h4;
  let t1;
  let t2;
  let div1;
  let input;
  let input_value_value;
  let t3;
  let current;
  const if_block_creators = [create_if_block_5$2, create_else_block_1$1];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a3, _b;
    if (
      /*coupon*/
      (_b = (_a3 = ctx2[0].rule) == null ? void 0 : _a3.image) == null ? void 0 : _b.value
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  function select_block_type_1(ctx2, dirty) {
    if (
      /*coupon*/
      ctx2[0].type === "spend_rule"
    )
      return create_if_block_3$4;
    if (
      /*coupon*/
      ctx2[0].type === "promotion_rule"
    )
      return create_if_block_4$2;
  }
  let current_block_type = select_block_type_1(ctx);
  let if_block1 = current_block_type && current_block_type(ctx);
  let if_block2 = (
    /*coupon*/
    ctx[0].type === "spend_rule" && /*coupon*/
    ((_a2 = ctx[0].rule.instructions) == null ? void 0 : _a2.value) && create_if_block_2$6(ctx)
  );
  let if_block3 = (
    /*isClipboardSupported*/
    ctx[2] && create_if_block$a(ctx)
  );
  return {
    c() {
      div2 = element("div");
      div0 = element("div");
      if_block0.c();
      t0 = space();
      h4 = element("h4");
      if (if_block1)
        if_block1.c();
      t1 = space();
      if (if_block2)
        if_block2.c();
      t2 = space();
      div1 = element("div");
      input = element("input");
      t3 = space();
      if (if_block3)
        if_block3.c();
      attr(div0, "class", "leat-dashboard-coupon-card__icon svelte-q1xf6y");
      attr(h4, "class", "leat-dashboard-coupon-card__header svelte-q1xf6y");
      attr(input, "class", "coupon-input svelte-q1xf6y");
      input.readOnly = true;
      input.value = input_value_value = /*coupon*/
      ctx[0].code;
      toggle_class(
        input,
        "has-copy-button",
        /*isClipboardSupported*/
        ctx[2]
      );
      attr(div1, "class", "coupon-input-wrapper svelte-q1xf6y");
      attr(div2, "class", "leat-dashboard-coupon-card svelte-q1xf6y");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div0);
      if_blocks[current_block_type_index].m(div0, null);
      append(div2, t0);
      append(div2, h4);
      if (if_block1)
        if_block1.m(h4, null);
      append(div2, t1);
      if (if_block2)
        if_block2.m(div2, null);
      append(div2, t2);
      append(div2, div1);
      append(div1, input);
      append(div1, t3);
      if (if_block3)
        if_block3.m(div1, null);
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
      if (current_block_type === (current_block_type = select_block_type_1(ctx2)) && if_block1) {
        if_block1.p(ctx2, dirty);
      } else {
        if (if_block1)
          if_block1.d(1);
        if_block1 = current_block_type && current_block_type(ctx2);
        if (if_block1) {
          if_block1.c();
          if_block1.m(h4, null);
        }
      }
      if (
        /*coupon*/
        ctx2[0].type === "spend_rule" && /*coupon*/
        ((_a3 = ctx2[0].rule.instructions) == null ? void 0 : _a3.value)
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
        } else {
          if_block2 = create_if_block_2$6(ctx2);
          if_block2.c();
          if_block2.m(div2, t2);
        }
      } else if (if_block2) {
        if_block2.d(1);
        if_block2 = null;
      }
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
        if (if_block3) {
          if_block3.p(ctx2, dirty);
          if (dirty & /*isClipboardSupported*/
          4) {
            transition_in(if_block3, 1);
          }
        } else {
          if_block3 = create_if_block$a(ctx2);
          if_block3.c();
          transition_in(if_block3, 1);
          if_block3.m(div1, null);
        }
      } else if (if_block3) {
        group_outros();
        transition_out(if_block3, 1, 1, () => {
          if_block3 = null;
        });
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(if_block3);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(if_block3);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if_blocks[current_block_type_index].d();
      if (if_block1) {
        if_block1.d();
      }
      if (if_block2)
        if_block2.d();
      if (if_block3)
        if_block3.d();
    }
  };
}
function instance$b($$self, $$props, $$invalidate) {
  let $creditsName;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(3, $creditsName = $$value));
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
  $$invalidate(2, isClipboardSupported = !!navigator.clipboard && !!navigator.clipboard.writeText);
  return [
    coupon,
    isCopied,
    isClipboardSupported,
    $creditsName,
    copyToClipboard,
    click_handler
  ];
}
class Dashboard_coupon_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$b, create_fragment$b, safe_not_equal, { coupon: 0 });
  }
}
const dashboardCoupons_svelte_svelte_type_style_lang = "";
function get_each_context$4(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[8] = list[i];
  return child_ctx;
}
function get_if_ctx(ctx) {
  const child_ctx = ctx.slice();
  const constants_0 = (
    /*coupons*/
    child_ctx[0].spend_rules_coupons.filter((c) => c.rule.status.value === "publish" && c.rule.label.value)
  );
  child_ctx[5] = constants_0;
  const constants_1 = (
    /*coupons*/
    child_ctx[0].promotion_rules_coupons.filter((c) => c.rule.status.value === "publish" && c.rule.label.value)
  );
  child_ctx[6] = constants_1;
  const constants_2 = [
    .../*filteredSpendRuleCoupons*/
    child_ctx[5],
    .../*filteredPromotionRuleCoupons*/
    child_ctx[6]
  ];
  child_ctx[7] = constants_2;
  return child_ctx;
}
function create_if_block$9(ctx) {
  var _a2;
  let div1;
  let div0;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[4](getTranslatedText(
      /*$pluginSettings*/
      (_a2 = ctx[3]) == null ? void 0 : _a2.dashboard_nav_coupons
    )) + ""
  );
  let t0;
  let t1;
  let t2;
  let current;
  let if_block0 = (
    /*isLoading*/
    ctx[1] && create_if_block_3$3(ctx)
  );
  let if_block1 = (
    /*isSuccess*/
    ctx[2] && /*coupons*/
    ctx[0] && create_if_block_1$6(get_if_ctx(ctx))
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
      attr(h3, "class", "leat-dashboard__header");
      attr(div1, "class", "leat-dashboard-coupons svelte-jzvfga");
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
      8) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[4](getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[3]) == null ? void 0 : _a3.dashboard_nav_coupons
      )) + ""))
        set_data(t0, t0_value);
      if (
        /*isLoading*/
        ctx2[1]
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
        /*isSuccess*/
        ctx2[2] && /*coupons*/
        ctx2[0]
      ) {
        if (if_block1) {
          if_block1.p(get_if_ctx(ctx2), dirty);
          if (dirty & /*isSuccess, coupons*/
          5) {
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
    (_a2 = ctx[3]) == null ? void 0 : _a2.dashboard_coupons_loading_state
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[3]) == null ? void 0 : _a3.dashboard_coupons_loading_state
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
  const if_block_creators = [create_if_block_2$5, create_else_block$3];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*allFilteredCoupons*/
      ctx2[7].length > 0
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
    (_a2 = ctx[3]) == null ? void 0 : _a2.dashboard_nav_coupons_empty_state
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[3]) == null ? void 0 : _a3.dashboard_nav_coupons_empty_state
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
function create_if_block_2$5(ctx) {
  let div;
  let current;
  let each_value = ensure_array_like(
    /*allFilteredCoupons*/
    ctx[7]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$4(get_each_context$4(ctx, each_value, i));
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
      attr(div, "class", "leat-dashboard-coupons__cards svelte-jzvfga");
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
      if (dirty & /*coupons*/
      1) {
        each_value = ensure_array_like(
          /*allFilteredCoupons*/
          ctx2[7]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$4(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$4(child_ctx);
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
function create_each_block$4(ctx) {
  let dashboardcouponcard;
  let current;
  dashboardcouponcard = new Dashboard_coupon_card({ props: { coupon: (
    /*coupon*/
    ctx[8]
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
      if (dirty & /*coupons*/
      1)
        dashboardcouponcard_changes.coupon = /*coupon*/
        ctx2[8];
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
function create_fragment$a(ctx) {
  let if_block_anchor;
  let current;
  let if_block = isLoggedIn && create_if_block$9(ctx);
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
function instance$a($$self, $$props, $$invalidate) {
  let $pluginSettings;
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(3, $pluginSettings = $$value));
  let { coupons = void 0 } = $$props;
  let { isLoading } = $$props;
  let { isSuccess } = $$props;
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
  $$self.$$set = ($$props2) => {
    if ("coupons" in $$props2)
      $$invalidate(0, coupons = $$props2.coupons);
    if ("isLoading" in $$props2)
      $$invalidate(1, isLoading = $$props2.isLoading);
    if ("isSuccess" in $$props2)
      $$invalidate(2, isSuccess = $$props2.isSuccess);
  };
  return [coupons, isLoading, isSuccess, $pluginSettings, getNavItemText];
}
class Dashboard_coupons extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$a, create_fragment$a, safe_not_equal, { coupons: 0, isLoading: 1, isSuccess: 2 });
  }
}
function cn(...inputs) {
  return clsx(...inputs);
}
const button_svelte_svelte_type_style_lang = "";
function create_if_block$8(ctx) {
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
    ctx[1] && create_if_block$8()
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
          if_block = create_if_block$8();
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
function create_fragment$9(ctx) {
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
function instance$9($$self, $$props, $$invalidate) {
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
    init(this, options, instance$9, create_fragment$9, safe_not_equal, {
      class: 0,
      loading: 1,
      variant: 2,
      builders: 3
    });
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
    const url = `${endpoint}?userId=${userId}`;
    const { data, error } = await api.get(url);
    if (error) {
      throw new LeatApiError(error.status, error.statusText, error.data);
    }
    return data;
  }
  async getTiers() {
    const { data, error } = await api.get("/leat/v1/tiers");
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
const leatService = new LeatFrontendService();
const contactStore = writable(null);
const hasLeatAccount = derived(contactStore, ($contact) => ($contact == null ? void 0 : $contact.contact) !== null);
const QueryKeys = {
  earnRules: "earnRules",
  spendRules: "spendRules",
  coupons: "coupons",
  contact: "contact",
  tiers: "tiers"
};
const MutationKeys = {
  claimReward: "claimReward",
  claimSpendRule: "claimSpendRule",
  joinProgram: "joinProgram"
};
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
function create_if_block$7(ctx) {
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
      attr(div, "class", "leat-dashboard-earn-card__action svelte-1sfbbch");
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
    ctx[3].isError && create_if_block_2$4(ctx)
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
          if_block = create_if_block_2$4(ctx2);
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
function create_if_block_2$4(ctx) {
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
function create_fragment$8(ctx) {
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
  ctx[4] && create_if_block$7(ctx);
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
      attr(div0, "class", "leat-dashboard-earn-card__icon svelte-1sfbbch");
      attr(h4, "class", "leat-dashboard-earn-card__header svelte-1sfbbch");
      attr(div2, "class", "leat-dashboard-earn-card svelte-1sfbbch");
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
function instance$8($$self, $$props, $$invalidate) {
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
    init(this, options, instance$8, create_fragment$8, safe_not_equal, { earnRule: 0 });
  }
}
const dashboardEarn_svelte_svelte_type_style_lang = "";
function get_each_context$3(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[4] = list[i];
  return child_ctx;
}
function create_if_block$6(ctx) {
  let div1;
  let div0;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[2](getTranslatedText(
      /*$pluginSettings*/
      ctx[1].dashboard_nav_earn
    )) + ""
  );
  let t0;
  let t1;
  let current;
  let if_block = (
    /*earnRules*/
    ctx[0] && /*earnRules*/
    ctx[0].length > 0 && create_if_block_1$4(ctx)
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
      attr(h3, "class", "leat-dashboard__header");
      attr(div1, "class", "leat-dashboard-earn svelte-hklxlu");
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
    p(ctx2, dirty) {
      if ((!current || dirty & /*$pluginSettings*/
      2) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[2](getTranslatedText(
        /*$pluginSettings*/
        ctx2[1].dashboard_nav_earn
      )) + ""))
        set_data(t0, t0_value);
      if (
        /*earnRules*/
        ctx2[0] && /*earnRules*/
        ctx2[0].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*earnRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_1$4(ctx2);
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
function create_if_block_1$4(ctx) {
  let div;
  let current;
  let each_value = ensure_array_like(
    /*earnRules*/
    ctx[0]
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
      attr(div, "class", "leat-dashboard-earn__cards svelte-hklxlu");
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
      if (dirty & /*earnRules*/
      1) {
        each_value = ensure_array_like(
          /*earnRules*/
          ctx2[0]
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
function create_if_block_2$3(ctx) {
  let dashboardearncard;
  let current;
  dashboardearncard = new Dashboard_earn_card({ props: { earnRule: (
    /*earnRule*/
    ctx[4]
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
      if (dirty & /*earnRules*/
      1)
        dashboardearncard_changes.earnRule = /*earnRule*/
        ctx2[4];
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
function create_each_block$3(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*earnRule*/
    ctx[4].label.value && create_if_block_2$3(ctx)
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
        ctx2[4].label.value
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*earnRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_2$3(ctx2);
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
function create_fragment$7(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*earnRules*/
    ctx[0] && create_if_block$6(ctx)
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
        /*earnRules*/
        ctx2[0]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*earnRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$6(ctx2);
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
function instance$7($$self, $$props, $$invalidate) {
  let $creditsName;
  let $pluginSettings;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(3, $creditsName = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(1, $pluginSettings = $$value));
  let { earnRules = void 0 } = $$props;
  function getNavItemText(text2) {
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": $creditsName ?? ""
      }
    ]);
  }
  $$self.$$set = ($$props2) => {
    if ("earnRules" in $$props2)
      $$invalidate(0, earnRules = $$props2.earnRules);
  };
  return [earnRules, $pluginSettings, getNavItemText];
}
class Dashboard_earn extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$7, create_fragment$7, safe_not_equal, { earnRules: 0 });
  }
}
const dashboardHeaderPts_svelte_svelte_type_style_lang = "";
function get_each_context$2(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[11] = list[i].icon;
  child_ctx[12] = list[i].text;
  child_ctx[13] = list[i].id;
  child_ctx[14] = list[i].show;
  return child_ctx;
}
function get_else_ctx(ctx) {
  var _a2, _b, _c;
  const child_ctx = ctx.slice();
  const constants_0 = (
    /*getHeaderTitle*/
    child_ctx[7](
      getTranslatedText(
        /*$pluginSettings*/
        child_ctx[3].dashboard_title_logged_in
      ),
      /*$contactStore*/
      ((_c = (_b = (_a2 = child_ctx[4]) == null ? void 0 : _a2.contact) == null ? void 0 : _b.balance) == null ? void 0 : _c.credits) ?? 0
    )
  );
  child_ctx[17] = constants_0;
  return child_ctx;
}
function get_else_ctx_1(ctx) {
  const child_ctx = ctx.slice();
  const constants_0 = (
    /*getHeaderTitle*/
    child_ctx[7](getTranslatedText(
      /*$pluginSettings*/
      child_ctx[3].dashboard_title_logged_out
    ) ?? "", 400)
  );
  child_ctx[17] = constants_0;
  return child_ctx;
}
function create_else_block_2(ctx) {
  let if_block_anchor;
  function select_block_type_3(ctx2, dirty) {
    if (
      /*title*/
      ctx2[17].credits && /*title*/
      ctx2[17].after
    )
      return create_if_block_11;
    return create_else_block_3;
  }
  let current_block_type = select_block_type_3(ctx);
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
      if (current_block_type === (current_block_type = select_block_type_3(ctx2)) && if_block) {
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
function create_if_block_8(ctx) {
  let if_block_anchor;
  function select_block_type_1(ctx2, dirty) {
    if (
      /*isContactNull*/
      ctx2[1]
    )
      return create_if_block_9;
    return create_else_block$1;
  }
  function select_block_ctx(ctx2, type) {
    if (type === create_else_block$1)
      return get_else_ctx(ctx2);
    return ctx2;
  }
  let current_block_type = select_block_type_1(ctx);
  let if_block = current_block_type(select_block_ctx(ctx, current_block_type));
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
        if_block.p(select_block_ctx(ctx2, current_block_type), dirty);
      } else {
        if_block.d(1);
        if_block = current_block_type(select_block_ctx(ctx2, current_block_type));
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
function create_else_block_3(ctx) {
  let t_value = (
    /*title*/
    ctx[17].before + ""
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
      8 && t_value !== (t_value = /*title*/
      ctx2[17].before + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_11(ctx) {
  let t0_value = (
    /*title*/
    ctx[17].before + ""
  );
  let t0;
  let span;
  let t1_value = (
    /*title*/
    ctx[17].credits + ""
  );
  let t1;
  let t2_value = (
    /*title*/
    ctx[17].after + ""
  );
  let t2;
  return {
    c() {
      t0 = text(t0_value);
      span = element("span");
      t1 = text(t1_value);
      t2 = text(t2_value);
      attr(span, "class", "leat-credits");
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, span, anchor);
      append(span, t1);
      insert(target, t2, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings*/
      8 && t0_value !== (t0_value = /*title*/
      ctx2[17].before + ""))
        set_data(t0, t0_value);
      if (dirty & /*$pluginSettings*/
      8 && t1_value !== (t1_value = /*title*/
      ctx2[17].credits + ""))
        set_data(t1, t1_value);
      if (dirty & /*$pluginSettings*/
      8 && t2_value !== (t2_value = /*title*/
      ctx2[17].after + ""))
        set_data(t2, t2_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
        detach(t2);
      }
    }
  };
}
function create_else_block$1(ctx) {
  let if_block_anchor;
  function select_block_type_2(ctx2, dirty) {
    if (
      /*title*/
      ctx2[17].credits
    )
      return create_if_block_10;
    return create_else_block_1;
  }
  let current_block_type = select_block_type_2(ctx);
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
      if (current_block_type === (current_block_type = select_block_type_2(ctx2)) && if_block) {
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
function create_if_block_9(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[3].dashboard_title_join_program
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[3].dashboard_title_join_program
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
function create_else_block_1(ctx) {
  let t_value = (
    /*title*/
    ctx[17].before + ""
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
      if (dirty & /*$pluginSettings, $contactStore*/
      24 && t_value !== (t_value = /*title*/
      ctx2[17].before + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_10(ctx) {
  let t0_value = (
    /*title*/
    ctx[17].before + ""
  );
  let t0;
  let span;
  let t1_value = (
    /*title*/
    ctx[17].credits + ""
  );
  let t1;
  let t2_value = (
    /*title*/
    ctx[17].after + ""
  );
  let t2;
  return {
    c() {
      t0 = text(t0_value);
      span = element("span");
      t1 = text(t1_value);
      t2 = text(t2_value);
      attr(span, "class", "leat-credits");
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, span, anchor);
      append(span, t1);
      insert(target, t2, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings, $contactStore*/
      24 && t0_value !== (t0_value = /*title*/
      ctx2[17].before + ""))
        set_data(t0, t0_value);
      if (dirty & /*$pluginSettings, $contactStore*/
      24 && t1_value !== (t1_value = /*title*/
      ctx2[17].credits + ""))
        set_data(t1, t1_value);
      if (dirty & /*$pluginSettings, $contactStore*/
      24 && t2_value !== (t2_value = /*title*/
      ctx2[17].after + ""))
        set_data(t2, t2_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
        detach(t2);
      }
    }
  };
}
function create_if_block_5$1(ctx) {
  let div;
  let t;
  let current;
  let if_block0 = (
    /*$pluginSettings*/
    ctx[3].dashboard_show_join_program_cta === "on" && /*$wcSettings*/
    ctx[5].canUserRegister && create_if_block_7$1(ctx)
  );
  let if_block1 = (
    /*$joinProgramMutation*/
    ctx[2].isError && create_if_block_6$1(ctx)
  );
  return {
    c() {
      div = element("div");
      if (if_block0)
        if_block0.c();
      t = space();
      if (if_block1)
        if_block1.c();
      attr(div, "class", "leat-dashboard__cta svelte-s6niyu");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (if_block0)
        if_block0.m(div, null);
      append(div, t);
      if (if_block1)
        if_block1.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*$pluginSettings*/
        ctx2[3].dashboard_show_join_program_cta === "on" && /*$wcSettings*/
        ctx2[5].canUserRegister
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*$pluginSettings, $wcSettings*/
          40) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_7$1(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div, t);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      if (
        /*$joinProgramMutation*/
        ctx2[2].isError
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block_6$1(ctx2);
          if_block1.c();
          if_block1.m(div, null);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if (if_block0)
        if_block0.d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function create_if_block_2$2(ctx) {
  var _a2;
  let div;
  let current;
  let if_block = ((_a2 = window.leatWcSettings.storePages.leat_dashboard) == null ? void 0 : _a2.permalink) && create_if_block_3$1(ctx);
  return {
    c() {
      div = element("div");
      if (if_block)
        if_block.c();
      attr(div, "class", "leat-dashboard__cta svelte-s6niyu");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (if_block)
        if_block.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      var _a3;
      if ((_a3 = window.leatWcSettings.storePages.leat_dashboard) == null ? void 0 : _a3.permalink)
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
function create_if_block_7$1(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      variant: "primary",
      loading: (
        /*$joinProgramMutation*/
        ctx[2].isPending
      ),
      $$slots: { default: [create_default_slot_2] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*handleJoinProgram*/
    ctx[9]
  );
  return {
    c() {
      create_component(button.$$.fragment);
    },
    m(target, anchor) {
      mount_component(button, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$joinProgramMutation*/
      4)
        button_changes.loading = /*$joinProgramMutation*/
        ctx2[2].isPending;
      if (dirty & /*$$scope, $pluginSettings*/
      262152) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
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
      destroy_component(button, detaching);
    }
  };
}
function create_default_slot_2(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[3].dashboard_join_program_cta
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[3].dashboard_join_program_cta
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
  let p;
  let t_value = (
    /*$joinProgramMutation*/
    ctx[2].error.message + ""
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
      4 && t_value !== (t_value = /*$joinProgramMutation*/
      ctx2[2].error.message + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_3$1(ctx) {
  var _a2;
  let t;
  let button;
  let current;
  let if_block = (
    /*$pluginSettings*/
    ctx[3].dashboard_show_join_program_cta === "on" && /*$wcSettings*/
    ctx[5].canUserRegister && create_if_block_4$1(ctx)
  );
  button = new Button({
    props: {
      href: (_a2 = window.leatWcSettings.storePages.leat_dashboard) == null ? void 0 : _a2.permalink,
      variant: "primary",
      $$slots: { default: [create_default_slot$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      if (if_block)
        if_block.c();
      t = space();
      create_component(button.$$.fragment);
    },
    m(target, anchor) {
      if (if_block)
        if_block.m(target, anchor);
      insert(target, t, anchor);
      mount_component(button, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*$pluginSettings*/
        ctx2[3].dashboard_show_join_program_cta === "on" && /*$wcSettings*/
        ctx2[5].canUserRegister
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$pluginSettings, $wcSettings*/
          40) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_4$1(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(t.parentNode, t);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
      const button_changes = {};
      if (dirty & /*$$scope, $pluginSettings*/
      262152) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      if (if_block)
        if_block.d(detaching);
      destroy_component(button, detaching);
    }
  };
}
function create_if_block_4$1(ctx) {
  var _a2;
  let button;
  let current;
  button = new Button({
    props: {
      href: (_a2 = window.leatWcSettings.storePages.leat_dashboard) == null ? void 0 : _a2.permalink,
      variant: "primary",
      $$slots: { default: [create_default_slot_1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(button.$$.fragment);
    },
    m(target, anchor) {
      mount_component(button, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$$scope, $pluginSettings*/
      262152) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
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
      destroy_component(button, detaching);
    }
  };
}
function create_default_slot_1(ctx) {
  let t_value = getTranslatedText(
    /*$pluginSettings*/
    ctx[3].dashboard_join_cta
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[3].dashboard_join_cta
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
    ctx[3].dashboard_login_cta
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
      8 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[3].dashboard_login_cta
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
function create_if_block$5(ctx) {
  let nav;
  let ul;
  let current;
  let each_value = ensure_array_like(
    /*navItems*/
    ctx[0]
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
      nav = element("nav");
      ul = element("ul");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(ul, "class", "leat-dashboard__list svelte-s6niyu");
      attr(nav, "class", "leat-dashboard__nav svelte-s6niyu");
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
      257) {
        each_value = ensure_array_like(
          /*navItems*/
          ctx2[0]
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
function create_if_block_1$3(ctx) {
  let li;
  let button;
  let switch_instance;
  let t0;
  let t1_value = (
    /*getNavItemText*/
    ctx[8](
      /*text*/
      ctx[12]
    ) + ""
  );
  let t1;
  let t2;
  let current;
  let mounted;
  let dispose;
  var switch_value = (
    /*icon*/
    ctx[11]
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
      attr(button, "class", "leat-dashboard__item svelte-s6niyu");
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
        dispose = listen(button, "click", function() {
          if (is_function(handleScrollNavigation(
            /*id*/
            ctx[13]
          )))
            handleScrollNavigation(
              /*id*/
              ctx[13]
            ).apply(this, arguments);
        });
        mounted = true;
      }
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      if (dirty & /*navItems*/
      1 && switch_value !== (switch_value = /*icon*/
      ctx[11])) {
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
      if ((!current || dirty & /*navItems*/
      1) && t1_value !== (t1_value = /*getNavItemText*/
      ctx[8](
        /*text*/
        ctx[12]
      ) + ""))
        set_data(t1, t1_value);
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
function create_each_block$2(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*show*/
    ctx[14] && create_if_block_1$3(ctx)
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
        /*show*/
        ctx2[14]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*navItems*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_1$3(ctx2);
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
function create_fragment$6(ctx) {
  let section;
  let h2;
  let t0;
  let current_block_type_index;
  let if_block1;
  let t1;
  let current;
  function select_block_type(ctx2, dirty) {
    if (isLoggedIn)
      return create_if_block_8;
    return create_else_block_2;
  }
  function select_block_ctx(ctx2, type) {
    if (type === create_else_block_2)
      return get_else_ctx_1(ctx2);
    return ctx2;
  }
  let current_block_type = select_block_type();
  let if_block0 = current_block_type(select_block_ctx(ctx, current_block_type));
  const if_block_creators = [create_if_block_2$2, create_if_block_5$1];
  const if_blocks = [];
  function select_block_type_4(ctx2, dirty) {
    if (!isLoggedIn)
      return 0;
    if (
      /*isContactNull*/
      ctx2[1]
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type_4(ctx))) {
    if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  let if_block2 = isLoggedIn && !/*isContactNull*/
  ctx[1] && create_if_block$5(ctx);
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
      attr(h2, "class", "leat-dashboard__header svelte-s6niyu");
      attr(section, "class", "svelte-s6niyu");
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
      if_block0.p(select_block_ctx(ctx2, current_block_type), dirty);
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_4(ctx2);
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
      ctx2[1]) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
          if (dirty & /*isContactNull*/
          2) {
            transition_in(if_block2, 1);
          }
        } else {
          if_block2 = create_if_block$5(ctx2);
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
function instance$6($$self, $$props, $$invalidate) {
  let isContactNull;
  let $hasLeatAccount;
  let $joinProgramMutation;
  let $pluginSettings;
  let $contactStore;
  let $wcSettings;
  component_subscribe($$self, hasLeatAccount, ($$value) => $$invalidate(10, $hasLeatAccount = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(3, $pluginSettings = $$value));
  component_subscribe($$self, contactStore, ($$value) => $$invalidate(4, $contactStore = $$value));
  component_subscribe($$self, wcSettings, ($$value) => $$invalidate(5, $wcSettings = $$value));
  let { navItems } = $$props;
  const joinProgramMutation = createMutation({
    mutationKey: [MutationKeys.joinProgram],
    mutationFn: () => leatService.joinProgram(window.leatMiddlewareConfig.userId),
    onSuccess: () => {
      location.reload();
    }
  });
  component_subscribe($$self, joinProgramMutation, (value) => $$invalidate(2, $joinProgramMutation = value));
  function getHeaderTitle(text2, credits) {
    if (!text2)
      return { before: "", credits: "", after: "" };
    const creditsName2 = getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.credits_name);
    const pattern = /^(.*?)\s*\{\{\s*credits\s*\}\}\s*(.*)$/;
    const match = text2.match(pattern);
    if (!match) {
      return {
        before: text2,
        credits: (credits == null ? void 0 : credits.toString()) ?? "0",
        after: ""
      };
    }
    return {
      before: `${replaceStrings(match[1], [
        {
          "{{credits_currency}}": creditsName2 ?? ""
        }
      ]).trim()} `,
      credits: (credits == null ? void 0 : credits.toString()) ?? "0",
      after: ` ${replaceStrings(match[2] || "", [
        {
          "{{credits_currency}}": creditsName2 ?? ""
        }
      ]).trim()}`
    };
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
  $$self.$$set = ($$props2) => {
    if ("navItems" in $$props2)
      $$invalidate(0, navItems = $$props2.navItems);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$hasLeatAccount*/
    1024) {
      $$invalidate(1, isContactNull = isLoggedIn && !$hasLeatAccount);
    }
  };
  return [
    navItems,
    isContactNull,
    $joinProgramMutation,
    $pluginSettings,
    $contactStore,
    $wcSettings,
    joinProgramMutation,
    getHeaderTitle,
    getNavItemText,
    handleJoinProgram,
    $hasLeatAccount
  ];
}
class Dashboard_header_pts extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$6, create_fragment$6, safe_not_equal, { navItems: 0 });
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
        ctx[2]
      );
      attr(div, "class", "leat-dashboard-reward-card__badge svelte-6ll6qm");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*creditsRequired*/
      4)
        set_data(
          t,
          /*creditsRequired*/
          ctx2[2]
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
      attr(img, "class", "svelte-6ll6qm");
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
    ctx[4],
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
      17 && t_value !== (t_value = getSpendRuleLabel(
        getTranslatedText(
          /*rule*/
          ctx2[0].label.value
        ),
        /*rule*/
        ctx2[0].creditCost.value,
        /*$creditsName*/
        ctx2[4],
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
  let p;
  let t_value = (
    /*getDescription*/
    ctx[11](
      getTranslatedText(
        /*rule*/
        ctx[0].description.value
      ),
      /*creditsRequired*/
      ctx[2]
    ) + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "leat-dashboard-reward-card__description svelte-6ll6qm");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*rule, creditsRequired*/
      5 && t_value !== (t_value = /*getDescription*/
      ctx2[11](
        getTranslatedText(
          /*rule*/
          ctx2[0].description.value
        ),
        /*creditsRequired*/
        ctx2[2]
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
function create_if_block_2$1(ctx) {
  let div;
  let progress_1;
  let t;
  let if_block = (
    /*$pluginSettings*/
    ctx[6].credits_spend_rule_progress && /*creditsAccumulated*/
    ctx[1] && create_if_block_3(ctx)
  );
  return {
    c() {
      div = element("div");
      progress_1 = element("progress");
      t = space();
      if (if_block)
        if_block.c();
      progress_1.value = /*$progress*/
      ctx[5];
      attr(progress_1, "class", "svelte-6ll6qm");
      attr(div, "class", "leat-dashboard-reward-card__progress svelte-6ll6qm");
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
      32) {
        progress_1.value = /*$progress*/
        ctx2[5];
      }
      if (
        /*$pluginSettings*/
        ctx2[6].credits_spend_rule_progress && /*creditsAccumulated*/
        ctx2[1]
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
    ctx[12](
      getTranslatedText(
        /*$pluginSettings*/
        ctx[6].credits_spend_rule_progress
      ),
      /*creditsRequired*/
      ctx[2]
    ) + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "svelte-6ll6qm");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*$pluginSettings, creditsRequired*/
      68 && t_value !== (t_value = /*getProgressText*/
      ctx2[12](
        getTranslatedText(
          /*$pluginSettings*/
          ctx2[6].credits_spend_rule_progress
        ),
        /*creditsRequired*/
        ctx2[2]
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
function create_if_block$4(ctx) {
  let div;
  let button;
  let t;
  let current;
  button = new Button({
    props: {
      loading: (
        /*$claimSpendRuleMutation*/
        ctx[8].isPending
      ),
      disabled: (
        /*$claimSpendRuleMutation*/
        ctx[8].isPending || !/*hasEnoughCredits*/
        ctx[3]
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
    ctx[8].isError && create_if_block_1$2(ctx)
  );
  return {
    c() {
      div = element("div");
      create_component(button.$$.fragment);
      t = space();
      if (if_block)
        if_block.c();
      attr(div, "class", "leat-dashboard-earn-card__action svelte-6ll6qm");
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
      256)
        button_changes.loading = /*$claimSpendRuleMutation*/
        ctx2[8].isPending;
      if (dirty & /*$claimSpendRuleMutation, hasEnoughCredits*/
      264)
        button_changes.disabled = /*$claimSpendRuleMutation*/
        ctx2[8].isPending || !/*hasEnoughCredits*/
        ctx2[3];
      if (dirty & /*$$scope, $pluginSettings*/
      131136) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*$claimSpendRuleMutation*/
        ctx2[8].isError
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
    ctx[6].dashboard_spend_cta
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
      64 && t_value !== (t_value = getTranslatedText(
        /*$pluginSettings*/
        ctx2[6].dashboard_spend_cta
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
    ctx[8].error.message + ""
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
      256 && t_value !== (t_value = /*$claimSpendRuleMutation*/
      ctx2[8].error.message + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$5(ctx) {
  let div1;
  let t0;
  let div0;
  let current_block_type_index;
  let if_block1;
  let t1;
  let h4;
  let t2;
  let t3;
  let t4;
  let current;
  let if_block0 = (
    /*creditsRequired*/
    ctx[2] && create_if_block_7(ctx)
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
    ctx[2] && isLoggedIn && create_if_block_2$1(ctx)
  );
  let if_block5 = isLoggedIn && /*$hasLeatAccount*/
  ctx[7] && create_if_block$4(ctx);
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
      if (if_block3)
        if_block3.c();
      t3 = space();
      if (if_block4)
        if_block4.c();
      t4 = space();
      if (if_block5)
        if_block5.c();
      attr(div0, "class", "leat-dashboard-reward-card__icon svelte-6ll6qm");
      attr(h4, "class", "leat-dashboard-reward-card__header svelte-6ll6qm");
      attr(div1, "class", "leat-dashboard-reward-card svelte-6ll6qm");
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
      if (if_block3)
        if_block3.m(div1, null);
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
        ctx2[2]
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
          if_block3.m(div1, t3);
        }
      } else if (if_block3) {
        if_block3.d(1);
        if_block3 = null;
      }
      if (
        /*creditsRequired*/
        ctx2[2] && isLoggedIn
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
      ctx2[7]) {
        if (if_block5) {
          if_block5.p(ctx2, dirty);
          if (dirty & /*$hasLeatAccount*/
          128) {
            transition_in(if_block5, 1);
          }
        } else {
          if_block5 = create_if_block$4(ctx2);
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
function instance$5($$self, $$props, $$invalidate) {
  let creditsAccumulated;
  let creditsRequired;
  let hasEnoughCredits;
  let $creditsName;
  let $contactStore;
  let $progress;
  let $pluginSettings;
  let $hasLeatAccount;
  let $claimSpendRuleMutation;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(4, $creditsName = $$value));
  component_subscribe($$self, contactStore, ($$value) => $$invalidate(13, $contactStore = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(6, $pluginSettings = $$value));
  component_subscribe($$self, hasLeatAccount, ($$value) => $$invalidate(7, $hasLeatAccount = $$value));
  let { rule } = $$props;
  const progress = tweened(0, { duration: 450, easing: cubicOut });
  component_subscribe($$self, progress, (value) => $$invalidate(5, $progress = value));
  const client = useQueryClient();
  const claimSpendRuleMutation = createMutation({
    mutationKey: [MutationKeys.claimSpendRule],
    mutationFn: () => handleClaim(rule.id),
    onSuccess: async () => {
      await client.invalidateQueries({ queryKey: [QueryKeys.coupons] });
      await client.refetchQueries({ queryKey: [QueryKeys.coupons] });
      const couponsSection = document.querySelector(".leat-dashboard-coupons");
      if (couponsSection) {
        couponsSection.scrollIntoView({ behavior: "smooth" });
      }
    }
  });
  component_subscribe($$self, claimSpendRuleMutation, (value) => $$invalidate(8, $claimSpendRuleMutation = value));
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
      $$invalidate(1, creditsAccumulated = ((_b = (_a2 = $contactStore == null ? void 0 : $contactStore.contact) == null ? void 0 : _a2.balance) == null ? void 0 : _b.credits) ?? 0);
    }
    if ($$self.$$.dirty & /*rule*/
    1) {
      $$invalidate(2, creditsRequired = rule.creditCost.value);
    }
    if ($$self.$$.dirty & /*creditsRequired, creditsAccumulated*/
    6) {
      if (creditsRequired) {
        progress.set(creditsAccumulated / creditsRequired);
      }
    }
    if ($$self.$$.dirty & /*creditsAccumulated, creditsRequired*/
    6) {
      $$invalidate(3, hasEnoughCredits = creditsAccumulated >= (creditsRequired ?? 0));
    }
  };
  return [
    rule,
    creditsAccumulated,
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
    $contactStore,
    click_handler
  ];
}
class Dashboard_spend_rule_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$5, create_fragment$5, safe_not_equal, { rule: 0 });
  }
}
const dashboardRewards_svelte_svelte_type_style_lang = "";
function get_each_context$1(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[5] = list[i];
  return child_ctx;
}
function create_if_block$3(ctx) {
  let div2;
  let div1;
  let h3;
  let t0_value = (
    /*getNavItemText*/
    ctx[2](getTranslatedText(
      /*$pluginSettings*/
      ctx[1].dashboard_nav_rewards
    )) + ""
  );
  let t0;
  let t1;
  let div0;
  let current;
  let each_value = ensure_array_like(
    /*orderedSpendRules*/
    ctx[0]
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
      div2 = element("div");
      div1 = element("div");
      h3 = element("h3");
      t0 = text(t0_value);
      t1 = space();
      div0 = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(h3, "class", "leat-dashboard__header");
      attr(div0, "class", "leat-dashboard-rewards__cards svelte-4zpdci");
      attr(div2, "class", "leat-dashboard-rewards svelte-4zpdci");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      append(div1, h3);
      append(h3, t0);
      append(div1, t1);
      append(div1, div0);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div0, null);
        }
      }
      current = true;
    },
    p(ctx2, dirty) {
      if ((!current || dirty & /*$pluginSettings*/
      2) && t0_value !== (t0_value = /*getNavItemText*/
      ctx2[2](getTranslatedText(
        /*$pluginSettings*/
        ctx2[1].dashboard_nav_rewards
      )) + ""))
        set_data(t0, t0_value);
      if (dirty & /*orderedSpendRules*/
      1) {
        each_value = ensure_array_like(
          /*orderedSpendRules*/
          ctx2[0]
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
            each_blocks[i].m(div0, null);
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
        detach(div2);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_each_block$1(ctx) {
  let dashboardspendrulecard;
  let current;
  dashboardspendrulecard = new Dashboard_spend_rule_card({ props: { rule: (
    /*rule*/
    ctx[5]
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
      if (dirty & /*orderedSpendRules*/
      1)
        dashboardspendrulecard_changes.rule = /*rule*/
        ctx2[5];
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
function create_fragment$4(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*orderedSpendRules*/
    ctx[0] && /*orderedSpendRules*/
    ctx[0].length > 0 && create_if_block$3(ctx)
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
        /*orderedSpendRules*/
        ctx2[0] && /*orderedSpendRules*/
        ctx2[0].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*orderedSpendRules*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$3(ctx2);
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
function instance$4($$self, $$props, $$invalidate) {
  let orderedSpendRules;
  let $creditsName;
  let $pluginSettings;
  component_subscribe($$self, creditsName, ($$value) => $$invalidate(4, $creditsName = $$value));
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(1, $pluginSettings = $$value));
  let { spendRules = void 0 } = $$props;
  function getNavItemText(text2) {
    if (!text2)
      return "";
    return replaceStrings(text2, [
      {
        "{{credits_currency}}": $creditsName ?? ""
      }
    ]);
  }
  $$self.$$set = ($$props2) => {
    if ("spendRules" in $$props2)
      $$invalidate(3, spendRules = $$props2.spendRules);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*spendRules*/
    8) {
      $$invalidate(0, orderedSpendRules = spendRules == null ? void 0 : spendRules.sort((a, b) => (b.creditCost.value ?? 0) - (a.creditCost.value ?? 0)));
    }
  };
  return [orderedSpendRules, $pluginSettings, getNavItemText, spendRules];
}
class Dashboard_rewards extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$4, create_fragment$4, safe_not_equal, { spendRules: 3 });
  }
}
const dashboardTierCard_svelte_svelte_type_style_lang = "";
function create_if_block_1$1(ctx) {
  let div;
  let img;
  let img_src_value;
  return {
    c() {
      var _a2;
      div = element("div");
      img = element("img");
      if (!src_url_equal(img.src, img_src_value = /*tier*/
      (_a2 = ctx[0].media) == null ? void 0 : _a2.value))
        attr(img, "src", img_src_value);
      attr(img, "alt", wp.i18n.__("Tier image", "leat-crm"));
      attr(img, "class", "svelte-v4pttw");
      attr(div, "class", "leat-dashboard-tier-card__icon svelte-v4pttw");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, img);
    },
    p(ctx2, dirty) {
      var _a2;
      if (dirty & /*tier*/
      1 && !src_url_equal(img.src, img_src_value = /*tier*/
      (_a2 = ctx2[0].media) == null ? void 0 : _a2.value)) {
        attr(img, "src", img_src_value);
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_if_block$2(ctx) {
  let p;
  let t_value = (
    /*tier*/
    ctx[0].description + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
      attr(p, "class", "leat-dashboard-tier-card__description svelte-v4pttw");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*tier*/
      1 && t_value !== (t_value = /*tier*/
      ctx2[0].description + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_fragment$3(ctx) {
  var _a2;
  let div;
  let t0;
  let h4;
  let t1_value = (
    /*tier*/
    ctx[0].name + ""
  );
  let t1;
  let t2;
  let div_class_value;
  let if_block0 = (
    /*tier*/
    ((_a2 = ctx[0].media) == null ? void 0 : _a2.value) && create_if_block_1$1(ctx)
  );
  let if_block1 = (
    /*tier*/
    ctx[0].description && create_if_block$2(ctx)
  );
  return {
    c() {
      div = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      h4 = element("h4");
      t1 = text(t1_value);
      t2 = space();
      if (if_block1)
        if_block1.c();
      attr(h4, "class", "leat-dashboard-tier-card__header svelte-v4pttw");
      attr(div, "class", div_class_value = null_to_empty(cn(
        "leat-dashboard-tier-card",
        /*isCurrentTier*/
        ctx[1] && "leat-dashboard-tier-card--current"
      )) + " svelte-v4pttw");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (if_block0)
        if_block0.m(div, null);
      append(div, t0);
      append(div, h4);
      append(h4, t1);
      append(div, t2);
      if (if_block1)
        if_block1.m(div, null);
    },
    p(ctx2, [dirty]) {
      var _a3;
      if (
        /*tier*/
        (_a3 = ctx2[0].media) == null ? void 0 : _a3.value
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_1$1(ctx2);
          if_block0.c();
          if_block0.m(div, t0);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      if (dirty & /*tier*/
      1 && t1_value !== (t1_value = /*tier*/
      ctx2[0].name + ""))
        set_data(t1, t1_value);
      if (
        /*tier*/
        ctx2[0].description
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block$2(ctx2);
          if_block1.c();
          if_block1.m(div, null);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
      if (dirty & /*isCurrentTier*/
      2 && div_class_value !== (div_class_value = null_to_empty(cn(
        "leat-dashboard-tier-card",
        /*isCurrentTier*/
        ctx2[1] && "leat-dashboard-tier-card--current"
      )) + " svelte-v4pttw")) {
        attr(div, "class", div_class_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if (if_block0)
        if_block0.d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function instance$3($$self, $$props, $$invalidate) {
  let { tier } = $$props;
  let { isCurrentTier } = $$props;
  $$self.$$set = ($$props2) => {
    if ("tier" in $$props2)
      $$invalidate(0, tier = $$props2.tier);
    if ("isCurrentTier" in $$props2)
      $$invalidate(1, isCurrentTier = $$props2.isCurrentTier);
  };
  return [tier, isCurrentTier];
}
class Dashboard_tier_card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$3, create_fragment$3, safe_not_equal, { tier: 0, isCurrentTier: 1 });
  }
}
const dashboardTiers_svelte_svelte_type_style_lang = "";
function get_each_context(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[4] = list[i];
  return child_ctx;
}
function create_if_block$1(ctx) {
  let div;
  let current;
  let each_value = ensure_array_like(
    /*tiersPositioned*/
    ctx[1]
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
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", "leat-dashboard-tiers__cards svelte-4nix8u");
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
      if (dirty & /*tiersPositioned, currentTier*/
      3) {
        each_value = ensure_array_like(
          /*tiersPositioned*/
          ctx2[1]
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
function create_each_block(ctx) {
  var _a2;
  let dashboardtiercard;
  let current;
  dashboardtiercard = new Dashboard_tier_card({
    props: {
      tier: (
        /*tier*/
        ctx[4]
      ),
      isCurrentTier: (
        /*tier*/
        ctx[4].id === /*currentTier*/
        ((_a2 = ctx[0]) == null ? void 0 : _a2.id)
      )
    }
  });
  return {
    c() {
      create_component(dashboardtiercard.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardtiercard, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a3;
      const dashboardtiercard_changes = {};
      if (dirty & /*tiersPositioned*/
      2)
        dashboardtiercard_changes.tier = /*tier*/
        ctx2[4];
      if (dirty & /*tiersPositioned, currentTier*/
      3)
        dashboardtiercard_changes.isCurrentTier = /*tier*/
        ctx2[4].id === /*currentTier*/
        ((_a3 = ctx2[0]) == null ? void 0 : _a3.id);
      dashboardtiercard.$set(dashboardtiercard_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboardtiercard.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardtiercard.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dashboardtiercard, detaching);
    }
  };
}
function create_fragment$2(ctx) {
  var _a2;
  let div1;
  let div0;
  let h3;
  let t0_value = getTranslatedText(
    /*$pluginSettings*/
    (_a2 = ctx[2]) == null ? void 0 : _a2.dashboard_nav_tiers
  ) + "";
  let t0;
  let t1;
  let current;
  let if_block = (
    /*tiersPositioned*/
    ctx[1] && /*tiersPositioned*/
    ctx[1].length > 0 && create_if_block$1(ctx)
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
      attr(h3, "class", "leat-dashboard__header");
      attr(div1, "class", "leat-dashboard-tiers svelte-4nix8u");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      append(div0, h3);
      append(h3, t0);
      append(div1, t1);
      if (if_block)
        if_block.m(div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      var _a3;
      if ((!current || dirty & /*$pluginSettings*/
      4) && t0_value !== (t0_value = getTranslatedText(
        /*$pluginSettings*/
        (_a3 = ctx2[2]) == null ? void 0 : _a3.dashboard_nav_tiers
      ) + ""))
        set_data(t0, t0_value);
      if (
        /*tiersPositioned*/
        ctx2[1] && /*tiersPositioned*/
        ctx2[1].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*tiersPositioned*/
          2) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$1(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div1, null);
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
function instance$2($$self, $$props, $$invalidate) {
  let tiersPositioned;
  let $pluginSettings;
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(2, $pluginSettings = $$value));
  let { tiers = [] } = $$props;
  let { currentTier = void 0 } = $$props;
  $$self.$$set = ($$props2) => {
    if ("tiers" in $$props2)
      $$invalidate(3, tiers = $$props2.tiers);
    if ("currentTier" in $$props2)
      $$invalidate(0, currentTier = $$props2.currentTier);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*tiers*/
    8) {
      $$invalidate(1, tiersPositioned = tiers == null ? void 0 : tiers.sort((a, b) => a.position - b.position));
    }
  };
  return [currentTier, tiersPositioned, $pluginSettings, tiers];
}
class Dashboard_tiers extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$2, create_fragment$2, safe_not_equal, { tiers: 3, currentTier: 0 });
  }
}
function create_if_block(ctx) {
  var _a2, _b;
  let dashboardtiers;
  let current;
  dashboardtiers = new Dashboard_tiers({
    props: {
      tiers: (
        /*$tiersQuery*/
        (_a2 = ctx[2].data) == null ? void 0 : _a2.tiers
      ),
      currentTier: (
        /*$contactQuery*/
        (_b = ctx[3].data) == null ? void 0 : _b.tier
      )
    }
  });
  return {
    c() {
      create_component(dashboardtiers.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dashboardtiers, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a3, _b2;
      const dashboardtiers_changes = {};
      if (dirty & /*$tiersQuery*/
      4)
        dashboardtiers_changes.tiers = /*$tiersQuery*/
        (_a3 = ctx2[2].data) == null ? void 0 : _a3.tiers;
      if (dirty & /*$contactQuery*/
      8)
        dashboardtiers_changes.currentTier = /*$contactQuery*/
        (_b2 = ctx2[3].data) == null ? void 0 : _b2.tier;
      dashboardtiers.$set(dashboardtiers_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dashboardtiers.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dashboardtiers.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dashboardtiers, detaching);
    }
  };
}
function create_fragment$1(ctx) {
  var _a2, _b, _c;
  let dashboardheaderpts;
  let t0;
  let dashboardcoupons;
  let t1;
  let dashboardearn;
  let t2;
  let dashboardrewards;
  let t3;
  let if_block_anchor;
  let current;
  dashboardheaderpts = new Dashboard_header_pts({ props: { navItems: (
    /*navItems*/
    ctx[4]
  ) } });
  dashboardcoupons = new Dashboard_coupons({
    props: {
      coupons: (
        /*$couponsQuery*/
        ctx[5].data
      ),
      isLoading: (
        /*$couponsQuery*/
        ctx[5].isLoading
      ),
      isSuccess: (
        /*$couponsQuery*/
        ctx[5].isSuccess
      )
    }
  });
  dashboardearn = new Dashboard_earn({
    props: {
      earnRules: (
        /*$earnRulesQuery*/
        ctx[6].data ?? []
      )
    }
  });
  dashboardrewards = new Dashboard_rewards({
    props: {
      spendRules: (
        /*filteredSpendRules*/
        ctx[0]
      )
    }
  });
  let if_block = (
    /*$tiersQuery*/
    ((_a2 = ctx[2].data) == null ? void 0 : _a2.tiers) && /*$tiersQuery*/
    ((_b = ctx[2].data) == null ? void 0 : _b.tiers.length) > 0 && /*$pluginSettings*/
    ((_c = ctx[1]) == null ? void 0 : _c.dashboard_show_tiers) === "on" && create_if_block(ctx)
  );
  return {
    c() {
      create_component(dashboardheaderpts.$$.fragment);
      t0 = space();
      create_component(dashboardcoupons.$$.fragment);
      t1 = space();
      create_component(dashboardearn.$$.fragment);
      t2 = space();
      create_component(dashboardrewards.$$.fragment);
      t3 = space();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      mount_component(dashboardheaderpts, target, anchor);
      insert(target, t0, anchor);
      mount_component(dashboardcoupons, target, anchor);
      insert(target, t1, anchor);
      mount_component(dashboardearn, target, anchor);
      insert(target, t2, anchor);
      mount_component(dashboardrewards, target, anchor);
      insert(target, t3, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      var _a3, _b2, _c2;
      const dashboardheaderpts_changes = {};
      if (dirty & /*navItems*/
      16)
        dashboardheaderpts_changes.navItems = /*navItems*/
        ctx2[4];
      dashboardheaderpts.$set(dashboardheaderpts_changes);
      const dashboardcoupons_changes = {};
      if (dirty & /*$couponsQuery*/
      32)
        dashboardcoupons_changes.coupons = /*$couponsQuery*/
        ctx2[5].data;
      if (dirty & /*$couponsQuery*/
      32)
        dashboardcoupons_changes.isLoading = /*$couponsQuery*/
        ctx2[5].isLoading;
      if (dirty & /*$couponsQuery*/
      32)
        dashboardcoupons_changes.isSuccess = /*$couponsQuery*/
        ctx2[5].isSuccess;
      dashboardcoupons.$set(dashboardcoupons_changes);
      const dashboardearn_changes = {};
      if (dirty & /*$earnRulesQuery*/
      64)
        dashboardearn_changes.earnRules = /*$earnRulesQuery*/
        ctx2[6].data ?? [];
      dashboardearn.$set(dashboardearn_changes);
      const dashboardrewards_changes = {};
      if (dirty & /*filteredSpendRules*/
      1)
        dashboardrewards_changes.spendRules = /*filteredSpendRules*/
        ctx2[0];
      dashboardrewards.$set(dashboardrewards_changes);
      if (
        /*$tiersQuery*/
        ((_a3 = ctx2[2].data) == null ? void 0 : _a3.tiers) && /*$tiersQuery*/
        ((_b2 = ctx2[2].data) == null ? void 0 : _b2.tiers.length) > 0 && /*$pluginSettings*/
        ((_c2 = ctx2[1]) == null ? void 0 : _c2.dashboard_show_tiers) === "on"
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$tiersQuery, $pluginSettings*/
          6) {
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
      transition_in(dashboardheaderpts.$$.fragment, local);
      transition_in(dashboardcoupons.$$.fragment, local);
      transition_in(dashboardearn.$$.fragment, local);
      transition_in(dashboardrewards.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(dashboardheaderpts.$$.fragment, local);
      transition_out(dashboardcoupons.$$.fragment, local);
      transition_out(dashboardearn.$$.fragment, local);
      transition_out(dashboardrewards.$$.fragment, local);
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(if_block_anchor);
      }
      destroy_component(dashboardheaderpts, detaching);
      destroy_component(dashboardcoupons, detaching);
      destroy_component(dashboardearn, detaching);
      destroy_component(dashboardrewards, detaching);
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function instance$1($$self, $$props, $$invalidate) {
  let filteredSpendRules;
  let navItems;
  let $pluginSettings;
  let $tiersQuery;
  let $spendRulesQuery;
  let $contactQuery;
  let $couponsQuery;
  let $earnRulesQuery;
  component_subscribe($$self, pluginSettings, ($$value) => $$invalidate(1, $pluginSettings = $$value));
  const contactQuery = createQuery({
    queryKey: [QueryKeys.contact],
    queryFn: async () => await apiService.getContact(window.leatMiddlewareConfig.userId),
    enabled: window.leatMiddlewareConfig.userId !== null
  });
  component_subscribe($$self, contactQuery, (value) => $$invalidate(3, $contactQuery = value));
  const couponsQuery = createQuery({
    queryKey: [QueryKeys.coupons],
    queryFn: async () => await apiService.getCoupons(window.leatMiddlewareConfig.userId),
    enabled: isLoggedIn
  });
  component_subscribe($$self, couponsQuery, (value) => $$invalidate(5, $couponsQuery = value));
  const earnRulesQuery = createQuery({
    queryKey: [QueryKeys.earnRules],
    queryFn: async () => await apiService.getEarnRules()
  });
  component_subscribe($$self, earnRulesQuery, (value) => $$invalidate(6, $earnRulesQuery = value));
  const spendRulesQuery = createQuery({
    queryKey: [QueryKeys.spendRules],
    queryFn: async () => await apiService.getSpendRules(window.leatMiddlewareConfig.userId),
    enabled: isLoggedIn
  });
  component_subscribe($$self, spendRulesQuery, (value) => $$invalidate(12, $spendRulesQuery = value));
  const tiersQuery = createQuery({
    queryKey: [QueryKeys.tiers],
    queryFn: async () => await apiService.getTiers()
  });
  component_subscribe($$self, tiersQuery, (value) => $$invalidate(2, $tiersQuery = value));
  $$self.$$.update = () => {
    var _a2, _b, _c;
    if ($$self.$$.dirty & /*$contactQuery*/
    8) {
      contactStore.set($contactQuery.data ?? null);
    }
    if ($$self.$$.dirty & /*$spendRulesQuery*/
    4096) {
      $$invalidate(0, filteredSpendRules = ((_a2 = $spendRulesQuery.data) == null ? void 0 : _a2.filter((rule) => rule.status.value === "publish" && rule.label.value)) ?? []);
    }
    if ($$self.$$.dirty & /*$pluginSettings, filteredSpendRules, $tiersQuery*/
    7) {
      $$invalidate(4, navItems = [
        {
          icon: Tag,
          id: "coupons",
          text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_coupons),
          show: true
        },
        {
          icon: BadgeEuro,
          id: "earn",
          text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_earn),
          show: true
        },
        {
          icon: ShoppingBag,
          id: "rewards",
          text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_rewards),
          show: !!filteredSpendRules.length
        },
        {
          icon: Layers,
          id: "tiers",
          text: getTranslatedText($pluginSettings == null ? void 0 : $pluginSettings.dashboard_nav_tiers),
          show: !!(((_b = $tiersQuery.data) == null ? void 0 : _b.tiers) && ((_c = $tiersQuery.data) == null ? void 0 : _c.tiers.length) > 0 && ($pluginSettings == null ? void 0 : $pluginSettings.dashboard_show_tiers) === "on")
        }
      ]);
    }
  };
  return [
    filteredSpendRules,
    $pluginSettings,
    $tiersQuery,
    $contactQuery,
    navItems,
    $couponsQuery,
    $earnRulesQuery,
    contactQuery,
    couponsQuery,
    earnRulesQuery,
    spendRulesQuery,
    tiersQuery,
    $spendRulesQuery
  ];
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
      attr(div, "class", "leat-dashboard svelte-1d6n3f");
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
