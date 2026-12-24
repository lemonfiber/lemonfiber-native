<?php

declare(strict_types=1);

namespace Tests\Support;

use Tests\Support\Violations\Analysability;
use Tests\Support\Violations\ErrorsAndBoundaries;
use Tests\Support\Violations\FloorsAndRules;
use Tests\Support\Violations\Framework;
use Tests\Support\Violations\SizeAndPlacement;
use Tests\Support\Violations\SurfaceAndText;
use Tests\Support\Violations\Templates;
use Tests\Support\Violations\TestsAndNaming;
use Tests\Support\Violations\TextAndSecurity;
use Tests\Support\Violations\Unplanted;
use Tests\Support\Violations\WhatASurfaceIsNeverShown;

/**
 * One violation per rule, and the mark it must leave.
 *
 * ARCHITECTURE.md stays the index. This adds the third leg: the rule is
 * documented, an artifact carries its identifier, and the artifact demonstrably
 * refuses a violation. Without the third, a rule that silently checks nothing
 * satisfies the first two — a namespace no autoloader registers, an `expect()`
 * list that voids itself, a Pest expectation that does not report what its name
 * says it reports. Each of those reads as a green tick.
 *
 * Analyser fixtures land in a tree outside every `allowIn` path, so a rule
 * scoped to "everywhere but the adapters" applies to them. Suite fixtures land
 * inside real modules, because a module namespace is the only thing a Pest
 * architecture expectation can resolve.
 *
 * The fixtures live in `Tests\Support\Violations`, one class per family of
 * rules; this is the index that puts them in one list, in one order. Each is
 * planted in a throwaway copy of the checkout and never in the checkout itself,
 * so a path here can name any file the repository has.
 */
final readonly class Fixtures
{
    /** Where analyser fixtures are written; outside every allowIn path. */
    public const string ANALYSER_TREE = '.rule-fixtures';

    /**
     * Files a fixture needs in order to compile, which are not themselves the
     * violation.
     *
     * A boundary fixture has to name something on the other side of the
     * boundary, and a presenter fixture has to be handed a real interface. These
     * are written and removed with the fixtures and break no rule of their own.
     *
     * @return array<string, string> path => code
     */
    public static function companions(): array
    {
        return [
            'app-modules/kernel/src/Api/Fixtures/Asked.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Kernel\Api\Fixtures;

                interface Asked
                {
                    public function answer(): string;
                }
                PHP,
            'app-modules/operator/src/Api/Fixtures/Reachable.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Operator\Api\Fixtures;

                final readonly class Reachable {}
                PHP,
            'app-modules/health/src/Internal/Fixtures/Hidden.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Health\Internal\Fixtures;

                final readonly class Hidden {}
                PHP,
            // D10's sending half reads the ports the sdk module implements, so
            // the port that asks the stack has its sdk adapter beside it, and
            // the port to the device has only a device one.
            'app-modules/sdk/src/Api/Fixtures/AsksTheStackToTakeAShape.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Sdk\Api\Fixtures;

                use Modules\Kernel\Api\AShapeTaken;
                use Modules\Kernel\Api\Fixtures\TakesAShape;

                final readonly class AsksTheStackToTakeAShape implements TakesAShape
                {
                    public function take(AShapeTaken $taken): void {}
                }
                PHP,
            'app-modules/device/src/Api/Fixtures/ShowsAShapeOnThePhone.php' => <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Device\Api\Fixtures;

                use Modules\Kernel\Api\AShapeTaken;
                use Modules\Kernel\Api\Fixtures\ShowsAShape;

                final readonly class ShowsAShapeOnThePhone implements ShowsAShape
                {
                    public function show(AShapeTaken $taken): void {}
                }
                PHP,
        ];
    }

    /**
     * What a rule's scope leaves out, planted beside what the rule refuses.
     *
     * The test its marker names must not name its evidence. Each is paired
     * with a fixture in {@see self::all()} that the same test refuses, so the
     * test has run and failed when this is read, and staying silent about this
     * one is the scope rather than a test that checked nothing.
     *
     * @return list<Fixture>
     */
    public static function spared(): array
    {
        return [
            // D10's sending half: a port only the device implements draws on
            // the phone and asks the stack nothing, whatever word it carries.
            Fixture::suite('D10', 'app-modules/kernel/src/Api/Fixtures/ShowsAShape.php', <<<'PHP'
                <?php

                declare(strict_types=1);

                namespace Modules\Kernel\Api\Fixtures;

                use Modules\Kernel\Api\AShapeTaken;

                interface ShowsAShape
                {
                    public function show(AShapeTaken $taken): void;
                }
                PHP, 'has every act a port asks of the stack'),
        ];
    }

    /** @return list<Fixture> */
    public static function all(): array
    {
        return [
            ...Framework::frameworkCoupling(),
            ...Framework::primitives(),
            ...ErrorsAndBoundaries::errorsAndShape(),
            ...ErrorsAndBoundaries::boundaries(),
            ...SurfaceAndText::surfaceAndText(),
            ...TestsAndNaming::testsAndNaming(),
            ...Analysability::analysability(),
            ...TextAndSecurity::textAndSecurity(),
            ...SizeAndPlacement::sizeAndSuiteIntegrity(),
            ...SizeAndPlacement::placement(),
            ...Templates::templates(),
            ...Templates::screensNobodyCanReach(),
            ...Templates::theWayAround(),
            ...FloorsAndRules::floors(),
            ...FloorsAndRules::rulesAboutRules(),
            ...WhatASurfaceIsNeverShown::whatASurfaceIsNeverShown(),
            ...Unplanted::drivenDirectly(),
            ...Unplanted::notDrivable(),
        ];
    }
}
