<?php

class MpesaAPI {
    private $config;
    private $access_token;
    private $base_url;

    public function __construct() {
        $this->config = require __DIR__ . '/../config/mpesa.php';

        // Set base URL based on environment
        $this->base_url = $this->config['environment'] === 'production'
            ? 'https://api.safaricom.co.ke'
            : 'https://sandbox.safaricom.co.ke';

        $this->access_token = $this->getAccessToken();
    }

    /**
     * Get OAuth access token
     */
    private function getAccessToken() {
        $url = $this->base_url . '/oauth/v1/generate?grant_type=client_credentials';

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Authorization: Basic ' . base64_encode($this->config['consumer_key'] . ':' . $this->config['consumer_secret'])
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if (curl_errno($curl)) {
            throw new Exception('Curl error: ' . curl_error($curl));
        }

        curl_close($curl);

        if ($http_code !== 200) {
            throw new Exception('Failed to get access token. HTTP Code: ' . $http_code);
        }

        $result = json_decode($response, true);
        return $result['access_token'] ?? null;
    }

    /**
     * Initiate STK Push
     */
    public function stkPush($phone, $amount, $order_code) {
        $url = $this->base_url . '/mpesa/stkpush/v1/processrequest';

        // Format phone number (remove +254, add 254)
        $phone = $this->formatPhoneNumber($phone);

        // Generate timestamp
        $timestamp = date('YmdHis');

        // Generate password
        $password = base64_encode(
            $this->config['shortcode'] . $this->config['passkey'] . $timestamp
        );

        $payload = [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password' => $password,
            'Timestamp' => $timestamp,
            'TransactionType' => $this->config['transaction_type'],
            'Amount' => (int) $amount,
            'PartyA' => $phone,
            'PartyB' => $this->config['shortcode'],
            'PhoneNumber' => $phone,
            'CallBackURL' => $this->config['stk_callback_url'],
            'AccountReference' => $this->config['account_reference'] . '-' . $order_code,
            'TransactionDesc' => $this->config['transaction_desc']
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->access_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if (curl_errno($curl)) {
            throw new Exception('Curl error: ' . curl_error($curl));
        }

        curl_close($curl);

        if ($http_code !== 200) {
            throw new Exception('STK Push failed. HTTP Code: ' . $http_code . '. Response: ' . $response);
        }

        return json_decode($response, true);
    }

    /**
     * Query STK Push status
     */
    public function queryStkStatus($checkout_request_id) {
        $url = $this->base_url . '/mpesa/stkpushquery/v1/query';

        $timestamp = date('YmdHis');
        $password = base64_encode(
            $this->config['shortcode'] . $this->config['passkey'] . $timestamp
        );

        $payload = [
            'BusinessShortCode' => $this->config['shortcode'],
            'Password' => $password,
            'Timestamp' => $timestamp,
            'CheckoutRequestID' => $checkout_request_id
        ];

        $curl = curl_init();
        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->access_token,
            'Content-Type: application/json'
        ]);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_POST, true);
        curl_setopt($curl, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);

        $response = curl_exec($curl);
        $http_code = curl_getinfo($curl, CURLINFO_HTTP_CODE);

        if (curl_errno($curl)) {
            throw new Exception('Curl error: ' . curl_error($curl));
        }

        curl_close($curl);

        return json_decode($response, true);
    }

    /**
     * Format phone number for M-Pesa API
     */
    private function formatPhoneNumber($phone) {
        // Remove any spaces, hyphens, or brackets
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        // Remove leading + if present
        if (strpos($phone, '+') === 0) {
            $phone = substr($phone, 1);
        }

        // If starts with 07, convert to 2547
        if (strpos($phone, '07') === 0) {
            $phone = '254' . substr($phone, 1);
        }
        // If starts with 01, convert to 2541
        elseif (strpos($phone, '01') === 0) {
            $phone = '254' . substr($phone, 1);
        }
        // If already starts with 254, keep as is
        elseif (strpos($phone, '254') === 0) {
            // Already in correct format
        }
        else {
            throw new Exception('Invalid phone number format. Use 07XXXXXXXX or 01XXXXXXXX');
        }

        return $phone;
    }
}