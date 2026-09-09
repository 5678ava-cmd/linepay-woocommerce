<?php

if (!defined('ABSPATH')) {
	exit;
}

class WC_Gateway_LinePay extends WC_Payment_Gateway {
	private $debug;
	private $supported_currencies = array('TWD', 'JPY', 'THB');
	private $result_code_messages = array(
		'0000' => '付款請求成功。',
		'0110' => '付款已授權，等待確認。',
		'0121' => '顧客取消付款或逾時。',
		'0122' => '付款失敗。',
		'0123' => '付款完成。',
		'1104' => '找不到商店資料，請確認憑證。',
		'1106' => '請求標頭錯誤。',
		'1124' => '金額無效。',
		'1142' => '餘額不足。',
		'1153' => '請款金額與請求不符。',
		'1155' => '交易編號無效。',
		'1172' => '訂單編號重複。',
		'1178' => '此商店不支援該幣別。',
		'1180' => '已超過付款期限。',
		'1198' => 'API 請求重複。',
		'1199' => '內部請求錯誤。',
		'2101' => '參數錯誤。',
		'2102' => 'JSON 格式錯誤。',
		'9000' => 'LINE Pay 內部錯誤。',
	);

	public function __construct() {
		$this->id                 = 'linepay';
		$this->method_title       = 'LINE Pay';
		$this->method_description = '透過 LINE Pay Online API v3 收款。';
		$this->has_fields         = false;

		$this->supports = array(
			'products',
			'refunds',
		);

		$this->init_form_fields();
		$this->init_settings();

		$this->enabled        = $this->get_option('enabled');
		$this->title          = $this->get_option('title');
		$this->description    = $this->get_option('description');
		$this->channel_id     = $this->get_option('channel_id');
		$this->channel_secret = $this->get_option('channel_secret');
		$this->sandbox        = 'yes' === $this->get_option('sandbox', 'yes');
		$this->debug          = 'yes' === $this->get_option('debug', 'no');

		add_action('woocommerce_update_options_payment_gateways_' . $this->id, array($this, 'process_admin_options'));
		add_action('woocommerce_api_wc_gateway_linepay', array($this, 'handle_linepay_callback'));
		add_action('woocommerce_admin_order_data_after_billing_address', array($this, 'render_order_meta'), 20, 1);
	}

	public function init_form_fields() {
		$this->form_fields = array(
			'enabled'        => array(
				'title'   => '啟用／停用',
				'type'    => 'checkbox',
				'label'   => '啟用 LINE Pay',
				'default' => 'no',
			),
			'title'          => array(
				'title'       => '標題',
				'type'        => 'text',
				'description' => '顯示於結帳頁面。',
				'default'     => 'LINE Pay',
				'desc_tip'    => true,
			),
			'description'    => array(
				'title'       => '說明',
				'type'        => 'textarea',
				'description' => '顯示於結帳頁面。',
				'default'     => '使用 LINE Pay 安全付款。',
			),
			'sandbox'        => array(
				'title'       => '沙盒模式',
				'type'        => 'checkbox',
				'label'       => '啟用沙盒（測試）模式',
				'default'     => 'yes',
				'description' => '正式環境請關閉此選項。',
			),
			'channel_id'     => array(
				'title'       => 'LINE Pay Channel ID',
				'type'        => 'text',
				'description' => '由 LINE Pay 商家中心核發。',
				'default'     => '',
			),
			'channel_secret' => array(
				'title'       => 'LINE Pay Channel Secret',
				'type'        => 'password',
				'description' => '由 LINE Pay 商家中心核發。',
				'default'     => '',
			),
			'debug'          => array(
				'title'       => '除錯紀錄',
				'type'        => 'checkbox',
				'label'       => '啟用除錯紀錄',
				'default'     => 'no',
				'description' => '將 API 紀錄寫入 WooCommerce > 狀態 > 紀錄（來源：wc-linepay）。',
			),
		);
	}

	public function payment_fields() {
		if ($this->description) {
			echo wpautop(wp_kses_post($this->description));
		}
	}

	public function validate_fields() {
		return true;
	}

	public function is_available() {
		if ('yes' !== $this->enabled) {
			return false;
		}

		if (empty($this->channel_id) || empty($this->channel_secret)) {
			return false;
		}

		if (!in_array(get_woocommerce_currency(), $this->supported_currencies, true)) {
			return false;
		}

		return parent::is_available();
	}

	public function process_payment($order_id) {
		$order = wc_get_order($order_id);
		if (!$order) {
			wc_add_notice('無法初始化 LINE Pay 付款。', 'error');
			return array('result' => 'failure');
		}

		if (!$this->is_order_currency_supported($order)) {
			wc_add_notice('LINE Pay 目前不支援此訂單幣別。', 'error');
			return array('result' => 'failure');
		}

		$api = new WC_LinePay_API($this->channel_id, $this->channel_secret, $this->sandbox, $this->debug);

		$confirm_url = add_query_arg(
			array(
				'order_id'  => $order->get_id(),
				'order_key' => $order->get_order_key(),
			),
			WC()->api_request_url('WC_Gateway_LinePay')
		);

		$cancel_url = add_query_arg(
			array(
				'order_id'  => $order->get_id(),
				'order_key' => $order->get_order_key(),
				'cancel'    => 1,
			),
			WC()->api_request_url('WC_Gateway_LinePay')
		);

		$line_order_id = 'wc_' . $order->get_id() . '_' . time();
		$order->update_meta_data('_linepay_order_id', $line_order_id);
		$order->delete_meta_data('_linepay_callback_processed');
		$order->delete_meta_data('_linepay_last_result_code');
		$order->delete_meta_data('_linepay_last_result_message');
		$order->save();

		$payload = array(
			'amount'      => (int) round((float) $order->get_total()),
			'currency'    => $order->get_currency(),
			'orderId'     => $line_order_id,
			'packages'    => array(
				array(
					'id'       => 'pkg_' . $order->get_id(),
					'amount'   => (int) round((float) $order->get_total()),
					'name'     => get_bloginfo('name'),
					'products' => array(
						array(
							'id'       => (string) $order->get_id(),
							'name'     => '訂單 #' . $order->get_order_number(),
							'quantity' => 1,
							'price'    => (int) round((float) $order->get_total()),
						),
					),
				),
			),
			'redirectUrls' => array(
				'confirmUrl' => $confirm_url,
				'cancelUrl'  => $cancel_url,
			),
		);

		$result = $api->request_payment($payload);

		if (empty($result['ok']) || empty($result['data']['info']['paymentUrl']['web'])) {
			$human_message = $this->humanize_result_message($result);
			$this->save_result_meta($order, $result);
			$order->add_order_note('LINE Pay 請求失敗：' . $human_message);
			wc_add_notice('LINE Pay 錯誤：' . esc_html($human_message), 'error');
			return array('result' => 'failure');
		}

		$transaction_id = isset($result['data']['info']['transactionId']) ? (string) $result['data']['info']['transactionId'] : '';
		if (!empty($transaction_id)) {
			$order->update_meta_data('_linepay_transaction_id', $transaction_id);
			$order->save();
		}

		return array(
			'result'   => 'success',
			'redirect' => esc_url_raw($result['data']['info']['paymentUrl']['web']),
		);
	}

	public function handle_linepay_callback() {
		$order_id = isset($_GET['order_id']) ? absint($_GET['order_id']) : 0;
		if (!$order_id) {
			wp_safe_redirect(wc_get_checkout_url());
			exit;
		}

		$order = wc_get_order($order_id);
		if (!$order) {
			wp_safe_redirect(wc_get_checkout_url());
			exit;
		}

		if ($order->is_paid()) {
			wp_safe_redirect($this->get_return_url($order));
			exit;
		}

		$callback_order_key = isset($_GET['order_key']) ? sanitize_text_field(wp_unslash($_GET['order_key'])) : '';
		if (empty($callback_order_key) || $callback_order_key !== $order->get_order_key()) {
			$order->add_order_note('LINE Pay 回呼因訂單金鑰不符而被阻擋。');
			wp_safe_redirect(wc_get_checkout_url());
			exit;
		}

		if (isset($_GET['cancel']) && '1' === (string) $_GET['cancel']) {
			$order->update_status('cancelled', '顧客已取消 LINE Pay 付款。');
			wp_safe_redirect($this->get_return_url($order));
			exit;
		}

		$already_processed = 'yes' === (string) $order->get_meta('_linepay_callback_processed', true);
		if ($already_processed) {
			$order->add_order_note('已忽略重複的 LINE Pay 回呼。');
			wp_safe_redirect($this->get_return_url($order));
			exit;
		}

		$transaction_id = isset($_GET['transactionId']) ? sanitize_text_field(wp_unslash($_GET['transactionId'])) : '';
		if (empty($transaction_id)) {
			$transaction_id = (string) $order->get_meta('_linepay_transaction_id', true);
		}
		if (empty($transaction_id)) {
			$order->update_status('failed', 'LINE Pay 回呼缺少 transactionId。');
			wc_add_notice('LINE Pay 回呼失敗（缺少 transactionId）。', 'error');
			wp_safe_redirect(wc_get_checkout_url());
			exit;
		}

		$api     = new WC_LinePay_API($this->channel_id, $this->channel_secret, $this->sandbox, $this->debug);
		$payload = array(
			'amount'   => (int) round((float) $order->get_total()),
			'currency' => $order->get_currency(),
		);
		$result = $api->confirm_payment($transaction_id, $payload);

		if (!empty($result['ok'])) {
			$order->payment_complete($transaction_id);
			$order->update_meta_data('_linepay_transaction_id', (string) $transaction_id);
			$order->update_meta_data('_linepay_callback_processed', 'yes');
			$this->save_result_meta($order, $result);
			$order->save();
			$order->add_order_note('LINE Pay 已確認。交易編號：' . $transaction_id);
			if (function_exists('WC') && WC()->cart) {
				WC()->cart->empty_cart();
			}
			wp_safe_redirect($this->get_return_url($order));
			exit;
		}

		$this->save_result_meta($order, $result);
		$human_message = $this->humanize_result_message($result);
		$order->update_status('failed', 'LINE Pay 確認失敗：' . $human_message);
		wc_add_notice('LINE Pay 確認失敗：' . esc_html($human_message), 'error');
		wp_safe_redirect(wc_get_checkout_url());
		exit;
	}

	public function process_refund($order_id, $amount = null, $reason = '') {
		$order = wc_get_order($order_id);
		if (!$order) {
			return new WP_Error('linepay_refund_order_not_found', '找不到訂單。');
		}

		$transaction_id = (string) $order->get_meta('_linepay_transaction_id', true);
		if (empty($transaction_id)) {
			return new WP_Error('linepay_refund_missing_transaction_id', '缺少 LINE Pay 交易編號。');
		}

		if (null === $amount || $amount <= 0) {
			return new WP_Error('linepay_refund_invalid_amount', '退款金額必須大於零。');
		}

		$api     = new WC_LinePay_API($this->channel_id, $this->channel_secret, $this->sandbox, $this->debug);
		$payload = array(
			'refundAmount' => (int) round((float) $amount),
		);
		if (!empty($reason)) {
			$payload['refundReason'] = function_exists('mb_substr')
				? mb_substr((string) $reason, 0, 255)
				: substr((string) $reason, 0, 255);
		}

		$result = $api->refund_payment($transaction_id, $payload);
		if (empty($result['ok'])) {
			$human_message = $this->humanize_result_message($result);
			$this->save_result_meta($order, $result);
			return new WP_Error('linepay_refund_failed', $human_message);
		}

		$order->add_order_note(
			sprintf(
				'LINE Pay 退款成功。交易編號：%1$s，金額：%2$s',
				$transaction_id,
				wc_price($amount, array('currency' => $order->get_currency()))
			)
		);

		return true;
	}

	public function render_order_meta($order) {
		if (!$order instanceof WC_Order || $this->id !== $order->get_payment_method()) {
			return;
		}

		$line_order_id   = (string) $order->get_meta('_linepay_order_id', true);
		$transaction_id  = (string) $order->get_meta('_linepay_transaction_id', true);
		$result_code    = (string) $order->get_meta('_linepay_last_result_code', true);
		$result_message = (string) $order->get_meta('_linepay_last_result_message', true);
		$environment_txt = $this->sandbox ? '沙盒' : '正式環境';

		echo '<p><strong>LINE Pay 環境：</strong> ' . esc_html($environment_txt) . '</p>';
		if (!empty($line_order_id)) {
			echo '<p><strong>LINE Pay 訂單編號：</strong> ' . esc_html($line_order_id) . '</p>';
		}
		if (!empty($transaction_id)) {
			echo '<p><strong>LINE Pay 交易編號：</strong> ' . esc_html($transaction_id) . '</p>';
		}
		if (!empty($result_code)) {
			echo '<p><strong>LINE Pay 最近結果代碼：</strong> ' . esc_html($result_code) . '</p>';
		}
		if (!empty($result_message)) {
			echo '<p><strong>LINE Pay 最近結果：</strong> ' . esc_html($result_message) . '</p>';
		}
	}

	private function is_order_currency_supported($order) {
		return in_array($order->get_currency(), $this->supported_currencies, true);
	}

	private function humanize_result_message($result) {
		$code        = isset($result['code']) ? (string) $result['code'] : '';
		$raw_message = isset($result['message']) ? (string) $result['message'] : '';

		if (!empty($code) && isset($this->result_code_messages[$code])) {
			return sprintf('[%1$s] %2$s（%3$s）', $code, $this->result_code_messages[$code], $raw_message);
		}

		if (!empty($code)) {
			return sprintf('[%1$s] %2$s', $code, $raw_message);
		}

		return !empty($raw_message) ? $raw_message : '未知的 LINE Pay 錯誤。';
	}

	private function save_result_meta($order, $result) {
		$code    = isset($result['code']) ? (string) $result['code'] : '';
		$message = isset($result['message']) ? (string) $result['message'] : '';

		$order->update_meta_data('_linepay_last_result_code', $code);
		$order->update_meta_data('_linepay_last_result_message', $message);
		$order->save();
	}
}
