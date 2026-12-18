( function () {
	'use strict';

	const getCheckoutStore = () => {
		if ( ! window.wp?.data?.select ) {
			return null;
		}

		return window.wp.data.select( 'wc/store/checkout' );
	};

	const updateCheckoutBirthdayVisibility = () => {
		const fields = document.querySelectorAll(
			'input[data-leat-birthday-field]'
		);

		if ( ! fields.length ) {
			return;
		}

		const checkoutStore = getCheckoutStore();
		const shouldCreateAccount =
			checkoutStore?.getShouldCreateAccount?.() ?? false;

		fields.forEach( ( field ) => {
			const wrapper = field.closest( '.wc-block-components-text-input' );

			if ( ! wrapper ) {
				return;
			}

			const isForced =
				field.dataset.leatBirthdayForce === 'true' &&
				! document.body.classList.contains( 'logged-in' );

			wrapper.hidden = ! isForced && ! shouldCreateAccount;
		} );
	};

	const enhanceBirthdayInput = ( field ) => {
		field.type = 'date';
		field.min = field.dataset.leatBirthdayMin || field.min || '';
		field.max = field.dataset.leatBirthdayMax || field.max || '';
	};

	const enhanceCheckoutBirthdayFields = ( root ) => {
		const fields = root.querySelectorAll
			? root.querySelectorAll( 'input[data-leat-birthday-field]' )
			: [];

		fields.forEach( ( field ) => {
			enhanceBirthdayInput( field );
			field
				.closest( '.wc-block-components-text-input' )
				?.classList.add( 'is-active' );
		} );

		updateCheckoutBirthdayVisibility();
	};

	enhanceCheckoutBirthdayFields( document );

	const observer = new MutationObserver( ( mutations ) => {
		mutations.forEach( ( mutation ) => {
			mutation.addedNodes.forEach( ( node ) => {
				if ( node.nodeType === Node.ELEMENT_NODE ) {
					if ( node.matches( 'input[data-leat-birthday-field]' ) ) {
						enhanceCheckoutBirthdayFields( node.parentElement );
					} else {
						enhanceCheckoutBirthdayFields( node );
					}
				}
			} );
		} );
	} );

	if ( document.body ) {
		observer.observe( document.body, { childList: true, subtree: true } );
	}

	if ( window.wp?.data?.subscribe ) {
		window.wp.data.subscribe( updateCheckoutBirthdayVisibility );
	}

	const birthdayInput =
		document.getElementById( 'leat_birthdate' ) ||
		document.getElementById( '_wc_other/leat/birthdate' );
	const displayNameInput = document.getElementById( 'account_display_name' );

	if ( birthdayInput ) {
		enhanceBirthdayInput( birthdayInput );
	}

	if ( birthdayInput && displayNameInput ) {
		const birthdayRow = birthdayInput.closest( '.form-row' );
		const displayNameRow = displayNameInput.closest( '.form-row' );

		if ( birthdayRow && displayNameRow ) {
			displayNameRow.insertAdjacentElement( 'afterend', birthdayRow );
		}
	}
}() );
