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

  // vendor-external:react/jsx-runtime
  var require_jsx_runtime = __commonJS({
    "vendor-external:react/jsx-runtime"(exports, module) {
      module.exports = window.ReactJSXRuntime;
    }
  });

  // packages/spend-rules-checkout/build-module/index.mjs
  var import_blocks = __toESM(require_blocks(), 1);

  // blocks/spend-rules-checkout/block.json
  var block_default = {
    $schema: "https://schemas.wp.org/trunk/block.json",
    apiVersion: 3,
    name: "leat/spend-rules-checkout",
    version: "1.0.0",
    title: "Rewards (Checkout)",
    category: "woocommerce",
    icon: "awards",
    description: "Display and redeem available rewards during checkout",
    keywords: [
      "loyalty",
      "rewards",
      "spend",
      "redeem",
      "checkout",
      "leat"
    ],
    parent: [
      "woocommerce/checkout-fields-block",
      "woocommerce/checkout-shipping-address-block",
      "woocommerce/checkout-shipping-method-block",
      "woocommerce/checkout-billing-address-block",
      "woocommerce/checkout-contact-information-block",
      "woocommerce/checkout-totals-block",
      "woocommerce/checkout-order-summary-totals-block"
    ],
    supports: {
      html: false,
      multiple: false,
      color: {
        background: true,
        text: true,
        link: false
      },
      spacing: {
        padding: true,
        margin: true
      },
      border: {
        color: true,
        radius: true,
        width: true,
        style: true
      },
      typography: {
        fontSize: true,
        lineHeight: true,
        fontWeight: true
      }
    },
    attributes: {
      lock: {
        type: "object",
        default: {
          remove: false,
          move: true
        }
      },
      enabled: {
        type: "boolean",
        default: true
      },
      showTabs: {
        type: "boolean",
        default: true
      },
      defaultTab: {
        type: "string",
        default: "coupons"
      },
      tabLabelCoupons: {
        type: "string",
        default: "My Coupons"
      },
      tabLabelSpend: {
        type: "string",
        default: "Redeem Rewards"
      },
      showCouponsToGuests: {
        type: "boolean",
        default: false
      },
      couponsEmptyMessage: {
        type: "string",
        default: "No coupons available"
      },
      buttonTextApply: {
        type: "string",
        default: "Apply"
      },
      buttonTextRemove: {
        type: "string",
        default: "Remove"
      },
      buttonTextDone: {
        type: "string",
        default: "Done"
      },
      buttonTextJoining: {
        type: "string",
        default: "Joining..."
      },
      messageCouponApplied: {
        type: "string",
        default: "Coupon applied!"
      },
      messageCouponRemoved: {
        type: "string",
        default: "Coupon removed"
      },
      messageRewardRedeemed: {
        type: "string",
        default: "Reward redeemed & applied!"
      },
      messageCouponsGuest: {
        type: "string",
        default: "Sign in to see your coupons"
      },
      columns: {
        type: "number",
        default: 1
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
        default: "You have {{current_balance}} {{credits_currency}} out of {{required_credits}}"
      },
      imageHeight: {
        type: "number",
        default: 150
      },
      imageFit: {
        type: "string",
        default: "cover"
      },
      showCostBadge: {
        type: "boolean",
        default: true
      },
      buttonTextColor: {
        type: "string"
      },
      buttonBackgroundColor: {
        type: "string"
      },
      costBadgeTextColor: {
        type: "string"
      },
      costBadgeBackgroundColor: {
        type: "string"
      },
      style: {
        type: "object",
        default: {
          spacing: {
            padding: {
              top: "16px",
              right: "16px",
              bottom: "16px",
              left: "16px"
            },
            margin: {
              top: "0px",
              right: "0px",
              bottom: "16px",
              left: "0px"
            }
          },
          border: {
            radius: "4px",
            width: "1px",
            color: "#e0e0e0"
          }
        }
      }
    },
    textdomain: "leat-crm",
    editorScript: "leat-spend-rules-checkout",
    viewScript: "leat-spend-rules-checkout-view",
    style: "leat-spend-rules-checkout-view",
    editorStyle: "leat-spend-rules-checkout"
  };

  // packages/spend-rules-checkout/build-module/index.mjs
  var import_block_editor = __toESM(require_block_editor(), 1);
  var import_components = __toESM(require_components(), 1);
  var import_i18n = __toESM(require_i18n(), 1);

  // packages/block-components/src/constants/wc-checkout.ts
  var WC_CHECKOUT_ALLOWED_PARENTS = [
    "woocommerce/checkout-fields-block",
    "woocommerce/checkout-totals-block",
    "woocommerce/checkout-contact-information-block",
    "woocommerce/checkout-shipping-address-block",
    "woocommerce/checkout-billing-address-block",
    "woocommerce/checkout-shipping-method-block",
    "woocommerce/checkout-order-summary-totals-block"
  ];
  function registerAsCheckoutInnerBlock(blockName, filterNamespace) {
    if (typeof window.wc?.blocksCheckout?.registerCheckoutFilters !== "function") {
      return;
    }
    window.wc.blocksCheckout.registerCheckoutFilters(filterNamespace, {
      additionalCartCheckoutInnerBlockTypes: (value, _extensions, args) => {
        const valueArray = value;
        const argsObj = args;
        if (argsObj?.block && WC_CHECKOUT_ALLOWED_PARENTS.includes(argsObj.block)) {
          return [...valueArray, blockName];
        }
        return value;
      }
    });
  }

  // packages/spend-rules-checkout/build-module/index.mjs
  var import_jsx_runtime = __toESM(require_jsx_runtime(), 1);
  var CollapsiblePanelColorSettings = import_block_editor.PanelColorSettings;
  var BLOCK_NAME = "leat/spend-rules-checkout";
  registerAsCheckoutInnerBlock(BLOCK_NAME, "leat-spend-rules-checkout");
  (0, import_blocks.registerBlockType)(block_default.name, {
    ...block_default,
    edit: ({ attributes, setAttributes }) => {
      const blockProps = (0, import_block_editor.useBlockProps)({
        className: "leat-spend-rules-checkout"
      });
      const buttonStyles = {};
      if (attributes.buttonTextColor) {
        buttonStyles.color = attributes.buttonTextColor;
      }
      if (attributes.buttonBackgroundColor) {
        buttonStyles.backgroundColor = attributes.buttonBackgroundColor;
      }
      const costBadgeStyles = {};
      if (attributes.costBadgeTextColor) {
        costBadgeStyles.color = attributes.costBadgeTextColor;
      }
      if (attributes.costBadgeBackgroundColor) {
        costBadgeStyles.backgroundColor = attributes.costBadgeBackgroundColor;
      }
      return /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_block_editor.InspectorControls, { group: "styles", children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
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
          ),
          attributes.showCostBadge && /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            CollapsiblePanelColorSettings,
            {
              title: (0, import_i18n.__)("Badge Colors", "leat-crm"),
              initialOpen: false,
              colorSettings: [
                {
                  value: attributes.costBadgeTextColor ?? "",
                  onChange: (color) => setAttributes({ costBadgeTextColor: color }),
                  label: (0, import_i18n.__)("Badge Text", "leat-crm")
                },
                {
                  value: attributes.costBadgeBackgroundColor ?? "",
                  onChange: (color) => setAttributes({ costBadgeBackgroundColor: color }),
                  label: (0, import_i18n.__)("Badge Background", "leat-crm")
                }
              ]
            }
          )
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_block_editor.InspectorControls, { children: [
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Tab Settings", "leat-crm"), initialOpen: true, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.ToggleControl,
              {
                label: (0, import_i18n.__)("Enable Tabs", "leat-crm"),
                checked: attributes.showTabs,
                onChange: (showTabs) => setAttributes({ showTabs }),
                help: (0, import_i18n.__)(
                  "Show earn rules and rewards in separate tabs",
                  "leat-crm"
                )
              }
            ),
            attributes.showTabs && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_jsx_runtime.Fragment, { children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                import_components.SelectControl,
                {
                  label: (0, import_i18n.__)("Default Tab", "leat-crm"),
                  value: attributes.defaultTab,
                  options: [
                    { label: (0, import_i18n.__)("My Coupons", "leat-crm"), value: "coupons" },
                    { label: (0, import_i18n.__)("Redeem Rewards", "leat-crm"), value: "spend" }
                  ],
                  onChange: (defaultTab) => setAttributes({
                    defaultTab
                  }),
                  help: (0, import_i18n.__)("Which tab is shown by default", "leat-crm")
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                import_components.TextControl,
                {
                  label: (0, import_i18n.__)("Coupons Tab Label", "leat-crm"),
                  value: attributes.tabLabelCoupons,
                  onChange: (tabLabelCoupons) => setAttributes({ tabLabelCoupons })
                }
              ),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                import_components.TextControl,
                {
                  label: (0, import_i18n.__)("Spend Tab Label", "leat-crm"),
                  value: attributes.tabLabelSpend,
                  onChange: (tabLabelSpend) => setAttributes({ tabLabelSpend })
                }
              )
            ] })
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("Display Settings", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.ToggleControl,
                  {
                    label: (0, import_i18n.__)("Enable Block", "leat-crm"),
                    checked: attributes.enabled,
                    onChange: (enabled) => setAttributes({ enabled }),
                    help: (0, import_i18n.__)("Show rewards in checkout", "leat-crm")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.RangeControl,
                  {
                    label: (0, import_i18n.__)("Columns", "leat-crm"),
                    value: attributes.columns,
                    onChange: (columns) => setAttributes({ columns: columns ?? 1 }),
                    min: 1,
                    max: 2,
                    help: (0, import_i18n.__)(
                      "Number of columns in rewards grid (checkout optimized for 1-2)",
                      "leat-crm"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.RangeControl,
                  {
                    label: (0, import_i18n.__)("Heading Level", "leat-crm"),
                    value: attributes.cardLabelLevel,
                    onChange: (cardLabelLevel) => setAttributes({ cardLabelLevel: cardLabelLevel ?? 4 }),
                    min: 2,
                    max: 6,
                    help: (0, import_i18n.__)("HTML heading level for reward titles", "leat-crm")
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.ToggleControl,
                  {
                    label: (0, import_i18n.__)("Show Rewards to Non-Enrolled Users", "leat-crm"),
                    checked: attributes.showRulesToNotEnrolled,
                    onChange: (showRulesToNotEnrolled) => setAttributes({ showRulesToNotEnrolled }),
                    help: (0, import_i18n.__)(
                      "Display available rewards to logged-in users who haven't joined the program yet",
                      "leat"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.__experimentalUnitControl,
                  {
                    label: (0, import_i18n.__)("Image Height", "leat-crm"),
                    value: attributes.imageHeight,
                    onChange: (value) => {
                      const numValue = parseInt(value, 10);
                      if (!isNaN(numValue)) {
                        setAttributes({ imageHeight: numValue });
                      }
                    },
                    units: [{ value: "px", label: "px", default: 150 }],
                    min: 40,
                    max: 300
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.SelectControl,
                  {
                    label: (0, import_i18n.__)("Image Fit", "leat-crm"),
                    value: attributes.imageFit,
                    options: [
                      { label: (0, import_i18n.__)("Contain", "leat-crm"), value: "contain" },
                      { label: (0, import_i18n.__)("Cover", "leat-crm"), value: "cover" },
                      { label: (0, import_i18n.__)("Fill", "leat-crm"), value: "fill" }
                    ],
                    onChange: (imageFit) => setAttributes({
                      imageFit
                    }),
                    help: (0, import_i18n.__)("How images are sized within the container", "leat-crm")
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("Badge Settings", "leat-crm"),
              initialOpen: false,
              children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                import_components.ToggleControl,
                {
                  label: (0, import_i18n.__)("Show Cost Badge", "leat-crm"),
                  checked: attributes.showCostBadge,
                  onChange: (showCostBadge) => setAttributes({ showCostBadge }),
                  help: (0, import_i18n.__)(
                    "Display cost as a badge in the top right corner",
                    "leat-crm"
                  )
                }
              )
            }
          ),
          attributes.showTabs && /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
            import_components.PanelBody,
            {
              title: (0, import_i18n.__)("Coupons Settings", "leat-crm"),
              initialOpen: false,
              children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.ToggleControl,
                  {
                    label: (0, import_i18n.__)("Show Coupons to Guests", "leat-crm"),
                    checked: attributes.showCouponsToGuests,
                    onChange: (showCouponsToGuests) => setAttributes({ showCouponsToGuests }),
                    help: (0, import_i18n.__)(
                      "Display coupons to users who are not logged in",
                      "leat-crm"
                    )
                  }
                ),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                  import_components.TextControl,
                  {
                    label: (0, import_i18n.__)("Empty Message", "leat-crm"),
                    value: attributes.couponsEmptyMessage,
                    onChange: (couponsEmptyMessage) => setAttributes({ couponsEmptyMessage }),
                    help: (0, import_i18n.__)("Message shown when user has no coupons", "leat-crm")
                  }
                )
              ]
            }
          ),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Button Text", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Sign In Button", "leat-crm"),
                value: attributes.buttonTextSignIn,
                onChange: (buttonTextSignIn) => setAttributes({ buttonTextSignIn })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Join Program Button", "leat-crm"),
                value: attributes.buttonTextJoin,
                onChange: (buttonTextJoin) => setAttributes({ buttonTextJoin })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Redeem Button", "leat-crm"),
                value: attributes.buttonTextRedeem,
                onChange: (buttonTextRedeem) => setAttributes({ buttonTextRedeem })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Apply Coupon Button", "leat-crm"),
                value: attributes.buttonTextApply,
                onChange: (buttonTextApply) => setAttributes({ buttonTextApply })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Remove Coupon Button", "leat-crm"),
                value: attributes.buttonTextRemove,
                onChange: (buttonTextRemove) => setAttributes({ buttonTextRemove })
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Done Button", "leat-crm"),
                value: attributes.buttonTextDone,
                onChange: (buttonTextDone) => setAttributes({ buttonTextDone }),
                help: (0, import_i18n.__)("Shown after a reward is redeemed", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Joining Text", "leat-crm"),
                value: attributes.buttonTextJoining,
                onChange: (buttonTextJoining) => setAttributes({ buttonTextJoining }),
                help: (0, import_i18n.__)("Shown while joining the program", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Insufficient Points Message", "leat-crm"),
                value: attributes.messageInsufficientCredits,
                onChange: (messageInsufficientCredits) => setAttributes({ messageInsufficientCredits })
              }
            )
          ] }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(import_components.PanelBody, { title: (0, import_i18n.__)("Messages", "leat-crm"), initialOpen: false, children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Guest Message", "leat-crm"),
                value: attributes.messageGuest,
                onChange: (messageGuest) => setAttributes({ messageGuest }),
                help: (0, import_i18n.__)(
                  "Message shown to guests who are not signed in",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Coupons Guest Message", "leat-crm"),
                value: attributes.messageCouponsGuest,
                onChange: (messageCouponsGuest) => setAttributes({ messageCouponsGuest }),
                help: (0, import_i18n.__)(
                  "Message shown to guests on the coupons tab",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Not Enrolled Message", "leat-crm"),
                value: attributes.messageNotEnrolled,
                onChange: (messageNotEnrolled) => setAttributes({ messageNotEnrolled }),
                help: (0, import_i18n.__)(
                  "Message shown to logged-in users who haven't joined",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Success Message", "leat-crm"),
                value: attributes.messageRedeemSuccess,
                onChange: (messageRedeemSuccess) => setAttributes({ messageRedeemSuccess }),
                help: (0, import_i18n.__)(
                  "Message shown after successful redemption. Use {{coupon}} for coupon code.",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Coupon Applied Notice", "leat-crm"),
                value: attributes.messageCouponApplied,
                onChange: (messageCouponApplied) => setAttributes({ messageCouponApplied }),
                help: (0, import_i18n.__)("Notice shown when a coupon is applied", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Coupon Removed Notice", "leat-crm"),
                value: attributes.messageCouponRemoved,
                onChange: (messageCouponRemoved) => setAttributes({ messageCouponRemoved }),
                help: (0, import_i18n.__)("Notice shown when a coupon is removed", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Reward Redeemed Notice", "leat-crm"),
                value: attributes.messageRewardRedeemed,
                onChange: (messageRewardRedeemed) => setAttributes({ messageRewardRedeemed }),
                help: (0, import_i18n.__)("Notice shown when a reward is redeemed", "leat-crm")
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Progress Meter Text", "leat-crm"),
                value: attributes.progressMeterText,
                onChange: (progressMeterText) => setAttributes({ progressMeterText }),
                help: (0, import_i18n.__)(
                  "Use {{current_balance}}, {{credits_currency}}, {{required_credits}}.",
                  "leat-crm"
                )
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              import_components.TextControl,
              {
                label: (0, import_i18n.__)("Empty State Message", "leat-crm"),
                value: attributes.emptyStateMessage,
                onChange: (emptyStateMessage) => setAttributes({ emptyStateMessage }),
                help: (0, import_i18n.__)(
                  "Message shown when no rewards are available",
                  "leat-crm"
                )
              }
            )
          ] })
        ] }),
        /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { ...blockProps, children: !attributes.enabled ? /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-spend-rules-checkout__preview leat-spend-rules-checkout__preview--disabled", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { children: (0, import_i18n.__)("Block is disabled", "leat-crm") }) }) : /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-spend-rules-checkout__editor-preview", children: [
          attributes.showTabs && /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-rewards-checkout-tabs", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-rewards-checkout-tabs__list", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              "button",
              {
                type: "button",
                className: "leat-rewards-checkout-tabs__trigger",
                "data-state": attributes.defaultTab === "coupons" ? "active" : "inactive",
                children: attributes.tabLabelCoupons
              }
            ),
            /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
              "button",
              {
                type: "button",
                className: "leat-rewards-checkout-tabs__trigger",
                "data-state": attributes.defaultTab === "spend" ? "active" : "inactive",
                children: attributes.tabLabelSpend
              }
            )
          ] }) }),
          /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list", children: [
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list-item", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__media", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                "svg",
                {
                  width: "24",
                  height: "24",
                  viewBox: "0 0 24 24",
                  fill: "none",
                  stroke: "currentColor",
                  strokeWidth: "2",
                  children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z" })
                }
              ) }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list-item__content", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-checkout-list-item__label", children: (0, import_i18n.__)("10% Off Your Order", "leat-crm") }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-checkout-list-item__meta", children: "SAVE10" })
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__action", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                "button",
                {
                  type: "button",
                  className: "leat-button leat-button--contained leat-button--compact",
                  style: buttonStyles,
                  children: attributes.buttonTextApply
                }
              ) })
            ] }),
            /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list-item", children: [
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__media", children: /* @__PURE__ */ (0, import_jsx_runtime.jsxs)(
                "svg",
                {
                  width: "24",
                  height: "24",
                  viewBox: "0 0 24 24",
                  fill: "none",
                  stroke: "currentColor",
                  strokeWidth: "2",
                  children: [
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("circle", { cx: "12", cy: "8", r: "6" }),
                    /* @__PURE__ */ (0, import_jsx_runtime.jsx)("path", { d: "M15.477 12.89 17 22l-5-3-5 3 1.523-9.11" })
                  ]
                }
              ) }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list-item__content", children: [
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-checkout-list-item__label", children: (0, import_i18n.__)("$5 Reward", "leat-crm") }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsx)("p", { className: "leat-checkout-list-item__meta", children: "500 points" }),
                /* @__PURE__ */ (0, import_jsx_runtime.jsxs)("div", { className: "leat-checkout-list-item__progress", children: [
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__progress-bar", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                    "div",
                    {
                      className: "leat-checkout-list-item__progress-fill",
                      style: {
                        width: "60%",
                        backgroundColor: "var(--wp--preset--color--vivid-cyan-blue, #0693e3)"
                      }
                    }
                  ) }),
                  /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__progress-text", children: "300 / 500 points" })
                ] })
              ] }),
              /* @__PURE__ */ (0, import_jsx_runtime.jsx)("div", { className: "leat-checkout-list-item__action", children: /* @__PURE__ */ (0, import_jsx_runtime.jsx)(
                "button",
                {
                  type: "button",
                  className: "leat-button leat-button--contained leat-button--compact",
                  style: buttonStyles,
                  disabled: true,
                  children: attributes.buttonTextRedeem
                }
              ) })
            ] })
          ] })
        ] }) })
      ] });
    },
    save: () => null
    // Dynamic block - rendered by PHP/React
  });
})();
//# sourceMappingURL=index.js.map
