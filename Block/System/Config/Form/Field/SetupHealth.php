<?php

namespace Lomi\Payments\Block\System\Config\Form\Field;

use Lomi\Payments\Gateway\Exception\ApiException;
use Lomi\Payments\Gateway\LomiApiClient;
use Lomi\Payments\Model\Payment\Lomi as LomiMethod;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Payment\Helper\Data as PaymentHelper;
use Magento\Store\Model\StoreManagerInterface;

class SetupHealth extends \Magento\Config\Block\System\Config\Form\Field
{
    /**
     * @var PaymentHelper
     */
    private $paymentHelper;

    /**
     * @var LomiApiClient
     */
    private $lomiApiClient;

    /**
     * @var StoreManagerInterface
     */
    private $storeManager;

    /**
     * @var string[]|null
     */
    private $issues;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        PaymentHelper $paymentHelper,
        LomiApiClient $lomiApiClient,
        StoreManagerInterface $storeManager,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        $this->paymentHelper = $paymentHelper;
        $this->lomiApiClient = $lomiApiClient;
        $this->storeManager = $storeManager;
        parent::__construct($context, $data, $secureRenderer);
    }

    /**
     * Hide the whole row when setup is complete.
     *
     * @param AbstractElement $element
     * @return string
     */
    public function render(AbstractElement $element)
    {
        if ($this->getIssues() === []) {
            return '';
        }

        return parent::render($element);
    }

    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $html = '<ul class="lomi-setup-issues" style="margin:0;padding:0;list-style:none;">';

        foreach ($this->getIssues() as $issue) {
            $html .= '<li style="margin:0 0 0.5em;">' . $this->escapeHtml($issue) . '</li>';
        }

        $html .= '</ul>';

        return $html;
    }

    /**
     * Problems the merchant can act on. Empty when setup is complete.
     *
     * @return string[]
     */
    private function getIssues(): array
    {
        if ($this->issues !== null) {
            return $this->issues;
        }

        $method = $this->paymentHelper->getMethodInstance(LomiMethod::CODE);
        $testMode = (bool) $method->getConfigData('test_mode');
        $secretConfigured = $testMode
            ? (string) $method->getConfigData('test_secret_key') !== ''
            : (string) $method->getConfigData('live_secret_key') !== '';
        $webhookConfigured = $testMode
            ? (string) $method->getConfigData('test_webhook_secret') !== ''
            : (string) $method->getConfigData('live_webhook_secret') !== '';

        $issues = [];

        if (!(bool) $method->getConfigData('active')) {
            $issues[] = (string) __('lomi. is disabled.');
        }

        if (!$secretConfigured) {
            $issues[] = (string) ($testMode
                ? __('Test secret key is missing.')
                : __('Live secret key is missing.'));
        } else {
            try {
                $this->lomiApiClient->testConnection();
            } catch (ApiException $exception) {
                $issues[] = $exception->getMessage();
            }
        }

        if (!$webhookConfigured) {
            $issues[] = (string) ($testMode
                ? __('Test webhook secret is missing.')
                : __('Live webhook secret is missing.'));
        }

        if (!$this->storeManager->getStore()->isCurrentlySecure()) {
            $issues[] = (string) __('The store is not using HTTPS.');
        }

        $this->issues = $issues;

        return $this->issues;
    }
}
