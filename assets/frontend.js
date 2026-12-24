(function () {
	'use strict';

	var cfg = window.eositeLveConfig || {};
	var host = cfg.privacyHost || 'https://www.youtube-nocookie.com';

	function sendTrack(postId, eventName) {
		if (!cfg.trackUrl || !postId) {
			return;
		}
		var payload = JSON.stringify({ post_id: parseInt(postId, 10), event: eventName });
		try {
			if (navigator.sendBeacon) {
				var blob = new Blob([payload], { type: 'application/json' });
				navigator.sendBeacon(cfg.trackUrl, blob);
				return;
			}
			fetch(cfg.trackUrl, {
				method: 'POST',
				headers: { 'Content-Type': 'application/json' },
				body: payload,
				keepalive: true
			}).catch(function () {});
		} catch (e) {}
	}

	function buildIframe(videoId, startSeconds, title) {
		var params = new URLSearchParams({
			autoplay: '1',
			rel: '0',
			modestbranding: '1',
			playsinline: '1'
		});
		if (startSeconds > 0) {
			params.set('start', String(startSeconds));
		}
		var iframe = document.createElement('iframe');
		iframe.className = 'eosite-lve-iframe';
		iframe.src = host + '/embed/' + encodeURIComponent(videoId) + '?' + params.toString();
		iframe.title = title || 'YouTube video player';
		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		iframe.allowFullscreen = true;
		iframe.setAttribute('loading', 'eager');
		iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
		return iframe;
	}

	function mountPlayer(card, videoId, startSeconds, title, postId, eventName) {
		if (!card || !videoId) {
			return;
		}
		while (card.firstChild) {
			card.removeChild(card.firstChild);
		}
		card.appendChild(buildIframe(videoId, startSeconds, title));
		sendTrack(postId, eventName);
	}

	document.addEventListener('click', function (ev) {
		var facade = ev.target.closest('.eosite-lve-facade');
		if (facade) {
			ev.preventDefault();
			var card = facade.closest('.eosite-lve-card');
			mountPlayer(
				card,
				facade.getAttribute('data-video-id') || '',
				parseInt(facade.getAttribute('data-start') || '0', 10) || 0,
				facade.getAttribute('data-title') || '',
				facade.getAttribute('data-post-id') || '0',
				'play'
			);
			return;
		}

		var pill = ev.target.closest('.eosite-lve-chapter-pill');
		if (pill) {
			ev.preventDefault();
			var videoId = pill.getAttribute('data-video-id') || '';
			var start = parseInt(pill.getAttribute('data-start') || '0', 10) || 0;
			var postId = pill.getAttribute('data-post-id') || '0';
			var col = pill.closest('.eosite-lve-col--wide') || pill.closest('.eosite-lve-showcase');
			var targetCard = col ? col.querySelector('.eosite-lve-card--wide') : null;

			if (col) {
				var allPills = col.querySelectorAll('.eosite-lve-chapter-pill');
				for (var i = 0; i < allPills.length; i++) {
					allPills[i].classList.remove('is-active');
				}
			}
			pill.classList.add('is-active');

			var existingTitle = '';
			if (targetCard) {
				var existingBtn = targetCard.querySelector('.eosite-lve-facade');
				var existingFrame = targetCard.querySelector('iframe');
				existingTitle = existingBtn ? (existingBtn.getAttribute('data-title') || '') : (existingFrame ? existingFrame.title : '');
			}
			mountPlayer(targetCard, videoId, start, existingTitle, postId, 'chapter_jump');
		}
	});
})();
