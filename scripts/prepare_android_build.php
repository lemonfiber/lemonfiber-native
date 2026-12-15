<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Native\Mobile\Commands\RunCommand;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\ConsoleOutput;

require sprintf('%s/../vendor/autoload.php', __DIR__);

$app = require sprintf('%s/../bootstrap/app.php', __DIR__);
$app->make(Kernel::class)->bootstrap();

$prepare = new class extends RunCommand {
    protected $signature = 'android:prepare';

    public function handle(): int
    {
        $this->buildType = 'debug';
        $this->androidLogPath = base_path($this->androidLogPath);

        if (! $this->validateBuildEnvironment()) {
            return self::FAILURE;
        }

        $this->prepareAndroidBuild(cleanCache: false, excludeDevDependencies: false);

        return $this->compileAndroidPlugins() ? self::SUCCESS : self::FAILURE;
    }
};

$prepare->setLaravel($app);

exit($prepare->run(new ArrayInput([]), new ConsoleOutput()));
