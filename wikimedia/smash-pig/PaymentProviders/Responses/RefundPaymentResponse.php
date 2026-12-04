<?php

namespace SmashPig\PaymentProviders\Responses;

/**
 * Class RefundPaymentResponse
 * @package SmashPig\PaymentProviders
 */
class RefundPaymentResponse extends PaymentProviderExtendedResponse {
	/**
	 * Payment provider refund ID
	 *
	 * https://www.mediawiki.org/wiki/Fundraising_tech/Transaction_IDs
	 *
	 * @var string|null
	 */
	protected $gateway_refund_id;

	 /**
	  * Payment provider refunded transaction ID
	  *
	  * https://www.mediawiki.org/wiki/Fundraising_tech/Transaction_IDs
	  *
	  * @var string|null
	  */
	protected $gateway_parent_id;

	/**
	 * Refund ID from the processor that moved the money (eg. PayPal behind Braintree)
	 *
	 * @var string|null
	 */
	protected $backend_processor_reversal_id;

	/**
	 * Refund ID from the orchestrator in front of the backend processor (eg. Gravy, Braintree)
	 *
	 * @var string|null
	 */
	protected $payment_orchestrator_reversal_id;

	/**
	 * @var string|null
	 */
	protected $gateway;

	/**
	 * @var string|null
	 */
	protected $reason;

	/**
	 * @return string
	 */
	public function getGatewayRefundId(): ?string {
		return $this->gateway_refund_id;
	}

	/**
	 * @param string $refund_id
	 * @return static
	 */
	public function setGatewayRefundId( string $refund_id ): static {
		$this->gateway_refund_id = $refund_id;
		return $this;
	}

	/**
	 * @return string|null
	 */
	public function getGatewayParentId(): ?string {
		return $this->gateway_parent_id;
	}

	/**
	 * @param string $parent_id
	 * @return static
	 */
	public function setGatewayParentId( string $parent_id ): static {
		$this->gateway_parent_id = $parent_id;
		return $this;
	}

	public function getBackendProcessorReversalId(): ?string {
		return $this->backend_processor_reversal_id;
	}

	public function setBackendProcessorReversalId( ?string $reversalId ): static {
		$this->backend_processor_reversal_id = $reversalId;
		return $this;
	}

	public function getPaymentOrchestratorReversalId(): ?string {
		return $this->payment_orchestrator_reversal_id;
	}

	public function setPaymentOrchestratorReversalId( ?string $reversalId ): static {
		$this->payment_orchestrator_reversal_id = $reversalId;
		return $this;
	}

	/**
	 * @return string|null
	 */
	public function getGateway(): ?string {
		return $this->gateway;
	}

	/**
	 * @param string $gateway
	 * @return static
	 */
	public function setGateway( string $gateway ): static {
		$this->gateway = $gateway;
		return $this;
	}

	/**
	 * @return string|null
	 */
	public function getReason(): ?string {
		return $this->reason;
	}

	/**
	 * @param string $reason
	 * @return static
	 */
	public function setReason( string $reason ): static {
		$this->reason = $reason;
		return $this;
	}
}
