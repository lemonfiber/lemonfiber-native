<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * An install's account, as the template draws it: a reading before the yes, and what it came to after.
 *
 * The same lists either way. A reading is labelled as one and every proof on
 * it is *not asked*; after the yes the headline is *installed* only where the
 * record was written, no proof failed and the stack's checks found nothing
 * broken.
 */
final readonly class APluginInstallAsShown
{
    /**
     * @param APluginAsShown              $plugin     the plugin, as the install settles it
     * @param bool                        $isAReading whether nothing was written, so this is what it would do
     * @param bool                        $agreeable  whether it is a reading with a name a yes can quote, so Install and the switches are offered
     * @param string                      $notOffered the catalogue key saying the yes is not offered because the reading is said in a word this app has no word for, or empty
     * @param ?string                      $headline   the catalogue key for how it ended, or empty on a reading
     * @param list<APluginChangeAsShown>  $changes    every change, in order
     * @param list<AProofAsShown>         $proofs     every proof, with what asking it came to
     * @param list<AChangeAndWhyAsShown>  $overrides  every bundled setting it changes, with why
     * @param list<AContestAsShown>       $contests   every ask it would leave contested
     * @param list<ACapabilityStillFilledAsShown> $stillFilled every capability it provides that another service goes on filling
     * @param list<AShapeTakenAsShown>    $taking     every service taking a privileged shape, each with its own switch
     * @param list<AGrantAskedAsShown>    $granting   every credential of another service it would hand the plugin, each with its own switch
     * @param list<AnUpstreamWrittenAsShown> $sharing every adapter that would write the files of the service it fronts
     * @param bool                        $checked    whether the stack's own checks were asked
     * @param list<string>                $broke      every check it made worse, by title
     * @param list<string>                $unsettled  every check nothing could be concluded about, by title
     * @param HowPuttingARunBackWent|null $putBack    what putting it back came to, where it was
     * @param list<AServiceWaitingAsShown> $waiting   every service it would leave held back, with what each waits for
     * @param string                      $secured    what asking its egress guard to take up its control credential came to, or empty where it held it at once or has none
     * @param list<AGrantEndedAsShown> $ended   every grant it ended or would end, with what ending each leaves with its plugin
     * @param list<string> $startsAgain every running service that is not its own and that it stops and starts again
     */
    public function __construct(
        public APluginAsShown $plugin,
        public bool $isAReading,
        public bool $agreeable,
        public string $notOffered,
        public ?string $headline,
        public array $changes,
        public array $proofs,
        public array $overrides,
        public array $contests,
        public array $stillFilled,
        public array $taking,
        public array $granting,
        public array $sharing,
        public bool $checked,
        public array $broke,
        public array $unsettled,
        public ?HowPuttingARunBackWent $putBack,
        public array $waiting,
        public string $secured,
        public array $ended,
        public array $startsAgain,
    ) {}
}
