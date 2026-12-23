<?php

declare(strict_types=1);

namespace Modules\Kernel\Api;

use Attribute;

/**
 * A set of words from the stack whose word decides what an act does: what an approval agrees to, a credential's reach, what an undo puts back, when a recipe runs.
 *
 * Where the word is one this app has no word for, the act it decides is not
 * offered: every class holding such a word asks {@see TheActItDecides}, and the
 * screen says the app has to be updated to do it. An attribute rather than an
 * interface, because the set is a value and no adapter answers it.
 */
#[Attribute(Attribute::TARGET_CLASS)]
final readonly class DecidesAnAct {}
