(function () {
	'use strict';

	// Populate chapters textarea safely without raw inline script injection.
	var chaptersSeed = document.getElementById('eosite-lve-chapters-seed');
	var chaptersField = document.getElementById('eosite_lve_chapters');
	if (chaptersSeed && chaptersField) {
		chaptersField.value = chaptersSeed.getAttribute('data-chapters') || '';
	}

	// Accessible ARIA tab switching with keyboard arrow support.
	var tablist = document.querySelector('.eosite-lve-tabs');
	if (tablist) {
		var tabs = Array.prototype.slice.call(tablist.querySelectorAll('[role="tab"]'));

		function activateTab(nextTab, moveFocus) {
			tabs.forEach(function (tab) {
				var slug = tab.getAttribute('data-tab');
				var panel = document.getElementById('panel-' + slug);
				var selected = tab === nextTab;
				tab.setAttribute('aria-selected', selected ? 'true' : 'false');
				tab.setAttribute('tabindex', selected ? '0' : '-1');
				tab.classList.toggle('is-active', selected);
				if (panel) {
					panel.classList.toggle('is-hidden', !selected);
				}
			});
			if (moveFocus) {
				nextTab.focus();
			}
			if (window.history && window.history.replaceState) {
				var url = new URL(window.location.href);
				url.searchParams.set('tab', nextTab.getAttribute('data-tab') || 'overview');
				window.history.replaceState({}, '', url.toString());
			}
		}

		tabs.forEach(function (tab, idx) {
			tab.addEventListener('click', function () {
				activateTab(tab, false);
			});
			tab.addEventListener('keydown', function (ev) {
				var nextIdx = -1;
				if (ev.key === 'ArrowRight') {
					nextIdx = (idx + 1) % tabs.length;
				} else if (ev.key === 'ArrowLeft') {
					nextIdx = (idx - 1 + tabs.length) % tabs.length;
				} else if (ev.key === 'Home') {
					nextIdx = 0;
				} else if (ev.key === 'End') {
					nextIdx = tabs.length - 1;
				}
				if (nextIdx >= 0) {
					ev.preventDefault();
					activateTab(tabs[nextIdx], true);
				}
			});
		});
	}

	// Post editor "Fetch Metadata" button.
	var fetchBtn = document.getElementById('eosite-lve-fetch-btn');
	if (fetchBtn && window.eositeLveAdmin) {
		fetchBtn.addEventListener('click', function () {
			var wideInput = document.getElementById('eosite_lve_wide');
			var statusEl = document.getElementById('eosite-lve-fetch-status');
			var durInput = document.getElementById('eosite_lve_duration');
			var dateInput = document.getElementById('eosite_lve_upload_date');
			var rawUrl = wideInput ? wideInput.value.trim() : '';

			if (!rawUrl) {
				if (statusEl) {
					statusEl.textContent = window.eositeLveAdmin.strings.emptyUrl;
				}
				return;
			}

			fetchBtn.disabled = true;
			if (statusEl) {
				statusEl.textContent = window.eositeLveAdmin.strings.fetching;
			}

			var formData = new FormData();
			formData.append('action', 'eosite_lve_fetch_meta');
			formData.append('nonce', window.eositeLveAdmin.nonce);
			formData.append('url', rawUrl);

			fetch(window.eositeLveAdmin.ajaxUrl, {
				method: 'POST',
				credentials: 'same-origin',
				body: formData
			})
				.then(function (r) { return r.json(); })
				.then(function (json) {
					if (!json || !json.success || !json.data) {
						throw new Error((json && json.data && json.data.message) || window.eositeLveAdmin.strings.error);
					}
					if (durInput && json.data.duration) {
						durInput.value = json.data.duration;
					}
					if (dateInput && json.data.upload_date) {
						dateInput.value = json.data.upload_date;
					}
					if (statusEl) {
						var srcLabel = json.data.source === 'youtube_api_v3' ? 'YouTube API v3' : 'oEmbed';
						statusEl.textContent = window.eositeLveAdmin.strings.success + ' (' + srcLabel + ': ' + (json.data.title || json.data.id) + ')';
					}
				})
				.catch(function (err) {
					if (statusEl) {
						statusEl.textContent = err && err.message ? err.message : window.eositeLveAdmin.strings.error;
					}
				})
				.finally(function () {
					fetchBtn.disabled = false;
				});
		});
	}
})();
