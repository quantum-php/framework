<?php

/**
 * Quantum PHP Framework
 * An open-source software development framework for PHP
 * @link https://quantumphp.io
 */

namespace {{MODULE_NAMESPACE}}\Transformers;

use Quantum\Transformer\Contracts\TransformerInterface;

/**
 * Class PostTransformer
 * @package Modules\{{MODULE_NAME}}
 */
class PostTransformer implements TransformerInterface
{
    /**
     * The most characters of the post text shown on a post card
     */
    private const EXCERPT_LENGTH = 160;

    /**
     * Transforms the post data
     */
    public function transform($item): array
    {
        return [
            'uuid' => $item->uuid,
            'title' => $item->title,
            'content' => markdown_to_html($item->content, true),
            'excerpt' => $this->excerpt($item->content),
            'image' => $item->image ? $item->user_directory . '/' . $item->image : null,
            'date' => date('Y/m/d H:i', strtotime($item->updated_at)),
            'author' => $item->firstname . ' ' . $item->lastname
        ];
    }

    /**
     * The start of the post text without markup, for the post cards
     */
    private function excerpt(string $content): string
    {
        $text = strip_tags(markdown_to_html($content, true));

        $text = trim(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        if (mb_strlen($text) <= self::EXCERPT_LENGTH) {
            return $text;
        }

        return mb_substr($text, 0, self::EXCERPT_LENGTH - 1) . '…';
    }
}

