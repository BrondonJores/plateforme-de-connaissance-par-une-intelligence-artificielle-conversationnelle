<?php

namespace App\Services\AI;

use Illuminate\Support\Str;

class AIResponseParser
{
    public function extractSummaryAndKeywords(string $aiText): array
    {
        $summary = '';
        $keywords = [];

        foreach (preg_split('/\r\n|\r|\n/', $aiText) as $line) {
            $normalizedLine = trim($line);
            $lowerLine = Str::lower($normalizedLine);

            if ($summary === '' && (str_starts_with($lowerLine, 'resume:') || str_starts_with($lowerLine, 'résumé:'))) {
                $summary = trim((string) preg_replace('/^résumé:/iu', '', preg_replace('/^resume:/iu', '', $normalizedLine)));
                continue;
            }

            if ($keywords === [] && (str_starts_with($lowerLine, 'mots-cles:') || str_starts_with($lowerLine, 'mots-clés:'))) {
                $keywordString = (string) preg_replace('/^mots-clés:/iu', '', preg_replace('/^mots-cles:/iu', '', $normalizedLine));
                $keywords = array_values(array_filter(array_map('trim', explode(',', $keywordString))));
            }
        }

        if ($summary === '') {
            $summary = trim((string) Str::of($aiText)->before("\n"));
        }

        return [$summary, array_slice($keywords, 0, 5)];
    }
}