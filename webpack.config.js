const defaultConfig = require( '@wordpress/scripts/config/webpack.config' );
const WooCommerceDependencyExtractionWebpackPlugin = require( '@woocommerce/dependency-extraction-webpack-plugin' );
const path = require( 'path' );

const plugins = defaultConfig.plugins.filter(
    ( plugin ) => plugin.constructor.name !== 'DependencyExtractionWebpackPlugin'
);

module.exports = {
    ...defaultConfig,
    entry: {
        'admin': path.resolve( process.cwd(), 'src', 'admin.js' ),
        'checkout_blocks': path.resolve( process.cwd(), 'src', 'checkout_blocks.js' ),
        'classic_payment': path.resolve( process.cwd(), 'src', 'classic_payment.js' ),
    },

    plugins: [
        ...plugins,
        new WooCommerceDependencyExtractionWebpackPlugin(),
    ],
};