<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'elementor/editor/after_enqueue_styles', function () {
	wp_add_inline_style(
		'elementor-editor',
		'.elementor-control-url-more-options {
			display: block !important;
			visibility: visible !important;
			opacity: 1 !important;
			height: auto !important;
		}
		.bbea-basic-editor .wp-media-buttons,
		.bbea-basic-editor .wp-editor-tabs {
			display: none !important;
		}'
	);
} );

add_action( 'elementor/editor/after_enqueue_scripts', function () {
	wp_add_inline_script(
		'elementor-editor',
		'(function () {
			function place() {
				var basic = document.getElementById("elementor-panel-category-basic");
				var bb = document.getElementById("elementor-panel-category-bb-media");
				if (basic && bb && basic.nextElementSibling !== bb) {
					basic.parentNode.insertBefore(bb, basic.nextElementSibling);
				}
			}
			new MutationObserver(place).observe(document.documentElement, { childList: true, subtree: true });
		})();'
	);

	// Product & Service Grid card descriptions: only bold, italic, lists and
	// links (render() strips anything else). Elementor has no per-control
	// toolbar setting, so trim it as each editor is created. Without the Add
	// Media button or the Text tab, there is no way to add other markup.
	wp_add_inline_script(
		'elementor-editor',
		'(function () {
			function isCardDescription(editor) {
				var el = document.getElementById(editor.id);
				var control = el && el.closest(".elementor-control-description");
				if (!control) {
					return null;
				}
				try {
					var page = elementor.getPanelView().getCurrentPageView();
					return page.model.get("widgetType") === "bb-card-grid" ? control : null;
				} catch (e) {
					return null;
				}
			}
			function trim() {
				tinymce.on("AddEditor", function (e) {
					var control = isCardDescription(e.editor);
					if (!control) {
						return;
					}
					control.classList.add("bbea-basic-editor");
					var s = e.editor.settings;
					s.toolbar1 = "bold,italic,bullist,numlist,link,unlink";
					s.toolbar2 = s.toolbar3 = s.toolbar4 = "";
					s.paste_as_text = true;
				});
			}
			if (window.tinymce) {
				trim();
			} else {
				window.addEventListener("load", function () { if (window.tinymce) { trim(); } });
			}
		})();'
	);
} );

add_action( 'elementor/preview/enqueue_scripts', function () {
	if ( ! class_exists( 'GFAPI' ) || ! function_exists( 'gravity_form_enqueue_scripts' ) ) {
		return;
	}
	foreach ( \GFAPI::get_forms( true, false ) as $form ) {
		gravity_form_enqueue_scripts( $form['id'], true );
	}
} );

add_action( 'elementor/element/spacer/section_spacer/before_section_end', function ( $element, $args ) {
	$element->add_group_control(
		\Elementor\Group_Control_Background::get_type(),
		[
			'name'     => 'spacer_content_bg',
			'label'    => __( 'Background', 'elementor' ),
			'types'    => [ 'classic', 'gradient', 'video' ],
			'selector' => '{{WRAPPER}}',
		]
	);
}, 10, 2 );
