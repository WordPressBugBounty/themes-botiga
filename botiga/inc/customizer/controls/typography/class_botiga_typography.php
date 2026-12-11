<?php
class Botiga_Typography_Control extends WP_Customize_Control {
	/**
	 * The type of control being rendered.
	 */
	public $type = 'botiga-google_fonts';

	/**
	 * The list of Google Fonts.
	 */
	private $font_list = false;

	/**
	 * The saved font values decoded from JSON.
	 */
	private $font_values = array();

	/**
	 * The index of the saved font within the list of Google Fonts.
	 */
	private $font_list_index = 0;

	/**
	 * The number of fonts to display from the JSON file. Either a positive integer or 'all'. Default is 'all'.
	 */
	private $font_count = 'all';

	/**
	 * Get our list of fonts from the JSON file.
	 */
	public function __construct( $manager, $id, $args = array(), $options = array() ) {
		parent::__construct( $manager, $id, $args );

		if ( isset( $this->input_attrs['font_count'] ) && 'all' !== strtolower( $this->input_attrs['font_count'] ) ) {
			$this->font_count = abs( (int) $this->input_attrs['font_count'] ) > 0 ? abs( (int) $this->input_attrs['font_count'] ) : 'all';
		}

		$this->font_list = $this->get_google_fonts( 'all' );
		$this->font_values = json_decode( $this->value( 'family' ) );

		if ( ! is_object( $this->font_values ) ) {
			$this->font_values = (object) array(
				'font'          => 'System default',
				'regularweight' => '400',
				'category'      => 'sans-serif',
			);
		}

		$this->font_list_index = $this->get_font_index( $this->font_list, $this->font_values->font );

		if ( false === $this->font_list_index ) {
			$this->font_list_index = 0;
		}
	}

	/**
	 * Enqueue our scripts and styles.
	 */
	public function enqueue() {
		wp_enqueue_script( 'botiga-select2', get_template_directory_uri() . '/assets/vendor/select2/select2.full.min.js', array( 'jquery' ), '4.0.13', true );
		wp_enqueue_style( 'botiga-select2', get_template_directory_uri() . '/assets/vendor/select2/select2.min.css', array(), '4.0.13', 'all' );
	}

	/**
	 * Render the control in the Customizer.
	 */
	public function render_content() {
		if ( ! empty( $this->font_list ) && 'error' !== $this->font_list ) {
			$selected_font = ! empty( $this->font_values->font ) ? $this->font_values->font : 'System default';
			$font          = isset( $this->font_list[ $this->font_list_index ] ) ? $this->font_list[ $this->font_list_index ] : reset( $this->font_list );
			?>
			<?php if ( ! empty( $this->label ) ) { ?>
				<span class="customize-control-title"><?php echo esc_html( $this->label ); ?></span>
			<?php } ?>
			<?php if ( ! empty( $this->description ) ) { ?>
				<span class="customize-control-description"><?php echo esc_html( $this->description ); ?></span>
			<?php } ?>
			<div class="google_fonts_select_control popover-block">
				<input type="hidden" id="<?php echo esc_attr( $this->id ); ?>" name="<?php echo esc_attr( $this->id ); ?>" value="<?php echo esc_attr( $this->value( 'family' ) ); ?>" class="customize-control-google-font-selection" <?php $this->link( 'family' ); ?> />
				<div class="google-fonts">
					<div class="customize-control-title"><?php esc_html_e( 'Font family', 'botiga' ); ?></div>
					<select class="google-fonts-list" data-font-count="<?php echo esc_attr( $this->font_count ); ?>">
						<option value="<?php echo esc_attr( $selected_font ); ?>" selected="selected"><?php echo esc_html( $selected_font ); ?></option>
					</select>
				</div>

				<div class="range-slider-wrapper cols2-control">
					<div class="customize-control-title"><?php esc_html_e( 'Font weight', 'botiga' ); ?></div>
					<?php if ( ! isset( $this->input_attrs['disableRegular'] ) || false === $this->input_attrs['disableRegular'] ) : ?>
						<select class="google-fonts-regularweight-style w50">
							<?php
							if ( ! empty( $font->variants ) ) {
								foreach ( $font->variants as $variant ) {
									echo '<option value="' . esc_attr( $variant ) . '" ' . selected( $this->font_values->regularweight, $variant, false ) . '>' . esc_html( $variant ) . '</option>';
								}
							}
							?>
						</select>
					<?php endif; ?>
				</div>

				<input type="hidden" class="google-fonts-category" value="<?php echo esc_attr( $this->font_values->category ); ?>">
			</div>
			<?php
		} elseif ( 'error' === $this->font_list ) {
			$error_message = sprintf(
				/* translators: 1: How to use Adobe Fonts docs link. */
				__( '<p class="botiga-customize-error">Something went wrong and the Google Fonts couldn\'t be loaded. Please contact our support <a href="%s" target="_blank">here</a> to get help.', 'botiga' ),
				'https://athemes.com/support/'
			);

			if ( defined( 'BOTIGA_AWL_ACTIVE' ) ) {
				$error_message = __( '<p class="botiga-customize-error">Something went wrong and the Google Fonts couldn\'t be loaded.', 'botiga' );
			}

			echo wp_kses_post( $error_message );
		}
	}

	/**
	 * Find the index of the saved font in the Google Fonts array.
	 *
	 * @param array  $haystack The Google Fonts array.
	 * @param string $needle  The saved font family.
	 * @return int|false
	 */
	public function get_font_index( $haystack, $needle ) {
		if ( 'error' === $haystack ) {
			return false;
		}

		foreach ( $haystack as $key => $font ) {
			if ( $font->family === $needle ) {
				return $key;
			}
		}

		return false;
	}

	/**
	 * Return the complete Google Fonts list.
	 *
	 * @param int|string $count The number of fonts to return.
	 * @return array
	 */
	public function get_google_fonts( $count = 30 ) {
		return botiga_get_google_fonts( true );
	}
}
