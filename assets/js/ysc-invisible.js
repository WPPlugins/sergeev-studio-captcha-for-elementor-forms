(function () {
	'use strict';

	var initialized = new WeakSet();

	function ready( fn ) {
		if ( window.sscefApiReady ) {
			fn();
		} else {
			document.addEventListener( 'sscef:ready', fn, { once: true } );
		}
	}

	function setupWidget( container ) {
		if ( ! container || initialized.has( container ) || ! window.smartCaptcha ) {
			return;
		}

		var form = container.closest( 'form.elementor-form' );
		if ( ! form ) {
			return;
		}

		var hiddenInput = form.querySelector( '.ysc-smartcaptcha-token' );
		if ( ! hiddenInput ) {
			return;
		}

		initialized.add( container );

		var fallbackTimer = null;
		var pendingSubmit = false;

		function triggerRealSubmit() {
			form.dataset.yscValidated = '1';
			if ( typeof form.requestSubmit === 'function' ) {
				form.requestSubmit();
			} else {
				form.dispatchEvent( new Event( 'submit', { bubbles: true, cancelable: true } ) );
			}
		}

		var widgetId = window.smartCaptcha.render( container, {
			sitekey: window.sscefConfig.siteKey,
			invisible: true,
			callback: function ( token ) {
				if ( fallbackTimer ) {
					clearTimeout( fallbackTimer );
					fallbackTimer = null;
				}

				hiddenInput.value = token || '';

				if ( pendingSubmit ) {
					pendingSubmit = false;
					triggerRealSubmit();
				}
			}
		} );

		function runCaptcha() {
			try {
				window.smartCaptcha.reset( widgetId );
			} catch ( err ) {
				// виджет ещё ни разу не выполнялся - сбрасывать нечего
			}
			window.smartCaptcha.execute( widgetId );
		}

		// получаем токен заранее, не дожидаясь клика по кнопке отправки
		runCaptcha();

		form.addEventListener( 'submit', function ( e ) {
			if ( form.dataset.yscValidated === '1' ) {
				form.dataset.yscValidated = '0';
				return;
			}

			if ( hiddenInput.value ) {
				// токен уже готов заранее - пропускаем как обычную отправку,
				// без перехвата и без искусственного повторного submit
				setTimeout( runCaptcha, 500 );
				return;
			}

			e.preventDefault();
			e.stopImmediatePropagation();

			pendingSubmit = true;

			fallbackTimer = setTimeout( function () {
				pendingSubmit = false;
				triggerRealSubmit();
			}, ( window.sscefConfig && window.sscefConfig.fallbackTimeout ) || 8000 );

			runCaptcha();
		}, true );
	}

	function scan( root ) {
		( root || document ).querySelectorAll( '.ysc-smartcaptcha-widget' ).forEach( setupWidget );
	}

	ready( function () {
		scan( document );

		if ( window.elementorFrontend && window.elementorFrontend.hooks ) {
			window.elementorFrontend.hooks.addAction( 'frontend/element_ready/form.default', function ( $scope ) {
				scan( $scope[0] );
			} );
		}

		document.addEventListener( 'elementor/popup/show', function () {
			scan( document );
		} );
	} );
})();
