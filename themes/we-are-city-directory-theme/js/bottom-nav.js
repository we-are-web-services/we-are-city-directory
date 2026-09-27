/**
 * Bottom menu spacer (theme 1.1.0): measures the fixed bottom bar and stores its real height,
 * including the iPhone home-bar area, in --cd-bottom-nav-height, which style.css uses to keep
 * that much space free at the bottom of every page. Re-measures whenever the bar changes size
 * (labels wrapping, rotation, fonts loading). 0 when the bar isn't fixed (e.g. "phones only" on
 * a wide screen).
 */
( function () {
	var nav = document.getElementById( 'site-navigation' );
	if ( ! nav ) {
		return;
	}
	var root = document.documentElement;

	function measure() {
		var fixed = 'fixed' === window.getComputedStyle( nav ).position;
		root.style.setProperty( '--cd-bottom-nav-height', fixed ? Math.ceil( nav.getBoundingClientRect().height ) + 'px' : '0px' );
	}

	measure();
	if ( 'ResizeObserver' in window ) {
		new ResizeObserver( measure ).observe( nav );
	}
	window.addEventListener( 'resize', measure );
	window.addEventListener( 'load', measure );
}() );
