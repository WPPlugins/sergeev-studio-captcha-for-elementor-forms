<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class SSCEF_Field extends \ElementorPro\Modules\Forms\Fields\Field_Base {

	public static function register_assets() {
		wp_register_script(
			'ysc-api',
			'https://smartcaptcha.yandexcloud.net/captcha.js?render=onload&onload=sscefApiOnLoad',
			array(),
			SSCEF_VERSION,
			true
		);

		wp_add_inline_script(
			'ysc-api',
			'window.sscefApiReady = false; window.sscefApiOnLoad = function () { window.sscefApiReady = true; document.dispatchEvent(new Event("sscef:ready")); };',
			'before'
		);

		$options   = SSCEF_Settings::get_options();
		$all_forms = self::all_forms_active();

		// В режиме «все формы» captcha.js не подключается тегом: ysc-invisible.js
		// сам загрузит его, только если на странице нашлась форма Elementor.
		wp_register_script(
			'ysc-invisible',
			SSCEF_URL . 'assets/js/ysc-invisible.js',
			$all_forms ? array() : array( 'ysc-api' ),
			SSCEF_VERSION,
			true
		);

		$config = array(
			'siteKey'         => $options['site_key'],
			'fallbackTimeout' => 8000,
		);
		if ( $all_forms ) {
			$config['allForms'] = 1;
			$config['apiUrl']   = 'https://smartcaptcha.yandexcloud.net/captcha.js?render=onload&onload=sscefApiOnLoad';
		}

		wp_localize_script( 'ysc-invisible', 'sscefConfig', $config );

		self::register_optimization_exclusions();

		if ( $all_forms ) {
			// Elementor кэширует HTML виджетов, и на закэшированной странице хуки
			// отрисовки формы не срабатывают. Поэтому без проверки «есть ли форма»:
			// скрипт маленький и локальный, а к Яндексу обращается, только найдя форму.
			wp_enqueue_script( 'ysc-invisible' );
		}
	}

	/**
	 * Режим «Защищать все формы» включён и ключи заданы.
	 */
	public static function all_forms_active(): bool {
		$options = SSCEF_Settings::get_options();
		return ! empty( $options['all_forms'] ) && ! empty( $options['site_key'] ) && ! empty( $options['server_key'] );
	}

	/**
	 * Совместимость с плагинами оптимизации (WP Rocket, Clearfy, LiteSpeed,
	 * Perfmatters, SG Optimizer).
	 *
	 * Такие плагины откладывают выполнение JS, объединяют файлы или «локализуют»
	 * внешние скрипты, копируя их на свой домен. Любое из этих действий ломает
	 * невидимую капчу:
	 *  - из URL captcha.js пропадают параметры ?render=onload&onload=sscefApiOnLoad,
	 *    поэтому колбэк инициализации не вызывается;
	 *  - captcha.js во время работы догружает свои чанки с
	 *    smartcaptcha.yandexcloud.net, а после переноса на чужой домен они
	 *    отдают 404 (ChunkLoadError).
	 *
	 * Поэтому явно исключаем наши скрипты и домен Яндекса из оптимизации. Если
	 * ни один из этих плагинов не активен, все фильтры просто ничего не делают.
	 */
	private static function register_optimization_exclusions() {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		// Совпадения по URL/содержимому скрипта — общий список для всех плагинов.
		$needles = array(
			'smartcaptcha.yandexcloud.net',
			'captcha.js',
			'ysc-invisible',
			'sscefApiOnLoad',
			'sscefConfig',
		);

		$merge = static function ( $list ) use ( $needles ) {
			return array_values( array_unique( array_merge( (array) $list, $needles ) ) );
		};

		// Атрибуты, которые понимают Cloudflare Rocket Loader, Autoptimize,
		// LiteSpeed, Clearfy (минификация/объединение), WP Meteor и минификатор
		// WP Rocket — помечаем оба наших тега «не трогать».
		add_filter(
			'script_loader_tag',
			static function ( $tag, $handle ) {
				if ( 'ysc-api' !== $handle && 'ysc-invisible' !== $handle ) {
					return $tag;
				}

				$attrs = ' data-cfasync="false" data-no-optimize="1" data-no-minify="1" data-nooptimize="1" data-no-defer="1" data-wpmeteor-nooptimize="true"';

				if ( false !== strpos( $tag, 'data-cfasync' ) ) {
					return $tag;
				}

				return preg_replace( '#<script(?=[\s>])#', '<script' . $attrs, $tag, 1 );
			},
			10,
			2
		);

		// Тот же барьер для инлайн-бутстрапа (window.sscefApiOnLoad): без него
		// Cloudflare Rocket Loader может отложить его выполнение.
		add_filter(
			'wp_inline_script_attributes',
			static function ( $attributes ) {
				if ( ! empty( $attributes['id'] ) && 0 === strpos( $attributes['id'], 'ysc-api-js' ) ) {
					$attributes['data-cfasync']     = 'false';
					$attributes['data-no-optimize'] = '1';
				}
				return $attributes;
			}
		);

		// WP Rocket.
		add_filter( 'rocket_delay_js_exclusions', $merge );
		add_filter( 'rocket_exclude_defer_js', $merge );
		add_filter( 'rocket_exclude_js', $merge );
		add_filter(
			'rocket_minify_excluded_external_js',
			static function ( $list ) {
				$list[] = 'smartcaptcha.yandexcloud.net';
				return $list;
			}
		);

		// LiteSpeed Cache.
		add_filter( 'litespeed_optm_js_defer_exc', $merge );
		add_filter( 'litespeed_optimize_js_excludes', $merge );
		add_filter( 'litespeed_optm_gm_js_exc', $merge );

		// Perfmatters.
		add_filter( 'perfmatters_delay_js_exclusions', $merge );

		// SiteGround Optimizer.
		add_filter( 'sgo_js_minify_exclude', $merge );
		add_filter( 'sgo_javascript_combine_exclude', $merge );
		add_filter( 'sgo_js_async_exclude', $merge );
	}

	public function get_type(): string {
		return 'sscef_smartcaptcha';
	}

	public function get_name(): string {
		return esc_html__( 'Yandex SmartCaptcha', 'sergeev-studio-captcha-for-elementor-forms' );
	}

	public function get_script_depends(): array {
		return array( 'ysc-invisible' );
	}

	public function render( $item, $item_index, $form ): void {
		$options = SSCEF_Settings::get_options();

		if ( empty( $options['site_key'] ) || empty( $options['server_key'] ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="color:#b32d2e;">' . esc_html__( 'Укажите ключи в Elementor → SmartCaptcha, иначе поле не будет работать.', 'sergeev-studio-captcha-for-elementor-forms' ) . '</div>';
			}
			return;
		}

		$form->add_render_attribute(
			'sscef_widget' . $item_index,
			array( 'class' => 'ysc-smartcaptcha-widget' )
		);

		// get_render_attribute_string() экранирует значения атрибутов средствами Elementor.
		echo '<div ' . $form->get_render_attribute_string( 'sscef_widget' . $item_index ) . '></div>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<input type="hidden" class="ysc-smartcaptcha-token" name="sscef_captcha_token" value="">';
	}

	public function validation( $field, $record, $ajax_handler ): void {
		self::verify( $field['id'], self::get_form_label( $record, isset( $field['id'] ) ? (string) $field['id'] : '' ), $ajax_handler );
	}

	/**
	 * Режим «Защищать все формы»: проверка форм, в которых нет поля капчи.
	 * Формы с полем проверяет само поле (validation() выше) — второй раз не проверяем.
	 */
	public static function validate_all_forms( $record, $ajax_handler ): void {
		// Без любого из ключей капча на странице не ставится — значит, и не проверяем,
		// иначе заблокировали бы все формы сайта.
		if ( ! self::all_forms_active() ) {
			return;
		}

		$fields = $record->get_form_settings( 'form_fields' );
		foreach ( (array) $fields as $field ) {
			if ( isset( $field['field_type'] ) && 'sscef_smartcaptcha' === $field['field_type'] ) {
				return;
			}
		}

		$before = count( (array) $ajax_handler->errors );

		self::verify( 'sscef_captcha', self::get_form_label( $record, '' ), $ajax_handler );

		// Ошибка с ключом, которого нет среди полей формы, не выводится под полем —
		// дублируем её общим сообщением формы.
		if ( count( (array) $ajax_handler->errors ) > $before && method_exists( $ajax_handler, 'add_error_message' ) ) {
			$ajax_handler->add_error_message( self::error_message() );
		}
	}

	private static function error_message(): string {
		return (string) apply_filters(
			'sscef_error_message',
			__( 'Проверка на робота не пройдена. Обновите страницу и попробуйте снова.', 'sergeev-studio-captcha-for-elementor-forms' )
		);
	}

	/**
	 * Проверка токена у Яндекса. При отказе добавляет ошибку $error_key в $ajax_handler.
	 */
	private static function verify( string $error_key, string $form_label, $ajax_handler ): void {
		$options = SSCEF_Settings::get_options();

		if ( empty( $options['server_key'] ) ) {
			return;
		}

		$message = self::error_message();

		// Токен намеренно передаётся вне form_fields[...], чтобы не попадать
		// в [all-fields] и уведомления (email/Telegram/webhook) как обычное поле.
		// Nonce формы уже проверен Elementor Pro до валидации полей.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing
		$token = isset( $_POST['sscef_captcha_token'] ) ? sanitize_text_field( wp_unslash( $_POST['sscef_captcha_token'] ) ) : '';

		if ( empty( $token ) ) {
			$ajax_handler->add_error( $error_key, $message );
			SSCEF_Settings::record_event( 'blocked' );
			SSCEF_Settings::record_block_log( 'empty_token', $form_label );
			return;
		}

		$args = array(
			'timeout' => 5,
			'body'    => array(
				'secret' => $options['server_key'],
				'token'  => $token,
				'ip'     => self::get_client_ip(),
			),
		);

		$response = wp_remote_post( 'https://smartcaptcha.yandexcloud.net/validate', $args );

		if ( is_wp_error( $response ) ) {
			// Один повтор — на случай секундного сетевого сбоя.
			$response = wp_remote_post( 'https://smartcaptcha.yandexcloud.net/validate', $args );
		}

		if ( is_wp_error( $response ) ) {
			// Сервис Yandex недоступен с нашего сервера. Пишем в лог не чаще раза в минуту.
			if ( ! get_transient( 'sscef_log_throttle' ) ) {
				self::log( 'не удалось проверить токен (' . $response->get_error_message() . ')' );
				set_transient( 'sscef_log_throttle', 1, MINUTE_IN_SECONDS );
			}

			$strict = (bool) apply_filters( 'sscef_strict_mode', ! empty( $options['strict_mode'] ) );

			if ( $strict ) {
				$ajax_handler->add_error( $error_key, $message );
				SSCEF_Settings::record_event( 'blocked' );
				SSCEF_Settings::record_block_log( 'strict_unreachable', $form_label );
			} else {
				// Не блокируем реальных пользователей, но фиксируем случай.
				SSCEF_Settings::record_event( 'fail_open' );
			}
			return;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( ! isset( $body['status'] ) || 'ok' !== $body['status'] ) {
			$ajax_handler->add_error( $error_key, $message );
			SSCEF_Settings::record_event( 'blocked' );
			SSCEF_Settings::record_block_log( 'rejected', $form_label );
			return;
		}

		SSCEF_Settings::record_event( 'passed' );
	}

	/**
	 * Запись во внутренний лог.
	 *
	 * По умолчанию пишет в PHP-лог только при WP_DEBUG; фильтр `sscef_log_errors`
	 * позволяет включить принудительно. Действие `sscef_log` — точка подключения
	 * внешних логгеров. Сборка для wp.org убирает вызов PHP-лога, оставляя `sscef_log`.
	 */
	private static function log( string $message ): void {
		// wp.org-сборка: без error_log, только событие для внешних логгеров.
		do_action( 'sscef_log', $message );
	}

	/**
	 * Человекочитаемое имя формы для журнала блокировок.
	 */
	private static function get_form_label( $record, string $fallback ): string {
		if ( is_object( $record ) && method_exists( $record, 'get_form_settings' ) ) {
			$name = $record->get_form_settings( 'form_name' );
			if ( is_string( $name ) && '' !== $name ) {
				return $name;
			}
		}
		return $fallback;
	}

	private static function get_client_ip(): string {
		foreach ( array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR' ) as $key ) {
			if ( ! empty( $_SERVER[ $key ] ) ) {
				$parts = explode( ',', sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) ) );
				$ip    = trim( $parts[0] );
				if ( filter_var( $ip, FILTER_VALIDATE_IP ) ) {
					return $ip;
				}
			}
		}
		return '';
	}
}
