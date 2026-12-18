<?php
/**
 * Carbon's Sidebar field falls back to "the first option" when nothing valid is posted, and raises a PHP warning on
 * every save when the theme registers no sidebars, because there is no first option. This keeps the same field and
 * stores an empty value in that case.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Sidebar_Field extends \Carbon_Fields\Field\Sidebar_Field {

	/**
	 * Carbon names a field's editor component after its PHP class; this one is the stock Sidebar field to the editor.
	 *
	 * @return string
	 */
	public function get_type() {
		return 'sidebar';
	}

	/**
	 * {@inheritDoc}
	 */
	public function set_value_from_input( $input ) {
		if ( ! $this->get_options_values() ) {
			return $this->set_value( '' );
		}
		return parent::set_value_from_input( $input );
	}
}
