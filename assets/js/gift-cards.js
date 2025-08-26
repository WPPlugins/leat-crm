/* eslint-disable eslint-comments/no-unlimited-disable */
// @ts-nocheck - jQuery is defined in the global scope
/* eslint-disable */

jQuery(($) => {
	"use strict";

	const LeatGiftCards = {
		init() {
			// Wait a bit longer for the DOM to be fully ready
			setTimeout(() => {
				this.bindEvents();

				// Check if we're on a checkout page and the form exists
				if (this.isCheckoutPage() && this.formExists()) {
					// Initial display refresh to ensure correct state
					this.refreshDisplay();
				}
			}, 1000);
		},

		isCheckoutPage() {
			// Check if we're on a checkout page
			return (
				document.body.classList.contains("woocommerce-checkout") ||
				document.body.classList.contains("woocommerce-cart") ||
				window.location.href.includes("checkout") ||
				window.location.href.includes("cart")
			);
		},

		formExists() {
			// Check if the gift card form elements exist
			return (
				$("#leat-gift-cards").length > 0 &&
				$("#gift-card-code").length > 0 &&
				$("#apply-gift-card").length > 0
			);
		},

		bindEvents() {
			// Apply gift card button
			$(document).on("click", "#apply-gift-card", this.applyGiftCard);

			// Remove gift card link
			$(document).on("click", ".remove-card", this.removeGiftCard);

			// Enter key on input
			$(document).on("keypress", "#gift-card-code", (e) => {
				if (e.which === 13) {
					e.preventDefault();
					$("#apply-gift-card").click();
				}
			});

			// Update checkout when cart changes
			$(document.body).on("updated_checkout", this.refreshDisplay);
		},

		applyGiftCard(e) {
			e.preventDefault();

			const $button = $(this);
			const $input = $("#gift-card-code");
			const code = $input.val().trim();

			if (!code) {
				LeatGiftCards.showMessage(leat_gift_cards.i18n.invalid_code, "error");
				return;
			}

			$button.prop("disabled", true).text(leat_gift_cards.i18n.checking);

			LeatGiftCards.checkGiftCardBalance(code)
				.then((response) => {
					if (response.success) {
						// Add to session via AJAX
						return LeatGiftCards.addGiftCardToSession(response);
					} else {
						throw new Error(response.message || leat_gift_cards.i18n.error);
					}
				})
				.then((ajaxResponse) => {
					LeatGiftCards.showMessage(
						leat_gift_cards.i18n.success_message || "Gift card applied successfully!",
						"success"
					);
					$input.val("");

					// Get the updated gift card data from the AJAX response
					if (ajaxResponse && ajaxResponse.data) {
						// If the AJAX response includes the updated gift card data, use it directly
						LeatGiftCards.updateGiftCardDisplay([ajaxResponse.data]);
					} else {
						// Otherwise, refresh the display to get the latest data
						LeatGiftCards.refreshDisplay();
					}

					// Trigger checkout update
					$(document.body).trigger("update_checkout");
				})
				.catch((error) => {
					LeatGiftCards.showMessage(error.message || leat_gift_cards.i18n.error, "error");
				})
				.finally(() => {
					$button
						.prop("disabled", false)
						.text(leat_gift_cards.i18n.apply_button_text || "Apply");
				});
		},

		removeGiftCard(e) {
			e.preventDefault();

			const code = $(this).data("code");

			LeatGiftCards.removeGiftCardFromSession(code)
				.then(() => {
					// Remove the card from display
					$(`li[data-code="${code}"]`).fadeOut(300, function () {
						$(this).remove();

						// Hide applied cards section if empty
						if ($("#applied-gift-cards ul li").length === 0) {
							$("#applied-gift-cards").fadeOut();
						}
					});

					// Refresh the gift card display
					LeatGiftCards.refreshDisplay();

					// Trigger checkout update
					$(document.body).trigger("update_checkout");
				})
				.catch((error) => {
					LeatGiftCards.showMessage(error.message || leat_gift_cards.i18n.error, "error");
				});
		},

		checkGiftCardBalance(code) {
			return new Promise((resolve, reject) => {
				$.ajax({
					url: leat_gift_cards.rest_url,
					method: "POST",
					headers: {
						"Content-Type": "application/json",
						"X-WP-Nonce": leat_gift_cards.nonce,
					},
					data: JSON.stringify({
						couponCode: code,
					}),
					success(response) {
						resolve({
							success: true,
							balance: response.amount,
							code,
							uuid: response.uuid,
							hash: response.hash,
						});
					},
					error(xhr) {
						let message = leat_gift_cards.i18n.error;
						if (xhr.responseJSON && xhr.responseJSON.message) {
							message = xhr.responseJSON.message;
						}
						reject(new Error(message));
					},
				});
			});
		},

		addGiftCardToSession(giftCardData) {
			return new Promise((resolve, reject) => {
				console.log("LeatGiftCards: Adding gift card to session:", giftCardData);

				$.ajax({
					url: wc_checkout_params.ajax_url,
					method: "POST",
					data: {
						action: "leat_add_gift_card_to_session",
						nonce: leat_gift_cards.nonce,
						gift_card_data: giftCardData,
					},
					success(response) {
						console.log("LeatGiftCards: AJAX success response:", response);
						if (response.success) {
							resolve(response);
						} else {
							reject(new Error(response.data || leat_gift_cards.i18n.error));
						}
					},
					error(xhr, status, error) {
						console.error("LeatGiftCards: AJAX error:", { xhr, status, error });
						reject(new Error(leat_gift_cards.i18n.error));
					},
				});
			});
		},

		removeGiftCardFromSession(code) {
			return new Promise((resolve, reject) => {
				$.ajax({
					url: wc_checkout_params.ajax_url,
					method: "POST",
					data: {
						action: "leat_remove_gift_card_from_session",
						nonce: leat_gift_cards.nonce,
						code,
					},
					success(response) {
						if (response.success) {
							resolve(response);
						} else {
							reject(new Error(response.data || leat_gift_cards.i18n.error));
						}
					},
					error() {
						reject(new Error(leat_gift_cards.i18n.error));
					},
				});
			});
		},

		showMessage(message, type) {
			const $container = $("#gift-card-messages");
			const alertClass = type === "error" ? "woocommerce-error" : "woocommerce-message";

			$container.html(`<div class="${alertClass}">${message}</div>`);

			// Auto-hide after 5 seconds
			setTimeout(() => {
				$container.find(`.${alertClass}`).fadeOut();
			}, 5000);
		},

		refreshDisplay() {
			console.log("LeatGiftCards: Refreshing display...");

			console.log("LeatGiftCards: Traditional checkout detected, using AJAX refresh method");

			// Check if checkout parameters are available
			if (typeof wc_checkout_params === "undefined" || !wc_checkout_params.ajax_url) {
				console.log("LeatGiftCards: Checkout params not available, using DOM fallback");
				// Fallback: try to get the data from the DOM if available
				this.updateDisplayFromDOM();
				return;
			}

			console.log("LeatGiftCards: Making AJAX request to get applied gift cards");

			// Get current applied gift cards from session via AJAX
			$.ajax({
				url: wc_checkout_params.ajax_url,
				method: "POST",
				data: {
					action: "leat_get_applied_gift_cards",
					nonce: leat_gift_cards.nonce,
				},
				success: (response) => {
					console.log("LeatGiftCards: AJAX response received:", response);
					if (response.success && response.data) {
						console.log("LeatGiftCards: Updating display with data:", response.data);
						LeatGiftCards.updateGiftCardDisplay(response.data);
					} else {
						console.log(
							"LeatGiftCards: No data in response or response not successful"
						);
						LeatGiftCards.updateGiftCardDisplay([]);
					}
				},
				error: (xhr, status, error) => {
					console.log("LeatGiftCards: AJAX error:", { xhr, status, error });
					// Silently fail - don't show error for display refresh
					// Try DOM fallback
					LeatGiftCards.updateDisplayFromDOM();
				},
			});
		},

		updateDisplayFromDOM() {
			// Fallback method: check if there are any gift card elements in the DOM
			// This is useful when AJAX is not available or fails
			const $appliedSection = $("#applied-gift-cards");
			const $appliedList = $appliedSection.find("ul");

			// If the section is already visible and has items, keep it that way
			// If it's hidden and should have items, this fallback won't help much
			// but at least it won't break the display
			if ($appliedSection.is(":visible") && $appliedList.find("li").length > 0) {
				// Display is already correct, do nothing
			}
		},

		updateGiftCardDisplay(appliedCards) {
			console.log("LeatGiftCards: Updating display with cards:", appliedCards);

			const $appliedSection = $("#applied-gift-cards");
			const $appliedList = $appliedSection.find("ul");

			console.log("LeatGiftCards: Found applied section:", $appliedSection.length > 0);
			console.log("LeatGiftCards: Found applied list:", $appliedList.length > 0);

			// If the applied section doesn't exist, create it
			if ($appliedSection.length === 0) {
				console.log("LeatGiftCards: Creating applied section");
				this.createAppliedSection();
			}

			// Get fresh references after potential creation
			const $freshAppliedSection = $("#applied-gift-cards");
			const $freshAppliedList = $freshAppliedSection.find("ul");

			// Clear existing list
			$freshAppliedList.empty();

			if (appliedCards && appliedCards.length > 0) {
				console.log("LeatGiftCards: Adding", appliedCards.length, "cards to display");

				// Add each applied gift card
				appliedCards.forEach((card) => {
					const listItem = `
						<li data-code="${card.code}">
							<span class="card-code">${card.code}</span>
							<span class="card-amount">-${LeatGiftCards.formatPrice(card.amount)}</span>
							<span class="card-balance">${leat_gift_cards.i18n.balance_text.replace("{{ balance }}", LeatGiftCards.formatPrice(card.balance || card.amount))}</span>
							<a href="#" class="remove-card" data-code="${card.code}">×</a>
						</li>
					`;
					$freshAppliedList.append(listItem);
				});

				// Show the section
				$freshAppliedSection.show();
				console.log("LeatGiftCards: Applied section is now visible");
			} else {
				console.log("LeatGiftCards: No cards to display, hiding section");
				// Hide the section if no cards
				$freshAppliedSection.hide();
			}
		},

		createAppliedSection() {
			console.log("LeatGiftCards: Creating applied gift cards section");

			const $giftCardsContainer = $("#leat-gift-cards");
			if ($giftCardsContainer.length === 0) {
				console.error("LeatGiftCards: Cannot find gift cards container");
				return;
			}

			// Create the applied section HTML
			const appliedSectionHTML = `
				<div id="applied-gift-cards" class="applied-gift-cards" style="display: none;">
					<h4>${leat_gift_cards.i18n.applied_section_title || "Applied Gift Cards:"}</h4>
					<ul></ul>
				</div>
			`;

			// Insert after the messages div
			const $messagesDiv = $("#gift-card-messages");
			if ($messagesDiv.length > 0) {
				$messagesDiv.after(appliedSectionHTML);
			} else {
				// Fallback: append to the end of the container
				$giftCardsContainer.append(appliedSectionHTML);
			}

			console.log("LeatGiftCards: Applied section created");
		},

		formatPrice(amountInCents) {
			// Simple price formatting - you can enhance this as needed
			const amount = (amountInCents / 100).toFixed(2);
			return `$${amount}`;
		},
	};

	// Initialize when DOM is ready
	LeatGiftCards.init();
});
