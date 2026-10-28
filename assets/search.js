(function () {
	'use strict';

	var GLOBAL = window.ILGS_GLOBAL || {};
	var instances = new WeakMap();
	var filterWidgets = new WeakMap();
	var counterWidgets = new WeakMap();
	var activeInstances = new Set();
	var activeFilters = new Set();
	var activeCounters = new Set();
	var globalListenersAttached = false;

	function parseConfig(root) {
		try {
			return JSON.parse(root.getAttribute('data-ilgs-config') || '{}');
		} catch (error) {
			return {};
		}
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
	}, 80);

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
	}

	function ensureGlobalListeners() {
		if (globalListenersAttached) {
			return;
		}

		window.addEventListener('resize', updateResponsiveInstances);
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
		activeInstances.forEach(function (instance) {
			if (!match && instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				match = instance;
			}
		});
		return match;
	}

	function forEachMatchingFilter(config, callback) {
		activeFilters.forEach(function (instance) {
			if (instance.root && instance.root.isConnected && targetKey(instance.config) === targetKey(config)) {
				callback(instance);
			}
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
		forEachMatchingFilter(config, function (filter) {
			var state = filter.getState();
			if (state.taxonomy && state.terms) {
				states.push({
					taxonomy: state.taxonomy,
					terms: String(state.terms).split(',').filter(Boolean),
					includeChildren: state.includeChildren
				});
			}
		});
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
			var emptyDesktop = String(emptyMessages.desktop || this.empty.textContent || 'Nothing found.');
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
		if (!this.target) {
			return false;
		}

		var nativeEmpty = this.target.querySelector('.e-loop-nothing-found-message');
		var hasItems = Boolean(this.target.querySelector('.e-loop-item'));
		if (nativeEmpty && this.empty) {
			nativeEmpty.classList.add('ilgs-native-empty-suppressed');
		}

		return Boolean(nativeEmpty) || !hasItems;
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
		this.setEmpty(false);
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	Search.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;

		if (!replacement || !this.target) {
			throw new Error('Invalid Loop Grid response.');
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	Search.prototype.search = function (rawQuery, page, immediate, options) {
		var self = this;
		var filterOwner = options && options.filterOwner ? options.filterOwner : null;
		var query = String(rawQuery || '').trim();
		var minChars = Number(this.config.minChars) || 0;
		var filterStates = getActiveFilterStates(this.config);
		var firstFilter = filterStates[0] || { taxonomy: '', terms: [], includeChildren: true };
		var hasFilter = filterStates.length > 0;
		this.query = query;
		this.setSearchComplete(false);
		this.setEmpty(false);
		this.updateUrl(query);

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}

		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || 'Loop Grid was not found.');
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
				this.search('', 1, true);
				return;
			}
			this.restore();
			this.setStatus('');
			return;
		}

		var elementId = this.target.getAttribute('data-id');
		if (!elementId) {
			this.setStatus((this.config.messages || {}).missing || 'Loop Grid was not found.');
			return;
		}

		var serializedFilters = JSON.stringify(filterStates);
		var cacheKey = [query, serializedFilters, page].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			this.setEmpty(this.isEmptyResult());
			this.setSearchComplete(true);
			this.setStatus((this.config.messages || {}).updated || 'Search results updated.');
			forEachMatchingFilter(this.config, function (cachedFilter) {
				cachedFilter.setStatus((cachedFilter.config.messages || {}).updated || 'Filter results updated.');
			});
			return;
		}

		if (this.controller) {
			this.controller.abort();
		}

		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = new URLSearchParams({
			action: this.config.action || 'ilgs_search',
			nonce: GLOBAL.nonce || '',
			document_id: String(this.config.documentId || ''),
			element_id: elementId,
			query_id: this.config.queryId || '',
			search: query,
			taxonomy: firstFilter.taxonomy || '',
			terms: (firstFilter.terms || []).join(','),
			include_children: firstFilter.includeChildren ? 'yes' : 'no',
			filters: serializedFilters,
			page: String(page || 1)
		});

		this.setLoading(true, filterOwner);
		if (filterOwner) {
			filterOwner.setStatus((filterOwner.config.messages || {}).loading || 'Filtering…');
		} else {
			this.setStatus((this.config.messages || {}).loading || 'Searching…');
		}

		window.fetch(GLOBAL.ajaxUrl || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload.toString(),
			signal: this.controller.signal
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data.success) {
						throw new Error(data && data.data && data.data.message ? data.data.message : 'Search request failed.');
					}
					return data.data;
				});
			})
			.then(function (data) {
				if (currentRequest !== self.requestId) {
					return;
				}
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				self.setEmpty(self.isEmptyResult());
				self.setSearchComplete(true);
				self.setStatus((self.config.messages || {}).updated || 'Search results updated.');
				forEachMatchingFilter(self.config, function (filter) {
					filter.setStatus((filter.config.messages || {}).updated || 'Filter results updated.');
				});
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) {
					return;
				}
				self.setSearchComplete(false);
				self.setEmpty(false);
				self.setStatus(error.message || (self.config.messages || {}).error || 'Search failed.');
				forEachMatchingFilter(self.config, function (filter) {
					filter.setStatus(error.message || (filter.config.messages || {}).error || 'Filtering failed.');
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
		if ((!this.query && !filterStates.length) || !this.target) {
			return;
		}

		var link = event.target.closest('.elementor-pagination a, a.page-numbers');
		if (!link || !this.target.contains(link)) {
			return;
		}

		event.preventDefault();
		this.search(this.query, extractPage(link), true);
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
		this.allLabel = root.querySelector('[data-ilgs-all-label]');
		this.target = null;
		this.initialHtml = '';
		this.controller = null;
		this.requestId = 0;
		this.cache = new Map();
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
			self.updateUrl(button.getAttribute('data-ilgs-term') || '');
			self.apply(1);
		});

		if (this.config.updateUrl && this.config.urlParam) {
			var initialTerm = new URL(window.location.href).searchParams.get(this.config.urlParam) || '';
			var initialButton = initialTerm ? this.items.querySelector('[data-ilgs-term="' + this.escapeAttribute(initialTerm) + '"]') : null;
			if (initialButton) {
				this.selectButton(initialButton);
			}
		}

		var state = this.getState();
		if (state.terms) {
			window.setTimeout(function () { self.apply(1); }, 0);
		}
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
		if (!this.allLabel) {
			return;
		}

		var labels = this.config.allLabels || {};
		var desktop = String(labels.desktop || this.allLabel.textContent || 'All');
		var tablet = String(labels.tablet || desktop);
		var mobile = String(labels.mobile || tablet);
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

		this.allLabel.textContent = window.innerWidth <= mobileBreakpoint ? mobile :
			(window.innerWidth <= tabletBreakpoint ? tablet : desktop);
	};

	Filter.prototype.getState = function () {
		var selected = this.items.querySelector('.ilgs-filter__button.is-active');
		return {
			taxonomy: selected ? String(this.config.taxonomy || '') : '',
			terms: selected ? String(selected.getAttribute('data-ilgs-term') || '') : '',
			includeChildren: this.config.includeChildren !== false
		};
	};

	Filter.prototype.selectButton = function (selected) {
		this.items.querySelectorAll('.ilgs-filter__button').forEach(function (button) {
			var active = button === selected;
			button.classList.toggle('is-active', active);
			button.setAttribute('aria-pressed', active ? 'true' : 'false');
		});
	};

	Filter.prototype.setStatus = function (message) {
		if (this.status) {
			this.status.textContent = message || '';
		}
	};

	Filter.prototype.setExternalLoading = function (loading) {
		this.root.classList.toggle('is-loading', loading);
		this.items.setAttribute('aria-busy', loading ? 'true' : 'false');
		if (loading) {
			this.setStatus((this.config.messages || {}).loading || 'Filtering…');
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
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
		return true;
	};

	Filter.prototype.replaceTarget = function (html) {
		var template = document.createElement('template');
		template.innerHTML = String(html || '').trim();
		var replacement = template.content.firstElementChild;

		if (!replacement || !this.target) {
			throw new Error('Invalid Loop Grid response.');
		}

		this.target.replaceWith(replacement);
		this.target = replacement;
		reinitializeElementor(replacement);
		notifyGridUpdated(this.config);
	};

	Filter.prototype.apply = function (page) {
		var self = this;
		var filterStates = getActiveFilterStates(this.config);
		var firstFilter = filterStates[0] || { taxonomy: '', terms: [], includeChildren: true };
		var serializedFilters = JSON.stringify(filterStates);
		var search = findSearchInstance(this.config);

		if (search) {
			search.search(search.input.value, page || 1, true, { filterOwner: this });
			return;
		}

		if (!this.target || !this.target.isConnected) {
			this.target = findTarget(this.config.targetSelector || '#instant-loop-grid');
		}

		if (!this.target) {
			this.setStatus((this.config.messages || {}).missing || 'Loop Grid was not found.');
			return;
		}

		if (!filterStates.length) {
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
			this.setStatus((this.config.messages || {}).missing || 'Loop Grid was not found.');
			return;
		}

		var cacheKey = [serializedFilters, page || 1].join('::');
		if (this.cache.has(cacheKey)) {
			this.replaceTarget(this.cache.get(cacheKey));
			this.setStatus((this.config.messages || {}).updated || 'Filter results updated.');
			return;
		}

		if (this.controller) {
			this.controller.abort();
		}
		this.controller = new AbortController();
		var currentRequest = ++this.requestId;
		var payload = new URLSearchParams({
			action: this.config.action || 'ilgs_search',
			nonce: GLOBAL.nonce || '',
			document_id: String(this.config.documentId || ''),
			element_id: elementId,
			query_id: this.config.queryId || '',
			search: '',
			taxonomy: firstFilter.taxonomy || '',
			terms: (firstFilter.terms || []).join(','),
			include_children: firstFilter.includeChildren ? 'yes' : 'no',
			filters: serializedFilters,
			page: String(page || 1)
		});

		this.setLoading(true);
		this.setStatus((this.config.messages || {}).loading || 'Filtering…');

		window.fetch(GLOBAL.ajaxUrl || '/wp-admin/admin-ajax.php', {
			method: 'POST',
			credentials: 'same-origin',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
			body: payload.toString(),
			signal: this.controller.signal
		})
			.then(function (response) {
				return response.json().then(function (data) {
					if (!response.ok || !data.success) {
						throw new Error(data && data.data && data.data.message ? data.data.message : 'Filter request failed.');
					}
					return data.data;
				});
			})
			.then(function (data) {
				if (currentRequest !== self.requestId) {
					return;
				}
				self.cache.set(cacheKey, data.html);
				self.replaceTarget(data.html);
				self.setStatus((self.config.messages || {}).updated || 'Filter results updated.');
			})
			.catch(function (error) {
				if (error.name === 'AbortError' || currentRequest !== self.requestId) {
					return;
				}
				self.setStatus(error.message || (self.config.messages || {}).error || 'Filtering failed.');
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
		var desktop = String(templates.desktop || 'Showing {shown} of {total}');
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
	});

	window.ILGS = {
		boot: boot,
		extractPage: extractPage,
		findTarget: findTarget,
		getActiveFilterStates: getActiveFilterStates
	};
})();

