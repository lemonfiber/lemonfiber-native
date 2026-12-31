<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\ViewModels;

/**
 * What choosing a format for music did, flattened for a template.
 */
final readonly class AFormatChoiceAsShown
{
    /**
     * @param string $becameSaid  the catalogue key for what became of the choice
     * @param string $appliedSaid the catalogue key for what became of asking the music service
     * @param string $detail      the service's own account of why it refused, or empty
     * @param string $changes     what the choice changes, in the stack's words
     * @param string $notOffered  the catalogue key saying the app has to be updated to give the yes, or empty where it may be given
     * @param string $replaces    the format on record it would take the place of, or empty where none is
     * @param bool   $wasReadAnew whether this review answered a yes, because what was agreed to had moved
     */
    public function __construct(
        public AFormatAsShown $format,
        public string $becameSaid,
        public string $appliedSaid,
        public string $detail,
        public string $changes,
        public string $notOffered = '',
        public string $replaces = '',
        public bool $wasReadAnew = false,
    ) {}

    /** The same review, given in answer to a yes, because what was agreed to had moved. */
    public function readAnew(): self
    {
        return new self($this->format, $this->becameSaid, $this->appliedSaid, $this->detail, $this->changes, $this->notOffered, $this->replaces, wasReadAnew: true);
    }
}
