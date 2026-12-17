(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		document.querySelectorAll('[data-ilgs-admin-demo]').forEach(function (demo) {
			var search = demo.querySelector('[data-ilgs-demo-search]');
			var categories = Array.prototype.slice.call(demo.querySelectorAll('[data-ilgs-demo-category]'));
			var price = demo.querySelector('[data-ilgs-demo-price]');
			var priceOutput = demo.querySelector('[data-ilgs-demo-price-output]');
			var sort = demo.querySelector('[data-ilgs-demo-sort]');
			var grid = demo.querySelector('.ilgs-admin__demo-grid');
			var clear = demo.querySelector('[data-ilgs-demo-clear]');
			var counter = demo.querySelector('[data-ilgs-demo-counter]');
			var empty = demo.querySelector('[data-ilgs-demo-empty]');
			var items = Array.prototype.slice.call(demo.querySelectorAll('[data-ilgs-demo-item]'));
			var popup = demo.querySelector('[data-ilgs-demo-popup]');
			var popupOpen = demo.querySelector('[data-ilgs-demo-popup-open]');
			var popupClose = demo.querySelector('[data-ilgs-demo-popup-close]');
			var activeCategory = 'all';
			var lastFocus = null;

			function update() {
				var query = String(search && search.value || '').trim().toLowerCase();
				var maximum = Number(price && price.value || 50);
				var shown = 0;
				var sortValue = String(sort && sort.value || 'default');
				var ordered = items.slice().sort(function (a, b) {
					if ('title_asc' === sortValue) {
						return String(a.getAttribute('data-title') || '').localeCompare(String(b.getAttribute('data-title') || ''));
					}
					if ('price_asc' === sortValue || 'price_desc' === sortValue) {
						var difference = Number(a.getAttribute('data-price') || 0) - Number(b.getAttribute('data-price') || 0);
						return 'price_desc' === sortValue ? -difference : difference;
					}
					return items.indexOf(a) - items.indexOf(b);
				});
				if (grid) {
					ordered.forEach(function (item) { grid.appendChild(item); });
				}

				items.forEach(function (item) {
					var matchesSearch = !query || String(item.getAttribute('data-title') || '').indexOf(query) !== -1;
					var matchesCategory = 'all' === activeCategory || item.getAttribute('data-category') === activeCategory;
					var matchesPrice = Number(item.getAttribute('data-price') || 0) <= maximum;
					var visible = matchesSearch && matchesCategory && matchesPrice;
					item.hidden = !visible;
					if (visible) {
						shown += 1;
					}
				});

				if (priceOutput) {
					priceOutput.textContent = String(maximum);
				}
				if (counter) {
					counter.textContent = String(demo.getAttribute('data-counter-template') || 'Showing {shown} of {total}')
						.replace('{shown}', String(shown))
						.replace('{total}', String(items.length));
				}
				if (empty) {
					empty.hidden = shown > 0;
				}
			}

			function setCategory(button) {
				activeCategory = button.getAttribute('data-ilgs-demo-category') || 'all';
				categories.forEach(function (candidate) {
					var active = candidate === button;
					candidate.classList.toggle('is-active', active);
					candidate.setAttribute('aria-pressed', active ? 'true' : 'false');
				});
				update();
			}

			function closePopup() {
				if (!popup || popup.hidden) {
					return;
				}
				popup.hidden = true;
				if (lastFocus && lastFocus.focus) {
					lastFocus.focus();
				}
			}

			if (search) {
				search.addEventListener('input', update);
			}
			if (price) {
				price.addEventListener('input', update);
			}
			if (sort) {
				sort.addEventListener('change', update);
			}
			categories.forEach(function (button) {
				button.addEventListener('click', function () { setCategory(button); });
			});
			if (clear) {
				clear.addEventListener('click', function () {
					if (search) { search.value = ''; }
					if (price) { price.value = price.max || '50'; }
					if (sort) { sort.value = 'default'; }
					if (categories[0]) { setCategory(categories[0]); } else { update(); }
				});
			}
			if (popupOpen && popup) {
				popupOpen.addEventListener('click', function () {
					lastFocus = document.activeElement;
					popup.hidden = false;
					if (popupClose) { popupClose.focus(); }
				});
			}
			if (popupClose) {
				popupClose.addEventListener('click', closePopup);
			}
			if (popup) {
				popup.addEventListener('click', function (event) {
					if (event.target === popup) { closePopup(); }
				});
			}
			document.addEventListener('keydown', function (event) {
				if ('Escape' === event.key) { closePopup(); }
			});

			update();
		});
	});
})();
