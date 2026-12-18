<?php
/**
 * Date field that can store its value as Ymd (20261025), and still reads a value saved in the other form.
 *
 * Carbon's Date field turns the stored value back into the display format with the one storage format it was given,
 * and shows an empty box when that fails. Switching a field between "2026-10-25" and "20261025" would therefore blank
 * every value saved before the switch, and saving the post would then erase it. This class tries both forms.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Date_Field extends \Carbon_Fields\Field\Date_Field {

	/** Storage formats a saved date may be in. */
	const KNOWN_FORMATS = array( 'Y-m-d', 'Ymd' );

	/**
	 * Carbon names a field's editor component after its PHP class; this one is the stock Date field to the editor.
	 *
	 * @return string
	 */
	public function get_type() {
		return 'date';
	}

	/**
	 * {@inheritDoc}
	 */
	public function to_json( $load ) {
		$data = parent::to_json( $load );
		$raw  = $this->get_value();

		// The parent leaves the value empty when the stored date is not in the field's own storage format.
		if ( '' === $data['value'] && is_string( $raw ) && '' !== $raw ) {
			foreach ( self::KNOWN_FORMATS as $format ) {
				$date = \DateTime::createFromFormat( '!' . $format, $raw );
				if ( $date instanceof \DateTime && $date->format( $format ) === $raw ) {
					$data['value'] = $date->format( $this->input_format_php );
					break;
				}
			}
		}
		return $data;
	}
}
