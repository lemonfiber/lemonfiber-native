<?php

declare(strict_types=1);

namespace Modules\Operator\Internal;

use function array_filter;
use function array_values;
use function in_array;

use Modules\Kernel\Api\Form;
use Modules\Kernel\Api\Forms;
use Modules\Kernel\Api\Stack;
use Modules\Operator\Internal\Presenters\HowAGuardReads;
use Modules\Operator\Internal\ViewModels\TheFormsAsFound;
use Modules\Operator\Internal\ViewModels\WhatTheGuardWouldGuard;
use Native\Mobile\Edge\NativeComponent;

/**
 * Choosing which of a stack's forms a guard on its data location watches over.
 *
 * @phpstan-require-extends NativeComponent
 */
trait NamesTheFormsToGuard
{
    use AsksWhatFormsItHas;

    /**
     * The forms named for the guard, in the order they were tapped.
     *
     * Public, as a screen's state is.
     *
     * @var list<string>
     */
    public array $naming = [];

    abstract public function stack(): Stack;

    /** The forms a guard can be asked for, asked once and held while the screen is open. */
    public function formsToGuard(): TheFormsAsFound
    {
        return $this->formsFound ??= $this->askWhatFormsItHas($this->stack(), $this->storage, $this->supervising);
    }

    /** The forms a guard can be asked for, and which are named. */
    public function choosing(): WhatTheGuardWouldGuard
    {
        return new HowAGuardReads()->choosing($this->formsToGuard()->names, $this->naming);
    }

    /**
     * Name a form for the guard, or take it back out.
     *
     * Silent for a name the stack does not declare: a guard is only ever for
     * forms this screen showed.
     */
    public function choose(string $form): void
    {
        if (! in_array($form, $this->formsToGuard()->names, strict: true)) {
            return;
        }

        $this->naming = in_array($form, $this->naming, strict: true)
            ? array_values(array_filter($this->naming, static fn(string $named): bool => $named !== $form))
            : [...$this->naming, $form];
    }

    /** The forms named so far, in the order the stack declares them, which is the order a question names them in. */
    private function theFormsNamed(): Forms
    {
        $forms = [];

        foreach ($this->choosing()->forms as $form) {
            if ($form->isNamed) {
                $forms[] = Form::called($form->name);
            }
        }

        return Forms::these(...$forms);
    }
}
