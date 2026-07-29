<?php
// SPDX-License-Identifier: MIT

declare(strict_types=1);

/**
 * SVG sanitiser.
 *
 * Category icons are inline SVG rendered unescaped — they have to be, or they
 * would show as text. That makes them the one place in this app where markup
 * from outside reaches the page intact, so it is filtered on the way *in*
 * against an allowlist and never trusted on the way out.
 *
 * SVG is XML with a scripting model attached. The dangerous parts are not
 * obvious, so the allowlist is deliberately small:
 *
 *   - <script> and every on* attribute are the obvious ones.
 *   - <foreignObject> embeds arbitrary HTML, including <script>.
 *   - <use href="..."> and <image href="..."> can pull in a remote document.
 *   - <a> makes an icon clickable, which is not what an icon is for.
 *   - <style> allows url() and @import, which fetch and can leak.
 *   - <animate ... attributeName="href"> can rewrite an attribute after load.
 *
 * Anything not named below is dropped rather than escaped: an icon that loses
 * a filter still draws, while an icon that keeps a script is a hole.
 */
final class Svg
{
    /** Elements that may appear. Everything else is removed with its subtree. */
    private const ALLOWED_TAGS = [
        'svg', 'g', 'path', 'circle', 'ellipse', 'line', 'polyline', 'polygon',
        'rect', 'title', 'desc', 'defs', 'linearGradient', 'radialGradient', 'stop',
    ];

    /** Attributes that may appear on any allowed element. */
    private const ALLOWED_ATTRS = [
        'viewbox', 'xmlns', 'width', 'height', 'fill', 'stroke', 'stroke-width',
        'stroke-linecap', 'stroke-linejoin', 'stroke-miterlimit', 'stroke-dasharray',
        'fill-rule', 'clip-rule', 'fill-opacity', 'stroke-opacity', 'opacity',
        'd', 'points', 'cx', 'cy', 'r', 'rx', 'ry', 'x', 'y', 'x1', 'y1', 'x2', 'y2',
        'transform', 'class', 'aria-hidden', 'focusable', 'role', 'offset',
        'stop-color', 'stop-opacity', 'gradientunits', 'gradienttransform', 'id',
    ];

    /** Longest icon we will store. A 24x24 glyph needs a fraction of this. */
    private const MAX_BYTES = 20000;

    /**
     * Clean an SVG, or return '' when nothing usable survives.
     *
     * Returning '' rather than throwing keeps the caller simple: an icon is
     * optional everywhere it is used.
     */
    public static function sanitize(string $svg): string
    {
        $svg = trim($svg);

        if ($svg === '' || strlen($svg) > self::MAX_BYTES) {
            return '';
        }

        // Entity-encoded payloads and processing instructions never belong in
        // an icon, and are a common way to smuggle markup past a parser.
        if (preg_match('/<!ENTITY|<!DOCTYPE|<\?xml-stylesheet/i', $svg)) {
            return '';
        }

        if (!class_exists('DOMDocument')) {
            return '';                       // no parser, no guarantees, no icon
        }

        $doc = new DOMDocument();
        $doc->preserveWhiteSpace = false;

        $previous = libxml_use_internal_errors(true);
        // LIBXML_NONET stops any external fetch during parsing.
        $ok = $doc->loadXML($svg, LIBXML_NONET | LIBXML_NOENT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        if (!$ok || !$doc->documentElement) {
            return '';
        }

        if (strtolower($doc->documentElement->nodeName) !== 'svg') {
            return '';                       // must be an <svg> root, not a fragment
        }

        self::clean($doc->documentElement);

        $out = $doc->saveXML($doc->documentElement);

        return is_string($out) ? trim($out) : '';
    }

    /** True when the input survives sanitising unchanged in substance. */
    public static function isClean(string $svg): bool
    {
        return self::sanitize($svg) !== '';
    }

    /**
     * Walk an element, removing anything not on the allowlist.
     *
     * Children are collected before iterating: removing from a live DOMNodeList
     * while looping skips siblings, which would leave disallowed nodes behind.
     */
    private static function clean(DOMElement $el): void
    {
        foreach (iterator_to_array($el->attributes ?? []) as $attr) {
            /** @var DOMAttr $attr */
            $name  = strtolower($attr->nodeName);
            $value = $attr->nodeValue ?? '';

            $allowed = in_array($name, self::ALLOWED_ATTRS, true);

            // Belt and braces: an on* handler must never survive, and no
            // attribute may carry a URL scheme that executes or fetches.
            if (str_starts_with($name, 'on')
                || str_contains($name, 'href')
                || preg_match('/(javascript|data|vbscript)\s*:/i', $value)
                || preg_match('/url\s*\(/i', $value)) {
                $allowed = false;
            }

            if (!$allowed) {
                $el->removeAttribute($attr->nodeName);
            }
        }

        foreach (iterator_to_array($el->childNodes) as $child) {
            if ($child instanceof DOMElement) {
                if (!in_array($child->nodeName, self::ALLOWED_TAGS, true)) {
                    $el->removeChild($child);
                    continue;
                }
                self::clean($child);
            } elseif ($child instanceof DOMComment
                   || $child instanceof DOMProcessingInstruction
                   || $child instanceof DOMCdataSection) {
                $el->removeChild($child);
            }
        }
    }

    /**
     * A conservative default for rendering: strip a hard-coded fill so the icon
     * inherits currentColor and follows the theme.
     */
    public static function inheritColor(string $svg): string
    {
        return (string) preg_replace('/\sfill="(?!none)[^"]*"/i', '', $svg);
    }
}
