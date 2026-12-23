<?php

declare(strict_types=1);

namespace JustBetter\MagentoPrices\Tests\Listeners;

use Iterator;
use JustBetter\MagentoPrices\Listeners\ProductDataModifiedListener;
use JustBetter\MagentoPrices\Models\Price;
use JustBetter\MagentoPrices\Tests\TestCase;
use JustBetter\MagentoProducts\Events\ProductDataModifiedEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ProductDataModifiedListenerTest extends TestCase
{
    /**
     * @param  array<int, int>  $oldWebsiteIds
     * @param  array<int, int>  $newWebsiteIds
     */
    #[Test]
    #[DataProvider('website_ids')]
    public function it_sets_update_when_website_ids_modify(array $oldWebsiteIds, array $newWebsiteIds, bool $expected): void
    {
        $oldData = [
            'extension_attributes' => [
                'website_ids' => $oldWebsiteIds,
            ],
        ];
        $newData = [
            'extension_attributes' => [
                'website_ids' => $newWebsiteIds,
            ],
        ];

        $price = Price::query()->create([
            'sku' => '::sku::',
            'update' => false,
        ]);

        $event = new ProductDataModifiedEvent('::sku::', $oldData, $newData);

        /** @var ProductDataModifiedListener $listener */
        $listener = app(ProductDataModifiedListener::class);

        $listener->handle($event);

        $this->assertSame($expected, $price->refresh()->update);
    }

    #[Test]
    public function it_does_not_do_anything_without_old_data(): void
    {
        $oldData = null;
        $newData = [
            'extension_attributes' => [
                'website_ids' => [1, 2, 3, 4],
            ],
        ];

        $price = Price::query()->create([
            'sku' => '::sku::',
            'update' => false,
        ]);

        $event = new ProductDataModifiedEvent('::sku::', $oldData, $newData);

        /** @var ProductDataModifiedListener $listener */
        $listener = app(ProductDataModifiedListener::class);

        $listener->handle($event);

        $this->assertFalse($price->refresh()->update);
    }

    public static function website_ids(): Iterator
    {
        yield 'added' => [[1, 2, 3], [1, 2, 3, 4], true];
        yield 'replaced' => [[1, 2, 3], [1, 2, 4], true];
        yield 'unchanged' => [[1, 2, 3], [1, 2, 3], false];
    }
}
