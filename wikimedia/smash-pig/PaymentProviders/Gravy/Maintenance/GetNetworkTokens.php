<?php

namespace SmashPig\PaymentProviders\Gravy\Maintenance;

require __DIR__ . '/../../../Maintenance/MaintenanceBase.php';

use SmashPig\Core\Context;
use SmashPig\Core\Logging\Logger;
use SmashPig\Maintenance\MaintenanceBase;

/**
 * Fetches the network tokens associated with a Gravy stored payment method
 */
class GetNetworkTokens extends MaintenanceBase {

	public function __construct() {
		parent::__construct();
		$this->desiredOptions['config-node']['default'] = 'gravy';
		$this->addArgument( 'payment_method_id', 'Gravy payment method ID (our recurring_payment_token)', true );
	}

	public function execute(): void {
		$paymentMethodId = $this->getArgument( 'payment_method_id' );
		Logger::info( "Querying Gravy for network tokens on payment method $paymentMethodId" );

		$providerConfiguration = Context::get()->getProviderConfiguration();
		$api = $providerConfiguration->object( 'api' );

		$result = $api->listNetworkTokens( $paymentMethodId );
		print_r( json_encode( $result, JSON_PRETTY_PRINT ) . "\n" );
	}
}

$maintClass = GetNetworkTokens::class;

require RUN_MAINTENANCE_IF_MAIN;
