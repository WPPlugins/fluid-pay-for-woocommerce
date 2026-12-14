<?php declare(strict_types=1);

namespace FpPmGwWc\Settings;

defined( 'ABSPATH' ) || exit;

use FpPmGwWc\Constants;
use PaymentGateway\Types\Support\Request as SupportRequest;

class Support
{
    private const MAX_UPLOAD_FILES = 5;
    private const MAX_UPLOAD_FILE_SIZE = 25 * 1024 * 1024; // 25 MB

    // Screenshot/screen-recording formats only, per the upload field's own label.
    private const ALLOWED_UPLOAD_MIMES = [
        'jpg|jpeg|jpe' => 'image/jpeg',
        'png'          => 'image/png',
        'gif'          => 'image/gif',
        'webp'         => 'image/webp',
        'mp4|m4v'      => 'video/mp4',
        'mov|qt'       => 'video/quicktime',
        'webm'         => 'video/webm',
    ];

    private $c;

    private string $temp_dir = '';

    public function __construct( $c )
    {
        $this->c = $c;
        add_action( 'rest_api_init', [ $this, 'register_routes' ] );
    }

    public function register_routes(): void
    {
        register_rest_route( Constants::REST_NAMESPACE, '/support', [
            'methods'             => \WP_REST_Server::CREATABLE,
            'callback'            => [ $this, 'handle_support_request' ],
            'permission_callback' => [ $this, 'check_admin_permission' ],
        ]);
    }

    public function check_admin_permission(): bool
    {
        return current_user_can( Constants::ADMIN_CAPABILITY );
    }

    public function handle_support_request( \WP_REST_Request $request ): \WP_REST_Response
    {
        $description = sanitize_textarea_field( (string) $request->get_param( 'description' ) );

        if ( $description === '' ) {
            return $this->error_response( __( 'Please describe the issue.', 'fluid-pay-for-woocommerce' ), 400 );
        }

        $data = [
            'title'       => Constants::PLUGIN_TITLE . ' WooCommerce plugin bug report',
            'description' => $description,
        ];

        if ( filter_var( $request->get_param( 'allow_additional_info' ), FILTER_VALIDATE_BOOLEAN ) ) {
            $data['environment'] = wp_json_encode( $this->collect_environment_info() );
        }

        $files = [];

        if ( filter_var( $request->get_param( 'allow_critical_logs' ), FILTER_VALIDATE_BOOLEAN ) ) {
            $log_file = $this->find_plugin_log_file();

            if ( $log_file !== '' ) {
                $files[] = $log_file;
            }
        }

        $uploads = $this->normalize_uploaded_files( $request->get_file_params()['files'] ?? [] );

        if ( count( $uploads ) > self::MAX_UPLOAD_FILES ) {
            return $this->error_response(
                sprintf(
                    /* translators: %d: maximum number of attachments */
                    __( 'You can attach at most %d files.', 'fluid-pay-for-woocommerce' ),
                    self::MAX_UPLOAD_FILES
                ),
                400
            );
        }

        foreach ( $uploads as $index => $uploaded_file ) {
            $stored = $this->store_uploaded_file_to_temp( $uploaded_file, $index + 1 );

            if ( is_wp_error( $stored ) ) {
                $this->remove_temp_dir();
                return $this->error_response( $stored->get_error_message(), 400 );
            }

            if ( $stored !== null ) {
                $files[] = $stored;
            }
        }

        $support_request        = new SupportRequest();
        $support_request->data  = $data;
        $support_request->files = $files;

        try {
            $this->c->get_active_gateway()->support->support_woocommerce( $support_request );

            return new \WP_REST_Response( [ 'success' => true ], 200 );
        } catch ( \Exception $e ) {
            if ( isset( $this->c->logger ) ) {
                $this->c->logger->error( Constants::PLUGIN_TITLE . ' support report submission failed: ' . $e->getMessage() );
            }

            return $this->error_response( __( 'Failed to send the report. Please try again later.', 'fluid-pay-for-woocommerce' ), 500 );
        } finally {
            $this->remove_temp_dir();
        }
    }

    private function error_response( string $message, int $status ): \WP_REST_Response {
        return new \WP_REST_Response( [ 'success' => false, 'message' => $message ], $status );
    }

    private function normalize_uploaded_files( array $files_param ): array
    {
        if ( ! isset( $files_param['name'] ) ) {
            return [];
        }

        if ( ! is_array( $files_param['name'] ) ) {
            $files_param = array_map( static fn( $value ) => [ $value ], $files_param );
        }

        $normalized = [];

        foreach ( $files_param['name'] as $i => $name ) {
            $normalized[] = [
                'name'     => sanitize_text_field( (string) $name ),
                'tmp_name' => (string) ( $files_param['tmp_name'][ $i ] ?? '' ),
                'error'    => (int) ( $files_param['error'][ $i ] ?? UPLOAD_ERR_NO_FILE ),
                'size'     => (int) ( $files_param['size'][ $i ] ?? 0 ),
            ];
        }

        return $normalized;
    }

    /** @return string|\WP_Error|null */
    private function store_uploaded_file_to_temp( array $file, int $position )
    {
        $error = $file['error'] ?? UPLOAD_ERR_NO_FILE;

        if ( $error === UPLOAD_ERR_NO_FILE ) {
            return null;
        }

        if ( $error !== UPLOAD_ERR_OK ) {
            return new \WP_Error(
                'fppmgwwc_upload_error',
                sprintf(
                    /* translators: %s: uploaded file name */
                    __( 'Failed to upload %s.', 'fluid-pay-for-woocommerce' ),
                    $file['name'] ?? __( 'file', 'fluid-pay-for-woocommerce' )
                )
            );
        }

        if ( ! is_uploaded_file( $file['tmp_name'] ) ) {
            return new \WP_Error( 'fppmgwwc_upload_error', __( 'Invalid file upload.', 'fluid-pay-for-woocommerce' ) );
        }

        if ( (int) $file['size'] > self::MAX_UPLOAD_FILE_SIZE ) {
            return new \WP_Error(
                'fppmgwwc_upload_too_large',
                sprintf(
                    /* translators: %s: uploaded file name */
                    __( '%s is larger than the 25 MB limit.', 'fluid-pay-for-woocommerce' ),
                    $file['name']
                )
            );
        }

        $filetype = wp_check_filetype_and_ext( $file['tmp_name'], $file['name'], self::ALLOWED_UPLOAD_MIMES );

        if ( empty( $filetype['ext'] ) || empty( $filetype['type'] ) ) {
            return new \WP_Error(
                'fppmgwwc_upload_invalid_type',
                sprintf(
                    /* translators: %s: uploaded file name */
                    __( '%s is not a supported screenshot/recording format.', 'fluid-pay-for-woocommerce' ),
                    $file['name']
                )
            );
        }

        $temp_dir  = $this->temp_dir();
        $name      = sanitize_file_name( pathinfo( (string) $file['name'], PATHINFO_FILENAME ) ) ?: 'attachment';
        $temp_path = "{$temp_dir}/{$position}-{$name}.{$filetype['ext']}";

        if ( $temp_dir === '' || ! self::filesystem()->copy( $file['tmp_name'], $temp_path, true ) ) {
            return new \WP_Error(
                'fppmgwwc_upload_error',
                sprintf(
                    /* translators: %s: uploaded file name */
                    __( 'Failed to process %s.', 'fluid-pay-for-woocommerce' ),
                    $file['name']
                )
            );
        }

        return $temp_path;
    }

    private function temp_dir(): string
    {
        if ( $this->temp_dir !== '' ) {
            return $this->temp_dir;
        }

        $fs  = self::filesystem();
        $dir = trailingslashit( get_temp_dir() ) . Constants::PLUGIN_ID . '-support-' . wp_generate_password( 32, false );

        if ( ! $fs || ! $fs->mkdir( $dir, FS_CHMOD_DIR ) ) {
            return '';
        }

        $fs->put_contents( "{$dir}/index.html", '', FS_CHMOD_FILE );
        $fs->put_contents( "{$dir}/.htaccess", 'deny from all', FS_CHMOD_FILE );

        return $this->temp_dir = $dir;
    }

    private function remove_temp_dir(): void
    {
        if ( $this->temp_dir !== '' ) {
            self::filesystem()?->delete( $this->temp_dir, true );
            $this->temp_dir = '';
        }
    }

    private static function filesystem(): ?\WP_Filesystem_Base
    {
        global $wp_filesystem;

        if ( ! $wp_filesystem ) {
            require_once ABSPATH . 'wp-admin/includes/file.php';
            WP_Filesystem();
        }

        return $wp_filesystem ?: null;
    }

    private function collect_environment_info(): array
    {
        global $wp_version;

        return [
            'wp_version'     => $wp_version,
            'wc_version'     => defined( 'WC_VERSION' ) ? WC_VERSION : '',
            'php_version'    => PHP_VERSION,
            'plugin_version' => Constants::PLUGIN_VERSION,
            'active_theme'   => wp_get_theme()->get( 'Name' ),
            'active_plugins' => array_values( (array) get_option( 'active_plugins', [] ) ),
        ];
    }

    // Today's log file for this plugin's own source, in the same format WC_Logger's file handler
    // writes it in - matches what the "Debug mode" toggle (Settings::get_general_settings()) feeds.
    private function find_plugin_log_file(): string
    {
        if ( ! class_exists( 'WC_Log_Handler_File' ) ) {
            return '';
        }

        $log_file = \WC_Log_Handler_File::get_log_file_path( Constants::PLUGIN_ID );

        return ( $log_file && file_exists( $log_file ) ) ? $log_file : '';
    }
}
