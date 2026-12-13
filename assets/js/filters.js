/**
 * Filter chips without a reload (task #219).
 *
 * The `tag-list` rows over the work grid (/work/), the blog list (/blog/ and
 * its category archives) and the plugin cards (/plugins/) are plain links, so
 * they work with no script at all. With this script a click on one fetches
 * the filtered page, swaps in its list (and its hero, which names the
 * category on a blog archive), updates the address and the tab title, and
 * leaves the scroll where it was — the visitor stays on the chips.
 *
 * Only chips inside a section of `.site-main` are taken over, and only when
 * the target page has the same section: a chip that leads elsewhere (a single
 * plugin's hero chips, which go to /plugins/) is an ordinary link. Anything
 * that goes wrong falls back to loading the page normally.
 */
(function () {
	"use strict";

	if (!("fetch" in window) || !("DOMParser" in window) || !window.history.pushState) {
		return;
	}

	var main = document.querySelector(".site-main");

	if (!main) {
		return;
	}

	var pending = null;

	/** The top-level section of `.site-main` a node sits in. */
	function sectionOf(node) {
		while (node && node.parentElement !== main) {
			node = node.parentElement;
		}

		return node && node.tagName === "SECTION" ? node : null;
	}

	/** A selector that finds the same section on another page. */
	function selectorFor(section) {
		if (section.id) {
			return "#" + section.id;
		}

		var first = section.classList[0];

		return first ? ".site-main > section." + first : null;
	}

	/** The address without its #fragment — the fragment only scrolled. */
	function cleanUrl(href) {
		var url = new URL(href, window.location.href);
		url.hash = "";
		return url.href;
	}

	/**
	 * Fetch `url` and swap the section matched by `selector` (and the page
	 * hero) for the new page's. Resolves true when it did, false when the
	 * caller should load the page instead.
	 */
	function swap(url, selector) {
		if (pending) {
			pending.abort();
		}

		var controller = "AbortController" in window ? new AbortController() : null;
		pending = controller;

		var section = document.querySelector(selector);

		if (section) {
			section.setAttribute("aria-busy", "true");
		}

		return fetch(url, {
			credentials: "same-origin",
			headers: { "X-Requested-With": "coweb-filters" },
			signal: controller ? controller.signal : undefined
		})
			.then(function (response) {
				if (!response.ok) {
					throw new Error("HTTP " + response.status);
				}

				return response.text();
			})
			.then(function (html) {
				var doc = new DOMParser().parseFromString(html, "text/html");
				var fresh = doc.querySelector(selector);
				var current = document.querySelector(selector);

				if (!fresh || !current) {
					return false;
				}

				// The inner container only: the section itself (and anything
				// reveal.js set on it) stays, so nothing shifts or re-animates.
				current.innerHTML = fresh.innerHTML;
				current.className = fresh.className;

				// The hero names the category on a blog archive.
				var hero = document.querySelector(".site-main .page-hero");
				var freshHero = doc.querySelector(".site-main .page-hero");

				if (hero && freshHero && hero.innerHTML !== freshHero.innerHTML) {
					hero.innerHTML = freshHero.innerHTML;
				}

				if (doc.title) {
					document.title = doc.title;
				}

				return true;
			})
			.finally(function () {
				var section = document.querySelector(selector);

				if (section) {
					section.removeAttribute("aria-busy");
				}

				if (pending === controller) {
					pending = null;
				}
			});
	}

	main.addEventListener("click", function (event) {
		if (
			event.defaultPrevented ||
			event.button !== 0 ||
			event.metaKey ||
			event.ctrlKey ||
			event.shiftKey ||
			event.altKey
		) {
			return;
		}

		var chip = event.target.closest ? event.target.closest(".tag-list a.tag-chip") : null;

		if (!chip || chip.target === "_blank") {
			return;
		}

		var section = sectionOf(chip);
		var selector = section ? selectorFor(section) : null;

		if (!selector || section.querySelector(".tag-list") !== chip.closest(".tag-list")) {
			return;
		}

		var url = cleanUrl(chip.href);

		if (new URL(url).origin !== window.location.origin) {
			return;
		}

		event.preventDefault();

		if (url === cleanUrl(window.location.href)) {
			return;
		}

		swap(url, selector)
			.then(function (done) {
				if (!done) {
					window.location.href = chip.href;
					return;
				}

				window.history.pushState({ cowebFilter: selector }, "", url);

				// Keep the keyboard where it was: on the chip just chosen.
				var again = document.querySelector(selector + " .tag-chip[aria-current]");

				if (again) {
					again.focus({ preventScroll: true });
				}
			})
			.catch(function (error) {
				if (error && error.name === "AbortError") {
					return;
				}

				window.location.href = chip.href;
			});
	});

	// Back and forward: put the list back for that address, still in place.
	window.history.replaceState(
		Object.assign({}, window.history.state, { cowebFilter: true }),
		""
	);

	window.addEventListener("popstate", function (event) {
		if (!event.state || !event.state.cowebFilter) {
			return;
		}

		var chip = main.querySelector(".tag-list a.tag-chip");
		var section = chip ? sectionOf(chip) : null;
		var selector = section ? selectorFor(section) : null;

		if (!selector) {
			window.location.reload();
			return;
		}

		swap(cleanUrl(window.location.href), selector)
			.then(function (done) {
				if (!done) {
					window.location.reload();
				}
			})
			.catch(function (error) {
				if (!error || error.name !== "AbortError") {
					window.location.reload();
				}
			});
	});
})();
