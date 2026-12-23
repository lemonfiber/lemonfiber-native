<?php

declare(strict_types=1);

namespace Lemonfiber\Companion\PHPStan\Rules;

use function array_any;
use function array_key_exists;
use function array_keys;
use function count;
use function in_array;

use Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack\NotYetSwept;
use Lemonfiber\Companion\PHPStan\Rules\WordsFromTheStack\StructuralSets;
use PhpParser\Node;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\NodeFinder;
use PHPStan\Analyser\Scope;
use PHPStan\Node\InClassNode;
use PHPStan\Reflection\ReflectionProvider;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

use function spl_object_id;
use function sprintf;
use function str_contains;
use function str_ends_with;
use function strtolower;

/**
 * D10 — a word of a closed set an answer carries is read through `TheWord`.
 *
 * A newer stack adds words under the same wire version. A reader that refuses
 * an answer over one takes the whole screen away; a reader that drops the entry
 * holding one shows less than the stack said, and says nothing of it. Both are
 * written the same way: `Set::tryFrom($said) ?? throw`, or `Set::from($said)`,
 * or a `null` arm. So in the SDK, where a payload becomes values, an enum's
 * `tryFrom` is written only as the first argument of `TheWord::in`, with the
 * same set's `Something` as the second, and `from` not at all.
 *
 * The sets whose word is the shape of the answer rather than a value in it are
 * {@see StructuralSets}, each with why. The readers not yet swept are
 * {@see NotYetSwept}, a list that only shrinks: a reader on it that reads
 * every word through `TheWord` is reported, so the list cannot go stale.
 *
 * @implements Rule<InClassNode>
 */
final readonly class WordsFromTheStackRule implements Rule
{
    /** Where a wire payload becomes a value this application shows. */
    private const string THE_READERS = '/app-modules/sdk/src/';

    /** The class an answer's word becomes a case through, and its one method. */
    private const string THE_WORD = 'Modules\Sdk\Internal\TheWord';

    private const string READ_IN = 'in';

    /** The methods a backed enum reads a word with. */
    private const string MAYBE = 'tryfrom';

    private const string SURELY = 'from';

    /** Each set's case for a word this app has no word for. */
    private const string SOMETHING = 'Something';

    public function __construct(private ReflectionProvider $reflection) {}

    public function getNodeType(): string
    {
        return InClassNode::class;
    }

    /** @return list<IdentifierRuleError> */
    public function processNode(Node $node, Scope $scope): array
    {
        if (! str_contains($scope->getFile(), self::THE_READERS)) {
            return [];
        }

        $calls = (new NodeFinder())->findInstanceOf($node->getOriginalNode()->stmts, StaticCall::class);
        $readThroughTheWord = [];

        foreach ($calls as $call) {
            foreach ($this->readThroughTheWord($call, $scope) as $id) {
                $readThroughTheWord[$id] = true;
            }
        }

        $found = [];

        foreach ($calls as $call) {
            $set = $this->setRead($call, $scope);

            if ($set !== '' && ! array_key_exists(spl_object_id($call), $readThroughTheWord) && ! array_key_exists($set, StructuralSets::OF)) {
                $found[] = $this->reported($set, $call->getStartLine());
            }
        }

        if (! $this->isNotYetSwept($scope)) {
            return $found;
        }

        return $found === [] ? [$this->stale($node->getClassReflection()->getName())] : [];
    }

    private function isNotYetSwept(Scope $scope): bool
    {
        return array_any(
            array_keys(NotYetSwept::IN),
            static fn(string $file): bool => str_ends_with($scope->getFile(), sprintf('/%s', $file)),
        );
    }

    /**
     * The `tryFrom` a call to `TheWord::in` reads, where its second argument is the same set's `Something`.
     *
     * @return list<int>
     */
    private function readThroughTheWord(StaticCall $call, Scope $scope): array
    {
        $arguments = $call->getArgs();

        if (! $call->class instanceof Name
            || $scope->resolveName($call->class) !== self::THE_WORD
            || ! $call->name instanceof Identifier
            || $call->name->toString() !== self::READ_IN
            || count($arguments) !== 2) {
            return [];
        }

        $read = $arguments[0]->value;
        $something = $arguments[1]->value;

        if (! $read instanceof StaticCall
            || ! $read->name instanceof Identifier
            || strtolower($read->name->toString()) !== self::MAYBE
            || ! $something instanceof ClassConstFetch
            || ! $something->name instanceof Identifier
            || $something->name->toString() !== self::SOMETHING
            || ! $something->class instanceof Name
            || ! $read->class instanceof Name
            || $scope->resolveName($something->class) !== $scope->resolveName($read->class)) {
            return [];
        }

        return [spl_object_id($read)];
    }

    /** The backed enum a call reads a word into with `tryFrom` or `from`, or nothing. */
    private function setRead(StaticCall $call, Scope $scope): string
    {
        if (! $call->class instanceof Name || ! $call->name instanceof Identifier || ! in_array(strtolower($call->name->toString()), [self::MAYBE, self::SURELY], strict: true)) {
            return '';
        }

        $set = $scope->resolveName($call->class);

        if (! $this->reflection->hasClass($set)) {
            return '';
        }

        $class = $this->reflection->getClass($set);

        return $class->isBackedEnum() ? $class->getName() : '';
    }

    private function stale(string $reader): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            'D10 — %s reads every word through TheWord, and NotYetSwept still lists it. Take it off the list (D10).',
            $reader,
        ))
            ->identifier('lemonfiber.wordSwept')
            ->line(1)
            ->build();
    }

    private function reported(string $set, int $line): IdentifierRuleError
    {
        return RuleErrorBuilder::message(sprintf(
            'D10 — %s is read here outside TheWord, so a word this app has no word for refuses the answer or drops the entry holding it. Read it as TheWord::in(%s::tryFrom($said), %s::Something), let the set implement AWordFromTheStack with a case Something, and say that case with TheWordsForSomethingElse (D10).',
            $set,
            $set,
            $set,
        ))
            ->identifier('lemonfiber.wordRefused')
            ->line($line)
            ->build();
    }
}
