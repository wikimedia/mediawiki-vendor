<?php

namespace SmashPig\PaymentProviders\Adyen\Tests\phpunit;

use SmashPig\PaymentProviders\Adyen\ApplePayPaymentProvider;
use SmashPig\PaymentProviders\Adyen\Tests\BaseAdyenTestCase;

/**
 * @group Adyen
 */
class ApplePayPaymentProviderTest extends BaseAdyenTestCase {

	/**
	 * @var ApplePayPaymentProvider
	 */
	public $provider;

	public function setUp(): void {
		parent::setUp();
		$this->provider = $this->config->object( 'payment-provider/apple' );
	}

	public function testSuspectedFraud() {
		$this->mockApi->expects( $this->once() )
			->method( 'createApplePayPayment' )
			->willReturn( json_decode( file_get_contents(
				__DIR__ . '/../Data/auth-decline-fraud.json'
			), true ) );
		$response = $this->provider->createPayment( [
			'amount' => '10.00',
			'city' => 'Mountain View',
			'country' => 'US',
			'currency' => 'USD',
			'description' => 'Wikimedia Foundation',
			'email' => 'dadedoyin@wikimedia.org',
			'order_id' => '105.1',
			'postal_code' => '94043',
			'state_province' => 'CA',
			'street_address' => '1600 Amphitheatre Parkway',
			'user_ip' => '172.21.0.1'
		] );
		$this->assertFalse( $response->isSuccessful() );
		$this->assertTrue( $response->isSuspectedFraud() );
	}

}
