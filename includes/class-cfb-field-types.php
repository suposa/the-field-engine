<?php
/**
 * Field type schema.
 *
 * This single definition drives three things: the type picker and settings forms in the
 * builder UI, the server-side sanitizer, and (together with CFB_Registrar) the mapping to
 * Carbon Fields calls.
 *
 * Setting types understood by the UI and the sanitizer:
 *   text | textarea | number | checkbox | select | choices | checks
 *
 * "default" describes the control used for the field's default value:
 *   text | textarea | bool | choice | choices | none
 */

defined( 'ABSPATH' ) || exit;

class CFB_Field_Types {

	/** Names Carbon Fields reserves inside complex field groups. */
	const RESERVED_CHILD_NAMES = array( 'value', '_type' );

	public static function categories() {
		return array(
			'basic'    => __( 'Basic', 'visual-custom-fields' ),
			'choice'   => __( 'Choice', 'visual-custom-fields' ),
			'content'  => __( 'Content', 'visual-custom-fields' ),
			'datetime' => __( 'Date & Time', 'visual-custom-fields' ),
			'relational' => __( 'Relational', 'visual-custom-fields' ),
			'advanced' => __( 'Advanced', 'visual-custom-fields' ),
			'layout'   => __( 'Layout', 'visual-custom-fields' ),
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
			'label' => __( 'Choices', 'visual-custom-fields' ),
			'type'  => 'choices',
		);
		$multiple = array(
			'key'   => 'multiple',
			'label' => __( 'Allow multiple selections', 'visual-custom-fields' ),
			'type'  => 'checkbox',
		);
		$return_object = array(
			'key'     => 'return',
			'label'   => __( 'Return format', 'visual-custom-fields' ),
			'type'    => 'select',
			'default' => 'id',
			'options' => array(
				'id'     => 'ID',
				'object' => 'Object',
			),
			'help'    => __( 'What get_sfield() gives back.', 'visual-custom-fields' ),
		);

		$statuses = array(
			'key'     => 'post_statuses',
			'label'   => __( 'Post statuses', 'visual-custom-fields' ),
			'type'    => 'checks',
			'options' => 'post_statuses',
			'default' => array(),
			'help'    => __( 'Which posts the picker offers. Leave all unticked to offer every post that is not in the trash.', 'visual-custom-fields' ),
		);
		$roles = array(
			'key'     => 'roles',
			'label'   => __( 'Roles', 'visual-custom-fields' ),
			'type'    => 'checks',
			'options' => 'user_roles',
			'default' => array(),
			'help'    => __( 'Only offer users with these roles. Leave all unticked for every user.', 'visual-custom-fields' ),
		);
		$media_return = array(
			'key'     => 'return',
			'label'   => __( 'Return format', 'visual-custom-fields' ),
			'type'    => 'select',
			'default' => 'value',
			'options' => array(
				'value' => 'As stored (ID or URL)',
				'array' => 'Array (id, url, alt, title, sizes…)',
			),
			'help'    => __( 'What get_sfield() gives back. The array also lists the URL of every image size.', 'visual-custom-fields' ),
		);

		$types = array(
			'text'          => array(
				'label'    => __( 'Text', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-editor-textcolor',
				'desc'     => __( 'Single line of text, email, URL, number…', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => array(
					array(
						'key'     => 'input_type',
						'label'   => __( 'Input type', 'visual-custom-fields' ),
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
						'label' => __( 'Placeholder Text', 'visual-custom-fields' ),
						'help' => __( 'Appears within the input', 'visual-custom-fields' ),
						'type'  => 'text',
					),
					array(
							'key'   => 'prepend',
							'label' => __( 'Prepend', 'visual-custom-fields' ),
							'help'  => __( 'Text shown before the input in the editor, such as $. It is not saved with the value.', 'visual-custom-fields' ),
							'type'  => 'text',
						),
						array(
							'key'   => 'append',
							'label' => __( 'Append', 'visual-custom-fields' ),
							'help'  => __( 'Text shown after the input in the editor, such as kg or %. It is not saved with the value.', 'visual-custom-fields' ),
							'type'  => 'text',
						),
						array(
						'key'     => 'maxlength',
						'label'   => __( 'Character Limit', 'visual-custom-fields' ),
						'help'   => __( 'Leave blank for no limit', 'visual-custom-fields' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'not_in' => array( 'number' ) ),
					),
					array(
						'key'     => 'min',
						'label'   => __( 'Minimum value', 'visual-custom-fields' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'     => 'max',
						'label'   => __( 'Maximum value', 'visual-custom-fields' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'     => 'step',
						'label'   => __( 'Step', 'visual-custom-fields' ),
						'type'    => 'number',
						'show_if' => array( 'key' => 'input_type', 'in' => array( 'number' ) ),
					),
					array(
						'key'   => 'readonly',
						'label' => __( 'Read only', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'textarea'      => array(
				'label'    => __( 'Text Area', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-text',
				'desc'     => __( 'Multi-line plain text.', 'visual-custom-fields' ),
				'default'  => 'textarea',
				'settings' => array(
					array(
						'key'     => 'rows',
						'label'   => __( 'Rows', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 4,
					),
					array(
						'key'   => 'placeholder',
						'label' => __( 'Placeholder Text', 'visual-custom-fields' ),
						'help' => __( 'Appears within the input', 'visual-custom-fields' ),
						'type'  => 'text',
					),
					array(
						'key'   => 'maxlength',
						'label' => __( 'Character Limit', 'visual-custom-fields' ),
						'help' => __( 'Leave blank for no limit', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'readonly',
						'label' => __( 'Read only', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'rich_text'     => array(
				'label'    => __( 'Rich Text', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-edit-page',
				'desc'     => __( 'WordPress visual (TinyMCE) editor.', 'visual-custom-fields' ),
				'default'  => 'textarea',
				'settings' => array(
					array(
						'key'     => 'media_buttons',
						'label'   => __( 'Show "Add Media" button', 'visual-custom-fields' ),
						'type'    => 'checkbox',
						'default' => true,
					),
					array(
						'key'     => 'toolbar',
						'label'   => __( 'Toolbar', 'visual-custom-fields' ),
						'type'    => 'select',
						'default' => 'full',
						'options' => array(
							'full'  => 'Full',
							'basic' => 'Basic (bold, italic, lists, links)',
						),
					),
					array(
						'key'     => 'tabs',
						'label'   => __( 'Editor tabs', 'visual-custom-fields' ),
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
						'label' => __( 'Height (px)', 'visual-custom-fields' ),
						'type'  => 'number',
						'help'  => __( 'Minimum height of the editor, between 100 and 1000, rounded to the nearest 50. Leave empty for the default.', 'visual-custom-fields' ),
					),
				),
			),
			'range'         => array(
				'label'    => __( 'Range', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-leftright',
				'desc'     => __( 'A slider for picking a number between a minimum and a maximum.', 'visual-custom-fields' ),
				'carbon'   => 'text',
				'default'  => 'text',
				'settings' => array(
					array(
						'key'     => 'min',
						'label'   => __( 'Minimum value', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 0,
					),
					array(
						'key'     => 'max',
						'label'   => __( 'Maximum value', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 100,
					),
					array(
						'key'     => 'step',
						'label'   => __( 'Step', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 1,
					),
				),
			),
			'hidden'        => array(
				'label'    => __( 'Hidden', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-hidden',
				'desc'     => __( 'Stores a value without showing an input.', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => array(),
			),
			'html'          => array(
				'label'    => __( 'HTML Block', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-editor-code',
				'desc'     => __( 'Static HTML shown in the editor, stores nothing.', 'visual-custom-fields' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'content',
						'label' => __( 'HTML content', 'visual-custom-fields' ),
						'type'  => 'textarea',
						'html'  => true,
					),
				),
			),
			'message'       => array(
				'label'    => __( 'Message', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-info-outline',
				'carbon'   => 'html',
				'desc'     => __( 'A note shown to editors, with its label. Plain text, stores nothing.', 'visual-custom-fields' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'message',
						'label' => __( 'Message', 'visual-custom-fields' ),
						'type'  => 'textarea',
						'help'  => __( 'Plain text: HTML tags are removed when the field group is saved. Use an HTML Block for markup.', 'visual-custom-fields' ),
					),
					array(
						'key'     => 'newlines',
						'label'   => __( 'Line breaks', 'visual-custom-fields' ),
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
				'label'    => __( 'Separator', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-minus',
				'desc'     => __( 'A heading line that splits the fields visually.', 'visual-custom-fields' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(),
			),

			'accordion'     => array(
				'label'    => __( 'Accordion', 'visual-custom-fields' ),
				'category' => 'basic',
				'icon'     => 'dashicons-arrow-down-alt2',
				'carbon'   => 'separator',
				'desc'     => __( 'A heading that opens and closes the fields below it, up to the next accordion.', 'visual-custom-fields' ),
				'default'  => 'none',
				'required' => false,
				'settings' => array(
					array(
						'key'   => 'open',
						'label' => __( 'Open by default', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),

			'checkbox'      => array(
				'label'    => __( 'Checkbox', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-yes-alt',
				'desc'     => __( 'A single on/off tick box.', 'visual-custom-fields' ),
				'default'  => 'bool',
				'settings' => array(
					array(
						'key'     => 'option_value',
						'label'   => __( 'Value when ticked', 'visual-custom-fields' ),
						'type'    => 'text',
						'default' => 'yes',
					),
				),
			),
			'true_false'    => array(
				'label'    => __( 'True / False', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-controls-pause',
				'desc'     => __( 'A yes/no switch. get_sfield() returns true or false.', 'visual-custom-fields' ),
				'carbon'   => 'checkbox',
				'default'  => 'bool',
				'settings' => array(
					array(
						'key'     => 'ui',
						'label'   => __( 'Show as a toggle switch', 'visual-custom-fields' ),
						'type'    => 'checkbox',
						'default' => true,
					),
				),
			),
			'button_group'  => array(
				'label'    => __( 'Button Group', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-ellipsis',
				'desc'     => __( 'Pick one option from a row of buttons.', 'visual-custom-fields' ),
				'carbon'   => 'radio',
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'radio'         => array(
				'label'    => __( 'Radio', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-marker',
				'desc'     => __( 'Pick one option from a list.', 'visual-custom-fields' ),
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'select'        => array(
				'label'    => __( 'Select', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-menu-alt3',
				'desc'     => __( 'Dropdown with a single choice.', 'visual-custom-fields' ),
				'default'  => 'choice',
				'settings' => array(
					$choices,
					array(
						'key'   => 'allow_empty',
						'label' => __( 'Allow no selection', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'icon_picker'   => array(
				'label'    => __( 'Icon Picker', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-star-filled',
				'carbon'   => 'text',
				'desc'     => __( 'Pick an icon from a grid, with search. Saves its class, e.g. dashicons-admin-home or fa-solid fa-house.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'sets',
						'label'   => __( 'Icon library', 'visual-custom-fields' ),
						'type'    => 'select',
						'default' => 'both',
						'options' => array(
							'both'        => __( 'Dashicons and Font Awesome Free', 'visual-custom-fields' ),
							'dashicons'   => __( 'Dashicons (WordPress), 349 icons', 'visual-custom-fields' ),
							'fontawesome' => __( 'Font Awesome Free, 2,000+ icons', 'visual-custom-fields' ),
						),
						'help'    => __( 'Which icons the picker offers. Dashicons are saved as dashicons-name, Font Awesome as fa-solid fa-name.', 'visual-custom-fields' ),
					),
				),
			),

			'multiselect'   => array(
				'label'    => __( 'Multi Select', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-list-view',
				'desc'     => __( 'Dropdown allowing several choices.', 'visual-custom-fields' ),
				'default'  => 'choices',
				'settings' => array( $choices ),
			),
			'set'           => array(
				'label'    => __( 'Checkbox Set', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-forms',
				'desc'     => __( 'A group of checkboxes.', 'visual-custom-fields' ),
				'default'  => 'choices',
				'settings' => array(
					$choices,
					array(
						'key'   => 'limit_options',
						'label' => __( 'Show first N options, collapse the rest', 'visual-custom-fields' ),
						'type'  => 'number',
					),
				),
			),
			'radio_image'   => array(
				'label'    => __( 'Radio Image', 'visual-custom-fields' ),
				'category' => 'choice',
				'icon'     => 'dashicons-format-image',
				'desc'     => __( 'Pick one option from a set of images.', 'visual-custom-fields' ),
				'default'  => 'choice',
				'settings' => array(
					array(
						'key'   => 'choices',
						'label' => __( 'Choices', 'visual-custom-fields' ),
						'type'  => 'choices',
						'image' => true,
					),
				),
			),

			'image'         => array(
				'label'    => __( 'Image', 'visual-custom-fields' ),
				'category' => 'content',
				'icon'     => 'dashicons-format-image',
				'desc'     => __( 'Choose one image from the media library.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'value_type',
						'label'   => __( 'Store as', 'visual-custom-fields' ),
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
				'label'    => __( 'File', 'visual-custom-fields' ),
				'category' => 'content',
				'icon'     => 'dashicons-media-default',
				'desc'     => __( 'Choose one file from the media library.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'value_type',
						'label'   => __( 'Store as', 'visual-custom-fields' ),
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
						'label' => __( 'Allowed file types', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated, e.g. audio, video, application/pdf. Leave empty for all.', 'visual-custom-fields' ),
					),
				),
			),
			'media_gallery' => array(
				'label'    => __( 'Media Gallery', 'visual-custom-fields' ),
				'category' => 'content',
				'icon'     => 'dashicons-images-alt2',
				'desc'     => __( 'A sortable list of media files.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'file_types',
						'label' => __( 'Allowed file types', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated, e.g. image, video. Leave empty for all.', 'visual-custom-fields' ),
					),
					array(
						'key'   => 'duplicates',
						'label' => __( 'Allow the same file more than once', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'edit_inline',
						'label' => __( 'Allow editing items inline', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'link'          => array(
				'label'    => __( 'Link', 'visual-custom-fields' ),
				'category' => 'content',
				'icon'     => 'dashicons-admin-links',
				'desc'     => __( 'URL, link text and "open in a new tab". get_sfield() returns an array.', 'visual-custom-fields' ),
				'carbon'   => 'complex',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'return',
						'label'   => __( 'Return format', 'visual-custom-fields' ),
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
				'label'    => __( 'oEmbed', 'visual-custom-fields' ),
				'category' => 'content',
				'icon'     => 'dashicons-video-alt3',
				'desc'     => __( 'Paste a YouTube, Vimeo, Twitter… URL and preview it.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'width',
						'label' => __( 'Embed width (px)', 'visual-custom-fields' ),
						'type'  => 'number',
						'help'  => __( 'Used when the embed is printed with the_sfield(). Leave empty to use WordPress\'s default.', 'visual-custom-fields' ),
					),
					array(
						'key'   => 'height',
						'label' => __( 'Embed height (px)', 'visual-custom-fields' ),
						'type'  => 'number',
					),
				),
			),

			'date'          => array(
				'label'    => __( 'Date', 'visual-custom-fields' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-calendar-alt',
				'desc'     => __( 'Date picker.', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => array(
					...self::format_settings( 'date' ),
					array(
						'key'     => 'storage',
						'label'   => __( 'Stored as', 'visual-custom-fields' ),
						'type'    => 'select',
						'default' => 'iso',
						'options' => array(
							'iso'     => __( '2026-10-25 (Y-m-d)', 'visual-custom-fields' ),
							'compact' => __( '20261025 (Ymd)', 'visual-custom-fields' ),
						),
						'help'    => __( 'How the date is saved in the database. Choose the second option when another tool or plugin expects dates as YYYYMMDD. Values already saved in either form still show correctly in the editor.', 'visual-custom-fields' ),
					),
				),
			),
			'time'          => array(
				'label'    => __( 'Time', 'visual-custom-fields' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-clock',
				'desc'     => __( 'Time picker.', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => self::format_settings( 'time' ),
			),
			'date_time'     => array(
				'label'    => __( 'Date & Time', 'visual-custom-fields' ),
				'category' => 'datetime',
				'icon'     => 'dashicons-calendar',
				'desc'     => __( 'Date and time picker.', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => self::format_settings( 'date_time' ),
			),

			'color'         => array(
				'label'    => __( 'Color', 'visual-custom-fields' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-art',
				'desc'     => __( 'Color picker.', 'visual-custom-fields' ),
				'default'  => 'text',
				'settings' => array(
					array(
						'key'   => 'alpha',
						'label' => __( 'Allow transparency (alpha)', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'palette',
						'label' => __( 'Palette', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated hex colors, e.g. #ff0000, #00ff00. Leave empty for the default palette.', 'visual-custom-fields' ),
					),
				),
			),
			'map'           => array(
				'label'    => __( 'Google Map', 'visual-custom-fields' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-location-alt',
				'desc'     => __( 'Pick a location on a map. Needs a Google Maps API key (Tools & Settings).', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'lat',
						'label'   => __( 'Default latitude', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 37.4219983,
					),
					array(
						'key'     => 'lng',
						'label'   => __( 'Default longitude', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => -122.084,
					),
					array(
						'key'     => 'zoom',
						'label'   => __( 'Default zoom', 'visual-custom-fields' ),
						'type'    => 'number',
						'default' => 14,
					),
				),
			),
			'post_object'   => array(
				'label'    => __( 'Post Object', 'visual-custom-fields' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-post',
				'desc'     => __( 'Pick one (or more) posts, pages or custom post type entries.', 'visual-custom-fields' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'visual-custom-fields' ),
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
				'label'    => __( 'Page Link', 'visual-custom-fields' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-page',
				'desc'     => __( 'Pick a page or post. get_sfield() returns its URL.', 'visual-custom-fields' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'visual-custom-fields' ),
						'type'    => 'checks',
						'options' => 'post_types',
						'default' => array( 'page' ),
					),
					$statuses,
					$multiple,
				),
			),
			'user'          => array(
				'label'    => __( 'User', 'visual-custom-fields' ),
				'category' => 'relational',
				'icon'     => 'dashicons-admin-users',
				'desc'     => __( 'Pick one (or more) users.', 'visual-custom-fields' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					$roles,
					$multiple,
					array_merge( $return_object, array( 'options' => array( 'id' => 'User ID', 'object' => 'WP_User object' ) ) ),
				),
			),
			'taxonomy'      => array(
				'label'    => __( 'Taxonomy', 'visual-custom-fields' ),
				'category' => 'relational',
				'icon'     => 'dashicons-tag',
				'desc'     => __( 'Pick one (or more) terms.', 'visual-custom-fields' ),
				'carbon'   => 'association',
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'taxonomies',
						'label'   => __( 'Taxonomies', 'visual-custom-fields' ),
						'type'    => 'checks',
						'options' => 'taxonomies',
						'default' => array( 'category' ),
					),
					$multiple,
					array_merge( $return_object, array( 'options' => array( 'id' => 'Term ID', 'object' => 'WP_Term object' ) ) ),
					array(
						'key'   => 'save_terms',
						'label' => __( 'Also assign the selected terms to the post', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'association'   => array(
				'label'    => __( 'Relationship', 'visual-custom-fields' ),
				'category' => 'relational',
				'icon'     => 'dashicons-networking',
				'desc'     => __( 'Link to posts, terms, users or comments.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'     => 'post_types',
						'label'   => __( 'Post types', 'visual-custom-fields' ),
						'type'    => 'checks',
						'options' => 'post_types',
						'default' => array( 'post' ),
					),
					array(
						'key'     => 'taxonomies',
						'label'   => __( 'Taxonomies', 'visual-custom-fields' ),
						'type'    => 'checks',
						'options' => 'taxonomies',
					),
					array(
						'key'   => 'users',
						'label' => __( 'Users', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'comments',
						'label' => __( 'Comments', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'min',
						'label' => __( 'Minimum selections', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'max',
						'label' => __( 'Maximum selections', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'per_page',
						'label' => __( 'Items per page in the picker', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'duplicates',
						'label' => __( 'Allow the same item more than once', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
				),
			),
			'sidebar'       => array(
				'label'    => __( 'Sidebar', 'visual-custom-fields' ),
				'category' => 'advanced',
				'icon'     => 'dashicons-align-pull-right',
				'desc'     => __( 'Pick one of the registered widget areas.', 'visual-custom-fields' ),
				'default'  => 'none',
				'settings' => array(
					array(
						'key'   => 'disable_add_new',
						'label' => __( 'Do not let editors create new sidebars', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'   => 'excluded',
						'label' => __( 'Excluded sidebar IDs', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'Comma separated sidebar IDs to hide from the list.', 'visual-custom-fields' ),
					),
				),
			),

			'complex'       => array(
				'label'    => __( 'Repeater / Layouts', 'visual-custom-fields' ),
				'category' => 'layout',
				'icon'     => 'dashicons-screenoptions',
				'desc'     => __( 'A repeatable set of sub fields. One layout = repeater, several layouts = flexible content.', 'visual-custom-fields' ),
				'default'  => 'none',
				'required' => false,
				'groups'   => true,
				'settings' => array(
					array(
						'key'     => 'layout',
						'label'   => __( 'Display', 'visual-custom-fields' ),
						'type'    => 'select',
						'default' => 'table',
						'options' => array(
							'table'             => 'Table',
							'grid'              => 'Stacked rows',
							'tabbed-horizontal' => 'Tabs (horizontal)',
							'tabbed-vertical'   => 'Tabs (vertical)',
						),
						'help'    => __( 'Table puts each sub field in its own column, with a numbered row. It suits a few short fields, and falls back to stacked rows when the field has several layouts.', 'visual-custom-fields' ),
					),
					array(
						'key'   => 'singular',
						'label' => __( 'Singular label', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'Used on the "Add …" button, e.g. Slide.', 'visual-custom-fields' ),
					),
					array(
						'key'   => 'plural',
						'label' => __( 'Plural label', 'visual-custom-fields' ),
						'type'  => 'text',
						'help'  => __( 'e.g. Slides.', 'visual-custom-fields' ),
					),
					array(
						'key'   => 'min',
						'label' => __( 'Minimum rows', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'max',
						'label' => __( 'Maximum rows', 'visual-custom-fields' ),
						'type'  => 'number',
					),
					array(
						'key'   => 'collapsed',
						'label' => __( 'Start with rows collapsed', 'visual-custom-fields' ),
						'type'  => 'checkbox',
					),
					array(
						'key'     => 'duplicates',
						'label'   => __( 'Allow editors to duplicate rows', 'visual-custom-fields' ),
						'type'    => 'checkbox',
						'default' => true,
					),
				),
			),
			'group'         => array(
				'label'    => __( 'Group', 'visual-custom-fields' ),
				'category' => 'layout',
				'icon'     => 'dashicons-feedback',
				'desc'     => __( 'Keeps a few sub fields together under one name. get_sfield() returns an array.', 'visual-custom-fields' ),
				'carbon'   => 'complex',
				'default'  => 'none',
				'required' => false,
				'groups'   => true,
				'single'   => true,
				'settings' => array(),
			),
			'clone'         => array(
				'label'       => __( 'Clone', 'visual-custom-fields' ),
				'category'    => 'layout',
				'icon'        => 'dashicons-admin-page',
				'desc'        => __( 'Reuses every field of another field group here, so you define them once.', 'visual-custom-fields' ),
				'default'     => 'none',
				'required'    => false,
				'conditional' => false,
				'width'       => false,
				'help'        => false,
				'settings'    => array(
					array(
						'key'   => 'group',
						'label' => __( 'Field group to clone', 'visual-custom-fields' ),
						'type'  => 'groupref',
					),
					array(
						'key'   => 'prefix',
						'label' => __( 'Prefix the cloned field names with this field\'s name', 'visual-custom-fields' ),
						'type'  => 'checkbox',
						'help'  => __( 'Lets you clone the same group twice in one place, e.g. hero_title and footer_title.', 'visual-custom-fields' ),
					),
				),
			),
			'tab'           => array(
				'label'      => __( 'Tab', 'visual-custom-fields' ),
				'category'   => 'layout',
				'icon'       => 'dashicons-category',
				'desc'       => __( 'Starts a new tab. The fields below it (until the next tab) go inside it.', 'visual-custom-fields' ),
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
	 * and how it is printed by the_sfield().
	 *
	 * @return array<int,array>
	 */
	private static function format_settings( $type ) {
		$options = array();
		foreach ( self::format_presets( $type ) as $key => $preset ) {
			$options[ $key ] = $preset[0];
		}
		$default           = key( $options );
		$options['custom'] = __( 'Custom (set below)', 'visual-custom-fields' );

		$allowed = array(
			'date'      => 'd j D l m n M F y Y',
			'time'      => 'H g i s A',
			'date_time' => 'd j D l m n M F y Y H g i s A',
		);
		return array(
			array(
				'key'     => 'format',
				'label'   => __( 'Display format', 'visual-custom-fields' ),
				'type'    => 'select',
				'default' => $default,
				'options' => $options,
			),
			array(
				'key'   => 'custom_format',
				'label' => __( 'Custom display format', 'visual-custom-fields' ),
				'type'  => 'text',
				/* translators: %s: the PHP date format letters this field accepts */
				'help'  => sprintf( __( 'Used when Display format is Custom. PHP date letters: %s, with space - / . , : between them. A date needs a day, month and year; a time needs an hour and minutes, and A with g.', 'visual-custom-fields' ), $allowed[ $type ] ),
			),
			array(
				'key'   => 'output_format',
				'label' => __( 'Print format', 'visual-custom-fields' ),
				'type'  => 'text',
				'help'  => __( 'How the_sfield() and the shortcode print the value, as a PHP date format such as F j, Y. Leave empty to print it as stored. get_sfield() always returns the stored value.', 'visual-custom-fields' ),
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
			'email'    => array( __( 'Email', 'visual-custom-fields' ), __( 'A text field that must be a valid email address.', 'visual-custom-fields' ) ),
			'url'      => array( __( 'URL', 'visual-custom-fields' ), __( 'A text field that must be a valid web address.', 'visual-custom-fields' ) ),
			'number'   => array( __( 'Number', 'visual-custom-fields' ), __( 'A number, with optional minimum, maximum and step.', 'visual-custom-fields' ) ),
			'password' => array( __( 'Password', 'visual-custom-fields' ), __( 'A text field that hides what is typed.', 'visual-custom-fields' ) ),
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
			if ( CFB_POST_TYPE === $type->name || ( $type->_builtin && ! $type->public ) ) {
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
