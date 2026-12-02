<?php

declare(strict_types=1);

use Hal\Bundle\PhpMetricsCollector\PhpMetricsCollectorBundle;
use My\Controller\MyController;
use Psr\Log\NullLogger;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Bundle\FrameworkBundle\Kernel\MicroKernelTrait;
use Symfony\Bundle\TwigBundle\TwigBundle;
use Symfony\Bundle\WebProfilerBundle\WebProfilerBundle;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Kernel;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

final class AppKernel extends Kernel
{
    use MicroKernelTrait;

    public function registerBundles(): iterable
    {
        yield new FrameworkBundle();
        yield new TwigBundle();
        yield new WebProfilerBundle();
        yield new PhpMetricsCollectorBundle();
    }

    protected function configureContainer(ContainerConfigurator $container): void
    {
        // keeps the default stderr logger quiet during tests
        $container->services()->set('logger', NullLogger::class);

        $container->extension('framework', [
            'secret' => 'abcd',
            'test' => true,
            'profiler' => ['only_exceptions' => false],
            'session' => ['storage_factory_id' => 'session.storage.factory.mock_file'],
        ]);

        $container->extension('web_profiler', [
            'toolbar' => true,
            'intercept_redirects' => false,
        ]);
    }

    protected function configureRoutes(RoutingConfigurator $routes): void
    {
        $routes->add('route1', '/route1')->controller([MyController::class, 'route1']);

        // WebProfilerBundle ships PHP route files since Symfony 7.3 (XML ones are removed in 8.0)
        $routingDir = dirname((new ReflectionClass(WebProfilerBundle::class))->getFileName()) . '/Resources/config/routing';
        $format = is_file($routingDir . '/wdt.php') ? 'php' : 'xml';

        $routes->import($routingDir . '/wdt.' . $format)->prefix('/_wdt');
        $routes->import($routingDir . '/profiler.' . $format)->prefix('/_profiler');
    }
}
