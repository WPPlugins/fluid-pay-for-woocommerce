<?php declare(strict_types=1);

namespace PaymentGateway\Json;

use JsonMapper_Exception;
use ReflectionClass;
use ReflectionNamedType;
use ReflectionProperty;

/**
 * Fills SDK types from decoded JSON, following the same rules netresearch/jsonmapper did:
 * a `@var` docblock wins over the declared type, unknown fields are skipped, scalars are cast,
 * null only goes into nullable properties, and private properties are filled too.
 */
final class Mapper {
	private const SCALARS = [ 'string' => 'string', 'bool' => 'bool', 'boolean' => 'bool', 'int' => 'int', 'integer' => 'int', 'float' => 'float', 'double' => 'float' ];

	/**
	 * @param mixed $json result of json_decode() without the associative flag
	 * @throws JsonMapper_Exception
	 */
	public function map( $json, object $target ): object {
		if ( ! is_object( $json ) ) {
			throw new JsonMapper_Exception( 'Expected a JSON object for ' . get_class( $target ) . ', got ' . gettype( $json ) . '.' );
		}

		$class = new ReflectionClass( $target );

		foreach ( get_object_vars( $json ) as $name => $value ) {
			$property = $this->find_property( $class, (string) $name );

			if ( $property !== null ) {
				[ $type, $nullable ] = $this->type_of( $property );
				$property->setValue( $target, $this->convert( $value, $type, $nullable, $class->getNamespaceName(), $class->getName() . '::$' . $name ) );
			}
		}

		return $target;
	}

	/**
	 * @param mixed $value
	 * @return mixed
	 * @throws JsonMapper_Exception
	 */
	private function convert( $value, ?string $type, bool $nullable, string $namespace, string $field ) {
		if ( $value === null ) {
			if ( $nullable ) {
				return null;
			}
			throw new JsonMapper_Exception( $field . ' must not be null.' );
		}

		if ( $type === null || $type === 'mixed' ) {
			return $value;
		}

		if ( isset( self::SCALARS[ $type ] ) ) {
			if ( is_array( $value ) || is_object( $value ) ) {
				throw new JsonMapper_Exception( $field . ' expects ' . $type . ', got ' . gettype( $value ) . '.' );
			}
			settype( $value, self::SCALARS[ $type ] );
			return $value;
		}

		if ( $type === 'array' || $type === 'object' ) {
			settype( $value, $type );
			return $value;
		}

		if ( str_ends_with( $type, '[]' ) ) {
			if ( ! is_array( $value ) && ! is_object( $value ) ) {
				throw new JsonMapper_Exception( $field . ' expects an array, got ' . gettype( $value ) . '.' );
			}

			$item_type = substr( $type, 0, -2 );
			$list      = [];
			foreach ( $value as $key => $item ) {
				$list[ $key ] = $this->convert( $item, $item_type, true, $namespace, $field );
			}
			return $list;
		}

		$class = $type[0] === '\\' ? substr( $type, 1 ) : $namespace . '\\' . $type;

		if ( is_array( $value ) || ! class_exists( $class ) ) {
			throw new JsonMapper_Exception( $field . ' expects ' . $class . ', got ' . gettype( $value ) . '.' );
		}

		// A scalar such as "" where an object belongs becomes an empty instance, as with JsonMapper.
		return is_object( $value ) ? $this->map( $value, new $class() ) : new $class();
	}

	private function find_property( ReflectionClass $class, string $name ): ?ReflectionProperty {
		for ( $current = $class; $current !== false; $current = $current->getParentClass() ) {
			if ( $current->hasProperty( $name ) ) {
				return $current->getProperty( $name );
			}
		}

		return null;
	}

	/** @return array{0: ?string, 1: bool} */
	private function type_of( ReflectionProperty $property ): array {
		if ( preg_match( '/@var[ \t]+(\S+)/', (string) $property->getDocComment(), $match ) ) {
			$parts = array_filter( explode( '|', ltrim( $match[1], '?' ) ), static fn( string $part ): bool => strcasecmp( $part, 'null' ) !== 0 );

			return [ implode( '|', $parts ), $match[1][0] === '?' || stripos( '|' . $match[1] . '|', '|null|' ) !== false ];
		}

		$type = $property->getType();

		if ( ! $type instanceof ReflectionNamedType ) {
			return [ null, $type === null || $type->allowsNull() ];
		}

		return [ $type->isBuiltin() ? $type->getName() : '\\' . $type->getName(), $type->allowsNull() ];
	}
}
