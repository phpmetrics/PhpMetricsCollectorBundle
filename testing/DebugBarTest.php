<?php

declare(strict_types=1);

namespace Tests;

use Hal\Bundle\PhpMetricsCollector\Collector\PhpMetricsCollector;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class DebugBarTest extends WebTestCase
{
    public function testCollectorIsEnabledByBundle(): void
    {
        self::assertInstanceOf(PhpMetricsCollector::class, $this->requestAndGetCollector());
    }

    public function testCollectorCollectsInformations(): void
    {
        $collector = $this->requestAndGetCollector();

        self::assertGreaterThan(0, $collector->getNumberOfClasses());
        self::assertGreaterThan(0, $collector->getMaintainabilityIndex());
        self::assertIsFloat($collector->getMaintainabilityIndex());
        self::assertIsFloat($collector->getCommentWeight());
        self::assertIsFloat($collector->getDifficulty());
        self::assertIsFloat($collector->getBugs());
    }

    public function testProfilerPanelIsRendered(): void
    {
        $client = static::createClient();
        $client->enableProfiler();
        $client->request('GET', '/route1');
        $token = $client->getResponse()->headers->get('X-Debug-Token');
        self::assertNotNull($token);

        $client->request('GET', '/_profiler/' . $token . '?panel=' . PhpMetricsCollector::NAME);

        self::assertResponseIsSuccessful();
        self::assertSelectorExists('#phpmetrics-table');
    }

    private function requestAndGetCollector(): PhpMetricsCollector
    {
        $client = static::createClient();
        $client->followRedirects(true);
        $client->enableProfiler();
        $client->request('GET', '/route1');

        $profile = $client->getProfile();
        self::assertNotFalse($profile);

        $collector = $profile->getCollector(PhpMetricsCollector::NAME);
        self::assertInstanceOf(PhpMetricsCollector::class, $collector);

        return $collector;
    }
}
