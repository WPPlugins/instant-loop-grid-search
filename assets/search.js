(function () {
	'use strict';

	var GLOBAL = window.ILGS_GLOBAL || {};
	var instances = new WeakMap();
	var filterWidgets = new WeakMap();
	var counterWidgets = new WeakMap();
	var clearWidgets = new WeakMap();
	var priceWidgets = new WeakMap();
	var sortWidgets = new WeakMap();
	var popupWidgets = new WeakMap();
	var activeInstances = new Set();
	var activeFilters = new Set();
	var activeCounters = new Set();
	var activeClearButtons = new Set();
	var activePriceRanges = new Set();
	var activeSorts = new Set();
	var activePopups = new Set();
	var openPopups = [];
	var globalListenersAttached = false;
	var popupStickyFrame = null;
	var sortPositionFrame = null;
	var pageScrollLock = null;
	var pageScrollLockFrame = null;
	var sharedResponseCache = new Map();
	var sharedPendingRequests = new Map();
	var sharedResponseLimit = 48;

	function localized(key, fallback) {
		var translations = GLOBAL.i18n || {};
		return String(translations[key] || fallback || '');
	}

	function parseConfig(root) {
		try {
			return JSON.parse(root.getAttribute('data-ilgs-config') || '{}');
		} catch (error) {
			return {};
		}
	}

	function rememberSharedResponse(key, data) {
		if (!key || !data || !data.html) {
			return;
		}
		if (sharedResponseCache.has(key)) {
			sharedResponseCache.delete(key);
		}
		sharedResponseCache.set(key, data);
		while (sharedResponseCache.size > sharedResponseLimit) {
			sharedResponseCache.delete(sharedResponseCache.keys().next().value);
		}
	}

	function gridPayload(config, elementId, query, filterStates, page) {
		var firstFilter = filterStates[0] || { taxonomy: '', terms: [], includeChildren: true };
		var price = getActivePriceState(config);
		var sort = getActiveSortState(config);
		return new URLSearchParams({
			action: config.action || 'ilgs_search',
			nonce: GLOBAL.nonce || '',
			document_id: String(config.documentId || ''),
			element_id: elementId,
			query_id: config.queryId || '',
			search: query,
			taxonomy: firstFilter.taxonomy || '',
			terms: (firstFilter.terms || []).join(','),
			include_children: firstFilter.includeChildren ? 'yes' : 'no',
			filters: JSON.stringify(filterStates),
			price_min: price.active ? String(price.min) : '',
			price_max: price.active ? String(price.max) : '',
			sort: sort.value,
			page: String(page || 1)
		});
	}

	function gridRequestKey(payload) {
		return String(GLOBAL.ajaxUrl || '/wp-admin/admin-ajax.php') + '::' + payload.toString();
	}

	function fetchGrid(payload, signal) {
		var key = gridRequestKey(payload);
		if (sharedResponseCache.has(key)) {
			return Promise.resolve(sharedResponseCache.get(key));
		}
		if (sharedPendingRequests.has(key)) {
			return sharedPendingRequests.get(key);
		}

		var requestOptions = {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload.toString()
		};
		if (signal) {
			requestOptions.signal = signal;
		}

		var request = window.fetch(GLOBAL.ajaxUrl || '/wp-admin/admin-ajax.php', requestOptions)
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data.success) {
						throw new Error(data && data.data && data.data.message ? data.data.message : localized('requestFailed', 'Loop Grid request failed.'));
					}
					return data.data;
				});
			})
			.then(function (data) {
				rememberSharedResponse(key, data);
				return data;
			})
			.finally(function () {
				if (!signal && sharedPendingRequests.get(key) === request) {
					sharedPendingRequests.delete(key);
				}
			});

		if (!signal) {
			sharedPendingRequests.set(key, request);
		}
		return request;
	}

	function debounce(callback, delay) {
		var timer = null;
		var debounced = function () {
			var args = arguments;
			window.clearTimeout(timer);
			timer = window.setTimeout(function () { callback.apply(null, args); }, delay);
		};

		debounced.cancel = function () {
			window.clearTimeout(timer);
			timer = null;
		};

		return debounced;
	}

	function eventElement(event) {
		var target = event && event.target;
		return target && target.nodeType === 1 ? target : (target && target.parentElement ? target.parentElement : null);
	}

	function isInsideOpenPopupPanel(element) {
		if (!element || typeof element.closest !== 'function') {
			return false;
		}
		var panel = element.closest('.ilgs-popup__panel');
		return Boolean(panel && openPopups.some(function (popup) {
			return popup.opened && popup.panel === panel;
		}));
	}

	function preventLockedPageScroll(event) {
		if (!pageScrollLock || isInsideOpenPopupPanel(eventElement(event))) {
			return;
		}
		event.preventDefault();
	}

	function preventLockedPageKeys(event) {
		if (!pageScrollLock || isInsideOpenPopupPanel(eventElement(event))) {
			return;
		}
		if ([ 'ArrowUp', 'ArrowDown', 'PageUp', 'PageDown', 'Home', 'End', ' ' ].indexOf(event.key) !== -1) {
			event.preventDefault();
		}
	}

	function holdLockedPagePosition() {
		if (!pageScrollLock || pageScrollLockFrame !== null) {
			return;
		}
		pageScrollLockFrame = window.requestAnimationFrame(function () {
			pageScrollLockFrame = null;
			if (pageScrollLock && (window.scrollX !== pageScrollLock.x || window.scrollY !== pageScrollLock.y)) {
				window.scrollTo(pageScrollLock.x, pageScrollLock.y);
			}
		});
	}

	function setPageScrollLocked(locked) {
		if (locked && !pageScrollLock) {
			pageScrollLock = { x: window.scrollX, y: window.scrollY };
			document.documentElement.classList.add('ilgs-popup-scroll-lock');
			document.body.classList.add('ilgs-popup-scroll-lock');
			return;
		}

		if (!locked && pageScrollLock) {
			var position = pageScrollLock;
			pageScrollLock = null;
			document.documentElement.classList.remove('ilgs-popup-scroll-lock');
			document.body.classList.remove('ilgs-popup-scroll-lock');
			window.scrollTo(position.x, position.y);
		}
	}

	function pruneInstances() {
		activeInstances.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				activeInstances.delete(instance);
			}
		});
		activeFilters.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				activeFilters.delete(instance);
			}
		});
		activeCounters.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				instance.disconnect();
				activeCounters.delete(instance);
			}
		});
		activeClearButtons.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				activeClearButtons.delete(instance);
			}
		});
		activePriceRanges.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				activePriceRanges.delete(instance);
			}
		});
		activeSorts.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				instance.close(false);
				activeSorts.delete(instance);
			}
		});
		activePopups.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected) {
				instance.destroy();
				activePopups.delete(instance);
			}
		});
	}

	var updateResponsiveInstances = debounce(function () {
		pruneInstances();
		activeInstances.forEach(function (instance) {
			instance.updateResponsivePlaceholder();
		});
		activeFilters.forEach(function (instance) {
			instance.updateResponsiveLabel();
		});
		activeCounters.forEach(function (instance) {
			instance.updateResponsiveTemplate();
		});
		activeClearButtons.forEach(function (instance) {
			instance.updateResponsiveText();
		});
		activePriceRanges.forEach(function (instance) {
			instance.updateResponsiveDisplay();
			instance.updateVisuals();
		});
		activeSorts.forEach(function (instance) {
			instance.updateResponsiveLabel();
		});
		activePopups.forEach(function (instance) {
			instance.updateResponsiveText();
			instance.updateSticky(true);
		});
	}, 80);

	function updatePopupStickies() {
		popupStickyFrame = null;
		pruneInstances();
		activePopups.forEach(function (instance) {
			instance.updateSticky(false);
		});
	}

	function requestPopupStickyUpdate() {
		if (null !== popupStickyFrame) {
			return;
		}

		popupStickyFrame = window.requestAnimationFrame(updatePopupStickies);
	}

	function updateOpenSortMenus() {
		sortPositionFrame = null;
		activeSorts.forEach(function (instance) {
			if (instance.opened) {
				instance.positionMenu();
			}
		});
	}

	function requestOpenSortPositionUpdate(event) {
		var target = event && event.target;
		var isMenuScroll = target && Array.from(activeSorts).some(function (instance) {
			return instance.opened && instance.menu && (target === instance.menu || instance.menu.contains(target));
		});
		if (isMenuScroll) {
			return;
		}
		if (null !== sortPositionFrame) {
			return;
		}
		sortPositionFrame = window.requestAnimationFrame(updateOpenSortMenus);
	}

	function handlePagination(event) {
		pruneInstances();
		activeInstances.forEach(function (instance) {
			instance.onPagination(event);
		});
		activeFilters.forEach(function (instance) {
			instance.onPagination(event);
		});
		activeCounters.forEach(function (instance) {
			instance.onPagination(event);
		});
		activePriceRanges.forEach(function (instance) {
			instance.onPagination(event);
		});
		activeSorts.forEach(function (instance) {
			instance.onPagination(event);
		});
	}

	function prefetchPopupFilters(event) {
		var popup = event && event.target;
		if (!popup || typeof popup.querySelectorAll !== 'function') {
			return;
		}
		popup.querySelectorAll('[data-ilgs-filter]').forEach(function (root) {
			var filter = filterWidgets.get(root);
			if (filter && typeof filter.prefetchLikelyTerms === 'function') {
				filter.prefetchLikelyTerms();
			}
		});
	}

	function ensureGlobalListeners() {
		if (globalListenersAttached) {
			return;
		}

		window.addEventListener('resize', updateResponsiveInstances);
		window.addEventListener('scroll', requestPopupStickyUpdate, { passive: true });
		window.addEventListener('scroll', holdLockedPagePosition, { passive: true });
		document.addEventListener('scroll', requestOpenSortPositionUpdate, { passive: true, capture: true });
		document.addEventListener('wheel', preventLockedPageScroll, { passive: false, capture: true });
		document.addEventListener('touchmove', preventLockedPageScroll, { passive: false, capture: true });
		document.addEventListener('keydown', preventLockedPageKeys, true);
		document.addEventListener('ilgs:prefetch-popup-filters', prefetchPopupFilters);
		window.addEventListener('load', function () {
			activePopups.forEach(function (instance) {
				instance.updateSticky(true);
			});
		});
		document.addEventListener('click', handlePagination);
		globalListenersAttached = true;
	}

	function isElementorEditMode() {
		if (document.body && document.body.classList.contains('elementor-editor-active')) {
			return true;
		}

		return Boolean(
			window.elementorFrontend &&
			typeof window.elementorFrontend.isEditMode === 'function' &&
			window.elementorFrontend.isEditMode()
		);
	}

	function findTarget(selector) {
		var selected;
		try {
			selected = document.querySelector(selector);
		} catch (error) {
			return null;
		}

		if (!selected) {
			return null;
		}

		if (selected.matches('.elementor-widget-loop-grid[data-id]')) {
			return selected;
		}

		return selected.closest('.elementor-widget-loop-grid[data-id]') ||
			selected.querySelector('.elementor-widget-loop-grid[data-id]') ||
			selected;
	}

	function targetKey(config) {
		return String((config && config.targetSelector) || '#instant-loop-grid');
	}

	function findSearchInstance(config) {
		var match = null;
		var fallback = null;
		activeInstances.forEach(function (instance) {
			if (!instance.root || !instance.root.isConnected || targetKey(instance.config) !== targetKey(config)) {
				return;
			}
			if (!fallback) {
				fallback = instance;
			}
			if (!match && instance.input && instance.input.value.trim()) {
				match = instance;
			}
		});
		return match || fallback;
	}

	function forEachMatchingFilter(config, callback) {
		activeFilters.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
		});
	}

	function forEachMatchingPriceRange(config, callback) {
		activePriceRanges.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
		});
	}

	function forEachMatchingSort(config, callback) {
		activeSorts.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
		});
	}

	function forEachMatchingEmptyWidget(config, callback) {
		activeInstances.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
		});
		forEachMatchingFilter(config, callback);
		forEachMatchingPriceRange(config, callback);
		forEachMatchingSort(config, callback);
	}

	function clearEmptyMessages(config) {
		forEachMatchingEmptyWidget(config, function (instance) {
			if (typeof instance.setEmpty === 'function') {
				instance.setEmpty(false);
			}
		});
	}

	function isGridEmpty(target) {
		if (!target) {
			return false;
		}

		var nativeEmpty = target.querySelector('.e-loop-nothing-found-message');
		var hasItems = Boolean(target.querySelector('.e-loop-item'));
		if (nativeEmpty) {
			nativeEmpty.classList.add('ilgs-native-empty-suppressed');
		}

		return Boolean(nativeEmpty) || !hasItems;
	}

	function updateEmptyMessageOwner(config, owner, empty) {
		clearEmptyMessages(config);
		if (empty && owner && typeof owner.setEmpty === 'function') {
			owner.setEmpty(true);
		}
	}

	function priceSyncKey(instance) {
		if (!instance) {
			return '';
		}
		var config = instance.config || {};
		return JSON.stringify({
			target: targetKey(config),
			queryId: String(config.queryId || ''),
			minimum: Number(config.minimum) || 0,
			maximum: Number(config.maximum) || 0,
			step: Number(config.step) || 1
		});
	}

	function syncEquivalentPriceRanges(source) {
		var key = priceSyncKey(source);
		if (!key) {
			return;
		}
		var state = source.getState();
		activePriceRanges.forEach(function (instance) {
			if (instance !== source && instance.root && instance.root.isConnected && priceSyncKey(instance) === key) {
				instance.setValues(state.min, state.max, false);
			}
		});
	}

	function getActivePriceState(config) {
		var minimum = null;
		var maximum = null;
		var seen = new Set();
		forEachMatchingPriceRange(config, function (instance) {
			var key = priceSyncKey(instance);
			var state = instance.getState();
			if (!state.active || seen.has(key)) {
				return;
			}
			seen.add(key);
			minimum = null === minimum ? state.min : Math.max(minimum, state.min);
			maximum = null === maximum ? state.max : Math.min(maximum, state.max);
		});

		if (null === minimum || null === maximum) {
			return { active: false, min: '', max: '' };
		}
		if (minimum > maximum) {
			maximum = minimum;
		}
		return { active: true, min: minimum, max: maximum };
	}

	function sortSyncKey(instance) {
		if (!instance) {
			return '';
		}
		return JSON.stringify({
			target: targetKey(instance.config || {}),
			queryId: String((instance.config || {}).queryId || ''),
			values: Array.isArray((instance.config || {}).values) ? instance.config.values : []
		});
	}

	function syncEquivalentSorts(source) {
		var key = sortSyncKey(source);
		if (!key) {
			return;
		}
		activeSorts.forEach(function (instance) {
			if (instance !== source && instance.root && instance.root.isConnected && sortSyncKey(instance) === key) {
				instance.setValue(source.getValue(), false);
			}
		});
	}

	function getActiveSortState(config) {
		var value = 'default';
		forEachMatchingSort(config, function (instance) {
			if ('default' === value && instance.getValue() !== 'default') {
				value = instance.getValue();
			}
		});
		return { active: value !== 'default', value: value };
	}

	function filterSyncKey(filter) {
		if (!filter || !filter.items) {
			return '';
		}
		var config = filter.config || {};
		var terms = Array.prototype.map.call(filter.items.querySelectorAll('.ilgs-filter__button[data-ilgs-term]'), function (button) {
			return String(button.getAttribute('data-ilgs-term') || '');
		}).sort();
		return JSON.stringify({
			target: targetKey(config),
			queryId: String(config.queryId || ''),
			taxonomy: String(config.taxonomy || ''),
			selectionMode: String(config.selectionMode || 'single'),
			includeChildren: config.includeChildren !== false,
			termScope: String(config.termScope || 'all'),
			parentTerm: String(config.parentTerm || ''),
			terms: terms
		});
	}

	function syncEquivalentFilters(source) {
		var key = filterSyncKey(source);
		if (!key) {
			return;
		}
		var terms = source.getActiveTerms();
		activeFilters.forEach(function (filter) {
			if (filter === source || !filter.root || !filter.root.isConnected || filterSyncKey(filter) !== key) {
				return;
			}
			filter.setActiveTerms(terms);
		});
	}

	function forEachMatchingCounter(config, callback) {
		activeCounters.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
		});
	}

	function notifyGridUpdated(config) {
		forEachMatchingCounter(config, function (counter) {
			counter.update();
		});
	}

	function getActiveFilterStates(config) {
		var states = [];
		var seen = new Set();
		forEachMatchingFilter(config, function (filter) {
			var state = filter.getState();
			var syncKey = filterSyncKey(filter);
			if (state.taxonomy && state.terms && !seen.has(syncKey)) {
				seen.add(syncKey);
				states.push({
					taxonomy: state.taxonomy,
					terms: String(state.terms).split(',').filter(Boolean),
					includeChildren: state.includeChildren
				});
			}
		});
		return states;
	}

	function getFilterStatesForSelection(source, term) {
		var states = [];
		var seen = new Set();
		var sourceKey = filterSyncKey(source);
		var sourceTerms = source.previewTermsForSelection(term);
		var replacementAdded = false;

		forEachMatchingFilter(source.config, function (filter) {
			var syncKey = filterSyncKey(filter);
			if (!syncKey || seen.has(syncKey)) {
				return;
			}
			seen.add(syncKey);

			if (syncKey === sourceKey) {
				if (sourceTerms.length) {
					states.push({
						taxonomy: String(source.config.taxonomy || ''),
						terms: sourceTerms,
						includeChildren: source.config.includeChildren !== false
					});
				}
				replacementAdded = true;
				return;
			}

			var state = filter.getState();
			if (state.taxonomy && state.terms) {
				states.push({
					taxonomy: state.taxonomy,
					terms: String(state.terms).split(',').filter(Boolean),
					includeChildren: state.includeChildren
				});
			}
		});

		if (!replacementAdded && sourceTerms.length && source.config.taxonomy) {
			states.push({
				taxonomy: String(source.config.taxonomy),
				terms: sourceTerms,
				includeChildren: source.config.includeChildren !== false
			});
		}

		return states;
	}

	function extractPage(link) {
		var explicit = Number(link.getAttribute('data-page'));
		if (explicit > 0) {
			return explicit;
		}

		try {
			var url = new URL(link.href, window.location.href);
			var value = 0;
			url.searchParams.forEach(function (parameter, key) {
				if (!value && (/page/i.test(key) || key === 'paged') && /^\d+$/.test(parameter)) {
					value = Number(parameter);
				}
			});
			if (value > 0) {
				return value;
			}

			var pathMatch = url.pathname.match(/\/page\/(\d+)\/?$/i);
			if (pathMatch) {
				return Number(pathMatch[1]);
			}
		} catch (error) {
			// Fall through to the visible page number.
		}

		var textPage = Number((link.textContent || '').trim());
		return textPage > 0 ? textPage : 1;
	}

	function reinitializeElementor(element) {
		if (!window.elementorFrontend || !window.jQuery) {
			return;
		}

		window.jQuery(element).find('.elementor-element').addBack('.elementor-element').each(function () {
			window.elementorFrontend.elementsHandler.runReadyTrigger(window.jQuery(this));
		});
	}

	function Search(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.form = root.querySelector('.ilgs-search__form');
		this.input = root.querySelector('.ilgs-search__input');
		this.clear = root.querySelector('.ilgs-search__clear');
		this.status = root.querySelector('.ilgs-search__status');
		this.empty = root.querySelector('.ilgs-search__empty');
		this.controller = null;
		this.requestId = 0;
		this.target = null;
		this.initialHtml = '';
		this.cache = new Map();
		this.query = '';
		this.emptyOwner = this;
		this.hasCompletedSearch = false;
		this.runDebouncedSearch = null;
		this.init();
	}

	Search.prototype.init = function () {
		var self = this;
		activeInstances.add(this);
		ensureGlobalListeners();
		this.updateResponsivePlaceholder();

		// Elementor repeatedly replaces widget markup while controls are edited.
		// The editor only needs the visual preview; binding AJAX handlers and
		// storing a full Loop Grid snapshot there wastes memory on every render.
		if (isElementorEditMode()) {
			this.form.addEventListener('submit', function (event) {
				event.preventDefault();
			});
			return;
		}

		this.runDebouncedSearch = debounce(function () {
			self.search(self.input.value, 1, false);
		}, Number(this.config.debounce) || 250);

		this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		if (this.target) {
			this.initialHtml = this.target.outerHTML;
		}

		this.form.addEventListener('submit', function (event) {
			event.preventDefault();
			self.search(self.input.value, 1, true);
		});

		this.input.addEventListener('input', function (event) {
			self.cancelPending();
			self.updateClear();
			if (!self.input.value.trim()) {
				self.runDebouncedSearch.cancel();
				self.search('', 1, true);
				return;
			}

			// A pasted post title is already complete, so there is no reason to
			// wait for the typing debounce before starting the request.
			if (event && event.inputType === 'insertFromPaste') {
				self.runDebouncedSearch.cancel();
				self.search(self.input.value, 1, true);
				return;
			}

			self.runDebouncedSearch();
		});

		this.input.addEventListener('search', function () {
			self.search(self.input.value, 1, true);
		});

		if (this.clear) {
			this.clear.addEventListener('click', function () {
				self.input.value = '';
				self.cancelPending();
				self.updateClear();
				self.search('', 1, true);
				self.input.focus();
			});
		}

		if (this.config.updateUrl && this.config.urlParam) {
			var initialQuery = new URL(window.location.href).searchParams.get(this.config.urlParam) || '';
			if (initialQuery) {
				this.input.value = initialQuery;
				this.search(initialQuery, 1, true);
			}
		}

		this.updateClear();
	};

	Search.prototype.updateResponsivePlaceholder = function () {
		var placeholders = this.config.placeholders || {};
		var desktop = String(placeholders.desktop || this.input.getAttribute('placeholder') || '');
		var tablet = String(placeholders.tablet || desktop);
		var mobile = String(placeholders.mobile || tablet);
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config &&
			window.elementorFrontend.config.responsive &&
			window.elementorFrontend.config.responsive.activeBreakpoints;

		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) {
				mobileBreakpoint = Number(responsive.mobile.value);
			}
			if (responsive.tablet && Number(responsive.tablet.value)) {
				tabletBreakpoint = Number(responsive.tablet.value);
			}
		}

		var device = 'desktop';
		if (window.innerWidth <= mobileBreakpoint) {
			device = 'mobile';
		} else if (window.innerWidth <= tabletBreakpoint) {
			device = 'tablet';
		}

		this.input.setAttribute('placeholder', device === 'mobile' ? mobile : (device === 'tablet' ? tablet : desktop));

		if (this.empty) {
			var emptyMessages = this.config.emptyMessages || {};
			var emptyDesktop = String(emptyMessages.desktop || this.empty.textContent || localized('nothingFound', 'Nothing found.'));
			var emptyTablet = String(emptyMessages.tablet || emptyDesktop);
			var emptyMobile = String(emptyMessages.mobile || emptyTablet);
			this.empty.textContent = device === 'mobile' ? emptyMobile : (device === 'tablet' ? emptyTablet : emptyDesktop);
		}
	};

	Search.prototype.setEmpty = function (show) {
		if (!this.empty) {
			return;
		}

		this.empty.hidden = !show;
	};

	Search.prototype.isEmptyResult = function () {
		return isGridEmpty(this.target);
	};

	Search.prototype.updateClear = function () {
		var hasValue = Boolean(this.input.value.trim());
		var showClear = hasValue && this.hasCompletedSearch && !this.root.classList.contains('is-loading');
		this.root.classList.toggle('has-value', hasValue);
		this.root.classList.toggle('has-search-results', showClear);

		if (this.clear) {
			this.clear.hidden = !showClear;
			this.clear.disabled = !showClear;
			this.clear.setAttribute('aria-hidden', showClear ? 'false' : 'true');
		}
	};

	Search.prototype.setSearchComplete = function (complete) {
		this.hasCompletedSearch = Boolean(complete);
		this.updateClear();
	};

	Search.prototype.cancelPending = function () {
		if (this.runDebouncedSearch && typeof this.runDebouncedSearch.cancel === 'function') {
			this.runDebouncedSearch.cancel();
		}

		if (this.controller) {
			this.controller.abort();
			this.controller = null;
		}
		this.requestId += 1;
		this.setSearchComplete(false);
		this.setLoading(false);
	};

	Search.prototype.setStatus = function (message) {
		this.status.textContent = message || '';
	};

	Search.prototype.setLoading = function (loading, filterOwner) {
		this.root.classList.toggle('is-loading', loading && !filterOwner);
		this.input.setAttribute('aria-busy', loading && !filterOwner ? 'true' : 'false');
		if (this.target) {
			this.target.classList.toggle('ilgs-target-loading', loading);
		}

		forEachMatchingFilter(this.config, function (filter) {
			filter.setExternalLoading(false);
		});
		forEachMatchingPriceRange(this.config, function (priceRange) {
			priceRange.setExternalLoading(false);
		});
		forEachMatchingSort(this.config, function (sort) {
			sort.setExternalLoading(false);
		});
		if (loading && filterOwner) {
			filterOwner.setExternalLoading(true);
		}
		this.updateClear();
	};

	Search.prototype.updateUrl = function (query) {
		if (!this.config.updateUrl || !window.history || !window.history.replaceState) {
			return;
		}

		var url = new URL(window.location.href);
		if (query) {
			url.searchParams.set(this.config.urlParam || 'loop_search', query);
		} else {
			url.searchParams.delete(this.config.urlParam || 'loop_search');
		}
		window.history.replaceState({}, '', url.toString());
	};

	Search.prototype.restore = function () {
		if (!this.target || !this.initialHtml) {
			return false;
		}

		var template = document.createElement('template');
		template.innerHTML = this.initialHtml.trim();
		var replacement = template.content.firstElementChild;
		if (!replacement) {
			return false;
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		clearEmptyMessages(this.config);
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	Search.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;

		if (!replacement || !this.target) {
			throw new Error(localized('invalidResponse', 'Invalid Loop Grid response.'));
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	Search.prototype.search = function (rawQuery, page, immediate, options) {
		var self = this;
		var filterOwner = options && options.filterOwner ? options.filterOwner : null;
		if (!(options && options.preserveEmptyOwner)) {
			this.emptyOwner = filterOwner || this;
		}
		var emptyOwner = this.emptyOwner || this;
		var query = String(rawQuery || '').trim();
		var minChars = Number(this.config.minChars) || 0;
		var filterStates = getActiveFilterStates(this.config);
		var priceState = getActivePriceState(this.config);
		var sortState = getActiveSortState(this.config);
		var hasFilter = filterStates.length > 0 || priceState.active || sortState.active;
		this.query = query;
		this.setSearchComplete(false);
		clearEmptyMessages(this.config);
		this.updateUrl(query);

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}

		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}

		if (!query && !hasFilter) {
			if (this.controller) {
				this.controller.abort();
			}
			this.requestId += 1;
			this.setLoading(false);
			this.restore();
			this.setStatus('');
			forEachMatchingFilter(this.config, function (filter) {
				filter.setStatus('');
			});
			return;
		}

		if (query && query.length < minChars) {
			this.cancelPending();
			if (hasFilter) {
				this.search('', 1, true, { filterOwner: emptyOwner === this ? null : emptyOwner, preserveEmptyOwner: true });
				return;
			}
			this.restore();
			this.setStatus('');
			return;
		}

		var elementId = this.target.getAttribute('data-id');
		if (!elementId) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}

		var serializedFilters = JSON.stringify(filterStates);
		var cacheKey = [query, serializedFilters, priceState.min, priceState.max, sortState.value, page].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			updateEmptyMessageOwner(this.config, emptyOwner, this.isEmptyResult());
			this.setSearchComplete(true);
			this.setStatus((this.config.messages || {}).updated || localized('searchUpdated', 'Search results updated.'));
			forEachMatchingFilter(this.config, function (cachedFilter) {
				cachedFilter.setStatus((cachedFilter.config.messages || {}).updated || localized('filterUpdated', 'Filter results updated.'));
			});
			forEachMatchingPriceRange(this.config, function (priceRange) {
				priceRange.setStatus((priceRange.config.messages || {}).updated || localized('priceUpdated', 'Price results updated.'));
			});
			forEachMatchingSort(this.config, function (sort) {
				sort.setStatus((sort.config.messages || {}).updated || localized('sortUpdated', 'Sort order updated.'));
			});
			return;
		}

		if (this.controller) {
			this.controller.abort();
		}

		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = gridPayload(this.config, elementId, query, filterStates, page || 1);

		this.setLoading(true, filterOwner);
		if (filterOwner) {
			filterOwner.setStatus((filterOwner.config.messages || {}).loading || localized('filtering', 'Filtering…'));
		} else {
			this.setStatus((this.config.messages || {}).loading || localized('searching', 'Searching…'));
		}

		fetchGrid(payload, this.controller.signal)
			.then(function (data) {
				if (currentRequest !== self.requestId) {
					return;
				}
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				updateEmptyMessageOwner(self.config, emptyOwner, self.isEmptyResult());
				self.setSearchComplete(true);
				self.setStatus((self.config.messages || {}).updated || localized('searchUpdated', 'Search results updated.'));
				forEachMatchingFilter(self.config, function (filter) {
					filter.setStatus((filter.config.messages || {}).updated || localized('filterUpdated', 'Filter results updated.'));
				});
				forEachMatchingPriceRange(self.config, function (priceRange) {
					priceRange.setStatus((priceRange.config.messages || {}).updated || localized('priceUpdated', 'Price results updated.'));
				});
				forEachMatchingSort(self.config, function (sort) {
					sort.setStatus((sort.config.messages || {}).updated || localized('sortUpdated', 'Sort order updated.'));
				});
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) {
					return;
				}
				self.setSearchComplete(false);
				clearEmptyMessages(self.config);
				self.setStatus(error.message || (self.config.messages || {}).error || localized('searchFailed', 'Search failed.'));
				forEachMatchingFilter(self.config, function (filter) {
					filter.setStatus(error.message || (filter.config.messages || {}).error || localized('filterFailed', 'Filtering failed.'));
				});
				forEachMatchingPriceRange(self.config, function (priceRange) {
					priceRange.setStatus(error.message || (priceRange.config.messages || {}).error || localized('priceFailed', 'Price filtering failed.'));
				});
				forEachMatchingSort(self.config, function (sort) {
					sort.setStatus(error.message || (sort.config.messages || {}).error || localized('sortFailed', 'Sorting failed.'));
				});
			})
			.finally(function () {
				if (currentRequest === self.requestId) {
					self.setLoading(false);
				}
			});
	};

	Search.prototype.onPagination = function (event) {
		var filterStates = getActiveFilterStates(this.config);
		var priceState = getActivePriceState(this.config);
		var sortState = getActiveSortState(this.config);
		if ((!this.query && !filterStates.length && !priceState.active && !sortState.active) || !this.target) {
			return;
		}

		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}

		event.preventDefault();
		var paginationOwner = this.emptyOwner && this.emptyOwner !== this ? this.emptyOwner : null;
		this.search(this.query, extractPage(link), true, { filterOwner: paginationOwner, preserveEmptyOwner: true });
		this.target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
	};

	function Filter(root) {
		this.root = root;
		this.config = parseConfig(root);
		if (!Object.keys(this.config).length) {
			try {
				this.config = JSON.parse(root.getAttribute('data-ilgs-filter-config') || '{}');
			} catch (error) {
				this.config = {};
			}
		}
		this.items = root.querySelector('.ilgs-filter__items');
		this.status = root.querySelector('.ilgs-filter__status');
		this.empty = root.querySelector('.ilgs-filter__empty');
		this.allLabel = root.querySelector('[data-ilgs-all-label]');
		this.target = null;
		this.initialHtml = '';
		this.controller = null;
		this.requestId = 0;
		this.cache = new Map();
		this.prefetchTimer = null;
		this.prefetchQueue = [];
		this.prefetchActive = 0;
		this.init();
	}

	Filter.prototype.init = function () {
		var self = this;
		activeFilters.add(this);
		ensureGlobalListeners();
		this.updateResponsiveLabel();

		if (isElementorEditMode()) {
			this.items.addEventListener('click', function (event) {
				var toggle = event.target.closest('[data-ilgs-toggle]');
				var parent = event.target.closest('.ilgs-filter__parent');
				if (toggle || parent) {
					event.preventDefault();
					self.toggleBranch((toggle || parent).closest('[data-ilgs-branch]'));
				} else if (event.target.closest('.ilgs-filter__button')) {
					event.preventDefault();
				}
			});
			return;
		}

		this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		if (this.target) {
			this.initialHtml = this.target.outerHTML;
		}

		this.items.addEventListener('click', function (event) {
			var toggle = event.target.closest('[data-ilgs-toggle]');
			if (toggle && self.items.contains(toggle)) {
				event.preventDefault();
				self.toggleBranch(toggle.closest('[data-ilgs-branch]'));
				return;
			}

			var button = event.target.closest('.ilgs-filter__button');
			if (!button || !self.items.contains(button)) {
				return;
			}

			event.preventDefault();
			if (button.classList.contains('ilgs-filter__parent') && self.config.collapsible) {
				self.toggleBranch(button.closest('[data-ilgs-branch]'));
			}
			self.selectButton(button);
			syncEquivalentFilters(self);
			self.updateUrl(self.getState().terms);
			self.apply(1);
		});

		this.items.addEventListener('pointerover', function (event) {
			var button = event.target.closest('.ilgs-filter__button[data-ilgs-term]');
			if (!button || !self.items.contains(button) || button.classList.contains('is-active')) {
				return;
			}
			window.clearTimeout(self.prefetchTimer);
			self.prefetchTimer = window.setTimeout(function () {
				self.prefetchButton(button);
			}, 60);
		}, { passive: true });

		this.items.addEventListener('focusin', function (event) {
			var button = event.target.closest('.ilgs-filter__button[data-ilgs-term]');
			if (button && self.items.contains(button) && !button.classList.contains('is-active')) {
				self.prefetchButton(button);
			}
		});

		this.items.addEventListener('touchstart', function (event) {
			var button = event.target.closest('.ilgs-filter__button[data-ilgs-term]');
			if (button && self.items.contains(button) && !button.classList.contains('is-active')) {
				self.prefetchButton(button);
			}
		}, { passive: true });

		if (this.config.updateUrl && this.config.urlParam) {
			var initialValue = new URL(window.location.href).searchParams.get(this.config.urlParam) || '';
			var initialTerms = initialValue.split(',').filter(function (term, index, values) {
				return /^\d+$/.test(term) && values.indexOf(term) === index;
			});
			var validTerms = initialTerms.filter(function (term) {
				return Boolean(self.items.querySelector('[data-ilgs-term="' + self.escapeAttribute(term) + '"]'));
			});
			if (validTerms.length) {
				this.setActiveTerms(validTerms);
			}
		}

		var state = this.getState();
		if (state.terms) {
			window.setTimeout(function () { self.apply(1); }, 0);
		}
	};

	Filter.prototype.prefetchButton = function (button) {
		if (!button || isElementorEditMode()) {
			return Promise.resolve();
		}

		var connection = window.navigator && (window.navigator.connection || window.navigator.mozConnection || window.navigator.webkitConnection);
		if (connection && (connection.saveData || /(^|-)2g$/.test(String(connection.effectiveType || '')))) {
			return Promise.resolve();
		}

		var term = String(button.getAttribute('data-ilgs-term') || '');
		if (!term) {
			return Promise.resolve();
		}

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}
		var elementId = this.target && this.target.getAttribute('data-id');
		if (!elementId) {
			return Promise.resolve();
		}

		var filterStates = getFilterStatesForSelection(this, term);
		var search = findSearchInstance(this.config);
		var query = search && search.input ? String(search.input.value || '').trim() : '';
		var minimum = search ? Number(search.config.minChars) || 0 : 0;
		if (query && query.length < minimum) {
			query = '';
		}

		var payload = gridPayload(this.config, elementId, query, filterStates, 1);
		return fetchGrid(payload, null).catch(function () {
			// Prefetching is an optional optimization. A normal click retries and
			// reports any real error through the existing accessible status area.
		});
	};

	Filter.prototype.prefetchLikelyTerms = function () {
		var self = this;
		var known = new Set(this.prefetchQueue.map(function (button) {
			return String(button.getAttribute('data-ilgs-term') || '');
		}));
		Array.prototype.slice.call(this.items.querySelectorAll('.ilgs-filter__button[data-ilgs-term]'))
			.filter(function (button) {
				var term = String(button.getAttribute('data-ilgs-term') || '');
				return term && !button.classList.contains('is-active') && !known.has(term);
			})
			// Warm only the first two likely choices. More concurrent requests can
			// slow down small PHP hosting pools instead of helping the visitor.
			.slice(0, 2)
			.forEach(function (button) {
				known.add(String(button.getAttribute('data-ilgs-term') || ''));
				self.prefetchQueue.push(button);
			});

		function drain() {
			while (self.prefetchActive < 2 && self.prefetchQueue.length) {
				var button = self.prefetchQueue.shift();
				self.prefetchActive += 1;
				self.prefetchButton(button).finally(function () {
					self.prefetchActive -= 1;
					drain();
				});
			}
		}

		drain();
	};

	Filter.prototype.toggleBranch = function (branch) {
		if (!branch) {
			return;
		}

		var children = branch.querySelector('[data-ilgs-children]');
		if (!children) {
			return;
		}

		var expanded = !branch.classList.contains('is-open');
		branch.classList.toggle('is-open', expanded);
		children.hidden = !expanded;
		branch.querySelectorAll('[aria-controls="' + children.id + '"]').forEach(function (control) {
			control.setAttribute('aria-expanded', expanded ? 'true' : 'false');
		});
	};

	Filter.prototype.escapeAttribute = function (value) {
		if (window.CSS && typeof window.CSS.escape === 'function') {
			return window.CSS.escape(String(value));
		}
		return String(value).replace(/[^a-zA-Z0-9_-]/g, '');
	};

	Filter.prototype.updateResponsiveLabel = function () {
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config &&
			window.elementorFrontend.config.responsive &&
			window.elementorFrontend.config.responsive.activeBreakpoints;

		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) {
				mobileBreakpoint = Number(responsive.mobile.value);
			}
			if (responsive.tablet && Number(responsive.tablet.value)) {
				tabletBreakpoint = Number(responsive.tablet.value);
			}
		}

		var device = window.innerWidth <= mobileBreakpoint ? 'mobile' :
			(window.innerWidth <= tabletBreakpoint ? 'tablet' : 'desktop');

		if (this.allLabel) {
			var labels = this.config.allLabels || {};
			var desktop = String(labels.desktop || this.allLabel.textContent || localized('all', 'All'));
			var tablet = String(labels.tablet || desktop);
			var mobile = String(labels.mobile || tablet);
			this.allLabel.textContent = 'mobile' === device ? mobile : ('tablet' === device ? tablet : desktop);
		}

		if (this.empty) {
			var emptyMessages = this.config.emptyMessages || {};
			var emptyDesktop = String(emptyMessages.desktop || this.empty.textContent || localized('nothingFound', 'Nothing found.'));
			var emptyTablet = String(emptyMessages.tablet || emptyDesktop);
			var emptyMobile = String(emptyMessages.mobile || emptyTablet);
			this.empty.textContent = 'mobile' === device ? emptyMobile : ('tablet' === device ? emptyTablet : emptyDesktop);
		}
	};

	Filter.prototype.getActiveTerms = function () {
		return Array.prototype.map.call(
			this.items.querySelectorAll('.ilgs-filter__button.is-active[data-ilgs-term]'),
			function (button) { return String(button.getAttribute('data-ilgs-term') || ''); }
		).filter(Boolean);
	};

	Filter.prototype.setActiveTerms = function (terms) {
		var multiple = 'multiple' === String(this.config.selectionMode || 'single');
		var requested = Array.isArray(terms) ? terms.map(String).filter(Boolean) : [];
		if (!multiple && requested.length > 1) {
			requested = requested.slice(0, 1);
		}
		var selected = new Set(requested);
		var matched = 0;

		this.items.querySelectorAll('.ilgs-filter__button[data-ilgs-term]').forEach(function (button) {
			var term = String(button.getAttribute('data-ilgs-term') || '');
			var active = Boolean(term && selected.has(term) && (multiple || 0 === matched));
			if (active) {
				matched += 1;
			}
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});

		var allButton = this.items.querySelector('.ilgs-filter__button[data-ilgs-term=""]');
		if (allButton) {
			allButton.classList.toggle('is-active', 0 === matched);
			allButton.setAttribute('aria-pressed', 0 === matched ? 'true' : 'false');
		}
	};

	Filter.prototype.previewTermsForSelection = function (term) {
		term = String(term || '');
		if ('multiple' !== String(this.config.selectionMode || 'single')) {
			return term ? [ term ] : [];
		}

		var selected = new Set(this.getActiveTerms());
		var button = term ? this.items.querySelector('[data-ilgs-term="' + this.escapeAttribute(term) + '"]') : null;
		if (!term) {
			selected.clear();
		} else if (button && button.classList.contains('ilgs-filter__parent')) {
			selected.clear();
			selected.add(term);
		} else {
			if (this.config.parentTerm) {
				selected.delete(String(this.config.parentTerm));
			}
			if (selected.has(term)) {
				selected.delete(term);
			} else {
				selected.add(term);
			}
		}

		if (!selected.size && 'children' === this.config.termScope && this.config.parentTerm) {
			selected.add(String(this.config.parentTerm));
		}

		return Array.prototype.map.call(
			this.items.querySelectorAll('.ilgs-filter__button[data-ilgs-term]'),
			function (candidate) { return String(candidate.getAttribute('data-ilgs-term') || ''); }
		).filter(function (candidate) { return candidate && selected.has(candidate); });
	};

	Filter.prototype.getState = function () {
		var selected = this.getActiveTerms();
		return {
			taxonomy: selected.length ? String(this.config.taxonomy || '') : '',
			terms: selected.join(','),
			includeChildren: this.config.includeChildren !== false
		};
	};

	Filter.prototype.selectButton = function (selected) {
		var term = String(selected.getAttribute('data-ilgs-term') || '');
		if ('multiple' !== String(this.config.selectionMode || 'single')) {
			this.setActiveTerms(term ? [ term ] : []);
			return;
		}

		this.setActiveTerms(this.previewTermsForSelection(term));
	};

	Filter.prototype.setStatus = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	Filter.prototype.setEmpty = function (show) {
		if (this.empty) {
			this.empty.hidden = !show;
		}
	};

	Filter.prototype.setExternalLoading = function (loading) {
		this.root.classList.toggle('is-loading', loading);
		this.items.setAttribute('aria-busy', loading ? 'true' : 'false');
		if (loading) {
			this.setStatus((this.config.messages || {}).loading || localized('filtering', 'Filtering…'));
		}
	};

	Filter.prototype.setLoading = function (loading) {
		this.setExternalLoading(loading);
		if (this.target) {
			this.target.classList.toggle('ilgs-target-loading', loading);
		}
	};

	Filter.prototype.updateUrl = function (term) {
		if (!this.config.updateUrl || !window.history || !window.history.replaceState) {
			return;
		}

		var url = new URL(window.location.href);
		if (term) {
			url.searchParams.set(this.config.urlParam || 'loop_filter', term);
		} else {
			url.searchParams.delete(this.config.urlParam || 'loop_filter');
		}
		window.history.replaceState({}, '', url.toString());
	};

	Filter.prototype.restore = function () {
		if (!this.target || !this.initialHtml) {
			return false;
		}

		var template = document.createElement('template');
		template.innerHTML = this.initialHtml.trim();
		var replacement = template.content.firstElementChild;
		if (!replacement) {
			return false;
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		clearEmptyMessages(this.config);
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	Filter.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;

		if (!replacement || !this.target) {
			throw new Error(localized('invalidResponse', 'Invalid Loop Grid response.'));
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	Filter.prototype.apply = function (page) {
		var self = this;
		var filterStates = getActiveFilterStates(this.config);
		var priceState = getActivePriceState(this.config);
		var sortState = getActiveSortState(this.config);
		var serializedFilters = JSON.stringify(filterStates);
		var search = findSearchInstance(this.config);
		clearEmptyMessages(this.config);

		if (search) {
			search.search(search.input.value, page || 1, true, { filterOwner: this });
			return;
		}

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}

		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}

		if (!filterStates.length && !priceState.active && !sortState.active) {
			if (this.controller) {
				this.controller.abort();
			}
			this.requestId += 1;
			this.setLoading(false);
			this.restore();
			this.setStatus('');
			return;
		}

		var elementId = this.target.getAttribute('data-id');
		if (!elementId) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}

		var cacheKey = [serializedFilters, priceState.min, priceState.max, sortState.value, page || 1].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			updateEmptyMessageOwner(this.config, this, isGridEmpty(this.target));
			this.setStatus((this.config.messages || {}).updated || localized('filterUpdated', 'Filter results updated.'));
			return;
		}

		if (this.controller) {
			this.controller.abort();
		}
		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = gridPayload(this.config, elementId, '', filterStates, page || 1);

		this.setLoading(true);
		this.setStatus((this.config.messages || {}).loading || localized('filtering', 'Filtering…'));

		fetchGrid(payload, this.controller.signal)
			.then(function (data) {
				if (currentRequest !== self.requestId) {
					return;
				}
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				updateEmptyMessageOwner(self.config, self, isGridEmpty(self.target));
				self.setStatus((self.config.messages || {}).updated || localized('filterUpdated', 'Filter results updated.'));
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) {
					return;
				}
				clearEmptyMessages(self.config);
				self.setStatus(error.message || (self.config.messages || {}).error || localized('filterFailed', 'Filtering failed.'));
			})
			.finally(function () {
				if (currentRequest === self.requestId) {
					self.setLoading(false);
				}
			});
	};

	Filter.prototype.onPagination = function (event) {
		if (findSearchInstance(this.config)) {
			return;
		}

		var filterStates = getActiveFilterStates(this.config);
		if (!filterStates.length || !this.target) {
			return;
		}

		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}

		event.preventDefault();
		this.apply(extractPage(link));
		this.target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
	};

	function PriceRange(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.minimumInput = root.querySelector('.ilgs-price__input--min');
		this.maximumInput = root.querySelector('.ilgs-price__input--max');
		this.minimumEdge = root.querySelector('[data-ilgs-price-edge-min]');
		this.maximumEdge = root.querySelector('[data-ilgs-price-edge-max]');
		this.minimumTooltip = root.querySelector('[data-ilgs-price-tooltip-min]');
		this.maximumTooltip = root.querySelector('[data-ilgs-price-tooltip-max]');
		this.status = root.querySelector('.ilgs-price__status');
		this.empty = root.querySelector('.ilgs-price__empty');
		this.target = null;
		this.initialHtml = '';
		this.controller = null;
		this.requestId = 0;
		this.cache = new Map();
		this.runDebouncedApply = null;
		this.init();
	}

	PriceRange.prototype.init = function () {
		var self = this;
		activePriceRanges.add(this);
		ensureGlobalListeners();
		this.updateResponsiveDisplay();
		this.updateVisuals();

		if (!this.minimumInput || !this.maximumInput) {
			return;
		}

		var editor = isElementorEditMode();
		var available = this.config.available !== false;
		this.runDebouncedApply = debounce(function () {
			self.apply(1);
		}, Math.max(0, Number(this.config.debounce) || 0));

		if (!editor && available) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
			if (this.target) {
				this.initialHtml = this.target.outerHTML;
			}

			if (this.config.updateUrl) {
				var url = new URL(window.location.href);
				var urlMinimum = Number(url.searchParams.get(this.config.minUrlParam || 'min_price'));
				var urlMaximum = Number(url.searchParams.get(this.config.maxUrlParam || 'max_price'));
				var hasMinimum = url.searchParams.has(this.config.minUrlParam || 'min_price') && Number.isFinite(urlMinimum);
				var hasMaximum = url.searchParams.has(this.config.maxUrlParam || 'max_price') && Number.isFinite(urlMaximum);
				if (hasMinimum || hasMaximum) {
					this.setValues(hasMinimum ? urlMinimum : this.boundMinimum(), hasMaximum ? urlMaximum : this.boundMaximum(), false);
				}
			}
		}

		function handleInput(event) {
			self.normalizeHandles(event.target);
			self.updateVisuals();
			syncEquivalentPriceRanges(self);
			self.updateUrl();
			if (!editor && available) {
				self.runDebouncedApply();
			}
		}

		this.minimumInput.addEventListener('input', handleInput);
		this.maximumInput.addEventListener('input', handleInput);
		this.minimumInput.addEventListener('change', function () {
			if (!editor && available) {
				self.runDebouncedApply.cancel();
				self.apply(1);
			}
		});
		this.maximumInput.addEventListener('change', function () {
			if (!editor && available) {
				self.runDebouncedApply.cancel();
				self.apply(1);
			}
		});

		if (!editor && available && this.getState().active) {
			window.setTimeout(function () { self.apply(1); }, 0);
		}
	};

	PriceRange.prototype.boundMinimum = function () {
		return Number(this.config.minimum) || 0;
	};

	PriceRange.prototype.boundMaximum = function () {
		var maximum = Number(this.config.maximum);
		return Number.isFinite(maximum) && maximum > this.boundMinimum() ? maximum : this.boundMinimum() + Math.max(0.01, Number(this.config.step) || 1);
	};

	PriceRange.prototype.clamp = function (value) {
		return Math.min(this.boundMaximum(), Math.max(this.boundMinimum(), Number(value) || 0));
	};

	PriceRange.prototype.normalizeHandles = function (changed) {
		var minimum = this.clamp(this.minimumInput.value);
		var maximum = this.clamp(this.maximumInput.value);
		if (minimum > maximum) {
			if (changed === this.minimumInput) {
				maximum = minimum;
			} else {
				minimum = maximum;
			}
		}
		this.minimumInput.value = String(minimum);
		this.maximumInput.value = String(maximum);
	};

	PriceRange.prototype.setValues = function (minimum, maximum, updateUrl) {
		minimum = this.clamp(minimum);
		maximum = this.clamp(maximum);
		if (minimum > maximum) {
			var swap = minimum;
			minimum = maximum;
			maximum = swap;
		}
		this.minimumInput.value = String(minimum);
		this.maximumInput.value = String(maximum);
		this.updateVisuals();
		if (updateUrl !== false) {
			this.updateUrl();
		}
	};

	PriceRange.prototype.getState = function () {
		var minimum = this.minimumInput ? this.clamp(this.minimumInput.value) : this.boundMinimum();
		var maximum = this.maximumInput ? this.clamp(this.maximumInput.value) : this.boundMaximum();
		var epsilon = Math.max(0.000001, (Number(this.config.step) || 1) / 1000);
		return {
			min: minimum,
			max: maximum,
			active: minimum > this.boundMinimum() + epsilon || maximum < this.boundMaximum() - epsilon
		};
	};

	PriceRange.prototype.formatPrice = function (value) {
		var currency = this.config.currency || {};
		var decimals = Math.min(6, Math.max(0, Number(currency.decimals) || 0));
		var decimalSeparator = String(currency.decimalSeparator || '.');
		var thousandSeparator = String(currency.thousandSeparator || ',');
		var parts = Number(value).toFixed(decimals).split('.');
		parts[0] = parts[0].replace(/\B(?=(\d{3})+(?!\d))/g, thousandSeparator);
		var formatted = parts[0] + (decimals ? decimalSeparator + parts[1] : '');
		var symbol = String(currency.symbol || '');
		var space = currency.space ? ' ' : '';
		return 'after' === currency.position ? formatted + space + symbol : symbol + space + formatted;
	};

	PriceRange.prototype.updateVisuals = function () {
		if (!this.minimumInput || !this.maximumInput) {
			return;
		}
		var state = this.getState();
		var span = Math.max(0.000001, this.boundMaximum() - this.boundMinimum());
		var from = Math.max(0, Math.min(100, ((state.min - this.boundMinimum()) / span) * 100));
		var to = Math.max(0, Math.min(100, ((state.max - this.boundMinimum()) / span) * 100));
		this.root.style.setProperty('--ilgs-price-from', from + '%');
		this.root.style.setProperty('--ilgs-price-to', to + '%');
		var minimumPosition = null;
		var maximumPosition = null;
		var rail = this.root.querySelector('.ilgs-price__rail');
		if (rail) {
			var usableWidth = Math.max(0, rail.offsetWidth);
			var trackStart = rail.offsetLeft;
			minimumPosition = trackStart + (usableWidth * from / 100);
			maximumPosition = trackStart + (usableWidth * to / 100);
			if (this.minimumTooltip) {
				this.minimumTooltip.style.left = minimumPosition + 'px';
			}
			if (this.maximumTooltip) {
				this.maximumTooltip.style.left = maximumPosition + 'px';
			}
		}

		var minimumText = this.formatPrice(state.min);
		var maximumText = this.formatPrice(state.max);
		[ this.minimumEdge, this.minimumTooltip ].forEach(function (output) { if (output) { output.textContent = minimumText; } });
		[ this.maximumEdge, this.maximumTooltip ].forEach(function (output) { if (output) { output.textContent = maximumText; } });
		this.minimumInput.setAttribute('aria-valuetext', minimumText);
		this.maximumInput.setAttribute('aria-valuetext', maximumText);

		var shouldSeparate = false;
		if (null !== minimumPosition && null !== maximumPosition && this.minimumTooltip && this.maximumTooltip) {
			var tooltipGap = 8;
			var requiredDistance = (this.minimumTooltip.offsetWidth + this.maximumTooltip.offsetWidth) / 2 + tooltipGap;
			shouldSeparate = Math.abs(maximumPosition - minimumPosition) < requiredDistance;
		}
		this.root.classList.toggle('is-close-values', shouldSeparate);
	};

	PriceRange.prototype.updateResponsiveDisplay = function () {
		var modes = this.config.displayModes || {};
		var desktop = String(modes.desktop || 'follow');
		var tablet = String(modes.tablet || desktop);
		var mobile = String(modes.mobile || tablet);
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config && window.elementorFrontend.config.responsive && window.elementorFrontend.config.responsive.activeBreakpoints;
		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) { mobileBreakpoint = Number(responsive.mobile.value); }
			if (responsive.tablet && Number(responsive.tablet.value)) { tabletBreakpoint = Number(responsive.tablet.value); }
		}
		var mode = window.innerWidth <= mobileBreakpoint ? mobile : (window.innerWidth <= tabletBreakpoint ? tablet : desktop);
		this.root.classList.remove('is-values-follow', 'is-values-edges', 'is-values-hidden');
		this.root.classList.add('is-values-' + ([ 'follow', 'edges', 'hidden' ].indexOf(mode) === -1 ? 'follow' : mode));

		if (this.empty) {
			var emptyMessages = this.config.emptyMessages || {};
			var emptyDesktop = String(emptyMessages.desktop || this.empty.textContent || localized('nothingFound', 'Nothing found.'));
			var emptyTablet = String(emptyMessages.tablet || emptyDesktop);
			var emptyMobile = String(emptyMessages.mobile || emptyTablet);
			this.empty.textContent = window.innerWidth <= mobileBreakpoint ? emptyMobile :
				(window.innerWidth <= tabletBreakpoint ? emptyTablet : emptyDesktop);
		}
	};

	PriceRange.prototype.updateUrl = function () {
		if (!this.config.updateUrl || !window.history || !window.history.replaceState) {
			return;
		}
		var state = this.getState();
		var url = new URL(window.location.href);
		var minParam = this.config.minUrlParam || 'min_price';
		var maxParam = this.config.maxUrlParam || 'max_price';
		if (state.min > this.boundMinimum()) { url.searchParams.set(minParam, String(state.min)); } else { url.searchParams.delete(minParam); }
		if (state.max < this.boundMaximum()) { url.searchParams.set(maxParam, String(state.max)); } else { url.searchParams.delete(maxParam); }
		window.history.replaceState({}, '', url.toString());
	};

	PriceRange.prototype.setStatus = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	PriceRange.prototype.setEmpty = function (show) {
		if (this.empty) {
			this.empty.hidden = !show;
		}
	};

	PriceRange.prototype.setExternalLoading = function (loading) {
		this.root.classList.toggle('is-loading', loading);
		this.root.setAttribute('aria-busy', loading ? 'true' : 'false');
		if (loading) {
			this.setStatus((this.config.messages || {}).loading || localized('filteringPrices', 'Filtering prices…'));
		}
	};

	PriceRange.prototype.setLoading = function (loading) {
		this.setExternalLoading(loading);
		if (this.target) {
			this.target.classList.toggle('ilgs-target-loading', loading);
		}
	};

	PriceRange.prototype.restore = function () {
		if (!this.target || !this.initialHtml) {
			return false;
		}
		var template = document.createElement('template');
		template.innerHTML = this.initialHtml.trim();
		var replacement = template.content.firstElementChild;
		if (!replacement) {
			return false;
		}
		this.target.replaceWith(replacement);
		this.target = replacement;
		clearEmptyMessages(this.config);
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	PriceRange.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;
		if (!replacement || !this.target) {
			throw new Error(localized('invalidResponse', 'Invalid Loop Grid response.'));
		}
		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	PriceRange.prototype.apply = function (page) {
		var self = this;
		var filterStates = getActiveFilterStates(this.config);
		var priceState = getActivePriceState(this.config);
		var sortState = getActiveSortState(this.config);
		var search = findSearchInstance(this.config);
		clearEmptyMessages(this.config);
		if (search) {
			search.search(search.input.value, page || 1, true, { filterOwner: this });
			return;
		}

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}
		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || localized('missingProductGrid', 'Product Loop Grid was not found.'));
			return;
		}
		if (!priceState.active && !filterStates.length && !sortState.active) {
			if (this.controller) { this.controller.abort(); }
			this.requestId += 1;
			this.setLoading(false);
			this.restore();
			this.setStatus('');
			return;
		}

		var elementId = this.target.getAttribute('data-id');
		if (!elementId) {
			this.setStatus((this.config.messages || {}).missing || localized('missingProductGrid', 'Product Loop Grid was not found.'));
			return;
		}
		var cacheKey = [JSON.stringify(filterStates), priceState.min, priceState.max, sortState.value, page || 1].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			updateEmptyMessageOwner(this.config, this, isGridEmpty(this.target));
			this.setStatus((this.config.messages || {}).updated || localized('priceUpdated', 'Price results updated.'));
			return;
		}

		if (this.controller) { this.controller.abort(); }
		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = gridPayload(this.config, elementId, '', filterStates, page || 1);
		this.setLoading(true);
		this.setStatus((this.config.messages || {}).loading || localized('filteringPrices', 'Filtering prices…'));
		fetchGrid(payload, this.controller.signal)
			.then(function (data) {
				if (currentRequest !== self.requestId) { return; }
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				updateEmptyMessageOwner(self.config, self, isGridEmpty(self.target));
				self.setStatus((self.config.messages || {}).updated || localized('priceUpdated', 'Price results updated.'));
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) { return; }
				clearEmptyMessages(self.config);
				self.setStatus(error.message || (self.config.messages || {}).error || localized('priceFailed', 'Price filtering failed.'));
			})
			.finally(function () {
				if (currentRequest === self.requestId) { self.setLoading(false); }
			});
	};

	PriceRange.prototype.reset = function () {
		if (this.runDebouncedApply) { this.runDebouncedApply.cancel(); }
		if (this.controller) { this.controller.abort(); this.controller = null; }
		this.requestId += 1;
		this.setValues(this.boundMinimum(), this.boundMaximum(), false);
		this.updateUrl();
		this.setLoading(false);
		this.setStatus('');
		this.setEmpty(false);
	};

	PriceRange.prototype.onPagination = function (event) {
		if (findSearchInstance(this.config) || getActiveFilterStates(this.config).length || !this.getState().active || !this.target) {
			return;
		}
		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}
		event.preventDefault();
		this.apply(extractPage(link));
		this.target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
	};

	function Sort(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.trigger = root.querySelector('.ilgs-sort__trigger');
		this.value = root.querySelector('[data-ilgs-sort-value]');
		this.menu = root.querySelector('.ilgs-sort__menu');
		this.options = Array.prototype.slice.call(root.querySelectorAll('[data-ilgs-sort-option]'));
		this.label = root.querySelector('[data-ilgs-sort-label]');
		this.status = root.querySelector('.ilgs-sort__status');
		this.empty = root.querySelector('.ilgs-sort__empty');
		this.currentValue = 'default';
		this.opened = false;
		this.usesTopLayer = false;
		this.target = null;
		this.initialHtml = '';
		this.controller = null;
		this.requestId = 0;
		this.cache = new Map();
		this.init();
	}

	Sort.prototype.init = function () {
		var self = this;
		activeSorts.add(this);
		ensureGlobalListeners();
		this.updateResponsiveLabel();
		if (!this.trigger || !this.menu || !this.options.length) {
			return;
		}
		if (typeof this.menu.showPopover === 'function' && typeof this.menu.hidePopover === 'function') {
			this.menu.setAttribute('popover', 'manual');
			this.menu.classList.add('ilgs-sort__menu--top-layer');
			this.usesTopLayer = true;
		}
		this.trigger.addEventListener('click', function () {
			self.toggle();
		});
		this.trigger.addEventListener('keydown', function (event) {
			self.onTriggerKeydown(event);
		});
		this.menu.addEventListener('keydown', function (event) {
			self.onMenuKeydown(event);
		});
		this.options.forEach(function (option) {
			option.addEventListener('click', function () {
				self.choose(option.getAttribute('data-ilgs-sort-option') || 'default');
			});
		});
		document.addEventListener('pointerdown', function (event) {
			if (self.opened && !self.root.contains(event.target)) {
				self.close(false);
			}
		});
		this.setValue('default', false);
		var editorMode = isElementorEditMode();
		if (!editorMode) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
			if (this.target) {
				this.initialHtml = this.target.outerHTML;
			}
		}
		if (!editorMode && this.config.updateUrl && this.config.urlParam) {
			var initial = new URL(window.location.href).searchParams.get(this.config.urlParam) || 'default';
			if (this.isAllowed(initial) && initial !== 'default') {
				this.setValue(initial, false);
				syncEquivalentSorts(this);
				this.apply(1);
			}
		}
	};

	Sort.prototype.open = function (focusSelected) {
		if (this.opened || !this.menu) {
			return;
		}
		this.opened = true;
		this.root.classList.add('is-open');
		this.menu.hidden = false;
		if (this.usesTopLayer) {
			try {
				this.menu.showPopover();
			} catch (error) {
				this.usesTopLayer = false;
				this.menu.removeAttribute('popover');
				this.menu.classList.remove('ilgs-sort__menu--top-layer');
			}
		}
		this.trigger.setAttribute('aria-expanded', 'true');
		this.positionMenu();
		if (focusSelected) {
			var selected = this.options.find(function (option) { return option.classList.contains('is-selected'); }) || this.options[0];
			if (selected) { selected.focus(); }
		}
	};

	Sort.prototype.positionMenu = function () {
		if (!this.menu || this.menu.hidden || !this.trigger) {
			return;
		}
		this.root.classList.remove('is-open-up');
		this.menu.style.removeProperty('--ilgs-sort-menu-max-height');
		var rect = this.trigger.getBoundingClientRect();
		var viewportGap = 12;
		var offset = Math.max(0, parseFloat(window.getComputedStyle(this.root).getPropertyValue('--ilgs-sort-dropdown-offset')) || 0);
		var topLayer = this.usesTopLayer && this.menu.matches(':popover-open');
		var boundaryTop = viewportGap;
		var boundaryBottom = window.innerHeight - viewportGap;
		var ancestor = this.root.parentElement;

		/* Modern browsers render the menu in the top layer, so popup overflow no
		 * longer clips it. The clipping-ancestor calculation remains as a safe
		 * fallback for older browsers without the Popover API. */
		if (!topLayer) {
			while (ancestor && ancestor !== document.body && ancestor !== document.documentElement) {
				var ancestorStyle = window.getComputedStyle(ancestor);
				var overflowY = ancestorStyle.overflowY || ancestorStyle.overflow;
				if (/^(auto|scroll|hidden|clip)$/.test(overflowY)) {
					var ancestorRect = ancestor.getBoundingClientRect();
					boundaryTop = Math.max(boundaryTop, ancestorRect.top);
					boundaryBottom = Math.min(boundaryBottom, ancestorRect.bottom);
				}
				ancestor = ancestor.parentElement;
			}
		}

		var availableBelow = Math.max(0, boundaryBottom - rect.bottom - offset);
		var availableAbove = Math.max(0, rect.top - boundaryTop - offset);
		var naturalHeight = this.menu.scrollHeight;
		var openUp = naturalHeight > availableBelow && (naturalHeight <= availableAbove || availableAbove > availableBelow);
		var available = openUp ? availableAbove : availableBelow;
		this.root.classList.toggle('is-open-up', openUp);
		if (naturalHeight > available) {
			this.menu.style.setProperty('--ilgs-sort-menu-max-height', Math.max(0, Math.floor(available)) + 'px');
		}

		if (topLayer) {
			var width = Math.min(rect.width, Math.max(0, window.innerWidth - (viewportGap * 2)));
			var left = Math.max(viewportGap, Math.min(rect.left, window.innerWidth - viewportGap - width));
			this.menu.style.setProperty('--ilgs-sort-menu-left', left + 'px');
			this.menu.style.setProperty('--ilgs-sort-menu-width', width + 'px');
			this.menu.style.setProperty('--ilgs-sort-menu-top', (rect.bottom + offset) + 'px');
			this.menu.style.setProperty('--ilgs-sort-menu-bottom', (window.innerHeight - rect.top + offset) + 'px');
		}
	};

	Sort.prototype.close = function (returnFocus) {
		if (!this.opened || !this.menu) {
			return;
		}
		this.opened = false;
		this.root.classList.remove('is-open');
		this.root.classList.remove('is-open-up');
		if (this.usesTopLayer && this.menu.matches(':popover-open')) {
			this.menu.hidePopover();
		}
		this.menu.hidden = true;
		this.trigger.setAttribute('aria-expanded', 'false');
		if (returnFocus) {
			this.trigger.focus();
		}
	};

	Sort.prototype.toggle = function () {
		if (this.opened) {
			this.close(false);
		} else {
			this.open(false);
		}
	};

	Sort.prototype.choose = function (value) {
		this.setValue(value, false);
		this.close(true);
		if (isElementorEditMode()) {
			return;
		}
		syncEquivalentSorts(this);
		this.updateUrl();
		this.apply(1);
	};

	Sort.prototype.focusRelativeOption = function (direction) {
		var current = this.options.indexOf(document.activeElement);
		if (current < 0) {
			current = this.options.findIndex(function (option) { return option.classList.contains('is-selected'); });
		}
		var next = Math.max(0, Math.min(this.options.length - 1, current + direction));
		if (this.options[next]) { this.options[next].focus(); }
	};

	Sort.prototype.onTriggerKeydown = function (event) {
		if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
			event.preventDefault();
			this.open(true);
		} else if (event.key === 'Escape') {
			this.close(false);
		}
	};

	Sort.prototype.onMenuKeydown = function (event) {
		if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
			event.preventDefault();
			this.focusRelativeOption(event.key === 'ArrowDown' ? 1 : -1);
		} else if (event.key === 'Home' || event.key === 'End') {
			event.preventDefault();
			var option = event.key === 'Home' ? this.options[0] : this.options[this.options.length - 1];
			if (option) { option.focus(); }
		} else if (event.key === 'Escape') {
			event.preventDefault();
			this.close(true);
		} else if (event.key === 'Tab') {
			this.close(false);
		}
	};

	Sort.prototype.isAllowed = function (value) {
		return Array.isArray(this.config.values) && this.config.values.indexOf(String(value)) !== -1;
	};

	Sort.prototype.getValue = function () {
		var value = String(this.currentValue || 'default');
		return this.isAllowed(value) ? value : 'default';
	};

	Sort.prototype.setValue = function (value, apply) {
		value = this.isAllowed(value) ? String(value) : 'default';
		this.currentValue = value;
		var selectedOption = null;
		this.options.forEach(function (option) {
			var selected = String(option.getAttribute('data-ilgs-sort-option') || '') === value;
			option.classList.toggle('is-selected', selected);
			option.setAttribute('aria-selected', selected ? 'true' : 'false');
			if (selected) { selectedOption = option; }
		});
		if (this.value && selectedOption) {
			var text = selectedOption.querySelector('.ilgs-sort__option-text');
			this.value.textContent = text ? text.textContent : selectedOption.textContent;
		}
		if (apply) {
			this.updateUrl();
			this.apply(1);
		}
	};

	Sort.prototype.updateResponsiveLabel = function () {
		if (!this.label) {
			return;
		}
		var labels = this.config.labels || {};
		var desktop = String(labels.desktop || this.label.textContent || localized('sortBy', 'Sort by'));
		var tablet = String(labels.tablet || desktop);
		var mobile = String(labels.mobile || tablet);
		var device = window.innerWidth <= 767 ? 'mobile' : (window.innerWidth <= 1024 ? 'tablet' : 'desktop');
		var responsiveLabel = device === 'mobile' ? mobile : (device === 'tablet' ? tablet : desktop);
		this.label.textContent = responsiveLabel;
		if (this.trigger) {
			this.trigger.setAttribute('aria-label', responsiveLabel);
		}
		if (this.empty) {
			var empty = this.config.emptyMessages || {};
			var emptyDesktop = String(empty.desktop || this.empty.textContent || localized('nothingFound', 'Nothing found.'));
			var emptyTablet = String(empty.tablet || emptyDesktop);
			var emptyMobile = String(empty.mobile || emptyTablet);
			this.empty.textContent = device === 'mobile' ? emptyMobile : (device === 'tablet' ? emptyTablet : emptyDesktop);
		}
		if (this.opened) {
			this.positionMenu();
		}
	};

	Sort.prototype.setStatus = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	Sort.prototype.setEmpty = function (show) {
		if (this.empty) {
			this.empty.hidden = !show;
		}
	};

	Sort.prototype.setExternalLoading = function (loading) {
		this.root.classList.toggle('is-loading', loading);
		if (this.trigger) {
			this.trigger.setAttribute('aria-busy', loading ? 'true' : 'false');
		}
		if (loading) {
			this.setStatus((this.config.messages || {}).loading || localized('sorting', 'Sorting…'));
		}
	};

	Sort.prototype.setLoading = function (loading) {
		this.setExternalLoading(loading);
		if (this.target) {
			this.target.classList.toggle('ilgs-target-loading', loading);
		}
	};

	Sort.prototype.updateUrl = function () {
		if (!this.config.updateUrl || !window.history || !window.history.replaceState) {
			return;
		}
		var url = new URL(window.location.href);
		var value = this.getValue();
		if (value !== 'default') {
			url.searchParams.set(this.config.urlParam || 'loop_sort', value);
		} else {
			url.searchParams.delete(this.config.urlParam || 'loop_sort');
		}
		window.history.replaceState({}, '', url.toString());
	};

	Sort.prototype.restore = function () {
		if (!this.target || !this.initialHtml) {
			return false;
		}
		var template = document.createElement('template');
		template.innerHTML = this.initialHtml.trim();
		var replacement = template.content.firstElementChild;
		if (!replacement) {
			return false;
		}
		this.target.replaceWith(replacement);
		this.target = replacement;
		clearEmptyMessages(this.config);
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	Sort.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;
		if (!replacement || !this.target) {
			throw new Error(localized('invalidResponse', 'Invalid Loop Grid response.'));
		}
		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	Sort.prototype.apply = function (page) {
		var self = this;
		var filterStates = getActiveFilterStates(this.config);
		var priceState = getActivePriceState(this.config);
		var sortState = getActiveSortState(this.config);
		var search = findSearchInstance(this.config);
		clearEmptyMessages(this.config);
		if (search) {
			search.search(search.input.value, page || 1, true, { filterOwner: this });
			return;
		}
		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}
		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}
		if (!sortState.active && !filterStates.length && !priceState.active) {
			if (this.controller) { this.controller.abort(); }
			this.requestId += 1;
			this.setLoading(false);
			this.restore();
			this.setStatus('');
			return;
		}
		var elementId = this.target.getAttribute('data-id');
		if (!elementId) {
			this.setStatus((this.config.messages || {}).missing || localized('missingGrid', 'Loop Grid was not found.'));
			return;
		}
		var cacheKey = [JSON.stringify(filterStates), priceState.min, priceState.max, sortState.value, page || 1].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			updateEmptyMessageOwner(this.config, this, isGridEmpty(this.target));
			this.setStatus((this.config.messages || {}).updated || localized('sortUpdated', 'Sort order updated.'));
			return;
		}
		if (this.controller) { this.controller.abort(); }
		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = gridPayload(this.config, elementId, '', filterStates, page || 1);
		this.setLoading(true);
		this.setStatus((this.config.messages || {}).loading || localized('sorting', 'Sorting…'));
		fetchGrid(payload, this.controller.signal)
			.then(function (data) {
				if (currentRequest !== self.requestId) { return; }
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				updateEmptyMessageOwner(self.config, self, isGridEmpty(self.target));
				self.setStatus((self.config.messages || {}).updated || localized('sortUpdated', 'Sort order updated.'));
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) { return; }
				clearEmptyMessages(self.config);
				self.setStatus(error.message || (self.config.messages || {}).error || localized('sortFailed', 'Sorting failed.'));
			})
			.finally(function () {
				if (currentRequest === self.requestId) { self.setLoading(false); }
			});
	};

	Sort.prototype.reset = function () {
		if (this.controller) { this.controller.abort(); this.controller = null; }
		this.requestId += 1;
		this.setValue('default', false);
		this.updateUrl();
		this.setLoading(false);
		this.setStatus('');
		this.setEmpty(false);
	};

	Sort.prototype.onPagination = function (event) {
		if (findSearchInstance(this.config) || getActiveFilterStates(this.config).length || getActivePriceState(this.config).active || !getActiveSortState(this.config).active || !this.target) {
			return;
		}
		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}
		event.preventDefault();
		this.apply(extractPage(link));
		this.target.scrollIntoView({ behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'start' });
	};

	function clearFilterSelection(filter) {
		if (filter.controller) {
			filter.controller.abort();
			filter.controller = null;
		}
		filter.requestId += 1;
		filter.items.querySelectorAll('.ilgs-filter__button').forEach(function (button) {
			var active = '' === String(button.getAttribute('data-ilgs-term') || '');
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
		filter.updateUrl('');
		filter.setLoading(false);
		filter.setStatus('');
		filter.setEmpty(false);
	}

	function clearAllForTarget(config, owner) {
		pruneInstances();
		var searches = [];
		var filters = [];
		var priceRanges = [];
		var sorts = [];

		activeInstances.forEach(function (search) {
			if (search.root && search.root.isConnected && targetKey(search.config) === targetKey(config)) {
				searches.push(search);
			}
		});
		activeFilters.forEach(function (filter) {
			if (filter.root && filter.root.isConnected && targetKey(filter.config) === targetKey(config)) {
				filters.push(filter);
			}
		});
		activePriceRanges.forEach(function (priceRange) {
			if (priceRange.root && priceRange.root.isConnected && targetKey(priceRange.config) === targetKey(config)) {
				priceRanges.push(priceRange);
			}
		});
		activeSorts.forEach(function (sort) {
			if (sort.root && sort.root.isConnected && targetKey(sort.config) === targetKey(config)) {
				sorts.push(sort);
			}
		});

		filters.forEach(clearFilterSelection);
		priceRanges.forEach(function (priceRange) { priceRange.reset(); });
		sorts.forEach(function (sort) { sort.reset(); });
		searches.forEach(function (search) {
			search.cancelPending();
			search.input.value = '';
			search.query = '';
			search.updateUrl('');
			search.setEmpty(false);
			search.setStatus('');
			search.setSearchComplete(false);
		});

		var restored = false;
		searches.some(function (search) {
			restored = search.restore();
			return restored;
		});
		if (!restored) {
			filters.some(function (filter) {
				restored = filter.restore();
				return restored;
			});
		}
		if (!restored && owner && typeof owner.restore === 'function') {
			restored = owner.restore();
		}
		if (!restored) {
			sorts.some(function (sort) {
				restored = sort.restore();
				return restored;
			});
		}

		var target = findTarget(config.targetSelector || '#instant-loop-grid');
		searches.forEach(function (search) { search.target = target; });
		filters.forEach(function (filter) { filter.target = target; });
		priceRanges.forEach(function (priceRange) { priceRange.target = target; });
		sorts.forEach(function (sort) { sort.target = target; });
		activeClearButtons.forEach(function (clearButton) {
			if (targetKey(clearButton.config) === targetKey(config)) {
				clearButton.target = target;
				clearButton.setStatus(localized('filtersCleared', 'All filters cleared.'));
			}
		});

		document.dispatchEvent(new CustomEvent('ilgs:filters-cleared', {
			detail: { targetSelector: targetKey(config), restored: restored }
		}));
	}

	function ClearFilters(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.button = root.querySelector('.ilgs-clear__button');
		this.text = root.querySelector('[data-ilgs-clear-text]');
		this.status = root.querySelector('.ilgs-clear__status');
		this.target = null;
		this.initialHtml = '';
		this.init();
	}

	ClearFilters.prototype.init = function () {
		var self = this;
		activeClearButtons.add(this);
		ensureGlobalListeners();
		this.updateResponsiveText();
		if (!this.button || isElementorEditMode()) {
			return;
		}

		this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		if (this.target) {
			this.initialHtml = this.target.outerHTML;
		}
		this.button.addEventListener('click', function () {
			clearAllForTarget(self.config, self);
		});
	};

	ClearFilters.prototype.restore = function () {
		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}
		if (!this.target || !this.initialHtml) {
			return false;
		}

		var template = document.createElement('template');
		template.innerHTML = this.initialHtml.trim();
		var replacement = template.content.firstElementChild;
		if (!replacement) {
			return false;
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	ClearFilters.prototype.setStatus = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	ClearFilters.prototype.updateResponsiveText = function () {
		if (!this.text) {
			return;
		}
		var labels = this.config.labels || {};
		var desktop = String(labels.desktop || this.text.textContent || localized('clearFilters', 'Clear filters'));
		var tablet = String(labels.tablet || desktop);
		var mobile = String(labels.mobile || tablet);
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config &&
			window.elementorFrontend.config.responsive && window.elementorFrontend.config.responsive.activeBreakpoints;
		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) {
				mobileBreakpoint = Number(responsive.mobile.value);
			}
			if (responsive.tablet && Number(responsive.tablet.value)) {
				tabletBreakpoint = Number(responsive.tablet.value);
			}
		}
		this.text.textContent = window.innerWidth <= mobileBreakpoint ? mobile :
			(window.innerWidth <= tabletBreakpoint ? tablet : desktop);
	};

	function Counter(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.value = root.querySelector('.ilgs-counter__value');
		this.target = null;
		this.observer = null;
		this.observerParent = null;
		this.stats = { shown: 0, total: 0, page: 1, perPage: 0 };
		this.init();
	}

	Counter.prototype.init = function () {
		activeCounters.add(this);
		ensureGlobalListeners();

		if (isElementorEditMode()) {
			this.stats = { shown: 6, total: 12, page: 1, perPage: 6 };
			this.render();
			return;
		}

		this.update();
	};

	Counter.prototype.disconnect = function () {
		if (this.observer) {
			this.observer.disconnect();
		}
		this.observer = null;
		this.observerParent = null;
	};

	Counter.prototype.observeTarget = function () {
		var self = this;
		var parent = this.target ? this.target.parentNode : null;
		if (!parent || parent === this.observerParent) {
			return;
		}

		this.disconnect();
		this.observerParent = parent;
		this.observer = new MutationObserver(debounce(function () {
			self.update();
		}, 40));
		this.observer.observe(parent, { childList: true, subtree: true });
	};

	Counter.prototype.readStats = function () {
		if (!this.target) {
			return { shown: 0, total: 0, page: 1, perPage: 0 };
		}

		var visible = this.target.querySelectorAll('.e-loop-item').length;
		var marker = this.target.querySelector('[data-ilgs-grid-stats]');
		if (marker) {
			var total = Math.max(0, Number(marker.getAttribute('data-total')) || 0);
			var markerShown = Math.max(0, Number(marker.getAttribute('data-shown')) || 0);
			var loadMoreAnchor = this.target.querySelector('.e-load-more-anchor[data-page]');
			return {
				shown: total ? Math.min(total, Math.max(markerShown, visible)) : Math.max(markerShown, visible),
				total: total,
				page: Math.max(1, Number(marker.getAttribute('data-page')) || 1, loadMoreAnchor ? Number(loadMoreAnchor.getAttribute('data-page')) || 1 : 1),
				perPage: Math.max(0, Number(marker.getAttribute('data-per-page')) || 0)
			};
		}

		return { shown: visible, total: visible, page: 1, perPage: visible };
	};

	Counter.prototype.getTemplate = function () {
		var templates = this.config.templates || {};
		var desktop = String(templates.desktop || localized('counterTemplate', 'Showing {shown} of {total}'));
		var tablet = String(templates.tablet || desktop);
		var mobile = String(templates.mobile || tablet);
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config &&
			window.elementorFrontend.config.responsive &&
			window.elementorFrontend.config.responsive.activeBreakpoints;

		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) {
				mobileBreakpoint = Number(responsive.mobile.value);
			}
			if (responsive.tablet && Number(responsive.tablet.value)) {
				tabletBreakpoint = Number(responsive.tablet.value);
			}
		}

		return window.innerWidth <= mobileBreakpoint ? mobile :
			(window.innerWidth <= tabletBreakpoint ? tablet : desktop);
	};

	Counter.prototype.render = function () {
		if (!this.value) {
			return;
		}

		var text = this.getTemplate()
			.split('{shown}').join(String(this.stats.shown))
			.split('{total}').join(String(this.stats.total));
		if (this.value.textContent !== text) {
			this.value.textContent = text;
		}
	};

	Counter.prototype.update = function () {
		this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		this.observeTarget();
		this.stats = this.readStats();
		this.render();
	};

	Counter.prototype.updateResponsiveTemplate = function () {
		this.render();
	};

	Counter.prototype.onPagination = function (event) {
		if (!this.target) {
			return;
		}

		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}

		var page = extractPage(link);
		if (this.stats.total && this.stats.perPage) {
			this.stats.page = page;
			this.stats.shown = Math.min(this.stats.total, page * this.stats.perPage);
			this.render();
		}
	};

	function animateEditorPopupRoot(root, options) {
		if (!root || !root.classList.contains('is-editor-open')) {
			return;
		}
		var overlay = root.querySelector('.ilgs-popup__overlay');
		if (!overlay) {
			return;
		}

		if (root._ilgsEditorAnimationFrame) {
			window.cancelAnimationFrame(root._ilgsEditorAnimationFrame);
		}
		var durationSeconds = options && Number.parseFloat(options.durationSeconds);
		if (Number.isFinite(durationSeconds)) {
			durationSeconds = Math.min(5, Math.max(0, durationSeconds));
			root.style.setProperty('--ilgs-popup-animation-duration', durationSeconds + 's');
			if (root._ilgsEditorDurationTimer) {
				window.clearTimeout(root._ilgsEditorDurationTimer);
			}
			root._ilgsEditorDurationTimer = window.setTimeout(function () {
				root._ilgsEditorDurationTimer = null;
				root.style.removeProperty('--ilgs-popup-animation-duration');
			}, (durationSeconds * 1000) + 250);
		}
		overlay.hidden = false;
		root.classList.add('is-animation-reset');
		root.classList.remove('is-editor-animated', 'is-open', 'is-closing');
		root.classList.add('is-opening');
		void overlay.offsetWidth;
		root._ilgsEditorAnimationFrame = window.requestAnimationFrame(function () {
			root.classList.remove('is-animation-reset');
			void overlay.offsetWidth;
			root._ilgsEditorAnimationFrame = window.requestAnimationFrame(function () {
				root._ilgsEditorAnimationFrame = null;
				root.classList.remove('is-opening');
				root.classList.add('is-editor-animated');
			});
		});
	}

	window.ILGS_REPLAY_POPUP_PREVIEW = function (options) {
		document.querySelectorAll('.ilgs-popup.is-editor-preview.is-editor-open').forEach(function (root) {
			animateEditorPopupRoot(root, options || {});
		});
	};

	function Popup(root) {
		this.root = root;
		this.config = parseConfig(root);
		this.wrapper = root.closest('.elementor-widget-instant-loop-grid-popup') || root.closest('.elementor-element');
		this.stickyParent = this.wrapper ? this.wrapper.parentElement : null;
		this.stickySpacer = null;
		this.stickyState = 'idle';
		this.stickyOriginalStyle = null;
		this.legacyStickyEnabled = false;
		this.trigger = root.querySelector('.ilgs-popup__trigger');
		this.triggerText = root.querySelector('[data-ilgs-popup-trigger-text]');
		this.overlay = root.querySelector('.ilgs-popup__overlay');
		this.panel = root.querySelector('.ilgs-popup__panel');
		this.closeButton = root.querySelector('.ilgs-popup__close');
		this.isEditor = isElementorEditMode() || root.classList.contains('is-editor-preview');
		this.opened = false;
		this.closing = false;
		this.openFrame = null;
		this.closeTimer = null;
		this.restoreFocusAfterClose = true;
		this.boundTrigger = this.open.bind(this);
		this.boundClose = this.close.bind(this);
		this.boundBackdrop = this.onBackdrop.bind(this);
		this.boundKeydown = this.onKeydown.bind(this);
		this.boundPrefetch = function () {
			this.root.dispatchEvent(new CustomEvent('ilgs:prefetch-popup-filters', { bubbles: true }));
		}.bind(this);

		if (!this.trigger || !this.overlay || !this.panel) {
			return;
		}

		if (this.isEditor) {
			var editorOpen = root.classList.contains('is-editor-open') && window.ILGS_EDITOR_POPUP_PREVIEW_ALLOWED === true;
			root.classList.toggle('is-editor-open', editorOpen);
			this.overlay.hidden = !editorOpen;
			if (editorOpen) {
				animateEditorPopupRoot(root);
			}
			this.updateResponsiveText();
			activePopups.add(this);
			ensureGlobalListeners();
			return;
		}

		this.trigger.addEventListener('click', this.boundTrigger);
		this.trigger.addEventListener('pointerenter', this.boundPrefetch, { passive: true });
		this.trigger.addEventListener('focus', this.boundPrefetch);
		if (this.closeButton) {
			this.closeButton.addEventListener('click', this.boundClose);
		}
		this.overlay.addEventListener('click', this.boundBackdrop);
		this.overlay.addEventListener('keydown', this.boundKeydown);
		this.updateResponsiveText();
		activePopups.add(this);
		ensureGlobalListeners();
		this.updateSticky(true);
	}

	Popup.prototype.getStickyConfig = function () {
		if (!this.wrapper || this.isEditor) {
			return { enabled: false, edge: 'top', offset: 0 };
		}

		var style = window.getComputedStyle(this.wrapper);
		if ('idle' === this.stickyState) {
			this.legacyStickyEnabled = 'sticky' === style.position;
		}
		var enabled = Number.parseFloat(style.getPropertyValue('--ilgs-popup-sticky-enabled')) >= 1 || this.legacyStickyEnabled;
		var edge = String(style.getPropertyValue('--ilgs-popup-sticky-edge') || 'top').trim();
		var offsetValue = String(style.getPropertyValue('--ilgs-popup-offset-y') || '0px').trim();
		var numeric = Number.parseFloat(offsetValue) || 0;
		var offset = numeric;

		if (/vh$/i.test(offsetValue)) {
			offset = window.innerHeight * numeric / 100;
		} else if (/vw$/i.test(offsetValue)) {
			offset = window.innerWidth * numeric / 100;
		} else if (/%$/i.test(offsetValue) && this.stickyParent) {
			offset = this.stickyParent.clientHeight * numeric / 100;
		}

		return {
			enabled: enabled,
			edge: 'bottom' === edge ? 'bottom' : 'top',
			offset: Math.max(0, offset)
		};
	};

	Popup.prototype.getAdminBarHeight = function () {
		var adminBar = document.getElementById('wpadminbar');
		if (!adminBar || 'none' === window.getComputedStyle(adminBar).display) {
			return 0;
		}

		return Math.max(0, adminBar.getBoundingClientRect().height || 0);
	};

	Popup.prototype.captureStickyStyle = function () {
		if (!this.wrapper || this.stickyOriginalStyle) {
			return;
		}

		var properties = [ 'position', 'top', 'bottom', 'left', 'right', 'width', 'margin', 'z-index' ];
		this.stickyOriginalStyle = {};
		properties.forEach(function (property) {
			this.stickyOriginalStyle[property] = {
				value: this.wrapper.style.getPropertyValue(property),
				priority: this.wrapper.style.getPropertyPriority(property)
			};
		}, this);
	};

	Popup.prototype.restoreStickyStyle = function () {
		if (!this.wrapper || !this.stickyOriginalStyle) {
			return;
		}

		Object.keys(this.stickyOriginalStyle).forEach(function (property) {
			var original = this.stickyOriginalStyle[property];
			if (original.value) {
				this.wrapper.style.setProperty(property, original.value, original.priority);
			} else {
				this.wrapper.style.removeProperty(property);
			}
		}, this);
	};

	Popup.prototype.ensureStickySpacer = function () {
		if (!this.wrapper || !this.wrapper.parentNode) {
			return null;
		}

		if (!this.stickySpacer) {
			this.stickySpacer = document.createElement('div');
			this.stickySpacer.className = 'ilgs-popup-sticky__spacer';
			this.stickySpacer.setAttribute('aria-hidden', 'true');
			this.wrapper.parentNode.insertBefore(this.stickySpacer, this.wrapper);
		}

		return this.stickySpacer;
	};

	Popup.prototype.activateSticky = function (rect) {
		var spacer = this.ensureStickySpacer();
		if (!spacer || !this.wrapper) {
			return false;
		}

		if ('active' !== this.stickyState) {
			var style = window.getComputedStyle(this.wrapper);
			this.captureStickyStyle();
			spacer.style.display = 'block';
			spacer.style.width = rect.width + 'px';
			spacer.style.height = rect.height + 'px';
			spacer.style.margin = style.margin;
			spacer.style.flex = '0 0 auto';
			spacer.style.alignSelf = style.alignSelf;
			spacer.style.order = style.order;
			this.wrapper.classList.add('is-ilgs-sticky');
			this.wrapper.style.setProperty('position', 'fixed', 'important');
			this.wrapper.style.setProperty('right', 'auto', 'important');
			this.wrapper.style.setProperty('margin', '0', 'important');
			this.stickyState = 'active';
		}

		return true;
	};

	Popup.prototype.deactivateSticky = function () {
		if ('idle' === this.stickyState) {
			if (this.stickySpacer) {
				this.stickySpacer.style.display = 'none';
			}
			return;
		}

		this.restoreStickyStyle();
		this.wrapper.classList.remove('is-ilgs-sticky');
		if (this.stickySpacer) {
			this.stickySpacer.style.display = 'none';
		}
		this.stickyState = 'idle';
	};

	Popup.prototype.updateSticky = function (force) {
		if (!this.wrapper || !this.stickyParent || this.isEditor) {
			return;
		}

		if (force && 'active' === this.stickyState) {
			this.deactivateSticky();
		}

		var config = this.getStickyConfig();
		if (!config.enabled) {
			this.deactivateSticky();
			return;
		}

		var anchor = 'active' === this.stickyState && this.stickySpacer ? this.stickySpacer : this.wrapper;
		var anchorRect = anchor.getBoundingClientRect();
		var parentRect = this.stickyParent.getBoundingClientRect();
		var naturalTop = anchorRect.top + window.scrollY;
		var height = 'active' === this.stickyState ? this.wrapper.getBoundingClientRect().height : anchorRect.height;
		var adminBarHeight = this.getAdminBarHeight();
		var startLine = config.offset + adminBarHeight;
		var shouldStick = window.scrollY + startLine >= naturalTop;

		if (!shouldStick) {
			this.deactivateSticky();
			return;
		}

		if (!this.activateSticky(anchorRect)) {
			return;
		}

		var spacerRect = this.stickySpacer.getBoundingClientRect();
		var zIndex = String(window.getComputedStyle(this.wrapper).getPropertyValue('--ilgs-popup-z') || '9999').trim();
		this.wrapper.style.setProperty('left', spacerRect.left + 'px', 'important');
		this.wrapper.style.setProperty('width', spacerRect.width + 'px', 'important');
		this.wrapper.style.setProperty('z-index', zIndex, 'important');

		if ('bottom' === config.edge) {
			var desiredBottom = config.offset;
			var maximumBottom = window.innerHeight - parentRect.top - height;
			this.wrapper.style.setProperty('top', 'auto', 'important');
			this.wrapper.style.setProperty('bottom', Math.max(desiredBottom, maximumBottom) + 'px', 'important');
		} else {
			var desiredTop = startLine;
			var maximumTop = parentRect.bottom - height;
			this.wrapper.style.setProperty('bottom', 'auto', 'important');
			this.wrapper.style.setProperty('top', Math.min(desiredTop, maximumTop) + 'px', 'important');
		}
	};

	Popup.prototype.getResponsiveValue = function (values, fallback) {
		values = values || {};
		var desktop = String(values.desktop || fallback || '');
		var tablet = String(values.tablet || desktop);
		var mobile = String(values.mobile || tablet);
		var mobileBreakpoint = 767;
		var tabletBreakpoint = 1024;
		var responsive = window.elementorFrontend && window.elementorFrontend.config &&
			window.elementorFrontend.config.responsive &&
			window.elementorFrontend.config.responsive.activeBreakpoints;

		if (responsive) {
			if (responsive.mobile && Number(responsive.mobile.value)) {
				mobileBreakpoint = Number(responsive.mobile.value);
			}
			if (responsive.tablet && Number(responsive.tablet.value)) {
				tabletBreakpoint = Number(responsive.tablet.value);
			}
		}

		return window.innerWidth <= mobileBreakpoint ? mobile :
			(window.innerWidth <= tabletBreakpoint ? tablet : desktop);
	};

	Popup.prototype.updateResponsiveText = function () {
		if (this.triggerText) {
			this.triggerText.textContent = this.getResponsiveValue(this.config.triggerTexts, localized('filters', 'Filters'));
		}
	};

	Popup.prototype.getFocusable = function () {
		if (!this.panel) {
			return [];
		}
		return Array.prototype.slice.call(this.panel.querySelectorAll(
			'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
		)).filter(function (element) {
			return !element.hidden && element.offsetParent !== null;
		});
	};

	Popup.prototype.getAnimationDuration = function () {
		if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
			return 0;
		}

		function milliseconds(value) {
			value = String(value || '').trim();
			if (!value) {
				return 0;
			}
			return value.slice(-2) === 'ms' ? (Number.parseFloat(value) || 0) : (Number.parseFloat(value) || 0) * 1000;
		}

		return [ this.overlay, this.panel ].reduce(function (maximum, element) {
			if (!element) {
				return maximum;
			}
			var style = window.getComputedStyle(element);
			var durations = String(style.transitionDuration || '0s').split(',');
			var delays = String(style.transitionDelay || '0s').split(',');
			var count = Math.max(durations.length, delays.length);
			for (var index = 0; index < count; index += 1) {
				var duration = milliseconds(durations[index % durations.length]);
				var delay = milliseconds(delays[index % delays.length]);
				maximum = Math.max(maximum, duration + delay);
			}
			return maximum;
		}, 0);
	};

	Popup.prototype.finishClose = function () {
		if (this.closeTimer) {
			window.clearTimeout(this.closeTimer);
			this.closeTimer = null;
		}
		if (!this.overlay) {
			return;
		}

		this.opened = false;
		this.closing = false;
		this.root.classList.remove('is-opening', 'is-open', 'is-closing');
		this.overlay.hidden = true;
		openPopups = openPopups.filter(function (popup) { return popup !== this; }.bind(this));
		this.syncScrollLock();
		if (this.restoreFocusAfterClose && this.trigger && this.trigger.isConnected) {
			this.trigger.focus({ preventScroll: true });
		}
	};

	Popup.prototype.syncScrollLock = function () {
		var shouldLock = openPopups.some(function (popup) {
			return popup.opened && popup.config.hasOverlay !== false && popup.config.lockScroll !== false;
		});
		setPageScrollLocked(shouldLock);
	};

	Popup.prototype.open = function (event) {
		if (event) {
			event.preventDefault();
		}
		if (this.opened || this.isEditor || !this.overlay) {
			return;
		}

		this.opened = true;
		this.closing = false;
		this.restoreFocusAfterClose = true;
		if (this.closeTimer) {
			window.clearTimeout(this.closeTimer);
			this.closeTimer = null;
		}
		if (this.openFrame) {
			window.cancelAnimationFrame(this.openFrame);
			this.openFrame = null;
		}
		this.root.classList.remove('is-opening', 'is-open', 'is-closing');
		this.overlay.hidden = false;
		this.root.classList.add('is-opening');
		this.trigger.setAttribute('aria-expanded', 'true');
		openPopups.push(this);
		this.syncScrollLock();
		this.boundPrefetch();

		this.openFrame = window.requestAnimationFrame(function () {
			this.openFrame = null;
			this.root.classList.remove('is-opening');
			this.root.classList.add('is-open');
			var focusable = this.getFocusable();
			(focusable[0] || this.panel).focus({ preventScroll: true });
		}.bind(this));
	};

	Popup.prototype.close = function (event, restoreFocus) {
		if (event) {
			event.preventDefault();
		}
		if (!this.opened || this.closing || this.isEditor || !this.overlay) {
			return;
		}

		this.closing = true;
		activeSorts.forEach(function (sort) {
			if (sort.opened && this.panel.contains(sort.root)) {
				sort.close(false);
			}
		}, this);
		this.restoreFocusAfterClose = restoreFocus !== false;
		this.root.classList.remove('is-open');
		this.root.classList.add('is-closing');
		this.trigger.setAttribute('aria-expanded', 'false');
		var duration = this.getAnimationDuration();
		if (duration <= 0) {
			this.finishClose();
		} else {
			this.closeTimer = window.setTimeout(this.finishClose.bind(this), duration + 34);
		}
	};

	Popup.prototype.onBackdrop = function (event) {
		if (event.target === this.overlay && this.config.closeOnBackdrop !== false) {
			this.close(event);
		}
	};

	Popup.prototype.onKeydown = function (event) {
		if (this.closing) {
			return;
		}

		if ('Escape' === event.key && this.config.closeOnEscape !== false) {
			this.close(event);
			return;
		}

		if ('Tab' !== event.key || !this.opened || this.config.hasOverlay === false) {
			return;
		}

		var focusable = this.getFocusable();
		if (!focusable.length) {
			event.preventDefault();
			this.panel.focus();
			return;
		}
		var first = focusable[0];
		var last = focusable[focusable.length - 1];
		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	};

	Popup.prototype.destroy = function () {
		if (this.openFrame) {
			window.cancelAnimationFrame(this.openFrame);
			this.openFrame = null;
		}
		if (this.closeTimer) {
			window.clearTimeout(this.closeTimer);
			this.closeTimer = null;
		}
		this.deactivateSticky();
		if (this.stickySpacer && this.stickySpacer.parentNode) {
			this.stickySpacer.parentNode.removeChild(this.stickySpacer);
		}
		this.stickySpacer = null;
		if (this.trigger) {
			this.trigger.removeEventListener('click', this.boundTrigger);
			this.trigger.removeEventListener('pointerenter', this.boundPrefetch);
			this.trigger.removeEventListener('focus', this.boundPrefetch);
		}
		if (this.closeButton) {
			this.closeButton.removeEventListener('click', this.boundClose);
		}
		if (this.overlay) {
			this.overlay.removeEventListener('click', this.boundBackdrop);
			this.overlay.removeEventListener('keydown', this.boundKeydown);
		}
		if (this.opened || this.closing) {
			this.opened = false;
			this.closing = false;
			openPopups = openPopups.filter(function (popup) { return popup !== this; }.bind(this));
			this.syncScrollLock();
		}
	};

	function boot(scope) {
		pruneInstances();
		(scope || document).querySelectorAll('[data-ilgs-search]').forEach(function (root) {
			if (!instances.has(root)) {
				instances.set(root, new Search(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-filter]').forEach(function (root) {
			if (!filterWidgets.has(root)) {
				filterWidgets.set(root, new Filter(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-counter]').forEach(function (root) {
			if (!counterWidgets.has(root)) {
				counterWidgets.set(root, new Counter(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-clear]').forEach(function (root) {
			if (!clearWidgets.has(root)) {
				clearWidgets.set(root, new ClearFilters(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-price]').forEach(function (root) {
			if (!priceWidgets.has(root)) {
				priceWidgets.set(root, new PriceRange(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-sort]').forEach(function (root) {
			if (!sortWidgets.has(root)) {
				sortWidgets.set(root, new Sort(root));
			}
		});
		(scope || document).querySelectorAll('[data-ilgs-popup]').forEach(function (root) {
			if (!popupWidgets.has(root)) {
				popupWidgets.set(root, new Popup(root));
			}
		});
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { boot(document); });
	} else {
		boot(document);
	}

	window.addEventListener('elementor/frontend/init', function () {
		if (!window.elementorFrontend || !window.jQuery) {
			return;
		}
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-search.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-filter.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-counter.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-clear.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-price.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-sort.default', function ($scope) {
			boot($scope[0]);
		});
		window.elementorFrontend.hooks.addAction('frontend/element_ready/instant-loop-grid-popup.default', function ($scope) {
			boot($scope[0]);
		});
	});

	window.ILGS = {
		boot: boot,
		clearAll: clearAllForTarget,
		extractPage: extractPage,
		findTarget: findTarget,
		getActiveFilterStates: getActiveFilterStates,
		getActivePriceState: getActivePriceState,
		getActiveSortState: getActiveSortState
	};
})();

