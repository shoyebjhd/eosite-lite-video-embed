(function (wp) {
	'use strict';

	if (!wp || !wp.blocks || !wp.element || !wp.blockEditor || !wp.components) {
		return;
	}

	var registerBlockType = wp.blocks.registerBlockType;
	var el = wp.element.createElement;
	var useBlockProps = wp.blockEditor.useBlockProps;
	var InspectorControls = wp.blockEditor.InspectorControls;
	var PanelBody = wp.components.PanelBody;
	var TextControl = wp.components.TextControl;
	var TextareaControl = wp.components.TextareaControl;
	var SelectControl = wp.components.SelectControl;
	var __ = wp.i18n ? wp.i18n.__ : function (s) { return s; };

	registerBlockType('eosite-lve/video-card', {
		edit: function (props) {
			var attrs = props.attributes;
			var setAttributes = props.setAttributes;
			var blockProps = useBlockProps({
				style: {
					padding: '18px 20px',
					border: '1px solid #cbd5e1',
					borderRadius: '10px',
					background: '#f8fafc',
					color: '#0f172a'
				}
			});

			return el(
				wp.element.Fragment,
				null,
				el(
					InspectorControls,
					null,
					el(
						PanelBody,
						{ title: __('Video Card Settings', 'eosite-lite-video-embed'), initialOpen: true },
						el(TextControl, {
							label: __('YouTube URL or ID (optional)', 'eosite-lite-video-embed'),
							help: __('Leave blank to render the Wide/Short videos configured in the post meta box.', 'eosite-lite-video-embed'),
							value: attrs.videoUrl,
							onChange: function (val) { setAttributes({ videoUrl: val }); }
						}),
						el(SelectControl, {
							label: __('Card Layout', 'eosite-lite-video-embed'),
							value: attrs.slot,
							options: [
								{ label: __('Dual (Wide + Short)', 'eosite-lite-video-embed'), value: 'both' },
								{ label: __('Wide (16:9)', 'eosite-lite-video-embed'), value: 'wide' },
								{ label: __('Short (9:16)', 'eosite-lite-video-embed'), value: 'short' }
							],
							onChange: function (val) { setAttributes({ slot: val }); }
						}),
						el(TextControl, {
							label: __('Accessible Title Override', 'eosite-lite-video-embed'),
							value: attrs.title,
							onChange: function (val) { setAttributes({ title: val }); }
						}),
						el(TextareaControl, {
							label: __('Chapters (MM:SS Label per line)', 'eosite-lite-video-embed'),
							value: attrs.chaptersText,
							onChange: function (val) { setAttributes({ chaptersText: val }); }
						})
					)
				),
				el(
					'div',
					blockProps,
					el('strong', { style: { display: 'block', marginBottom: '4px', fontSize: '14px' } }, __('EOSITE Video Card (Lite Facade)', 'eosite-lite-video-embed')),
					el(
						'span',
						{ style: { fontSize: '13px', color: '#475569' } },
						attrs.videoUrl
							? __('Rendering lite facade for: ', 'eosite-lite-video-embed') + attrs.videoUrl + ' (' + attrs.slot + ')'
							: __('Using post meta box videos — layout: ', 'eosite-lite-video-embed') + attrs.slot
					)
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
