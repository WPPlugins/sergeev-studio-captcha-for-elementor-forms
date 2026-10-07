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

		// Попап Elementor Pro при загрузке лежит в разметке, а при первом
		// открытии переносится в модальное окно. iframe капчи при переносе
		// перезагружается и теряет связь с виджетом - токен так и не приходит.
		// Поэтому капча в попапе ставится только после открытия.
		if ( container.closest( '[data-elementor-type="popup"]' ) && ! container.closest( '.elementor-popup-modal' ) ) {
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

		// Elementor Pro шлёт нативное событие на window, а не на document.
		window.addEventListener( 'elementor/popup/show', function () {
			scan( document );
		} );

		// Старые версии Pro шлют только jQuery-событие на document.
		// Повторный scan безопасен: уже настроенные виджеты пропускаются.
		if ( window.jQuery ) {
			window.jQuery( document ).on( 'elementor/popup/show', function () {
				scan( document );
			} );
		}
	} );
})();
