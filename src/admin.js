import './admin.css';
import { useState, useEffect, useRef, render } from '@wordpress/element';
import {
    ToggleControl,
    Button,
    ExternalLink,
    Notice,
    TextControl,
    TextareaControl,
    SelectControl,
    Spinner,
    TabPanel
} from '@wordpress/components';
import apiFetch from '@wordpress/api-fetch';
import { PLUGIN_ID, PLUGIN_TITLE, ADMIN_SETTINGS_ROOT_ID, REST_NAMESPACE } from './constants';

const pluginId = ( window.fppmgwwcAdminData && window.fppmgwwcAdminData.plugin_id )
    ? window.fppmgwwcAdminData.plugin_id
    : PLUGIN_ID;

const rootId = ( window.fppmgwwcAdminData && window.fppmgwwcAdminData.root_id )
    ? window.fppmgwwcAdminData.root_id
    : ADMIN_SETTINGS_ROOT_ID;

const paymentsListUrl = ( window.fppmgwwcAdminData && window.fppmgwwcAdminData.payments_list_url )
    ? window.fppmgwwcAdminData.payments_list_url
    : 'admin.php?page=wc-settings&tab=checkout';

const pluginTitle = ( window.fppmgwwcAdminData && window.fppmgwwcAdminData.plugin_title )
    ? window.fppmgwwcAdminData.plugin_title
    : PLUGIN_TITLE;

const KEY_GENERAL = `${pluginId}_settings_general`;
const KEY_CARD    = `${pluginId}_settings_card`;
const KEY_ACH     = `${pluginId}_settings_ach`;

const MAX_UPLOAD_FILES = 5;
const MAX_UPLOAD_FILE_SIZE = 25 * 1024 * 1024; // 25 MB, matches Support::MAX_UPLOAD_FILE_SIZE server-side
const ALLOWED_UPLOAD_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'm4v', 'mov', 'webm'];

const ACHAdminSettings = () => {
    const [loading, setLoading] = useState(true);
    const [processorsLoading, setProcessorsLoading] = useState(false);
    const [isSaving, setIsSaving] = useState(false);
    const [hasSaved, setHasSaved] = useState(false);
    const [visitedPaymentMethods, setVisitedPaymentMethods] = useState(false);

    const [sandboxMerchantId, setSandboxMerchantId] = useState('');
    const [productionMerchantId, setProductionMerchantId] = useState('');
    const [isCopied, setIsCopied] = useState(false);
    const [showCredentials, setShowCredentials] = useState(false);
    const [isConnected, setIsConnected] = useState(false);
    const [isWebhookConnected, setIsWebhookConnected] = useState(false);
    const [isResettingWebhook, setIsResettingWebhook] = useState(false);
    const [isTestingWebhook, setIsTestingWebhook] = useState(false);
    const [webhookTestResult, setWebhookTestResult] = useState(null);

    const [isEnabled, setIsEnabled] = useState(false);
    const [isSandboxMode, setIsSandboxMode] = useState(false);
    const [sandboxApiUrl, setSandboxApiUrl] = useState('');
    const [sandboxPublicKey, setSandboxPublicKey] = useState('');
    const [sandboxApiKey, setSandboxApiKey] = useState('');
    const [sandboxFingerprintPublicKey, setSandboxFingerprintPublicKey] = useState('');
    const [productionApiUrl, setProductionApiUrl] = useState('');
    const [productionPublicKey, setProductionPublicKey] = useState('');
    const [productionApiKey, setProductionApiKey] = useState('');
    const [productionFingerprintPublicKey, setProductionFingerprintPublicKey] = useState('');
    const [debugLog, setDebugLog] = useState(false);
    const [feeCalculationWithShipping, setFeeCalculationWithShipping] = useState(false);

    const [isCardEnabled, setIsCardEnabled] = useState(false);
    const [cardTitle, setCardTitle] = useState('Credit / Debit Card');
    const [cardDescription, setCardDescription] = useState('Pay securely using your credit card.');
    const [transactionType, setTransactionType] = useState('sale');
    const [enableSavingMethods, setEnableSavingMethods] = useState(false);
    const [activeProcessor, setActiveProcessor] = useState('');

    const [isAchEnabled, setIsAchEnabled] = useState(false);
    const [achTitle, setAchTitle] = useState('ACH / eCheck');
    const [achDescription, setAchDescription] = useState('Pay securely via bank transfer.');
    const [achTransactionType, setAchTransactionType] = useState('sale');
    const [achEnableSavingMethods, setAchEnableSavingMethods] = useState(false);
    const [achActiveProcessor, setAchActiveProcessor] = useState('');

    const [isGooglePayEnabled, setIsGooglePayEnabled] = useState(false);
    const [isApplePayEnabled, setIsApplePayEnabled] = useState(false);

    const [bugDescription, setBugDescription] = useState('');
    const [allowCriticalLogs, setAllowCriticalLogs] = useState(true);
    const [allowAdditionalInfo, setAllowAdditionalInfo] = useState(true);
    const [isSendingReport, setIsSendingReport] = useState(false);
    const [reportResult, setReportResult] = useState(null);
    const [attachedFiles, setAttachedFiles] = useState([]);
    const [uploadError, setUploadError] = useState('');
    const fileInputRef = useRef(null);

    const [cardProcessorOptions, setCardProcessorOptions] = useState([{ label: '', value: '' }]);
    const [achProcessorOptions, setAchProcessorOptions] = useState([{ label: '', value: '' }]);
    const [feePrograms, setFeePrograms] = useState([]);
    const [feeError, setFeeError] = useState(false);

    useEffect(() => {
        apiFetch({ path: `/${REST_NAMESPACE}/settings` })
            .then((settings) => {
                let general = {};
                let card = {};
                let ach = {};

                try {
                    general = typeof settings[KEY_GENERAL] === 'string' && settings[KEY_GENERAL] !== ''
                        ? JSON.parse(settings[KEY_GENERAL])
                        : (settings[KEY_GENERAL] || {});
                } catch(e) { general = {}; }

                try {
                    card = typeof settings[KEY_CARD] === 'string' && settings[KEY_CARD] !== ''
                        ? JSON.parse(settings[KEY_CARD])
                        : (settings[KEY_CARD] || {});
                } catch(e) { card = {}; }

                try {
                    ach = typeof settings[KEY_ACH] === 'string' && settings[KEY_ACH] !== ''
                        ? JSON.parse(settings[KEY_ACH])
                        : (settings[KEY_ACH] || {});
                } catch(e) { ach = {}; }

                setIsEnabled(general.enabled === 'yes');
                setIsSandboxMode(general.sandbox_mode === 'yes');
                setSandboxApiUrl(general.sandbox_api_url || '');
                setSandboxPublicKey(general.sandbox_public_key || '');
                setSandboxApiKey(general.sandbox_api_key || '');
                setSandboxFingerprintPublicKey(general.sandbox_fingerprint_public_key || '');
                setProductionApiUrl(general.production_api_url || '');
                setProductionPublicKey(general.production_public_key || '');
                setProductionApiKey(general.production_api_key || '');
                setProductionFingerprintPublicKey(general.production_fingerprint_public_key || '');
                setDebugLog(general.debug_log === 'yes');
                setFeeCalculationWithShipping(general.fee_calculation_with_shipping === 'yes');
                setSandboxMerchantId(general.sandbox_merchant_id || '');
                setProductionMerchantId(general.production_merchant_id || '');

                setIsCardEnabled(card.enabled === undefined ? true : card.enabled === 'yes');
                setCardTitle(card.title || 'Credit / Debit Card');
                setCardDescription(card.description || 'Pay securely using your credit card.');
                setTransactionType(card.transaction_type || 'sale');
                setEnableSavingMethods(card.enable_saving_methods === 'yes');
                setActiveProcessor(card.active_processor || '');

                setIsAchEnabled(ach.enabled === undefined ? true : ach.enabled === 'yes');
                setAchTitle(ach.title || 'ACH / eCheck');
                setAchDescription(ach.description || 'Pay securely via bank transfer.');
                setAchTransactionType(ach.transaction_type || 'sale');
                setAchEnableSavingMethods(ach.enable_saving_methods === 'yes');
                setAchActiveProcessor(ach.active_processor || '');

                setLoading(false);
            })
            .catch(() => setLoading(false));
    }, []);

    const fetchProcessorData = (sandboxModeValue) => {
        setProcessorsLoading(true);

        return apiFetch({ path: `/${REST_NAMESPACE}/processors?sandbox_mode=${sandboxModeValue ? 'yes' : 'no'}` })
            .then((processorData) => {
                if (processorData) {
                    let emptyOption = [{ label: '', value: '' }];

                    let newCardOptions = emptyOption;
                    if (processorData.card_processors && processorData.card_processors.length > 0) {
                        newCardOptions = processorData.card_processors;
                        setCardProcessorOptions(newCardOptions);

                        const cardExists = newCardOptions.some(opt => opt.value === activeProcessor);
                        if (!cardExists) {
                            setActiveProcessor(newCardOptions[0].value);
                        }
                    } else {
                        setCardProcessorOptions(emptyOption);
                        setActiveProcessor('');
                    }

                    let newAchOptions = emptyOption;
                    if (processorData.ach_processors && processorData.ach_processors.length > 0) {
                        newAchOptions = processorData.ach_processors;
                        setAchProcessorOptions(newAchOptions);

                        const achExists = newAchOptions.some(opt => opt.value === achActiveProcessor);
                        if (!achExists) {
                            setAchActiveProcessor(newAchOptions[0].value);
                        }
                    } else {
                        setAchProcessorOptions(emptyOption);
                        setAchActiveProcessor('');
                    }

                    setFeePrograms(Array.isArray(processorData.fee_programs) ? processorData.fee_programs : []);
                    setFeeError(!!processorData.fee_error);
                    if (processorData.merchant_id) {
                        const setMerchantId = sandboxModeValue ? setSandboxMerchantId : setProductionMerchantId;
                        setMerchantId(processorData.merchant_id);
                    }

                    setIsConnected(!!processorData.connected);
                    setIsWebhookConnected(!!processorData.webhook_connected);
                }
                setProcessorsLoading(false);
            })
            .catch((err) => {
                console.warn('Error fetching processor data:', err);

                setActiveProcessor('');
                setAchActiveProcessor('');
                setCardProcessorOptions([{ label: '', value: '' }]);
                setAchProcessorOptions([{ label: '', value: '' }]);
                setFeePrograms([]);
                setFeeError(true);
                setIsConnected(false);
                setIsWebhookConnected(false);

                setProcessorsLoading(false);
            });
    };

    useEffect(() => {
        if (loading) return;
        fetchProcessorData(isSandboxMode);
    }, [isSandboxMode, loading]);

    const merchantToken = isSandboxMode ? sandboxMerchantId : productionMerchantId;

    const handleCopyToken = () => {
        navigator.clipboard.writeText(merchantToken);
        setIsCopied(true);
        setTimeout(() => setIsCopied(false), 2000);
    };

    const handleResetWebhook = () => {
        setIsResettingWebhook(true);
        setWebhookTestResult(null);

        apiFetch({ path: `/${REST_NAMESPACE}/webhook/reset`, method: 'POST' })
            .then(() => fetchProcessorData(isSandboxMode))
            .catch((err) => console.warn('Error resetting webhook:', err))
            .finally(() => setIsResettingWebhook(false));
    };

    const handleTestWebhook = () => {
        setIsTestingWebhook(true);
        setWebhookTestResult(null);

        apiFetch({ path: `/${REST_NAMESPACE}/webhook/test`, method: 'POST' })
            .then((result) => {
                const success = isSandboxMode ? result.sandbox : result.production;
                setWebhookTestResult(success ? 'success' : 'failure');
            })
            .catch((err) => {
                console.warn('Error testing webhook:', err);
                setWebhookTestResult('failure');
            })
            .finally(() => setIsTestingWebhook(false));
    };

    const handleSave = () => {
        setIsSaving(true);

        const generalString = JSON.stringify({
            enabled: isEnabled ? 'yes' : 'no',
            sandbox_mode: isSandboxMode ? 'yes' : 'no',
            sandbox_api_url: sandboxApiUrl,
            sandbox_public_key: sandboxPublicKey,
            sandbox_api_key: sandboxApiKey,
            sandbox_fingerprint_public_key: sandboxFingerprintPublicKey,
            production_api_url: productionApiUrl,
            production_public_key: productionPublicKey,
            production_api_key: productionApiKey,
            production_fingerprint_public_key: productionFingerprintPublicKey,
            debug_log: debugLog ? 'yes' : 'no',
            fee_calculation_with_shipping: feeCalculationWithShipping ? 'yes' : 'no',
            sandbox_merchant_id: sandboxMerchantId,
            production_merchant_id: productionMerchantId
        });

        const cardString = JSON.stringify({
            enabled: isCardEnabled ? 'yes' : 'no',
            title: cardTitle,
            description: cardDescription,
            transaction_type: transactionType,
            enable_saving_methods: enableSavingMethods ? 'yes' : 'no',
            active_processor: activeProcessor
        });

        const achString = JSON.stringify({
            enabled: isAchEnabled ? 'yes' : 'no',
            title: achTitle,
            description: achDescription,
            transaction_type: achTransactionType,
            enable_saving_methods: achEnableSavingMethods ? 'yes' : 'no',
            active_processor: achActiveProcessor
        });

        apiFetch({
            path: `/${REST_NAMESPACE}/settings`,
            method: 'POST',
            data: {
                [KEY_GENERAL]: generalString,
                [KEY_CARD]: cardString,
                [KEY_ACH]: achString
            },
        }).then(() => {
            setIsSaving(false);
            setHasSaved(true);
            window.scrollTo({ top: 0, behavior: 'smooth' });
            fetchProcessorData(isSandboxMode);
        }).catch(() => setIsSaving(false));
    };

    const handleChooseFilesClick = () => {
        fileInputRef.current && fileInputRef.current.click();
    };

    const handleFilesSelected = (e) => {
        const picked = Array.from(e.target.files || []);
        e.target.value = ''; // allow re-selecting the same file(s) later

        if (picked.length === 0) return;

        setUploadError('');

        const accepted = [];
        let rejectionReason = '';

        for (const file of picked) {
            const ext = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';

            if (!ALLOWED_UPLOAD_EXTENSIONS.includes(ext)) {
                rejectionReason = `${file.name}: unsupported file type.`;
                continue;
            }
            if (file.size > MAX_UPLOAD_FILE_SIZE) {
                rejectionReason = `${file.name}: larger than 25 MB.`;
                continue;
            }
            accepted.push(file);
        }

        setAttachedFiles((prev) => {
            const combined = [...prev, ...accepted];
            if (combined.length > MAX_UPLOAD_FILES) {
                rejectionReason = `You can attach at most ${MAX_UPLOAD_FILES} files.`;
                return combined.slice(0, MAX_UPLOAD_FILES);
            }
            return combined;
        });

        if (rejectionReason) setUploadError(rejectionReason);
    };

    const handleRemoveFile = (index) => {
        setAttachedFiles((prev) => prev.filter((_, i) => i !== index));
    };

    const handleSendReport = () => {
        setIsSendingReport(true);
        setReportResult(null);

        const formData = new FormData();
        formData.append('description', bugDescription);
        formData.append('allow_critical_logs', String(allowCriticalLogs));
        formData.append('allow_additional_info', String(allowAdditionalInfo));
        attachedFiles.forEach((file) => formData.append('files[]', file, file.name));

        apiFetch({
            path: `/${REST_NAMESPACE}/support`,
            method: 'POST',
            body: formData,
        }).then(() => {
            setIsSendingReport(false);
            setReportResult('success');
            setBugDescription('');
            setAttachedFiles([]);
        }).catch((err) => {
            console.warn('Support report error:', err);
            setIsSendingReport(false);
            setReportResult('error');
        });
    };

    if (loading) return <div className="fppmgwwc-loading-container"><Spinner /></div>;

    // First-time setup: force a visit to the Payment methods tab before the settings can be saved.
    const isFirstSetup = !sandboxApiUrl && !sandboxApiKey && !sandboxPublicKey
        && !productionApiUrl && !productionApiKey && !productionPublicKey;

    const tabs = [
        { name: 'settings', title: 'Settings' },
        { name: 'payment_methods', title: 'Payment methods' },
        { name: 'troubleshooting', title: 'Troubleshooting' },
    ];

    const renderTabContent = (tabName) => {
        const baseUrl = window.fppmgwwcAdminData && window.fppmgwwcAdminData.plugin_url
            ? window.fppmgwwcAdminData.plugin_url
            : '';

        switch (tabName) {
            case 'settings':
                return (
                    <div className="fppmgwwc-tab-content-container">
                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">General</h3>
                                <p className="fppmgwwc-sidebar-description">
                                    Enable or disable {pluginTitle} on your store, enter activation keys, and turn on test mode to simulate transactions. A {pluginTitle} merchant account is required.
                                </p>
                                <ExternalLink className="fppmgwwc-sidebar-link" href="https://sandbox.fluidpay.com/docs/webshop_integrations/woocommerce">View Fluid Pay Gateway plugin docs</ExternalLink>
                            </div>
                            <div className="fppmgwwc-section-main-card">
                                <div className="fppmgwwc-card-inner-container">
                                    <div className="fppmgwwc-row-layout">
                                        <div className="fppmgwwc-custom-toggle header-toggle font-toggle-bold">
                                            <ToggleControl __nextHasNoMarginBottom checked={isEnabled} onChange={(val) => setIsEnabled(val)} label={`Enable ${pluginTitle}`} />
                                        </div>
                                        <p className="fppmgwwc-toggle-subtext">When enabled, payment methods powered by {pluginTitle} will appear on checkout.</p>
                                    </div>
                                    <div className="fppmgwwc-card-divider-top">
                                        <h4 className="fppmgwwc-block-title-14">Account mode</h4>
                                        <div className="fppmgwwc-row-layout">
                                            <div className="fppmgwwc-status-badge-container fppmgwwc-mode-toggle-group">
                                                <button
                                                    type="button"
                                                    className={`fppmgwwc-status-badge-production fppmgwwc-mode-toggle-btn ${!isSandboxMode ? 'is-active' : ''}`}
                                                    onClick={() => setIsSandboxMode(false)}
                                                >
                                                    <span className="fppmgwwc-dot-production"></span>
                                                    Production
                                                </button>
                                                <button
                                                    type="button"
                                                    className={`fppmgwwc-status-badge-sandbox fppmgwwc-mode-toggle-btn ${isSandboxMode ? 'is-active' : ''}`}
                                                    onClick={() => setIsSandboxMode(true)}
                                                >
                                                    <span className="fppmgwwc-dot-sandbox"></span>
                                                    Sandbox
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">Account details</h3>
                                <p className="fppmgwwc-sidebar-description">View account overview and edit business details.</p>
                            </div>
                            <div className="fppmgwwc-section-main-card">
                                <div className="fppmgwwc-account-details-responsive-container">
                                    <div className="fppmgwwc-account-status-header">
                                        <div className="fppmgwwc-account-status-title-group">
                                            <span className="fppmgwwc-account-status-label-14">Account status</span>
                                            <div className="fppmgwwc-status-badge-container">
                                                {isSandboxMode ? (
                                                    <span className="fppmgwwc-status-badge-sandbox is-active">
                                                        <span className="fppmgwwc-dot-sandbox"></span>
                                                        Sandbox
                                                    </span>
                                                ) : (
                                                    <span className="fppmgwwc-status-badge-production is-active">
                                                        <span className="fppmgwwc-dot-production"></span>
                                                        Production
                                                    </span>
                                                )}
                                            </div>
                                        </div>
                                        <div className="fppmgwwc-merchant-id-group">
                                            {processorsLoading ? (
                                                <Spinner />
                                            ) : (
                                                <>
                                                    <code className="fppmgwwc-merchant-id-code-14">
                                                        {merchantToken || '—'}
                                                    </code>
                                                    <Button
                                                        onClick={handleCopyToken}
                                                        className="fppmgwwc-copy-token-btn"
                                                    >
                                                        <svg width="18" height="18" viewBox="0 0 20 20" fill="currentColor">
                                                            <path d="M7 15V4h9v11H7zm-3 2h9v1H3V6h1v11z"/>
                                                        </svg>
                                                    </Button>
                                                    {isCopied && <span className="fppmgwwc-copied-text">Copied!</span>}
                                                </>
                                            )}
                                        </div>
                                    </div>

                                    <div className="fppmgwwc-connection-status-block">
                                        <div className="fppmgwwc-connection-item">
                                            <span className="fppmgwwc-connection-label">PAYMENT</span>
                                            <span className={`fppmgwwc-connection-badge ${isConnected ? 'is-connected' : 'is-disconnected'}`}>
                                                {isConnected ? 'Connected' : 'Disconnected'}
                                            </span>
                                        </div>
                                        <div className="fppmgwwc-connection-item">
                                            <span className="fppmgwwc-connection-label">WEBHOOK</span>
                                            <span className={`fppmgwwc-connection-badge ${isWebhookConnected ? 'is-connected' : 'is-disconnected'}`}>
                                                {isWebhookConnected ? 'Connected' : 'Disconnected'}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="fppmgwwc-configure-btn-row">
                                        <Button
                                            variant="secondary"
                                            className="fppmgwwc-configure-btn"
                                            onClick={() => setShowCredentials(!showCredentials)}
                                        >
                                            Configure connection
                                        </Button>
                                        <Button
                                            variant="secondary"
                                            className="fppmgwwc-configure-btn"
                                            onClick={handleResetWebhook}
                                            disabled={isResettingWebhook || isTestingWebhook}
                                        >
                                            {isWebhookConnected
                                                ? (isResettingWebhook ? 'Recreating webhook...' : 'Recreate webhook')
                                                : (isResettingWebhook ? 'Creating webhook...' : 'Create webhook')}
                                        </Button>
                                        <Button
                                            variant="secondary"
                                            className="fppmgwwc-configure-btn"
                                            onClick={handleTestWebhook}
                                            disabled={isResettingWebhook || isTestingWebhook}
                                        >
                                            {isTestingWebhook ? 'Testing webhook...' : 'Test webhook'}
                                        </Button>
                                        {webhookTestResult && (
                                            <span className={`fppmgwwc-webhook-test-result is-${webhookTestResult}`}>
                                                {webhookTestResult === 'success' ? 'Webhook test succeeded' : 'Webhook test failed'}
                                            </span>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>

                        {showCredentials && (
                            <div className="fppmgwwc-section-row">
                                <div className="fppmgwwc-section-sidebar"></div>
                                <div className="fppmgwwc-section-main-card">
                                    {isSandboxMode ? (
                                        <div className="fppmgwwc-credentials-wrapper">
                                            <h4 className="fppmgwwc-credentials-title-sandbox">• Sandbox Credentials</h4>
                                            <TextControl label="SANDBOX API URL" value={sandboxApiUrl} onChange={setSandboxApiUrl} />
                                            <TextControl label="SANDBOX PUBLIC KEY" value={sandboxPublicKey} onChange={setSandboxPublicKey} />
                                            <TextControl label="SANDBOX API KEY" type="password" value={sandboxApiKey} onChange={setSandboxApiKey} />
                                            <TextareaControl
                                                label="SANDBOX FINGERPRINT PUBLIC KEY"
                                                help="PEM public key that encrypts the device fingerprint collected at checkout."
                                                value={sandboxFingerprintPublicKey}
                                                onChange={setSandboxFingerprintPublicKey}
                                                rows={4}
                                            />
                                        </div>
                                    ) : (
                                        <div className="fppmgwwc-credentials-wrapper">
                                            <h4 className="fppmgwwc-credentials-title-production">• Production Credentials</h4>
                                            <TextControl label="PRODUCTION API URL" value={productionApiUrl} onChange={setProductionApiUrl} />
                                            <TextControl label="PRODUCTION PUBLIC KEY" value={productionPublicKey} onChange={setProductionPublicKey} />
                                            <TextControl label="PRODUCTION API KEY" type="password" value={productionApiKey} onChange={setProductionApiKey} />
                                            <TextareaControl
                                                label="PRODUCTION FINGERPRINT PUBLIC KEY"
                                                help="PEM public key that encrypts the device fingerprint collected at checkout."
                                                value={productionFingerprintPublicKey}
                                                onChange={setProductionFingerprintPublicKey}
                                                rows={4}
                                            />
                                        </div>
                                    )}
                                </div>
                            </div>
                        )}

                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">Active fee programs</h3>
                                <p className="fppmgwwc-sidebar-description">
                                    Please note, from now on all fee programs and payment adjustments are inherited from your Gateway settings.
                                    If you wish to change your current configuration, please reach out to {pluginTitle} support.
                                </p>
                            </div>
                            <div className="fppmgwwc-section-main-card fppmgwwc-fee-card-height">
                                {processorsLoading ? (
                                    <Spinner />
                                ) : (
                                    <div className="fppmgwwc-fee-programs">
                                        {feeError ? (
                                            <p className="fppmgwwc-fee-programs-error">Error loading fee programs.</p>
                                        ) : feePrograms.length > 0 ? (
                                            <>
                                                <p className="fppmgwwc-fee-programs-intro">Your active fee programs:</p>
                                                <ul>
                                                    {feePrograms.map((program) => (
                                                        <li key={program.label}>
                                                            {program.label} (current configuration is <strong>{program.configuration}</strong>)
                                                        </li>
                                                    ))}
                                                </ul>
                                            </>
                                        ) : (
                                            <p className="fppmgwwc-fee-programs-empty">You currently don't have any active fee programs.</p>
                                        )}
                                    </div>
                                )}
                            </div>
                        </div>

                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">Advanced settings</h3>
                                <p className="fppmgwwc-sidebar-description">Enable and configure advanced features for your store.</p>
                            </div>
                            <div className="fppmgwwc-section-main-card">
                                <div className="fppmgwwc-card-inner-container">
                                    <div>
                                        <h4 className="fppmgwwc-block-title-14">Fee calculation with shipping</h4>
                                        <div className="fppmgwwc-row-layout">
                                            <div className="fppmgwwc-custom-toggle header-toggle font-toggle-bold">
                                                <ToggleControl __nextHasNoMarginBottom checked={feeCalculationWithShipping} onChange={(val) => setFeeCalculationWithShipping(val)} label="Include shipping amount in fee calculation" />
                                            </div>
                                            <p className="fppmgwwc-toggle-subtext">When enabled, the shipping cost is included when calculating payment fees.</p>
                                        </div>
                                    </div>
                                    <div>
                                        <h4 className="fppmgwwc-block-title-14">Debug mode</h4>
                                        <div className="fppmgwwc-row-layout">
                                            <div className="fppmgwwc-custom-toggle header-toggle font-toggle-bold">
                                                <ToggleControl __nextHasNoMarginBottom checked={debugLog} onChange={(val) => setDebugLog(val)} label="Log debug messages" />
                                            </div>
                                            <p className="fppmgwwc-toggle-subtext">When enabled, payment debug logs will be saved to WooCommerce > Status > Logs.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                );

            case 'payment_methods':
                return (
                    <div className="fppmgwwc-tab-content-container">
                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">Payment Methods</h3>
                                <p className="fppmgwwc-sidebar-description">
                                    Manage individual gateway settings. These will be available to customers at checkout when the main gateway is enabled.
                                </p>
                            </div>
                            <div className="fppmgwwc-method-list-wrapper">
                                <div className="fppmgwwc-method-item-row">
                                    <div className="fppmgwwc-method-header-row">
                                        <div className="fppmgwwc-custom-toggle item-toggle">
                                            <ToggleControl __nextHasNoMarginBottom checked={isCardEnabled} onChange={(val) => setIsCardEnabled(val)} disabled={!isEnabled} />
                                        </div>
                                        <h4 className="fppmgwwc-method-item-title">Credit / Debit Card</h4>
                                    </div>
                                    <p className="fppmgwwc-method-item-desc-12">Accept Credit Cards as a payment method during the checkout process.</p>
                                </div>

                                <div className="fppmgwwc-method-item-row">
                                    <div className="fppmgwwc-method-header-row">
                                        <div className="fppmgwwc-custom-toggle item-toggle">
                                            <ToggleControl __nextHasNoMarginBottom checked={isAchEnabled} onChange={(val) => setIsAchEnabled(val)} disabled={!isEnabled} />
                                        </div>
                                        <h4 className="fppmgwwc-method-item-title">ACH / eCheck</h4>
                                    </div>
                                    <p className="fppmgwwc-method-item-desc-12">Accept ACH as a payment method during the checkout process.</p>
                                </div>

                                <div className="fppmgwwc-method-item-row">
                                    <div className="fppmgwwc-method-header-row">
                                        <div className="fppmgwwc-custom-toggle item-toggle">
                                            <ToggleControl __nextHasNoMarginBottom checked={isGooglePayEnabled} onChange={(val) => setIsGooglePayEnabled(val)} disabled={true} />
                                        </div>
                                        <div className="fppmgwwc-method-logo">
                                            <img
                                                src={`${baseUrl}assets/images/google-pay-icon.png`}
                                                alt="Google Pay"
                                                className="fppmgwwc-png-logo-gpay"
                                            />
                                        </div>
                                        <div className="fppmgwwc-coming-soon-title-group">
                                            <h4 className="fppmgwwc-method-item-title">Google Pay</h4>
                                            <span className="fppmgwwc-badge-coming-soon">Coming soon</span>
                                        </div>
                                    </div>
                                    <p className="fppmgwwc-method-item-desc-12">Express checkout with Google Pay.</p>
                                </div>

                                <div className="fppmgwwc-method-item-row no-border">
                                    <div className="fppmgwwc-method-header-row">
                                        <div className="fppmgwwc-custom-toggle item-toggle">
                                            <ToggleControl __nextHasNoMarginBottom checked={isApplePayEnabled} onChange={(val) => setIsApplePayEnabled(val)} disabled={true} />
                                        </div>
                                        <div className="fppmgwwc-method-logo">
                                            <img
                                                src={`${baseUrl}assets/images/apple-pay-icon.png`}
                                                alt="Apple Pay"
                                                className="fppmgwwc-png-logo-applepay"
                                            />
                                        </div>
                                        <div className="fppmgwwc-coming-soon-title-group">
                                            <h4 className="fppmgwwc-method-item-title">Apple Pay</h4>
                                            <span className="fppmgwwc-badge-coming-soon">Coming soon</span>
                                        </div>
                                    </div>
                                    <p className="fppmgwwc-method-item-desc-12">Express checkout with Apple Pay.</p>
                                </div>
                            </div>
                        </div>

                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">Credit Card settings</h3>
                                <p className="fppmgwwc-sidebar-description">Configure standard gateway title display, operation charges style, and processing rails.</p>
                            </div>
                            <div className="fppmgwwc-section-main-card">
                                <div className="fppmgwwc-inputs-vertical-stack">
                                    <div className="fppmgwwc-field-group">
                                        <TextControl label="TITLE" value={cardTitle} onChange={setCardTitle} />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <TextControl label="DESCRIPTION" value={cardDescription} onChange={setCardDescription} />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <label>TRANSACTION TYPE</label>
                                        <SelectControl
                                            hideLabelFromVision
                                            label="TRANSACTION TYPE"
                                            value={transactionType}
                                            options={[{ label: 'Sale', value: 'sale' }, { label: 'Authorize Only', value: 'authorize' }]}
                                            onChange={(val) => setTransactionType(val)}
                                        />
                                    </div>
                                    <div className="fppmgwwc-custom-toggle inline-settings-toggle fppmgwwc-toggle-14">
                                        <ToggleControl __nextHasNoMarginBottom checked={enableSavingMethods} onChange={(val) => setEnableSavingMethods(val)} label="Enable Saving Payment Method" />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <label>ACTIVE PROCESSOR</label>
                                        <SelectControl hideLabelFromVision label="ACTIVE PROCESSOR" value={activeProcessor} options={cardProcessorOptions} onChange={(val) => setActiveProcessor(val)} />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div className="fppmgwwc-section-row">
                            <div className="fppmgwwc-section-sidebar">
                                <h3 className="fppmgwwc-sidebar-title-14 mb-title-fix">ACH settings</h3>
                                <p className="fppmgwwc-sidebar-description">Configure transactional title options, direct deposit constraints, and routing processors.</p>
                            </div>
                            <div className="fppmgwwc-section-main-card">
                                <div className="fppmgwwc-inputs-vertical-stack">
                                    <div className="fppmgwwc-field-group">
                                        <TextControl label="TITLE" value={achTitle} onChange={setAchTitle} />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <TextControl label="DESCRIPTION" value={achDescription} onChange={setAchDescription} />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <label>TRANSACTION TYPE</label>
                                        <SelectControl
                                            hideLabelFromVision
                                            label="TRANSACTION TYPE"
                                            value={achTransactionType}
                                            options={[{ label: 'Sale', value: 'sale' }]}
                                            onChange={(val) => setAchTransactionType(val)}
                                        />
                                    </div>
                                    <div className="fppmgwwc-custom-toggle inline-settings-toggle fppmgwwc-toggle-14">
                                        <ToggleControl __nextHasNoMarginBottom checked={achEnableSavingMethods} onChange={(val) => setAchEnableSavingMethods(val)} label="Enable Saving Payment Method" />
                                    </div>
                                    <div className="fppmgwwc-field-group">
                                        <label>ACTIVE PROCESSOR</label>
                                        <SelectControl hideLabelFromVision label="ACTIVE PROCESSOR" value={achActiveProcessor} options={achProcessorOptions} onChange={(val) => setAchActiveProcessor(val)} />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                );

            case 'troubleshooting':
                return (
                    <div className="fppmgwwc-troubleshooting-card">
                        <div className="fppmgwwc-troubleshooting-field-wrapper fppmgwwc-field-group">
                            <label className="fppmgwwc-troubleshooting-uppercase-label-14">
                                BUG/FEEDBACK DESCRIPTION*
                            </label>
                            <textarea
                                className="fppmgwwc-troubleshooting-textarea-13"
                                placeholder="Please write down the incident in details. Every single step or action that you can remember."
                                value={bugDescription}
                                onChange={(e) => setBugDescription(e.target.value)}
                            />
                            <p className="fppmgwwc-troubleshooting-info-12">
                                These pieces of information are crucial for us to understand what happened. The more detail you can give, the quicker the solution will be.
                            </p>
                        </div>

                        <hr className="fppmgwwc-troubleshooting-divider" />

                        <div className="fppmgwwc-troubleshooting-field-wrapper fppmgwwc-field-group">
                            <label className="fppmgwwc-troubleshooting-uppercase-label-14">
                                SCREENSHOT/SCREEN RECORDING
                            </label>
                            <div className="fppmgwwc-upload-btn-container">
                                <input
                                    ref={fileInputRef}
                                    type="file"
                                    multiple
                                    accept={ALLOWED_UPLOAD_EXTENSIONS.map((ext) => `.${ext}`).join(',')}
                                    onChange={handleFilesSelected}
                                    hidden
                                />
                                <Button
                                    variant="secondary"
                                    className="fppmgwwc-upload-btn-large"
                                    onClick={handleChooseFilesClick}
                                    disabled={attachedFiles.length >= MAX_UPLOAD_FILES}
                                >
                                    Upload file(s)
                                </Button>
                            </div>
                            {attachedFiles.length > 0 && (
                                <ul className="fppmgwwc-uploaded-files-list">
                                    {attachedFiles.map((file, index) => (
                                        <li key={`${file.name}-${index}`} className="fppmgwwc-uploaded-file-item">
                                            <span className="fppmgwwc-uploaded-file-name">{file.name}</span>
                                            <button
                                                type="button"
                                                className="fppmgwwc-uploaded-file-remove"
                                                onClick={() => handleRemoveFile(index)}
                                                aria-label={`Remove ${file.name}`}
                                            >
                                                &times;
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {uploadError && (
                                <p className="fppmgwwc-toggle-subtext" style={{ color: '#d94f00' }}>{uploadError}</p>
                            )}
                            <p className="fppmgwwc-troubleshooting-info-12">
                                Upload your screenshots or screen recordings here (images/video, up to 25 MB each, max {MAX_UPLOAD_FILES} files).
                            </p>
                        </div>

                        <hr className="fppmgwwc-troubleshooting-divider" />

                        <div className="fppmgwwc-troubleshooting-field-wrapper">
                            <div className="fppmgwwc-custom-toggle report-toggle font-toggle-bold fppmgwwc-toggle-14">
                                <ToggleControl __nextHasNoMarginBottom checked={allowCriticalLogs} onChange={setAllowCriticalLogs} label="Allow Sending Payment Gateway and Critical Logs" />
                            </div>
                            <p className="fppmgwwc-toggle-subtext-12">If enabled, our developers will have much better chance at figuring out the root of the problem.</p>
                        </div>

                        <hr className="fppmgwwc-troubleshooting-divider" />

                        <div className="fppmgwwc-troubleshooting-field-wrapper">
                            <div className="fppmgwwc-custom-toggle report-toggle font-toggle-bold fppmgwwc-toggle-14">
                                <ToggleControl __nextHasNoMarginBottom checked={allowAdditionalInfo} onChange={setAllowAdditionalInfo} label="Allow Sending Additional Information" />
                            </div>
                            <p className="fppmgwwc-toggle-subtext-12">If enabled, our developers will see your WordPress, Woocommerce versions, the list of versions of plugins etc. This is crucial to understanding the cause of the problem, because sometimes installed plugins or theme changes can cause malfunctions.</p>
                        </div>

                        <div className="fppmgwwc-troubleshooting-footer">
                            {reportResult && (
                                <span className={`fppmgwwc-webhook-test-result is-${reportResult}`}>
                                    {reportResult === 'success' ? 'Report sent successfully. Thank you!' : 'Failed to send the report. Please try again.'}
                                </span>
                            )}
                            <Button
                                isPrimary
                                onClick={handleSendReport}
                                isBusy={isSendingReport}
                                disabled={!bugDescription.trim() || isSendingReport}
                                className="fppmgwwc-submit-report-btn"
                            >
                                {isSendingReport ? 'Sending...' : 'Send report'}
                            </Button>
                        </div>
                    </div>
                );
        }
    };

    return (
        <>
            {/* Outside the centered card container so it stays aligned with WC's settings tabs. */}
            <div className="fppmgwwc-back-link-bar">
                <a href={paymentsListUrl} className="fppmgwwc-back-link">
                    <svg width="7" height="12" viewBox="0 0 8 14" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M7 1L1 7L7 13" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round"/>
                    </svg>
                    {pluginTitle}
                </a>
            </div>

            <div className="woocommerce-shared-settings-profile-wrapper fppmgwwc-settings-page-container">
            {hasSaved && (
                <div className="fppmgwwc-saved-notice-wrapper">
                    <Notice status="success" onRemove={() => setHasSaved(false)}>Settings saved successfully.</Notice>
                </div>
            )}

            <TabPanel
                className="fppmgwwc-admin-tabs"
                activeClass="is-active"
                tabs={tabs}
                onSelect={(tabName) => {
                    if (tabName === 'payment_methods') {
                        setVisitedPaymentMethods(true);
                    }
                }}
            >
                {(tab) => {
                    const saveBlocked = tab.name === 'settings' && isFirstSetup && !visitedPaymentMethods;

                    return (
                        <>
                            {renderTabContent(tab.name)}

                            {tab.name !== 'troubleshooting' && (
                                <div className="fppmgwwc-footer-save-block">
                                    {saveBlocked && (
                                        <p className="fppmgwwc-toggle-subtext">Visit the Payment methods tab before saving these settings.</p>
                                    )}
                                    <Button isPrimary disabled={saveBlocked} onClick={handleSave} className="fppmgwwc-primary-save-btn">
                                        {isSaving ? 'Saving...' : 'Save changes'}
                                    </Button>
                                </div>
                            )}
                        </>
                    );
                }}
            </TabPanel>
            </div>
        </>
    );
};

// Mounts directly on the classic gateway settings screen (see Card::admin_options()).
const container = document.getElementById(rootId);
if (container) {
    render(<ACHAdminSettings />, container);
}