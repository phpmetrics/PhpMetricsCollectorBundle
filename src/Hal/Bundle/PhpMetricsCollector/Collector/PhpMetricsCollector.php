<?php

declare(strict_types=1);

namespace Hal\Bundle\PhpMetricsCollector\Collector;

use Hal\Application\Analyze;
use Hal\Application\Config\Config;
use Hal\Component\Issue\Issuer;
use Hal\Component\Output\TestOutput;
use Hal\Metric\ClassMetric;
use Hal\Metric\Consolidated;
use Hal\Metric\Metric;
use Hal\Metric\Metrics;
use Hal\Violation\Violations;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\DataCollector\DataCollector;
use Symfony\Component\HttpKernel\KernelInterface;

final class PhpMetricsCollector extends DataCollector
{
    public const NAME = 'phpmetrics_collector';

    private const EXCLUDES = [
        'vendor',
        'pear',
        '.phar',
        'bootstrap.php',
        'Test',
        '/app',
        'AppKernel.php',
        'autoload.php',
        'cache/',
        'app.php',
        'app_dev.php',
        'Form',
        'classes.php',
    ];

    public function __construct(
        private readonly KernelInterface $kernel,
    ) {
        $this->reset();
    }

    public function reset(): void
    {
        $this->data = [
            'average' => [],
            'cclasses' => 0,
            'classes' => [],
        ];
    }

    public function collect(Request $request, Response $response, ?\Throwable $exception = null): void
    {
        $metrics = $this->getMetrics();

        $classMetrics = array_filter(
            $metrics->all(),
            // InterfaceMetric extends ClassMetric, so interfaces are included too
            static fn (Metric $metric): bool => $metric instanceof ClassMetric,
        );

        $scoreByClass = [];
        foreach ($classMetrics as $each) {
            $scoreByClass[$each->getName()] = [
                'maintainability' => $each->get('mi'),
                'commentWeight' => $each->get('commentWeight'),
                'complexity' => $each->get('ccn'),
                'loc' => $each->get('loc'),
                'lloc' => $each->get('lloc'),
                'cloc' => $each->get('cloc'),
                'bugs' => $each->get('bugs'),
                'difficulty' => $each->get('difficulty'),
                'intelligentContent' => $each->get('intelligentContent'),
                'vocabulary' => $each->get('vocabulary'),
            ];
        }

        $average = [];
        if ([] !== $classMetrics) {
            $calculateAvg = static fn (string $property): float => round(
                array_sum(array_map(static fn (Metric $metric): mixed => $metric->get($property), $classMetrics))
                / \count($classMetrics),
                2,
            );

            $averageConsolidated = (new Consolidated($metrics))->getAvg();
            $average = [
                'maintainability' => $averageConsolidated->mi,
                'commentWeight' => $averageConsolidated->commentWeight,
                'complexity' => $averageConsolidated->ccn,
                'loc' => $calculateAvg('loc'),
                'lloc' => $calculateAvg('lloc'),
                'cloc' => $calculateAvg('cloc'),
                'bugs' => $averageConsolidated->bugs,
                'difficulty' => $averageConsolidated->difficulty,
                'intelligentContent' => $averageConsolidated->intelligentContent,
                'vocabulary' => $calculateAvg('vocabulary'),
            ];
        }

        $this->data = [
            'average' => $average,
            'cclasses' => \count($classMetrics),
            'classes' => $scoreByClass,
        ];
    }

    public function getMaintainabilityIndex(): ?float
    {
        return $this->getAverage('maintainability');
    }

    public function getComplexity(): ?float
    {
        return $this->getAverage('complexity');
    }

    public function getCommentWeight(): ?float
    {
        return $this->getAverage('commentWeight');
    }

    public function getLoc(): ?float
    {
        return $this->getAverage('loc');
    }

    public function getLogicalLoc(): ?float
    {
        return $this->getAverage('lloc');
    }

    public function getCommentLoc(): ?float
    {
        return $this->getAverage('cloc');
    }

    public function getBugs(): ?float
    {
        return $this->getAverage('bugs');
    }

    public function getDifficulty(): ?float
    {
        return $this->getAverage('difficulty');
    }

    public function getIntelligentContent(): ?float
    {
        return $this->getAverage('intelligentContent');
    }

    public function getVocabulary(): ?float
    {
        return $this->getAverage('vocabulary');
    }

    public function getNumberOfClasses(): int
    {
        return $this->data['cclasses'];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getClasses(): array
    {
        return $this->data['classes'];
    }

    public function getName(): string
    {
        return self::NAME;
    }

    private function getAverage(string $key): ?float
    {
        $value = $this->data['average'][$key] ?? null;

        return null === $value ? null : (float) $value;
    }

    /**
     * @return list<string>
     */
    private function getFiles(): array
    {
        $projectDir = (string) realpath($this->kernel->getProjectDir());
        $pattern = '!' . implode('|', self::EXCLUDES) . '!';

        return array_values(array_filter(
            get_included_files(),
            static fn (string $filePath): bool => !preg_match($pattern, mb_substr($filePath, mb_strlen($projectDir))),
        ));
    }

    private function getMetrics(): Metrics
    {
        $files = $this->getFiles();
        $config = new Config();
        $config->set('exclude', self::EXCLUDES);
        $config->set('files', $files);

        $metrics = (new Analyze($config, new TestOutput(), new Issuer(new TestOutput())))->run($files);
        foreach ($metrics->all() as $each) {
            $each->set('violations', new Violations());
        }

        return $metrics;
    }
}
