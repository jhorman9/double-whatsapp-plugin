<?php
/**
 * Plugin Name: Jhorman Floating Contact Icons
 * Plugin URI: https://jhorman.com
 * Description: Permite mostrar dos o más iconos flotantes de contacto tipo WhatsApp, con números, colores, fuentes, posiciones y layout configurables desde WordPress.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Jhorman Nieto P
 * Author URI: https://jhorman.com
 * Text Domain: jhorman-contact-icons
 * Domain Path: /languages
 *
 * @package JhormanFloatingContactIcons
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'Jhorman_Floating_Contact_Icons' ) ) {
	/**
	 * Main plugin class.
	 */
	final class Jhorman_Floating_Contact_Icons {
		/**
		 * Option name in wp_options.
		 */
		private const OPTION_NAME = 'jfci_options';

		/**
		 * Plugin version.
		 */
		private const VERSION = '1.0.0';

		/**
		 * Boot plugin hooks.
		 */
		public static function init(): void {
			add_action( 'admin_menu', array( __CLASS__, 'register_admin_page' ) );
			add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
			add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_admin_assets' ) );
			add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_frontend_assets' ) );
			add_action( 'wp_footer', array( __CLASS__, 'render_footer_icons' ) );
			add_shortcode( 'jhorman_contact_icons', array( __CLASS__, 'render_shortcode' ) );
		}

		/**
		 * Plugin default settings.
		 *
		 * @return array<string, mixed>
		 */
		private static function defaults(): array {
			return array(
				'enabled'      => '1',
				'display_mode' => 'global', // global | shortcode | both.
				'position'     => 'bottom-right',
				'layout'       => 'column', // column | row.
				'gap'          => 12,
				'offset_x'     => 24,
				'offset_y'     => 24,
				'z_index'      => 9999,
				'font_family'  => 'theme',
				'items'        => array(
					array(
						'enabled'      => '1',
						'phone'        => '50760454821',
						'label'        => 'Reservar',
						'message'      => 'Hola, quiero más información.',
						'icon_style'   => 'whatsapp',
						'button_color' => '#25D366',
						'text_color'   => '#ffffff',
						'icon_color'   => '#ffffff',
					),
					array(
						'enabled'      => '1',
						'phone'        => '5073904072',
						'label'        => 'Delivery',
						'message'      => 'Hola, quiero hacer un pedido.',
						'icon_style'   => 'chat',
						'button_color' => '#128C7E',
						'text_color'   => '#ffffff',
						'icon_color'   => '#ffffff',
					),
				),
			);
		}

		/**
		 * Get saved settings merged with defaults.
		 *
		 * @return array<string, mixed>
		 */
		private static function get_options(): array {
			$saved    = get_option( self::OPTION_NAME, array() );
			$defaults = self::defaults();

			if ( ! is_array( $saved ) ) {
				return $defaults;
			}

			$options          = wp_parse_args( $saved, $defaults );
			$options['items'] = isset( $saved['items'] ) && is_array( $saved['items'] )
				? $saved['items']
				: $defaults['items'];

			return self::sanitize_options( $options );
		}

		/**
		 * Register settings.
		 */
		public static function register_settings(): void {
			register_setting(
				'jfci_settings_group',
				self::OPTION_NAME,
				array(
					'type'              => 'array',
					'sanitize_callback' => array( __CLASS__, 'sanitize_options' ),
					'default'           => self::defaults(),
				)
			);
		}

		/**
		 * Sanitize plugin settings.
		 *
		 * @param mixed $input Raw settings.
		 * @return array<string, mixed>
		 */
		public static function sanitize_options( $input ): array {
			$defaults = self::defaults();
			$input    = is_array( $input ) ? $input : array();

			$display_modes = array( 'global', 'shortcode', 'both' );
			$positions     = array( 'bottom-right', 'bottom-left', 'top-right', 'top-left' );
			$layouts       = array( 'column', 'row' );
			$fonts         = array( 'theme', 'system', 'arial', 'poppins', 'montserrat', 'georgia', 'tahoma' );
			$icon_styles   = array( 'whatsapp', 'chat', 'phone', 'outline' );

			$output = array(
				'enabled'      => empty( $input['enabled'] ) ? '0' : '1',
				'display_mode' => in_array( $input['display_mode'] ?? '', $display_modes, true ) ? sanitize_key( $input['display_mode'] ) : $defaults['display_mode'],
				'position'     => in_array( $input['position'] ?? '', $positions, true ) ? sanitize_key( $input['position'] ) : $defaults['position'],
				'layout'       => in_array( $input['layout'] ?? '', $layouts, true ) ? sanitize_key( $input['layout'] ) : $defaults['layout'],
				'gap'          => self::sanitize_integer_range( $input['gap'] ?? $defaults['gap'], 0, 64, $defaults['gap'] ),
				'offset_x'     => self::sanitize_integer_range( $input['offset_x'] ?? $defaults['offset_x'], 0, 200, $defaults['offset_x'] ),
				'offset_y'     => self::sanitize_integer_range( $input['offset_y'] ?? $defaults['offset_y'], 0, 200, $defaults['offset_y'] ),
				'z_index'      => self::sanitize_integer_range( $input['z_index'] ?? $defaults['z_index'], 1, 999999, $defaults['z_index'] ),
				'font_family'  => in_array( $input['font_family'] ?? '', $fonts, true ) ? sanitize_key( $input['font_family'] ) : $defaults['font_family'],
				'items'        => array(),
			);

			$items = isset( $input['items'] ) && is_array( $input['items'] ) ? $input['items'] : array();

			foreach ( $items as $item ) {
				if ( ! is_array( $item ) ) {
					continue;
				}

				$phone = self::sanitize_phone( $item['phone'] ?? '' );

				if ( '' === $phone ) {
					continue;
				}

				$button_color = sanitize_hex_color( $item['button_color'] ?? '' );
				$text_color   = sanitize_hex_color( $item['text_color'] ?? '' );
				$icon_color   = sanitize_hex_color( $item['icon_color'] ?? '' );
				$icon_style   = sanitize_key( $item['icon_style'] ?? 'whatsapp' );

				$output['items'][] = array(
					'enabled'      => empty( $item['enabled'] ) ? '0' : '1',
					'phone'        => $phone,
					'label'        => sanitize_text_field( $item['label'] ?? '' ),
					'message'      => sanitize_textarea_field( $item['message'] ?? '' ),
					'icon_style'   => in_array( $icon_style, $icon_styles, true ) ? $icon_style : 'whatsapp',
					'button_color' => $button_color ? $button_color : '#25D366',
					'text_color'   => $text_color ? $text_color : '#ffffff',
					'icon_color'   => $icon_color ? $icon_color : '#ffffff',
				);
			}

			if ( empty( $output['items'] ) ) {
				$output['items'] = $defaults['items'];
			}

			return $output;
		}

		/**
		 * Sanitize integer in range.
		 *
		 * @param mixed $value Raw value.
		 * @param int   $min Min value.
		 * @param int   $max Max value.
		 * @param int   $fallback Fallback.
		 * @return int
		 */
		private static function sanitize_integer_range( $value, int $min, int $max, int $fallback ): int {
			$value = absint( $value );

			if ( $value < $min || $value > $max ) {
				return $fallback;
			}

			return $value;
		}

		/**
		 * Keep phone only with digits.
		 * WhatsApp wa.me expects country code without +, spaces or dashes.
		 *
		 * @param mixed $phone Raw phone.
		 * @return string
		 */
		private static function sanitize_phone( $phone ): string {
			$phone = preg_replace( '/\D+/', '', (string) $phone );
			return is_string( $phone ) ? $phone : '';
		}

		/**
		 * Register admin page.
		 */
		public static function register_admin_page(): void {
			add_options_page(
				__( 'Iconos de contacto', 'jhorman-contact-icons' ),
				__( 'Iconos de contacto', 'jhorman-contact-icons' ),
				'manage_options',
				'jhorman-contact-icons',
				array( __CLASS__, 'render_admin_page' )
			);
		}

		/**
		 * Enqueue admin assets only on plugin settings page.
		 *
		 * @param string $hook Current admin hook.
		 */
		public static function enqueue_admin_assets( string $hook ): void {
			if ( 'settings_page_jhorman-contact-icons' !== $hook ) {
				return;
			}

			$base_url = plugin_dir_url( __FILE__ );

			wp_enqueue_style(
				'jfci-admin',
				$base_url . 'assets/admin.css',
				array(),
				self::VERSION
			);

			wp_enqueue_script(
				'jfci-admin',
				$base_url . 'assets/admin.js',
				array(),
				self::VERSION,
				true
			);
		}

		/**
		 * Register frontend assets.
		 */
		public static function register_frontend_assets(): void {
			wp_register_style(
				'jfci-frontend',
				plugin_dir_url( __FILE__ ) . 'assets/frontend.css',
				array(),
				self::VERSION
			);
		}

		/**
		 * Render settings page.
		 */
		public static function render_admin_page(): void {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			$options = self::get_options();
			?>
			<div class="wrap jfci-admin-wrap">
				<h1><?php esc_html_e( 'Iconos flotantes de contacto', 'jhorman-contact-icons' ); ?></h1>
				<p class="description">
					<?php esc_html_e( 'Agrega dos o más accesos tipo WhatsApp, define números, mensajes, colores, fuente, posición y si se muestran en fila o columna.', 'jhorman-contact-icons' ); ?>
				</p>

				<form method="post" action="options.php">
					<?php settings_fields( 'jfci_settings_group' ); ?>

					<div class="jfci-grid">
						<section class="jfci-panel">
							<h2><?php esc_html_e( 'Configuración general', 'jhorman-contact-icons' ); ?></h2>

							<table class="form-table" role="presentation">
								<tr>
									<th scope="row"><?php esc_html_e( 'Activar', 'jhorman-contact-icons' ); ?></th>
									<td>
										<label>
											<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[enabled]" value="1" <?php checked( '1', $options['enabled'] ); ?>>
											<?php esc_html_e( 'Mostrar iconos en el sitio', 'jhorman-contact-icons' ); ?>
										</label>
									</td>
								</tr>

								<tr>
									<th scope="row"><label for="jfci_display_mode"><?php esc_html_e( 'Dónde mostrar', 'jhorman-contact-icons' ); ?></label></th>
									<td>
										<select id="jfci_display_mode" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[display_mode]">
											<option value="global" <?php selected( 'global', $options['display_mode'] ); ?>><?php esc_html_e( 'En todo el sitio de forma flotante', 'jhorman-contact-icons' ); ?></option>
											<option value="shortcode" <?php selected( 'shortcode', $options['display_mode'] ); ?>><?php esc_html_e( 'Solo manual con shortcode', 'jhorman-contact-icons' ); ?></option>
											<option value="both" <?php selected( 'both', $options['display_mode'] ); ?>><?php esc_html_e( 'Ambos: flotante y shortcode', 'jhorman-contact-icons' ); ?></option>
										</select>
										<p class="description"><?php esc_html_e( 'Shortcode disponible: [jhorman_contact_icons]', 'jhorman-contact-icons' ); ?></p>
									</td>
								</tr>

								<tr>
									<th scope="row"><label for="jfci_position"><?php esc_html_e( 'Posición flotante', 'jhorman-contact-icons' ); ?></label></th>
									<td>
										<select id="jfci_position" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[position]">
											<option value="bottom-right" <?php selected( 'bottom-right', $options['position'] ); ?>><?php esc_html_e( 'Abajo derecha', 'jhorman-contact-icons' ); ?></option>
											<option value="bottom-left" <?php selected( 'bottom-left', $options['position'] ); ?>><?php esc_html_e( 'Abajo izquierda', 'jhorman-contact-icons' ); ?></option>
											<option value="top-right" <?php selected( 'top-right', $options['position'] ); ?>><?php esc_html_e( 'Arriba derecha', 'jhorman-contact-icons' ); ?></option>
											<option value="top-left" <?php selected( 'top-left', $options['position'] ); ?>><?php esc_html_e( 'Arriba izquierda', 'jhorman-contact-icons' ); ?></option>
										</select>
									</td>
								</tr>

								<tr>
									<th scope="row"><label for="jfci_layout"><?php esc_html_e( 'Alineación', 'jhorman-contact-icons' ); ?></label></th>
									<td>
										<select id="jfci_layout" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[layout]">
											<option value="column" <?php selected( 'column', $options['layout'] ); ?>><?php esc_html_e( 'Uno arriba de otro', 'jhorman-contact-icons' ); ?></option>
											<option value="row" <?php selected( 'row', $options['layout'] ); ?>><?php esc_html_e( 'Uno al lado del otro', 'jhorman-contact-icons' ); ?></option>
										</select>
									</td>
								</tr>

								<tr>
									<th scope="row"><label for="jfci_font_family"><?php esc_html_e( 'Fuente', 'jhorman-contact-icons' ); ?></label></th>
									<td>
										<select id="jfci_font_family" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[font_family]">
											<option value="theme" <?php selected( 'theme', $options['font_family'] ); ?>><?php esc_html_e( 'Fuente del tema', 'jhorman-contact-icons' ); ?></option>
											<option value="system" <?php selected( 'system', $options['font_family'] ); ?>><?php esc_html_e( 'System UI', 'jhorman-contact-icons' ); ?></option>
											<option value="arial" <?php selected( 'arial', $options['font_family'] ); ?>>Arial</option>
											<option value="poppins" <?php selected( 'poppins', $options['font_family'] ); ?>>Poppins</option>
											<option value="montserrat" <?php selected( 'montserrat', $options['font_family'] ); ?>>Montserrat</option>
											<option value="georgia" <?php selected( 'georgia', $options['font_family'] ); ?>>Georgia</option>
											<option value="tahoma" <?php selected( 'tahoma', $options['font_family'] ); ?>>Tahoma</option>
										</select>
										<p class="description"><?php esc_html_e( 'El plugin no carga Google Fonts para mantener mejor rendimiento; si tu tema ya carga Poppins o Montserrat, se aplicarán correctamente.', 'jhorman-contact-icons' ); ?></p>
									</td>
								</tr>

								<tr>
									<th scope="row"><?php esc_html_e( 'Espaciado', 'jhorman-contact-icons' ); ?></th>
									<td class="jfci-inline-fields">
										<label><?php esc_html_e( 'Separación', 'jhorman-contact-icons' ); ?> <input type="number" min="0" max="64" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[gap]" value="<?php echo esc_attr( (string) $options['gap'] ); ?>"> px</label>
										<label><?php esc_html_e( 'Offset X', 'jhorman-contact-icons' ); ?> <input type="number" min="0" max="200" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[offset_x]" value="<?php echo esc_attr( (string) $options['offset_x'] ); ?>"> px</label>
										<label><?php esc_html_e( 'Offset Y', 'jhorman-contact-icons' ); ?> <input type="number" min="0" max="200" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[offset_y]" value="<?php echo esc_attr( (string) $options['offset_y'] ); ?>"> px</label>
										<label><?php esc_html_e( 'Z-index', 'jhorman-contact-icons' ); ?> <input type="number" min="1" max="999999" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[z_index]" value="<?php echo esc_attr( (string) $options['z_index'] ); ?>"></label>
									</td>
								</tr>
							</table>
						</section>

						<section class="jfci-panel">
							<div class="jfci-panel-header">
								<div>
									<h2><?php esc_html_e( 'Iconos / números', 'jhorman-contact-icons' ); ?></h2>
									<p class="description"><?php esc_html_e( 'Puedes crear dos o más botones, cada uno con número, mensaje, etiqueta, icono y colores independientes.', 'jhorman-contact-icons' ); ?></p>
								</div>
								<button type="button" class="button button-secondary" data-jfci-add><?php esc_html_e( '+ Agregar icono', 'jhorman-contact-icons' ); ?></button>
							</div>

							<div class="jfci-list" data-jfci-list>
								<?php foreach ( $options['items'] as $index => $item ) : ?>
									<?php self::render_item_card( (int) $index, $item ); ?>
								<?php endforeach; ?>
							</div>
						</section>
					</div>

					<?php submit_button( __( 'Guardar configuración', 'jhorman-contact-icons' ) ); ?>
				</form>

				<template id="jfci-item-template">
					<?php self::render_item_card( '__INDEX__', array() ); ?>
				</template>
			</div>
			<?php
		}

		/**
		 * Render one admin item card.
		 *
		 * @param int|string          $index Item index or template placeholder.
		 * @param array<string,mixed> $item Item settings.
		 */
		private static function render_item_card( $index, array $item ): void {
			$defaults = self::defaults();
			$item     = wp_parse_args( $item, $defaults['items'][0] );
			$name     = self::OPTION_NAME . '[items][' . $index . ']';
			?>
			<article class="jfci-item-card" data-jfci-item>
				<div class="jfci-item-card__top">
					<strong><?php esc_html_e( 'Icono de contacto', 'jhorman-contact-icons' ); ?></strong>
					<button type="button" class="button-link-delete" data-jfci-remove><?php esc_html_e( 'Eliminar', 'jhorman-contact-icons' ); ?></button>
				</div>

				<div class="jfci-item-grid">
					<label class="jfci-checkbox">
						<input type="checkbox" name="<?php echo esc_attr( $name ); ?>[enabled]" value="1" <?php checked( '1', $item['enabled'] ); ?>>
						<?php esc_html_e( 'Activo', 'jhorman-contact-icons' ); ?>
					</label>

					<label>
						<span><?php esc_html_e( 'Número telefónico', 'jhorman-contact-icons' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[phone]" value="<?php echo esc_attr( $item['phone'] ); ?>" placeholder="50760454821">
						<small><?php esc_html_e( 'Usa código de país. Ejemplo Panamá: 50760454821.', 'jhorman-contact-icons' ); ?></small>
					</label>

					<label>
						<span><?php esc_html_e( 'Texto visible', 'jhorman-contact-icons' ); ?></span>
						<input type="text" name="<?php echo esc_attr( $name ); ?>[label]" value="<?php echo esc_attr( $item['label'] ); ?>" placeholder="Reservar">
					</label>

					<label>
						<span><?php esc_html_e( 'Mensaje inicial', 'jhorman-contact-icons' ); ?></span>
						<textarea rows="2" name="<?php echo esc_attr( $name ); ?>[message]" placeholder="Hola, quiero más información."><?php echo esc_textarea( $item['message'] ); ?></textarea>
					</label>

					<label>
						<span><?php esc_html_e( 'Icono', 'jhorman-contact-icons' ); ?></span>
						<select name="<?php echo esc_attr( $name ); ?>[icon_style]">
							<option value="whatsapp" <?php selected( 'whatsapp', $item['icon_style'] ); ?>><?php esc_html_e( 'WhatsApp clásico', 'jhorman-contact-icons' ); ?></option>
							<option value="chat" <?php selected( 'chat', $item['icon_style'] ); ?>><?php esc_html_e( 'Burbuja de chat', 'jhorman-contact-icons' ); ?></option>
							<option value="phone" <?php selected( 'phone', $item['icon_style'] ); ?>><?php esc_html_e( 'Teléfono', 'jhorman-contact-icons' ); ?></option>
							<option value="outline" <?php selected( 'outline', $item['icon_style'] ); ?>><?php esc_html_e( 'Contorno', 'jhorman-contact-icons' ); ?></option>
						</select>
					</label>

					<label>
						<span><?php esc_html_e( 'Color del botón', 'jhorman-contact-icons' ); ?></span>
						<input type="color" name="<?php echo esc_attr( $name ); ?>[button_color]" value="<?php echo esc_attr( $item['button_color'] ); ?>">
					</label>

					<label>
						<span><?php esc_html_e( 'Color del texto', 'jhorman-contact-icons' ); ?></span>
						<input type="color" name="<?php echo esc_attr( $name ); ?>[text_color]" value="<?php echo esc_attr( $item['text_color'] ); ?>">
					</label>

					<label>
						<span><?php esc_html_e( 'Color del icono', 'jhorman-contact-icons' ); ?></span>
						<input type="color" name="<?php echo esc_attr( $name ); ?>[icon_color]" value="<?php echo esc_attr( $item['icon_color'] ); ?>">
					</label>
				</div>
			</article>
			<?php
		}

		/**
		 * Render floating icons in footer.
		 */
		public static function render_footer_icons(): void {
			$options = self::get_options();

			if ( '1' !== $options['enabled'] || ! in_array( $options['display_mode'], array( 'global', 'both' ), true ) ) {
				return;
			}

			echo self::get_icons_html( 'floating' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- HTML is escaped inside get_icons_html().
		}

		/**
		 * Render shortcode.
		 *
		 * @return string
		 */
		public static function render_shortcode(): string {
			$options = self::get_options();

			if ( '1' !== $options['enabled'] || ! in_array( $options['display_mode'], array( 'shortcode', 'both' ), true ) ) {
				return '';
			}

			return self::get_icons_html( 'inline' );
		}

		/**
		 * Build frontend HTML.
		 *
		 * @param string $render_mode floating | inline.
		 * @return string
		 */
		private static function get_icons_html( string $render_mode = 'floating' ): string {
			$options = self::get_options();
			$items   = array_filter(
				$options['items'],
				static function ( $item ): bool {
					return is_array( $item ) && isset( $item['enabled'], $item['phone'] ) && '1' === $item['enabled'] && '' !== $item['phone'];
				}
			);

			if ( empty( $items ) ) {
				return '';
			}

			wp_enqueue_style( 'jfci-frontend' );

			$classes = array(
				'jfci-icons',
				'jfci-layout-' . sanitize_html_class( $options['layout'] ),
				'floating' === $render_mode ? 'jfci-fixed' : 'jfci-inline',
			);

			if ( 'floating' === $render_mode ) {
				$classes[] = 'jfci-pos-' . sanitize_html_class( $options['position'] );
			}

			$style = sprintf(
				'--jfci-gap:%1$dpx;--jfci-offset-x:%2$dpx;--jfci-offset-y:%3$dpx;--jfci-z-index:%4$d;--jfci-font-family:%5$s;',
				absint( $options['gap'] ),
				absint( $options['offset_x'] ),
				absint( $options['offset_y'] ),
				absint( $options['z_index'] ),
				esc_attr( self::get_font_family_value( (string) $options['font_family'] ) )
			);

			ob_start();
			?>
			<div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" style="<?php echo esc_attr( $style ); ?>" aria-label="<?php esc_attr_e( 'Opciones de contacto', 'jhorman-contact-icons' ); ?>">
				<?php foreach ( $items as $item ) : ?>
					<?php
					$url        = self::build_whatsapp_url( (string) $item['phone'], (string) $item['message'] );
					$label      = trim( (string) $item['label'] );
					$aria_label = '' !== $label ? $label : __( 'Contactar por WhatsApp', 'jhorman-contact-icons' );
					$btn_style  = sprintf(
						'--jfci-bg:%1$s;--jfci-color:%2$s;--jfci-icon-color:%3$s;',
						esc_attr( (string) $item['button_color'] ),
						esc_attr( (string) $item['text_color'] ),
						esc_attr( (string) $item['icon_color'] )
					);
					?>
					<a class="jfci-button" href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener noreferrer" style="<?php echo esc_attr( $btn_style ); ?>" aria-label="<?php echo esc_attr( $aria_label ); ?>">
						<span class="jfci-button__icon" aria-hidden="true"><?php echo self::get_icon_svg( (string) $item['icon_style'] ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is generated internally. ?></span>
						<?php if ( '' !== $label ) : ?>
							<span class="jfci-button__label"><?php echo esc_html( $label ); ?></span>
						<?php endif; ?>
					</a>
				<?php endforeach; ?>
			</div>
			<?php
			return (string) ob_get_clean();
		}

		/**
		 * Build wa.me URL.
		 *
		 * @param string $phone Phone digits.
		 * @param string $message Initial message.
		 * @return string
		 */
		private static function build_whatsapp_url( string $phone, string $message ): string {
			$args = array();

			if ( '' !== trim( $message ) ) {
				$args['text'] = $message;
			}

			$url = 'https://wa.me/' . rawurlencode( self::sanitize_phone( $phone ) );

			return empty( $args ) ? $url : add_query_arg( $args, $url );
		}

		/**
		 * Return CSS font-family value.
		 *
		 * @param string $font Font key.
		 * @return string
		 */
		private static function get_font_family_value( string $font ): string {
			$fonts = array(
				'theme'      => 'inherit',
				'system'     => '-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
				'arial'      => 'Arial, Helvetica, sans-serif',
				'poppins'    => 'Poppins, Arial, sans-serif',
				'montserrat' => 'Montserrat, Arial, sans-serif',
				'georgia'    => 'Georgia, serif',
				'tahoma'     => 'Tahoma, Geneva, sans-serif',
			);

			return $fonts[ $font ] ?? $fonts['theme'];
		}

		/**
		 * Return internal SVG icon.
		 *
		 * @param string $style Icon style.
		 * @return string
		 */
		private static function get_icon_svg( string $style ): string {
			switch ( $style ) {
				case 'phone':
					return '<svg viewBox="0 0 24 24" focusable="false" role="img" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.3-.3.73-.4 1.12-.27 1.22.4 2.53.61 3.87.61.61 0 1.1.49 1.1 1.1v3.48c0 .61-.49 1.1-1.1 1.1C10.5 21.7 2.3 13.5 2.3 3.6c0-.61.49-1.1 1.1-1.1h3.5c.61 0 1.1.49 1.1 1.1 0 1.34.21 2.65.61 3.87.12.39.03.82-.28 1.12l-2.21 2.2Z"/></svg>';

				case 'chat':
					return '<svg viewBox="0 0 24 24" focusable="false" role="img" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M12 3C6.92 3 2.8 6.64 2.8 11.13c0 2.45 1.23 4.65 3.18 6.13L5.2 21l3.93-1.82c.9.25 1.86.39 2.87.39 5.08 0 9.2-3.64 9.2-8.13S17.08 3 12 3Zm-3.8 9.1a1.15 1.15 0 1 1 0-2.3 1.15 1.15 0 0 1 0 2.3Zm3.8 0a1.15 1.15 0 1 1 0-2.3 1.15 1.15 0 0 1 0 2.3Zm3.8 0a1.15 1.15 0 1 1 0-2.3 1.15 1.15 0 0 1 0 2.3Z"/></svg>';

				case 'outline':
					return '<svg viewBox="0 0 24 24" focusable="false" role="img" xmlns="http://www.w3.org/2000/svg"><path fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 21a8.9 8.9 0 0 1-4.28-1.09L3 21l1.12-4.52A8.94 8.94 0 1 1 12 21Zm-3.1-9.93c.86 1.69 2.26 3.09 3.95 3.95l1.32-1.32c.18-.18.44-.24.67-.16.73.24 1.52.37 2.32.37.36 0 .66.29.66.66v2.08c0 .36-.3.66-.66.66A10.47 10.47 0 0 1 6.7 6.84c0-.36.3-.66.66-.66h2.1c.36 0 .65.3.65.66 0 .8.13 1.58.37 2.32.08.23.02.5-.16.67l-1.42 1.24Z"/></svg>';

				case 'whatsapp':
				default:
					return '<svg viewBox="0 0 448 512" focusable="false" role="img" xmlns="http://www.w3.org/2000/svg"><path fill="currentColor" d="M380.9 97.1C339 55.1 283.2 32 223.9 32c-122.4 0-222 99.6-222 222 0 39.1 10.2 77.3 29.6 111L0 480l117.7-30.9c32.4 17.7 68.9 27 106.1 27h.1c122.3 0 224.1-99.6 224.1-222 0-59.3-25.2-115-67.1-157Zm-157 341.6c-33.2 0-65.7-8.9-94-25.7l-6.7-4-69.8 18.3L72 359.2l-4.4-7c-18.5-29.4-28.2-63.3-28.2-98.2 0-101.7 82.8-184.5 184.6-184.5 49.3 0 95.6 19.2 130.4 54.1 34.8 34.9 56.2 81.2 56.1 130.5 0 101.8-84.9 184.6-186.6 184.6Zm101.2-138.2c-5.5-2.8-32.8-16.2-37.9-18-5.1-1.9-8.8-2.8-12.5 2.8-3.7 5.6-14.3 18-17.6 21.8-3.2 3.7-6.5 4.2-12 1.4-32.6-16.3-54-29.1-75.5-66-5.7-9.8 5.7-9.1 16.3-30.3 1.8-3.7.9-6.9-.5-9.7-1.4-2.8-12.5-30.1-17.1-41.2-4.5-10.8-9.1-9.3-12.5-9.5-3.2-.2-6.9-.2-10.6-.2-3.7 0-9.7 1.4-14.8 6.9-5.1 5.6-19.4 19-19.4 46.3 0 27.3 19.9 53.7 22.6 57.4 2.8 3.7 39.1 59.7 94.8 83.8 35.2 15.2 49 16.5 66.6 13.9 10.7-1.6 32.8-13.4 37.4-26.4 4.6-13 4.6-24.1 3.2-26.4-1.3-2.5-5-3.9-10.6-6.6Z"/></svg>';
			}
		}
	}

	Jhorman_Floating_Contact_Icons::init();
}
