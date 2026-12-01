<?php

namespace Tests\Unit\Services;

use App\Services\AI\AIResponseParser;
use PHPUnit\Framework\TestCase;

class AIResponseParserTest extends TestCase
{
    public function test_it_extracts_summary_and_keywords_from_ai_text(): void
    {
        $parser = new AIResponseParser();

        [$summary, $keywords] = $parser->extractSummaryAndKeywords("Résumé: Court résumé\nMots-clés: alpha, beta, gamma");

        $this->assertSame('Court résumé', $summary);
        $this->assertSame(['alpha', 'beta', 'gamma'], $keywords);
    }
}