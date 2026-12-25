<?php

namespace Lomi\Payments\Block\System\Config\Form\Field;

use Magento\Framework\View\Helper\SecureHtmlRenderer;
use Magento\Framework\Data\Form\Element\AbstractElement;
use Magento\Store\Model\StoreManagerInterface;

class Webhook extends \Magento\Config\Block\System\Config\Form\Field
{
    /**
     * @var StoreManagerInterface
     */
    protected $storeManager;

    public function __construct(
        \Magento\Backend\Block\Template\Context $context,
        StoreManagerInterface $storeManager,
        array $data = [],
        ?SecureHtmlRenderer $secureRenderer = null
    ) {
        $this->storeManager = $storeManager;
        parent::__construct($context, $data, $secureRenderer);
    }

    /**
     * @param AbstractElement $element
     * @return string
     */
    protected function _getElementHtml(AbstractElement $element)
    {
        $store = $this->storeManager->getStore();
        $webhookUrl = $store->getBaseUrl(
            \Magento\Framework\UrlInterface::URL_TYPE_LINK,
            true
        ) . 'lomi/payment/webhook';
        $html = '<div class="lomi-webhook-url">';
        $html .= '<code>' . $this->escapeHtml($webhookUrl) . '</code>';
        $html .= '<p class="note" style="margin-top:0.5em;"><span>' . __('Add this URL as a webhook in the lomi. dashboard.') . '</span></p>';
        $html .= '</div>';

        return $html;
    }
}
