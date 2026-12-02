<?php

declare(strict_types=1);

namespace Hal\Bundle\PhpMetricsCollector;

use Hal\Bundle\PhpMetricsCollector\Collector\PhpMetricsCollector;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

use function Symfony\Component\DependencyInjection\Loader\Configurator\service;

final class PhpMetricsCollectorBundle extends AbstractBundle
{
    /**
     * Keeps the historical "phpmetrics" configuration key.
     */
    protected string $extensionAlias = 'phpmetrics';

    /**
     * The bundle does not follow the "src/ + templates/" layout expected by
     * AbstractBundle, so its root is this directory (templates live in Resources/views).
     */
    public function getPath(): string
    {
        return __DIR__;
    }

    /**
     * @param array<mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->services()
            ->set(PhpMetricsCollector::class)
                ->args([service('kernel')])
                ->tag('data_collector', [
                    'template' => '@PhpMetricsCollector/Collector/collector.html.twig',
                    'id' => PhpMetricsCollector::NAME,
                ]);
    }
}
