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
 * Adds slide fields to header images in the media modal and returns each slide's settings.
 * Pro adds more fields through the `fold_header_slide_fields` filter.
 */
final class Header_Slides {

	/**
	 * Meta key prefix of slide settings.
	 */
	const META_PREFIX = '_fold_slide_';

	/**
	 * Registers the media modal hooks.
	 *
	 * @return void
	 */
	public function register_hooks(): void {
		add_filter( 'attachment_fields_to_edit', array( $this, 'add_fields' ), 10, 2 );
		add_filter( 'attachment_fields_to_save', array( $this, 'save_fields' ), 10, 2 );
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
	 * Adds slide fields to header images in the media modal.
	 *
	 * @param array<string, mixed> $form_fields Form fields.
	 * @param \WP_Post             $post        Attachment.
	 * @return array<string, mixed>
	 */
	public function add_fields( $form_fields, $post ) {
		if ( ! is_array( $form_fields ) || ! $post instanceof \WP_Post || ! self::is_header_image( $post->ID ) ) {
			return $form_fields;
		}
		$settings = self::get_settings( $post->ID );
		foreach ( self::get_fields() as $key => $field ) {
			$name  = 'attachments[' . $post->ID . '][fold_slide_' . $key . ']';
			$id    = 'attachments-' . $post->ID . '-fold_slide_' . $key;
			$value = isset( $settings[ $key ] ) ? (string) $settings[ $key ] : '';
			$type  = isset( $field['type'] ) ? (string) $field['type'] : 'text';
			$label = isset( $field['label'] ) ? (string) $field['label'] : $key;
			$help  = isset( $field['help'] ) ? (string) $field['help'] : '';
			switch ( $type ) {
				case 'checkbox':
					$html = sprintf(
						'<input type="hidden" name="%1$s" value="" /><input type="checkbox" id="%2$s" name="%1$s" value="1"%3$s />',
						esc_attr( $name ),
						esc_attr( $id ),
						checked( '1', $value, false )
					);
					break;
				case 'select':
					$options = '';
					$choices = isset( $field['choices'] ) && is_array( $field['choices'] ) ? $field['choices'] : array();
					foreach ( $choices as $choice => $choice_label ) {
						$options .= sprintf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( (string) $choice ), selected( (string) $choice, $value, false ), esc_html( (string) $choice_label ) );
					}
					$html = sprintf( '<select id="%1$s" name="%2$s">%3$s</select>', esc_attr( $id ), esc_attr( $name ), $options );
					break;
				case 'number':
					$html = sprintf(
						'<input type="number" dir="ltr" class="small-text" id="%1$s" name="%2$s" value="%3$s" min="%4$s" max="%5$s" step="1" />',
						esc_attr( $id ),
						esc_attr( $name ),
						esc_attr( $value ),
						esc_attr( isset( $field['min'] ) ? (string) $field['min'] : '0' ),
						esc_attr( isset( $field['max'] ) ? (string) $field['max'] : '100' )
					);
					break;
				case 'url':
					$html = sprintf( '<input type="url" dir="ltr" class="widefat" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
					break;
				case 'color':
					$html = sprintf( '<input type="text" dir="ltr" class="small-text" id="%1$s" name="%2$s" value="%3$s" placeholder="#ffffff" pattern="#[0-9a-fA-F]{6}" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
					break;
				default:
					$html = sprintf( '<input type="text" dir="auto" class="widefat" id="%1$s" name="%2$s" value="%3$s" />', esc_attr( $id ), esc_attr( $name ), esc_attr( $value ) );
			}
			$form_fields[ 'fold_slide_' . $key ] = array(
				'label' => $label,
				'input' => 'html',
				'html'  => $html,
				'helps' => $help,
			);
		}//end foreach
		return $form_fields;
	}

	/**
	 * Saves slide fields of header images.
	 *
	 * @param array<string, mixed> $post       Attachment post data.
	 * @param array<string, mixed> $attachment Submitted attachment fields.
	 * @return array<string, mixed>
	 */
	public function save_fields( $post, $attachment ) {
		if ( ! is_array( $post ) || ! is_array( $attachment ) || empty( $post['ID'] ) ) {
			return $post;
		}
		$attachment_id = (int) $post['ID'];
		if ( ! self::is_header_image( $attachment_id ) ) {
			return $post;
		}
		foreach ( self::get_fields() as $key => $field ) {
			if ( ! array_key_exists( 'fold_slide_' . $key, $attachment ) ) {
				continue;
			}
			$value = self::sanitize( $field, $attachment[ 'fold_slide_' . $key ] );
			$default = isset( $field['default'] ) ? (string) $field['default'] : '';
			if ( '' === $value || $value === $default ) {
				delete_post_meta( $attachment_id, self::META_PREFIX . $key );
			} else {
				update_post_meta( $attachment_id, self::META_PREFIX . $key, $value );
			}
		}
		return $post;
	}

	/**
	 * Sanitizes one field value.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @param mixed                $value Submitted value.
	 * @return string
	 */
	private static function sanitize( array $field, $value ): string {
		$value = is_scalar( $value ) ? trim( (string) wp_unslash( (string) $value ) ) : '';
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
	 * Settings of a slide, with defaults and the legacy alt link (ADR-0016).
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string, string> Settings plus `alt` (the image alt text to print).
	 */
	public static function get_settings( int $attachment_id ): array {
		$settings = array();
		foreach ( self::get_fields() as $key => $field ) {
			$stored           = get_post_meta( $attachment_id, self::META_PREFIX . $key, true );
			$settings[ $key ] = is_string( $stored ) && '' !== $stored ? $stored : ( isset( $field['default'] ) ? (string) $field['default'] : '' );
		}
		$alt   = trim( (string) get_post_meta( $attachment_id, '_wp_attachment_image_alt', true ) );
		$title = get_the_title( $attachment_id );
		// Sites put the slide title link in the image alt field before these fields existed.
		$alt_is_url = '' !== $alt && 1 === preg_match( '#\Ahttps?://\S+\z#i', $alt ) && '' !== esc_url_raw( $alt, array( 'http', 'https' ) );
		if ( $alt_is_url ) {
			if ( '' === $settings['link'] ) {
				$settings['link'] = $alt;
			}
			$alt = $title;
		}
		$settings['alt'] = $alt;
		return $settings;
	}
}
