<?php

declare(strict_types=1);

use Illuminate\Console\Application as Artisan;
use Illuminate\Console\BufferedConsoleOutput;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;
use Native\Mobile\Commands\RunCommand;

require sprintf('%s/../vendor/autoload.php', __DIR__);

$app = require sprintf('%s/../bootstrap/app.php', __DIR__);

if (! $app instanceof Application) {
    fwrite(STDERR, "prepare_android_build: bootstrap/app.php returned no application.\n");

    exit(1);
}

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

Artisan::starting(static function (Artisan $artisan) use ($prepare): void {
    $artisan->add($prepare);
});

exit($app->make(Kernel::class)->call('android:prepare', outputBuffer: new BufferedConsoleOutput()));
