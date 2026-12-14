( function () {
    var REVEAL_ANIMATION_MS = 350;
    var feeRequestId = 0;

    function initTokenizer( config, onBin ) {
        var container = document.getElementById( config.containerId );

        if ( ! container || typeof window.Tokenizer === 'undefined' || ! config.publicKey ) {
            return null;
        }

        var settings = config.transactionType === 'ach'
            ? { payment: { types: [ 'ach' ], ach: { responsive: true } } }
            : { payment: { types: [ 'card' ], card: { requireCVV: true, strict_mode: false, mask_number: false, responsive: true }, calculateFees: false } };

        var options = {
            url: config.tokenizerUrl,
            apikey: config.publicKey,
            container: container,
            settings: settings,
            submission: function ( resp ) {
                var hiddenInput = document.getElementById( config.hiddenInputId );
                var success = resp.status === 'success' && !! resp.token;

                if ( success && hiddenInput ) {
                    hiddenInput.value = resp.token;
                }

                document.dispatchEvent( new CustomEvent( 'fppmgwwc-tokenizer-done-' + config.gatewayId, {
                    detail: { success: success, message: resp.msg || 'Tokenization failed.' },
                } ) );
            },
        };

        if ( config.transactionType === 'card' && typeof onBin === 'function' ) {
            options.validCard = function ( card ) {
                var bin = card && card.bin && card.bin.bin ? String( card.bin.bin ) : '';

                if ( bin ) {
                    onBin( bin );
                }
            };
        }

        return new window.Tokenizer( options );
    }

    function isThisGatewaySelected( gatewayId ) {
        var radio = document.querySelector( 'input[name="payment_method"][value="' + gatewayId + '"]' );
        return ! radio || radio.checked;
    }

    function isNewMethodSelected( gatewayId ) {
        var radios = document.querySelectorAll( 'input[name="wc-' + gatewayId + '-payment-token"]' );

        if ( ! radios.length ) {
            return true;
        }

        for ( var i = 0; i < radios.length; i++ ) {
            if ( radios[ i ].checked ) {
                return radios[ i ].value === 'new';
            }
        }

        return true;
    }

    function getSelectedTokenId( gatewayId ) {
        var radios = document.querySelectorAll( 'input[name="wc-' + gatewayId + '-payment-token"]' );

        for ( var i = 0; i < radios.length; i++ ) {
            if ( radios[ i ].checked && radios[ i ].value !== 'new' ) {
                return String( radios[ i ].value );
            }
        }

        return '';
    }

    function ensureTokenRadioSelected( gatewayId ) {
        var radios = document.querySelectorAll( 'input[name="wc-' + gatewayId + '-payment-token"]' );

        if ( ! radios.length ) {
            return;
        }

        for ( var i = 0; i < radios.length; i++ ) {
            if ( radios[ i ].checked ) {
                return;
            }
        }

        radios[ 0 ].checked = true;
    }

    function setBinInput( config, bin ) {
        var input = document.getElementById( config.binInputId );

        if ( input ) {
            input.value = bin || '';
        }
    }

    function getOrderTotalsTable() {
        var form = document.querySelector( 'form#order_review' );

        return form ? form.querySelector( 'table.shop_table' ) : null;
    }

    function clearFeeRows( table ) {
        if ( ! table ) {
            return;
        }

        table.querySelectorAll( 'tr.fppmgwwc-order-pay-fee' ).forEach( function ( row ) {
            row.remove();
        } );
    }

    function updateOrderPayTotals( fees, totalHtml ) {
        var table = getOrderTotalsTable();

        if ( ! table ) {
            return;
        }

        var tfoot = table.querySelector( 'tfoot' );

        if ( ! tfoot ) {
            return;
        }

        clearFeeRows( table );

        var rows = tfoot.querySelectorAll( 'tr' );
        var totalRow = rows.length ? rows[ rows.length - 1 ] : null;

        ( fees || [] ).forEach( function ( fee ) {
            var tr = document.createElement( 'tr' );
            tr.className = 'fppmgwwc-order-pay-fee';
            var th = document.createElement( 'th' );
            th.scope = 'row';
            th.colSpan = 2;
            th.textContent = fee.label;

            var td = document.createElement( 'td' );
            td.className = 'product-total';
            td.innerHTML = fee.amount_html;

            tr.appendChild( th );
            tr.appendChild( td );

            if ( totalRow ) {
                tfoot.insertBefore( tr, totalRow );
            } else {
                tfoot.appendChild( tr );
            }
        } );

        if ( totalRow && totalHtml ) {
            var totalCell = totalRow.querySelector( '.product-total, td:last-child' );
            if ( totalCell ) {
                totalCell.innerHTML = totalHtml;
            }
        }
    }

    function previewFees( config, ccBin ) {
        if ( ! config.enableFees || ! config.restUrl || ! config.orderId ) {
            return;
        }

        if ( ! isThisGatewaySelected( config.gatewayId ) ) {
            return;
        }

        var requestId = ++feeRequestId;
        var body = {
            order_id: config.orderId,
            key: new URLSearchParams( window.location.search ).get( 'key' ) || '',
            cc_bin: ccBin || '',
            payment_method: config.transactionType,
        };

        fetch( config.restUrl, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-WP-Nonce': config.restNonce || '',
            },
            body: JSON.stringify( body ),
        } )
            .then( function ( res ) {
                return res.json().then( function ( data ) {
                    return { ok: res.ok, data: data };
                } );
            } )
            .then( function ( result ) {
                if ( requestId !== feeRequestId ) {
                    return;
                }

                if ( ! result.ok || ! result.data || ! result.data.success ) {
                    console.warn( 'Fee preview error:', result.data && result.data.message ? result.data.message : config.feeError );
                    return;
                }

                updateOrderPayTotals( result.data.fees || [], result.data.total_html || '' );
            } )
            .catch( function ( err ) {
                console.warn( 'Fee preview error:', err );
            } );
    }

    function syncFeesForSelection( config ) {
        if ( ! config.enableFees ) {
            return;
        }

        if ( ! isThisGatewaySelected( config.gatewayId ) ) {
            clearFeeRows( getOrderTotalsTable() );
            return;
        }

        if ( config.transactionType === 'ach' ) {
            setBinInput( config, '' );
            previewFees( config, '' );
            return;
        }

        if ( ! isNewMethodSelected( config.gatewayId ) ) {
            var tokenId = getSelectedTokenId( config.gatewayId );
            var bin = ( config.tokenBins && config.tokenBins[ tokenId ] ) || '';
            setBinInput( config, bin );
            previewFees( config, bin );
            return;
        }

        var binInput = document.getElementById( config.binInputId );
        var currentBin = binInput ? binInput.value : '';

        if ( currentBin ) {
            previewFees( config, currentBin );
        }
    }

    function setupGateway( config ) {
        var form = document.querySelector( 'form#order_review' )
            || document.querySelector( 'form#add_payment_method' )
            || document.querySelector( 'form.woocommerce-checkout' );

        if ( ! form ) {
            return;
        }

        ensureTokenRadioSelected( config.gatewayId );

        var tokenizerInstance = null;
        var initScheduled = false;

        function onBin( bin ) {
            setBinInput( config, bin );
            previewFees( config, bin );
        }

        function updateVisibility() {
            var container = document.getElementById( config.containerId );

            if ( container ) {
                container.style.display = isNewMethodSelected( config.gatewayId ) ? '' : 'none';
            }
        }

        function scheduleInit() {
            updateVisibility();
            syncFeesForSelection( config );

            if ( tokenizerInstance || initScheduled || ! isThisGatewaySelected( config.gatewayId ) || ! isNewMethodSelected( config.gatewayId ) ) {
                return;
            }

            initScheduled = true;

            setTimeout( function () {
                initScheduled = false;

                if ( ! tokenizerInstance && isThisGatewaySelected( config.gatewayId ) && isNewMethodSelected( config.gatewayId ) ) {
                    tokenizerInstance = initTokenizer( config, onBin );
                }
            }, REVEAL_ANIMATION_MS );
        }

        scheduleInit();

        document.querySelectorAll( 'input[name="payment_method"]' ).forEach( function ( radio ) {
            radio.addEventListener( 'change', scheduleInit );
        } );

        document.querySelectorAll( 'input[name="wc-' + config.gatewayId + '-payment-token"]' ).forEach( function ( radio ) {
            radio.addEventListener( 'change', scheduleInit );
        } );

        var submitting = false;
        var placeOrderButtonSelector = '#place_order, button[name="woocommerce_pay"], button[name="woocommerce_add_payment_method"], button[type="submit"]';

        function resumeSubmit() {
            form.dataset.fpFingerprintReady = '1';

            var placeOrderButton = form.querySelector( placeOrderButtonSelector );

            if ( form.requestSubmit ) {
                if ( placeOrderButton ) {
                    form.requestSubmit( placeOrderButton );
                } else {
                    form.requestSubmit();
                }
            } else {
                form.submit();
            }
        }

        function submitFormWithFingerprint() {
            if ( submitting ) {
                return;
            }

            submitting = true;

            var collect = typeof window.fppmgwwcCollectDeviceFingerprint === 'function'
                ? window.fppmgwwcCollectDeviceFingerprint
                : function () { return Promise.resolve( null ); };

            Promise.resolve( collect() ).then( function ( payload ) {
                if ( typeof window.fppmgwwcWriteDeviceFingerprint === 'function' ) {
                    window.fppmgwwcWriteDeviceFingerprint( form, payload );
                }

                resumeSubmit();
            } ).catch( function () {
                resumeSubmit();
            } );
        }

        form.addEventListener( 'submit', function ( e ) {
            if ( ! isThisGatewaySelected( config.gatewayId ) ) {
                return;
            }

            if ( form.dataset.fpFingerprintReady === '1' ) {
                form.dataset.fpFingerprintReady = '';
                submitting = false;
                return;
            }

            if ( submitting ) {
                e.preventDefault();
                return;
            }

            var hiddenInput = document.getElementById( config.hiddenInputId );
            var needsTokenizer = isNewMethodSelected( config.gatewayId ) && ! ( hiddenInput && hiddenInput.value );

            if ( ! needsTokenizer ) {
                e.preventDefault();
                submitFormWithFingerprint();
                return;
            }

            if ( ! tokenizerInstance ) {
                tokenizerInstance = initTokenizer( config, onBin );
            }

            if ( ! tokenizerInstance ) {
                e.preventDefault();
                window.alert( 'Payment fields are still loading, please try again in a moment.' );
                return;
            }

            e.preventDefault();

            var eventName = 'fppmgwwc-tokenizer-done-' + config.gatewayId;

            document.addEventListener( eventName, function handler( evt ) {
                document.removeEventListener( eventName, handler );

                if ( evt.detail.success ) {
                    submitFormWithFingerprint();
                } else {
                    window.alert( evt.detail.message );
                }
            } );

            tokenizerInstance.submit();
        } );
    }

    function ready( fn ) {
        if ( document.readyState !== 'loading' ) {
            fn();
        } else {
            document.addEventListener( 'DOMContentLoaded', fn );
        }
    }

    ready( function () {
        ( window.fppmgwwcClassicConfigs || [] ).forEach( setupGateway );
    } );
} )();
