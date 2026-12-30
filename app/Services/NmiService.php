<?php

namespace App\Services;

use App\Enum\PaymentStatusEnum;
use Exception;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * NMI gateway: sale + card vault + recurring subscriptions. Account/credential
 * state comes from PaymentGatewayService (payment_accounts.data holds
 * [secret_key, public_key, processor_id]).
 */
class NmiService extends PaymentGatewayService
{
    protected string $apiUrl = 'https://secure.nmi.com/api/transact.php';

    /**
     * Charge an amount now (sale), vaulting the card in the same request so it
     * can be reused for recurring subscriptions later. $token is a Collect.js
     * payment token; raw card details fall back to $meta['card']. Pass
     * $meta['vault_card'] = false for a one-time sale that must not add the
     * customer to the vault — customer_vault_id then comes back null.
     *
     * @return array{success:bool, transaction_id?:string, customer_vault_id?:string, cc_type?:string, status?:string, response?:array, error?:string}
     */
    public function charge(string $token, float $amount, array $meta = []): array
    {
        try {
            $this->requireSecretKey();

            $billing = $meta['billing'] ?? [];
            $card = $meta['card'] ?? [];
            $existingVaultId = $meta['existing_vault_id'] ?? null;
            // Callers that predate one-time handling keep vaulting by default.
            $vaultCard = $meta['vault_card'] ?? true;

            $payload = [
                'security_key' => $this->secretApiKey,
                'type' => 'sale',
                'amount' => number_format($amount, 2, '.', ''),
                'first_name' => $billing['first_name'] ?? '',
                'last_name' => $billing['last_name'] ?? '',
                'address1' => $billing['address'] ?? '',
                'city' => $billing['city'] ?? '',
                'state' => $billing['state'] ?? '',
                'zip' => $billing['zip'] ?? '',
                'country' => $billing['country'] ?? 'US',
                'email' => $billing['email'] ?? '',
                'phone' => $billing['phone'] ?? '',
            ];

            // Echoed back on every webhook for this sale, so a charge that is
            // reported asynchronously can still be matched to its invoice/order.
            if (! empty($meta['invoice_uuid'])) {
                $payload['orderid'] = $meta['invoice_uuid'];
                $payload['merchant_defined_field_1'] = $meta['invoice_uuid'];
            }

            if (! empty($meta['order_uuid'])) {
                $payload['merchant_defined_field_2'] = $meta['order_uuid'];
            }

            if ($existingVaultId) {
                // Same card already vaulted for this customer — charge the existing
                // vault instead of creating a duplicate one.
                $vaultId = $existingVaultId;
                $payload['customer_vault_id'] = $existingVaultId;
            } else {
                // A one-time order never gets rebilled, so it is sold without
                // being added to the customer vault.
                $vaultId = null;

                if ($vaultCard) {
                    // NMI customer_vault_id max length is 36 chars — hyphen-less UUID is 32.
                    $vaultId = str_replace('-', '', (string) Str::uuid());
                    $payload['customer_vault'] = 'add_customer';
                    $payload['customer_vault_id'] = $vaultId;
                }

                if ($token !== '') {
                    // Collect.js: card was tokenized client-side (raw card never hits us).
                    $payload['payment_token'] = $token;
                } elseif (! empty($card['number'])) {
                    $payload['ccnumber'] = preg_replace('/\s+/', '', $card['number']);
                    $payload['ccexp'] = str_pad($card['exp_month'], 2, '0', STR_PAD_LEFT).substr($card['exp_year'], -2);
                    $payload['cvv'] = $card['cvv'];
                } else {
                    throw new Exception('No card token or card details provided');
                }
            }

            $response = Http::timeout(30)->asForm()->post($this->apiUrl, $payload);
            if (! $response->successful()) {
                throw new Exception('NMI HTTP error: '.$response->status());
            }

            $result = $this->parseResponse($response->body());
            if (($result['response'] ?? '0') !== '1') {
                throw new Exception($result['responsetext'] ?? 'Transaction declined');
            }

            return [
                'success' => true,
                'transaction_id' => $result['transactionid'] ?? null,
                'customer_vault_id' => $vaultId,
                'cc_type' => $result['cc_type'] ?? null,
                'status' => $this->mapStatus($result['response'] ?? '0'),
                'response' => $result,
            ];
        } catch (Exception $e) {
            Log::error('NMI charge failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Create a recurring subscription against a vaulted card. The first period is
     * assumed already paid via the sale, so start_date should be the next cycle.
     * $params['meta'] (subscription/order references) is echoed back on every
     * recurring webhook so we can identify the subscription it belongs to.
     *
     * @param  array{vault_id?:string, amount?:float, billing_cycle?:string, start_date?:string, description?:string, meta?:array}  $params
     * @return array{success:bool, subscription_id?:string, response?:array, error?:string}
     */
    public function createRecurringSubscription(array $params): array
    {
        try {
            $this->requireSecretKey();

            $vaultId = $params['vault_id'] ?? '';
            $amount = (float) ($params['amount'] ?? 0);
            $billingCycle = $params['billing_cycle'] ?? 'yearly';
            $startDate = $params['start_date'] ?? now()->toDateString();
            $description = $params['description'] ?? null;
            $meta = $params['meta'] ?? [];

            $payload = array_merge([
                'security_key' => $this->secretApiKey,
                'recurring' => 'add_subscription',
                'customer_vault_id' => $vaultId,
                'plan_amount' => number_format($amount, 2, '.', ''),
                'plan_payments' => 0, // unlimited
                'start_date' => date('Ymd', strtotime($startDate)),
                'description' => $description,
                'orderid' => $meta['subscription_uuid'] ?? null,
                'merchant_defined_field_1' => $meta['subscription_uuid'] ?? null,
                'merchant_defined_field_2' => $meta['order_uuid'] ?? null,
                'merchant_defined_field_3' => $meta['subscription_id'] ?? null,
            ], $this->convertFrequencyToNmi($billingCycle, $startDate));

            $response = Http::timeout(30)->asForm()->post($this->apiUrl, $payload);
            if (! $response->successful()) {
                throw new Exception('NMI HTTP error: '.$response->status());
            }

            $result = $this->parseResponse($response->body());
            if (($result['response'] ?? '0') !== '1') {
                throw new Exception($result['responsetext'] ?? 'Subscription creation failed');
            }

            return [
                'success' => true,
                'subscription_id' => $result['subscription_id'] ?? null,
                'response' => $result,
            ];
        } catch (Exception $e) {
            Log::error('NMI recurring subscription failed', ['error' => $e->getMessage()]);

            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    /**
     * Map an NMI response code to an internal payment status.
     */
    public function mapStatus(string $gatewayStatus): string
    {
        return match ($gatewayStatus) {
            '1' => PaymentStatusEnum::PAID->value,
            default => PaymentStatusEnum::FAILED->value, // 2 = declined, 3 = error
        };
    }

    /**
     * Map a billing cycle to NMI frequency parameters. The anchor day-of-month
     * is derived from the start date so NMI and the local next_billing_date stay
     * on the same calendar day.
     */
    protected function convertFrequencyToNmi(string $frequency, string $startDate): array
    {
        $dayOfMonth = (string) ((int) date('j', strtotime($startDate)));

        return match (strtolower($frequency)) {
            'daily' => ['day_frequency' => '1'],
            'weekly' => ['day_frequency' => '7'],
            'monthly' => ['month_frequency' => '1', 'day_of_month' => $dayOfMonth],
            'quarterly' => ['month_frequency' => '3', 'day_of_month' => $dayOfMonth],
            'bi-quarterly', 'semi-annually', 'semiannually' => ['month_frequency' => '6', 'day_of_month' => $dayOfMonth],
            default => ['month_frequency' => '12', 'day_of_month' => $dayOfMonth], // yearly
        };
    }

    /**
     * Parse an NMI query-string response.
     */
    protected function parseResponse(string $body): array
    {
        parse_str($body, $result);

        $result['response'] = $result['response'] ?? '0';
        $result['responsetext'] = $result['responsetext'] ?? 'Unknown error';

        return $result;
    }
}
