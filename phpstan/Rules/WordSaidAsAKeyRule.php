<?php

declare(strict_types=1);

namespace Lemonfiber\Companion\PHPStan\Rules;

use function array_any;
use function array_filter;
use function array_map;
use function array_values;

use Modules\Kernel\Api\AWordFromTheStack;
use PhpParser\Node;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PHPStan\Analyser\Scope;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\Enum\EnumCaseObjectType;
use PHPStan\Type\VerbosityLevel;

use function sprintf;
use function str_contains;

/**
 * D10 — a word from the stack is not written into text where it may be `Something`.
 *
 * A catalogue key built from a word's value, `sprintf('plugins.shape.%s',
 * $shape->value)`, is a key for every word the app was built with and the raw
 * key `plugins.shape.something` for the one it was not: the screen shows the
 * key. So the value is written only where the analyser knows it is not
 * `Something`, which is an arm of a `match` naming the other cases; that arm
 * of `Something` says it with `TheWordsForSomethingElse::SAID`.
 *
 * @implements Rule<Expr>
 */
final readonly class WordSaidAsAKeyRule implements Rule
{
    /** Where what ships is written. */
    private const string WHAT_SHIPS = '/src/';

    /** Every set an answer's word is read into implements this. */
    private const string A_WORD = AWordFromTheStack::class;

    /** Its case for a word this app has no word for. */
    private const string SOMETHING = 'Something';

    /** A case's word. */
    private const string VALUE = 'value';

    /** The one function writing a value into a key. */
    private const string SPRINTF = 'sprintf';

    public function __construct(private ReflectionProvider $reflection) {}

    public function getNodeType(): string
    {
        return Expr::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), self::WHAT_SHIPS)) {
            return [];
        }

        return array_values(array_map(
            fn(PropertyFetch $fetch): IdentifierRuleError => $this->reported($fetch, $scope),
            array_filter($this->partsWritten($node), fn(Expr $part): bool => $part instanceof PropertyFetch && $this->mayBeSomething($part, $scope)),
        ));
    }

    /**
     * What a node writes into text: the arguments of a `sprintf`, the two sides of a `.`, or the parts of an interpolated string.
     *
     * @return list<Expr>
     */
    private function partsWritten(Node $node): array
    {
        return match (true) {
            $node instanceof FuncCall && $node->name instanceof Name && $node->name->toLowerString() === self::SPRINTF => array_values(array_map(
                static fn(Arg $argument): Expr => $argument->value,
                array_filter($node->args, static fn(Node $argument): bool => $argument instanceof Arg),
            )),
            $node instanceof Concat => [$node->left, $node->right],
            $node instanceof InterpolatedString => array_values(array_filter($node->parts, static fn(Node $part): bool => ! $part instanceof InterpolatedStringPart)),
            default => [],
        };
    }

    /** Whether a fetch is a word's value that may be its `Something`. */
    private function mayBeSomething(PropertyFetch $fetch, Scope $scope): bool
    {
        if (! $fetch->name instanceof Identifier || $fetch->name->toString() !== self::VALUE) {
            return false;
        }

        $type = $scope->getType($fetch->var);
        return array_any($type->getObjectClassNames(), fn(string $class): bool => $this->reflection->hasClass($class)
            && $this->reflection->getClass($class)->implementsInterface(self::A_WORD)
            && ! $type->isSuperTypeOf(new EnumCaseObjectType($class, self::SOMETHING))->no());
    }

    private function reported(PropertyFetch $fetch, Scope $scope): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            'D10 — this writes the word of %s into text where it may be Something, so a word this app has no word for is drawn as a raw key. Write it in a match whose arm names the other cases, and say Something with TheWordsForSomethingElse::SAID (D10).',
            $scope->getType($fetch->var)->describe(VerbosityLevel::typeOnly()),
        ))
            ->identifier('lemonfiber.wordSaidAsAKey')
            ->line($fetch->getStartLine())
            ->build();
    }
}
