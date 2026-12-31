<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What asking a stack about quality produced, flattened for a template.
 */
final readonly class TheQualityTurnedOutToBe
{
    /**
     * @param list<APresetAsShown> $presets     the presets in force, the overall choice first
     * @param string               $becameSaid  the catalogue key for what became of the choice, or empty where nothing came back
     * @param bool                 $customised  whether the configuration was edited by hand
     * @param list<string>         $offeredPresets every preset a choice may be made from, in the stack's words
     * @param list<string>         $offeredFormats every format music may take, in the stack's words
     * @param list<string>         $offeredKinds   every kind of media a choice may be set apart for, in the stack's words
     * @param string               $changes        what the choice changes, in the stack's words, or empty where nothing was chosen
     * @param string               $notOffered     the catalogue key saying the app has to be updated to give the yes, or empty where it may be given
     * @param APresetAsShown|null  $proposed       the choice reviewed and not recorded, or nothing where none is
     * @param bool                 $wasReadAnew    whether this review answered a yes, because what was agreed to had moved
     */
    public function __construct(
        public HowTheReadingWent $went,
        public array $presets,
        public AFormatAsShown $music,
        public string $becameSaid,
        public bool $customised,
        public array $offeredPresets,
        public array $offeredFormats,
        public array $offeredKinds,
        public string $changes,
        public string $notOffered = '',
        public ?APresetAsShown $proposed = null,
        public bool $wasReadAnew = false,
    ) {}

    /** The same answer, with the choice that was reviewed and not recorded. */
    public function proposing(APresetAsShown $proposed): self
    {
        return new self($this->went, $this->presets, $this->music, $this->becameSaid, $this->customised, $this->offeredPresets, $this->offeredFormats, $this->offeredKinds, $this->changes, $this->notOffered, $proposed, $this->wasReadAnew);
    }

    /** The same review, given in answer to a yes, because what was agreed to had moved. */
    public function readAnew(): self
    {
        return new self($this->went, $this->presets, $this->music, $this->becameSaid, $this->customised, $this->offeredPresets, $this->offeredFormats, $this->offeredKinds, $this->changes, $this->notOffered, $this->proposed, wasReadAnew: true);
    }
}
