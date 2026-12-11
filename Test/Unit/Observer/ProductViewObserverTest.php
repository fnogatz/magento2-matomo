<?php
/**
 * Copyright 2016-2018 Henrik Hedelund
 * Copyright 2020      Falco Nogatz
 *
 * This file is part of Chessio_Matomo.
 *
 * Chessio_Matomo is free software: you can redistribute it and/or modify
 * it under the terms of the GNU Affero General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * Chessio_Matomo is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU Affero General Public License for more details.
 *
 * You should have received a copy of the GNU Affero General Public License
 * along with Chessio_Matomo.  If not, see <http://www.gnu.org/licenses/>.
 */

namespace Chessio\Matomo\Test\Unit\Observer;

use Chessio\Matomo\Helper\Data;
use Chessio\Matomo\Observer\ProductViewObserver;
use Chessio\Matomo\Test\Unit\CreatesTracker;
use Magento\Catalog\Model\Category;
use Magento\Catalog\Model\Product;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

class ProductViewObserverTest extends TestCase
{
    use CreatesTracker;

    public static function productViews()
    {
        return [
            [true, 123.45, null],
            [true, '234.56', 'Some category'],
            [false, 123.45, null]
        ];
    }

    /**
     * @dataProvider productViews
     */
    public function testExecute($enabled, $price, $categoryName)
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isTrackingEnabled')->willReturn($enabled);
        $category = null;
        if ($categoryName !== null) {
            $category = $this->createMock(Category::class);
            $category->method('getName')->willReturn($categoryName);
        }
        $product = $this->createMock(Product::class);
        $product->method('getSku')->willReturn('sku1');
        $product->method('getName')->willReturn('Sample product');
        $product->method('getCategory')->willReturn($category);
        $product->method('getFinalPrice')->willReturn($price);
        $observer = new Observer(['event' => new Event(['product' => $product])]);
        $tracker = $this->createTracker();
        $subject = new ProductViewObserver($tracker, $helper);

        $this->assertSame($subject, $subject->execute($observer));
        $expected = $enabled ? [['setEcommerceView', 'sku1', 'Sample product', $categoryName ?? false, $price]] : [];
        $this->assertSame($expected, $tracker->toArray());
    }
}
