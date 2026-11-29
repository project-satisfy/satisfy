<?php

namespace Playbloom\Command;

use Composer\Json\JsonFile;
use Composer\Satis\Console\Application;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

class RebuildCommand extends Command
{
    public function __construct(
        private readonly string $satisFilename,
    ) {
        parent::__construct();
    }

    /**
     * {@inheritdoc}
     */
    protected function configure()
    {
        $this
            ->setName('satisfy:rebuild')
            ->setDescription('Rebuild composer packages when config is changed or definitions is outdated')
            ->setHelp('')
            ->addArgument('file', InputArgument::OPTIONAL, 'Json file to use', './satis.json')
            ->addArgument('output-dir', InputArgument::OPTIONAL, 'Location where to output built files', null)
            ->addArgument(
                'packages',
                InputArgument::IS_ARRAY | InputArgument::OPTIONAL,
                'Packages that should be built. If not provided, all packages are built.',
                null
            )
            ->addOption(
                'lifetime',
                'l',
                InputOption::VALUE_OPTIONAL,
                'Maximum lifetime of composer definitions in seconds'
            );
    }

    /**
     * {@inheritdoc}
     */
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $configFile = $this->satisFilename;
        $lifetime = (int)$input->getOption('lifetime');
        $outputDir = $input->getArgument('output-dir');

        if (!empty($lifetime) && is_file($configFile)) {
            if (!$outputDir) {
                $file = new JsonFile($configFile);
                $config = $file->read();
                $outputDir = $config['output-dir'] ?? null;
            }

            $modifiedAt = filemtime($configFile);
            $lastUpdate = @filemtime($outputDir . '/packages.json');
            if ($modifiedAt < $lastUpdate && time() - $lastUpdate < $lifetime) {
                return 0;
            }
        }
        $satisInput = new ArrayInput([
            'command' => 'build',
            'file' => $configFile,
            'output-dir' => $outputDir,
            'packages' => $input->getArgument('packages'),
            '--skip-errors' => true,
        ]);
        $application = new Application();

        return $application->doRun($satisInput, $output);
    }
}
