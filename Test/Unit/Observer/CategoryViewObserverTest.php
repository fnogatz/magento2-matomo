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
use Chessio\Matomo\Observer\CategoryViewObserver;
use Chessio\Matomo\Test\Unit\CreatesTracker;
use Magento\Catalog\Model\Category;
use Magento\Framework\Event;
use Magento\Framework\Event\Observer;
use PHPUnit\Framework\TestCase;

class CategoryViewObserverTest extends TestCase
{
    use CreatesTracker;

    public static function categoryViews()
    {
        return [
            [true, [['setEcommerceView', false, false, 'Some category']]],
            [false, []]
        ];
    }

    /**
     * @dataProvider categoryViews
     */
    public function testExecute($enabled, $expectedActions)
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isTrackingEnabled')->willReturn($enabled);
        $category = $this->createMock(Category::class);
        $category->expects($enabled ? $this->once() : $this->never())
            ->method('getName')->willReturn('Some category');
        $observer = new Observer(['event' => new Event(['category' => $category])]);
        $tracker = $this->createTracker();
        $subject = new CategoryViewObserver($tracker, $helper);

        $this->assertSame($subject, $subject->execute($observer));
        $this->assertSame($expectedActions, $tracker->toArray());
    }
}
