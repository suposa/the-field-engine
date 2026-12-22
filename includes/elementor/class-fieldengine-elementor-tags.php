<?php
/**
 * The Elementor dynamic tags. Only loaded by FIELDENGINE_Elementor::register(), once Elementor's classes exist.
 */

defined( 'ABSPATH' ) || exit;

use Elementor\Controls_Manager;
use Elementor\Core\DynamicTags\Data_Tag;
use Elementor\Core\DynamicTags\Tag;

/**
 * What every tag shares: the "field", "source" and "fallback" controls, and reading the chosen field.
 *
 * A using class provides fieldengine_types(), the field types it can offer, and may override
 * fieldengine_fallback_control() to add a fallback control.
 */
trait FIELDENGINE_Elementor_Tag_Trait {

	public function get_group() {
		return FIELDENGINE_Elementor::GROUP;
	}

	/**
	 * The field picker is called "key" because Elementor's editor looks for a control with exactly that name to
	 * show the chosen option's label on a grouped select. Any other name breaks the editor panel.
	 */
	public function get_panel_template_setting_key() {
		return 'key';
	}

	/**
	 * The control shown for the fallback, or null when the tag has none. Tags that print their value
	 * (Text, URL, Number) already get Elementor's own Fallback in the Advanced section; only tags that
	 * hand Elementor a value (Image, File, Color, Date Time) need one of their own.
	 */
	protected function fieldengine_fallback_control() {
		return null;
	}

	protected function register_controls() {
		$this->add_control(
			'key',
			array(
				'label'  => __( 'Field', 'tfe-the-field-engine' ),
				'type'   => Controls_Manager::SELECT,
				'groups' => FIELDENGINE_Elementor::field_groups( $this->fieldengine_types() ),
			)
		);

		$this->add_control(
			'source',
			array(
				'label'   => __( 'Read from', 'tfe-the-field-engine' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'auto',
				'options' => array(
					'auto'   => __( 'Current page', 'tfe-the-field-engine' ),
					'option' => __( 'Options page', 'tfe-the-field-engine' ),
					'post'   => __( 'A specific post', 'tfe-the-field-engine' ),
				),
			)
		);

		$this->add_control(
			'post_id',
			array(
				'label'     => __( 'Post ID', 'tfe-the-field-engine' ),
				'type'      => Controls_Manager::NUMBER,
				'min'       => 1,
				'condition' => array( 'source' => 'post' ),
			)
		);

		$fallback = $this->fieldengine_fallback_control();
		if ( $fallback ) {
			$this->add_control( 'fallback', $fallback );
		}
	}

	/** The chosen field name, where to read it from, and the post ID if a post was chosen. */
	protected function fieldengine_args() {
		$settings = $this->get_settings();
		return array(
			isset( $settings['key'] ) ? (string) $settings['key'] : '',
			isset( $settings['source'] ) ? (string) $settings['source'] : 'auto',
			isset( $settings['post_id'] ) ? $settings['post_id'] : null,
		);
	}

	/** The stored value of the chosen field, shaped by its type (see fieldengine_get()). */
	protected function fieldengine_value() {
		list( $field, $mode, $post_id ) = $this->fieldengine_args();
		return FIELDENGINE_Elementor::value( $field, $mode, $post_id );
	}

	/** How the chosen field was built, or null. */
	protected function fieldengine_definition() {
		list( $field, $mode, $post_id ) = $this->fieldengine_args();
		return FIELDENGINE_Elementor::definition( $field, $mode, $post_id );
	}

	/** What the editor typed or picked as the fallback. */
	protected function fieldengine_fallback() {
		return $this->get_settings( 'fallback' );
	}
}

/**
 * Text: a Text, Textarea or HTML field, for any text control or the HTML widget.
 */
class FIELDENGINE_Elementor_Text_Tag extends Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-text';
	}

	public function get_title() {
		return __( 'Field Engine: Text', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'text', 'post_meta' );
	}

	protected function fieldengine_types() {
		return array( 'text', 'textarea', 'html' );
	}

	public function render() {
		list( $field, $mode, $post_id ) = $this->fieldengine_args();

		// Printed by the field type: text is escaped, a textarea keeps its line breaks, HTML is cleaned of scripts.
		echo wp_kses( FIELDENGINE_Elementor::formatted( $field, $mode, $post_id ), fieldengine_embed_allowed_html() );
	}
}

/**
 * URL: a web address, link, page, file, image, embed, or the address of a post, term or user.
 */
class FIELDENGINE_Elementor_Url_Tag extends Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-url';
	}

	public function get_title() {
		return __( 'Field Engine: URL', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'url' );
	}

	protected function fieldengine_types() {
		return array( 'text', 'link', 'page_link', 'file', 'image', 'oembed', 'post_object', 'taxonomy', 'user' );
	}

	public function render() {
		echo esc_url_raw( FIELDENGINE_Elementor::url_from( $this->fieldengine_value(), $this->fieldengine_definition() ) );
	}
}

/**
 * Number: a number or range field, or a text field that holds a number.
 */
class FIELDENGINE_Elementor_Number_Tag extends Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-number';
	}

	public function get_title() {
		return __( 'Field Engine: Number', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'number', 'post_meta' );
	}

	protected function fieldengine_types() {
		return array( 'text', 'range', 'hidden', 'select', 'radio' );
	}

	public function render() {
		$value = $this->fieldengine_value();
		echo is_numeric( $value ) ? esc_html( (string) $value ) : '';
	}
}

/**
 * Color: a colour field, for any colour control.
 */
class FIELDENGINE_Elementor_Color_Tag extends Data_Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-color';
	}

	public function get_title() {
		return __( 'Field Engine: Color', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'color' );
	}

	protected function fieldengine_types() {
		return array( 'color', 'text' );
	}

	protected function fieldengine_fallback_control() {
		return array(
			'label' => __( 'Fallback', 'tfe-the-field-engine' ),
			'type'  => Controls_Manager::COLOR,
		);
	}

	/** Hex, rgb(a) or hsl(a): nothing else is let through. */
	private static function clean( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		return preg_match( '/^(#[0-9a-f]{3,8}|(rgb|hsl)a?\(\s*[\d.%\s,\/-]+\))$/i', $value ) ? $value : '';
	}

	public function get_value( array $options = array() ) {
		$color = self::clean( $this->fieldengine_value() );
		return '' !== $color ? $color : self::clean( $this->fieldengine_fallback() );
	}
}

/**
 * Image: one image, from an Image field of any "Store as" and "Return format".
 */
class FIELDENGINE_Elementor_Image_Tag extends Data_Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-image';
	}

	public function get_title() {
		return __( 'Field Engine: Image', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'image' );
	}

	protected function fieldengine_types() {
		return array( 'image' );
	}

	protected function fieldengine_fallback_control() {
		return array(
			'label' => __( 'Fallback', 'tfe-the-field-engine' ),
			'type'  => Controls_Manager::MEDIA,
		);
	}

	public function get_value( array $options = array() ) {
		$image = FIELDENGINE_Elementor::attachment( $this->fieldengine_value() );
		if ( $image ) {
			return $image;
		}
		return FIELDENGINE_Elementor::attachment( $this->fieldengine_fallback() );
	}
}

/**
 * File: a File field, for media controls such as audio and video.
 */
class FIELDENGINE_Elementor_File_Tag extends FIELDENGINE_Elementor_Image_Tag {

	public function get_name() {
		return 'fieldengine-file';
	}

	public function get_title() {
		return __( 'Field Engine: File', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'media' );
	}

	protected function fieldengine_types() {
		return array( 'file' );
	}
}

/**
 * Gallery: a Media Gallery field.
 */
class FIELDENGINE_Elementor_Gallery_Tag extends Data_Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-gallery';
	}

	public function get_title() {
		return __( 'Field Engine: Gallery', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'gallery' );
	}

	protected function fieldengine_types() {
		return array( 'media_gallery' );
	}

	protected function fieldengine_fallback_control() {
		return null;
	}

	public function get_value( array $options = array() ) {
		$images = array();
		foreach ( (array) $this->fieldengine_value() as $item ) {
			$image = FIELDENGINE_Elementor::attachment( $item );
			if ( $image ) {
				$images[] = $image;
			}
		}
		return $images;
	}
}

/**
 * Date and time: a Date, Time or Date & Time field, for controls such as a countdown's due date.
 */
class FIELDENGINE_Elementor_DateTime_Tag extends Data_Tag {
	use FIELDENGINE_Elementor_Tag_Trait;

	public function get_name() {
		return 'fieldengine-date-time';
	}

	public function get_title() {
		return __( 'Field Engine: Date Time', 'tfe-the-field-engine' );
	}

	public function get_categories() {
		return array( 'datetime' );
	}

	protected function fieldengine_types() {
		return array( 'date', 'time', 'date_time' );
	}

	protected function fieldengine_fallback_control() {
		return array(
			'label' => __( 'Fallback', 'tfe-the-field-engine' ),
			'type'  => Controls_Manager::DATE_TIME,
		);
	}

	public function get_value( array $options = array() ) {
		$date = FIELDENGINE_Elementor::datetime_from( $this->fieldengine_value(), $this->fieldengine_definition() );
		if ( '' !== $date ) {
			return $date;
		}
		$fallback = $this->fieldengine_fallback();
		return is_string( $fallback ) ? $fallback : '';
	}
}
