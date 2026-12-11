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

use Chessio\Matomo\Block\Matomo;
use Chessio\Matomo\Helper\Data;
use Chessio\Matomo\Observer\SearchResultObserver;
use Chessio\Matomo\Test\Unit\CreatesTracker;
use Magento\CatalogSearch\Block\Result;
use Magento\Framework\App\ViewInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\TestFramework\Unit\Helper\ObjectManager;
use Magento\Framework\View\LayoutInterface;
use Magento\Search\Model\Query;
use Magento\Search\Model\QueryFactory;
use PHPUnit\Framework\TestCase;

class SearchResultObserverTest extends TestCase
{
    use CreatesTracker;

    public static function searchResults()
    {
        return [
            'new query' => [null, 5, ['trackSiteSearch', 'Some query', false, 5]],
            'no result block' => [null, null, ['trackSiteSearch', 'Some query']],
            'cached count' => [5, 8, ['trackSiteSearch', 'Some query', false, 5]]
        ];
    }

    /**
     * @dataProvider searchResults
     */
    public function testExecuteWithTrackingEnabled($cachedCount, $blockCount, $expectedAction)
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isTrackingEnabled')->willReturn(true);
        $query = $this->createPartialMock(Query::class, ['getQueryText']);
        $query->method('getQueryText')->willReturn('Some query');
        $query->setData('num_results', $cachedCount);
        $factory = $this->createMock(QueryFactory::class);
        $factory->method('get')->willReturn($query);

        $matomoBlock = (new ObjectManager($this))->getObject(Matomo::class);
        $resultBlock = false;
        if ($blockCount !== null) {
            $resultBlock = $this->createMock(Result::class);
            $resultBlock->expects($cachedCount === null ? $this->once() : $this->never())
                ->method('getResultCount')->willReturn($blockCount);
        }
        $layout = $this->createMock(LayoutInterface::class);
        $layout->method('getBlock')->willReturnMap([
            ['matomo.tracker', $matomoBlock],
            ['search.result', $resultBlock]
        ]);
        $view = $this->createMock(ViewInterface::class);
        $view->method('getLayout')->willReturn($layout);
        $tracker = $this->createTracker();
        $subject = new SearchResultObserver($tracker, $helper, $factory, $view);

        $this->assertSame($subject, $subject->execute(new Observer()));
        $this->assertSame([$expectedAction], $tracker->toArray());
        $this->assertTrue($matomoBlock->getSkipTrackPageView());
    }

    public function testExecuteWithTrackingDisabled()
    {
        $helper = $this->createMock(Data::class);
        $helper->method('isTrackingEnabled')->willReturn(false);
        $factory = $this->createMock(QueryFactory::class);
        $factory->expects($this->never())->method('get');
        $tracker = $this->createTracker();
        $subject = new SearchResultObserver($tracker, $helper, $factory, $this->createMock(ViewInterface::class));

        $this->assertSame($subject, $subject->execute(new Observer()));
        $this->assertSame([], $tracker->toArray());
    }
}
