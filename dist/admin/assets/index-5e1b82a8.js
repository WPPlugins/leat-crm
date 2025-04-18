var __defProp = Object.defineProperty;
var __defNormalProp = (obj, key, value) => key in obj ? __defProp(obj, key, { enumerable: true, configurable: true, writable: true, value }) : obj[key] = value;
var __publicField = (obj, key, value) => {
  __defNormalProp(obj, typeof key !== "symbol" ? key + "" : key, value);
  return value;
};
import { t as twMerge, c as clsx, a as cubicOut, S as SvelteComponent, i as init, s as safe_not_equal, e as element, b as attr, n as null_to_empty, d as insert, f as noop, g as detach, h as assign, j as exclude_internal_props, B as Button$1, k as create_component, m as mount_component, l as get_spread_update, o as get_spread_object, p as transition_in, q as transition_out, r as destroy_component, u as compute_rest_props, v as compute_slots, w as bubble, x as create_slot, y as space, z as empty, A as group_outros, C as check_outros, D as update_slot_base, E as get_all_dirty_from_scope, F as get_slot_changes, G as construct_svelte_component, H as ie, I as append, J as text, L as Label$1, K as set_data, M as Switch$1, N as binding_callbacks, O as bind, P as add_flush_callback, Q as Switch_thumb, R as set_attributes, T as set_input_value, U as listen, V as run_all, W as Select_label$1, X as Select_item$1, Y as Select_item_indicator, Z as Check, _ as Select_content$1, $ as scale, a0 as Select_trigger$1, a1 as ChevronDown, a2 as Select, a3 as Select_input, a4 as Select_group, a5 as Select_value, a6 as ensure_array_like, a7 as destroy_each, a8 as get_store_value, a9 as writable, aa as CheckCircle, ab as CircleHelp, ac as AlertCircle, ad as CircleX, ae as component_subscribe, af as createQuery, ag as useQueryClient, ah as createMutation, ai as Checkbox$1, aj as Checkbox_indicator, ak as Minus, al as onMount, am as set_dynamic_element_data, an as update_keyed_each, ao as outro_and_destroy_block, ap as useNavigate, aq as useParams, ar as derived, as as ChevronLeft, at as HtmlTag, au as svg_element, av as Dialog_title$1, aw as Dialog_portal$1, ax as Dialog_overlay$1, ay as fade, az as Dialog_content$1, aA as Dialog_close, aB as X, aC as Dialog, aD as Dialog_trigger, aE as WalletMinimal, aF as Progress$1, aG as BadgePercent, aH as Command$1, aI as CommandEmpty, aJ as CommandGroup, aK as CommandItem, aL as Search, aM as CommandInput, aN as Popover_content$1, aO as Popover, aP as Popover_trigger, aQ as tick, aR as ChevronsUpDown, aS as set_store_value, aT as z, aU as Tooltip_content$1, aV as Tooltip, aW as Tooltip_trigger, aX as Info, aY as debounce, aZ as AlertTriangle, a_ as createHistory, a$ as createHashHistory, b0 as Action, b1 as Link, b2 as useLocation, b3 as QueryClientProvider, b4 as MutationCache, b5 as QueryClient, b6 as Router, b7 as Route } from "./vendor-2e664a4e.js";
function cn(...inputs) {
  return twMerge(clsx(inputs));
}
function flyAndScale(node, params = { y: -8, x: 0, start: 0.95, duration: 150 }) {
  const style = getComputedStyle(node);
  const transform = style.transform === "none" ? "" : style.transform;
  const scaleConversion = (valueA, scaleA, scaleB) => {
    const [minA, maxA] = scaleA;
    const [minB, maxB] = scaleB;
    const percentage = (valueA - minA) / (maxA - minA);
    const valueB = percentage * (maxB - minB) + minB;
    return valueB;
  };
  const styleToString = (style2) => {
    return Object.keys(style2).reduce((str, key) => {
      if (style2[key] === void 0)
        return str;
      return `${str + key}:${style2[key]};`;
    }, "");
  };
  return {
    duration: params.duration ?? 200,
    delay: 0,
    css: (t) => {
      const y = scaleConversion(t, [0, 1], [params.y ?? 5, 0]);
      const x = scaleConversion(t, [0, 1], [params.x ?? 0, 0]);
      const scale2 = scaleConversion(t, [0, 1], [params.start ?? 0.95, 1]);
      return styleToString({
        transform: `${transform}translate3d(${x}px, ${y}px, 0) scale(${scale2})`,
        opacity: t
      });
    },
    easing: cubicOut
  };
}
const pulse_svelte_svelte_type_style_lang = "";
function create_fragment$1o(ctx) {
  let span;
  let span_class_value;
  return {
    c() {
      span = element("span");
      attr(span, "class", span_class_value = null_to_empty(cn(
        "simple-pulse",
        /*sizeClasses*/
        ctx[1][
          /*size*/
          ctx[0]
        ],
        /*$$props*/
        ctx[2].class
      )) + " svelte-15jf9sc");
      attr(span, "role", "status");
      attr(span, "aria-hidden", "true");
    },
    m(target, anchor) {
      insert(target, span, anchor);
    },
    p(ctx2, [dirty]) {
      if (dirty & /*size, $$props*/
      5 && span_class_value !== (span_class_value = null_to_empty(cn(
        "simple-pulse",
        /*sizeClasses*/
        ctx2[1][
          /*size*/
          ctx2[0]
        ],
        /*$$props*/
        ctx2[2].class
      )) + " svelte-15jf9sc")) {
        attr(span, "class", span_class_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(span);
      }
    }
  };
}
function instance$1m($$self, $$props, $$invalidate) {
  let { size = "small" } = $$props;
  let sizeClasses = {
    small: "w-3 h-3",
    medium: "w-6 h-6",
    large: "w-8 h-8"
  };
  $$self.$$set = ($$new_props) => {
    $$invalidate(2, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("size" in $$new_props)
      $$invalidate(0, size = $$new_props.size);
  };
  $$props = exclude_internal_props($$props);
  return [size, sizeClasses, $$props];
}
class Pulse extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1m, create_fragment$1o, safe_not_equal, { size: 0 });
  }
}
function create_if_block_1$j(ctx) {
  let switch_instance;
  let switch_instance_anchor;
  let current;
  var switch_value = (
    /*icon*/
    ctx[5]
  );
  function switch_props(ctx2, dirty) {
    return {
      props: {
        class: cn(
          "h-5 w-5",
          /*$$slots*/
          ctx2[9].default ? "mr-1" : "",
          /*size*/
          ctx2[2] === "default" && "h-5 w-5",
          /*size*/
          ctx2[2] === "sm" && "h-4 w-4",
          /*size*/
          ctx2[2] === "lg" && "h-6 w-6",
          /*iconClasses*/
          ctx2[7]
        )
      }
    };
  }
  if (switch_value) {
    switch_instance = construct_svelte_component(switch_value, switch_props(ctx));
  }
  return {
    c() {
      if (switch_instance)
        create_component(switch_instance.$$.fragment);
      switch_instance_anchor = empty();
    },
    m(target, anchor) {
      if (switch_instance)
        mount_component(switch_instance, target, anchor);
      insert(target, switch_instance_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*icon*/
      32 && switch_value !== (switch_value = /*icon*/
      ctx2[5])) {
        if (switch_instance) {
          group_outros();
          const old_component = switch_instance;
          transition_out(old_component.$$.fragment, 1, 0, () => {
            destroy_component(old_component, 1);
          });
          check_outros();
        }
        if (switch_value) {
          switch_instance = construct_svelte_component(switch_value, switch_props(ctx2));
          create_component(switch_instance.$$.fragment);
          transition_in(switch_instance.$$.fragment, 1);
          mount_component(switch_instance, switch_instance_anchor.parentNode, switch_instance_anchor);
        } else {
          switch_instance = null;
        }
      } else if (switch_value) {
        const switch_instance_changes = {};
        if (dirty & /*$$slots, size, iconClasses*/
        644)
          switch_instance_changes.class = cn(
            "h-5 w-5",
            /*$$slots*/
            ctx2[9].default ? "mr-1" : "",
            /*size*/
            ctx2[2] === "default" && "h-5 w-5",
            /*size*/
            ctx2[2] === "sm" && "h-4 w-4",
            /*size*/
            ctx2[2] === "lg" && "h-6 w-6",
            /*iconClasses*/
            ctx2[7]
          );
        switch_instance.$set(switch_instance_changes);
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
        detach(switch_instance_anchor);
      }
      if (switch_instance)
        destroy_component(switch_instance, detaching);
    }
  };
}
function create_if_block$w(ctx) {
  let pulse;
  let current;
  pulse = new Pulse({ props: { class: "ml-2" } });
  return {
    c() {
      create_component(pulse.$$.fragment);
    },
    m(target, anchor) {
      mount_component(pulse, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(pulse.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(pulse.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(pulse, detaching);
    }
  };
}
function create_default_slot$O(ctx) {
  let t0;
  let t1;
  let if_block1_anchor;
  let current;
  let if_block0 = (
    /*icon*/
    ctx[5] && /*iconPlacement*/
    ctx[6] === "left" && create_if_block_1$j(ctx)
  );
  const default_slot_template = (
    /*#slots*/
    ctx[10].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[13],
    null
  );
  let if_block1 = (
    /*loading*/
    ctx[4] && create_if_block$w()
  );
  return {
    c() {
      if (if_block0)
        if_block0.c();
      t0 = space();
      if (default_slot)
        default_slot.c();
      t1 = space();
      if (if_block1)
        if_block1.c();
      if_block1_anchor = empty();
    },
    m(target, anchor) {
      if (if_block0)
        if_block0.m(target, anchor);
      insert(target, t0, anchor);
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      insert(target, t1, anchor);
      if (if_block1)
        if_block1.m(target, anchor);
      insert(target, if_block1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*icon*/
        ctx2[5] && /*iconPlacement*/
        ctx2[6] === "left"
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*icon, iconPlacement*/
          96) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_1$j(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(t0.parentNode, t0);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8192)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[13],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[13]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[13],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (
        /*loading*/
        ctx2[4]
      ) {
        if (if_block1) {
          if (dirty & /*loading*/
          16) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$w();
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(if_block1_anchor.parentNode, if_block1_anchor);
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
      transition_in(default_slot, local);
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(default_slot, local);
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(if_block1_anchor);
      }
      if (if_block0)
        if_block0.d(detaching);
      if (default_slot)
        default_slot.d(detaching);
      if (if_block1)
        if_block1.d(detaching);
    }
  };
}
function create_fragment$1n(ctx) {
  let buttonprimitive_root;
  let current;
  const buttonprimitive_root_spread_levels = [
    { builders: (
      /*builders*/
      ctx[3]
    ) },
    {
      class: cn(buttonVariants({
        variant: (
          /*variant*/
          ctx[1]
        ),
        size: (
          /*size*/
          ctx[2]
        ),
        className: (
          /*className*/
          ctx[0]
        )
      }))
    },
    { type: "button" },
    { disabled: (
      /*loading*/
      ctx[4]
    ) },
    /*$$restProps*/
    ctx[8]
  ];
  let buttonprimitive_root_props = {
    $$slots: { default: [create_default_slot$O] },
    $$scope: { ctx }
  };
  for (let i = 0; i < buttonprimitive_root_spread_levels.length; i += 1) {
    buttonprimitive_root_props = assign(buttonprimitive_root_props, buttonprimitive_root_spread_levels[i]);
  }
  buttonprimitive_root = new Button$1({ props: buttonprimitive_root_props });
  buttonprimitive_root.$on(
    "click",
    /*click_handler*/
    ctx[11]
  );
  buttonprimitive_root.$on(
    "keydown",
    /*keydown_handler*/
    ctx[12]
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
      const buttonprimitive_root_changes = dirty & /*builders, variant, size, className, loading, $$restProps*/
      287 ? get_spread_update(buttonprimitive_root_spread_levels, [
        dirty & /*builders*/
        8 && { builders: (
          /*builders*/
          ctx2[3]
        ) },
        dirty & /*variant, size, className*/
        7 && {
          class: cn(buttonVariants({
            variant: (
              /*variant*/
              ctx2[1]
            ),
            size: (
              /*size*/
              ctx2[2]
            ),
            className: (
              /*className*/
              ctx2[0]
            )
          }))
        },
        buttonprimitive_root_spread_levels[2],
        dirty & /*loading*/
        16 && { disabled: (
          /*loading*/
          ctx2[4]
        ) },
        dirty & /*$$restProps*/
        256 && get_spread_object(
          /*$$restProps*/
          ctx2[8]
        )
      ]) : {};
      if (dirty & /*$$scope, loading, icon, $$slots, size, iconClasses, iconPlacement*/
      8948) {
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
function instance$1l($$self, $$props, $$invalidate) {
  const omit_props_names = [
    "class",
    "variant",
    "size",
    "builders",
    "loading",
    "icon",
    "iconPlacement",
    "iconClasses"
  ];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  const $$slots = compute_slots(slots);
  let { class: className = void 0 } = $$props;
  let { variant = "default" } = $$props;
  let { size = "default" } = $$props;
  let { builders = [] } = $$props;
  let { loading = false } = $$props;
  let { icon = void 0 } = $$props;
  let { iconPlacement = "left" } = $$props;
  let { iconClasses = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(8, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("variant" in $$new_props)
      $$invalidate(1, variant = $$new_props.variant);
    if ("size" in $$new_props)
      $$invalidate(2, size = $$new_props.size);
    if ("builders" in $$new_props)
      $$invalidate(3, builders = $$new_props.builders);
    if ("loading" in $$new_props)
      $$invalidate(4, loading = $$new_props.loading);
    if ("icon" in $$new_props)
      $$invalidate(5, icon = $$new_props.icon);
    if ("iconPlacement" in $$new_props)
      $$invalidate(6, iconPlacement = $$new_props.iconPlacement);
    if ("iconClasses" in $$new_props)
      $$invalidate(7, iconClasses = $$new_props.iconClasses);
    if ("$$scope" in $$new_props)
      $$invalidate(13, $$scope = $$new_props.$$scope);
  };
  return [
    className,
    variant,
    size,
    builders,
    loading,
    icon,
    iconPlacement,
    iconClasses,
    $$restProps,
    $$slots,
    slots,
    click_handler2,
    keydown_handler,
    $$scope
  ];
}
class Button extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1l, create_fragment$1n, safe_not_equal, {
      class: 0,
      variant: 1,
      size: 2,
      builders: 3,
      loading: 4,
      icon: 5,
      iconPlacement: 6,
      iconClasses: 7
    });
  }
}
const buttonVariants = ie({
  base: "ring-offset-background focus-visible:ring-ring inline-flex items-center justify-center whitespace-nowrap rounded-md text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:pointer-events-none disabled:opacity-50",
  variants: {
    variant: {
      default: "bg-leat-primary-600 hover:bg-leat-primary-500 text-white hover:text-white",
      destructive: "bg-destructive text-destructive-foreground hover:bg-destructive/90",
      outline: "border-input bg-background hover:bg-accent hover:text-accent-foreground border",
      secondary: "bg-secondary text-secondary-foreground hover:bg-secondary/80",
      ghost: "hover:bg-accent hover:text-accent-foreground",
      link: "text-primary underline-offset-4 hover:underline"
    },
    size: {
      default: "h-10 px-4 py-2",
      xs: "h-6 rounded-md px-2 py-2.5 text-xs",
      sm: "h-9 rounded-md px-3",
      lg: "h-11 rounded-md px-8",
      icon: "h-10 w-10"
    }
  },
  defaultVariants: {
    variant: "default",
    size: "default"
  }
});
function create_default_slot_1$q(ctx) {
  let t_value = wp.i18n.__("Save settings", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$N(ctx) {
  let t_value = wp.i18n.__("Go to Leat dashboard", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$1m(ctx) {
  let div1;
  let div0;
  let button0;
  let t;
  let button1;
  let current;
  button0 = new Button({
    props: {
      size: "sm",
      variant: "default",
      loading: (
        /*saving*/
        ctx[1]
      ),
      disabled: (
        /*disabled*/
        ctx[0]
      ),
      type: "submit",
      $$slots: { default: [create_default_slot_1$q] },
      $$scope: { ctx }
    }
  });
  button1 = new Button({
    props: {
      size: "sm",
      variant: "link",
      href: "https://business.leat.com",
      target: "_blank",
      $$slots: { default: [create_default_slot$N] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(button0.$$.fragment);
      t = space();
      create_component(button1.$$.fragment);
      attr(div0, "class", "flex items-center justify-between gap-4");
      attr(div1, "class", "bg-background/95 supports-[backdrop-filter]:bg-background/60 sticky bottom-8 z-20 mx-auto w-full max-w-fit rounded-lg border p-2 shadow-lg backdrop-blur");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(button0, div0, null);
      append(div0, t);
      mount_component(button1, div0, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const button0_changes = {};
      if (dirty & /*saving*/
      2)
        button0_changes.loading = /*saving*/
        ctx2[1];
      if (dirty & /*disabled*/
      1)
        button0_changes.disabled = /*disabled*/
        ctx2[0];
      if (dirty & /*$$scope*/
      4) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      const button1_changes = {};
      if (dirty & /*$$scope*/
      4) {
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
        detach(div1);
      }
      destroy_component(button0);
      destroy_component(button1);
    }
  };
}
function instance$1k($$self, $$props, $$invalidate) {
  let { disabled = false } = $$props;
  let { saving = false } = $$props;
  $$self.$$set = ($$props2) => {
    if ("disabled" in $$props2)
      $$invalidate(0, disabled = $$props2.disabled);
    if ("saving" in $$props2)
      $$invalidate(1, saving = $$props2.saving);
  };
  return [disabled, saving];
}
class Settings_form_actions extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1k, create_fragment$1m, safe_not_equal, { disabled: 0, saving: 1 });
  }
}
function create_default_slot$M(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[4],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        16)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[4],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[4]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[4],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$1l(ctx) {
  let labelprimitive_root;
  let current;
  const labelprimitive_root_spread_levels = [
    {
      class: cn(
        "text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let labelprimitive_root_props = {
    $$slots: { default: [create_default_slot$M] },
    $$scope: { ctx }
  };
  for (let i = 0; i < labelprimitive_root_spread_levels.length; i += 1) {
    labelprimitive_root_props = assign(labelprimitive_root_props, labelprimitive_root_spread_levels[i]);
  }
  labelprimitive_root = new Label$1({ props: labelprimitive_root_props });
  labelprimitive_root.$on(
    "mousedown",
    /*mousedown_handler*/
    ctx[3]
  );
  return {
    c() {
      create_component(labelprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(labelprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const labelprimitive_root_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(labelprimitive_root_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "text-sm font-medium leading-none peer-disabled:cursor-not-allowed peer-disabled:opacity-70",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      16) {
        labelprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      labelprimitive_root.$set(labelprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(labelprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(labelprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(labelprimitive_root, detaching);
    }
  };
}
function instance$1j($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  function mousedown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(4, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, mousedown_handler, $$scope];
}
class Label extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1j, create_fragment$1l, safe_not_equal, { class: 0 });
  }
}
function create_if_block_1$i(ctx) {
  let label_1;
  let current;
  label_1 = new Label({
    props: {
      class: cn(
        /*hideLabel*/
        ctx[0] && "sr-only"
      ),
      for: (
        /*id*/
        ctx[2]
      ),
      $$slots: { default: [create_default_slot$L] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(label_1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(label_1, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const label_1_changes = {};
      if (dirty & /*hideLabel*/
      1)
        label_1_changes.class = cn(
          /*hideLabel*/
          ctx2[0] && "sr-only"
        );
      if (dirty & /*id*/
      4)
        label_1_changes.for = /*id*/
        ctx2[2];
      if (dirty & /*$$scope, optional, label*/
      176) {
        label_1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      label_1.$set(label_1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(label_1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(label_1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(label_1, detaching);
    }
  };
}
function create_if_block_2$e(ctx) {
  let span;
  return {
    c() {
      span = element("span");
      span.textContent = "*";
    },
    m(target, anchor) {
      insert(target, span, anchor);
    },
    d(detaching) {
      if (detaching) {
        detach(span);
      }
    }
  };
}
function create_default_slot$L(ctx) {
  let t0;
  let t1;
  let if_block_anchor;
  let if_block = !/*optional*/
  ctx[5] && create_if_block_2$e();
  return {
    c() {
      t0 = text(
        /*label*/
        ctx[4]
      );
      t1 = space();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*label*/
      16)
        set_data(
          t0,
          /*label*/
          ctx2[4]
        );
      if (!/*optional*/
      ctx2[5]) {
        if (if_block)
          ;
        else {
          if_block = create_if_block_2$e();
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_if_block$v(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      attr(p, "class", "[&>a]:text-leat-primary-600 mt-0.5 text-xs [&>a]:hover:underline");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      p.innerHTML = /*description*/
      ctx[3];
    },
    p(ctx2, dirty) {
      if (dirty & /*description*/
      8)
        p.innerHTML = /*description*/
        ctx2[3];
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_fragment$1k(ctx) {
  let div;
  let t;
  let div_class_value;
  let current;
  let if_block0 = (
    /*label*/
    ctx[4] && create_if_block_1$i(ctx)
  );
  let if_block1 = (
    /*description*/
    ctx[3] && create_if_block$v(ctx)
  );
  return {
    c() {
      div = element("div");
      if (if_block0)
        if_block0.c();
      t = space();
      if (if_block1)
        if_block1.c();
      attr(div, "class", div_class_value = cn(
        "mb-3",
        /*className*/
        ctx[1]
      ));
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
    p(ctx2, [dirty]) {
      if (
        /*label*/
        ctx2[4]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*label*/
          16) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_1$i(ctx2);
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
        /*description*/
        ctx2[3]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block$v(ctx2);
          if_block1.c();
          if_block1.m(div, null);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
      if (!current || dirty & /*className*/
      2 && div_class_value !== (div_class_value = cn(
        "mb-3",
        /*className*/
        ctx2[1]
      ))) {
        attr(div, "class", div_class_value);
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
function instance$1i($$self, $$props, $$invalidate) {
  let { class: className = void 0 } = $$props;
  let { id } = $$props;
  let { tooltip = void 0 } = $$props;
  let { description = void 0 } = $$props;
  let { hideLabel = false } = $$props;
  let { label } = $$props;
  let { optional = false } = $$props;
  $$self.$$set = ($$props2) => {
    if ("class" in $$props2)
      $$invalidate(1, className = $$props2.class);
    if ("id" in $$props2)
      $$invalidate(2, id = $$props2.id);
    if ("tooltip" in $$props2)
      $$invalidate(6, tooltip = $$props2.tooltip);
    if ("description" in $$props2)
      $$invalidate(3, description = $$props2.description);
    if ("hideLabel" in $$props2)
      $$invalidate(0, hideLabel = $$props2.hideLabel);
    if ("label" in $$props2)
      $$invalidate(4, label = $$props2.label);
    if ("optional" in $$props2)
      $$invalidate(5, optional = $$props2.optional);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*tooltip*/
    64) {
      $$invalidate(0, hideLabel = !!tooltip);
    }
  };
  return [hideLabel, className, id, description, label, optional, tooltip];
}
class Settings_label extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1i, create_fragment$1k, safe_not_equal, {
      class: 1,
      id: 2,
      tooltip: 6,
      description: 3,
      hideLabel: 0,
      label: 4,
      optional: 5
    });
  }
}
function create_default_slot$K(ctx) {
  let switchprimitive_thumb;
  let current;
  switchprimitive_thumb = new Switch_thumb({
    props: {
      class: cn("bg-background pointer-events-none block h-3.5 w-3.5 rounded-full shadow-lg ring-0 transition-transform data-[state=checked]:translate-x-4 data-[state=unchecked]:translate-x-0")
    }
  });
  return {
    c() {
      create_component(switchprimitive_thumb.$$.fragment);
    },
    m(target, anchor) {
      mount_component(switchprimitive_thumb, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(switchprimitive_thumb.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(switchprimitive_thumb.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(switchprimitive_thumb, detaching);
    }
  };
}
function create_fragment$1j(ctx) {
  let switchprimitive_root;
  let updating_checked;
  let current;
  const switchprimitive_root_spread_levels = [
    {
      class: cn(
        "focus-visible:ring-ring focus-visible:ring-offset-background data-[state=checked]:bg-primary data-[state=unchecked]:bg-input peer inline-flex h-[18px] w-[34px] shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
        /*className*/
        ctx[1]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  function switchprimitive_root_checked_binding(value) {
    ctx[3](value);
  }
  let switchprimitive_root_props = {
    $$slots: { default: [create_default_slot$K] },
    $$scope: { ctx }
  };
  for (let i = 0; i < switchprimitive_root_spread_levels.length; i += 1) {
    switchprimitive_root_props = assign(switchprimitive_root_props, switchprimitive_root_spread_levels[i]);
  }
  if (
    /*checked*/
    ctx[0] !== void 0
  ) {
    switchprimitive_root_props.checked = /*checked*/
    ctx[0];
  }
  switchprimitive_root = new Switch$1({ props: switchprimitive_root_props });
  binding_callbacks.push(() => bind(switchprimitive_root, "checked", switchprimitive_root_checked_binding));
  return {
    c() {
      create_component(switchprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(switchprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const switchprimitive_root_changes = dirty & /*className, $$restProps*/
      6 ? get_spread_update(switchprimitive_root_spread_levels, [
        dirty & /*className*/
        2 && {
          class: cn(
            "focus-visible:ring-ring focus-visible:ring-offset-background data-[state=checked]:bg-primary data-[state=unchecked]:bg-input peer inline-flex h-[18px] w-[34px] shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
            /*className*/
            ctx2[1]
          )
        },
        dirty & /*$$restProps*/
        4 && get_spread_object(
          /*$$restProps*/
          ctx2[2]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      16) {
        switchprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_checked && dirty & /*checked*/
      1) {
        updating_checked = true;
        switchprimitive_root_changes.checked = /*checked*/
        ctx2[0];
        add_flush_callback(() => updating_checked = false);
      }
      switchprimitive_root.$set(switchprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(switchprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(switchprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(switchprimitive_root, detaching);
    }
  };
}
function instance$1h($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "checked"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { checked = void 0 } = $$props;
  function switchprimitive_root_checked_binding(value) {
    checked = value;
    $$invalidate(0, checked);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("checked" in $$new_props)
      $$invalidate(0, checked = $$new_props.checked);
  };
  return [checked, className, $$restProps, switchprimitive_root_checked_binding];
}
class Switch extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1h, create_fragment$1j, safe_not_equal, { class: 1, checked: 0 });
  }
}
function create_if_block$u(ctx) {
  return { c: noop, m: noop, d: noop };
}
function create_fragment$1i(ctx) {
  let div2;
  let settingslabel;
  let t0;
  let div1;
  let div0;
  let switch_1;
  let t1;
  let current;
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[5].label
      ),
      description: (
        /*$$props*/
        ctx[5].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[5].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[5].tooltip
      ),
      id: (
        /*id*/
        ctx[2]
      )
    }
  });
  switch_1 = new Switch({
    props: {
      checked: (
        /*checked*/
        ctx[4]
      ),
      onCheckedChange: (
        /*func*/
        ctx[6]
      ),
      id: (
        /*id*/
        ctx[2]
      )
    }
  });
  let if_block = (
    /*showErrors*/
    ctx[3] && create_if_block$u()
  );
  return {
    c() {
      div2 = element("div");
      create_component(settingslabel.$$.fragment);
      t0 = space();
      div1 = element("div");
      div0 = element("div");
      create_component(switch_1.$$.fragment);
      t1 = space();
      if (if_block)
        if_block.c();
      attr(div0, "class", "flex items-center space-x-2");
      attr(div1, "class", cn("relative inline-flex w-full items-center"));
      attr(
        div2,
        "class",
        /*className*/
        ctx[1]
      );
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      mount_component(settingslabel, div2, null);
      append(div2, t0);
      append(div2, div1);
      append(div1, div0);
      mount_component(switch_1, div0, null);
      append(div2, t1);
      if (if_block)
        if_block.m(div2, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      32)
        settingslabel_changes.label = /*$$props*/
        ctx2[5].label;
      if (dirty & /*$$props*/
      32)
        settingslabel_changes.description = /*$$props*/
        ctx2[5].description;
      if (dirty & /*$$props*/
      32)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[5].hideLabel;
      if (dirty & /*$$props*/
      32)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[5].tooltip;
      if (dirty & /*id*/
      4)
        settingslabel_changes.id = /*id*/
        ctx2[2];
      settingslabel.$set(settingslabel_changes);
      const switch_1_changes = {};
      if (dirty & /*checked*/
      16)
        switch_1_changes.checked = /*checked*/
        ctx2[4];
      if (dirty & /*value*/
      1)
        switch_1_changes.onCheckedChange = /*func*/
        ctx2[6];
      if (dirty & /*id*/
      4)
        switch_1_changes.id = /*id*/
        ctx2[2];
      switch_1.$set(switch_1_changes);
      if (
        /*showErrors*/
        ctx2[3]
      ) {
        if (if_block)
          ;
        else {
          if_block = create_if_block$u();
          if_block.c();
          if_block.m(div2, null);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
      if (!current || dirty & /*className*/
      2) {
        attr(
          div2,
          "class",
          /*className*/
          ctx2[1]
        );
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(switch_1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(switch_1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      destroy_component(settingslabel);
      destroy_component(switch_1);
      if (if_block)
        if_block.d();
    }
  };
}
function instance$1g($$self, $$props, $$invalidate) {
  let checked;
  let { class: className = void 0 } = $$props;
  let { id } = $$props;
  let { value } = $$props;
  let { showErrors = true } = $$props;
  const func2 = (boolean) => {
    $$invalidate(0, value = boolean ? "on" : "off");
  };
  $$self.$$set = ($$new_props) => {
    $$invalidate(5, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("id" in $$new_props)
      $$invalidate(2, id = $$new_props.id);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
    if ("showErrors" in $$new_props)
      $$invalidate(3, showErrors = $$new_props.showErrors);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*value*/
    1) {
      $$invalidate(4, checked = value === "on");
    }
  };
  $$props = exclude_internal_props($$props);
  return [value, className, id, showErrors, checked, $$props, func2];
}
class Settings_switch extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1g, create_fragment$1i, safe_not_equal, { class: 1, id: 2, value: 0, showErrors: 3 });
  }
}
function create_fragment$1h(ctx) {
  let input;
  let input_class_value;
  let mounted;
  let dispose;
  let input_levels = [
    {
      class: input_class_value = cn(
        "!border-input !ring-offset-background !placeholder:text-muted-foreground focus-visible:ring-ring flex h-9 min-h-9 w-full rounded-md !border bg-transparent px-3 py-2 text-sm !shadow-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
        /*className*/
        ctx[2]
      )
    },
    /*$$restProps*/
    ctx[3]
  ];
  let input_data = {};
  for (let i = 0; i < input_levels.length; i += 1) {
    input_data = assign(input_data, input_levels[i]);
  }
  return {
    c() {
      input = element("input");
      set_attributes(input, input_data);
    },
    m(target, anchor) {
      insert(target, input, anchor);
      if (input.autofocus)
        input.focus();
      ctx[16](input);
      set_input_value(
        input,
        /*value*/
        ctx[1]
      );
      if (!mounted) {
        dispose = [
          listen(
            input,
            "input",
            /*input_input_handler*/
            ctx[17]
          ),
          listen(
            input,
            "blur",
            /*blur_handler*/
            ctx[4]
          ),
          listen(
            input,
            "change",
            /*change_handler*/
            ctx[5]
          ),
          listen(
            input,
            "click",
            /*click_handler*/
            ctx[6]
          ),
          listen(
            input,
            "focus",
            /*focus_handler*/
            ctx[7]
          ),
          listen(
            input,
            "keydown",
            /*keydown_handler*/
            ctx[8]
          ),
          listen(
            input,
            "keypress",
            /*keypress_handler*/
            ctx[9]
          ),
          listen(
            input,
            "keyup",
            /*keyup_handler*/
            ctx[10]
          ),
          listen(
            input,
            "mouseover",
            /*mouseover_handler*/
            ctx[11]
          ),
          listen(
            input,
            "mouseenter",
            /*mouseenter_handler*/
            ctx[12]
          ),
          listen(
            input,
            "mouseleave",
            /*mouseleave_handler*/
            ctx[13]
          ),
          listen(
            input,
            "paste",
            /*paste_handler*/
            ctx[14]
          ),
          listen(
            input,
            "input",
            /*input_handler*/
            ctx[15]
          )
        ];
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      set_attributes(input, input_data = get_spread_update(input_levels, [
        dirty & /*className*/
        4 && input_class_value !== (input_class_value = cn(
          "!border-input !ring-offset-background !placeholder:text-muted-foreground focus-visible:ring-ring flex h-9 min-h-9 w-full rounded-md !border bg-transparent px-3 py-2 text-sm !shadow-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
          /*className*/
          ctx2[2]
        )) && { class: input_class_value },
        dirty & /*$$restProps*/
        8 && /*$$restProps*/
        ctx2[3]
      ]));
      if (dirty & /*value*/
      2 && input.value !== /*value*/
      ctx2[1]) {
        set_input_value(
          input,
          /*value*/
          ctx2[1]
        );
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(input);
      }
      ctx[16](null);
      mounted = false;
      run_all(dispose);
    }
  };
}
function instance$1f($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "el", "value"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { el = void 0 } = $$props;
  let { value = void 0 } = $$props;
  function blur_handler(event) {
    bubble.call(this, $$self, event);
  }
  function change_handler(event) {
    bubble.call(this, $$self, event);
  }
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function focus_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keypress_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keyup_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseover_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseenter_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseleave_handler(event) {
    bubble.call(this, $$self, event);
  }
  function paste_handler(event) {
    bubble.call(this, $$self, event);
  }
  function input_handler(event) {
    bubble.call(this, $$self, event);
  }
  function input_binding($$value) {
    binding_callbacks[$$value ? "unshift" : "push"](() => {
      el = $$value;
      $$invalidate(0, el);
    });
  }
  function input_input_handler() {
    value = this.value;
    $$invalidate(1, value);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(2, className = $$new_props.class);
    if ("el" in $$new_props)
      $$invalidate(0, el = $$new_props.el);
    if ("value" in $$new_props)
      $$invalidate(1, value = $$new_props.value);
  };
  return [
    el,
    value,
    className,
    $$restProps,
    blur_handler,
    change_handler,
    click_handler2,
    focus_handler,
    keydown_handler,
    keypress_handler,
    keyup_handler,
    mouseover_handler,
    mouseenter_handler,
    mouseleave_handler,
    paste_handler,
    input_handler,
    input_binding,
    input_input_handler
  ];
}
let Input$1 = class Input extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1f, create_fragment$1h, safe_not_equal, { class: 2, el: 0, value: 1 });
  }
};
function create_default_slot$J(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$1g(ctx) {
  let selectprimitive_label;
  let current;
  const selectprimitive_label_spread_levels = [
    {
      class: cn(
        "py-1.5 pl-8 pr-2 text-sm font-semibold",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let selectprimitive_label_props = {
    $$slots: { default: [create_default_slot$J] },
    $$scope: { ctx }
  };
  for (let i = 0; i < selectprimitive_label_spread_levels.length; i += 1) {
    selectprimitive_label_props = assign(selectprimitive_label_props, selectprimitive_label_spread_levels[i]);
  }
  selectprimitive_label = new Select_label$1({ props: selectprimitive_label_props });
  return {
    c() {
      create_component(selectprimitive_label.$$.fragment);
    },
    m(target, anchor) {
      mount_component(selectprimitive_label, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const selectprimitive_label_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(selectprimitive_label_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "py-1.5 pl-8 pr-2 text-sm font-semibold",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      8) {
        selectprimitive_label_changes.$$scope = { dirty, ctx: ctx2 };
      }
      selectprimitive_label.$set(selectprimitive_label_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(selectprimitive_label.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(selectprimitive_label.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(selectprimitive_label, detaching);
    }
  };
}
function instance$1e($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(3, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, $$scope];
}
class Select_label extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1e, create_fragment$1g, safe_not_equal, { class: 0 });
  }
}
function create_default_slot_1$p(ctx) {
  let check;
  let current;
  check = new Check({ props: { class: "h-4 w-4" } });
  return {
    c() {
      create_component(check.$$.fragment);
    },
    m(target, anchor) {
      mount_component(check, target, anchor);
      current = true;
    },
    p: noop,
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
function fallback_block$1(ctx) {
  let t_value = (
    /*label*/
    (ctx[2] || /*value*/
    ctx[1]) + ""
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
      if (dirty & /*label, value*/
      6 && t_value !== (t_value = /*label*/
      (ctx2[2] || /*value*/
      ctx2[1]) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$I(ctx) {
  let span;
  let selectprimitive_itemindicator;
  let t;
  let current;
  selectprimitive_itemindicator = new Select_item_indicator({
    props: {
      $$slots: { default: [create_default_slot_1$p] },
      $$scope: { ctx }
    }
  });
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[12],
    null
  );
  const default_slot_or_fallback = default_slot || fallback_block$1(ctx);
  return {
    c() {
      span = element("span");
      create_component(selectprimitive_itemindicator.$$.fragment);
      t = space();
      if (default_slot_or_fallback)
        default_slot_or_fallback.c();
      attr(span, "class", "absolute left-2 flex h-3.5 w-3.5 items-center justify-center");
    },
    m(target, anchor) {
      insert(target, span, anchor);
      mount_component(selectprimitive_itemindicator, span, null);
      insert(target, t, anchor);
      if (default_slot_or_fallback) {
        default_slot_or_fallback.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      const selectprimitive_itemindicator_changes = {};
      if (dirty & /*$$scope*/
      4096) {
        selectprimitive_itemindicator_changes.$$scope = { dirty, ctx: ctx2 };
      }
      selectprimitive_itemindicator.$set(selectprimitive_itemindicator_changes);
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4096)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[12],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[12]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[12],
              dirty,
              null
            ),
            null
          );
        }
      } else {
        if (default_slot_or_fallback && default_slot_or_fallback.p && (!current || dirty & /*label, value*/
        6)) {
          default_slot_or_fallback.p(ctx2, !current ? -1 : dirty);
        }
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(selectprimitive_itemindicator.$$.fragment, local);
      transition_in(default_slot_or_fallback, local);
      current = true;
    },
    o(local) {
      transition_out(selectprimitive_itemindicator.$$.fragment, local);
      transition_out(default_slot_or_fallback, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(span);
        detach(t);
      }
      destroy_component(selectprimitive_itemindicator);
      if (default_slot_or_fallback)
        default_slot_or_fallback.d(detaching);
    }
  };
}
function create_fragment$1f(ctx) {
  let selectprimitive_item;
  let current;
  const selectprimitive_item_spread_levels = [
    { value: (
      /*value*/
      ctx[1]
    ) },
    { disabled: (
      /*disabled*/
      ctx[3]
    ) },
    { label: (
      /*label*/
      ctx[2]
    ) },
    {
      class: cn(
        "data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground relative flex w-full cursor-default select-none items-center rounded-sm py-1.5 pl-8 pr-2 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[4]
  ];
  let selectprimitive_item_props = {
    $$slots: { default: [create_default_slot$I] },
    $$scope: { ctx }
  };
  for (let i = 0; i < selectprimitive_item_spread_levels.length; i += 1) {
    selectprimitive_item_props = assign(selectprimitive_item_props, selectprimitive_item_spread_levels[i]);
  }
  selectprimitive_item = new Select_item$1({ props: selectprimitive_item_props });
  selectprimitive_item.$on(
    "click",
    /*click_handler*/
    ctx[6]
  );
  selectprimitive_item.$on(
    "keydown",
    /*keydown_handler*/
    ctx[7]
  );
  selectprimitive_item.$on(
    "focusin",
    /*focusin_handler*/
    ctx[8]
  );
  selectprimitive_item.$on(
    "focusout",
    /*focusout_handler*/
    ctx[9]
  );
  selectprimitive_item.$on(
    "pointerleave",
    /*pointerleave_handler*/
    ctx[10]
  );
  selectprimitive_item.$on(
    "pointermove",
    /*pointermove_handler*/
    ctx[11]
  );
  return {
    c() {
      create_component(selectprimitive_item.$$.fragment);
    },
    m(target, anchor) {
      mount_component(selectprimitive_item, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const selectprimitive_item_changes = dirty & /*value, disabled, label, className, $$restProps*/
      31 ? get_spread_update(selectprimitive_item_spread_levels, [
        dirty & /*value*/
        2 && { value: (
          /*value*/
          ctx2[1]
        ) },
        dirty & /*disabled*/
        8 && { disabled: (
          /*disabled*/
          ctx2[3]
        ) },
        dirty & /*label*/
        4 && { label: (
          /*label*/
          ctx2[2]
        ) },
        dirty & /*className*/
        1 && {
          class: cn(
            "data-[highlighted]:bg-accent data-[highlighted]:text-accent-foreground relative flex w-full cursor-default select-none items-center rounded-sm py-1.5 pl-8 pr-2 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        16 && get_spread_object(
          /*$$restProps*/
          ctx2[4]
        )
      ]) : {};
      if (dirty & /*$$scope, label, value*/
      4102) {
        selectprimitive_item_changes.$$scope = { dirty, ctx: ctx2 };
      }
      selectprimitive_item.$set(selectprimitive_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(selectprimitive_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(selectprimitive_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(selectprimitive_item, detaching);
    }
  };
}
function instance$1d($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "value", "label", "disabled"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { value } = $$props;
  let { label = void 0 } = $$props;
  let { disabled = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  function focusin_handler(event) {
    bubble.call(this, $$self, event);
  }
  function focusout_handler(event) {
    bubble.call(this, $$self, event);
  }
  function pointerleave_handler(event) {
    bubble.call(this, $$self, event);
  }
  function pointermove_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("value" in $$new_props)
      $$invalidate(1, value = $$new_props.value);
    if ("label" in $$new_props)
      $$invalidate(2, label = $$new_props.label);
    if ("disabled" in $$new_props)
      $$invalidate(3, disabled = $$new_props.disabled);
    if ("$$scope" in $$new_props)
      $$invalidate(12, $$scope = $$new_props.$$scope);
  };
  return [
    className,
    value,
    label,
    disabled,
    $$restProps,
    slots,
    click_handler2,
    keydown_handler,
    focusin_handler,
    focusout_handler,
    pointerleave_handler,
    pointermove_handler,
    $$scope
  ];
}
class Select_item extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1d, create_fragment$1f, safe_not_equal, {
      class: 0,
      value: 1,
      label: 2,
      disabled: 3
    });
  }
}
function create_default_slot$H(ctx) {
  let div;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[7].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[9],
    null
  );
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      attr(div, "class", "w-full p-1");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        512)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[9],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[9]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[9],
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$1e(ctx) {
  let selectprimitive_content;
  let current;
  const selectprimitive_content_spread_levels = [
    { inTransition: (
      /*inTransition*/
      ctx[1]
    ) },
    {
      inTransitionConfig: (
        /*inTransitionConfig*/
        ctx[2]
      )
    },
    { outTransition: (
      /*outTransition*/
      ctx[3]
    ) },
    {
      outTransitionConfig: (
        /*outTransitionConfig*/
        ctx[4]
      )
    },
    { sideOffset: (
      /*sideOffset*/
      ctx[0]
    ) },
    {
      class: cn(
        "bg-popover text-popover-foreground relative z-50 min-w-[8rem] overflow-hidden rounded-md border shadow-md outline-none",
        /*className*/
        ctx[5]
      )
    },
    /*$$restProps*/
    ctx[6]
  ];
  let selectprimitive_content_props = {
    $$slots: { default: [create_default_slot$H] },
    $$scope: { ctx }
  };
  for (let i = 0; i < selectprimitive_content_spread_levels.length; i += 1) {
    selectprimitive_content_props = assign(selectprimitive_content_props, selectprimitive_content_spread_levels[i]);
  }
  selectprimitive_content = new Select_content$1({ props: selectprimitive_content_props });
  selectprimitive_content.$on(
    "keydown",
    /*keydown_handler*/
    ctx[8]
  );
  return {
    c() {
      create_component(selectprimitive_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(selectprimitive_content, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const selectprimitive_content_changes = dirty & /*inTransition, inTransitionConfig, outTransition, outTransitionConfig, sideOffset, className, $$restProps*/
      127 ? get_spread_update(selectprimitive_content_spread_levels, [
        dirty & /*inTransition*/
        2 && { inTransition: (
          /*inTransition*/
          ctx2[1]
        ) },
        dirty & /*inTransitionConfig*/
        4 && {
          inTransitionConfig: (
            /*inTransitionConfig*/
            ctx2[2]
          )
        },
        dirty & /*outTransition*/
        8 && { outTransition: (
          /*outTransition*/
          ctx2[3]
        ) },
        dirty & /*outTransitionConfig*/
        16 && {
          outTransitionConfig: (
            /*outTransitionConfig*/
            ctx2[4]
          )
        },
        dirty & /*sideOffset*/
        1 && { sideOffset: (
          /*sideOffset*/
          ctx2[0]
        ) },
        dirty & /*className*/
        32 && {
          class: cn(
            "bg-popover text-popover-foreground relative z-50 min-w-[8rem] overflow-hidden rounded-md border shadow-md outline-none",
            /*className*/
            ctx2[5]
          )
        },
        dirty & /*$$restProps*/
        64 && get_spread_object(
          /*$$restProps*/
          ctx2[6]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      512) {
        selectprimitive_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      selectprimitive_content.$set(selectprimitive_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(selectprimitive_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(selectprimitive_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(selectprimitive_content, detaching);
    }
  };
}
function instance$1c($$self, $$props, $$invalidate) {
  const omit_props_names = [
    "sideOffset",
    "inTransition",
    "inTransitionConfig",
    "outTransition",
    "outTransitionConfig",
    "class"
  ];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { sideOffset = 4 } = $$props;
  let { inTransition = flyAndScale } = $$props;
  let { inTransitionConfig = void 0 } = $$props;
  let { outTransition = scale } = $$props;
  let { outTransitionConfig = { start: 0.95, opacity: 0, duration: 50 } } = $$props;
  let { class: className = void 0 } = $$props;
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(6, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("sideOffset" in $$new_props)
      $$invalidate(0, sideOffset = $$new_props.sideOffset);
    if ("inTransition" in $$new_props)
      $$invalidate(1, inTransition = $$new_props.inTransition);
    if ("inTransitionConfig" in $$new_props)
      $$invalidate(2, inTransitionConfig = $$new_props.inTransitionConfig);
    if ("outTransition" in $$new_props)
      $$invalidate(3, outTransition = $$new_props.outTransition);
    if ("outTransitionConfig" in $$new_props)
      $$invalidate(4, outTransitionConfig = $$new_props.outTransitionConfig);
    if ("class" in $$new_props)
      $$invalidate(5, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(9, $$scope = $$new_props.$$scope);
  };
  return [
    sideOffset,
    inTransition,
    inTransitionConfig,
    outTransition,
    outTransitionConfig,
    className,
    $$restProps,
    slots,
    keydown_handler,
    $$scope
  ];
}
class Select_content extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1c, create_fragment$1e, safe_not_equal, {
      sideOffset: 0,
      inTransition: 1,
      inTransitionConfig: 2,
      outTransition: 3,
      outTransitionConfig: 4,
      class: 5
    });
  }
}
const get_default_slot_changes$1 = (dirty) => ({ builder: dirty & /*builder*/
64 });
const get_default_slot_context$1 = (ctx) => ({ builder: (
  /*builder*/
  ctx[6]
) });
function create_default_slot$G(ctx) {
  let t;
  let div;
  let chevrondown;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[5],
    get_default_slot_context$1
  );
  chevrondown = new ChevronDown({ props: { class: "h-4 w-4 opacity-50" } });
  return {
    c() {
      if (default_slot)
        default_slot.c();
      t = space();
      div = element("div");
      create_component(chevrondown.$$.fragment);
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      insert(target, t, anchor);
      insert(target, div, anchor);
      mount_component(chevrondown, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope, builder*/
        96)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[5],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[5]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[5],
              dirty,
              get_default_slot_changes$1
            ),
            get_default_slot_context$1
          );
        }
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(default_slot, local);
      transition_in(chevrondown.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(default_slot, local);
      transition_out(chevrondown.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
      destroy_component(chevrondown);
    }
  };
}
function create_fragment$1d(ctx) {
  let selectprimitive_trigger;
  let current;
  const selectprimitive_trigger_spread_levels = [
    {
      class: cn(
        "!border-input bg-background !ring-offset-background !placeholder:text-muted-foreground focus:ring-ring flex h-9 min-h-9 w-full items-center justify-between rounded-md !border px-3 py-2 text-sm !shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let selectprimitive_trigger_props = {
    $$slots: {
      default: [
        create_default_slot$G,
        ({ builder }) => ({ 6: builder }),
        ({ builder }) => builder ? 64 : 0
      ]
    },
    $$scope: { ctx }
  };
  for (let i = 0; i < selectprimitive_trigger_spread_levels.length; i += 1) {
    selectprimitive_trigger_props = assign(selectprimitive_trigger_props, selectprimitive_trigger_spread_levels[i]);
  }
  selectprimitive_trigger = new Select_trigger$1({ props: selectprimitive_trigger_props });
  selectprimitive_trigger.$on(
    "click",
    /*click_handler*/
    ctx[3]
  );
  selectprimitive_trigger.$on(
    "keydown",
    /*keydown_handler*/
    ctx[4]
  );
  return {
    c() {
      create_component(selectprimitive_trigger.$$.fragment);
    },
    m(target, anchor) {
      mount_component(selectprimitive_trigger, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const selectprimitive_trigger_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(selectprimitive_trigger_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "!border-input bg-background !ring-offset-background !placeholder:text-muted-foreground focus:ring-ring flex h-9 min-h-9 w-full items-center justify-between rounded-md !border px-3 py-2 text-sm !shadow-sm focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 [&>span]:line-clamp-1",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope, builder*/
      96) {
        selectprimitive_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      selectprimitive_trigger.$set(selectprimitive_trigger_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(selectprimitive_trigger.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(selectprimitive_trigger.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(selectprimitive_trigger, detaching);
    }
  };
}
function instance$1b($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(5, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, click_handler2, keydown_handler, $$scope];
}
class Select_trigger extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1b, create_fragment$1d, safe_not_equal, { class: 0 });
  }
}
const Root$3 = Select;
const Group = Select_group;
const Input2 = Select_input;
const Value = Select_value;
function get_each_context$e(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[19] = list[i];
  return child_ctx;
}
function create_default_slot_5$c(ctx) {
  let select_value_1;
  let current;
  select_value_1 = new Value({
    props: {
      placeholder: wp.i18n.__("Select a language", "leat-crm")
    }
  });
  return {
    c() {
      create_component(select_value_1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_value_1, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(select_value_1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_value_1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_value_1, detaching);
    }
  };
}
function create_default_slot_4$f(ctx) {
  let t_value = wp.i18n.__("Languages", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_3$h(ctx) {
  let t_value = (
    /*language*/
    ctx[19] + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_each_block$e(ctx) {
  let select_item;
  let current;
  select_item = new Select_item({
    props: {
      value: (
        /*language*/
        ctx[19]
      ),
      label: (
        /*language*/
        ctx[19]
      ),
      $$slots: { default: [create_default_slot_3$h] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_item.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_item, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_item_changes = {};
      if (dirty & /*$$scope*/
      4194304) {
        select_item_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_item.$set(select_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_item, detaching);
    }
  };
}
function create_default_slot_2$k(ctx) {
  let select_label;
  let t;
  let each_1_anchor;
  let current;
  select_label = new Select_label({
    props: {
      class: "sr-only",
      $$slots: { default: [create_default_slot_4$f] },
      $$scope: { ctx }
    }
  });
  let each_value = ensure_array_like(
    /*languages*/
    ctx[6]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$e(get_each_context$e(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      create_component(select_label.$$.fragment);
      t = space();
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      each_1_anchor = empty();
    },
    m(target, anchor) {
      mount_component(select_label, target, anchor);
      insert(target, t, anchor);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(target, anchor);
        }
      }
      insert(target, each_1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_label_changes = {};
      if (dirty & /*$$scope*/
      4194304) {
        select_label_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_label.$set(select_label_changes);
      if (dirty & /*languages*/
      64) {
        each_value = ensure_array_like(
          /*languages*/
          ctx2[6]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$e(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$e(child_ctx);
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
      transition_in(select_label.$$.fragment, local);
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      transition_out(select_label.$$.fragment, local);
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(each_1_anchor);
      }
      destroy_component(select_label, detaching);
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_default_slot_1$o(ctx) {
  let select_group;
  let current;
  select_group = new Group({
    props: {
      $$slots: { default: [create_default_slot_2$k] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_group, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_group_changes = {};
      if (dirty & /*$$scope*/
      4194304) {
        select_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_group.$set(select_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_group, detaching);
    }
  };
}
function create_default_slot$F(ctx) {
  let select_trigger;
  let t0;
  let select_content;
  let t1;
  let select_input;
  let current;
  select_trigger = new Select_trigger({
    props: {
      class: "z-10 h-8 w-[120px] flex-shrink-0 rounded-l-none border-l-0 shadow-none focus:ring-0 focus:ring-offset-0",
      $$slots: { default: [create_default_slot_5$c] },
      $$scope: { ctx }
    }
  });
  select_content = new Select_content({
    props: {
      $$slots: { default: [create_default_slot_1$o] },
      $$scope: { ctx }
    }
  });
  select_input = new Input2({ props: { name: "selectedLanguage" } });
  return {
    c() {
      create_component(select_trigger.$$.fragment);
      t0 = space();
      create_component(select_content.$$.fragment);
      t1 = space();
      create_component(select_input.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_trigger, target, anchor);
      insert(target, t0, anchor);
      mount_component(select_content, target, anchor);
      insert(target, t1, anchor);
      mount_component(select_input, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_trigger_changes = {};
      if (dirty & /*$$scope*/
      4194304) {
        select_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_trigger.$set(select_trigger_changes);
      const select_content_changes = {};
      if (dirty & /*$$scope*/
      4194304) {
        select_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_content.$set(select_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_trigger.$$.fragment, local);
      transition_in(select_content.$$.fragment, local);
      transition_in(select_input.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_trigger.$$.fragment, local);
      transition_out(select_content.$$.fragment, local);
      transition_out(select_input.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(select_trigger, detaching);
      destroy_component(select_content, detaching);
      destroy_component(select_input, detaching);
    }
  };
}
function create_fragment$1c(ctx) {
  let div1;
  let settingslabel;
  let t0;
  let div0;
  let input;
  let updating_value;
  let t1;
  let select_root;
  let div0_class_value;
  let div1_class_value;
  let current;
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[10].label
      ),
      description: (
        /*$$props*/
        ctx[10].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[10].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[10].tooltip
      ),
      id: (
        /*id*/
        ctx[2]
      )
    }
  });
  function input_value_binding(value) {
    ctx[12](value);
  }
  let input_props = {
    placeholder: (
      /*placeholder*/
      ctx[1]
    ),
    id: (
      /*id*/
      ctx[2]
    ),
    name: (
      /*id*/
      ctx[2]
    ),
    class: cn("h-8 rounded-r-none border-r-0 shadow-none focus-visible:ring-0 focus-visible:ring-offset-0")
  };
  if (
    /*inputValue*/
    ctx[4] !== void 0
  ) {
    input_props.value = /*inputValue*/
    ctx[4];
  }
  input = new Input$1({ props: input_props });
  binding_callbacks.push(() => bind(input, "value", input_value_binding));
  input.$on(
    "blur",
    /*handleInputChange*/
    ctx[8]
  );
  input.$on(
    "change",
    /*handleInputChange*/
    ctx[8]
  );
  input.$on(
    "input",
    /*handleInputChange*/
    ctx[8]
  );
  input.$on(
    "focus",
    /*focus_handler*/
    ctx[13]
  );
  input.$on(
    "blur",
    /*blur_handler*/
    ctx[14]
  );
  select_root = new Root$3({
    props: {
      selected: (
        /*selected*/
        ctx[3]
      ),
      items: (
        /*items*/
        ctx[7]
      ),
      onSelectedChange: (
        /*handleLanguageChange*/
        ctx[9]
      ),
      onOpenChange: (
        /*func*/
        ctx[15]
      ),
      $$slots: { default: [create_default_slot$F] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      create_component(settingslabel.$$.fragment);
      t0 = space();
      div0 = element("div");
      create_component(input.$$.fragment);
      t1 = space();
      create_component(select_root.$$.fragment);
      attr(div0, "class", div0_class_value = cn(
        "group relative flex max-w-xl items-center justify-center rounded-md shadow-sm",
        /*isFocused*/
        ctx[5] && "ring-ring ring-2 ring-offset-2"
      ));
      attr(div1, "class", div1_class_value = cn(
        "flex flex-col",
        /*className*/
        ctx[0]
      ));
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      mount_component(settingslabel, div1, null);
      append(div1, t0);
      append(div1, div0);
      mount_component(input, div0, null);
      append(div0, t1);
      mount_component(select_root, div0, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      1024)
        settingslabel_changes.label = /*$$props*/
        ctx2[10].label;
      if (dirty & /*$$props*/
      1024)
        settingslabel_changes.description = /*$$props*/
        ctx2[10].description;
      if (dirty & /*$$props*/
      1024)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[10].hideLabel;
      if (dirty & /*$$props*/
      1024)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[10].tooltip;
      if (dirty & /*id*/
      4)
        settingslabel_changes.id = /*id*/
        ctx2[2];
      settingslabel.$set(settingslabel_changes);
      const input_changes = {};
      if (dirty & /*placeholder*/
      2)
        input_changes.placeholder = /*placeholder*/
        ctx2[1];
      if (dirty & /*id*/
      4)
        input_changes.id = /*id*/
        ctx2[2];
      if (dirty & /*id*/
      4)
        input_changes.name = /*id*/
        ctx2[2];
      if (!updating_value && dirty & /*inputValue*/
      16) {
        updating_value = true;
        input_changes.value = /*inputValue*/
        ctx2[4];
        add_flush_callback(() => updating_value = false);
      }
      input.$set(input_changes);
      const select_root_changes = {};
      if (dirty & /*selected*/
      8)
        select_root_changes.selected = /*selected*/
        ctx2[3];
      if (dirty & /*isFocused*/
      32)
        select_root_changes.onOpenChange = /*func*/
        ctx2[15];
      if (dirty & /*$$scope*/
      4194304) {
        select_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_root.$set(select_root_changes);
      if (!current || dirty & /*isFocused*/
      32 && div0_class_value !== (div0_class_value = cn(
        "group relative flex max-w-xl items-center justify-center rounded-md shadow-sm",
        /*isFocused*/
        ctx2[5] && "ring-ring ring-2 ring-offset-2"
      ))) {
        attr(div0, "class", div0_class_value);
      }
      if (!current || dirty & /*className*/
      1 && div1_class_value !== (div1_class_value = cn(
        "flex flex-col",
        /*className*/
        ctx2[0]
      ))) {
        attr(div1, "class", div1_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(input.$$.fragment, local);
      transition_in(select_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(input.$$.fragment, local);
      transition_out(select_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingslabel);
      destroy_component(input);
      destroy_component(select_root);
    }
  };
}
function instance$1a($$self, $$props, $$invalidate) {
  let { class: className = void 0 } = $$props;
  let { placeholder = void 0 } = $$props;
  let { value = {} } = $$props;
  let { id } = $$props;
  if (!value || typeof value !== "object") {
    value = {};
  }
  const config = window.leatMiddlewareConfig || {};
  const languages = Array.isArray(config.languages) && config.languages.length > 0 ? config.languages : [config.currentLanguage || "en_US"];
  if (value && typeof value === "object") {
    const valueLanguages = Object.keys(value).filter((lang) => lang !== "default");
    valueLanguages.forEach((lang) => {
      if (!languages.includes(lang)) {
        languages.push(lang);
      }
    });
  }
  const currentLanguage = config.currentLanguage || languages[0] || "en_US";
  const items = languages.map((language) => ({ value: language, label: language }));
  let selected = items.find((item) => item.value === currentLanguage) || items[0];
  let inputValue = void 0;
  let isFocused = false;
  function updateInputValue() {
    if (selected && value) {
      if (Object.keys(value).length === 0) {
        $$invalidate(4, inputValue = "");
      } else {
        $$invalidate(4, inputValue = value[selected.value] || value.default || Object.values(value)[0] || "");
      }
    }
  }
  function handleInputChange(event) {
    const target = event == null ? void 0 : event.target;
    const inputVal = target.value;
    if (selected && inputVal !== void 0) {
      $$invalidate(11, value = { ...value, [selected.value]: inputVal });
      if (Object.keys(value).length === 1 || !value.default) {
        $$invalidate(11, value.default = inputVal, value);
        for (const lang of languages) {
          if (lang !== selected.value && !value[lang]) {
            $$invalidate(11, value[lang] = inputVal, value);
          }
        }
      }
    }
  }
  function handleLanguageChange(e) {
    if (e) {
      $$invalidate(3, selected = e);
      updateInputValue();
    }
  }
  function input_value_binding(value2) {
    inputValue = value2;
    $$invalidate(4, inputValue);
  }
  const focus_handler = () => $$invalidate(5, isFocused = true);
  const blur_handler = () => $$invalidate(5, isFocused = false);
  const func2 = (isOpen) => $$invalidate(5, isFocused = isOpen);
  $$self.$$set = ($$new_props) => {
    $$invalidate(10, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("placeholder" in $$new_props)
      $$invalidate(1, placeholder = $$new_props.placeholder);
    if ("value" in $$new_props)
      $$invalidate(11, value = $$new_props.value);
    if ("id" in $$new_props)
      $$invalidate(2, id = $$new_props.id);
  };
  {
    updateInputValue();
  }
  $$props = exclude_internal_props($$props);
  return [
    className,
    placeholder,
    id,
    selected,
    inputValue,
    isFocused,
    languages,
    items,
    handleInputChange,
    handleLanguageChange,
    $$props,
    value,
    input_value_binding,
    focus_handler,
    blur_handler,
    func2
  ];
}
class Settings_translateable_input extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1a, create_fragment$1c, safe_not_equal, {
      class: 0,
      placeholder: 1,
      value: 11,
      id: 2
    });
  }
}
const get_actions_slot_changes = (dirty) => ({});
const get_actions_slot_context = (ctx) => ({});
const get_description_slot_changes = (dirty) => ({});
const get_description_slot_context = (ctx) => ({});
function create_if_block_2$d(ctx) {
  let div;
  let h2;
  let t0;
  let h2_id_value;
  let t1;
  let current;
  let if_block = (
    /*$$slots*/
    ctx[7].description && create_if_block_3$7(ctx)
  );
  return {
    c() {
      div = element("div");
      h2 = element("h2");
      t0 = text(
        /*title*/
        ctx[1]
      );
      t1 = space();
      if (if_block)
        if_block.c();
      attr(h2, "tabindex", "-1");
      attr(h2, "id", h2_id_value = /*slugifyTitle*/
      ctx[5](
        /*title*/
        ctx[1]
      ));
      attr(h2, "class", "text-card-foreground m-0 flex items-center text-base font-medium leading-6 outline-none");
      attr(div, "class", cn("border-b py-2.5", paddingX));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, h2);
      append(h2, t0);
      append(div, t1);
      if (if_block)
        if_block.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      if (!current || dirty & /*title*/
      2)
        set_data(
          t0,
          /*title*/
          ctx2[1]
        );
      if (!current || dirty & /*title*/
      2 && h2_id_value !== (h2_id_value = /*slugifyTitle*/
      ctx2[5](
        /*title*/
        ctx2[1]
      ))) {
        attr(h2, "id", h2_id_value);
      }
      if (
        /*$$slots*/
        ctx2[7].description
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$$slots*/
          128) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_3$7(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div, null);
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
        detach(div);
      }
      if (if_block)
        if_block.d();
    }
  };
}
function create_if_block_3$7(ctx) {
  let p;
  let current;
  const description_slot_template = (
    /*#slots*/
    ctx[8].description
  );
  const description_slot = create_slot(
    description_slot_template,
    ctx,
    /*$$scope*/
    ctx[9],
    get_description_slot_context
  );
  return {
    c() {
      p = element("p");
      if (description_slot)
        description_slot.c();
      attr(p, "class", "text-card-foreground mt-1.5 text-sm");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      if (description_slot) {
        description_slot.m(p, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (description_slot) {
        if (description_slot.p && (!current || dirty & /*$$scope*/
        512)) {
          update_slot_base(
            description_slot,
            description_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[9],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[9]
            ) : get_slot_changes(
              description_slot_template,
              /*$$scope*/
              ctx2[9],
              dirty,
              get_description_slot_changes
            ),
            get_description_slot_context
          );
        }
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(description_slot, local);
      current = true;
    },
    o(local) {
      transition_out(description_slot, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
      if (description_slot)
        description_slot.d(detaching);
    }
  };
}
function create_if_block$t(ctx) {
  let div;
  let current;
  const actions_slot_template = (
    /*#slots*/
    ctx[8].actions
  );
  const actions_slot = create_slot(
    actions_slot_template,
    ctx,
    /*$$scope*/
    ctx[9],
    get_actions_slot_context
  );
  const actions_slot_or_fallback = actions_slot || fallback_block(ctx);
  return {
    c() {
      div = element("div");
      if (actions_slot_or_fallback)
        actions_slot_or_fallback.c();
      attr(div, "class", "border-t px-4 py-2.5 text-left sm:px-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (actions_slot_or_fallback) {
        actions_slot_or_fallback.m(div, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (actions_slot) {
        if (actions_slot.p && (!current || dirty & /*$$scope*/
        512)) {
          update_slot_base(
            actions_slot,
            actions_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[9],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[9]
            ) : get_slot_changes(
              actions_slot_template,
              /*$$scope*/
              ctx2[9],
              dirty,
              get_actions_slot_changes
            ),
            get_actions_slot_context
          );
        }
      } else {
        if (actions_slot_or_fallback && actions_slot_or_fallback.p && (!current || dirty & /*saved, loading*/
        9)) {
          actions_slot_or_fallback.p(ctx2, !current ? -1 : dirty);
        }
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(actions_slot_or_fallback, local);
      current = true;
    },
    o(local) {
      transition_out(actions_slot_or_fallback, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      if (actions_slot_or_fallback)
        actions_slot_or_fallback.d(detaching);
    }
  };
}
function create_default_slot$E(ctx) {
  let t_value = wp.i18n.__("Save changes") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_1$h(ctx) {
  let div;
  let check;
  let t0;
  let span;
  let current;
  check = new Check({ props: { class: "ml-2 text-green-600" } });
  return {
    c() {
      div = element("div");
      create_component(check.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = `${wp.i18n.__("Saved")}`;
      attr(span, "class", "ml-0.text-green-600 font-bold");
      attr(div, "class", "inline-flex items-center");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(check, div, null);
      append(div, t0);
      append(div, span);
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
      if (detaching) {
        detach(div);
      }
      destroy_component(check);
    }
  };
}
function fallback_block(ctx) {
  let div;
  let button;
  let t;
  let current;
  button = new Button({
    props: {
      size: "xs",
      loading: (
        /*loading*/
        ctx[0]
      ),
      $$slots: { default: [create_default_slot$E] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*handleOnSave*/
    ctx[4]
  );
  let if_block = (
    /*saved*/
    ctx[3] && create_if_block_1$h()
  );
  return {
    c() {
      div = element("div");
      create_component(button.$$.fragment);
      t = space();
      if (if_block)
        if_block.c();
      attr(div, "class", "inline-flex items-center");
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
      if (dirty & /*loading*/
      1)
        button_changes.loading = /*loading*/
        ctx2[0];
      if (dirty & /*$$scope*/
      512) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*saved*/
        ctx2[3]
      ) {
        if (if_block) {
          if (dirty & /*saved*/
          8) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_1$h();
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div, null);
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
      transition_in(button.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(button.$$.fragment, local);
      transition_out(if_block);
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
function create_fragment$1b(ctx) {
  let div2;
  let div1;
  let t0;
  let div0;
  let t1;
  let div2_class_value;
  let current;
  let if_block0 = (
    /*title*/
    ctx[1] && create_if_block_2$d(ctx)
  );
  const default_slot_template = (
    /*#slots*/
    ctx[8].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[9],
    null
  );
  let if_block1 = (
    /*onSaved*/
    (ctx[2] ?? /*$$slots*/
    ctx[7].actions) && create_if_block$t(ctx)
  );
  return {
    c() {
      div2 = element("div");
      div1 = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      div0 = element("div");
      if (default_slot)
        default_slot.c();
      t1 = space();
      if (if_block1)
        if_block1.c();
      attr(div0, "class", cn("bg-card py-6", paddingX));
      attr(div1, "class", "bg-card");
      attr(div2, "class", div2_class_value = cn(
        "bg-card rounded-lg shadow",
        /*$$props*/
        ctx[6].class
      ));
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      if (if_block0)
        if_block0.m(div1, null);
      append(div1, t0);
      append(div1, div0);
      if (default_slot) {
        default_slot.m(div0, null);
      }
      append(div2, t1);
      if (if_block1)
        if_block1.m(div2, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*title*/
        ctx2[1]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*title*/
          2) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_2$d(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div1, t0);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        512)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[9],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[9]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[9],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (
        /*onSaved*/
        ctx2[2] ?? /*$$slots*/
        ctx2[7].actions
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*onSaved, $$slots*/
          132) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$t(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div2, null);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
      if (!current || dirty & /*$$props*/
      64 && div2_class_value !== (div2_class_value = cn(
        "bg-card rounded-lg shadow",
        /*$$props*/
        ctx2[6].class
      ))) {
        attr(div2, "class", div2_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(default_slot, local);
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(default_slot, local);
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if (if_block0)
        if_block0.d();
      if (default_slot)
        default_slot.d(detaching);
      if (if_block1)
        if_block1.d();
    }
  };
}
const paddingX = "px-8 sm:px-6";
function instance$19($$self, $$props, $$invalidate) {
  let { $$slots: slots = {}, $$scope } = $$props;
  const $$slots = compute_slots(slots);
  let { title = "" } = $$props;
  let { onSaved = null } = $$props;
  let { loading = false } = $$props;
  let saved = false;
  async function handleOnSave() {
    if (onSaved) {
      try {
        $$invalidate(3, saved = false);
        $$invalidate(0, loading = true);
        await onSaved();
        $$invalidate(3, saved = true);
        $$invalidate(0, loading = false);
      } finally {
        $$invalidate(0, loading = false);
        $$invalidate(3, saved = false);
      }
    }
  }
  const slugifyTitle = (title2) => title2.toLowerCase().replace(/\s/g, "-");
  $$self.$$set = ($$new_props) => {
    $$invalidate(6, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("title" in $$new_props)
      $$invalidate(1, title = $$new_props.title);
    if ("onSaved" in $$new_props)
      $$invalidate(2, onSaved = $$new_props.onSaved);
    if ("loading" in $$new_props)
      $$invalidate(0, loading = $$new_props.loading);
    if ("$$scope" in $$new_props)
      $$invalidate(9, $$scope = $$new_props.$$scope);
  };
  $$props = exclude_internal_props($$props);
  return [
    loading,
    title,
    onSaved,
    saved,
    handleOnSave,
    slugifyTitle,
    $$props,
    $$slots,
    slots,
    $$scope
  ];
}
class Settings_section extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$19, create_fragment$1b, safe_not_equal, { title: 1, onSaved: 2, loading: 0 });
  }
}
function outboundUrl({
  url,
  source,
  campaign,
  medium,
  params
}) {
  const outboundLink = new URL(url);
  const urlParams = {
    utm_source: source,
    utm_medium: medium,
    utm_campaign: campaign,
    ...params
  };
  Object.keys(urlParams).forEach((key) => {
    if (urlParams[key]) {
      outboundLink.searchParams.append(key, urlParams[key]);
    }
  });
  return outboundLink.toString();
}
let currentNonce = "";
let currentTimestamp = 0;
try {
  const storedNonceValue = window.localStorage.getItem("cpops:storeApiNonce");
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
const wcStoreApiNonceMiddleware = (options, next) => {
  var _a;
  if (isStoreApiRequest(options)) {
    options = appendNonceHeader(options);
    if (Array.isArray((_a = options == null ? void 0 : options.data) == null ? void 0 : _a.requests)) {
      options.data.requests = options.data.requests.map(appendNonceHeader);
    }
  }
  return next(options);
};
const logMiddleware = (options, next) => {
  const start = Date.now();
  const result = next(options);
  result.then(() => {
    console.info(`[api: ${options.method}] ${options.path} ${Date.now() - start}ms`);
  }).catch((e) => {
    console.error(`[api: ${options.method}] ${options.path} ${Date.now() - start}ms`, e);
  });
  return result;
};
wp.apiFetch.use(wcStoreApiNonceMiddleware);
wp.apiFetch.use(logMiddleware);
wp.apiFetch.setNonce = setNonce;
updateNonce(
  window.leatMiddlewareConfig.storeApiNonce,
  window.leatMiddlewareConfig.wcStoreApiNonceTimestamp
);
async function request(method = "GET", path, data, options) {
  return wp.apiFetch({ path, method, data, ...options }).then((data2) => {
    return {
      data: data2,
      error: null
    };
  }).catch((e) => {
    const err = e;
    return {
      data: null,
      error: {
        status: err ? err.data.status : 500,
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
class SettingsAdminApiError extends Error {
  constructor(status, statusText, data) {
    super(`SettingsAdminApiError: ${statusText}`);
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
class SettingsAdminService {
  async saveSettings(settingsStore) {
    const { data, error } = await api.post("/leat/private/settings", {
      settings: Object.entries(get_store_value(settingsStore)).reduce((acc, [key, setting]) => {
        acc[key] = {
          id: setting.id,
          type: setting.type,
          value: setting.value
        };
        return acc;
      }, {})
    });
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getAllSettings() {
    const { data, error } = await api.get("/leat/private/settings");
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSetting({ id }) {
    const { data, error } = await api.get(`/leat/private/settings/?id=${id}`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getEarnRuleById({ id }) {
    const { data, error } = await api.get(`/leat/v1/earn-rules/?id=${id}&status=publish,draft`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getEarnRules() {
    const { data, error } = await api.get("/leat/v1/earn-rules?status=draft,publish");
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async upsertEarnRule(earnRule) {
    const { data, error } = await api.post("/leat/v1/earn-rules", earnRule);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSpendRules() {
    const { data, error } = await api.get("/leat/private/spend-rules?status=draft,publish");
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async upsertSpendRule(spendRule) {
    const { data, error } = await api.post("/leat/private/spend-rules", spendRule);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSpendRuleById({ id }) {
    const { data, error } = await api.get(`/leat/private/spend-rules/?id=${id}&status=publish,draft`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async syncPromotions() {
    const { data, error } = await api.post(`/leat/private/sync-promotions`, {});
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSyncPromotionsInformation() {
    const { data, error } = await api.get(`/leat/private/sync-promotions`, {});
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async syncRewards() {
    const { data, error } = await api.post(`/leat/private/sync-rewards`, {});
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSyncRewardsInformation() {
    const { data, error } = await api.get(`/leat/private/sync-rewards`, {});
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async syncVouchers(id) {
    const { data, error } = await api.post(`/leat/private/sync-vouchers`, {
      id
    });
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getSyncVouchersInformation({ id }) {
    const { data, error } = await api.get(`/leat/private/sync-vouchers?id=${id}`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getWebhooks() {
    const { data, error } = await api.get(`/leat/private/sync-webhooks`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async syncWebhooks() {
    const { data, error } = await api.post(`/leat/private/sync-webhooks`, {});
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getPromotionRules() {
    const { data, error } = await api.get("/leat/v1/promotion-rules?status=draft,publish");
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async getPromotionRuleById({ id }) {
    const { data, error } = await api.get(`/leat/v1/promotion-rules/?id=${id}&status=publish,draft`);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
  async upsertPromotionRule(promotionRule) {
    const { data, error } = await api.post("/leat/v1/promotion-rules", promotionRule);
    if (error ?? !data) {
      if (error) {
        throw new SettingsAdminApiError(error.status, error.statusText, error.data);
      }
      throw new SettingsAdminApiError(500, "No data returned", "No data returned");
    }
    return data;
  }
}
const settingsState = writable();
const QueryKeys = {
  settings: "settings",
  settingById: "settingById",
  earnRules: "earnRules",
  wcProducts: "wcProducts",
  wcCategories: "wcCategories",
  earnRuleById: "earnRuleById",
  spendRules: "spendRules",
  spendRuleById: "spendRuleById",
  promotionRules: "promotionRules",
  promotionRuleById: "promotionRuleById",
  apiKey: "apiKey",
  leatShops: "shops",
  leatRewards: "leatRewards",
  webhooks: "webhooks"
};
const MutationKeys = {
  setApiKey: "setApiKey",
  searchProducts: "searchProducts",
  saveSettings: "saveSettings",
  searchCategories: "searchCategories",
  upsertEarnRule: "upsertEarnRule",
  upsertSpendRule: "upsertSpendRule",
  upsertPromotionRule: "upsertPromotionRule",
  syncWebhooks: "syncWebhooks"
};
function create_if_block_5$4(ctx) {
  let checkcircle;
  let current;
  checkcircle = new CheckCircle({
    props: { class: "h-5 w-5 text-green-400" }
  });
  return {
    c() {
      create_component(checkcircle.$$.fragment);
    },
    m(target, anchor) {
      mount_component(checkcircle, target, anchor);
      current = true;
    },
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
function create_if_block_4$5(ctx) {
  let circlehelp;
  let current;
  circlehelp = new CircleHelp({
    props: { class: "h-5 w-5 text-blue-400" }
  });
  return {
    c() {
      create_component(circlehelp.$$.fragment);
    },
    m(target, anchor) {
      mount_component(circlehelp, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(circlehelp.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(circlehelp.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(circlehelp, detaching);
    }
  };
}
function create_if_block_3$6(ctx) {
  let alertcircle;
  let current;
  alertcircle = new AlertCircle({
    props: { class: "h-5 w-5 text-yellow-400" }
  });
  return {
    c() {
      create_component(alertcircle.$$.fragment);
    },
    m(target, anchor) {
      mount_component(alertcircle, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(alertcircle.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alertcircle.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(alertcircle, detaching);
    }
  };
}
function create_if_block_2$c(ctx) {
  let circlex;
  let current;
  circlex = new CircleX({ props: { class: "h-5 w-5 text-red-400" } });
  return {
    c() {
      create_component(circlex.$$.fragment);
    },
    m(target, anchor) {
      mount_component(circlex, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(circlex.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(circlex.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(circlex, detaching);
    }
  };
}
function create_if_block_1$g(ctx) {
  let p;
  let t;
  let p_class_value;
  return {
    c() {
      p = element("p");
      t = text(
        /*title*/
        ctx[2]
      );
      attr(p, "class", p_class_value = cn(
        "text-sm font-medium text-gray-800",
        /*type*/
        ctx[3] === "error" && "text-red-800",
        /*type*/
        ctx[3] === "success" && "text-green-800",
        /*type*/
        ctx[3] === "warning" && "text-yellow-800",
        /*type*/
        ctx[3] === "info" && "text-blue-800"
      ));
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*title*/
      4)
        set_data(
          t,
          /*title*/
          ctx2[2]
        );
      if (dirty & /*type*/
      8 && p_class_value !== (p_class_value = cn(
        "text-sm font-medium text-gray-800",
        /*type*/
        ctx2[3] === "error" && "text-red-800",
        /*type*/
        ctx2[3] === "success" && "text-green-800",
        /*type*/
        ctx2[3] === "warning" && "text-yellow-800",
        /*type*/
        ctx2[3] === "info" && "text-blue-800"
      ))) {
        attr(p, "class", p_class_value);
      }
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_else_block$d(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[4],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        16)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[4],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[4]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[4],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_if_block$s(ctx) {
  let t;
  return {
    c() {
      t = text(
        /*description*/
        ctx[1]
      );
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*description*/
      2)
        set_data(
          t,
          /*description*/
          ctx2[1]
        );
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$1a(ctx) {
  let div5;
  let div4;
  let div1;
  let div0;
  let current_block_type_index;
  let if_block0;
  let t0;
  let div3;
  let t1;
  let div2;
  let p;
  let current_block_type_index_1;
  let if_block2;
  let div2_class_value;
  let div5_class_value;
  let current;
  const if_block_creators = [create_if_block_2$c, create_if_block_3$6, create_if_block_4$5, create_if_block_5$4];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*type*/
      ctx2[3] === "error"
    )
      return 0;
    if (
      /*type*/
      ctx2[3] === "warning"
    )
      return 1;
    if (
      /*type*/
      ctx2[3] === "info"
    )
      return 2;
    if (
      /*type*/
      ctx2[3] === "success"
    )
      return 3;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  let if_block1 = (
    /*title*/
    ctx[2] && create_if_block_1$g(ctx)
  );
  const if_block_creators_1 = [create_if_block$s, create_else_block$d];
  const if_blocks_1 = [];
  function select_block_type_1(ctx2, dirty) {
    if (
      /*description*/
      ctx2[1]
    )
      return 0;
    return 1;
  }
  current_block_type_index_1 = select_block_type_1(ctx);
  if_block2 = if_blocks_1[current_block_type_index_1] = if_block_creators_1[current_block_type_index_1](ctx);
  return {
    c() {
      div5 = element("div");
      div4 = element("div");
      div1 = element("div");
      div0 = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      div3 = element("div");
      if (if_block1)
        if_block1.c();
      t1 = space();
      div2 = element("div");
      p = element("p");
      if_block2.c();
      attr(div0, "class", "flex-shrink-0");
      attr(div1, "class", "flex");
      attr(div2, "class", div2_class_value = cn(
        "text-sm text-gray-700",
        /*title*/
        ctx[2] && "mt-2",
        /*type*/
        ctx[3] === "error" && "text-red-700",
        /*type*/
        ctx[3] === "success" && "text-green-700",
        /*type*/
        ctx[3] === "warning" && "text-yellow-700",
        /*type*/
        ctx[3] === "info" && "text-blue-700"
      ));
      attr(div3, "class", "ml-3");
      attr(div4, "class", "flex");
      attr(div5, "class", div5_class_value = cn(
        "rounded-md bg-gray-50 p-4",
        /*type*/
        ctx[3] === "error" && "bg-red-50",
        /*type*/
        ctx[3] === "success" && "bg-green-50",
        /*type*/
        ctx[3] === "warning" && "bg-yellow-50",
        /*type*/
        ctx[3] === "info" && "bg-blue-50",
        /*className*/
        ctx[0]
      ));
    },
    m(target, anchor) {
      insert(target, div5, anchor);
      append(div5, div4);
      append(div4, div1);
      append(div1, div0);
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(div0, null);
      }
      append(div4, t0);
      append(div4, div3);
      if (if_block1)
        if_block1.m(div3, null);
      append(div3, t1);
      append(div3, div2);
      append(div2, p);
      if_blocks_1[current_block_type_index_1].m(p, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index !== previous_block_index) {
        if (if_block0) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block0 = if_blocks[current_block_type_index];
          if (!if_block0) {
            if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block0.c();
          }
          transition_in(if_block0, 1);
          if_block0.m(div0, null);
        } else {
          if_block0 = null;
        }
      }
      if (
        /*title*/
        ctx2[2]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block_1$g(ctx2);
          if_block1.c();
          if_block1.m(div3, t1);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
      let previous_block_index_1 = current_block_type_index_1;
      current_block_type_index_1 = select_block_type_1(ctx2);
      if (current_block_type_index_1 === previous_block_index_1) {
        if_blocks_1[current_block_type_index_1].p(ctx2, dirty);
      } else {
        group_outros();
        transition_out(if_blocks_1[previous_block_index_1], 1, 1, () => {
          if_blocks_1[previous_block_index_1] = null;
        });
        check_outros();
        if_block2 = if_blocks_1[current_block_type_index_1];
        if (!if_block2) {
          if_block2 = if_blocks_1[current_block_type_index_1] = if_block_creators_1[current_block_type_index_1](ctx2);
          if_block2.c();
        } else {
          if_block2.p(ctx2, dirty);
        }
        transition_in(if_block2, 1);
        if_block2.m(p, null);
      }
      if (!current || dirty & /*title, type*/
      12 && div2_class_value !== (div2_class_value = cn(
        "text-sm text-gray-700",
        /*title*/
        ctx2[2] && "mt-2",
        /*type*/
        ctx2[3] === "error" && "text-red-700",
        /*type*/
        ctx2[3] === "success" && "text-green-700",
        /*type*/
        ctx2[3] === "warning" && "text-yellow-700",
        /*type*/
        ctx2[3] === "info" && "text-blue-700"
      ))) {
        attr(div2, "class", div2_class_value);
      }
      if (!current || dirty & /*type, className*/
      9 && div5_class_value !== (div5_class_value = cn(
        "rounded-md bg-gray-50 p-4",
        /*type*/
        ctx2[3] === "error" && "bg-red-50",
        /*type*/
        ctx2[3] === "success" && "bg-green-50",
        /*type*/
        ctx2[3] === "warning" && "bg-yellow-50",
        /*type*/
        ctx2[3] === "info" && "bg-blue-50",
        /*className*/
        ctx2[0]
      ))) {
        attr(div5, "class", div5_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(if_block2);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(if_block2);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div5);
      }
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d();
      }
      if (if_block1)
        if_block1.d();
      if_blocks_1[current_block_type_index_1].d();
    }
  };
}
function instance$18($$self, $$props, $$invalidate) {
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { description = void 0 } = $$props;
  let { title = void 0 } = $$props;
  let { type = "info" } = $$props;
  $$self.$$set = ($$props2) => {
    if ("class" in $$props2)
      $$invalidate(0, className = $$props2.class);
    if ("description" in $$props2)
      $$invalidate(1, description = $$props2.description);
    if ("title" in $$props2)
      $$invalidate(2, title = $$props2.title);
    if ("type" in $$props2)
      $$invalidate(3, type = $$props2.type);
    if ("$$scope" in $$props2)
      $$invalidate(4, $$scope = $$props2.$$scope);
  };
  return [className, description, title, type, $$scope, slots];
}
class Alert extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$18, create_fragment$1a, safe_not_equal, {
      class: 0,
      description: 1,
      title: 2,
      type: 3
    });
  }
}
function create_if_block_2$b(ctx) {
  let alert;
  let t0;
  let div2;
  let settingstranslateableinput0;
  let updating_value;
  let t1;
  let settingstranslateableinput1;
  let updating_value_1;
  let t2;
  let settingstranslateableinput2;
  let updating_value_2;
  let t3;
  let div0;
  let settingsswitch0;
  let updating_value_3;
  let t4;
  let settingstranslateableinput3;
  let updating_value_4;
  let t5;
  let settingstranslateableinput4;
  let updating_value_5;
  let t6;
  let settingstranslateableinput5;
  let updating_value_6;
  let t7;
  let settingstranslateableinput6;
  let updating_value_7;
  let t8;
  let div1;
  let settingsswitch1;
  let updating_value_8;
  let t9;
  let settingstranslateableinput7;
  let updating_value_9;
  let t10;
  let settingstranslateableinput8;
  let updating_value_10;
  let t11;
  let settingstranslateableinput9;
  let updating_value_11;
  let t12;
  let settingstranslateableinput10;
  let updating_value_12;
  let t13;
  let settingstranslateableinput11;
  let updating_value_13;
  let t14;
  let settingstranslateableinput12;
  let updating_value_14;
  let t15;
  let settingstranslateableinput13;
  let updating_value_15;
  let t16;
  let settingstranslateableinput14;
  let updating_value_16;
  let t17;
  let settingstranslateableinput15;
  let updating_value_17;
  let t18;
  let settingstranslateableinput16;
  let updating_value_18;
  let current;
  alert = new Alert({
    props: {
      type: "info",
      class: "mb-4 max-w-md",
      title: wp.i18n.__("How to display the dashboard"),
      $$slots: { default: [create_default_slot_1$n] },
      $$scope: { ctx }
    }
  });
  const settingstranslateableinput0_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_myaccount_title
  ];
  function settingstranslateableinput0_value_binding(value) {
    ctx[3](value);
  }
  let settingstranslateableinput0_props = {};
  for (let i = 0; i < settingstranslateableinput0_spread_levels.length; i += 1) {
    settingstranslateableinput0_props = assign(settingstranslateableinput0_props, settingstranslateableinput0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_myaccount_title.value !== void 0
  ) {
    settingstranslateableinput0_props.value = /*$settingsState*/
    ctx[1].dashboard_myaccount_title.value;
  }
  settingstranslateableinput0 = new Settings_translateable_input({ props: settingstranslateableinput0_props });
  binding_callbacks.push(() => bind(settingstranslateableinput0, "value", settingstranslateableinput0_value_binding));
  const settingstranslateableinput1_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].dashboard_title_logged_in
  ];
  function settingstranslateableinput1_value_binding(value) {
    ctx[4](value);
  }
  let settingstranslateableinput1_props = {};
  for (let i = 0; i < settingstranslateableinput1_spread_levels.length; i += 1) {
    settingstranslateableinput1_props = assign(settingstranslateableinput1_props, settingstranslateableinput1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_title_logged_in.value !== void 0
  ) {
    settingstranslateableinput1_props.value = /*$settingsState*/
    ctx[1].dashboard_title_logged_in.value;
  }
  settingstranslateableinput1 = new Settings_translateable_input({ props: settingstranslateableinput1_props });
  binding_callbacks.push(() => bind(settingstranslateableinput1, "value", settingstranslateableinput1_value_binding));
  const settingstranslateableinput2_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_title_logged_out
  ];
  function settingstranslateableinput2_value_binding(value) {
    ctx[5](value);
  }
  let settingstranslateableinput2_props = {};
  for (let i = 0; i < settingstranslateableinput2_spread_levels.length; i += 1) {
    settingstranslateableinput2_props = assign(settingstranslateableinput2_props, settingstranslateableinput2_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_title_logged_out.value !== void 0
  ) {
    settingstranslateableinput2_props.value = /*$settingsState*/
    ctx[1].dashboard_title_logged_out.value;
  }
  settingstranslateableinput2 = new Settings_translateable_input({ props: settingstranslateableinput2_props });
  binding_callbacks.push(() => bind(settingstranslateableinput2, "value", settingstranslateableinput2_value_binding));
  const settingsswitch0_spread_levels = [
    /*$settingsState*/
    ctx[1].dashboard_show_join_program_cta
  ];
  function settingsswitch0_value_binding(value) {
    ctx[6](value);
  }
  let settingsswitch0_props = {};
  for (let i = 0; i < settingsswitch0_spread_levels.length; i += 1) {
    settingsswitch0_props = assign(settingsswitch0_props, settingsswitch0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_show_join_program_cta.value !== void 0
  ) {
    settingsswitch0_props.value = /*$settingsState*/
    ctx[1].dashboard_show_join_program_cta.value;
  }
  settingsswitch0 = new Settings_switch({ props: settingsswitch0_props });
  binding_callbacks.push(() => bind(settingsswitch0, "value", settingsswitch0_value_binding));
  const settingstranslateableinput3_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_join_cta
  ];
  function settingstranslateableinput3_value_binding(value) {
    ctx[7](value);
  }
  let settingstranslateableinput3_props = {};
  for (let i = 0; i < settingstranslateableinput3_spread_levels.length; i += 1) {
    settingstranslateableinput3_props = assign(settingstranslateableinput3_props, settingstranslateableinput3_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_join_cta.value !== void 0
  ) {
    settingstranslateableinput3_props.value = /*$settingsState*/
    ctx[1].dashboard_join_cta.value;
  }
  settingstranslateableinput3 = new Settings_translateable_input({ props: settingstranslateableinput3_props });
  binding_callbacks.push(() => bind(settingstranslateableinput3, "value", settingstranslateableinput3_value_binding));
  const settingstranslateableinput4_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_title_join_program
  ];
  function settingstranslateableinput4_value_binding(value) {
    ctx[8](value);
  }
  let settingstranslateableinput4_props = {};
  for (let i = 0; i < settingstranslateableinput4_spread_levels.length; i += 1) {
    settingstranslateableinput4_props = assign(settingstranslateableinput4_props, settingstranslateableinput4_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_title_join_program.value !== void 0
  ) {
    settingstranslateableinput4_props.value = /*$settingsState*/
    ctx[1].dashboard_title_join_program.value;
  }
  settingstranslateableinput4 = new Settings_translateable_input({ props: settingstranslateableinput4_props });
  binding_callbacks.push(() => bind(settingstranslateableinput4, "value", settingstranslateableinput4_value_binding));
  const settingstranslateableinput5_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_join_program_cta
  ];
  function settingstranslateableinput5_value_binding(value) {
    ctx[9](value);
  }
  let settingstranslateableinput5_props = {};
  for (let i = 0; i < settingstranslateableinput5_spread_levels.length; i += 1) {
    settingstranslateableinput5_props = assign(settingstranslateableinput5_props, settingstranslateableinput5_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_join_program_cta.value !== void 0
  ) {
    settingstranslateableinput5_props.value = /*$settingsState*/
    ctx[1].dashboard_join_program_cta.value;
  }
  settingstranslateableinput5 = new Settings_translateable_input({ props: settingstranslateableinput5_props });
  binding_callbacks.push(() => bind(settingstranslateableinput5, "value", settingstranslateableinput5_value_binding));
  const settingstranslateableinput6_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_login_cta
  ];
  function settingstranslateableinput6_value_binding(value) {
    ctx[10](value);
  }
  let settingstranslateableinput6_props = {};
  for (let i = 0; i < settingstranslateableinput6_spread_levels.length; i += 1) {
    settingstranslateableinput6_props = assign(settingstranslateableinput6_props, settingstranslateableinput6_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_login_cta.value !== void 0
  ) {
    settingstranslateableinput6_props.value = /*$settingsState*/
    ctx[1].dashboard_login_cta.value;
  }
  settingstranslateableinput6 = new Settings_translateable_input({ props: settingstranslateableinput6_props });
  binding_callbacks.push(() => bind(settingstranslateableinput6, "value", settingstranslateableinput6_value_binding));
  const settingsswitch1_spread_levels = [
    /*$settingsState*/
    ctx[1].dashboard_show_tiers
  ];
  function settingsswitch1_value_binding(value) {
    ctx[11](value);
  }
  let settingsswitch1_props = {};
  for (let i = 0; i < settingsswitch1_spread_levels.length; i += 1) {
    settingsswitch1_props = assign(settingsswitch1_props, settingsswitch1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_show_tiers.value !== void 0
  ) {
    settingsswitch1_props.value = /*$settingsState*/
    ctx[1].dashboard_show_tiers.value;
  }
  settingsswitch1 = new Settings_switch({ props: settingsswitch1_props });
  binding_callbacks.push(() => bind(settingsswitch1, "value", settingsswitch1_value_binding));
  const settingstranslateableinput7_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_tiers
  ];
  function settingstranslateableinput7_value_binding(value) {
    ctx[12](value);
  }
  let settingstranslateableinput7_props = {};
  for (let i = 0; i < settingstranslateableinput7_spread_levels.length; i += 1) {
    settingstranslateableinput7_props = assign(settingstranslateableinput7_props, settingstranslateableinput7_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_tiers.value !== void 0
  ) {
    settingstranslateableinput7_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_tiers.value;
  }
  settingstranslateableinput7 = new Settings_translateable_input({ props: settingstranslateableinput7_props });
  binding_callbacks.push(() => bind(settingstranslateableinput7, "value", settingstranslateableinput7_value_binding));
  const settingstranslateableinput8_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_coupons
  ];
  function settingstranslateableinput8_value_binding(value) {
    ctx[13](value);
  }
  let settingstranslateableinput8_props = {};
  for (let i = 0; i < settingstranslateableinput8_spread_levels.length; i += 1) {
    settingstranslateableinput8_props = assign(settingstranslateableinput8_props, settingstranslateableinput8_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_coupons.value !== void 0
  ) {
    settingstranslateableinput8_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_coupons.value;
  }
  settingstranslateableinput8 = new Settings_translateable_input({ props: settingstranslateableinput8_props });
  binding_callbacks.push(() => bind(settingstranslateableinput8, "value", settingstranslateableinput8_value_binding));
  const settingstranslateableinput9_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_coupons_empty_state
  ];
  function settingstranslateableinput9_value_binding(value) {
    ctx[14](value);
  }
  let settingstranslateableinput9_props = {};
  for (let i = 0; i < settingstranslateableinput9_spread_levels.length; i += 1) {
    settingstranslateableinput9_props = assign(settingstranslateableinput9_props, settingstranslateableinput9_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_coupons_empty_state.value !== void 0
  ) {
    settingstranslateableinput9_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_coupons_empty_state.value;
  }
  settingstranslateableinput9 = new Settings_translateable_input({ props: settingstranslateableinput9_props });
  binding_callbacks.push(() => bind(settingstranslateableinput9, "value", settingstranslateableinput9_value_binding));
  const settingstranslateableinput10_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_coupons_loading_state
  ];
  function settingstranslateableinput10_value_binding(value) {
    ctx[15](value);
  }
  let settingstranslateableinput10_props = {};
  for (let i = 0; i < settingstranslateableinput10_spread_levels.length; i += 1) {
    settingstranslateableinput10_props = assign(settingstranslateableinput10_props, settingstranslateableinput10_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_coupons_loading_state.value !== void 0
  ) {
    settingstranslateableinput10_props.value = /*$settingsState*/
    ctx[1].dashboard_coupons_loading_state.value;
  }
  settingstranslateableinput10 = new Settings_translateable_input({
    props: settingstranslateableinput10_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput10, "value", settingstranslateableinput10_value_binding));
  const settingstranslateableinput11_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_earn
  ];
  function settingstranslateableinput11_value_binding(value) {
    ctx[16](value);
  }
  let settingstranslateableinput11_props = {};
  for (let i = 0; i < settingstranslateableinput11_spread_levels.length; i += 1) {
    settingstranslateableinput11_props = assign(settingstranslateableinput11_props, settingstranslateableinput11_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_earn.value !== void 0
  ) {
    settingstranslateableinput11_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_earn.value;
  }
  settingstranslateableinput11 = new Settings_translateable_input({
    props: settingstranslateableinput11_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput11, "value", settingstranslateableinput11_value_binding));
  const settingstranslateableinput12_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_rewards
  ];
  function settingstranslateableinput12_value_binding(value) {
    ctx[17](value);
  }
  let settingstranslateableinput12_props = {};
  for (let i = 0; i < settingstranslateableinput12_spread_levels.length; i += 1) {
    settingstranslateableinput12_props = assign(settingstranslateableinput12_props, settingstranslateableinput12_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_rewards.value !== void 0
  ) {
    settingstranslateableinput12_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_rewards.value;
  }
  settingstranslateableinput12 = new Settings_translateable_input({
    props: settingstranslateableinput12_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput12, "value", settingstranslateableinput12_value_binding));
  const settingstranslateableinput13_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_nav_activity
  ];
  function settingstranslateableinput13_value_binding(value) {
    ctx[18](value);
  }
  let settingstranslateableinput13_props = {};
  for (let i = 0; i < settingstranslateableinput13_spread_levels.length; i += 1) {
    settingstranslateableinput13_props = assign(settingstranslateableinput13_props, settingstranslateableinput13_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_nav_activity.value !== void 0
  ) {
    settingstranslateableinput13_props.value = /*$settingsState*/
    ctx[1].dashboard_nav_activity.value;
  }
  settingstranslateableinput13 = new Settings_translateable_input({
    props: settingstranslateableinput13_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput13, "value", settingstranslateableinput13_value_binding));
  const settingstranslateableinput14_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_earn_cta
  ];
  function settingstranslateableinput14_value_binding(value) {
    ctx[19](value);
  }
  let settingstranslateableinput14_props = {};
  for (let i = 0; i < settingstranslateableinput14_spread_levels.length; i += 1) {
    settingstranslateableinput14_props = assign(settingstranslateableinput14_props, settingstranslateableinput14_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_earn_cta.value !== void 0
  ) {
    settingstranslateableinput14_props.value = /*$settingsState*/
    ctx[1].dashboard_earn_cta.value;
  }
  settingstranslateableinput14 = new Settings_translateable_input({
    props: settingstranslateableinput14_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput14, "value", settingstranslateableinput14_value_binding));
  const settingstranslateableinput15_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_coupon_cta
  ];
  function settingstranslateableinput15_value_binding(value) {
    ctx[20](value);
  }
  let settingstranslateableinput15_props = {};
  for (let i = 0; i < settingstranslateableinput15_spread_levels.length; i += 1) {
    settingstranslateableinput15_props = assign(settingstranslateableinput15_props, settingstranslateableinput15_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_coupon_cta.value !== void 0
  ) {
    settingstranslateableinput15_props.value = /*$settingsState*/
    ctx[1].dashboard_coupon_cta.value;
  }
  settingstranslateableinput15 = new Settings_translateable_input({
    props: settingstranslateableinput15_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput15, "value", settingstranslateableinput15_value_binding));
  const settingstranslateableinput16_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].dashboard_spend_cta
  ];
  function settingstranslateableinput16_value_binding(value) {
    ctx[21](value);
  }
  let settingstranslateableinput16_props = {};
  for (let i = 0; i < settingstranslateableinput16_spread_levels.length; i += 1) {
    settingstranslateableinput16_props = assign(settingstranslateableinput16_props, settingstranslateableinput16_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].dashboard_spend_cta.value !== void 0
  ) {
    settingstranslateableinput16_props.value = /*$settingsState*/
    ctx[1].dashboard_spend_cta.value;
  }
  settingstranslateableinput16 = new Settings_translateable_input({
    props: settingstranslateableinput16_props
  });
  binding_callbacks.push(() => bind(settingstranslateableinput16, "value", settingstranslateableinput16_value_binding));
  return {
    c() {
      create_component(alert.$$.fragment);
      t0 = space();
      div2 = element("div");
      create_component(settingstranslateableinput0.$$.fragment);
      t1 = space();
      create_component(settingstranslateableinput1.$$.fragment);
      t2 = space();
      create_component(settingstranslateableinput2.$$.fragment);
      t3 = space();
      div0 = element("div");
      create_component(settingsswitch0.$$.fragment);
      t4 = space();
      create_component(settingstranslateableinput3.$$.fragment);
      t5 = space();
      create_component(settingstranslateableinput4.$$.fragment);
      t6 = space();
      create_component(settingstranslateableinput5.$$.fragment);
      t7 = space();
      create_component(settingstranslateableinput6.$$.fragment);
      t8 = space();
      div1 = element("div");
      create_component(settingsswitch1.$$.fragment);
      t9 = space();
      create_component(settingstranslateableinput7.$$.fragment);
      t10 = space();
      create_component(settingstranslateableinput8.$$.fragment);
      t11 = space();
      create_component(settingstranslateableinput9.$$.fragment);
      t12 = space();
      create_component(settingstranslateableinput10.$$.fragment);
      t13 = space();
      create_component(settingstranslateableinput11.$$.fragment);
      t14 = space();
      create_component(settingstranslateableinput12.$$.fragment);
      t15 = space();
      create_component(settingstranslateableinput13.$$.fragment);
      t16 = space();
      create_component(settingstranslateableinput14.$$.fragment);
      t17 = space();
      create_component(settingstranslateableinput15.$$.fragment);
      t18 = space();
      create_component(settingstranslateableinput16.$$.fragment);
      attr(div0, "class", "py-4");
      attr(div1, "class", "py-4");
      attr(div2, "class", "divide-border w-full max-w-md divide-y");
    },
    m(target, anchor) {
      mount_component(alert, target, anchor);
      insert(target, t0, anchor);
      insert(target, div2, anchor);
      mount_component(settingstranslateableinput0, div2, null);
      append(div2, t1);
      mount_component(settingstranslateableinput1, div2, null);
      append(div2, t2);
      mount_component(settingstranslateableinput2, div2, null);
      append(div2, t3);
      append(div2, div0);
      mount_component(settingsswitch0, div0, null);
      append(div2, t4);
      mount_component(settingstranslateableinput3, div2, null);
      append(div2, t5);
      mount_component(settingstranslateableinput4, div2, null);
      append(div2, t6);
      mount_component(settingstranslateableinput5, div2, null);
      append(div2, t7);
      mount_component(settingstranslateableinput6, div2, null);
      append(div2, t8);
      append(div2, div1);
      mount_component(settingsswitch1, div1, null);
      append(div2, t9);
      mount_component(settingstranslateableinput7, div2, null);
      append(div2, t10);
      mount_component(settingstranslateableinput8, div2, null);
      append(div2, t11);
      mount_component(settingstranslateableinput9, div2, null);
      append(div2, t12);
      mount_component(settingstranslateableinput10, div2, null);
      append(div2, t13);
      mount_component(settingstranslateableinput11, div2, null);
      append(div2, t14);
      mount_component(settingstranslateableinput12, div2, null);
      append(div2, t15);
      mount_component(settingstranslateableinput13, div2, null);
      append(div2, t16);
      mount_component(settingstranslateableinput14, div2, null);
      append(div2, t17);
      mount_component(settingstranslateableinput15, div2, null);
      append(div2, t18);
      mount_component(settingstranslateableinput16, div2, null);
      current = true;
    },
    p(ctx2, dirty) {
      const alert_changes = {};
      if (dirty & /*$$scope*/
      8388608) {
        alert_changes.$$scope = { dirty, ctx: ctx2 };
      }
      alert.$set(alert_changes);
      const settingstranslateableinput0_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput0_spread_levels, [
        settingstranslateableinput0_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_myaccount_title
        )
      ]) : {};
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingstranslateableinput0_changes.value = /*$settingsState*/
        ctx2[1].dashboard_myaccount_title.value;
        add_flush_callback(() => updating_value = false);
      }
      settingstranslateableinput0.$set(settingstranslateableinput0_changes);
      const settingstranslateableinput1_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput1_spread_levels, [
        settingstranslateableinput1_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_title_logged_in
        )
      ]) : {};
      if (!updating_value_1 && dirty & /*$settingsState*/
      2) {
        updating_value_1 = true;
        settingstranslateableinput1_changes.value = /*$settingsState*/
        ctx2[1].dashboard_title_logged_in.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingstranslateableinput1.$set(settingstranslateableinput1_changes);
      const settingstranslateableinput2_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput2_spread_levels, [
        settingstranslateableinput2_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_title_logged_out
        )
      ]) : {};
      if (!updating_value_2 && dirty & /*$settingsState*/
      2) {
        updating_value_2 = true;
        settingstranslateableinput2_changes.value = /*$settingsState*/
        ctx2[1].dashboard_title_logged_out.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingstranslateableinput2.$set(settingstranslateableinput2_changes);
      const settingsswitch0_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch0_spread_levels, [
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_show_join_program_cta
        )
      ]) : {};
      if (!updating_value_3 && dirty & /*$settingsState*/
      2) {
        updating_value_3 = true;
        settingsswitch0_changes.value = /*$settingsState*/
        ctx2[1].dashboard_show_join_program_cta.value;
        add_flush_callback(() => updating_value_3 = false);
      }
      settingsswitch0.$set(settingsswitch0_changes);
      const settingstranslateableinput3_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput3_spread_levels, [
        settingstranslateableinput3_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_join_cta
        )
      ]) : {};
      if (!updating_value_4 && dirty & /*$settingsState*/
      2) {
        updating_value_4 = true;
        settingstranslateableinput3_changes.value = /*$settingsState*/
        ctx2[1].dashboard_join_cta.value;
        add_flush_callback(() => updating_value_4 = false);
      }
      settingstranslateableinput3.$set(settingstranslateableinput3_changes);
      const settingstranslateableinput4_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput4_spread_levels, [
        settingstranslateableinput4_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_title_join_program
        )
      ]) : {};
      if (!updating_value_5 && dirty & /*$settingsState*/
      2) {
        updating_value_5 = true;
        settingstranslateableinput4_changes.value = /*$settingsState*/
        ctx2[1].dashboard_title_join_program.value;
        add_flush_callback(() => updating_value_5 = false);
      }
      settingstranslateableinput4.$set(settingstranslateableinput4_changes);
      const settingstranslateableinput5_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput5_spread_levels, [
        settingstranslateableinput5_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_join_program_cta
        )
      ]) : {};
      if (!updating_value_6 && dirty & /*$settingsState*/
      2) {
        updating_value_6 = true;
        settingstranslateableinput5_changes.value = /*$settingsState*/
        ctx2[1].dashboard_join_program_cta.value;
        add_flush_callback(() => updating_value_6 = false);
      }
      settingstranslateableinput5.$set(settingstranslateableinput5_changes);
      const settingstranslateableinput6_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput6_spread_levels, [
        settingstranslateableinput6_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_login_cta
        )
      ]) : {};
      if (!updating_value_7 && dirty & /*$settingsState*/
      2) {
        updating_value_7 = true;
        settingstranslateableinput6_changes.value = /*$settingsState*/
        ctx2[1].dashboard_login_cta.value;
        add_flush_callback(() => updating_value_7 = false);
      }
      settingstranslateableinput6.$set(settingstranslateableinput6_changes);
      const settingsswitch1_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch1_spread_levels, [get_spread_object(
        /*$settingsState*/
        ctx2[1].dashboard_show_tiers
      )]) : {};
      if (!updating_value_8 && dirty & /*$settingsState*/
      2) {
        updating_value_8 = true;
        settingsswitch1_changes.value = /*$settingsState*/
        ctx2[1].dashboard_show_tiers.value;
        add_flush_callback(() => updating_value_8 = false);
      }
      settingsswitch1.$set(settingsswitch1_changes);
      const settingstranslateableinput7_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput7_spread_levels, [
        settingstranslateableinput7_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_tiers
        )
      ]) : {};
      if (!updating_value_9 && dirty & /*$settingsState*/
      2) {
        updating_value_9 = true;
        settingstranslateableinput7_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_tiers.value;
        add_flush_callback(() => updating_value_9 = false);
      }
      settingstranslateableinput7.$set(settingstranslateableinput7_changes);
      const settingstranslateableinput8_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput8_spread_levels, [
        settingstranslateableinput8_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_coupons
        )
      ]) : {};
      if (!updating_value_10 && dirty & /*$settingsState*/
      2) {
        updating_value_10 = true;
        settingstranslateableinput8_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_coupons.value;
        add_flush_callback(() => updating_value_10 = false);
      }
      settingstranslateableinput8.$set(settingstranslateableinput8_changes);
      const settingstranslateableinput9_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput9_spread_levels, [
        settingstranslateableinput9_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_coupons_empty_state
        )
      ]) : {};
      if (!updating_value_11 && dirty & /*$settingsState*/
      2) {
        updating_value_11 = true;
        settingstranslateableinput9_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_coupons_empty_state.value;
        add_flush_callback(() => updating_value_11 = false);
      }
      settingstranslateableinput9.$set(settingstranslateableinput9_changes);
      const settingstranslateableinput10_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput10_spread_levels, [
        settingstranslateableinput10_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_coupons_loading_state
        )
      ]) : {};
      if (!updating_value_12 && dirty & /*$settingsState*/
      2) {
        updating_value_12 = true;
        settingstranslateableinput10_changes.value = /*$settingsState*/
        ctx2[1].dashboard_coupons_loading_state.value;
        add_flush_callback(() => updating_value_12 = false);
      }
      settingstranslateableinput10.$set(settingstranslateableinput10_changes);
      const settingstranslateableinput11_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput11_spread_levels, [
        settingstranslateableinput11_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_earn
        )
      ]) : {};
      if (!updating_value_13 && dirty & /*$settingsState*/
      2) {
        updating_value_13 = true;
        settingstranslateableinput11_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_earn.value;
        add_flush_callback(() => updating_value_13 = false);
      }
      settingstranslateableinput11.$set(settingstranslateableinput11_changes);
      const settingstranslateableinput12_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput12_spread_levels, [
        settingstranslateableinput12_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_rewards
        )
      ]) : {};
      if (!updating_value_14 && dirty & /*$settingsState*/
      2) {
        updating_value_14 = true;
        settingstranslateableinput12_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_rewards.value;
        add_flush_callback(() => updating_value_14 = false);
      }
      settingstranslateableinput12.$set(settingstranslateableinput12_changes);
      const settingstranslateableinput13_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput13_spread_levels, [
        settingstranslateableinput13_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_nav_activity
        )
      ]) : {};
      if (!updating_value_15 && dirty & /*$settingsState*/
      2) {
        updating_value_15 = true;
        settingstranslateableinput13_changes.value = /*$settingsState*/
        ctx2[1].dashboard_nav_activity.value;
        add_flush_callback(() => updating_value_15 = false);
      }
      settingstranslateableinput13.$set(settingstranslateableinput13_changes);
      const settingstranslateableinput14_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput14_spread_levels, [
        settingstranslateableinput14_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_earn_cta
        )
      ]) : {};
      if (!updating_value_16 && dirty & /*$settingsState*/
      2) {
        updating_value_16 = true;
        settingstranslateableinput14_changes.value = /*$settingsState*/
        ctx2[1].dashboard_earn_cta.value;
        add_flush_callback(() => updating_value_16 = false);
      }
      settingstranslateableinput14.$set(settingstranslateableinput14_changes);
      const settingstranslateableinput15_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput15_spread_levels, [
        settingstranslateableinput15_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_coupon_cta
        )
      ]) : {};
      if (!updating_value_17 && dirty & /*$settingsState*/
      2) {
        updating_value_17 = true;
        settingstranslateableinput15_changes.value = /*$settingsState*/
        ctx2[1].dashboard_coupon_cta.value;
        add_flush_callback(() => updating_value_17 = false);
      }
      settingstranslateableinput15.$set(settingstranslateableinput15_changes);
      const settingstranslateableinput16_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput16_spread_levels, [
        settingstranslateableinput16_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].dashboard_spend_cta
        )
      ]) : {};
      if (!updating_value_18 && dirty & /*$settingsState*/
      2) {
        updating_value_18 = true;
        settingstranslateableinput16_changes.value = /*$settingsState*/
        ctx2[1].dashboard_spend_cta.value;
        add_flush_callback(() => updating_value_18 = false);
      }
      settingstranslateableinput16.$set(settingstranslateableinput16_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      transition_in(settingstranslateableinput0.$$.fragment, local);
      transition_in(settingstranslateableinput1.$$.fragment, local);
      transition_in(settingstranslateableinput2.$$.fragment, local);
      transition_in(settingsswitch0.$$.fragment, local);
      transition_in(settingstranslateableinput3.$$.fragment, local);
      transition_in(settingstranslateableinput4.$$.fragment, local);
      transition_in(settingstranslateableinput5.$$.fragment, local);
      transition_in(settingstranslateableinput6.$$.fragment, local);
      transition_in(settingsswitch1.$$.fragment, local);
      transition_in(settingstranslateableinput7.$$.fragment, local);
      transition_in(settingstranslateableinput8.$$.fragment, local);
      transition_in(settingstranslateableinput9.$$.fragment, local);
      transition_in(settingstranslateableinput10.$$.fragment, local);
      transition_in(settingstranslateableinput11.$$.fragment, local);
      transition_in(settingstranslateableinput12.$$.fragment, local);
      transition_in(settingstranslateableinput13.$$.fragment, local);
      transition_in(settingstranslateableinput14.$$.fragment, local);
      transition_in(settingstranslateableinput15.$$.fragment, local);
      transition_in(settingstranslateableinput16.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      transition_out(settingstranslateableinput0.$$.fragment, local);
      transition_out(settingstranslateableinput1.$$.fragment, local);
      transition_out(settingstranslateableinput2.$$.fragment, local);
      transition_out(settingsswitch0.$$.fragment, local);
      transition_out(settingstranslateableinput3.$$.fragment, local);
      transition_out(settingstranslateableinput4.$$.fragment, local);
      transition_out(settingstranslateableinput5.$$.fragment, local);
      transition_out(settingstranslateableinput6.$$.fragment, local);
      transition_out(settingsswitch1.$$.fragment, local);
      transition_out(settingstranslateableinput7.$$.fragment, local);
      transition_out(settingstranslateableinput8.$$.fragment, local);
      transition_out(settingstranslateableinput9.$$.fragment, local);
      transition_out(settingstranslateableinput10.$$.fragment, local);
      transition_out(settingstranslateableinput11.$$.fragment, local);
      transition_out(settingstranslateableinput12.$$.fragment, local);
      transition_out(settingstranslateableinput13.$$.fragment, local);
      transition_out(settingstranslateableinput14.$$.fragment, local);
      transition_out(settingstranslateableinput15.$$.fragment, local);
      transition_out(settingstranslateableinput16.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(div2);
      }
      destroy_component(alert, detaching);
      destroy_component(settingstranslateableinput0);
      destroy_component(settingstranslateableinput1);
      destroy_component(settingstranslateableinput2);
      destroy_component(settingsswitch0);
      destroy_component(settingstranslateableinput3);
      destroy_component(settingstranslateableinput4);
      destroy_component(settingstranslateableinput5);
      destroy_component(settingstranslateableinput6);
      destroy_component(settingsswitch1);
      destroy_component(settingstranslateableinput7);
      destroy_component(settingstranslateableinput8);
      destroy_component(settingstranslateableinput9);
      destroy_component(settingstranslateableinput10);
      destroy_component(settingstranslateableinput11);
      destroy_component(settingstranslateableinput12);
      destroy_component(settingstranslateableinput13);
      destroy_component(settingstranslateableinput14);
      destroy_component(settingstranslateableinput15);
      destroy_component(settingstranslateableinput16);
    }
  };
}
function create_if_block_1$f(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block$r(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Loading settings")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_1$n(ctx) {
  let t0_value = wp.i18n.__("To display the customer dashboard on any page, use the following WordPress shortcode:") + "";
  let t0;
  let t1;
  let code;
  return {
    c() {
      t0 = text(t0_value);
      t1 = space();
      code = element("code");
      code.textContent = "[leat_dashboard]";
      attr(code, "class", "bg-muted relative rounded px-[0.3rem] py-[0.2rem] font-mono text-sm font-normal");
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, code, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(code);
      }
    }
  };
}
function create_default_slot$D(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$r, create_if_block_1$f, create_if_block_2$b];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isLoading
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 1;
    if (
      /*$query*/
      ctx2[0].isSuccess && /*$settingsState*/
      ctx2[1]
    )
      return 2;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
function create_fragment$19(ctx) {
  let settingssection;
  let current;
  settingssection = new Settings_section({
    props: {
      title: wp.i18n.__("Dashboard settings"),
      $$slots: { default: [create_default_slot$D] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(settingssection.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingssection, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingssection_changes = {};
      if (dirty & /*$$scope, $query, $settingsState*/
      8388611) {
        settingssection_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection.$set(settingssection_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssection.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssection.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingssection, detaching);
    }
  };
}
function instance$17($$self, $$props, $$invalidate) {
  let $query;
  let $settingsState;
  component_subscribe($$self, settingsState, ($$value) => $$invalidate(1, $settingsState = $$value));
  const service2 = new SettingsAdminService();
  const query = createQuery({
    queryKey: [QueryKeys.settings],
    retry: false,
    queryFn: async () => await service2.getAllSettings(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  function settingstranslateableinput0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_myaccount_title.value, value)) {
      $settingsState.dashboard_myaccount_title.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_title_logged_in.value, value)) {
      $settingsState.dashboard_title_logged_in.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput2_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_title_logged_out.value, value)) {
      $settingsState.dashboard_title_logged_out.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_show_join_program_cta.value, value)) {
      $settingsState.dashboard_show_join_program_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput3_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_join_cta.value, value)) {
      $settingsState.dashboard_join_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput4_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_title_join_program.value, value)) {
      $settingsState.dashboard_title_join_program.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput5_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_join_program_cta.value, value)) {
      $settingsState.dashboard_join_program_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput6_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_login_cta.value, value)) {
      $settingsState.dashboard_login_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_show_tiers.value, value)) {
      $settingsState.dashboard_show_tiers.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput7_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_tiers.value, value)) {
      $settingsState.dashboard_nav_tiers.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput8_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_coupons.value, value)) {
      $settingsState.dashboard_nav_coupons.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput9_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_coupons_empty_state.value, value)) {
      $settingsState.dashboard_nav_coupons_empty_state.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput10_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_coupons_loading_state.value, value)) {
      $settingsState.dashboard_coupons_loading_state.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput11_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_earn.value, value)) {
      $settingsState.dashboard_nav_earn.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput12_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_rewards.value, value)) {
      $settingsState.dashboard_nav_rewards.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput13_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_nav_activity.value, value)) {
      $settingsState.dashboard_nav_activity.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput14_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_earn_cta.value, value)) {
      $settingsState.dashboard_earn_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput15_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_coupon_cta.value, value)) {
      $settingsState.dashboard_coupon_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput16_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.dashboard_spend_cta.value, value)) {
      $settingsState.dashboard_spend_cta.value = value;
      settingsState.set($settingsState);
    }
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    1) {
      if ($query.data && $query.isSuccess) {
        settingsState.set($query.data);
      }
    }
  };
  return [
    $query,
    $settingsState,
    query,
    settingstranslateableinput0_value_binding,
    settingstranslateableinput1_value_binding,
    settingstranslateableinput2_value_binding,
    settingsswitch0_value_binding,
    settingstranslateableinput3_value_binding,
    settingstranslateableinput4_value_binding,
    settingstranslateableinput5_value_binding,
    settingstranslateableinput6_value_binding,
    settingsswitch1_value_binding,
    settingstranslateableinput7_value_binding,
    settingstranslateableinput8_value_binding,
    settingstranslateableinput9_value_binding,
    settingstranslateableinput10_value_binding,
    settingstranslateableinput11_value_binding,
    settingstranslateableinput12_value_binding,
    settingstranslateableinput13_value_binding,
    settingstranslateableinput14_value_binding,
    settingstranslateableinput15_value_binding,
    settingstranslateableinput16_value_binding
  ];
}
class Settings_section_dashboard extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$17, create_fragment$19, safe_not_equal, {});
  }
}
const service$2 = new SettingsAdminService();
function saveSettingsMutationConfig(queryClient, mutationOpts = {}, opts = {}) {
  return {
    mutationKey: [MutationKeys.saveSettings],
    mutationFn: (params) => service$2.saveSettings(params),
    retry: true,
    onMutate: () => {
      if (opts.onMutateCb) {
        opts.onMutateCb();
      }
    },
    onSuccess: async (newSettings) => {
      await queryClient.invalidateQueries({ queryKey: [QueryKeys.leatShops] });
      if (opts.onSuccessCb) {
        opts.onSuccessCb(newSettings);
      }
    },
    ...mutationOpts
  };
}
function upsertEarnRuleMutationConfig(queryClient, mutationOpts = {}, opts = {}) {
  return {
    mutationKey: [MutationKeys.upsertEarnRule],
    mutationFn: async (params) => {
      const data = await service$2.upsertEarnRule(params);
      return data;
    },
    retry: true,
    onMutate: async (earnRule) => {
      await queryClient.refetchQueries({ queryKey: [QueryKeys.earnRules] });
      if (opts.onMutateCb) {
        opts.onMutateCb(earnRule);
      }
    },
    onSuccess: async (newRule) => {
      if (opts.onSuccessCb) {
        opts.onSuccessCb(newRule);
      }
    },
    ...mutationOpts
  };
}
function upsertSpendRuleMutationConfig(queryClient, mutationOpts = {}, opts = {}) {
  return {
    mutationKey: [MutationKeys.upsertSpendRule],
    mutationFn: async (params) => {
      const data = await service$2.upsertSpendRule(params);
      return data;
    },
    retry: true,
    onMutate: async (earnRule) => {
      await queryClient.refetchQueries({ queryKey: [QueryKeys.earnRules] });
      if (opts.onMutateCb) {
        opts.onMutateCb(earnRule);
      }
    },
    onSuccess: (newRule) => {
      if (opts.onSuccessCb) {
        opts.onSuccessCb(newRule);
      }
    },
    ...mutationOpts
  };
}
function upsertPromotionRuleMutationConfig(queryClient, mutationOpts = {}, opts = {}) {
  return {
    mutationKey: [MutationKeys.upsertPromotionRule],
    mutationFn: async (params) => {
      const data = await service$2.upsertPromotionRule(params);
      return data;
    },
    onMutate: async (promotionRule) => {
      await queryClient.refetchQueries({ queryKey: [QueryKeys.promotionRules] });
      if (opts.onMutateCb) {
        opts.onMutateCb(promotionRule);
      }
    },
    onSuccess: (newRule) => {
      if (opts.onSuccessCb) {
        opts.onSuccessCb(newRule);
      }
    },
    ...mutationOpts
  };
}
function create_fragment$18(ctx) {
  let form;
  let div;
  let settingssectiondashboard;
  let t;
  let settingsformactions;
  let current;
  let mounted;
  let dispose;
  settingssectiondashboard = new Settings_section_dashboard({});
  settingsformactions = new Settings_form_actions({
    props: {
      saving: (
        /*$saveSettingsMutation*/
        ctx[0].isPending
      )
    }
  });
  return {
    c() {
      form = element("form");
      div = element("div");
      create_component(settingssectiondashboard.$$.fragment);
      t = space();
      create_component(settingsformactions.$$.fragment);
      attr(div, "class", "grid grid-cols-1 gap-3");
      attr(form, "class", "relative min-h-[calc(100vh-var(--header-height))] pb-24");
      attr(form, "method", "POST");
    },
    m(target, anchor) {
      insert(target, form, anchor);
      append(form, div);
      mount_component(settingssectiondashboard, div, null);
      append(div, t);
      mount_component(settingsformactions, div, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleSubmit*/
          ctx[2]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      const settingsformactions_changes = {};
      if (dirty & /*$saveSettingsMutation*/
      1)
        settingsformactions_changes.saving = /*$saveSettingsMutation*/
        ctx2[0].isPending;
      settingsformactions.$set(settingsformactions_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssectiondashboard.$$.fragment, local);
      transition_in(settingsformactions.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssectiondashboard.$$.fragment, local);
      transition_out(settingsformactions.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(form);
      }
      destroy_component(settingssectiondashboard);
      destroy_component(settingsformactions);
      mounted = false;
      dispose();
    }
  };
}
function instance$16($$self, $$props, $$invalidate) {
  const omit_props_names = [];
  compute_rest_props($$props, omit_props_names);
  let $saveSettingsMutation;
  const client = useQueryClient();
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(0, $saveSettingsMutation = value));
  function handleSubmit(e) {
    e.preventDefault();
    $saveSettingsMutation.mutateAsync(settingsState);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, compute_rest_props($$props, omit_props_names));
  };
  return [$saveSettingsMutation, saveSettingsMutation, handleSubmit];
}
class Page_dashboard_settings extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$16, create_fragment$18, safe_not_equal, {});
  }
}
function create_if_block_1$e(ctx) {
  let minus;
  let current;
  minus = new Minus({ props: { class: "h-3.5 w-3.5" } });
  return {
    c() {
      create_component(minus.$$.fragment);
    },
    m(target, anchor) {
      mount_component(minus, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(minus.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(minus.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(minus, detaching);
    }
  };
}
function create_if_block$q(ctx) {
  let check;
  let current;
  check = new Check({ props: { class: "h-3.5 w-3.5" } });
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
function create_default_slot_1$m(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$q, create_if_block_1$e];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*isChecked*/
      ctx2[5]
    )
      return 0;
    if (
      /*isIndeterminate*/
      ctx2[6]
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index !== previous_block_index) {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
function create_default_slot$C(ctx) {
  let checkboxprimitive_indicator;
  let current;
  checkboxprimitive_indicator = new Checkbox_indicator({
    props: {
      class: cn("flex h-4 w-4 items-center justify-center text-current"),
      $$slots: {
        default: [
          create_default_slot_1$m,
          ({ isChecked, isIndeterminate }) => ({ 5: isChecked, 6: isIndeterminate }),
          ({ isChecked, isIndeterminate }) => (isChecked ? 32 : 0) | (isIndeterminate ? 64 : 0)
        ]
      },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(checkboxprimitive_indicator.$$.fragment);
    },
    m(target, anchor) {
      mount_component(checkboxprimitive_indicator, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const checkboxprimitive_indicator_changes = {};
      if (dirty & /*$$scope, isChecked, isIndeterminate*/
      224) {
        checkboxprimitive_indicator_changes.$$scope = { dirty, ctx: ctx2 };
      }
      checkboxprimitive_indicator.$set(checkboxprimitive_indicator_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(checkboxprimitive_indicator.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(checkboxprimitive_indicator.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(checkboxprimitive_indicator, detaching);
    }
  };
}
function create_fragment$17(ctx) {
  let checkboxprimitive_root;
  let updating_checked;
  let current;
  const checkboxprimitive_root_spread_levels = [
    {
      class: cn(
        "border-primary ring-offset-background focus-visible:ring-ring data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground peer box-content h-4 w-4 shrink-0 rounded-sm border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[disabled=true]:cursor-not-allowed data-[disabled=true]:opacity-50",
        /*className*/
        ctx[1]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  function checkboxprimitive_root_checked_binding(value) {
    ctx[3](value);
  }
  let checkboxprimitive_root_props = {
    $$slots: { default: [create_default_slot$C] },
    $$scope: { ctx }
  };
  for (let i = 0; i < checkboxprimitive_root_spread_levels.length; i += 1) {
    checkboxprimitive_root_props = assign(checkboxprimitive_root_props, checkboxprimitive_root_spread_levels[i]);
  }
  if (
    /*checked*/
    ctx[0] !== void 0
  ) {
    checkboxprimitive_root_props.checked = /*checked*/
    ctx[0];
  }
  checkboxprimitive_root = new Checkbox$1({ props: checkboxprimitive_root_props });
  binding_callbacks.push(() => bind(checkboxprimitive_root, "checked", checkboxprimitive_root_checked_binding));
  checkboxprimitive_root.$on(
    "click",
    /*click_handler*/
    ctx[4]
  );
  return {
    c() {
      create_component(checkboxprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(checkboxprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const checkboxprimitive_root_changes = dirty & /*className, $$restProps*/
      6 ? get_spread_update(checkboxprimitive_root_spread_levels, [
        dirty & /*className*/
        2 && {
          class: cn(
            "border-primary ring-offset-background focus-visible:ring-ring data-[state=checked]:bg-primary data-[state=checked]:text-primary-foreground peer box-content h-4 w-4 shrink-0 rounded-sm border focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 data-[disabled=true]:cursor-not-allowed data-[disabled=true]:opacity-50",
            /*className*/
            ctx2[1]
          )
        },
        dirty & /*$$restProps*/
        4 && get_spread_object(
          /*$$restProps*/
          ctx2[2]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      128) {
        checkboxprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_checked && dirty & /*checked*/
      1) {
        updating_checked = true;
        checkboxprimitive_root_changes.checked = /*checked*/
        ctx2[0];
        add_flush_callback(() => updating_checked = false);
      }
      checkboxprimitive_root.$set(checkboxprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(checkboxprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(checkboxprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(checkboxprimitive_root, detaching);
    }
  };
}
function instance$15($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "checked"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { checked = false } = $$props;
  function checkboxprimitive_root_checked_binding(value) {
    checked = value;
    $$invalidate(0, checked);
  }
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("checked" in $$new_props)
      $$invalidate(0, checked = $$new_props.checked);
  };
  return [
    checked,
    className,
    $$restProps,
    checkboxprimitive_root_checked_binding,
    click_handler2
  ];
}
class Checkbox extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$15, create_fragment$17, safe_not_equal, { class: 1, checked: 0 });
  }
}
function create_if_block_1$d(ctx) {
  let checkbox;
  let updating_checked;
  let current;
  function checkbox_checked_binding(value) {
    ctx[14](value);
  }
  let checkbox_props = {
    onCheckedChange: (
      /*func*/
      ctx[13]
    ),
    class: "mb-3"
  };
  if (
    /*show*/
    ctx[8] !== void 0
  ) {
    checkbox_props.checked = /*show*/
    ctx[8];
  }
  checkbox = new Checkbox({ props: checkbox_props });
  binding_callbacks.push(() => bind(checkbox, "checked", checkbox_checked_binding));
  return {
    c() {
      create_component(checkbox.$$.fragment);
    },
    m(target, anchor) {
      mount_component(checkbox, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const checkbox_changes = {};
      if (dirty & /*value*/
      2)
        checkbox_changes.onCheckedChange = /*func*/
        ctx2[13];
      if (!updating_checked && dirty & /*show*/
      256) {
        updating_checked = true;
        checkbox_changes.checked = /*show*/
        ctx2[8];
        add_flush_callback(() => updating_checked = false);
      }
      checkbox.$set(checkbox_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(checkbox.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(checkbox.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(checkbox, detaching);
    }
  };
}
function create_if_block$p(ctx) {
  let input;
  let updating_el;
  let updating_value;
  let current;
  const input_spread_levels = [
    { placeholder: (
      /*placeholder*/
      ctx[3]
    ) },
    { id: (
      /*id*/
      ctx[6]
    ) },
    { class: "max-w-xl" },
    /*$$restProps*/
    ctx[10],
    /*attributes*/
    ctx[5]
  ];
  function input_el_binding(value) {
    ctx[15](value);
  }
  function input_value_binding(value) {
    ctx[16](value);
  }
  let input_props = {};
  for (let i = 0; i < input_spread_levels.length; i += 1) {
    input_props = assign(input_props, input_spread_levels[i]);
  }
  if (
    /*el*/
    ctx[0] !== void 0
  ) {
    input_props.el = /*el*/
    ctx[0];
  }
  if (
    /*value*/
    ctx[1] !== void 0
  ) {
    input_props.value = /*value*/
    ctx[1];
  }
  input = new Input$1({ props: input_props });
  binding_callbacks.push(() => bind(input, "el", input_el_binding));
  binding_callbacks.push(() => bind(input, "value", input_value_binding));
  input.$on(
    "blur",
    /*blur_handler*/
    ctx[17]
  );
  input.$on(
    "change",
    /*change_handler*/
    ctx[18]
  );
  input.$on(
    "click",
    /*click_handler*/
    ctx[19]
  );
  input.$on(
    "focus",
    /*focus_handler*/
    ctx[20]
  );
  input.$on(
    "keydown",
    /*keydown_handler*/
    ctx[21]
  );
  input.$on(
    "keypress",
    /*keypress_handler*/
    ctx[22]
  );
  input.$on(
    "keyup",
    /*keyup_handler*/
    ctx[23]
  );
  input.$on(
    "mouseover",
    /*mouseover_handler*/
    ctx[24]
  );
  input.$on(
    "mouseenter",
    /*mouseenter_handler*/
    ctx[25]
  );
  input.$on(
    "mouseleave",
    /*mouseleave_handler*/
    ctx[26]
  );
  input.$on(
    "paste",
    /*paste_handler*/
    ctx[27]
  );
  input.$on(
    "input",
    /*input_handler*/
    ctx[28]
  );
  return {
    c() {
      create_component(input.$$.fragment);
    },
    m(target, anchor) {
      mount_component(input, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const input_changes = dirty & /*placeholder, id, $$restProps, attributes*/
      1128 ? get_spread_update(input_spread_levels, [
        dirty & /*placeholder*/
        8 && { placeholder: (
          /*placeholder*/
          ctx2[3]
        ) },
        dirty & /*id*/
        64 && { id: (
          /*id*/
          ctx2[6]
        ) },
        input_spread_levels[2],
        dirty & /*$$restProps*/
        1024 && get_spread_object(
          /*$$restProps*/
          ctx2[10]
        ),
        dirty & /*attributes*/
        32 && get_spread_object(
          /*attributes*/
          ctx2[5]
        )
      ]) : {};
      if (!updating_el && dirty & /*el*/
      1) {
        updating_el = true;
        input_changes.el = /*el*/
        ctx2[0];
        add_flush_callback(() => updating_el = false);
      }
      if (!updating_value && dirty & /*value*/
      2) {
        updating_value = true;
        input_changes.value = /*value*/
        ctx2[1];
        add_flush_callback(() => updating_value = false);
      }
      input.$set(input_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(input.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(input.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(input, detaching);
    }
  };
}
function create_fragment$16(ctx) {
  let div2;
  let div0;
  let t0;
  let settingslabel;
  let t1;
  let div1;
  let t2;
  let div1_class_value;
  let div2_class_value;
  let current;
  let if_block0 = (
    /*withVisibility*/
    ctx[7] && create_if_block_1$d(ctx)
  );
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[9].label
      ),
      description: (
        /*$$props*/
        ctx[9].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[9].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[9].tooltip
      ),
      id: (
        /*id*/
        ctx[6]
      )
    }
  });
  let if_block1 = (
    /*show*/
    ctx[8] && create_if_block$p(ctx)
  );
  const default_slot_template = (
    /*#slots*/
    ctx[12].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[11],
    null
  );
  return {
    c() {
      div2 = element("div");
      div0 = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      create_component(settingslabel.$$.fragment);
      t1 = space();
      div1 = element("div");
      if (if_block1)
        if_block1.c();
      t2 = space();
      if (default_slot)
        default_slot.c();
      attr(div0, "class", "flex flex-row items-center gap-3");
      attr(div1, "class", div1_class_value = cn(
        "relative",
        /*inputWrapperClass*/
        ctx[4]
      ));
      attr(div2, "class", div2_class_value = cn(
        /*className*/
        ctx[2]
      ));
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div0);
      if (if_block0)
        if_block0.m(div0, null);
      append(div0, t0);
      mount_component(settingslabel, div0, null);
      append(div2, t1);
      append(div2, div1);
      if (if_block1)
        if_block1.m(div1, null);
      append(div1, t2);
      if (default_slot) {
        default_slot.m(div1, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*withVisibility*/
        ctx2[7]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*withVisibility*/
          128) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_1$d(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div0, t0);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      512)
        settingslabel_changes.label = /*$$props*/
        ctx2[9].label;
      if (dirty & /*$$props*/
      512)
        settingslabel_changes.description = /*$$props*/
        ctx2[9].description;
      if (dirty & /*$$props*/
      512)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[9].hideLabel;
      if (dirty & /*$$props*/
      512)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[9].tooltip;
      if (dirty & /*id*/
      64)
        settingslabel_changes.id = /*id*/
        ctx2[6];
      settingslabel.$set(settingslabel_changes);
      if (
        /*show*/
        ctx2[8]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*show*/
          256) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$p(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div1, t2);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        2048)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[11],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[11]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[11],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (!current || dirty & /*inputWrapperClass*/
      16 && div1_class_value !== (div1_class_value = cn(
        "relative",
        /*inputWrapperClass*/
        ctx2[4]
      ))) {
        attr(div1, "class", div1_class_value);
      }
      if (!current || dirty & /*className*/
      4 && div2_class_value !== (div2_class_value = cn(
        /*className*/
        ctx2[2]
      ))) {
        attr(div2, "class", div2_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block0);
      transition_in(settingslabel.$$.fragment, local);
      transition_in(if_block1);
      transition_in(default_slot, local);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(settingslabel.$$.fragment, local);
      transition_out(if_block1);
      transition_out(default_slot, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if (if_block0)
        if_block0.d();
      destroy_component(settingslabel);
      if (if_block1)
        if_block1.d();
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$14($$self, $$props, $$invalidate) {
  const omit_props_names = [
    "class",
    "el",
    "placeholder",
    "inputWrapperClass",
    "value",
    "attributes",
    "id",
    "withVisibility"
  ];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { el = void 0 } = $$props;
  let { placeholder = void 0 } = $$props;
  let { inputWrapperClass = void 0 } = $$props;
  let { value = void 0 } = $$props;
  let { attributes = void 0 } = $$props;
  let { id } = $$props;
  let { withVisibility = false } = $$props;
  let show = true;
  onMount(() => {
    if (withVisibility) {
      $$invalidate(8, show = value !== null);
    }
  });
  const func2 = (val) => {
    if (Boolean(val) === false) {
      $$invalidate(1, value = null);
    }
  };
  function checkbox_checked_binding(value2) {
    show = value2;
    $$invalidate(8, show);
  }
  function input_el_binding(value2) {
    el = value2;
    $$invalidate(0, el);
  }
  function input_value_binding(value$1) {
    value = value$1;
    $$invalidate(1, value);
  }
  function blur_handler(event) {
    bubble.call(this, $$self, event);
  }
  function change_handler(event) {
    bubble.call(this, $$self, event);
  }
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function focus_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keypress_handler(event) {
    bubble.call(this, $$self, event);
  }
  function keyup_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseover_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseenter_handler(event) {
    bubble.call(this, $$self, event);
  }
  function mouseleave_handler(event) {
    bubble.call(this, $$self, event);
  }
  function paste_handler(event) {
    bubble.call(this, $$self, event);
  }
  function input_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$invalidate(9, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    $$invalidate(10, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(2, className = $$new_props.class);
    if ("el" in $$new_props)
      $$invalidate(0, el = $$new_props.el);
    if ("placeholder" in $$new_props)
      $$invalidate(3, placeholder = $$new_props.placeholder);
    if ("inputWrapperClass" in $$new_props)
      $$invalidate(4, inputWrapperClass = $$new_props.inputWrapperClass);
    if ("value" in $$new_props)
      $$invalidate(1, value = $$new_props.value);
    if ("attributes" in $$new_props)
      $$invalidate(5, attributes = $$new_props.attributes);
    if ("id" in $$new_props)
      $$invalidate(6, id = $$new_props.id);
    if ("withVisibility" in $$new_props)
      $$invalidate(7, withVisibility = $$new_props.withVisibility);
    if ("$$scope" in $$new_props)
      $$invalidate(11, $$scope = $$new_props.$$scope);
  };
  $$props = exclude_internal_props($$props);
  return [
    el,
    value,
    className,
    placeholder,
    inputWrapperClass,
    attributes,
    id,
    withVisibility,
    show,
    $$props,
    $$restProps,
    $$scope,
    slots,
    func2,
    checkbox_checked_binding,
    input_el_binding,
    input_value_binding,
    blur_handler,
    change_handler,
    click_handler2,
    focus_handler,
    keydown_handler,
    keypress_handler,
    keyup_handler,
    mouseover_handler,
    mouseenter_handler,
    mouseleave_handler,
    paste_handler,
    input_handler
  ];
}
class Settings_input extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$14, create_fragment$16, safe_not_equal, {
      class: 2,
      el: 0,
      placeholder: 3,
      inputWrapperClass: 4,
      value: 1,
      attributes: 5,
      id: 6,
      withVisibility: 7
    });
  }
}
function create_fragment$15(ctx) {
  let div;
  let div_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let div_levels = [
    {
      class: div_class_value = cn(
        "bg-card text-card-foreground rounded-lg border shadow-sm",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let div_data = {};
  for (let i = 0; i < div_levels.length; i += 1) {
    div_data = assign(div_data, div_levels[i]);
  }
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      set_attributes(div, div_data);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(div, div_data = get_spread_update(div_levels, [
        (!current || dirty & /*className*/
        1 && div_class_value !== (div_class_value = cn(
          "bg-card text-card-foreground rounded-lg border shadow-sm",
          /*className*/
          ctx2[0]
        ))) && { class: div_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$13($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Card extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$13, create_fragment$15, safe_not_equal, { class: 0 });
  }
}
function create_fragment$14(ctx) {
  let div;
  let div_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let div_levels = [
    {
      class: div_class_value = cn(
        "px-4 py-3",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let div_data = {};
  for (let i = 0; i < div_levels.length; i += 1) {
    div_data = assign(div_data, div_levels[i]);
  }
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      set_attributes(div, div_data);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(div, div_data = get_spread_update(div_levels, [
        (!current || dirty & /*className*/
        1 && div_class_value !== (div_class_value = cn(
          "px-4 py-3",
          /*className*/
          ctx2[0]
        ))) && { class: div_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$12($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Card_content extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$12, create_fragment$14, safe_not_equal, { class: 0 });
  }
}
function create_fragment$13(ctx) {
  let p;
  let p_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let p_levels = [
    {
      class: p_class_value = cn(
        "text-muted-foreground text-sm",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let p_data = {};
  for (let i = 0; i < p_levels.length; i += 1) {
    p_data = assign(p_data, p_levels[i]);
  }
  return {
    c() {
      p = element("p");
      if (default_slot)
        default_slot.c();
      set_attributes(p, p_data);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      if (default_slot) {
        default_slot.m(p, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(p, p_data = get_spread_update(p_levels, [
        (!current || dirty & /*className*/
        1 && p_class_value !== (p_class_value = cn(
          "text-muted-foreground text-sm",
          /*className*/
          ctx2[0]
        ))) && { class: p_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(p);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$11($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Card_description extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$11, create_fragment$13, safe_not_equal, { class: 0 });
  }
}
function create_fragment$12(ctx) {
  let div;
  let div_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let div_levels = [
    {
      class: div_class_value = cn(
        "flex flex-col space-y-1.5 border-b px-4 py-3",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let div_data = {};
  for (let i = 0; i < div_levels.length; i += 1) {
    div_data = assign(div_data, div_levels[i]);
  }
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      set_attributes(div, div_data);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(div, div_data = get_spread_update(div_levels, [
        (!current || dirty & /*className*/
        1 && div_class_value !== (div_class_value = cn(
          "flex flex-col space-y-1.5 border-b px-4 py-3",
          /*className*/
          ctx2[0]
        ))) && { class: div_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$10($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Card_header extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$10, create_fragment$12, safe_not_equal, { class: 0 });
  }
}
function create_dynamic_element$1(ctx) {
  let svelte_element;
  let svelte_element_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[4].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  let svelte_element_levels = [
    {
      class: svelte_element_class_value = cn(
        "text-sm font-medium leading-none",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  let svelte_element_data = {};
  for (let i = 0; i < svelte_element_levels.length; i += 1) {
    svelte_element_data = assign(svelte_element_data, svelte_element_levels[i]);
  }
  return {
    c() {
      svelte_element = element(
        /*tag*/
        ctx[1]
      );
      if (default_slot)
        default_slot.c();
      set_dynamic_element_data(
        /*tag*/
        ctx[1]
      )(svelte_element, svelte_element_data);
    },
    m(target, anchor) {
      insert(target, svelte_element, anchor);
      if (default_slot) {
        default_slot.m(svelte_element, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_dynamic_element_data(
        /*tag*/
        ctx2[1]
      )(svelte_element, svelte_element_data = get_spread_update(svelte_element_levels, [
        (!current || dirty & /*className*/
        1 && svelte_element_class_value !== (svelte_element_class_value = cn(
          "text-sm font-medium leading-none",
          /*className*/
          ctx2[0]
        ))) && { class: svelte_element_class_value },
        dirty & /*$$restProps*/
        4 && /*$$restProps*/
        ctx2[2]
      ]));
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
        detach(svelte_element);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$11(ctx) {
  let previous_tag = (
    /*tag*/
    ctx[1]
  );
  let svelte_element_anchor;
  let current;
  let svelte_element = (
    /*tag*/
    ctx[1] && create_dynamic_element$1(ctx)
  );
  return {
    c() {
      if (svelte_element)
        svelte_element.c();
      svelte_element_anchor = empty();
    },
    m(target, anchor) {
      if (svelte_element)
        svelte_element.m(target, anchor);
      insert(target, svelte_element_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*tag*/
        ctx2[1]
      ) {
        if (!previous_tag) {
          svelte_element = create_dynamic_element$1(ctx2);
          previous_tag = /*tag*/
          ctx2[1];
          svelte_element.c();
          svelte_element.m(svelte_element_anchor.parentNode, svelte_element_anchor);
        } else if (safe_not_equal(
          previous_tag,
          /*tag*/
          ctx2[1]
        )) {
          svelte_element.d(1);
          svelte_element = create_dynamic_element$1(ctx2);
          previous_tag = /*tag*/
          ctx2[1];
          svelte_element.c();
          svelte_element.m(svelte_element_anchor.parentNode, svelte_element_anchor);
        } else {
          svelte_element.p(ctx2, dirty);
        }
      } else if (previous_tag) {
        svelte_element.d(1);
        svelte_element = null;
        previous_tag = /*tag*/
        ctx2[1];
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(svelte_element, local);
      current = true;
    },
    o(local) {
      transition_out(svelte_element, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(svelte_element_anchor);
      }
      if (svelte_element)
        svelte_element.d(detaching);
    }
  };
}
function instance$$($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "tag"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { tag = "h3" } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("tag" in $$new_props)
      $$invalidate(1, tag = $$new_props.tag);
    if ("$$scope" in $$new_props)
      $$invalidate(3, $$scope = $$new_props.$$scope);
  };
  return [className, tag, $$restProps, $$scope, slots];
}
class Card_title extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$$, create_fragment$11, safe_not_equal, { class: 0, tag: 1 });
  }
}
function create_default_slot_4$e(ctx) {
  let t_value = wp.i18n.__("Rule settings", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_3$g(ctx) {
  let alert;
  let current;
  alert = new Alert({
    props: {
      type: "info",
      description: wp.i18n.__("The amount of credits customers will earn will be calculated based on the rules you have set up in the Leat Dashboard.", "leat-crm")
    }
  });
  return {
    c() {
      create_component(alert.$$.fragment);
    },
    m(target, anchor) {
      mount_component(alert, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(alert, detaching);
    }
  };
}
function create_default_slot_2$j(ctx) {
  let card_title;
  let t;
  let card_description;
  let current;
  card_title = new Card_title({
    props: {
      class: "mb-2",
      $$slots: { default: [create_default_slot_4$e] },
      $$scope: { ctx }
    }
  });
  card_description = new Card_description({
    props: {
      $$slots: { default: [create_default_slot_3$g] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
      t = space();
      create_component(card_description.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      insert(target, t, anchor);
      mount_component(card_description, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      4) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const card_description_changes = {};
      if (dirty & /*$$scope*/
      4) {
        card_description_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_description.$set(card_description_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(card_description.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(card_description.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_title, detaching);
      destroy_component(card_description, detaching);
    }
  };
}
function create_default_slot_1$l(ctx) {
  let div2;
  let div1;
  let div0;
  let settingsinput;
  let updating_value;
  let current;
  const settingsinput_spread_levels = [
    /*minimumOrderAmount*/
    ctx[0],
    { withVisibility: true },
    { type: "number" }
  ];
  function settingsinput_value_binding(value) {
    ctx[1](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*minimumOrderAmount*/
    ctx[0].value !== void 0
  ) {
    settingsinput_props.value = /*minimumOrderAmount*/
    ctx[0].value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  return {
    c() {
      div2 = element("div");
      div1 = element("div");
      div0 = element("div");
      create_component(settingsinput.$$.fragment);
      attr(div0, "class", "");
      attr(div1, "class", "grid gap-3");
      attr(div2, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      append(div1, div0);
      mount_component(settingsinput, div0, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsinput_changes = dirty & /*minimumOrderAmount*/
      1 ? get_spread_update(settingsinput_spread_levels, [
        get_spread_object(
          /*minimumOrderAmount*/
          ctx2[0]
        ),
        settingsinput_spread_levels[1],
        settingsinput_spread_levels[2]
      ]) : {};
      if (!updating_value && dirty & /*minimumOrderAmount*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*minimumOrderAmount*/
        ctx2[0].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      destroy_component(settingsinput);
    }
  };
}
function create_default_slot$B(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_2$j] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$l] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      4) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, minimumOrderAmount*/
      5) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_fragment$10(ctx) {
  let card_root;
  let current;
  card_root = new Card({
    props: {
      $$slots: { default: [create_default_slot$B] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, minimumOrderAmount*/
      5) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_root, detaching);
    }
  };
}
function instance$_($$self, $$props, $$invalidate) {
  let { minimumOrderAmount } = $$props;
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal(minimumOrderAmount.value, value)) {
      minimumOrderAmount.value = value;
      $$invalidate(0, minimumOrderAmount);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("minimumOrderAmount" in $$props2)
      $$invalidate(0, minimumOrderAmount = $$props2.minimumOrderAmount);
  };
  return [minimumOrderAmount, settingsinput_value_binding];
}
class Earn_rule_place_order extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$_, create_fragment$10, safe_not_equal, { minimumOrderAmount: 0 });
  }
}
function create_default_slot_3$f(ctx) {
  let t_value = wp.i18n.__("Rule settings", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_2$i(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_3$f] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      4) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_1$k(ctx) {
  let div1;
  let div0;
  let settingsinput;
  let updating_value;
  let current;
  const settingsinput_spread_levels = [
    /*socialHandle*/
    ctx[0]
  ];
  function settingsinput_value_binding(value) {
    ctx[1](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*socialHandle*/
    ctx[0].value !== void 0
  ) {
    settingsinput_props.value = /*socialHandle*/
    ctx[0].value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(settingsinput.$$.fragment);
      attr(div0, "class", "grid gap-3");
      attr(div1, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(settingsinput, div0, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsinput_changes = dirty & /*socialHandle*/
      1 ? get_spread_update(settingsinput_spread_levels, [get_spread_object(
        /*socialHandle*/
        ctx2[0]
      )]) : {};
      if (!updating_value && dirty & /*socialHandle*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*socialHandle*/
        ctx2[0].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingsinput);
    }
  };
}
function create_default_slot$A(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_2$i] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$k] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      4) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, socialHandle*/
      5) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_fragment$$(ctx) {
  let card_root;
  let current;
  card_root = new Card({
    props: {
      $$slots: { default: [create_default_slot$A] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, socialHandle*/
      5) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_root, detaching);
    }
  };
}
function instance$Z($$self, $$props, $$invalidate) {
  let { socialHandle } = $$props;
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal(socialHandle.value, value)) {
      socialHandle.value = value;
      $$invalidate(0, socialHandle);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("socialHandle" in $$props2)
      $$invalidate(0, socialHandle = $$props2.socialHandle);
  };
  return [socialHandle, settingsinput_value_binding];
}
class Earn_rule_social extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$Z, create_fragment$$, safe_not_equal, { socialHandle: 0 });
  }
}
function get_each_context$d(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[9] = list[i];
  return child_ctx;
}
function create_else_block$c(ctx) {
  let t_value = wp.i18n.__("Select an option", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$o(ctx) {
  let t_value = (
    /*selected*/
    ctx[4].name + ""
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
      if (dirty & /*selected*/
      16 && t_value !== (t_value = /*selected*/
      ctx2[4].name + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_4$d(ctx) {
  let if_block_anchor;
  function select_block_type(ctx2, dirty) {
    if (
      /*selected*/
      ctx2[4]
    )
      return create_if_block$o;
    return create_else_block$c;
  }
  let current_block_type = select_block_type(ctx);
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
      if (current_block_type === (current_block_type = select_block_type(ctx2)) && if_block) {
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
function create_default_slot_3$e(ctx) {
  let select_value_1;
  let current;
  select_value_1 = new Value({
    props: {
      asChild: true,
      $$slots: { default: [create_default_slot_4$d] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_value_1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_value_1, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_value_1_changes = {};
      if (dirty & /*$$scope, selected*/
      4112) {
        select_value_1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_value_1.$set(select_value_1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_value_1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_value_1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_value_1, detaching);
    }
  };
}
function create_default_slot_2$h(ctx) {
  let t_value = (
    /*item*/
    ctx[9].name + ""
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
      if (dirty & /*items*/
      2 && t_value !== (t_value = /*item*/
      ctx2[9].name + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_each_block$d(key_1, ctx) {
  let first;
  let select_item;
  let current;
  select_item = new Select_item({
    props: {
      value: (
        /*item*/
        ctx[9].value
      ),
      $$slots: { default: [create_default_slot_2$h] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(select_item.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(select_item, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const select_item_changes = {};
      if (dirty & /*items*/
      2)
        select_item_changes.value = /*item*/
        ctx[9].value;
      if (dirty & /*$$scope, items*/
      4098) {
        select_item_changes.$$scope = { dirty, ctx };
      }
      select_item.$set(select_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(select_item, detaching);
    }
  };
}
function create_default_slot_1$j(ctx) {
  let each_blocks = [];
  let each_1_lookup = /* @__PURE__ */ new Map();
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*items*/
    ctx[1]
  );
  const get_key = (ctx2) => (
    /*item*/
    ctx2[9].value
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context$d(ctx, each_value, i);
    let key = get_key(child_ctx);
    each_1_lookup.set(key, each_blocks[i] = create_each_block$d(key, child_ctx));
  }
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
      if (dirty & /*items*/
      2) {
        each_value = ensure_array_like(
          /*items*/
          ctx2[1]
        );
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx2, each_value, each_1_lookup, each_1_anchor.parentNode, outro_and_destroy_block, create_each_block$d, each_1_anchor, get_each_context$d);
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
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(each_1_anchor);
      }
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d(detaching);
      }
    }
  };
}
function create_default_slot$z(ctx) {
  let select_trigger;
  let t;
  let select_content;
  let current;
  select_trigger = new Select_trigger({
    props: {
      class: "max-w-xl",
      $$slots: { default: [create_default_slot_3$e] },
      $$scope: { ctx }
    }
  });
  select_content = new Select_content({
    props: {
      $$slots: { default: [create_default_slot_1$j] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_trigger.$$.fragment);
      t = space();
      create_component(select_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(select_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_trigger_changes = {};
      if (dirty & /*$$scope, selected*/
      4112) {
        select_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_trigger.$set(select_trigger_changes);
      const select_content_changes = {};
      if (dirty & /*$$scope, items*/
      4098) {
        select_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_content.$set(select_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_trigger.$$.fragment, local);
      transition_in(select_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_trigger.$$.fragment, local);
      transition_out(select_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(select_trigger, detaching);
      destroy_component(select_content, detaching);
    }
  };
}
function create_fragment$_(ctx) {
  let div;
  let settingslabel;
  let t;
  let select_root;
  let div_class_value;
  let current;
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[6].label
      ),
      description: (
        /*$$props*/
        ctx[6].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[6].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[6].tooltip
      ),
      id: (
        /*id*/
        ctx[2]
      )
    }
  });
  select_root = new Root$3({
    props: {
      selected: (
        /*selected*/
        ctx[4]
      ),
      onSelectedChange: (
        /*handleOnSelectChange*/
        ctx[5]
      ),
      items: (
        /*items*/
        ctx[1]
      ),
      $$slots: { default: [create_default_slot$z] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(settingslabel.$$.fragment);
      t = space();
      create_component(select_root.$$.fragment);
      attr(div, "class", div_class_value = cn(
        /*hidden*/
        ctx[3] && "hidden",
        /*className*/
        ctx[0]
      ));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingslabel, div, null);
      append(div, t);
      mount_component(select_root, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.label = /*$$props*/
        ctx2[6].label;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.description = /*$$props*/
        ctx2[6].description;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[6].hideLabel;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[6].tooltip;
      if (dirty & /*id*/
      4)
        settingslabel_changes.id = /*id*/
        ctx2[2];
      settingslabel.$set(settingslabel_changes);
      const select_root_changes = {};
      if (dirty & /*selected*/
      16)
        select_root_changes.selected = /*selected*/
        ctx2[4];
      if (dirty & /*items*/
      2)
        select_root_changes.items = /*items*/
        ctx2[1];
      if (dirty & /*$$scope, items, selected*/
      4114) {
        select_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_root.$set(select_root_changes);
      if (!current || dirty & /*hidden, className*/
      9 && div_class_value !== (div_class_value = cn(
        /*hidden*/
        ctx2[3] && "hidden",
        /*className*/
        ctx2[0]
      ))) {
        attr(div, "class", div_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(select_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(select_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingslabel);
      destroy_component(select_root);
    }
  };
}
function instance$Y($$self, $$props, $$invalidate) {
  let selected;
  let { class: className = void 0 } = $$props;
  let { items = [] } = $$props;
  let { id } = $$props;
  let { value = void 0 } = $$props;
  let { hidden = false } = $$props;
  let { onSelectChange = void 0 } = $$props;
  function handleOnSelectChange(selected2) {
    if (selected2 == null ? void 0 : selected2.value) {
      $$invalidate(7, value = selected2.value);
    }
    if (onSelectChange) {
      onSelectChange(selected2);
    }
  }
  $$self.$$set = ($$new_props) => {
    $$invalidate(6, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("items" in $$new_props)
      $$invalidate(1, items = $$new_props.items);
    if ("id" in $$new_props)
      $$invalidate(2, id = $$new_props.id);
    if ("value" in $$new_props)
      $$invalidate(7, value = $$new_props.value);
    if ("hidden" in $$new_props)
      $$invalidate(3, hidden = $$new_props.hidden);
    if ("onSelectChange" in $$new_props)
      $$invalidate(8, onSelectChange = $$new_props.onSelectChange);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*items, value*/
    130) {
      $$invalidate(4, selected = items.find((item) => item.value === value));
    }
  };
  $$props = exclude_internal_props($$props);
  return [
    className,
    items,
    id,
    hidden,
    selected,
    handleOnSelectChange,
    $$props,
    value,
    onSelectChange
  ];
}
class Settings_select extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$Y, create_fragment$_, safe_not_equal, {
      class: 0,
      items: 1,
      id: 2,
      value: 7,
      hidden: 3,
      onSelectChange: 8
    });
  }
}
function create_dynamic_element(ctx) {
  let svelte_element;
  let svelte_element_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[4],
    null
  );
  let svelte_element_levels = [
    { href: (
      /*href*/
      ctx[1]
    ) },
    {
      class: svelte_element_class_value = cn(badgeVariants({
        variant: (
          /*variant*/
          ctx[2]
        ),
        className: (
          /*className*/
          ctx[0]
        )
      }))
    },
    /*$$restProps*/
    ctx[3]
  ];
  let svelte_element_data = {};
  for (let i = 0; i < svelte_element_levels.length; i += 1) {
    svelte_element_data = assign(svelte_element_data, svelte_element_levels[i]);
  }
  return {
    c() {
      svelte_element = element(
        /*href*/
        ctx[1] ? "a" : "span"
      );
      if (default_slot)
        default_slot.c();
      set_dynamic_element_data(
        /*href*/
        ctx[1] ? "a" : "span"
      )(svelte_element, svelte_element_data);
    },
    m(target, anchor) {
      insert(target, svelte_element, anchor);
      if (default_slot) {
        default_slot.m(svelte_element, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        16)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[4],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[4]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[4],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_dynamic_element_data(
        /*href*/
        ctx2[1] ? "a" : "span"
      )(svelte_element, svelte_element_data = get_spread_update(svelte_element_levels, [
        (!current || dirty & /*href*/
        2) && { href: (
          /*href*/
          ctx2[1]
        ) },
        (!current || dirty & /*variant, className*/
        5 && svelte_element_class_value !== (svelte_element_class_value = cn(badgeVariants({
          variant: (
            /*variant*/
            ctx2[2]
          ),
          className: (
            /*className*/
            ctx2[0]
          )
        })))) && { class: svelte_element_class_value },
        dirty & /*$$restProps*/
        8 && /*$$restProps*/
        ctx2[3]
      ]));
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
        detach(svelte_element);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$Z(ctx) {
  let previous_tag = (
    /*href*/
    ctx[1] ? "a" : "span"
  );
  let svelte_element_anchor;
  let current;
  let svelte_element = (
    /*href*/
    (ctx[1] ? "a" : "span") && create_dynamic_element(ctx)
  );
  return {
    c() {
      if (svelte_element)
        svelte_element.c();
      svelte_element_anchor = empty();
    },
    m(target, anchor) {
      if (svelte_element)
        svelte_element.m(target, anchor);
      insert(target, svelte_element_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      if (
        /*href*/
        ctx2[1] ? "a" : "span"
      ) {
        if (!previous_tag) {
          svelte_element = create_dynamic_element(ctx2);
          previous_tag = /*href*/
          ctx2[1] ? "a" : "span";
          svelte_element.c();
          svelte_element.m(svelte_element_anchor.parentNode, svelte_element_anchor);
        } else if (safe_not_equal(
          previous_tag,
          /*href*/
          ctx2[1] ? "a" : "span"
        )) {
          svelte_element.d(1);
          svelte_element = create_dynamic_element(ctx2);
          previous_tag = /*href*/
          ctx2[1] ? "a" : "span";
          svelte_element.c();
          svelte_element.m(svelte_element_anchor.parentNode, svelte_element_anchor);
        } else {
          svelte_element.p(ctx2, dirty);
        }
      } else if (previous_tag) {
        svelte_element.d(1);
        svelte_element = null;
        previous_tag = /*href*/
        ctx2[1] ? "a" : "span";
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(svelte_element, local);
      current = true;
    },
    o(local) {
      transition_out(svelte_element, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(svelte_element_anchor);
      }
      if (svelte_element)
        svelte_element.d(detaching);
    }
  };
}
function instance$X($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "href", "variant"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { href = void 0 } = $$props;
  let { variant = "default" } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("href" in $$new_props)
      $$invalidate(1, href = $$new_props.href);
    if ("variant" in $$new_props)
      $$invalidate(2, variant = $$new_props.variant);
    if ("$$scope" in $$new_props)
      $$invalidate(4, $$scope = $$new_props.$$scope);
  };
  return [className, href, variant, $$restProps, $$scope, slots];
}
class Badge extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$X, create_fragment$Z, safe_not_equal, { class: 0, href: 1, variant: 2 });
  }
}
const badgeVariants = ie({
  base: "focus:ring-ring inline-flex select-none items-center rounded-full border px-2.5 py-0.5 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-offset-2",
  variants: {
    variant: {
      default: "bg-primary hover:bg-primary/80 text-primary-foreground border-transparent",
      secondary: "bg-secondary hover:bg-secondary/80 text-secondary-foreground border-transparent",
      destructive: "bg-destructive hover:bg-destructive/80 text-destructive-foreground border-transparent",
      outline: "text-foreground"
    }
  },
  defaultVariants: {
    variant: "default"
  }
});
function getStatusText(status) {
  if (status === "publish") {
    return wp.i18n.__("Active", "leat-crm");
  } else if (status === "draft") {
    return wp.i18n.__("Inactive", "leat-crm");
  }
  return status;
}
function create_if_block$n(ctx) {
  let div6;
  let div1;
  let button0;
  let t0;
  let h1;
  let raw_value = (
    /*$rule*/
    ctx[0].title.value + ""
  );
  let t1;
  let badge;
  let t2;
  let t3;
  let div0;
  let button1;
  let t4;
  let div4;
  let div2;
  let card_root0;
  let t5;
  let current_block_type_index;
  let if_block1;
  let t6;
  let div3;
  let card_root1;
  let t7;
  let div5;
  let button2;
  let current;
  button0 = new Button({
    props: {
      variant: "outline",
      size: "icon",
      class: "h-7 w-7",
      $$slots: { default: [create_default_slot_13$3] },
      $$scope: { ctx }
    }
  });
  button0.$on(
    "click",
    /*click_handler*/
    ctx[9]
  );
  badge = new Badge({
    props: {
      variant: (
        /*$rule*/
        ctx[0].status.value === "publish" ? "default" : "secondary"
      ),
      class: "ml-auto sm:ml-0",
      $$slots: { default: [create_default_slot_12$4] },
      $$scope: { ctx }
    }
  });
  let if_block0 = (
    /*ruleTypeLabel*/
    ctx[2] && create_if_block_5$3(ctx)
  );
  button1 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[3].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[3].isPending
      ),
      $$slots: { default: [create_default_slot_10$6] },
      $$scope: { ctx }
    }
  });
  button1.$on(
    "click",
    /*handleSave*/
    ctx[8]
  );
  card_root0 = new Card({
    props: {
      $$slots: { default: [create_default_slot_5$b] },
      $$scope: { ctx }
    }
  });
  const if_block_creators = [create_if_block_1$c, create_if_block_2$a];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a, _b, _c, _d, _e;
    if (
      /*$rule*/
      ((_b = (_a = ctx2[0]) == null ? void 0 : _a.type) == null ? void 0 : _b.value) === "PLACE_ORDER"
    )
      return 0;
    if (
      /*$rule*/
      ((_c = ctx2[0]) == null ? void 0 : _c.type.value) === "LIKE_ON_FACEBOOK" || /*$rule*/
      ((_d = ctx2[0]) == null ? void 0 : _d.type.value) === "FOLLOW_ON_INSTAGRAM" || /*$rule*/
      ((_e = ctx2[0]) == null ? void 0 : _e.type.value) === "FOLLOW_ON_TIKTOK"
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block1 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  card_root1 = new Card({
    props: {
      $$slots: { default: [create_default_slot_1$i] },
      $$scope: { ctx }
    }
  });
  button2 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[3].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[3].isPending
      ),
      $$slots: { default: [create_default_slot$y] },
      $$scope: { ctx }
    }
  });
  button2.$on(
    "click",
    /*handleSave*/
    ctx[8]
  );
  return {
    c() {
      div6 = element("div");
      div1 = element("div");
      create_component(button0.$$.fragment);
      t0 = space();
      h1 = element("h1");
      t1 = space();
      create_component(badge.$$.fragment);
      t2 = space();
      if (if_block0)
        if_block0.c();
      t3 = space();
      div0 = element("div");
      create_component(button1.$$.fragment);
      t4 = space();
      div4 = element("div");
      div2 = element("div");
      create_component(card_root0.$$.fragment);
      t5 = space();
      if (if_block1)
        if_block1.c();
      t6 = space();
      div3 = element("div");
      create_component(card_root1.$$.fragment);
      t7 = space();
      div5 = element("div");
      create_component(button2.$$.fragment);
      attr(h1, "class", "flex-1 shrink-0 whitespace-nowrap text-xl font-semibold sm:grow-0");
      attr(div0, "class", "hidden items-center gap-2 md:ml-auto md:flex");
      attr(div1, "class", "flex items-center gap-4");
      attr(div2, "class", "grid auto-rows-max items-start gap-4 lg:col-span-2 lg:gap-8");
      attr(div3, "class", "grid auto-rows-max items-start gap-4 lg:gap-8");
      attr(div4, "class", "grid gap-4 md:grid-cols-[1fr_250px] lg:grid-cols-3 lg:gap-8");
      attr(div5, "class", "flex items-center justify-center gap-2 md:hidden");
      attr(div6, "class", "grid max-w-[59rem] flex-1 auto-rows-max gap-4");
    },
    m(target, anchor) {
      insert(target, div6, anchor);
      append(div6, div1);
      mount_component(button0, div1, null);
      append(div1, t0);
      append(div1, h1);
      h1.innerHTML = raw_value;
      append(div1, t1);
      mount_component(badge, div1, null);
      append(div1, t2);
      if (if_block0)
        if_block0.m(div1, null);
      append(div1, t3);
      append(div1, div0);
      mount_component(button1, div0, null);
      append(div6, t4);
      append(div6, div4);
      append(div4, div2);
      mount_component(card_root0, div2, null);
      append(div2, t5);
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(div2, null);
      }
      append(div4, t6);
      append(div4, div3);
      mount_component(card_root1, div3, null);
      append(div6, t7);
      append(div6, div5);
      mount_component(button2, div5, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button0_changes = {};
      if (dirty & /*$$scope*/
      1048576) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      if ((!current || dirty & /*$rule*/
      1) && raw_value !== (raw_value = /*$rule*/
      ctx2[0].title.value + ""))
        h1.innerHTML = raw_value;
      const badge_changes = {};
      if (dirty & /*$rule*/
      1)
        badge_changes.variant = /*$rule*/
        ctx2[0].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, $rule*/
      1048577) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
      if (
        /*ruleTypeLabel*/
        ctx2[2]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*ruleTypeLabel*/
          4) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_5$3(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div1, t3);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      const button1_changes = {};
      if (dirty & /*$mutate*/
      8)
        button1_changes.loading = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$mutate*/
      8)
        button1_changes.disabled = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$$scope*/
      1048576) {
        button1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button1.$set(button1_changes);
      const card_root0_changes = {};
      if (dirty & /*$$scope, $rule*/
      1048577) {
        card_root0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root0.$set(card_root0_changes);
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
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
          if_block1.m(div2, null);
        } else {
          if_block1 = null;
        }
      }
      const card_root1_changes = {};
      if (dirty & /*$$scope, $rule*/
      1048577) {
        card_root1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root1.$set(card_root1_changes);
      const button2_changes = {};
      if (dirty & /*$mutate*/
      8)
        button2_changes.loading = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$mutate*/
      8)
        button2_changes.disabled = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$$scope*/
      1048576) {
        button2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button2.$set(button2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(button0.$$.fragment, local);
      transition_in(badge.$$.fragment, local);
      transition_in(if_block0);
      transition_in(button1.$$.fragment, local);
      transition_in(card_root0.$$.fragment, local);
      transition_in(if_block1);
      transition_in(card_root1.$$.fragment, local);
      transition_in(button2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button0.$$.fragment, local);
      transition_out(badge.$$.fragment, local);
      transition_out(if_block0);
      transition_out(button1.$$.fragment, local);
      transition_out(card_root0.$$.fragment, local);
      transition_out(if_block1);
      transition_out(card_root1.$$.fragment, local);
      transition_out(button2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div6);
      }
      destroy_component(button0);
      destroy_component(badge);
      if (if_block0)
        if_block0.d();
      destroy_component(button1);
      destroy_component(card_root0);
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d();
      }
      destroy_component(card_root1);
      destroy_component(button2);
    }
  };
}
function create_default_slot_13$3(ctx) {
  let chevronleft;
  let t0;
  let span;
  let current;
  chevronleft = new ChevronLeft({ props: { class: "h-4 w-4" } });
  return {
    c() {
      create_component(chevronleft.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = "Back";
      attr(span, "class", "sr-only");
    },
    m(target, anchor) {
      mount_component(chevronleft, target, anchor);
      insert(target, t0, anchor);
      insert(target, span, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(chevronleft.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronleft.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
      }
      destroy_component(chevronleft, detaching);
    }
  };
}
function create_default_slot_12$4(ctx) {
  let t_value = getStatusText(
    /*$rule*/
    ctx[0].status.value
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
      if (dirty & /*$rule*/
      1 && t_value !== (t_value = getStatusText(
        /*$rule*/
        ctx2[0].status.value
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
function create_if_block_5$3(ctx) {
  let badge;
  let current;
  badge = new Badge({
    props: {
      variant: "outline",
      class: "ml-auto sm:ml-0",
      $$slots: { default: [create_default_slot_11$6] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(badge.$$.fragment);
    },
    m(target, anchor) {
      mount_component(badge, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*$$scope, ruleTypeLabel*/
      1048580) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(badge, detaching);
    }
  };
}
function create_default_slot_11$6(ctx) {
  let t;
  return {
    c() {
      t = text(
        /*ruleTypeLabel*/
        ctx[2]
      );
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*ruleTypeLabel*/
      4)
        set_data(
          t,
          /*ruleTypeLabel*/
          ctx2[2]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_10$6(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_9$6(ctx) {
  let t_value = wp.i18n.__("General", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_8$6(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_9$6] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      1048576) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_if_block_4$4(ctx) {
  let alert;
  let current;
  alert = new Alert({
    props: {
      title: wp.i18n.__("Credit Calculation", "leat-crm"),
      type: "info",
      $$slots: { default: [create_default_slot_7$9] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(alert.$$.fragment);
    },
    m(target, anchor) {
      mount_component(alert, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(alert, detaching);
    }
  };
}
function create_default_slot_7$9(ctx) {
  let html_tag;
  let raw_value = wp.i18n.sprintf(
    wp.i18n.__(
      /* translators: %s: Link to the Leat Dashboard */
      'These settings control the appearance on your WordPress site. The actual credit calculation is configured in the <a href="%s" class="underline" target="_blank" rel="noopener noreferrer">Leat Dashboard</a>.',
      "leat-crm"
    ),
    "https://business.leat.com/loyalty/1/rules"
  ) + "";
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
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(html_anchor);
        html_tag.d();
      }
    }
  };
}
function create_if_block_3$5(ctx) {
  let settingsinput;
  let updating_value;
  let current;
  const settingsinput_spread_levels = [
    /*$rule*/
    ctx[0].credits
  ];
  function settingsinput_value_binding_1(value) {
    ctx[12](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].credits.value !== void 0
  ) {
    settingsinput_props.value = /*$rule*/
    ctx[0].credits.value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding_1));
  return {
    c() {
      create_component(settingsinput.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingsinput, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsinput_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].credits
      )]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*$rule*/
        ctx2[0].credits.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingsinput, detaching);
    }
  };
}
function create_default_slot_6$b(ctx) {
  let div1;
  let t0;
  let div0;
  let settingsinput;
  let updating_value;
  let t1;
  let settingstranslateableinput;
  let updating_value_1;
  let t2;
  let current;
  let if_block0 = (
    /*$rule*/
    ctx[0].type.value === "PLACE_ORDER" && create_if_block_4$4(ctx)
  );
  const settingsinput_spread_levels = [
    /*$rule*/
    ctx[0].title
  ];
  function settingsinput_value_binding(value) {
    ctx[10](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].title.value !== void 0
  ) {
    settingsinput_props.value = /*$rule*/
    ctx[0].title.value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  const settingstranslateableinput_spread_levels = [
    /*$rule*/
    ctx[0].label
  ];
  function settingstranslateableinput_value_binding(value) {
    ctx[11](value);
  }
  let settingstranslateableinput_props = {};
  for (let i = 0; i < settingstranslateableinput_spread_levels.length; i += 1) {
    settingstranslateableinput_props = assign(settingstranslateableinput_props, settingstranslateableinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].label.value !== void 0
  ) {
    settingstranslateableinput_props.value = /*$rule*/
    ctx[0].label.value;
  }
  settingstranslateableinput = new Settings_translateable_input({ props: settingstranslateableinput_props });
  binding_callbacks.push(() => bind(settingstranslateableinput, "value", settingstranslateableinput_value_binding));
  let if_block1 = (
    /*$rule*/
    ctx[0].type.value !== "PLACE_ORDER" && create_if_block_3$5(ctx)
  );
  return {
    c() {
      div1 = element("div");
      if (if_block0)
        if_block0.c();
      t0 = space();
      div0 = element("div");
      create_component(settingsinput.$$.fragment);
      t1 = space();
      create_component(settingstranslateableinput.$$.fragment);
      t2 = space();
      if (if_block1)
        if_block1.c();
      attr(div0, "class", "grid gap-3");
      attr(div1, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      if (if_block0)
        if_block0.m(div1, null);
      append(div1, t0);
      append(div1, div0);
      mount_component(settingsinput, div0, null);
      append(div1, t1);
      mount_component(settingstranslateableinput, div1, null);
      append(div1, t2);
      if (if_block1)
        if_block1.m(div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*$rule*/
        ctx2[0].type.value === "PLACE_ORDER"
      ) {
        if (if_block0) {
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_4$4(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div1, t0);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      const settingsinput_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].title
      )]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*$rule*/
        ctx2[0].title.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
      const settingstranslateableinput_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingstranslateableinput_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].label
      )]) : {};
      if (!updating_value_1 && dirty & /*$rule*/
      1) {
        updating_value_1 = true;
        settingstranslateableinput_changes.value = /*$rule*/
        ctx2[0].label.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingstranslateableinput.$set(settingstranslateableinput_changes);
      if (
        /*$rule*/
        ctx2[0].type.value !== "PLACE_ORDER"
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block_3$5(ctx2);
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
      transition_in(settingsinput.$$.fragment, local);
      transition_in(settingstranslateableinput.$$.fragment, local);
      transition_in(if_block1);
      current = true;
    },
    o(local) {
      transition_out(if_block0);
      transition_out(settingsinput.$$.fragment, local);
      transition_out(settingstranslateableinput.$$.fragment, local);
      transition_out(if_block1);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      if (if_block0)
        if_block0.d();
      destroy_component(settingsinput);
      destroy_component(settingstranslateableinput);
      if (if_block1)
        if_block1.d();
    }
  };
}
function create_default_slot_5$b(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_8$6] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_6$b] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      1048576) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      1048577) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_if_block_2$a(ctx) {
  let earnrulesocial;
  let updating_socialHandle;
  let current;
  function earnrulesocial_socialHandle_binding(value) {
    ctx[14](value);
  }
  let earnrulesocial_props = {};
  if (
    /*$rule*/
    ctx[0].socialHandle !== void 0
  ) {
    earnrulesocial_props.socialHandle = /*$rule*/
    ctx[0].socialHandle;
  }
  earnrulesocial = new Earn_rule_social({ props: earnrulesocial_props });
  binding_callbacks.push(() => bind(earnrulesocial, "socialHandle", earnrulesocial_socialHandle_binding));
  return {
    c() {
      create_component(earnrulesocial.$$.fragment);
    },
    m(target, anchor) {
      mount_component(earnrulesocial, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const earnrulesocial_changes = {};
      if (!updating_socialHandle && dirty & /*$rule*/
      1) {
        updating_socialHandle = true;
        earnrulesocial_changes.socialHandle = /*$rule*/
        ctx2[0].socialHandle;
        add_flush_callback(() => updating_socialHandle = false);
      }
      earnrulesocial.$set(earnrulesocial_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(earnrulesocial.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(earnrulesocial.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(earnrulesocial, detaching);
    }
  };
}
function create_if_block_1$c(ctx) {
  let earnruleplaceorder;
  let updating_minimumOrderAmount;
  let current;
  function earnruleplaceorder_minimumOrderAmount_binding(value) {
    ctx[13](value);
  }
  let earnruleplaceorder_props = {};
  if (
    /*$rule*/
    ctx[0].minimumOrderAmount !== void 0
  ) {
    earnruleplaceorder_props.minimumOrderAmount = /*$rule*/
    ctx[0].minimumOrderAmount;
  }
  earnruleplaceorder = new Earn_rule_place_order({ props: earnruleplaceorder_props });
  binding_callbacks.push(() => bind(earnruleplaceorder, "minimumOrderAmount", earnruleplaceorder_minimumOrderAmount_binding));
  return {
    c() {
      create_component(earnruleplaceorder.$$.fragment);
    },
    m(target, anchor) {
      mount_component(earnruleplaceorder, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const earnruleplaceorder_changes = {};
      if (!updating_minimumOrderAmount && dirty & /*$rule*/
      1) {
        updating_minimumOrderAmount = true;
        earnruleplaceorder_changes.minimumOrderAmount = /*$rule*/
        ctx2[0].minimumOrderAmount;
        add_flush_callback(() => updating_minimumOrderAmount = false);
      }
      earnruleplaceorder.$set(earnruleplaceorder_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(earnruleplaceorder.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(earnruleplaceorder.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(earnruleplaceorder, detaching);
    }
  };
}
function create_default_slot_4$c(ctx) {
  let t_value = wp.i18n.__("Details", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_3$d(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_4$c] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      1048576) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_2$g(ctx) {
  let div;
  let settingsselect0;
  let updating_value;
  let t;
  let settingsselect1;
  let updating_value_1;
  let current;
  const settingsselect0_spread_levels = [
    /*$rule*/
    ctx[0].status,
    {
      items: Object.entries(
        /*$rule*/
        ctx[0].status.options
      ).map(func$8)
    }
  ];
  function settingsselect0_value_binding(value) {
    ctx[15](value);
  }
  let settingsselect0_props = {};
  for (let i = 0; i < settingsselect0_spread_levels.length; i += 1) {
    settingsselect0_props = assign(settingsselect0_props, settingsselect0_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].status.value !== void 0
  ) {
    settingsselect0_props.value = /*$rule*/
    ctx[0].status.value;
  }
  settingsselect0 = new Settings_select({ props: settingsselect0_props });
  binding_callbacks.push(() => bind(settingsselect0, "value", settingsselect0_value_binding));
  const settingsselect1_spread_levels = [
    { hidden: true },
    /*$rule*/
    ctx[0].type,
    {
      items: Object.entries(
        /*$rule*/
        ctx[0].type.options
      ).map(func_1$2)
    }
  ];
  function settingsselect1_value_binding(value) {
    ctx[16](value);
  }
  let settingsselect1_props = {};
  for (let i = 0; i < settingsselect1_spread_levels.length; i += 1) {
    settingsselect1_props = assign(settingsselect1_props, settingsselect1_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].type.value !== void 0
  ) {
    settingsselect1_props.value = /*$rule*/
    ctx[0].type.value;
  }
  settingsselect1 = new Settings_select({ props: settingsselect1_props });
  binding_callbacks.push(() => bind(settingsselect1, "value", settingsselect1_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsselect0.$$.fragment);
      t = space();
      create_component(settingsselect1.$$.fragment);
      attr(div, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect0, div, null);
      append(div, t);
      mount_component(settingsselect1, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsselect0_changes = dirty & /*$rule, Object*/
      1 ? get_spread_update(settingsselect0_spread_levels, [
        dirty & /*$rule*/
        1 && get_spread_object(
          /*$rule*/
          ctx2[0].status
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[0].status.options
          ).map(func$8)
        }
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsselect0_changes.value = /*$rule*/
        ctx2[0].status.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect0.$set(settingsselect0_changes);
      const settingsselect1_changes = dirty & /*$rule, Object*/
      1 ? get_spread_update(settingsselect1_spread_levels, [
        settingsselect1_spread_levels[0],
        dirty & /*$rule*/
        1 && get_spread_object(
          /*$rule*/
          ctx2[0].type
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[0].type.options
          ).map(func_1$2)
        }
      ]) : {};
      if (!updating_value_1 && dirty & /*$rule*/
      1) {
        updating_value_1 = true;
        settingsselect1_changes.value = /*$rule*/
        ctx2[0].type.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingsselect1.$set(settingsselect1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect0.$$.fragment, local);
      transition_in(settingsselect1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect0.$$.fragment, local);
      transition_out(settingsselect1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect0);
      destroy_component(settingsselect1);
    }
  };
}
function create_default_slot_1$i(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_3$d] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_2$g] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      1048576) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      1048577) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot$y(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$Y(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*$rule*/
    ctx[0] && /*$query*/
    ctx[1].isSuccess && /*$query*/
    ctx[1].data && create_if_block$n(ctx)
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
        /*$rule*/
        ctx2[0] && /*$query*/
        ctx2[1].isSuccess && /*$query*/
        ctx2[1].data
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*$rule, $query*/
          3) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$n(ctx2);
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
const func$8 = ([value, { label: name }]) => {
  return { value, name };
};
const func_1$2 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$W($$self, $$props, $$invalidate) {
  let ruleTypeLabel;
  let $rule;
  let $query;
  let $mutate;
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const params = useParams();
  const client = useQueryClient();
  const query = createQuery(derived(params, ($params) => ({
    queryKey: [QueryKeys.earnRuleById, $params.id],
    retry: false,
    queryFn: async () => {
      const data = await service2.getEarnRuleById({ id: $params.id.toString() });
      if (!(data == null ? void 0 : data.length)) {
        return null;
      }
      return data[0];
    },
    refetchOnWindowFocus: true,
    enabled: !!$params.id
  })));
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  const mutate = createMutation(upsertEarnRuleMutationConfig(client, {}, {
    onSuccessCb: () => client.refetchQueries({ queryKey: [QueryKeys.earnRules] })
  }));
  component_subscribe($$self, mutate, (value) => $$invalidate(3, $mutate = value));
  const rule = writable(null);
  component_subscribe($$self, rule, (value) => $$invalidate(0, $rule = value));
  function handleSave() {
    var _a;
    if (!$rule) {
      return;
    }
    $mutate.mutate({
      id: $rule.id,
      type: $rule.type.value,
      label: $rule.label.value,
      status: $rule.status.value,
      title: ((_a = $rule.title) == null ? void 0 : _a.value) ?? wp.i18n.__("New rule", "leat-crm"),
      startsAt: $rule.startsAt.value,
      expiresAt: $rule.expiresAt.value,
      minimumOrderAmount: $rule.minimumOrderAmount.value,
      credits: $rule.credits.value,
      socialHandle: $rule.socialHandle.value
    });
  }
  const click_handler2 = () => navigate("/loyalty-program");
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal($rule.title.value, value)) {
      $rule.title.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput_value_binding(value) {
    if ($$self.$$.not_equal($rule.label.value, value)) {
      $rule.label.value = value;
      rule.set($rule);
    }
  }
  function settingsinput_value_binding_1(value) {
    if ($$self.$$.not_equal($rule.credits.value, value)) {
      $rule.credits.value = value;
      rule.set($rule);
    }
  }
  function earnruleplaceorder_minimumOrderAmount_binding(value) {
    if ($$self.$$.not_equal($rule.minimumOrderAmount, value)) {
      $rule.minimumOrderAmount = value;
      rule.set($rule);
    }
  }
  function earnrulesocial_socialHandle_binding(value) {
    if ($$self.$$.not_equal($rule.socialHandle, value)) {
      $rule.socialHandle = value;
      rule.set($rule);
    }
  }
  function settingsselect0_value_binding(value) {
    if ($$self.$$.not_equal($rule.status.value, value)) {
      $rule.status.value = value;
      rule.set($rule);
    }
  }
  function settingsselect1_value_binding(value) {
    if ($$self.$$.not_equal($rule.type.value, value)) {
      $rule.type.value = value;
      rule.set($rule);
    }
  }
  $$self.$$.update = () => {
    var _a, _b, _c;
    if ($$self.$$.dirty & /*$query*/
    2) {
      if ($query.data && $query.isSuccess) {
        rule.set($query.data);
      }
    }
    if ($$self.$$.dirty & /*$rule*/
    1) {
      $$invalidate(2, ruleTypeLabel = ((_c = (_b = $rule == null ? void 0 : $rule.type) == null ? void 0 : _b.options[(_a = $rule == null ? void 0 : $rule.type) == null ? void 0 : _a.value]) == null ? void 0 : _c.label) ?? "");
    }
  };
  return [
    $rule,
    $query,
    ruleTypeLabel,
    $mutate,
    navigate,
    query,
    mutate,
    rule,
    handleSave,
    click_handler2,
    settingsinput_value_binding,
    settingstranslateableinput_value_binding,
    settingsinput_value_binding_1,
    earnruleplaceorder_minimumOrderAmount_binding,
    earnrulesocial_socialHandle_binding,
    settingsselect0_value_binding,
    settingsselect1_value_binding
  ];
}
class Page_earn_rules_id extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$W, create_fragment$Y, safe_not_equal, {});
  }
}
function create_fragment$X(ctx) {
  let svg;
  let path;
  let path_fill_value;
  let svg_class_value;
  return {
    c() {
      svg = svg_element("svg");
      path = svg_element("path");
      attr(path, "d", "M260.633 120.234C256.252 141.976 249.682 152.799 240.921 152.799C234.584 152.799 229.087 148.854 224.473 140.87C219.859 132.932 213.661 120.234 205.88 102.87C196.606 81.8492 188.078 64.6779 180.297 51.2569C172.516 37.8853 162.543 26.1 150.381 15.9505C138.171 5.8504 123.585 0.751709 106.531 0.751709C66.1304 0.751709 37.5648 28.4571 20.7431 83.8695C8.56966 124.043 1.84252 172.379 0.554243 228.78C0.43324 234.078 0.372738 236.727 1.39875 238.823C2.29091 240.645 3.79168 242.18 5.59324 243.114C7.66509 244.188 10.3571 244.188 15.7412 244.188H49.9832C55.1593 244.188 57.7474 244.188 59.7252 243.229C61.4991 242.37 62.8933 241.065 63.8691 239.353C64.9571 237.443 65.1344 234.786 65.489 229.472C66.8596 208.93 69.3476 191.708 72.9797 177.81C78.8046 155.347 86.5875 144.14 96.3253 144.14C103.13 144.14 109.001 148.132 113.848 156.069C118.693 164.054 125.264 177.426 133.558 196.282C146.234 227.403 159.374 251.838 172.982 269.587C186.634 287.336 205.135 296.187 228.48 296.187C267.948 296.187 295.536 268.673 311.379 213.646C322.875 173.602 329.307 125.116 330.648 68.1892C330.773 62.8745 330.836 60.2172 329.81 58.1199C328.918 56.2946 327.419 54.7603 325.615 53.8251C323.543 52.7506 320.846 52.7506 315.451 52.7506H281.752C276.521 52.7506 273.906 52.7506 271.908 53.7329C270.126 54.6091 268.711 55.9577 267.751 57.6963C266.675 59.6452 266.547 62.3124 266.293 67.6469C265.272 89.0324 263.387 106.563 260.633 120.234Z");
      attr(path, "fill", path_fill_value = /*style*/
      ctx[1] === "dark" ? "white" : "black");
      attr(svg, "class", svg_class_value = cn(
        "h-6",
        /*className*/
        ctx[0]
      ));
      attr(svg, "viewBox", "0 0 331 297");
      attr(svg, "fill", "none");
      attr(svg, "xmlns", "http://www.w3.org/2000/svg");
    },
    m(target, anchor) {
      insert(target, svg, anchor);
      append(svg, path);
    },
    p(ctx2, [dirty]) {
      if (dirty & /*style*/
      2 && path_fill_value !== (path_fill_value = /*style*/
      ctx2[1] === "dark" ? "white" : "black")) {
        attr(path, "fill", path_fill_value);
      }
      if (dirty & /*className*/
      1 && svg_class_value !== (svg_class_value = cn(
        "h-6",
        /*className*/
        ctx2[0]
      ))) {
        attr(svg, "class", svg_class_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(svg);
      }
    }
  };
}
function instance$V($$self, $$props, $$invalidate) {
  let { class: className = void 0 } = $$props;
  let { style = "light" } = $$props;
  $$self.$$set = ($$props2) => {
    if ("class" in $$props2)
      $$invalidate(0, className = $$props2.class);
    if ("style" in $$props2)
      $$invalidate(1, style = $$props2.style);
  };
  return [className, style];
}
class Settings_logo extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$V, create_fragment$X, safe_not_equal, { class: 0, style: 1 });
  }
}
function create_fragment$W(ctx) {
  let div1;
  let settingslogo;
  let t0;
  let div0;
  let h3;
  let t1;
  let t2;
  let p;
  let t3;
  let p_class_value;
  let t4;
  let current;
  settingslogo = new Settings_logo({ props: { class: "h-10 w-10 opacity-25" } });
  const default_slot_template = (
    /*#slots*/
    ctx[4].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      div1 = element("div");
      create_component(settingslogo.$$.fragment);
      t0 = space();
      div0 = element("div");
      h3 = element("h3");
      t1 = text(
        /*title*/
        ctx[0]
      );
      t2 = space();
      p = element("p");
      t3 = text(
        /*description*/
        ctx[1]
      );
      t4 = space();
      if (default_slot)
        default_slot.c();
      attr(h3, "class", "text-lg font-semibold");
      attr(p, "class", p_class_value = cn(
        "mt-2 max-w-[60ch] text-sm",
        /*$$slots*/
        ctx[2].default && "mb-4"
      ));
      attr(div0, "class", "text-center");
      attr(div1, "class", "text-foreground/60 flex h-60 flex-col items-center justify-center gap-y-4 p-6 text-sm");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      mount_component(settingslogo, div1, null);
      append(div1, t0);
      append(div1, div0);
      append(div0, h3);
      append(h3, t1);
      append(div0, t2);
      append(div0, p);
      append(p, t3);
      append(div0, t4);
      if (default_slot) {
        default_slot.m(div0, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (!current || dirty & /*title*/
      1)
        set_data(
          t1,
          /*title*/
          ctx2[0]
        );
      if (!current || dirty & /*description*/
      2)
        set_data(
          t3,
          /*description*/
          ctx2[1]
        );
      if (!current || dirty & /*$$slots*/
      4 && p_class_value !== (p_class_value = cn(
        "mt-2 max-w-[60ch] text-sm",
        /*$$slots*/
        ctx2[2].default && "mb-4"
      ))) {
        attr(p, "class", p_class_value);
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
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
      transition_in(settingslogo.$$.fragment, local);
      transition_in(default_slot, local);
      current = true;
    },
    o(local) {
      transition_out(settingslogo.$$.fragment, local);
      transition_out(default_slot, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingslogo);
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$U($$self, $$props, $$invalidate) {
  let { $$slots: slots = {}, $$scope } = $$props;
  const $$slots = compute_slots(slots);
  let { title = wp.i18n.__("Nothing here yet", "leat") } = $$props;
  let { description = wp.i18n.__("Once you start adding rules, they will appear here.", "leat") } = $$props;
  $$self.$$set = ($$props2) => {
    if ("title" in $$props2)
      $$invalidate(0, title = $$props2.title);
    if ("description" in $$props2)
      $$invalidate(1, description = $$props2.description);
    if ("$$scope" in $$props2)
      $$invalidate(3, $$scope = $$props2.$$scope);
  };
  return [title, description, $$slots, $$scope, slots];
}
class Table_empty_state extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$U, create_fragment$W, safe_not_equal, { title: 0, description: 1 });
  }
}
function create_default_slot$x(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$V(ctx) {
  let dialogprimitive_title;
  let current;
  const dialogprimitive_title_spread_levels = [
    {
      class: cn(
        "text-lg font-semibold leading-none tracking-tight",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let dialogprimitive_title_props = {
    $$slots: { default: [create_default_slot$x] },
    $$scope: { ctx }
  };
  for (let i = 0; i < dialogprimitive_title_spread_levels.length; i += 1) {
    dialogprimitive_title_props = assign(dialogprimitive_title_props, dialogprimitive_title_spread_levels[i]);
  }
  dialogprimitive_title = new Dialog_title$1({ props: dialogprimitive_title_props });
  return {
    c() {
      create_component(dialogprimitive_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialogprimitive_title, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const dialogprimitive_title_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(dialogprimitive_title_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "text-lg font-semibold leading-none tracking-tight",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      8) {
        dialogprimitive_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialogprimitive_title.$set(dialogprimitive_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialogprimitive_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialogprimitive_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dialogprimitive_title, detaching);
    }
  };
}
function instance$T($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(3, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, $$scope];
}
class Dialog_title extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$T, create_fragment$V, safe_not_equal, { class: 0 });
  }
}
function create_default_slot$w(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[1].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$U(ctx) {
  let dialogprimitive_portal;
  let current;
  const dialogprimitive_portal_spread_levels = [
    /*$$restProps*/
    ctx[0]
  ];
  let dialogprimitive_portal_props = {
    $$slots: { default: [create_default_slot$w] },
    $$scope: { ctx }
  };
  for (let i = 0; i < dialogprimitive_portal_spread_levels.length; i += 1) {
    dialogprimitive_portal_props = assign(dialogprimitive_portal_props, dialogprimitive_portal_spread_levels[i]);
  }
  dialogprimitive_portal = new Dialog_portal$1({ props: dialogprimitive_portal_props });
  return {
    c() {
      create_component(dialogprimitive_portal.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialogprimitive_portal, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const dialogprimitive_portal_changes = dirty & /*$$restProps*/
      1 ? get_spread_update(dialogprimitive_portal_spread_levels, [get_spread_object(
        /*$$restProps*/
        ctx2[0]
      )]) : {};
      if (dirty & /*$$scope*/
      4) {
        dialogprimitive_portal_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialogprimitive_portal.$set(dialogprimitive_portal_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialogprimitive_portal.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialogprimitive_portal.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dialogprimitive_portal, detaching);
    }
  };
}
function instance$S($$self, $$props, $$invalidate) {
  const omit_props_names = [];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(0, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [$$restProps, slots, $$scope];
}
class Dialog_portal extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$S, create_fragment$U, safe_not_equal, {});
  }
}
function create_fragment$T(ctx) {
  let div;
  let div_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let div_levels = [
    {
      class: div_class_value = cn(
        "flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let div_data = {};
  for (let i = 0; i < div_levels.length; i += 1) {
    div_data = assign(div_data, div_levels[i]);
  }
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      set_attributes(div, div_data);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(div, div_data = get_spread_update(div_levels, [
        (!current || dirty & /*className*/
        1 && div_class_value !== (div_class_value = cn(
          "flex flex-col-reverse sm:flex-row sm:justify-end sm:space-x-2",
          /*className*/
          ctx2[0]
        ))) && { class: div_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$R($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Dialog_footer extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$R, create_fragment$T, safe_not_equal, { class: 0 });
  }
}
function create_fragment$S(ctx) {
  let div;
  let div_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let div_levels = [
    {
      class: div_class_value = cn(
        "flex flex-col space-y-1.5 text-center sm:text-left",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let div_data = {};
  for (let i = 0; i < div_levels.length; i += 1) {
    div_data = assign(div_data, div_levels[i]);
  }
  return {
    c() {
      div = element("div");
      if (default_slot)
        default_slot.c();
      set_attributes(div, div_data);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (default_slot) {
        default_slot.m(div, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(div, div_data = get_spread_update(div_levels, [
        (!current || dirty & /*className*/
        1 && div_class_value !== (div_class_value = cn(
          "flex flex-col space-y-1.5 text-center sm:text-left",
          /*className*/
          ctx2[0]
        ))) && { class: div_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$Q($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Dialog_header extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$Q, create_fragment$S, safe_not_equal, { class: 0 });
  }
}
function create_fragment$R(ctx) {
  let dialogprimitive_overlay;
  let current;
  const dialogprimitive_overlay_spread_levels = [
    { transition: (
      /*transition*/
      ctx[1]
    ) },
    {
      transitionConfig: (
        /*transitionConfig*/
        ctx[2]
      )
    },
    {
      class: cn(
        "bg-background/80 fixed inset-0 z-50 backdrop-blur-sm",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[3]
  ];
  let dialogprimitive_overlay_props = {};
  for (let i = 0; i < dialogprimitive_overlay_spread_levels.length; i += 1) {
    dialogprimitive_overlay_props = assign(dialogprimitive_overlay_props, dialogprimitive_overlay_spread_levels[i]);
  }
  dialogprimitive_overlay = new Dialog_overlay$1({ props: dialogprimitive_overlay_props });
  return {
    c() {
      create_component(dialogprimitive_overlay.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialogprimitive_overlay, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const dialogprimitive_overlay_changes = dirty & /*transition, transitionConfig, className, $$restProps*/
      15 ? get_spread_update(dialogprimitive_overlay_spread_levels, [
        dirty & /*transition*/
        2 && { transition: (
          /*transition*/
          ctx2[1]
        ) },
        dirty & /*transitionConfig*/
        4 && {
          transitionConfig: (
            /*transitionConfig*/
            ctx2[2]
          )
        },
        dirty & /*className*/
        1 && {
          class: cn(
            "bg-background/80 fixed inset-0 z-50 backdrop-blur-sm",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        8 && get_spread_object(
          /*$$restProps*/
          ctx2[3]
        )
      ]) : {};
      dialogprimitive_overlay.$set(dialogprimitive_overlay_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialogprimitive_overlay.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialogprimitive_overlay.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dialogprimitive_overlay, detaching);
    }
  };
}
function instance$P($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "transition", "transitionConfig"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { transition = fade } = $$props;
  let { transitionConfig = { duration: 150 } } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("transition" in $$new_props)
      $$invalidate(1, transition = $$new_props.transition);
    if ("transitionConfig" in $$new_props)
      $$invalidate(2, transitionConfig = $$new_props.transitionConfig);
  };
  return [className, transition, transitionConfig, $$restProps];
}
class Dialog_overlay extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$P, create_fragment$R, safe_not_equal, {
      class: 0,
      transition: 1,
      transitionConfig: 2
    });
  }
}
function create_default_slot_2$f(ctx) {
  let x;
  let t0;
  let span;
  let current;
  x = new X({ props: { class: "h-4 w-4" } });
  return {
    c() {
      create_component(x.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = "Close";
      attr(span, "class", "sr-only");
    },
    m(target, anchor) {
      mount_component(x, target, anchor);
      insert(target, t0, anchor);
      insert(target, span, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(x.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(x.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
      }
      destroy_component(x, detaching);
    }
  };
}
function create_default_slot_1$h(ctx) {
  let t;
  let dialogprimitive_close;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[4].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[5],
    null
  );
  dialogprimitive_close = new Dialog_close({
    props: {
      class: "ring-offset-background focus:ring-ring data-[state=open]:bg-accent data-[state=open]:text-muted-foreground absolute right-4 top-4 rounded-sm opacity-70 transition-opacity hover:opacity-100 focus:outline-none focus:ring-2 focus:ring-offset-2 disabled:pointer-events-none",
      $$slots: { default: [create_default_slot_2$f] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      if (default_slot)
        default_slot.c();
      t = space();
      create_component(dialogprimitive_close.$$.fragment);
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      insert(target, t, anchor);
      mount_component(dialogprimitive_close, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        32)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[5],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[5]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[5],
              dirty,
              null
            ),
            null
          );
        }
      }
      const dialogprimitive_close_changes = {};
      if (dirty & /*$$scope*/
      32) {
        dialogprimitive_close_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialogprimitive_close.$set(dialogprimitive_close_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(default_slot, local);
      transition_in(dialogprimitive_close.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(default_slot, local);
      transition_out(dialogprimitive_close.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      if (default_slot)
        default_slot.d(detaching);
      destroy_component(dialogprimitive_close, detaching);
    }
  };
}
function create_default_slot$v(ctx) {
  let dialog_overlay;
  let t;
  let dialogprimitive_content;
  let current;
  dialog_overlay = new Dialog_overlay({});
  const dialogprimitive_content_spread_levels = [
    { transition: (
      /*transition*/
      ctx[1]
    ) },
    {
      transitionConfig: (
        /*transitionConfig*/
        ctx[2]
      )
    },
    {
      class: cn(
        "bg-background fixed left-[50%] top-[50%] z-50 grid w-full max-w-lg translate-x-[-50%] translate-y-[-50%] gap-4 border p-6 shadow-lg sm:rounded-lg md:w-full",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[3]
  ];
  let dialogprimitive_content_props = {
    $$slots: { default: [create_default_slot_1$h] },
    $$scope: { ctx }
  };
  for (let i = 0; i < dialogprimitive_content_spread_levels.length; i += 1) {
    dialogprimitive_content_props = assign(dialogprimitive_content_props, dialogprimitive_content_spread_levels[i]);
  }
  dialogprimitive_content = new Dialog_content$1({ props: dialogprimitive_content_props });
  return {
    c() {
      create_component(dialog_overlay.$$.fragment);
      t = space();
      create_component(dialogprimitive_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialog_overlay, target, anchor);
      insert(target, t, anchor);
      mount_component(dialogprimitive_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dialogprimitive_content_changes = dirty & /*transition, transitionConfig, className, $$restProps*/
      15 ? get_spread_update(dialogprimitive_content_spread_levels, [
        dirty & /*transition*/
        2 && { transition: (
          /*transition*/
          ctx2[1]
        ) },
        dirty & /*transitionConfig*/
        4 && {
          transitionConfig: (
            /*transitionConfig*/
            ctx2[2]
          )
        },
        dirty & /*className*/
        1 && {
          class: cn(
            "bg-background fixed left-[50%] top-[50%] z-50 grid w-full max-w-lg translate-x-[-50%] translate-y-[-50%] gap-4 border p-6 shadow-lg sm:rounded-lg md:w-full",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        8 && get_spread_object(
          /*$$restProps*/
          ctx2[3]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      32) {
        dialogprimitive_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialogprimitive_content.$set(dialogprimitive_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialog_overlay.$$.fragment, local);
      transition_in(dialogprimitive_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialog_overlay.$$.fragment, local);
      transition_out(dialogprimitive_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(dialog_overlay, detaching);
      destroy_component(dialogprimitive_content, detaching);
    }
  };
}
function create_fragment$Q(ctx) {
  let dialog_portal;
  let current;
  dialog_portal = new Dialog_portal({
    props: {
      $$slots: { default: [create_default_slot$v] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(dialog_portal.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialog_portal, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const dialog_portal_changes = {};
      if (dirty & /*$$scope, transition, transitionConfig, className, $$restProps*/
      47) {
        dialog_portal_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_portal.$set(dialog_portal_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialog_portal.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialog_portal.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dialog_portal, detaching);
    }
  };
}
function instance$O($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "transition", "transitionConfig"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { transition = flyAndScale } = $$props;
  let { transitionConfig = { duration: 200 } } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("transition" in $$new_props)
      $$invalidate(1, transition = $$new_props.transition);
    if ("transitionConfig" in $$new_props)
      $$invalidate(2, transitionConfig = $$new_props.transitionConfig);
    if ("$$scope" in $$new_props)
      $$invalidate(5, $$scope = $$new_props.$$scope);
  };
  return [className, transition, transitionConfig, $$restProps, slots, $$scope];
}
class Dialog_content extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$O, create_fragment$Q, safe_not_equal, {
      class: 0,
      transition: 1,
      transitionConfig: 2
    });
  }
}
const Root$2 = Dialog;
const Trigger$2 = Dialog_trigger;
function create_fragment$P(ctx) {
  let div;
  let table;
  let table_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let table_levels = [
    {
      class: table_class_value = cn(
        "w-full caption-bottom text-sm",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let table_data = {};
  for (let i = 0; i < table_levels.length; i += 1) {
    table_data = assign(table_data, table_levels[i]);
  }
  return {
    c() {
      div = element("div");
      table = element("table");
      if (default_slot)
        default_slot.c();
      set_attributes(table, table_data);
      attr(div, "class", "relative w-full overflow-auto");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, table);
      if (default_slot) {
        default_slot.m(table, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(table, table_data = get_spread_update(table_levels, [
        (!current || dirty & /*className*/
        1 && table_class_value !== (table_class_value = cn(
          "w-full caption-bottom text-sm",
          /*className*/
          ctx2[0]
        ))) && { class: table_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(div);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$N($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Table extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$N, create_fragment$P, safe_not_equal, { class: 0 });
  }
}
function create_fragment$O(ctx) {
  let tbody;
  let tbody_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let tbody_levels = [
    {
      class: tbody_class_value = cn(
        "[&_tr:last-child]:border-0",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let tbody_data = {};
  for (let i = 0; i < tbody_levels.length; i += 1) {
    tbody_data = assign(tbody_data, tbody_levels[i]);
  }
  return {
    c() {
      tbody = element("tbody");
      if (default_slot)
        default_slot.c();
      set_attributes(tbody, tbody_data);
    },
    m(target, anchor) {
      insert(target, tbody, anchor);
      if (default_slot) {
        default_slot.m(tbody, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(tbody, tbody_data = get_spread_update(tbody_levels, [
        (!current || dirty & /*className*/
        1 && tbody_class_value !== (tbody_class_value = cn(
          "[&_tr:last-child]:border-0",
          /*className*/
          ctx2[0]
        ))) && { class: tbody_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(tbody);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$M($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Table_body extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$M, create_fragment$O, safe_not_equal, { class: 0 });
  }
}
function create_fragment$N(ctx) {
  let td;
  let td_class_value;
  let current;
  let mounted;
  let dispose;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let td_levels = [
    {
      class: td_class_value = cn(
        "p-4 align-middle [&:has([role=checkbox])]:pr-0",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let td_data = {};
  for (let i = 0; i < td_levels.length; i += 1) {
    td_data = assign(td_data, td_levels[i]);
  }
  return {
    c() {
      td = element("td");
      if (default_slot)
        default_slot.c();
      set_attributes(td, td_data);
    },
    m(target, anchor) {
      insert(target, td, anchor);
      if (default_slot) {
        default_slot.m(td, null);
      }
      current = true;
      if (!mounted) {
        dispose = [
          listen(
            td,
            "click",
            /*click_handler*/
            ctx[4]
          ),
          listen(
            td,
            "keydown",
            /*keydown_handler*/
            ctx[5]
          )
        ];
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(td, td_data = get_spread_update(td_levels, [
        (!current || dirty & /*className*/
        1 && td_class_value !== (td_class_value = cn(
          "p-4 align-middle [&:has([role=checkbox])]:pr-0",
          /*className*/
          ctx2[0]
        ))) && { class: td_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(td);
      }
      if (default_slot)
        default_slot.d(detaching);
      mounted = false;
      run_all(dispose);
    }
  };
}
function instance$L($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots, click_handler2, keydown_handler];
}
class Table_cell extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$L, create_fragment$N, safe_not_equal, { class: 0 });
  }
}
function create_fragment$M(ctx) {
  let th;
  let th_class_value;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let th_levels = [
    {
      class: th_class_value = cn(
        "text-muted-foreground h-12 px-4 text-left align-middle font-medium [&:has([role=checkbox])]:pr-0",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let th_data = {};
  for (let i = 0; i < th_levels.length; i += 1) {
    th_data = assign(th_data, th_levels[i]);
  }
  return {
    c() {
      th = element("th");
      if (default_slot)
        default_slot.c();
      set_attributes(th, th_data);
    },
    m(target, anchor) {
      insert(target, th, anchor);
      if (default_slot) {
        default_slot.m(th, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(th, th_data = get_spread_update(th_levels, [
        (!current || dirty & /*className*/
        1 && th_class_value !== (th_class_value = cn(
          "text-muted-foreground h-12 px-4 text-left align-middle font-medium [&:has([role=checkbox])]:pr-0",
          /*className*/
          ctx2[0]
        ))) && { class: th_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(th);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$K($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots];
}
class Table_head extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$K, create_fragment$M, safe_not_equal, { class: 0 });
  }
}
function create_fragment$L(ctx) {
  let thead;
  let thead_class_value;
  let current;
  let mounted;
  let dispose;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let thead_levels = [
    {
      class: thead_class_value = cn(
        "[&_tr]:border-b",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let thead_data = {};
  for (let i = 0; i < thead_levels.length; i += 1) {
    thead_data = assign(thead_data, thead_levels[i]);
  }
  return {
    c() {
      thead = element("thead");
      if (default_slot)
        default_slot.c();
      set_attributes(thead, thead_data);
    },
    m(target, anchor) {
      insert(target, thead, anchor);
      if (default_slot) {
        default_slot.m(thead, null);
      }
      current = true;
      if (!mounted) {
        dispose = [
          listen(
            thead,
            "click",
            /*click_handler*/
            ctx[4]
          ),
          listen(
            thead,
            "keydown",
            /*keydown_handler*/
            ctx[5]
          )
        ];
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(thead, thead_data = get_spread_update(thead_levels, [
        (!current || dirty & /*className*/
        1 && thead_class_value !== (thead_class_value = cn(
          "[&_tr]:border-b",
          /*className*/
          ctx2[0]
        ))) && { class: thead_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(thead);
      }
      if (default_slot)
        default_slot.d(detaching);
      mounted = false;
      run_all(dispose);
    }
  };
}
function instance$J($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots, click_handler2, keydown_handler];
}
class Table_header extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$J, create_fragment$L, safe_not_equal, { class: 0 });
  }
}
function create_fragment$K(ctx) {
  let tr;
  let tr_class_value;
  let current;
  let mounted;
  let dispose;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[2],
    null
  );
  let tr_levels = [
    {
      class: tr_class_value = cn(
        "hover:bg-muted/50 data-[state=selected]:bg-muted border-b transition-colors",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let tr_data = {};
  for (let i = 0; i < tr_levels.length; i += 1) {
    tr_data = assign(tr_data, tr_levels[i]);
  }
  return {
    c() {
      tr = element("tr");
      if (default_slot)
        default_slot.c();
      set_attributes(tr, tr_data);
    },
    m(target, anchor) {
      insert(target, tr, anchor);
      if (default_slot) {
        default_slot.m(tr, null);
      }
      current = true;
      if (!mounted) {
        dispose = [
          listen(
            tr,
            "click",
            /*click_handler*/
            ctx[4]
          ),
          listen(
            tr,
            "keydown",
            /*keydown_handler*/
            ctx[5]
          )
        ];
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        4)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[2],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[2]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[2],
              dirty,
              null
            ),
            null
          );
        }
      }
      set_attributes(tr, tr_data = get_spread_update(tr_levels, [
        (!current || dirty & /*className*/
        1 && tr_class_value !== (tr_class_value = cn(
          "hover:bg-muted/50 data-[state=selected]:bg-muted border-b transition-colors",
          /*className*/
          ctx2[0]
        ))) && { class: tr_class_value },
        dirty & /*$$restProps*/
        2 && /*$$restProps*/
        ctx2[1]
      ]));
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
        detach(tr);
      }
      if (default_slot)
        default_slot.d(detaching);
      mounted = false;
      run_all(dispose);
    }
  };
}
function instance$I($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  function click_handler2(event) {
    bubble.call(this, $$self, event);
  }
  function keydown_handler(event) {
    bubble.call(this, $$self, event);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(2, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, $$scope, slots, click_handler2, keydown_handler];
}
class Table_row extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$I, create_fragment$K, safe_not_equal, { class: 0 });
  }
}
function get_each_context$c(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[21] = list[i];
  return child_ctx;
}
function get_each_context_1$2(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[24] = list[i];
  return child_ctx;
}
function create_default_slot_31(ctx) {
  let t_value = wp.i18n.__("Earn rules overview") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_30(ctx) {
  let t_value = wp.i18n.__("Add earn rule") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_29(ctx) {
  let t_value = wp.i18n.__("Add earn rule") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_28(ctx) {
  let dialog_title;
  let current;
  dialog_title = new Dialog_title({
    props: {
      $$slots: { default: [create_default_slot_29] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(dialog_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialog_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dialog_title_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        dialog_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_title.$set(dialog_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialog_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialog_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(dialog_title, detaching);
    }
  };
}
function create_if_block_2$9(ctx) {
  let div;
  let t;
  return {
    c() {
      div = element("div");
      t = text(
        /*titleError*/
        ctx[4]
      );
      attr(div, "class", "mt-2 text-red-600");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*titleError*/
      16)
        set_data(
          t,
          /*titleError*/
          ctx2[4]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_default_slot_27(ctx) {
  let t0_value = wp.i18n.__("Title (Only visible to you)") + "";
  let t0;
  let t1;
  let if_block_anchor;
  let if_block = (
    /*titleError*/
    ctx[4] && create_if_block_2$9(ctx)
  );
  return {
    c() {
      t0 = text(t0_value);
      t1 = space();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (
        /*titleError*/
        ctx2[4]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_2$9(ctx2);
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_if_block_1$b(ctx) {
  let div;
  let t;
  return {
    c() {
      div = element("div");
      t = text(
        /*ruleTypeError*/
        ctx[5]
      );
      attr(div, "class", "mt-2 text-red-600");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*ruleTypeError*/
      32)
        set_data(
          t,
          /*ruleTypeError*/
          ctx2[5]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_default_slot_26(ctx) {
  let t0_value = wp.i18n.__("Rule type") + "";
  let t0;
  let t1;
  let if_block_anchor;
  let if_block = (
    /*ruleTypeError*/
    ctx[5] && create_if_block_1$b(ctx)
  );
  return {
    c() {
      t0 = text(t0_value);
      t1 = space();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (
        /*ruleTypeError*/
        ctx2[5]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_1$b(ctx2);
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_default_slot_25(ctx) {
  let select_value_1;
  let current;
  select_value_1 = new Value({
    props: { placeholder: wp.i18n.__("Select type") }
  });
  return {
    c() {
      create_component(select_value_1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_value_1, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(select_value_1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_value_1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_value_1, detaching);
    }
  };
}
function create_default_slot_24(ctx) {
  let t_value = wp.i18n.__("Select type") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_23(ctx) {
  let t0_value = (
    /*type*/
    ctx[24].label + ""
  );
  let t0;
  let t1;
  return {
    c() {
      t0 = text(t0_value);
      t1 = space();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*allowedRules*/
      64 && t0_value !== (t0_value = /*type*/
      ctx2[24].label + ""))
        set_data(t0, t0_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
    }
  };
}
function create_each_block_1$2(ctx) {
  let select_item;
  let current;
  select_item = new Select_item({
    props: {
      value: (
        /*type*/
        ctx[24].value
      ),
      label: (
        /*type*/
        ctx[24].label
      ),
      $$slots: { default: [create_default_slot_23] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_item.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_item, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_item_changes = {};
      if (dirty & /*allowedRules*/
      64)
        select_item_changes.value = /*type*/
        ctx2[24].value;
      if (dirty & /*allowedRules*/
      64)
        select_item_changes.label = /*type*/
        ctx2[24].label;
      if (dirty & /*$$scope, allowedRules*/
      134217792) {
        select_item_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_item.$set(select_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_item, detaching);
    }
  };
}
function create_default_slot_22(ctx) {
  let select_label;
  let t;
  let each_1_anchor;
  let current;
  select_label = new Select_label({
    props: {
      $$slots: { default: [create_default_slot_24] },
      $$scope: { ctx }
    }
  });
  let each_value_1 = ensure_array_like(
    /*allowedRules*/
    ctx[6]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value_1.length; i += 1) {
    each_blocks[i] = create_each_block_1$2(get_each_context_1$2(ctx, each_value_1, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      create_component(select_label.$$.fragment);
      t = space();
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      each_1_anchor = empty();
    },
    m(target, anchor) {
      mount_component(select_label, target, anchor);
      insert(target, t, anchor);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(target, anchor);
        }
      }
      insert(target, each_1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_label_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        select_label_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_label.$set(select_label_changes);
      if (dirty & /*allowedRules*/
      64) {
        each_value_1 = ensure_array_like(
          /*allowedRules*/
          ctx2[6]
        );
        let i;
        for (i = 0; i < each_value_1.length; i += 1) {
          const child_ctx = get_each_context_1$2(ctx2, each_value_1, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block_1$2(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(each_1_anchor.parentNode, each_1_anchor);
          }
        }
        group_outros();
        for (i = each_value_1.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(select_label.$$.fragment, local);
      for (let i = 0; i < each_value_1.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      transition_out(select_label.$$.fragment, local);
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(each_1_anchor);
      }
      destroy_component(select_label, detaching);
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_default_slot_21(ctx) {
  let select_group;
  let current;
  select_group = new Group({
    props: {
      $$slots: { default: [create_default_slot_22] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(select_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_group, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_group_changes = {};
      if (dirty & /*$$scope, allowedRules*/
      134217792) {
        select_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_group.$set(select_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(select_group, detaching);
    }
  };
}
function create_default_slot_20(ctx) {
  let select_trigger;
  let t0;
  let select_content;
  let t1;
  let select_input;
  let current;
  select_trigger = new Select_trigger({
    props: {
      class: "w-[180px]",
      $$slots: { default: [create_default_slot_25] },
      $$scope: { ctx }
    }
  });
  select_content = new Select_content({
    props: {
      $$slots: { default: [create_default_slot_21] },
      $$scope: { ctx }
    }
  });
  select_input = new Input2({ props: { name: "ruleType" } });
  return {
    c() {
      create_component(select_trigger.$$.fragment);
      t0 = space();
      create_component(select_content.$$.fragment);
      t1 = space();
      create_component(select_input.$$.fragment);
    },
    m(target, anchor) {
      mount_component(select_trigger, target, anchor);
      insert(target, t0, anchor);
      mount_component(select_content, target, anchor);
      insert(target, t1, anchor);
      mount_component(select_input, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const select_trigger_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        select_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_trigger.$set(select_trigger_changes);
      const select_content_changes = {};
      if (dirty & /*$$scope, allowedRules*/
      134217792) {
        select_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      select_content.$set(select_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(select_trigger.$$.fragment, local);
      transition_in(select_content.$$.fragment, local);
      transition_in(select_input.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(select_trigger.$$.fragment, local);
      transition_out(select_content.$$.fragment, local);
      transition_out(select_input.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(select_trigger, detaching);
      destroy_component(select_content, detaching);
      destroy_component(select_input, detaching);
    }
  };
}
function create_default_slot_19(ctx) {
  let t_value = wp.i18n.__("Create") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_18(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      type: "submit",
      $$slots: { default: [create_default_slot_19] },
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
      if (dirty & /*$$scope*/
      134217728) {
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
function create_default_slot_17(ctx) {
  let dialog_header;
  let t0;
  let form;
  let div2;
  let div0;
  let label0;
  let t1;
  let input;
  let updating_value;
  let t2;
  let div1;
  let label1;
  let t3;
  let select_root;
  let updating_selected;
  let t4;
  let dialog_footer;
  let current;
  let mounted;
  let dispose;
  dialog_header = new Dialog_header({
    props: {
      $$slots: { default: [create_default_slot_28] },
      $$scope: { ctx }
    }
  });
  label0 = new Label({
    props: {
      for: "title",
      $$slots: { default: [create_default_slot_27] },
      $$scope: { ctx }
    }
  });
  function input_value_binding(value) {
    ctx[12](value);
  }
  let input_props = { class: "col-span-3", name: "title" };
  if (
    /*title*/
    ctx[2] !== void 0
  ) {
    input_props.value = /*title*/
    ctx[2];
  }
  input = new Input$1({ props: input_props });
  binding_callbacks.push(() => bind(input, "value", input_value_binding));
  label1 = new Label({
    props: {
      for: "ruleType",
      $$slots: { default: [create_default_slot_26] },
      $$scope: { ctx }
    }
  });
  function select_root_selected_binding(value) {
    ctx[14](value);
  }
  let select_root_props = {
    name: "ruleType",
    items: (
      /*ruleTypes*/
      ctx[10].filter(
        /*func*/
        ctx[13]
      )
    ),
    $$slots: { default: [create_default_slot_20] },
    $$scope: { ctx }
  };
  if (
    /*selected*/
    ctx[3] !== void 0
  ) {
    select_root_props.selected = /*selected*/
    ctx[3];
  }
  select_root = new Root$3({ props: select_root_props });
  binding_callbacks.push(() => bind(select_root, "selected", select_root_selected_binding));
  dialog_footer = new Dialog_footer({
    props: {
      $$slots: { default: [create_default_slot_18] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(dialog_header.$$.fragment);
      t0 = space();
      form = element("form");
      div2 = element("div");
      div0 = element("div");
      create_component(label0.$$.fragment);
      t1 = space();
      create_component(input.$$.fragment);
      t2 = space();
      div1 = element("div");
      create_component(label1.$$.fragment);
      t3 = space();
      create_component(select_root.$$.fragment);
      t4 = space();
      create_component(dialog_footer.$$.fragment);
      attr(div0, "class", "grid gap-3");
      attr(div1, "class", "grid gap-3");
      attr(div2, "class", "grid gap-4 py-4");
    },
    m(target, anchor) {
      mount_component(dialog_header, target, anchor);
      insert(target, t0, anchor);
      insert(target, form, anchor);
      append(form, div2);
      append(div2, div0);
      mount_component(label0, div0, null);
      append(div0, t1);
      mount_component(input, div0, null);
      append(div2, t2);
      append(div2, div1);
      mount_component(label1, div1, null);
      append(div1, t3);
      mount_component(select_root, div1, null);
      append(form, t4);
      mount_component(dialog_footer, form, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleCreateRule*/
          ctx[11]
        );
        mounted = true;
      }
    },
    p(ctx2, dirty) {
      const dialog_header_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        dialog_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_header.$set(dialog_header_changes);
      const label0_changes = {};
      if (dirty & /*$$scope, titleError*/
      134217744) {
        label0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      label0.$set(label0_changes);
      const input_changes = {};
      if (!updating_value && dirty & /*title*/
      4) {
        updating_value = true;
        input_changes.value = /*title*/
        ctx2[2];
        add_flush_callback(() => updating_value = false);
      }
      input.$set(input_changes);
      const label1_changes = {};
      if (dirty & /*$$scope, ruleTypeError*/
      134217760) {
        label1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      label1.$set(label1_changes);
      const select_root_changes = {};
      if (dirty & /*existingRuleTypes*/
      1)
        select_root_changes.items = /*ruleTypes*/
        ctx2[10].filter(
          /*func*/
          ctx2[13]
        );
      if (dirty & /*$$scope, allowedRules*/
      134217792) {
        select_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_selected && dirty & /*selected*/
      8) {
        updating_selected = true;
        select_root_changes.selected = /*selected*/
        ctx2[3];
        add_flush_callback(() => updating_selected = false);
      }
      select_root.$set(select_root_changes);
      const dialog_footer_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        dialog_footer_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_footer.$set(dialog_footer_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialog_header.$$.fragment, local);
      transition_in(label0.$$.fragment, local);
      transition_in(input.$$.fragment, local);
      transition_in(label1.$$.fragment, local);
      transition_in(select_root.$$.fragment, local);
      transition_in(dialog_footer.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialog_header.$$.fragment, local);
      transition_out(label0.$$.fragment, local);
      transition_out(input.$$.fragment, local);
      transition_out(label1.$$.fragment, local);
      transition_out(select_root.$$.fragment, local);
      transition_out(dialog_footer.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(form);
      }
      destroy_component(dialog_header, detaching);
      destroy_component(label0);
      destroy_component(input);
      destroy_component(label1);
      destroy_component(select_root);
      destroy_component(dialog_footer);
      mounted = false;
      dispose();
    }
  };
}
function create_default_slot_16$2(ctx) {
  let dialog_trigger;
  let t;
  let dialog_content;
  let current;
  dialog_trigger = new Trigger$2({
    props: {
      class: buttonVariants({ variant: "default", size: "sm" }),
      $$slots: { default: [create_default_slot_30] },
      $$scope: { ctx }
    }
  });
  dialog_content = new Dialog_content({
    props: {
      $$slots: { default: [create_default_slot_17] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(dialog_trigger.$$.fragment);
      t = space();
      create_component(dialog_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(dialog_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(dialog_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const dialog_trigger_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        dialog_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_trigger.$set(dialog_trigger_changes);
      const dialog_content_changes = {};
      if (dirty & /*$$scope, existingRuleTypes, selected, allowedRules, ruleTypeError, title, titleError*/
      134217853) {
        dialog_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_content.$set(dialog_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(dialog_trigger.$$.fragment, local);
      transition_in(dialog_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(dialog_trigger.$$.fragment, local);
      transition_out(dialog_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(dialog_trigger, detaching);
      destroy_component(dialog_content, detaching);
    }
  };
}
function create_default_slot_15$2(ctx) {
  let div0;
  let card_title;
  let t;
  let div1;
  let dialog_root;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_31] },
      $$scope: { ctx }
    }
  });
  dialog_root = new Root$2({
    props: {
      $$slots: { default: [create_default_slot_16$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div0 = element("div");
      create_component(card_title.$$.fragment);
      t = space();
      div1 = element("div");
      create_component(dialog_root.$$.fragment);
      attr(div0, "class", "grid gap-2");
      attr(div1, "class", "flex items-center justify-between gap-2");
    },
    m(target, anchor) {
      insert(target, div0, anchor);
      mount_component(card_title, div0, null);
      insert(target, t, anchor);
      insert(target, div1, anchor);
      mount_component(dialog_root, div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const dialog_root_changes = {};
      if (dirty & /*$$scope, existingRuleTypes, selected, allowedRules, ruleTypeError, title, titleError*/
      134217853) {
        dialog_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      dialog_root.$set(dialog_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(dialog_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(dialog_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div0);
        detach(t);
        detach(div1);
      }
      destroy_component(card_title);
      destroy_component(dialog_root);
    }
  };
}
function create_else_block$b(ctx) {
  let card_content;
  let current;
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_14$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_content_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_content, detaching);
    }
  };
}
function create_if_block$m(ctx) {
  let card_content;
  let current;
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$g] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_content_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_14$2(ctx) {
  let tableemptystate;
  let current;
  tableemptystate = new Table_empty_state({
    props: {
      title: wp.i18n.__("Nothing here yet", "leat"),
      description: wp.i18n.__("Once you start adding ways to earn credits, they will appear here.", "leat")
    }
  });
  return {
    c() {
      create_component(tableemptystate.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tableemptystate, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(tableemptystate.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tableemptystate.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(tableemptystate, detaching);
    }
  };
}
function create_default_slot_13$2(ctx) {
  let t_value = wp.i18n.__("Title", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_12$3(ctx) {
  let t_value = wp.i18n.__("Created at", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_11$5(ctx) {
  let t_value = wp.i18n.__("Status", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_10$5(ctx) {
  let table_head0;
  let t0;
  let table_head1;
  let t1;
  let table_head2;
  let current;
  table_head0 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_13$2] },
      $$scope: { ctx }
    }
  });
  table_head1 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_12$3] },
      $$scope: { ctx }
    }
  });
  table_head2 = new Table_head({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_11$5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_head0.$$.fragment);
      t0 = space();
      create_component(table_head1.$$.fragment);
      t1 = space();
      create_component(table_head2.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_head0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_head1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_head2, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_head0_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        table_head0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head0.$set(table_head0_changes);
      const table_head1_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        table_head1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head1.$set(table_head1_changes);
      const table_head2_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        table_head2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head2.$set(table_head2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_head0.$$.fragment, local);
      transition_in(table_head1.$$.fragment, local);
      transition_in(table_head2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_head0.$$.fragment, local);
      transition_out(table_head1.$$.fragment, local);
      transition_out(table_head2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(table_head0, detaching);
      destroy_component(table_head1, detaching);
      destroy_component(table_head2, detaching);
    }
  };
}
function create_default_slot_9$5(ctx) {
  let table_row;
  let current;
  table_row = new Table_row({
    props: {
      $$slots: { default: [create_default_slot_10$5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_row_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        table_row_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_8$5(ctx) {
  let div;
  let raw_value = (
    /*rule*/
    ctx[21].title.value + ""
  );
  return {
    c() {
      div = element("div");
      attr(div, "class", "font-medium");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      div.innerHTML = raw_value;
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      2 && raw_value !== (raw_value = /*rule*/
      ctx2[21].title.value + ""))
        div.innerHTML = raw_value;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_default_slot_7$8(ctx) {
  let t_value = new Date(
    /*rule*/
    ctx[21].createdAt
  ).toLocaleDateString(void 0, {
    year: "numeric",
    month: "long",
    day: "numeric"
  }) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      2 && t_value !== (t_value = new Date(
        /*rule*/
        ctx2[21].createdAt
      ).toLocaleDateString(void 0, {
        year: "numeric",
        month: "long",
        day: "numeric"
      }) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_6$a(ctx) {
  let t_value = getStatusText(
    /*rule*/
    ctx[21].status.value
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
      if (dirty & /*$query*/
      2 && t_value !== (t_value = getStatusText(
        /*rule*/
        ctx2[21].status.value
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
function create_default_slot_5$a(ctx) {
  let badge;
  let current;
  badge = new Badge({
    props: {
      variant: (
        /*rule*/
        ctx[21].status.value === "publish" ? "default" : "secondary"
      ),
      $$slots: { default: [create_default_slot_6$a] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(badge.$$.fragment);
    },
    m(target, anchor) {
      mount_component(badge, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*$query*/
      2)
        badge_changes.variant = /*rule*/
        ctx2[21].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, $query*/
      134217730) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(badge, detaching);
    }
  };
}
function create_default_slot_4$b(ctx) {
  let table_cell0;
  let t0;
  let table_cell1;
  let t1;
  let table_cell2;
  let t2;
  let current;
  table_cell0 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_8$5] },
      $$scope: { ctx }
    }
  });
  table_cell1 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_7$8] },
      $$scope: { ctx }
    }
  });
  table_cell2 = new Table_cell({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_5$a] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_cell0.$$.fragment);
      t0 = space();
      create_component(table_cell1.$$.fragment);
      t1 = space();
      create_component(table_cell2.$$.fragment);
      t2 = space();
    },
    m(target, anchor) {
      mount_component(table_cell0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_cell1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_cell2, target, anchor);
      insert(target, t2, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_cell0_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_cell0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell0.$set(table_cell0_changes);
      const table_cell1_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_cell1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell1.$set(table_cell1_changes);
      const table_cell2_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_cell2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell2.$set(table_cell2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_cell0.$$.fragment, local);
      transition_in(table_cell1.$$.fragment, local);
      transition_in(table_cell2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_cell0.$$.fragment, local);
      transition_out(table_cell1.$$.fragment, local);
      transition_out(table_cell2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
      destroy_component(table_cell0, detaching);
      destroy_component(table_cell1, detaching);
      destroy_component(table_cell2, detaching);
    }
  };
}
function create_each_block$c(ctx) {
  let table_row;
  let current;
  function click_handler2() {
    return (
      /*click_handler*/
      ctx[15](
        /*rule*/
        ctx[21]
      )
    );
  }
  table_row = new Table_row({
    props: {
      class: "cursor-pointer",
      $$slots: { default: [create_default_slot_4$b] },
      $$scope: { ctx }
    }
  });
  table_row.$on("click", click_handler2);
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const table_row_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_row_changes.$$scope = { dirty, ctx };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_3$c(ctx) {
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*$query*/
    ctx[1].data
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$c(get_each_context$c(ctx, each_value, i));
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
      if (dirty & /*navigate, $query, Date, undefined*/
      130) {
        each_value = ensure_array_like(
          /*$query*/
          ctx2[1].data
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$c(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$c(child_ctx);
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
function create_default_slot_2$e(ctx) {
  let table_header;
  let t;
  let table_body;
  let current;
  table_header = new Table_header({
    props: {
      $$slots: { default: [create_default_slot_9$5] },
      $$scope: { ctx }
    }
  });
  table_body = new Table_body({
    props: {
      $$slots: { default: [create_default_slot_3$c] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_header.$$.fragment);
      t = space();
      create_component(table_body.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_header, target, anchor);
      insert(target, t, anchor);
      mount_component(table_body, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_header_changes = {};
      if (dirty & /*$$scope*/
      134217728) {
        table_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_header.$set(table_header_changes);
      const table_body_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_body_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_body.$set(table_body_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_header.$$.fragment, local);
      transition_in(table_body.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_header.$$.fragment, local);
      transition_out(table_body.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(table_header, detaching);
      destroy_component(table_body, detaching);
    }
  };
}
function create_default_slot_1$g(ctx) {
  let table_root;
  let current;
  table_root = new Table({
    props: {
      $$slots: { default: [create_default_slot_2$e] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_root_changes = {};
      if (dirty & /*$$scope, $query*/
      134217730) {
        table_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_root.$set(table_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_root, detaching);
    }
  };
}
function create_default_slot$u(ctx) {
  let card_header;
  let t;
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  card_header = new Card_header({
    props: {
      class: "flex  items-center justify-between sm:flex-row",
      $$slots: { default: [create_default_slot_15$2] },
      $$scope: { ctx }
    }
  });
  const if_block_creators = [create_if_block$m, create_else_block$b];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a;
    if (
      /*$query*/
      ((_a = ctx2[1]) == null ? void 0 : _a.data) && /*$query*/
      ctx2[1].data.length > 0
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope, existingRuleTypes, selected, allowedRules, ruleTypeError, title, titleError*/
      134217853) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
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
      transition_in(card_header.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block_anchor);
      }
      destroy_component(card_header, detaching);
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_fragment$J(ctx) {
  let div1;
  let div0;
  let walletminimal;
  let t0;
  let h2;
  let t2;
  let p;
  let t4;
  let card_root;
  let current;
  walletminimal = new WalletMinimal({
    props: {
      class: "text-foreground/75 mb-4 h-10 w-10"
    }
  });
  card_root = new Card({
    props: {
      class: "col-span-8 sm:order-2 sm:col-span-6",
      $$slots: { default: [create_default_slot$u] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(walletminimal.$$.fragment);
      t0 = space();
      h2 = element("h2");
      h2.textContent = `${wp.i18n.__("Earn rules")}`;
      t2 = space();
      p = element("p");
      p.textContent = `${wp.i18n.__("Create rules that reward customers with credits when they perform certain actions. For example, you can reward customers with credits when they create an account or place an order.", "leat-crm")}`;
      t4 = space();
      create_component(card_root.$$.fragment);
      attr(h2, "class", "mb-3 text-lg font-semibold");
      attr(div0, "class", "col-span-8 sm:order-1 sm:col-span-2 sm:mt-2");
      attr(div1, "class", "grid grid-cols-8 gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(walletminimal, div0, null);
      append(div0, t0);
      append(div0, h2);
      append(div0, t2);
      append(div0, p);
      append(div1, t4);
      mount_component(card_root, div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, $query, existingRuleTypes, selected, allowedRules, ruleTypeError, title, titleError*/
      134217855) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(walletminimal.$$.fragment, local);
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(walletminimal.$$.fragment, local);
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(walletminimal);
      destroy_component(card_root);
    }
  };
}
function instance$H($$self, $$props, $$invalidate) {
  let existingRuleTypes;
  let allowedRules;
  let $mutate;
  let $query;
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const client = useQueryClient();
  const query = createQuery({
    queryKey: [QueryKeys.earnRules],
    retry: false,
    queryFn: async () => await service2.getEarnRules(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  const mutate = createMutation(upsertEarnRuleMutationConfig(client, {}, {
    onSuccessCb: (earnRule) => {
      $query.refetch();
      navigate(`earn-rules/${earnRule.id}`);
    }
  }));
  component_subscribe($$self, mutate, (value) => $$invalidate(16, $mutate = value));
  const ruleTypes = [
    {
      label: wp.i18n.__("Like on Facebook", "leat-crm"),
      value: "LIKE_ON_FACEBOOK"
    },
    {
      label: wp.i18n.__("Follow on TikTok", "leat-crm"),
      value: "FOLLOW_ON_TIKTOK"
    },
    {
      label: wp.i18n.__("Follow on Instagram", "leat-crm"),
      value: "FOLLOW_ON_INSTAGRAM"
    },
    {
      label: wp.i18n.__("Place an order", "leat-crm"),
      value: "PLACE_ORDER"
    },
    // { label: __('Celebrate your birthday', 'leat-crm'), value: 'CELEBRATE_BIRTHDAY' },
    {
      label: wp.i18n.__("Create an account", "leat-crm"),
      value: "CREATE_ACCOUNT"
    }
  ];
  let title = void 0;
  let selected = void 0;
  let titleError = "";
  let ruleTypeError = "";
  const restrictedRuleTypes = [
    "LIKE_ON_FACEBOOK",
    "FOLLOW_ON_TIKTOK",
    "FOLLOW_ON_INSTAGRAM",
    // 'CELEBRATE_BIRTHDAY',
    "CREATE_ACCOUNT"
  ];
  function validateForm() {
    $$invalidate(4, titleError = title ? "" : wp.i18n.__("Title is required."));
    $$invalidate(5, ruleTypeError = selected ? "" : wp.i18n.__("Rule type is required."));
    if (selected && existingRuleTypes.includes(selected.value)) {
      $$invalidate(5, ruleTypeError = wp.i18n.__("This rule type has already been created."));
    }
  }
  function handleCreateRule(event) {
    event.preventDefault();
    validateForm();
    if (!title || !selected || ruleTypeError) {
      return;
    }
    if (!titleError && !ruleTypeError) {
      $mutate.mutate({
        title,
        type: selected.value,
        status: "draft"
      });
    }
  }
  function input_value_binding(value) {
    title = value;
    $$invalidate(2, title);
  }
  const func2 = (type) => !existingRuleTypes.includes(type.value);
  function select_root_selected_binding(value) {
    selected = value;
    $$invalidate(3, selected);
  }
  const click_handler2 = (rule) => navigate(`earn-rules/${rule.id}`);
  $$self.$$.update = () => {
    var _a;
    if ($$self.$$.dirty & /*$query*/
    2) {
      $$invalidate(0, existingRuleTypes = ((_a = $query.data) == null ? void 0 : _a.map((rule) => rule.type.value)) || []);
    }
    if ($$self.$$.dirty & /*existingRuleTypes*/
    1) {
      $$invalidate(6, allowedRules = ruleTypes.filter((type) => {
        if (type.value === "PLACE_ORDER") {
          return true;
        }
        return !restrictedRuleTypes.includes(type.value) || !existingRuleTypes.includes(type.value);
      }));
    }
  };
  return [
    existingRuleTypes,
    $query,
    title,
    selected,
    titleError,
    ruleTypeError,
    allowedRules,
    navigate,
    query,
    mutate,
    ruleTypes,
    handleCreateRule,
    input_value_binding,
    func2,
    select_root_selected_binding,
    click_handler2
  ];
}
class Earn_rules_table extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$H, create_fragment$J, safe_not_equal, {});
  }
}
function create_default_slot$t(ctx) {
  let div;
  let div_style_value;
  return {
    c() {
      div = element("div");
      attr(div, "class", "bg-leat-primary-600 h-full w-full flex-1 transition-all");
      attr(div, "style", div_style_value = `transform: translateX(-${100 - 100 * /*value*/
      (ctx[2] ?? 0) / /*max*/
      (ctx[1] ?? 1)}%)`);
    },
    m(target, anchor) {
      insert(target, div, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*value, max*/
      6 && div_style_value !== (div_style_value = `transform: translateX(-${100 - 100 * /*value*/
      (ctx2[2] ?? 0) / /*max*/
      (ctx2[1] ?? 1)}%)`)) {
        attr(div, "style", div_style_value);
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$I(ctx) {
  let progressprimitive_root;
  let current;
  const progressprimitive_root_spread_levels = [
    {
      class: cn(
        "bg-secondary relative h-4 w-full overflow-hidden rounded-full",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[3]
  ];
  let progressprimitive_root_props = {
    $$slots: { default: [create_default_slot$t] },
    $$scope: { ctx }
  };
  for (let i = 0; i < progressprimitive_root_spread_levels.length; i += 1) {
    progressprimitive_root_props = assign(progressprimitive_root_props, progressprimitive_root_spread_levels[i]);
  }
  progressprimitive_root = new Progress$1({ props: progressprimitive_root_props });
  return {
    c() {
      create_component(progressprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(progressprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const progressprimitive_root_changes = dirty & /*className, $$restProps*/
      9 ? get_spread_update(progressprimitive_root_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "bg-secondary relative h-4 w-full overflow-hidden rounded-full",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        8 && get_spread_object(
          /*$$restProps*/
          ctx2[3]
        )
      ]) : {};
      if (dirty & /*$$scope, value, max*/
      22) {
        progressprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      progressprimitive_root.$set(progressprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(progressprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(progressprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(progressprimitive_root, detaching);
    }
  };
}
function instance$G($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "max", "value"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { max = 100 } = $$props;
  let { value = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("max" in $$new_props)
      $$invalidate(1, max = $$new_props.max);
    if ("value" in $$new_props)
      $$invalidate(2, value = $$new_props.value);
  };
  return [className, max, value, $$restProps];
}
class Progress extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$G, create_fragment$I, safe_not_equal, { class: 0, max: 1, value: 2 });
  }
}
function create_default_slot_6$9(ctx) {
  let t;
  return {
    c() {
      t = text(
        /*title*/
        ctx[0]
      );
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*title*/
      1)
        set_data(
          t,
          /*title*/
          ctx2[0]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_5$9(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_6$9] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope, title*/
      65537) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_if_block_11(ctx) {
  let div;
  let button;
  let current;
  button = new Button({
    props: {
      size: "sm",
      variant: "secondary",
      loading: (
        /*$mutateSync*/
        ctx[4].isPending
      ),
      disabled: (
        /*$mutateSync*/
        ctx[4].isPending || /*disabled*/
        ctx[2]
      ),
      class: "w-full",
      $$slots: { default: [create_default_slot_4$a] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*click_handler*/
    ctx[13]
  );
  return {
    c() {
      div = element("div");
      create_component(button.$$.fragment);
      attr(div, "class", "flex gap-2");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(button, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button_changes = {};
      if (dirty & /*$mutateSync*/
      16)
        button_changes.loading = /*$mutateSync*/
        ctx2[4].isPending;
      if (dirty & /*$mutateSync, disabled*/
      20)
        button_changes.disabled = /*$mutateSync*/
        ctx2[4].isPending || /*disabled*/
        ctx2[2];
      if (dirty & /*$$scope*/
      65536) {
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
      if (detaching) {
        detach(div);
      }
      destroy_component(button);
    }
  };
}
function create_default_slot_4$a(ctx) {
  let t_value = wp.i18n.__("Sync now", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$l(ctx) {
  let div;
  let current_block_type_index;
  let if_block;
  let current;
  const if_block_creators = [create_if_block_1$a, create_else_block_1];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*isStillSyncing*/
      ctx2[5]
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      div = element("div");
      if_block.c();
      attr(div, "class", "mt-2 grid gap-3");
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
function create_else_block_1(ctx) {
  let button;
  let t;
  let if_block_anchor;
  let current;
  button = new Button({
    props: {
      variant: "link",
      size: "sm",
      class: "h-6 justify-start py-0.5 pl-0 pr-0.5",
      $$slots: { default: [create_default_slot_3$b] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*click_handler_1*/
    ctx[14]
  );
  let if_block = (
    /*showDetails*/
    ctx[6] && create_if_block_3$4(ctx)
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
      if (dirty & /*$$scope, showDetails*/
      65600) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
      if (
        /*showDetails*/
        ctx2[6]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block_3$4(ctx2);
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
function create_if_block_1$a(ctx) {
  let div;
  let badge;
  let t0;
  let span;
  let t1_value = (
    /*$querySyncInformation*/
    ctx[3].data.items_processed + ""
  );
  let t1;
  let t2;
  let t3_value = (
    /*$querySyncInformation*/
    ctx[3].data.total_items + ""
  );
  let t3;
  let t4;
  let t5_value = wp.i18n.__("items processed", "leat") + "";
  let t5;
  let t6;
  let progress;
  let current;
  badge = new Badge({
    props: {
      class: "font-xs",
      $$slots: { default: [create_default_slot_2$d] },
      $$scope: { ctx }
    }
  });
  progress = new Progress({
    props: {
      max: (
        /*$querySyncInformation*/
        ctx[3].data.total_items
      ),
      value: (
        /*$querySyncInformation*/
        ctx[3].data.items_processed
      )
    }
  });
  return {
    c() {
      div = element("div");
      create_component(badge.$$.fragment);
      t0 = space();
      span = element("span");
      t1 = text(t1_value);
      t2 = text(" / ");
      t3 = text(t3_value);
      t4 = space();
      t5 = text(t5_value);
      t6 = space();
      create_component(progress.$$.fragment);
      attr(span, "class", "text-muted-foreground text-xs");
      attr(div, "class", "flex flex-col items-start gap-1.5 text-sm");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(badge, div, null);
      append(div, t0);
      append(div, span);
      append(span, t1);
      append(span, t2);
      append(span, t3);
      append(span, t4);
      append(span, t5);
      insert(target, t6, anchor);
      mount_component(progress, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*$$scope, $querySyncInformation*/
      65544) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
      if ((!current || dirty & /*$querySyncInformation*/
      8) && t1_value !== (t1_value = /*$querySyncInformation*/
      ctx2[3].data.items_processed + ""))
        set_data(t1, t1_value);
      if ((!current || dirty & /*$querySyncInformation*/
      8) && t3_value !== (t3_value = /*$querySyncInformation*/
      ctx2[3].data.total_items + ""))
        set_data(t3, t3_value);
      const progress_changes = {};
      if (dirty & /*$querySyncInformation*/
      8)
        progress_changes.max = /*$querySyncInformation*/
        ctx2[3].data.total_items;
      if (dirty & /*$querySyncInformation*/
      8)
        progress_changes.value = /*$querySyncInformation*/
        ctx2[3].data.items_processed;
      progress.$set(progress_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      transition_in(progress.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      transition_out(progress.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
        detach(t6);
      }
      destroy_component(badge);
      destroy_component(progress, detaching);
    }
  };
}
function create_default_slot_3$b(ctx) {
  let span;
  let t1;
  let chevrondown;
  let current;
  chevrondown = new ChevronDown({
    props: {
      class: (
        /*showDetails*/
        ctx[6] ? "rotate-180 transition-transform" : "transition-transform"
      )
    }
  });
  return {
    c() {
      span = element("span");
      span.textContent = `${wp.i18n.__("View details", "leat")}`;
      t1 = space();
      create_component(chevrondown.$$.fragment);
    },
    m(target, anchor) {
      insert(target, span, anchor);
      insert(target, t1, anchor);
      mount_component(chevrondown, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const chevrondown_changes = {};
      if (dirty & /*showDetails*/
      64)
        chevrondown_changes.class = /*showDetails*/
        ctx2[6] ? "rotate-180 transition-transform" : "transition-transform";
      chevrondown.$set(chevrondown_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(chevrondown.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevrondown.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(span);
        detach(t1);
      }
      destroy_component(chevrondown, detaching);
    }
  };
}
function create_if_block_3$4(ctx) {
  var _a;
  let div2;
  let div0;
  let span0;
  let t1;
  let span1;
  let t2;
  let div1;
  let span2;
  let t4;
  let span3;
  let t5;
  function select_block_type_2(ctx2, dirty) {
    var _a2, _b;
    if (
      /*$querySyncInformation*/
      ctx2[3].data.type === "background_task" && /*$querySyncInformation*/
      ((_a2 = ctx2[3].data.last_process) == null ? void 0 : _a2.timestamp)
    )
      return create_if_block_9;
    if (
      /*$querySyncInformation*/
      ctx2[3].data.type === "sync" && /*$querySyncInformation*/
      ((_b = ctx2[3].data.last_sync) == null ? void 0 : _b.timestamp)
    )
      return create_if_block_10;
    return create_else_block_3;
  }
  let current_block_type = select_block_type_2(ctx);
  let if_block0 = current_block_type(ctx);
  function select_block_type_3(ctx2, dirty) {
    if (
      /*$querySyncInformation*/
      ctx2[3].data.type === "background_task"
    )
      return create_if_block_5$2;
    return create_else_block_2;
  }
  let current_block_type_1 = select_block_type_3(ctx);
  let if_block1 = current_block_type_1(ctx);
  let if_block2 = (
    /*$querySyncInformation*/
    ctx[3].data.type === "sync" && /*$querySyncInformation*/
    ((_a = ctx[3].data.last_sync) == null ? void 0 : _a.error) && create_if_block_4$3(ctx)
  );
  return {
    c() {
      div2 = element("div");
      div0 = element("div");
      span0 = element("span");
      span0.textContent = `${wp.i18n.__("Last sync", "leat")}`;
      t1 = space();
      span1 = element("span");
      if_block0.c();
      t2 = space();
      div1 = element("div");
      span2 = element("span");
      span2.textContent = `${wp.i18n.__("Items processed", "leat")}`;
      t4 = space();
      span3 = element("span");
      if_block1.c();
      t5 = space();
      if (if_block2)
        if_block2.c();
      attr(span0, "class", "text-muted-foreground font-bold");
      attr(div0, "class", "flex flex-col items-start justify-between gap-0.5");
      attr(span2, "class", "text-muted-foreground font-bold");
      attr(div1, "class", "flex flex-col items-start justify-between gap-0.5");
      attr(div2, "class", "space-y-2 font-mono text-xs");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div0);
      append(div0, span0);
      append(div0, t1);
      append(div0, span1);
      if_block0.m(span1, null);
      append(div2, t2);
      append(div2, div1);
      append(div1, span2);
      append(div1, t4);
      append(div1, span3);
      if_block1.m(span3, null);
      append(div2, t5);
      if (if_block2)
        if_block2.m(div2, null);
    },
    p(ctx2, dirty) {
      var _a2;
      if (current_block_type === (current_block_type = select_block_type_2(ctx2)) && if_block0) {
        if_block0.p(ctx2, dirty);
      } else {
        if_block0.d(1);
        if_block0 = current_block_type(ctx2);
        if (if_block0) {
          if_block0.c();
          if_block0.m(span1, null);
        }
      }
      if (current_block_type_1 === (current_block_type_1 = select_block_type_3(ctx2)) && if_block1) {
        if_block1.p(ctx2, dirty);
      } else {
        if_block1.d(1);
        if_block1 = current_block_type_1(ctx2);
        if (if_block1) {
          if_block1.c();
          if_block1.m(span3, null);
        }
      }
      if (
        /*$querySyncInformation*/
        ctx2[3].data.type === "sync" && /*$querySyncInformation*/
        ((_a2 = ctx2[3].data.last_sync) == null ? void 0 : _a2.error)
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
        } else {
          if_block2 = create_if_block_4$3(ctx2);
          if_block2.c();
          if_block2.m(div2, null);
        }
      } else if (if_block2) {
        if_block2.d(1);
        if_block2 = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      if_block0.d();
      if_block1.d();
      if (if_block2)
        if_block2.d();
    }
  };
}
function create_else_block_3(ctx) {
  let t_value = wp.i18n.__("Never", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_10(ctx) {
  let t_value = new Date(
    /*$querySyncInformation*/
    ctx[3].data.last_sync.timestamp * 1e3
  ).toLocaleString() + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t_value !== (t_value = new Date(
        /*$querySyncInformation*/
        ctx2[3].data.last_sync.timestamp * 1e3
      ).toLocaleString() + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_9(ctx) {
  let t_value = new Date(
    /*$querySyncInformation*/
    ctx[3].data.last_process.timestamp * 1e3
  ).toLocaleString() + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t_value !== (t_value = new Date(
        /*$querySyncInformation*/
        ctx2[3].data.last_process.timestamp * 1e3
      ).toLocaleString() + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_else_block_2(ctx) {
  let t0_value = (
    /*$querySyncInformation*/
    (ctx[3].data.items_processed ?? 0) + ""
  );
  let t0;
  let t1;
  let t2_value = (
    /*$querySyncInformation*/
    (ctx[3].data.total_items ?? 0) + ""
  );
  let t2;
  let t3;
  let t4;
  let t5;
  let if_block2_anchor;
  let if_block0 = (
    /*$querySyncInformation*/
    (ctx[3].data.items_updated ?? 0) > 0 && create_if_block_8(ctx)
  );
  let if_block1 = (
    /*$querySyncInformation*/
    (ctx[3].data.items_created ?? 0) > 0 && create_if_block_7$1(ctx)
  );
  let if_block2 = (
    /*$querySyncInformation*/
    (ctx[3].data.items_deleted ?? 0) > 0 && create_if_block_6$2(ctx)
  );
  return {
    c() {
      t0 = text(t0_value);
      t1 = text(" / ");
      t2 = text(t2_value);
      t3 = space();
      if (if_block0)
        if_block0.c();
      t4 = space();
      if (if_block1)
        if_block1.c();
      t5 = space();
      if (if_block2)
        if_block2.c();
      if_block2_anchor = empty();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
      insert(target, t3, anchor);
      if (if_block0)
        if_block0.m(target, anchor);
      insert(target, t4, anchor);
      if (if_block1)
        if_block1.m(target, anchor);
      insert(target, t5, anchor);
      if (if_block2)
        if_block2.m(target, anchor);
      insert(target, if_block2_anchor, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t0_value !== (t0_value = /*$querySyncInformation*/
      (ctx2[3].data.items_processed ?? 0) + ""))
        set_data(t0, t0_value);
      if (dirty & /*$querySyncInformation*/
      8 && t2_value !== (t2_value = /*$querySyncInformation*/
      (ctx2[3].data.total_items ?? 0) + ""))
        set_data(t2, t2_value);
      if (
        /*$querySyncInformation*/
        (ctx2[3].data.items_updated ?? 0) > 0
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_8(ctx2);
          if_block0.c();
          if_block0.m(t4.parentNode, t4);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      if (
        /*$querySyncInformation*/
        (ctx2[3].data.items_created ?? 0) > 0
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block_7$1(ctx2);
          if_block1.c();
          if_block1.m(t5.parentNode, t5);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
      if (
        /*$querySyncInformation*/
        (ctx2[3].data.items_deleted ?? 0) > 0
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
        } else {
          if_block2 = create_if_block_6$2(ctx2);
          if_block2.c();
          if_block2.m(if_block2_anchor.parentNode, if_block2_anchor);
        }
      } else if (if_block2) {
        if_block2.d(1);
        if_block2 = null;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(t4);
        detach(t5);
        detach(if_block2_anchor);
      }
      if (if_block0)
        if_block0.d(detaching);
      if (if_block1)
        if_block1.d(detaching);
      if (if_block2)
        if_block2.d(detaching);
    }
  };
}
function create_if_block_5$2(ctx) {
  var _a, _b;
  let t0_value = (
    /*$querySyncInformation*/
    (((_a = ctx[3].data.last_process) == null ? void 0 : _a.items_processed) ?? 0) + ""
  );
  let t0;
  let t1;
  let t2_value = (
    /*$querySyncInformation*/
    (((_b = ctx[3].data.last_process) == null ? void 0 : _b.items_processed) ?? 0) + ""
  );
  let t2;
  return {
    c() {
      t0 = text(t0_value);
      t1 = text(" / ");
      t2 = text(t2_value);
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
    },
    p(ctx2, dirty) {
      var _a2, _b2;
      if (dirty & /*$querySyncInformation*/
      8 && t0_value !== (t0_value = /*$querySyncInformation*/
      (((_a2 = ctx2[3].data.last_process) == null ? void 0 : _a2.items_processed) ?? 0) + ""))
        set_data(t0, t0_value);
      if (dirty & /*$querySyncInformation*/
      8 && t2_value !== (t2_value = /*$querySyncInformation*/
      (((_b2 = ctx2[3].data.last_process) == null ? void 0 : _b2.items_processed) ?? 0) + ""))
        set_data(t2, t2_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
    }
  };
}
function create_if_block_8(ctx) {
  let br;
  let t0;
  let t1_value = (
    /*$querySyncInformation*/
    ctx[3].data.items_updated + ""
  );
  let t1;
  let t2;
  let t3_value = wp.i18n.__("updated", "leat") + "";
  let t3;
  let t4;
  return {
    c() {
      br = element("br");
      t0 = text("(");
      t1 = text(t1_value);
      t2 = space();
      t3 = text(t3_value);
      t4 = text(")");
    },
    m(target, anchor) {
      insert(target, br, anchor);
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
      insert(target, t3, anchor);
      insert(target, t4, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t1_value !== (t1_value = /*$querySyncInformation*/
      ctx2[3].data.items_updated + ""))
        set_data(t1, t1_value);
    },
    d(detaching) {
      if (detaching) {
        detach(br);
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(t4);
      }
    }
  };
}
function create_if_block_7$1(ctx) {
  let br;
  let t0;
  let t1_value = (
    /*$querySyncInformation*/
    ctx[3].data.items_created + ""
  );
  let t1;
  let t2;
  let t3_value = wp.i18n.__("created", "leat") + "";
  let t3;
  let t4;
  return {
    c() {
      br = element("br");
      t0 = text("(");
      t1 = text(t1_value);
      t2 = space();
      t3 = text(t3_value);
      t4 = text(")");
    },
    m(target, anchor) {
      insert(target, br, anchor);
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
      insert(target, t3, anchor);
      insert(target, t4, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t1_value !== (t1_value = /*$querySyncInformation*/
      ctx2[3].data.items_created + ""))
        set_data(t1, t1_value);
    },
    d(detaching) {
      if (detaching) {
        detach(br);
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(t4);
      }
    }
  };
}
function create_if_block_6$2(ctx) {
  let br;
  let t0;
  let t1_value = (
    /*$querySyncInformation*/
    ctx[3].data.items_deleted + ""
  );
  let t1;
  let t2;
  let t3_value = wp.i18n.__("deleted", "leat") + "";
  let t3;
  let t4;
  return {
    c() {
      br = element("br");
      t0 = text("(");
      t1 = text(t1_value);
      t2 = space();
      t3 = text(t3_value);
      t4 = text(")");
    },
    m(target, anchor) {
      insert(target, br, anchor);
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
      insert(target, t3, anchor);
      insert(target, t4, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t1_value !== (t1_value = /*$querySyncInformation*/
      ctx2[3].data.items_deleted + ""))
        set_data(t1, t1_value);
    },
    d(detaching) {
      if (detaching) {
        detach(br);
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(t4);
      }
    }
  };
}
function create_if_block_4$3(ctx) {
  let div;
  let span0;
  let t1;
  let span1;
  let t2_value = (
    /*$querySyncInformation*/
    ctx[3].data.last_sync.error + ""
  );
  let t2;
  return {
    c() {
      div = element("div");
      span0 = element("span");
      span0.textContent = `${wp.i18n.__("Error", "leat")}`;
      t1 = space();
      span1 = element("span");
      t2 = text(t2_value);
      attr(span0, "class", "text-muted-foreground font-bold");
      attr(span1, "class", "text-destructive");
      attr(div, "class", "flex flex-col items-start justify-between gap-0.5");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, span0);
      append(div, t1);
      append(div, span1);
      append(span1, t2);
    },
    p(ctx2, dirty) {
      if (dirty & /*$querySyncInformation*/
      8 && t2_value !== (t2_value = /*$querySyncInformation*/
      ctx2[3].data.last_sync.error + ""))
        set_data(t2, t2_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_else_block$a(ctx) {
  let t_value = wp.i18n.__("Syncing...", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_2$8(ctx) {
  let t_value = (
    /*$querySyncInformation*/
    ctx[3].data.status + ""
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
      if (dirty & /*$querySyncInformation*/
      8 && t_value !== (t_value = /*$querySyncInformation*/
      ctx2[3].data.status + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_2$d(ctx) {
  let if_block_anchor;
  function select_block_type_1(ctx2, dirty) {
    if (
      /*$querySyncInformation*/
      ctx2[3].data.type === "background_task"
    )
      return create_if_block_2$8;
    return create_else_block$a;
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
function create_default_slot_1$f(ctx) {
  let t;
  let if_block1_anchor;
  let current;
  let if_block0 = (
    /*showButton*/
    ctx[1] && create_if_block_11(ctx)
  );
  let if_block1 = (
    /*$querySyncInformation*/
    ctx[3].isSuccess && /*$querySyncInformation*/
    ctx[3].data && create_if_block$l(ctx)
  );
  return {
    c() {
      if (if_block0)
        if_block0.c();
      t = space();
      if (if_block1)
        if_block1.c();
      if_block1_anchor = empty();
    },
    m(target, anchor) {
      if (if_block0)
        if_block0.m(target, anchor);
      insert(target, t, anchor);
      if (if_block1)
        if_block1.m(target, anchor);
      insert(target, if_block1_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (
        /*showButton*/
        ctx2[1]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*showButton*/
          2) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_11(ctx2);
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
      if (
        /*$querySyncInformation*/
        ctx2[3].isSuccess && /*$querySyncInformation*/
        ctx2[3].data
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*$querySyncInformation*/
          8) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block$l(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(if_block1_anchor.parentNode, if_block1_anchor);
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
        detach(t);
        detach(if_block1_anchor);
      }
      if (if_block0)
        if_block0.d(detaching);
      if (if_block1)
        if_block1.d(detaching);
    }
  };
}
function create_default_slot$s(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_5$9] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$f] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope, title*/
      65537) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $querySyncInformation, isStillSyncing, showDetails, $mutateSync, disabled, showButton*/
      65662) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_fragment$H(ctx) {
  let card_root;
  let current;
  card_root = new Card({
    props: {
      $$slots: { default: [create_default_slot$s] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, $querySyncInformation, isStillSyncing, showDetails, $mutateSync, disabled, showButton, title*/
      65663) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_root, detaching);
    }
  };
}
function instance$F($$self, $$props, $$invalidate) {
  let $querySyncInformation;
  let $mutateSync;
  let { key } = $$props;
  let { title } = $$props;
  let { mutationFn } = $$props;
  let { showButton = true } = $$props;
  let { queryFn = () => null } = $$props;
  let { onMutationSuccess = null } = $$props;
  let { disabled = false } = $$props;
  let isStillSyncing = false;
  let showDetails = false;
  const client = useQueryClient();
  const mutateSync = createMutation({
    mutationFn: () => mutationFn(),
    mutationKey: [`sync-${key}`],
    onSuccess: () => {
      client.refetchQueries({ queryKey: [`sync-${key}`] });
      $$invalidate(6, showDetails = true);
      onMutationSuccess == null ? void 0 : onMutationSuccess();
    }
  });
  component_subscribe($$self, mutateSync, (value) => $$invalidate(4, $mutateSync = value));
  const querySyncInformation = createQuery(derived(mutateSync, ($mutateSync2) => ({
    queryKey: [`sync-${key}`],
    queryFn: () => queryFn(),
    // @ts-expect-error -- Because of derived, this is not a valid type
    refetchInterval: (query) => {
      var _a, _b;
      if (((_a = query.state.data) == null ? void 0 : _a.is_queued) || ((_b = query.state.data) == null ? void 0 : _b.is_processing) || $mutateSync2.isPending) {
        return 2e3;
      }
      return false;
    },
    enabled: !!queryFn
  })));
  component_subscribe($$self, querySyncInformation, (value) => $$invalidate(3, $querySyncInformation = value));
  const click_handler2 = () => $mutateSync.mutate();
  const click_handler_1 = () => $$invalidate(6, showDetails = !showDetails);
  $$self.$$set = ($$props2) => {
    if ("key" in $$props2)
      $$invalidate(9, key = $$props2.key);
    if ("title" in $$props2)
      $$invalidate(0, title = $$props2.title);
    if ("mutationFn" in $$props2)
      $$invalidate(10, mutationFn = $$props2.mutationFn);
    if ("showButton" in $$props2)
      $$invalidate(1, showButton = $$props2.showButton);
    if ("queryFn" in $$props2)
      $$invalidate(11, queryFn = $$props2.queryFn);
    if ("onMutationSuccess" in $$props2)
      $$invalidate(12, onMutationSuccess = $$props2.onMutationSuccess);
    if ("disabled" in $$props2)
      $$invalidate(2, disabled = $$props2.disabled);
  };
  $$self.$$.update = () => {
    var _a, _b;
    if ($$self.$$.dirty & /*$mutateSync, $querySyncInformation*/
    24) {
      {
        $$invalidate(5, isStillSyncing = ($mutateSync.isPending || ((_a = $querySyncInformation.data) == null ? void 0 : _a.type) === "background_task" && ((_b = $querySyncInformation.data) == null ? void 0 : _b.is_processing)) ?? false);
      }
    }
  };
  return [
    title,
    showButton,
    disabled,
    $querySyncInformation,
    $mutateSync,
    isStillSyncing,
    showDetails,
    mutateSync,
    querySyncInformation,
    key,
    mutationFn,
    queryFn,
    onMutationSuccess,
    click_handler2,
    click_handler_1
  ];
}
class Settings_sync_status extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$F, create_fragment$H, safe_not_equal, {
      key: 9,
      title: 0,
      mutationFn: 10,
      showButton: 1,
      queryFn: 11,
      onMutationSuccess: 12,
      disabled: 2
    });
  }
}
function get_each_context$b(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[8] = list[i];
  return child_ctx;
}
function create_default_slot_16$1(ctx) {
  let t_value = wp.i18n.__("Rewards overview") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_15$1(ctx) {
  let t_value = wp.i18n.__("Add reward") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_14$1(ctx) {
  let div0;
  let card_title;
  let t;
  let div1;
  let button;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_16$1] },
      $$scope: { ctx }
    }
  });
  button = new Button({
    props: {
      size: "sm",
      variant: "secondary",
      href: "https://business.leat.com/loyalty/rewards?type=all",
      target: "_blank",
      rel: "noopener noreferrer",
      $$slots: { default: [create_default_slot_15$1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div0 = element("div");
      create_component(card_title.$$.fragment);
      t = space();
      div1 = element("div");
      create_component(button.$$.fragment);
      attr(div0, "class", "grid gap-2");
      attr(div1, "class", "flex items-center justify-between gap-2");
    },
    m(target, anchor) {
      insert(target, div0, anchor);
      mount_component(card_title, div0, null);
      insert(target, t, anchor);
      insert(target, div1, anchor);
      mount_component(button, div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const button_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div0);
        detach(t);
        detach(div1);
      }
      destroy_component(card_title);
      destroy_component(button);
    }
  };
}
function create_else_block$9(ctx) {
  let tableemptystate;
  let current;
  tableemptystate = new Table_empty_state({
    props: {
      title: wp.i18n.__("Nothing here yet", "leat"),
      description: wp.i18n.__("Sync your rewards to see them here.", "leat")
    }
  });
  return {
    c() {
      create_component(tableemptystate.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tableemptystate, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(tableemptystate.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tableemptystate.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(tableemptystate, detaching);
    }
  };
}
function create_if_block$k(ctx) {
  let card_content;
  let current;
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$e] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_content_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_13$1(ctx) {
  let t_value = wp.i18n.__("Title", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_12$2(ctx) {
  let t_value = wp.i18n.__("Created at", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_11$4(ctx) {
  let t_value = wp.i18n.__("Status", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_10$4(ctx) {
  let table_head0;
  let t0;
  let table_head1;
  let t1;
  let table_head2;
  let current;
  table_head0 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_13$1] },
      $$scope: { ctx }
    }
  });
  table_head1 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_12$2] },
      $$scope: { ctx }
    }
  });
  table_head2 = new Table_head({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_11$4] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_head0.$$.fragment);
      t0 = space();
      create_component(table_head1.$$.fragment);
      t1 = space();
      create_component(table_head2.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_head0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_head1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_head2, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_head0_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        table_head0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head0.$set(table_head0_changes);
      const table_head1_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        table_head1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head1.$set(table_head1_changes);
      const table_head2_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        table_head2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head2.$set(table_head2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_head0.$$.fragment, local);
      transition_in(table_head1.$$.fragment, local);
      transition_in(table_head2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_head0.$$.fragment, local);
      transition_out(table_head1.$$.fragment, local);
      transition_out(table_head2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(table_head0, detaching);
      destroy_component(table_head1, detaching);
      destroy_component(table_head2, detaching);
    }
  };
}
function create_default_slot_9$4(ctx) {
  let table_row;
  let current;
  table_row = new Table_row({
    props: {
      $$slots: { default: [create_default_slot_10$4] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_row_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        table_row_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_8$4(ctx) {
  let div;
  let raw_value = (
    /*rule*/
    ctx[8].title.value + ""
  );
  return {
    c() {
      div = element("div");
      attr(div, "class", "font-medium");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      div.innerHTML = raw_value;
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && raw_value !== (raw_value = /*rule*/
      ctx2[8].title.value + ""))
        div.innerHTML = raw_value;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_default_slot_7$7(ctx) {
  let t_value = new Date(
    /*rule*/
    ctx[8].createdAt
  ).toLocaleDateString(void 0, {
    year: "numeric",
    month: "long",
    day: "numeric"
  }) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t_value !== (t_value = new Date(
        /*rule*/
        ctx2[8].createdAt
      ).toLocaleDateString(void 0, {
        year: "numeric",
        month: "long",
        day: "numeric"
      }) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_6$8(ctx) {
  let t_value = getStatusText(
    /*rule*/
    ctx[8].status.value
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
      if (dirty & /*$query*/
      1 && t_value !== (t_value = getStatusText(
        /*rule*/
        ctx2[8].status.value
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
function create_default_slot_5$8(ctx) {
  let badge;
  let current;
  badge = new Badge({
    props: {
      variant: (
        /*rule*/
        ctx[8].status.value === "publish" ? "default" : "secondary"
      ),
      $$slots: { default: [create_default_slot_6$8] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(badge.$$.fragment);
    },
    m(target, anchor) {
      mount_component(badge, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*$query*/
      1)
        badge_changes.variant = /*rule*/
        ctx2[8].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, $query*/
      2049) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(badge, detaching);
    }
  };
}
function create_default_slot_4$9(ctx) {
  let table_cell0;
  let t0;
  let table_cell1;
  let t1;
  let table_cell2;
  let t2;
  let current;
  table_cell0 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_8$4] },
      $$scope: { ctx }
    }
  });
  table_cell1 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_7$7] },
      $$scope: { ctx }
    }
  });
  table_cell2 = new Table_cell({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_5$8] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_cell0.$$.fragment);
      t0 = space();
      create_component(table_cell1.$$.fragment);
      t1 = space();
      create_component(table_cell2.$$.fragment);
      t2 = space();
    },
    m(target, anchor) {
      mount_component(table_cell0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_cell1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_cell2, target, anchor);
      insert(target, t2, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_cell0_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_cell0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell0.$set(table_cell0_changes);
      const table_cell1_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_cell1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell1.$set(table_cell1_changes);
      const table_cell2_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_cell2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell2.$set(table_cell2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_cell0.$$.fragment, local);
      transition_in(table_cell1.$$.fragment, local);
      transition_in(table_cell2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_cell0.$$.fragment, local);
      transition_out(table_cell1.$$.fragment, local);
      transition_out(table_cell2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
      destroy_component(table_cell0, detaching);
      destroy_component(table_cell1, detaching);
      destroy_component(table_cell2, detaching);
    }
  };
}
function create_each_block$b(ctx) {
  let table_row;
  let current;
  function click_handler2() {
    return (
      /*click_handler*/
      ctx[7](
        /*rule*/
        ctx[8]
      )
    );
  }
  table_row = new Table_row({
    props: {
      class: "cursor-pointer",
      $$slots: { default: [create_default_slot_4$9] },
      $$scope: { ctx }
    }
  });
  table_row.$on("click", click_handler2);
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const table_row_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_row_changes.$$scope = { dirty, ctx };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_3$a(ctx) {
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*$query*/
    ctx[0].data
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$b(get_each_context$b(ctx, each_value, i));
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
      if (dirty & /*navigate, $query, Date, undefined*/
      5) {
        each_value = ensure_array_like(
          /*$query*/
          ctx2[0].data
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$b(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$b(child_ctx);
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
function create_default_slot_2$c(ctx) {
  let table_header;
  let t;
  let table_body;
  let current;
  table_header = new Table_header({
    props: {
      $$slots: { default: [create_default_slot_9$4] },
      $$scope: { ctx }
    }
  });
  table_body = new Table_body({
    props: {
      $$slots: { default: [create_default_slot_3$a] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_header.$$.fragment);
      t = space();
      create_component(table_body.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_header, target, anchor);
      insert(target, t, anchor);
      mount_component(table_body, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_header_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        table_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_header.$set(table_header_changes);
      const table_body_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_body_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_body.$set(table_body_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_header.$$.fragment, local);
      transition_in(table_body.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_header.$$.fragment, local);
      transition_out(table_body.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(table_header, detaching);
      destroy_component(table_body, detaching);
    }
  };
}
function create_default_slot_1$e(ctx) {
  let table_root;
  let current;
  table_root = new Table({
    props: {
      $$slots: { default: [create_default_slot_2$c] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_root_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        table_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_root.$set(table_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_root, detaching);
    }
  };
}
function create_default_slot$r(ctx) {
  let card_header;
  let t;
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  card_header = new Card_header({
    props: {
      class: "flex  items-center justify-between sm:flex-row",
      $$slots: { default: [create_default_slot_14$1] },
      $$scope: { ctx }
    }
  });
  const if_block_creators = [create_if_block$k, create_else_block$9];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a;
    if (
      /*$query*/
      ((_a = ctx2[0]) == null ? void 0 : _a.data) && /*$query*/
      ctx2[0].data.length > 0
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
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
      transition_in(card_header.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block_anchor);
      }
      destroy_component(card_header, detaching);
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_fragment$G(ctx) {
  let div1;
  let div0;
  let walletminimal;
  let t0;
  let h2;
  let t2;
  let p0;
  let t4;
  let p1;
  let t6;
  let settingssyncstatus;
  let t7;
  let card_root;
  let current;
  walletminimal = new WalletMinimal({
    props: {
      class: "text-foreground/75 mb-4 h-10 w-10"
    }
  });
  settingssyncstatus = new Settings_sync_status({
    props: {
      key: "rewards",
      title: wp.i18n.__("Sync rewards", "leat"),
      mutationFn: (
        /*func*/
        ctx[5]
      ),
      onMutationSuccess: (
        /*func_1*/
        ctx[6]
      )
    }
  });
  card_root = new Card({
    props: {
      class: "col-span-8 sm:order-2 sm:col-span-6",
      $$slots: { default: [create_default_slot$r] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(walletminimal.$$.fragment);
      t0 = space();
      h2 = element("h2");
      h2.textContent = `${wp.i18n.__("Rewards")}`;
      t2 = space();
      p0 = element("p");
      p0.textContent = `${wp.i18n.__("Create and manage rewards to allow customers to spend their credits.")}`;
      t4 = space();
      p1 = element("p");
      p1.textContent = `${wp.i18n.__("Any rewards removed from Leat will be automatically synchronized and removed from your WordPress site upon next sync.")}`;
      t6 = space();
      create_component(settingssyncstatus.$$.fragment);
      t7 = space();
      create_component(card_root.$$.fragment);
      attr(h2, "class", "mb-3 text-lg font-semibold");
      attr(p0, "class", "mb-2");
      attr(p1, "class", "text-muted-foreground/75 mb-4 text-xs");
      attr(div0, "class", "col-span-8 sm:order-1 sm:col-span-2 sm:mt-2");
      attr(div1, "class", "grid grid-cols-8 gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(walletminimal, div0, null);
      append(div0, t0);
      append(div0, h2);
      append(div0, t2);
      append(div0, p0);
      append(div0, t4);
      append(div0, p1);
      append(div0, t6);
      mount_component(settingssyncstatus, div0, null);
      append(div1, t7);
      mount_component(card_root, div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, $query*/
      2049) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(walletminimal.$$.fragment, local);
      transition_in(settingssyncstatus.$$.fragment, local);
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(walletminimal.$$.fragment, local);
      transition_out(settingssyncstatus.$$.fragment, local);
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(walletminimal);
      destroy_component(settingssyncstatus);
      destroy_component(card_root);
    }
  };
}
function instance$E($$self, $$props, $$invalidate) {
  let $query;
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const client = useQueryClient();
  const query = createQuery({
    queryKey: [QueryKeys.spendRules],
    retry: false,
    queryFn: async () => await service2.getSpendRules(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  const func2 = () => service2.syncRewards();
  const func_12 = () => client.invalidateQueries({ queryKey: [QueryKeys.spendRules] });
  const click_handler2 = (rule) => navigate(`spend-rules/${rule.id}`);
  return [$query, service2, navigate, client, query, func2, func_12, click_handler2];
}
class Spend_rules_table extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$E, create_fragment$G, safe_not_equal, {});
  }
}
function create_fragment$F(ctx) {
  let div;
  let earnrulestable;
  let t;
  let spendrulestable;
  let current;
  earnrulestable = new Earn_rules_table({});
  spendrulestable = new Spend_rules_table({});
  return {
    c() {
      div = element("div");
      create_component(earnrulestable.$$.fragment);
      t = space();
      create_component(spendrulestable.$$.fragment);
      attr(div, "class", "space-y-12");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(earnrulestable, div, null);
      append(div, t);
      mount_component(spendrulestable, div, null);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(earnrulestable.$$.fragment, local);
      transition_in(spendrulestable.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(earnrulestable.$$.fragment, local);
      transition_out(spendrulestable.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(earnrulestable);
      destroy_component(spendrulestable);
    }
  };
}
class Page_loyalty_program extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, null, create_fragment$F, safe_not_equal, {});
  }
}
function get_each_context$a(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[7] = list[i];
  return child_ctx;
}
function create_default_slot_16(ctx) {
  let t_value = wp.i18n.__("Promotion overview") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_15(ctx) {
  let t_value = wp.i18n.__("Add promotion") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_14(ctx) {
  let div0;
  let card_title;
  let t;
  let div1;
  let button;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_16] },
      $$scope: { ctx }
    }
  });
  button = new Button({
    props: {
      size: "sm",
      variant: "secondary",
      href: "https://business.leat.com/loyalty/promotion-engine/promotions",
      target: "_blank",
      rel: "noopener noreferrer",
      $$slots: { default: [create_default_slot_15] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div0 = element("div");
      create_component(card_title.$$.fragment);
      t = space();
      div1 = element("div");
      create_component(button.$$.fragment);
      attr(div0, "class", "grid gap-2");
      attr(div1, "class", "flex items-center justify-between gap-2");
    },
    m(target, anchor) {
      insert(target, div0, anchor);
      mount_component(card_title, div0, null);
      insert(target, t, anchor);
      insert(target, div1, anchor);
      mount_component(button, div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const button_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        button_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button.$set(button_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(button.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(button.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div0);
        detach(t);
        detach(div1);
      }
      destroy_component(card_title);
      destroy_component(button);
    }
  };
}
function create_else_block$8(ctx) {
  let tableemptystate;
  let current;
  tableemptystate = new Table_empty_state({
    props: {
      title: wp.i18n.__("Nothing here yet", "leat"),
      description: wp.i18n.__("Sync your promotions to see them here.", "leat")
    }
  });
  return {
    c() {
      create_component(tableemptystate.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tableemptystate, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(tableemptystate.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tableemptystate.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(tableemptystate, detaching);
    }
  };
}
function create_if_block$j(ctx) {
  let card_content;
  let current;
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$d] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_content_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_13(ctx) {
  let t_value = wp.i18n.__("Title", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_12$1(ctx) {
  let t_value = wp.i18n.__("Created at", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_11$3(ctx) {
  let t_value = wp.i18n.__("Status", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_10$3(ctx) {
  let table_head0;
  let t0;
  let table_head1;
  let t1;
  let table_head2;
  let current;
  table_head0 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_13] },
      $$scope: { ctx }
    }
  });
  table_head1 = new Table_head({
    props: {
      $$slots: { default: [create_default_slot_12$1] },
      $$scope: { ctx }
    }
  });
  table_head2 = new Table_head({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_11$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_head0.$$.fragment);
      t0 = space();
      create_component(table_head1.$$.fragment);
      t1 = space();
      create_component(table_head2.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_head0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_head1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_head2, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_head0_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        table_head0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head0.$set(table_head0_changes);
      const table_head1_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        table_head1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head1.$set(table_head1_changes);
      const table_head2_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        table_head2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_head2.$set(table_head2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_head0.$$.fragment, local);
      transition_in(table_head1.$$.fragment, local);
      transition_in(table_head2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_head0.$$.fragment, local);
      transition_out(table_head1.$$.fragment, local);
      transition_out(table_head2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(table_head0, detaching);
      destroy_component(table_head1, detaching);
      destroy_component(table_head2, detaching);
    }
  };
}
function create_default_slot_9$3(ctx) {
  let table_row;
  let current;
  table_row = new Table_row({
    props: {
      $$slots: { default: [create_default_slot_10$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_row_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        table_row_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_8$3(ctx) {
  let div;
  let raw_value = (
    /*rule*/
    ctx[7].title.value + ""
  );
  return {
    c() {
      div = element("div");
      attr(div, "class", "font-medium");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      div.innerHTML = raw_value;
    },
    p(ctx2, dirty) {
      if (dirty & /*promotions*/
      1 && raw_value !== (raw_value = /*rule*/
      ctx2[7].title.value + ""))
        div.innerHTML = raw_value;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_default_slot_7$6(ctx) {
  let t_value = new Date(
    /*rule*/
    ctx[7].createdAt
  ).toLocaleDateString(void 0, {
    year: "numeric",
    month: "long",
    day: "numeric"
  }) + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*promotions*/
      1 && t_value !== (t_value = new Date(
        /*rule*/
        ctx2[7].createdAt
      ).toLocaleDateString(void 0, {
        year: "numeric",
        month: "long",
        day: "numeric"
      }) + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_6$7(ctx) {
  let t_value = getStatusText(
    /*rule*/
    ctx[7].status.value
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
      if (dirty & /*promotions*/
      1 && t_value !== (t_value = getStatusText(
        /*rule*/
        ctx2[7].status.value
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
function create_default_slot_5$7(ctx) {
  let badge;
  let current;
  badge = new Badge({
    props: {
      variant: (
        /*rule*/
        ctx[7].status.value === "publish" ? "default" : "secondary"
      ),
      $$slots: { default: [create_default_slot_6$7] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(badge.$$.fragment);
    },
    m(target, anchor) {
      mount_component(badge, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*promotions*/
      1)
        badge_changes.variant = /*rule*/
        ctx2[7].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, promotions*/
      1025) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(badge, detaching);
    }
  };
}
function create_default_slot_4$8(ctx) {
  let table_cell0;
  let t0;
  let table_cell1;
  let t1;
  let table_cell2;
  let t2;
  let current;
  table_cell0 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_8$3] },
      $$scope: { ctx }
    }
  });
  table_cell1 = new Table_cell({
    props: {
      $$slots: { default: [create_default_slot_7$6] },
      $$scope: { ctx }
    }
  });
  table_cell2 = new Table_cell({
    props: {
      class: "text-right",
      $$slots: { default: [create_default_slot_5$7] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_cell0.$$.fragment);
      t0 = space();
      create_component(table_cell1.$$.fragment);
      t1 = space();
      create_component(table_cell2.$$.fragment);
      t2 = space();
    },
    m(target, anchor) {
      mount_component(table_cell0, target, anchor);
      insert(target, t0, anchor);
      mount_component(table_cell1, target, anchor);
      insert(target, t1, anchor);
      mount_component(table_cell2, target, anchor);
      insert(target, t2, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_cell0_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_cell0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell0.$set(table_cell0_changes);
      const table_cell1_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_cell1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell1.$set(table_cell1_changes);
      const table_cell2_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_cell2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_cell2.$set(table_cell2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_cell0.$$.fragment, local);
      transition_in(table_cell1.$$.fragment, local);
      transition_in(table_cell2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_cell0.$$.fragment, local);
      transition_out(table_cell1.$$.fragment, local);
      transition_out(table_cell2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
      destroy_component(table_cell0, detaching);
      destroy_component(table_cell1, detaching);
      destroy_component(table_cell2, detaching);
    }
  };
}
function create_each_block$a(ctx) {
  let table_row;
  let current;
  function click_handler2() {
    return (
      /*click_handler*/
      ctx[6](
        /*rule*/
        ctx[7]
      )
    );
  }
  table_row = new Table_row({
    props: {
      class: "cursor-pointer",
      $$slots: { default: [create_default_slot_4$8] },
      $$scope: { ctx }
    }
  });
  table_row.$on("click", click_handler2);
  return {
    c() {
      create_component(table_row.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_row, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const table_row_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_row_changes.$$scope = { dirty, ctx };
      }
      table_row.$set(table_row_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_row.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_row.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_row, detaching);
    }
  };
}
function create_default_slot_3$9(ctx) {
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*promotions*/
    ctx[0]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$a(get_each_context$a(ctx, each_value, i));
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
      if (dirty & /*navigate, promotions, Date, undefined*/
      9) {
        each_value = ensure_array_like(
          /*promotions*/
          ctx2[0]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$a(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$a(child_ctx);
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
function create_default_slot_2$b(ctx) {
  let table_header;
  let t;
  let table_body;
  let current;
  table_header = new Table_header({
    props: {
      $$slots: { default: [create_default_slot_9$3] },
      $$scope: { ctx }
    }
  });
  table_body = new Table_body({
    props: {
      $$slots: { default: [create_default_slot_3$9] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_header.$$.fragment);
      t = space();
      create_component(table_body.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_header, target, anchor);
      insert(target, t, anchor);
      mount_component(table_body, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_header_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        table_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_header.$set(table_header_changes);
      const table_body_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_body_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_body.$set(table_body_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_header.$$.fragment, local);
      transition_in(table_body.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_header.$$.fragment, local);
      transition_out(table_body.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(table_header, detaching);
      destroy_component(table_body, detaching);
    }
  };
}
function create_default_slot_1$d(ctx) {
  let table_root;
  let current;
  table_root = new Table({
    props: {
      $$slots: { default: [create_default_slot_2$b] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(table_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(table_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const table_root_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        table_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      table_root.$set(table_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(table_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(table_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(table_root, detaching);
    }
  };
}
function create_default_slot$q(ctx) {
  let card_header;
  let t;
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  card_header = new Card_header({
    props: {
      class: "flex  items-center justify-between sm:flex-row",
      $$slots: { default: [create_default_slot_14] },
      $$scope: { ctx }
    }
  });
  const if_block_creators = [create_if_block$j, create_else_block$8];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*promotions*/
      ctx2[0] && /*promotions*/
      ctx2[0].length > 0
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      1024) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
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
      transition_in(card_header.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block_anchor);
      }
      destroy_component(card_header, detaching);
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_fragment$E(ctx) {
  let div1;
  let div0;
  let badgepercent;
  let t0;
  let h2;
  let t2;
  let p0;
  let t4;
  let p1;
  let t6;
  let settingssyncstatus;
  let t7;
  let card_root;
  let current;
  badgepercent = new BadgePercent({
    props: {
      class: "text-foreground/75 mb-4 h-10 w-10"
    }
  });
  settingssyncstatus = new Settings_sync_status({
    props: {
      key: "promotions",
      title: wp.i18n.__("Sync promotions", "leat"),
      mutationFn: (
        /*func*/
        ctx[4]
      ),
      onMutationSuccess: (
        /*func_1*/
        ctx[5]
      )
    }
  });
  card_root = new Card({
    props: {
      class: "col-span-8 sm:order-2 sm:col-span-6",
      $$slots: { default: [create_default_slot$q] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(badgepercent.$$.fragment);
      t0 = space();
      h2 = element("h2");
      h2.textContent = `${wp.i18n.__("Promotions")}`;
      t2 = space();
      p0 = element("p");
      p0.textContent = `${wp.i18n.__("Sync promotionss from Leat and manage how they are displayed on your website.")}`;
      t4 = space();
      p1 = element("p");
      p1.textContent = `${wp.i18n.__("Any promotions removed from Leat will be automatically synchronized and removed from your WordPress site upon next sync.")}`;
      t6 = space();
      create_component(settingssyncstatus.$$.fragment);
      t7 = space();
      create_component(card_root.$$.fragment);
      attr(h2, "class", "mb-3 text-lg font-semibold");
      attr(p0, "class", "mb-2");
      attr(p1, "class", "text-muted-foreground/75 mb-4 text-xs");
      attr(div0, "class", "col-span-8 sm:order-1 sm:col-span-2 sm:mt-2");
      attr(div1, "class", "grid grid-cols-8 gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(badgepercent, div0, null);
      append(div0, t0);
      append(div0, h2);
      append(div0, t2);
      append(div0, p0);
      append(div0, t4);
      append(div0, p1);
      append(div0, t6);
      mount_component(settingssyncstatus, div0, null);
      append(div1, t7);
      mount_component(card_root, div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const card_root_changes = {};
      if (dirty & /*$$scope, promotions*/
      1025) {
        card_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badgepercent.$$.fragment, local);
      transition_in(settingssyncstatus.$$.fragment, local);
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badgepercent.$$.fragment, local);
      transition_out(settingssyncstatus.$$.fragment, local);
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(badgepercent);
      destroy_component(settingssyncstatus);
      destroy_component(card_root);
    }
  };
}
function instance$D($$self, $$props, $$invalidate) {
  let { promotions = [] } = $$props;
  const client = useQueryClient();
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const func2 = () => service2.syncPromotions();
  const func_12 = () => client.invalidateQueries({ queryKey: [QueryKeys.promotionRules] });
  const click_handler2 = (rule) => navigate(`promotion-rules/${rule.id}`);
  $$self.$$set = ($$props2) => {
    if ("promotions" in $$props2)
      $$invalidate(0, promotions = $$props2.promotions);
  };
  return [promotions, client, service2, navigate, func2, func_12, click_handler2];
}
class Promotion_rules_table extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$D, create_fragment$E, safe_not_equal, { promotions: 0 });
  }
}
function create_if_block_1$9(ctx) {
  let promotionrulestable;
  let current;
  promotionrulestable = new Promotion_rules_table({
    props: { promotions: (
      /*$query*/
      ctx[0].data
    ) }
  });
  return {
    c() {
      create_component(promotionrulestable.$$.fragment);
    },
    m(target, anchor) {
      mount_component(promotionrulestable, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const promotionrulestable_changes = {};
      if (dirty & /*$query*/
      1)
        promotionrulestable_changes.promotions = /*$query*/
        ctx2[0].data;
      promotionrulestable.$set(promotionrulestable_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(promotionrulestable.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(promotionrulestable.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(promotionrulestable, detaching);
    }
  };
}
function create_if_block$i(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_fragment$D(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$i, create_if_block_1$9];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isSuccess
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
function instance$C($$self, $$props, $$invalidate) {
  let $query;
  const service2 = new SettingsAdminService();
  const query = createQuery({
    queryKey: [QueryKeys.promotionRules],
    retry: false,
    queryFn: async () => await service2.getPromotionRules(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  return [$query, query];
}
class Page_promotions extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$C, create_fragment$D, safe_not_equal, {});
  }
}
function get_each_context$9(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[3] = list[i];
  return child_ctx;
}
function create_default_slot_6$6(ctx) {
  let t_value = (
    /*option*/
    ctx[3].title + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_5$6(ctx) {
  let t_value = (
    /*option*/
    ctx[3].description + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_4$7(ctx) {
  let card_title;
  let t;
  let card_description;
  let current;
  card_title = new Card_title({
    props: {
      class: "text-xl",
      $$slots: { default: [create_default_slot_6$6] },
      $$scope: { ctx }
    }
  });
  card_description = new Card_description({
    props: {
      $$slots: { default: [create_default_slot_5$6] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
      t = space();
      create_component(card_description.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      insert(target, t, anchor);
      mount_component(card_description, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      64) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const card_description_changes = {};
      if (dirty & /*$$scope*/
      64) {
        card_description_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_description.$set(card_description_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(card_description.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(card_description.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_title, detaching);
      destroy_component(card_description, detaching);
    }
  };
}
function create_else_block$7(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      class: "w-full",
      $$slots: { default: [create_default_slot_3$8] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*option*/
    ctx[3].action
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
      if (dirty & /*$$scope*/
      64) {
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
function create_if_block$h(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      href: (
        /*option*/
        ctx[3].link
      ),
      variant: "secondary",
      class: "w-full",
      target: "_blank",
      rel: "noopener noreferrer",
      $$slots: { default: [create_default_slot_2$a] },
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
      if (dirty & /*$$scope*/
      64) {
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
function create_default_slot_3$8(ctx) {
  let t_value = (
    /*option*/
    ctx[3].cta + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_2$a(ctx) {
  let t_value = (
    /*option*/
    ctx[3].cta + ""
  );
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_1$c(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$h, create_else_block$7];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    var _a;
    if (
      /*option*/
      (_a = ctx2[3]) == null ? void 0 : _a.link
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
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_default_slot$p(ctx) {
  let card_header;
  let t0;
  let card_content;
  let t1;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_4$7] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$c] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t0 = space();
      create_component(card_content.$$.fragment);
      t1 = space();
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t0, anchor);
      mount_component(card_content, target, anchor);
      insert(target, t1, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      64) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope*/
      64) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_each_block$9(key_1, ctx) {
  let first;
  let card_root;
  let current;
  card_root = new Card({
    props: {
      $$slots: { default: [create_default_slot$p] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(card_root.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(card_root, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const card_root_changes = {};
      if (dirty & /*$$scope*/
      64) {
        card_root_changes.$$scope = { dirty, ctx };
      }
      card_root.$set(card_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(card_root, detaching);
    }
  };
}
function create_fragment$C(ctx) {
  let div;
  let each_blocks = [];
  let each_1_lookup = /* @__PURE__ */ new Map();
  let current;
  let each_value = ensure_array_like(
    /*options*/
    ctx[0]
  );
  const get_key = (ctx2) => (
    /*option*/
    ctx2[3].id
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context$9(ctx, each_value, i);
    let key = get_key(child_ctx);
    each_1_lookup.set(key, each_blocks[i] = create_each_block$9(key, child_ctx));
  }
  return {
    c() {
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", "grid grid-cols-2 gap-4");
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
    p(ctx2, [dirty]) {
      if (dirty & /*options*/
      1) {
        each_value = ensure_array_like(
          /*options*/
          ctx2[0]
        );
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx2, each_value, each_1_lookup, div, outro_and_destroy_block, create_each_block$9, null, get_each_context$9);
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
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d();
      }
    }
  };
}
function instance$B($$self) {
  const navigate = useNavigate();
  const onboarding = useOnboarding();
  const options = [
    {
      id: "connect-account-option",
      variant: "primary",
      title: wp.i18n.__("Existing Leat user?", "leat-crm"),
      description: wp.i18n.__("Connect your account to get started.", "leat-crm"),
      cta: "Connect account",
      action: () => {
        const { href } = onboarding.completeAndNavigate(OnboardingStepId.welcome, OnboardingStepId.connectAccount);
        navigate(href);
      }
    },
    {
      id: "create-account-option",
      variant: "secondary",
      title: wp.i18n.__("New to Leat?", "leat-crm"),
      description: wp.i18n.__("Create a new account to get started.", "leat-crm"),
      cta: "Create an account",
      link: outboundUrl({
        url: "https://business.leat.com/sign-up",
        source: "woocommerce",
        medium: "onboarding",
        campaign: "wp-plugin"
      })
    }
  ];
  return [options];
}
class Onboarding_account extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$B, create_fragment$C, safe_not_equal, {});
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
class LeatAdminService {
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
  async searchProducts(term) {
    const { data, error } = await api.post(`/leat/private/wc-products`, {
      term
    });
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async getInitialProducts(ids) {
    if (!ids) {
      return [];
    }
    const idsParam = Array.isArray(ids) ? ids.join(",") : ids;
    const { data, error } = await api.get(`/leat/private/wc-products?ids=${idsParam}`);
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async searchCategories(term) {
    const { data, error } = await api.post(`/leat/private/wc-categories`, {
      term
    });
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
  async getInitialCategories(ids) {
    if (!ids) {
      return [];
    }
    const idsParam = Array.isArray(ids) ? ids.join(",") : ids;
    const { data, error } = await api.get(`/leat/private/wc-categories?ids=${idsParam}`);
    if (error ?? !data) {
      if (error) {
        throw new LeatApiError(error.status, error.statusText, error.data);
      }
      throw new Error("No data returned");
    }
    return data;
  }
}
const service$1 = new LeatAdminService();
function create_default_slot$o(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[5],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        32)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[5],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[5]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[5],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$B(ctx) {
  let commandprimitive_root;
  let updating_value;
  let current;
  const commandprimitive_root_spread_levels = [
    {
      class: cn(
        "bg-popover text-popover-foreground flex h-full w-full flex-col overflow-hidden rounded-md",
        /*className*/
        ctx[1]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  function commandprimitive_root_value_binding(value) {
    ctx[4](value);
  }
  let commandprimitive_root_props = {
    $$slots: { default: [create_default_slot$o] },
    $$scope: { ctx }
  };
  for (let i = 0; i < commandprimitive_root_spread_levels.length; i += 1) {
    commandprimitive_root_props = assign(commandprimitive_root_props, commandprimitive_root_spread_levels[i]);
  }
  if (
    /*value*/
    ctx[0] !== void 0
  ) {
    commandprimitive_root_props.value = /*value*/
    ctx[0];
  }
  commandprimitive_root = new Command$1({ props: commandprimitive_root_props });
  binding_callbacks.push(() => bind(commandprimitive_root, "value", commandprimitive_root_value_binding));
  return {
    c() {
      create_component(commandprimitive_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(commandprimitive_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const commandprimitive_root_changes = dirty & /*className, $$restProps*/
      6 ? get_spread_update(commandprimitive_root_spread_levels, [
        dirty & /*className*/
        2 && {
          class: cn(
            "bg-popover text-popover-foreground flex h-full w-full flex-col overflow-hidden rounded-md",
            /*className*/
            ctx2[1]
          )
        },
        dirty & /*$$restProps*/
        4 && get_spread_object(
          /*$$restProps*/
          ctx2[2]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      32) {
        commandprimitive_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_value && dirty & /*value*/
      1) {
        updating_value = true;
        commandprimitive_root_changes.value = /*value*/
        ctx2[0];
        add_flush_callback(() => updating_value = false);
      }
      commandprimitive_root.$set(commandprimitive_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(commandprimitive_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(commandprimitive_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(commandprimitive_root, detaching);
    }
  };
}
function instance$A($$self, $$props, $$invalidate) {
  const omit_props_names = ["value", "class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { value = void 0 } = $$props;
  let { class: className = void 0 } = $$props;
  function commandprimitive_root_value_binding(value$1) {
    value = value$1;
    $$invalidate(0, value);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(5, $$scope = $$new_props.$$scope);
  };
  return [
    value,
    className,
    $$restProps,
    slots,
    commandprimitive_root_value_binding,
    $$scope
  ];
}
class Command extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$A, create_fragment$B, safe_not_equal, { value: 0, class: 1 });
  }
}
function create_default_slot$n(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$A(ctx) {
  let commandprimitive_empty;
  let current;
  const commandprimitive_empty_spread_levels = [
    {
      class: cn(
        "py-6 text-center text-sm",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let commandprimitive_empty_props = {
    $$slots: { default: [create_default_slot$n] },
    $$scope: { ctx }
  };
  for (let i = 0; i < commandprimitive_empty_spread_levels.length; i += 1) {
    commandprimitive_empty_props = assign(commandprimitive_empty_props, commandprimitive_empty_spread_levels[i]);
  }
  commandprimitive_empty = new CommandEmpty({ props: commandprimitive_empty_props });
  return {
    c() {
      create_component(commandprimitive_empty.$$.fragment);
    },
    m(target, anchor) {
      mount_component(commandprimitive_empty, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const commandprimitive_empty_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(commandprimitive_empty_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "py-6 text-center text-sm",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      8) {
        commandprimitive_empty_changes.$$scope = { dirty, ctx: ctx2 };
      }
      commandprimitive_empty.$set(commandprimitive_empty_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(commandprimitive_empty.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(commandprimitive_empty.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(commandprimitive_empty, detaching);
    }
  };
}
function instance$z($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(3, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, $$scope];
}
class Command_empty extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$z, create_fragment$A, safe_not_equal, { class: 0 });
  }
}
function create_default_slot$m(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[2].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$z(ctx) {
  let commandprimitive_group;
  let current;
  const commandprimitive_group_spread_levels = [
    {
      class: cn(
        "text-foreground [&_[data-cmdk-group-heading]]:text-muted-foreground overflow-hidden p-1 [&_[data-cmdk-group-heading]]:px-2 [&_[data-cmdk-group-heading]]:py-1.5 [&_[data-cmdk-group-heading]]:text-xs [&_[data-cmdk-group-heading]]:font-medium",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[1]
  ];
  let commandprimitive_group_props = {
    $$slots: { default: [create_default_slot$m] },
    $$scope: { ctx }
  };
  for (let i = 0; i < commandprimitive_group_spread_levels.length; i += 1) {
    commandprimitive_group_props = assign(commandprimitive_group_props, commandprimitive_group_spread_levels[i]);
  }
  commandprimitive_group = new CommandGroup({ props: commandprimitive_group_props });
  return {
    c() {
      create_component(commandprimitive_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(commandprimitive_group, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const commandprimitive_group_changes = dirty & /*className, $$restProps*/
      3 ? get_spread_update(commandprimitive_group_spread_levels, [
        dirty & /*className*/
        1 && {
          class: cn(
            "text-foreground [&_[data-cmdk-group-heading]]:text-muted-foreground overflow-hidden p-1 [&_[data-cmdk-group-heading]]:px-2 [&_[data-cmdk-group-heading]]:py-1.5 [&_[data-cmdk-group-heading]]:text-xs [&_[data-cmdk-group-heading]]:font-medium",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        2 && get_spread_object(
          /*$$restProps*/
          ctx2[1]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      8) {
        commandprimitive_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      commandprimitive_group.$set(commandprimitive_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(commandprimitive_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(commandprimitive_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(commandprimitive_group, detaching);
    }
  };
}
function instance$y($$self, $$props, $$invalidate) {
  const omit_props_names = ["class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(1, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(3, $$scope = $$new_props.$$scope);
  };
  return [className, $$restProps, slots, $$scope];
}
class Command_group extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$y, create_fragment$z, safe_not_equal, { class: 0 });
  }
}
const get_default_slot_changes = (dirty) => ({
  action: dirty & /*action*/
  32,
  attrs: dirty & /*attrs*/
  64
});
const get_default_slot_context = (ctx) => ({
  action: (
    /*action*/
    ctx[5]
  ),
  attrs: (
    /*attrs*/
    ctx[6]
  )
});
function create_default_slot$l(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[3].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[4],
    get_default_slot_context
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope, action, attrs*/
        112)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[4],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[4]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[4],
              dirty,
              get_default_slot_changes
            ),
            get_default_slot_context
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$y(ctx) {
  let commandprimitive_item;
  let current;
  const commandprimitive_item_spread_levels = [
    { asChild: (
      /*asChild*/
      ctx[0]
    ) },
    {
      class: cn(
        "aria-selected:bg-accent aria-selected:text-accent-foreground relative flex cursor-default select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50",
        /*className*/
        ctx[1]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  let commandprimitive_item_props = {
    $$slots: {
      default: [
        create_default_slot$l,
        ({ action, attrs }) => ({ 5: action, 6: attrs }),
        ({ action, attrs }) => (action ? 32 : 0) | (attrs ? 64 : 0)
      ]
    },
    $$scope: { ctx }
  };
  for (let i = 0; i < commandprimitive_item_spread_levels.length; i += 1) {
    commandprimitive_item_props = assign(commandprimitive_item_props, commandprimitive_item_spread_levels[i]);
  }
  commandprimitive_item = new CommandItem({ props: commandprimitive_item_props });
  return {
    c() {
      create_component(commandprimitive_item.$$.fragment);
    },
    m(target, anchor) {
      mount_component(commandprimitive_item, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const commandprimitive_item_changes = dirty & /*asChild, className, $$restProps*/
      7 ? get_spread_update(commandprimitive_item_spread_levels, [
        dirty & /*asChild*/
        1 && { asChild: (
          /*asChild*/
          ctx2[0]
        ) },
        dirty & /*className*/
        2 && {
          class: cn(
            "aria-selected:bg-accent aria-selected:text-accent-foreground relative flex cursor-default select-none items-center rounded-sm px-2 py-1.5 text-sm outline-none data-[disabled]:pointer-events-none data-[disabled]:opacity-50",
            /*className*/
            ctx2[1]
          )
        },
        dirty & /*$$restProps*/
        4 && get_spread_object(
          /*$$restProps*/
          ctx2[2]
        )
      ]) : {};
      if (dirty & /*$$scope, action, attrs*/
      112) {
        commandprimitive_item_changes.$$scope = { dirty, ctx: ctx2 };
      }
      commandprimitive_item.$set(commandprimitive_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(commandprimitive_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(commandprimitive_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(commandprimitive_item, detaching);
    }
  };
}
function instance$x($$self, $$props, $$invalidate) {
  const omit_props_names = ["asChild", "class"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { asChild = false } = $$props;
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("asChild" in $$new_props)
      $$invalidate(0, asChild = $$new_props.asChild);
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("$$scope" in $$new_props)
      $$invalidate(4, $$scope = $$new_props.$$scope);
  };
  return [asChild, className, $$restProps, slots, $$scope];
}
class Command_item extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$x, create_fragment$y, safe_not_equal, { asChild: 0, class: 1 });
  }
}
function create_fragment$x(ctx) {
  let div;
  let search;
  let t;
  let commandprimitive_input;
  let updating_value;
  let current;
  search = new Search({
    props: {
      class: "mr-2 h-4 w-4 shrink-0 opacity-50"
    }
  });
  const commandprimitive_input_spread_levels = [
    {
      class: cn(
        "!border-input !ring-offset-background !placeholder:text-muted-foreground focus-visible:ring-ring flex !h-8 !min-h-8 w-full rounded-md !border bg-transparent px-3 py-2 text-sm !shadow-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
        /*className*/
        ctx[1]
      )
    },
    /*$$restProps*/
    ctx[2]
  ];
  function commandprimitive_input_value_binding(value) {
    ctx[3](value);
  }
  let commandprimitive_input_props = {};
  for (let i = 0; i < commandprimitive_input_spread_levels.length; i += 1) {
    commandprimitive_input_props = assign(commandprimitive_input_props, commandprimitive_input_spread_levels[i]);
  }
  if (
    /*value*/
    ctx[0] !== void 0
  ) {
    commandprimitive_input_props.value = /*value*/
    ctx[0];
  }
  commandprimitive_input = new CommandInput({ props: commandprimitive_input_props });
  binding_callbacks.push(() => bind(commandprimitive_input, "value", commandprimitive_input_value_binding));
  return {
    c() {
      div = element("div");
      create_component(search.$$.fragment);
      t = space();
      create_component(commandprimitive_input.$$.fragment);
      attr(div, "class", "flex items-center border-b px-2");
      attr(div, "data-cmdk-input-wrapper", "");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(search, div, null);
      append(div, t);
      mount_component(commandprimitive_input, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const commandprimitive_input_changes = dirty & /*className, $$restProps*/
      6 ? get_spread_update(commandprimitive_input_spread_levels, [
        dirty & /*className*/
        2 && {
          class: cn(
            "!border-input !ring-offset-background !placeholder:text-muted-foreground focus-visible:ring-ring flex !h-8 !min-h-8 w-full rounded-md !border bg-transparent px-3 py-2 text-sm !shadow-sm file:border-0 file:bg-transparent file:text-sm file:font-medium focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50",
            /*className*/
            ctx2[1]
          )
        },
        dirty & /*$$restProps*/
        4 && get_spread_object(
          /*$$restProps*/
          ctx2[2]
        )
      ]) : {};
      if (!updating_value && dirty & /*value*/
      1) {
        updating_value = true;
        commandprimitive_input_changes.value = /*value*/
        ctx2[0];
        add_flush_callback(() => updating_value = false);
      }
      commandprimitive_input.$set(commandprimitive_input_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(search.$$.fragment, local);
      transition_in(commandprimitive_input.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(search.$$.fragment, local);
      transition_out(commandprimitive_input.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(search);
      destroy_component(commandprimitive_input);
    }
  };
}
function instance$w($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "value"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { class: className = void 0 } = $$props;
  let { value = "" } = $$props;
  function commandprimitive_input_value_binding(value$1) {
    value = value$1;
    $$invalidate(0, value);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(2, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
  };
  return [value, className, $$restProps, commandprimitive_input_value_binding];
}
class Command_input extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$w, create_fragment$x, safe_not_equal, { class: 1, value: 0 });
  }
}
function create_default_slot$k(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[4].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[5],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        32)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[5],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[5]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[5],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$w(ctx) {
  let popoverprimitive_content;
  let current;
  const popoverprimitive_content_spread_levels = [
    { transition: (
      /*transition*/
      ctx[1]
    ) },
    {
      transitionConfig: (
        /*transitionConfig*/
        ctx[2]
      )
    },
    {
      class: cn(
        "bg-popover text-popover-foreground z-50 w-72 rounded-md border p-4 shadow-md outline-none",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[3]
  ];
  let popoverprimitive_content_props = {
    $$slots: { default: [create_default_slot$k] },
    $$scope: { ctx }
  };
  for (let i = 0; i < popoverprimitive_content_spread_levels.length; i += 1) {
    popoverprimitive_content_props = assign(popoverprimitive_content_props, popoverprimitive_content_spread_levels[i]);
  }
  popoverprimitive_content = new Popover_content$1({ props: popoverprimitive_content_props });
  return {
    c() {
      create_component(popoverprimitive_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(popoverprimitive_content, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const popoverprimitive_content_changes = dirty & /*transition, transitionConfig, className, $$restProps*/
      15 ? get_spread_update(popoverprimitive_content_spread_levels, [
        dirty & /*transition*/
        2 && { transition: (
          /*transition*/
          ctx2[1]
        ) },
        dirty & /*transitionConfig*/
        4 && {
          transitionConfig: (
            /*transitionConfig*/
            ctx2[2]
          )
        },
        dirty & /*className*/
        1 && {
          class: cn(
            "bg-popover text-popover-foreground z-50 w-72 rounded-md border p-4 shadow-md outline-none",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        8 && get_spread_object(
          /*$$restProps*/
          ctx2[3]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      32) {
        popoverprimitive_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popoverprimitive_content.$set(popoverprimitive_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(popoverprimitive_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(popoverprimitive_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(popoverprimitive_content, detaching);
    }
  };
}
function instance$v($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "transition", "transitionConfig"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { transition = flyAndScale } = $$props;
  let { transitionConfig = void 0 } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(3, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("transition" in $$new_props)
      $$invalidate(1, transition = $$new_props.transition);
    if ("transitionConfig" in $$new_props)
      $$invalidate(2, transitionConfig = $$new_props.transitionConfig);
    if ("$$scope" in $$new_props)
      $$invalidate(5, $$scope = $$new_props.$$scope);
  };
  return [className, transition, transitionConfig, $$restProps, slots, $$scope];
}
class Popover_content extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$v, create_fragment$w, safe_not_equal, {
      class: 0,
      transition: 1,
      transitionConfig: 2
    });
  }
}
const Root$1 = Popover;
const Trigger$1 = Popover_trigger;
function get_each_context$8(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[12] = list[i];
  return child_ctx;
}
function create_default_slot_7$5(ctx) {
  let t0;
  let t1;
  let chevronsupdown;
  let current;
  chevronsupdown = new ChevronsUpDown({
    props: {
      class: "ml-2 h-4 w-4 shrink-0 opacity-50"
    }
  });
  return {
    c() {
      t0 = text(
        /*selectedValue*/
        ctx[7]
      );
      t1 = space();
      create_component(chevronsupdown.$$.fragment);
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      mount_component(chevronsupdown, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (!current || dirty & /*selectedValue*/
      128)
        set_data(
          t0,
          /*selectedValue*/
          ctx2[7]
        );
    },
    i(local) {
      if (current)
        return;
      transition_in(chevronsupdown.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronsupdown.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(chevronsupdown, detaching);
    }
  };
}
function create_default_slot_6$5(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      builders: [
        /*builder*/
        ctx[15]
      ],
      variant: "outline",
      role: "combobox",
      "aria-expanded": (
        /*open*/
        ctx[6]
      ),
      class: cn(
        "h-8 justify-between",
        /*className*/
        ctx[1],
        /*widthClass*/
        ctx[4]
      ),
      $$slots: { default: [create_default_slot_7$5] },
      $$scope: { ctx }
    }
  });
  button.$on("click", click_handler);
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
      if (dirty & /*builder*/
      32768)
        button_changes.builders = [
          /*builder*/
          ctx2[15]
        ];
      if (dirty & /*open*/
      64)
        button_changes["aria-expanded"] = /*open*/
        ctx2[6];
      if (dirty & /*className, widthClass*/
      18)
        button_changes.class = cn(
          "h-8 justify-between",
          /*className*/
          ctx2[1],
          /*widthClass*/
          ctx2[4]
        );
      if (dirty & /*$$scope, selectedValue*/
      65664) {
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
function create_default_slot_5$5(ctx) {
  let t;
  return {
    c() {
      t = text(
        /*noResultsText*/
        ctx[5]
      );
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*noResultsText*/
      32)
        set_data(
          t,
          /*noResultsText*/
          ctx2[5]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_4$6(ctx) {
  let check;
  let t0;
  let t1_value = (
    /*item*/
    ctx[12].label + ""
  );
  let t1;
  let t2;
  let current;
  check = new Check({
    props: {
      class: cn(
        "mr-2 h-4 w-4",
        /*value*/
        ctx[0] !== /*item*/
        ctx[12].value && "text-transparent"
      )
    }
  });
  return {
    c() {
      create_component(check.$$.fragment);
      t0 = space();
      t1 = text(t1_value);
      t2 = space();
    },
    m(target, anchor) {
      mount_component(check, target, anchor);
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      insert(target, t2, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const check_changes = {};
      if (dirty & /*value, items*/
      9)
        check_changes.class = cn(
          "mr-2 h-4 w-4",
          /*value*/
          ctx2[0] !== /*item*/
          ctx2[12].value && "text-transparent"
        );
      check.$set(check_changes);
      if ((!current || dirty & /*items*/
      8) && t1_value !== (t1_value = /*item*/
      ctx2[12].label + ""))
        set_data(t1, t1_value);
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
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
      }
      destroy_component(check, detaching);
    }
  };
}
function create_each_block$8(ctx) {
  let command_item;
  let current;
  function func2(...args) {
    return (
      /*func*/
      ctx[9](
        /*ids*/
        ctx[11],
        ...args
      )
    );
  }
  command_item = new Command_item({
    props: {
      value: (
        /*item*/
        ctx[12].value
      ),
      onSelect: func2,
      $$slots: { default: [create_default_slot_4$6] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_item.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_item, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const command_item_changes = {};
      if (dirty & /*items*/
      8)
        command_item_changes.value = /*item*/
        ctx[12].value;
      if (dirty & /*value, ids*/
      2049)
        command_item_changes.onSelect = func2;
      if (dirty & /*$$scope, items, value*/
      65545) {
        command_item_changes.$$scope = { dirty, ctx };
      }
      command_item.$set(command_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(command_item, detaching);
    }
  };
}
function create_default_slot_3$7(ctx) {
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*items*/
    ctx[3]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$8(get_each_context$8(ctx, each_value, i));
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
      if (dirty & /*items, value, closeAndFocusTrigger, ids*/
      2313) {
        each_value = ensure_array_like(
          /*items*/
          ctx2[3]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$8(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$8(child_ctx);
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
function create_default_slot_2$9(ctx) {
  let command_input;
  let t0;
  let command_empty;
  let t1;
  let command_group;
  let current;
  command_input = new Command_input({
    props: {
      placeholder: (
        // translators: %s: label
        wp.i18n.sprintf(
          wp.i18n.__("Search a %s"),
          /*itemName*/
          ctx[2]
        )
      )
    }
  });
  command_empty = new Command_empty({
    props: {
      $$slots: { default: [create_default_slot_5$5] },
      $$scope: { ctx }
    }
  });
  command_group = new Command_group({
    props: {
      $$slots: { default: [create_default_slot_3$7] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_input.$$.fragment);
      t0 = space();
      create_component(command_empty.$$.fragment);
      t1 = space();
      create_component(command_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_input, target, anchor);
      insert(target, t0, anchor);
      mount_component(command_empty, target, anchor);
      insert(target, t1, anchor);
      mount_component(command_group, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_input_changes = {};
      if (dirty & /*itemName*/
      4)
        command_input_changes.placeholder = // translators: %s: label
        wp.i18n.sprintf(
          wp.i18n.__("Search a %s"),
          /*itemName*/
          ctx2[2]
        );
      command_input.$set(command_input_changes);
      const command_empty_changes = {};
      if (dirty & /*$$scope, noResultsText*/
      65568) {
        command_empty_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_empty.$set(command_empty_changes);
      const command_group_changes = {};
      if (dirty & /*$$scope, items, value, ids*/
      67593) {
        command_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_group.$set(command_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_input.$$.fragment, local);
      transition_in(command_empty.$$.fragment, local);
      transition_in(command_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_input.$$.fragment, local);
      transition_out(command_empty.$$.fragment, local);
      transition_out(command_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(command_input, detaching);
      destroy_component(command_empty, detaching);
      destroy_component(command_group, detaching);
    }
  };
}
function create_default_slot_1$b(ctx) {
  let command_root;
  let current;
  command_root = new Command({
    props: {
      $$slots: { default: [create_default_slot_2$9] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_root_changes = {};
      if (dirty & /*$$scope, items, value, ids, noResultsText, itemName*/
      67629) {
        command_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_root.$set(command_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(command_root, detaching);
    }
  };
}
function create_default_slot$j(ctx) {
  let popover_trigger;
  let t;
  let popover_content;
  let current;
  popover_trigger = new Trigger$1({
    props: {
      asChild: true,
      $$slots: {
        default: [
          create_default_slot_6$5,
          ({ builder }) => ({ 15: builder }),
          ({ builder }) => builder ? 32768 : 0
        ]
      },
      $$scope: { ctx }
    }
  });
  popover_content = new Popover_content({
    props: {
      class: cn(
        "justify-between p-0",
        /*widthClass*/
        ctx[4]
      ),
      $$slots: { default: [create_default_slot_1$b] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(popover_trigger.$$.fragment);
      t = space();
      create_component(popover_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(popover_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(popover_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const popover_trigger_changes = {};
      if (dirty & /*$$scope, builder, open, className, widthClass, selectedValue*/
      98514) {
        popover_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_trigger.$set(popover_trigger_changes);
      const popover_content_changes = {};
      if (dirty & /*widthClass*/
      16)
        popover_content_changes.class = cn(
          "justify-between p-0",
          /*widthClass*/
          ctx2[4]
        );
      if (dirty & /*$$scope, items, value, ids, noResultsText, itemName*/
      67629) {
        popover_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_content.$set(popover_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(popover_trigger.$$.fragment, local);
      transition_in(popover_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(popover_trigger.$$.fragment, local);
      transition_out(popover_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(popover_trigger, detaching);
      destroy_component(popover_content, detaching);
    }
  };
}
function create_fragment$v(ctx) {
  let popover_root;
  let updating_open;
  let current;
  function popover_root_open_binding(value) {
    ctx[10](value);
  }
  let popover_root_props = {
    $$slots: {
      default: [
        create_default_slot$j,
        ({ ids }) => ({ 11: ids }),
        ({ ids }) => ids ? 2048 : 0
      ]
    },
    $$scope: { ctx }
  };
  if (
    /*open*/
    ctx[6] !== void 0
  ) {
    popover_root_props.open = /*open*/
    ctx[6];
  }
  popover_root = new Root$1({ props: popover_root_props });
  binding_callbacks.push(() => bind(popover_root, "open", popover_root_open_binding));
  return {
    c() {
      create_component(popover_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(popover_root, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const popover_root_changes = {};
      if (dirty & /*$$scope, widthClass, items, value, ids, noResultsText, itemName, open, className, selectedValue*/
      67839) {
        popover_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_open && dirty & /*open*/
      64) {
        updating_open = true;
        popover_root_changes.open = /*open*/
        ctx2[6];
        add_flush_callback(() => updating_open = false);
      }
      popover_root.$set(popover_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(popover_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(popover_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(popover_root, detaching);
    }
  };
}
const click_handler = (e) => {
  e.preventDefault();
};
function instance$u($$self, $$props, $$invalidate) {
  let selectedValue;
  let { class: className = void 0 } = $$props;
  let { itemName } = $$props;
  let { items = [] } = $$props;
  let { widthClass = "w-[300px]" } = $$props;
  let { noResultsText = wp.i18n.__("No results found") } = $$props;
  let { value = void 0 } = $$props;
  let open = false;
  function closeAndFocusTrigger(triggerId) {
    $$invalidate(6, open = false);
    tick().then(() => {
      var _a;
      (_a = document.getElementById(triggerId)) == null ? void 0 : _a.focus();
    });
  }
  const func2 = (ids, currentValue) => {
    if (value === currentValue) {
      $$invalidate(0, value = "");
    } else {
      $$invalidate(0, value = currentValue);
    }
    closeAndFocusTrigger(ids.trigger);
  };
  function popover_root_open_binding(value2) {
    open = value2;
    $$invalidate(6, open);
  }
  $$self.$$set = ($$props2) => {
    if ("class" in $$props2)
      $$invalidate(1, className = $$props2.class);
    if ("itemName" in $$props2)
      $$invalidate(2, itemName = $$props2.itemName);
    if ("items" in $$props2)
      $$invalidate(3, items = $$props2.items);
    if ("widthClass" in $$props2)
      $$invalidate(4, widthClass = $$props2.widthClass);
    if ("noResultsText" in $$props2)
      $$invalidate(5, noResultsText = $$props2.noResultsText);
    if ("value" in $$props2)
      $$invalidate(0, value = $$props2.value);
  };
  $$self.$$.update = () => {
    var _a;
    if ($$self.$$.dirty & /*items, value, itemName*/
    13) {
      $$invalidate(7, selectedValue = // translators: %s: itemName
      ((_a = items.find((f) => f.value === value)) == null ? void 0 : _a.label) ?? wp.i18n.sprintf(wp.i18n.__("Select a %s"), itemName));
    }
  };
  return [
    value,
    className,
    itemName,
    items,
    widthClass,
    noResultsText,
    open,
    selectedValue,
    closeAndFocusTrigger,
    func2,
    popover_root_open_binding
  ];
}
class Combobox extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$u, create_fragment$v, safe_not_equal, {
      class: 1,
      itemName: 2,
      items: 3,
      widthClass: 4,
      noResultsText: 5,
      value: 0
    });
  }
}
function create_fragment$u(ctx) {
  let div;
  let settingslabel;
  let t0;
  let combobox;
  let updating_value;
  let t1;
  let input;
  let div_class_value;
  let current;
  let mounted;
  let dispose;
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[6].label
      ),
      description: (
        /*$$props*/
        ctx[6].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[6].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[6].tooltip
      ),
      id: (
        /*id*/
        ctx[3]
      )
    }
  });
  function combobox_value_binding(value) {
    ctx[7](value);
  }
  let combobox_props = {
    items: (
      /*items*/
      ctx[4]
    ),
    itemName: (
      /*itemName*/
      ctx[5]
    ),
    widthClass: (
      /*widthClass*/
      ctx[2]
    ),
    class: "max-w-xl"
  };
  if (
    /*value*/
    ctx[0] !== void 0
  ) {
    combobox_props.value = /*value*/
    ctx[0];
  }
  combobox = new Combobox({ props: combobox_props });
  binding_callbacks.push(() => bind(combobox, "value", combobox_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingslabel.$$.fragment);
      t0 = space();
      create_component(combobox.$$.fragment);
      t1 = space();
      input = element("input");
      attr(input, "type", "hidden");
      attr(
        input,
        "name",
        /*id*/
        ctx[3]
      );
      attr(
        input,
        "id",
        /*id*/
        ctx[3]
      );
      attr(div, "class", div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx[1]
      ));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingslabel, div, null);
      append(div, t0);
      mount_component(combobox, div, null);
      append(div, t1);
      append(div, input);
      set_input_value(
        input,
        /*value*/
        ctx[0]
      );
      current = true;
      if (!mounted) {
        dispose = listen(
          input,
          "input",
          /*input_input_handler*/
          ctx[8]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.label = /*$$props*/
        ctx2[6].label;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.description = /*$$props*/
        ctx2[6].description;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[6].hideLabel;
      if (dirty & /*$$props*/
      64)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[6].tooltip;
      if (dirty & /*id*/
      8)
        settingslabel_changes.id = /*id*/
        ctx2[3];
      settingslabel.$set(settingslabel_changes);
      const combobox_changes = {};
      if (dirty & /*items*/
      16)
        combobox_changes.items = /*items*/
        ctx2[4];
      if (dirty & /*itemName*/
      32)
        combobox_changes.itemName = /*itemName*/
        ctx2[5];
      if (dirty & /*widthClass*/
      4)
        combobox_changes.widthClass = /*widthClass*/
        ctx2[2];
      if (!updating_value && dirty & /*value*/
      1) {
        updating_value = true;
        combobox_changes.value = /*value*/
        ctx2[0];
        add_flush_callback(() => updating_value = false);
      }
      combobox.$set(combobox_changes);
      if (!current || dirty & /*id*/
      8) {
        attr(
          input,
          "name",
          /*id*/
          ctx2[3]
        );
      }
      if (!current || dirty & /*id*/
      8) {
        attr(
          input,
          "id",
          /*id*/
          ctx2[3]
        );
      }
      if (dirty & /*value*/
      1) {
        set_input_value(
          input,
          /*value*/
          ctx2[0]
        );
      }
      if (!current || dirty & /*className*/
      2 && div_class_value !== (div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx2[1]
      ))) {
        attr(div, "class", div_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(combobox.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(combobox.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingslabel);
      destroy_component(combobox);
      mounted = false;
      dispose();
    }
  };
}
function instance$t($$self, $$props, $$invalidate) {
  let { class: className = void 0 } = $$props;
  let { widthClass = void 0 } = $$props;
  let { id } = $$props;
  let { items } = $$props;
  let { itemName } = $$props;
  let { value } = $$props;
  function combobox_value_binding(value$1) {
    value = value$1;
    $$invalidate(0, value);
  }
  function input_input_handler() {
    value = this.value;
    $$invalidate(0, value);
  }
  $$self.$$set = ($$new_props) => {
    $$invalidate(6, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("widthClass" in $$new_props)
      $$invalidate(2, widthClass = $$new_props.widthClass);
    if ("id" in $$new_props)
      $$invalidate(3, id = $$new_props.id);
    if ("items" in $$new_props)
      $$invalidate(4, items = $$new_props.items);
    if ("itemName" in $$new_props)
      $$invalidate(5, itemName = $$new_props.itemName);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
  };
  $$props = exclude_internal_props($$props);
  return [
    value,
    className,
    widthClass,
    id,
    items,
    itemName,
    $$props,
    combobox_value_binding,
    input_input_handler
  ];
}
class Settings_combobox extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$t, create_fragment$u, safe_not_equal, {
      class: 1,
      widthClass: 2,
      id: 3,
      items: 4,
      itemName: 5,
      value: 0
    });
  }
}
const service = new SettingsAdminService();
function getSettingByIdQueryConfig(id) {
  return {
    queryKey: [QueryKeys.settingById, id],
    retry: false,
    queryFn: async () => await service.getSetting({ id }),
    refetchOnWindowFocus: true
  };
}
function create_else_block$6(ctx) {
  let t_value = wp.i18n.__("Show", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block_6$1(ctx) {
  let t_value = wp.i18n.__("Hide", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$i(ctx) {
  let button;
  let mounted;
  let dispose;
  function select_block_type(ctx2, dirty) {
    if (
      /*showApiKey*/
      ctx2[5]
    )
      return create_if_block_6$1;
    return create_else_block$6;
  }
  let current_block_type = select_block_type(ctx);
  let if_block = current_block_type(ctx);
  return {
    c() {
      button = element("button");
      if_block.c();
      attr(button, "type", "button");
      attr(button, "class", "absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700");
    },
    m(target, anchor) {
      insert(target, button, anchor);
      if_block.m(button, null);
      if (!mounted) {
        dispose = listen(
          button,
          "click",
          /*toggleApiKeyVisibility*/
          ctx[10]
        );
        mounted = true;
      }
    },
    p(ctx2, dirty) {
      if (current_block_type !== (current_block_type = select_block_type(ctx2))) {
        if_block.d(1);
        if_block = current_block_type(ctx2);
        if (if_block) {
          if_block.c();
          if_block.m(button, null);
        }
      }
    },
    d(detaching) {
      if (detaching) {
        detach(button);
      }
      if_block.d();
      mounted = false;
      dispose();
    }
  };
}
function create_if_block_5$1(ctx) {
  let p;
  let t;
  return {
    c() {
      p = element("p");
      t = text(
        /*apiKeyError*/
        ctx[4]
      );
      attr(p, "class", "mt-2 text-red-500");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*apiKeyError*/
      16)
        set_data(
          t,
          /*apiKeyError*/
          ctx2[4]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_4$2(ctx) {
  let div;
  let p;
  let t1;
  let button;
  let t2_value = wp.i18n.__("Save API Key", "leat-crm") + "";
  let t2;
  let button_disabled_value;
  let mounted;
  let dispose;
  return {
    c() {
      div = element("div");
      p = element("p");
      p.textContent = `${wp.i18n.__("Save your API key to connect to a shop", "leat-crm")}`;
      t1 = space();
      button = element("button");
      t2 = text(t2_value);
      attr(p, "class", "mb-2");
      attr(button, "class", "rounded bg-blue-600 px-4 py-2 text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50");
      button.disabled = button_disabled_value = !!/*apiKeyError*/
      ctx[4];
      attr(div, "class", "mb-4 mt-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, p);
      append(div, t1);
      append(div, button);
      append(button, t2);
      if (!mounted) {
        dispose = listen(
          button,
          "click",
          /*handleSaveApiKey*/
          ctx[9]
        );
        mounted = true;
      }
    },
    p(ctx2, dirty) {
      if (dirty & /*apiKeyError*/
      16 && button_disabled_value !== (button_disabled_value = !!/*apiKeyError*/
      ctx2[4])) {
        button.disabled = button_disabled_value;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      mounted = false;
      dispose();
    }
  };
}
function create_if_block$g(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block_1$8, create_if_block_2$7, create_if_block_3$3];
  const if_blocks = [];
  function select_block_type_1(ctx2, dirty) {
    if (
      /*$shopQuery*/
      ctx2[0].isLoading
    )
      return 0;
    if (
      /*$shopQuery*/
      ctx2[0].isError
    )
      return 1;
    if (
      /*$shopQuery*/
      ctx2[0].isSuccess
    )
      return 2;
    return -1;
  }
  if (~(current_block_type_index = select_block_type_1(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_1(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
function create_if_block_3$3(ctx) {
  var _a;
  let settingscombobox;
  let updating_value;
  let current;
  function settingscombobox_value_binding(value) {
    ctx[14](value);
  }
  let settingscombobox_props = {
    items: (
      /*$shopQuery*/
      ((_a = ctx[0]) == null ? void 0 : _a.data) ? (
        /*$shopQuery*/
        ctx[0].data.map(func$7)
      ) : []
    ),
    itemName: "shop",
    label: (
      /*$settingsState*/
      ctx[1].shop_uuid.label
    ),
    description: (
      /*$settingsState*/
      ctx[1].shop_uuid.description
    ),
    id: (
      /*$settingsState*/
      ctx[1].shop_uuid.id
    )
  };
  if (
    /*$settingsState*/
    ctx[1].shop_uuid.value !== void 0
  ) {
    settingscombobox_props.value = /*$settingsState*/
    ctx[1].shop_uuid.value;
  }
  settingscombobox = new Settings_combobox({ props: settingscombobox_props });
  binding_callbacks.push(() => bind(settingscombobox, "value", settingscombobox_value_binding));
  return {
    c() {
      create_component(settingscombobox.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingscombobox, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a2;
      const settingscombobox_changes = {};
      if (dirty & /*$shopQuery*/
      1)
        settingscombobox_changes.items = /*$shopQuery*/
        ((_a2 = ctx2[0]) == null ? void 0 : _a2.data) ? (
          /*$shopQuery*/
          ctx2[0].data.map(func$7)
        ) : [];
      if (dirty & /*$settingsState*/
      2)
        settingscombobox_changes.label = /*$settingsState*/
        ctx2[1].shop_uuid.label;
      if (dirty & /*$settingsState*/
      2)
        settingscombobox_changes.description = /*$settingsState*/
        ctx2[1].shop_uuid.description;
      if (dirty & /*$settingsState*/
      2)
        settingscombobox_changes.id = /*$settingsState*/
        ctx2[1].shop_uuid.id;
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingscombobox_changes.value = /*$settingsState*/
        ctx2[1].shop_uuid.value;
        add_flush_callback(() => updating_value = false);
      }
      settingscombobox.$set(settingscombobox_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingscombobox.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingscombobox.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingscombobox, detaching);
    }
  };
}
function create_if_block_2$7(ctx) {
  let p;
  let t0_value = wp.i18n.__("There was an error loading your shops. Please try again later.", "leat-crm") + "";
  let t0;
  let t1;
  let t2_value = (
    /*$shopQuery*/
    ctx[0].error.message + ""
  );
  let t2;
  return {
    c() {
      p = element("p");
      t0 = text(t0_value);
      t1 = space();
      t2 = text(t2_value);
      attr(p, "class", "text-red-500");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
      append(p, t2);
    },
    p(ctx2, dirty) {
      if (dirty & /*$shopQuery*/
      1 && t2_value !== (t2_value = /*$shopQuery*/
      ctx2[0].error.message + ""))
        set_data(t2, t2_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_1$8(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Loading your shops...", "leat-crm")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_fragment$t(ctx) {
  let settingsinput;
  let updating_value;
  let t0;
  let t1;
  let t2;
  let if_block2_anchor;
  let current;
  function settingsinput_value_binding(value) {
    ctx[13](value);
  }
  let settingsinput_props = {
    label: (
      /*$settingsState*/
      ctx[1].api_key.label
    ),
    description: (
      /*$settingsState*/
      ctx[1].api_key.description
    ),
    id: (
      /*$settingsState*/
      ctx[1].api_key.id
    ),
    minlength: 53,
    maxlength: 53,
    type: (
      /*showApiKey*/
      ctx[5] ? "text" : "password"
    ),
    inputWrapperClass: "max-w-lg",
    autocomplete: "off",
    "data-1p-ignore": true,
    "data-lpignore": "true",
    $$slots: { default: [create_default_slot$i] },
    $$scope: { ctx }
  };
  if (
    /*$settingsState*/
    ctx[1].api_key.value !== void 0
  ) {
    settingsinput_props.value = /*$settingsState*/
    ctx[1].api_key.value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  let if_block0 = (
    /*apiKeyError*/
    ctx[4] && create_if_block_5$1(ctx)
  );
  let if_block1 = (
    /*showSavePrompt*/
    ctx[3] && create_if_block_4$2(ctx)
  );
  let if_block2 = (
    /*$apiKeyQuery*/
    ctx[2].isSuccess && create_if_block$g(ctx)
  );
  return {
    c() {
      create_component(settingsinput.$$.fragment);
      t0 = space();
      if (if_block0)
        if_block0.c();
      t1 = space();
      if (if_block1)
        if_block1.c();
      t2 = space();
      if (if_block2)
        if_block2.c();
      if_block2_anchor = empty();
    },
    m(target, anchor) {
      mount_component(settingsinput, target, anchor);
      insert(target, t0, anchor);
      if (if_block0)
        if_block0.m(target, anchor);
      insert(target, t1, anchor);
      if (if_block1)
        if_block1.m(target, anchor);
      insert(target, t2, anchor);
      if (if_block2)
        if_block2.m(target, anchor);
      insert(target, if_block2_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingsinput_changes = {};
      if (dirty & /*$settingsState*/
      2)
        settingsinput_changes.label = /*$settingsState*/
        ctx2[1].api_key.label;
      if (dirty & /*$settingsState*/
      2)
        settingsinput_changes.description = /*$settingsState*/
        ctx2[1].api_key.description;
      if (dirty & /*$settingsState*/
      2)
        settingsinput_changes.id = /*$settingsState*/
        ctx2[1].api_key.id;
      if (dirty & /*showApiKey*/
      32)
        settingsinput_changes.type = /*showApiKey*/
        ctx2[5] ? "text" : "password";
      if (dirty & /*$$scope, showApiKey*/
      262176) {
        settingsinput_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingsinput_changes.value = /*$settingsState*/
        ctx2[1].api_key.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
      if (
        /*apiKeyError*/
        ctx2[4]
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
        } else {
          if_block0 = create_if_block_5$1(ctx2);
          if_block0.c();
          if_block0.m(t1.parentNode, t1);
        }
      } else if (if_block0) {
        if_block0.d(1);
        if_block0 = null;
      }
      if (
        /*showSavePrompt*/
        ctx2[3]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
        } else {
          if_block1 = create_if_block_4$2(ctx2);
          if_block1.c();
          if_block1.m(t2.parentNode, t2);
        }
      } else if (if_block1) {
        if_block1.d(1);
        if_block1 = null;
      }
      if (
        /*$apiKeyQuery*/
        ctx2[2].isSuccess
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
          if (dirty & /*$apiKeyQuery*/
          4) {
            transition_in(if_block2, 1);
          }
        } else {
          if_block2 = create_if_block$g(ctx2);
          if_block2.c();
          transition_in(if_block2, 1);
          if_block2.m(if_block2_anchor.parentNode, if_block2_anchor);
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
      transition_in(settingsinput.$$.fragment, local);
      transition_in(if_block2);
      current = true;
    },
    o(local) {
      transition_out(settingsinput.$$.fragment, local);
      transition_out(if_block2);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
        detach(if_block2_anchor);
      }
      destroy_component(settingsinput, detaching);
      if (if_block0)
        if_block0.d(detaching);
      if (if_block1)
        if_block1.d(detaching);
      if (if_block2)
        if_block2.d(detaching);
    }
  };
}
const func$7 = (shop) => ({ label: shop.name, value: shop.uuid });
function instance$s($$self, $$props, $$invalidate) {
  let $shopQuery;
  let $settingsState;
  let $saveSettingsMutation;
  let $apiKeyQuery;
  component_subscribe($$self, settingsState, ($$value) => $$invalidate(1, $settingsState = $$value));
  let { isLoading = false } = $$props;
  const client = useQueryClient();
  const apiKeyQuery = createQuery(getSettingByIdQueryConfig("api_key"));
  component_subscribe($$self, apiKeyQuery, (value) => $$invalidate(2, $apiKeyQuery = value));
  const shopQuery = createQuery({
    queryKey: [QueryKeys.leatShops],
    queryFn: async () => await service$1.getShops(),
    enabled: !!$settingsState.api_key.value,
    retry: false
  });
  component_subscribe($$self, shopQuery, (value) => $$invalidate(0, $shopQuery = value));
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(15, $saveSettingsMutation = value));
  let initialApiKey = $settingsState.api_key.value;
  let showSavePrompt = false;
  let apiKeyError = "";
  let showApiKey = false;
  function validateApiKey(key) {
    const trimmedKey = key.trim();
    if (trimmedKey.length !== 53) {
      return wp.i18n.__("API key must be exactly 53 characters long", "leat-crm");
    }
    return "";
  }
  function handleSaveApiKey() {
    if (apiKeyError)
      return;
    $$invalidate(3, showSavePrompt = false);
    $saveSettingsMutation.mutate(settingsState, {
      onSuccess: () => {
        $$invalidate(12, initialApiKey = $settingsState.api_key.value);
        $shopQuery.refetch();
      }
    });
  }
  function toggleApiKeyVisibility() {
    $$invalidate(5, showApiKey = !showApiKey);
  }
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.api_key.value, value)) {
      $settingsState.api_key.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscombobox_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.shop_uuid.value, value)) {
      $settingsState.shop_uuid.value = value;
      settingsState.set($settingsState);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("isLoading" in $$props2)
      $$invalidate(11, isLoading = $$props2.isLoading);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$apiKeyQuery, $shopQuery, $settingsState, initialApiKey*/
    4103) {
      {
        $$invalidate(11, isLoading = $apiKeyQuery.isLoading || $shopQuery.isLoading);
        set_store_value(settingsState, $settingsState.api_key.value = $settingsState.api_key.value.trim(), $settingsState);
        $$invalidate(4, apiKeyError = validateApiKey($settingsState.api_key.value));
        $$invalidate(3, showSavePrompt = $settingsState.api_key.value !== initialApiKey);
      }
    }
  };
  return [
    $shopQuery,
    $settingsState,
    $apiKeyQuery,
    showSavePrompt,
    apiKeyError,
    showApiKey,
    apiKeyQuery,
    shopQuery,
    saveSettingsMutation,
    handleSaveApiKey,
    toggleApiKeyVisibility,
    isLoading,
    initialApiKey,
    settingsinput_value_binding,
    settingscombobox_value_binding
  ];
}
class Settings_api_key extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$s, create_fragment$t, safe_not_equal, { isLoading: 11 });
  }
}
function create_default_slot$h(ctx) {
  let div;
  let settingsapikey;
  let updating_isLoading;
  let current;
  function settingsapikey_isLoading_binding(value) {
    ctx[1](value);
  }
  let settingsapikey_props = {};
  if (
    /*initialising*/
    ctx[0] !== void 0
  ) {
    settingsapikey_props.isLoading = /*initialising*/
    ctx[0];
  }
  settingsapikey = new Settings_api_key({ props: settingsapikey_props });
  binding_callbacks.push(() => bind(settingsapikey, "isLoading", settingsapikey_isLoading_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsapikey.$$.fragment);
      attr(div, "class", "grid grid-cols-1 gap-4 md:grid-cols-2");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsapikey, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsapikey_changes = {};
      if (!updating_isLoading && dirty & /*initialising*/
      1) {
        updating_isLoading = true;
        settingsapikey_changes.isLoading = /*initialising*/
        ctx2[0];
        add_flush_callback(() => updating_isLoading = false);
      }
      settingsapikey.$set(settingsapikey_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsapikey.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsapikey.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsapikey);
    }
  };
}
function create_fragment$s(ctx) {
  let settingssection;
  let current;
  settingssection = new Settings_section({
    props: {
      title: wp.i18n.__("Connect to Leat", "leat-crm"),
      $$slots: { default: [create_default_slot$h] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(settingssection.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingssection, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingssection_changes = {};
      if (dirty & /*$$scope, initialising*/
      9) {
        settingssection_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection.$set(settingssection_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssection.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssection.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingssection, detaching);
    }
  };
}
function instance$r($$self, $$props, $$invalidate) {
  const onboarding = useOnboarding();
  let initialising = false;
  function settingsapikey_isLoading_binding(value) {
    initialising = value;
    $$invalidate(0, initialising);
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*initialising*/
    1) {
      {
        onboarding.setInitialising(OnboardingStepId.connectAccount, initialising);
      }
    }
  };
  return [initialising, settingsapikey_isLoading_binding];
}
class Onboarding_connect_account extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$r, create_fragment$s, safe_not_equal, {});
  }
}
var zFieldTypes = z.enum([
  "checkbox",
  "checkboxes",
  "color",
  "number",
  "select",
  "multiselect",
  "text",
  "textarea",
  "api_key",
  "translatable_text",
  "switch",
  "earn_rules",
  "date",
  "products_select"
]);
var zSelectOptionsItem = z.object({ label: z.string(), tooltip: z.string().optional() });
var zSelectOptions = z.record(zSelectOptionsItem);
var zSettingsBaseField = z.object({
  id: z.string(),
  label: z.string(),
  optional: z.boolean().optional(),
  default: z.string(),
  tooltip: z.string().optional(),
  placeholder: z.string().optional(),
  description: z.string().optional(),
  value: z.union([z.string(), z.number(), z.array(z.union([z.string(), z.number()]))]),
  type: zFieldTypes
});
var zCheckboxValue = z.enum(["on", "off"]);
zSettingsBaseField.extend({
  type: z.literal("checkbox"),
  default: zCheckboxValue,
  value: zCheckboxValue
});
z.enum(["on", "off"]);
var zSwitch = zSettingsBaseField.extend({
  type: z.literal("switch"),
  default: zCheckboxValue,
  value: zCheckboxValue
});
var zSelect = zSettingsBaseField.extend({
  type: z.literal("select"),
  options: zSelectOptions,
  value: z.string()
});
zSettingsBaseField.extend({
  type: z.literal("multiselect"),
  options: z.array(zSelectOptions),
  default: z.array(z.string()).or(z.tuple([])),
  value: z.array(z.string()).or(z.tuple([]))
});
var zProductsSelect = zSettingsBaseField.extend({
  type: z.literal("products_select"),
  value: z.array(z.string()).or(z.tuple([])),
  options: z.array(
    z.object({
      id: z.string(),
      title: z.string()
    })
  ),
  default: z.array(z.string()).or(z.tuple([]))
});
var zCategoriesSelect = zSettingsBaseField.extend({
  type: z.literal("categories_select"),
  value: z.array(z.string()).or(z.tuple([])),
  options: z.array(
    z.object({
      id: z.string(),
      title: z.string()
    })
  ),
  default: z.array(z.string()).or(z.tuple([]))
});
var zTagsSelect = zSettingsBaseField.extend({
  type: z.literal("tags_select"),
  value: z.array(z.string()).or(z.tuple([])),
  options: z.array(
    z.object({
      id: z.string(),
      title: z.string()
    })
  ),
  default: z.array(z.string()).or(z.tuple([]))
});
var zCheckboxesOptionsItem = z.object({
  label: z.string(),
  tooltip: z.string().optional()
});
var zCheckboxesOptions = z.record(zCheckboxesOptionsItem);
var zCheckboxes = zSettingsBaseField.extend({
  type: z.literal("checkboxes"),
  options: zCheckboxesOptions,
  default: z.record(zCheckboxValue),
  value: z.record(zCheckboxValue)
});
zSettingsBaseField.extend({
  type: z.literal("color"),
  value: z.string(),
  default: z.string()
});
var zNumber = zSettingsBaseField.extend({
  type: z.literal("number"),
  value: z.number().nullable(),
  default: z.number(),
  attributes: z.object({
    min: z.number().optional(),
    max: z.number().optional(),
    step: z.number().optional()
  })
});
var zText = zSettingsBaseField.extend({
  type: z.literal("text"),
  value: z.string().nullable(),
  default: z.string()
});
var zDate = zSettingsBaseField.extend({
  type: z.literal("date"),
  value: z.string(),
  default: z.string()
});
var zApiKey = zSettingsBaseField.extend({
  type: z.literal("api_key"),
  value: z.string().min(40).max(40)
});
var zShopUuid = zSettingsBaseField.extend({
  type: z.literal("text"),
  value: z.string().min(36).max(36)
});
zSettingsBaseField.extend({
  type: z.literal("textarea"),
  value: z.string()
});
var zTranslatableText = zSettingsBaseField.extend({
  type: z.literal("translatable_text"),
  value: z.record(z.string()).nullable(),
  default: z.record(z.string()).nullable()
});
var zEarnRuleType = z.literal("LIKE_ON_FACEBOOK").or(z.literal("FOLLOW_ON_TIKTOK")).or(z.literal("PLACE_ORDER")).or(z.literal("FOLLOW_ON_INSTAGRAM")).or(z.literal("CREATE_ACCOUNT"));
var zEarnRuleValueItem = z.object({
  id: z.number(),
  svg: z.string(),
  title: zText,
  label: zTranslatableText,
  status: zSelect.extend({
    default: z.literal("publish").or(z.literal("draft")),
    value: z.literal("publish").or(z.literal("draft"))
  }),
  type: zSelect.extend({
    value: zEarnRuleType
  }),
  leatTierUuids: z.array(z.string()).or(z.tuple([])),
  createdAt: z.string(),
  updatedAt: z.string(),
  startsAt: zDate,
  expiresAt: zDate,
  completed: z.boolean().nullable().optional(),
  credits: zNumber,
  socialHandle: zText,
  excludedCollectionIds: z.array(z.string()).nullable().optional(),
  excludedProductIds: z.array(z.string()).nullable().optional(),
  minimumOrderAmount: zNumber
});
var zSpendRuleType = z.literal("FREE_PRODUCT").or(z.literal("CATEGORY")).or(z.literal("ORDER_DISCOUNT")).or(z.literal("FREE_SHIPPING"));
var zSpendRuleValueItem = z.object({
  id: z.number(),
  title: zText,
  label: zTranslatableText,
  status: zSelect.extend({
    default: z.literal("publish").or(z.literal("draft")),
    value: z.literal("publish").or(z.literal("draft"))
  }),
  type: zSelect.extend({
    value: zSpendRuleType
  }),
  createdAt: z.string(),
  updatedAt: z.string(),
  startsAt: zDate,
  expiresAt: zDate,
  completed: z.boolean().nullable().optional(),
  selectedReward: zText,
  selectedProducts: zProductsSelect,
  selectedCategories: zCategoriesSelect,
  selectedTags: zTagsSelect,
  instructions: zTranslatableText,
  creditCost: zNumber,
  description: zTranslatableText,
  fulfillment: zTranslatableText,
  image: z.object({
    value: z.string().nullable()
  }),
  discountValue: zNumber,
  discountType: zSelect.extend({
    default: z.literal("percentage").or(z.literal("fixed")),
    value: z.literal("percentage").or(z.literal("fixed"))
  }),
  minimumPurchaseAmount: zNumber,
  limitUsageToXItems: zNumber
});
var zEarnRules = zSettingsBaseField.extend({
  type: z.literal("earn_rules"),
  default: z.array(zEarnRuleValueItem).or(z.tuple([])),
  value: z.array(zEarnRuleValueItem),
  options: z.array(
    z.object({
      type: z.string(),
      label: z.string(),
      fields: z.object({
        id: z.string(),
        label: z.string(),
        default: z.union([
          z.string(),
          z.number(),
          z.null(),
          z.array(z.union([z.string(), z.number()]))
        ]),
        type: zFieldTypes
      }).array()
    })
  )
});
var zPromotionRuleValueItem = z.object({
  id: z.number(),
  title: zText,
  label: zTranslatableText,
  status: zSelect.extend({
    default: z.literal("publish").or(z.literal("draft")),
    value: z.literal("publish").or(z.literal("draft"))
  }),
  createdAt: z.string(),
  updatedAt: z.string(),
  startsAt: zDate,
  expiresAt: zDate,
  completed: z.boolean().nullable().optional(),
  leatPromotionUuid: z.string(),
  description: zTranslatableText,
  fulfillment: zTranslatableText,
  image: z.object({
    value: z.string().nullable()
  }),
  selectedProducts: zProductsSelect,
  discountValue: zNumber,
  individualUse: zSwitch,
  discountType: zSelect.extend({
    default: z.literal("percentage").or(z.literal("fixed")),
    value: z.literal("percentage").or(z.literal("fixed"))
  }),
  minimumPurchaseAmount: zNumber,
  voucherLimit: zNumber,
  limitPerContact: zNumber,
  expirationDuration: zNumber,
  redemptionsPerVoucher: zNumber
});
zSettingsBaseField.extend({
  type: z.literal("promotion_rules"),
  default: z.array(zPromotionRuleValueItem).or(z.tuple([])),
  value: z.array(zPromotionRuleValueItem)
});
function transformSchema(schema) {
  const newShape = {};
  for (const key in schema.shape) {
    if (schema.shape.hasOwnProperty(key)) {
      const originalField = schema.shape[key];
      const getInnerType = (field) => {
        if (field._def.typeName === "ZodEffects") {
          return getInnerType(field._def.schema);
        }
        return field;
      };
      const refinedField = getInnerType(originalField);
      if (refinedField && typeof refinedField === "object" && "shape" in refinedField && typeof refinedField.shape === "object" && (refinedField == null ? void 0 : refinedField.shape) && "value" in refinedField.shape) {
        newShape[key] = refinedField.shape.value;
      } else {
        throw new Error(`The field at key '${key}' does not match the expected structure.`);
      }
    }
  }
  return z.object(newShape);
}
var zBasePluginOptions = z.object({
  plugin_enable: zSwitch,
  plugin_reset: zSwitch,
  credits_name: zTranslatableText,
  credits_spend_rule_progress: zTranslatableText,
  include_guests: zSwitch,
  dashboard_show_join_program_cta: zSwitch,
  reward_order_statuses: zSelect,
  withdraw_order_statuses: zCheckboxes,
  reward_order_parts: zCheckboxes,
  marketing_consent_subscription: zSwitch,
  earn_rules: zEarnRules,
  dashboard_myaccount_title: zTranslatableText,
  dashboard_title_logged_in: zTranslatableText,
  dashboard_title_logged_out: zTranslatableText,
  dashboard_join_cta: zTranslatableText,
  dashboard_join_program_cta: zTranslatableText,
  dashboard_title_join_program: zTranslatableText,
  dashboard_login_cta: zTranslatableText,
  dashboard_nav_coupons: zTranslatableText,
  dashboard_nav_coupons_empty_state: zTranslatableText,
  dashboard_nav_tiers: zTranslatableText,
  dashboard_show_tiers: zSwitch,
  dashboard_coupons_loading_state: zTranslatableText,
  dashboard_nav_earn: zTranslatableText,
  dashboard_nav_rewards: zTranslatableText,
  dashboard_nav_activity: zTranslatableText,
  dashboard_earn_cta: zTranslatableText,
  dashboard_coupon_cta: zTranslatableText,
  dashboard_spend_cta: zTranslatableText,
  giftcard_order_status: zSelect,
  giftcard_withdraw_order_statuses: zCheckboxes,
  giftcard_coupon_balance_update_order_statuses: zCheckboxes,
  giftcard_disable_recipient_email: zSwitch,
  giftcard_coupon_allow_acceptance: zSwitch,
  only_reward_known_contacts: zSwitch,
  giftcard_applied_success_message: zTranslatableText,
  // Prepaid
  prepaid_order_status: zSelect,
  prepaid_withdraw_order_statuses: zCheckboxes
});
var zPluginOptionsAdmin = zBasePluginOptions.extend({
  api_key: zApiKey,
  shop_uuid: zShopUuid
});
transformSchema(zPluginOptionsAdmin);
transformSchema(
  zEarnRuleValueItem.pick({
    label: true,
    status: true,
    type: true,
    title: true,
    startsAt: true,
    expiresAt: true,
    minimumOrderAmount: true,
    socialHandle: true,
    credits: true
  })
);
transformSchema(
  zSpendRuleValueItem.pick({
    label: true,
    status: true,
    type: true,
    title: true,
    selectedProducts: true,
    selectedCategories: true,
    selectedTags: true,
    startsAt: true,
    expiresAt: true,
    instructions: true,
    creditCost: true,
    description: true,
    fulfillment: true,
    discountType: true,
    discountValue: true,
    minimumPurchaseAmount: true,
    limitUsageToXItems: true
  })
);
transformSchema(
  zPromotionRuleValueItem.pick({
    label: true,
    selectedProducts: true,
    discountValue: true,
    discountType: true,
    minimumPurchaseAmount: true,
    individualUse: true
  })
);
transformSchema(zBasePluginOptions);
function get_each_context$7(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[4] = list[i];
  return child_ctx;
}
function create_if_block$f(ctx) {
  let div;
  let each_value = ensure_array_like(
    /*errors*/
    ctx[0]._errors
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$7(get_each_context$7(ctx, each_value, i));
  }
  return {
    c() {
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", cn(
        "mt-2 text-sm text-red-500",
        /*className*/
        ctx[1]
      ));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div, null);
        }
      }
    },
    p(ctx2, dirty) {
      if (dirty & /*errors*/
      1) {
        each_value = ensure_array_like(
          /*errors*/
          ctx2[0]._errors
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$7(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
          } else {
            each_blocks[i] = create_each_block$7(child_ctx);
            each_blocks[i].c();
            each_blocks[i].m(div, null);
          }
        }
        for (; i < each_blocks.length; i += 1) {
          each_blocks[i].d(1);
        }
        each_blocks.length = each_value.length;
      }
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_each(each_blocks, detaching);
    }
  };
}
function create_each_block$7(ctx) {
  let p;
  let t_value = (
    /*error*/
    ctx[4] + ""
  );
  let t;
  return {
    c() {
      p = element("p");
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*errors*/
      1 && t_value !== (t_value = /*error*/
      ctx2[4] + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_fragment$r(ctx) {
  var _a, _b;
  let if_block_anchor;
  let if_block = (
    /*errors*/
    ((_b = (_a = ctx[0]) == null ? void 0 : _a._errors) == null ? void 0 : _b.length) && create_if_block$f(ctx)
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
    },
    p(ctx2, [dirty]) {
      var _a2, _b2;
      if (
        /*errors*/
        (_b2 = (_a2 = ctx2[0]) == null ? void 0 : _a2._errors) == null ? void 0 : _b2.length
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
        } else {
          if_block = create_if_block$f(ctx2);
          if_block.c();
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function instance$q($$self, $$props, $$invalidate) {
  let result;
  let errors;
  let className = void 0;
  $$self.$$set = ($$new_props) => {
    $$invalidate(3, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
  };
  $$self.$$.update = () => {
    $$invalidate(2, result = zPluginOptionsAdmin.shape[$$props.id].safeParse({ ...$$props }));
    if ($$self.$$.dirty & /*result*/
    4) {
      $$invalidate(0, errors = result.success ? null : result.error.format());
    }
  };
  $$props = exclude_internal_props($$props);
  return [errors, className, result];
}
class Settings_field_errors extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$q, create_fragment$r, safe_not_equal, {});
  }
}
function create_default_slot$g(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[6],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        64)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[6],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[6]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[6],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$q(ctx) {
  let tooltipprimitive_content;
  let current;
  const tooltipprimitive_content_spread_levels = [
    { sideOffset: (
      /*sideOffset*/
      ctx[1]
    ) },
    { transition: (
      /*transition*/
      ctx[2]
    ) },
    {
      transitionConfig: (
        /*transitionConfig*/
        ctx[3]
      )
    },
    {
      class: cn(
        "bg-primary text-primary-foreground z-[99999] overflow-hidden rounded-md px-3 py-1.5 text-xs",
        /*className*/
        ctx[0]
      )
    },
    /*$$restProps*/
    ctx[4]
  ];
  let tooltipprimitive_content_props = {
    $$slots: { default: [create_default_slot$g] },
    $$scope: { ctx }
  };
  for (let i = 0; i < tooltipprimitive_content_spread_levels.length; i += 1) {
    tooltipprimitive_content_props = assign(tooltipprimitive_content_props, tooltipprimitive_content_spread_levels[i]);
  }
  tooltipprimitive_content = new Tooltip_content$1({ props: tooltipprimitive_content_props });
  return {
    c() {
      create_component(tooltipprimitive_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tooltipprimitive_content, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const tooltipprimitive_content_changes = dirty & /*sideOffset, transition, transitionConfig, className, $$restProps*/
      31 ? get_spread_update(tooltipprimitive_content_spread_levels, [
        dirty & /*sideOffset*/
        2 && { sideOffset: (
          /*sideOffset*/
          ctx2[1]
        ) },
        dirty & /*transition*/
        4 && { transition: (
          /*transition*/
          ctx2[2]
        ) },
        dirty & /*transitionConfig*/
        8 && {
          transitionConfig: (
            /*transitionConfig*/
            ctx2[3]
          )
        },
        dirty & /*className*/
        1 && {
          class: cn(
            "bg-primary text-primary-foreground z-[99999] overflow-hidden rounded-md px-3 py-1.5 text-xs",
            /*className*/
            ctx2[0]
          )
        },
        dirty & /*$$restProps*/
        16 && get_spread_object(
          /*$$restProps*/
          ctx2[4]
        )
      ]) : {};
      if (dirty & /*$$scope*/
      64) {
        tooltipprimitive_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      tooltipprimitive_content.$set(tooltipprimitive_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(tooltipprimitive_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tooltipprimitive_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(tooltipprimitive_content, detaching);
    }
  };
}
function instance$p($$self, $$props, $$invalidate) {
  const omit_props_names = ["class", "sideOffset", "transition", "transitionConfig"];
  let $$restProps = compute_rest_props($$props, omit_props_names);
  let { $$slots: slots = {}, $$scope } = $$props;
  let { class: className = void 0 } = $$props;
  let { sideOffset = 4 } = $$props;
  let { transition = flyAndScale } = $$props;
  let { transitionConfig = { y: 8, duration: 150 } } = $$props;
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, $$restProps = compute_rest_props($$props, omit_props_names));
    if ("class" in $$new_props)
      $$invalidate(0, className = $$new_props.class);
    if ("sideOffset" in $$new_props)
      $$invalidate(1, sideOffset = $$new_props.sideOffset);
    if ("transition" in $$new_props)
      $$invalidate(2, transition = $$new_props.transition);
    if ("transitionConfig" in $$new_props)
      $$invalidate(3, transitionConfig = $$new_props.transitionConfig);
    if ("$$scope" in $$new_props)
      $$invalidate(6, $$scope = $$new_props.$$scope);
  };
  return [
    className,
    sideOffset,
    transition,
    transitionConfig,
    $$restProps,
    slots,
    $$scope
  ];
}
class Tooltip_content extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$p, create_fragment$q, safe_not_equal, {
      class: 0,
      sideOffset: 1,
      transition: 2,
      transitionConfig: 3
    });
  }
}
const Root = Tooltip;
const Trigger = Tooltip_trigger;
function get_each_context$6(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[6] = list[i][0];
  child_ctx[7] = list[i][1].label;
  child_ctx[8] = list[i][1].tooltip;
  child_ctx[10] = i;
  return child_ctx;
}
function create_default_slot_3$6(ctx) {
  let t_value = (
    /*label*/
    ctx[7] + ""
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
      if (dirty & /*options*/
      8 && t_value !== (t_value = /*label*/
      ctx2[7] + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$e(ctx) {
  let tooltip_root;
  let current;
  tooltip_root = new Root({
    props: {
      openDelay: 100,
      $$slots: { default: [create_default_slot$f] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(tooltip_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tooltip_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const tooltip_root_changes = {};
      if (dirty & /*$$scope, options*/
      2056) {
        tooltip_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      tooltip_root.$set(tooltip_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(tooltip_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tooltip_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(tooltip_root, detaching);
    }
  };
}
function create_default_slot_2$8(ctx) {
  let info;
  let current;
  info = new Info({ props: { class: "ml-2 h-4 w-4" } });
  return {
    c() {
      create_component(info.$$.fragment);
    },
    m(target, anchor) {
      mount_component(info, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(info.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(info.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(info, detaching);
    }
  };
}
function create_default_slot_1$a(ctx) {
  let t_value = (
    /*tooltip*/
    ctx[8] + ""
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
      if (dirty & /*options*/
      8 && t_value !== (t_value = /*tooltip*/
      ctx2[8] + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$f(ctx) {
  let tooltip_trigger;
  let t;
  let tooltip_content;
  let current;
  tooltip_trigger = new Trigger({
    props: {
      $$slots: { default: [create_default_slot_2$8] },
      $$scope: { ctx }
    }
  });
  tooltip_content = new Tooltip_content({
    props: {
      class: "max-w-xs",
      side: "right",
      $$slots: { default: [create_default_slot_1$a] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(tooltip_trigger.$$.fragment);
      t = space();
      create_component(tooltip_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(tooltip_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(tooltip_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const tooltip_trigger_changes = {};
      if (dirty & /*$$scope*/
      2048) {
        tooltip_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      tooltip_trigger.$set(tooltip_trigger_changes);
      const tooltip_content_changes = {};
      if (dirty & /*$$scope, options*/
      2056) {
        tooltip_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      tooltip_content.$set(tooltip_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(tooltip_trigger.$$.fragment, local);
      transition_in(tooltip_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(tooltip_trigger.$$.fragment, local);
      transition_out(tooltip_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(tooltip_trigger, detaching);
      destroy_component(tooltip_content, detaching);
    }
  };
}
function create_each_block$6(ctx) {
  let div1;
  let div0;
  let checkbox;
  let t0;
  let label_1;
  let t1;
  let t2;
  let current;
  function func2(...args) {
    return (
      /*func*/
      ctx[5](
        /*optionId*/
        ctx[6],
        ...args
      )
    );
  }
  checkbox = new Checkbox({
    props: {
      id: (
        /*id*/
        ctx[2] + "-" + /*optionId*/
        ctx[6] + "-" + /*i*/
        ctx[10]
      ),
      checked: (
        /*value*/
        ctx[0][
          /*optionId*/
          ctx[6]
        ] === "on"
      ),
      onCheckedChange: func2
    }
  });
  label_1 = new Label({
    props: {
      for: (
        /*id*/
        ctx[2] + "-" + /*optionId*/
        ctx[6] + "-" + /*i*/
        ctx[10]
      ),
      $$slots: { default: [create_default_slot_3$6] },
      $$scope: { ctx }
    }
  });
  let if_block = (
    /*tooltip*/
    ctx[8] && create_if_block$e(ctx)
  );
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(checkbox.$$.fragment);
      t0 = space();
      create_component(label_1.$$.fragment);
      t1 = space();
      if (if_block)
        if_block.c();
      t2 = space();
      attr(div0, "class", "flex flex-row items-center space-x-2");
      attr(div1, "class", "flex flex-row items-center");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(checkbox, div0, null);
      append(div0, t0);
      mount_component(label_1, div0, null);
      append(div1, t1);
      if (if_block)
        if_block.m(div1, null);
      append(div1, t2);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const checkbox_changes = {};
      if (dirty & /*id, options*/
      12)
        checkbox_changes.id = /*id*/
        ctx[2] + "-" + /*optionId*/
        ctx[6] + "-" + /*i*/
        ctx[10];
      if (dirty & /*value, options*/
      9)
        checkbox_changes.checked = /*value*/
        ctx[0][
          /*optionId*/
          ctx[6]
        ] === "on";
      if (dirty & /*value, options*/
      9)
        checkbox_changes.onCheckedChange = func2;
      checkbox.$set(checkbox_changes);
      const label_1_changes = {};
      if (dirty & /*id, options*/
      12)
        label_1_changes.for = /*id*/
        ctx[2] + "-" + /*optionId*/
        ctx[6] + "-" + /*i*/
        ctx[10];
      if (dirty & /*$$scope, options*/
      2056) {
        label_1_changes.$$scope = { dirty, ctx };
      }
      label_1.$set(label_1_changes);
      if (
        /*tooltip*/
        ctx[8]
      ) {
        if (if_block) {
          if_block.p(ctx, dirty);
          if (dirty & /*options*/
          8) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$e(ctx);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div1, t2);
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
      transition_in(checkbox.$$.fragment, local);
      transition_in(label_1.$$.fragment, local);
      transition_in(if_block);
      current = true;
    },
    o(local) {
      transition_out(checkbox.$$.fragment, local);
      transition_out(label_1.$$.fragment, local);
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(checkbox);
      destroy_component(label_1);
      if (if_block)
        if_block.d();
    }
  };
}
function create_fragment$p(ctx) {
  let div1;
  let settingslabel;
  let t0;
  let div0;
  let t1;
  let settingsfielderrors;
  let div1_class_value;
  let current;
  settingslabel = new Settings_label({
    props: {
      label: (
        /*$$props*/
        ctx[4].label
      ),
      description: (
        /*$$props*/
        ctx[4].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[4].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[4].tooltip
      ),
      id: (
        /*id*/
        ctx[2]
      )
    }
  });
  let each_value = ensure_array_like(Object.entries(
    /*options*/
    ctx[3]
  ));
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$6(get_each_context$6(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  const settingsfielderrors_spread_levels = [
    /*$$props*/
    ctx[4]
  ];
  let settingsfielderrors_props = {};
  for (let i = 0; i < settingsfielderrors_spread_levels.length; i += 1) {
    settingsfielderrors_props = assign(settingsfielderrors_props, settingsfielderrors_spread_levels[i]);
  }
  settingsfielderrors = new Settings_field_errors({ props: settingsfielderrors_props });
  return {
    c() {
      div1 = element("div");
      create_component(settingslabel.$$.fragment);
      t0 = space();
      div0 = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      t1 = space();
      create_component(settingsfielderrors.$$.fragment);
      attr(div0, "class", "space-y-4");
      attr(div1, "class", div1_class_value = cn(
        "w-full",
        /*className*/
        ctx[1]
      ));
      attr(
        div1,
        "id",
        /*id*/
        ctx[2]
      );
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      mount_component(settingslabel, div1, null);
      append(div1, t0);
      append(div1, div0);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div0, null);
        }
      }
      append(div1, t1);
      mount_component(settingsfielderrors, div1, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      16)
        settingslabel_changes.label = /*$$props*/
        ctx2[4].label;
      if (dirty & /*$$props*/
      16)
        settingslabel_changes.description = /*$$props*/
        ctx2[4].description;
      if (dirty & /*$$props*/
      16)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[4].hideLabel;
      if (dirty & /*$$props*/
      16)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[4].tooltip;
      if (dirty & /*id*/
      4)
        settingslabel_changes.id = /*id*/
        ctx2[2];
      settingslabel.$set(settingslabel_changes);
      if (dirty & /*Object, options, id, value*/
      13) {
        each_value = ensure_array_like(Object.entries(
          /*options*/
          ctx2[3]
        ));
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$6(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$6(child_ctx);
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
      const settingsfielderrors_changes = dirty & /*$$props*/
      16 ? get_spread_update(settingsfielderrors_spread_levels, [get_spread_object(
        /*$$props*/
        ctx2[4]
      )]) : {};
      settingsfielderrors.$set(settingsfielderrors_changes);
      if (!current || dirty & /*className*/
      2 && div1_class_value !== (div1_class_value = cn(
        "w-full",
        /*className*/
        ctx2[1]
      ))) {
        attr(div1, "class", div1_class_value);
      }
      if (!current || dirty & /*id*/
      4) {
        attr(
          div1,
          "id",
          /*id*/
          ctx2[2]
        );
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      transition_in(settingsfielderrors.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      transition_out(settingsfielderrors.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingslabel);
      destroy_each(each_blocks, detaching);
      destroy_component(settingsfielderrors);
    }
  };
}
function instance$o($$self, $$props, $$invalidate) {
  let { class: className = void 0 } = $$props;
  let { id } = $$props;
  let { options } = $$props;
  let { value } = $$props;
  const func2 = (optionId, boolean) => {
    const newValue = boolean ? "on" : "off";
    $$invalidate(0, value = { ...value, [optionId]: newValue });
  };
  $$self.$$set = ($$new_props) => {
    $$invalidate(4, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("id" in $$new_props)
      $$invalidate(2, id = $$new_props.id);
    if ("options" in $$new_props)
      $$invalidate(3, options = $$new_props.options);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
  };
  $$props = exclude_internal_props($$props);
  return [value, className, id, options, $$props, func2];
}
class Settings_checkboxes extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$o, create_fragment$p, safe_not_equal, { class: 1, id: 2, options: 3, value: 0 });
  }
}
function create_if_block_2$6(ctx) {
  let div0;
  let settingsapikey;
  let t0;
  let settingstranslateableinput0;
  let updating_value;
  let t1;
  let settingstranslateableinput1;
  let updating_value_1;
  let t2;
  let div1;
  let settingsswitch0;
  let updating_value_2;
  let t3;
  let t4;
  let settingsswitch1;
  let updating_value_3;
  let t5;
  let div2;
  let settingsselect0;
  let updating_value_4;
  let t6;
  let settingscheckboxes0;
  let updating_value_5;
  let t7;
  let div3;
  let settingsselect1;
  let updating_value_6;
  let t8;
  let settingscheckboxes1;
  let updating_value_7;
  let current;
  settingsapikey = new Settings_api_key({});
  const settingstranslateableinput0_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].credits_name
  ];
  function settingstranslateableinput0_value_binding(value) {
    ctx[3](value);
  }
  let settingstranslateableinput0_props = {};
  for (let i = 0; i < settingstranslateableinput0_spread_levels.length; i += 1) {
    settingstranslateableinput0_props = assign(settingstranslateableinput0_props, settingstranslateableinput0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].credits_name.value !== void 0
  ) {
    settingstranslateableinput0_props.value = /*$settingsState*/
    ctx[1].credits_name.value;
  }
  settingstranslateableinput0 = new Settings_translateable_input({ props: settingstranslateableinput0_props });
  binding_callbacks.push(() => bind(settingstranslateableinput0, "value", settingstranslateableinput0_value_binding));
  const settingstranslateableinput1_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].credits_spend_rule_progress
  ];
  function settingstranslateableinput1_value_binding(value) {
    ctx[4](value);
  }
  let settingstranslateableinput1_props = {};
  for (let i = 0; i < settingstranslateableinput1_spread_levels.length; i += 1) {
    settingstranslateableinput1_props = assign(settingstranslateableinput1_props, settingstranslateableinput1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].credits_spend_rule_progress.value !== void 0
  ) {
    settingstranslateableinput1_props.value = /*$settingsState*/
    ctx[1].credits_spend_rule_progress.value;
  }
  settingstranslateableinput1 = new Settings_translateable_input({ props: settingstranslateableinput1_props });
  binding_callbacks.push(() => bind(settingstranslateableinput1, "value", settingstranslateableinput1_value_binding));
  const settingsswitch0_spread_levels = [
    /*$settingsState*/
    ctx[1].include_guests
  ];
  function settingsswitch0_value_binding(value) {
    ctx[5](value);
  }
  let settingsswitch0_props = {};
  for (let i = 0; i < settingsswitch0_spread_levels.length; i += 1) {
    settingsswitch0_props = assign(settingsswitch0_props, settingsswitch0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].include_guests.value !== void 0
  ) {
    settingsswitch0_props.value = /*$settingsState*/
    ctx[1].include_guests.value;
  }
  settingsswitch0 = new Settings_switch({ props: settingsswitch0_props });
  binding_callbacks.push(() => bind(settingsswitch0, "value", settingsswitch0_value_binding));
  let if_block = (
    /*$settingsState*/
    ctx[1].include_guests.value === "off" && create_if_block_3$2()
  );
  const settingsswitch1_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].only_reward_known_contacts
  ];
  function settingsswitch1_value_binding(value) {
    ctx[6](value);
  }
  let settingsswitch1_props = {};
  for (let i = 0; i < settingsswitch1_spread_levels.length; i += 1) {
    settingsswitch1_props = assign(settingsswitch1_props, settingsswitch1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].only_reward_known_contacts.value !== void 0
  ) {
    settingsswitch1_props.value = /*$settingsState*/
    ctx[1].only_reward_known_contacts.value;
  }
  settingsswitch1 = new Settings_switch({ props: settingsswitch1_props });
  binding_callbacks.push(() => bind(settingsswitch1, "value", settingsswitch1_value_binding));
  const settingsselect0_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].reward_order_statuses,
    {
      items: Object.entries(
        /*$settingsState*/
        ctx[1].reward_order_statuses.options
      ).map(func$6)
    }
  ];
  function settingsselect0_value_binding(value) {
    ctx[7](value);
  }
  let settingsselect0_props = {};
  for (let i = 0; i < settingsselect0_spread_levels.length; i += 1) {
    settingsselect0_props = assign(settingsselect0_props, settingsselect0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].reward_order_statuses.value !== void 0
  ) {
    settingsselect0_props.value = /*$settingsState*/
    ctx[1].reward_order_statuses.value;
  }
  settingsselect0 = new Settings_select({ props: settingsselect0_props });
  binding_callbacks.push(() => bind(settingsselect0, "value", settingsselect0_value_binding));
  const settingscheckboxes0_spread_levels = [
    /*$settingsState*/
    ctx[1].withdraw_order_statuses
  ];
  function settingscheckboxes0_value_binding(value) {
    ctx[8](value);
  }
  let settingscheckboxes0_props = {};
  for (let i = 0; i < settingscheckboxes0_spread_levels.length; i += 1) {
    settingscheckboxes0_props = assign(settingscheckboxes0_props, settingscheckboxes0_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].withdraw_order_statuses.value !== void 0
  ) {
    settingscheckboxes0_props.value = /*$settingsState*/
    ctx[1].withdraw_order_statuses.value;
  }
  settingscheckboxes0 = new Settings_checkboxes({ props: settingscheckboxes0_props });
  binding_callbacks.push(() => bind(settingscheckboxes0, "value", settingscheckboxes0_value_binding));
  const settingsselect1_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].giftcard_order_status,
    {
      items: Object.entries(
        /*$settingsState*/
        ctx[1].giftcard_order_status.options
      ).map(func_1$1)
    }
  ];
  function settingsselect1_value_binding(value) {
    ctx[9](value);
  }
  let settingsselect1_props = {};
  for (let i = 0; i < settingsselect1_spread_levels.length; i += 1) {
    settingsselect1_props = assign(settingsselect1_props, settingsselect1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_order_status.value !== void 0
  ) {
    settingsselect1_props.value = /*$settingsState*/
    ctx[1].giftcard_order_status.value;
  }
  settingsselect1 = new Settings_select({ props: settingsselect1_props });
  binding_callbacks.push(() => bind(settingsselect1, "value", settingsselect1_value_binding));
  const settingscheckboxes1_spread_levels = [
    /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses
  ];
  function settingscheckboxes1_value_binding(value) {
    ctx[10](value);
  }
  let settingscheckboxes1_props = {};
  for (let i = 0; i < settingscheckboxes1_spread_levels.length; i += 1) {
    settingscheckboxes1_props = assign(settingscheckboxes1_props, settingscheckboxes1_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses.value !== void 0
  ) {
    settingscheckboxes1_props.value = /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses.value;
  }
  settingscheckboxes1 = new Settings_checkboxes({ props: settingscheckboxes1_props });
  binding_callbacks.push(() => bind(settingscheckboxes1, "value", settingscheckboxes1_value_binding));
  return {
    c() {
      div0 = element("div");
      create_component(settingsapikey.$$.fragment);
      t0 = space();
      create_component(settingstranslateableinput0.$$.fragment);
      t1 = space();
      create_component(settingstranslateableinput1.$$.fragment);
      t2 = space();
      div1 = element("div");
      create_component(settingsswitch0.$$.fragment);
      t3 = space();
      if (if_block)
        if_block.c();
      t4 = space();
      create_component(settingsswitch1.$$.fragment);
      t5 = space();
      div2 = element("div");
      create_component(settingsselect0.$$.fragment);
      t6 = space();
      create_component(settingscheckboxes0.$$.fragment);
      t7 = space();
      div3 = element("div");
      create_component(settingsselect1.$$.fragment);
      t8 = space();
      create_component(settingscheckboxes1.$$.fragment);
      attr(div0, "class", "grid grid-cols-1 gap-y-2 pb-4");
      attr(div1, "class", "py-4");
      attr(div2, "class", "py-4");
      attr(div3, "class", "py-4");
    },
    m(target, anchor) {
      insert(target, div0, anchor);
      mount_component(settingsapikey, div0, null);
      insert(target, t0, anchor);
      mount_component(settingstranslateableinput0, target, anchor);
      insert(target, t1, anchor);
      mount_component(settingstranslateableinput1, target, anchor);
      insert(target, t2, anchor);
      insert(target, div1, anchor);
      mount_component(settingsswitch0, div1, null);
      append(div1, t3);
      if (if_block)
        if_block.m(div1, null);
      insert(target, t4, anchor);
      mount_component(settingsswitch1, target, anchor);
      insert(target, t5, anchor);
      insert(target, div2, anchor);
      mount_component(settingsselect0, div2, null);
      append(div2, t6);
      mount_component(settingscheckboxes0, div2, null);
      insert(target, t7, anchor);
      insert(target, div3, anchor);
      mount_component(settingsselect1, div3, null);
      append(div3, t8);
      mount_component(settingscheckboxes1, div3, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingstranslateableinput0_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput0_spread_levels, [
        settingstranslateableinput0_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].credits_name
        )
      ]) : {};
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingstranslateableinput0_changes.value = /*$settingsState*/
        ctx2[1].credits_name.value;
        add_flush_callback(() => updating_value = false);
      }
      settingstranslateableinput0.$set(settingstranslateableinput0_changes);
      const settingstranslateableinput1_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput1_spread_levels, [
        settingstranslateableinput1_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].credits_spend_rule_progress
        )
      ]) : {};
      if (!updating_value_1 && dirty & /*$settingsState*/
      2) {
        updating_value_1 = true;
        settingstranslateableinput1_changes.value = /*$settingsState*/
        ctx2[1].credits_spend_rule_progress.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingstranslateableinput1.$set(settingstranslateableinput1_changes);
      const settingsswitch0_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch0_spread_levels, [get_spread_object(
        /*$settingsState*/
        ctx2[1].include_guests
      )]) : {};
      if (!updating_value_2 && dirty & /*$settingsState*/
      2) {
        updating_value_2 = true;
        settingsswitch0_changes.value = /*$settingsState*/
        ctx2[1].include_guests.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingsswitch0.$set(settingsswitch0_changes);
      if (
        /*$settingsState*/
        ctx2[1].include_guests.value === "off"
      ) {
        if (if_block) {
          if (dirty & /*$settingsState*/
          2) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_3$2();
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
      const settingsswitch1_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch1_spread_levels, [
        settingsswitch1_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].only_reward_known_contacts
        )
      ]) : {};
      if (!updating_value_3 && dirty & /*$settingsState*/
      2) {
        updating_value_3 = true;
        settingsswitch1_changes.value = /*$settingsState*/
        ctx2[1].only_reward_known_contacts.value;
        add_flush_callback(() => updating_value_3 = false);
      }
      settingsswitch1.$set(settingsswitch1_changes);
      const settingsselect0_changes = dirty & /*$settingsState, Object*/
      2 ? get_spread_update(settingsselect0_spread_levels, [
        settingsselect0_spread_levels[0],
        dirty & /*$settingsState*/
        2 && get_spread_object(
          /*$settingsState*/
          ctx2[1].reward_order_statuses
        ),
        {
          items: Object.entries(
            /*$settingsState*/
            ctx2[1].reward_order_statuses.options
          ).map(func$6)
        }
      ]) : {};
      if (!updating_value_4 && dirty & /*$settingsState*/
      2) {
        updating_value_4 = true;
        settingsselect0_changes.value = /*$settingsState*/
        ctx2[1].reward_order_statuses.value;
        add_flush_callback(() => updating_value_4 = false);
      }
      settingsselect0.$set(settingsselect0_changes);
      const settingscheckboxes0_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingscheckboxes0_spread_levels, [get_spread_object(
        /*$settingsState*/
        ctx2[1].withdraw_order_statuses
      )]) : {};
      if (!updating_value_5 && dirty & /*$settingsState*/
      2) {
        updating_value_5 = true;
        settingscheckboxes0_changes.value = /*$settingsState*/
        ctx2[1].withdraw_order_statuses.value;
        add_flush_callback(() => updating_value_5 = false);
      }
      settingscheckboxes0.$set(settingscheckboxes0_changes);
      const settingsselect1_changes = dirty & /*$settingsState, Object*/
      2 ? get_spread_update(settingsselect1_spread_levels, [
        settingsselect1_spread_levels[0],
        dirty & /*$settingsState*/
        2 && get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_order_status
        ),
        {
          items: Object.entries(
            /*$settingsState*/
            ctx2[1].giftcard_order_status.options
          ).map(func_1$1)
        }
      ]) : {};
      if (!updating_value_6 && dirty & /*$settingsState*/
      2) {
        updating_value_6 = true;
        settingsselect1_changes.value = /*$settingsState*/
        ctx2[1].giftcard_order_status.value;
        add_flush_callback(() => updating_value_6 = false);
      }
      settingsselect1.$set(settingsselect1_changes);
      const settingscheckboxes1_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingscheckboxes1_spread_levels, [
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_withdraw_order_statuses
        )
      ]) : {};
      if (!updating_value_7 && dirty & /*$settingsState*/
      2) {
        updating_value_7 = true;
        settingscheckboxes1_changes.value = /*$settingsState*/
        ctx2[1].giftcard_withdraw_order_statuses.value;
        add_flush_callback(() => updating_value_7 = false);
      }
      settingscheckboxes1.$set(settingscheckboxes1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsapikey.$$.fragment, local);
      transition_in(settingstranslateableinput0.$$.fragment, local);
      transition_in(settingstranslateableinput1.$$.fragment, local);
      transition_in(settingsswitch0.$$.fragment, local);
      transition_in(if_block);
      transition_in(settingsswitch1.$$.fragment, local);
      transition_in(settingsselect0.$$.fragment, local);
      transition_in(settingscheckboxes0.$$.fragment, local);
      transition_in(settingsselect1.$$.fragment, local);
      transition_in(settingscheckboxes1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsapikey.$$.fragment, local);
      transition_out(settingstranslateableinput0.$$.fragment, local);
      transition_out(settingstranslateableinput1.$$.fragment, local);
      transition_out(settingsswitch0.$$.fragment, local);
      transition_out(if_block);
      transition_out(settingsswitch1.$$.fragment, local);
      transition_out(settingsselect0.$$.fragment, local);
      transition_out(settingscheckboxes0.$$.fragment, local);
      transition_out(settingsselect1.$$.fragment, local);
      transition_out(settingscheckboxes1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div0);
        detach(t0);
        detach(t1);
        detach(t2);
        detach(div1);
        detach(t4);
        detach(t5);
        detach(div2);
        detach(t7);
        detach(div3);
      }
      destroy_component(settingsapikey);
      destroy_component(settingstranslateableinput0, detaching);
      destroy_component(settingstranslateableinput1, detaching);
      destroy_component(settingsswitch0);
      if (if_block)
        if_block.d();
      destroy_component(settingsswitch1, detaching);
      destroy_component(settingsselect0);
      destroy_component(settingscheckboxes0);
      destroy_component(settingsselect1);
      destroy_component(settingscheckboxes1);
    }
  };
}
function create_if_block_1$7(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block$d(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Loading settings")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_3$2(ctx) {
  let div;
  let alert;
  let current;
  alert = new Alert({
    props: {
      description: wp.i18n.__("Only customers who have an account on your store will be included in the loyalty program.", "leat-crm"),
      type: "warning",
      class: "mt-4"
    }
  });
  return {
    c() {
      div = element("div");
      create_component(alert.$$.fragment);
      attr(div, "class", "mt-2 text-sm");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(alert, div, null);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(alert);
    }
  };
}
function create_default_slot$e(ctx) {
  let div;
  let current_block_type_index;
  let if_block;
  let current;
  const if_block_creators = [create_if_block$d, create_if_block_1$7, create_if_block_2$6];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isLoading
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 1;
    if (
      /*$query*/
      ctx2[0].isSuccess && /*$settingsState*/
      ctx2[1]
    )
      return 2;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      div = element("div");
      if (if_block)
        if_block.c();
      attr(div, "class", "divide-border w-full divide-y");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(div, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(div, null);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d();
      }
    }
  };
}
function create_fragment$o(ctx) {
  let settingssection;
  let current;
  settingssection = new Settings_section({
    props: {
      title: wp.i18n.__("General settings"),
      $$slots: { default: [create_default_slot$e] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(settingssection.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingssection, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingssection_changes = {};
      if (dirty & /*$$scope, $query, $settingsState*/
      4099) {
        settingssection_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection.$set(settingssection_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssection.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssection.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingssection, detaching);
    }
  };
}
const func$6 = ([value, { label: name }]) => {
  return { value, name };
};
const func_1$1 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$n($$self, $$props, $$invalidate) {
  let $query;
  let $settingsState;
  component_subscribe($$self, settingsState, ($$value) => $$invalidate(1, $settingsState = $$value));
  const service2 = new SettingsAdminService();
  const query = createQuery({
    queryKey: [QueryKeys.settings],
    retry: false,
    queryFn: async () => await service2.getAllSettings(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  function settingstranslateableinput0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.credits_name.value, value)) {
      $settingsState.credits_name.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.credits_spend_rule_progress.value, value)) {
      $settingsState.credits_spend_rule_progress.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.include_guests.value, value)) {
      $settingsState.include_guests.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.only_reward_known_contacts.value, value)) {
      $settingsState.only_reward_known_contacts.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsselect0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.reward_order_statuses.value, value)) {
      $settingsState.reward_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscheckboxes0_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.withdraw_order_statuses.value, value)) {
      $settingsState.withdraw_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsselect1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_order_status.value, value)) {
      $settingsState.giftcard_order_status.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscheckboxes1_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_withdraw_order_statuses.value, value)) {
      $settingsState.giftcard_withdraw_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    1) {
      if ($query.data && $query.isSuccess) {
        settingsState.set($query.data);
      }
    }
  };
  return [
    $query,
    $settingsState,
    query,
    settingstranslateableinput0_value_binding,
    settingstranslateableinput1_value_binding,
    settingsswitch0_value_binding,
    settingsswitch1_value_binding,
    settingsselect0_value_binding,
    settingscheckboxes0_value_binding,
    settingsselect1_value_binding,
    settingscheckboxes1_value_binding
  ];
}
class Settings_section_general extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$n, create_fragment$o, safe_not_equal, {});
  }
}
function create_fragment$n(ctx) {
  let settingssectiongeneral;
  let current;
  settingssectiongeneral = new Settings_section_general({});
  return {
    c() {
      create_component(settingssectiongeneral.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingssectiongeneral, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(settingssectiongeneral.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssectiongeneral.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingssectiongeneral, detaching);
    }
  };
}
class Onboarding_general_settings extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, null, create_fragment$n, safe_not_equal, {});
  }
}
const OnboardingStepId = {
  welcome: "welcome",
  connectAccount: "connect-account",
  generalSettings: "general-settings"
};
const initialSteps = [
  {
    id: "welcome",
    title: "Welcome",
    href: "/onboarding?step=welcome",
    status: "current",
    showActions: false,
    component: Onboarding_account,
    initialising: false
  },
  {
    id: "connect-account",
    title: "Connect account",
    href: "/onboarding?step=connect-account",
    status: "upcoming",
    showActions: true,
    component: Onboarding_connect_account,
    initialising: false
  },
  {
    id: "general-settings",
    title: "General settings",
    href: "/onboarding?step=general-settings",
    status: "upcoming",
    showActions: true,
    component: Onboarding_general_settings,
    initialising: false
  }
];
const onboardingSteps = writable(initialSteps);
const currentStepId = writable("welcome");
function setStepStatus(stepId, status) {
  onboardingSteps.update((steps) => {
    return steps.map((step) => step.id === stepId ? { ...step, status } : step);
  });
}
function findStepHref(stepId) {
  const step = initialSteps.find((step2) => step2.id === stepId);
  if (!step) {
    throw new Error(`No href found for step: ${stepId}`);
  }
  return step.href;
}
function goToStep(stepId) {
  currentStepId.set(stepId);
  setStepStatus(stepId, "current");
  return { href: findStepHref(stepId) };
}
function completeStep(stepId) {
  setStepStatus(stepId, "completed");
}
function completeAndNavigate(toCompleteStepId, nextStepId) {
  completeStep(toCompleteStepId);
  return goToStep(nextStepId);
}
function updateStepStatus(steps, currentIndex, newStatus) {
  const newCurrentStep = steps[currentIndex + (newStatus === "completed" ? 1 : -1)];
  steps[currentIndex].status = newStatus;
  newCurrentStep.status = "current";
  currentStepId.set(newCurrentStep.id);
  return steps;
}
function previousStep() {
  onboardingSteps.update((steps) => {
    const currentIndex = steps.findIndex((step) => step.status === "current");
    return currentIndex > 0 ? updateStepStatus(steps, currentIndex, "upcoming") : steps;
  });
}
function nextStep() {
  onboardingSteps.update((steps) => {
    const currentIndex = steps.findIndex((step) => step.status === "current");
    if (currentIndex < steps.length - 1) {
      steps = updateStepStatus(steps, currentIndex, "completed");
    }
    return steps;
  });
  const href = findStepHref(get_store_value(currentStepId));
  if (!href) {
    throw new Error("No href found for current step");
  }
  return {
    href
  };
}
function setInitialising(stepId, initialising) {
  onboardingSteps.update((steps) => {
    return steps.map((step) => step.id === stepId ? { ...step, initialising } : step);
  });
}
function isLastStep() {
  const steps = get_store_value(onboardingSteps);
  const currentIndex = steps.findIndex((step) => step.status === "current");
  return currentIndex === steps.length - 1;
}
function useOnboarding() {
  return {
    goToStep,
    completeStep,
    completeAndNavigate,
    previousStep,
    nextStep,
    setInitialising,
    isLastStep
  };
}
function create_default_slot_1$9(ctx) {
  let t_value = wp.i18n.__("Back", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot$d(ctx) {
  let t_value = wp.i18n.__("Save and continue", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$m(ctx) {
  let div;
  let button0;
  let t;
  let button1;
  let current;
  button0 = new Button({
    props: {
      size: "sm",
      variant: "secondary",
      disabled: (
        /*saving*/
        ctx[1] || /*disabled*/
        ctx[0]
      ),
      $$slots: { default: [create_default_slot_1$9] },
      $$scope: { ctx }
    }
  });
  button0.$on(
    "click",
    /*handlePreviousStep*/
    ctx[2]
  );
  button1 = new Button({
    props: {
      size: "sm",
      variant: "default",
      loading: (
        /*saving*/
        ctx[1]
      ),
      disabled: (
        /*disabled*/
        ctx[0]
      ),
      type: "submit",
      $$slots: { default: [create_default_slot$d] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(button0.$$.fragment);
      t = space();
      create_component(button1.$$.fragment);
      attr(div, "class", "mt-8 flex w-full items-center justify-end gap-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(button0, div, null);
      append(div, t);
      mount_component(button1, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const button0_changes = {};
      if (dirty & /*saving, disabled*/
      3)
        button0_changes.disabled = /*saving*/
        ctx2[1] || /*disabled*/
        ctx2[0];
      if (dirty & /*$$scope*/
      16) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      const button1_changes = {};
      if (dirty & /*saving*/
      2)
        button1_changes.loading = /*saving*/
        ctx2[1];
      if (dirty & /*disabled*/
      1)
        button1_changes.disabled = /*disabled*/
        ctx2[0];
      if (dirty & /*$$scope*/
      16) {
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
        detach(div);
      }
      destroy_component(button0);
      destroy_component(button1);
    }
  };
}
function instance$m($$self, $$props, $$invalidate) {
  const onboarding = useOnboarding();
  let { disabled = false } = $$props;
  let { saving = false } = $$props;
  function handlePreviousStep(e) {
    e.preventDefault();
    onboarding.previousStep();
  }
  $$self.$$set = ($$props2) => {
    if ("disabled" in $$props2)
      $$invalidate(0, disabled = $$props2.disabled);
    if ("saving" in $$props2)
      $$invalidate(1, saving = $$props2.saving);
  };
  return [disabled, saving, handlePreviousStep];
}
class Onboarding_actions extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$m, create_fragment$m, safe_not_equal, { disabled: 0, saving: 1 });
  }
}
function get_each_context$5(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[2] = list[i].title;
  child_ctx[3] = list[i].status;
  child_ctx[6] = i;
  const constants_0 = (
    /*i*/
    child_ctx[6] === /*$onboardingSteps*/
    child_ctx[1].length - 1
  );
  child_ctx[4] = constants_0;
  return child_ctx;
}
function create_else_block$5(ctx) {
  let span;
  let check;
  let current;
  check = new Check({ props: { class: "h-6 w-6 text-white" } });
  return {
    c() {
      span = element("span");
      create_component(check.$$.fragment);
      attr(span, "class", "bg-leat-primary-600 group-hover:bg-leat-primary-800 flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full");
    },
    m(target, anchor) {
      insert(target, span, anchor);
      mount_component(check, span, null);
      current = true;
    },
    p: noop,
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
      if (detaching) {
        detach(span);
      }
      destroy_component(check);
    }
  };
}
function create_if_block_1$6(ctx) {
  let span1;
  let span0;
  let span1_class_value;
  return {
    c() {
      span1 = element("span");
      span0 = element("span");
      span0.textContent = `${/*i*/
      ctx[6] + 1}`;
      attr(span0, "class", "text-gray-500 group-hover:text-gray-900");
      attr(span1, "class", span1_class_value = cn(
        "flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full border-2",
        /*status*/
        ctx[3] === "current" ? "border-leat-primary-600" : "border-gray-300 group-hover:border-gray-400"
      ));
    },
    m(target, anchor) {
      insert(target, span1, anchor);
      append(span1, span0);
    },
    p(ctx2, dirty) {
      if (dirty & /*$onboardingSteps*/
      2 && span1_class_value !== (span1_class_value = cn(
        "flex h-10 w-10 flex-shrink-0 items-center justify-center rounded-full border-2",
        /*status*/
        ctx2[3] === "current" ? "border-leat-primary-600" : "border-gray-300 group-hover:border-gray-400"
      ))) {
        attr(span1, "class", span1_class_value);
      }
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(span1);
      }
    }
  };
}
function create_if_block$c(ctx) {
  let div;
  return {
    c() {
      div = element("div");
      div.innerHTML = `<svg class="h-full w-full text-gray-300" viewBox="0 0 22 80" fill="none" preserveAspectRatio="none"><path d="M0 -2L20 40L0 82" vector-effect="non-scaling-stroke" stroke="currentcolor" stroke-linejoin="round"></path></svg>`;
      attr(div, "class", "absolute right-0 top-0 hidden h-full w-5 md:block");
      attr(div, "aria-hidden", "true");
    },
    m(target, anchor) {
      insert(target, div, anchor);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_each_block$5(ctx) {
  let li;
  let div;
  let span1;
  let current_block_type_index;
  let if_block0;
  let t0;
  let span0;
  let t1_value = (
    /*title*/
    ctx[2] + ""
  );
  let t1;
  let t2;
  let t3;
  let current;
  const if_block_creators = [create_if_block_1$6, create_else_block$5];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*status*/
      ctx2[3] !== "completed"
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  let if_block1 = !/*isLastSteps*/
  ctx[4] && create_if_block$c();
  return {
    c() {
      li = element("li");
      div = element("div");
      span1 = element("span");
      if_block0.c();
      t0 = space();
      span0 = element("span");
      t1 = text(t1_value);
      t2 = space();
      if (if_block1)
        if_block1.c();
      t3 = space();
      attr(span0, "class", "ml-4 text-sm font-medium text-gray-500 group-hover:text-gray-900");
      attr(span1, "class", "flex select-none items-center px-6 py-4 text-sm font-medium");
      attr(div, "class", cn("group flex items-center"));
      attr(li, "class", "relative md:flex md:flex-1");
    },
    m(target, anchor) {
      insert(target, li, anchor);
      append(li, div);
      append(div, span1);
      if_blocks[current_block_type_index].m(span1, null);
      append(span1, t0);
      append(span1, span0);
      append(span0, t1);
      append(li, t2);
      if (if_block1)
        if_block1.m(li, null);
      append(li, t3);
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
        if_block0 = if_blocks[current_block_type_index];
        if (!if_block0) {
          if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block0.c();
        } else {
          if_block0.p(ctx2, dirty);
        }
        transition_in(if_block0, 1);
        if_block0.m(span1, t0);
      }
      if ((!current || dirty & /*$onboardingSteps*/
      2) && t1_value !== (t1_value = /*title*/
      ctx2[2] + ""))
        set_data(t1, t1_value);
      if (!/*isLastSteps*/
      ctx2[4]) {
        if (if_block1)
          ;
        else {
          if_block1 = create_if_block$c();
          if_block1.c();
          if_block1.m(li, t3);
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
        detach(li);
      }
      if_blocks[current_block_type_index].d();
      if (if_block1)
        if_block1.d();
    }
  };
}
function create_fragment$l(ctx) {
  let nav;
  let ol;
  let nav_class_value;
  let current;
  let each_value = ensure_array_like(
    /*$onboardingSteps*/
    ctx[1]
  );
  let each_blocks = [];
  for (let i = 0; i < each_value.length; i += 1) {
    each_blocks[i] = create_each_block$5(get_each_context$5(ctx, each_value, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  return {
    c() {
      nav = element("nav");
      ol = element("ol");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(ol, "role", "list");
      attr(ol, "class", "divide-y divide-gray-300 rounded-md border border-gray-300 md:flex md:divide-y-0");
      attr(nav, "aria-label", "Progress");
      attr(nav, "class", nav_class_value = cn(
        /*className*/
        ctx[0]
      ));
    },
    m(target, anchor) {
      insert(target, nav, anchor);
      append(nav, ol);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(ol, null);
        }
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (dirty & /*$onboardingSteps*/
      2) {
        each_value = ensure_array_like(
          /*$onboardingSteps*/
          ctx2[1]
        );
        let i;
        for (i = 0; i < each_value.length; i += 1) {
          const child_ctx = get_each_context$5(ctx2, each_value, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block$5(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(ol, null);
          }
        }
        group_outros();
        for (i = each_value.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
      if (!current || dirty & /*className*/
      1 && nav_class_value !== (nav_class_value = cn(
        /*className*/
        ctx2[0]
      ))) {
        attr(nav, "class", nav_class_value);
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
function instance$l($$self, $$props, $$invalidate) {
  let $onboardingSteps;
  component_subscribe($$self, onboardingSteps, ($$value) => $$invalidate(1, $onboardingSteps = $$value));
  let { class: className = void 0 } = $$props;
  $$self.$$set = ($$props2) => {
    if ("class" in $$props2)
      $$invalidate(0, className = $$props2.class);
  };
  return [className, $onboardingSteps];
}
class Onboarding_steps extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$l, create_fragment$l, safe_not_equal, { class: 0 });
  }
}
function get_each_context$4(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[11] = list[i].id;
  child_ctx[12] = list[i].component;
  child_ctx[13] = list[i].status;
  child_ctx[14] = list[i].showActions;
  child_ctx[15] = list[i].initialising;
  return child_ctx;
}
function create_if_block$b(ctx) {
  let current_block_type_index;
  let if_block0;
  let t;
  let if_block1_anchor;
  let current;
  const if_block_creators = [create_if_block_2$5, create_else_block$4];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*component*/
      ctx2[12]
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type(ctx);
  if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  let if_block1 = (
    /*showActions*/
    ctx[14] && create_if_block_1$5(ctx)
  );
  return {
    c() {
      if_block0.c();
      t = space();
      if (if_block1)
        if_block1.c();
      if_block1_anchor = empty();
    },
    m(target, anchor) {
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, t, anchor);
      if (if_block1)
        if_block1.m(target, anchor);
      insert(target, if_block1_anchor, anchor);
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
        if_block0 = if_blocks[current_block_type_index];
        if (!if_block0) {
          if_block0 = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
          if_block0.c();
        } else {
          if_block0.p(ctx2, dirty);
        }
        transition_in(if_block0, 1);
        if_block0.m(t.parentNode, t);
      }
      if (
        /*showActions*/
        ctx2[14]
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*$onboardingSteps*/
          2) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block_1$5(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(if_block1_anchor.parentNode, if_block1_anchor);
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
        detach(t);
        detach(if_block1_anchor);
      }
      if_blocks[current_block_type_index].d(detaching);
      if (if_block1)
        if_block1.d(detaching);
    }
  };
}
function create_else_block$4(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*id*/
    ctx[11] + ""
  );
  let t1;
  let t2;
  return {
    c() {
      p = element("p");
      t0 = text("Onboarding component for step ");
      t1 = text(t1_value);
      t2 = text(" not found.");
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
      append(p, t2);
    },
    p(ctx2, dirty) {
      if (dirty & /*$onboardingSteps*/
      2 && t1_value !== (t1_value = /*id*/
      ctx2[11] + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_2$5(ctx) {
  let switch_instance;
  let switch_instance_anchor;
  let current;
  var switch_value = (
    /*component*/
    ctx[12]
  );
  function switch_props(ctx2, dirty) {
    return {};
  }
  if (switch_value) {
    switch_instance = construct_svelte_component(switch_value, switch_props());
  }
  return {
    c() {
      if (switch_instance)
        create_component(switch_instance.$$.fragment);
      switch_instance_anchor = empty();
    },
    m(target, anchor) {
      if (switch_instance)
        mount_component(switch_instance, target, anchor);
      insert(target, switch_instance_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (dirty & /*$onboardingSteps*/
      2 && switch_value !== (switch_value = /*component*/
      ctx2[12])) {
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
          mount_component(switch_instance, switch_instance_anchor.parentNode, switch_instance_anchor);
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
        detach(switch_instance_anchor);
      }
      if (switch_instance)
        destroy_component(switch_instance, detaching);
    }
  };
}
function create_if_block_1$5(ctx) {
  let onboardingactions;
  let current;
  onboardingactions = new Onboarding_actions({
    props: {
      saving: (
        /*$saveSettingsMutation*/
        ctx[0].isPending
      ),
      disabled: (
        /*initialising*/
        ctx[15]
      )
    }
  });
  return {
    c() {
      create_component(onboardingactions.$$.fragment);
    },
    m(target, anchor) {
      mount_component(onboardingactions, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const onboardingactions_changes = {};
      if (dirty & /*$saveSettingsMutation*/
      1)
        onboardingactions_changes.saving = /*$saveSettingsMutation*/
        ctx2[0].isPending;
      if (dirty & /*$onboardingSteps*/
      2)
        onboardingactions_changes.disabled = /*initialising*/
        ctx2[15];
      onboardingactions.$set(onboardingactions_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(onboardingactions.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(onboardingactions.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(onboardingactions, detaching);
    }
  };
}
function create_each_block$4(key_1, ctx) {
  let first;
  let if_block_anchor;
  let current;
  let if_block = (
    /*status*/
    ctx[13] === "current" && create_if_block$b(ctx)
  );
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      if (if_block)
        if_block.m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      if (
        /*status*/
        ctx[13] === "current"
      ) {
        if (if_block) {
          if_block.p(ctx, dirty);
          if (dirty & /*$onboardingSteps*/
          2) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$b(ctx);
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
        detach(first);
        detach(if_block_anchor);
      }
      if (if_block)
        if_block.d(detaching);
    }
  };
}
function create_fragment$k(ctx) {
  let div2;
  let div1;
  let div0;
  let settingslogo;
  let t0;
  let onboardingsteps;
  let t1;
  let form;
  let each_blocks = [];
  let each_1_lookup = /* @__PURE__ */ new Map();
  let current;
  let mounted;
  let dispose;
  settingslogo = new Settings_logo({});
  onboardingsteps = new Onboarding_steps({ props: { class: "mb-8" } });
  let each_value = ensure_array_like(
    /*$onboardingSteps*/
    ctx[1]
  );
  const get_key = (ctx2) => (
    /*id*/
    ctx2[11]
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context$4(ctx, each_value, i);
    let key = get_key(child_ctx);
    each_1_lookup.set(key, each_blocks[i] = create_each_block$4(key, child_ctx));
  }
  return {
    c() {
      div2 = element("div");
      div1 = element("div");
      div0 = element("div");
      create_component(settingslogo.$$.fragment);
      t0 = space();
      create_component(onboardingsteps.$$.fragment);
      t1 = space();
      form = element("form");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div0, "class", "mb-8 flex w-full items-center justify-center");
      attr(form, "class", "relative");
      attr(form, "method", "POST");
      attr(div1, "class", "rounded-lg border p-8");
      attr(div2, "class", "mx-auto max-w-4xl py-24");
    },
    m(target, anchor) {
      insert(target, div2, anchor);
      append(div2, div1);
      append(div1, div0);
      mount_component(settingslogo, div0, null);
      append(div1, t0);
      mount_component(onboardingsteps, div1, null);
      append(div1, t1);
      append(div1, form);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(form, null);
        }
      }
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleSubmit*/
          ctx[4]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      if (dirty & /*$saveSettingsMutation, $onboardingSteps*/
      3) {
        each_value = ensure_array_like(
          /*$onboardingSteps*/
          ctx2[1]
        );
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx2, each_value, each_1_lookup, form, outro_and_destroy_block, create_each_block$4, null, get_each_context$4);
        check_outros();
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslogo.$$.fragment, local);
      transition_in(onboardingsteps.$$.fragment, local);
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      transition_out(settingslogo.$$.fragment, local);
      transition_out(onboardingsteps.$$.fragment, local);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div2);
      }
      destroy_component(settingslogo);
      destroy_component(onboardingsteps);
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d();
      }
      mounted = false;
      dispose();
    }
  };
}
function instance$k($$self, $$props, $$invalidate) {
  const omit_props_names = [];
  compute_rest_props($$props, omit_props_names);
  let $saveSettingsMutation;
  let $query;
  let $onboardingSteps;
  component_subscribe($$self, onboardingSteps, ($$value) => $$invalidate(1, $onboardingSteps = $$value));
  const navigate = useNavigate();
  const onboarding = useOnboarding();
  const client = useQueryClient();
  const service2 = new SettingsAdminService();
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client, {}, {
    onSuccessCb: async () => {
      await client.invalidateQueries({ queryKey: [QueryKeys.leatShops] });
      const isLastStep2 = onboarding.isLastStep();
      if (isLastStep2) {
        navigate("/general", { state: { onboarding: "complete" } });
        return;
      }
      const { href } = onboarding.nextStep();
      navigate(href);
    }
  }));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(0, $saveSettingsMutation = value));
  const query = createQuery({
    queryKey: [QueryKeys.settings],
    retry: false,
    queryFn: async () => await service2.getAllSettings(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(5, $query = value));
  function handleSubmit(e) {
    e.preventDefault();
    $saveSettingsMutation.mutateAsync(settingsState);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(10, compute_rest_props($$props, omit_props_names));
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    32) {
      if ($query.data && $query.isSuccess) {
        settingsState.set($query.data);
      }
    }
  };
  return [
    $saveSettingsMutation,
    $onboardingSteps,
    saveSettingsMutation,
    query,
    handleSubmit,
    $query
  ];
}
class Page_onboarding extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$k, create_fragment$k, safe_not_equal, {});
  }
}
function get_each_context$3(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[22] = list[i];
  return child_ctx;
}
function create_default_slot_7$4(ctx) {
  let t0;
  let t1;
  let chevronsupdown;
  let current;
  chevronsupdown = new ChevronsUpDown({
    props: {
      class: "ml-2 h-4 w-4 shrink-0 opacity-50"
    }
  });
  return {
    c() {
      t0 = text(
        /*selectedValue*/
        ctx[6]
      );
      t1 = space();
      create_component(chevronsupdown.$$.fragment);
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      mount_component(chevronsupdown, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (!current || dirty & /*selectedValue*/
      64)
        set_data(
          t0,
          /*selectedValue*/
          ctx2[6]
        );
    },
    i(local) {
      if (current)
        return;
      transition_in(chevronsupdown.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronsupdown.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(chevronsupdown, detaching);
    }
  };
}
function create_default_slot_6$4(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      builders: [
        /*builder*/
        ctx[25]
      ],
      variant: "outline",
      role: "combobox",
      "aria-expanded": (
        /*open*/
        ctx[4]
      ),
      class: "w-[300px] max-w-sm justify-between overflow-hidden text-ellipsis",
      $$slots: { default: [create_default_slot_7$4] },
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
      if (dirty & /*builder*/
      33554432)
        button_changes.builders = [
          /*builder*/
          ctx2[25]
        ];
      if (dirty & /*open*/
      16)
        button_changes["aria-expanded"] = /*open*/
        ctx2[4];
      if (dirty & /*$$scope, selectedValue*/
      67108928) {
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
function create_default_slot_5$4(ctx) {
  let t_value = wp.i18n.__("No products found") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$a(ctx) {
  let each_blocks = [];
  let each_1_lookup = /* @__PURE__ */ new Map();
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*displayedProducts*/
    ctx[5]
  );
  const get_key = (ctx2) => (
    /*product*/
    ctx2[22].id
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context$3(ctx, each_value, i);
    let key = get_key(child_ctx);
    each_1_lookup.set(key, each_blocks[i] = create_each_block$3(key, child_ctx));
  }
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
      if (dirty & /*displayedProducts, onSelectProduct, multiple, closeAndFocusTrigger, ids, value*/
      2099365) {
        each_value = ensure_array_like(
          /*displayedProducts*/
          ctx2[5]
        );
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx2, each_value, each_1_lookup, each_1_anchor.parentNode, outro_and_destroy_block, create_each_block$3, each_1_anchor, get_each_context$3);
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
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(each_1_anchor);
      }
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d(detaching);
      }
    }
  };
}
function create_default_slot_4$5(ctx) {
  var _a;
  let check;
  let t0;
  let html_tag;
  let raw_value = (
    /*product*/
    ctx[22].title + ""
  );
  let t1;
  let current;
  check = new Check({
    props: {
      class: cn(
        "mr-2 h-4 w-4",
        /*multiple*/
        ctx[2] ? (
          /*value*/
          ((_a = ctx[0]) == null ? void 0 : _a.includes(
            /*product*/
            ctx[22].id.toString()
          )) ? "opacity-100" : "opacity-0"
        ) : (
          /*value*/
          ctx[0][0] === /*product*/
          ctx[22].id.toString() ? "opacity-100" : "opacity-0"
        )
      )
    }
  });
  return {
    c() {
      create_component(check.$$.fragment);
      t0 = space();
      html_tag = new HtmlTag(false);
      t1 = space();
      html_tag.a = t1;
    },
    m(target, anchor) {
      mount_component(check, target, anchor);
      insert(target, t0, anchor);
      html_tag.m(raw_value, target, anchor);
      insert(target, t1, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a2;
      const check_changes = {};
      if (dirty & /*multiple, value, displayedProducts*/
      37)
        check_changes.class = cn(
          "mr-2 h-4 w-4",
          /*multiple*/
          ctx2[2] ? (
            /*value*/
            ((_a2 = ctx2[0]) == null ? void 0 : _a2.includes(
              /*product*/
              ctx2[22].id.toString()
            )) ? "opacity-100" : "opacity-0"
          ) : (
            /*value*/
            ctx2[0][0] === /*product*/
            ctx2[22].id.toString() ? "opacity-100" : "opacity-0"
          )
        );
      check.$set(check_changes);
      if ((!current || dirty & /*displayedProducts*/
      32) && raw_value !== (raw_value = /*product*/
      ctx2[22].title + ""))
        html_tag.p(raw_value);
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
      if (detaching) {
        detach(t0);
        html_tag.d();
        detach(t1);
      }
      destroy_component(check, detaching);
    }
  };
}
function create_each_block$3(key_1, ctx) {
  let first;
  let command_item;
  let current;
  function func2() {
    return (
      /*func*/
      ctx[17](
        /*product*/
        ctx[22],
        /*ids*/
        ctx[21]
      )
    );
  }
  command_item = new Command_item({
    props: {
      value: (
        /*product*/
        ctx[22].id.toString()
      ),
      onSelect: func2,
      $$slots: { default: [create_default_slot_4$5] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(command_item.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(command_item, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const command_item_changes = {};
      if (dirty & /*displayedProducts*/
      32)
        command_item_changes.value = /*product*/
        ctx[22].id.toString();
      if (dirty & /*displayedProducts, multiple, ids*/
      2097188)
        command_item_changes.onSelect = func2;
      if (dirty & /*$$scope, displayedProducts, multiple, value*/
      67108901) {
        command_item_changes.$$scope = { dirty, ctx };
      }
      command_item.$set(command_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(command_item, detaching);
    }
  };
}
function create_default_slot_3$5(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*displayedProducts*/
    ctx[5].length > 0 && create_if_block$a(ctx)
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
        /*displayedProducts*/
        ctx2[5].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*displayedProducts*/
          32) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$a(ctx2);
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
function create_default_slot_2$7(ctx) {
  let command_input;
  let t0;
  let command_empty;
  let t1;
  let command_group;
  let current;
  command_input = new Command_input({
    props: {
      placeholder: wp.i18n.__("Search products..."),
      autocomplete: "off"
    }
  });
  command_empty = new Command_empty({
    props: {
      $$slots: { default: [create_default_slot_5$4] },
      $$scope: { ctx }
    }
  });
  command_group = new Command_group({
    props: {
      $$slots: { default: [create_default_slot_3$5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_input.$$.fragment);
      t0 = space();
      create_component(command_empty.$$.fragment);
      t1 = space();
      create_component(command_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_input, target, anchor);
      insert(target, t0, anchor);
      mount_component(command_empty, target, anchor);
      insert(target, t1, anchor);
      mount_component(command_group, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_empty_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        command_empty_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_empty.$set(command_empty_changes);
      const command_group_changes = {};
      if (dirty & /*$$scope, displayedProducts, multiple, ids, value*/
      69206053) {
        command_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_group.$set(command_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_input.$$.fragment, local);
      transition_in(command_empty.$$.fragment, local);
      transition_in(command_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_input.$$.fragment, local);
      transition_out(command_empty.$$.fragment, local);
      transition_out(command_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(command_input, detaching);
      destroy_component(command_empty, detaching);
      destroy_component(command_group, detaching);
    }
  };
}
function create_default_slot_1$8(ctx) {
  let command_root;
  let current;
  command_root = new Command({
    props: {
      onKeydown: (
        /*searchProductsDebounced*/
        ctx[10]
      ),
      shouldFilter: false,
      $$slots: { default: [create_default_slot_2$7] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_root_changes = {};
      if (dirty & /*$$scope, displayedProducts, multiple, ids, value*/
      69206053) {
        command_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_root.$set(command_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(command_root, detaching);
    }
  };
}
function create_default_slot$c(ctx) {
  let popover_trigger;
  let t;
  let popover_content;
  let current;
  popover_trigger = new Trigger$1({
    props: {
      asChild: true,
      $$slots: {
        default: [
          create_default_slot_6$4,
          ({ builder }) => ({ 25: builder }),
          ({ builder }) => builder ? 33554432 : 0
        ]
      },
      $$scope: { ctx }
    }
  });
  popover_content = new Popover_content({
    props: {
      class: "w-[300px] p-0",
      $$slots: { default: [create_default_slot_1$8] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(popover_trigger.$$.fragment);
      t = space();
      create_component(popover_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(popover_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(popover_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const popover_trigger_changes = {};
      if (dirty & /*$$scope, builder, open, selectedValue*/
      100663376) {
        popover_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_trigger.$set(popover_trigger_changes);
      const popover_content_changes = {};
      if (dirty & /*$$scope, displayedProducts, multiple, ids, value*/
      69206053) {
        popover_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_content.$set(popover_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(popover_trigger.$$.fragment, local);
      transition_in(popover_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(popover_trigger.$$.fragment, local);
      transition_out(popover_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(popover_trigger, detaching);
      destroy_component(popover_content, detaching);
    }
  };
}
function create_fragment$j(ctx) {
  let div;
  let settingslabel;
  let t;
  let popover_root;
  let updating_open;
  let div_class_value;
  let current;
  settingslabel = new Settings_label({
    props: {
      optional: (
        /*$$props*/
        ctx[12].optional
      ),
      label: (
        /*$$props*/
        ctx[12].label
      ),
      description: (
        /*$$props*/
        ctx[12].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[12].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[12].tooltip
      ),
      id: (
        /*id*/
        ctx[3]
      )
    }
  });
  function popover_root_open_binding(value) {
    ctx[18](value);
  }
  let popover_root_props = {
    $$slots: {
      default: [
        create_default_slot$c,
        ({ ids }) => ({ 21: ids }),
        ({ ids }) => ids ? 2097152 : 0
      ]
    },
    $$scope: { ctx }
  };
  if (
    /*open*/
    ctx[4] !== void 0
  ) {
    popover_root_props.open = /*open*/
    ctx[4];
  }
  popover_root = new Root$1({ props: popover_root_props });
  binding_callbacks.push(() => bind(popover_root, "open", popover_root_open_binding));
  return {
    c() {
      div = element("div");
      create_component(settingslabel.$$.fragment);
      t = space();
      create_component(popover_root.$$.fragment);
      attr(div, "class", div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx[1]
      ));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingslabel, div, null);
      append(div, t);
      mount_component(popover_root, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.optional = /*$$props*/
        ctx2[12].optional;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.label = /*$$props*/
        ctx2[12].label;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.description = /*$$props*/
        ctx2[12].description;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[12].hideLabel;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[12].tooltip;
      if (dirty & /*id*/
      8)
        settingslabel_changes.id = /*id*/
        ctx2[3];
      settingslabel.$set(settingslabel_changes);
      const popover_root_changes = {};
      if (dirty & /*$$scope, displayedProducts, multiple, ids, value, open, selectedValue*/
      69206133) {
        popover_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_open && dirty & /*open*/
      16) {
        updating_open = true;
        popover_root_changes.open = /*open*/
        ctx2[4];
        add_flush_callback(() => updating_open = false);
      }
      popover_root.$set(popover_root_changes);
      if (!current || dirty & /*className*/
      2 && div_class_value !== (div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx2[1]
      ))) {
        attr(div, "class", div_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(popover_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(popover_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingslabel);
      destroy_component(popover_root);
    }
  };
}
function instance$j($$self, $$props, $$invalidate) {
  let selectedProducts;
  let displayedProducts;
  let selectedValue;
  let $searchProductsMutation;
  let $initialProductsQuery;
  const service2 = new LeatAdminService();
  let { class: className = void 0 } = $$props;
  let open = false;
  let searchTerm = "";
  let { multiple = true } = $$props;
  let { id } = $$props;
  let { value = [] } = $$props;
  function closeAndFocusTrigger(triggerId) {
    $$invalidate(4, open = false);
    tick().then(() => {
      var _a;
      (_a = document.getElementById(triggerId)) == null ? void 0 : _a.focus();
    });
  }
  const initialProductsQuery = createQuery({
    queryKey: [QueryKeys.wcProducts, id, value],
    queryFn: () => service2.getInitialProducts(value),
    enabled: value.length > 0,
    refetchOnWindowFocus: false
  });
  component_subscribe($$self, initialProductsQuery, (value2) => $$invalidate(16, $initialProductsQuery = value2));
  const searchProductsMutation = createMutation({
    mutationKey: [MutationKeys.searchProducts],
    retry: false,
    mutationFn: async (search) => service2.searchProducts(search)
  });
  component_subscribe($$self, searchProductsMutation, (value2) => $$invalidate(15, $searchProductsMutation = value2));
  function searchProducts(e) {
    $$invalidate(13, searchTerm = e.target.value);
    $searchProductsMutation.mutate(searchTerm);
  }
  const searchProductsDebounced = debounce(searchProducts, 500);
  function onSelectProduct(productId) {
    if (multiple) {
      $$invalidate(0, value = value.includes(productId) ? value.filter((id2) => id2 !== productId) : [...value, productId]);
    } else {
      $$invalidate(0, value = value[0] === productId ? [] : [productId]);
    }
    const selectedProduct = displayedProducts.find((p) => p.id.toString() === productId);
    if (selectedProduct) {
      if (multiple) {
        $$invalidate(14, selectedProducts = value.includes(productId) ? [...selectedProducts, selectedProduct] : selectedProducts.filter((p) => p.id.toString() !== productId));
      } else {
        $$invalidate(14, selectedProducts = value.length > 0 ? [selectedProduct] : []);
      }
    }
  }
  const func2 = (product, ids) => {
    onSelectProduct(product.id.toString());
    if (!multiple) {
      closeAndFocusTrigger(ids.trigger);
    }
  };
  function popover_root_open_binding(value2) {
    open = value2;
    $$invalidate(4, open);
  }
  $$self.$$set = ($$new_props) => {
    $$invalidate(12, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("multiple" in $$new_props)
      $$invalidate(2, multiple = $$new_props.multiple);
    if ("id" in $$new_props)
      $$invalidate(3, id = $$new_props.id);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$initialProductsQuery*/
    65536) {
      $$invalidate(14, selectedProducts = $initialProductsQuery.data || []);
    }
    if ($$self.$$.dirty & /*searchTerm, $searchProductsMutation, selectedProducts*/
    57344) {
      $$invalidate(5, displayedProducts = searchTerm ? $searchProductsMutation.data || [] : selectedProducts);
    }
    if ($$self.$$.dirty & /*selectedProducts*/
    16384) {
      $$invalidate(6, selectedValue = selectedProducts.length > 0 ? selectedProducts.map((p) => p.title).join(", ") : wp.i18n.__("Select product(s)..."));
    }
  };
  $$props = exclude_internal_props($$props);
  return [
    value,
    className,
    multiple,
    id,
    open,
    displayedProducts,
    selectedValue,
    closeAndFocusTrigger,
    initialProductsQuery,
    searchProductsMutation,
    searchProductsDebounced,
    onSelectProduct,
    $$props,
    searchTerm,
    selectedProducts,
    $searchProductsMutation,
    $initialProductsQuery,
    func2,
    popover_root_open_binding
  ];
}
class Settings_products_select extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$j, create_fragment$j, safe_not_equal, { class: 1, multiple: 2, id: 3, value: 0 });
  }
}
function create_fragment$i(ctx) {
  let settingsproductselect;
  let updating_value;
  let current;
  const settingsproductselect_spread_levels = [
    { multiple: false },
    /*selectedProducts*/
    ctx[0]
  ];
  function settingsproductselect_value_binding(value) {
    ctx[1](value);
  }
  let settingsproductselect_props = {};
  for (let i = 0; i < settingsproductselect_spread_levels.length; i += 1) {
    settingsproductselect_props = assign(settingsproductselect_props, settingsproductselect_spread_levels[i]);
  }
  if (
    /*selectedProducts*/
    ctx[0].value !== void 0
  ) {
    settingsproductselect_props.value = /*selectedProducts*/
    ctx[0].value;
  }
  settingsproductselect = new Settings_products_select({ props: settingsproductselect_props });
  binding_callbacks.push(() => bind(settingsproductselect, "value", settingsproductselect_value_binding));
  return {
    c() {
      create_component(settingsproductselect.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingsproductselect, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingsproductselect_changes = dirty & /*selectedProducts*/
      1 ? get_spread_update(settingsproductselect_spread_levels, [
        settingsproductselect_spread_levels[0],
        get_spread_object(
          /*selectedProducts*/
          ctx2[0]
        )
      ]) : {};
      if (!updating_value && dirty & /*selectedProducts*/
      1) {
        updating_value = true;
        settingsproductselect_changes.value = /*selectedProducts*/
        ctx2[0].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsproductselect.$set(settingsproductselect_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsproductselect.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsproductselect.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingsproductselect, detaching);
    }
  };
}
function instance$i($$self, $$props, $$invalidate) {
  let { selectedProducts } = $$props;
  function settingsproductselect_value_binding(value) {
    if ($$self.$$.not_equal(selectedProducts.value, value)) {
      selectedProducts.value = value;
      $$invalidate(0, selectedProducts);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("selectedProducts" in $$props2)
      $$invalidate(0, selectedProducts = $$props2.selectedProducts);
  };
  return [selectedProducts, settingsproductselect_value_binding];
}
class Spend_rule_free_product_fields extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$i, create_fragment$i, safe_not_equal, { selectedProducts: 0 });
  }
}
function create_default_slot$b(ctx) {
  let div;
  let span;
  let t_value = (
    /*discountType*/
    ctx[1].value === "percentage" ? "%" : ""
  );
  let t;
  return {
    c() {
      div = element("div");
      span = element("span");
      t = text(t_value);
      attr(span, "class", "h-5 w-5 text-gray-600");
      attr(div, "class", "pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, span);
      append(span, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*discountType*/
      2 && t_value !== (t_value = /*discountType*/
      ctx2[1].value === "percentage" ? "%" : ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$h(ctx) {
  let div;
  let settingsselect;
  let updating_value;
  let t;
  let settingsinput;
  let updating_value_1;
  let current;
  const settingsselect_spread_levels = [
    /*discountType*/
    ctx[1],
    {
      items: Object.entries(
        /*discountType*/
        ctx[1].options
      ).map(func$5)
    },
    { onSelectChange: (
      /*func_1*/
      ctx[2]
    ) }
  ];
  function settingsselect_value_binding(value) {
    ctx[3](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*discountType*/
    ctx[1].value !== void 0
  ) {
    settingsselect_props.value = /*discountType*/
    ctx[1].value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  const settingsinput_spread_levels = [
    /*discountValue*/
    ctx[0],
    { type: "number" },
    {
      attributes: (
        /*discountType*/
        ctx[1].value === "percentage" ? { min: 0, max: 100 } : { min: 0 }
      )
    }
  ];
  function settingsinput_value_binding(value) {
    ctx[4](value);
  }
  let settingsinput_props = {
    $$slots: { default: [create_default_slot$b] },
    $$scope: { ctx }
  };
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*discountValue*/
    ctx[0].value !== void 0
  ) {
    settingsinput_props.value = /*discountValue*/
    ctx[0].value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsselect.$$.fragment);
      t = space();
      create_component(settingsinput.$$.fragment);
      attr(div, "class", "grid grid-cols-2 gap-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect, div, null);
      append(div, t);
      mount_component(settingsinput, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingsselect_changes = dirty & /*discountType, Object, discountValue*/
      3 ? get_spread_update(settingsselect_spread_levels, [
        dirty & /*discountType*/
        2 && get_spread_object(
          /*discountType*/
          ctx2[1]
        ),
        dirty & /*Object, discountType*/
        2 && {
          items: Object.entries(
            /*discountType*/
            ctx2[1].options
          ).map(func$5)
        },
        dirty & /*discountValue*/
        1 && { onSelectChange: (
          /*func_1*/
          ctx2[2]
        ) }
      ]) : {};
      if (!updating_value && dirty & /*discountType*/
      2) {
        updating_value = true;
        settingsselect_changes.value = /*discountType*/
        ctx2[1].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
      const settingsinput_changes = dirty & /*discountValue, discountType*/
      3 ? get_spread_update(settingsinput_spread_levels, [
        dirty & /*discountValue*/
        1 && get_spread_object(
          /*discountValue*/
          ctx2[0]
        ),
        settingsinput_spread_levels[1],
        dirty & /*discountType*/
        2 && {
          attributes: (
            /*discountType*/
            ctx2[1].value === "percentage" ? { min: 0, max: 100 } : { min: 0 }
          )
        }
      ]) : {};
      if (dirty & /*$$scope, discountType*/
      34) {
        settingsinput_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_value_1 && dirty & /*discountValue*/
      1) {
        updating_value_1 = true;
        settingsinput_changes.value = /*discountValue*/
        ctx2[0].value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect.$$.fragment, local);
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect);
      destroy_component(settingsinput);
    }
  };
}
const func$5 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$h($$self, $$props, $$invalidate) {
  let { discountValue } = $$props;
  let { discountType } = $$props;
  const func_12 = (selected) => {
    if (selected) {
      $$invalidate(0, discountValue.value = 0, discountValue);
    }
  };
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal(discountType.value, value)) {
      discountType.value = value;
      $$invalidate(1, discountType);
    }
  }
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal(discountValue.value, value)) {
      discountValue.value = value;
      $$invalidate(0, discountValue);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("discountValue" in $$props2)
      $$invalidate(0, discountValue = $$props2.discountValue);
    if ("discountType" in $$props2)
      $$invalidate(1, discountType = $$props2.discountType);
  };
  return [
    discountValue,
    discountType,
    func_12,
    settingsselect_value_binding,
    settingsinput_value_binding
  ];
}
class Spend_rule_product_order_discount_fields extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$h, create_fragment$h, safe_not_equal, { discountValue: 0, discountType: 1 });
  }
}
function get_each_context$2(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[22] = list[i];
  return child_ctx;
}
function create_default_slot_7$3(ctx) {
  let t0;
  let t1;
  let chevronsupdown;
  let current;
  chevronsupdown = new ChevronsUpDown({
    props: {
      class: "ml-2 h-4 w-4 shrink-0 opacity-50"
    }
  });
  return {
    c() {
      t0 = text(
        /*selectedValue*/
        ctx[6]
      );
      t1 = space();
      create_component(chevronsupdown.$$.fragment);
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
      mount_component(chevronsupdown, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      if (!current || dirty & /*selectedValue*/
      64)
        set_data(
          t0,
          /*selectedValue*/
          ctx2[6]
        );
    },
    i(local) {
      if (current)
        return;
      transition_in(chevronsupdown.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronsupdown.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(chevronsupdown, detaching);
    }
  };
}
function create_default_slot_6$3(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      builders: [
        /*builder*/
        ctx[25]
      ],
      variant: "outline",
      role: "combobox",
      "aria-expanded": (
        /*open*/
        ctx[4]
      ),
      class: "w-[300px] max-w-sm justify-between overflow-hidden text-ellipsis",
      $$slots: { default: [create_default_slot_7$3] },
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
      if (dirty & /*builder*/
      33554432)
        button_changes.builders = [
          /*builder*/
          ctx2[25]
        ];
      if (dirty & /*open*/
      16)
        button_changes["aria-expanded"] = /*open*/
        ctx2[4];
      if (dirty & /*$$scope, selectedValue*/
      67108928) {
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
function create_default_slot_5$3(ctx) {
  let t_value = wp.i18n.__("No categories found") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_if_block$9(ctx) {
  let each_blocks = [];
  let each_1_lookup = /* @__PURE__ */ new Map();
  let each_1_anchor;
  let current;
  let each_value = ensure_array_like(
    /*displayedCategories*/
    ctx[5]
  );
  const get_key = (ctx2) => (
    /*category*/
    ctx2[22].id
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context$2(ctx, each_value, i);
    let key = get_key(child_ctx);
    each_1_lookup.set(key, each_blocks[i] = create_each_block$2(key, child_ctx));
  }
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
      if (dirty & /*displayedCategories, onSelectCategory, multiple, closeAndFocusTrigger, ids, value*/
      2099365) {
        each_value = ensure_array_like(
          /*displayedCategories*/
          ctx2[5]
        );
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key, 1, ctx2, each_value, each_1_lookup, each_1_anchor.parentNode, outro_and_destroy_block, create_each_block$2, each_1_anchor, get_each_context$2);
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
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(each_1_anchor);
      }
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d(detaching);
      }
    }
  };
}
function create_default_slot_4$4(ctx) {
  var _a;
  let check;
  let t0;
  let html_tag;
  let raw_value = (
    /*category*/
    ctx[22].title + ""
  );
  let t1;
  let current;
  check = new Check({
    props: {
      class: cn(
        "mr-2 h-4 w-4",
        /*multiple*/
        ctx[2] ? (
          /*value*/
          ((_a = ctx[0]) == null ? void 0 : _a.includes(
            /*category*/
            ctx[22].id.toString()
          )) ? "opacity-100" : "opacity-0"
        ) : (
          /*value*/
          ctx[0][0] === /*category*/
          ctx[22].id.toString() ? "opacity-100" : "opacity-0"
        )
      )
    }
  });
  return {
    c() {
      create_component(check.$$.fragment);
      t0 = space();
      html_tag = new HtmlTag(false);
      t1 = space();
      html_tag.a = t1;
    },
    m(target, anchor) {
      mount_component(check, target, anchor);
      insert(target, t0, anchor);
      html_tag.m(raw_value, target, anchor);
      insert(target, t1, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a2;
      const check_changes = {};
      if (dirty & /*multiple, value, displayedCategories*/
      37)
        check_changes.class = cn(
          "mr-2 h-4 w-4",
          /*multiple*/
          ctx2[2] ? (
            /*value*/
            ((_a2 = ctx2[0]) == null ? void 0 : _a2.includes(
              /*category*/
              ctx2[22].id.toString()
            )) ? "opacity-100" : "opacity-0"
          ) : (
            /*value*/
            ctx2[0][0] === /*category*/
            ctx2[22].id.toString() ? "opacity-100" : "opacity-0"
          )
        );
      check.$set(check_changes);
      if ((!current || dirty & /*displayedCategories*/
      32) && raw_value !== (raw_value = /*category*/
      ctx2[22].title + ""))
        html_tag.p(raw_value);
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
      if (detaching) {
        detach(t0);
        html_tag.d();
        detach(t1);
      }
      destroy_component(check, detaching);
    }
  };
}
function create_each_block$2(key_1, ctx) {
  let first;
  let command_item;
  let current;
  function func2() {
    return (
      /*func*/
      ctx[17](
        /*category*/
        ctx[22],
        /*ids*/
        ctx[21]
      )
    );
  }
  command_item = new Command_item({
    props: {
      value: (
        /*category*/
        ctx[22].id.toString()
      ),
      onSelect: func2,
      $$slots: { default: [create_default_slot_4$4] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(command_item.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(command_item, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const command_item_changes = {};
      if (dirty & /*displayedCategories*/
      32)
        command_item_changes.value = /*category*/
        ctx[22].id.toString();
      if (dirty & /*displayedCategories, multiple, ids*/
      2097188)
        command_item_changes.onSelect = func2;
      if (dirty & /*$$scope, displayedCategories, multiple, value*/
      67108901) {
        command_item_changes.$$scope = { dirty, ctx };
      }
      command_item.$set(command_item_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_item.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_item.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(command_item, detaching);
    }
  };
}
function create_default_slot_3$4(ctx) {
  let if_block_anchor;
  let current;
  let if_block = (
    /*displayedCategories*/
    ctx[5].length > 0 && create_if_block$9(ctx)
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
        /*displayedCategories*/
        ctx2[5].length > 0
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*displayedCategories*/
          32) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$9(ctx2);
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
function create_default_slot_2$6(ctx) {
  let command_input;
  let t0;
  let command_empty;
  let t1;
  let command_group;
  let current;
  command_input = new Command_input({
    props: {
      placeholder: wp.i18n.__("Search categories..."),
      autocomplete: "off"
    }
  });
  command_empty = new Command_empty({
    props: {
      $$slots: { default: [create_default_slot_5$3] },
      $$scope: { ctx }
    }
  });
  command_group = new Command_group({
    props: {
      $$slots: { default: [create_default_slot_3$4] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_input.$$.fragment);
      t0 = space();
      create_component(command_empty.$$.fragment);
      t1 = space();
      create_component(command_group.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_input, target, anchor);
      insert(target, t0, anchor);
      mount_component(command_empty, target, anchor);
      insert(target, t1, anchor);
      mount_component(command_group, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_empty_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        command_empty_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_empty.$set(command_empty_changes);
      const command_group_changes = {};
      if (dirty & /*$$scope, displayedCategories, multiple, ids, value*/
      69206053) {
        command_group_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_group.$set(command_group_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_input.$$.fragment, local);
      transition_in(command_empty.$$.fragment, local);
      transition_in(command_group.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_input.$$.fragment, local);
      transition_out(command_empty.$$.fragment, local);
      transition_out(command_group.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(command_input, detaching);
      destroy_component(command_empty, detaching);
      destroy_component(command_group, detaching);
    }
  };
}
function create_default_slot_1$7(ctx) {
  let command_root;
  let current;
  command_root = new Command({
    props: {
      onKeydown: (
        /*searchCategoriesDebounced*/
        ctx[10]
      ),
      shouldFilter: false,
      $$slots: { default: [create_default_slot_2$6] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(command_root.$$.fragment);
    },
    m(target, anchor) {
      mount_component(command_root, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const command_root_changes = {};
      if (dirty & /*$$scope, displayedCategories, multiple, ids, value*/
      69206053) {
        command_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      command_root.$set(command_root_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(command_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(command_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(command_root, detaching);
    }
  };
}
function create_default_slot$a(ctx) {
  let popover_trigger;
  let t;
  let popover_content;
  let current;
  popover_trigger = new Trigger$1({
    props: {
      asChild: true,
      $$slots: {
        default: [
          create_default_slot_6$3,
          ({ builder }) => ({ 25: builder }),
          ({ builder }) => builder ? 33554432 : 0
        ]
      },
      $$scope: { ctx }
    }
  });
  popover_content = new Popover_content({
    props: {
      class: "w-[300px] p-0",
      $$slots: { default: [create_default_slot_1$7] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(popover_trigger.$$.fragment);
      t = space();
      create_component(popover_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(popover_trigger, target, anchor);
      insert(target, t, anchor);
      mount_component(popover_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const popover_trigger_changes = {};
      if (dirty & /*$$scope, builder, open, selectedValue*/
      100663376) {
        popover_trigger_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_trigger.$set(popover_trigger_changes);
      const popover_content_changes = {};
      if (dirty & /*$$scope, displayedCategories, multiple, ids, value*/
      69206053) {
        popover_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      popover_content.$set(popover_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(popover_trigger.$$.fragment, local);
      transition_in(popover_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(popover_trigger.$$.fragment, local);
      transition_out(popover_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(popover_trigger, detaching);
      destroy_component(popover_content, detaching);
    }
  };
}
function create_fragment$g(ctx) {
  let div;
  let settingslabel;
  let t;
  let popover_root;
  let updating_open;
  let div_class_value;
  let current;
  settingslabel = new Settings_label({
    props: {
      optional: (
        /*$$props*/
        ctx[12].optional
      ),
      label: (
        /*$$props*/
        ctx[12].label
      ),
      description: (
        /*$$props*/
        ctx[12].description
      ),
      hideLabel: (
        /*$$props*/
        ctx[12].hideLabel
      ),
      tooltip: (
        /*$$props*/
        ctx[12].tooltip
      ),
      id: (
        /*id*/
        ctx[3]
      )
    }
  });
  function popover_root_open_binding(value) {
    ctx[18](value);
  }
  let popover_root_props = {
    $$slots: {
      default: [
        create_default_slot$a,
        ({ ids }) => ({ 21: ids }),
        ({ ids }) => ids ? 2097152 : 0
      ]
    },
    $$scope: { ctx }
  };
  if (
    /*open*/
    ctx[4] !== void 0
  ) {
    popover_root_props.open = /*open*/
    ctx[4];
  }
  popover_root = new Root$1({ props: popover_root_props });
  binding_callbacks.push(() => bind(popover_root, "open", popover_root_open_binding));
  return {
    c() {
      div = element("div");
      create_component(settingslabel.$$.fragment);
      t = space();
      create_component(popover_root.$$.fragment);
      attr(div, "class", div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx[1]
      ));
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingslabel, div, null);
      append(div, t);
      mount_component(popover_root, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingslabel_changes = {};
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.optional = /*$$props*/
        ctx2[12].optional;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.label = /*$$props*/
        ctx2[12].label;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.description = /*$$props*/
        ctx2[12].description;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.hideLabel = /*$$props*/
        ctx2[12].hideLabel;
      if (dirty & /*$$props*/
      4096)
        settingslabel_changes.tooltip = /*$$props*/
        ctx2[12].tooltip;
      if (dirty & /*id*/
      8)
        settingslabel_changes.id = /*id*/
        ctx2[3];
      settingslabel.$set(settingslabel_changes);
      const popover_root_changes = {};
      if (dirty & /*$$scope, displayedCategories, multiple, ids, value, open, selectedValue*/
      69206133) {
        popover_root_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_open && dirty & /*open*/
      16) {
        updating_open = true;
        popover_root_changes.open = /*open*/
        ctx2[4];
        add_flush_callback(() => updating_open = false);
      }
      popover_root.$set(popover_root_changes);
      if (!current || dirty & /*className*/
      2 && div_class_value !== (div_class_value = cn(
        "flex flex-col justify-between",
        /*className*/
        ctx2[1]
      ))) {
        attr(div, "class", div_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(settingslabel.$$.fragment, local);
      transition_in(popover_root.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingslabel.$$.fragment, local);
      transition_out(popover_root.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingslabel);
      destroy_component(popover_root);
    }
  };
}
function instance$g($$self, $$props, $$invalidate) {
  let selectedCategories;
  let displayedCategories;
  let selectedValue;
  let $searchCategoriesMutation;
  let $initialCategoriesQuery;
  const service2 = new LeatAdminService();
  let { class: className = void 0 } = $$props;
  let open = false;
  let searchTerm = "";
  let { multiple = true } = $$props;
  let { id } = $$props;
  let { value = [] } = $$props;
  function closeAndFocusTrigger(triggerId) {
    $$invalidate(4, open = false);
    tick().then(() => {
      var _a;
      (_a = document.getElementById(triggerId)) == null ? void 0 : _a.focus();
    });
  }
  const initialCategoriesQuery = createQuery({
    queryKey: [QueryKeys.wcCategories, id, value],
    queryFn: () => service2.getInitialCategories(value),
    enabled: value.length > 0,
    refetchOnWindowFocus: false
  });
  component_subscribe($$self, initialCategoriesQuery, (value2) => $$invalidate(16, $initialCategoriesQuery = value2));
  const searchCategoriesMutation = createMutation({
    mutationKey: [MutationKeys.searchCategories],
    retry: false,
    mutationFn: async (search) => service2.searchCategories(search)
  });
  component_subscribe($$self, searchCategoriesMutation, (value2) => $$invalidate(15, $searchCategoriesMutation = value2));
  function searchCategories(e) {
    $$invalidate(13, searchTerm = e.target.value);
    $searchCategoriesMutation.mutate(searchTerm);
  }
  const searchCategoriesDebounced = debounce(searchCategories, 500);
  function onSelectCategory(categoryId) {
    if (multiple) {
      $$invalidate(0, value = value.includes(categoryId) ? value.filter((id2) => id2 !== categoryId) : [...value, categoryId]);
    } else {
      $$invalidate(0, value = value[0] === categoryId ? [] : [categoryId]);
    }
    const selectedCategory = displayedCategories.find((c) => c.id.toString() === categoryId);
    if (selectedCategory) {
      if (multiple) {
        $$invalidate(14, selectedCategories = value.includes(categoryId) ? [...selectedCategories, selectedCategory] : selectedCategories.filter((c) => c.id.toString() !== categoryId));
      } else {
        $$invalidate(14, selectedCategories = value.length > 0 ? [selectedCategory] : []);
      }
    }
  }
  const func2 = (category, ids) => {
    onSelectCategory(category.id.toString());
    if (!multiple) {
      closeAndFocusTrigger(ids.trigger);
    }
  };
  function popover_root_open_binding(value2) {
    open = value2;
    $$invalidate(4, open);
  }
  $$self.$$set = ($$new_props) => {
    $$invalidate(12, $$props = assign(assign({}, $$props), exclude_internal_props($$new_props)));
    if ("class" in $$new_props)
      $$invalidate(1, className = $$new_props.class);
    if ("multiple" in $$new_props)
      $$invalidate(2, multiple = $$new_props.multiple);
    if ("id" in $$new_props)
      $$invalidate(3, id = $$new_props.id);
    if ("value" in $$new_props)
      $$invalidate(0, value = $$new_props.value);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$initialCategoriesQuery*/
    65536) {
      $$invalidate(14, selectedCategories = $initialCategoriesQuery.data || []);
    }
    if ($$self.$$.dirty & /*searchTerm, $searchCategoriesMutation, selectedCategories*/
    57344) {
      $$invalidate(5, displayedCategories = searchTerm ? $searchCategoriesMutation.data || [] : selectedCategories);
    }
    if ($$self.$$.dirty & /*selectedCategories*/
    16384) {
      $$invalidate(6, selectedValue = selectedCategories.length > 0 ? selectedCategories.map((c) => c.title).join(", ") : wp.i18n.__("Select category(ies)..."));
    }
  };
  $$props = exclude_internal_props($$props);
  return [
    value,
    className,
    multiple,
    id,
    open,
    displayedCategories,
    selectedValue,
    closeAndFocusTrigger,
    initialCategoriesQuery,
    searchCategoriesMutation,
    searchCategoriesDebounced,
    onSelectCategory,
    $$props,
    searchTerm,
    selectedCategories,
    $searchCategoriesMutation,
    $initialCategoriesQuery,
    func2,
    popover_root_open_binding
  ];
}
class Settings_categories_select extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$g, create_fragment$g, safe_not_equal, { class: 1, multiple: 2, id: 3, value: 0 });
  }
}
function create_fragment$f(ctx) {
  let settingscategoryselect;
  let updating_value;
  let current;
  const settingscategoryselect_spread_levels = [
    { multiple: true },
    /*selectedCategories*/
    ctx[0]
  ];
  function settingscategoryselect_value_binding(value) {
    ctx[1](value);
  }
  let settingscategoryselect_props = {};
  for (let i = 0; i < settingscategoryselect_spread_levels.length; i += 1) {
    settingscategoryselect_props = assign(settingscategoryselect_props, settingscategoryselect_spread_levels[i]);
  }
  if (
    /*selectedCategories*/
    ctx[0].value !== void 0
  ) {
    settingscategoryselect_props.value = /*selectedCategories*/
    ctx[0].value;
  }
  settingscategoryselect = new Settings_categories_select({ props: settingscategoryselect_props });
  binding_callbacks.push(() => bind(settingscategoryselect, "value", settingscategoryselect_value_binding));
  return {
    c() {
      create_component(settingscategoryselect.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingscategoryselect, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingscategoryselect_changes = dirty & /*selectedCategories*/
      1 ? get_spread_update(settingscategoryselect_spread_levels, [
        settingscategoryselect_spread_levels[0],
        get_spread_object(
          /*selectedCategories*/
          ctx2[0]
        )
      ]) : {};
      if (!updating_value && dirty & /*selectedCategories*/
      1) {
        updating_value = true;
        settingscategoryselect_changes.value = /*selectedCategories*/
        ctx2[0].value;
        add_flush_callback(() => updating_value = false);
      }
      settingscategoryselect.$set(settingscategoryselect_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingscategoryselect.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingscategoryselect.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingscategoryselect, detaching);
    }
  };
}
function instance$f($$self, $$props, $$invalidate) {
  let { selectedCategories } = $$props;
  function settingscategoryselect_value_binding(value) {
    if ($$self.$$.not_equal(selectedCategories.value, value)) {
      selectedCategories.value = value;
      $$invalidate(0, selectedCategories);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("selectedCategories" in $$props2)
      $$invalidate(0, selectedCategories = $$props2.selectedCategories);
  };
  return [selectedCategories, settingscategoryselect_value_binding];
}
class Spend_rule_category_fields extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$f, create_fragment$f, safe_not_equal, { selectedCategories: 0 });
  }
}
function create_else_block$3(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = "Rule not found";
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block_2$4(ctx) {
  let div6;
  let div1;
  let button0;
  let t0;
  let h1;
  let raw_value = (
    /*$rule*/
    ctx[0].title.value + ""
  );
  let t1;
  let badge;
  let t2;
  let t3;
  let div0;
  let button1;
  let t4;
  let div4;
  let div2;
  let card_root0;
  let t5;
  let div3;
  let card_root1;
  let t6;
  let div5;
  let button2;
  let current;
  button0 = new Button({
    props: {
      variant: "outline",
      size: "icon",
      class: "h-7 w-7",
      $$slots: { default: [create_default_slot_12] },
      $$scope: { ctx }
    }
  });
  button0.$on(
    "click",
    /*click_handler*/
    ctx[9]
  );
  badge = new Badge({
    props: {
      variant: (
        /*$rule*/
        ctx[0].status.value === "publish" ? "default" : "secondary"
      ),
      class: "ml-auto sm:ml-0",
      $$slots: { default: [create_default_slot_11$2] },
      $$scope: { ctx }
    }
  });
  let if_block = (
    /*ruleTypeLabel*/
    ctx[2] && create_if_block_7(ctx)
  );
  button1 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[3].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[3].isPending
      ),
      $$slots: { default: [create_default_slot_9$2] },
      $$scope: { ctx }
    }
  });
  button1.$on(
    "click",
    /*handleSave*/
    ctx[8]
  );
  card_root0 = new Card({
    props: {
      $$slots: { default: [create_default_slot_5$2] },
      $$scope: { ctx }
    }
  });
  card_root1 = new Card({
    props: {
      $$slots: { default: [create_default_slot_1$6] },
      $$scope: { ctx }
    }
  });
  button2 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[3].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[3].isPending
      ),
      $$slots: { default: [create_default_slot$9] },
      $$scope: { ctx }
    }
  });
  button2.$on(
    "click",
    /*handleSave*/
    ctx[8]
  );
  return {
    c() {
      div6 = element("div");
      div1 = element("div");
      create_component(button0.$$.fragment);
      t0 = space();
      h1 = element("h1");
      t1 = space();
      create_component(badge.$$.fragment);
      t2 = space();
      if (if_block)
        if_block.c();
      t3 = space();
      div0 = element("div");
      create_component(button1.$$.fragment);
      t4 = space();
      div4 = element("div");
      div2 = element("div");
      create_component(card_root0.$$.fragment);
      t5 = space();
      div3 = element("div");
      create_component(card_root1.$$.fragment);
      t6 = space();
      div5 = element("div");
      create_component(button2.$$.fragment);
      attr(h1, "class", "flex-1 shrink-0 whitespace-nowrap text-xl font-semibold sm:grow-0");
      attr(div0, "class", "hidden items-center gap-2 md:ml-auto md:flex");
      attr(div1, "class", "flex items-center gap-4");
      attr(div2, "class", "grid auto-rows-max items-start gap-4 lg:col-span-2 lg:gap-8");
      attr(div3, "class", "grid auto-rows-max items-start gap-4 lg:gap-8");
      attr(div4, "class", "grid gap-4 md:grid-cols-[1fr_250px] lg:grid-cols-3 lg:gap-8");
      attr(div5, "class", "flex items-center justify-center gap-2 md:hidden");
      attr(div6, "class", "grid max-w-[59rem] flex-1 auto-rows-max gap-4");
    },
    m(target, anchor) {
      insert(target, div6, anchor);
      append(div6, div1);
      mount_component(button0, div1, null);
      append(div1, t0);
      append(div1, h1);
      h1.innerHTML = raw_value;
      append(div1, t1);
      mount_component(badge, div1, null);
      append(div1, t2);
      if (if_block)
        if_block.m(div1, null);
      append(div1, t3);
      append(div1, div0);
      mount_component(button1, div0, null);
      append(div6, t4);
      append(div6, div4);
      append(div4, div2);
      mount_component(card_root0, div2, null);
      append(div4, t5);
      append(div4, div3);
      mount_component(card_root1, div3, null);
      append(div6, t6);
      append(div6, div5);
      mount_component(button2, div5, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button0_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      if ((!current || dirty & /*$rule*/
      1) && raw_value !== (raw_value = /*$rule*/
      ctx2[0].title.value + ""))
        h1.innerHTML = raw_value;
      const badge_changes = {};
      if (dirty & /*$rule*/
      1)
        badge_changes.variant = /*$rule*/
        ctx2[0].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, $rule*/
      67108865) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
      if (
        /*ruleTypeLabel*/
        ctx2[2]
      ) {
        if (if_block) {
          if_block.p(ctx2, dirty);
          if (dirty & /*ruleTypeLabel*/
          4) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_7(ctx2);
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div1, t3);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
      const button1_changes = {};
      if (dirty & /*$mutate*/
      8)
        button1_changes.loading = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$mutate*/
      8)
        button1_changes.disabled = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$$scope*/
      67108864) {
        button1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button1.$set(button1_changes);
      const card_root0_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108865) {
        card_root0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root0.$set(card_root0_changes);
      const card_root1_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108865) {
        card_root1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root1.$set(card_root1_changes);
      const button2_changes = {};
      if (dirty & /*$mutate*/
      8)
        button2_changes.loading = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$mutate*/
      8)
        button2_changes.disabled = /*$mutate*/
        ctx2[3].isPending;
      if (dirty & /*$$scope*/
      67108864) {
        button2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button2.$set(button2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(button0.$$.fragment, local);
      transition_in(badge.$$.fragment, local);
      transition_in(if_block);
      transition_in(button1.$$.fragment, local);
      transition_in(card_root0.$$.fragment, local);
      transition_in(card_root1.$$.fragment, local);
      transition_in(button2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button0.$$.fragment, local);
      transition_out(badge.$$.fragment, local);
      transition_out(if_block);
      transition_out(button1.$$.fragment, local);
      transition_out(card_root0.$$.fragment, local);
      transition_out(card_root1.$$.fragment, local);
      transition_out(button2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div6);
      }
      destroy_component(button0);
      destroy_component(badge);
      if (if_block)
        if_block.d();
      destroy_component(button1);
      destroy_component(card_root0);
      destroy_component(card_root1);
      destroy_component(button2);
    }
  };
}
function create_if_block_1$4(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[1].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      2 && t1_value !== (t1_value = /*$query*/
      ctx2[1].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block$8(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = "Loading...";
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_12(ctx) {
  let chevronleft;
  let t0;
  let span;
  let current;
  chevronleft = new ChevronLeft({ props: { class: "h-4 w-4" } });
  return {
    c() {
      create_component(chevronleft.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = "Back";
      attr(span, "class", "sr-only");
    },
    m(target, anchor) {
      mount_component(chevronleft, target, anchor);
      insert(target, t0, anchor);
      insert(target, span, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(chevronleft.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronleft.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
      }
      destroy_component(chevronleft, detaching);
    }
  };
}
function create_default_slot_11$2(ctx) {
  let t_value = getStatusText(
    /*$rule*/
    ctx[0].status.value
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
      if (dirty & /*$rule*/
      1 && t_value !== (t_value = getStatusText(
        /*$rule*/
        ctx2[0].status.value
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
function create_if_block_7(ctx) {
  let badge;
  let current;
  badge = new Badge({
    props: {
      variant: "outline",
      class: "ml-auto sm:ml-0",
      $$slots: { default: [create_default_slot_10$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(badge.$$.fragment);
    },
    m(target, anchor) {
      mount_component(badge, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const badge_changes = {};
      if (dirty & /*$$scope, ruleTypeLabel*/
      67108868) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(badge.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(badge.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(badge, detaching);
    }
  };
}
function create_default_slot_10$2(ctx) {
  let t;
  return {
    c() {
      t = text(
        /*ruleTypeLabel*/
        ctx[2]
      );
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p(ctx2, dirty) {
      if (dirty & /*ruleTypeLabel*/
      4)
        set_data(
          t,
          /*ruleTypeLabel*/
          ctx2[2]
        );
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_9$2(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_8$2(ctx) {
  let t_value = wp.i18n.__("General", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_7$2(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_8$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_if_block_6(ctx) {
  let spendruleproductorderdiscountfields;
  let updating_discountType;
  let updating_discountValue;
  let current;
  function spendruleproductorderdiscountfields_discountType_binding(value) {
    ctx[17](value);
  }
  function spendruleproductorderdiscountfields_discountValue_binding(value) {
    ctx[18](value);
  }
  let spendruleproductorderdiscountfields_props = {};
  if (
    /*$rule*/
    ctx[0].discountType !== void 0
  ) {
    spendruleproductorderdiscountfields_props.discountType = /*$rule*/
    ctx[0].discountType;
  }
  if (
    /*$rule*/
    ctx[0].discountValue !== void 0
  ) {
    spendruleproductorderdiscountfields_props.discountValue = /*$rule*/
    ctx[0].discountValue;
  }
  spendruleproductorderdiscountfields = new Spend_rule_product_order_discount_fields({
    props: spendruleproductorderdiscountfields_props
  });
  binding_callbacks.push(() => bind(spendruleproductorderdiscountfields, "discountType", spendruleproductorderdiscountfields_discountType_binding));
  binding_callbacks.push(() => bind(spendruleproductorderdiscountfields, "discountValue", spendruleproductorderdiscountfields_discountValue_binding));
  return {
    c() {
      create_component(spendruleproductorderdiscountfields.$$.fragment);
    },
    m(target, anchor) {
      mount_component(spendruleproductorderdiscountfields, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const spendruleproductorderdiscountfields_changes = {};
      if (!updating_discountType && dirty & /*$rule*/
      1) {
        updating_discountType = true;
        spendruleproductorderdiscountfields_changes.discountType = /*$rule*/
        ctx2[0].discountType;
        add_flush_callback(() => updating_discountType = false);
      }
      if (!updating_discountValue && dirty & /*$rule*/
      1) {
        updating_discountValue = true;
        spendruleproductorderdiscountfields_changes.discountValue = /*$rule*/
        ctx2[0].discountValue;
        add_flush_callback(() => updating_discountValue = false);
      }
      spendruleproductorderdiscountfields.$set(spendruleproductorderdiscountfields_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(spendruleproductorderdiscountfields.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(spendruleproductorderdiscountfields.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(spendruleproductorderdiscountfields, detaching);
    }
  };
}
function create_if_block_5(ctx) {
  let settingsinput;
  let updating_value;
  let current;
  const settingsinput_spread_levels = [
    /*$rule*/
    ctx[0].minimumPurchaseAmount,
    { type: "number" },
    { attributes: { min: 0 } }
  ];
  function settingsinput_value_binding(value) {
    ctx[19](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].minimumPurchaseAmount.value !== void 0
  ) {
    settingsinput_props.value = /*$rule*/
    ctx[0].minimumPurchaseAmount.value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  return {
    c() {
      create_component(settingsinput.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingsinput, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsinput_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[0].minimumPurchaseAmount
        ),
        settingsinput_spread_levels[1],
        settingsinput_spread_levels[2]
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*$rule*/
        ctx2[0].minimumPurchaseAmount.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingsinput, detaching);
    }
  };
}
function create_if_block_4$1(ctx) {
  let spendrulefreeproductfields;
  let current;
  spendrulefreeproductfields = new Spend_rule_free_product_fields({
    props: {
      selectedProducts: (
        /*$rule*/
        ctx[0].selectedProducts
      )
    }
  });
  return {
    c() {
      create_component(spendrulefreeproductfields.$$.fragment);
    },
    m(target, anchor) {
      mount_component(spendrulefreeproductfields, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const spendrulefreeproductfields_changes = {};
      if (dirty & /*$rule*/
      1)
        spendrulefreeproductfields_changes.selectedProducts = /*$rule*/
        ctx2[0].selectedProducts;
      spendrulefreeproductfields.$set(spendrulefreeproductfields_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(spendrulefreeproductfields.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(spendrulefreeproductfields.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(spendrulefreeproductfields, detaching);
    }
  };
}
function create_if_block_3$1(ctx) {
  let spendrulecategoryfields;
  let t;
  let settingsinput;
  let updating_value;
  let current;
  spendrulecategoryfields = new Spend_rule_category_fields({
    props: {
      selectedCategories: (
        /*$rule*/
        ctx[0].selectedCategories
      )
    }
  });
  const settingsinput_spread_levels = [
    /*$rule*/
    ctx[0].limitUsageToXItems,
    { type: "number" },
    { attributes: { min: 0 } }
  ];
  function settingsinput_value_binding_1(value) {
    ctx[20](value);
  }
  let settingsinput_props = {};
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].limitUsageToXItems.value !== void 0
  ) {
    settingsinput_props.value = /*$rule*/
    ctx[0].limitUsageToXItems.value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding_1));
  return {
    c() {
      create_component(spendrulecategoryfields.$$.fragment);
      t = space();
      create_component(settingsinput.$$.fragment);
    },
    m(target, anchor) {
      mount_component(spendrulecategoryfields, target, anchor);
      insert(target, t, anchor);
      mount_component(settingsinput, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const spendrulecategoryfields_changes = {};
      if (dirty & /*$rule*/
      1)
        spendrulecategoryfields_changes.selectedCategories = /*$rule*/
        ctx2[0].selectedCategories;
      spendrulecategoryfields.$set(spendrulecategoryfields_changes);
      const settingsinput_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[0].limitUsageToXItems
        ),
        settingsinput_spread_levels[1],
        settingsinput_spread_levels[2]
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsinput_changes.value = /*$rule*/
        ctx2[0].limitUsageToXItems.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(spendrulecategoryfields.$$.fragment, local);
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(spendrulecategoryfields.$$.fragment, local);
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(spendrulecategoryfields, detaching);
      destroy_component(settingsinput, detaching);
    }
  };
}
function create_default_slot_6$2(ctx) {
  var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l, _m, _n, _o, _p, _q, _r, _s, _t;
  let div;
  let settingsselect;
  let updating_value;
  let t0;
  let settingsinput0;
  let updating_value_1;
  let t1;
  let settingstranslateableinput0;
  let updating_value_2;
  let t2;
  let settingstranslateableinput1;
  let updating_value_3;
  let t3;
  let settingstranslateableinput2;
  let updating_value_4;
  let t4;
  let settingstranslateableinput3;
  let updating_value_5;
  let t5;
  let settingsinput1;
  let updating_value_6;
  let t6;
  let t7;
  let t8;
  let t9;
  let current;
  const settingsselect_spread_levels = [
    /*$rule*/
    ctx[0].type,
    {
      items: Object.entries(
        /*$rule*/
        ctx[0].type.options
      ).map(func$4)
    }
  ];
  function settingsselect_value_binding(value) {
    ctx[10](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].type.value !== void 0
  ) {
    settingsselect_props.value = /*$rule*/
    ctx[0].type.value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  const settingsinput0_spread_levels = [
    /*$rule*/
    ctx[0].title,
    { readonly: true }
  ];
  function settingsinput0_value_binding(value) {
    ctx[11](value);
  }
  let settingsinput0_props = {};
  for (let i = 0; i < settingsinput0_spread_levels.length; i += 1) {
    settingsinput0_props = assign(settingsinput0_props, settingsinput0_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].title.value !== void 0
  ) {
    settingsinput0_props.value = /*$rule*/
    ctx[0].title.value;
  }
  settingsinput0 = new Settings_input({ props: settingsinput0_props });
  binding_callbacks.push(() => bind(settingsinput0, "value", settingsinput0_value_binding));
  const settingstranslateableinput0_spread_levels = [
    /*$rule*/
    ctx[0].label
  ];
  function settingstranslateableinput0_value_binding(value) {
    ctx[12](value);
  }
  let settingstranslateableinput0_props = {};
  for (let i = 0; i < settingstranslateableinput0_spread_levels.length; i += 1) {
    settingstranslateableinput0_props = assign(settingstranslateableinput0_props, settingstranslateableinput0_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].label.value !== void 0
  ) {
    settingstranslateableinput0_props.value = /*$rule*/
    ctx[0].label.value;
  }
  settingstranslateableinput0 = new Settings_translateable_input({ props: settingstranslateableinput0_props });
  binding_callbacks.push(() => bind(settingstranslateableinput0, "value", settingstranslateableinput0_value_binding));
  const settingstranslateableinput1_spread_levels = [
    /*$rule*/
    ctx[0].description
  ];
  function settingstranslateableinput1_value_binding(value) {
    ctx[13](value);
  }
  let settingstranslateableinput1_props = {};
  for (let i = 0; i < settingstranslateableinput1_spread_levels.length; i += 1) {
    settingstranslateableinput1_props = assign(settingstranslateableinput1_props, settingstranslateableinput1_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].description.value !== void 0
  ) {
    settingstranslateableinput1_props.value = /*$rule*/
    ctx[0].description.value;
  }
  settingstranslateableinput1 = new Settings_translateable_input({ props: settingstranslateableinput1_props });
  binding_callbacks.push(() => bind(settingstranslateableinput1, "value", settingstranslateableinput1_value_binding));
  const settingstranslateableinput2_spread_levels = [
    /*$rule*/
    ctx[0].instructions
  ];
  function settingstranslateableinput2_value_binding(value) {
    ctx[14](value);
  }
  let settingstranslateableinput2_props = {};
  for (let i = 0; i < settingstranslateableinput2_spread_levels.length; i += 1) {
    settingstranslateableinput2_props = assign(settingstranslateableinput2_props, settingstranslateableinput2_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].instructions.value !== void 0
  ) {
    settingstranslateableinput2_props.value = /*$rule*/
    ctx[0].instructions.value;
  }
  settingstranslateableinput2 = new Settings_translateable_input({ props: settingstranslateableinput2_props });
  binding_callbacks.push(() => bind(settingstranslateableinput2, "value", settingstranslateableinput2_value_binding));
  const settingstranslateableinput3_spread_levels = [
    /*$rule*/
    ctx[0].fulfillment
  ];
  function settingstranslateableinput3_value_binding(value) {
    ctx[15](value);
  }
  let settingstranslateableinput3_props = {};
  for (let i = 0; i < settingstranslateableinput3_spread_levels.length; i += 1) {
    settingstranslateableinput3_props = assign(settingstranslateableinput3_props, settingstranslateableinput3_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].fulfillment.value !== void 0
  ) {
    settingstranslateableinput3_props.value = /*$rule*/
    ctx[0].fulfillment.value;
  }
  settingstranslateableinput3 = new Settings_translateable_input({ props: settingstranslateableinput3_props });
  binding_callbacks.push(() => bind(settingstranslateableinput3, "value", settingstranslateableinput3_value_binding));
  const settingsinput1_spread_levels = [
    /*$rule*/
    ctx[0].creditCost,
    { readonly: true }
  ];
  function settingsinput1_value_binding(value) {
    ctx[16](value);
  }
  let settingsinput1_props = {};
  for (let i = 0; i < settingsinput1_spread_levels.length; i += 1) {
    settingsinput1_props = assign(settingsinput1_props, settingsinput1_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].creditCost.value !== void 0
  ) {
    settingsinput1_props.value = /*$rule*/
    ctx[0].creditCost.value;
  }
  settingsinput1 = new Settings_input({ props: settingsinput1_props });
  binding_callbacks.push(() => bind(settingsinput1, "value", settingsinput1_value_binding));
  let if_block0 = (
    /*$rule*/
    (((_b = (_a = ctx[0]) == null ? void 0 : _a.type) == null ? void 0 : _b.value) === "ORDER_DISCOUNT" || /*$rule*/
    ((_d = (_c = ctx[0]) == null ? void 0 : _c.type) == null ? void 0 : _d.value) === "FREE_PRODUCT" || /*$rule*/
    ((_f = (_e = ctx[0]) == null ? void 0 : _e.type) == null ? void 0 : _f.value) === "CATEGORY") && /*$rule*/
    ((_g = ctx[0]) == null ? void 0 : _g.discountType) && /*$rule*/
    ((_h = ctx[0]) == null ? void 0 : _h.discountValue) && create_if_block_6(ctx)
  );
  let if_block1 = (
    /*$rule*/
    (((_j = (_i = ctx[0]) == null ? void 0 : _i.type) == null ? void 0 : _j.value) === "ORDER_DISCOUNT" || /*$rule*/
    ((_l = (_k = ctx[0]) == null ? void 0 : _k.type) == null ? void 0 : _l.value) === "FREE_SHIPPING") && /*$rule*/
    ctx[0].minimumPurchaseAmount && create_if_block_5(ctx)
  );
  let if_block2 = (
    /*$rule*/
    ((_n = (_m = ctx[0]) == null ? void 0 : _m.type) == null ? void 0 : _n.value) === "FREE_PRODUCT" && /*$rule*/
    ((_p = (_o = ctx[0]) == null ? void 0 : _o.selectedProducts) == null ? void 0 : _p.value) && create_if_block_4$1(ctx)
  );
  let if_block3 = (
    /*$rule*/
    ((_r = (_q = ctx[0]) == null ? void 0 : _q.type) == null ? void 0 : _r.value) === "CATEGORY" && /*$rule*/
    ((_t = (_s = ctx[0]) == null ? void 0 : _s.selectedCategories) == null ? void 0 : _t.value) && create_if_block_3$1(ctx)
  );
  return {
    c() {
      div = element("div");
      create_component(settingsselect.$$.fragment);
      t0 = space();
      create_component(settingsinput0.$$.fragment);
      t1 = space();
      create_component(settingstranslateableinput0.$$.fragment);
      t2 = space();
      create_component(settingstranslateableinput1.$$.fragment);
      t3 = space();
      create_component(settingstranslateableinput2.$$.fragment);
      t4 = space();
      create_component(settingstranslateableinput3.$$.fragment);
      t5 = space();
      create_component(settingsinput1.$$.fragment);
      t6 = space();
      if (if_block0)
        if_block0.c();
      t7 = space();
      if (if_block1)
        if_block1.c();
      t8 = space();
      if (if_block2)
        if_block2.c();
      t9 = space();
      if (if_block3)
        if_block3.c();
      attr(div, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect, div, null);
      append(div, t0);
      mount_component(settingsinput0, div, null);
      append(div, t1);
      mount_component(settingstranslateableinput0, div, null);
      append(div, t2);
      mount_component(settingstranslateableinput1, div, null);
      append(div, t3);
      mount_component(settingstranslateableinput2, div, null);
      append(div, t4);
      mount_component(settingstranslateableinput3, div, null);
      append(div, t5);
      mount_component(settingsinput1, div, null);
      append(div, t6);
      if (if_block0)
        if_block0.m(div, null);
      append(div, t7);
      if (if_block1)
        if_block1.m(div, null);
      append(div, t8);
      if (if_block2)
        if_block2.m(div, null);
      append(div, t9);
      if (if_block3)
        if_block3.m(div, null);
      current = true;
    },
    p(ctx2, dirty) {
      var _a2, _b2, _c2, _d2, _e2, _f2, _g2, _h2, _i2, _j2, _k2, _l2, _m2, _n2, _o2, _p2, _q2, _r2, _s2, _t2;
      const settingsselect_changes = dirty & /*$rule, Object*/
      1 ? get_spread_update(settingsselect_spread_levels, [
        dirty & /*$rule*/
        1 && get_spread_object(
          /*$rule*/
          ctx2[0].type
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[0].type.options
          ).map(func$4)
        }
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsselect_changes.value = /*$rule*/
        ctx2[0].type.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
      const settingsinput0_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput0_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[0].title
        ),
        settingsinput0_spread_levels[1]
      ]) : {};
      if (!updating_value_1 && dirty & /*$rule*/
      1) {
        updating_value_1 = true;
        settingsinput0_changes.value = /*$rule*/
        ctx2[0].title.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingsinput0.$set(settingsinput0_changes);
      const settingstranslateableinput0_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingstranslateableinput0_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].label
      )]) : {};
      if (!updating_value_2 && dirty & /*$rule*/
      1) {
        updating_value_2 = true;
        settingstranslateableinput0_changes.value = /*$rule*/
        ctx2[0].label.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingstranslateableinput0.$set(settingstranslateableinput0_changes);
      const settingstranslateableinput1_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingstranslateableinput1_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].description
      )]) : {};
      if (!updating_value_3 && dirty & /*$rule*/
      1) {
        updating_value_3 = true;
        settingstranslateableinput1_changes.value = /*$rule*/
        ctx2[0].description.value;
        add_flush_callback(() => updating_value_3 = false);
      }
      settingstranslateableinput1.$set(settingstranslateableinput1_changes);
      const settingstranslateableinput2_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingstranslateableinput2_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].instructions
      )]) : {};
      if (!updating_value_4 && dirty & /*$rule*/
      1) {
        updating_value_4 = true;
        settingstranslateableinput2_changes.value = /*$rule*/
        ctx2[0].instructions.value;
        add_flush_callback(() => updating_value_4 = false);
      }
      settingstranslateableinput2.$set(settingstranslateableinput2_changes);
      const settingstranslateableinput3_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingstranslateableinput3_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[0].fulfillment
      )]) : {};
      if (!updating_value_5 && dirty & /*$rule*/
      1) {
        updating_value_5 = true;
        settingstranslateableinput3_changes.value = /*$rule*/
        ctx2[0].fulfillment.value;
        add_flush_callback(() => updating_value_5 = false);
      }
      settingstranslateableinput3.$set(settingstranslateableinput3_changes);
      const settingsinput1_changes = dirty & /*$rule*/
      1 ? get_spread_update(settingsinput1_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[0].creditCost
        ),
        settingsinput1_spread_levels[1]
      ]) : {};
      if (!updating_value_6 && dirty & /*$rule*/
      1) {
        updating_value_6 = true;
        settingsinput1_changes.value = /*$rule*/
        ctx2[0].creditCost.value;
        add_flush_callback(() => updating_value_6 = false);
      }
      settingsinput1.$set(settingsinput1_changes);
      if (
        /*$rule*/
        (((_b2 = (_a2 = ctx2[0]) == null ? void 0 : _a2.type) == null ? void 0 : _b2.value) === "ORDER_DISCOUNT" || /*$rule*/
        ((_d2 = (_c2 = ctx2[0]) == null ? void 0 : _c2.type) == null ? void 0 : _d2.value) === "FREE_PRODUCT" || /*$rule*/
        ((_f2 = (_e2 = ctx2[0]) == null ? void 0 : _e2.type) == null ? void 0 : _f2.value) === "CATEGORY") && /*$rule*/
        ((_g2 = ctx2[0]) == null ? void 0 : _g2.discountType) && /*$rule*/
        ((_h2 = ctx2[0]) == null ? void 0 : _h2.discountValue)
      ) {
        if (if_block0) {
          if_block0.p(ctx2, dirty);
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block0, 1);
          }
        } else {
          if_block0 = create_if_block_6(ctx2);
          if_block0.c();
          transition_in(if_block0, 1);
          if_block0.m(div, t7);
        }
      } else if (if_block0) {
        group_outros();
        transition_out(if_block0, 1, 1, () => {
          if_block0 = null;
        });
        check_outros();
      }
      if (
        /*$rule*/
        (((_j2 = (_i2 = ctx2[0]) == null ? void 0 : _i2.type) == null ? void 0 : _j2.value) === "ORDER_DISCOUNT" || /*$rule*/
        ((_l2 = (_k2 = ctx2[0]) == null ? void 0 : _k2.type) == null ? void 0 : _l2.value) === "FREE_SHIPPING") && /*$rule*/
        ctx2[0].minimumPurchaseAmount
      ) {
        if (if_block1) {
          if_block1.p(ctx2, dirty);
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block1, 1);
          }
        } else {
          if_block1 = create_if_block_5(ctx2);
          if_block1.c();
          transition_in(if_block1, 1);
          if_block1.m(div, t8);
        }
      } else if (if_block1) {
        group_outros();
        transition_out(if_block1, 1, 1, () => {
          if_block1 = null;
        });
        check_outros();
      }
      if (
        /*$rule*/
        ((_n2 = (_m2 = ctx2[0]) == null ? void 0 : _m2.type) == null ? void 0 : _n2.value) === "FREE_PRODUCT" && /*$rule*/
        ((_p2 = (_o2 = ctx2[0]) == null ? void 0 : _o2.selectedProducts) == null ? void 0 : _p2.value)
      ) {
        if (if_block2) {
          if_block2.p(ctx2, dirty);
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block2, 1);
          }
        } else {
          if_block2 = create_if_block_4$1(ctx2);
          if_block2.c();
          transition_in(if_block2, 1);
          if_block2.m(div, t9);
        }
      } else if (if_block2) {
        group_outros();
        transition_out(if_block2, 1, 1, () => {
          if_block2 = null;
        });
        check_outros();
      }
      if (
        /*$rule*/
        ((_r2 = (_q2 = ctx2[0]) == null ? void 0 : _q2.type) == null ? void 0 : _r2.value) === "CATEGORY" && /*$rule*/
        ((_t2 = (_s2 = ctx2[0]) == null ? void 0 : _s2.selectedCategories) == null ? void 0 : _t2.value)
      ) {
        if (if_block3) {
          if_block3.p(ctx2, dirty);
          if (dirty & /*$rule*/
          1) {
            transition_in(if_block3, 1);
          }
        } else {
          if_block3 = create_if_block_3$1(ctx2);
          if_block3.c();
          transition_in(if_block3, 1);
          if_block3.m(div, null);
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
      transition_in(settingsselect.$$.fragment, local);
      transition_in(settingsinput0.$$.fragment, local);
      transition_in(settingstranslateableinput0.$$.fragment, local);
      transition_in(settingstranslateableinput1.$$.fragment, local);
      transition_in(settingstranslateableinput2.$$.fragment, local);
      transition_in(settingstranslateableinput3.$$.fragment, local);
      transition_in(settingsinput1.$$.fragment, local);
      transition_in(if_block0);
      transition_in(if_block1);
      transition_in(if_block2);
      transition_in(if_block3);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      transition_out(settingsinput0.$$.fragment, local);
      transition_out(settingstranslateableinput0.$$.fragment, local);
      transition_out(settingstranslateableinput1.$$.fragment, local);
      transition_out(settingstranslateableinput2.$$.fragment, local);
      transition_out(settingstranslateableinput3.$$.fragment, local);
      transition_out(settingsinput1.$$.fragment, local);
      transition_out(if_block0);
      transition_out(if_block1);
      transition_out(if_block2);
      transition_out(if_block3);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect);
      destroy_component(settingsinput0);
      destroy_component(settingstranslateableinput0);
      destroy_component(settingstranslateableinput1);
      destroy_component(settingstranslateableinput2);
      destroy_component(settingstranslateableinput3);
      destroy_component(settingsinput1);
      if (if_block0)
        if_block0.d();
      if (if_block1)
        if_block1.d();
      if (if_block2)
        if_block2.d();
      if (if_block3)
        if_block3.d();
    }
  };
}
function create_default_slot_5$2(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_7$2] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_6$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108865) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_4$3(ctx) {
  let t_value = wp.i18n.__("Details", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_3$3(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_4$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_2$5(ctx) {
  let div;
  let settingsselect0;
  let updating_value;
  let t;
  let settingsselect1;
  let updating_value_1;
  let current;
  const settingsselect0_spread_levels = [
    /*$rule*/
    ctx[0].status,
    {
      items: Object.entries(
        /*$rule*/
        ctx[0].status.options
      ).map(func_1)
    }
  ];
  function settingsselect0_value_binding(value) {
    ctx[21](value);
  }
  let settingsselect0_props = {};
  for (let i = 0; i < settingsselect0_spread_levels.length; i += 1) {
    settingsselect0_props = assign(settingsselect0_props, settingsselect0_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].status.value !== void 0
  ) {
    settingsselect0_props.value = /*$rule*/
    ctx[0].status.value;
  }
  settingsselect0 = new Settings_select({ props: settingsselect0_props });
  binding_callbacks.push(() => bind(settingsselect0, "value", settingsselect0_value_binding));
  const settingsselect1_spread_levels = [
    { hidden: true },
    /*$rule*/
    ctx[0].type,
    {
      items: Object.entries(
        /*$rule*/
        ctx[0].type.options
      ).map(func_2)
    }
  ];
  function settingsselect1_value_binding(value) {
    ctx[22](value);
  }
  let settingsselect1_props = {};
  for (let i = 0; i < settingsselect1_spread_levels.length; i += 1) {
    settingsselect1_props = assign(settingsselect1_props, settingsselect1_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[0].type.value !== void 0
  ) {
    settingsselect1_props.value = /*$rule*/
    ctx[0].type.value;
  }
  settingsselect1 = new Settings_select({ props: settingsselect1_props });
  binding_callbacks.push(() => bind(settingsselect1, "value", settingsselect1_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsselect0.$$.fragment);
      t = space();
      create_component(settingsselect1.$$.fragment);
      attr(div, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect0, div, null);
      append(div, t);
      mount_component(settingsselect1, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsselect0_changes = dirty & /*$rule, Object*/
      1 ? get_spread_update(settingsselect0_spread_levels, [
        dirty & /*$rule*/
        1 && get_spread_object(
          /*$rule*/
          ctx2[0].status
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[0].status.options
          ).map(func_1)
        }
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      1) {
        updating_value = true;
        settingsselect0_changes.value = /*$rule*/
        ctx2[0].status.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect0.$set(settingsselect0_changes);
      const settingsselect1_changes = dirty & /*$rule, Object*/
      1 ? get_spread_update(settingsselect1_spread_levels, [
        settingsselect1_spread_levels[0],
        dirty & /*$rule*/
        1 && get_spread_object(
          /*$rule*/
          ctx2[0].type
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[0].type.options
          ).map(func_2)
        }
      ]) : {};
      if (!updating_value_1 && dirty & /*$rule*/
      1) {
        updating_value_1 = true;
        settingsselect1_changes.value = /*$rule*/
        ctx2[0].type.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingsselect1.$set(settingsselect1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect0.$$.fragment, local);
      transition_in(settingsselect1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect0.$$.fragment, local);
      transition_out(settingsselect1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect0);
      destroy_component(settingsselect1);
    }
  };
}
function create_default_slot_1$6(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_3$3] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_2$5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108865) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot$9(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$e(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$8, create_if_block_1$4, create_if_block_2$4, create_else_block$3];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[1].isLoading
    )
      return 0;
    if (
      /*$query*/
      ctx2[1].isError
    )
      return 1;
    if (
      /*$query*/
      ctx2[1].isSuccess && /*$rule*/
      ctx2[0]
    )
      return 2;
    return 3;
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
    p(ctx2, [dirty]) {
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
const func$4 = ([value, { label: name }]) => {
  return { value, name };
};
const func_1 = ([value, { label: name }]) => {
  return { value, name };
};
const func_2 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$e($$self, $$props, $$invalidate) {
  let ruleTypeLabel;
  let $rule;
  let $query;
  let $mutate;
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const params = useParams();
  const client = useQueryClient();
  const query = createQuery(derived(params, ($params) => ({
    queryKey: [QueryKeys.spendRuleById, $params.id],
    retry: false,
    queryFn: async () => {
      const data = await service2.getSpendRuleById({ id: $params.id.toString() });
      if (!(data == null ? void 0 : data.length)) {
        return null;
      }
      return data[0];
    },
    refetchOnWindowFocus: true,
    enabled: !!$params.id
  })));
  component_subscribe($$self, query, (value) => $$invalidate(1, $query = value));
  const mutate = createMutation(upsertSpendRuleMutationConfig(client, {}, {
    onSuccessCb: () => client.refetchQueries({ queryKey: [QueryKeys.spendRules] })
  }));
  component_subscribe($$self, mutate, (value) => $$invalidate(3, $mutate = value));
  const rule = writable(null);
  component_subscribe($$self, rule, (value) => $$invalidate(0, $rule = value));
  function handleSave() {
    var _a, _b, _c, _d, _e, _f, _g, _h, _i, _j, _k, _l;
    if (!$rule) {
      return;
    }
    $mutate.mutate({
      id: $rule.id,
      type: $rule.type.value,
      title: ((_a = $rule.title) == null ? void 0 : _a.value) ?? wp.i18n.__("New rule", "leat-crm"),
      label: $rule.label.value,
      status: $rule.status.value,
      startsAt: (_b = $rule == null ? void 0 : $rule.startsAt) == null ? void 0 : _b.value,
      expiresAt: (_c = $rule == null ? void 0 : $rule.expiresAt) == null ? void 0 : _c.value,
      instructions: (_d = $rule == null ? void 0 : $rule.instructions) == null ? void 0 : _d.value,
      selectedProducts: (_e = $rule == null ? void 0 : $rule.selectedProducts) == null ? void 0 : _e.value,
      selectedCategories: (_f = $rule == null ? void 0 : $rule.selectedCategories) == null ? void 0 : _f.value,
      description: (_g = $rule == null ? void 0 : $rule.description) == null ? void 0 : _g.value,
      fulfillment: (_h = $rule == null ? void 0 : $rule.fulfillment) == null ? void 0 : _h.value,
      discountValue: (_i = $rule == null ? void 0 : $rule.discountValue) == null ? void 0 : _i.value,
      discountType: (_j = $rule == null ? void 0 : $rule.discountType) == null ? void 0 : _j.value,
      minimumPurchaseAmount: (_k = $rule == null ? void 0 : $rule.minimumPurchaseAmount) == null ? void 0 : _k.value,
      limitUsageToXItems: (_l = $rule == null ? void 0 : $rule.limitUsageToXItems) == null ? void 0 : _l.value
    });
  }
  const click_handler2 = () => navigate("/loyalty-program");
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal($rule.type.value, value)) {
      $rule.type.value = value;
      rule.set($rule);
    }
  }
  function settingsinput0_value_binding(value) {
    if ($$self.$$.not_equal($rule.title.value, value)) {
      $rule.title.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput0_value_binding(value) {
    if ($$self.$$.not_equal($rule.label.value, value)) {
      $rule.label.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput1_value_binding(value) {
    if ($$self.$$.not_equal($rule.description.value, value)) {
      $rule.description.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput2_value_binding(value) {
    if ($$self.$$.not_equal($rule.instructions.value, value)) {
      $rule.instructions.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput3_value_binding(value) {
    if ($$self.$$.not_equal($rule.fulfillment.value, value)) {
      $rule.fulfillment.value = value;
      rule.set($rule);
    }
  }
  function settingsinput1_value_binding(value) {
    if ($$self.$$.not_equal($rule.creditCost.value, value)) {
      $rule.creditCost.value = value;
      rule.set($rule);
    }
  }
  function spendruleproductorderdiscountfields_discountType_binding(value) {
    if ($$self.$$.not_equal($rule.discountType, value)) {
      $rule.discountType = value;
      rule.set($rule);
    }
  }
  function spendruleproductorderdiscountfields_discountValue_binding(value) {
    if ($$self.$$.not_equal($rule.discountValue, value)) {
      $rule.discountValue = value;
      rule.set($rule);
    }
  }
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal($rule.minimumPurchaseAmount.value, value)) {
      $rule.minimumPurchaseAmount.value = value;
      rule.set($rule);
    }
  }
  function settingsinput_value_binding_1(value) {
    if ($$self.$$.not_equal($rule.limitUsageToXItems.value, value)) {
      $rule.limitUsageToXItems.value = value;
      rule.set($rule);
    }
  }
  function settingsselect0_value_binding(value) {
    if ($$self.$$.not_equal($rule.status.value, value)) {
      $rule.status.value = value;
      rule.set($rule);
    }
  }
  function settingsselect1_value_binding(value) {
    if ($$self.$$.not_equal($rule.type.value, value)) {
      $rule.type.value = value;
      rule.set($rule);
    }
  }
  $$self.$$.update = () => {
    var _a, _b, _c;
    if ($$self.$$.dirty & /*$query*/
    2) {
      if ($query.data && $query.isSuccess) {
        rule.set($query.data);
      }
    }
    if ($$self.$$.dirty & /*$rule*/
    1) {
      $$invalidate(2, ruleTypeLabel = ((_c = (_b = $rule == null ? void 0 : $rule.type) == null ? void 0 : _b.options[(_a = $rule == null ? void 0 : $rule.type) == null ? void 0 : _a.value]) == null ? void 0 : _c.label) ?? "");
    }
  };
  return [
    $rule,
    $query,
    ruleTypeLabel,
    $mutate,
    navigate,
    query,
    mutate,
    rule,
    handleSave,
    click_handler2,
    settingsselect_value_binding,
    settingsinput0_value_binding,
    settingstranslateableinput0_value_binding,
    settingstranslateableinput1_value_binding,
    settingstranslateableinput2_value_binding,
    settingstranslateableinput3_value_binding,
    settingsinput1_value_binding,
    spendruleproductorderdiscountfields_discountType_binding,
    spendruleproductorderdiscountfields_discountValue_binding,
    settingsinput_value_binding,
    settingsinput_value_binding_1,
    settingsselect0_value_binding,
    settingsselect1_value_binding
  ];
}
class Page_spend_rules_id extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$e, create_fragment$e, safe_not_equal, {});
  }
}
function create_if_block_2$3(ctx) {
  let div;
  let settingssection0;
  let t;
  let settingssection1;
  let current;
  settingssection0 = new Settings_section({
    props: {
      title: wp.i18n.__("Selling settings"),
      $$slots: { default: [create_default_slot_1$5] },
      $$scope: { ctx }
    }
  });
  settingssection1 = new Settings_section({
    props: {
      title: wp.i18n.__("Redemption settings"),
      $$slots: { default: [create_default_slot$8] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(settingssection0.$$.fragment);
      t = space();
      create_component(settingssection1.$$.fragment);
      attr(div, "class", "grid grid-cols-2 gap-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingssection0, div, null);
      append(div, t);
      mount_component(settingssection1, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingssection0_changes = {};
      if (dirty & /*$$scope, $settingsState*/
      1026) {
        settingssection0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection0.$set(settingssection0_changes);
      const settingssection1_changes = {};
      if (dirty & /*$$scope, $settingsState*/
      1026) {
        settingssection1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection1.$set(settingssection1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssection0.$$.fragment, local);
      transition_in(settingssection1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssection0.$$.fragment, local);
      transition_out(settingssection1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingssection0);
      destroy_component(settingssection1);
    }
  };
}
function create_if_block_1$3(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block$7(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Loading settings")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_1$5(ctx) {
  let div1;
  let div0;
  let settingsselect;
  let updating_value;
  let t0;
  let settingscheckboxes;
  let updating_value_1;
  let t1;
  let settingsswitch;
  let updating_value_2;
  let current;
  const settingsselect_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].giftcard_order_status,
    {
      items: Object.entries(
        /*$settingsState*/
        ctx[1].giftcard_order_status.options
      ).map(func$3)
    }
  ];
  function settingsselect_value_binding(value) {
    ctx[3](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_order_status.value !== void 0
  ) {
    settingsselect_props.value = /*$settingsState*/
    ctx[1].giftcard_order_status.value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  const settingscheckboxes_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses
  ];
  function settingscheckboxes_value_binding(value) {
    ctx[4](value);
  }
  let settingscheckboxes_props = {};
  for (let i = 0; i < settingscheckboxes_spread_levels.length; i += 1) {
    settingscheckboxes_props = assign(settingscheckboxes_props, settingscheckboxes_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses.value !== void 0
  ) {
    settingscheckboxes_props.value = /*$settingsState*/
    ctx[1].giftcard_withdraw_order_statuses.value;
  }
  settingscheckboxes = new Settings_checkboxes({ props: settingscheckboxes_props });
  binding_callbacks.push(() => bind(settingscheckboxes, "value", settingscheckboxes_value_binding));
  const settingsswitch_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].giftcard_disable_recipient_email
  ];
  function settingsswitch_value_binding(value) {
    ctx[5](value);
  }
  let settingsswitch_props = {};
  for (let i = 0; i < settingsswitch_spread_levels.length; i += 1) {
    settingsswitch_props = assign(settingsswitch_props, settingsswitch_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_disable_recipient_email.value !== void 0
  ) {
    settingsswitch_props.value = /*$settingsState*/
    ctx[1].giftcard_disable_recipient_email.value;
  }
  settingsswitch = new Settings_switch({ props: settingsswitch_props });
  binding_callbacks.push(() => bind(settingsswitch, "value", settingsswitch_value_binding));
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(settingsselect.$$.fragment);
      t0 = space();
      create_component(settingscheckboxes.$$.fragment);
      t1 = space();
      create_component(settingsswitch.$$.fragment);
      attr(div1, "class", "divide-border w-full divide-y");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(settingsselect, div0, null);
      append(div0, t0);
      mount_component(settingscheckboxes, div0, null);
      append(div1, t1);
      mount_component(settingsswitch, div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsselect_changes = dirty & /*$settingsState, Object*/
      2 ? get_spread_update(settingsselect_spread_levels, [
        settingsselect_spread_levels[0],
        dirty & /*$settingsState*/
        2 && get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_order_status
        ),
        {
          items: Object.entries(
            /*$settingsState*/
            ctx2[1].giftcard_order_status.options
          ).map(func$3)
        }
      ]) : {};
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingsselect_changes.value = /*$settingsState*/
        ctx2[1].giftcard_order_status.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
      const settingscheckboxes_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingscheckboxes_spread_levels, [
        settingscheckboxes_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_withdraw_order_statuses
        )
      ]) : {};
      if (!updating_value_1 && dirty & /*$settingsState*/
      2) {
        updating_value_1 = true;
        settingscheckboxes_changes.value = /*$settingsState*/
        ctx2[1].giftcard_withdraw_order_statuses.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingscheckboxes.$set(settingscheckboxes_changes);
      const settingsswitch_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch_spread_levels, [
        settingsswitch_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_disable_recipient_email
        )
      ]) : {};
      if (!updating_value_2 && dirty & /*$settingsState*/
      2) {
        updating_value_2 = true;
        settingsswitch_changes.value = /*$settingsState*/
        ctx2[1].giftcard_disable_recipient_email.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingsswitch.$set(settingsswitch_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect.$$.fragment, local);
      transition_in(settingscheckboxes.$$.fragment, local);
      transition_in(settingsswitch.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      transition_out(settingscheckboxes.$$.fragment, local);
      transition_out(settingsswitch.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingsselect);
      destroy_component(settingscheckboxes);
      destroy_component(settingsswitch);
    }
  };
}
function create_default_slot$8(ctx) {
  let div;
  let settingsswitch;
  let updating_value;
  let t0;
  let settingscheckboxes;
  let updating_value_1;
  let t1;
  let settingstranslateableinput;
  let updating_value_2;
  let current;
  const settingsswitch_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].giftcard_coupon_allow_acceptance
  ];
  function settingsswitch_value_binding_1(value) {
    ctx[6](value);
  }
  let settingsswitch_props = {};
  for (let i = 0; i < settingsswitch_spread_levels.length; i += 1) {
    settingsswitch_props = assign(settingsswitch_props, settingsswitch_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_coupon_allow_acceptance.value !== void 0
  ) {
    settingsswitch_props.value = /*$settingsState*/
    ctx[1].giftcard_coupon_allow_acceptance.value;
  }
  settingsswitch = new Settings_switch({ props: settingsswitch_props });
  binding_callbacks.push(() => bind(settingsswitch, "value", settingsswitch_value_binding_1));
  const settingscheckboxes_spread_levels = [
    { class: "py-4" },
    /*$settingsState*/
    ctx[1].giftcard_coupon_balance_update_order_statuses
  ];
  function settingscheckboxes_value_binding_1(value) {
    ctx[7](value);
  }
  let settingscheckboxes_props = {};
  for (let i = 0; i < settingscheckboxes_spread_levels.length; i += 1) {
    settingscheckboxes_props = assign(settingscheckboxes_props, settingscheckboxes_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_coupon_balance_update_order_statuses.value !== void 0
  ) {
    settingscheckboxes_props.value = /*$settingsState*/
    ctx[1].giftcard_coupon_balance_update_order_statuses.value;
  }
  settingscheckboxes = new Settings_checkboxes({ props: settingscheckboxes_props });
  binding_callbacks.push(() => bind(settingscheckboxes, "value", settingscheckboxes_value_binding_1));
  const settingstranslateableinput_spread_levels = [
    { class: "pt-4" },
    /*$settingsState*/
    ctx[1].giftcard_applied_success_message
  ];
  function settingstranslateableinput_value_binding(value) {
    ctx[8](value);
  }
  let settingstranslateableinput_props = {};
  for (let i = 0; i < settingstranslateableinput_spread_levels.length; i += 1) {
    settingstranslateableinput_props = assign(settingstranslateableinput_props, settingstranslateableinput_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].giftcard_applied_success_message.value !== void 0
  ) {
    settingstranslateableinput_props.value = /*$settingsState*/
    ctx[1].giftcard_applied_success_message.value;
  }
  settingstranslateableinput = new Settings_translateable_input({ props: settingstranslateableinput_props });
  binding_callbacks.push(() => bind(settingstranslateableinput, "value", settingstranslateableinput_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsswitch.$$.fragment);
      t0 = space();
      create_component(settingscheckboxes.$$.fragment);
      t1 = space();
      create_component(settingstranslateableinput.$$.fragment);
      attr(div, "class", "divide-border w-full divide-y");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsswitch, div, null);
      append(div, t0);
      mount_component(settingscheckboxes, div, null);
      append(div, t1);
      mount_component(settingstranslateableinput, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsswitch_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingsswitch_spread_levels, [
        settingsswitch_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_coupon_allow_acceptance
        )
      ]) : {};
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingsswitch_changes.value = /*$settingsState*/
        ctx2[1].giftcard_coupon_allow_acceptance.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsswitch.$set(settingsswitch_changes);
      const settingscheckboxes_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingscheckboxes_spread_levels, [
        settingscheckboxes_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_coupon_balance_update_order_statuses
        )
      ]) : {};
      if (!updating_value_1 && dirty & /*$settingsState*/
      2) {
        updating_value_1 = true;
        settingscheckboxes_changes.value = /*$settingsState*/
        ctx2[1].giftcard_coupon_balance_update_order_statuses.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingscheckboxes.$set(settingscheckboxes_changes);
      const settingstranslateableinput_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingstranslateableinput_spread_levels, [
        settingstranslateableinput_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].giftcard_applied_success_message
        )
      ]) : {};
      if (!updating_value_2 && dirty & /*$settingsState*/
      2) {
        updating_value_2 = true;
        settingstranslateableinput_changes.value = /*$settingsState*/
        ctx2[1].giftcard_applied_success_message.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingstranslateableinput.$set(settingstranslateableinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsswitch.$$.fragment, local);
      transition_in(settingscheckboxes.$$.fragment, local);
      transition_in(settingstranslateableinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsswitch.$$.fragment, local);
      transition_out(settingscheckboxes.$$.fragment, local);
      transition_out(settingstranslateableinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsswitch);
      destroy_component(settingscheckboxes);
      destroy_component(settingstranslateableinput);
    }
  };
}
function create_fragment$d(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$7, create_if_block_1$3, create_if_block_2$3];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isLoading
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 1;
    if (
      /*$query*/
      ctx2[0].isSuccess && /*$settingsState*/
      ctx2[1]
    )
      return 2;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
const func$3 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$d($$self, $$props, $$invalidate) {
  let $query;
  let $settingsState;
  component_subscribe($$self, settingsState, ($$value) => $$invalidate(1, $settingsState = $$value));
  const service2 = new SettingsAdminService();
  const query = createQuery({
    queryKey: [QueryKeys.settings],
    retry: false,
    queryFn: async () => await service2.getAllSettings(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_order_status.value, value)) {
      $settingsState.giftcard_order_status.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscheckboxes_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_withdraw_order_statuses.value, value)) {
      $settingsState.giftcard_withdraw_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_disable_recipient_email.value, value)) {
      $settingsState.giftcard_disable_recipient_email.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingsswitch_value_binding_1(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_coupon_allow_acceptance.value, value)) {
      $settingsState.giftcard_coupon_allow_acceptance.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscheckboxes_value_binding_1(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_coupon_balance_update_order_statuses.value, value)) {
      $settingsState.giftcard_coupon_balance_update_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingstranslateableinput_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.giftcard_applied_success_message.value, value)) {
      $settingsState.giftcard_applied_success_message.value = value;
      settingsState.set($settingsState);
    }
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    1) {
      if ($query.data && $query.isSuccess) {
        settingsState.set($query.data);
      }
    }
  };
  return [
    $query,
    $settingsState,
    query,
    settingsselect_value_binding,
    settingscheckboxes_value_binding,
    settingsswitch_value_binding,
    settingsswitch_value_binding_1,
    settingscheckboxes_value_binding_1,
    settingstranslateableinput_value_binding
  ];
}
class Settings_section_giftcard extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$d, create_fragment$d, safe_not_equal, {});
  }
}
function create_fragment$c(ctx) {
  let form;
  let div;
  let settingssectiongiftcard;
  let t;
  let settingsformactions;
  let current;
  let mounted;
  let dispose;
  settingssectiongiftcard = new Settings_section_giftcard({});
  settingsformactions = new Settings_form_actions({
    props: {
      saving: (
        /*$saveSettingsMutation*/
        ctx[0].isPending
      )
    }
  });
  return {
    c() {
      form = element("form");
      div = element("div");
      create_component(settingssectiongiftcard.$$.fragment);
      t = space();
      create_component(settingsformactions.$$.fragment);
      attr(div, "class", "grid grid-cols-1 gap-3");
      attr(form, "class", "relative");
      attr(form, "method", "POST");
    },
    m(target, anchor) {
      insert(target, form, anchor);
      append(form, div);
      mount_component(settingssectiongiftcard, div, null);
      append(div, t);
      mount_component(settingsformactions, div, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleSubmit*/
          ctx[2]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      const settingsformactions_changes = {};
      if (dirty & /*$saveSettingsMutation*/
      1)
        settingsformactions_changes.saving = /*$saveSettingsMutation*/
        ctx2[0].isPending;
      settingsformactions.$set(settingsformactions_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssectiongiftcard.$$.fragment, local);
      transition_in(settingsformactions.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssectiongiftcard.$$.fragment, local);
      transition_out(settingsformactions.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(form);
      }
      destroy_component(settingssectiongiftcard);
      destroy_component(settingsformactions);
      mounted = false;
      dispose();
    }
  };
}
function instance$c($$self, $$props, $$invalidate) {
  const omit_props_names = [];
  compute_rest_props($$props, omit_props_names);
  let $saveSettingsMutation;
  const client = useQueryClient();
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(0, $saveSettingsMutation = value));
  function handleSubmit(e) {
    e.preventDefault();
    $saveSettingsMutation.mutateAsync(settingsState);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, compute_rest_props($$props, omit_props_names));
  };
  return [$saveSettingsMutation, saveSettingsMutation, handleSubmit];
}
class Page_giftcard_settings extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$c, create_fragment$c, safe_not_equal, {});
  }
}
function create_fragment$b(ctx) {
  let settingsproductselect;
  let updating_value;
  let current;
  const settingsproductselect_spread_levels = [
    { multiple: false },
    /*selectedProducts*/
    ctx[0]
  ];
  function settingsproductselect_value_binding(value) {
    ctx[1](value);
  }
  let settingsproductselect_props = {};
  for (let i = 0; i < settingsproductselect_spread_levels.length; i += 1) {
    settingsproductselect_props = assign(settingsproductselect_props, settingsproductselect_spread_levels[i]);
  }
  if (
    /*selectedProducts*/
    ctx[0].value !== void 0
  ) {
    settingsproductselect_props.value = /*selectedProducts*/
    ctx[0].value;
  }
  settingsproductselect = new Settings_products_select({ props: settingsproductselect_props });
  binding_callbacks.push(() => bind(settingsproductselect, "value", settingsproductselect_value_binding));
  return {
    c() {
      create_component(settingsproductselect.$$.fragment);
    },
    m(target, anchor) {
      mount_component(settingsproductselect, target, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingsproductselect_changes = dirty & /*selectedProducts*/
      1 ? get_spread_update(settingsproductselect_spread_levels, [
        settingsproductselect_spread_levels[0],
        get_spread_object(
          /*selectedProducts*/
          ctx2[0]
        )
      ]) : {};
      if (!updating_value && dirty & /*selectedProducts*/
      1) {
        updating_value = true;
        settingsproductselect_changes.value = /*selectedProducts*/
        ctx2[0].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsproductselect.$set(settingsproductselect_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsproductselect.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsproductselect.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(settingsproductselect, detaching);
    }
  };
}
function instance$b($$self, $$props, $$invalidate) {
  let { selectedProducts } = $$props;
  function settingsproductselect_value_binding(value) {
    if ($$self.$$.not_equal(selectedProducts.value, value)) {
      selectedProducts.value = value;
      $$invalidate(0, selectedProducts);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("selectedProducts" in $$props2)
      $$invalidate(0, selectedProducts = $$props2.selectedProducts);
  };
  return [selectedProducts, settingsproductselect_value_binding];
}
class Promotion_rule_product_select extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$b, create_fragment$b, safe_not_equal, { selectedProducts: 0 });
  }
}
function create_default_slot$7(ctx) {
  let div;
  let span;
  let t_value = (
    /*discountType*/
    ctx[1].value === "percentage" ? "%" : ""
  );
  let t;
  return {
    c() {
      div = element("div");
      span = element("span");
      t = text(t_value);
      attr(span, "class", "h-5 w-5 text-gray-600");
      attr(div, "class", "pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      append(div, span);
      append(span, t);
    },
    p(ctx2, dirty) {
      if (dirty & /*discountType*/
      2 && t_value !== (t_value = /*discountType*/
      ctx2[1].value === "percentage" ? "%" : ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_fragment$a(ctx) {
  let div;
  let settingsselect;
  let updating_value;
  let t;
  let settingsinput;
  let updating_value_1;
  let current;
  const settingsselect_spread_levels = [
    /*discountType*/
    ctx[1],
    {
      items: Object.entries(
        /*discountType*/
        ctx[1].options
      ).map(func$2)
    },
    { onSelectChange: (
      /*func_1*/
      ctx[2]
    ) }
  ];
  function settingsselect_value_binding(value) {
    ctx[3](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*discountType*/
    ctx[1].value !== void 0
  ) {
    settingsselect_props.value = /*discountType*/
    ctx[1].value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  const settingsinput_spread_levels = [
    /*discountValue*/
    ctx[0],
    { type: "number" },
    {
      attributes: (
        /*discountType*/
        ctx[1].value === "percentage" ? { min: 0, max: 100 } : { min: 0 }
      )
    }
  ];
  function settingsinput_value_binding(value) {
    ctx[4](value);
  }
  let settingsinput_props = {
    $$slots: { default: [create_default_slot$7] },
    $$scope: { ctx }
  };
  for (let i = 0; i < settingsinput_spread_levels.length; i += 1) {
    settingsinput_props = assign(settingsinput_props, settingsinput_spread_levels[i]);
  }
  if (
    /*discountValue*/
    ctx[0].value !== void 0
  ) {
    settingsinput_props.value = /*discountValue*/
    ctx[0].value;
  }
  settingsinput = new Settings_input({ props: settingsinput_props });
  binding_callbacks.push(() => bind(settingsinput, "value", settingsinput_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsselect.$$.fragment);
      t = space();
      create_component(settingsinput.$$.fragment);
      attr(div, "class", "grid grid-cols-2 gap-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect, div, null);
      append(div, t);
      mount_component(settingsinput, div, null);
      current = true;
    },
    p(ctx2, [dirty]) {
      const settingsselect_changes = dirty & /*discountType, Object, discountValue*/
      3 ? get_spread_update(settingsselect_spread_levels, [
        dirty & /*discountType*/
        2 && get_spread_object(
          /*discountType*/
          ctx2[1]
        ),
        dirty & /*Object, discountType*/
        2 && {
          items: Object.entries(
            /*discountType*/
            ctx2[1].options
          ).map(func$2)
        },
        dirty & /*discountValue*/
        1 && { onSelectChange: (
          /*func_1*/
          ctx2[2]
        ) }
      ]) : {};
      if (!updating_value && dirty & /*discountType*/
      2) {
        updating_value = true;
        settingsselect_changes.value = /*discountType*/
        ctx2[1].value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
      const settingsinput_changes = dirty & /*discountValue, discountType*/
      3 ? get_spread_update(settingsinput_spread_levels, [
        dirty & /*discountValue*/
        1 && get_spread_object(
          /*discountValue*/
          ctx2[0]
        ),
        settingsinput_spread_levels[1],
        dirty & /*discountType*/
        2 && {
          attributes: (
            /*discountType*/
            ctx2[1].value === "percentage" ? { min: 0, max: 100 } : { min: 0 }
          )
        }
      ]) : {};
      if (dirty & /*$$scope, discountType*/
      34) {
        settingsinput_changes.$$scope = { dirty, ctx: ctx2 };
      }
      if (!updating_value_1 && dirty & /*discountValue*/
      1) {
        updating_value_1 = true;
        settingsinput_changes.value = /*discountValue*/
        ctx2[0].value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingsinput.$set(settingsinput_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect.$$.fragment, local);
      transition_in(settingsinput.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      transition_out(settingsinput.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect);
      destroy_component(settingsinput);
    }
  };
}
const func$2 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$a($$self, $$props, $$invalidate) {
  let { discountValue } = $$props;
  let { discountType } = $$props;
  const func_12 = (selected) => {
    if (selected) {
      $$invalidate(0, discountValue.value = 0, discountValue);
    }
  };
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal(discountType.value, value)) {
      discountType.value = value;
      $$invalidate(1, discountType);
    }
  }
  function settingsinput_value_binding(value) {
    if ($$self.$$.not_equal(discountValue.value, value)) {
      discountValue.value = value;
      $$invalidate(0, discountValue);
    }
  }
  $$self.$$set = ($$props2) => {
    if ("discountValue" in $$props2)
      $$invalidate(0, discountValue = $$props2.discountValue);
    if ("discountType" in $$props2)
      $$invalidate(1, discountType = $$props2.discountType);
  };
  return [
    discountValue,
    discountType,
    func_12,
    settingsselect_value_binding,
    settingsinput_value_binding
  ];
}
class Promotion_rule_product_discount_fields extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$a, create_fragment$a, safe_not_equal, { discountValue: 0, discountType: 1 });
  }
}
function create_if_block_1$2(ctx) {
  let div7;
  let div1;
  let button0;
  let t0;
  let h1;
  let raw_value = (
    /*$rule*/
    ctx[2].title.value + ""
  );
  let t1;
  let badge;
  let t2;
  let div0;
  let button1;
  let t3;
  let div5;
  let div2;
  let card_root0;
  let t4;
  let div4;
  let card_root1;
  let t5;
  let div3;
  let settingssyncstatus;
  let t6;
  let t7;
  let div6;
  let button2;
  let current;
  button0 = new Button({
    props: {
      variant: "outline",
      size: "icon",
      class: "h-7 w-7",
      $$slots: { default: [create_default_slot_11$1] },
      $$scope: { ctx }
    }
  });
  button0.$on(
    "click",
    /*click_handler*/
    ctx[11]
  );
  badge = new Badge({
    props: {
      variant: (
        /*$rule*/
        ctx[2].status.value === "publish" ? "default" : "secondary"
      ),
      class: "ml-auto sm:ml-0",
      $$slots: { default: [create_default_slot_10$1] },
      $$scope: { ctx }
    }
  });
  button1 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[1].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[1].isPending
      ),
      $$slots: { default: [create_default_slot_9$1] },
      $$scope: { ctx }
    }
  });
  button1.$on(
    "click",
    /*handleSave*/
    ctx[10]
  );
  card_root0 = new Card({
    props: {
      $$slots: { default: [create_default_slot_5$1] },
      $$scope: { ctx }
    }
  });
  card_root1 = new Card({
    props: {
      $$slots: { default: [create_default_slot_1$4] },
      $$scope: { ctx }
    }
  });
  settingssyncstatus = new Settings_sync_status({
    props: {
      key: "vouchers",
      title: wp.i18n.__("Sync vouchers", "leat"),
      mutationFn: (
        /*func_1*/
        ctx[22]
      ),
      queryFn: (
        /*func_2*/
        ctx[23]
      ),
      onMutationSuccess: (
        /*func_3*/
        ctx[24]
      ),
      disabled: (
        /*$rule*/
        ctx[2].status.value !== "publish"
      )
    }
  });
  let if_block = (
    /*$rule*/
    ctx[2].status.value !== "publish" && create_if_block_2$2()
  );
  button2 = new Button({
    props: {
      size: "sm",
      loading: (
        /*$mutate*/
        ctx[1].isPending
      ),
      disabled: (
        /*$mutate*/
        ctx[1].isPending
      ),
      $$slots: { default: [create_default_slot$6] },
      $$scope: { ctx }
    }
  });
  button2.$on(
    "click",
    /*handleSave*/
    ctx[10]
  );
  return {
    c() {
      div7 = element("div");
      div1 = element("div");
      create_component(button0.$$.fragment);
      t0 = space();
      h1 = element("h1");
      t1 = space();
      create_component(badge.$$.fragment);
      t2 = space();
      div0 = element("div");
      create_component(button1.$$.fragment);
      t3 = space();
      div5 = element("div");
      div2 = element("div");
      create_component(card_root0.$$.fragment);
      t4 = space();
      div4 = element("div");
      create_component(card_root1.$$.fragment);
      t5 = space();
      div3 = element("div");
      create_component(settingssyncstatus.$$.fragment);
      t6 = space();
      if (if_block)
        if_block.c();
      t7 = space();
      div6 = element("div");
      create_component(button2.$$.fragment);
      attr(h1, "class", "flex-1 shrink-0 whitespace-nowrap text-xl font-semibold sm:grow-0");
      attr(div0, "class", "hidden items-center gap-2 md:ml-auto md:flex");
      attr(div1, "class", "flex items-center gap-4");
      attr(div2, "class", "grid auto-rows-max items-start gap-4 lg:col-span-2 lg:gap-8");
      attr(div4, "class", "grid auto-rows-max items-start gap-4 lg:gap-8");
      attr(div5, "class", "grid gap-4 md:grid-cols-[1fr_250px] lg:grid-cols-3 lg:gap-8");
      attr(div6, "class", "flex items-center justify-center gap-2 md:hidden");
      attr(div7, "class", "grid max-w-[59rem] flex-1 auto-rows-max gap-4");
    },
    m(target, anchor) {
      insert(target, div7, anchor);
      append(div7, div1);
      mount_component(button0, div1, null);
      append(div1, t0);
      append(div1, h1);
      h1.innerHTML = raw_value;
      append(div1, t1);
      mount_component(badge, div1, null);
      append(div1, t2);
      append(div1, div0);
      mount_component(button1, div0, null);
      append(div7, t3);
      append(div7, div5);
      append(div5, div2);
      mount_component(card_root0, div2, null);
      append(div5, t4);
      append(div5, div4);
      mount_component(card_root1, div4, null);
      append(div4, t5);
      append(div4, div3);
      mount_component(settingssyncstatus, div3, null);
      append(div3, t6);
      if (if_block)
        if_block.m(div3, null);
      append(div7, t7);
      append(div7, div6);
      mount_component(button2, div6, null);
      current = true;
    },
    p(ctx2, dirty) {
      const button0_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        button0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button0.$set(button0_changes);
      if ((!current || dirty & /*$rule*/
      4) && raw_value !== (raw_value = /*$rule*/
      ctx2[2].title.value + ""))
        h1.innerHTML = raw_value;
      const badge_changes = {};
      if (dirty & /*$rule*/
      4)
        badge_changes.variant = /*$rule*/
        ctx2[2].status.value === "publish" ? "default" : "secondary";
      if (dirty & /*$$scope, $rule*/
      67108868) {
        badge_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge.$set(badge_changes);
      const button1_changes = {};
      if (dirty & /*$mutate*/
      2)
        button1_changes.loading = /*$mutate*/
        ctx2[1].isPending;
      if (dirty & /*$mutate*/
      2)
        button1_changes.disabled = /*$mutate*/
        ctx2[1].isPending;
      if (dirty & /*$$scope*/
      67108864) {
        button1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button1.$set(button1_changes);
      const card_root0_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108868) {
        card_root0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root0.$set(card_root0_changes);
      const card_root1_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108868) {
        card_root1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root1.$set(card_root1_changes);
      const settingssyncstatus_changes = {};
      if (dirty & /*$params*/
      8)
        settingssyncstatus_changes.mutationFn = /*func_1*/
        ctx2[22];
      if (dirty & /*$params*/
      8)
        settingssyncstatus_changes.queryFn = /*func_2*/
        ctx2[23];
      if (dirty & /*$query*/
      1)
        settingssyncstatus_changes.onMutationSuccess = /*func_3*/
        ctx2[24];
      if (dirty & /*$rule*/
      4)
        settingssyncstatus_changes.disabled = /*$rule*/
        ctx2[2].status.value !== "publish";
      settingssyncstatus.$set(settingssyncstatus_changes);
      if (
        /*$rule*/
        ctx2[2].status.value !== "publish"
      ) {
        if (if_block)
          ;
        else {
          if_block = create_if_block_2$2();
          if_block.c();
          if_block.m(div3, null);
        }
      } else if (if_block) {
        if_block.d(1);
        if_block = null;
      }
      const button2_changes = {};
      if (dirty & /*$mutate*/
      2)
        button2_changes.loading = /*$mutate*/
        ctx2[1].isPending;
      if (dirty & /*$mutate*/
      2)
        button2_changes.disabled = /*$mutate*/
        ctx2[1].isPending;
      if (dirty & /*$$scope*/
      67108864) {
        button2_changes.$$scope = { dirty, ctx: ctx2 };
      }
      button2.$set(button2_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(button0.$$.fragment, local);
      transition_in(badge.$$.fragment, local);
      transition_in(button1.$$.fragment, local);
      transition_in(card_root0.$$.fragment, local);
      transition_in(card_root1.$$.fragment, local);
      transition_in(settingssyncstatus.$$.fragment, local);
      transition_in(button2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(button0.$$.fragment, local);
      transition_out(badge.$$.fragment, local);
      transition_out(button1.$$.fragment, local);
      transition_out(card_root0.$$.fragment, local);
      transition_out(card_root1.$$.fragment, local);
      transition_out(settingssyncstatus.$$.fragment, local);
      transition_out(button2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div7);
      }
      destroy_component(button0);
      destroy_component(badge);
      destroy_component(button1);
      destroy_component(card_root0);
      destroy_component(card_root1);
      destroy_component(settingssyncstatus);
      if (if_block)
        if_block.d();
      destroy_component(button2);
    }
  };
}
function create_if_block$6(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_11$1(ctx) {
  let chevronleft;
  let t0;
  let span;
  let current;
  chevronleft = new ChevronLeft({ props: { class: "h-4 w-4" } });
  return {
    c() {
      create_component(chevronleft.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = "Back";
      attr(span, "class", "sr-only");
    },
    m(target, anchor) {
      mount_component(chevronleft, target, anchor);
      insert(target, t0, anchor);
      insert(target, span, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(chevronleft.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(chevronleft.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(span);
      }
      destroy_component(chevronleft, detaching);
    }
  };
}
function create_default_slot_10$1(ctx) {
  let t_value = getStatusText(
    /*$rule*/
    ctx[2].status.value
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
      if (dirty & /*$rule*/
      4 && t_value !== (t_value = getStatusText(
        /*$rule*/
        ctx2[2].status.value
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
function create_default_slot_9$1(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_8$1(ctx) {
  let t_value = wp.i18n.__("General", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_7$1(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_8$1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_6$1(ctx) {
  let div;
  let settingsinput0;
  let updating_value;
  let t0;
  let settingstranslateableinput;
  let updating_value_1;
  let t1;
  let settingsinput1;
  let updating_value_2;
  let t2;
  let settingsinput2;
  let updating_value_3;
  let t3;
  let settingsinput3;
  let updating_value_4;
  let t4;
  let settingsinput4;
  let updating_value_5;
  let t5;
  let settingsswitch;
  let updating_value_6;
  let t6;
  let promotionruleproductdiscountfields;
  let updating_discountType;
  let updating_discountValue;
  let t7;
  let promotionruleproductselect;
  let current;
  const settingsinput0_spread_levels = [
    /*$rule*/
    ctx[2].title,
    { readonly: true }
  ];
  function settingsinput0_value_binding(value) {
    ctx[12](value);
  }
  let settingsinput0_props = {};
  for (let i = 0; i < settingsinput0_spread_levels.length; i += 1) {
    settingsinput0_props = assign(settingsinput0_props, settingsinput0_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].title.value !== void 0
  ) {
    settingsinput0_props.value = /*$rule*/
    ctx[2].title.value;
  }
  settingsinput0 = new Settings_input({ props: settingsinput0_props });
  binding_callbacks.push(() => bind(settingsinput0, "value", settingsinput0_value_binding));
  const settingstranslateableinput_spread_levels = [
    /*$rule*/
    ctx[2].label
  ];
  function settingstranslateableinput_value_binding(value) {
    ctx[13](value);
  }
  let settingstranslateableinput_props = {};
  for (let i = 0; i < settingstranslateableinput_spread_levels.length; i += 1) {
    settingstranslateableinput_props = assign(settingstranslateableinput_props, settingstranslateableinput_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].label.value !== void 0
  ) {
    settingstranslateableinput_props.value = /*$rule*/
    ctx[2].label.value;
  }
  settingstranslateableinput = new Settings_translateable_input({ props: settingstranslateableinput_props });
  binding_callbacks.push(() => bind(settingstranslateableinput, "value", settingstranslateableinput_value_binding));
  const settingsinput1_spread_levels = [
    /*$rule*/
    ctx[2].voucherLimit,
    { readonly: true }
  ];
  function settingsinput1_value_binding(value) {
    ctx[14](value);
  }
  let settingsinput1_props = {};
  for (let i = 0; i < settingsinput1_spread_levels.length; i += 1) {
    settingsinput1_props = assign(settingsinput1_props, settingsinput1_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].voucherLimit.value !== void 0
  ) {
    settingsinput1_props.value = /*$rule*/
    ctx[2].voucherLimit.value;
  }
  settingsinput1 = new Settings_input({ props: settingsinput1_props });
  binding_callbacks.push(() => bind(settingsinput1, "value", settingsinput1_value_binding));
  const settingsinput2_spread_levels = [
    /*$rule*/
    ctx[2].redemptionsPerVoucher,
    { readonly: true }
  ];
  function settingsinput2_value_binding(value) {
    ctx[15](value);
  }
  let settingsinput2_props = {};
  for (let i = 0; i < settingsinput2_spread_levels.length; i += 1) {
    settingsinput2_props = assign(settingsinput2_props, settingsinput2_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].redemptionsPerVoucher.value !== void 0
  ) {
    settingsinput2_props.value = /*$rule*/
    ctx[2].redemptionsPerVoucher.value;
  }
  settingsinput2 = new Settings_input({ props: settingsinput2_props });
  binding_callbacks.push(() => bind(settingsinput2, "value", settingsinput2_value_binding));
  const settingsinput3_spread_levels = [
    /*$rule*/
    ctx[2].limitPerContact,
    { readonly: true }
  ];
  function settingsinput3_value_binding(value) {
    ctx[16](value);
  }
  let settingsinput3_props = {};
  for (let i = 0; i < settingsinput3_spread_levels.length; i += 1) {
    settingsinput3_props = assign(settingsinput3_props, settingsinput3_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].limitPerContact.value !== void 0
  ) {
    settingsinput3_props.value = /*$rule*/
    ctx[2].limitPerContact.value;
  }
  settingsinput3 = new Settings_input({ props: settingsinput3_props });
  binding_callbacks.push(() => bind(settingsinput3, "value", settingsinput3_value_binding));
  const settingsinput4_spread_levels = [
    /*$rule*/
    ctx[2].minimumPurchaseAmount,
    { type: "number" },
    { attributes: { min: 0 } }
  ];
  function settingsinput4_value_binding(value) {
    ctx[17](value);
  }
  let settingsinput4_props = {};
  for (let i = 0; i < settingsinput4_spread_levels.length; i += 1) {
    settingsinput4_props = assign(settingsinput4_props, settingsinput4_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].minimumPurchaseAmount.value !== void 0
  ) {
    settingsinput4_props.value = /*$rule*/
    ctx[2].minimumPurchaseAmount.value;
  }
  settingsinput4 = new Settings_input({ props: settingsinput4_props });
  binding_callbacks.push(() => bind(settingsinput4, "value", settingsinput4_value_binding));
  const settingsswitch_spread_levels = [
    /*$rule*/
    ctx[2].individualUse,
    { showErrors: false }
  ];
  function settingsswitch_value_binding(value) {
    ctx[18](value);
  }
  let settingsswitch_props = {};
  for (let i = 0; i < settingsswitch_spread_levels.length; i += 1) {
    settingsswitch_props = assign(settingsswitch_props, settingsswitch_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].individualUse.value !== void 0
  ) {
    settingsswitch_props.value = /*$rule*/
    ctx[2].individualUse.value;
  }
  settingsswitch = new Settings_switch({ props: settingsswitch_props });
  binding_callbacks.push(() => bind(settingsswitch, "value", settingsswitch_value_binding));
  function promotionruleproductdiscountfields_discountType_binding(value) {
    ctx[19](value);
  }
  function promotionruleproductdiscountfields_discountValue_binding(value) {
    ctx[20](value);
  }
  let promotionruleproductdiscountfields_props = {};
  if (
    /*$rule*/
    ctx[2].discountType !== void 0
  ) {
    promotionruleproductdiscountfields_props.discountType = /*$rule*/
    ctx[2].discountType;
  }
  if (
    /*$rule*/
    ctx[2].discountValue !== void 0
  ) {
    promotionruleproductdiscountfields_props.discountValue = /*$rule*/
    ctx[2].discountValue;
  }
  promotionruleproductdiscountfields = new Promotion_rule_product_discount_fields({
    props: promotionruleproductdiscountfields_props
  });
  binding_callbacks.push(() => bind(promotionruleproductdiscountfields, "discountType", promotionruleproductdiscountfields_discountType_binding));
  binding_callbacks.push(() => bind(promotionruleproductdiscountfields, "discountValue", promotionruleproductdiscountfields_discountValue_binding));
  promotionruleproductselect = new Promotion_rule_product_select({
    props: {
      selectedProducts: (
        /*$rule*/
        ctx[2].selectedProducts
      )
    }
  });
  return {
    c() {
      div = element("div");
      create_component(settingsinput0.$$.fragment);
      t0 = space();
      create_component(settingstranslateableinput.$$.fragment);
      t1 = space();
      create_component(settingsinput1.$$.fragment);
      t2 = space();
      create_component(settingsinput2.$$.fragment);
      t3 = space();
      create_component(settingsinput3.$$.fragment);
      t4 = space();
      create_component(settingsinput4.$$.fragment);
      t5 = space();
      create_component(settingsswitch.$$.fragment);
      t6 = space();
      create_component(promotionruleproductdiscountfields.$$.fragment);
      t7 = space();
      create_component(promotionruleproductselect.$$.fragment);
      attr(div, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsinput0, div, null);
      append(div, t0);
      mount_component(settingstranslateableinput, div, null);
      append(div, t1);
      mount_component(settingsinput1, div, null);
      append(div, t2);
      mount_component(settingsinput2, div, null);
      append(div, t3);
      mount_component(settingsinput3, div, null);
      append(div, t4);
      mount_component(settingsinput4, div, null);
      append(div, t5);
      mount_component(settingsswitch, div, null);
      append(div, t6);
      mount_component(promotionruleproductdiscountfields, div, null);
      append(div, t7);
      mount_component(promotionruleproductselect, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsinput0_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsinput0_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].title
        ),
        settingsinput0_spread_levels[1]
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      4) {
        updating_value = true;
        settingsinput0_changes.value = /*$rule*/
        ctx2[2].title.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsinput0.$set(settingsinput0_changes);
      const settingstranslateableinput_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingstranslateableinput_spread_levels, [get_spread_object(
        /*$rule*/
        ctx2[2].label
      )]) : {};
      if (!updating_value_1 && dirty & /*$rule*/
      4) {
        updating_value_1 = true;
        settingstranslateableinput_changes.value = /*$rule*/
        ctx2[2].label.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingstranslateableinput.$set(settingstranslateableinput_changes);
      const settingsinput1_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsinput1_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].voucherLimit
        ),
        settingsinput1_spread_levels[1]
      ]) : {};
      if (!updating_value_2 && dirty & /*$rule*/
      4) {
        updating_value_2 = true;
        settingsinput1_changes.value = /*$rule*/
        ctx2[2].voucherLimit.value;
        add_flush_callback(() => updating_value_2 = false);
      }
      settingsinput1.$set(settingsinput1_changes);
      const settingsinput2_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsinput2_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].redemptionsPerVoucher
        ),
        settingsinput2_spread_levels[1]
      ]) : {};
      if (!updating_value_3 && dirty & /*$rule*/
      4) {
        updating_value_3 = true;
        settingsinput2_changes.value = /*$rule*/
        ctx2[2].redemptionsPerVoucher.value;
        add_flush_callback(() => updating_value_3 = false);
      }
      settingsinput2.$set(settingsinput2_changes);
      const settingsinput3_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsinput3_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].limitPerContact
        ),
        settingsinput3_spread_levels[1]
      ]) : {};
      if (!updating_value_4 && dirty & /*$rule*/
      4) {
        updating_value_4 = true;
        settingsinput3_changes.value = /*$rule*/
        ctx2[2].limitPerContact.value;
        add_flush_callback(() => updating_value_4 = false);
      }
      settingsinput3.$set(settingsinput3_changes);
      const settingsinput4_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsinput4_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].minimumPurchaseAmount
        ),
        settingsinput4_spread_levels[1],
        settingsinput4_spread_levels[2]
      ]) : {};
      if (!updating_value_5 && dirty & /*$rule*/
      4) {
        updating_value_5 = true;
        settingsinput4_changes.value = /*$rule*/
        ctx2[2].minimumPurchaseAmount.value;
        add_flush_callback(() => updating_value_5 = false);
      }
      settingsinput4.$set(settingsinput4_changes);
      const settingsswitch_changes = dirty & /*$rule*/
      4 ? get_spread_update(settingsswitch_spread_levels, [
        get_spread_object(
          /*$rule*/
          ctx2[2].individualUse
        ),
        settingsswitch_spread_levels[1]
      ]) : {};
      if (!updating_value_6 && dirty & /*$rule*/
      4) {
        updating_value_6 = true;
        settingsswitch_changes.value = /*$rule*/
        ctx2[2].individualUse.value;
        add_flush_callback(() => updating_value_6 = false);
      }
      settingsswitch.$set(settingsswitch_changes);
      const promotionruleproductdiscountfields_changes = {};
      if (!updating_discountType && dirty & /*$rule*/
      4) {
        updating_discountType = true;
        promotionruleproductdiscountfields_changes.discountType = /*$rule*/
        ctx2[2].discountType;
        add_flush_callback(() => updating_discountType = false);
      }
      if (!updating_discountValue && dirty & /*$rule*/
      4) {
        updating_discountValue = true;
        promotionruleproductdiscountfields_changes.discountValue = /*$rule*/
        ctx2[2].discountValue;
        add_flush_callback(() => updating_discountValue = false);
      }
      promotionruleproductdiscountfields.$set(promotionruleproductdiscountfields_changes);
      const promotionruleproductselect_changes = {};
      if (dirty & /*$rule*/
      4)
        promotionruleproductselect_changes.selectedProducts = /*$rule*/
        ctx2[2].selectedProducts;
      promotionruleproductselect.$set(promotionruleproductselect_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsinput0.$$.fragment, local);
      transition_in(settingstranslateableinput.$$.fragment, local);
      transition_in(settingsinput1.$$.fragment, local);
      transition_in(settingsinput2.$$.fragment, local);
      transition_in(settingsinput3.$$.fragment, local);
      transition_in(settingsinput4.$$.fragment, local);
      transition_in(settingsswitch.$$.fragment, local);
      transition_in(promotionruleproductdiscountfields.$$.fragment, local);
      transition_in(promotionruleproductselect.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsinput0.$$.fragment, local);
      transition_out(settingstranslateableinput.$$.fragment, local);
      transition_out(settingsinput1.$$.fragment, local);
      transition_out(settingsinput2.$$.fragment, local);
      transition_out(settingsinput3.$$.fragment, local);
      transition_out(settingsinput4.$$.fragment, local);
      transition_out(settingsswitch.$$.fragment, local);
      transition_out(promotionruleproductdiscountfields.$$.fragment, local);
      transition_out(promotionruleproductselect.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsinput0);
      destroy_component(settingstranslateableinput);
      destroy_component(settingsinput1);
      destroy_component(settingsinput2);
      destroy_component(settingsinput3);
      destroy_component(settingsinput4);
      destroy_component(settingsswitch);
      destroy_component(promotionruleproductdiscountfields);
      destroy_component(promotionruleproductselect);
    }
  };
}
function create_default_slot_5$1(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_7$1] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_6$1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108868) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_4$2(ctx) {
  let t_value = wp.i18n.__("Details", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_3$2(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_4$2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_2$4(ctx) {
  let div;
  let settingsselect;
  let updating_value;
  let current;
  const settingsselect_spread_levels = [
    /*$rule*/
    ctx[2].status,
    {
      items: Object.entries(
        /*$rule*/
        ctx[2].status.options
      ).map(func$1)
    }
  ];
  function settingsselect_value_binding(value) {
    ctx[21](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*$rule*/
    ctx[2].status.value !== void 0
  ) {
    settingsselect_props.value = /*$rule*/
    ctx[2].status.value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  return {
    c() {
      div = element("div");
      create_component(settingsselect.$$.fragment);
      attr(div, "class", "grid gap-6");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingsselect, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsselect_changes = dirty & /*$rule, Object*/
      4 ? get_spread_update(settingsselect_spread_levels, [
        dirty & /*$rule*/
        4 && get_spread_object(
          /*$rule*/
          ctx2[2].status
        ),
        {
          items: Object.entries(
            /*$rule*/
            ctx2[2].status.options
          ).map(func$1)
        }
      ]) : {};
      if (!updating_value && dirty & /*$rule*/
      4) {
        updating_value = true;
        settingsselect_changes.value = /*$rule*/
        ctx2[2].status.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingsselect);
    }
  };
}
function create_default_slot_1$4(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_3$2] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_2$4] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      67108864) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $rule*/
      67108868) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_if_block_2$2(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("You can only sync vouchers when the rule is published.", "leat")}`;
      attr(p, "class", "text-muted-foreground/75 mt-2 px-4 text-center text-sm");
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot$6(ctx) {
  let t_value = wp.i18n.__("Save rule", "leat-crm") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_fragment$9(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$6, create_if_block_1$2];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isSuccess && /*$rule*/
      ctx2[2]
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
const func$1 = ([value, { label: name }]) => {
  return { value, name };
};
function instance$9($$self, $$props, $$invalidate) {
  let $query;
  let $mutate;
  let $rule;
  let $params;
  const service2 = new SettingsAdminService();
  const navigate = useNavigate();
  const params = useParams();
  component_subscribe($$self, params, (value) => $$invalidate(3, $params = value));
  const client = useQueryClient();
  const query = createQuery(derived(params, ($params2) => ({
    queryKey: [QueryKeys.promotionRuleById, $params2.id],
    retry: false,
    queryFn: async () => {
      const data = await service2.getPromotionRuleById({ id: $params2.id.toString() });
      if (!(data == null ? void 0 : data.length)) {
        return null;
      }
      return data[0];
    },
    refetchOnWindowFocus: true,
    enabled: !!$params2.id
  })));
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  const mutate = createMutation(upsertPromotionRuleMutationConfig(client, {}, {
    onSuccessCb: () => client.refetchQueries({ queryKey: [QueryKeys.promotionRules] })
  }));
  component_subscribe($$self, mutate, (value) => $$invalidate(1, $mutate = value));
  const rule = writable(null);
  component_subscribe($$self, rule, (value) => $$invalidate(2, $rule = value));
  function handleSave() {
    var _a, _b, _c, _d, _e, _f, _g, _h;
    if (!$rule) {
      return;
    }
    const data = {
      id: $rule.id,
      title: ((_a = $rule.title) == null ? void 0 : _a.value) ?? wp.i18n.__("New rule", "leat"),
      label: $rule.label.value,
      status: $rule.status.value,
      selectedProducts: (_b = $rule == null ? void 0 : $rule.selectedProducts) == null ? void 0 : _b.value,
      discountValue: (_c = $rule == null ? void 0 : $rule.discountValue) == null ? void 0 : _c.value,
      discountType: (_d = $rule == null ? void 0 : $rule.discountType) == null ? void 0 : _d.value,
      minimumPurchaseAmount: (_e = $rule == null ? void 0 : $rule.minimumPurchaseAmount) == null ? void 0 : _e.value,
      voucherLimit: (_f = $rule == null ? void 0 : $rule.voucherLimit) == null ? void 0 : _f.value,
      limitPerContact: (_g = $rule == null ? void 0 : $rule.limitPerContact) == null ? void 0 : _g.value,
      individualUse: (_h = $rule == null ? void 0 : $rule.individualUse) == null ? void 0 : _h.value
    };
    $mutate.mutate(data, {
      onSuccess: () => {
        client.invalidateQueries({ queryKey: ["sync-vouchers"] });
      }
    });
  }
  const click_handler2 = () => navigate("/promotions");
  function settingsinput0_value_binding(value) {
    if ($$self.$$.not_equal($rule.title.value, value)) {
      $rule.title.value = value;
      rule.set($rule);
    }
  }
  function settingstranslateableinput_value_binding(value) {
    if ($$self.$$.not_equal($rule.label.value, value)) {
      $rule.label.value = value;
      rule.set($rule);
    }
  }
  function settingsinput1_value_binding(value) {
    if ($$self.$$.not_equal($rule.voucherLimit.value, value)) {
      $rule.voucherLimit.value = value;
      rule.set($rule);
    }
  }
  function settingsinput2_value_binding(value) {
    if ($$self.$$.not_equal($rule.redemptionsPerVoucher.value, value)) {
      $rule.redemptionsPerVoucher.value = value;
      rule.set($rule);
    }
  }
  function settingsinput3_value_binding(value) {
    if ($$self.$$.not_equal($rule.limitPerContact.value, value)) {
      $rule.limitPerContact.value = value;
      rule.set($rule);
    }
  }
  function settingsinput4_value_binding(value) {
    if ($$self.$$.not_equal($rule.minimumPurchaseAmount.value, value)) {
      $rule.minimumPurchaseAmount.value = value;
      rule.set($rule);
    }
  }
  function settingsswitch_value_binding(value) {
    if ($$self.$$.not_equal($rule.individualUse.value, value)) {
      $rule.individualUse.value = value;
      rule.set($rule);
    }
  }
  function promotionruleproductdiscountfields_discountType_binding(value) {
    if ($$self.$$.not_equal($rule.discountType, value)) {
      $rule.discountType = value;
      rule.set($rule);
    }
  }
  function promotionruleproductdiscountfields_discountValue_binding(value) {
    if ($$self.$$.not_equal($rule.discountValue, value)) {
      $rule.discountValue = value;
      rule.set($rule);
    }
  }
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal($rule.status.value, value)) {
      $rule.status.value = value;
      rule.set($rule);
    }
  }
  const func_12 = () => service2.syncVouchers($params.id.toString());
  const func_22 = () => service2.getSyncVouchersInformation({ id: $params.id.toString() });
  const func_3 = () => $query.refetch();
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    1) {
      if ($query.data && $query.isSuccess) {
        rule.set($query.data);
      }
    }
  };
  return [
    $query,
    $mutate,
    $rule,
    $params,
    service2,
    navigate,
    params,
    query,
    mutate,
    rule,
    handleSave,
    click_handler2,
    settingsinput0_value_binding,
    settingstranslateableinput_value_binding,
    settingsinput1_value_binding,
    settingsinput2_value_binding,
    settingsinput3_value_binding,
    settingsinput4_value_binding,
    settingsswitch_value_binding,
    promotionruleproductdiscountfields_discountType_binding,
    promotionruleproductdiscountfields_discountValue_binding,
    settingsselect_value_binding,
    func_12,
    func_22,
    func_3
  ];
}
class Page_promotion_rules_id extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$9, create_fragment$9, safe_not_equal, {});
  }
}
function get_each_context$1(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[10] = list[i];
  return child_ctx;
}
function get_each_context_1$1(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[13] = list[i];
  return child_ctx;
}
function create_if_block_1$1(ctx) {
  let div1;
  let div0;
  let h2;
  let t1;
  let p0;
  let t3;
  let p1;
  let t5;
  let card_root0;
  let t6;
  let card_root1;
  let current;
  card_root0 = new Card({
    props: {
      $$slots: { default: [create_default_slot_7] },
      $$scope: { ctx }
    }
  });
  card_root1 = new Card({
    props: {
      class: "col-span-8 sm:order-2 sm:col-span-6",
      $$slots: { default: [create_default_slot$5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      h2 = element("h2");
      h2.textContent = `${wp.i18n.__("Webhooks")}`;
      t1 = space();
      p0 = element("p");
      p0.textContent = `${wp.i18n.__("Webhooks keep your WordPress site automatically synchronized with your Leat loyalty program settings and customer data.")}`;
      t3 = space();
      p1 = element("p");
      p1.textContent = `${wp.i18n.__("When changes are made in your Leat account (like updating a Voucher), webhooks ensure these changes are instantly reflected on your WordPress site.")}`;
      t5 = space();
      create_component(card_root0.$$.fragment);
      t6 = space();
      create_component(card_root1.$$.fragment);
      attr(h2, "class", "mb-3 text-lg font-semibold");
      attr(p0, "class", "mb-2");
      attr(p1, "class", "text-muted-foreground/75 mb-4 text-xs");
      attr(div0, "class", "col-span-8 sm:order-1 sm:col-span-2 sm:mt-2");
      attr(div1, "class", "grid grid-cols-8 gap-6");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      append(div0, h2);
      append(div0, t1);
      append(div0, p0);
      append(div0, t3);
      append(div0, p1);
      append(div0, t5);
      mount_component(card_root0, div0, null);
      append(div1, t6);
      mount_component(card_root1, div1, null);
      current = true;
    },
    p(ctx2, dirty) {
      const card_root0_changes = {};
      if (dirty & /*$$scope, canSync, $syncWebhooksMutation*/
      65542) {
        card_root0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root0.$set(card_root0_changes);
      const card_root1_changes = {};
      if (dirty & /*$$scope, $query, currentUrl*/
      65545) {
        card_root1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_root1.$set(card_root1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_root0.$$.fragment, local);
      transition_in(card_root1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_root0.$$.fragment, local);
      transition_out(card_root1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(card_root0);
      destroy_component(card_root1);
    }
  };
}
function create_if_block$5(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_11(ctx) {
  let t_value = wp.i18n.__("Sync Webhooks", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_10(ctx) {
  let card_title;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_11] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_title.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_title, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      65536) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(card_title, detaching);
    }
  };
}
function create_default_slot_9(ctx) {
  let t_value = wp.i18n.__("Sync Webhooks", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_8(ctx) {
  let button;
  let current;
  button = new Button({
    props: {
      size: "sm",
      variant: "secondary",
      disabled: !/*canSync*/
      ctx[2],
      loading: (
        /*$syncWebhooksMutation*/
        ctx[1].isPending
      ),
      class: "w-full",
      $$slots: { default: [create_default_slot_9] },
      $$scope: { ctx }
    }
  });
  button.$on(
    "click",
    /*click_handler*/
    ctx[7]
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
      if (dirty & /*canSync*/
      4)
        button_changes.disabled = !/*canSync*/
        ctx2[2];
      if (dirty & /*$syncWebhooksMutation*/
      2)
        button_changes.loading = /*$syncWebhooksMutation*/
        ctx2[1].isPending;
      if (dirty & /*$$scope*/
      65536) {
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
function create_default_slot_7(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      $$slots: { default: [create_default_slot_10] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_8] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      65536) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, canSync, $syncWebhooksMutation*/
      65542) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_default_slot_6(ctx) {
  let t_value = wp.i18n.__("Active Webhooks", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_5(ctx) {
  let t_value = wp.i18n.__("List of currently configured webhooks for your store.", "leat") + "";
  let t;
  return {
    c() {
      t = text(t_value);
    },
    m(target, anchor) {
      insert(target, t, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_4$1(ctx) {
  let div;
  let card_title;
  let t;
  let card_description;
  let current;
  card_title = new Card_title({
    props: {
      $$slots: { default: [create_default_slot_6] },
      $$scope: { ctx }
    }
  });
  card_description = new Card_description({
    props: {
      $$slots: { default: [create_default_slot_5] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(card_title.$$.fragment);
      t = space();
      create_component(card_description.$$.fragment);
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(card_title, div, null);
      append(div, t);
      mount_component(card_description, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const card_title_changes = {};
      if (dirty & /*$$scope*/
      65536) {
        card_title_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_title.$set(card_title_changes);
      const card_description_changes = {};
      if (dirty & /*$$scope*/
      65536) {
        card_description_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_description.$set(card_description_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_title.$$.fragment, local);
      transition_in(card_description.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_title.$$.fragment, local);
      transition_out(card_description.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(card_title);
      destroy_component(card_description);
    }
  };
}
function create_if_block_4(ctx) {
  let alert;
  let current;
  alert = new Alert({
    props: {
      class: "mb-4",
      description: wp.i18n.__(`Required webhook "${formatWebhookName(
        /*required_webhook*/
        ctx[13].name
      )}" is missing. Please resync your webhooks.`, "leat-crm"),
      type: "error"
    }
  });
  return {
    c() {
      create_component(alert.$$.fragment);
    },
    m(target, anchor) {
      mount_component(alert, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const alert_changes = {};
      if (dirty & /*$query*/
      1)
        alert_changes.description = wp.i18n.__(`Required webhook "${formatWebhookName(
          /*required_webhook*/
          ctx2[13].name
        )}" is missing. Please resync your webhooks.`, "leat-crm");
      alert.$set(alert_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(alert, detaching);
    }
  };
}
function create_each_block_1$1(ctx) {
  var _a;
  let show_if = !/*$query*/
  (((_a = ctx[0].data) == null ? void 0 : _a.webhooks) || []).some(func2);
  let if_block_anchor;
  let current;
  function func2(...args) {
    return (
      /*func*/
      ctx[6](
        /*required_webhook*/
        ctx[13],
        ...args
      )
    );
  }
  let if_block = show_if && create_if_block_4(ctx);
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
    p(new_ctx, dirty) {
      var _a2;
      ctx = new_ctx;
      if (dirty & /*$query*/
      1)
        show_if = !/*$query*/
        (((_a2 = ctx[0].data) == null ? void 0 : _a2.webhooks) || []).some(func2);
      if (show_if) {
        if (if_block) {
          if_block.p(ctx, dirty);
          if (dirty & /*$query*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_4(ctx);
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
function create_else_block$2(ctx) {
  var _a;
  let div;
  let current;
  let each_value = ensure_array_like(
    /*$query*/
    ((_a = ctx[0].data) == null ? void 0 : _a.webhooks) ?? []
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
      div = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div, "class", "space-y-4");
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
      var _a2;
      if (dirty & /*$query, currentUrl, formatWebhookName*/
      9) {
        each_value = ensure_array_like(
          /*$query*/
          ((_a2 = ctx2[0].data) == null ? void 0 : _a2.webhooks) ?? []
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
function create_if_block_2$1(ctx) {
  let div;
  return {
    c() {
      div = element("div");
      div.textContent = `${wp.i18n.__("No webhooks configured.", "leat")}`;
      attr(div, "class", "text-muted-foreground text-sm");
    },
    m(target, anchor) {
      insert(target, div, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(div);
      }
    }
  };
}
function create_if_block_3(ctx) {
  let div;
  let alerttriangle;
  let t0;
  let span;
  let current;
  alerttriangle = new AlertTriangle({ props: { class: "h-4 w-4" } });
  return {
    c() {
      div = element("div");
      create_component(alerttriangle.$$.fragment);
      t0 = space();
      span = element("span");
      span.textContent = `${wp.i18n.__("URL doesn't match current site URL", "leat")}`;
      attr(span, "class", "text-xs");
      attr(div, "class", "text-warning flex items-center gap-2");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(alerttriangle, div, null);
      append(div, t0);
      append(div, span);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(alerttriangle.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alerttriangle.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(alerttriangle);
    }
  };
}
function create_default_slot_3$1(ctx) {
  let t_value = (
    /*webhook*/
    ctx[10].status + ""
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
      if (dirty & /*$query*/
      1 && t_value !== (t_value = /*webhook*/
      ctx2[10].status + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_default_slot_2$3(ctx) {
  let t_value = (
    /*webhook*/
    ctx[10].event_type + ""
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
      if (dirty & /*$query*/
      1 && t_value !== (t_value = /*webhook*/
      ctx2[10].event_type + ""))
        set_data(t, t_value);
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
    }
  };
}
function create_each_block$1(ctx) {
  let div4;
  let div2;
  let div1;
  let h4;
  let t0_value = formatWebhookName(
    /*webhook*/
    ctx[10].name
  ) + "";
  let t0;
  let t1;
  let p;
  let t2_value = (
    /*webhook*/
    ctx[10].url + ""
  );
  let t2;
  let t3;
  let div0;
  let show_if = !/*webhook*/
  ctx[10].url.startsWith(
    /*currentUrl*/
    ctx[3]
  );
  let t4;
  let badge0;
  let t5;
  let div3;
  let badge1;
  let t6;
  let current;
  let if_block = show_if && create_if_block_3();
  badge0 = new Badge({
    props: {
      variant: (
        /*webhook*/
        ctx[10].status === "active" ? "default" : "secondary"
      ),
      $$slots: { default: [create_default_slot_3$1] },
      $$scope: { ctx }
    }
  });
  badge1 = new Badge({
    props: {
      variant: "outline",
      $$slots: { default: [create_default_slot_2$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div4 = element("div");
      div2 = element("div");
      div1 = element("div");
      h4 = element("h4");
      t0 = text(t0_value);
      t1 = space();
      p = element("p");
      t2 = text(t2_value);
      t3 = space();
      div0 = element("div");
      if (if_block)
        if_block.c();
      t4 = space();
      create_component(badge0.$$.fragment);
      t5 = space();
      div3 = element("div");
      create_component(badge1.$$.fragment);
      t6 = space();
      attr(h4, "class", "font-medium");
      attr(p, "class", "text-muted-foreground break-all text-sm");
      attr(div0, "class", "mt-2 space-y-2");
      attr(div1, "class", "space-y-1");
      attr(div2, "class", "flex items-start justify-between");
      attr(div3, "class", "mt-2");
      attr(div4, "class", "rounded-lg border p-4");
    },
    m(target, anchor) {
      insert(target, div4, anchor);
      append(div4, div2);
      append(div2, div1);
      append(div1, h4);
      append(h4, t0);
      append(div1, t1);
      append(div1, p);
      append(p, t2);
      append(div1, t3);
      append(div1, div0);
      if (if_block)
        if_block.m(div0, null);
      append(div2, t4);
      mount_component(badge0, div2, null);
      append(div4, t5);
      append(div4, div3);
      mount_component(badge1, div3, null);
      append(div4, t6);
      current = true;
    },
    p(ctx2, dirty) {
      if ((!current || dirty & /*$query*/
      1) && t0_value !== (t0_value = formatWebhookName(
        /*webhook*/
        ctx2[10].name
      ) + ""))
        set_data(t0, t0_value);
      if ((!current || dirty & /*$query*/
      1) && t2_value !== (t2_value = /*webhook*/
      ctx2[10].url + ""))
        set_data(t2, t2_value);
      if (dirty & /*$query, currentUrl*/
      9)
        show_if = !/*webhook*/
        ctx2[10].url.startsWith(
          /*currentUrl*/
          ctx2[3]
        );
      if (show_if) {
        if (if_block) {
          if (dirty & /*$query, currentUrl*/
          9) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block_3();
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
      const badge0_changes = {};
      if (dirty & /*$query*/
      1)
        badge0_changes.variant = /*webhook*/
        ctx2[10].status === "active" ? "default" : "secondary";
      if (dirty & /*$$scope, $query*/
      65537) {
        badge0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge0.$set(badge0_changes);
      const badge1_changes = {};
      if (dirty & /*$$scope, $query*/
      65537) {
        badge1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      badge1.$set(badge1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      transition_in(badge0.$$.fragment, local);
      transition_in(badge1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      transition_out(badge0.$$.fragment, local);
      transition_out(badge1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div4);
      }
      if (if_block)
        if_block.d();
      destroy_component(badge0);
      destroy_component(badge1);
    }
  };
}
function create_default_slot_1$3(ctx) {
  var _a;
  let t;
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  let each_value_1 = ensure_array_like(Object.values(
    /*$query*/
    ((_a = ctx[0].data) == null ? void 0 : _a.required_webhooks) || {}
  ));
  let each_blocks = [];
  for (let i = 0; i < each_value_1.length; i += 1) {
    each_blocks[i] = create_each_block_1$1(get_each_context_1$1(ctx, each_value_1, i));
  }
  const out = (i) => transition_out(each_blocks[i], 1, 1, () => {
    each_blocks[i] = null;
  });
  const if_block_creators = [create_if_block_2$1, create_else_block$2];
  const if_blocks = [];
  function select_block_type_1(ctx2, dirty) {
    var _a2;
    if (
      /*$query*/
      ((_a2 = ctx2[0].data) == null ? void 0 : _a2.webhooks.length) === 0
    )
      return 0;
    return 1;
  }
  current_block_type_index = select_block_type_1(ctx);
  if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  return {
    c() {
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      t = space();
      if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(target, anchor);
        }
      }
      insert(target, t, anchor);
      if_blocks[current_block_type_index].m(target, anchor);
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      var _a2;
      if (dirty & /*formatWebhookName, Object, $query*/
      1) {
        each_value_1 = ensure_array_like(Object.values(
          /*$query*/
          ((_a2 = ctx2[0].data) == null ? void 0 : _a2.required_webhooks) || {}
        ));
        let i;
        for (i = 0; i < each_value_1.length; i += 1) {
          const child_ctx = get_each_context_1$1(ctx2, each_value_1, i);
          if (each_blocks[i]) {
            each_blocks[i].p(child_ctx, dirty);
            transition_in(each_blocks[i], 1);
          } else {
            each_blocks[i] = create_each_block_1$1(child_ctx);
            each_blocks[i].c();
            transition_in(each_blocks[i], 1);
            each_blocks[i].m(t.parentNode, t);
          }
        }
        group_outros();
        for (i = each_value_1.length; i < each_blocks.length; i += 1) {
          out(i);
        }
        check_outros();
      }
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type_1(ctx2);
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
      for (let i = 0; i < each_value_1.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      transition_in(if_block);
      current = true;
    },
    o(local) {
      each_blocks = each_blocks.filter(Boolean);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      transition_out(if_block);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
        detach(if_block_anchor);
      }
      destroy_each(each_blocks, detaching);
      if_blocks[current_block_type_index].d(detaching);
    }
  };
}
function create_default_slot$5(ctx) {
  let card_header;
  let t;
  let card_content;
  let current;
  card_header = new Card_header({
    props: {
      class: "flex flex-row items-center justify-between",
      $$slots: { default: [create_default_slot_4$1] },
      $$scope: { ctx }
    }
  });
  card_content = new Card_content({
    props: {
      $$slots: { default: [create_default_slot_1$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(card_header.$$.fragment);
      t = space();
      create_component(card_content.$$.fragment);
    },
    m(target, anchor) {
      mount_component(card_header, target, anchor);
      insert(target, t, anchor);
      mount_component(card_content, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const card_header_changes = {};
      if (dirty & /*$$scope*/
      65536) {
        card_header_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_header.$set(card_header_changes);
      const card_content_changes = {};
      if (dirty & /*$$scope, $query, currentUrl*/
      65545) {
        card_content_changes.$$scope = { dirty, ctx: ctx2 };
      }
      card_content.$set(card_content_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(card_header.$$.fragment, local);
      transition_in(card_content.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(card_header.$$.fragment, local);
      transition_out(card_content.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(card_header, detaching);
      destroy_component(card_content, detaching);
    }
  };
}
function create_fragment$8(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$5, create_if_block_1$1];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isSuccess
    )
      return 1;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
function formatWebhookName(name) {
  return name.replace("WordPress:", "").trim();
}
function instance$8($$self, $$props, $$invalidate) {
  var _a;
  let currentUrl;
  let canSync;
  let $query;
  let $syncWebhooksMutation;
  const service2 = new SettingsAdminService();
  const client = useQueryClient();
  const query = createQuery({
    queryKey: [QueryKeys.webhooks],
    queryFn: async () => await service2.getWebhooks()
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  const syncWebhooksMutation = createMutation({
    mutationFn: async () => await service2.syncWebhooks(),
    mutationKey: [MutationKeys.syncWebhooks],
    onSuccess: () => {
      client.invalidateQueries({ queryKey: [QueryKeys.webhooks] });
    }
  });
  component_subscribe($$self, syncWebhooksMutation, (value) => $$invalidate(1, $syncWebhooksMutation = value));
  const func2 = (required_webhook, webhook) => webhook.event_type === required_webhook.event_type && webhook.name === required_webhook.name;
  const click_handler2 = () => $syncWebhooksMutation.mutate();
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$syncWebhooksMutation, $query*/
    3) {
      $$invalidate(2, canSync = !$syncWebhooksMutation.isPending && !$query.isLoading);
    }
  };
  $$invalidate(3, currentUrl = ((_a = window.leatWcSettings) == null ? void 0 : _a.homeUrl) ?? "");
  return [
    $query,
    $syncWebhooksMutation,
    canSync,
    currentUrl,
    query,
    syncWebhooksMutation,
    func2,
    click_handler2
  ];
}
class Page_webhooks extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$8, create_fragment$8, safe_not_equal, {});
  }
}
function createHashSource() {
  const history2 = createHashHistory();
  let listeners = [];
  history2.listen((location) => {
    if (history2.action === Action.Pop) {
      listeners.forEach((listener) => listener(location));
    }
  });
  return {
    get location() {
      return history2.location;
    },
    addEventListener(name, handler) {
      if (name !== "popstate")
        return;
      listeners.push(handler);
    },
    removeEventListener(name, handler) {
      if (name !== "popstate")
        return;
      listeners = listeners.filter((fn) => fn !== handler);
    },
    history: {
      get state() {
        return history2.location.state;
      },
      pushState(state, title, uri) {
        history2.push(uri, state);
      },
      replaceState(state, title, uri) {
        history2.replace(uri, state);
      },
      go(to) {
        history2.go(to);
      }
    }
  };
}
const history = createHistory(createHashSource());
function create_else_block$1(ctx) {
  let a;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[6],
    null
  );
  return {
    c() {
      a = element("a");
      if (default_slot)
        default_slot.c();
      attr(
        a,
        "href",
        /*href*/
        ctx[0]
      );
      attr(
        a,
        "target",
        /*target*/
        ctx[1]
      );
      attr(
        a,
        "class",
        /*classes*/
        ctx[3]
      );
    },
    m(target, anchor) {
      insert(target, a, anchor);
      if (default_slot) {
        default_slot.m(a, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        64)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[6],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[6]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[6],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (!current || dirty & /*href*/
      1) {
        attr(
          a,
          "href",
          /*href*/
          ctx2[0]
        );
      }
      if (!current || dirty & /*target*/
      2) {
        attr(
          a,
          "target",
          /*target*/
          ctx2[1]
        );
      }
      if (!current || dirty & /*classes*/
      8) {
        attr(
          a,
          "class",
          /*classes*/
          ctx2[3]
        );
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
        detach(a);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_if_block$4(ctx) {
  let link;
  let current;
  link = new Link({
    props: {
      to: (
        /*href*/
        ctx[0]
      ),
      class: (
        /*classes*/
        ctx[3]
      ),
      $$slots: { default: [create_default_slot$4] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(link.$$.fragment);
    },
    m(target, anchor) {
      mount_component(link, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const link_changes = {};
      if (dirty & /*href*/
      1)
        link_changes.to = /*href*/
        ctx2[0];
      if (dirty & /*classes*/
      8)
        link_changes.class = /*classes*/
        ctx2[3];
      if (dirty & /*$$scope*/
      64) {
        link_changes.$$scope = { dirty, ctx: ctx2 };
      }
      link.$set(link_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(link.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(link.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(link, detaching);
    }
  };
}
function create_default_slot$4(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[6],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        64)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[6],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[6]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[6],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$7(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$4, create_else_block$1];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*type*/
      ctx2[2] === "link" && /*href*/
      ctx2[0]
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
    p(ctx2, [dirty]) {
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
function instance$7($$self, $$props, $$invalidate) {
  let classes;
  let { $$slots: slots = {}, $$scope } = $$props;
  let { href = void 0 } = $$props;
  let { target = void 0 } = $$props;
  let { active = false } = $$props;
  let { type = "link" } = $$props;
  $$self.$$set = ($$props2) => {
    if ("href" in $$props2)
      $$invalidate(0, href = $$props2.href);
    if ("target" in $$props2)
      $$invalidate(1, target = $$props2.target);
    if ("active" in $$props2)
      $$invalidate(4, active = $$props2.active);
    if ("type" in $$props2)
      $$invalidate(2, type = $$props2.type);
    if ("$$scope" in $$props2)
      $$invalidate(6, $$scope = $$props2.$$scope);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*active*/
    16) {
      $$invalidate(3, classes = cn("text-secondary-foreground hover:bg-secondary hover:text-secondary-foreground block rounded-md px-3 py-2 text-base font-medium", active && "bg-secondary"));
    }
  };
  return [href, target, type, classes, active, slots, $$scope];
}
class Settings_navigation_link_mobile extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$7, create_fragment$7, safe_not_equal, { href: 0, target: 1, active: 4, type: 2 });
  }
}
function create_else_block(ctx) {
  let a;
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[6],
    null
  );
  return {
    c() {
      a = element("a");
      if (default_slot)
        default_slot.c();
      attr(
        a,
        "href",
        /*href*/
        ctx[0]
      );
      attr(
        a,
        "target",
        /*target*/
        ctx[1]
      );
      attr(
        a,
        "class",
        /*classes*/
        ctx[3]
      );
    },
    m(target, anchor) {
      insert(target, a, anchor);
      if (default_slot) {
        default_slot.m(a, null);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        64)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[6],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[6]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[6],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (!current || dirty & /*href*/
      1) {
        attr(
          a,
          "href",
          /*href*/
          ctx2[0]
        );
      }
      if (!current || dirty & /*target*/
      2) {
        attr(
          a,
          "target",
          /*target*/
          ctx2[1]
        );
      }
      if (!current || dirty & /*classes*/
      8) {
        attr(
          a,
          "class",
          /*classes*/
          ctx2[3]
        );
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
        detach(a);
      }
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_if_block$3(ctx) {
  let link;
  let current;
  link = new Link({
    props: {
      to: (
        /*href*/
        ctx[0]
      ),
      class: (
        /*classes*/
        ctx[3]
      ),
      $$slots: { default: [create_default_slot$3] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(link.$$.fragment);
    },
    m(target, anchor) {
      mount_component(link, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const link_changes = {};
      if (dirty & /*href*/
      1)
        link_changes.to = /*href*/
        ctx2[0];
      if (dirty & /*classes*/
      8)
        link_changes.class = /*classes*/
        ctx2[3];
      if (dirty & /*$$scope*/
      64) {
        link_changes.$$scope = { dirty, ctx: ctx2 };
      }
      link.$set(link_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(link.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(link.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(link, detaching);
    }
  };
}
function create_default_slot$3(ctx) {
  let current;
  const default_slot_template = (
    /*#slots*/
    ctx[5].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[6],
    null
  );
  return {
    c() {
      if (default_slot)
        default_slot.c();
    },
    m(target, anchor) {
      if (default_slot) {
        default_slot.m(target, anchor);
      }
      current = true;
    },
    p(ctx2, dirty) {
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        64)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[6],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[6]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[6],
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
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function create_fragment$6(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block$3, create_else_block];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*type*/
      ctx2[2] === "link" && /*href*/
      ctx2[0]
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
    p(ctx2, [dirty]) {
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
function instance$6($$self, $$props, $$invalidate) {
  let classes;
  let { $$slots: slots = {}, $$scope } = $$props;
  let { href = void 0 } = $$props;
  let { target = void 0 } = $$props;
  let { active = false } = $$props;
  let { type = "link" } = $$props;
  $$self.$$set = ($$props2) => {
    if ("href" in $$props2)
      $$invalidate(0, href = $$props2.href);
    if ("target" in $$props2)
      $$invalidate(1, target = $$props2.target);
    if ("active" in $$props2)
      $$invalidate(4, active = $$props2.active);
    if ("type" in $$props2)
      $$invalidate(2, type = $$props2.type);
    if ("$$scope" in $$props2)
      $$invalidate(6, $$scope = $$props2.$$scope);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*active*/
    16) {
      $$invalidate(3, classes = cn("text-[13px]] flex items-center  overflow-hidden rounded-full px-2.5 py-1 font-medium hover:bg-white/15", active ? "bg-white/20 text-white hover:text-white" : "bg-transparent text-white hover:bg-white/20 hover:text-white"));
    }
  };
  return [href, target, type, classes, active, slots, $$scope];
}
class Settings_navigation_link extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$6, create_fragment$6, safe_not_equal, { href: 0, target: 1, active: 4, type: 2 });
  }
}
const headerLinks = [
  {
    href: "/",
    label: wp.i18n.__("General", "leat-crm"),
    type: "link"
  },
  {
    href: "/loyalty-program",
    label: wp.i18n.__("Loyalty Program", "leat-crm"),
    type: "link"
  },
  {
    href: "/promotions",
    label: wp.i18n.__("Promotions", "leat"),
    type: "link"
  },
  {
    href: "/giftcards",
    label: wp.i18n.__("Giftcards", "leat-crm"),
    type: "link"
  },
  {
    href: "/prepaid",
    label: wp.i18n.__("Prepaid", "leat-crm"),
    type: "link"
  },
  {
    href: "/dashboard",
    label: wp.i18n.__("Customer Dashboard", "leat-crm"),
    type: "link"
  },
  {
    href: "/webhooks",
    label: wp.i18n.__("Webhooks", "leat"),
    type: "link"
  }
];
function get_each_context(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[5] = list[i].href;
  child_ctx[6] = list[i].label;
  child_ctx[7] = list[i].target;
  child_ctx[8] = list[i].type;
  child_ctx[10] = i;
  return child_ctx;
}
function get_each_context_1(ctx, list, i) {
  const child_ctx = ctx.slice();
  child_ctx[5] = list[i].href;
  child_ctx[6] = list[i].label;
  child_ctx[7] = list[i].target;
  child_ctx[8] = list[i].type;
  child_ctx[10] = i;
  return child_ctx;
}
function create_default_slot_2$2(ctx) {
  let logo;
  let current;
  logo = new Settings_logo({ props: { style: "dark" } });
  return {
    c() {
      create_component(logo.$$.fragment);
    },
    m(target, anchor) {
      mount_component(logo, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(logo.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(logo.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(logo, detaching);
    }
  };
}
function create_default_slot_1$2(ctx) {
  let t0;
  let t1;
  return {
    c() {
      t0 = text(
        /*label*/
        ctx[6]
      );
      t1 = space();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
    }
  };
}
function create_each_block_1(key_1, ctx) {
  let first;
  let navigationlink;
  let current;
  navigationlink = new Settings_navigation_link({
    props: {
      href: (
        /*href*/
        ctx[5]
      ),
      target: (
        /*target*/
        ctx[7]
      ),
      type: (
        /*type*/
        ctx[8]
      ),
      active: (
        /*$location*/
        ctx[1].pathname === /*href*/
        ctx[5]
      ),
      $$slots: { default: [create_default_slot_1$2] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(navigationlink.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(navigationlink, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const navigationlink_changes = {};
      if (dirty & /*$location*/
      2)
        navigationlink_changes.active = /*$location*/
        ctx[1].pathname === /*href*/
        ctx[5];
      if (dirty & /*$$scope*/
      4096) {
        navigationlink_changes.$$scope = { dirty, ctx };
      }
      navigationlink.$set(navigationlink_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(navigationlink.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(navigationlink.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(navigationlink, detaching);
    }
  };
}
function create_default_slot$2(ctx) {
  let t0;
  let t1;
  return {
    c() {
      t0 = text(
        /*label*/
        ctx[6]
      );
      t1 = space();
    },
    m(target, anchor) {
      insert(target, t0, anchor);
      insert(target, t1, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
    }
  };
}
function create_each_block(key_1, ctx) {
  let first;
  let navigationlinkmobile;
  let current;
  navigationlinkmobile = new Settings_navigation_link_mobile({
    props: {
      href: (
        /*href*/
        ctx[5]
      ),
      target: (
        /*target*/
        ctx[7]
      ),
      type: (
        /*type*/
        ctx[8]
      ),
      active: (
        /*$location*/
        ctx[1].pathname === /*href*/
        ctx[5]
      ),
      $$slots: { default: [create_default_slot$2] },
      $$scope: { ctx }
    }
  });
  return {
    key: key_1,
    first: null,
    c() {
      first = empty();
      create_component(navigationlinkmobile.$$.fragment);
      this.first = first;
    },
    m(target, anchor) {
      insert(target, first, anchor);
      mount_component(navigationlinkmobile, target, anchor);
      current = true;
    },
    p(new_ctx, dirty) {
      ctx = new_ctx;
      const navigationlinkmobile_changes = {};
      if (dirty & /*$location*/
      2)
        navigationlinkmobile_changes.active = /*$location*/
        ctx[1].pathname === /*href*/
        ctx[5];
      if (dirty & /*$$scope*/
      4096) {
        navigationlinkmobile_changes.$$scope = { dirty, ctx };
      }
      navigationlinkmobile.$set(navigationlinkmobile_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(navigationlinkmobile.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(navigationlinkmobile.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(first);
      }
      destroy_component(navigationlinkmobile, detaching);
    }
  };
}
function create_fragment$5(ctx) {
  let header;
  let div13;
  let div12;
  let div1;
  let div0;
  let link;
  let t0;
  let nav;
  let each_blocks_1 = [];
  let each0_lookup = /* @__PURE__ */ new Map();
  let t1;
  let div2;
  let button0;
  let span0;
  let t3;
  let svg0;
  let path0;
  let t4;
  let div11;
  let div3;
  let t5;
  let div10;
  let div9;
  let div8;
  let div6;
  let div4;
  let logo;
  let t6;
  let div5;
  let button1;
  let t9;
  let div7;
  let each_blocks = [];
  let each1_lookup = /* @__PURE__ */ new Map();
  let div11_class_value;
  let current;
  let mounted;
  let dispose;
  link = new Link({
    props: {
      to: "/",
      $$slots: { default: [create_default_slot_2$2] },
      $$scope: { ctx }
    }
  });
  let each_value_1 = ensure_array_like(headerLinks);
  const get_key = (ctx2) => (
    /*index*/
    ctx2[10]
  );
  for (let i = 0; i < each_value_1.length; i += 1) {
    let child_ctx = get_each_context_1(ctx, each_value_1, i);
    let key = get_key(child_ctx);
    each0_lookup.set(key, each_blocks_1[i] = create_each_block_1(key, child_ctx));
  }
  logo = new Settings_logo({});
  let each_value = ensure_array_like(headerLinks);
  const get_key_1 = (ctx2) => (
    /*index*/
    ctx2[10]
  );
  for (let i = 0; i < each_value.length; i += 1) {
    let child_ctx = get_each_context(ctx, each_value, i);
    let key = get_key_1(child_ctx);
    each1_lookup.set(key, each_blocks[i] = create_each_block(key, child_ctx));
  }
  return {
    c() {
      header = element("header");
      div13 = element("div");
      div12 = element("div");
      div1 = element("div");
      div0 = element("div");
      create_component(link.$$.fragment);
      t0 = space();
      nav = element("nav");
      for (let i = 0; i < each_blocks_1.length; i += 1) {
        each_blocks_1[i].c();
      }
      t1 = space();
      div2 = element("div");
      button0 = element("button");
      span0 = element("span");
      span0.textContent = "Open main menu";
      t3 = space();
      svg0 = svg_element("svg");
      path0 = svg_element("path");
      t4 = space();
      div11 = element("div");
      div3 = element("div");
      t5 = space();
      div10 = element("div");
      div9 = element("div");
      div8 = element("div");
      div6 = element("div");
      div4 = element("div");
      create_component(logo.$$.fragment);
      t6 = space();
      div5 = element("div");
      button1 = element("button");
      button1.innerHTML = `<span class="sr-only">Close menu</span> <svg class="h-6 w-6" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>`;
      t9 = space();
      div7 = element("div");
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].c();
      }
      attr(div0, "class", "flex flex-shrink-0 items-center");
      attr(nav, "aria-label", "Global");
      attr(nav, "class", "hidden xl:ml-6 xl:flex xl:items-center xl:space-x-2");
      attr(div1, "class", "flex px-2 xl:px-0");
      attr(span0, "class", "sr-only");
      attr(path0, "stroke-linecap", "round");
      attr(path0, "stroke-linejoin", "round");
      attr(path0, "d", "M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5");
      attr(svg0, "class", "block h-6 w-6");
      attr(svg0, "xmlns", "http://www.w3.org/2000/svg");
      attr(svg0, "fill", "none");
      attr(svg0, "viewBox", "0 0 24 24");
      attr(svg0, "stroke-width", "1.5");
      attr(svg0, "stroke", "currentColor");
      attr(svg0, "aria-hidden", "true");
      attr(button0, "type", "button");
      attr(button0, "class", "inline-flex items-center justify-center rounded-md p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500");
      attr(
        button0,
        "aria-expanded",
        /*mobileMenuOpen*/
        ctx[0]
      );
      attr(div2, "class", "flex items-center xl:hidden");
      attr(div3, "class", "fixed inset-0 z-20 bg-black bg-opacity-25");
      attr(div3, "aria-hidden", "true");
      attr(button1, "type", "button");
      attr(button1, "class", "inline-flex items-center justify-center rounded-md bg-white p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-inset focus:ring-blue-500");
      attr(div5, "class", "-mr-2");
      attr(div6, "class", "flex items-center justify-between px-4");
      attr(div7, "class", "mt-3 space-y-1 px-2");
      attr(div8, "class", "pb-2 pt-3");
      attr(div9, "class", "divide-y divide-gray-200 rounded-lg bg-white shadow-lg ring-1 ring-black ring-opacity-5");
      attr(div10, "class", "absolute right-0 top-0 z-30 w-full max-w-none origin-top transform p-2 transition");
      attr(div11, "class", div11_class_value = cn(
        "xl:hidden",
        /*mobileMenuOpen*/
        ctx[0] && "block",
        !/*mobileMenuOpen*/
        ctx[0] && "hidden"
      ));
      attr(div12, "class", "flex h-16 justify-between");
      attr(div13, "class", "app-container");
      attr(header, "class", "bg-leat-darkBlue border-b border-gray-200");
    },
    m(target, anchor) {
      insert(target, header, anchor);
      append(header, div13);
      append(div13, div12);
      append(div12, div1);
      append(div1, div0);
      mount_component(link, div0, null);
      append(div1, t0);
      append(div1, nav);
      for (let i = 0; i < each_blocks_1.length; i += 1) {
        if (each_blocks_1[i]) {
          each_blocks_1[i].m(nav, null);
        }
      }
      append(div12, t1);
      append(div12, div2);
      append(div2, button0);
      append(button0, span0);
      append(button0, t3);
      append(button0, svg0);
      append(svg0, path0);
      append(div12, t4);
      append(div12, div11);
      append(div11, div3);
      append(div11, t5);
      append(div11, div10);
      append(div10, div9);
      append(div9, div8);
      append(div8, div6);
      append(div6, div4);
      mount_component(logo, div4, null);
      append(div6, t6);
      append(div6, div5);
      append(div5, button1);
      append(div8, t9);
      append(div8, div7);
      for (let i = 0; i < each_blocks.length; i += 1) {
        if (each_blocks[i]) {
          each_blocks[i].m(div7, null);
        }
      }
      current = true;
      if (!mounted) {
        dispose = [
          listen(
            button0,
            "click",
            /*click_handler*/
            ctx[3]
          ),
          listen(
            button1,
            "click",
            /*click_handler_1*/
            ctx[4]
          )
        ];
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      const link_changes = {};
      if (dirty & /*$$scope*/
      4096) {
        link_changes.$$scope = { dirty, ctx: ctx2 };
      }
      link.$set(link_changes);
      if (dirty & /*$location*/
      2) {
        each_value_1 = ensure_array_like(headerLinks);
        group_outros();
        each_blocks_1 = update_keyed_each(each_blocks_1, dirty, get_key, 1, ctx2, each_value_1, each0_lookup, nav, outro_and_destroy_block, create_each_block_1, null, get_each_context_1);
        check_outros();
      }
      if (!current || dirty & /*mobileMenuOpen*/
      1) {
        attr(
          button0,
          "aria-expanded",
          /*mobileMenuOpen*/
          ctx2[0]
        );
      }
      if (dirty & /*$location*/
      2) {
        each_value = ensure_array_like(headerLinks);
        group_outros();
        each_blocks = update_keyed_each(each_blocks, dirty, get_key_1, 1, ctx2, each_value, each1_lookup, div7, outro_and_destroy_block, create_each_block, null, get_each_context);
        check_outros();
      }
      if (!current || dirty & /*mobileMenuOpen*/
      1 && div11_class_value !== (div11_class_value = cn(
        "xl:hidden",
        /*mobileMenuOpen*/
        ctx2[0] && "block",
        !/*mobileMenuOpen*/
        ctx2[0] && "hidden"
      ))) {
        attr(div11, "class", div11_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(link.$$.fragment, local);
      for (let i = 0; i < each_value_1.length; i += 1) {
        transition_in(each_blocks_1[i]);
      }
      transition_in(logo.$$.fragment, local);
      for (let i = 0; i < each_value.length; i += 1) {
        transition_in(each_blocks[i]);
      }
      current = true;
    },
    o(local) {
      transition_out(link.$$.fragment, local);
      for (let i = 0; i < each_blocks_1.length; i += 1) {
        transition_out(each_blocks_1[i]);
      }
      transition_out(logo.$$.fragment, local);
      for (let i = 0; i < each_blocks.length; i += 1) {
        transition_out(each_blocks[i]);
      }
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(header);
      }
      destroy_component(link);
      for (let i = 0; i < each_blocks_1.length; i += 1) {
        each_blocks_1[i].d();
      }
      destroy_component(logo);
      for (let i = 0; i < each_blocks.length; i += 1) {
        each_blocks[i].d();
      }
      mounted = false;
      run_all(dispose);
    }
  };
}
function instance$5($$self, $$props, $$invalidate) {
  let $location;
  const location = useLocation();
  component_subscribe($$self, location, (value) => $$invalidate(1, $location = value));
  let mobileMenuOpen = false;
  onMount(() => {
    location.subscribe(() => {
      $$invalidate(0, mobileMenuOpen = false);
    });
  });
  const click_handler2 = () => $$invalidate(0, mobileMenuOpen = !mobileMenuOpen);
  const click_handler_1 = () => $$invalidate(0, mobileMenuOpen = !mobileMenuOpen);
  return [mobileMenuOpen, $location, location, click_handler2, click_handler_1];
}
class Settings_navigation extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$5, create_fragment$5, safe_not_equal, {});
  }
}
const layoutWrapper_svelte_svelte_type_style_lang = "";
function create_if_block$2(ctx) {
  let navigation;
  let current;
  navigation = new Settings_navigation({});
  return {
    c() {
      create_component(navigation.$$.fragment);
    },
    m(target, anchor) {
      mount_component(navigation, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(navigation.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(navigation.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(navigation, detaching);
    }
  };
}
function create_fragment$4(ctx) {
  let main;
  let t;
  let div1;
  let div0;
  let div1_class_value;
  let current;
  let if_block = !/*isOnboarding*/
  ctx[0] && create_if_block$2();
  const default_slot_template = (
    /*#slots*/
    ctx[4].default
  );
  const default_slot = create_slot(
    default_slot_template,
    ctx,
    /*$$scope*/
    ctx[3],
    null
  );
  return {
    c() {
      main = element("main");
      if (if_block)
        if_block.c();
      t = space();
      div1 = element("div");
      div0 = element("div");
      if (default_slot)
        default_slot.c();
      attr(div0, "class", "relative pb-24");
      attr(div1, "class", div1_class_value = null_to_empty(cn(
        "app-container content-container relative",
        /*isOnboarding*/
        ctx[0] ? "mx-auto mt-0" : "mb-16 mt-8"
      )) + " svelte-1ot8wg7");
      attr(main, "class", "layout-container svelte-1ot8wg7");
    },
    m(target, anchor) {
      insert(target, main, anchor);
      if (if_block)
        if_block.m(main, null);
      append(main, t);
      append(main, div1);
      append(div1, div0);
      if (default_slot) {
        default_slot.m(div0, null);
      }
      current = true;
    },
    p(ctx2, [dirty]) {
      if (!/*isOnboarding*/
      ctx2[0]) {
        if (if_block) {
          if (dirty & /*isOnboarding*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$2();
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(main, t);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
      if (default_slot) {
        if (default_slot.p && (!current || dirty & /*$$scope*/
        8)) {
          update_slot_base(
            default_slot,
            default_slot_template,
            ctx2,
            /*$$scope*/
            ctx2[3],
            !current ? get_all_dirty_from_scope(
              /*$$scope*/
              ctx2[3]
            ) : get_slot_changes(
              default_slot_template,
              /*$$scope*/
              ctx2[3],
              dirty,
              null
            ),
            null
          );
        }
      }
      if (!current || dirty & /*isOnboarding*/
      1 && div1_class_value !== (div1_class_value = null_to_empty(cn(
        "app-container content-container relative",
        /*isOnboarding*/
        ctx2[0] ? "mx-auto mt-0" : "mb-16 mt-8"
      )) + " svelte-1ot8wg7")) {
        attr(div1, "class", div1_class_value);
      }
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      transition_in(default_slot, local);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      transition_out(default_slot, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(main);
      }
      if (if_block)
        if_block.d();
      if (default_slot)
        default_slot.d(detaching);
    }
  };
}
function instance$4($$self, $$props, $$invalidate) {
  let isOnboarding;
  let isMissingApiKey;
  let $location;
  let { $$slots: slots = {}, $$scope } = $$props;
  const navigate = useNavigate();
  const location = useLocation();
  component_subscribe($$self, location, (value) => $$invalidate(2, $location = value));
  onMount(() => {
    if (isMissingApiKey) {
      navigate("/onboarding");
    }
  });
  $$self.$$set = ($$props2) => {
    if ("$$scope" in $$props2)
      $$invalidate(3, $$scope = $$props2.$$scope);
  };
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$location*/
    4) {
      $$invalidate(0, isOnboarding = $location.pathname.startsWith("/onboarding"));
    }
  };
  isMissingApiKey = !window.leatMiddlewareConfig.apiKeySet;
  return [isOnboarding, location, $location, $$scope, slots];
}
class Layout_wrapper extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$4, create_fragment$4, safe_not_equal, {});
  }
}
function create_if_block$1(ctx) {
  let alert;
  let current;
  alert = new Alert({
    props: {
      type: "info",
      title: wp.i18n.__("You're all set!"),
      description: wp.i18n.__("You have successfully completed the onboarding process. Make sure you add the [leat_dashboard] shortcode to a page so your customers can start earning and redeeming rewards.")
    }
  });
  return {
    c() {
      create_component(alert.$$.fragment);
    },
    m(target, anchor) {
      mount_component(alert, target, anchor);
      current = true;
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(alert, detaching);
    }
  };
}
function create_fragment$3(ctx) {
  let form;
  let div;
  let t0;
  let settingssectiongeneral;
  let t1;
  let settingsformactions;
  let current;
  let mounted;
  let dispose;
  let if_block = (
    /*onboardingComplete*/
    ctx[0] && create_if_block$1()
  );
  settingssectiongeneral = new Settings_section_general({});
  settingsformactions = new Settings_form_actions({
    props: {
      saving: (
        /*$saveSettingsMutation*/
        ctx[1].isPending
      )
    }
  });
  return {
    c() {
      form = element("form");
      div = element("div");
      if (if_block)
        if_block.c();
      t0 = space();
      create_component(settingssectiongeneral.$$.fragment);
      t1 = space();
      create_component(settingsformactions.$$.fragment);
      attr(div, "class", "grid grid-cols-1 gap-3");
      attr(form, "class", "relative");
      attr(form, "method", "POST");
    },
    m(target, anchor) {
      insert(target, form, anchor);
      append(form, div);
      if (if_block)
        if_block.m(div, null);
      append(div, t0);
      mount_component(settingssectiongeneral, div, null);
      append(div, t1);
      mount_component(settingsformactions, div, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleSubmit*/
          ctx[4]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      if (
        /*onboardingComplete*/
        ctx2[0]
      ) {
        if (if_block) {
          if (dirty & /*onboardingComplete*/
          1) {
            transition_in(if_block, 1);
          }
        } else {
          if_block = create_if_block$1();
          if_block.c();
          transition_in(if_block, 1);
          if_block.m(div, t0);
        }
      } else if (if_block) {
        group_outros();
        transition_out(if_block, 1, 1, () => {
          if_block = null;
        });
        check_outros();
      }
      const settingsformactions_changes = {};
      if (dirty & /*$saveSettingsMutation*/
      2)
        settingsformactions_changes.saving = /*$saveSettingsMutation*/
        ctx2[1].isPending;
      settingsformactions.$set(settingsformactions_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(if_block);
      transition_in(settingssectiongeneral.$$.fragment, local);
      transition_in(settingsformactions.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(if_block);
      transition_out(settingssectiongeneral.$$.fragment, local);
      transition_out(settingsformactions.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(form);
      }
      if (if_block)
        if_block.d();
      destroy_component(settingssectiongeneral);
      destroy_component(settingsformactions);
      mounted = false;
      dispose();
    }
  };
}
function instance$3($$self, $$props, $$invalidate) {
  let onboardingComplete;
  const omit_props_names = [];
  compute_rest_props($$props, omit_props_names);
  let $location;
  let $saveSettingsMutation;
  const location = useLocation();
  component_subscribe($$self, location, (value) => $$invalidate(5, $location = value));
  const client = useQueryClient();
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(1, $saveSettingsMutation = value));
  function handleSubmit(e) {
    e.preventDefault();
    $saveSettingsMutation.mutateAsync(settingsState);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(7, compute_rest_props($$props, omit_props_names));
  };
  $$self.$$.update = () => {
    var _a;
    if ($$self.$$.dirty & /*$location*/
    32) {
      $$invalidate(0, onboardingComplete = ((_a = $location.state) == null ? void 0 : _a.onboarding) === "complete");
    }
  };
  return [
    onboardingComplete,
    $saveSettingsMutation,
    location,
    saveSettingsMutation,
    handleSubmit,
    $location
  ];
}
class Page_general_settings extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$3, create_fragment$3, safe_not_equal, {});
  }
}
const global = "";
function create_if_block_2(ctx) {
  let div;
  let settingssection0;
  let t;
  let settingssection1;
  let current;
  settingssection0 = new Settings_section({
    props: {
      title: wp.i18n.__("Selling Prepaid"),
      $$slots: { default: [create_default_slot_2$1] },
      $$scope: { ctx }
    }
  });
  settingssection1 = new Settings_section({
    props: {
      title: wp.i18n.__("Redeeming Prepaid"),
      $$slots: { default: [create_default_slot$1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(settingssection0.$$.fragment);
      t = space();
      create_component(settingssection1.$$.fragment);
      attr(div, "class", "grid grid-cols-2 gap-4");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(settingssection0, div, null);
      append(div, t);
      mount_component(settingssection1, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingssection0_changes = {};
      if (dirty & /*$$scope, $settingsState*/
      66) {
        settingssection0_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection0.$set(settingssection0_changes);
      const settingssection1_changes = {};
      if (dirty & /*$$scope*/
      64) {
        settingssection1_changes.$$scope = { dirty, ctx: ctx2 };
      }
      settingssection1.$set(settingssection1_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssection0.$$.fragment, local);
      transition_in(settingssection1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssection0.$$.fragment, local);
      transition_out(settingssection1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(settingssection0);
      destroy_component(settingssection1);
    }
  };
}
function create_if_block_1(ctx) {
  let p;
  let t0;
  let t1_value = (
    /*$query*/
    ctx[0].error.message + ""
  );
  let t1;
  return {
    c() {
      p = element("p");
      t0 = text("Error: ");
      t1 = text(t1_value);
    },
    m(target, anchor) {
      insert(target, p, anchor);
      append(p, t0);
      append(p, t1);
    },
    p(ctx2, dirty) {
      if (dirty & /*$query*/
      1 && t1_value !== (t1_value = /*$query*/
      ctx2[0].error.message + ""))
        set_data(t1, t1_value);
    },
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_if_block(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Loading settings")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    i: noop,
    o: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot_2$1(ctx) {
  let div1;
  let div0;
  let settingsselect;
  let updating_value;
  let t;
  let settingscheckboxes;
  let updating_value_1;
  let current;
  const settingsselect_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].prepaid_order_status,
    {
      items: Object.entries(
        /*$settingsState*/
        ctx[1].prepaid_order_status.options
      ).map(func)
    }
  ];
  function settingsselect_value_binding(value) {
    ctx[3](value);
  }
  let settingsselect_props = {};
  for (let i = 0; i < settingsselect_spread_levels.length; i += 1) {
    settingsselect_props = assign(settingsselect_props, settingsselect_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].prepaid_order_status.value !== void 0
  ) {
    settingsselect_props.value = /*$settingsState*/
    ctx[1].prepaid_order_status.value;
  }
  settingsselect = new Settings_select({ props: settingsselect_props });
  binding_callbacks.push(() => bind(settingsselect, "value", settingsselect_value_binding));
  const settingscheckboxes_spread_levels = [
    { class: "pb-4" },
    /*$settingsState*/
    ctx[1].prepaid_withdraw_order_statuses
  ];
  function settingscheckboxes_value_binding(value) {
    ctx[4](value);
  }
  let settingscheckboxes_props = {};
  for (let i = 0; i < settingscheckboxes_spread_levels.length; i += 1) {
    settingscheckboxes_props = assign(settingscheckboxes_props, settingscheckboxes_spread_levels[i]);
  }
  if (
    /*$settingsState*/
    ctx[1].prepaid_withdraw_order_statuses.value !== void 0
  ) {
    settingscheckboxes_props.value = /*$settingsState*/
    ctx[1].prepaid_withdraw_order_statuses.value;
  }
  settingscheckboxes = new Settings_checkboxes({ props: settingscheckboxes_props });
  binding_callbacks.push(() => bind(settingscheckboxes, "value", settingscheckboxes_value_binding));
  return {
    c() {
      div1 = element("div");
      div0 = element("div");
      create_component(settingsselect.$$.fragment);
      t = space();
      create_component(settingscheckboxes.$$.fragment);
      attr(div1, "class", "divide-border w-full divide-y");
    },
    m(target, anchor) {
      insert(target, div1, anchor);
      append(div1, div0);
      mount_component(settingsselect, div0, null);
      append(div0, t);
      mount_component(settingscheckboxes, div0, null);
      current = true;
    },
    p(ctx2, dirty) {
      const settingsselect_changes = dirty & /*$settingsState, Object*/
      2 ? get_spread_update(settingsselect_spread_levels, [
        settingsselect_spread_levels[0],
        dirty & /*$settingsState*/
        2 && get_spread_object(
          /*$settingsState*/
          ctx2[1].prepaid_order_status
        ),
        {
          items: Object.entries(
            /*$settingsState*/
            ctx2[1].prepaid_order_status.options
          ).map(func)
        }
      ]) : {};
      if (!updating_value && dirty & /*$settingsState*/
      2) {
        updating_value = true;
        settingsselect_changes.value = /*$settingsState*/
        ctx2[1].prepaid_order_status.value;
        add_flush_callback(() => updating_value = false);
      }
      settingsselect.$set(settingsselect_changes);
      const settingscheckboxes_changes = dirty & /*$settingsState*/
      2 ? get_spread_update(settingscheckboxes_spread_levels, [
        settingscheckboxes_spread_levels[0],
        get_spread_object(
          /*$settingsState*/
          ctx2[1].prepaid_withdraw_order_statuses
        )
      ]) : {};
      if (!updating_value_1 && dirty & /*$settingsState*/
      2) {
        updating_value_1 = true;
        settingscheckboxes_changes.value = /*$settingsState*/
        ctx2[1].prepaid_withdraw_order_statuses.value;
        add_flush_callback(() => updating_value_1 = false);
      }
      settingscheckboxes.$set(settingscheckboxes_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingsselect.$$.fragment, local);
      transition_in(settingscheckboxes.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingsselect.$$.fragment, local);
      transition_out(settingscheckboxes.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div1);
      }
      destroy_component(settingsselect);
      destroy_component(settingscheckboxes);
    }
  };
}
function create_default_slot_1$1(ctx) {
  let p;
  return {
    c() {
      p = element("p");
      p.textContent = `${wp.i18n.__("Redeeming prepaid is not yet available.", "leat-crm")}`;
    },
    m(target, anchor) {
      insert(target, p, anchor);
    },
    p: noop,
    d(detaching) {
      if (detaching) {
        detach(p);
      }
    }
  };
}
function create_default_slot$1(ctx) {
  let div;
  let alert;
  let current;
  alert = new Alert({
    props: {
      type: "info",
      $$slots: { default: [create_default_slot_1$1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      div = element("div");
      create_component(alert.$$.fragment);
      attr(div, "class", "divide-border w-full divide-y");
    },
    m(target, anchor) {
      insert(target, div, anchor);
      mount_component(alert, div, null);
      current = true;
    },
    p(ctx2, dirty) {
      const alert_changes = {};
      if (dirty & /*$$scope*/
      64) {
        alert_changes.$$scope = { dirty, ctx: ctx2 };
      }
      alert.$set(alert_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(alert.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(alert.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(div);
      }
      destroy_component(alert);
    }
  };
}
function create_fragment$2(ctx) {
  let current_block_type_index;
  let if_block;
  let if_block_anchor;
  let current;
  const if_block_creators = [create_if_block, create_if_block_1, create_if_block_2];
  const if_blocks = [];
  function select_block_type(ctx2, dirty) {
    if (
      /*$query*/
      ctx2[0].isLoading
    )
      return 0;
    if (
      /*$query*/
      ctx2[0].isError
    )
      return 1;
    if (
      /*$query*/
      ctx2[0].isSuccess && /*$settingsState*/
      ctx2[1]
    )
      return 2;
    return -1;
  }
  if (~(current_block_type_index = select_block_type(ctx))) {
    if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx);
  }
  return {
    c() {
      if (if_block)
        if_block.c();
      if_block_anchor = empty();
    },
    m(target, anchor) {
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].m(target, anchor);
      }
      insert(target, if_block_anchor, anchor);
      current = true;
    },
    p(ctx2, [dirty]) {
      let previous_block_index = current_block_type_index;
      current_block_type_index = select_block_type(ctx2);
      if (current_block_type_index === previous_block_index) {
        if (~current_block_type_index) {
          if_blocks[current_block_type_index].p(ctx2, dirty);
        }
      } else {
        if (if_block) {
          group_outros();
          transition_out(if_blocks[previous_block_index], 1, 1, () => {
            if_blocks[previous_block_index] = null;
          });
          check_outros();
        }
        if (~current_block_type_index) {
          if_block = if_blocks[current_block_type_index];
          if (!if_block) {
            if_block = if_blocks[current_block_type_index] = if_block_creators[current_block_type_index](ctx2);
            if_block.c();
          } else {
            if_block.p(ctx2, dirty);
          }
          transition_in(if_block, 1);
          if_block.m(if_block_anchor.parentNode, if_block_anchor);
        } else {
          if_block = null;
        }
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
      if (~current_block_type_index) {
        if_blocks[current_block_type_index].d(detaching);
      }
    }
  };
}
const func = ([value, { label: name }]) => {
  return { value, name };
};
function instance$2($$self, $$props, $$invalidate) {
  let $query;
  let $settingsState;
  component_subscribe($$self, settingsState, ($$value) => $$invalidate(1, $settingsState = $$value));
  const service2 = new SettingsAdminService();
  const query = createQuery({
    queryKey: [QueryKeys.settings],
    retry: false,
    queryFn: async () => await service2.getAllSettings(),
    refetchOnWindowFocus: true
  });
  component_subscribe($$self, query, (value) => $$invalidate(0, $query = value));
  function settingsselect_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.prepaid_order_status.value, value)) {
      $settingsState.prepaid_order_status.value = value;
      settingsState.set($settingsState);
    }
  }
  function settingscheckboxes_value_binding(value) {
    if ($$self.$$.not_equal($settingsState.prepaid_withdraw_order_statuses.value, value)) {
      $settingsState.prepaid_withdraw_order_statuses.value = value;
      settingsState.set($settingsState);
    }
  }
  $$self.$$.update = () => {
    if ($$self.$$.dirty & /*$query*/
    1) {
      if ($query.data && $query.isSuccess) {
        settingsState.set($query.data);
      }
    }
  };
  return [
    $query,
    $settingsState,
    query,
    settingsselect_value_binding,
    settingscheckboxes_value_binding
  ];
}
class Settings_section_prepaid extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$2, create_fragment$2, safe_not_equal, {});
  }
}
function create_fragment$1(ctx) {
  let form;
  let div;
  let settingssectionprepaid;
  let t;
  let settingsformactions;
  let current;
  let mounted;
  let dispose;
  settingssectionprepaid = new Settings_section_prepaid({});
  settingsformactions = new Settings_form_actions({
    props: {
      saving: (
        /*$saveSettingsMutation*/
        ctx[0].isPending
      )
    }
  });
  return {
    c() {
      form = element("form");
      div = element("div");
      create_component(settingssectionprepaid.$$.fragment);
      t = space();
      create_component(settingsformactions.$$.fragment);
      attr(div, "class", "grid grid-cols-1 gap-3");
      attr(form, "class", "relative");
      attr(form, "method", "POST");
    },
    m(target, anchor) {
      insert(target, form, anchor);
      append(form, div);
      mount_component(settingssectionprepaid, div, null);
      append(div, t);
      mount_component(settingsformactions, div, null);
      current = true;
      if (!mounted) {
        dispose = listen(
          form,
          "submit",
          /*handleSubmit*/
          ctx[2]
        );
        mounted = true;
      }
    },
    p(ctx2, [dirty]) {
      const settingsformactions_changes = {};
      if (dirty & /*$saveSettingsMutation*/
      1)
        settingsformactions_changes.saving = /*$saveSettingsMutation*/
        ctx2[0].isPending;
      settingsformactions.$set(settingsformactions_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(settingssectionprepaid.$$.fragment, local);
      transition_in(settingsformactions.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(settingssectionprepaid.$$.fragment, local);
      transition_out(settingsformactions.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(form);
      }
      destroy_component(settingssectionprepaid);
      destroy_component(settingsformactions);
      mounted = false;
      dispose();
    }
  };
}
function instance$1($$self, $$props, $$invalidate) {
  const omit_props_names = [];
  compute_rest_props($$props, omit_props_names);
  let $saveSettingsMutation;
  const client = useQueryClient();
  const saveSettingsMutation = createMutation(saveSettingsMutationConfig(client));
  component_subscribe($$self, saveSettingsMutation, (value) => $$invalidate(0, $saveSettingsMutation = value));
  function handleSubmit(e) {
    e.preventDefault();
    $saveSettingsMutation.mutateAsync(settingsState);
  }
  $$self.$$set = ($$new_props) => {
    $$props = assign(assign({}, $$props), exclude_internal_props($$new_props));
    $$invalidate(4, compute_rest_props($$props, omit_props_names));
  };
  return [$saveSettingsMutation, saveSettingsMutation, handleSubmit];
}
class Page_prepaid_settings extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance$1, create_fragment$1, safe_not_equal, {});
  }
}
function create_default_slot_4(ctx) {
  let route0;
  let t0;
  let route1;
  let t1;
  let route2;
  let current;
  route0 = new Route({
    props: {
      path: "earn-rules/:id",
      component: Page_earn_rules_id
    }
  });
  route1 = new Route({
    props: {
      path: "spend-rules/:id",
      component: Page_spend_rules_id
    }
  });
  route2 = new Route({
    props: { path: "/", component: Page_loyalty_program }
  });
  return {
    c() {
      create_component(route0.$$.fragment);
      t0 = space();
      create_component(route1.$$.fragment);
      t1 = space();
      create_component(route2.$$.fragment);
    },
    m(target, anchor) {
      mount_component(route0, target, anchor);
      insert(target, t0, anchor);
      mount_component(route1, target, anchor);
      insert(target, t1, anchor);
      mount_component(route2, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(route0.$$.fragment, local);
      transition_in(route1.$$.fragment, local);
      transition_in(route2.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(route0.$$.fragment, local);
      transition_out(route1.$$.fragment, local);
      transition_out(route2.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
      }
      destroy_component(route0, detaching);
      destroy_component(route1, detaching);
      destroy_component(route2, detaching);
    }
  };
}
function create_default_slot_3(ctx) {
  let route0;
  let t;
  let route1;
  let current;
  route0 = new Route({
    props: {
      path: "promotion-rules/:id",
      component: Page_promotion_rules_id
    }
  });
  route1 = new Route({
    props: { path: "/", component: Page_promotions }
  });
  return {
    c() {
      create_component(route0.$$.fragment);
      t = space();
      create_component(route1.$$.fragment);
    },
    m(target, anchor) {
      mount_component(route0, target, anchor);
      insert(target, t, anchor);
      mount_component(route1, target, anchor);
      current = true;
    },
    p: noop,
    i(local) {
      if (current)
        return;
      transition_in(route0.$$.fragment, local);
      transition_in(route1.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(route0.$$.fragment, local);
      transition_out(route1.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t);
      }
      destroy_component(route0, detaching);
      destroy_component(route1, detaching);
    }
  };
}
function create_default_slot_2(ctx) {
  let route0;
  let t0;
  let route1;
  let t1;
  let route2;
  let t2;
  let route3;
  let t3;
  let route4;
  let t4;
  let route5;
  let t5;
  let route6;
  let t6;
  let route7;
  let t7;
  let route8;
  let current;
  route0 = new Route({
    props: {
      path: "/",
      component: Page_general_settings
    }
  });
  route1 = new Route({
    props: {
      path: "general",
      component: Page_general_settings
    }
  });
  route2 = new Route({
    props: {
      path: "dashboard",
      component: Page_dashboard_settings
    }
  });
  route3 = new Route({
    props: {
      path: "giftcards",
      component: Page_giftcard_settings
    }
  });
  route4 = new Route({
    props: {
      path: "prepaid",
      component: Page_prepaid_settings
    }
  });
  route5 = new Route({
    props: {
      path: "loyalty-program/*",
      $$slots: { default: [create_default_slot_4] },
      $$scope: { ctx }
    }
  });
  route6 = new Route({
    props: {
      path: "promotions/*",
      $$slots: { default: [create_default_slot_3] },
      $$scope: { ctx }
    }
  });
  route7 = new Route({
    props: {
      path: "webhooks",
      component: Page_webhooks
    }
  });
  route8 = new Route({
    props: {
      path: "onboarding",
      component: Page_onboarding
    }
  });
  return {
    c() {
      create_component(route0.$$.fragment);
      t0 = space();
      create_component(route1.$$.fragment);
      t1 = space();
      create_component(route2.$$.fragment);
      t2 = space();
      create_component(route3.$$.fragment);
      t3 = space();
      create_component(route4.$$.fragment);
      t4 = space();
      create_component(route5.$$.fragment);
      t5 = space();
      create_component(route6.$$.fragment);
      t6 = space();
      create_component(route7.$$.fragment);
      t7 = space();
      create_component(route8.$$.fragment);
    },
    m(target, anchor) {
      mount_component(route0, target, anchor);
      insert(target, t0, anchor);
      mount_component(route1, target, anchor);
      insert(target, t1, anchor);
      mount_component(route2, target, anchor);
      insert(target, t2, anchor);
      mount_component(route3, target, anchor);
      insert(target, t3, anchor);
      mount_component(route4, target, anchor);
      insert(target, t4, anchor);
      mount_component(route5, target, anchor);
      insert(target, t5, anchor);
      mount_component(route6, target, anchor);
      insert(target, t6, anchor);
      mount_component(route7, target, anchor);
      insert(target, t7, anchor);
      mount_component(route8, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const route5_changes = {};
      if (dirty & /*$$scope*/
      4) {
        route5_changes.$$scope = { dirty, ctx: ctx2 };
      }
      route5.$set(route5_changes);
      const route6_changes = {};
      if (dirty & /*$$scope*/
      4) {
        route6_changes.$$scope = { dirty, ctx: ctx2 };
      }
      route6.$set(route6_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(route0.$$.fragment, local);
      transition_in(route1.$$.fragment, local);
      transition_in(route2.$$.fragment, local);
      transition_in(route3.$$.fragment, local);
      transition_in(route4.$$.fragment, local);
      transition_in(route5.$$.fragment, local);
      transition_in(route6.$$.fragment, local);
      transition_in(route7.$$.fragment, local);
      transition_in(route8.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(route0.$$.fragment, local);
      transition_out(route1.$$.fragment, local);
      transition_out(route2.$$.fragment, local);
      transition_out(route3.$$.fragment, local);
      transition_out(route4.$$.fragment, local);
      transition_out(route5.$$.fragment, local);
      transition_out(route6.$$.fragment, local);
      transition_out(route7.$$.fragment, local);
      transition_out(route8.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      if (detaching) {
        detach(t0);
        detach(t1);
        detach(t2);
        detach(t3);
        detach(t4);
        detach(t5);
        detach(t6);
        detach(t7);
      }
      destroy_component(route0, detaching);
      destroy_component(route1, detaching);
      destroy_component(route2, detaching);
      destroy_component(route3, detaching);
      destroy_component(route4, detaching);
      destroy_component(route5, detaching);
      destroy_component(route6, detaching);
      destroy_component(route7, detaching);
      destroy_component(route8, detaching);
    }
  };
}
function create_default_slot_1(ctx) {
  let layout;
  let current;
  layout = new Layout_wrapper({
    props: {
      $$slots: { default: [create_default_slot_2] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(layout.$$.fragment);
    },
    m(target, anchor) {
      mount_component(layout, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const layout_changes = {};
      if (dirty & /*$$scope*/
      4) {
        layout_changes.$$scope = { dirty, ctx: ctx2 };
      }
      layout.$set(layout_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(layout.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(layout.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(layout, detaching);
    }
  };
}
function create_default_slot(ctx) {
  let router;
  let current;
  router = new Router({
    props: {
      history,
      $$slots: { default: [create_default_slot_1] },
      $$scope: { ctx }
    }
  });
  return {
    c() {
      create_component(router.$$.fragment);
    },
    m(target, anchor) {
      mount_component(router, target, anchor);
      current = true;
    },
    p(ctx2, dirty) {
      const router_changes = {};
      if (dirty & /*$$scope*/
      4) {
        router_changes.$$scope = { dirty, ctx: ctx2 };
      }
      router.$set(router_changes);
    },
    i(local) {
      if (current)
        return;
      transition_in(router.$$.fragment, local);
      current = true;
    },
    o(local) {
      transition_out(router.$$.fragment, local);
      current = false;
    },
    d(detaching) {
      destroy_component(router, detaching);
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
        ctx[0]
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
      if (dirty & /*$$scope*/
      4) {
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
function instance($$self) {
  const mutationCache = new MutationCache();
  const queryClient = new QueryClient({
    mutationCache,
    defaultOptions: { queries: { staleTime: 2 * 60 * 1e3 } }
  });
  return [queryClient];
}
class Admin extends SvelteComponent {
  constructor(options) {
    super();
    init(this, options, instance, create_fragment, safe_not_equal, {});
  }
}
const leatWcSettingsConfig = window.leatWcSettings;
const adminMount = document.getElementById("leat-admin-mount");
function mountFrontend() {
  if (adminMount) {
    if (!leatWcSettingsConfig) {
      console.warn(
        "[leat] window.leatWcSettingsConfig is not defined. This is needed to run the app."
      );
      return;
    }
    new Admin({
      target: adminMount
    });
  } else {
    console.info("[leat] Could not find Leat element to mount on.");
  }
}
mountFrontend();
