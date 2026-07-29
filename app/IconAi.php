<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * Generate a category icon with an LLM.
 *
 * Two ways to pay for it, because the two audiences differ:
 *
 *   - **Alexiuz credits.** For people running this alongside an Alexiuz
 *     account. The request goes to the central proxy, which holds the provider
 *     keys — none ever reach this installation.
 *   - **Your own API key.** For everyone else, and for anyone who would rather
 *     not depend on a third party. Anthropic or OpenAI, key stored in this
 *     site's settings.
 *
 * Whatever comes back is machine-generated markup destined to be rendered
 * inline, so it goes through Svg::sanitize() before it is shown, let alone
 * stored. A model that returns a <script> gets it stripped like anyone else.
 */
final class IconAi
{
    /** Kept small: an icon is one short answer, not an essay. */
    private const MAX_TOKENS = 700;
    private const TIMEOUT    = 30;

    public static function provider(): string
    {
        $p = (string) Settings::get('icon_ai_provider', 'none');
        return in_array($p, ['none', 'alexiuz', 'anthropic', 'openai'], true) ? $p : 'none';
    }

    public static function configured(): bool
    {
        return match (self::provider()) {
            'alexiuz'             => trim((string) Settings::get('icon_ai_service_key')) !== '',
            'anthropic', 'openai' => trim((string) Settings::get('icon_ai_api_key')) !== '',
            default               => false,
        };
    }

    /** What the admin screen should tell the user they need. */
    public static function requirement(): string
    {
        return match (self::provider()) {
            'alexiuz'   => t('Add your Alexiuz service key to generate icons.'),
            'anthropic' => t('Add an Anthropic API key to generate icons.'),
            'openai'    => t('Add an OpenAI API key to generate icons.'),
            default     => t('Choose an icon generator in Settings first.'),
        };
    }

    /**
     * Ask for an icon describing $subject.
     *
     * @return array{0:?string,1:?string} [sanitised svg, error message]
     */
    public static function generate(string $subject): array
    {
        $subject = trim($subject);

        if ($subject === '') {
            return [null, t('Describe the category first.')];
        }
        if (mb_strlen($subject) > 200) {
            return [null, t('That description is too long.')];
        }
        if (!self::configured()) {
            return [null, self::requirement()];
        }

        [$text, $err] = match (self::provider()) {
            'alexiuz'   => self::viaAlexiuz($subject),
            'anthropic' => self::viaAnthropic($subject),
            'openai'    => self::viaOpenAi($subject),
            default     => [null, t('No icon generator configured.')],
        };

        if ($err !== null) {
            return [null, $err];
        }

        $svg = self::extractSvg((string) $text);

        if ($svg === '') {
            return [null, t('The model did not return an icon. Try describing it differently.')];
        }

        // The only gate that matters: nothing reaches the page unsanitised,
        // however trustworthy the source looks.
        $clean = Svg::sanitize($svg);

        if ($clean === '') {
            return [null, t('The generated icon was not safe to use, so it was discarded.')];
        }

        return [$clean, null];
    }

    // --------------------------------------------------------------- prompt ---

    private static function systemPrompt(): string
    {
        return implode("\n", [
            'You draw single-colour interface icons as SVG.',
            '',
            'Rules:',
            '- Reply with ONE <svg> element and nothing else. No prose, no code fences.',
            '- Use viewBox="0 0 24 24" and no width or height attribute.',
            '- Use filled shapes only: <path>, <circle>, <rect>, <polygon>. No strokes.',
            '- Use fill="currentColor" so the icon follows the page theme.',
            '- Keep it to one or two paths. It renders at 22 pixels, so omit fine detail.',
            '- No text, no gradients, no images, no scripts.',
            '- Solid silhouettes read better at small sizes than outlines.',
        ]);
    }

    private static function userPrompt(string $subject): string
    {
        return 'Draw an icon representing: ' . $subject;
    }

    /**
     * Pull the <svg> out of a reply.
     *
     * Models wrap answers in prose or code fences however firmly you ask them
     * not to, so this takes the first svg element rather than trusting the
     * whole response to be one.
     */
    private static function extractSvg(string $text): string
    {
        if (preg_match('/<svg\b.*?<\/svg>/is', $text, $m)) {
            return $m[0];
        }

        return '';
    }

    // -------------------------------------------------------------- callers ---

    /** @return array{0:?string,1:?string} */
    private static function viaAlexiuz(string $subject): array
    {
        $model = (string) Settings::get('icon_ai_model', '') ?: 'claude-sonnet-4';

        [$body, $err] = self::http(
            'https://alexiuz.com/apis/llm.php',
            [
                'X-Service-Key: ' . trim((string) Settings::get('icon_ai_service_key')),
                'Content-Type: application/json',
            ],
            json_encode([
                'model'      => $model,
                'system'     => self::systemPrompt(),
                'prompt'     => self::userPrompt($subject),
                'thinking'   => 'off',
                'max_tokens' => self::MAX_TOKENS,
            ], JSON_UNESCAPED_SLASHES)
        );

        if ($err !== null) {
            return [null, $err];
        }

        if (!empty($body['error'])) {
            return [null, (string) $body['error']];
        }

        // The proxy does not deduct credits; the caller does. Recording the
        // cost here keeps the admin screen honest about what was spent.
        if (isset($body['credit_cost'])) {
            $spent = (int) Settings::get('icon_ai_credits_used', 0);
            $mult  = (int) ($body['thinking_multiplier'] ?? 1);
            Settings::set('icon_ai_credits_used', (string) ($spent + (int) $body['credit_cost'] * max(1, $mult)));
        }

        return [(string) ($body['text'] ?? ''), null];
    }

    /** @return array{0:?string,1:?string} */
    private static function viaAnthropic(string $subject): array
    {
        $model = (string) Settings::get('icon_ai_model', '') ?: 'claude-sonnet-4-5';

        [$body, $err] = self::http(
            'https://api.anthropic.com/v1/messages',
            [
                'x-api-key: ' . trim((string) Settings::get('icon_ai_api_key')),
                'anthropic-version: 2023-06-01',
                'Content-Type: application/json',
            ],
            json_encode([
                'model'      => $model,
                'max_tokens' => self::MAX_TOKENS,
                'system'     => self::systemPrompt(),
                'messages'   => [['role' => 'user', 'content' => self::userPrompt($subject)]],
            ], JSON_UNESCAPED_SLASHES)
        );

        if ($err !== null) {
            return [null, $err];
        }

        if (!empty($body['error'])) {
            return [null, (string) ($body['error']['message'] ?? 'The API returned an error.')];
        }

        $text = '';
        foreach ((array) ($body['content'] ?? []) as $block) {
            if (($block['type'] ?? '') === 'text') {
                $text .= (string) ($block['text'] ?? '');
            }
        }

        return [$text, null];
    }

    /** @return array{0:?string,1:?string} */
    private static function viaOpenAi(string $subject): array
    {
        $model = (string) Settings::get('icon_ai_model', '') ?: 'gpt-4o-mini';

        [$body, $err] = self::http(
            'https://api.openai.com/v1/chat/completions',
            [
                'Authorization: Bearer ' . trim((string) Settings::get('icon_ai_api_key')),
                'Content-Type: application/json',
            ],
            json_encode([
                'model'      => $model,
                'max_tokens' => self::MAX_TOKENS,
                'messages'   => [
                    ['role' => 'system', 'content' => self::systemPrompt()],
                    ['role' => 'user',   'content' => self::userPrompt($subject)],
                ],
            ], JSON_UNESCAPED_SLASHES)
        );

        if ($err !== null) {
            return [null, $err];
        }

        if (!empty($body['error'])) {
            return [null, (string) ($body['error']['message'] ?? 'The API returned an error.')];
        }

        return [(string) ($body['choices'][0]['message']['content'] ?? ''), null];
    }

    /**
     * @param array<int,string> $headers
     * @return array{0:array<string,mixed>,1:?string}
     */
    private static function http(string $url, array $headers, string|false $payload): array
    {
        if ($payload === false) {
            return [[], t('Could not encode the request.')];
        }
        if (!function_exists('curl_init')) {
            return [[], t('The cURL extension is not installed on this server.')];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        $raw    = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $cerr   = curl_error($ch);

        if ($raw === false) {
            return [[], t('Could not reach the icon generator: {err}', ['err' => $cerr])];
        }

        $decoded = json_decode((string) $raw, true);

        if (!is_array($decoded)) {
            return [[], t('The icon generator returned an unreadable response.')];
        }

        if ($status >= 400 && empty($decoded['error'])) {
            // Log the detail; show the admin something short.
            error_log('[c00d-icon-ai] HTTP ' . $status . ' ' . substr((string) $raw, 0, 400));
            return [[], t('The icon generator refused the request ({status}).', ['status' => $status])];
        }

        return [$decoded, null];
    }
}
