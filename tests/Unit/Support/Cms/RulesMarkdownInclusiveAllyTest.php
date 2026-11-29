<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Cms;

use App\Support\Cms\RulesMarkdownInclusiveAlly;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RulesMarkdownInclusiveAllyTest extends TestCase
{
    #[Test]
    public function it_converts_plural_and_singular_ally_forms(): void
    {
        $input = 'Un allié aide tes alliés. Une alliée parle aux alliées.';

        $output = RulesMarkdownInclusiveAlly::apply($input);

        $this->assertSame(
            'Un·e allié·e aide tes allié·e·s. Un·e allié·e parle aux allié·e·s.',
            $output
        );
    }

    #[Test]
    public function it_does_not_double_apply_inclusive_markers(): void
    {
        $input = 'Tu aides un·e allié·e.';

        $this->assertSame($input, RulesMarkdownInclusiveAlly::apply($input));
    }

    #[Test]
    public function it_is_idempotent_on_phrase_prefixes_and_collapses_stacks(): void
    {
        $once = RulesMarkdownInclusiveAlly::apply('bonus à mon allié. sur mon allié Eniripsa.');
        $this->assertSame('bonus à mon allié·e. sur mon allié·e Eniripsa.', $once);
        $this->assertSame($once, RulesMarkdownInclusiveAlly::apply($once));

        $stacked = 'mon allié·e·e·e·e·e et des allié·e·e·s';
        $this->assertSame(
            'mon allié·e et des allié·e·s',
            RulesMarkdownInclusiveAlly::apply($stacked)
        );
    }
}
