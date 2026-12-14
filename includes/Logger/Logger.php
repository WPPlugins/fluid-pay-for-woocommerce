<?php declare(strict_types = 1);

namespace FpPmGwWc\Logger;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;

class Logger {

    private bool $debug = false;

    public function set_debug( bool $debug ): void {
        $this->debug = $debug;
    }

    public function info( string $msg, array $context = [] ): void {
        if ( $this->debug ) {
            $this->write( 'info', $msg, $context );
        }
    }

    public function error( string $msg, array $context = [] ): void {
        $this->write( 'error', $msg, $context );
    }

    private function write( string $level, string $message, array $context = [] ): void {
        if ( ! function_exists( 'wc_get_logger' ) ) {
            return;
        }

        wc_get_logger()->log(
            $level,
            $message,
            array_merge( [ 'source' => Constants::PLUGIN_ID ], $context )
        );
    }
}
