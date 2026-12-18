<?php
/**
 * The Icon Picker field. It is a text field that stores an icon's CSS class(es), for example "dashicons-admin-home" or
 * "fa-solid fa-house", and is drawn as an icon grid by fields.js. Only icons that exist in the chosen libraries are
 * accepted on save; anything else is stored as empty.
 */

defined( 'ABSPATH' ) || exit;

class FIELDENGINE_Icon_Field extends \Carbon_Fields\Field\Text_Field {

	/** @var string[] Libraries this field accepts. */
	protected $icon_sets = FIELDENGINE_Icons::SETS;

	/**
	 * Carbon names a field's editor component after its PHP class; this one is a plain text field to the editor.
	 *
	 * @return string
	 */
	public function get_type() {
		return 'text';
	}

	/**
	 * @param string[] $sets Libraries to accept.
	 * @return $this
	 */
	public function set_icon_sets( array $sets ) {
		$this->icon_sets = array_values( array_intersect( FIELDENGINE_Icons::SETS, $sets ) );
		return $this;
	}

	/**
	 * {@inheritDoc}
	 */
	public function set_value_from_input( $input ) {
		parent::set_value_from_input( $input );
		$value = $this->get_value();
		$value = is_string( $value ) ? trim( $value ) : '';
		return $this->set_value( FIELDENGINE_Icons::is_valid( $value, $this->icon_sets ) ? $value : '' );
	}
}
