<?php declare(strict_types=1);

namespace PaymentGateway\Types;

use PaymentGateway\Json\Mapper;
use ReflectionClass;

trait Jsonable {
	/**
	 * @return string
	 */
	public function to_json(): string {
		return json_encode( $this->extract_props( $this ) );
	}

	/**
	 * @return string
	 */
	public function to_safe_json(): string {
		return json_encode( get_object_vars( $this ) );
	}

	/**
	 * @param string $json
	 *
	 * @return static
	 * @throws \JsonMapper_Exception
	 */
	public static function from_json( string $json ) {
		return ( new Mapper() )->map( json_decode( $json ), new static() );
	}

	private function extract_props( $object ) {
		$public = [];

		$reflection = new ReflectionClass( get_class( $object ) );

		foreach ( $reflection->getProperties() as $property ) {
			$property->setAccessible( true );
			if ( ! $property->isInitialized( $object ) ) {
				continue;
			}
			$name  = $property->getName();
			$value = $property->getValue( $object );

			if ( is_array( $value ) ) {
				$public[ $name ] = [];

				foreach ( $value as $key => $item ) {
					if ( is_object( $item ) ) {
						$item_array              = $this->extract_props( $item );
						$public[ $name ][ $key ] = $item_array;
					} else {
						$public[ $name ][ $key ] = $item;
					}
				}
			} elseif ( is_object( $value ) ) {
				$public[ $name ] = $this->extract_props( $value );
			} else {
				$public[ $name ] = $value;
			}
		}

		return $public;
	}
}
