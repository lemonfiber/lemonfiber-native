<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

/** What an update of the stack brings to this release's copy: a first-party plugin that would take the place of the stack's own service, or one installed at another copy. */
final readonly class AMoveInPlace
{
    private function __construct(private ServiceId $service, private APluginId $plugin, private WhatIsApprovedApart $asks, private TheCopyInstalled $installed, private Services $stops) {}

    /** The stack's own service, and the plugin that would take its place; for a plugin installed already, its first service. */
    public static function of(ServiceId $service, APluginId $plugin): self
    {
        return new self($service, $plugin, WhatIsApprovedApart::nothing(), TheCopyInstalled::none(), Services::none());
    }

    /** The same move, whose install asks these apart from the offer. */
    public function asking(WhatIsApprovedApart $asks): self
    {
        return new self($this->service, $this->plugin, $asks, $this->installed, $this->stops);
    }

    /** The same plugin, updated from this copy rather than moved in place. */
    public function updating(TheCopyInstalled $installed): self
    {
        return new self($this->service, $this->plugin, $this->asks, $installed, $this->stops);
    }

    /** The same move, stopping these services of its own when it is taken. */
    public function stopping(Services $services): self
    {
        return new self($this->service, $this->plugin, $this->asks, $this->installed, $services);
    }

    /** Each service of its own that taking it stops, or none where the stack did not say. */
    public function stops(): Services
    {
        return $this->stops;
    }

    /** The copy the update replaces, or none where the plugin moves in place. */
    public function installed(): TheCopyInstalled
    {
        return $this->installed;
    }

    /** What its install asks apart from the offer. */
    public function asks(): WhatIsApprovedApart
    {
        return $this->asks;
    }

    /** The stack's own service, or the first service of a plugin installed already. */
    public function service(): ServiceId
    {
        return $this->service;
    }

    /** The plugin. */
    public function plugin(): APluginId
    {
        return $this->plugin;
    }
}
