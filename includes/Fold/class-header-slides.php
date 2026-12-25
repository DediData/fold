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
	 * Whether an attachment is a header image (uploaded in Customizer → Header Media).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return bool
	 */
	public static function is_header_image( int $attachment_id ): bool {
		return '' !== (string) get_post_meta( $attachment_id, '_wp_attachment_is_custom_header', true );
	}

	/**
	 * Adds the Header Slides panel: one section per uploaded header image.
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
				'description' => esc_html__( 'Text, link and layout of each header slide. Slides are the images added in Header Media; the slider shows on the home page when there are two or more images. After adding a new image, publish and reopen the Customizer to edit it here.', 'fold' ),
				'priority'    => 61,
			)
		);
		$counter = 0;
		foreach ( get_uploaded_header_images() as $header_image ) {
			if ( ! is_array( $header_image ) || empty( $header_image['attachment_id'] ) ) {
				continue;
			}
			$attachment_id = (int) $header_image['attachment_id'];
			if ( ! get_post( $attachment_id ) ) {
				continue;
			}
			++$counter;
			$section   = 'fold-header-slide-' . $attachment_id;
			$thumbnail = wp_get_attachment_image_url( $attachment_id, 'medium' );
			$wp_customize->add_section(
				$section,
				array(
					/* translators: 1: slide number, 2: slide title */
					'title'              => sprintf( esc_html__( 'Slide %1$d: %2$s', 'fold' ), $counter, wp_strip_all_tags( get_the_title( $attachment_id ) ) ),
					'panel'              => 'fold-header-slides',
					'priority'           => $counter,
					'description'        => is_string( $thumbnail ) ? '<img src="' . esc_url( $thumbnail ) . '" alt="" style="max-width:100%;height:auto;border-radius:4px" />' : '',
					'description_hidden' => false,
				)
			);
			$fields = array(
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
			$priority = 0;
			foreach ( $fields as $key => $field ) {
				$setting_id = 'fold_slide[' . $attachment_id . '][' . $key . ']';
				$type       = isset( $field['type'] ) ? (string) $field['type'] : 'text';
				$wp_customize->add_setting(
					new Customize_Slide_Setting(
						$wp_customize,
						$setting_id,
						array(
							'attachment_id'     => $attachment_id,
							'field_key'         => $key,
							'capability'        => 'edit_theme_options',
							'transport'         => 'refresh',
							'default'           => isset( $field['default'] ) ? (string) $field['default'] : '',
							'sanitize_callback' => static function ( $value ) use ( $field, $key ) {
								return Header_Slides::sanitize_field( $key, $field, $value );
							},
						)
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
		if ( ! self::is_header_image( $attachment_id ) ) {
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
