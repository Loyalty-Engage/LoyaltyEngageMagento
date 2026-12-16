<?php
declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Plugin;

use LoyaltyEngage\LoyaltyShop\Controller\CustomerAction;
use Magento\Framework\App\Request\Http;
use Magento\Framework\Controller\Result\RedirectFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\UrlInterface;
use Magento\Store\Model\StoreManagerInterface;

final class StorefrontActionRedirect
{
    public function __construct(
        private Http $request,
        private StoreManagerInterface $stores,
        private RedirectFactory $redirects
    ) {
    }

    public function aroundExecute(CustomerAction $subject, callable $proceed): ResultInterface
    {
        $uri = $this->request->getRequestUri();
        $path = explode('?', $uri, 2)[0];
        if (!$this->request->isPost() || $this->request->getParam('___store') !== null
            || !preg_match('~^/loyalty(?:shop)?/(?:cart/add|discount/claim)/?$~D', $path)) {
            return $proceed();
        }

        $origin = $this->request->getScheme() . '://' . $this->request->getHttpHost(false);
        $referer = (string) $this->request->getHeader('Referer');
        $source = $this->request->getHeader('Origin');
        if (!str_starts_with($referer, $origin . '/') || ($source && $source !== $origin)) {
            return $proceed();
        }

        $current = $this->stores->getStore();
        $bases = [];
        foreach ($this->stores->getStores() as $store) {
            if ($store->isActive() && (int) $store->getWebsiteId() === (int) $current->getWebsiteId()) {
                $bases[(int) $store->getId()] = $store->getBaseUrl(UrlInterface::URL_TYPE_LINK, $this->request->isSecure());
            }
        }
        $prefix = self::storePrefix($origin, $referer, $bases, (int) $current->getId());
        if ($prefix === null) {
            return $proceed();
        }

        // Let Magento bootstrap the correct session, locale and quote before any mutation.
        return $this->redirects->create()->setUrl($prefix . $uri)->setHttpResponseCode(307)
            ->setHeader('Cache-Control', 'private, no-store', true);
    }

    public static function storePrefix(string $origin, string $referer, array $bases, int $currentId): ?string
    {
        $page = rtrim(explode('?', $referer, 2)[0], '/') . '/';
        $matches = [];
        foreach ($bases as $id => $base) {
            $base = rtrim($base, '/') . '/';
            if (str_starts_with($base, $origin . '/') && str_starts_with($page, $base)) {
                $matches[$id] = $base;
            }
        }
        if (!$matches) {
            return null;
        }
        // All matches are prefixes of the same path; prefer the most specific one.
        uasort($matches, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));
        $best = reset($matches);
        $prefix = rtrim(substr($best, strlen($origin)), '/');
        if (key($matches) === $currentId || count(array_keys($matches, $best, true)) !== 1
            || !preg_match('~^/(?:[a-zA-Z0-9_-]+/)*[a-zA-Z0-9_-]+$~D', $prefix)) {
            return null;
        }
        return $prefix;
    }
}
