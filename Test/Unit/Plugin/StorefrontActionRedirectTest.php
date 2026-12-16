<?php
declare(strict_types=1);

namespace LoyaltyEngage\LoyaltyShop\Test\Unit\Plugin;

use LoyaltyEngage\LoyaltyShop\Plugin\StorefrontActionRedirect;
use PHPUnit\Framework\TestCase;

final class StorefrontActionRedirectTest extends TestCase
{
    public function testOnlyUniqueSameOriginStorePathsAreUsed(): void
    {
        $origin = 'https://shop.example';
        $bases = [1 => "$origin/", 2 => "$origin/fr/", 3 => "$origin/fr/be/", 4 => 'https://other.example/fr/'];
        foreach (['/fr', '/fr/', '/fr?source=home', '/fr/programme-de-fidelite'] as $path) {
            self::assertSame('/fr', StorefrontActionRedirect::storePrefix($origin, $origin . $path, $bases, 1));
        }
        self::assertSame('/fr/be', StorefrontActionRedirect::storePrefix($origin, "$origin/fr/be/cart", $bases, 1));
        foreach (['', "$origin/", "$origin/france/", "$origin/?url=/fr/", 'https://other.example/fr/',
            "$origin.evil.example/fr/", 'http://shop.example/fr/'] as $url) {
            self::assertNull(StorefrontActionRedirect::storePrefix($origin, $url, $bases, 1));
        }
        self::assertNull(StorefrontActionRedirect::storePrefix($origin, "$origin/fr/", $bases, 2));
        self::assertNull(StorefrontActionRedirect::storePrefix($origin, "$origin/fr/", $bases + [5 => "$origin/fr/"], 1));
    }
}
