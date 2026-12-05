<?php

namespace App\Scraping\Parsers;

/**
 * Название, вид, номер и дата нормативного акта из подписи ссылки и начала текста.
 *
 * «Приказ "Об утверждении Положения ..."» + «Приказ ... от 22 сентября 2011 года № 647»
 */
final class LegalActMeta
{
    /**
     * @return array{title: string, act_type: string, number: ?string, adopted_at: ?string}
     */
    public static function parse(string $linkTitle, string $text = '', ?string $numberHint = null): array
    {
        $title = ProtocolTitle::squash($linkTitle);
        $lowerTitle = mb_strtolower($title);

        $type = match (true) {
            str_contains($lowerTitle, 'кодекс') => 'code',
            str_starts_with($lowerTitle, 'закон') => 'law',
            str_contains($lowerTitle, 'стандарт') => 'standard',
            (bool) preg_match('/^правил|об\s+утверждении\s+правил/u', $lowerTitle) => 'rules',
            str_starts_with($lowerTitle, 'приказ') || str_contains(mb_strtolower(mb_substr($text, 0, 600)), 'приказ') => 'order',
            default => 'other',
        };

        // «Приказ "О некоторых вопросах ..."» → «О некоторых вопросах ...»
        if (preg_match('/^приказ\s*[«"“](.+?)[»"”]?\s*$/iu', $title, $m)) {
            $title = $m[1];
        }
        $title = preg_replace('/^[\s"\'«»“”]+|[\s"\'«»“”]+$/u', '', $title);

        $head = ProtocolTitle::squash(mb_substr($text, 0, 1500));
        $number = null;
        $adopted = null;

        // Номер известен заранее (например, из имени файла 647.pdf): ищем дату рядом с ним.
        if ($numberHint !== null && $numberHint !== '') {
            $n = preg_quote($numberHint, '/');
            $date = '(\d{1,2}\s*»?\s+[а-я]+\s+\d{4})';
            if (preg_match('/'.$date.'\s*(?:года|г\.)?[^№]{0,40}№\s*'.$n.'(?!\d)/iu', ProtocolTitle::squash($text), $m)) {
                $adopted = DocumentMeta::date($m[1]);
            }

            return ['title' => $title, 'act_type' => $type, 'number' => $numberHint, 'adopted_at' => $adopted];
        }

        if (preg_match('/от\s+(\d{1,2}\s+[а-я]+\s+\d{4})\s*(?:года|г\.)?\s*№\s*([\w\-\/]+)/iu', $head, $m)) {
            $adopted = DocumentMeta::date($m[1]);
            $number = $m[2];
        } elseif (preg_match('/№\s*([\w\-\/]+)/u', $title.' '.$head, $m)) {
            $number = $m[1];
            $adopted = DocumentMeta::date($head);
        }

        return ['title' => $title, 'act_type' => $type, 'number' => $number, 'adopted_at' => $adopted];
    }
}
