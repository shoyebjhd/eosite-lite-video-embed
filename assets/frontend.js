(function () {
	'use strict';

	var cfg = window.eositeLveConfig || {};
	var ytHost = cfg.privacyHost || 'https://www.youtube-nocookie.com';
	var preconnected = {};

	function addPreconnect(origin) {
		if (!origin || preconnected[origin] || !document.head) {
			return;
		}
		preconnected[origin] = true;
		var link = document.createElement('link');
		link.rel = 'preconnect';
		link.href = origin;
		link.crossOrigin = 'anonymous';
		document.head.appendChild(link);
	}

	function warmConnection(ev) {
		var el = ev.target && ev.target.closest ? ev.target.closest('.eosite-lve-facade, .eosite-lve-chapter-pill') : null;
		if (!el) {
			return;
		}
		var provider = el.getAttribute('data-provider') || 'youtube';
		if (provider === 'vimeo') {
			addPreconnect('https://player.vimeo.com');
		} else {
			addPreconnect(ytHost);
		}
	}

	document.addEventListener('pointerenter', warmConnection, true);
	document.addEventListener('focusin', warmConnection, true);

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

	function buildIframe(provider, videoId, startSeconds, title) {
		var iframe = document.createElement('iframe');
		iframe.className = 'eosite-lve-iframe';

		if (provider === 'vimeo') {
			var vParams = new URLSearchParams({
				autoplay: '1',
				dnt: '1'
			});
			if (cfg.mute) {
				vParams.set('muted', '1');
			}
			if (cfg.loop) {
				vParams.set('loop', '1');
			}
			var hash = startSeconds > 0 ? '#t=' + String(startSeconds) + 's' : '';
			iframe.src = 'https://player.vimeo.com/video/' + encodeURIComponent(videoId) + '?' + vParams.toString() + hash;
			iframe.title = title || 'Vimeo video player';
		} else {
			var params = new URLSearchParams({
				autoplay: '1',
				rel: cfg.rel === 1 ? '1' : '0',
				modestbranding: '1',
				playsinline: '1'
			});
			if (cfg.mute) {
				params.set('mute', '1');
			}
			if (cfg.loop) {
				params.set('loop', '1');
				params.set('playlist', videoId);
			}
			if (cfg.captions) {
				params.set('cc_load_policy', '1');
			}
			if (startSeconds > 0) {
				params.set('start', String(startSeconds));
			}
			iframe.src = ytHost + '/embed/' + encodeURIComponent(videoId) + '?' + params.toString();
			iframe.title = title || 'YouTube video player';
		}

		iframe.allow = 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share';
		iframe.allowFullscreen = true;
		iframe.setAttribute('loading', 'eager');
		iframe.setAttribute('referrerpolicy', 'strict-origin-when-cross-origin');
		return iframe;
	}

	function mountPlayer(card, provider, videoId, startSeconds, title, postId, eventName) {
		if (!card || !videoId) {
			return;
		}
		while (card.firstChild) {
			card.removeChild(card.firstChild);
		}
		card.appendChild(buildIframe(provider || 'youtube', videoId, startSeconds, title));
		sendTrack(postId, eventName);
	}

	document.addEventListener('click', function (ev) {
		var facade = ev.target.closest('.eosite-lve-facade');
		if (facade) {
			ev.preventDefault();
			var card = facade.closest('.eosite-lve-card');
			mountPlayer(
				card,
				facade.getAttribute('data-provider') || 'youtube',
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
			var provider = pill.getAttribute('data-provider') || 'youtube';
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
			mountPlayer(targetCard, provider, videoId, start, existingTitle, postId, 'chapter_jump');
		}
	});
})();
