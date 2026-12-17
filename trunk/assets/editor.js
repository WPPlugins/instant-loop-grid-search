(function () {
	'use strict';

	var registered = false;
	var attempts = 0;
	var retryTimer = null;

	function registerPopupElementType() {
		if (registered || !window.elementor || !window.elementor.elementsManager) {
			return registered;
		}

		var elementTypes = window.elementor.modules && window.elementor.modules.elements && window.elementor.modules.elements.types;
		var NestedElementBase = elementTypes && elementTypes.NestedElementBase;
		if (!NestedElementBase) {
			return false;
		}

		class LoopGridFilterPopupElement extends NestedElementBase {
			getType() {
				return 'instant-loop-grid-popup';
			}
		}

		window.elementor.elementsManager.registerElementType(new LoopGridFilterPopupElement());
		registered = true;
		if (retryTimer) {
			window.clearInterval(retryTimer);
			retryTimer = null;
		}
		return true;
	}

	function beginRegistration() {
		if (registerPopupElementType() || retryTimer) {
			return;
		}

		retryTimer = window.setInterval(function () {
			attempts += 1;
			if (registerPopupElementType() || attempts >= 50) {
				window.clearInterval(retryTimer);
				retryTimer = null;
			}
		}, 100);
	}

	if (window.elementorCommon && window.elementorCommon.elements && window.elementorCommon.elements.$window) {
		window.elementorCommon.elements.$window.on('elementor/nested-element-type-loaded', beginRegistration);
		window.elementorCommon.elements.$window.on('elementor/init-components', beginRegistration);
	}

	document.addEventListener('DOMContentLoaded', beginRegistration);
	window.addEventListener('load', beginRegistration);
	beginRegistration();
})();

(function () {
	'use strict';

	var initializedPreviewControls = new Set();
	var previewCheckScheduled = false;
	var replayTimer = null;
	var pendingReplayOptions = {};

	function previewFrame() {
		return document.getElementById('elementor-preview-iframe');
	}

	function setPreviewAllowed(allowed) {
		var frame = previewFrame();
		if (!frame || !frame.contentWindow) {
			return;
		}
		try {
			frame.contentWindow.ILGS_EDITOR_POPUP_PREVIEW_ALLOWED = Boolean(allowed);
		} catch (error) {
			// The Elementor preview is normally same-origin. Ignore a transient reload.
		}
	}

	function currentDurationSeconds() {
		var control = document.querySelector('#elementor-panel .elementor-control-popup_animation_duration_seconds');
		var input = control && control.querySelector('input:not([type="hidden"])');
		if (!input) {
			return null;
		}
		var value = Number.parseFloat(String(input.value || '').replace(',', '.'));
		return Number.isFinite(value) ? Math.min(5, Math.max(0, value)) : null;
	}

	function replayPreviewAnimation(options) {
		var frame = previewFrame();
		if (!frame || !frame.contentWindow) {
			return;
		}
		try {
			if (typeof frame.contentWindow.ILGS_REPLAY_POPUP_PREVIEW === 'function') {
				frame.contentWindow.ILGS_REPLAY_POPUP_PREVIEW(options || {});
			}
		} catch (error) {
			// Ignore a transient iframe reload and replay on the next control change.
		}
	}

	function scheduleReplay() {
		var durationSeconds = currentDurationSeconds();
		pendingReplayOptions = Number.isFinite(durationSeconds) ? { durationSeconds: durationSeconds } : {};
		if (replayTimer) {
			window.clearTimeout(replayTimer);
		}
		replayTimer = window.setTimeout(function () {
			replayTimer = null;
			replayPreviewAnimation(pendingReplayOptions);
		}, 120);
	}

	function initializePreviewControl() {
		previewCheckScheduled = false;
		var control = document.querySelector('#elementor-panel .elementor-control-editor_preview_state');
		if (!control) {
			return;
		}
		var inputs = control.querySelectorAll('input[type="radio"]');
		var controlKey = inputs[0] && inputs[0].id ? inputs[0].id : 'visible-popup-preview-control';
		if (initializedPreviewControls.has(controlKey)) {
			return;
		}

		initializedPreviewControls.add(controlKey);
		setPreviewAllowed(false);
		var openInput = control.querySelector('input[type="radio"][value="open"]');
		var closedInput = control.querySelector('input[type="radio"][value="closed"]');
		if (openInput && openInput.checked && closedInput) {
			window.requestAnimationFrame(function () {
				if (openInput.isConnected && openInput.checked) {
					closedInput.click();
				}
			});
		}
	}

	function schedulePreviewCheck() {
		if (previewCheckScheduled) {
			return;
		}
		previewCheckScheduled = true;
		window.requestAnimationFrame(initializePreviewControl);
	}

	document.addEventListener('change', function (event) {
		var target = event.target;
		if (!target || !target.closest('#elementor-panel')) {
			return;
		}
		if (target.matches('input[type="radio"]') && target.closest('.elementor-control-editor_preview_state')) {
			setPreviewAllowed('open' === target.value);
			return;
		}
		if (target.closest('.elementor-control-popup_animation, .elementor-control-popup_animation_duration_seconds, .elementor-control-popup_animation_easing')) {
			scheduleReplay();
		}
	}, true);

	document.addEventListener('input', function (event) {
		if (event.target && event.target.closest('#elementor-panel .elementor-control-popup_animation_duration_seconds')) {
			scheduleReplay();
		}
	}, true);

	new MutationObserver(schedulePreviewCheck).observe(document.documentElement, { childList: true, subtree: true });
	document.addEventListener('DOMContentLoaded', schedulePreviewCheck);
	window.addEventListener('load', function () {
		setPreviewAllowed(false);
		schedulePreviewCheck();
	});
	schedulePreviewCheck();
})();

(function () {
	'use strict';

	var scheduled = false;

	function movePluginCategoryToTop() {
		scheduled = false;
		var category = document.querySelector(
			'#elementor-panel-category-ilgs-widgets, #elementor-panel .elementor-panel-category[data-category="ilgs-widgets"]'
		);
		if (!category || !category.parentNode) {
			return;
		}

		var firstCategory = category.parentNode.querySelector('.elementor-panel-category');
		if (firstCategory && firstCategory !== category) {
			category.parentNode.insertBefore(category, firstCategory);
		}

		var wooCommerceCategory = document.querySelector(
			'#elementor-panel-category-ilgs-woocommerce, #elementor-panel .elementor-panel-category[data-category="ilgs-woocommerce"]'
		);
		if (wooCommerceCategory && wooCommerceCategory.parentNode === category.parentNode && category.nextSibling !== wooCommerceCategory) {
			category.parentNode.insertBefore(wooCommerceCategory, category.nextSibling);
		}
	}

	function scheduleCategoryMove() {
		if (scheduled) {
			return;
		}
		scheduled = true;
		window.requestAnimationFrame(movePluginCategoryToTop);
	}

	new MutationObserver(scheduleCategoryMove).observe(document.documentElement, { childList: true, subtree: true });
	document.addEventListener('DOMContentLoaded', scheduleCategoryMove);
	window.addEventListener('load', scheduleCategoryMove);
	scheduleCategoryMove();
})();

(function () {
	'use strict';

	var textControls = [ 'placeholder', 'empty_message', 'all_label', 'text_template', 'trigger_text', 'clear_text' ];
	var desktopValues = {};
	var currentDevice = detectDevice();
	var scheduled = false;

	function detectDevice() {
		var bodyClass = document.body ? document.body.className : '';
		var bodyMatch = String(bodyClass).match(/elementor-device-(desktop|tablet|mobile)/);
		if (bodyMatch) {
			return bodyMatch[1];
		}
		var active = document.querySelector('[data-device].active, [data-device][aria-pressed="true"], .elementor-responsive-switcher.active');
		return active ? String(active.getAttribute('data-device') || 'desktop') : 'desktop';
	}

	function controlKey(control) {
		var ignored = [ 'elementor-control-type-', 'elementor-control-responsive-', 'elementor-label-' ];
		for (var index = 0; index < control.classList.length; index += 1) {
			var className = control.classList[index];
			if (0 !== className.indexOf('elementor-control-') || ignored.some(function (prefix) { return 0 === className.indexOf(prefix); })) {
				continue;
			}
			return className.replace('elementor-control-', '');
		}
		return '';
	}

	function choiceControlElements() {
		return Array.prototype.slice.call(document.querySelectorAll('#elementor-panel .elementor-control')).filter(function (control) {
			return control.querySelector('.elementor-control-responsive-switchers') && control.querySelector('input[type="radio"]');
		});
	}

	function panelSignature() {
		var input = document.querySelector('#elementor-panel [id^="elementor-control-"]');
		var match = input && String(input.id).match(/-(c\d+)\d*$/);
		var title = document.querySelector('#elementor-panel-header-title');
		return (match ? match[1] : 'panel') + ':' + (title ? title.textContent.trim() : 'widget');
	}

	function store() {
		var signature = panelSignature();
		desktopValues[ signature ] = desktopValues[ signature ] || {};

		textControls.forEach(function (key) {
			var input = document.querySelector('#elementor-panel .elementor-control-' + key + ' input[data-setting]');
			if (input) {
				desktopValues[ signature ][ key ] = input.value;
			}
		});

		choiceControlElements().forEach(function (control) {
			var key = controlKey(control);
			var checked = control.querySelector('input[type="radio"]:checked');
			if (checked) {
				desktopValues[ signature ][ key ] = checked.value;
			}
		});
	}

	function apply() {
		scheduled = false;
		var signature = panelSignature();
		var values = desktopValues[ signature ] || {};

		textControls.forEach(function (key) {
			var control = document.querySelector('#elementor-panel .elementor-control-' + key);
			var input = control && control.querySelector('input[data-setting]');
			if (!control || !input) {
				return;
			}

			if ('desktop' === currentDevice) {
				control.classList.remove('ilgs-inherits-desktop');
				values[ key ] = input.value;
				return;
			}

			var inherited = '' === input.value && '' !== String(values[ key ] || '');
			control.classList.toggle('ilgs-inherits-desktop', inherited);
			if (inherited) {
				input.placeholder = String(values[ key ]);
			}
		});

		choiceControlElements().forEach(function (control) {
			var key = controlKey(control);
			if (!key) {
				return;
			}

			control.querySelectorAll('.ilgs-inherited-choice').forEach(function (label) {
				label.classList.remove('ilgs-inherited-choice');
			});
			control.classList.remove('ilgs-inherits-desktop');

			var checked = control.querySelector('input[type="radio"]:checked');
			if ('desktop' === currentDevice) {
				if (checked) {
					values[ key ] = checked.value;
				}
				return;
			}

			if (!checked && values[ key ]) {
				var inheritedInput = control.querySelector('input[type="radio"][value="' + String(values[ key ]).replace(/"/g, '\\"') + '"]');
				var label = inheritedInput && control.querySelector('label[for="' + inheritedInput.id + '"]');
				if (label) {
					label.classList.add('ilgs-inherited-choice');
					control.classList.add('ilgs-inherits-desktop');
				}
			}
		});

		desktopValues[ signature ] = values;
	}

	function schedule() {
		if (scheduled) {
			return;
		}
		scheduled = true;
		currentDevice = detectDevice() || currentDevice;
		window.requestAnimationFrame(apply);
	}

	document.addEventListener('click', function (event) {
		var switcher = event.target.closest('[data-device]');
		if (!switcher) {
			return;
		}

		if ('desktop' === currentDevice) {
			store();
		}
		currentDevice = String(switcher.getAttribute('data-device') || 'desktop');
		window.setTimeout(schedule, 40);
	}, true);

	document.addEventListener('input', function (event) {
		if ('desktop' !== currentDevice || !event.target.closest('#elementor-panel')) {
			return;
		}
		store();
	}, true);

	document.addEventListener('change', function (event) {
		if ('desktop' === currentDevice && event.target.closest('#elementor-panel')) {
			store();
		}
		window.setTimeout(schedule, 20);
	}, true);

	new MutationObserver(schedule).observe(document.documentElement, { childList: true, subtree: true });
	store();
	apply();
})();
