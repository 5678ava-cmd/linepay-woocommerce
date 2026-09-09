<?php

if (!defined('ABSPATH')) {
	exit;
}

class WC_LinePay_API {
	const SANDBOX_BASE_URL = 'https://sandbox-api-pay.line.me';
	const PRODUCTION_BASE_URL = 'https://api-pay.line.me';

	private $channel_id;
	private $channel_secret;
	private $base_url;
	private $logger;
	private $debug;

	public function __construct($channel_id, $channel_secret, $sandbox = true, $debug = false) {
		$this->channel_id     = (string) $channel_id;
		$this->channel_secret = (string) $channel_secret;
		$this->base_url       = $sandbox ? self::SANDBOX_BASE_URL : self::PRODUCTION_BASE_URL;
		$this->debug          = (bool) $debug;
		$this->logger         = function_exists('wc_get_logger') ? wc_get_logger() : null;
	}

	public function request_payment($payload) {
		return $this->request('POST', '/v3/payments/request', $payload);
	}

	public function confirm_payment($transaction_id, $payload) {
		$transaction_id = rawurlencode((string) $transaction_id);
		return $this->request('POST', "/v3/payments/{$transaction_id}/confirm", $payload);
	}

	public function check_payment_status($transaction_id) {
		$transaction_id = rawurlencode((string) $transaction_id);
		return $this->request('GET', "/v3/payments/requests/{$transaction_id}/check");
	}

	public function refund_payment($transaction_id, $payload) {
		$transaction_id = rawurlencode((string) $transaction_id);
		return $this->request('POST', "/v3/payments/{$transaction_id}/refund", $payload);
	}

	private function request($method, $path, $payload = array()) {
		$body  = !empty($payload) ? wp_json_encode($payload) : '';
		$nonce = wp_generate_uuid4();

		$signature = base64_encode(
			hash_hmac('sha256', $this->channel_secret . $path . $body . $nonce, $this->channel_secret, true)
		);

		$headers = array(
			'Content-Type'               => 'application/json',
			'X-LINE-ChannelId'           => $this->channel_id,
			'X-LINE-Authorization-Nonce' => $nonce,
			'X-LINE-Authorization'       => $signature,
		);

		$args = array(
			'method'      => strtoupper($method),
			'timeout'     => 45,
			'headers'     => $headers,
			'body'        => $body,
			'data_format' => 'body',
		);

		$this->log('request', array(
			'path'    => $path,
			'method'  => strtoupper($method),
			'payload' => $payload,
		));

		$response = wp_remote_request($this->base_url . $path, $args);

		if (is_wp_error($response)) {
			$this->log('wp_error', array(
				'path'    => $path,
				'method'  => strtoupper($method),
				'message' => $response->get_error_message(),
			));
			return array(
				'ok'      => false,
				'message' => $response->get_error_message(),
				'code'    => 'wp_error',
				'data'    => null,
			);
		}

		$http_code = (int) wp_remote_retrieve_response_code($response);
		$raw       = wp_remote_retrieve_body($response);
		$decoded   = json_decode($raw, true);
		$code      = '';
		$message   = '未預期的回應。';

		if (is_array($decoded)) {
			if (isset($decoded['returnCode'])) {
				$code = (string) $decoded['returnCode'];
			} elseif (isset($decoded['resultCode'])) {
				$code = (string) $decoded['resultCode'];
			}

			if (isset($decoded['returnMessage'])) {
				$message = (string) $decoded['returnMessage'];
			} elseif (isset($decoded['statusMessage'])) {
				$message = (string) $decoded['statusMessage'];
			}
		}

		$is_valid = ('0000' === $code);
		$this->log('response', array(
			'path'      => $path,
			'method'    => strtoupper($method),
			'http_code' => $http_code,
			'code'      => $code,
			'message'   => $message,
			'raw'       => $raw,
		));

		return array(
			'ok'      => $is_valid,
			'code'    => $code,
			'message' => $message,
			'data'    => is_array($decoded) ? $decoded : null,
			'raw'     => $raw,
			'http'    => $http_code,
		);
	}

	private function log($message, $context = array()) {
		if (!$this->debug || !$this->logger) {
			return;
		}

		$this->logger->debug(
			$message . ' ' . wp_json_encode($context),
			array('source' => 'wc-linepay')
		);
	}
}
