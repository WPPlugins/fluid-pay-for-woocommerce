<?php declare(strict_types=1);

namespace PaymentGateway\Types\Transaction\Checkout;

use ArrayIterator;
use PaymentGateway\Types\Vault\Customer\AddressCreateRequest;
use Traversable;

class Addresses implements \IteratorAggregate {
	/**
	 * @var AddressCreateRequest[]
	 */
	protected array $items = [];

	/**
	 * @param string                                                    $unique_id The id that should match the ones in AddressesFor
	 * @param \PaymentGateway\Types\Vault\Customer\AddressCreateRequest $acr
	 */
	public function add( string $unique_id, AddressCreateRequest $acr ): void {
		$this->items[ $unique_id ] = $acr;
	}

	public function get_items() {
		return $this->items;
	}

	/**
	 * @return \Traversable
	 */
	public function getIterator(): Traversable {
		return new ArrayIterator( $this->items );
	}
}
