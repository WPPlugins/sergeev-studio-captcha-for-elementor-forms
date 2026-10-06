( function () {
	'use strict';

	var cfg = window.sscefAdmin || {};
	var btn = document.getElementById( 'ysc-health-run' );
	var out = document.getElementById( 'ysc-health-results' );
	var sp = document.getElementById( 'ysc-health-spinner' );

	if ( ! btn || ! out ) {
		return;
	}

	function esc( s ) {
		var d = document.createElement( 'div' );
		d.textContent = ( s === null || s === undefined ) ? '' : String( s );
		return d.innerHTML;
	}

	function render( res ) {
		btn.disabled = false;
		if ( sp ) {
			sp.classList.remove( 'is-active' );
		}

		if ( ! res || ! res.success ) {
			out.textContent = cfg.strFail || '';
			return;
		}

		var icons = { ok: '✅', warn: '⚠️', fail: '❌' };
		var html = '<table class="widefat striped" style="max-width:820px;margin-top:8px;"><tbody>';

		( res.data.checks || [] ).forEach( function ( c ) {
			html += '<tr>' +
				'<td style="width:32px;font-size:16px;">' + ( icons[ c.status ] || '' ) + '</td>' +
				'<td style="width:220px;"><strong>' + esc( c.label ) + '</strong></td>' +
				'<td>' + esc( c.detail ) + '</td>' +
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
				btn.disabled = false;
				if ( sp ) {
					sp.classList.remove( 'is-active' );
				}
				out.textContent = cfg.strNet || '';
			} );
	} );
} )();
