<?php
/**
 * Per-slide settings for header images (ADR-0016).
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Header_Slides
 *
 * Customizer → Header Slides: one section per header image with its title, subtitle, text and
 * slide fields (ADR-0018). Values live on the attachment. Pro adds fields through the
 * `fold_header_slide_fields` filter.
 */
final class Header_Slides {

	/**
	 * Meta key prefix of slide settings.
	 */
	const META_PREFIX = '_fold_slide_';

	/**
	 * Values changed in the Customizer preview: attachment ID => key => value.
	 *
	 * @var array<int, array<string, string>>
	 */
	private static $preview_values = array();

	/**
	 * Registers the Customizer hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_action( 'customize_register', array( $this, 'register_customizer' ), 20, 1 );
		add_filter( 'customize_dynamic_setting_args', array( $this, 'dynamic_setting_args' ), 10, 2 );
		add_filter( 'customize_dynamic_setting_class', array( $this, 'dynamic_setting_class' ), 10, 2 );
		add_action( 'customize_controls_enqueue_scripts', array( $this, 'enqueue_controls' ) );
	}

	/**
	 * Theme mod with the slide list: attachment IDs, comma separated, in slide order (ADR-0020).
	 */
	const THEME_MOD = 'fold_header_slides';

	/**
	 * Header images uploaded in Header Media, used as slides until the slide list is edited.
	 *
	 * @return array<int, int>
	 */
	public static function get_legacy_ids(): array {
		$ids = array();
		foreach ( get_uploaded_header_images() as $header_image ) {
			if ( is_array( $header_image ) && ! empty( $header_image['attachment_id'] ) ) {
				$ids[] = (int) $header_image['attachment_id'];
			}
		}
		return array_values( array_filter( $ids, array( __CLASS__, 'is_slide_image' ) ) );
	}

	/**
	 * Slide attachment IDs in order.
	 *
	 * @return array<int, int>
	 */
	public static function get_slide_ids(): array {
		$list = get_theme_mod( self::THEME_MOD, null );
		if ( ! is_string( $list ) ) {
			return self::get_legacy_ids();
		}
		return self::parse_ids( $list );
	}

	/**
	 * Attachment ID of a header background URL. Only URLs under the uploads folder can be attachments, so
	 * other URLs (the bundled theme image) skip the unindexed postmeta lookup of attachment_url_to_postid().
	 *
	 * @param string $url Image URL.
	 * @return int Attachment ID, or 0.
	 */
	public static function background_attachment_id( string $url ): int {
		$uploads = wp_get_upload_dir();
		$base    = isset( $uploads['baseurl'] ) && is_string( $uploads['baseurl'] ) ? preg_replace( '#^https?:#i', '', $uploads['baseurl'] ) : '';
		$path    = preg_replace( '#^https?:#i', '', $url );
		if ( ! is_string( $base ) || '' === $base || ! is_string( $path ) || 0 !== strpos( $path, trailingslashit( $base ) ) ) {
			return 0;
		}
		return (int) attachment_url_to_postid( $url );
	}

	/**
	 * Parses and validates a comma separated ID list.
	 *
	 * @param string $list IDs.
	 * @return array<int, int>
	 */
	private static function parse_ids( string $list ): array {
		$ids = array_unique( array_map( 'absint', explode( ',', $list ) ) );
		return array_values( array_filter( $ids, array( __CLASS__, 'is_slide_image' ) ) );
	}

	/**
	 * Sanitizes the slide list.
	 *
	 * @param mixed $value Value.
	 * @return string
	 */
	public static function sanitize_slide_list( $value ): string {
		return is_string( $value ) ? implode( ',', self::parse_ids( $value ) ) : '';
	}

	/**
	 * Whether an attachment can be a slide (an existing image).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public static function is_slide_image( int $attachment_id ): bool {
		return 0 < $attachment_id && wp_attachment_is_image( $attachment_id );
	}

	/**
	 * Content fields stored in the attachment post: key => post field.
	 *
	 * @return array<string, string>
	 */
	private static function get_content_fields(): array {
		return array(
			'title'    => 'post_title',
			'subtitle' => 'post_excerpt',
			'text'     => 'post_content',
		);
	}

	/**
	 * Slide fields: key => type, label, default, choices.
	 *
	 * Types: url, checkbox, select, text, number, color.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_fields(): array {
		$fields = array(
			'link'    => array(
				'type'    => 'url',
				'label'   => __( 'Slide title link', 'fold' ),
				'help'    => __( 'Address the slide title opens. Leave empty for no link.', 'fold' ),
				'default' => '',
			),
			'new_tab' => array(
				'type'    => 'checkbox',
				'label'   => __( 'Open link in new tab', 'fold' ),
				'default' => '',
			),
			'align'   => array(
				'type'    => 'select',
				'label'   => __( 'Slide text alignment', 'fold' ),
				'default' => 'center',
				'choices' => array(
					'start'  => __( 'Start', 'fold' ),
					'center' => __( 'Center', 'fold' ),
					'end'    => __( 'End', 'fold' ),
				),
			),
		);
		/**
		 * Filters the header slide fields.
		 *
		 * @param array<string, array<string, mixed>> $fields Fields keyed by setting name.
		 */
		$filtered = apply_filters( 'fold_header_slide_fields', $fields );
		return is_array( $filtered ) ? $filtered : $fields;
	}

	/**
	 * Fields of a slide in the Customizer: content fields, then slide fields.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_customizer_fields(): array {
		return array(
			'title'    => array(
				'type'  => 'text',
				'label' => __( 'Title', 'fold' ),
			),
			'subtitle' => array(
				'type'  => 'text',
				'label' => __( 'Subtitle', 'fold' ),
			),
			'text'     => array(
				'type'  => 'textarea',
				'label' => __( 'Text', 'fold' ),
			),
		) + self::get_fields();
	}

	/**
	 * Arguments of a slide field setting.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $key           Field key.
	 * @return array<string, mixed>
	 */
	private static function setting_args( int $attachment_id, string $key ): array {
		$fields = self::get_customizer_fields();
		$field  = $fields[ $key ];
		return array(
			'attachment_id'     => $attachment_id,
			'field_key'         => $key,
			'type'              => 'fold_slide',
			'capability'        => 'edit_theme_options',
			'transport'         => 'refresh',
			'default'           => isset( $field['default'] ) ? (string) $field['default'] : '',
			'sanitize_callback' => array( __CLASS__, 'sanitize_setting' ),
		);
	}

	/**
	 * Sanitize callback of a slide field setting (the field comes from the setting).
	 *
	 * @param mixed                     $value   Value.
	 * @param \WP_Customize_Setting|null $setting Setting being sanitized.
	 * @return string
	 */
	public static function sanitize_setting( $value, $setting = null ): string {
		$key    = $setting instanceof Customize_Slide_Setting ? $setting->field_key : '';
		$fields = self::get_customizer_fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return '';
		}
		return self::sanitize_field( $key, $fields[ $key ], $value );
	}

	/**
	 * Parses a slide setting ID: fold_slide[<ID>][<key>].
	 *
	 * @param string $setting_id Setting ID.
	 * @return array{0: int, 1: string}|null
	 */
	private static function parse_setting_id( string $setting_id ): ?array {
		if ( 1 !== preg_match( '/\Afold_slide\[(\d+)\]\[([a-z_]+)\]\z/', $setting_id, $matches ) ) {
			return null;
		}
		$fields = self::get_customizer_fields();
		if ( ! isset( $fields[ $matches[2] ] ) || ! self::is_slide_image( (int) $matches[1] ) ) {
			return null;
		}
		return array( (int) $matches[1], $matches[2] );
	}

	/**
	 * Recognizes settings of slides added in this Customizer session.
	 *
	 * @param false|array<string, mixed> $args       Setting args.
	 * @param string                     $setting_id Setting ID.
	 * @return false|array<string, mixed>
	 */
	public function dynamic_setting_args( $args, $setting_id ) {
		$parsed = is_string( $setting_id ) ? self::parse_setting_id( $setting_id ) : null;
		return null === $parsed ? $args : self::setting_args( $parsed[0], $parsed[1] );
	}

	/**
	 * Setting class of slide settings added in this Customizer session.
	 *
	 * @param string $setting_class Setting class.
	 * @param string $setting_id    Setting ID.
	 * @return string
	 */
	public function dynamic_setting_class( $setting_class, $setting_id ) {
		return is_string( $setting_id ) && null !== self::parse_setting_id( $setting_id ) ? Customize_Slide_Setting::class : $setting_class;
	}

	/**
	 * Data of one slide for the Customizer script.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, mixed>
	 */
	private static function slide_data( int $attachment_id ): array {
		$thumbnail = wp_get_attachment_image_url( $attachment_id, 'medium' );
		$values    = array();
		foreach ( array_keys( self::get_customizer_fields() ) as $key ) {
			$values[ $key ] = self::get_raw_value( $attachment_id, $key );
		}
		return array(
			'id'     => $attachment_id,
			'thumb'  => is_string( $thumbnail ) ? $thumbnail : '',
			'values' => $values,
		);
	}

	/**
	 * Loads the slide list script in the Customizer.
	 *
	 * @return void
	 */
	public function enqueue_controls(): void {
		$version = wp_get_theme( get_template() )->get( 'Version' );
		wp_enqueue_media();
		wp_enqueue_script( 'fold-customize-header-slides', Asset_Path::template_uri( '/assets/js/customize-header-slides.js' ), array( 'customize-controls', 'media-views' ), is_string( $version ) ? $version : null, true );
		wp_enqueue_style( 'fold-customize-header-slides', Asset_Path::template_uri( '/assets/css/customize-header-slides.css' ), array(), is_string( $version ) ? $version : null );
		$slides = array();
		$ids    = self::get_slide_ids();
		foreach ( array_unique( array_merge( $ids, self::get_legacy_ids() ) ) as $attachment_id ) {
			$slides[ (string) $attachment_id ] = self::slide_data( $attachment_id );
		}
		$fields = array();
		foreach ( self::get_customizer_fields() as $key => $field ) {
			$field['key'] = $key;
			$fields[]     = $field;
		}
		$data = array(
			'panel'           => 'fold-header-slides',
			'setting'         => self::THEME_MOD,
			'slides'          => $slides,
			'fields'          => $fields,
			'l10n'            => array(
				/* translators: 1: slide number, 2: slide title */
				'slideTitle' => __( 'Slide %1$d: %2$s', 'fold' ),
				'add'        => __( 'Add slides', 'fold' ),
				'choose'     => __( 'Choose slide images', 'fold' ),
				'drag'       => __( 'Drag to reorder', 'fold' ),
				'moveUp'     => __( 'Move up', 'fold' ),
				'moveDown'   => __( 'Move down', 'fold' ),
				'remove'     => __( 'Remove from slider', 'fold' ),
				'edit'       => __( 'Edit slide', 'fold' ),
				'empty'      => __( 'No slides yet.', 'fold' ),
				'untitled'   => __( '(no title)', 'fold' ),
			),
		);
		wp_add_inline_script( 'fold-customize-header-slides', 'window.foldHeaderSlides = ' . wp_json_encode( $data ) . ';', 'before' );
	}

	/**
	 * Adds the Header Slides panel: the slide list, then one section per slide.
	 *
	 * @param \WP_Customize_Manager $wp_customize Customizer.
	 * @return void
	 */
	public function register_customizer( $wp_customize ): void {
		if ( ! $wp_customize instanceof \WP_Customize_Manager ) {
			return;
		}
		$wp_customize->add_panel(
			'fold-header-slides',
			array(
				'title'       => esc_html__( 'Header Slides', 'fold' ),
				'description' => esc_html__( 'Add, remove and order the header slides, and edit the text, link and layout of each one. The slider shows on the home page when there are two or more slides.', 'fold' ),
				'priority'    => 61,
			)
		);
		$wp_customize->add_section(
			'fold-header-slides-list',
			array(
				'title'    => esc_html__( 'Manage slides', 'fold' ),
				'panel'    => 'fold-header-slides',
				'priority' => 0,
			)
		);
		$wp_customize->add_setting(
			self::THEME_MOD,
			array(
				'type'              => 'theme_mod',
				'capability'        => 'edit_theme_options',
				'transport'         => 'refresh',
				'default'           => implode( ',', self::get_legacy_ids() ),
				'sanitize_callback' => array( __CLASS__, 'sanitize_slide_list' ),
			)
		);
		$wp_customize->add_control(
			self::THEME_MOD,
			array(
				'label'       => esc_html__( 'Slides', 'fold' ),
				'description' => esc_html__( 'Removing a slide does not delete the image from the Media Library.', 'fold' ),
				'section'     => 'fold-header-slides-list',
				'settings'    => self::THEME_MOD,
				'type'        => 'hidden',
			)
		);
		$slide_ids = self::get_slide_ids();
		$counter   = 0;
		foreach ( $slide_ids as $attachment_id ) {
			++$counter;
			$section = 'fold-header-slide-' . $attachment_id;
			$wp_customize->add_section(
				$section,
				array(
					/* translators: 1: slide number, 2: slide title */
					'title'    => sprintf( esc_html__( 'Slide %1$d: %2$s', 'fold' ), $counter, wp_strip_all_tags( get_the_title( $attachment_id ) ) ),
					'panel'           => 'fold-header-slides',
					'priority'        => $counter,
					// Hidden in the preview once the slide is removed from the list.
					'active_callback' => static function () use ( $attachment_id ) {
						return in_array( $attachment_id, Header_Slides::get_slide_ids(), true );
					},
				)
			);
			$priority = 0;
			foreach ( self::get_customizer_fields() as $key => $field ) {
				$setting_id = 'fold_slide[' . $attachment_id . '][' . $key . ']';
				$type       = isset( $field['type'] ) ? (string) $field['type'] : 'text';
				$wp_customize->add_setting(
					new Customize_Slide_Setting(
						$wp_customize,
						$setting_id,
						array(
							'sanitize_callback' => array( __CLASS__, 'sanitize_setting' ),
						) + self::setting_args( $attachment_id, $key )
					)
				);
				$control_args = array(
					'label'       => isset( $field['label'] ) ? (string) $field['label'] : $key,
					'description' => isset( $field['help'] ) ? (string) $field['help'] : '',
					'section'     => $section,
					'settings'    => $setting_id,
					'priority'    => ++$priority,
				);
				if ( 'color' === $type ) {
					$wp_customize->add_control( new \WP_Customize_Color_Control( $wp_customize, $setting_id, $control_args ) );
					continue;
				}
				$control_args['type'] = in_array( $type, array( 'text', 'textarea', 'url', 'checkbox', 'select', 'number' ), true ) ? $type : 'text';
				if ( 'select' === $type && isset( $field['choices'] ) && is_array( $field['choices'] ) ) {
					$control_args['choices'] = $field['choices'];
				}
				if ( 'number' === $type ) {
					$control_args['input_attrs'] = array(
						'min'  => isset( $field['min'] ) ? (int) $field['min'] : 0,
						'max'  => isset( $field['max'] ) ? (int) $field['max'] : 100,
						'step' => 1,
						'dir'  => 'ltr',
					);
				}
				if ( 'url' === $type ) {
					$control_args['input_attrs'] = array( 'dir' => 'ltr' );
				}
				$wp_customize->add_control( $setting_id, $control_args );
			}//end foreach
		}//end foreach
	}

	/**
	 * Stored value of one field, as the Customizer shows it.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $key           Field key.
	 * @return string
	 */
	public static function get_raw_value( int $attachment_id, string $key ): string {
		$content_fields = self::get_content_fields();
		if ( isset( $content_fields[ $key ] ) ) {
			$post = get_post( $attachment_id );
			return $post instanceof \WP_Post ? (string) $post->{$content_fields[ $key ]} : '';
		}
		$settings = self::get_settings( $attachment_id, false );
		return isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
	}

	/**
	 * Records a value changed in the Customizer preview.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $key           Field key.
	 * @param string $value         Value.
	 * @return void
	 */
	public static function set_preview_value( int $attachment_id, string $key, string $value ): void {
		self::$preview_values[ $attachment_id ][ $key ] = $value;
	}

	/**
	 * Saves one field on the attachment.
	 *
	 * @param int    $attachment_id Attachment ID.
	 * @param string $key           Field key.
	 * @param string $value         Sanitized value.
	 * @return bool
	 */
	public static function save_value( int $attachment_id, string $key, string $value ): bool {
		if ( ! self::is_slide_image( $attachment_id ) ) {
			return false;
		}
		$content_fields = self::get_content_fields();
		if ( isset( $content_fields[ $key ] ) ) {
			$result = wp_update_post(
				array(
					'ID'                     => $attachment_id,
					$content_fields[ $key ] => $value,
				),
				true
			);
			return ! is_wp_error( $result );
		}
		$fields = self::get_fields();
		if ( ! isset( $fields[ $key ] ) ) {
			return false;
		}
		$default = isset( $fields[ $key ]['default'] ) ? (string) $fields[ $key ]['default'] : '';
		if ( '' === $value || $value === $default ) {
			delete_post_meta( $attachment_id, self::META_PREFIX . $key );
		} else {
			update_post_meta( $attachment_id, self::META_PREFIX . $key, $value );
		}
		return true;
	}

	/**
	 * Sanitizes one field value for the Customizer.
	 *
	 * @param string               $key   Field key.
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Value.
	 * @return string
	 */
	public static function sanitize_field( string $key, array $field, $value ): string {
		$type = isset( $field['type'] ) ? (string) $field['type'] : 'text';
		if ( 'checkbox' === $type ) {
			return ( true === $value || '1' === $value || 1 === $value ) ? '1' : '';
		}
		if ( 'textarea' === $type ) {
			return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : '';
		}
		unset( $key );
		return self::sanitize( $field, is_scalar( $value ) ? (string) $value : '' );
	}

	/**
	 * Sanitizes one field value.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Submitted value.
	 * @return string
	 */
	private static function sanitize( array $field, $value ): string {
		$value = is_scalar( $value ) ? trim( (string) $value ) : '';
		$type  = isset( $field['type'] ) ? (string) $field['type'] : 'text';
		switch ( $type ) {
			case 'url':
				return '' === $value ? '' : esc_url_raw( $value, array( 'http', 'https' ) );
			case 'checkbox':
				return '1' === $value ? '1' : '';
			case 'select':
				$choices = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
				return array_key_exists( $value, $choices ) ? $value : '';
			case 'number':
				if ( '' === $value || ! is_numeric( $value ) ) {
					return '';
				}
				$min = isset( $field['min'] ) ? (int) $field['min'] : 0;
				$max = isset( $field['max'] ) ? (int) $field['max'] : 100;
				return (string) max( $min, min( $max, (int) $value ) );
			case 'color':
				$color = sanitize_hex_color( $value );
				return is_string( $color ) ? $color : '';
			default:
				return sanitize_text_field( $value );
		}
	}

	/**
	 * Settings of a slide, with defaults, Customizer preview values and the legacy alt link (ADR-0016).
	 *
	 * @param int  $attachment_id Attachment ID.
	 * @param bool $resolve       Add `title`, `subtitle`, `text` and `alt`, and apply the legacy alt link.
	 * @return array<string, string>
	 */
	public static function get_settings( int $attachment_id, bool $resolve = true ): array {
		$preview  = isset( self::$preview_values[ $attachment_id ] ) ? self::$preview_values[ $attachment_id ] : array();
		$settings = array();
		foreach ( self::get_fields() as $key => $field ) {
			if ( array_key_exists( $key, $preview ) ) {
				$settings[ $key ] = '' !== $preview[ $key ] ? $preview[ $key ] : ( isset( $field['default'] ) ? (string) $field['default'] : '' );
				continue;
			}
			$stored           = get_post_meta( $attachment_id, self::META_PREFIX . $key, true );
			$settings[ $key ] = is_string( $stored ) && '' !== $stored ? $stored : ( isset( $field['default'] ) ? (string) $field['default'] : '' );
		}
		$alt        = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		$alt_is_url = '' !== $alt && 1 === preg_match( '#\Ahttps?://\S+\z#i', $alt ) && '' !== esc_url_raw( $alt, array( 'http', 'https' ) );
		// Sites put the slide title link in the image alt field before these fields existed.
		if ( $alt_is_url && '' === $settings['link'] && ! array_key_exists( 'link', $preview ) ) {
			$settings['link'] = $alt;
		}
		if ( ! $resolve ) {
			return $settings;
		}
		$post = get_post( $attachment_id );
		foreach ( self::get_content_fields() as $key => $post_field ) {
			$settings[ $key ] = array_key_exists( $key, $preview ) ? $preview[ $key ] : ( $post instanceof \WP_Post ? (string) $post->{$post_field} : '' );
		}
		$settings['alt'] = $alt_is_url ? $settings['title'] : $alt;
		return $settings;
	}
}
