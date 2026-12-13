/**
 * Sticky header: out of the way on the way down, back on the way up.
 *
 * The header is `position: sticky` in the stylesheet on its own, so without
 * this script it simply stays in view. The script only adds the hiding:
 *
 *   - scrolling down past the header sets `data-header-hidden`, and the bar
 *     slides up out of view
 *   - any scroll up removes it, and the bar slides back and stays pinned to
 *     the top of the screen
 *   - near the top of the page it is always shown
 *   - it is shown whenever keyboard focus is inside it, so tabbing to a link
 *     never lands on something off screen
 *
 * It also publishes `--site-header-offset` on the root — the header's height
 * while it shows, 0 while it is hidden — for anything else that is sticky (the
 * article TOC) to keep clear of it.
 *
 * Reduced motion needs nothing here: the global rule in `_base.scss` drops the
 * slide to a step, and the header still gets out of the way.
 */
(function () {
	"use strict";

	var header = document.querySelector(".site-header");

	if (!header) {
		return;
	}

	var root = document.documentElement;

	// Ignore jitter: a trackpad reports sub-pixel scrolls in both directions,
	// and the bar should not flicker on them.
	var THRESHOLD = 8;

	var lastY = window.scrollY;
	var ticking = false;
	var hidden = false;

	function setHidden(value) {
		if (value === hidden) {
			return;
		}

		hidden = value;

		if (value) {
			header.setAttribute("data-header-hidden", "");
		} else {
			header.removeAttribute("data-header-hidden");
		}

		publishOffset();
	}

	function publishOffset() {
		root.style.setProperty(
			"--site-header-offset",
			(hidden ? 0 : header.offsetHeight) + "px"
		);
		// The same height, but steady: it does not drop to 0 while the bar is
		// hidden, so a layout that sizes itself to the first screen (the photo
		// hero) does not jump on scroll.
		root.style.setProperty(
			"--site-header-height",
			header.offsetHeight + "px"
		);
	}

	// Keyboard focus only. A mouse click focuses a link too, and a click on a
	// same-page anchor would otherwise pin the header for good.
	function keyboardFocusInside() {
		try {
			return !!header.querySelector(":focus-visible");
		} catch (e) {
			return false;
		}
	}

	function update() {
		ticking = false;

		var y = Math.max(window.scrollY, 0);
		var delta = y - lastY;

		if (y <= header.offsetHeight) {
			setHidden(false);
			lastY = y;
			return;
		}

		if (Math.abs(delta) < THRESHOLD) {
			return;
		}

		// Never hide what the keyboard is on, or the open mobile drawer.
		var busy = keyboardFocusInside();
		var drawerOpen = !!header.querySelector("[data-open]");

		setHidden(delta > 0 && !busy && !drawerOpen);
		lastY = y;
	}

	window.addEventListener(
		"scroll",
		function () {
			if (!ticking) {
				ticking = true;
				window.requestAnimationFrame(update);
			}
		},
		{ passive: true }
	);

	header.addEventListener("focusin", function () {
		if (keyboardFocusInside()) {
			setHidden(false);
		}
	});

	window.addEventListener("resize", publishOffset, { passive: true });

	publishOffset();
})();
