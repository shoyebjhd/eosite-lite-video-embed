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
						{ title: __('Video Card Settings', 'eosite-video-facade'), initialOpen: true },
						el(TextControl, {
							label: __('YouTube or Vimeo URL / ID (optional)', 'eosite-video-facade'),
							help: __('Leave blank to render the Wide/Short videos configured in the post meta box.', 'eosite-video-facade'),
							value: attrs.videoUrl,
							onChange: function (val) { setAttributes({ videoUrl: val }); }
						}),
						el(SelectControl, {
							label: __('Card Layout', 'eosite-video-facade'),
							value: attrs.slot,
							options: [
								{ label: __('Dual (Wide + Short)', 'eosite-video-facade'), value: 'both' },
								{ label: __('Wide (16:9)', 'eosite-video-facade'), value: 'wide' },
								{ label: __('Short (9:16)', 'eosite-video-facade'), value: 'short' }
							],
							onChange: function (val) { setAttributes({ slot: val }); }
						}),
						el(TextControl, {
							label: __('Accessible Title Override', 'eosite-video-facade'),
							value: attrs.title,
							onChange: function (val) { setAttributes({ title: val }); }
						}),
						el(TextControl, {
							label: __('Custom Poster Image URL (optional)', 'eosite-video-facade'),
							value: attrs.posterUrl,
							onChange: function (val) { setAttributes({ posterUrl: val }); }
						}),
						el(TextareaControl, {
							label: __('Chapters (MM:SS Label per line)', 'eosite-video-facade'),
							value: attrs.chaptersText,
							onChange: function (val) { setAttributes({ chaptersText: val }); }
						})
					)
				),
				el(
					'div',
					blockProps,
					el('strong', { style: { display: 'block', marginBottom: '4px', fontSize: '14px' } }, __('EOSITE Video Card (Fast Facade)', 'eosite-video-facade')),
					el(
						'span',
						{ style: { fontSize: '13px', color: '#475569' } },
						attrs.videoUrl
							? __('Rendering facade for: ', 'eosite-video-facade') + attrs.videoUrl + ' (' + attrs.slot + ')'
							: __('Using post meta box videos — layout: ', 'eosite-video-facade') + attrs.slot
					)
				)
			);
		},
		save: function () {
			return null;
		}
	});
})(window.wp);
