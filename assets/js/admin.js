(function () {
	'use strict';

	document.addEventListener('DOMContentLoaded', function () {
		var recBtn = document.getElementById('wpfh-lfs-preset-recommended');
		var clearBtn = document.getElementById('wpfh-lfs-preset-clear');
		var checkboxes = document.querySelectorAll('.wpfh-lfs-toggle-item input[type="checkbox"][data-recommended]');

		if (recBtn) {
			recBtn.addEventListener('click', function () {
				checkboxes.forEach(function (box) {
					box.checked = box.getAttribute('data-recommended') === '1';
				});
			});
		}

		if (clearBtn) {
			clearBtn.addEventListener('click', function () {
				checkboxes.forEach(function (box) {
					box.checked = false;
				});
			});
		}

		var cfg = window.wpfhLfsAdmin || {};
		var feedbackEl = document.getElementById('wpfh-lfs-cache-feedback');
		var clearCacheBtn = document.getElementById('wpfh-lfs-clear-cache-btn');
		var precacheBtn = document.getElementById('wpfh-lfs-precache-btn');
		var precacheInput = document.getElementById('wpfh-lfs-precache-url');

		function setFeedback(text, isError) {
			if (!feedbackEl) {
				return;
			}
			feedbackEl.textContent = text;
			feedbackEl.classList.remove('is-success', 'is-error');
			feedbackEl.classList.add(isError ? 'is-error' : 'is-success');
		}

		if (clearCacheBtn && cfg.ajaxUrl) {
			clearCacheBtn.addEventListener('click', function () {
				clearCacheBtn.disabled = true;
				setFeedback((cfg.i18n && cfg.i18n.clearing) || 'Clearing cache...', false);

				var fd = new FormData();
				fd.append('action', 'wpfh_lfs_clear_font_cache');
				fd.append('nonce', cfg.nonce || '');

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: fd
				})
					.then(function (r) {
						return r.json();
					})
					.then(function (res) {
						if (res && res.success) {
							setFeedback((res.data && res.data.message) || (cfg.i18n && cfg.i18n.cleared) || 'Cleared.', false);
							var s1 = document.getElementById('wpfh-lfs-stat-sheets');
							var s2 = document.getElementById('wpfh-lfs-stat-files');
							var s3 = document.getElementById('wpfh-lfs-stat-size');
							if (s1) { s1.textContent = '0'; }
							if (s2) { s2.textContent = '0'; }
							if (s3) { s3.textContent = '0 B'; }
						} else {
							setFeedback((res && res.data && res.data.message) || (cfg.i18n && cfg.i18n.errorGeneric) || 'Error.', true);
						}
					})
					.catch(function () {
						setFeedback((cfg.i18n && cfg.i18n.errorGeneric) || 'Error.', true);
					})
					.finally(function () {
						clearCacheBtn.disabled = false;
					});
			});
		}

		if (precacheBtn && precacheInput && cfg.ajaxUrl) {
			precacheBtn.addEventListener('click', function () {
				var fontUrl = (precacheInput.value || '').trim();
				if (!fontUrl || fontUrl.indexOf('fonts.googleapis.com') === -1) {
					setFeedback((cfg.i18n && cfg.i18n.enterFontUrl) || 'Enter a valid fonts.googleapis.com URL.', true);
					return;
				}

				precacheBtn.disabled = true;
				setFeedback((cfg.i18n && cfg.i18n.fetching) || 'Downloading...', false);

				var fd = new FormData();
				fd.append('action', 'wpfh_lfs_precache_font_url');
				fd.append('nonce', cfg.nonce || '');
				fd.append('font_url', fontUrl);

				fetch(cfg.ajaxUrl, {
					method: 'POST',
					credentials: 'same-origin',
					body: fd
				})
					.then(function (r) {
						return r.json();
					})
					.then(function (res) {
						if (res && res.success) {
							setFeedback((res.data && res.data.message) || 'Localized.', false);
							window.setTimeout(function () {
								window.location.reload();
							}, 900);
						} else {
							setFeedback((res && res.data && res.data.message) || (cfg.i18n && cfg.i18n.errorGeneric) || 'Error.', true);
						}
					})
					.catch(function () {
						setFeedback((cfg.i18n && cfg.i18n.errorGeneric) || 'Error.', true);
					})
					.finally(function () {
						precacheBtn.disabled = false;
					});
			});
		}
	});
})();
