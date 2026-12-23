<?php

declare(strict_types=1);

namespace JustBetter\MagentoPrices\Tests\Actions\Update\Async;

use Iterator;
use JustBetter\MagentoPrices\Actions\Update\Async\UpdatePricesAsync;
use JustBetter\MagentoPrices\Contracts\Update\Async\UpdatesBasePricesAsync;
use JustBetter\MagentoPrices\Contracts\Update\Async\UpdatesSpecialPricesAsync;
use JustBetter\MagentoPrices\Contracts\Update\Async\UpdatesTierPricesAsync;
use JustBetter\MagentoPrices\Models\Price;
use JustBetter\MagentoPrices\Tests\TestCase;
use Mockery\MockInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class UpdatePricesAsyncTest extends TestCase
{
    /** @param  array<string, mixed>  $attributes */
    #[Test]
    #[DataProvider('prices')]
    public function it_updates_prices(array $attributes, bool $update): void
    {
        $this->mock(UpdatesBasePricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesTierPricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesSpecialPricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        /** @var Price $price */
        $price = Price::query()->create([
            'sku' => '::sku::',
            'update' => true,
            ...$attributes,
        ]);

        /** @var UpdatePricesAsync $action */
        $action = app(UpdatePricesAsync::class);
        $action->update(collect([$price]));

        $this->assertSame($update, $price->refresh()->update);
    }

    #[Test]
    public function it_keeps_prices_changed_during_the_update(): void
    {
        $this->mock(UpdatesBasePricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesTierPricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once();
        });

        $this->mock(UpdatesSpecialPricesAsync::class, function (MockInterface $mock): void {
            $mock->shouldReceive('update')->once()->andReturnUsing(function (): void {
                Price::query()->update([
                    'base_prices' => [['store_id' => 0, 'price' => 10]],
                    'updated_at' => now()->addMinute(),
                ]);
            });
        });

        /** @var Price $price */
        $price = Price::query()->create([
            'sku' => '::sku::',
            'update' => true,
        ]);

        /** @var UpdatePricesAsync $action */
        $action = app(UpdatePricesAsync::class);
        $action->update(collect([$price]));

        $this->assertTrue($price->refresh()->update);
    }

    public static function prices(): Iterator
    {
        yield 'base price' => [['base_prices' => [['store_id' => 0, 'price' => 10]]], true];
        yield 'tier price' => [['tier_prices' => [['website_id' => 0, 'quantity' => 1, 'customer_group' => 'ALL GROUPS', 'price' => 10]]], true];
        yield 'special price' => [['special_prices' => [['store_id' => 0, 'price' => 10]]], true];
        yield 'empty arrays' => [['base_prices' => [], 'tier_prices' => [], 'special_prices' => []], false];
        yield 'no prices' => [[], false];
    }
}
