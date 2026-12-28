<?php

declare(strict_types=1);

namespace Modules\Operator\Internal\Presenters;

use Modules\Kernel\Api\AnUpdateUndone;
use Modules\Kernel\Api\AServiceGoingBack;
use Modules\Kernel\Api\Instant;
use Modules\Kernel\Api\TheUpdatesUndone;
use Modules\Kernel\Api\WhetherItWasRehearsed;
use Modules\Operator\Internal\ViewModels\AnUpdateUndoneAsShown;
use Modules\Operator\Internal\ViewModels\AServiceGoingBackAsShown;

/** Each update of a plugin that is undone, in the tense it is told in, with ages measured against the moment handed in. */
final readonly class HowAnUpdateUndoneReads
{
    private function __construct(private WhetherItWasRehearsed $was) {}

    /** Told as what undoing it would do, or as what it did where it was carried out. */
    public static function told(WhetherItWasRehearsed $was): self
    {
        return new self($was);
    }

    /** @return list<AnUpdateUndoneAsShown> */
    public function these(TheUpdatesUndone $updates, Instant $now): array
    {
        $shown = [];

        foreach ($updates as $update) {
            $shown[] = $this->one($update, $now);
        }

        return $shown;
    }

    private function one(AnUpdateUndone $update, Instant $now): AnUpdateUndoneAsShown
    {
        $services = [];

        foreach ($update as $service) {
            $services[] = $this->service($service, $now);
        }

        return new AnUpdateUndoneAsShown($this->said('stacks.run_back.update.would.versions', 'stacks.run_back.update.did.versions'), $update->plugin()->named(), $update->from(), $update->to(), $services);
    }

    private function service(AServiceGoingBack $service, Instant $now): AServiceGoingBackAsShown
    {
        $goes = $service->backTo()->isSaid();

        return new AServiceGoingBackAsShown(
            said: $goes
                ? $this->said('stacks.run_back.update.would.data_goes_back', 'stacks.run_back.update.did.data_goes_back')
                : $this->said('stacks.run_back.update.would.data_stays', 'stacks.run_back.update.did.data_stays'),
            service: $service->service()->named(),
            backTo: $service->backTo()->either(
                at: static fn(Instant $moment): AgoAsShown => AgoAsShown::since($moment, $now),
                unsaid: AgoAsShown::saysNothing(...),
            ),
            setAsideSaid: $goes ? $this->said('stacks.run_back.update.would.set_aside', 'stacks.run_back.update.did.set_aside') : '',
            accountsSaid: $service->takesTheAccountsBack() ? $this->said('stacks.run_back.update.would.accounts', 'stacks.run_back.update.did.accounts') : '',
        );
    }

    private function said(string $asItWouldGo, string $asItWent): string
    {
        return $this->was === WhetherItWasRehearsed::Rehearsed ? $asItWouldGo : $asItWent;
    }
}
