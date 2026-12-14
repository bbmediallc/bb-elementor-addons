<?php
// MCP tools for this plugin's widgets.
//
// Elementor's own MCP tools only edit its new (atomic) widgets and a fixed
// list of classic ones, so they refuse ours. These tools sit next to them on
// the same MCP connection: read a widget's settings, add one to a page,
// change it, remove it. Settings are read from each widget's controls, so a
// new widget or setting works here without touching this file.
//
// Needs Elementor 4.4+ with its MCP switched on; otherwise nothing is
// registered. Saves go through Elementor's Document_Mutator: changes to a
// published page wait as a draft until someone publishes them.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

function bbea_mcp_ready() {
	return function_exists( 'wp_register_ability' )
		&& defined( 'ELEMENTOR_VERSION' )
		&& version_compare( ELEMENTOR_VERSION, '4.4.0', '>=' )
		&& class_exists( '\Elementor\Core\Utils\Document\Document_Mutator' )
		&& class_exists( '\Elementor\MCP\Composer\Admin\McpSettingsController' )
		&& \Elementor\MCP\Composer\Admin\McpSettingsController::is_enabled();
}

function bbea_mcp_tools() {
	$post_id = [ 'type' => 'integer', 'description' => 'WordPress post ID of the Elementor page or template.' ];
	$settings = [
		'type'        => 'object',
		'description' => 'Setting key => value, using the keys and formats from bb-media/get-widgets.',
	];

	return [
		'bb-media/get-widgets'   => [
			'label'       => 'Get B&B Media widgets',
			'description' => 'Lists the B&B Media widgets (product and service grid, testimonial slider, team grid, stats grid, logo and photo carousels, gallery slider, project mosaic, section intro, hover reveal list, Gravity Form). With widget_type, returns every setting of that widget: key, type, options, default, units, and repeater fields. Call it with widget_type before adding or changing one. Elementor\'s own tools (build-composition, manage-elements) cannot edit these widgets; use the bb-media tools instead.',
			'callback'    => 'bbea_mcp_get_widgets',
			'readonly'    => true,
			'properties'  => [
				'widget_type' => [ 'type' => 'string', 'description' => 'Widget type from the list, e.g. "bb-card-grid". Leave out to list the widgets.' ],
			],
			'required'    => [],
		],
		'bb-media/read-widget'   => [
			'label'       => 'Read a B&B Media widget',
			'description' => 'Returns the saved settings of one B&B Media widget on a page. Settings not listed use their default. Find element_id with elementor/get-page-structure.',
			'callback'    => 'bbea_mcp_read_widget',
			'readonly'    => true,
			'properties'  => [
				'post_id'    => $post_id,
				'element_id' => [ 'type' => 'string' ],
			],
			'required'    => [ 'post_id', 'element_id' ],
		],
		'bb-media/add-widget'    => [
			'label'       => 'Add a B&B Media widget',
			'description' => 'Adds a B&B Media widget inside an existing container. Build the container first with elementor/build-composition and pass its element id as parent_id. Settings left out keep the widget\'s default, including sample text and placeholder images, so fill in every repeater field the design shows and send "" for fields that should be empty. On a published page the change is saved as a draft until the page is published.',
			'callback'    => 'bbea_mcp_add_widget',
			'readonly'    => false,
			'properties'  => [
				'post_id'     => $post_id,
				'parent_id'   => [ 'type' => 'string', 'description' => 'Element id of the container to add it to. A widget cannot sit at the top level of a page.' ],
				'index'       => [ 'type' => 'integer', 'minimum' => 0, 'description' => 'Position inside the container, from 0. Leave out to add it last.' ],
				'widget_type' => [ 'type' => 'string' ],
				'settings'    => $settings,
			],
			'required'    => [ 'post_id', 'parent_id', 'widget_type' ],
		],
		'bb-media/update-widget' => [
			'label'       => 'Update a B&B Media widget',
			'description' => 'Changes settings of a B&B Media widget already on a page, and can move it to another container or position. Only the settings you send change; null resets one to its default. A repeater (cards, stats, logos...) is replaced as a whole, so read the widget first and send the full list. On a published page the change is saved as a draft until the page is published.',
			'callback'    => 'bbea_mcp_update_widget',
			'readonly'    => false,
			'properties'  => [
				'post_id'    => $post_id,
				'element_id' => [ 'type' => 'string' ],
				'settings'   => $settings,
				'parent_id'  => [ 'type' => 'string', 'description' => 'Only to move it: element id of the new container.' ],
				'index'      => [ 'type' => 'integer', 'minimum' => 0, 'description' => 'Only with parent_id: position in the new container, from 0.' ],
			],
			'required'    => [ 'post_id', 'element_id' ],
		],
		'bb-media/remove-widget' => [
			'label'       => 'Remove a B&B Media widget',
			'description' => 'Removes one B&B Media widget from a page. On a published page the change is saved as a draft until the page is published.',
			'callback'    => 'bbea_mcp_remove_widget',
			'readonly'    => false,
			'destructive' => true,
			'properties'  => [
				'post_id'    => $post_id,
				'element_id' => [ 'type' => 'string' ],
			],
			'required'    => [ 'post_id', 'element_id' ],
		],
	];
}

add_action( 'wp_abilities_api_categories_init', function () {
	if ( bbea_mcp_ready() ) {
		wp_register_ability_category( 'bb-media', [
			'label'       => 'B&B Media',
			'description' => 'B&B Media Elementor widgets.',
		] );
	}
} );

add_action( 'wp_abilities_api_init', function () {
	if ( ! bbea_mcp_ready() ) {
		return;
	}
	foreach ( bbea_mcp_tools() as $name => $tool ) {
		$schema = [
			'type'       => 'object',
			'properties' => $tool['properties'],
		];
		if ( $tool['required'] ) {
			$schema['required'] = $tool['required'];
		} else {
			$schema['default'] = (object) [];
		}
		wp_register_ability( $name, [
			'label'               => $tool['label'],
			'description'         => $tool['description'],
			'category'            => 'bb-media',
			'input_schema'        => $schema,
			'permission_callback' => function () {
				// Each tool also checks the page it is given.
				return current_user_can( 'edit_posts' );
			},
			'execute_callback'    => function ( $input = [] ) use ( $tool ) {
				$input = json_decode( wp_json_encode( $input ), true );
				$input = is_array( $input ) ? $input : [];
				if ( ! $tool['readonly'] ) {
					$guard = apply_filters( 'elementor/mcp/pre_execute_guard', null, $input );
					if ( is_wp_error( $guard ) ) {
						return $guard;
					}
				}
				return call_user_func( $tool['callback'], $input );
			},
			'meta'                => [
				'show_in_rest' => true,
				'mcp'          => [ 'public' => true ],
				'annotations'  => [
					'readonly'    => $tool['readonly'],
					'destructive' => ! empty( $tool['destructive'] ),
					'idempotent'  => $tool['readonly'],
				],
			],
		] );
	}
} );

// Lists the tools on Elementor's MCP server and on the WordPress default one.
add_filter( 'elementor/mcp/server/tools', function ( $tools ) {
	$tools = is_array( $tools ) ? $tools : [];
	return bbea_mcp_ready() ? array_merge( $tools, array_keys( bbea_mcp_tools() ) ) : $tools;
} );

// ---------------------------------------------------------------------------
// Tools
// ---------------------------------------------------------------------------

function bbea_mcp_get_widgets( $input ) {
	if ( empty( $input['widget_type'] ) ) {
		$list = [];
		foreach ( \Elementor\Plugin::$instance->widgets_manager->get_widget_types() as $type => $widget ) {
			if ( bbea_mcp_is_ours( $widget ) ) {
				$list[] = [ 'widget_type' => $type, 'title' => $widget->get_title() ];
			}
		}
		return [ 'widgets' => $list ];
	}

	$widget = bbea_mcp_widget( $input['widget_type'] );
	if ( is_wp_error( $widget ) ) {
		return $widget;
	}

	$controls = bbea_mcp_controls( $widget );
	$settings = [];
	foreach ( $controls as $key => $control ) {
		if ( bbea_mcp_is_setting( $control ) && ! bbea_mcp_responsive_base( $key, $controls ) ) {
			$settings[ $key ] = bbea_mcp_describe( $control, $controls );
			$by_device = bbea_mcp_device_defaults( $key, $control, $controls );
			if ( $by_device ) {
				$settings[ $key ]['device_defaults'] = $by_device;
			}
		}
	}

	$result = [
		'widget_type'   => $widget->get_name(),
		'title'         => $widget->get_title(),
		'formats'       => [
			'media'          => 'Media Library image id, e.g. 123. "" for no image.',
			'gallery'        => 'List of Media Library image ids.',
			'icons'          => '{ "value": "fas fa-arrow-right", "library": "fa-solid" }. "" for no icon.',
			'url'            => '"https://..." or { "url", "is_external": bool, "nofollow": bool }.',
			'slider'         => 'Number (uses the default unit) or { "size": 20, "unit": "px" }.',
			'dimensions'     => 'Number for all sides, or { "top", "right", "bottom", "left", "unit" }.',
			'switcher'       => 'true or false.',
			'color'          => 'CSS color, or "global:ID" for a site color from global_colors.',
			'popover_toggle' => 'true turns the group on so its other settings apply. For typography, "global:ID" uses a site font from global_fonts instead.',
			'box_shadow'     => '{ "horizontal", "vertical", "blur", "spread", "color" }.',
			'repeater'       => 'List of rows, each an object with the keys in "fields".',
		],
		'devices'       => 'For settings marked responsive, the plain key is desktop. Add a suffix for other screens: _' . implode( ', _', bbea_mcp_devices() ) . '. device_defaults lists the values those screens start with.',
		'global_colors' => bbea_mcp_globals( 'colors' ),
		'global_fonts'  => bbea_mcp_globals( 'typography' ),
		'settings'      => $settings,
	];
	if ( method_exists( $widget, 'new_widget_settings' ) ) {
		$result['added_automatically'] = $widget->new_widget_settings();
	}
	return $result;
}

function bbea_mcp_read_widget( $input ) {
	$page = bbea_mcp_page( $input );
	if ( is_wp_error( $page ) ) {
		return $page;
	}
	$node = bbea_mcp_node( $page, $input );
	if ( is_wp_error( $node ) ) {
		return $node;
	}

	$settings = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : [];
	$globals = isset( $settings['__globals__'] ) && is_array( $settings['__globals__'] ) ? $settings['__globals__'] : [];
	unset( $settings['__globals__'] );
	foreach ( $globals as $key => $value ) {
		$parts = explode( '?id=', (string) $value );
		if ( isset( $parts[1] ) && '' !== $parts[1] ) {
			$settings[ $key ] = 'global:' . $parts[1];
		}
	}

	return [
		'element_id'  => $node['id'],
		'widget_type' => $node['widgetType'],
		'settings'    => (object) $settings,
	];
}

function bbea_mcp_add_widget( $input ) {
	$widget = bbea_mcp_widget( isset( $input['widget_type'] ) ? $input['widget_type'] : '' );
	if ( is_wp_error( $widget ) ) {
		return $widget;
	}
	$page = bbea_mcp_page( $input );
	if ( is_wp_error( $page ) ) {
		return $page;
	}

	$new = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : [];
	$result = bbea_mcp_apply( $widget, [], $new );
	if ( method_exists( $widget, 'new_widget_settings' ) ) {
		foreach ( $widget->new_widget_settings() as $key => $value ) {
			if ( array_key_exists( $key, $new ) ) {
				continue;
			}
			// Never more columns on a small screen than on desktop.
			$base = bbea_mcp_responsive_base( $key, bbea_mcp_controls( $widget ) );
			if ( '' !== $base && ! empty( $result['settings'][ $base ] ) ) {
				$value = min( $value, (int) $result['settings'][ $base ] );
			}
			$result['settings'][ $key ] = $value;
		}
	}
	$id = $page['mutator']->generate_id();
	$tree = $page['mutator']->insert_at(
		$page['tree'],
		(string) $input['parent_id'],
		isset( $input['index'] ) ? (int) $input['index'] : null,
		[
			'id'         => $id,
			'elType'     => 'widget',
			'widgetType' => $widget->get_name(),
			'settings'   => $result['settings'],
			'elements'   => [],
		]
	);

	return bbea_mcp_save( $page, $tree, $id, $result['warnings'] );
}

function bbea_mcp_update_widget( $input ) {
	$page = bbea_mcp_page( $input );
	if ( is_wp_error( $page ) ) {
		return $page;
	}
	$node = bbea_mcp_node( $page, $input );
	if ( is_wp_error( $node ) ) {
		return $node;
	}
	$widget = bbea_mcp_widget( $node['widgetType'] );
	if ( is_wp_error( $widget ) ) {
		return $widget;
	}

	$new = isset( $input['settings'] ) && is_array( $input['settings'] ) ? $input['settings'] : [];
	$move = isset( $input['parent_id'] ) && '' !== $input['parent_id'];
	if ( ! $new && ! $move ) {
		return new WP_Error( 'bbea_nothing_to_do', 'Send settings to change, or parent_id to move the widget.' );
	}

	$old = isset( $node['settings'] ) && is_array( $node['settings'] ) ? $node['settings'] : [];
	$result = bbea_mcp_apply( $widget, $old, $new );
	if ( ! $move && ! $result['changed'] ) {
		return new WP_Error( 'bbea_no_valid_settings', 'Nothing was saved. ' . implode( ' ', $result['warnings'] ) );
	}

	$tree = bbea_mcp_replace_settings( $page['tree'], $node['id'], $result['settings'] );
	if ( $move ) {
		$tree = $page['mutator']->move( $tree, $node['id'], (string) $input['parent_id'], isset( $input['index'] ) ? (int) $input['index'] : null );
	}

	return bbea_mcp_save( $page, $tree, $node['id'], $result['warnings'] );
}

function bbea_mcp_remove_widget( $input ) {
	$page = bbea_mcp_page( $input );
	if ( is_wp_error( $page ) ) {
		return $page;
	}
	$node = bbea_mcp_node( $page, $input );
	if ( is_wp_error( $node ) ) {
		return $node;
	}
	return bbea_mcp_save( $page, $page['mutator']->remove( $page['tree'], $node['id'] ), $node['id'], [] );
}

// ---------------------------------------------------------------------------
// Pages
// ---------------------------------------------------------------------------

// The page as this user last left it, including changes not yet published.
function bbea_mcp_page( $input ) {
	$post_id = isset( $input['post_id'] ) ? absint( $input['post_id'] ) : 0;
	if ( ! $post_id || ! current_user_can( 'edit_post', $post_id ) ) {
		return new WP_Error( 'bbea_forbidden', 'That page does not exist, or you are not allowed to edit it.' );
	}
	$document = \Elementor\Plugin::$instance->documents->get_doc_or_auto_save( $post_id, get_current_user_id() );
	if ( ! $document || ! $document->is_built_with_elementor() ) {
		return new WP_Error( 'bbea_not_elementor', 'That page is not built with Elementor.' );
	}
	if ( ! $document->is_editable_by_current_user() ) {
		return new WP_Error( 'bbea_forbidden', 'You are not allowed to edit that page.' );
	}
	$tree = $document->get_elements_data();
	return [
		'document' => $document,
		'tree'     => is_array( $tree ) ? $tree : [],
		'mutator'  => \Elementor\Core\Utils\Document\Document_Mutator::instance(),
	];
}

function bbea_mcp_node( $page, $input ) {
	$id = isset( $input['element_id'] ) ? (string) $input['element_id'] : '';
	$node = '' === $id ? null : $page['mutator']->find_by_id( $page['tree'], $id );
	if ( ! $node ) {
		return new WP_Error( 'bbea_not_found', 'No element with that id on this page.' );
	}
	$widget = empty( $node['widgetType'] ) ? null : \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $node['widgetType'] );
	if ( ! bbea_mcp_is_ours( $widget ) ) {
		return new WP_Error( 'bbea_not_ours', 'That element is not a B&B Media widget. Use Elementor\'s own tools for it.' );
	}
	return $node;
}

function bbea_mcp_replace_settings( $tree, $id, $settings ) {
	foreach ( $tree as $i => $node ) {
		if ( isset( $node['id'] ) && $node['id'] === $id ) {
			$tree[ $i ]['settings'] = $settings;
		} elseif ( ! empty( $node['elements'] ) && is_array( $node['elements'] ) ) {
			$tree[ $i ]['elements'] = bbea_mcp_replace_settings( $node['elements'], $id, $settings );
		}
	}
	return $tree;
}

function bbea_mcp_save( $page, $tree, $element_id, $warnings ) {
	if ( is_wp_error( $tree ) ) {
		return $tree;
	}
	// true: never touch the live version of a published page.
	$saved = $page['mutator']->save_as_draft( $page['document'], $tree, true );
	if ( is_wp_error( $saved ) ) {
		return $saved;
	}
	if ( ! is_object( $saved ) ) {
		return new WP_Error( 'bbea_save_failed', 'Elementor could not save the page.' );
	}

	$post_id = (int) $page['document']->get_main_id();
	$staged = (int) $saved->get_post()->ID !== $post_id;
	$response = [
		'status'     => 'ok',
		'post_id'    => $post_id,
		'element_id' => $element_id,
		'staged'     => $staged,
		'edit_url'   => $page['document']->get_edit_url(),
		'warnings'   => $warnings,
	];
	if ( $staged ) {
		$response['note'] = 'This page is published, so the change is saved as a draft. Visitors see it after the page is published (elementor/publish-document, with the user\'s OK).';
	}

	// Tells an editor tab that has this page open that it is out of date.
	$sync = '\Elementor\Modules\Mcp\Utils\Editor_Sync_State';
	if ( is_callable( [ $sync, 'set_mcp_mutation' ] ) && is_callable( [ $sync, 'add_open_editor_notice' ] ) ) {
		call_user_func( [ $sync, 'set_mcp_mutation' ], $post_id );
		$response = call_user_func( [ $sync, 'add_open_editor_notice' ], $response, $post_id );
	}
	return $response;
}

// ---------------------------------------------------------------------------
// Widgets and their settings
// ---------------------------------------------------------------------------

function bbea_mcp_is_ours( $widget ) {
	return $widget instanceof \Elementor\Widget_Base && 0 === strpos( get_class( $widget ), 'BBEA_' );
}

function bbea_mcp_widget( $type ) {
	$widget = is_string( $type ) && '' !== $type ? \Elementor\Plugin::$instance->widgets_manager->get_widget_types( $type ) : null;
	if ( ! bbea_mcp_is_ours( $widget ) ) {
		return new WP_Error( 'bbea_unknown_widget', 'Not a B&B Media widget. Call bb-media/get-widgets for the list.' );
	}
	return $widget;
}

// The widget's own settings, plus four from the Advanced tab.
function bbea_mcp_controls( $widget ) {
	$stack = $widget->get_stack( false );
	// Outside the editor Elementor may keep style settings in their own list.
	$controls = ( isset( $stack['controls'] ) ? $stack['controls'] : [] ) + ( isset( $stack['style_controls'] ) ? $stack['style_controls'] : [] );

	$common = \Elementor\Plugin::$instance->widgets_manager->get_widget_types( 'common' );
	if ( $common ) {
		$stack = $common->get_stack( false );
		$shared = ( isset( $stack['controls'] ) ? $stack['controls'] : [] ) + ( isset( $stack['style_controls'] ) ? $stack['style_controls'] : [] );
		foreach ( [ '_margin', '_padding', '_element_id', '_css_classes' ] as $key ) {
			if ( isset( $shared[ $key ] ) ) {
				$controls[ $key ] = $shared[ $key ];
			}
		}
	}
	return $controls;
}

function bbea_mcp_is_setting( $control ) {
	$supported = [
		'text', 'textarea', 'wysiwyg', 'number', 'select', 'choose', 'switcher', 'popover_toggle', 'color', 'slider',
		'dimensions', 'media', 'gallery', 'icons', 'url', 'repeater', 'font', 'box_shadow', 'text_shadow', 'hover_animation',
	];
	return isset( $control['type'] ) && in_array( $control['type'], $supported, true );
}

function bbea_mcp_devices() {
	return array_keys( \Elementor\Plugin::$instance->breakpoints->get_active_breakpoints() );
}

// "columns" for "columns_tablet"; '' when the key isn't a per-device one.
function bbea_mcp_responsive_base( $key, $controls ) {
	foreach ( bbea_mcp_devices() as $device ) {
		$suffix = '_' . $device;
		$base = substr( $key, 0, -strlen( $suffix ) );
		if ( substr( $key, -strlen( $suffix ) ) === $suffix && isset( $controls[ $base ] ) && bbea_mcp_is_responsive( $controls[ $base ] ) ) {
			return $base;
		}
	}
	return '';
}

function bbea_mcp_is_responsive( $control ) {
	return ! empty( $control['is_responsive'] ) || isset( $control['responsive'] );
}

// Defaults that differ by device, e.g. [ 'mobile' => 1 ]. Elementor keeps them
// on the desktop control, or on one control per device, depending on the site.
function bbea_mcp_device_defaults( $key, $control, $controls ) {
	$defaults = [];
	if ( ! bbea_mcp_is_responsive( $control ) ) {
		return $defaults;
	}
	foreach ( bbea_mcp_devices() as $device ) {
		if ( isset( $control[ $device . '_default' ] ) ) {
			$default = $control[ $device . '_default' ];
		} elseif ( isset( $controls[ $key . '_' . $device ]['default'] ) ) {
			$default = $controls[ $key . '_' . $device ]['default'];
		} else {
			continue;
		}
		// Elementor fills in empty sizes for sliders and the like.
		if ( '' !== $default && [] !== $default && ! ( is_array( $default ) && '' === implode( '', array_filter( array_diff_key( $default, [ 'unit' => 1, 'isLinked' => 1 ] ), 'is_scalar' ) ) ) ) {
			$defaults[ $device ] = $default;
		}
	}
	return $defaults;
}

function bbea_mcp_describe( $control, $controls ) {
	$out = [ 'type' => $control['type'] ];
	if ( ! empty( $control['label'] ) ) {
		$out['label'] = wp_strip_all_tags( $control['label'] );
	}
	if ( ! empty( $control['section'] ) && ! empty( $controls[ $control['section'] ]['label'] ) ) {
		$out['section'] = wp_strip_all_tags( $controls[ $control['section'] ]['label'] );
	}
	if ( ! empty( $control['description'] ) ) {
		$out['description'] = wp_strip_all_tags( $control['description'] );
	}
	if ( ! empty( $control['options'] ) && is_array( $control['options'] ) ) {
		foreach ( $control['options'] as $value => $label ) {
			$out['options'][ (string) $value ] = is_array( $label ) ? ( isset( $label['title'] ) ? $label['title'] : '' ) : $label;
		}
		$out['options'] = (object) $out['options'];
	}
	if ( ! empty( $control['size_units'] ) ) {
		$out['units'] = array_values( $control['size_units'] );
	}
	if ( bbea_mcp_is_responsive( $control ) ) {
		$out['responsive'] = true;
	}
	if ( ! empty( $control['condition'] ) ) {
		$out['only_applies_when'] = $control['condition'];
	}
	if ( isset( $control['default'] ) && '' !== $control['default'] && [] !== $control['default'] ) {
		$out['default'] = $control['default'];
	}
	if ( 'repeater' === $control['type'] ) {
		$out['fields'] = [];
		foreach ( (array) $control['fields'] as $key => $field ) {
			if ( bbea_mcp_is_setting( $field ) ) {
				$out['fields'][ $key ] = bbea_mcp_describe( $field, [] );
			}
		}
	}
	return $out;
}

// The site's colors or fonts from Elementor's Site Settings.
function bbea_mcp_globals( $kind ) {
	$kit = \Elementor\Plugin::$instance->kits_manager->get_active_kit();
	$list = [];
	foreach ( [ 'system_', 'custom_' ] as $group ) {
		$items = $kit ? $kit->get_settings( $group . $kind ) : [];
		foreach ( is_array( $items ) ? $items : [] as $item ) {
			if ( empty( $item['_id'] ) ) {
				continue;
			}
			$entry = [ 'id' => $item['_id'], 'title' => isset( $item['title'] ) ? $item['title'] : '' ];
			if ( 'colors' === $kind ) {
				$entry['color'] = isset( $item['color'] ) ? $item['color'] : '';
			} else {
				$entry['font'] = isset( $item['typography_font_family'] ) ? $item['typography_font_family'] : '';
			}
			$list[] = $entry;
		}
	}
	return $list;
}

// Merges new values into saved settings. A value that doesn't fit is left out
// and explained in "warnings"; the rest still applies.
function bbea_mcp_apply( $widget, $settings, $new ) {
	$controls = bbea_mcp_controls( $widget );
	$globals = isset( $settings['__globals__'] ) && is_array( $settings['__globals__'] ) ? $settings['__globals__'] : [];
	$warnings = [];
	$changed = [];

	foreach ( $new as $key => $value ) {
		$key = (string) $key;
		$base = isset( $controls[ $key ] ) ? $key : bbea_mcp_responsive_base( $key, $controls );
		if ( '' === $base || ! bbea_mcp_is_setting( $controls[ $base ] ) ) {
			$warnings[] = sprintf( '"%s" is not a setting of this widget and was skipped.', $key );
			continue;
		}
		$control = $controls[ $base ];

		if ( null === $value ) {
			unset( $settings[ $key ], $globals[ $key ] );
			$changed[] = $key;
			continue;
		}

		if ( is_string( $value ) && 0 === strpos( $value, 'global:' ) ) {
			$kinds = [ 'color' => 'colors', 'popover_toggle' => 'typography' ];
			$kind = isset( $kinds[ $control['type'] ] ) ? $kinds[ $control['type'] ] : '';
			$id = substr( $value, 7 );
			if ( ! $kind || ! in_array( $id, wp_list_pluck( bbea_mcp_globals( $kind ), 'id' ), true ) ) {
				$warnings[] = sprintf( '"%s": no site color or font with id "%s" fits here; skipped.', $key, $id );
				continue;
			}
			$globals[ $key ] = 'globals/' . $kind . '?id=' . $id;
			$settings[ $key ] = '';
			$changed[] = $key;
			continue;
		}

		$clean = bbea_mcp_value( $control, $value, $key );
		$warnings = array_merge( $warnings, $clean['warnings'] );
		if ( $clean['ok'] ) {
			$settings[ $key ] = $clean['value'];
			unset( $globals[ $key ] );
			$changed[] = $key;
		}
	}

	if ( $globals ) {
		$settings['__globals__'] = $globals;
	} else {
		unset( $settings['__globals__'] );
	}

	// Saved but without effect, e.g. a font size while typography is off.
	$values = $settings;
	foreach ( $controls as $key => $control ) {
		if ( ! isset( $values[ $key ] ) && isset( $control['default'] ) ) {
			$values[ $key ] = $control['default'];
		}
	}
	foreach ( $changed as $key ) {
		$base = isset( $controls[ $key ] ) ? $key : bbea_mcp_responsive_base( $key, $controls );
		if ( isset( $settings[ $key ] ) && ! empty( $controls[ $base ]['condition'] ) && ! $widget->is_control_visible( $controls[ $base ], $values, $controls ) ) {
			$warnings[] = sprintf( '"%s" was saved but has no effect until: %s.', $key, wp_json_encode( $controls[ $base ]['condition'] ) );
		}
	}

	return [ 'settings' => $settings, 'warnings' => $warnings, 'changed' => $changed ];
}

function bbea_mcp_ok( $value, $warnings = [] ) {
	return [ 'ok' => true, 'value' => $value, 'warnings' => $warnings ];
}

function bbea_mcp_bad( $key, $expected ) {
	return [ 'ok' => false, 'value' => null, 'warnings' => [ sprintf( '"%s" was skipped: expected %s.', $key, $expected ) ] ];
}

// Turns a plain value into the format Elementor saves for that setting.
// Elementor strips unsafe HTML on save, as it does for the editor.
function bbea_mcp_value( $control, $value, $key ) {
	$type = $control['type'];

	switch ( $type ) {
		case 'text':
		case 'textarea':
		case 'wysiwyg':
			return is_scalar( $value ) ? bbea_mcp_ok( (string) $value ) : bbea_mcp_bad( $key, 'text' );

		case 'font':
			return is_string( $value ) && preg_match( '/^[\w \-]*$/u', $value ) ? bbea_mcp_ok( $value ) : bbea_mcp_bad( $key, 'one font name' );

		case 'hover_animation':
			return is_string( $value ) && preg_match( '/^[a-z0-9\-]*$/', $value ) ? bbea_mcp_ok( $value ) : bbea_mcp_bad( $key, 'an Elementor hover animation name, e.g. "grow"' );

		case 'number':
			return '' === $value || is_numeric( $value ) ? bbea_mcp_ok( '' === $value ? '' : $value + 0 ) : bbea_mcp_bad( $key, 'a number' );

		case 'select':
		case 'choose':
			if ( ! is_scalar( $value ) ) {
				return bbea_mcp_bad( $key, 'one of its options' );
			}
			$options = isset( $control['options'] ) && is_array( $control['options'] ) ? array_map( 'strval', array_keys( $control['options'] ) ) : [];
			if ( '' !== (string) $value && $options && ! in_array( (string) $value, $options, true ) ) {
				return bbea_mcp_bad( $key, 'one of: ' . implode( ', ', $options ) );
			}
			return bbea_mcp_ok( (string) $value );

		case 'switcher':
		case 'popover_toggle':
			$on = isset( $control['return_value'] ) ? $control['return_value'] : 'yes';
			if ( true === $value || $on === $value ) {
				return bbea_mcp_ok( $on );
			}
			return false === $value || '' === $value ? bbea_mcp_ok( '' ) : bbea_mcp_bad( $key, 'true or false' );

		case 'color':
			return bbea_mcp_is_color( $value ) ? bbea_mcp_ok( $value ) : bbea_mcp_bad( $key, 'a CSS color or "global:ID"' );

		case 'slider':
		case 'dimensions':
			return bbea_mcp_size( $control, $value, $key );

		case 'box_shadow':
		case 'text_shadow':
			if ( ! is_array( $value ) ) {
				return bbea_mcp_bad( $key, 'an object with horizontal, vertical, blur, spread and color' );
			}
			$shadow = [];
			foreach ( 'box_shadow' === $type ? [ 'horizontal', 'vertical', 'blur', 'spread' ] : [ 'horizontal', 'vertical', 'blur' ] as $part ) {
				$shadow[ $part ] = isset( $value[ $part ] ) && is_numeric( $value[ $part ] ) ? $value[ $part ] + 0 : 0;
			}
			$shadow['color'] = isset( $value['color'] ) && bbea_mcp_is_color( $value['color'] ) ? $value['color'] : 'rgba(0,0,0,0.5)';
			return bbea_mcp_ok( $shadow );

		case 'media':
			if ( '' === $value || ( is_array( $value ) && empty( $value['id'] ) && empty( $value['url'] ) ) ) {
				return bbea_mcp_ok( [ 'id' => '', 'url' => '' ] );
			}
			$image = bbea_mcp_image( $value );
			return $image ? bbea_mcp_ok( $image ) : bbea_mcp_bad( $key, 'the id of an image in the Media Library' );

		case 'gallery':
			if ( ! is_array( $value ) ) {
				return bbea_mcp_bad( $key, 'a list of Media Library image ids' );
			}
			$images = [];
			foreach ( $value as $item ) {
				$image = bbea_mcp_image( $item );
				if ( ! $image ) {
					return bbea_mcp_bad( $key, 'a list of Media Library image ids (one of them is not an image on this site)' );
				}
				$images[] = $image;
			}
			return bbea_mcp_ok( $images );

		case 'icons':
			if ( '' === $value || ( is_array( $value ) && empty( $value['value'] ) ) ) {
				return bbea_mcp_ok( [ 'value' => '', 'library' => '' ] );
			}
			$icon = is_array( $value ) ? $value['value'] : null;
			$library = is_array( $value ) && isset( $value['library'] ) ? $value['library'] : '';
			if ( 'svg' === $library && is_array( $icon ) ) {
				$image = bbea_mcp_image( $icon );
				return $image ? bbea_mcp_ok( [ 'value' => $image, 'library' => 'svg' ] ) : bbea_mcp_bad( $key, 'an SVG from the Media Library' );
			}
			if ( ! is_string( $icon ) || ! is_string( $library ) || ! preg_match( '/^[\w \-]+$/', $icon ) || ! preg_match( '/^[\w\-]+$/', $library ) ) {
				return bbea_mcp_bad( $key, '{ "value": "fas fa-arrow-right", "library": "fa-solid" }' );
			}
			return bbea_mcp_ok( [ 'value' => $icon, 'library' => $library ] );

		case 'url':
			$link = is_array( $value ) ? $value : [ 'url' => $value ];
			if ( ! isset( $link['url'] ) || ! is_string( $link['url'] ) ) {
				return bbea_mcp_bad( $key, 'a URL' );
			}
			$url = esc_url_raw( $link['url'] );
			if ( '' === $url && '' !== $link['url'] ) {
				return bbea_mcp_bad( $key, 'a valid URL' );
			}
			return bbea_mcp_ok( [
				'url'               => $url,
				'is_external'       => empty( $link['is_external'] ) ? '' : 'on',
				'nofollow'          => empty( $link['nofollow'] ) ? '' : 'on',
				'custom_attributes' => isset( $link['custom_attributes'] ) && is_string( $link['custom_attributes'] ) ? $link['custom_attributes'] : '',
			] );

		case 'repeater':
			return bbea_mcp_rows( $control, $value, $key );
	}

	return bbea_mcp_bad( $key, 'a setting type these tools support' );
}

function bbea_mcp_rows( $control, $value, $key ) {
	if ( ! is_array( $value ) || ( $value && array_keys( $value ) !== range( 0, count( $value ) - 1 ) ) ) {
		return bbea_mcp_bad( $key, 'a list of rows' );
	}
	$rows = [];
	$warnings = [];
	foreach ( $value as $i => $row ) {
		if ( ! is_array( $row ) ) {
			return bbea_mcp_bad( $key, 'every row to be an object' );
		}
		$id = isset( $row['_id'] ) && is_string( $row['_id'] ) && preg_match( '/^[a-z0-9]+$/i', $row['_id'] ) ? $row['_id'] : \Elementor\Utils::generate_random_string();
		$clean_row = [ '_id' => $id ];
		foreach ( $row as $field => $field_value ) {
			if ( '_id' === $field || null === $field_value ) {
				continue;
			}
			$name = $key . '[' . $i . '].' . $field;
			if ( ! isset( $control['fields'][ $field ] ) || ! bbea_mcp_is_setting( $control['fields'][ $field ] ) ) {
				// Elementor saves link options and the like next to the fields.
				if ( '__globals__' !== $field && '__dynamic__' !== $field ) {
					$warnings[] = sprintf( '"%s" is not a field of this list and was skipped.', $name );
				} elseif ( is_array( $field_value ) ) {
					$clean_row[ $field ] = $field_value;
				}
				continue;
			}
			$clean = bbea_mcp_value( $control['fields'][ $field ], $field_value, $name );
			$warnings = array_merge( $warnings, $clean['warnings'] );
			if ( $clean['ok'] ) {
				$clean_row[ $field ] = $clean['value'];
			}
		}
		$rows[] = $clean_row;
	}
	return bbea_mcp_ok( $rows, $warnings );
}

function bbea_mcp_size( $control, $value, $key ) {
	$is_box = 'dimensions' === $control['type'];
	$units = ! empty( $control['size_units'] ) ? array_values( $control['size_units'] ) : [];
	$unit = ! empty( $control['default']['unit'] ) ? $control['default']['unit'] : ( $units ? $units[0] : 'px' );
	$expected = $is_box ? 'a number or { top, right, bottom, left, unit }' : 'a number or { size, unit }';

	// "20px" works too.
	if ( is_string( $value ) && preg_match( '/^(-?[\d.]+)\s*([a-z%]*)$/i', trim( $value ), $match ) && is_numeric( $match[1] ) ) {
		$value = [ 'all' => $match[1] ] + ( '' !== $match[2] ? [ 'unit' => $match[2] ] : [] );
	} elseif ( '' === $value || is_int( $value ) || is_float( $value ) ) {
		$value = [ 'all' => $value ];
	} elseif ( ! is_array( $value ) ) {
		return bbea_mcp_bad( $key, $expected );
	}

	if ( isset( $value['unit'] ) && '' !== $value['unit'] ) {
		$unit = $value['unit'];
	}
	if ( ! is_string( $unit ) || ( $units && ! in_array( $unit, $units, true ) ) ) {
		return bbea_mcp_bad( $key, 'a unit from: ' . implode( ', ', $units ) );
	}

	$sides = $is_box ? [ 'top', 'right', 'bottom', 'left' ] : [ 'size' ];
	$out = [ 'unit' => $unit ];
	foreach ( $sides as $side ) {
		$number = isset( $value['all'] ) ? $value['all'] : ( isset( $value[ $side ] ) ? $value[ $side ] : '' );
		// The "custom" unit holds whole CSS values such as calc().
		$is_custom = 'custom' === $unit && is_string( $number ) && preg_match( '/^[\w\s.,%()+*\/\-]*$/', $number );
		if ( '' !== $number && ! is_numeric( $number ) && ! $is_custom ) {
			return bbea_mcp_bad( $key, $expected );
		}
		$out[ $side ] = $is_box ? (string) $number : ( is_numeric( $number ) ? $number + 0 : $number );
	}
	if ( $is_box ) {
		$out['isLinked'] = 1 === count( array_unique( [ $out['top'], $out['right'], $out['bottom'], $out['left'] ] ) );
	} else {
		$out['sizes'] = [];
	}
	return bbea_mcp_ok( $out );
}

function bbea_mcp_is_color( $value ) {
	return is_string( $value ) && ( '' === $value || preg_match( '/^(#[0-9a-f]{3,8}|[a-z]+|(rgb|hsl)a?\([\d\s.,%\/]+(deg)?[\d\s.,%\/]*\)|var\(--[\w\-]+\))$/i', $value ) );
}

// { id, url } for a Media Library image given as 123 or { "id": 123 }.
function bbea_mcp_image( $value ) {
	$id = is_array( $value ) ? ( isset( $value['id'] ) ? $value['id'] : 0 ) : $value;
	$id = is_numeric( $id ) ? (int) $id : 0;
	$mime = $id > 0 && 'attachment' === get_post_type( $id ) ? (string) get_post_mime_type( $id ) : '';
	return 0 === strpos( $mime, 'image/' ) ? [ 'id' => $id, 'url' => (string) wp_get_attachment_url( $id ) ] : null;
}
