<?php

namespace GeojsonLookup\Tests;

use GeojsonLookup\CountyLocator;

class CountyLocatorTest extends \PHPUnit_Framework_TestCase
{
    private $locator;

    protected function setUp()
    {
        $this->locator = new CountyLocator();
    }

    public function testGetGbCode()
    {
        $this->assertEquals('156420704', $this->locator->getGbCode(115.008321, 30.407552));
        $this->assertEquals('156522730', $this->locator->getGbCode(107.2514, 26.795673));
    }

    public function testGetCountyInfo()
    {
        $info = $this->locator->getCountyInfo(115.008321, 30.407552);
        $this->assertInternalType('array', $info);
        $this->assertArrayHasKey('name', $info);
        $this->assertArrayHasKey('gb', $info);
        $this->assertEquals('156420704', $info['gb']);
    }

    public function testBatchGetGbCodes()
    {
        $results = $this->locator->batchGetGbCodes(array(
            array('lng' => 115.008321, 'lat' => 30.407552),
            array('lng' => 107.2514, 'lat' => 26.795673),
        ));
        $this->assertCount(2, $results);
        $this->assertEquals('156420704', $results[0]['gb_code']);
        $this->assertEquals('156522730', $results[1]['gb_code']);
    }

    public function testNoArgumentConstructor()
    {
        $this->assertInstanceOf('GeojsonLookup\\CountyLocator', new CountyLocator());
    }

    public function testMissingCoordinateReturnsNull()
    {
        $this->assertNull($this->locator->getGbCode(0.0, 0.0));
    }

    public function testBatchSkipsInvalidEntries()
    {
        $results = $this->locator->batchGetGbCodes(array(
            array('lng' => 115.008321, 'lat' => 30.407552),
            array('lat' => 26.795673),
            array('lng' => 107.2514),
        ));
        $this->assertCount(1, $results);
        $this->assertEquals('156420704', $results[0]['gb_code']);
    }

    public function testCacheReuseAcrossInstances()
    {
        $a = new CountyLocator();
        $b = new CountyLocator();
        $this->assertEquals($a->getGbCode(115.008321, 30.407552), $b->getGbCode(115.008321, 30.407552));
    }

    public function testClearIndexCache()
    {
        $this->assertInternalType('int', CountyLocator::clearIndexCache());
    }
}