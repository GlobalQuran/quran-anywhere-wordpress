<?php
/**
 * Sidebar / footer widget: one verse card.
 */
defined( 'ABSPATH' ) || exit;

class Global_Quran_Widget extends WP_Widget {

	public function __construct() {
		parent::__construct(
			'globalquran_verse',
			__( 'Global Quran Verse card', 'global-quran' ),
			array( 'description' => __( 'One ayah, a range of ayahs, or a short surah.', 'global-quran' ) )
		);
	}

	public function widget( $args, $instance ) {
		$atts = array( 'ref' => $instance['ref'] ?? '112:1-4' );
		foreach ( array( 'style', 'size' ) as $k ) {
			if ( ! empty( $instance[ $k ] ) ) {
				$atts[ $k ] = $instance[ $k ];
			}
		}
		$html = Global_Quran_Verse::render( $atts );
		if ( $html === '' ) {
			return;
		}
		echo $args['before_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( ! empty( $instance['title'] ) ) {
			echo $args['before_title'] . esc_html( apply_filters( 'widget_title', $instance['title'] ) ) . $args['after_title']; // phpcs:ignore WordPress.Security.EscapeOutput
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in Global_Quran_Verse::render()
		echo $args['after_widget']; // phpcs:ignore WordPress.Security.EscapeOutput
	}

	public function form( $instance ) {
		$title = $instance['title'] ?? '';
		$ref   = $instance['ref'] ?? '112:1-4';
		$style = $instance['style'] ?? '';
		$size  = $instance['size'] ?? '';
		?>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Title', 'global-quran' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>"></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'ref' ) ); ?>"><?php esc_html_e( 'Verse', 'global-quran' ); ?></label>
		<input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'ref' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'ref' ) ); ?>" type="text" value="<?php echo esc_attr( $ref ); ?>" placeholder="2:255">
		<small><?php esc_html_e( 'An ayah (2:255), a range (112:1-4) or a surah (112).', 'global-quran' ); ?></small></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>"><?php esc_html_e( 'Style', 'global-quran' ); ?></label>
		<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'style' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'style' ) ); ?>">
			<option value=""><?php esc_html_e( 'Default (from Global Quran settings)', 'global-quran' ); ?></option>
			<option value="day" <?php selected( $style, 'day' ); ?>><?php esc_html_e( 'Day', 'global-quran' ); ?></option>
			<option value="night" <?php selected( $style, 'night' ); ?>><?php esc_html_e( 'Night', 'global-quran' ); ?></option>
			<option value="match" <?php selected( $style, 'match' ); ?>><?php esc_html_e( 'Match my theme', 'global-quran' ); ?></option>
		</select></p>
		<p><label for="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>"><?php esc_html_e( 'Arabic size', 'global-quran' ); ?></label>
		<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'size' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'size' ) ); ?>">
			<option value=""><?php esc_html_e( 'Default', 'global-quran' ); ?></option>
			<option value="s" <?php selected( $size, 's' ); ?>><?php esc_html_e( 'Small', 'global-quran' ); ?></option>
			<option value="m" <?php selected( $size, 'm' ); ?>><?php esc_html_e( 'Medium', 'global-quran' ); ?></option>
			<option value="l" <?php selected( $size, 'l' ); ?>><?php esc_html_e( 'Large', 'global-quran' ); ?></option>
		</select></p>
		<?php
	}

	public function update( $new, $old ) {
		return array(
			'title' => sanitize_text_field( $new['title'] ?? '' ),
			'ref'   => preg_match( '/^\s*\d{1,3}(\s*[:.]\s*\d{1,3}(\s*[-–—]\s*\d{1,3})?)?\s*$/u', (string) ( $new['ref'] ?? '' ) ) ? trim( $new['ref'] ) : '112:1-4',
			'style' => Global_Quran_Settings::pick( $new['style'] ?? '', array( 'day', 'night', 'match' ), '' ),
			'size'  => Global_Quran_Settings::pick( $new['size'] ?? '', array( 's', 'm', 'l' ), '' ),
		);
	}
}
