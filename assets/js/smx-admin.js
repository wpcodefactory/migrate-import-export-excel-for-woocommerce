/**
 * Store Migration screens: Start, Export, Import (file, match columns, check, import, result), History, Settings.
 * Plain JavaScript on the engine's AJAX actions. Pro adds its parts with window.wpfactoryWcProcm.extend( function ( api ) {...} ).
 * The same file ships in the Pro plugin.
 */
( function () {
	'use strict';

	var C = window.wpfactoryWcProcmConfig || {};
	var root = document.getElementById( 'smx-app' );
	if ( ! root || ! window.wp || ! wp.i18n ) {
		return;
	}
	var __ = wp.i18n.__;
	var _n = wp.i18n._n;
	var sprintf = wp.i18n.sprintf;

	var state = { kind: 'products', upload: null, match: null, map: {}, mode: 'upsert', key: '', opts: {}, report: null, job: null, skipBad: false, exports: [] };
	var ext = { nav: [], screens: {}, kinds: [], modes: {}, startCards: [], resultActions: [], historyActions: [], matchExtras: [], exportKinds: [], settings: [], checkExtras: [] };
	var timer = null;

	/* Helpers */

	function el( tag, attrs, kids ) {
		var n = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			var v = attrs[ k ];
			if ( null === v || undefined === v || false === v ) {
				return;
			}
			if ( 'class' === k ) {
				n.className = v;
			} else if ( 'text' === k ) {
				n.textContent = v;
			} else if ( 0 === k.indexOf( 'on' ) ) {
				n.addEventListener( k.slice( 2 ), v );
			} else if ( true === v ) {
				n.setAttribute( k, '' );
			} else {
				n.setAttribute( k, v );
			}
		} );
		( Array.isArray( kids ) ? kids : [ kids ] ).forEach( function ( k ) {
			if ( null === k || undefined === k || false === k ) {
				return;
			}
			n.appendChild( 'string' === typeof k || 'number' === typeof k ? document.createTextNode( String( k ) ) : k );
		} );
		return n;
	}

	function post( action, data, file ) {
		var f = new FormData();
		f.append( 'action', action );
		f.append( 'secNonce', C.nonce );
		Object.keys( data || {} ).forEach( function ( k ) {
			var v = data[ k ];
			if ( v && 'object' === typeof v && ! Array.isArray( v ) ) {
				Object.keys( v ).forEach( function ( s ) {
					f.append( k + '[' + s + ']', v[ s ] );
				} );
			} else if ( Array.isArray( v ) ) {
				v.forEach( function ( x ) {
					f.append( k + '[]', x );
				} );
			} else if ( undefined !== v && null !== v ) {
				f.append( k, v );
			}
		} );
		if ( file ) {
			f.append( 'file', file );
		}
		return fetch( C.ajax, { method: 'POST', credentials: 'same-origin', body: f } ).then( function ( r ) {
			return r.json().catch( function () {
				return { success: false, data: { message: __( 'The server answered with an error. Try again, or check the PHP error log.', 'store-migration-products-orders-import-export-with-excel' ) } };
			} );
		} );
	}

	function num( n ) {
		return Number( n || 0 ).toLocaleString();
	}

	function when( ts ) {
		return ts ? new Date( ts * 1000 ).toLocaleString( [], { day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit' } ) : '';
	}

	function label( kind ) {
		return C.kinds[ kind ] ? C.kinds[ kind ].label : kind;
	}

	function btn( text, cls, onclick, attrs ) {
		return el( 'button', Object.assign( { type: 'button', class: 'smx-btn ' + ( cls || 'smx-btn-secondary' ), onclick: onclick }, attrs || {} ), text );
	}

	function link( text, href, cls ) {
		return el( 'a', { href: href, class: cls || '' }, text );
	}

	function card( title, body, foot, headExtra ) {
		return el( 'div', { class: 'smx-card' }, [
			title ? el( 'div', { class: 'smx-card-head' }, [ el( 'h2', { class: 'smx-card-title', text: title } ), headExtra || null ] ) : null,
			el( 'div', { class: 'smx-card-body' }, body ),
			foot ? el( 'div', { class: 'smx-card-foot' }, foot ) : null,
		] );
	}

	function head( eyebrow, title, lead, actions ) {
		return el( 'div', { class: 'smx-head' }, [
			el( 'div', {}, [ el( 'div', { class: 'smx-eyebrow', text: eyebrow } ), el( 'h1', { text: title } ), lead ? el( 'p', { class: 'smx-lead', text: lead } ) : null ] ),
			actions ? el( 'div', { class: 'smx-actions' }, actions ) : null,
		] );
	}

	function seg( name, options, value, onchange, ariaLabel ) {
		return el( 'div', { class: 'smx-seg', role: 'radiogroup', 'aria-label': ariaLabel || name }, Object.keys( options ).map( function ( k ) {
			return el( 'label', {}, [
				el( 'input', { type: 'radio', name: name, value: k, checked: k === value, onchange: function () {
					onchange( k );
				} } ),
				el( 'span', { text: options[ k ] } ),
			] );
		} ) );
	}

	function notice( text, kind ) {
		return el( 'div', { class: 'smx-notice ' + ( kind || 'bad' ), role: 'alert', text: text } );
	}

	function chip( text, kind ) {
		return el( 'span', { class: 'smx-chip ' + ( kind || 'plain' ), text: text } );
	}

	function stop() {
		if ( timer ) {
			clearTimeout( timer );
			timer = null;
		}
	}

	function go( hash ) {
		if ( location.hash === hash ) {
			show();
		} else {
			location.hash = hash;
		}
	}

	function counts( c ) {
		var out = [];
		if ( c.created ) {
			out.push( chip( sprintf( _n( '%s added', '%s added', c.created, 'store-migration-products-orders-import-export-with-excel' ), num( c.created ) ), 'ok' ) );
		}
		if ( c.updated ) {
			out.push( chip( sprintf( _n( '%s updated', '%s updated', c.updated, 'store-migration-products-orders-import-export-with-excel' ), num( c.updated ) ), 'ok' ) );
		}
		if ( c.deleted ) {
			out.push( chip( sprintf( _n( '%s deleted', '%s deleted', c.deleted, 'store-migration-products-orders-import-export-with-excel' ), num( c.deleted ) ), 'warn' ) );
		}
		if ( c.skipped ) {
			out.push( chip( sprintf( _n( '%s skipped', '%s skipped', c.skipped, 'store-migration-products-orders-import-export-with-excel' ), num( c.skipped ) ), 'plain' ) );
		}
		if ( c.failed ) {
			out.push( chip( sprintf( _n( '%s failed', '%s failed', c.failed, 'store-migration-products-orders-import-export-with-excel' ), num( c.failed ) ), 'bad' ) );
		}
		return out.length ? out : [ chip( __( 'Nothing changed', 'store-migration-products-orders-import-export-with-excel' ) ) ];
	}

	/* Frame */

	function frame( nav, content ) {
		var items = [
			[ 'start', __( 'Start', 'store-migration-products-orders-import-export-with-excel' ) ],
			[ 'export', __( 'Export', 'store-migration-products-orders-import-export-with-excel' ) ],
			[ 'import', __( 'Import', 'store-migration-products-orders-import-export-with-excel' ) ],
			[ 'history', __( 'History', 'store-migration-products-orders-import-export-with-excel' ) ],
		].concat( ext.nav ).concat( [ [ 'settings', __( 'Settings', 'store-migration-products-orders-import-export-with-excel' ) ] ] );
		var pill = C.ai && C.ai.available ? el( 'a', { class: 'smx-pill', href: C.ai.ready ? '#settings' : C.ai.connect }, [ el( 'span', { class: 'smx-spark', 'aria-hidden': 'true', text: '✦' } ), C.ai.ready && C.ai.pill ? C.ai.pill : __( 'AI credits', 'store-migration-products-orders-import-export-with-excel' ) ] ) : null;
		root.innerHTML = '';
		root.appendChild( el( 'header', { class: 'smx-top' }, [
			el( 'div', { class: 'smx-left' }, [
				el( 'div', { class: 'smx-brand' }, [ el( 'img', { src: C.logo, width: 32, height: 32, alt: '' } ), C.name, 'pro' === C.edition ? el( 'span', { class: 'smx-edition', text: 'Pro' } ) : null ] ),
				el( 'nav', { class: 'smx-nav', 'aria-label': C.name }, items.map( function ( i ) {
					return el( 'a', { href: '#' + i[ 0 ], class: i[ 0 ] === nav ? 'on' : '', 'aria-current': i[ 0 ] === nav ? 'page' : null, text: i[ 1 ] } );
				} ) ),
			] ),
			pill,
		] ) );
		root.appendChild( el( 'main', { class: 'smx-page' }, content ) );
		window.scrollTo( 0, 0 );
	}

	/* Start */

	function screenStart() {
		var order = [ 'terms', 'products', 'customers', 'coupons', 'orders', 'subscriptions', 'reviews' ].filter( function ( k ) {
			return C.kinds[ k ];
		} );
		var texts = {
			products: __( 'Every product type with variations, images by web address, categories and attributes.', 'store-migration-products-orders-import-export-with-excel' ),
			customers: __( 'Accounts with their addresses. Passwords keep working after the move.', 'store-migration-products-orders-import-export-with-excel' ),
			coupons: __( 'Expiry dates, limits and restrictions come along.', 'store-migration-products-orders-import-export-with-excel' ),
			orders: __( 'Imported as they were: same numbers, dates and totals, no emails, stock unchanged.', 'store-migration-products-orders-import-export-with-excel' ),
			reviews: __( 'Ratings and texts, on the right products.', 'store-migration-products-orders-import-export-with-excel' ),
			subscriptions: __( 'Dates and payment tokens, so renewals keep working.', 'store-migration-products-orders-import-export-with-excel' ),
			terms: __( 'Categories with their parents, images and order; tags; attribute terms.', 'store-migration-products-orders-import-export-with-excel' ),
		};
		var recent = el( 'ul', { class: 'smx-list' }, el( 'li', { class: 'smx-muted', text: __( 'Loading...', 'store-migration-products-orders-import-export-with-excel' ) } ) );
		var steps = el( 'ol', { class: 'smx-steps' }, order.map( function ( k, i ) {
			return el( 'li', {}, [
				el( 'span', { class: 'smx-num' + ( C.kinds[ k ].count ? ' done' : '' ), text: C.kinds[ k ].count ? '✓' : String( i + 1 ) } ),
				el( 'div', {}, [ el( 'b', { text: label( k ) } ), el( 'p', { text: sprintf( __( '%1$s in this store. %2$s', 'store-migration-products-orders-import-export-with-excel' ), num( C.kinds[ k ].count ), texts[ k ] || '' ) } ) ] ),
				el( 'div', { class: 'smx-actions' }, [ link( __( 'Export', 'store-migration-products-orders-import-export-with-excel' ), '#export/' + k, 'smx-btn smx-btn-secondary smx-btn-sm' ), link( __( 'Import', 'store-migration-products-orders-import-export-with-excel' ), '#import/' + k, 'smx-btn smx-btn-secondary smx-btn-sm' ) ] ),
			] );
		} ) );
		var side = [
			card( __( 'Coming from another store?', 'store-migration-products-orders-import-export-with-excel' ), [
				el( 'p', { style: 'margin:0 0 10px' }, [ el( 'b', { text: __( 'Another WooCommerce store:', 'store-migration-products-orders-import-export-with-excel' ) } ), ' ', __( 'install Store Migration there too and export each type.', 'store-migration-products-orders-import-export-with-excel' ) ] ),
				el( 'p', { style: 'margin:0' }, [ el( 'b', { text: __( 'Shopify, Magento or a spreadsheet:', 'store-migration-products-orders-import-export-with-excel' ) } ), ' ', __( 'export products, customers and orders as CSV or Excel. We match the columns for you.', 'store-migration-products-orders-import-export-with-excel' ) ] ),
			] ),
			card( __( 'Recent jobs', 'store-migration-products-orders-import-export-with-excel' ), recent, null, link( __( 'All', 'store-migration-products-orders-import-export-with-excel' ), '#history' ) ),
		];
		if ( 'free' === C.edition ) {
			side.push( card( __( 'What Pro adds', 'store-migration-products-orders-import-export-with-excel' ), [
				el( 'p', { class: 'smx-muted', style: 'margin:0 0 10px', text: __( 'One workbook for the whole store, reviews and subscriptions, undo of any import, scheduled imports and exports, Shopify files as they are, XML, ACF, WPML and Polylang, delete by sheet.', 'store-migration-products-orders-import-export-with-excel' ) } ),
				link( __( 'See Store Migration Pro', 'store-migration-products-orders-import-export-with-excel' ), C.urls.pro ),
			] ) );
		}
		ext.startCards.forEach( function ( f ) {
			side.push( f() );
		} );
		frame( 'start', [
			head( C.name, __( 'Move your store, or edit it in Excel', 'store-migration-products-orders-import-export-with-excel' ), __( 'Export from your old store, import here. Every file is checked before anything changes, and imports never email your customers.', 'store-migration-products-orders-import-export-with-excel' ), [
				link( __( 'Export', 'store-migration-products-orders-import-export-with-excel' ), '#export/products', 'smx-btn smx-btn-secondary' ),
				link( __( 'Import a file', 'store-migration-products-orders-import-export-with-excel' ), '#import/products', 'smx-btn smx-btn-primary' ),
			] ),
			el( 'div', { class: 'smx-grid' }, [
				el( 'div', { class: 'smx-stack' }, [
					el( 'div', { class: 'smx-card' }, [
						el( 'div', { class: 'smx-card-head' }, [ el( 'h2', { class: 'smx-card-title', text: __( 'Move a store, in this order', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'span', { class: 'smx-muted smx-small', text: __( 'Orders need their products and customers first', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ),
						steps,
					] ),
					card( __( 'Edit in Excel', 'store-migration-products-orders-import-export-with-excel' ), el( 'div', { style: 'display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap' }, [
						el( 'div', {}, [ el( 'b', { text: __( 'Change prices and stock in a sheet', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'p', { class: 'smx-muted', style: 'margin:4px 0 0', text: __( 'Export your products, edit them in Excel, import the file back with "Update existing". Only the columns in your file change.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ),
						link( __( 'Export products', 'store-migration-products-orders-import-export-with-excel' ), '#export/products', 'smx-btn smx-btn-secondary' ),
					] ) ),
				] ),
				el( 'div', { class: 'smx-stack' }, side ),
			] ),
		] );
		post( 'wpfactory_wc_procm_start', {} ).then( function ( r ) {
			recent.innerHTML = '';
			var list = r.success ? r.data.recent : [];
			if ( ! list.length ) {
				recent.appendChild( el( 'li', { class: 'smx-muted', text: __( 'No import yet.', 'store-migration-products-orders-import-export-with-excel' ) } ) );
			}
			list.forEach( function ( e ) {
				recent.appendChild( el( 'li', {}, [ el( 'span', {}, [ el( 'b', { text: e.file || e.ref } ), el( 'br' ), el( 'span', { class: 'smx-muted smx-small', text: sprintf( __( '%1$s import, %2$s', 'store-migration-products-orders-import-export-with-excel' ), label( e.kind ), when( e.ended ) ) } ) ] ), el( 'span', {}, counts( e.counts ) ) ] ) );
			} );
		} );
	}

	/* Export */

	function exportFilters( kind ) {
		var f = state.exportFilters = state.exportFilters || {};
		var box = [];
		function checks( key, options, title ) {
			f[ key ] = f[ key ] || Object.keys( options );
			box.push( el( 'div', { class: 'smx-field' }, [ el( 'b', { text: title } ), el( 'div', { class: 'smx-checks' }, Object.keys( options ).map( function ( k ) {
				return el( 'label', {}, [ el( 'input', { type: 'checkbox', checked: f[ key ].indexOf( k ) > -1, onchange: function ( e ) {
					f[ key ] = e.target.checked ? f[ key ].concat( [ k ] ) : f[ key ].filter( function ( x ) {
						return x !== k;
					} );
				} } ), options[ k ] ] );
			} ) ) ] ) );
		}
		if ( 'orders' === kind ) {
			var st = {};
			Object.keys( C.statuses ).forEach( function ( k ) {
				if ( 'wc-checkout-draft' !== k ) {
					st[ k.replace( /^wc-/, '' ) ] = C.statuses[ k ];
				}
			} );
			checks( 'status', st, __( 'Order status', 'store-migration-products-orders-import-export-with-excel' ) );
			box.push( el( 'div', { class: 'smx-field', style: 'display:flex;gap:12px;flex-wrap:wrap' }, [
				el( 'label', {}, [ el( 'span', { class: 'smx-muted smx-small', style: 'display:block', text: __( 'From', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'input', { type: 'date', value: f.date_from || '', onchange: function ( e ) {
					f.date_from = e.target.value;
				} } ) ] ),
				el( 'label', {}, [ el( 'span', { class: 'smx-muted smx-small', style: 'display:block', text: __( 'To', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'input', { type: 'date', value: f.date_to || '', onchange: function ( e ) {
					f.date_to = e.target.value;
				} } ) ] ),
			] ) );
		} else if ( 'products' === kind ) {
			checks( 'status', { publish: __( 'Published', 'store-migration-products-orders-import-export-with-excel' ), draft: __( 'Draft', 'store-migration-products-orders-import-export-with-excel' ), pending: __( 'Pending', 'store-migration-products-orders-import-export-with-excel' ), private: __( 'Private', 'store-migration-products-orders-import-export-with-excel' ) }, __( 'Product status', 'store-migration-products-orders-import-export-with-excel' ) );
			checks( 'type', { simple: __( 'Simple', 'store-migration-products-orders-import-export-with-excel' ), variable: __( 'Variable, with variations', 'store-migration-products-orders-import-export-with-excel' ), grouped: __( 'Grouped', 'store-migration-products-orders-import-export-with-excel' ), external: __( 'External', 'store-migration-products-orders-import-export-with-excel' ) }, __( 'Product type', 'store-migration-products-orders-import-export-with-excel' ) );
		} else if ( 'customers' === kind ) {
			box.push( el( 'div', { class: 'smx-field' }, el( 'label', { style: 'display:flex;gap:8px;align-items:flex-start' }, [ el( 'input', { type: 'checkbox', checked: !! f.passwords, onchange: function ( e ) {
				f.passwords = e.target.checked;
			} } ), el( 'span', {}, [ el( 'b', { text: __( 'Include password hashes', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'br' ), el( 'span', { class: 'smx-muted', text: __( 'So passwords keep working on the new store. Keep the file private.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ) ] ) ) );
		} else if ( 'coupons' === kind ) {
			checks( 'status', { publish: __( 'Published', 'store-migration-products-orders-import-export-with-excel' ), draft: __( 'Draft', 'store-migration-products-orders-import-export-with-excel' ), pending: __( 'Pending', 'store-migration-products-orders-import-export-with-excel' ), private: __( 'Private', 'store-migration-products-orders-import-export-with-excel' ) }, __( 'Coupon status', 'store-migration-products-orders-import-export-with-excel' ) );
		}
		return box;
	}

	function screenExport( kind ) {
		var kinds = {};
		Object.keys( C.kinds ).forEach( function ( k ) {
			kinds[ k ] = label( k );
		} );
		ext.exportKinds.forEach( function ( x ) {
			kinds[ x.kind ] = x.label;
		} );
		kind = kinds[ kind ] ? kind : 'products';
		state.exportFilters = {};
		state.format = state.format || 'xlsx';
		var fmts = {};
		C.formats.forEach( function ( f ) {
			fmts[ f ] = { xlsx: __( 'Excel (.xlsx)', 'store-migration-products-orders-import-export-with-excel' ), csv: 'CSV', xml: 'XML' }[ f ] || f;
		} );
		var files = el( 'ul', { class: 'smx-list' } );
		var msg = el( 'div' );
		var custom = ext.exportKinds.filter( function ( x ) {
			return x.kind === kind;
		} )[ 0 ];
		var create = btn( __( 'Create export file', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-primary', function () {
			create.disabled = true;
			msg.innerHTML = '';
			var start = custom ? custom.start( state ) : post( 'wpfactory_wc_procm_export_start', { smx_kind: kind, format: state.format, filters: flatten( state.exportFilters ) } );
			start.then( function ( r ) {
				create.disabled = false;
				if ( ! r.success ) {
					msg.appendChild( notice( r.data.message ) );
					return;
				}
				state.exports.unshift( r.data );
				drawFiles();
				poll( r.data, custom );
			} );
		} );
		function flatten( f ) {
			var out = {};
			Object.keys( f ).forEach( function ( k ) {
				if ( false === f[ k ] || undefined === f[ k ] ) {
					return; // An unticked box sends nothing, never the text "false".
				}
				out[ k ] = Array.isArray( f[ k ] ) ? f[ k ].join( ',' ) : ( true === f[ k ] ? '1' : f[ k ] );
			} );
			return out;
		}
		function drawFiles() {
			files.innerHTML = '';
			if ( ! state.exports.length ) {
				files.appendChild( el( 'li', { class: 'smx-muted', text: __( 'No file yet.', 'store-migration-products-orders-import-export-with-excel' ) } ) );
			}
			state.exports.forEach( function ( j ) {
				var right = 'done' === j.state ? link( __( 'Download', 'store-migration-products-orders-import-export-with-excel' ), j.url ) : ( 'failed' === j.state ? chip( __( 'Failed', 'store-migration-products-orders-import-export-with-excel' ), 'bad' ) : chip( __( 'Working', 'store-migration-products-orders-import-export-with-excel' ) ) );
				var sub = 'done' === j.state ? sprintf( _n( '%s record', '%s records', j.total, 'store-migration-products-orders-import-export-with-excel' ), num( j.total ) ) : sprintf( __( 'Preparing: %1$s of %2$s', 'store-migration-products-orders-import-export-with-excel' ), num( j.done ), num( j.total ) );
				// Products of types the export does not handle yet (subscriptions, bundles...) are named, never dropped silently.
				var other = j.other && ! Array.isArray( j.other ) ? Object.keys( j.other ) : [];
				var left = other.reduce( function ( s, k ) {
					return s + j.other[ k ];
				}, 0 );
				var note = left ? el( 'span', { class: 'smx-small', style: 'display:block', text: sprintf( _n( '%1$s product of another type was left out (%2$s): this export does not have that type yet.', '%1$s products of other types were left out (%2$s): this export does not have those types yet.', left, 'store-migration-products-orders-import-export-with-excel' ), num( left ), other.join( ', ' ) ) } ) : null;
				files.appendChild( el( 'li', {}, [ el( 'span', {}, [ el( 'b', { text: j.name } ), el( 'br' ), el( 'span', { class: 'smx-muted smx-small', text: sub } ), note ] ), right ] ) );
			} );
		}
		function poll( j, c ) {
			if ( 'running' !== j.state ) {
				return;
			}
			setTimeout( function () {
				( c ? c.status( j ) : post( 'wpfactory_wc_procm_export_status', { job: j.job } ) ).then( function ( r ) {
					if ( r.success ) {
						var i = state.exports.findIndex( function ( x ) {
							return x.job === r.data.job;
						} );
						state.exports[ i > -1 ? i : 0 ] = r.data;
						drawFiles();
						poll( r.data, c );
					}
				} );
			}, 900 );
		}
		var body = [
			el( 'div', { class: 'smx-field' }, [ el( 'b', { text: __( 'What to export', 'store-migration-products-orders-import-export-with-excel' ) } ), seg( 'smx-et', kinds, kind, function ( k ) {
				go( '#export/' + k );
			}, __( 'What to export', 'store-migration-products-orders-import-export-with-excel' ) ) ] ),
		].concat( custom ? custom.fields( state ) : exportFilters( kind ) );
		if ( ! custom || custom.formats ) {
			body.push( el( 'div', { class: 'smx-field', style: 'margin-bottom:0' }, [ el( 'b', { text: __( 'File type', 'store-migration-products-orders-import-export-with-excel' ) } ), seg( 'smx-ef', fmts, state.format, function ( f ) {
				state.format = f;
			}, __( 'File type', 'store-migration-products-orders-import-export-with-excel' ) ) ] ) );
		}
		frame( 'export', [
			head( __( 'Export', 'store-migration-products-orders-import-export-with-excel' ), __( 'Export to Excel', 'store-migration-products-orders-import-export-with-excel' ), __( 'The file has every column the import needs, so it imports here or on another store as it is.', 'store-migration-products-orders-import-export-with-excel' ) ),
			el( 'div', { class: 'smx-grid' }, [
				el( 'div', { class: 'smx-stack' }, [ msg, el( 'div', { class: 'smx-card' }, [ el( 'div', { class: 'smx-card-body' }, body ), el( 'div', { class: 'smx-card-foot' }, [ el( 'span', { class: 'smx-muted smx-small', text: __( 'The file is built on your server in the background; you can leave this page.', 'store-migration-products-orders-import-export-with-excel' ) } ), create ] ) ] ) ] ),
				el( 'div', { class: 'smx-stack' }, [ card( __( 'Your files', 'store-migration-products-orders-import-export-with-excel' ), files, el( 'span', { class: 'smx-muted smx-small', text: __( 'Files are deleted from your server after a day.', 'store-migration-products-orders-import-export-with-excel' ) } ) ) ] ),
			] ),
		] );
		drawFiles();
		post( 'wpfactory_wc_procm_export_list', {} ).then( function ( r ) {
			if ( r.success ) {
				var have = state.exports.map( function ( x ) {
					return x.job;
				} );
				r.data.forEach( function ( j ) {
					if ( have.indexOf( j.job ) < 0 ) {
						state.exports.push( j );
					}
				} );
				drawFiles();
			}
		} );
	}

	/* Import 1: file */

	function screenUpload( kind ) {
		var kinds = {};
		Object.keys( C.kinds ).forEach( function ( k ) {
			kinds[ k ] = label( k );
		} );
		ext.kinds.forEach( function ( x ) {
			kinds[ x.kind ] = x.label;
		} );
		state.kind = kinds[ kind ] ? kind : 'products';
		var custom = ext.kinds.filter( function ( x ) {
			return x.kind === state.kind;
		} )[ 0 ];
		var msg = el( 'div' );
		var input = el( 'input', { type: 'file', id: 'smx-file', class: 'smx-sr', accept: C.types.map( function ( t ) {
			return '.' + t;
		} ).join( ',' ), onchange: function ( e ) {
			send( e.target.files[ 0 ] );
		} } );
		var drop = el( 'div', { class: 'smx-drop' }, [
			el( 'strong', { text: __( 'Drop your file here', 'store-migration-products-orders-import-export-with-excel' ) } ),
			el( 'span', { class: 'smx-muted', text: sprintf( __( '%s. The first row holds the column names.', 'store-migration-products-orders-import-export-with-excel' ), C.types.map( function ( t ) {
				return '.' + t;
			} ).join( ', ' ) ) } ),
			el( 'div', { class: 'smx-actions', style: 'justify-content:center;margin-top:14px' }, [ input, el( 'label', { for: 'smx-file', class: 'smx-btn smx-btn-primary', tabindex: '0', onkeydown: function ( e ) {
				if ( 'Enter' === e.key || ' ' === e.key ) {
					e.preventDefault();
					input.click();
				}
			} }, __( 'Choose a file', 'store-migration-products-orders-import-export-with-excel' ) ) ] ),
		] );
		[ 'dragover', 'dragenter' ].forEach( function ( ev ) {
			drop.addEventListener( ev, function ( e ) {
				e.preventDefault();
				drop.classList.add( 'over' );
			} );
		} );
		[ 'dragleave', 'drop' ].forEach( function ( ev ) {
			drop.addEventListener( ev, function () {
				drop.classList.remove( 'over' );
			} );
		} );
		drop.addEventListener( 'drop', function ( e ) {
			e.preventDefault();
			if ( e.dataTransfer.files[ 0 ] ) {
				send( e.dataTransfer.files[ 0 ] );
			}
		} );
		function send( file ) {
			if ( ! file ) {
				return;
			}
			msg.innerHTML = '';
			msg.appendChild( notice( sprintf( __( 'Reading %s...', 'store-migration-products-orders-import-export-with-excel' ), file.name ), 'ok' ) );
			( custom ? custom.upload( file ) : post( 'wpfactory_wc_procm_upload', { smx_kind: state.kind }, file ) ).then( function ( r ) {
				msg.innerHTML = '';
				if ( ! r.success ) {
					msg.appendChild( notice( r.data.message ) );
					return;
				}
				state.upload = r.data;
				state.map = {};
				state.report = null;
				state.mode = 'upsert';
				state.key = '';
				state.template = '';
				state.skipBad = false;
				state.opts = { smx_emails: C.settings.emails ? '1' : '' };
				go( custom ? custom.next : '#match' );
			} );
		}
		frame( 'import', [
			head( __( 'Import, step 1 of 3', 'store-migration-products-orders-import-export-with-excel' ), __( 'Import a file', 'store-migration-products-orders-import-export-with-excel' ), __( 'You check every change before anything is saved.', 'store-migration-products-orders-import-export-with-excel' ) ),
			el( 'div', { class: 'smx-grid' }, [
				el( 'div', { class: 'smx-stack' }, [ msg, el( 'div', { class: 'smx-card' }, el( 'div', { class: 'smx-card-body' }, [
					el( 'div', { class: 'smx-field' }, [ el( 'b', { text: __( 'What is in the file?', 'store-migration-products-orders-import-export-with-excel' ) } ), seg( 'smx-it', kinds, state.kind, function ( k ) {
						go( '#import/' + k );
					}, __( 'What is in the file?', 'store-migration-products-orders-import-export-with-excel' ) ) ] ),
					drop,
				] ) ) ] ),
				el( 'div', { class: 'smx-stack' }, [
					card( null, [ el( 'b', { text: __( 'Which file works?', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'p', { class: 'smx-muted', style: 'margin:6px 0 0', text: __( 'Our own export imports as it is. Files from Shopify, Magento or another system work too: we match the columns by name, and AI can match the rest.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ),
					'orders' === state.kind ? card( null, [ el( 'b', { text: __( 'Orders come in as they were', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'p', { class: 'smx-muted', style: 'margin:6px 0 0', text: __( 'Same order numbers, dates, prices, tax and shipping. No emails to customers or to you, and stock stays as it is.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ) : null,
				] ),
			] ),
		] );
	}

	/* Import 2: match columns */

	function request( dry ) {
		var r = { row_action: 'wpfactory_wc_procm_row', smx_kind: state.kind, smx_mode: state.mode, smx_match: state.key, smx_file: state.upload.token, smx_total: state.upload.total, smx_file_name: state.upload.file, smx_map: state.map };
		Object.keys( state.opts ).forEach( function ( k ) {
			r[ k ] = state.opts[ k ];
		} );
		if ( dry ) {
			r.smx_dry = '1';
		}
		if ( ! dry && state.skipBad ) {
			r.smx_skip_bad = '1';
		}
		return r;
	}

	function screenMatch() {
		if ( ! state.upload ) {
			go( '#import/' + state.kind );
			return;
		}
		var msg = el( 'div' );
		var tbody = el( 'tbody' );
		var lead = el( 'p', { class: 'smx-lead' } );
		var side = el( 'div', { class: 'smx-stack' } );
		frame( 'import', [
			head( sprintf( _n( 'Import, step 2 of 3, %1$s, %2$s row', 'Import, step 2 of 3, %1$s, %2$s rows', state.upload.total - 1, 'store-migration-products-orders-import-export-with-excel' ), state.upload.file, num( state.upload.total - 1 ) ), __( 'Match your columns', 'store-migration-products-orders-import-export-with-excel' ), null, aiButton() ),
			lead,
			msg,
			el( 'div', { class: 'smx-grid' }, [
				el( 'div', { class: 'smx-card' }, [
					el( 'div', { class: 'smx-table-wrap' }, el( 'table', { class: 'smx-mapping' }, [ el( 'thead', {}, el( 'tr', {}, [ el( 'th', { text: __( 'Your column', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'First value', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'Goes to', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th' ) ] ) ), tbody ] ) ),
					el( 'div', { class: 'smx-card-foot' }, [ link( __( 'Back', 'store-migration-products-orders-import-export-with-excel' ), '#import/' + state.kind, 'smx-btn smx-btn-text' ), btn( __( 'Check my file', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-primary', function () {
						if ( ! Object.keys( state.map ).length ) {
							msg.innerHTML = '';
							msg.appendChild( notice( __( 'Match at least one column.', 'store-migration-products-orders-import-export-with-excel' ) ) );
							return;
						}
						go( '#check' );
					} ) ] ),
				] ),
				side,
			] ),
		] );
		function aiButton() {
			if ( ! C.ai || ! C.ai.available ) {
				return null;
			}
			return [ btn( [ el( 'span', { class: 'smx-spark', 'aria-hidden': 'true', text: '✦' } ), __( 'Match the rest with AI', 'store-migration-products-orders-import-export-with-excel' ), el( 'span', { class: 'smx-muted smx-small', text: __( 'about 1 credit', 'store-migration-products-orders-import-export-with-excel' ) } ) ], 'smx-btn-secondary', function ( e ) {
				if ( ! C.ai.ready ) {
					location.href = C.ai.connect;
					return;
				}
				e.currentTarget.disabled = true;
				post( 'wpfactory_wc_procm_ai_columns', { smx_kind: state.kind, smx_file: state.upload.token } ).then( function ( r ) {
					msg.innerHTML = '';
					if ( ! r.success ) {
						msg.appendChild( notice( r.data.message ) );
						return;
					}
					r.data.columns.forEach( function ( c ) {
						Object.keys( state.map ).forEach( function ( f ) {
							if ( state.map[ f ] === c.column ) {
								delete state.map[ f ];
							}
						} );
						if ( 'ignore' !== c.field ) {
							state.map[ c.field ] = c.column;
						}
						state.match.columns.forEach( function ( col ) {
							if ( col.col === c.column ) {
								col.field = 'ignore' === c.field ? '' : c.field;
								col.status = c.confidence >= 0.8 ? 'ai' : 'check';
							}
						} );
					} );
					rows();
					msg.appendChild( notice( r.data.message || sprintf( _n( 'AI matched %s column. Check the ones marked AI.', 'AI matched %s columns. Check the ones marked AI.', r.data.columns.length, 'store-migration-products-orders-import-export-with-excel' ), num( r.data.columns.length ) ), 'ok' ) );
				} );
			} ) ];
		}
		function rows() {
			tbody.innerHTML = '';
			var fields = state.match.fields;
			state.match.columns.forEach( function ( c ) {
				var sel = el( 'select', { 'aria-label': sprintf( __( 'Field for %s', 'store-migration-products-orders-import-export-with-excel' ), c.header || c.col ), class: 'check' === c.status || ! c.field ? 'low' : '', onchange: function ( e ) {
					Object.keys( state.map ).forEach( function ( f ) {
						if ( state.map[ f ] === c.col ) {
							delete state.map[ f ];
						}
					} );
					if ( e.target.value ) {
						if ( state.map[ e.target.value ] ) {
							state.match.columns.forEach( function ( o ) {
								if ( o.col === state.map[ e.target.value ] ) {
									o.field = '';
								}
							} );
						}
						state.map[ e.target.value ] = c.col;
					}
					c.field = e.target.value;
					c.status = e.target.value ? 'matched' : 'skipped';
					rows();
				} }, [ el( 'option', { value: '', text: __( 'Skip this column', 'store-migration-products-orders-import-export-with-excel' ) } ) ].concat( Object.keys( fields ).map( function ( k ) {
					// The server sends each field as its label (text); an object with a label is read too.
					var f = fields[ k ];
					return el( 'option', { value: k, selected: k === c.field, text: ( f && 'object' === typeof f ? f.label : f ) || k } );
				} ) ) );
				var st = c.field ? ( 'check' === c.status ? chip( __( 'Check', 'store-migration-products-orders-import-export-with-excel' ), 'warn' ) : ( 'ai' === c.status ? chip( 'AI', 'info' ) : chip( __( 'Matched', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ) ) ) : chip( 'not_imported' === c.status ? __( 'Not imported', 'store-migration-products-orders-import-export-with-excel' ) : __( 'Skipped', 'store-migration-products-orders-import-export-with-excel' ) );
				tbody.appendChild( el( 'tr', {}, [ el( 'td', {}, el( 'b', { text: c.header || c.col } ) ), el( 'td', { class: 'smx-muted', text: c.sample || '' } ), el( 'td', {}, sel ), el( 'td', {}, st ) ] ) );
			} );
			var matched = Object.keys( state.map ).length;
			lead.textContent = sprintf( __( '%1$s of %2$s columns go to a field. Check the highlighted ones; skipped columns are not imported.', 'store-migration-products-orders-import-export-with-excel' ), num( matched ), num( state.match.columns.length ) );
		}
		function options() {
			side.innerHTML = '';
			var modes = Object.assign( {}, C.modes, ext.modes );
			var keys = state.match.match_keys;
			if ( ! keys[ state.key ] ) {
				state.key = Object.keys( keys )[ 0 ];
			}
			var body = [
				el( 'div', { class: 'smx-field' }, [ el( 'b', { text: __( 'How to import', 'store-migration-products-orders-import-export-with-excel' ) } ), seg( 'smx-mode', modes, state.mode, function ( m ) {
					state.mode = m;
					options();
				}, __( 'How to import', 'store-migration-products-orders-import-export-with-excel' ) ) ] ),
				el( 'div', { class: 'smx-field' }, [ el( 'label', { for: 'smx-key' }, el( 'b', { text: __( 'Find existing records by', 'store-migration-products-orders-import-export-with-excel' ) } ) ), el( 'select', { id: 'smx-key', onchange: function ( e ) {
					state.key = e.target.value;
				} }, Object.keys( keys ).map( function ( k ) {
					return el( 'option', { value: k, selected: k === state.key, text: keys[ k ] } );
				} ) ) ] ),
			];
			if ( 'orders' === state.kind ) {
				body.push( el( 'label', { style: 'display:flex;gap:8px' }, [ el( 'input', { type: 'checkbox', checked: !! state.opts.smx_create_customers, onchange: function ( e ) {
					state.opts.smx_create_customers = e.target.checked ? '1' : '';
				} } ), el( 'span', { text: __( 'Add a customer account when the customer email has none (no email is sent)', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ) );
			}
			if ( 'customers' === state.kind ) {
				body.push( el( 'label', { style: 'display:flex;gap:8px' }, [ el( 'input', { type: 'checkbox', checked: !! state.opts.smx_emails, onchange: function ( e ) {
					state.opts.smx_emails = e.target.checked ? '1' : '';
				} } ), el( 'span', { text: __( 'Send account emails (new account, password or email changed)', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ) );
			}
			ext.matchExtras.forEach( function ( f ) {
				var x = f( state, options );
				if ( x ) {
					body.push( x );
				}
			} );
			side.appendChild( card( __( 'Import settings', 'store-migration-products-orders-import-export-with-excel' ), body, el( 'span', { class: 'smx-muted smx-small', text: 'overwrite' === state.mode ? __( 'Overwrite: an empty cell clears that field.', 'store-migration-products-orders-import-export-with-excel' ) : __( 'Only the columns in your file change. Imports never email your customers.', 'store-migration-products-orders-import-export-with-excel' ) } ) ) );
		}
		post( 'wpfactory_wc_procm_match', { smx_kind: state.kind, smx_file: state.upload.token, smx_template: state.template || '' } ).then( function ( r ) {
			if ( ! r.success ) {
				msg.appendChild( notice( r.data && r.data.message ? r.data.message : __( 'The file could not be read.', 'store-migration-products-orders-import-export-with-excel' ) ) );
				return;
			}
			state.match = r.data;
			if ( ! Object.keys( state.map ).length ) {
				state.map = Object.assign( {}, r.data.map );
				// A saved matching chosen on this screen (Pro) also brings its import mode and lookup key.
				if ( r.data.template ) {
					state.mode = r.data.template.mode || state.mode;
					state.key = r.data.template.match || state.key;
				}
			}
			rows();
			options();
		} );
	}

	/* Import 3: check */

	function pollJob( token, onUpdate, onDone ) {
		stop();
		timer = setTimeout( function () {
			post( 'wpfactory_wc_procm_job_status', { smx_file: token } ).then( function ( r ) {
				if ( ! r.success ) {
					onDone( null, r.data && r.data.message );
					return;
				}
				onUpdate( r.data );
				if ( 'running' === r.data.state ) {
					pollJob( token, onUpdate, onDone );
				} else {
					onDone( r.data );
				}
			} );
		}, 700 );
	}

	function screenCheck() {
		if ( ! state.upload ) {
			go( '#import/' + state.kind );
			return;
		}
		var area = el( 'div', {}, [ card( null, [ el( 'b', { text: __( 'Checking every row. Nothing is saved yet.', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'div', { class: 'smx-bar', style: 'margin-top:12px', role: 'progressbar', 'aria-label': __( 'Check progress', 'store-migration-products-orders-import-export-with-excel' ) }, el( 'i' ) ) ] ) ] );
		frame( 'import', [ head( sprintf( __( 'Import, step 3 of 3, %s, nothing is saved yet', 'store-migration-products-orders-import-export-with-excel' ), state.upload.file ), __( 'Check my file', 'store-migration-products-orders-import-export-with-excel' ) ), area ] );
		post( 'wpfactory_wc_procm_job_start', request( true ) ).then( function ( r ) {
			if ( ! r.success ) {
				area.innerHTML = '';
				area.appendChild( notice( r.data.message ) );
				return;
			}
			pollJob( state.upload.token, function ( j ) {
				var bar = area.querySelector( '.smx-bar i' );
				if ( bar && j.total ) {
					bar.style.width = Math.min( 100, Math.round( 100 * j.done / j.total ) ) + '%';
				}
			}, function () {
				post( 'wpfactory_wc_procm_report', { smx_kind: state.kind, smx_file: state.upload.token, all: '1' } ).then( function ( rr ) {
					if ( rr.success ) {
						state.report = rr.data;
						drawReport( area );
					} else {
						area.innerHTML = '';
						area.appendChild( notice( rr.data.message ) );
					}
				} );
			} );
		} );
	}

	function drawReport( area ) {
		var rep = state.report;
		var s = rep.summary;
		var deleting = 'delete' === state.mode;
		var will = deleting ? ( s.deleted || 0 ) : s.created + s.updated;
		var go1 = btn( deleting ? sprintf( _n( 'Delete %s record', 'Delete %s records', will, 'store-migration-products-orders-import-export-with-excel' ), num( will ) ) : sprintf( _n( 'Import %s row', 'Import %s rows', will, 'store-migration-products-orders-import-export-with-excel' ), num( will ) ), 'smx-btn-primary', function () {
			go( '#run' );
		}, { disabled: ( s.failed && ! state.skipBad ) || ! will } );
		var skip = s.failed ? el( 'label', { style: 'display:flex;gap:8px;align-items:center' }, [ el( 'input', { type: 'checkbox', checked: state.skipBad, onchange: function ( e ) {
			state.skipBad = e.target.checked;
			go1.disabled = ( s.failed && ! state.skipBad ) || ! will;
		} } ), sprintf( _n( 'Skip the %s row with a problem', 'Skip the %s rows with a problem', s.failed, 'store-migration-products-orders-import-export-with-excel' ), num( s.failed ) ) ] ) : null;
		var problems = rep.rows.filter( function ( r ) {
			return 'failed' === r.result;
		} );
		var shown = rep.rows.filter( function ( r ) {
			return 'failed' !== r.result;
		} ).slice( 0, 50 );
		var explain = el( 'div' );
		area.innerHTML = '';
		area.appendChild( el( 'div', { class: 'smx-actions', style: 'justify-content:flex-end;margin:-8px 0 16px' }, [ rep.download ? link( __( 'Download the file with the check results', 'store-migration-products-orders-import-export-with-excel' ), rep.download, 'smx-btn smx-btn-secondary' ) : null, go1 ] ) );
		var tiles = deleting ? [ [ s.deleted || 0, __( 'to delete', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.skipped, __( 'not found or skipped', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.failed, __( 'rows to look at', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.warnings, __( 'with a note', 'store-migration-products-orders-import-export-with-excel' ) ] ] : [ [ s.created, __( 'to add', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.updated, __( 'to update', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.skipped, __( 'unchanged or skipped', 'store-migration-products-orders-import-export-with-excel' ) ], [ s.failed, __( 'rows to look at', 'store-migration-products-orders-import-export-with-excel' ) ] ];
		area.appendChild( el( 'div', { class: 'smx-tiles' }, tiles.map( function ( t ) {
			return el( 'div', { class: 'smx-tile' }, [ el( 'b', { text: num( t[ 0 ] ) } ), el( 'span', { text: t[ 1 ] } ) ] );
		} ) ) );
		var mainCol = [ el( 'div', { class: 'smx-card' }, [
			el( 'div', { class: 'smx-card-head' }, [ el( 'h2', { class: 'smx-card-title', text: __( 'What will happen', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'span', { class: 'smx-muted smx-small', text: sprintf( __( 'First %1$s of %2$s rows', 'store-migration-products-orders-import-export-with-excel' ), num( shown.length ), num( rep.rows.length - problems.length ) ) } ) ] ),
			el( 'div', { class: 'smx-table-wrap' }, el( 'table', {}, [ el( 'thead', {}, el( 'tr', {}, [ el( 'th', { text: __( 'Row', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'Record', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'What is saved', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th' ) ] ) ), el( 'tbody', {}, shown.map( function ( r ) {
				var kind = { created: [ __( 'Add', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ], updated: [ __( 'Update', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ], deleted: [ __( 'Delete', 'store-migration-products-orders-import-export-with-excel' ), 'warn' ], skipped: [ __( 'Skip', 'store-migration-products-orders-import-export-with-excel' ), 'plain' ] }[ r.result ] || [ r.result, 'plain' ];
				return el( 'tr', {}, [ el( 'td', { text: String( r.row ) } ), el( 'td', {}, el( 'b', { text: r.label || '' } ) ), el( 'td', { class: 'smx-row-text' }, [ el( 'span', { class: 'smx-muted', text: r.text || r.message || '' } ) ] ), el( 'td', {}, chip( kind[ 0 ], kind[ 1 ] ) ) ] );
			} ) ) ] ) ),
		] ) ];
		ext.checkExtras.forEach( function ( f ) {
			var x = f( state );
			if ( x ) {
				mainCol.unshift( x );
			}
		} );
		if ( C.ai && C.ai.available && ! deleting ) {
			mainCol.unshift( valuesCard() );
		}
		var sideCol = [];
		if ( problems.length ) {
			sideCol.push( card( sprintf( _n( '%s row to look at', '%s rows to look at', problems.length, 'store-migration-products-orders-import-export-with-excel' ), num( problems.length ) ), [
				el( 'ul', { class: 'smx-list' }, problems.slice( 0, 30 ).map( function ( r ) {
					return el( 'li', {}, [ el( 'span', {}, [ el( 'b', { text: sprintf( __( 'Row %s', 'store-migration-products-orders-import-export-with-excel' ), r.row ) } ), el( 'br' ), el( 'span', { class: 'smx-muted smx-small', text: r.message } ) ] ) ] );
				} ) ),
				skip,
				explain,
			], C.ai && C.ai.available ? btn( [ el( 'span', { class: 'smx-spark', 'aria-hidden': 'true', text: '✦' } ), __( 'Explain with AI, about 1 credit', 'store-migration-products-orders-import-export-with-excel' ) ], 'smx-btn-text smx-btn-sm', function ( e ) {
				if ( ! C.ai.ready ) {
					location.href = C.ai.connect;
					return;
				}
				e.currentTarget.disabled = true;
				post( 'wpfactory_wc_procm_ai_explain', { smx_kind: state.kind, smx_file: state.upload.token, smx_mode: state.mode } ).then( function ( r ) {
					explain.innerHTML = '';
					if ( ! r.success ) {
						explain.appendChild( notice( r.data.message ) );
						return;
					}
					r.data.groups.forEach( function ( g ) {
						explain.appendChild( el( 'p', {}, [ el( 'b', { text: sprintf( _n( '%s row:', '%s rows:', g.count, 'store-migration-products-orders-import-export-with-excel' ), num( g.count ) ) } ), ' ', g.explanation ] ) );
					} );
				} );
			} ) : null ) );
		}
		sideCol.push( el( 'div', { class: 'smx-banner ok', text: deleting ? __( 'Every record is saved in a backup before it goes.', 'store-migration-products-orders-import-export-with-excel' ) : __( 'No emails will be sent. Stock stays as it is.', 'store-migration-products-orders-import-export-with-excel' ) } ) );
		area.appendChild( el( 'div', { class: 'smx-grid' }, [ el( 'div', { class: 'smx-stack' }, mainCol ), el( 'div', { class: 'smx-stack' }, sideCol ) ] ) );
	}

	function valuesCard() {
		var body = el( 'div', {}, el( 'p', { class: 'smx-muted', style: 'margin:0', text: __( 'Statuses, categories or countries from another system that do not match your store can be matched with AI. Accepted matches are remembered for the next file.', 'store-migration-products-orders-import-export-with-excel' ) } ) );
		var b = btn( [ el( 'span', { class: 'smx-spark', 'aria-hidden': 'true', text: '✦' } ), __( 'Match with AI', 'store-migration-products-orders-import-export-with-excel' ), el( 'span', { class: 'smx-muted smx-small', text: __( 'about 1 credit', 'store-migration-products-orders-import-export-with-excel' ) } ) ], 'smx-btn-secondary smx-btn-sm', function () {
			if ( ! C.ai.ready ) {
				location.href = C.ai.connect;
				return;
			}
			b.disabled = true;
			post( 'wpfactory_wc_procm_ai_values', { smx_kind: state.kind, smx_file: state.upload.token, smx_map: state.map } ).then( function ( r ) {
				body.innerHTML = '';
				if ( ! r.success ) {
					body.appendChild( notice( r.data.message ) );
					return;
				}
				if ( ! r.data.matches.length ) {
					body.appendChild( el( 'p', { style: 'margin:0', text: r.data.message || __( 'Every value matches your store.', 'store-migration-products-orders-import-export-with-excel' ) } ) );
					return;
				}
				var rows = r.data.matches.map( function ( m ) {
					var keep = el( 'input', { type: 'checkbox', checked: 'none' !== m.target && m.confidence >= 0.5, 'aria-label': sprintf( __( 'Use %1$s for %2$s', 'store-migration-products-orders-import-export-with-excel' ), m.target, m.value ) } );
					m.keep = keep;
					return el( 'tr', {}, [ el( 'td', {}, keep ), el( 'td', { text: m.value } ), el( 'td', {}, [ el( 'b', { text: 'none' === m.target ? __( 'No match', 'store-migration-products-orders-import-export-with-excel' ) : m.target } ), ' ', el( 'span', { class: 'smx-ai-tag', text: 'AI' } ) ] ) ] );
				} );
				body.appendChild( el( 'div', { class: 'smx-table-wrap' }, el( 'table', {}, [ el( 'thead', {}, el( 'tr', {}, [ el( 'th' ), el( 'th', { text: __( 'In your file', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'Becomes', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ) ), el( 'tbody', {}, rows ) ] ) ) );
				body.appendChild( btn( __( 'Accept and check again', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-primary smx-btn-sm', function () {
					var keep = r.data.matches.filter( function ( m ) {
						return m.keep.checked && 'none' !== m.target;
					} ).map( function ( m ) {
						return { field: m.field, value: m.value, target: m.target };
					} );
					post( 'wpfactory_wc_procm_ai_values_save', { smx_kind: state.kind, matches: JSON.stringify( keep ) } ).then( function () {
						go( '#check' );
						show();
					} );
				}, { style: 'margin-top:12px' } ) );
			} );
		} );
		return card( __( 'Values that do not match your store', 'store-migration-products-orders-import-export-with-excel' ), body, null, b );
	}

	/* Importing and result */

	function screenRun() {
		if ( ! state.upload || ! state.report ) {
			go( '#import/' + state.kind );
			return;
		}
		var bar = el( 'i' );
		var line = el( 'b', { text: __( 'Starting...', 'store-migration-products-orders-import-export-with-excel' ) } );
		var last = el( 'ul', { class: 'smx-list', style: 'margin-top:16px' } );
		var msg = el( 'div' );
		var pause = btn( __( 'Pause', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-secondary', function () {
			control( 'paused' === state.job.state ? 'resume' : 'pause' );
		} );
		var stopBtn = btn( __( 'Stop', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-danger', function () {
			control( 'stop' );
		} );
		frame( 'import', [
			head( state.upload.file, sprintf( __( 'Importing %s', 'store-migration-products-orders-import-export-with-excel' ), label( state.kind ).toLowerCase() ), __( 'You can leave this page or close the browser. The import keeps running, and the result waits on the History page.', 'store-migration-products-orders-import-export-with-excel' ), [ pause, stopBtn ] ),
			msg,
			card( null, [ el( 'div', { style: 'display:flex;justify-content:space-between;margin-bottom:8px;gap:12px;flex-wrap:wrap' }, [ line ] ), el( 'div', { class: 'smx-bar', role: 'progressbar', 'aria-label': __( 'Import progress', 'store-migration-products-orders-import-export-with-excel' ) }, bar ), last ] ),
		] );
		function control( what ) {
			post( 'wpfactory_wc_procm_job_control', { smx_file: state.upload.token, do: what } ).then( function ( r ) {
				if ( r.success ) {
					update( r.data );
					if ( 'running' === r.data.state ) {
						watch();
					}
				}
			} );
		}
		function update( j ) {
			state.job = j;
			bar.style.width = j.total ? Math.min( 100, Math.round( 100 * j.done / j.total ) ) + '%' : '0%';
			line.textContent = sprintf( __( '%1$s of %2$s rows', 'store-migration-products-orders-import-export-with-excel' ), num( j.done ), num( j.total ) );
			pause.textContent = 'paused' === j.state ? __( 'Resume', 'store-migration-products-orders-import-export-with-excel' ) : __( 'Pause', 'store-migration-products-orders-import-export-with-excel' );
			last.innerHTML = '';
			( j.last || [] ).slice().reverse().forEach( function ( l ) {
				last.appendChild( el( 'li', {}, [ el( 'span', { text: sprintf( __( 'Row %1$s: %2$s', 'store-migration-products-orders-import-export-with-excel' ), l.row, l.text ) } ), chip( l.result, 'failed' === l.result ? 'bad' : 'ok' ) ] ) );
			} );
		}
		function watch() {
			pollJob( state.upload.token, update, function ( j, err ) {
				if ( ! j ) {
					msg.appendChild( notice( err || __( 'The import could not be followed.', 'store-migration-products-orders-import-export-with-excel' ) ) );
					return;
				}
				update( j );
				if ( 'paused' !== j.state ) {
					go( '#result/' + state.upload.token );
				}
			} );
		}
		post( 'wpfactory_wc_procm_job_start', request( false ) ).then( function ( r ) {
			if ( ! r.success ) {
				msg.appendChild( notice( r.data.message ) );
				return;
			}
			update( r.data );
			watch();
		} );
	}

	function screenResult( token ) {
		var area = el( 'div', {}, el( 'p', { class: 'smx-muted', text: __( 'Loading the result...', 'store-migration-products-orders-import-export-with-excel' ) } ) );
		frame( 'import', [ area ] );
		var ref = 'SMX-' + String( token || '' ).slice( 0, 8 ).toUpperCase();
		post( 'wpfactory_wc_procm_history', {} ).then( function ( r ) {
			var e = r.success ? r.data.filter( function ( x ) {
				return x.ref === ref;
			} )[ 0 ] : null;
			area.innerHTML = '';
			if ( ! e ) {
				area.appendChild( notice( __( 'This import is not in the history (yet). It may still be running: see History.', 'store-migration-products-orders-import-export-with-excel' ) ) );
				return;
			}
			var c = e.counts;
			var actions = [];
			if ( c.failed ) {
				actions.push( link( __( 'Download failed rows', 'store-migration-products-orders-import-export-with-excel' ), e.rows, 'smx-btn smx-btn-secondary' ) );
			}
			ext.resultActions.forEach( function ( f ) {
				var x = f( e, function () {
					screenResult( token );
				} );
				if ( x ) {
					actions.push( x );
				}
			} );
			var list = { products: C.urls.products, orders: C.urls.orders, customers: C.urls.users, coupons: C.urls.coupons }[ e.kind ];
			if ( list ) {
				actions.push( link( sprintf( __( 'View %s', 'store-migration-products-orders-import-export-with-excel' ), label( e.kind ).toLowerCase() ), list, 'smx-btn smx-btn-primary' ) );
			}
			area.appendChild( head( sprintf( __( '%1$s, finished %2$s, reference %3$s', 'store-migration-products-orders-import-export-with-excel' ), e.file, when( e.ended ), e.ref ), 'stopped' === e.state ? __( 'Import stopped', 'store-migration-products-orders-import-export-with-excel' ) : sprintf( __( '%s imported', 'store-migration-products-orders-import-export-with-excel' ), label( e.kind ) ), null, actions ) );
			area.appendChild( el( 'div', { class: 'smx-tiles' }, [ [ c.created, __( 'added', 'store-migration-products-orders-import-export-with-excel' ) ], [ c.updated, __( 'updated', 'store-migration-products-orders-import-export-with-excel' ) ], [ c.skipped + ( c.deleted || 0 ), c.deleted ? __( 'deleted or skipped', 'store-migration-products-orders-import-export-with-excel' ) : __( 'skipped', 'store-migration-products-orders-import-export-with-excel' ) ], [ c.failed, __( 'failed', 'store-migration-products-orders-import-export-with-excel' ) ] ].map( function ( t ) {
				return el( 'div', { class: 'smx-tile' }, [ el( 'b', { text: num( t[ 0 ] ) } ), el( 'span', { text: t[ 1 ] } ) ] );
			} ) ) );
			if ( c.failed ) {
				area.appendChild( card( null, el( 'div', { style: 'display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap' }, [ el( 'div', {}, [ el( 'b', { text: sprintf( _n( '%s row failed', '%s rows failed', c.failed, 'store-migration-products-orders-import-export-with-excel' ), num( c.failed ) ) } ), el( 'p', { class: 'smx-muted', style: 'margin:4px 0 0', text: __( 'Download them with the problem in a last column, fix them and import that file.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ), link( __( 'Download failed rows', 'store-migration-products-orders-import-export-with-excel' ), e.rows, 'smx-btn smx-btn-secondary' ) ] ) ) );
			}
			if ( 'products' === e.kind && c.created && C.ai && C.ai.available ) {
				area.appendChild( writeCard( e ) );
			}
		} );
	}

	function writeCard( e ) {
		var body = el( 'div', {} );
		var b = btn( [ el( 'span', { class: 'smx-spark', 'aria-hidden': 'true', text: '✦' } ), __( 'Write missing text with AI', 'store-migration-products-orders-import-export-with-excel' ) ], 'smx-btn-secondary', function () {
			if ( ! C.ai.ready ) {
				location.href = C.ai.connect;
				return;
			}
			b.disabled = true;
			post( 'wpfactory_wc_procm_history_rows', { ref: e.ref } ).then( function ( r ) {
				var ids = r.success ? r.data.rows.filter( function ( x ) {
					return 'created' === x.result;
				} ).map( function ( x ) {
					return x.id;
				} ).slice( 0, 10 ) : [];
				return post( 'wpfactory_wc_procm_ai_text', { ids: ids, tone: 'plain' } );
			} ).then( function ( r ) {
				body.innerHTML = '';
				if ( ! r.success ) {
					body.appendChild( notice( r.data.message ) );
					return;
				}
				var drafts = r.data.drafts;
				body.appendChild( el( 'ul', { class: 'smx-list' }, drafts.map( function ( d ) {
					d.keep = el( 'input', { type: 'checkbox', checked: true, 'aria-label': __( 'Apply this text', 'store-migration-products-orders-import-export-with-excel' ) } );
					return el( 'li', {}, [ el( 'label', { style: 'display:flex;gap:8px;align-items:flex-start' }, [ d.keep, el( 'span', {}, [ el( 'b', { text: '#' + d.id } ), el( 'br' ), d.short_description || d.description || d.alt_text ] ) ] ) ] );
				} ) ) );
				body.appendChild( btn( __( 'Apply the chosen texts', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-primary smx-btn-sm', function () {
					post( 'wpfactory_wc_procm_ai_text_apply', { drafts: JSON.stringify( drafts.filter( function ( d ) {
						return d.keep.checked;
					} ).map( function ( d ) {
						var o = Object.assign( {}, d );
						delete o.keep;
						return o;
					} ) ), request_id: r.data.request_id } ).then( function ( a ) {
						body.innerHTML = '';
						body.appendChild( notice( __( 'Applied.', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ) );
						body.appendChild( btn( __( 'Undo', 'store-migration-products-orders-import-export-with-excel' ), 'smx-btn-text', function () {
							post( 'wpfactory_wc_procm_ai_text_undo', { undo: a.data.undo } ).then( function () {
								body.innerHTML = '';
								body.appendChild( notice( __( 'The old text is back.', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ) );
							} );
						} ) );
					} );
				}, { style: 'margin-top:12px' } ) );
			} );
		} );
		return card( null, [ el( 'div', { style: 'display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap' }, [ el( 'div', {}, [ el( 'b', { text: __( 'Products without a short description or image text?', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'p', { class: 'smx-muted', style: 'margin:4px 0 0', text: __( 'Written from each product\'s own data. You review them before anything is saved.', 'store-migration-products-orders-import-export-with-excel' ) } ) ] ), b ] ), body ] );
	}

	/* History */

	function screenHistory() {
		var tbody = el( 'tbody', {}, el( 'tr', {}, el( 'td', { colspan: '5', class: 'smx-muted', text: __( 'Loading...', 'store-migration-products-orders-import-export-with-excel' ) } ) ) );
		frame( 'history', [
			head( __( 'History', 'store-migration-products-orders-import-export-with-excel' ), __( 'Imports', 'store-migration-products-orders-import-export-with-excel' ), __( 'Kept for 30 days. Each job has a reference you can give to support.', 'store-migration-products-orders-import-export-with-excel' ) ),
			el( 'div', { class: 'smx-card' }, el( 'div', { class: 'smx-table-wrap' }, el( 'table', {}, [ el( 'thead', {}, el( 'tr', {}, [ el( 'th', { text: __( 'File', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'Job', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'When', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th', { text: __( 'Result', 'store-migration-products-orders-import-export-with-excel' ) } ), el( 'th' ) ] ) ), tbody ] ) ) ),
		] );
		post( 'wpfactory_wc_procm_history', {} ).then( function ( r ) {
			tbody.innerHTML = '';
			var list = r.success ? r.data : [];
			if ( ! list.length ) {
				tbody.appendChild( el( 'tr', {}, el( 'td', { colspan: '5', class: 'smx-muted', text: __( 'No import in the last 30 days.', 'store-migration-products-orders-import-export-with-excel' ) } ) ) );
			}
			list.forEach( function ( e ) {
				var acts = [ link( __( 'Result', 'store-migration-products-orders-import-export-with-excel' ), '#result/' + e.ref.slice( 4 ).toLowerCase() ) ];
				if ( e.counts.failed ) {
					acts.push( link( __( 'Failed rows', 'store-migration-products-orders-import-export-with-excel' ), e.rows ) );
				}
				ext.historyActions.forEach( function ( f ) {
					var x = f( e, screenHistory );
					if ( x ) {
						acts.push( x );
					}
				} );
				tbody.appendChild( el( 'tr', {}, [
					el( 'td', {}, [ el( 'b', { text: e.file || '' } ), el( 'br' ), el( 'span', { class: 'smx-muted smx-small', text: e.ref } ) ] ),
					el( 'td', { text: sprintf( __( '%s import', 'store-migration-products-orders-import-export-with-excel' ), label( e.kind ) ) } ),
					el( 'td', { text: when( e.ended ) } ),
					el( 'td', {}, e.undone ? [ chip( __( 'Undone', 'store-migration-products-orders-import-export-with-excel' ), 'warn' ) ] : counts( e.counts ) ),
					el( 'td', {}, el( 'div', { class: 'smx-actions' }, acts ) ),
				] ) );
			} );
		} );
	}

	/* Settings */

	function screenSettings() {
		var msg = el( 'div' );
		function sw( key, title, text ) {
			return el( 'div', { class: 'smx-set' }, [
				el( 'div', {}, [ el( 'b', { text: title } ), el( 'p', { text: text } ) ] ),
				el( 'label', { class: 'smx-switch' }, [ el( 'input', { type: 'checkbox', checked: !! C.settings[ key ], disabled: ! C.settings.admin, onchange: function ( e ) {
					var data = {};
					data[ key ] = e.target.checked ? '1' : '';
					C.settings[ key ] = e.target.checked;
					post( 'wpfactory_wc_procm_settings', data ).then( function ( r ) {
						msg.innerHTML = '';
						msg.appendChild( r.success ? notice( __( 'Saved.', 'store-migration-products-orders-import-export-with-excel' ), 'ok' ) : notice( r.data.message ) );
					} );
				} } ), el( 'i', { 'aria-hidden': 'true' } ), el( 'span', { class: 'smx-sr', text: title } ) ] ),
			] );
		}
		var sets = [
			sw( 'managers', __( 'Shop managers can import and export', 'store-migration-products-orders-import-export-with-excel' ), __( 'They can change and add products, customers, coupons and orders with a file. Customer roles they cannot give stay out of reach.', 'store-migration-products-orders-import-export-with-excel' ) ),
			sw( 'emails', __( 'Send account emails to imported customers', 'store-migration-products-orders-import-export-with-excel' ), __( 'Off: customers log in with their old password, or use "Lost your password?". Order emails are never sent by an import.', 'store-migration-products-orders-import-export-with-excel' ) ),
		];
		ext.settings.forEach( function ( f ) {
			var x = f( msg );
			if ( x ) {
				sets.push( x );
			}
		} );
		var aiCard = C.ai && C.ai.available ? card( __( 'AI credits', 'store-migration-products-orders-import-export-with-excel' ), [
			el( 'b', { style: 'font-size:22px;display:block', text: C.ai.ready ? ( C.ai.pill || __( 'Connected', 'store-migration-products-orders-import-export-with-excel' ) ) : __( 'Not connected', 'store-migration-products-orders-import-export-with-excel' ) } ),
			el( 'p', { class: 'smx-muted', style: 'margin:6px 0 12px', text: __( 'Match columns and values from other systems, explain problem rows, write missing product text. Free monthly credits, no API key. Names, emails, phone numbers and addresses never leave your site.', 'store-migration-products-orders-import-export-with-excel' ) } ),
			link( C.ai.ready ? __( 'Credits and usage', 'store-migration-products-orders-import-export-with-excel' ) : __( 'Connect', 'store-migration-products-orders-import-export-with-excel' ), C.ai.connect, 'smx-btn smx-btn-secondary' ),
		] ) : null;
		frame( 'settings', [
			head( __( 'Settings', 'store-migration-products-orders-import-export-with-excel' ), sprintf( __( '%s settings', 'store-migration-products-orders-import-export-with-excel' ), C.name ) ),
			msg,
			el( 'div', { class: 'smx-grid' }, [ el( 'div', { class: 'smx-card' }, sets ), el( 'div', { class: 'smx-stack' }, [ aiCard ] ) ] ),
		] );
	}

	/* Router */

	function show() {
		stop();
		var parts = ( location.hash || '#start' ).slice( 1 ).split( '/' );
		var s = parts[ 0 ];
		if ( ext.screens[ s ] ) {
			ext.screens[ s ]( parts[ 1 ] );
			return;
		}
		switch ( s ) {
			case 'export':
				return screenExport( parts[ 1 ] );
			case 'import':
				return screenUpload( parts[ 1 ] || state.kind );
			case 'match':
				return screenMatch();
			case 'check':
				return screenCheck();
			case 'run':
				return screenRun();
			case 'result':
				return screenResult( parts[ 1 ] );
			case 'history':
				return screenHistory();
			case 'settings':
				return screenSettings();
			default:
				return screenStart();
		}
	}

	/* Extensions (Pro) */

	var api = {
		config: C, state: state, ext: ext, el: el, post: post, btn: btn, link: link, card: card, head: head, seg: seg, notice: notice, chip: chip, num: num, when: when, label: label, frame: frame, go: go, show: show, pollJob: pollJob, counts: counts, request: request,
	};
	window.wpfactoryWcProcm = {
		extend: function ( fn ) {
			fn( api );
			show();
		},
	};
	( window.wpfactoryWcProcmExt || [] ).forEach( function ( fn ) {
		fn( api );
	} );
	window.addEventListener( 'hashchange', show );
	show();
}() );
