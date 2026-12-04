<?php
namespace SmashPig\PaymentProviders\Gravy\Factories;

use SmashPig\PaymentProviders\Gravy\Responses\RefundResponse;
use SmashPig\PaymentProviders\Responses\PaymentProviderResponse;
use SmashPig\PaymentProviders\Responses\RefundPaymentResponse;

class GravyRefundResponseFactory extends GravyPaymentResponseFactory {
	protected static function createBasicResponse(): RefundPaymentResponse {
		return new RefundResponse();
	}

	/**
	 * @param PaymentProviderResponse $paymentResponse
	 * @param array $normalizedResponse
	 */
	protected static function decorateResponse( PaymentProviderResponse $paymentResponse, array $normalizedResponse ): void {
		if ( !$paymentResponse instanceof RefundResponse ) {
			return;
		}
		self::setRefundReason( $paymentResponse, $normalizedResponse );
		self::setRefundAmount( $paymentResponse, $normalizedResponse );
		self::setRefundCurrency( $paymentResponse, $normalizedResponse );
		self::setRefundId( $paymentResponse, $normalizedResponse );
		self::setParentId( $paymentResponse, $normalizedResponse );
		self::setPaymentServiceRefundId( $paymentResponse, $normalizedResponse );
	}

	protected static function setRefundReason( RefundPaymentResponse $refundResponse, array $normalizedResponse ): void {
		# refund reason is optional so when blank we drop in a placeholder
		$normalizedResponse['reason'] = $normalizedResponse['reason'] ?? 'Reason not provided';
		$refundResponse->setReason( $normalizedResponse['reason'] );
	}

	protected static function setRefundAmount( RefundPaymentResponse $refundResponse, array $normalizedResponse ): void {
		if ( !empty( $normalizedResponse['amount'] ) ) {
			$refundResponse->setAmount( $normalizedResponse['amount'] );
		}
	}

	protected static function setRefundCurrency( RefundPaymentResponse $refundResponse, array $normalizedResponse ): void {
		if ( !empty( $normalizedResponse['currency'] ) ) {
			$refundResponse->setCurrency( $normalizedResponse['currency'] );
		}
	}

	protected static function setRefundId( RefundPaymentResponse $refundResponse, array $normalizedResponse ): void {
		if ( !empty( $normalizedResponse['gateway_refund_id'] ) ) {
			$refundResponse->setGatewayRefundId( $normalizedResponse['gateway_refund_id'] );
			$refundResponse->setPaymentOrchestratorReversalId( $normalizedResponse['gateway_refund_id'] );
		}
	}

	protected static function setParentId( RefundPaymentResponse $refundResponse, array $normalizedResponse ): void {
		if ( !empty( $normalizedResponse['gateway_parent_id'] ) ) {
			$refundResponse->setGatewayParentId( $normalizedResponse['gateway_parent_id'] );
		}
	}

	protected static function setPaymentServiceRefundId( RefundResponse $refundResponse, array $normalizedResponse ): void {
		if ( !empty( $normalizedResponse['payment_service_refund_id'] ) ) {
			$refundResponse->setPaymentServiceRefundId( $normalizedResponse['payment_service_refund_id'] );
			$refundResponse->setBackendProcessorReversalId( $normalizedResponse['payment_service_refund_id'] );
		}
	}

}
