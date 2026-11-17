<?php
/**
 * Field type schema.
 *
 * This single definition drives three things: the type picker and settings forms in the
 * builder UI, the server-side sanitizer, and (together with TFENG_Registrar) the mapping to
 * Carbon Fields calls.
 *
 * Setting types understood by the UI and the sanitizer:
 *   text | textarea | number | checkbox | select | choices | checks
 *
 * "default" describes the control used for the field's default value:
 *   text | textarea | bool | choice | choices | none
 */

defined( 'ABSPATH' ) || exit;

class TFENG_Field_Types {

	/** Names Carbon Fields reserves inside complex field groups. */
	const RESERVED_CHILD_NAMES = array( 'value', '_type' );

	public static function categories() {
		return array(
			'basic'    => __( 'Basic', 'field-engine' ),
			'choice'   => __( 'Choice', 'field-engine' ),
			'content'  => __( 'Content', 'field-engine' ),
			'datetime' => __( 'Date & Time', 'field-engine' ),
			'relational' => __( 'Relational', 'field-engine' ),
			'advanced' => __( 'Advanced', 'field-engine' ),
			'layout'   => __( 'Layout', 'field-engine' ),
		);
	}

	/**
	 * @return array<string,array>
	 */
	public static function all() {
		static $types = null;
		if ( null !== $types ) {
			return $types;
		}

		$choices = array(
			'key'   => 'choices',
			'label' => __( 'Choices', 'field-engine' ),
			'type'  => 'choices',
		);
		$multiple = array(
			'key'   => 'multiple',
			'label' => __( 'Allow multiple selections', 'field-engine' ),
			'type'  => 'checkbox',
		);
		$return_object = array(
			'key'     => 'return',
			'label'   => __( 'Return format', 'field-engine' ),
			'type'    => 'select',
			'default' => 'id',
			'options' => array(
				'id'     => 'ID',
				'object' => 'Object',
			),
			'help'    => __( 'What tfeng_get_field() gives back.', 'field-engine' ),
		);

		$statuses = array(
			'key'     => 'post_statuses',
			'label'   => __( 'Post statuses', 'field-engine' ),
			'type'    => 'checks',
			'options' => 'post_statuses',
			'default' => array(),
			'help'    => __( 'Which posts the picker offers. Leave all unticked to offer every post that is not in the trash.', 'field-engine' ),
		);
		$roles = array(
			'key'     => 'roles',
			'label'   => __( 'Roles', 'field-engine' ),
			'type'    => 'checks',
			'options' => 'user_roles',
			'default' => array(),
			'help'    => __( 'Only offer users with these roles. Leave all unticked for every user.', 'field-engine' ),
		);
		$media_return = array(
			'key'     => 'return',
			'label'   => __( 'Return format', 'field-engine' ),
			'type'    => 'select',
			'default' => 'value',
			'options' => array(
				'value' => 'As stored (ID or URL)',
				'array' => 'Array (id, url, alt, title, sizes…)',
			),
			'help'    => __( 'What tfeng_get_field() gives back. The array also lists the URL of every image size.', 'field-engine' ),
		);

		$types = array(
			'text'          => array(
				'label'    => __( 'Text', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-editor-textcolor',
				'desc'     => __( 'Single line of text, email, URL, number…', 'field-engine' ),
				'default'  => 'text',
				'settings' => array(
					array(
						'key'     => 'input_type',
						'label'   => __( 'Input type', 'field-engine' ),
						'type'    => 'select',
						'default' => 'text',
						'options' => array(
							'text'     => 'Text',
							'email'    => 'Email',
							'url'      => 'URL',
							'tel'      => 'Phone',
							'number'   => 'Number',
							'password' => 'Password',
							'search'   => 'Search',
						),
					),
					array(
						'key'   => 'placeholder',
						'label' => __( 'Placeholder Text', 'field-engine' ),
						'help' => __( 'Appears within the input', 'field-engine' ),
						'type'  => 'text',
					),
					array(
							'key'   => 'prepend',
							'label' => __( 'Prepend', 'field-engine' ),
							'help'  => __( 'Text shown before the input in the editor, such as $. It is not saved with the value.', 'field-engine' ),
							'type'  => 'text',
						),
						array(
							'key'   => 'append',
							'label' => __( 'Append', 'field-engine' ),
							'help'  => __( 'Text shown after the input in the editor, such as kg or %. It is not saved with the value.', 'field-engine' ),
							'type'  => 'text',
						),
						array(
						'key'     => 'maxlength',
						'label'   => __( 'Character Limit', 'field-engine' ),
						'help'   => __( 'Leave blank for no limit', 'field-engine' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'not_in' => array( 'number' ) ),
					),
					array(
						'key'     => 'min',
						'label'   => __( 'Minimum value', 'field-engine' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'     => 'max',
						'label'   => __( 'Maximum value', 'field-engine' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'     => 'step',
						'label'   => __( 'Step', 'field-engine' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'   => 'readonly',
						'label' => __( 'Read only', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'textarea'      => array(
				'label'    => __( 'Text Area', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-text',
				'desc'     => __( 'Multi-line plain text.', 'field-engine' ),
				'default'  => 'textarea',
				'settings' => array(
					array(
						'key'     => 'rows',
						'label'   => __( 'Rows', 'field-engine' ),
						'type'    => 'number',
						'default' => 4,
					),
					array(
						'key'   => 'placeholder',
						'label' => __( 'Placeholder Text', 'field-engine' ),
						'help' => __( 'Appears within the input', 'field-engine' ),
						'type'  => 'text',
					),
					array(
						'key'   => 'maxlength',
						'label' => __( 'Character Limit', 'field-engine' ),
						'help' => __( 'Leave blank for no limit', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'readonly',
						'label' => __( 'Read only', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'rich_text'     => array(
				'label'    => __( 'Rich Text', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-edit-page',
				'desc'     => __( 'WordPress visual (TinyMCE) editor.', 'field-engine' ),
				'default'  => 'textarea',
				'settings' => array(
					array(
						'key'     => 'media_buttons',
						'label'   => __( 'Show "Add Media" button', 'field-engine' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					array(
						'key'     => 'toolbar',
						'label'   => __( 'Toolbar', 'field-engine' ),
						'type'    => 'select',
						'default' => 'full',
						'options' => array(
							'full'  => 'Full',
							'basic' => 'Basic (bold, italic, lists, links)',
						),
					),
					array(
						'key'     => 'tabs',
						'label'   => __( 'Editor tabs', 'field-engine' ),
						'type'    => 'select',
						'default' => 'all',
						'options' => array(
							'all'    => 'Visual and Text',
							'visual' => 'Visual only',
							'text'   => 'Text only (no visual editor)',
						),
					),
					array(
						'key'   => 'height',
						'label' => __( 'Height (px)', 'field-engine' ),
						'type'  => 'number',
						'help'  => __( 'Minimum height of the editor, between 100 and 1000, rounded to the nearest 50. Leave empty for the default.', 'field-engine' ),
					),
				),
			),
			'range'         => array(
				'label'    => __( 'Range', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-leftright',
				'desc'     => __( 'A slider for picking a number between a minimum and a maximum.', 'field-engine' ),
				'carbon'   => 'text',
				'default'  => 'text',
				'settings' => array(
					array(
						'key'     => 'min',
						'label'   => __( 'Minimum value', 'field-engine' ),
						'type'    => 'number',
						'default' => 0,
					),
					array(
						'key'     => 'max',
						'label'   => __( 'Maximum value', 'field-engine' ),
						'type'    => 'number',
						'default' => 100,
					),
					array(
						'key'     => 'step',
						'label'   => __( 'Step', 'field-engine' ),
						'type'    => 'number',
						'default' => 1,
					),
				),
			),
			'hidden'        => array(
				'label'    => __( 'Hidden', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-hidden',
				'desc'     => __( 'Stores a value without showing an input.', 'field-engine' ),
				'default'  => 'text',
				'settings' => array(),
			),
			'html'          => array(
				'label'    => __( 'HTML Block', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-editor-code',
				'desc'     => __( 'Static HTML shown in the editor, stores nothing.', 'field-engine' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'content',
						'label' => __( 'HTML content', 'field-engine' ),
						'type'  => 'textarea',
						'html'  => true,
					),
				),
			),
			'message'       => array(
				'label'    => __( 'Message', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-info-outline',
				'carbon'   => 'html',
				'desc'     => __( 'A note shown to editors, with its label. Plain text, stores nothing.', 'field-engine' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'message',
						'label' => __( 'Message', 'field-engine' ),
						'type'  => 'textarea',
						'help'  => __( 'Plain text: HTML tags are removed when the field group is saved. Use an HTML Block for markup.', 'field-engine' ),
					),
					array(
						'key'     => 'newlines',
						'label'   => __( 'Line breaks', 'field-engine' ),
						'type'    => 'select',
						'default' => 'paragraphs',
						'options' => array(
							'paragraphs' => 'New paragraphs (a blank line starts one)',
							'breaks'     => 'Line breaks (every new line)',
							'none'       => 'None (one block of text)',
						),
					),
				),
			),
			'separator'     => array(
				'label'    => __( 'Separator', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-minus',
				'desc'     => __( 'A heading line that splits the fields visually.', 'field-engine' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(),
			),

			'accordion'     => array(
				'label'    => __( 'Accordion', 'field-engine' ),
				'category' => 'basic',
				'icon'     => 'dashicons-arrow-down-alt2',
				'carbon'   => 'separator',
				'desc'     => __( 'A heading that opens and closes the fields below it, up to the next accordion.', 'field-engine' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'open',
						'label' => __( 'Open by default', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),

			'checkbox'      => array(
				'label'    => __( 'Checkbox', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-yes-alt',
				'desc'     => __( 'A single on/off tick box.', 'field-engine' ),
				'default'  => 'bool',
				'settings' => array(
					array(
						'key'     => 'option_value',
						'label'   => __( 'Value when ticked', 'field-engine' ),
						'type'    => 'text',
						'default' => 'yes',
					),
				),
			),
			'true_false'    => array(
				'label'    => __( 'True / False', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-controls-pause',
				'desc'     => __( 'A yes/no switch. tfeng_get_field() returns true or false.', 'field-engine' ),
				'carbon'   => 'checkbox',
				'default'  => 'bool',
				'settings' => array(
					array(
						'key'     => 'ui',
						'label'   => __( 'Show as a toggle switch', 'field-engine' ),
						'type'    => 'checkbox',
						'default' => true,
					),
				),
			),
			'button_group'  => array(
				'label'    => __( 'Button Group', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-ellipsis',
				'desc'     => __( 'Pick one option from a row of buttons.', 'field-engine' ),
				'carbon'   => 'radio',
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'radio'         => array(
				'label'    => __( 'Radio', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-marker',
				'desc'     => __( 'Pick one option from a list.', 'field-engine' ),
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'select'        => array(
				'label'    => __( 'Select', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-menu-alt3',
				'desc'     => __( 'Dropdown with a single choice.', 'field-engine' ),
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'icon_picker'   => array(
				'label'    => __( 'Icon Picker', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-star-filled',
				'carbon'   => 'text',
				'desc'     => __( 'Pick an icon from a grid, with search. Saves its class, e.g. dashicons-admin-home or fa-solid fa-house.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'sets',
						'label'   => __( 'Icon library', 'field-engine' ),
						'type'    => 'select',
						'default' => 'both',
						'options' => array(
							'both'        => __( 'Dashicons and Font Awesome Free', 'field-engine' ),
							'dashicons'   => __( 'Dashicons (WordPress), 349 icons', 'field-engine' ),
							'fontawesome' => __( 'Font Awesome Free, 2,000+ icons', 'field-engine' ),
						),
						'help'    => __( 'Which icons the picker offers. Dashicons are saved as dashicons-name, Font Awesome as fa-solid fa-name.', 'field-engine' ),
					),
				),
			),

			'multiselect'   => array(
				'label'    => __( 'Multi Select', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-list-view',
				'desc'     => __( 'Dropdown allowing several choices.', 'field-engine' ),
				'default'  => 'choices',
				'settings' => array( $choices ),
			),
			'set'           => array(
				'label'    => __( 'Checkbox Set', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-forms',
				'desc'     => __( 'A group of checkboxes.', 'field-engine' ),
				'default'  => 'choices',
				'settings' => array(
					$choices,
					array(
						'key'   => 'limit_options',
						'label' => __( 'Show first N options, collapse the rest', 'field-engine' ),
						'type'  => 'number',
					),
				),
			),
			'radio_image'   => array(
				'label'    => __( 'Radio Image', 'field-engine' ),
				'category' => 'choice',
				'icon'     => 'dashicons-format-image',
				'desc'     => __( 'Pick one option from a set of images.', 'field-engine' ),
				'default'  => 'choice',
				'settings' => array(
					array(
						'key'   => 'choices',
						'label' => __( 'Choices', 'field-engine' ),
						'type'  => 'choices',
						'image' => true,
					),
				),
			),

			'image'         => array(
				'label'    => __( 'Image', 'field-engine' ),
				'category' => 'content',
				'icon'     => 'dashicons-format-image',
				'desc'     => __( 'Choose one image from the media library.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'value_type',
						'label'   => __( 'Store as', 'field-engine' ),
						'type'    => 'select',
						'default' => 'id',
						'options' => array(
							'id'  => 'Attachment ID',
							'url' => 'File URL',
						),
					),
					$media_return,
				),
			),
			'file'          => array(
				'label'    => __( 'File', 'field-engine' ),
				'category' => 'content',
				'icon'     => 'dashicons-media-default',
				'desc'     => __( 'Choose one file from the media library.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'value_type',
						'label'   => __( 'Store as', 'field-engine' ),
						'type'    => 'select',
						'default' => 'id',
						'options' => array(
							'id'  => 'Attachment ID',
							'url' => 'File URL',
						),
					),
					$media_return,
					array(
						'key'   => 'file_types',
						'label' => __( 'Allowed file types', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated, e.g. audio, video, application/pdf. Leave empty for all.', 'field-engine' ),
					),
				),
			),
			'media_gallery' => array(
				'label'    => __( 'Media Gallery', 'field-engine' ),
				'category' => 'content',
				'icon'     => 'dashicons-images-alt2',
				'desc'     => __( 'A sortable list of media files.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'file_types',
						'label' => __( 'Allowed file types', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated, e.g. image, video. Leave empty for all.', 'field-engine' ),
					),
					array(
						'key'   => 'duplicates',
						'label' => __( 'Allow the same file more than once', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'edit_inline',
						'label' => __( 'Allow editing items inline', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'link'          => array(
				'label'    => __( 'Link', 'field-engine' ),
				'category' => 'content',
				'icon'     => 'dashicons-admin-links',
				'desc'     => __( 'URL, link text and "open in a new tab". tfeng_get_field() returns an array.', 'field-engine' ),
				'carbon'   => 'complex',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'return',
						'label'   => __( 'Return format', 'field-engine' ),
						'type'    => 'select',
						'default' => 'array',
						'options' => array(
							'array' => 'Array (url, title, target)',
							'url'   => 'URL only',
						),
					),
				),
			),
			'oembed'        => array(
				'label'    => __( 'oEmbed', 'field-engine' ),
				'category' => 'content',
				'icon'     => 'dashicons-video-alt3',
				'desc'     => __( 'Paste a YouTube, Vimeo, Twitter… URL and preview it.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'width',
						'label' => __( 'Embed width (px)', 'field-engine' ),
						'type'  => 'number',
						'help'  => __( 'Used when the embed is printed with tfeng_the_field(). Leave empty to use WordPress\'s default.', 'field-engine' ),
					),
					array(
						'key'   => 'height',
						'label' => __( 'Embed height (px)', 'field-engine' ),
						'type'  => 'number',
					),
				),
			),

			'date'          => array(
				'label'    => __( 'Date', 'field-engine' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-calendar-alt',
				'desc'     => __( 'Date picker.', 'field-engine' ),
				'default'  => 'text',
				'settings' => array(
					...self::format_settings( 'date' ),
					array(
						'key'     => 'storage',
						'label'   => __( 'Stored as', 'field-engine' ),
						'type'    => 'select',
						'default' => 'iso',
						'options' => array(
							'iso'     => __( '2026-10-25 (Y-m-d)', 'field-engine' ),
							'compact' => __( '20261025 (Ymd)', 'field-engine' ),
						),
						'help'    => __( 'How the date is saved in the database. Choose the second option when another tool or plugin expects dates as YYYYMMDD. Values already saved in either form still show correctly in the editor.', 'field-engine' ),
					),
				),
			),
			'time'          => array(
				'label'    => __( 'Time', 'field-engine' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-clock',
				'desc'     => __( 'Time picker.', 'field-engine' ),
				'default'  => 'text',
				'settings' => self::format_settings( 'time' ),
			),
			'date_time'     => array(
				'label'    => __( 'Date & Time', 'field-engine' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-calendar',
				'desc'     => __( 'Date and time picker.', 'field-engine' ),
				'default'  => 'text',
				'settings' => self::format_settings( 'date_time' ),
			),

			'color'         => array(
				'label'    => __( 'Color', 'field-engine' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-art',
				'desc'     => __( 'Color picker.', 'field-engine' ),
				'default'  => 'text',
				'settings' => array(
					array(
						'key'   => 'alpha',
						'label' => __( 'Allow transparency (alpha)', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'palette',
						'label' => __( 'Palette', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated hex colors, e.g. #ff0000, #00ff00. Leave empty for the default palette.', 'field-engine' ),
					),
				),
			),
			'map'           => array(
				'label'    => __( 'Google Map', 'field-engine' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-location-alt',
				'desc'     => __( 'Pick a location on a map. Needs a Google Maps API key (Tools & Settings).', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'lat',
						'label'   => __( 'Default latitude', 'field-engine' ),
						'type'    => 'number',
						'default' => 37.4219983,
					),
					array(
						'key'     => 'lng',
						'label'   => __( 'Default longitude', 'field-engine' ),
						'type'    => 'number',
						'default' => -122.084,
					),
					array(
						'key'     => 'zoom',
						'label'   => __( 'Default zoom', 'field-engine' ),
						'type'    => 'number',
						'default' => 14,
					),
				),
			),
			'post_object'   => array(
				'label'    => __( 'Post Object', 'field-engine' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-post',
				'desc'     => __( 'Pick one (or more) posts, pages or custom post type entries.', 'field-engine' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'field-engine' ),
						'type'    => 'checks',
						'options' => 'post_types',
						'default' => array( 'post' ),
					),
					$statuses,
					$multiple,
					array_merge( $return_object, array( 'options' => array( 'id' => 'Post ID', 'object' => 'WP_Post object' ) ) ),
				),
			),
			'page_link'     => array(
				'label'    => __( 'Page Link', 'field-engine' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-page',
				'desc'     => __( 'Pick a page or post. tfeng_get_field() returns its URL.', 'field-engine' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'field-engine' ),
						'type'    => 'checks',
						'options' => 'post_types',
						'default' => array( 'page' ),
					),
					$statuses,
					$multiple,
				),
			),
			'user'          => array(
				'label'    => __( 'User', 'field-engine' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-users',
				'desc'     => __( 'Pick one (or more) users.', 'field-engine' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					$roles,
					$multiple,
					array_merge( $return_object, array( 'options' => array( 'id' => 'User ID', 'object' => 'WP_User object' ) ) ),
				),
			),
			'taxonomy'      => array(
				'label'    => __( 'Taxonomy', 'field-engine' ),
				'category' => 'relational',
				'icon'     => 'dashicons-tag',
				'desc'     => __( 'Pick one (or more) terms.', 'field-engine' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'taxonomies',
						'label'   => __( 'Taxonomies', 'field-engine' ),
						'type'    => 'checks',
						'options' => 'taxonomies',
						'default' => array( 'category' ),
					),
					$multiple,
					array_merge( $return_object, array( 'options' => array( 'id' => 'Term ID', 'object' => 'WP_Term object' ) ) ),
					array(
						'key'   => 'save_terms',
						'label' => __( 'Also assign the selected terms to the post', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'association'   => array(
				'label'    => __( 'Relationship', 'field-engine' ),
				'category' => 'relational',
				'icon'     => 'dashicons-networking',
				'desc'     => __( 'Link to posts, terms, users or comments.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'field-engine' ),
						'type'    => 'checks',
						'options' => 'post_types',
						'default' => array( 'post' ),
					),
					array(
						'key'     => 'taxonomies',
						'label'   => __( 'Taxonomies', 'field-engine' ),
						'type'    => 'checks',
						'options' => 'taxonomies',
					),
					array(
						'key'   => 'users',
						'label' => __( 'Users', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'comments',
						'label' => __( 'Comments', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'min',
						'label' => __( 'Minimum selections', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'max',
						'label' => __( 'Maximum selections', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'per_page',
						'label' => __( 'Items per page in the picker', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'duplicates',
						'label' => __( 'Allow the same item more than once', 'field-engine' ),
						'type'  => 'checkbox',
					),
				),
			),
			'sidebar'       => array(
				'label'    => __( 'Sidebar', 'field-engine' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-align-pull-right',
				'desc'     => __( 'Pick one of the registered widget areas.', 'field-engine' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'disable_add_new',
						'label' => __( 'Do not let editors create new sidebars', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'excluded',
						'label' => __( 'Excluded sidebar IDs', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated sidebar IDs to hide from the list.', 'field-engine' ),
					),
				),
			),

			'complex'       => array(
				'label'    => __( 'Repeater / Layouts', 'field-engine' ),
				'category' => 'layout',
				'icon'     => 'dashicons-screenoptions',
				'desc'     => __( 'A repeatable set of sub fields. One layout = repeater, several layouts = flexible content.', 'field-engine' ),
				'default'  => 'none',
				'required' => false,
				'groups'   => true,
				'settings' => array(
					array(
						'key'     => 'layout',
						'label'   => __( 'Display', 'field-engine' ),
						'type'    => 'select',
						'default' => 'table',
						'options' => array(
							'table'             => 'Table',
							'grid'              => 'Stacked rows',
							'tabbed-horizontal' => 'Tabs (horizontal)',
							'tabbed-vertical'   => 'Tabs (vertical)',
						),
						'help'    => __( 'Table puts each sub field in its own column, with a numbered row. It suits a few short fields, and falls back to stacked rows when the field has several layouts.', 'field-engine' ),
					),
					array(
						'key'   => 'singular',
						'label' => __( 'Singular label', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'Used on the "Add …" button, e.g. Slide.', 'field-engine' ),
					),
					array(
						'key'   => 'plural',
						'label' => __( 'Plural label', 'field-engine' ),
						'type'  => 'text',
						'help'  => __( 'e.g. Slides.', 'field-engine' ),
					),
					array(
						'key'   => 'min',
						'label' => __( 'Minimum rows', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'max',
						'label' => __( 'Maximum rows', 'field-engine' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'collapsed',
						'label' => __( 'Start with rows collapsed', 'field-engine' ),
						'type'  => 'checkbox',
					),
					array(
						'key'     => 'duplicates',
						'label'   => __( 'Allow editors to duplicate rows', 'field-engine' ),
						'type'    => 'checkbox',
						'default' => true,
					),
				),
			),
			'group'         => array(
				'label'    => __( 'Group', 'field-engine' ),
				'category' => 'layout',
				'icon'     => 'dashicons-feedback',
				'desc'     => __( 'Keeps a few sub fields together under one name. tfeng_get_field() returns an array.', 'field-engine' ),
				'carbon'   => 'complex',
				'default'  => 'none',
				'required' => false,
				'groups'   => true,
				'single'   => true,
				'settings' => array(),
			),
			'clone'         => array(
				'label'       => __( 'Clone', 'field-engine' ),
				'category'    => 'layout',
				'icon'        => 'dashicons-admin-page',
				'desc'        => __( 'Reuses every field of another field group here, so you define them once.', 'field-engine' ),
				'default'     => 'none',
				'required'    => false,
				'conditional' => false,
				'width'       => false,
				'help'        => false,
				'settings'    => array(
					array(
						'key'   => 'group',
						'label' => __( 'Field group to clone', 'field-engine' ),
						'type'  => 'groupref',
					),
					array(
						'key'   => 'prefix',
						'label' => __( 'Prefix the cloned field names with this field\'s name', 'field-engine' ),
						'type'  => 'checkbox',
						'help'  => __( 'Lets you clone the same group twice in one place, e.g. hero_title and footer_title.', 'field-engine' ),
					),
				),
			),
			'tab'           => array(
				'label'      => __( 'Tab', 'field-engine' ),
				'category'   => 'layout',
				'icon'       => 'dashicons-category',
				'desc'       => __( 'Starts a new tab. The fields below it (until the next tab) go inside it.', 'field-engine' ),
				'default'    => 'none',
				'required'   => false,
				'help'       => false,
				'width'      => false,
				'conditional' => false,
				'name'       => false,
				'rootOnly'   => true,
				'settings'   => array(),
			),
		);

		// Icon names from assets/css/icons.css (outline set shared by the whole plugin).
		$icons = array(
			'text' => 'type-text', 'textarea' => 'type-textarea', 'rich_text' => 'type-rich', 'range' => 'type-range',
			'hidden' => 'type-hidden', 'html' => 'type-code', 'message' => 'type-textarea', 'separator' => 'type-separator', 'accordion' => 'type-separator', 'icon_picker' => 'type-select', 'checkbox' => 'type-checkbox',
			'true_false' => 'type-toggle', 'button_group' => 'type-buttons', 'radio' => 'type-radio', 'select' => 'type-select',
			'multiselect' => 'type-multiselect', 'set' => 'type-set', 'radio_image' => 'type-radio-image', 'image' => 'type-image',
			'file' => 'type-file', 'media_gallery' => 'type-gallery', 'link' => 'type-link', 'oembed' => 'type-embed',
			'date' => 'type-date', 'time' => 'type-time', 'date_time' => 'type-datetime', 'color' => 'type-color',
			'map' => 'type-map', 'post_object' => 'type-post', 'page_link' => 'type-pagelink', 'user' => 'type-user',
			'taxonomy' => 'type-taxonomy', 'association' => 'type-relationship', 'sidebar' => 'type-sidebar',
			'complex' => 'type-repeater', 'group' => 'type-group', 'clone' => 'type-clone', 'tab' => 'type-tab',
		);
		foreach ( $icons as $key => $icon ) {
			if ( isset( $types[ $key ] ) ) {
				$types[ $key ]['icon'] = $icon;
			}
		}

		// Fill the flags every type shares so consumers never have to guess.
		foreach ( $types as $key => $def ) {
			$types[ $key ] = array_merge(
				array(
					'required'    => true,
					'help'        => true,
					'width'       => true,
					'conditional' => true,
					'name'        => true,
					'rootOnly'    => false,
					'groups'      => false,
					'single'      => false,
					'carbon'      => $key,
				),
				$def
			);
			// Separator, accordion, HTML, message and tabs never store a value; a clone's fields store under their own names.
			$types[ $key ]['stores'] = ! in_array( $key, array( 'html', 'message', 'separator', 'accordion', 'tab', 'clone' ), true );
		}

		return $types;
	}

	/**
	 * Date / time display formats. Each preset sets the PHP and the JS (flatpickr) format at once,
	 * which is what Carbon Fields needs and what users usually get wrong by hand.
	 *
	 * @return array<string,array{0:string,1:string,2:string}> key => [label, php, js]
	 */
	public static function format_presets( $type ) {
		switch ( $type ) {
			case 'time':
				return array(
					'12h_s' => array( '12-hour with seconds (3:45:10 PM)', 'g:i:s A', 'h:i:S K' ),
					'12h'   => array( '12-hour (3:45 PM)', 'g:i A', 'h:i K' ),
					'24h_s' => array( '24-hour with seconds (15:45:10)', 'H:i:s', 'H:i:S' ),
					'24h'   => array( '24-hour (15:45)', 'H:i', 'H:i' ),
				);
			case 'date_time':
				return array(
					'iso_12' => array( '2026-10-25 3:45 PM', 'Y-m-d g:i A', 'Y-m-d h:i K' ),
					'iso_24' => array( '2026-10-25 15:45', 'Y-m-d H:i', 'Y-m-d H:i' ),
					'us_12'  => array( '10/25/2026 3:45 PM', 'm/d/Y g:i A', 'm/d/Y h:i K' ),
					'eu_24'  => array( '25/10/2026 15:45', 'd/m/Y H:i', 'd/m/Y H:i' ),
					'long'   => array( 'October 25, 2026 3:45 PM', 'F j, Y g:i A', 'F j, Y h:i K' ),
				);
			case 'date':
			default:
				return array(
					'iso'  => array( '2026-10-25', 'Y-m-d', 'Y-m-d' ),
					'us'   => array( '10/25/2026', 'm/d/Y', 'm/d/Y' ),
					'eu'   => array( '25/10/2026', 'd/m/Y', 'd/m/Y' ),
					'long' => array( 'October 25, 2026', 'F j, Y', 'F j, Y' ),
					'day'  => array( '25 October 2026', 'j F Y', 'j F Y' ),
				);
		}
	}

	/**
	 * The three settings every date and time field shares: how it looks in the editor (a preset, or a custom format),
	 * and how it is printed by tfeng_the_field().
	 *
	 * @return array<int,array>
	 */
	private static function format_settings( $type ) {
		$options = array();
		foreach ( self::format_presets( $type ) as $key => $preset ) {
			$options[ $key ] = $preset[0];
		}
		$default           = key( $options );
		$options['custom'] = __( 'Custom (set below)', 'field-engine' );

		$allowed = array(
			'date'      => 'd j D l m n M F y Y',
			'time'      => 'H g i s A',
			'date_time' => 'd j D l m n M F y Y H g i s A',
		);
		return array(
			array(
				'key'     => 'format',
				'label'   => __( 'Display format', 'field-engine' ),
				'type'    => 'select',
				'default' => $default,
				'options' => $options,
			),
			array(
				'key'   => 'custom_format',
				'label' => __( 'Custom display format', 'field-engine' ),
				'type'  => 'text',
				/* translators: %s: the PHP date format letters this field accepts */
				'help'  => sprintf( __( 'Used when Display format is Custom. PHP date letters: %s, with space - / . , : between them. A date needs a day, month and year; a time needs an hour and minutes, and A with g.', 'field-engine' ), $allowed[ $type ] ),
			),
			array(
				'key'   => 'output_format',
				'label' => __( 'Print format', 'field-engine' ),
				'type'  => 'text',
				'help'  => __( 'How tfeng_the_field() and the shortcode print the value, as a PHP date format such as F j, Y. Leave empty to print it as stored. tfeng_get_field() always returns the stored value.', 'field-engine' ),
			),
		);
	}

	/**
	 * A custom display format as the PHP and the Flatpickr formats Carbon Fields needs, or null when it is not usable.
	 * Only letters with a Flatpickr twin are accepted, so the two formats always describe the same thing, and a
	 * date or time must have every part needed to read it back.
	 *
	 * @param string $type date | time | date_time.
	 * @param string $php  PHP date format, e.g. d/m/Y H:i.
	 * @return array{0:string,1:string}|null [ php, js ].
	 */
	public static function custom_format( $type, $php ) {
		$php = is_string( $php ) ? trim( $php ) : '';
		if ( '' === $php || strlen( $php ) > 40 ) {
			return null;
		}
		$twins = array(
			'd' => 'd', 'j' => 'j', 'D' => 'D', 'l' => 'l', 'm' => 'm', 'n' => 'n', 'M' => 'M', 'F' => 'F', 'y' => 'y', 'Y' => 'Y',
			'H' => 'H', 'g' => 'h', 'i' => 'i', 's' => 'S', 'A' => 'K',
		);
		$date_part = array( 'd', 'j', 'D', 'l', 'm', 'n', 'M', 'F', 'y', 'Y' );
		$js        = '';
		$seen      = array();
		foreach ( str_split( $php ) as $char ) {
			if ( isset( $twins[ $char ] ) ) {
				$js  .= $twins[ $char ];
				$seen[ $char ] = true;
			} elseif ( false !== strpos( ' -/.,:', $char ) ) {
				$js .= $char;
			} else {
				return null;
			}
		}
		$has_date = ( isset( $seen['d'] ) || isset( $seen['j'] ) ) && ( isset( $seen['m'] ) || isset( $seen['n'] ) || isset( $seen['M'] ) || isset( $seen['F'] ) ) && ( isset( $seen['y'] ) || isset( $seen['Y'] ) );
		$has_time = ( isset( $seen['H'] ) || isset( $seen['g'] ) ) && isset( $seen['i'] ) && ( isset( $seen['g'] ) === isset( $seen['A'] ) );
		$has_any_date = (bool) array_intersect( $date_part, array_keys( $seen ) );
		$has_any_time = (bool) array_intersect( array( 'H', 'g', 'i', 's', 'A' ), array_keys( $seen ) );
		if ( 'date' === $type && ( ! $has_date || $has_any_time ) ) {
			return null;
		}
		if ( 'time' === $type && ( ! $has_time || $has_any_date ) ) {
			return null;
		}
		if ( 'date_time' === $type && ( ! $has_date || ! $has_time ) ) {
			return null;
		}
		return array( $php, $js );
	}

	/**
	 * Data handed to the builder script for building forms.
	 */
	public static function for_js() {
		$out = array();
		foreach ( self::all() as $key => $def ) {
			$out[ $key ] = $def;
		}
		return $out;
	}

	/**
	 * Entries for the builder's "Choose a field type" window that are not field types of their own: each makes an ordinary
	 * Text field with its input type already set. A saved field is still a Text field, so storage and validation are the same.
	 *
	 * @return array<string,array>
	 */
	public static function shortcuts() {
		$icon  = self::all()['text']['icon'];
		$items = array(
			'email'    => array( __( 'Email', 'field-engine' ), __( 'A text field that must be a valid email address.', 'field-engine' ) ),
			'url'      => array( __( 'URL', 'field-engine' ), __( 'A text field that must be a valid web address.', 'field-engine' ) ),
			'number'   => array( __( 'Number', 'field-engine' ), __( 'A number, with optional minimum, maximum and step.', 'field-engine' ) ),
			'password' => array( __( 'Password', 'field-engine' ), __( 'A text field that hides what is typed.', 'field-engine' ) ),
		);
		$out = array();
		foreach ( $items as $key => $item ) {
			$out[ $key ] = array(
				'label'    => $item[0],
				'desc'     => $item[1],
				'category' => 'basic',
				'icon'     => $icon,
				'base'     => 'text',
				'preset'   => array( 'input_type' => $key ),
			);
		}
		return $out;
	}

	public static function exists( $type ) {
		return is_string( $type ) && isset( self::all()[ $type ] );
	}

	/** Post types an association / location rule can target. */
	public static function post_type_options() {
		$out   = array();
		$types = get_post_types( array( 'show_ui' => true ), 'objects' );
		foreach ( $types as $type ) {
			// Leave out WordPress internals (patterns, navigation menus) and this plugin's own field group type.
			if ( TFENG_POST_TYPE === $type->name || ( $type->_builtin && ! $type->public ) ) {
				continue;
			}
			$out[ $type->name ] = $type->labels->singular_name ? $type->labels->singular_name : $type->label;
		}
		return $out;
	}

	/** Post statuses a Post Object or Page Link can offer. */
	public static function post_status_options() {
		$out = array();
		foreach ( array( 'publish', 'future', 'draft', 'pending', 'private' ) as $status ) {
			$object = get_post_status_object( $status );
			if ( $object ) {
				$out[ $status ] = $object->label;
			}
		}
		return $out;
	}

	/** User roles a User field can be limited to, by role key. */
	public static function user_role_options() {
		$out = array();
		foreach ( wp_roles()->get_names() as $key => $name ) {
			$out[ $key ] = translate_user_role( $name );
		}
		return $out;
	}

	public static function taxonomy_options() {
		$out = array();
		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $tax ) {
			$out[ $tax->name ] = $tax->labels->singular_name ? $tax->labels->singular_name : $tax->label;
		}
		return $out;
	}
}
