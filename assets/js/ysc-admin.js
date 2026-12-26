( function () {
	'use strict';

	var cfg = window.sscefAdmin || {};
	var btn = document.getElementById( 'ysc-health-run' );
	var out = document.getElementById( 'ysc-health-results' );
	var sp = document.getElementById( 'ysc-health-spinner' );
	var studio = document.querySelector( '.ysc-studio' );
	var form = document.getElementById( 'ysc-settings-form' );

	if ( studio ) {
		var dismissedKey = 'sscef_studio_hidden:' + location.pathname;
		try {
			studio.hidden = localStorage.getItem( dismissedKey ) === '1';
		} catch ( error ) {
			studio.hidden = false;
		}
		studio.querySelector( 'button' ).addEventListener( 'click', function () {
			studio.hidden = true;
			try {
				localStorage.setItem( dismissedKey, '1' );
			} catch ( error ) {
				// При запрете хранилища баннер скрывается до перезагрузки.
			}
		} );
	}

	if ( ! btn || ! out || ! form ) {
		return;
	}

	// Проверка обращается к сохранённым ключам. Скрываем устаревшие результаты.
	var unsaved = false;
	var clearKey = form.querySelector( 'input[name$="[clear_server_key]"]' );
	if ( clearKey ) {
		clearKey.addEventListener( 'change', function () {
			document.getElementById( 'ysc-server-key' ).disabled = clearKey.checked;
		} );
	}

	form.addEventListener( 'input', function () {
		unsaved = true;
		btn.disabled = true;
		out.textContent = cfg.strSave;
	}, { once: true } );

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = ( s === null || s === undefined ) ? '' : String( s );
		return d.innerHTML;
	}

	function render( res, errorMessage ) {
		if ( sp ) {
			sp.classList.remove( 'is-active' );
		}
		if ( unsaved ) {
			return;
		}
		btn.disabled = false;

		if ( ! res || ! res.success ) {
			out.textContent = errorMessage || cfg.strFail || '';
			return;
		}

		var icons = { ok: 'yes-alt', warn: 'warning', fail: 'dismiss' };
		var html = '<table><tbody>';

		( res.data.checks || [] ).forEach( function ( c ) {
			html += '<tr>' +
				'<td><span aria-hidden="true" class="dashicons dashicons-' + ( icons[ c.status ] || 'info' ) + '"></span></td>' +
				'<td><strong>' + esc( c.label ) + '</strong>' + esc( c.detail ) + '</td>' +
				'</tr>';
		} );

		html += '</tbody></table>';
		out.innerHTML = html;
	}

	btn.addEventListener( 'click', function () {
		btn.disabled = true;
		if ( sp ) {
			sp.classList.add( 'is-active' );
		}
		out.innerHTML = '';

		var data = new FormData();
		data.append( 'action', 'sscef_health_check' );
		data.append( '_ajax_nonce', cfg.nonce || '' );

		fetch( cfg.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' } )
			.then( function ( r ) { return r.json(); } )
			.then( render )
			.catch( function () {
				render( null, cfg.strNet );
			} );
	} );
} )();
