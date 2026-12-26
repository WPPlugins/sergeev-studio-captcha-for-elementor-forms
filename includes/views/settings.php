<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$sscef_automatic  = ! empty( $options['all_forms'] );
$sscef_has_secret = ! empty( $options['server_key'] );
?>
<div class="wrap ysc-settings">
	<header class="ysc-heading">
		<svg class="ysc-mark" width="50" height="50" viewBox="0 0 48 48" fill="none" aria-hidden="true">
			<rect width="48" height="48" rx="13" fill="#222326"/>
			<path d="M24 9.5 36 14v9c0 7.4-6.5 12.8-12 15.5C18.5 35.8 12 30.4 12 23v-9Z" stroke="#1AFFD3" stroke-width="2.4" stroke-linejoin="round"/>
			<path d="m18.7 23.4 3.6 3.6 7.4-7.5" stroke="white" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
		</svg>
		<div>
			<h1>Yandex SmartCaptcha</h1>
			<p><?php esc_html_e( 'Защита форм Elementor Pro от спама', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
		</div>
		<?php if ( empty( $hidden_prompts['review'] ) ) : ?>
			<div class="ysc-review" data-ysc-prompt="review" hidden>
				<span><?php esc_html_e( 'Нравится плагин?', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
				<a href="https://wordpress.org/support/plugin/sergeev-studio-captcha-for-elementor-forms/reviews/#new-post" target="_blank" rel="noopener noreferrer">
					<svg width="21" height="21" viewBox="0 0 24 24" aria-hidden="true">
						<path fill="#ffc542" stroke="#26282d" stroke-width="1.65" stroke-linejoin="round" d="m12 2.2 3.04 6.25 6.88 1.02-4.95 4.86 1.17 6.85L12 17.96l-6.14 3.22 1.17-6.85-4.95-4.86 6.88-1.02Z"/>
					</svg>
					<?php esc_html_e( 'Оставить отзыв', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
					<span aria-hidden="true">↗</span>
				</a>
				<button type="button" class="ysc-dismiss" title="<?php esc_attr_e( 'Скрыть просьбу об отзыве на 7 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?>">
					<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php esc_html_e( 'Скрыть просьбу об отзыве на 7 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
				</button>
			</div>
		<?php endif; ?>
	</header>
	<hr class="wp-header-end">
	<?php settings_errors(); ?>
	<p id="ysc-dismiss-error" role="alert" hidden></p>

	<div class="ysc-layout">
		<div class="ysc-column">
			<form action="options.php" method="post" class="ysc-panel" id="ysc-settings-form">
				<?php settings_fields( 'sscef_settings_group' ); ?>
				<section class="ysc-section">
					<div class="ysc-title">
						<h2><?php esc_html_e( 'Подключение', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
						<a href="https://yandex.cloud/ru/docs/smartcaptcha/operations/create-captcha" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Где взять ключи', 'sergeev-studio-captcha-for-elementor-forms' ); ?> <span aria-hidden="true">↗</span></a>
					</div>
					<p><?php esc_html_e( 'В Yandex Cloud добавьте в список хостов', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
						<code><?php echo esc_html( wp_parse_url( home_url(), PHP_URL_HOST ) ); ?></code>.
						<?php esc_html_e( 'Вставьте оба ключа одной капчи.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
					</p>
					<label class="ysc-label" for="ysc-site-key"><?php esc_html_e( 'Клиентский ключ', 'sergeev-studio-captcha-for-elementor-forms' ); ?> <span>Site key</span></label>
					<input id="ysc-site-key" type="text" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[site_key]" value="<?php echo esc_attr( $options['site_key'] ); ?>" autocomplete="off" spellcheck="false">
					<label class="ysc-label" for="ysc-server-key"><?php esc_html_e( 'Серверный ключ', 'sergeev-studio-captcha-for-elementor-forms' ); ?> <span>Server key</span></label>
					<input id="ysc-server-key" type="password" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[server_key]" autocomplete="new-password"
						placeholder="<?php echo $sscef_has_secret ? esc_attr__( 'Ключ сохранён', 'sergeev-studio-captcha-for-elementor-forms' ) : ''; ?>">
					<?php if ( $sscef_has_secret ) : ?>
						<input type="hidden" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[keep_server_key]" value="1">
						<label class="ysc-remove">
							<input type="checkbox" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[clear_server_key]" value="1">
							<?php esc_html_e( 'Удалить ключ и отключить проверку', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
						</label>
					<?php endif; ?>
				</section>

				<section class="ysc-section">
					<fieldset>
						<legend><?php esc_html_e( 'Какие формы защищать', 'sergeev-studio-captcha-for-elementor-forms' ); ?></legend>
						<div class="ysc-modes">
							<label>
								<input type="radio" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[all_forms]" value="1" <?php checked( $sscef_automatic ); ?>>
								<span><strong><?php esc_html_e( 'Все формы', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
									<?php esc_html_e( 'Капча подключится автоматически, в том числе в попапах.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
								</span>
							</label>
							<label>
								<input type="radio" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[all_forms]" value="0" <?php checked( ! $sscef_automatic ); ?>>
								<span><strong><?php esc_html_e( 'Выбранные формы', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
									<?php esc_html_e( 'Добавьте поле «Yandex SmartCaptcha» в нужные формы Elementor.', 'sergeev-studio-captcha-for-elementor-forms' ); ?>
								</span>
							</label>
						</div>
					</fieldset>
					<label class="ysc-strict">
						<input type="checkbox" role="switch" name="<?php echo esc_attr( self::OPTION_NAME ); ?>[strict_mode]" value="1" <?php checked( ! empty( $options['strict_mode'] ) ); ?>>
						<span><strong><?php esc_html_e( 'Строгий режим', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
							<span class="ysc-lenient"><?php esc_html_e( 'Если серверу не удастся связаться с Яндексом, заявка пройдёт без проверки.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
							<span class="ysc-enforced"><?php esc_html_e( 'Если серверу не удастся связаться с Яндексом, заявка будет заблокирована.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
						</span>
					</label>
				</section>
				<div class="ysc-actions">
					<?php submit_button( __( 'Сохранить настройки', 'sergeev-studio-captcha-for-elementor-forms' ), 'primary', 'submit', false ); ?>
					<button type="button" class="button" id="ysc-health-run" <?php disabled( ! $keys_ok ); ?>><?php esc_html_e( 'Проверить связь', 'sergeev-studio-captcha-for-elementor-forms' ); ?></button>
					<span class="spinner" id="ysc-health-spinner"></span>
				</div>
				<div id="ysc-health-results" aria-live="polite"></div>
			</form>

			<?php if ( $keys_ok || $optimizers ) : ?>
				<section class="ysc-panel ysc-section">
					<h2><?php esc_html_e( 'Проверка форм', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
					<?php if ( $optimizers ) : ?>
						<p>
							<?php
							printf(
								/* translators: %s: список плагинов оптимизации. */
								esc_html__( 'После изменения настроек очистите кеш (%s). Если капча не загружается, исключите smartcaptcha.yandexcloud.net из локализации и отложенной загрузки скриптов.', 'sergeev-studio-captcha-for-elementor-forms' ),
								esc_html( implode( ', ', $optimizers ) )
							);
							?>
						</p>
					<?php endif; ?>
					<?php if ( $keys_ok && ! $sscef_automatic && ! $forms ) : ?>
						<p><?php esc_html_e( 'Форм с полем капчи пока не найдено. Добавьте поле в редакторе Elementor или выберите «Все формы».', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<?php elseif ( $keys_ok ) : ?>
						<p><?php esc_html_e( 'Отправьте тестовую заявку в приватном окне. Убедитесь, что заявка пришла, а счётчик «Капча пройдена» вырос.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<?php endif; ?>
					<?php if ( $forms ) : ?>
						<table class="ysc-forms">
							<thead><tr>
								<th><?php esc_html_e( 'Форма', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
								<th><?php esc_html_e( 'Страница или шаблон', 'sergeev-studio-captcha-for-elementor-forms' ); ?></th>
							</tr></thead>
							<tbody>
								<?php foreach ( $forms as $sscef_row ) : ?>
									<tr>
										<td><?php echo esc_html( $sscef_row['form'] ); ?></td>
										<td>
											<?php if ( ! empty( $sscef_row['edit_link'] ) ) : ?>
												<a href="<?php echo esc_url( $sscef_row['edit_link'] ); ?>"><?php echo esc_html( $sscef_row['post_title'] ? $sscef_row['post_title'] : ( '#' . $sscef_row['post_id'] ) ); ?></a>
											<?php else : ?>
												<?php echo esc_html( $sscef_row['post_title'] ? $sscef_row['post_title'] : ( '#' . $sscef_row['post_id'] ) ); ?>
											<?php endif; ?>
										</td>
									</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
					<?php endif; ?>
				</section>
			<?php endif; ?>
		</div>

		<div class="ysc-column">
			<section class="ysc-panel">
				<div class="ysc-section">
					<div class="ysc-title">
						<h2><?php esc_html_e( 'Статистика', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
						<span><?php esc_html_e( 'За 30 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
					</div>
					<dl class="ysc-counts">
						<dt><span class="dashicons dashicons-yes-alt" aria-hidden="true"></span><?php esc_html_e( 'Капча пройдена', 'sergeev-studio-captcha-for-elementor-forms' ); ?></dt>
						<dd><?php echo esc_html( number_format_i18n( $totals['passed'] ) ); ?></dd>
						<dt><span class="dashicons dashicons-dismiss" aria-hidden="true"></span><?php esc_html_e( 'Заблокировано', 'sergeev-studio-captcha-for-elementor-forms' ); ?></dt>
						<dd><?php echo esc_html( number_format_i18n( $totals['blocked'] ) ); ?></dd>
						<dt><span class="dashicons dashicons-warning" aria-hidden="true"></span><?php esc_html_e( 'Без проверки', 'sergeev-studio-captcha-for-elementor-forms' ); ?></dt>
						<dd><?php echo esc_html( number_format_i18n( $totals['fail_open'] ) ); ?></dd>
					</dl>
					<details>
						<summary><?php esc_html_e( 'Что означают показатели?', 'sergeev-studio-captcha-for-elementor-forms' ); ?></summary>
						<p><?php esc_html_e( 'Проверка капчи может пройти успешно, даже если в других полях есть ошибки. Без проверки учитываются попытки, разрешённые при сбое связи с Яндексом.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					</details>
				</div>
				<div class="ysc-section">
					<h2><?php esc_html_e( 'Последние блокировки', 'sergeev-studio-captcha-for-elementor-forms' ); ?></h2>
					<?php if ( $log ) : ?>
						<ul class="ysc-log" tabindex="0" aria-label="<?php esc_attr_e( 'Журнал блокировок', 'sergeev-studio-captcha-for-elementor-forms' ); ?>">
							<?php foreach ( $log as $sscef_entry ) : ?>
								<li>
									<div class="ysc-title">
										<strong><?php echo esc_html( '' !== $sscef_entry['form'] ? $sscef_entry['form'] : '—' ); ?></strong>
										<time><?php echo esc_html( wp_date( 'd.m.Y H:i', (int) $sscef_entry['time'] ) ); ?></time>
									</div>
									<?php echo esc_html( self::reason_label( $sscef_entry['reason'] ) ); ?>
								</li>
							<?php endforeach; ?>
						</ul>
						<p><?php
							/* translators: %d: количество записей. */
							printf( esc_html__( 'Хранятся последние %d записей без телефонов и IP-адресов.', 'sergeev-studio-captcha-for-elementor-forms' ), (int) self::LOG_LIMIT );
						?></p>
					<?php else : ?>
						<p><?php esc_html_e( 'Блокировок пока нет. Здесь появятся название формы, время и причина отказа.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<?php endif; ?>
				</div>
			</section>
			<?php if ( empty( $hidden_prompts['studio'] ) ) : ?>
				<aside class="ysc-studio" data-ysc-prompt="studio" aria-label="Sergeev Studio" hidden>
					<img src="<?php echo esc_url( SSCEF_URL . 'assets/images/sergeev-studio.svg' ); ?>" width="137" height="36" alt="Sergeev Studio">
					<strong><?php esc_html_e( 'Сайты и плагины для WordPress', 'sergeev-studio-captcha-for-elementor-forms' ); ?></strong>
					<p><?php esc_html_e( 'Разработка под ваши задачи и SEO-продвижение в Яндексе и Google.', 'sergeev-studio-captcha-for-elementor-forms' ); ?></p>
					<a href="https://sergeev.studio/" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Сайт студии', 'sergeev-studio-captcha-for-elementor-forms' ); ?> <span aria-hidden="true">↗</span></a>
					<button type="button" class="ysc-dismiss" title="<?php esc_attr_e( 'Скрыть баннер Sergeev Studio на 7 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?>">
						<span class="dashicons dashicons-no-alt" aria-hidden="true"></span>
						<span class="screen-reader-text"><?php esc_html_e( 'Скрыть баннер Sergeev Studio на 7 дней', 'sergeev-studio-captcha-for-elementor-forms' ); ?></span>
					</button>
				</aside>
			<?php endif; ?>
		</div>
	</div>
</div>
