<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCEF_Settings {

	const OPTION_NAME  = 'sscef_options';
	const STATS_OPTION = 'sscef_stats';
	const LOG_OPTION   = 'sscef_log';
	const LOG_LIMIT    = 20;

	/** @var array<string,int> Накопленные за запрос события статистики. */
	private static $pending_events = array();

	/** @var array<int,array> Накопленные за запрос записи журнала блокировок. */
	private static $pending_log = array();

	/** @var bool Зарегистрирован ли уже сброс на shutdown. */
	private static $flush_hooked = false;

	/** @var string Хук страницы настроек (для точечного enqueue). */
	private $hook_suffix = '';

	public function __construct() {
		add_action( 'admin_menu', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_action( 'wp_ajax_sscef_health_check', array( $this, 'ajax_health_check' ) );
		add_action( 'save_post', array( __CLASS__, 'clear_forms_cache' ) );
		add_action( 'elementor/editor/after_save', array( __CLASS__, 'clear_forms_cache' ) );
	}

	public function enqueue_admin_assets( $hook ) {
		if ( $hook !== $this->hook_suffix ) {
			return;
		}

		wp_enqueue_script(
			'ysc-admin',
			SSCEF_URL . 'assets/js/ysc-admin.js',
			array(),
			SSCEF_VERSION,
			true
		);

		wp_localize_script(
			'ysc-admin',
			'sscefAdmin',
			array(
				'ajaxUrl' => admin_url( 'admin-ajax.php' ),
				'nonce'   => wp_create_nonce( 'sscef_health_check' ),
				'strFail' => __( 'Не удалось выполнить проверку.', 'sergeev-studio-captcha-for-elementor-forms' ),
				'strNet'  => __( 'Ошибка сети при проверке.', 'sergeev-studio-captcha-for-elementor-forms' ),
			)
		);
	}

	public static function clear_forms_cache() {
		delete_transient( 'sscef_protected_forms' );
	}

	public function add_settings_page() {
		$this->hook_suffix = (string) add_submenu_page(
			'elementor',
			__( 'Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
			__( 'SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
			'manage_options',
			'ysc-smartcaptcha',
			array( $this, 'render_page' )
		);
	}

	public function register_settings() {
		register_setting( 'sscef_settings_group', self::OPTION_NAME, array( $this, 'sanitize' ) );

		add_settings_section(
			'sscef_main_section',
			__( 'Ключи Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
			function () {
				echo '<p>' . esc_html__( 'Ключи выдаются в Yandex Cloud (SmartCaptcha → создать капчу). Site key используется на фронтенде, Server key — для проверки на сервере.', 'sergeev-studio-captcha-for-elementor-forms' ) . '</p>';
			},
			'ysc-smartcaptcha'
		);

		add_settings_field(
			'site_key',
			__( 'Site key (клиентский ключ)', 'sergeev-studio-captcha-for-elementor-forms' ),
			array( $this, 'field_site_key' ),
			'ysc-smartcaptcha',
			'sscef_main_section'
		);

		add_settings_field(
			'server_key',
			__( 'Server key (серверный ключ)', 'sergeev-studio-captcha-for-elementor-forms' ),
			array( $this, 'field_server_key' ),
			'ysc-smartcaptcha',
			'sscef_main_section'
		);

		add_settings_field(
			'all_forms',
			__( 'Все формы', 'sergeev-studio-captcha-for-elementor-forms' ),
			array( $this, 'field_all_forms' ),
			'ysc-smartcaptcha',
			'sscef_main_section'
		);

		add_settings_section(
			'sscef_behavior_section',
			__( 'Поведение при недоступности Yandex', 'sergeev-studio-captcha-for-elementor-forms' ),
			function () {
				echo '<p>' . esc_html__( 'Если сервер сайта не смог связаться с Yandex для проверки токена, по умолчанию форма всё равно отправляется — чтобы не терять реальные заявки. Такие случаи пишутся в журнал ошибок PHP и в статистику ниже.', 'sergeev-studio-captcha-for-elementor-forms' ) . '</p>';
			},
			'ysc-smartcaptcha'
		);

		add_settings_field(
			'strict_mode',
			__( 'Строгий режим', 'sergeev-studio-captcha-for-elementor-forms' ),
			array( $this, 'field_strict_mode' ),
			'ysc-smartcaptcha',
			'sscef_behavior_section'
		);
	}

	public function sanitize( $input ) {
		return array(
			'site_key'    => isset( $input['site_key'] ) ? sanitize_text_field( $input['site_key'] ) : '',
			'server_key'  => isset( $input['server_key'] ) ? sanitize_text_field( $input['server_key'] ) : '',
			'strict_mode' => empty( $input['strict_mode'] ) ? 0 : 1,
			'all_forms'   => empty( $input['all_forms'] ) ? 0 : 1,
		);
	}

	public static function get_options() {
		return wp_parse_args(
			get_option( self::OPTION_NAME, array() ),
			array(
				'site_key'    => '',
				'server_key'  => '',
				'strict_mode' => 0,
				'all_forms'   => 0,
			)
		);
	}

	public function field_site_key() {
		$options = self::get_options();
		printf(
			'<input type="text" class="regular-text" name="%1$s[site_key]" value="%2$s" autocomplete="off">',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $options['site_key'] )
		);
	}

	public function field_server_key() {
		$options = self::get_options();
		printf(
			'<input type="text" class="regular-text" name="%1$s[server_key]" value="%2$s" autocomplete="off">',
			esc_attr( self::OPTION_NAME ),
			esc_attr( $options['server_key'] )
		);
	}

	public function field_strict_mode() {
		$options = self::get_options();
		printf(
			'<label><input type="checkbox" name="%1$s[strict_mode]" value="1" %2$s> %3$s</label>',
			esc_attr( self::OPTION_NAME ),
			checked( ! empty( $options['strict_mode'] ), true, false ),
			esc_html__( 'Блокировать отправку формы, если проверить токен у Yandex не удалось', 'sergeev-studio-captcha-for-elementor-forms' )
		);
	}

	public function field_all_forms() {
		$options = self::get_options();
		printf(
			'<label><input type="checkbox" name="%1$s[all_forms]" value="1" %2$s> %3$s</label><p class="description">%4$s</p>',
			esc_attr( self::OPTION_NAME ),
			checked( ! empty( $options['all_forms'] ), true, false ),
			esc_html__( 'Защищать все формы Elementor Pro автоматически', 'sergeev-studio-captcha-for-elementor-forms' ),
			esc_html__( 'Капча добавляется в каждую форму сайта, включая формы во всплывающих окнах, — добавлять поле вручную не нужно. Скрипт Яндекса загружается только на страницах, где есть форма. После включения сбросьте кэш плагина оптимизации, если он есть.', 'sergeev-studio-captcha-for-elementor-forms' )
		);
	}

	private static function schedule_flush() {
		if ( ! self::$flush_hooked ) {
			self::$flush_hooked = true;
			add_action( 'shutdown', array( __CLASS__, 'flush' ) );
		}
	}

	/**
	 * Учёт событий для статистики. Реальная запись в БД — один раз за запрос,
	 * на shutdown (см. flush()), чтобы не молотить update_option под спам-флудом.
	 *
	 * @param string $type 'passed' — капча пройдена; 'blocked' — отправка отклонена;
	 *                     'fail_open' — пропущена без проверки (Yandex недоступен).
	 */
	public static function record_event( $type ) {
		if ( ! in_array( $type, array( 'passed', 'blocked', 'fail_open' ), true ) ) {
			return;
		}

		self::$pending_events[ $type ] = ( isset( self::$pending_events[ $type ] ) ? self::$pending_events[ $type ] : 0 ) + 1;
		self::schedule_flush();
	}

	/**
	 * Запись в журнал последних блокировок (без телефонов и IP).
	 *
	 * @param string $reason     Код причины: empty_token | rejected | strict_unreachable.
	 * @param string $form_label  Имя формы или ID поля.
	 */
	public static function record_block_log( $reason, $form_label ) {
		self::$pending_log[] = array(
			'time'   => time(),
			'form'   => (string) $form_label,
			'reason' => (string) $reason,
		);
		self::schedule_flush();
	}

	/**
	 * Сброс накопленного за запрос в опции. Вызывается на shutdown.
	 */
	public static function flush() {
		if ( self::$pending_events ) {
			$stats = get_option( self::STATS_OPTION, array() );
			if ( ! is_array( $stats ) ) {
				$stats = array();
			}

			$today = gmdate( 'Y-m-d' );

			foreach ( self::$pending_events as $type => $count ) {
				if ( empty( $stats[ $type ] ) || ! is_array( $stats[ $type ] ) ) {
					$stats[ $type ] = array();
				}
				$stats[ $type ][ $today ] = ( isset( $stats[ $type ][ $today ] ) ? (int) $stats[ $type ][ $today ] : 0 ) + (int) $count;
			}

			$cutoff = gmdate( 'Y-m-d', time() - 30 * DAY_IN_SECONDS );
			foreach ( array( 'passed', 'blocked', 'fail_open' ) as $bucket ) {
				if ( empty( $stats[ $bucket ] ) || ! is_array( $stats[ $bucket ] ) ) {
					continue;
				}
				foreach ( array_keys( $stats[ $bucket ] ) as $day ) {
					if ( $day < $cutoff ) {
						unset( $stats[ $bucket ][ $day ] );
					}
				}
			}

			update_option( self::STATS_OPTION, $stats, false );
			self::$pending_events = array();
		}

		if ( self::$pending_log ) {
			$log = get_option( self::LOG_OPTION, array() );
			if ( ! is_array( $log ) ) {
				$log = array();
			}

			$log = array_slice( array_merge( $log, self::$pending_log ), -1 * self::LOG_LIMIT );

			update_option( self::LOG_OPTION, $log, false );
			self::$pending_log = array();
		}
	}

	public static function get_totals() {
		$stats = get_option( self::STATS_OPTION, array() );

		$sum = static function ( $bucket ) use ( $stats ) {
			return ( ! empty( $stats[ $bucket ] ) && is_array( $stats[ $bucket ] ) ) ? array_sum( $stats[ $bucket ] ) : 0;
		};

		return array(
			'passed'    => (int) $sum( 'passed' ),
			'blocked'   => (int) $sum( 'blocked' ),
			'fail_open' => (int) $sum( 'fail_open' ),
		);
	}

	public static function get_log() {
		$log = get_option( self::LOG_OPTION, array() );
		return is_array( $log ) ? array_reverse( $log ) : array();
	}

	public static function reason_label( $code ) {
		$labels = array(
			'empty_token'        => __( 'Токен не получен (JS не сработал или капча не загрузилась)', 'sergeev-studio-captcha-for-elementor-forms' ),
			'rejected'           => __( 'Токен отклонён Yandex', 'sergeev-studio-captcha-for-elementor-forms' ),
			'strict_unreachable' => __( 'Строгий режим: Yandex был недоступен', 'sergeev-studio-captcha-for-elementor-forms' ),
		);
		return isset( $labels[ $code ] ) ? $labels[ $code ] : $code;
	}

	/**
	 * Формы Elementor, в которых стоит поле «Yandex SmartCaptcha».
	 * Результат кэшируется на 5 минут.
	 *
	 * @return array<int,array{form:string,post_id:int,post_title:string,edit_link:string}>
	 */
	public static function get_protected_forms() {
		$cached = get_transient( 'sscef_protected_forms' );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		global $wpdb;

		$like = '%' . $wpdb->esc_like( 'sscef_smartcaptcha' ) . '%';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- разовое сканирование _elementor_data на странице настроек, результат кэшируется в транзиенте выше.
		$post_ids = $wpdb->get_col(
			$wpdb->prepare(
				"SELECT post_id FROM {$wpdb->postmeta}
				 WHERE meta_key = '_elementor_data' AND meta_value LIKE %s
				 LIMIT 300",
				$like
			)
		);

		$found = array();

		foreach ( $post_ids as $post_id ) {
			$post_id = (int) $post_id;
			$status  = get_post_status( $post_id );
			if ( in_array( $status, array( false, 'trash', 'auto-draft' ), true ) ) {
				continue;
			}

			$data = get_post_meta( $post_id, '_elementor_data', true );
			if ( is_string( $data ) ) {
				$data = json_decode( $data, true );
			}
			if ( ! is_array( $data ) ) {
				continue;
			}

			self::scan_elements_for_forms( $data, $post_id, $found );
		}

		set_transient( 'sscef_protected_forms', $found, 5 * MINUTE_IN_SECONDS );

		return $found;
	}

	private static function scan_elements_for_forms( $elements, $post_id, array &$found ) {
		foreach ( (array) $elements as $element ) {
			$widget_type = isset( $element['widgetType'] ) ? $element['widgetType'] : '';

			if ( 'form' === $widget_type ) {
				$settings = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : array();
				$fields   = isset( $settings['form_fields'] ) && is_array( $settings['form_fields'] ) ? $settings['form_fields'] : array();

				foreach ( $fields as $field ) {
					if ( isset( $field['field_type'] ) && 'sscef_smartcaptcha' === $field['field_type'] ) {
						$found[] = array(
							'form'       => ! empty( $settings['form_name'] ) ? (string) $settings['form_name'] : __( '(без названия)', 'sergeev-studio-captcha-for-elementor-forms' ),
							'post_id'    => $post_id,
							'post_title' => get_the_title( $post_id ),
							'edit_link'  => (string) get_edit_post_link( $post_id, 'raw' ),
						);
						break;
					}
				}
			}

			if ( ! empty( $element['elements'] ) ) {
				self::scan_elements_for_forms( $element['elements'], $post_id, $found );
			}
		}
	}

	/**
	 * Активные плагины оптимизации JS, которые могут ломать загрузку captcha.js.
	 *
	 * @return string[]
	 */
	public static function detected_optimizers() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$known = array(
			'WP Rocket'        => array( 'WP_ROCKET_VERSION', 'wp-rocket/wp-rocket.php' ),
			'Clearfy'          => array( 'WCL_PLUGIN_ACTIVE', 'clearfy/clearfy.php' ),
			'LiteSpeed Cache'  => array( 'LSCWP_V', 'litespeed-cache/litespeed-cache.php' ),
			'Perfmatters'      => array( 'PERFMATTERS_VERSION', 'perfmatters/perfmatters.php' ),
			'SG Optimizer'     => array( 'SiteGround_Optimizer\\VERSION', 'sg-cachepress/sg-cachepress.php' ),
			'Autoptimize'      => array( 'AUTOPTIMIZE_PLUGIN_VERSION', 'autoptimize/autoptimize.php' ),
			'WP Fastest Cache' => array( 'WPFC_MAIN_PATH', 'wp-fastest-cache/wpFastestCache.php' ),
			'W3 Total Cache'   => array( 'W3TC_VERSION', 'w3-total-cache/w3-total-cache.php' ),
		);

		$found = array();

		foreach ( $known as $name => $probe ) {
			list( $const, $plugin ) = $probe;
			if ( ( $const && defined( $const ) ) || is_plugin_active( $plugin ) ) {
				$found[] = $name;
			}
		}

		return $found;
	}

	public function ajax_health_check() {
		check_ajax_referer( 'sscef_health_check' );

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Недостаточно прав.', 'sergeev-studio-captcha-for-elementor-forms' ) ), 403 );
		}

		$options = self::get_options();
		$checks  = array();
		$keys_ok = ! empty( $options['site_key'] ) && ! empty( $options['server_key'] );

		$checks[] = array(
			'label'  => __( 'Ключи указаны', 'sergeev-studio-captcha-for-elementor-forms' ),
			'status' => $keys_ok ? 'ok' : 'fail',
			'detail' => $keys_ok
				? __( 'Site key и Server key сохранены.', 'sergeev-studio-captcha-for-elementor-forms' )
				: __( 'Заполните оба поля ниже и сохраните настройки.', 'sergeev-studio-captcha-for-elementor-forms' ),
		);

		if ( ! empty( $options['server_key'] ) ) {
			$response = wp_remote_post(
				'https://smartcaptcha.yandexcloud.net/validate',
				array(
					'timeout' => 8,
					'body'    => array(
						'secret' => $options['server_key'],
						'token'  => 'ysc-health-check',
					),
				)
			);

			if ( is_wp_error( $response ) ) {
				$checks[] = array(
					'label'  => __( 'Связь с Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
					'status' => 'fail',
					'detail' => sprintf(
						/* translators: %s: текст ошибки */
						__( 'Сервер сайта не смог связаться с smartcaptcha.yandexcloud.net: %s. Пока связь недоступна, формы отправляются без проверки (или блокируются в строгом режиме).', 'sergeev-studio-captcha-for-elementor-forms' ),
						$response->get_error_message()
					),
				);
			} else {
				$code       = (int) wp_remote_retrieve_response_code( $response );
				$body       = json_decode( wp_remote_retrieve_body( $response ), true );
				$bad_secret = ! empty( $body['message'] ) && false !== stripos( (string) $body['message'], 'secret' );

				if ( $bad_secret ) {
					$checks[] = array(
						'label'  => __( 'Связь с Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
						'status' => 'fail',
						'detail' => __( 'Yandex отвечает, но Server key не принят — проверьте серверный ключ.', 'sergeev-studio-captcha-for-elementor-forms' ),
					);
				} elseif ( isset( $body['status'] ) ) {
					$checks[] = array(
						'label'  => __( 'Связь с Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
						'status' => 'ok',
						'detail' => __( 'Yandex отвечает, проверка токенов на сервере работает.', 'sergeev-studio-captcha-for-elementor-forms' ),
					);
				} else {
					$checks[] = array(
						'label'  => __( 'Связь с Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' ),
						'status' => 'warn',
						'detail' => sprintf(
							/* translators: %d: код HTTP */
							__( 'Неожиданный ответ от Yandex (HTTP %d). Повторите проверку позже.', 'sergeev-studio-captcha-for-elementor-forms' ),
							$code
						),
					);
				}
			}
		}

		$optimizers = self::detected_optimizers();

		$checks[] = array(
			'label'  => __( 'Плагины оптимизации', 'sergeev-studio-captcha-for-elementor-forms' ),
			'status' => $optimizers ? 'warn' : 'ok',
			'detail' => $optimizers
				? sprintf(
					/* translators: %s: список плагинов */
					__( 'Активны: %s. Убедитесь, что домен smartcaptcha.yandexcloud.net исключён из «локализации внешних скриптов» и «отложенной загрузки JS», сбросьте кэш и проверьте форму в приватном окне браузера.', 'sergeev-studio-captcha-for-elementor-forms' ),
					implode( ', ', $optimizers )
				)
				: __( 'Известных плагинов оптимизации JS не обнаружено.', 'sergeev-studio-captcha-for-elementor-forms' ),
		);

		wp_send_json_success( array( 'checks' => $checks ) );
	}

	public function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$options    = self::get_options();
		$optimizers = self::detected_optimizers();
		$totals     = self::get_totals();
		$forms      = self::get_protected_forms();
		$log        = self::get_log();
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'Yandex SmartCaptcha для форм Elementor', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h1>

			<?php if ( empty( $options['site_key'] ) || empty( $options['server_key'] ) ) : ?>
				<div class="notice notice-warning">
					<p><?php esc_html_e( 'Укажите оба ключа, чтобы защита форм заработала.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
				</div>
			<?php else : ?>
				<div class="notice notice-success">
					<?php if ( ! empty( $options['all_forms'] ) ) : ?>
						<p><?php esc_html_e( 'Ключи заданы. Включена защита всех форм Elementor Pro — поле капчи добавлять не нужно.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'Ключи заданы. Теперь в редакторе формы Elementor добавьте поле типа «Yandex SmartCaptcha» в те формы, которые нужно защитить, или включите ниже защиту всех форм.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<?php if ( $optimizers ) : ?>
				<div class="notice notice-warning">
					<p>
						<strong><?php esc_html_e( 'Обнаружены плагины оптимизации:', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
						<?php echo esc_html( implode( ', ', $optimizers ) ); ?>.
						<?php esc_html_e( 'Плагин сам добавляет свои скрипты в их исключения, но «локализацию внешних скриптов» для домена smartcaptcha.yandexcloud.net нужно отключить вручную в настройках плагина оптимизации, иначе captcha.js не загрузится у обычных посетителей. После изменений сбросьте кэш и проверьте форму в приватном окне.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
					</p>
				</div>
			<?php else : ?>
				<div class="notice notice-info">
					<p>
						<strong><?php esc_html_e( 'Плагины оптимизации.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
						<?php esc_html_e( 'Плагин автоматически исключает свои скрипты из WP Rocket, Clearfy, LiteSpeed Cache, Perfmatters и SG Optimizer. Если позже подключите такой плагин — не «локализуйте» домен smartcaptcha.yandexcloud.net и проверяйте форму в приватном окне браузера.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
					</p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Проверка соединения', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
			<p>
				<button type="button" class="button" id="ysc-health-run"><?php esc_html_e( 'Проверить капчу', 'sergeev-studio-captcha-for-elementor-forms' ); ?></button>
				<span class="spinner" id="ysc-health-spinner" style="float:none;margin:0 0 0 6px;"></span>
			</p>
			<div id="ysc-health-results"></div>

			<h2><?php esc_html_e( 'Защищённые формы', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
			<?php if ( ! empty( $options['all_forms'] ) ) : ?>
				<p><?php esc_html_e( 'Включена защита всех форм: капча стоит в каждой форме Elementor Pro на сайте.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
			<?php elseif ( $forms ) : ?>
				<table class="widefat striped" style="max-width:820px;">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Форма', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
							<th><?php esc_html_e( 'Страница / шаблон', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $forms as $row ) : ?>
							<tr>
								<td><?php echo esc_html( $row['form'] ); ?></td>
								<td>
									<?php if ( ! empty( $row['edit_link'] ) ) : ?>
										<a href="<?php echo esc_url( $row['edit_link'] ); ?>"><?php echo esc_html( $row['post_title'] ? $row['post_title'] : ( '#' . $row['post_id'] ) ); ?></a>
									<?php else : ?>
										<?php echo esc_html( $row['post_title'] ? $row['post_title'] : ( '#' . $row['post_id'] ) ); ?>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php else : ?>
				<div class="notice notice-warning inline">
					<p><?php esc_html_e( 'Ни в одной форме Elementor нет поля «Yandex SmartCaptcha» — защита сейчас не применяется. Добавьте поле в редакторе формы.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
				</div>
			<?php endif; ?>

			<h2><?php esc_html_e( 'Статистика за 30 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
			<p>
				<?php
				printf(
					/* translators: %d: количество */
					esc_html__( 'Капча пройдена: %d', 'sergeev-studio-captcha-for-elementor-forms' ),
					(int) $totals['passed']
				);
				?>
				<br>
				<?php
				printf(
					/* translators: %d: количество */
					esc_html__( 'Заблокировано отправок: %d', 'sergeev-studio-captcha-for-elementor-forms' ),
					(int) $totals['blocked']
				);
				?>
				<br>
				<?php
				printf(
					/* translators: %d: количество */
					esc_html__( 'Пропущено без проверки (Yandex был недоступен): %d', 'sergeev-studio-captcha-for-elementor-forms' ),
					(int) $totals['fail_open']
				);
				?>
			</p>
			<p class="description">
				<?php esc_html_e( '«Капча пройдена» — токен принят Yandex. Это не то же самое, что число полученных заявок: форма может не отправиться из-за других полей.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
			</p>

			<h2><?php esc_html_e( 'Последние блокировки', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
			<?php if ( $log ) : ?>
				<table class="widefat striped" style="max-width:820px;">
					<thead>
						<tr>
							<th style="width:170px;"><?php esc_html_e( 'Время', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
							<th style="width:200px;"><?php esc_html_e( 'Форма', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
							<th><?php esc_html_e( 'Причина', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $log as $entry ) : ?>
							<tr>
								<td><?php echo esc_html( wp_date( 'j M Y, H:i', (int) $entry['time'] ) ); ?></td>
								<td><?php echo esc_html( '' !== $entry['form'] ? $entry['form'] : '—' ); ?></td>
								<td><?php echo esc_html( self::reason_label( $entry['reason'] ) ); ?></td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
				<p class="description">
					<?php
					printf(
						/* translators: %d: количество записей */
						esc_html__( 'Хранятся последние %d записей. Телефоны и IP не записываются.', 'sergeev-studio-captcha-for-elementor-forms' ),
						(int) self::LOG_LIMIT
					);
					?>
				</p>
			<?php else : ?>
				<p class="description"><?php esc_html_e( 'Пока пусто.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
			<?php endif; ?>

			<form action="options.php" method="post">
				<?php
				settings_fields( 'sscef_settings_group' );
				do_settings_sections( 'ysc-smartcaptcha' );
				submit_button();
				?>
			</form>
		</div>
		<?php
	}
}
