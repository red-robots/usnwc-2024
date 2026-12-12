/**
 * Accessibility fixes that change nothing visually (Dec 12, 2026 audit,
 * docs/ada-audit-2026-12-12.md). Runs before custom.js (files are
 * concatenated alphabetically), so delegated handlers here run first.
 */
jQuery(function ($) {
	var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

	/* ---------------------------------------------------------------
	 * Header dropdowns: aria-expanded state + Escape to close
	 * ------------------------------------------------------------- */
	var dropdownItems = '.site-header-desktop li.v-menu-item.has-children, .site-header-desktop .nav-item-today';

	function dropdownTrigger($item) {
		return $item.find('> a.menu-link, > button.navlink-today').first();
	}

	function syncDropdown(item) {
		var $item = $(item);
		var open = !$item.hasClass('a11y-dismissed') && ($item.is(':hover') || $item.is(':focus-within'));
		dropdownTrigger($item).attr('aria-expanded', open ? 'true' : 'false');
	}

	$(document).on('mouseenter focusin', dropdownItems, function (e) {
		// Tabbing on into a menu closed with Escape opens it again, so focus
		// never lands on a hidden link.
		if (e.type === 'focusin' && $(this).hasClass('a11y-dismissed') && !dropdownTrigger($(this)).is(e.target)) {
			$(this).removeClass('a11y-dismissed');
		}
		syncDropdown(this);
	});

	$(document).on('mouseleave', dropdownItems, function () {
		$(this).removeClass('a11y-dismissed');
		syncDropdown(this);
	});

	$(document).on('focusout', dropdownItems, function () {
		var item = this;
		setTimeout(function () {
			if (!item.contains(document.activeElement)) {
				$(item).removeClass('a11y-dismissed');
			}
			syncDropdown(item);
		}, 0);
	});

	$(document).on('keydown', function (e) {
		if (e.key !== 'Escape' && e.key !== 'Esc') {
			return;
		}
		var $item = $(document.activeElement).closest(dropdownItems);
		if (!$item.length) {
			$item = $(dropdownItems).filter(function () { return $(this).is(':hover'); });
		}
		if (!$item.length) {
			return;
		}
		$item.addClass('a11y-dismissed');
		if ($item[0].contains(document.activeElement)) {
			dropdownTrigger($item).trigger('focus');
		}
		$item.each(function () { syncDropdown(this); });
	});

	/* Mobile menu + mobile Today: keep aria-expanded in step with the
	 * .active class custom.js toggles on click. */
	$(document).on('click', '.mobileMenuToggle, .mobileNav .navlink-today', function () {
		var btn = this;
		setTimeout(function () {
			$(btn).attr('aria-expanded', $(btn).hasClass('active') ? 'true' : 'false');
		}, 0);
	});

	/* ---------------------------------------------------------------
	 * Moving content: pause carousels while hovered or focused, and
	 * don't auto-advance or autoplay at all for reduced-motion users.
	 * ------------------------------------------------------------- */
	function owlAutoplays(el) {
		var owl = $(el).data('owl.carousel');
		return !!(owl && owl.settings && owl.settings.autoplay);
	}

	$(document).on('initialized.owl.carousel', '.owl-carousel', function () {
		if (reduceMotion && owlAutoplays(this)) {
			$(this).trigger('stop.owl.autoplay');
		}
	});

	$(document).on('mouseenter focusin', '.owl-carousel', function () {
		if (owlAutoplays(this)) {
			$(this).trigger('stop.owl.autoplay');
		}
	});

	$(document).on('mouseleave focusout', '.owl-carousel', function (e) {
		var el = this;
		if (reduceMotion || !owlAutoplays(el)) {
			return;
		}
		setTimeout(function () {
			if (!el.contains(document.activeElement) && !$(el).is(':hover')) {
				$(el).trigger('play.owl.autoplay');
			}
		}, 0);
	});

	$(document).on('mouseenter focusin', '.flexslider', function () {
		var slider = $(this).data('flexslider');
		if (slider && slider.vars && slider.vars.slideshow && slider.playing) {
			slider.a11yPaused = true;
			slider.pause();
		}
	});

	$(document).on('mouseleave focusout', '.flexslider', function () {
		var el = this;
		setTimeout(function () {
			var slider = $(el).data('flexslider');
			if (!slider || !slider.a11yPaused || reduceMotion) {
				return;
			}
			if (!el.contains(document.activeElement) && !$(el).is(':hover')) {
				slider.a11yPaused = false;
				slider.play();
			}
		}, 0);
	});

	function stopMotion() {
		$('.owl-carousel').each(function () {
			if (owlAutoplays(this)) {
				$(this).trigger('stop.owl.autoplay');
			}
		});
		$('.flexslider').each(function () {
			var slider = $(this).data('flexslider');
			if (slider && slider.vars && slider.vars.slideshow) {
				slider.pause();
			}
		});
		$('video[autoplay][loop]').each(function () {
			if (!this.controls) {
				this.pause();
			}
		});
	}

	// Background banner videos are decorative: hide them from screen readers.
	$('video[autoplay][loop][muted], video[autoplay][loop]').each(function () {
		if (!this.controls) {
			this.setAttribute('aria-hidden', 'true');
		}
	});

	if (reduceMotion) {
		stopMotion();
		$(window).on('load', stopMotion);
		setTimeout(stopMotion, 2500);
	}

	/* ---------------------------------------------------------------
	 * Iframes: every frame needs a title (including ones injected later,
	 * such as accesso's ticketing frames).
	 * ------------------------------------------------------------- */
	function titleFor(src) {
		src = src || '';
		if (/youtube\.com|youtu\.be/i.test(src)) { return 'YouTube video'; }
		if (/vimeo\.com/i.test(src)) { return 'Vimeo video'; }
		if (/google\.com\/maps/i.test(src)) { return 'Google map'; }
		if (/accessoticketing\.com/i.test(src)) { return 'Ticketing'; }
		if (/recaptcha/i.test(src)) { return 'reCAPTCHA'; }
		return 'Embedded content';
	}

	function titleFrames(root) {
		$(root).find('iframe').addBack('iframe').each(function () {
			if (!this.getAttribute('title')) {
				this.setAttribute('title', titleFor(this.getAttribute('src')));
			}
		});
	}

	titleFrames(document.body);
	if (window.MutationObserver) {
		new MutationObserver(function (mutations) {
			for (var i = 0; i < mutations.length; i++) {
				var added = mutations[i].addedNodes;
				for (var j = 0; j < added.length; j++) {
					if (added[j].nodeType === 1) {
						titleFrames(added[j]);
					}
				}
			}
		}).observe(document.body, { childList: true, subtree: true });
	}

	/* ---------------------------------------------------------------
	 * Vague repeated link text ("PURCHASE", "LEARN MORE", "See Details"):
	 * add the card's title to the accessible name. The name starts with
	 * the visible text, so voice control still matches it.
	 * ------------------------------------------------------------- */
	var vague = /^(purchase|buy|buy now|learn more|read more|more|more info|see details|details|register|register now|book now|view|view more|click here)$/i;

	function cardTitle(el) {
		var $p = $(el).parent();
		for (var i = 0; i < 7 && $p.length && !$p.is('body, main, #content, .site-content'); i++) {
			var $h = $p.find('h1, h2, h3, h4, h5, h6, .title, .stitle').filter(function () {
				return $.trim($(this).text()) !== '' && !$.contains(this, el) && !$(this).closest('.mega-menu, .site-header, .site-header-mobile').length;
			});
			if ($h.length === 1) {
				return $.trim($h.first().text()).replace(/\s+/g, ' ');
			}
			if ($h.length > 1) {
				return '';
			}
			$p = $p.parent();
		}
		return '';
	}

	function nameVagueLinks() {
		$('#content a, #content button').each(function () {
			if (this.hasAttribute('aria-label') || this.hasAttribute('aria-labelledby')) {
				return;
			}
			var text = $.trim($(this).text()).replace(/\s+/g, ' ');
			if (!vague.test(text)) {
				return;
			}
			var title = cardTitle(this);
			if (title && title.toLowerCase() !== text.toLowerCase()) {
				this.setAttribute('aria-label', text + ': ' + title);
			}
		});

		// accesso launch links are buttons, not links (href="javascript:void(0)").
		$('a[data-accesso-keyword], a[data-accesso-package], a[data-accesso-launch]').each(function () {
			if (!this.hasAttribute('role')) {
				this.setAttribute('role', 'button');
			}
		});
	}

	nameVagueLinks();
	$(window).on('load', nameVagueLinks);

	/* ---------------------------------------------------------------
	 * Links inside sentences get a thin underline (CSS keys off
	 * data-inline-link), so they aren't told apart by color alone.
	 * Paragraphs made only of links (lists of links) are left as they are.
	 * ------------------------------------------------------------- */
	$('#content p').each(function () {
		var $links = $(this).find('a:not([class])');
		if (!$links.length) {
			return;
		}
		var $clone = $(this).clone();
		$clone.find('a').remove();
		if (/[A-Za-z0-9]/.test($clone.text())) {
			$links.attr('data-inline-link', '');
		}
	});

	// Space activates role="button" links, as it does real buttons.
	$(document).on('keydown', 'a[role="button"]', function (e) {
		if (e.key === ' ' || e.key === 'Spacebar') {
			e.preventDefault();
			this.click();
		}
	});
});
