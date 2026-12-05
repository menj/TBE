/**
 * The update progress page (inc/updater.php, tbe_update_render_page()).
 *
 * Starts the run with one request that is never aborted (the server keeps working if the page is closed), then
 * polls the status every 4 seconds, each poll aborted after 20. The percentage is floor((index + sub) / total
 * × 100); the time left is elapsed / (index + sub) × (total − index − sub). The grid has one cell per step of
 * this run. If the update is still pending and nothing has run for three polls in a row, the run died: it is
 * started again, at most three times. Offline, the page waits and says so; back online, it polls at once.
 *
 * @package tbe-child
 */
( function () {
	'use strict';

	var node = document.getElementById( 'tbe-update-config' );
	if ( ! node ) {
		return;
	}
	var cfg = JSON.parse( node.textContent );
	var t = cfg.text;
	var POLL = 4000;
	var POLL_TIMEOUT = 20000;
	var MAX_RESTARTS = 3;

	var el = {};
	[ 'title', 'percent', 'step', 'bar', 'fill', 'grid', 'elapsed', 'left', 'message', 'actions', 'finished', 'background' ].forEach( function ( k ) {
		el[ k ] = document.querySelector( '[data-tbe-' + k + ']' );
	} );

	var labels = [];
	var idlePolls = 0;
	var restarts = 0;
	var finished = false;
	var timer = null;
	var startedAt = 0; // server time the run started (seconds)
	var clockSkew = 0; // server time minus this computer's time (seconds)
	var last = { done: 0, total: 0 }; // the progress of the last poll, for the clock between polls

	/** "%1$s of %2$s" with its values. */
	function fmt( str ) {
		var args = Array.prototype.slice.call( arguments, 1 );
		var i = 0;
		return str.replace( /%(?:(\d+)\$)?s/g, function ( m, n ) {
			return String( args[ n ? n - 1 : i++ ] );
		} );
	}

	function duration( seconds ) {
		seconds = Math.max( 0, Math.round( seconds ) );
		return seconds >= 60 ? fmt( t.minsec, Math.floor( seconds / 60 ), seconds % 60 ) : fmt( t.sec, seconds );
	}

	function say( text ) {
		el.message.textContent = text || '';
	}

	function post( action, timeout ) {
		var body = new URLSearchParams( { action: action, nonce: cfg.nonce } );
		var options = { method: 'POST', body: body, credentials: 'same-origin' };
		var abort = null;
		if ( timeout && window.AbortController ) {
			var controller = new AbortController();
			options.signal = controller.signal;
			abort = setTimeout( function () {
				controller.abort();
			}, timeout );
		}
		return fetch( cfg.ajax, options ).then( function ( res ) {
			if ( abort ) {
				clearTimeout( abort );
			}
			if ( 403 === res.status ) {
				throw new Error( 'denied' );
			}
			return res.json();
		} ).then( function ( json ) {
			if ( ! json || ! json.success ) {
				throw new Error( json && json.data && json.data.message || 'failed' );
			}
			return json.data;
		} );
	}

	/** One cell per step of this run: done, current (pulsing) or waiting. */
	function drawGrid( current ) {
		if ( el.grid.children.length !== labels.length ) {
			el.grid.innerHTML = '';
			labels.forEach( function ( label ) {
				var li = document.createElement( 'li' );
				li.className = 'tbe-update__cell';
				li.title = label;
				el.grid.appendChild( li );
			} );
			el.grid.style.setProperty( '--tbe-cells', String( Math.max( 1, labels.length ) ) );
		}
		Array.prototype.forEach.call( el.grid.children, function ( li, i ) {
			var state = i < current ? 'done' : ( i === current ? 'now' : 'wait' );
			li.setAttribute( 'data-state', state );
			li.setAttribute( 'aria-label', labels[ i ] + ': ' + ( 'done' === state ? t.stateDone : ( 'now' === state ? t.stateNow : t.stateWait ) ) );
		} );
	}

	function setPercent( pct ) {
		el.percent.textContent = String( pct );
		el.fill.style.width = pct + '%';
		el.bar.setAttribute( 'aria-valuenow', String( pct ) );
	}

	function draw( status ) {
		if ( status.labels && status.labels.length ) {
			labels = status.labels;
		}
		var p = status.progress;
		if ( p && p.labels ) {
			labels = p.labels;
		}
		if ( status.now ) {
			clockSkew = status.now - Date.now() / 1000;
		}
		if ( ! p ) {
			drawGrid( finished ? labels.length : -1 );
			return;
		}
		startedAt = p.started || startedAt;
		var total = Math.max( 1, p.total );
		var done = Math.min( total, p.index + ( p.sub || 0 ) );
		setPercent( Math.floor( done / total * 100 ) );
		el.step.textContent = fmt( t.step, p.index + 1, total ) + ' · ' + p.label;
		drawGrid( p.index );
		last = { done: done, total: total };
		tick( done, total );
	}

	/** Elapsed time and the estimate of time left. */
	function tick( done, total ) {
		if ( ! startedAt ) {
			return;
		}
		var elapsed = Date.now() / 1000 + clockSkew - startedAt;
		el.elapsed.textContent = fmt( t.elapsed, duration( elapsed ) );
		if ( finished ) {
			el.left.textContent = '';
		} else if ( done > 0 ) {
			el.left.textContent = fmt( t.left, duration( elapsed / done * ( total - done ) ) );
		} else {
			el.left.textContent = t.estimating;
		}
	}

	function finish( status ) {
		finished = true;
		clearTimeout( timer );
		setPercent( 100 );
		drawGrid( labels.length );
		el.title.textContent = t.done;
		el.step.textContent = labels.length ? fmt( t.step, labels.length, labels.length ) : '';
		el.left.textContent = '';
		say( status.report && status.report.finished ? status.report.summary : t.idle );
		el.actions.hidden = true;
		el.finished.hidden = false;
		document.body.classList.add( 'is-done' );
	}

	/** Start (or restart) the run. This request has no timeout: the run may take as long as it needs. */
	function run() {
		post( 'tbe_update_run', 0 ).then( function ( status ) {
			if ( ! status.pending ) {
				draw( status );
				finish( status );
			}
		} ).catch( function ( err ) {
			if ( 'denied' === err.message ) {
				stop( t.denied );
			}
			// Anything else (a timeout of the web server, the connection dropped): the polls decide what to do.
		} );
	}

	function stop( text ) {
		clearTimeout( timer );
		say( text );
	}

	function poll() {
		clearTimeout( timer );
		if ( finished ) {
			return;
		}
		if ( ! navigator.onLine ) {
			say( t.offline );
			return; // the online event polls again
		}
		post( 'tbe_update_status', POLL_TIMEOUT ).then( function ( status ) {
			draw( status );
			if ( ! status.pending ) {
				finish( status );
				return;
			}
			if ( status.running ) {
				idlePolls = 0;
				say( t.working );
			} else if ( ++idlePolls >= 3 ) {
				// Pending, and no run for three polls: the run died. Start it again, at most three times.
				idlePolls = 0;
				if ( restarts >= MAX_RESTARTS ) {
					stop( t.stuck );
					return;
				}
				restarts++;
				say( t.restarting );
				run();
			}
			timer = setTimeout( poll, POLL );
		} ).catch( function ( err ) {
			if ( 'denied' === err.message ) {
				stop( t.denied );
				return;
			}
			say( navigator.onLine ? t.slow : t.offline );
			timer = setTimeout( poll, POLL );
		} );
	}

	window.addEventListener( 'offline', function () {
		if ( ! finished ) {
			clearTimeout( timer );
			say( t.offline );
		}
	} );
	window.addEventListener( 'online', function () {
		if ( ! finished ) {
			say( t.online );
			poll();
		}
	} );

	// Keep the clock moving between polls.
	setInterval( function () {
		if ( ! finished && last.total ) {
			tick( last.done, last.total );
		}
	}, 1000 );

	draw( cfg.status );
	if ( ! cfg.status.pending ) {
		finish( cfg.status );
		return;
	}
	say( t.starting );
	run();
	timer = setTimeout( poll, POLL );
}() );
