<?php

declare(strict_types=1);

namespace Tests\Support;

use function app;
use function array_any;
use function array_filter;
use function array_map;
use function array_push;
use function array_values;
use function basename;
use function dirname;
use function enum_exists;
use function file_get_contents;
use function is_object;

use Modules\Dx\Api\AStandInStack;
use Modules\Kernel\Api\Job;
use Modules\Operator\Internal\NotAJobItFollows;
use Modules\Stacks\Api\AStacksScreen;
use Native\Mobile\Edge\NativeComponent;

use function preg_match;

use ReflectionClass;
use ReflectionEnum;
use ReflectionEnumUnitCase;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionParameter;

use function sprintf;
use function str_contains;

use UnitEnum;

/**
 * The operator's screens as the router serves them, what each follows a job for, and which send an act.
 *
 * Read off the application rather than listed: a screen says itself what it
 * follows a job for, by refusing every other, and an adapter it is handed
 * sends an act where it builds one.
 */
final readonly class ScreensThatSendActs
{
    private const string THE_OPERATORS = 'app-modules/operator/src/Internal';

    private const string AN_OPERATORS_CLASS = 'Modules\\Operator\\Internal\\%s';

    private const string THE_READERS = 'app-modules/sdk/src/Api';

    /** What an adapter that sends an act builds. */
    private const string AN_ACT = '/new \w+Action\(/';

    private const string WHAT_IT_SAYS_OF_A_JOB_IT_DOES_NOT_FOLLOW = 'whileNothingIsFollowed';

    /** The operator's screen the router serves here, open on the stand-in that answers, or nothing where it serves none of the operator's. */
    public static function at(AStacksScreen $at): ?NativeComponent
    {
        $class = WhereAScreenCanSendYou::read()->screensTheRouterServes()[sprintf('AStacksScreen::%s', $at->name)] ?? '';
        $screen = str_contains($class, sprintf(self::AN_OPERATORS_CLASS, '')) ? app()->make($class) : null;

        if (! $screen instanceof NativeComponent) {
            return null;
        }

        $stack = AStandInStack::Answering->asAStack()->id()->stored();
        $screen->setParams($at->isAboutOneThing() ? ['stack' => $stack, 'about' => WhatAScreenIsOpenedOn::at($at)] : ['stack' => $stack]);

        return $screen;
    }

    /**
     * Everything this screen follows a job for.
     *
     * @return list<UnitEnum>
     */
    public static function followedOn(NativeComponent $screen): array
    {
        return new ReflectionClass($screen)->hasMethod(self::WHAT_IT_SAYS_OF_A_JOB_IT_DOES_NOT_FOLLOW)
            ? array_values(array_filter(self::everythingAJobIsFollowedFor(), static fn(UnitEnum $for): bool => self::follows($screen, $for)))
            : [];
    }

    /** Have this screen follow a job for this, and learn on its next wake what became of it. */
    public static function followsAndWakes(NativeComponent $screen, UnitEnum $for): void
    {
        new ReflectionMethod($screen, 'follow')->invoke($screen, Job::named('a-job-that-stops'), $for);
        new ReflectionMethod($screen, 'whileItRuns')->invoke($screen);
    }

    /** Whether something this screen is built with sends an act. */
    public static function sends(NativeComponent $screen): bool
    {
        return array_any(
            new ReflectionClass($screen)->getConstructor()?->getParameters() ?? [],
            static fn(ReflectionParameter $with): bool => self::builtWithAnAct($with),
        );
    }

    private static function builtWithAnAct(ReflectionParameter $with): bool
    {
        $type = $with->getType();

        if (! $type instanceof ReflectionNamedType || $type->isBuiltin() || ! app()->bound($type->getName())) {
            return false;
        }

        $adapter = app()->make($type->getName());
        $file = is_object($adapter) ? (string) new ReflectionClass($adapter)->getFileName() : '';

        return str_contains($file, self::THE_READERS) && preg_match(self::AN_ACT, (string) file_get_contents($file)) === 1;
    }

    private static function follows(NativeComponent $screen, UnitEnum $for): bool
    {
        try {
            new ReflectionMethod($screen, self::WHAT_IT_SAYS_OF_A_JOB_IT_DOES_NOT_FOLLOW)->invoke($screen, $for);
        } catch (NotAJobItFollows) {
            return false;
        }

        return true;
    }

    /**
     * Every case beside the operator's screens that a job could be followed for.
     *
     * @return list<UnitEnum>
     */
    private static function everythingAJobIsFollowedFor(): array
    {
        $found = [];

        foreach (Tree::filesUnder(Tree::at(self::THE_OPERATORS), '.php') as $file) {
            $name = sprintf(self::AN_OPERATORS_CLASS, basename($file, '.php'));

            if (dirname($file) === Tree::at(self::THE_OPERATORS) && enum_exists($name)) {
                array_push($found, ...array_map(static fn(ReflectionEnumUnitCase $case): UnitEnum => $case->getValue(), new ReflectionEnum($name)->getCases()));
            }
        }

        return $found;
    }
}
