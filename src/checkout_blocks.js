import { registerPaymentMethod } from '@woocommerce/blocks-registry';
import { extensionCartUpdate } from '@woocommerce/blocks-checkout';
import { getSetting } from '@woocommerce/settings';
import { checkoutStore } from '@woocommerce/block-data';
import { decodeEntities } from '@wordpress/html-entities';
import { useState, useEffect, useCallback, useRef } from '@wordpress/element';
import { dispatch, select, subscribe } from '@wordpress/data';

import {AMOUNT_CALCULATION_ERROR_MESSAGE, PAYMENT_TOKEN_ID, PLUGIN_ID, PLUGIN_TITLE, CARD_GATEWAY_ID, ACH_GATEWAY_ID, CC_BIN_FIELD} from './constants';

const cardSettings = getSetting( CARD_GATEWAY_ID + '_data', {} );
const achSettings  = getSetting( ACH_GATEWAY_ID + '_data', {} );

const STORE_API_NAMESPACE = PLUGIN_ID;

// onPaymentSetup replaced onPaymentProcessing. One subscription: both names can point at the
// same emitter, and a second one would submit the tokenizer twice.
const paymentSetupEvent = ( eventRegistration ) =>
    eventRegistration?.onPaymentSetup || eventRegistration?.onPaymentProcessing;

// Store API payment_data values are strings. A missing payload still lets checkout finish.
const withFingerprint = async ( data ) => {
    const field = window.fppmgwwcFingerprintData?.device_fingerprint_field || PLUGIN_ID + '_device_fingerprint';

    if ( typeof window.fppmgwwcCollectDeviceFingerprint !== 'function' ) {
        return data;
    }

    try {
        const payload = await window.fppmgwwcCollectDeviceFingerprint();
        if ( payload ) {
            data[ field ] = JSON.stringify( payload );
        } else {
            delete data[ field ];
        }
    } catch ( _err ) {
        delete data[ field ];
    }

    return data;
};

let globalCardData = {
    [PAYMENT_TOKEN_ID]: '',
    [CC_BIN_FIELD]: '',
};
let globalAchData  = {
    [PAYMENT_TOKEN_ID]: '',
};

// Keeps "Place order" disabled until the recalculated fee is applied.
const triggerFeeCalculation = ( { cc_bin = '', payment_method } ) => {
    return dispatch( checkoutStore ).disableCheckoutFor( () =>
        extensionCartUpdate( {
            namespace: STORE_API_NAMESPACE,
            data: { cc_bin, payment_method },
        } )
    );
};

const OWN_GATEWAY_IDS = [ CARD_GATEWAY_ID, ACH_GATEWAY_ID ];
// Fee IDs set server-side by AmountCalculation::own_fees().
const OWN_FEE_KEYS = [ '_surcharge', '_service_fee', '_cash_discount' ].map( ( suffix ) => PLUGIN_ID + suffix );

// Our payment method components (re)calculate the fee when they mount, but nothing unmounting does -
// so once another gateway (e.g. PayPal) is active while our fee is still on the cart, clear it.
// Checked on every store change rather than only on the switch itself, so a fee update still in
// flight when the shopper switched is cleared too once it lands; once per switch, so it can't loop.
let feeClearRequested = false;

subscribe( () => {
    const activeMethod = select( 'wc/store/payment' )?.getActivePaymentMethod?.();

    if ( ! activeMethod || OWN_GATEWAY_IDS.includes( activeMethod ) ) {
        feeClearRequested = false;
        return;
    }

    if ( feeClearRequested ) return;

    const fees = select( 'wc/store/cart' )?.getCartData?.()?.fees || [];

    if ( ! fees.some( ( fee ) => OWN_FEE_KEYS.includes( fee.key ) ) ) return;

    feeClearRequested = true;
    triggerFeeCalculation( { payment_method: '' } ).catch( ( err ) => {
        console.warn( 'Fee reset error:', err );
    } );
} );

// Populated via Plugin::add_bin_to_saved_payment_method_item(), no extra request needed.
const findSavedCardBin = ( tokenId ) => {
    const customerPaymentMethods = getSetting( 'customerPaymentMethods', {} ) || {};

    for ( const group of Object.values( customerPaymentMethods ) ) {
        const match = ( group || [] ).find( ( item ) => String( item.tokenId ) === String( tokenId ) );

        if ( match && match.method && match.method.bin ) {
            return match.method.bin;
        }
    }

    return '';
};

const useGatewaySettings = ( gatewaySettings ) => {
    const publicKey = gatewaySettings.public_key || '';
    const tokenizerUrl = gatewaySettings.tokenizer_url;
    const settingsError = publicKey ? '' : 'Failed to load payment settings.';

    return { loading: false, publicKey, tokenizerUrl, settingsError };
};

const CardContent = ( props ) => {
    const { eventRegistration, emitResponse } = props;
    const onPaymentSetup = paymentSetupEvent( eventRegistration );

    const { loading, publicKey, tokenizerUrl, settingsError } = useGatewaySettings( cardSettings );
    const [ errorMessage, setErrorMessage ] = useState( settingsError );
    const [ calcErrorMessage, setCalcErrorMessage ] = useState( '' );

    const containerRef = useRef( null );
    const tokenizerRef = useRef( null );
    const processingResolveRef = useRef( null );
    const isInitialized = useRef( false );
    const feeTriggered = useRef( false );

    useEffect( () => {
        globalCardData[CC_BIN_FIELD] = '';

        return () => {
            globalCardData[CC_BIN_FIELD] = '';
        };
    }, [] );

    useEffect( () => {
        if ( loading || ! publicKey || ! containerRef.current || isInitialized.current ) return;

        if ( typeof window.Tokenizer === 'undefined' ) {
            setErrorMessage( `${PLUGIN_TITLE} Tokenizer library not loaded.` );
            return;
        }

        isInitialized.current = true;

        if ( ! feeTriggered.current ) {
            feeTriggered.current = true;
            triggerFeeCalculation( { cc_bin: globalCardData[CC_BIN_FIELD], payment_method: 'card' } )
                .then( () => setCalcErrorMessage( '' ) )
                .catch( ( err ) => {
                    console.warn( 'Calc error:', err );
                    setCalcErrorMessage( AMOUNT_CALCULATION_ERROR_MESSAGE );
                } );
        }

        try {
            tokenizerRef.current = new window.Tokenizer( {
                url: tokenizerUrl,
                apikey: publicKey,
                container: containerRef.current,
                settings: {
                    payment: {
                        types: ['card'],
                        card: { requireCVV: true, strict_mode: false, mask_number: false, responsive: true },
                        calculateFees: false
                    }
                },
                validCard: ( card ) => {
                    if ( card && card.bin ) {
                        const cc_bin = card.bin.bin;

                        if ( cc_bin && cc_bin !== globalCardData[CC_BIN_FIELD] ) {
                            globalCardData[CC_BIN_FIELD] = cc_bin;

                            triggerFeeCalculation( { cc_bin, payment_method: 'card' } )
                                .then( () => {
                                    setCalcErrorMessage( '' );
                                } )
                                .catch( ( err ) => {
                                    console.warn( 'Calc error:', err );
                                    setCalcErrorMessage( AMOUNT_CALCULATION_ERROR_MESSAGE );
                                } );
                        }
                    }
                },
                submission: ( resp ) => {
                    if ( resp.status === 'success' && resp.token ) {
                        globalCardData[PAYMENT_TOKEN_ID] = resp.token;
                        if ( processingResolveRef.current ) {
                            const resolve = processingResolveRef.current;
                            processingResolveRef.current = null;
                            withFingerprint( globalCardData ).then( ( paymentMethodData ) => {
                                resolve( {
                                    type: emitResponse.responseTypes.SUCCESS,
                                    meta: { paymentMethodData },
                                } );
                            } );
                        }
                    } else {
                        const errorMsg = resp.msg || 'Card tokenization failed.';
                        setErrorMessage( errorMsg );
                        if ( processingResolveRef.current ) {
                            processingResolveRef.current( { type: emitResponse.responseTypes.ERROR, message: errorMsg } );
                            processingResolveRef.current = null;
                        }
                    }
                }
            } );
        } catch ( e ) {
            isInitialized.current = false;
        }
    }, [ loading, publicKey, tokenizerUrl, emitResponse ] );

    const handlePaymentProcessing = useCallback( () => {
        setErrorMessage( '' );
        return new Promise( ( resolve ) => {
            if ( tokenizerRef.current ) {
                processingResolveRef.current = resolve;
                tokenizerRef.current.submit();
            } else {
                resolve( { type: emitResponse.responseTypes.ERROR, message: 'Payment gateway connection error.' } );
            }
        } );
    }, [ emitResponse ] );

    useEffect( () => {
        if ( typeof onPaymentSetup !== 'function' ) {
            return undefined;
        }
        const unsubscribe = onPaymentSetup( handlePaymentProcessing );
        return () => unsubscribe();
    }, [ onPaymentSetup, handlePaymentProcessing ] );

    return (
        <div style={{ marginTop: '4px', marginBottom: cardSettings.save_payment_method_enabled ? '10px' : '4px', width: '100%' }}>
            { cardSettings.description && (
                <p style={{ marginBottom: '10px' }}>{ decodeEntities( cardSettings.description ) }</p>
            ) }
            { loading && <div>Loading secure card fields...</div> }
            <div ref={ containerRef } style={{ width: '100%' }}></div>

            { calcErrorMessage && (
                <div style={{ marginTop: '10px', width: '100%', display: 'flex', flexDirection: 'column', alignItems: 'center', textAlign: 'center' }}>
                    <p style={{ color: '#cc0000', marginBottom: '8px', fontSize: '14px' }}>{ calcErrorMessage }</p>
                    <button
                        type="button"
                        className="button"
                        onClick={ () => {
                            setCalcErrorMessage( '' );
                            triggerFeeCalculation( { cc_bin: globalCardData[CC_BIN_FIELD], payment_method: 'card' } )
                                .catch( () => setCalcErrorMessage( AMOUNT_CALCULATION_ERROR_MESSAGE ) );
                        } }
                    >
                        Try Again
                    </button>
                </div>
            ) }

            { errorMessage && <p style={{ color: '#cc0000', marginTop: '12px' }}>{ errorMessage }</p> }
        </div>
    );
};

// Rendered instead of CardContent for a saved card, whose tokenizer-init fee trigger never
// mounts here - so trigger it with the saved card's BIN instead (WC Blocks passes it as `props.token`).
const useSavedMethodFingerprint = ( eventRegistration, emitResponse ) => {
    const onPaymentSetup = paymentSetupEvent( eventRegistration );

    useEffect( () => {
        if ( typeof onPaymentSetup !== 'function' || ! emitResponse?.responseTypes ) {
            return undefined;
        }

        const unsubscribe = onPaymentSetup( () => withFingerprint( { ...select( 'wc/store/payment' ).getPaymentMethodData() } ).then( ( paymentMethodData ) => ( {
            type: emitResponse.responseTypes.SUCCESS,
            meta: { paymentMethodData },
        } ) ) );

        return () => unsubscribe();
    }, [ onPaymentSetup, emitResponse ] );
};

const SavedCardContent = ( props ) => {
    const { eventRegistration, emitResponse } = props;

    useSavedMethodFingerprint( eventRegistration, emitResponse );

    useEffect( () => {
        const bin = findSavedCardBin( props.token );
        globalCardData[CC_BIN_FIELD] = bin;
        triggerFeeCalculation( { cc_bin: bin, payment_method: 'card' } ).catch( ( err ) => {
            console.warn( 'Calc error:', err );
        } );
    }, [ props.token ] );

    return null;
};

const SavedAchContent = ( props ) => {
    const { eventRegistration, emitResponse } = props;

    useSavedMethodFingerprint( eventRegistration, emitResponse );

    useEffect( () => {
        triggerFeeCalculation( { payment_method: 'ach' } ).catch( ( err ) => {
            console.warn( 'Calc error:', err );
        } );
    }, [] );

    return null;
};

const AchContent = ( props ) => {
    const { eventRegistration, emitResponse } = props;
    const onPaymentSetup = paymentSetupEvent( eventRegistration );

    const { loading, publicKey, tokenizerUrl, settingsError } = useGatewaySettings( achSettings );
    const [ errorMessage, setErrorMessage ] = useState( settingsError );
    const [ calcErrorMessage, setCalcErrorMessage ] = useState( '' );

    const containerRef = useRef( null );
    const tokenizerRef = useRef( null );
    const processingResolveRef = useRef( null );
    const isInitialized = useRef( false );
    const feeTriggered = useRef( false );

    useEffect( () => {
        if ( loading || ! publicKey || ! containerRef.current || isInitialized.current ) return;

        if ( typeof window.Tokenizer === 'undefined' ) {
            setErrorMessage( `${PLUGIN_TITLE} Tokenizer library not loaded.` );
            return;
        }

        isInitialized.current = true;

        if ( ! feeTriggered.current ) {
            feeTriggered.current = true;
            globalCardData[CC_BIN_FIELD] = '';
            triggerFeeCalculation( { payment_method: 'ach' } )
                .then( () => setCalcErrorMessage( '' ) )
                .catch( ( err ) => {
                    console.warn( 'Calc error:', err );
                    setCalcErrorMessage( AMOUNT_CALCULATION_ERROR_MESSAGE );
                } );
        }

        try {
            tokenizerRef.current = new window.Tokenizer( {
                url: tokenizerUrl,
                apikey: publicKey,
                container: containerRef.current,
                settings: {
                    payment: {
                        types: ['ach'],
                        ach: { responsive: true }
                    }
                },
                submission: ( resp ) => {
                    if ( resp.status === 'success' && resp.token ) {
                        globalAchData[PAYMENT_TOKEN_ID] = resp.token;
                        if ( processingResolveRef.current ) {
                            const resolve = processingResolveRef.current;
                            processingResolveRef.current = null;
                            withFingerprint( globalAchData ).then( ( paymentMethodData ) => {
                                resolve( {
                                    type: emitResponse.responseTypes.SUCCESS,
                                    meta: { paymentMethodData },
                                } );
                            } );
                        }
                    } else {
                        const errorMsg = resp.msg || 'ACH tokenization failed.';
                        setErrorMessage( errorMsg );
                        if ( processingResolveRef.current ) {
                            processingResolveRef.current( { type: emitResponse.responseTypes.ERROR, message: errorMsg } );
                            processingResolveRef.current = null;
                        }
                    }
                }
            } );
        } catch ( e ) {
            isInitialized.current = false;
        }
    }, [ loading, publicKey, tokenizerUrl, emitResponse ] );

    const handlePaymentProcessing = useCallback( () => {
        setErrorMessage( '' );
        return new Promise( ( resolve ) => {
            if ( tokenizerRef.current ) {
                processingResolveRef.current = resolve;
                tokenizerRef.current.submit();
            } else {
                resolve( { type: emitResponse.responseTypes.ERROR, message: 'Payment gateway connection error.' } );
            }
        } );
    }, [ emitResponse ] );

    useEffect( () => {
        if ( typeof onPaymentSetup !== 'function' ) {
            return undefined;
        }
        const unsubscribe = onPaymentSetup( handlePaymentProcessing );
        return () => unsubscribe();
    }, [ onPaymentSetup, handlePaymentProcessing ] );

    return (
        <div style={{ marginTop: '4px', marginBottom: achSettings.save_payment_method_enabled ? '10px' : '4px', width: '100%' }}>
            { achSettings.description && (
                <p style={{ marginBottom: '10px' }}>{ decodeEntities( achSettings.description ) }</p>
            ) }
            { loading && <div>Loading secure bank fields...</div> }
            <div
                ref={ containerRef }
                style={{
                    width: '100%',
                    display: 'block',
                    minHeight: 'auto',
                    padding: 0,
                    margin: 0
                }}
            ></div>

            { calcErrorMessage && (
                <div style={{ marginTop: '10px', width: '100%' }}>
                    <p style={{ color: '#cc0000', marginBottom: '8px', fontSize: '14px' }}>{ calcErrorMessage }</p>
                    <button
                        type="button"
                        className="button"
                        onClick={ () => {
                            setCalcErrorMessage( '' );
                            triggerFeeCalculation( { payment_method: 'ach' } )
                                .catch( () => setCalcErrorMessage( AMOUNT_CALCULATION_ERROR_MESSAGE ) );
                        } }
                    >
                        Try Again
                    </button>
                </div>
            ) }

            { errorMessage && <p style={{ color: '#cc0000', marginTop: '12px' }}>{ errorMessage }</p> }
        </div>
    );
};

registerPaymentMethod( {
    name: CARD_GATEWAY_ID,
    label: cardSettings.title,
    content: <CardContent />,
    edit: <CardContent />,
    savedTokenComponent: <SavedCardContent />,
    canMakePayment: () => true,
    ariaLabel: 'Accept payments on your WooCommerce store securely.',
    paymentData: () => globalCardData,
    supports: { features: cardSettings.supports, showSavedCards: true, showSaveOption: !!cardSettings.save_payment_method_enabled },
} );

registerPaymentMethod( {
    name: ACH_GATEWAY_ID,
    label: achSettings.title,
    content: <AchContent />,
    edit: <AchContent />,
    savedTokenComponent: <SavedAchContent />,
    canMakePayment: () => true,
    ariaLabel: 'Accept payments on your WooCommerce store securely.',
    paymentData: () => globalAchData,
    supports: { features: achSettings.supports, showSavedCards: true, showSaveOption: !!achSettings.save_payment_method_enabled },
} );