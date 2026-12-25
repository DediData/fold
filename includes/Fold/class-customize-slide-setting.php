<?php
/**
 * Customizer setting stored on a header image (ADR-0018).
 *
 * @package Fold
 */

namespace Fold;

/**
 * Class Customize_Slide_Setting
 *
 * One slide field of one header image. Reads and writes the attachment (title, caption,
 * description or `_fold_slide_<key>` meta) instead of a theme mod, so slides keep their
 * settings when header images are reordered or the theme is switched.
 */
final class Customize_Slide_Setting extends \WP_Customize_Setting {

	/**
	 * Setting type.
	 *
	 * @var string
	 */
	public $type = 'fold_slide';

	/**
	 * Header image attachment ID.
	 *
	 * @var int
	 */
	public $attachment_id = 0;

	/**
	 * Slide field key.
	 *
	 * @var string
	 */
	public $field_key = '';

	/**
	 * Current value.
	 *
	 * @return string
	 */
	public function value() {
		return Header_Slides::get_raw_value( $this->attachment_id, $this->field_key );
	}

	/**
	 * Shows the changed value in the preview.
	 *
	 * @return bool
	 */
	public function preview() {
		$value = $this->post_value();
		if ( null === $value ) {
			return false;
		}
		Header_Slides::set_preview_value( $this->attachment_id, $this->field_key, (string) $value );
		return true;
	}

	/**
	 * Saves the value on the attachment.
	 *
	 * @param mixed $value Sanitized value.
	 * @return bool
	 */
	protected function update( $value ) {
		if ( ! current_user_can( 'edit_post', $this->attachment_id ) ) {
			return false;
		}
		return Header_Slides::save_value( $this->attachment_id, $this->field_key, is_scalar( $value ) ? (string) $value : '' );
	}
}
