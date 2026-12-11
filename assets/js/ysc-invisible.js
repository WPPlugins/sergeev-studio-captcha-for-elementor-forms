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

	var config = window.sscefConfig || {};
	var apiRequested = false;

	// Режим «все формы»: captcha.js не подключён тегом, грузим его сами и только
	// когда на странице нашлась форма. Вставленный скриптом тег не видят плагины
	// оптимизации, которые правят HTML, - локализовать или отложить его они не могут.
	function loadApi() {
		if ( apiRequested || window.sscefApiReady || ! config.apiUrl || document.getElementById( 'ysc-api-js' ) ) {
			return;
		}
		apiRequested = true;

		window.sscefApiOnLoad = function () {
			window.sscefApiReady = true;
			document.dispatchEvent( new Event( 'sscef:ready' ) );
		};

		var script = document.createElement( 'script' );
		script.id = 'ysc-api-js';
		script.src = config.apiUrl;
		script.async = true;
		document.head.appendChild( script );
	}

	// Режим «все формы»: в каждую форму Elementor Pro без поля капчи добавляем
	// то же, что выводит поле, - контейнер виджета и скрытый input для токена.
	// form_id есть только у форм конструктора, так что виджет входа Elementor не трогаем.
	function injectContainers( root ) {
		if ( ! config.allForms ) {
			return;
		}

		root.querySelectorAll( 'form.elementor-form' ).forEach( function ( form ) {
			if ( ! form.querySelector( 'input[name="form_id"]' ) || form.querySelector( '.ysc-smartcaptcha-widget' ) ) {
				return;
			}

			var box = document.createElement( 'div' );
			box.className = 'ysc-smartcaptcha-widget';

			var input = document.createElement( 'input' );
			input.type = 'hidden';
			input.className = 'ysc-smartcaptcha-token';
			input.name = 'sscef_captcha_token';
			input.value = '';

			form.appendChild( box );
			form.appendChild( input );
		} );
	}

	function scan( root ) {
		root = root || document;
		injectContainers( root );

		var widgets = root.querySelectorAll( '.ysc-smartcaptcha-widget' );
		if ( ! widgets.length ) {
			return;
		}

		if ( ! window.sscefApiReady ) {
			loadApi();
			ready( function () {
				scan( root );
			} );
			return;
		}

		widgets.forEach( setupWidget );
	}

	scan( document );

	// Формы, появившиеся позже: попапы Elementor Pro (при каждом открытии их
	// содержимое вставляется заново), подгрузка через AJAX. Хуки Elementor здесь
	// ненадёжны: с отложенным JS (WP Rocket и др.) elementorFrontend появляется
	// позже нашего скрипта.
	var rescanTimer = null;

	function rescanSoon() {
		if ( rescanTimer ) {
			return;
		}
		rescanTimer = setTimeout( function () {
			rescanTimer = null;
			scan( document );
		}, 50 );
	}

	if ( window.MutationObserver ) {
		new MutationObserver( function ( mutations ) {
			for ( var i = 0; i < mutations.length; i++ ) {
				var added = mutations[ i ].addedNodes;
				for ( var j = 0; j < added.length; j++ ) {
					var node = added[ j ];
					if ( node.nodeType === 1 && ( node.matches( 'form, .ysc-smartcaptcha-widget' ) || node.querySelector( 'form, .ysc-smartcaptcha-widget' ) ) ) {
						rescanSoon();
						return;
					}
				}
			}
		} ).observe( document.body, { childList: true, subtree: true } );
	}

	// Elementor Pro шлёт нативное событие на window, старые версии - только
	// jQuery-событие на document. Повторный scan безопасен: уже настроенные
	// виджеты пропускаются.
	window.addEventListener( 'elementor/popup/show', rescanSoon );

	if ( window.jQuery ) {
		window.jQuery( document ).on( 'elementor/popup/show', rescanSoon );
	}
})();
