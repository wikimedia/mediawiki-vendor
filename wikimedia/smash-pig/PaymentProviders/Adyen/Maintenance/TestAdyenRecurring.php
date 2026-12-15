<?php

namespace SmashPig\PaymentProviders\Adyen\Maintenance;

require __DIR__ . '/../../../Maintenance/MaintenanceBase.php';

use SmashPig\Core\Context;
use SmashPig\Core\Logging\Logger;
use SmashPig\Maintenance\MaintenanceBase;
use SmashPig\PaymentProviders\Adyen\PaymentProvider;
use SmashPig\PaymentProviders\PaymentProviderFactory;

/**
 * Test out a recurring Adyen transaction
 */
class TestAdyenRecurring extends MaintenanceBase {

	public function __construct() {
		parent::__construct();
		$this->addOption( 'token', 'recurring payment token', false );
		$this->addOption( 'invoice', 'invoice id', false );
		$this->addOption( 'currency', 'recurring payment currency', false );
		$this->addOption( 'amount', 'recurring payment amount', false );
		$this->addOption( 'method', 'payment method', 'cc' );
		$this->addOption( 'network-token', 'network token number (charged instead of --token)', false );
		$this->addOption( 'expiry-month', 'network token expiry month, MM', false );
		$this->addOption( 'expiry-year', 'network token expiry year, YYYY', false );
		$this->addOption( 'holder-name', 'cardholder name', false );
		$this->addOption( 'network-tx-ref', 'scheme transaction ID (networkTxReference) from the first payment', false );
		$this->addOption( 'brand', 'optional card network, e.g. visa, mc', false );
		$this->addOption(
			'payment-method-type',
			'paymentMethod.type for --network-token charges: networkToken, or scheme as Gravy sends',
			'networkToken'
		);

		$this->desiredOptions['config-node']['default'] = 'adyen';
	}

	/**
	 * Do the actual work of the script.
	 */
	public function execute(): void {
		/**
		 * @var PaymentProvider
		 */
		$adyen = PaymentProviderFactory::getProviderForMethod( $this->getOption( 'method' ) );

		// it feels like we should tell createPayment this a recurring authorise call in the event that
		// we add in the option to make non-recurring authorise calls in the future.
		$params['recurring'] = true;
		// this is a required field for Adyen createPayment calls so we put something testy in here for now
		$params['order_id'] = "RECURRING-TEST-" . rand( 0, 10000 );

		$params['recurring_payment_token'] = $this->getOption( 'token' );
		$params['processor_contact_id'] = $this->getOption( 'invoice' );
		$params['currency'] = $this->getOption( 'currency' );
		$params['amount'] = floatval( $this->getOption( 'amount' ) );

		if ( $this->getOption( 'network-token' ) ) {
			$this->chargeNetworkToken( $adyen, $params );
			return;
		}

		// this is the Authorise call
		$createPaymentResponse = $adyen->createPayment( $params );
		if ( $createPaymentResponse->isSuccessful() ) {
			Logger::info( "Recurring Payment Authorised: " . json_encode( $createPaymentResponse->getRawResponse() ) );
		} else {
			Logger::info( "Recurring Payment Attempt Failed: " . json_encode( $createPaymentResponse->getRawResponse() ) );
			return;
		}

		if ( $createPaymentResponse->requiresApproval() ) {
			// this is the Capture call
			$params['gateway_txn_id'] = $createPaymentResponse->getGatewayTxnId();
			$approvePaymentResponse = $adyen->approvePayment( $params );
			if ( $approvePaymentResponse->isSuccessful() ) {
				Logger::info(
					"Recurring Payment Captured: " . json_encode( $approvePaymentResponse->getRawResponse() )
				);
			} else {
				Logger::info(
					"Recurring Payment Attempt Failed: " . json_encode( $approvePaymentResponse->getRawResponse() )
				);
			}
		}
	}

	/**
	 * Authorise and capture a charge on a network token we hold ourselves. Calls the
	 * Api directly because CardPaymentProvider::createPayment has no network token path.
	 *
	 * @param PaymentProvider $adyen
	 * @param array $params
	 */
	protected function chargeNetworkToken( PaymentProvider $adyen, array $params ): void {
		$paymentMethodType = $this->getOption( 'payment-method-type' );
		if ( !in_array( $paymentMethodType, [ 'networkToken', 'scheme' ], true ) ) {
			throw new \InvalidArgumentException(
				"--payment-method-type must be networkToken or scheme, got '$paymentMethodType'"
			);
		}
		$api = Context::get()->getProviderConfiguration()->object( 'api' );
		$rawResponse = $api->createPaymentFromNetworkToken( $params + [
			'network_token' => $this->getOption( 'network-token' ),
			'expiry_month' => $this->getOption( 'expiry-month' ),
			'expiry_year' => $this->getOption( 'expiry-year' ),
			'holder_name' => $this->getOption( 'holder-name' ),
			'network_payment_reference' => $this->getOption( 'network-tx-ref' ),
			'brand' => $this->getOption( 'brand' ),
			'payment_method_type' => $paymentMethodType,
		] );

		if ( ( $rawResponse['resultCode'] ?? null ) !== 'Authorised' ) {
			Logger::info( "Network Token Payment Attempt Failed: " . json_encode( $rawResponse ) );
			return;
		}
		Logger::info( "Network Token Payment Authorised: " . json_encode( $rawResponse ) );

		// this is the Capture call
		$params['gateway_txn_id'] = $rawResponse['pspReference'];
		$approvePaymentResponse = $adyen->approvePayment( $params );
		if ( $approvePaymentResponse->isSuccessful() ) {
			Logger::info(
				"Network Token Payment Captured: " . json_encode( $approvePaymentResponse->getRawResponse() )
			);
		} else {
			Logger::info(
				"Network Token Payment Capture Failed: " . json_encode( $approvePaymentResponse->getRawResponse() )
			);
		}
	}
}

$maintClass = TestAdyenRecurring::class;

require RUN_MAINTENANCE_IF_MAIN;
