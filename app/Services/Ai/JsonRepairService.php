<?php

namespace App\Services\Ai;

class JsonRepairService
{
    /**
     * 7-pass JSON repair — ported from WordPress Gemini client.
     */
    public function repair(string $raw): string
    {
        $json = $raw;

        // Pass 1: Strip markdown fences (```json ... ```)
        $json = preg_replace('/^```(?:json)?\s*\n?/m', '', $json);
        $json = preg_replace('/\n?```\s*$/m', '', $json);

        // Pass 2: Clip trailing garbage after last closing brace/bracket
        if (preg_match('/[}\]]/', $json, $matches, PREG_OFFSET_CAPTURE)) {
            $lastClose = 0;
            // Find the last } or ] that's at a reasonable position
            preg_match_all('/[}\]]/', $json, $all, PREG_OFFSET_CAPTURE);
            foreach ($all[0] as $match) {
                $lastClose = max($lastClose, $match[1]);
            }
            $json = substr($json, 0, $lastClose + 1);
        }

        // Pass 3: Strip control characters (except newlines and tabs)
        $json = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $json);

        // Pass 4: Strip Unicode line/paragraph separators
        $json = str_replace(["\u{2028}", "\u{2029}"], '', $json);

        // Pass 5: Fix obvious UTF-8 issues
        $json = mb_convert_encoding($json, 'UTF-8', 'UTF-8');

        // Pass 6: Convert double quotes in HTML attribute values to single quotes
        $json = preg_replace_callback(
            '/"([^"]*?)"/',
            function ($m) {
                // Only fix quotes inside known HTML tag attributes
                if (preg_match('/<[a-z][^>]*>/i', $m[0])) {
                    return "'" . $m[1] . "'";
                }
                return $m[0];
            },
            $json
        );

        // Pass 7: Character-by-character repair (final fallback)
        if (!$this->isValidJson($json)) {
            $json = $this->characterRepair($json);
        }

        return $json;
    }

    private function isValidJson(string $str): bool
    {
        try {
            json_decode($str, true, 512, JSON_THROW_ON_ERROR);
            return true;
        } catch (\JsonException) {
            return false;
        }
    }

    private function characterRepair(string $json): string
    {
        // Remove non-printable characters that slipped through
        $json = preg_replace('/[^\P{C}\n\r\t]/u', '', $json);

        // Try to fix unbalanced quotes by counting
        $inString = false;
        $escaped = false;
        $result = '';
        $len = mb_strlen($json);

        for ($i = 0; $i < $len; $i++) {
            $char = mb_substr($json, $i, 1);

            if ($char === '\\' && !$escaped) {
                $escaped = true;
                $result .= $char;
                continue;
            }

            if ($char === '"' && !$escaped) {
                $inString = !$inString;
            }

            $escaped = false;
            $result .= $char;
        }

        // Close unclosed string
        if ($inString) {
            $result .= '"';
        }

        return $result;
    }
}
