<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Elementor\Controls_Manager;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Typography;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Widget_Base;

class BBEA_Project_Mosaic_Widget extends Widget_Base {

	public function get_name() {
		return 'bb-project-mosaic';
	}

	public function get_title() {
		return 'Project Mosaic';
	}

	public function get_icon() {
		return 'eicon-gallery-masonry';
	}

	public function get_categories() {
		return [ 'bb-media' ];
	}

	public function get_keywords() {
		return [ 'projects', 'portfolio', 'mosaic', 'gallery', 'grid', 'work', 'photos', 'bento' ];
	}

	public function get_style_depends() {
		return [ 'bb-project-mosaic' ];
	}

	private function image_size_options() {
		$sizes = [];
		foreach ( get_intermediate_image_sizes() as $size ) {
			$sizes[ $size ] = ucwords( str_replace( [ '_', '-' ], ' ', $size ) );
		}
		$sizes['full'] = 'Full';
		return $sizes;
	}

	private function tag_options() {
		return [
			'h2'   => 'H2',
			'h3'   => 'H3',
			'h4'   => 'H4',
			'h5'   => 'H5',
			'h6'   => 'H6',
			'div'  => 'div',
			'p'    => 'p',
			'span' => 'span',
		];
	}

	protected function register_controls() {

		$this->start_controls_section( 'section_tiles', [
			'label' => 'Projects',
		] );

		$repeater = new Repeater();

		$repeater->add_control( 'image', [
			'label'   => 'Image',
			'type'    => Controls_Manager::MEDIA,
			'default' => [ 'url' => Utils::get_placeholder_image_src() ],
			'dynamic' => [ 'active' => true ],
		] );

		$repeater->add_control( 'eyebrow', [
			'label'       => 'Category',
			'type'        => Controls_Manager::TEXT,
			'placeholder' => 'e.g. Structural · Built',
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );

		$repeater->add_control( 'title', [
			'label'       => 'Title',
			'type'        => Controls_Manager::TEXT,
			'default'     => 'Project name',
			'label_block' => true,
			'dynamic'     => [ 'active' => true ],
		] );

		$repeater->add_control( 'size', [
			'label'   => 'Tile Size',
			'type'    => Controls_Manager::SELECT,
			'default' => 'normal',
			'options' => [
				'normal' => 'Normal (1 × 1)',
				'wide'   => 'Wide (2 columns)',
				'tall'   => 'Tall (2 rows)',
				'large'  => 'Large (2 × 2)',
			],
		] );

		$repeater->add_control( 'position', [
			'label'   => 'Image Position',
			'type'    => Controls_Manager::SELECT,
			'default' => '',
			'options' => [
				''              => 'Default',
				'center center' => 'Center Center',
				'center top'    => 'Center Top',
				'center bottom' => 'Center Bottom',
				'left center'   => 'Left Center',
				'right center'  => 'Right Center',
			],
			'selectors' => [ '{{WRAPPER}} {{CURRENT_ITEM}} .bbpm-img' => 'object-position: {{VALUE}};' ],
		] );

		// Laid out like the reference design at 3 columns: each Wide tile
		// sits beside a Tall one, with two Normal tiles under the Wide one.
		$default = [];
		foreach ( [ 'wide', 'tall', 'normal', 'normal', 'wide', 'tall', 'normal', 'normal' ] as $size ) {
			$default[] = [ 'eyebrow' => 'Category · Built', 'title' => 'Project name', 'size' => $size ];
		}

		$this->add_control( 'tiles', [
			'label'       => 'Projects',
			'type'        => Controls_Manager::REPEATER,
			'fields'      => $repeater->get_controls(),
			'title_field' => '{{{ title }}} ({{{ size }}})',
			'default'     => $default,
		] );

		$this->add_control( 'image_size', [
			'label'   => 'Image Size',
			'type'    => Controls_Manager::SELECT,
			'default' => 'full',
			'options' => $this->image_size_options(),
			'description' => 'Full lets each browser pick a fitting size from the image\'s smaller copies.',
		] );

		$this->add_control( 'eyebrow_tag', [
			'label'   => 'Category HTML Tag',
			'type'    => Controls_Manager::SELECT,
			'default' => 'div',
			'options' => $this->tag_options(),
		] );

		$this->add_control( 'title_tag', [
			'label'   => 'Title HTML Tag',
			'type'    => Controls_Manager::SELECT,
			'default' => 'h3',
			'options' => $this->tag_options(),
		] );

		$this->add_control( 'caption_position', [
			'label'        => 'Text Position',
			'type'         => Controls_Manager::SELECT,
			'default'      => 'over',
			'options'      => [
				'over'  => 'Over the image',
				'below' => 'Below the image (card)',
			],
			'prefix_class' => 'bbpm-caption-',
		] );

		$this->add_control( 'lightbox', [
			'label'        => 'Open in Lightbox',
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
			'description'  => 'Clicking a project shows its image full size.',
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_layout', [
			'label' => 'Layout',
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'columns', [
			'label'          => 'Columns',
			'type'           => Controls_Manager::NUMBER,
			'min'            => 1,
			'max'            => 6,
			'step'           => 1,
			'default'        => 3,
			'tablet_default' => 2,
			'mobile_default' => 1,
			'selectors'      => [ '{{WRAPPER}} .bbpm' => 'grid-template-columns: repeat({{VALUE}}, minmax(0, 1fr));' ],
		] );

		$this->add_responsive_control( 'row_height', [
			'label'          => 'Row Height',
			'type'           => Controls_Manager::SLIDER,
			'size_units'     => [ 'px', 'vh', 'rem' ],
			'range'          => [ 'px' => [ 'min' => 100, 'max' => 800 ] ],
			'default'        => [ 'unit' => 'px', 'size' => 360 ],
			'tablet_default' => [ 'unit' => 'px', 'size' => 300 ],
			'mobile_default' => [ 'unit' => 'px', 'size' => 260 ],
			'description'    => 'A Tall tile is two rows plus the gap.',
			'selectors'      => [ '{{WRAPPER}} .bbpm' => 'grid-auto-rows: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_responsive_control( 'gap', [
			'label'      => 'Gap',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 80 ] ],
			'default'    => [ 'unit' => 'px', 'size' => 18 ],
			'selectors'  => [ '{{WRAPPER}} .bbpm' => 'gap: {{SIZE}}{{UNIT}};' ],
		] );

		// Wide and Large tiles need at least 2 columns, so phones (1 column)
		// show every tile the same size by default.
		$this->add_responsive_control( 'tile_sizes', [
			'label'                => 'Tile Sizes',
			'type'                 => Controls_Manager::SELECT,
			'default'              => 'sizes',
			'tablet_default'       => 'sizes',
			'mobile_default'       => 'equal',
			'options'              => [
				'sizes' => 'Use each tile\'s size',
				'equal' => 'All the same size',
			],
			'selectors_dictionary' => [
				'sizes' => 'grid-column: span var(--bbpm-cols, 1); grid-row: span var(--bbpm-rows, 1);',
				'equal' => 'grid-column: auto; grid-row: auto;',
			],
			'selectors'            => [ '{{WRAPPER}} .bbpm-tile' => '{{VALUE}}' ],
		] );

		$this->add_control( 'dense', [
			'label'        => 'Fill Gaps',
			'type'         => Controls_Manager::SWITCHER,
			'default'      => 'yes',
			'return_value' => 'yes',
			'description'  => 'Lets a later tile move up into an empty spot. Turn off to keep tiles strictly in list order.',
			'selectors'    => [ '{{WRAPPER}} .bbpm' => 'grid-auto-flow: row dense;' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_tile', [
			'label' => 'Tile',
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'tile_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .bbpm-inner' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'tile_bg', [
			'label'       => 'Background',
			'type'        => Controls_Manager::COLOR,
			'description' => 'Shows while images load, and behind the card when the text is below the image.',
			'selectors'   => [ '{{WRAPPER}} .bbpm-inner' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'tile_border',
			'selector' => '{{WRAPPER}} .bbpm-inner',
		] );

		$this->add_responsive_control( 'tile_padding', [
			'label'      => 'Padding',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem', '%' ],
			'selectors'  => [ '{{WRAPPER}} .bbpm-inner' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'image_heading', [
			'label'     => 'Image',
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_responsive_control( 'image_fit', [
			'label'       => 'Fit',
			'type'        => Controls_Manager::SELECT,
			'default'     => '',
			'options'     => [
				''        => 'Fill the tile (crop)',
				'contain' => 'Show the whole image',
			],
			'description' => 'Show the whole image suits drawings and plans.',
			'selectors'   => [ '{{WRAPPER}} .bbpm .bbpm-inner .bbpm-img' => 'object-fit: {{VALUE}};' ],
		] );

		$this->add_control( 'image_bg', [
			'label'     => 'Background',
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'image_fit' => 'contain' ],
			'selectors' => [ '{{WRAPPER}} .bbpm-media' => 'background-color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Border::get_type(), [
			'name'     => 'image_border',
			'selector' => '{{WRAPPER}} .bbpm-media',
		] );

		$this->add_responsive_control( 'image_radius', [
			'label'      => 'Border Radius',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', '%', 'em' ],
			'selectors'  => [ '{{WRAPPER}} .bbpm-media' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'shade_heading', [
			'label'     => 'Shade Behind Text',
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
			'condition' => [ 'caption_position' => 'over' ],
		] );

		$this->add_control( 'shade_color', [
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'caption_position' => 'over' ],
			'selectors' => [ '{{WRAPPER}} .bbpm' => '--bbpm-shade: {{VALUE}};' ],
		] );

		$this->add_responsive_control( 'shade_height', [
			'label'      => 'Height',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ '%' ],
			'range'      => [ '%' => [ 'min' => 0, 'max' => 100 ] ],
			'condition'  => [ 'caption_position' => 'over' ],
			'selectors'  => [ '{{WRAPPER}} .bbpm' => '--bbpm-shade-height: {{SIZE}}%;' ],
		] );

		$this->add_control( 'hover_zoom', [
			'label'        => 'Zoom Image on Hover',
			'type'         => Controls_Manager::SWITCHER,
			'default'      => '',
			'return_value' => 'yes',
			'separator'    => 'before',
			'prefix_class' => 'bbpm-zoom-',
		] );

		$this->add_control( 'focus_color', [
			'label'     => 'Focus Outline Color',
			'type'      => Controls_Manager::COLOR,
			'condition' => [ 'lightbox' => 'yes' ],
			'selectors' => [ '{{WRAPPER}} .bbpm-inner:focus-visible' => 'outline-color: {{VALUE}};' ],
		] );

		$this->end_controls_section();

		$this->start_controls_section( 'section_style_caption', [
			'label' => 'Text',
			'tab'   => Controls_Manager::TAB_STYLE,
		] );

		$this->add_responsive_control( 'caption_padding', [
			'label'      => 'Padding',
			'type'       => Controls_Manager::DIMENSIONS,
			'size_units' => [ 'px', 'em', 'rem' ],
			'selectors'  => [ '{{WRAPPER}} .bbpm-caption' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};' ],
		] );

		$this->add_control( 'eyebrow_heading', [
			'label'     => 'Category',
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'eyebrow_color', [
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .bbpm .bbpm-eyebrow' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'eyebrow_typography',
			'selector'       => '{{WRAPPER}} .bbpm .bbpm-eyebrow',
			'fields_options' => [
				'typography'     => [ 'default' => 'custom' ],
				'font_size'      => [ 'default' => [ 'unit' => 'px', 'size' => 13 ] ],
				'font_weight'    => [ 'default' => '500' ],
				'text_transform' => [ 'default' => 'uppercase' ],
				'letter_spacing' => [ 'default' => [ 'unit' => 'px', 'size' => 2 ] ],
				'line_height'    => [ 'default' => [ 'unit' => 'em', 'size' => 1.3 ] ],
			],
		] );

		$this->add_responsive_control( 'eyebrow_spacing', [
			'label'      => 'Space Below',
			'type'       => Controls_Manager::SLIDER,
			'size_units' => [ 'px', 'em', 'rem' ],
			'range'      => [ 'px' => [ 'min' => 0, 'max' => 40 ] ],
			'selectors'  => [ '{{WRAPPER}} .bbpm .bbpm-eyebrow' => 'margin-bottom: {{SIZE}}{{UNIT}};' ],
		] );

		$this->add_control( 'title_heading', [
			'label'     => 'Title',
			'type'      => Controls_Manager::HEADING,
			'separator' => 'before',
		] );

		$this->add_control( 'title_color', [
			'label'     => 'Color',
			'type'      => Controls_Manager::COLOR,
			'selectors' => [ '{{WRAPPER}} .bbpm .bbpm-title' => 'color: {{VALUE}};' ],
		] );

		$this->add_group_control( Group_Control_Typography::get_type(), [
			'name'           => 'title_typography',
			'selector'       => '{{WRAPPER}} .bbpm .bbpm-title',
			'fields_options' => [
				'typography'  => [ 'default' => 'custom' ],
				'font_size'   => [
					'default'        => [ 'unit' => 'px', 'size' => 20 ],
					'mobile_default' => [ 'unit' => 'px', 'size' => 18 ],
				],
				'font_weight' => [ 'default' => '600' ],
				'line_height' => [ 'default' => [ 'unit' => 'em', 'size' => 1.25 ] ],
			],
		] );

		$this->end_controls_section();
	}

	protected function render() {
		$s     = $this->get_settings_for_display();
		$tiles = ! empty( $s['tiles'] ) ? $s['tiles'] : [];

		if ( ! $tiles ) {
			return;
		}

		$eyebrow_tag = Utils::validate_html_tag( $s['eyebrow_tag'] );
		$title_tag   = Utils::validate_html_tag( $s['title_tag'] );
		$lightbox    = 'yes' === $s['lightbox'];
		$sizes       = [ 'normal', 'wide', 'tall', 'large' ];
		?>
		<div class="bbpm" role="list">
			<?php foreach ( $tiles as $i => $t ) : ?>
				<?php
				$eyebrow = isset( $t['eyebrow'] ) ? trim( (string) $t['eyebrow'] ) : '';
				$title   = isset( $t['title'] ) ? trim( (string) $t['title'] ) : '';
				$size    = isset( $t['size'] ) && in_array( $t['size'], $sizes, true ) ? $t['size'] : 'normal';
				$image   = isset( $t['image'] ) ? $t['image'] : [];
				$img     = $this->image_html( $image, $s['image_size'], $title );
				$class   = 'bbpm-tile bbpm-tile--' . $size . ' elementor-repeater-item-' . ( isset( $t['_id'] ) ? $t['_id'] : '' );

				$key = 'inner_' . $i;
				$this->add_render_attribute( $key, 'class', 'bbpm-inner' );
				$full = '';
				if ( $lightbox ) {
					$full = ! empty( $image['id'] ) ? wp_get_attachment_image_url( $image['id'], 'full' ) : '';
					$full = $full ? $full : ( ! empty( $image['url'] ) ? $image['url'] : '' );
				}
				if ( $full ) {
					$this->add_render_attribute( $key, [
						'href'                              => esc_url( $full ),
						'data-elementor-open-lightbox'      => 'yes',
						'data-elementor-lightbox-slideshow' => 'bbpm-' . $this->get_id(),
						'data-elementor-lightbox-title'     => $title,
					] );
				}
				$inner_tag = $full ? 'a' : 'div';
				?>
				<div class="<?php echo esc_attr( $class ); ?>" role="listitem">
					<<?php echo $inner_tag; ?> <?php $this->print_render_attribute_string( $key ); ?>>
						<div class="bbpm-media"><?php echo $img; ?></div>
						<?php if ( '' !== $eyebrow || '' !== $title ) : ?>
							<div class="bbpm-caption">
								<?php if ( '' !== $eyebrow ) : ?>
									<<?php echo $eyebrow_tag; ?> class="bbpm-eyebrow"><?php echo esc_html( $eyebrow ); ?></<?php echo $eyebrow_tag; ?>>
								<?php endif; ?>
								<?php if ( '' !== $title ) : ?>
									<<?php echo $title_tag; ?> class="bbpm-title"><?php echo esc_html( $title ); ?></<?php echo $title_tag; ?>>
								<?php endif; ?>
							</div>
						<?php endif; ?>
					</<?php echo $inner_tag; ?>>
				</div>
			<?php endforeach; ?>
		</div>
		<?php
	}

	// The caption already names the project, so an image without its own alt
	// text is treated as decorative rather than repeating the title.
	private function image_html( $image, $size, $title ) {
		$sizes_attr = '(max-width: 767px) 100vw, (max-width: 1024px) 100vw, 67vw';

		if ( ! empty( $image['id'] ) ) {
			$own  = trim( (string) get_post_meta( $image['id'], '_wp_attachment_image_alt', true ) );
			$html = wp_get_attachment_image( $image['id'], $size, false, [
				'class'   => 'bbpm-img',
				'alt'     => $own,
				'loading' => 'lazy',
				'sizes'   => $sizes_attr,
			] );
			if ( $html ) {
				return $html;
			}
		}
		if ( ! empty( $image['url'] ) ) {
			return sprintf( '<img class="bbpm-img" src="%s" alt="" loading="lazy">', esc_url( $image['url'] ) );
		}
		return '';
	}
}
