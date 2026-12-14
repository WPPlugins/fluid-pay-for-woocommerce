<?php declare( strict_types=1 );

namespace FpPmGwWc\Gateway;

defined( 'ABSPATH' ) || exit;

use PaymentGateway\Types\Transaction\Request;

// Adds the device-fingerprint field the transaction JSON needs. The SDK request type has no
// property for it, and its serializer only emits declared properties, so a value set dynamically
// on Request never leaves the server.
class TransactionRequest extends Request {
    /** @var array<string, mixed> */
    public array $device_fingerprint_payload;
}
