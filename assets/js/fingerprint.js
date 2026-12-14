( function () {
    var cfg = window.fppmgwwcFingerprintData || {};
    var payloadFieldName = cfg.device_fingerprint_field || 'fppmgwwc_device_fingerprint';
    var configured = false;
    var collectPromise = null;
    var collectTs = 0;
    var collectTtlMs = 5000;
    var collectTimeoutMs = 5000;

    function getTracker() {
        return window.SessionTracker || null;
    }

    function configureTracker() {
        var tracker = getTracker();
        if ( ! tracker || configured ) {
            return;
        }

        try {
            tracker.configure( {
                enableSessionInit: false,
                encryptionPublicKey: cfg.encryption_public_key || null,
            } );
        } catch ( _err ) {
            // A configure failure still leaves checkout able to proceed without a payload.
        }

        configured = true;
    }

    function normalizePayload( payload ) {
        if ( ! payload ) {
            return null;
        }

        if ( typeof payload === 'string' ) {
            try {
                payload = JSON.parse( payload );
            } catch ( _err ) {
                return null;
            }
        }

        return typeof payload === 'object' ? payload : null;
    }

    function collectFingerprintPayload() {
        configureTracker();

        var hasWebCrypto = !! window.crypto && !! window.crypto.subtle && typeof window.crypto.subtle.digest === 'function';
        var tracker = getTracker();

        if ( ! hasWebCrypto || ! tracker || typeof tracker.getCompleteSession !== 'function' ) {
            return Promise.resolve( null );
        }

        var now = Date.now();
        if ( collectPromise && now - collectTs <= collectTtlMs ) {
            return collectPromise;
        }

        collectTs = now;
        var sessionPromise = tracker.getCompleteSession().then( normalizePayload ).catch( function () {
            return null;
        } );
        var timeout = new Promise( function ( resolve ) {
            setTimeout( function () {
                resolve( null );
            }, collectTimeoutMs );
        } );

        collectPromise = Promise.race( [ sessionPromise, timeout ] );
        return collectPromise;
    }

    function writeFingerprintField( form, payload ) {
        if ( ! form ) {
            return;
        }

        var existing = form.querySelector( 'input[name="' + payloadFieldName + '"]' );
        if ( ! payload ) {
            if ( existing ) {
                existing.value = '';
            }
            return;
        }

        if ( ! existing ) {
            existing = document.createElement( 'input' );
            existing.type = 'hidden';
            existing.name = payloadFieldName;
            form.appendChild( existing );
        }

        existing.value = JSON.stringify( payload );
    }

    window.fppmgwwcCollectDeviceFingerprint = collectFingerprintPayload;
    window.fppmgwwcWriteDeviceFingerprint = writeFingerprintField;

    // SessionTracker queues its own session call as a microtask. Configure first so that call
    // stays off and the encrypted payload is only sent with the WooCommerce payment.
    configureTracker();
} )();
