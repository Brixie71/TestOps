<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Str;

/**
 * Optional-category system announcement (§14.3): maintenance notices and
 * release announcements composed by a Super Admin.
 *
 * The message carries only the administrator-authored subject and body; no
 * internal account details are added. The HTML part follows the branded
 * announcement layout (600px card, inline CSS, dark-mode media query) and the
 * text part mirrors it for clients that prefer plain text.
 */
class SystemAnnouncementMailable extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * Create a new message.
     */
    public function __construct(
        public readonly string $announcementSubject,
        public readonly string $announcementBody,
    ) {}

    /**
     * Build the branded HTML message and its plain-text alternative.
     *
     * @return $this
     */
    public function build(): static
    {
        $appUrl = (string) config('app.url');

        $shared = [
            'profileUrl' => route('profile'),
            'appName' => (string) config('app.name'),
            'appUrl' => $appUrl,
            'year' => now()->year,
        ];

        return $this
            ->subject($this->announcementSubject)
            ->view('mail.announcement.system', $shared + [
                'subject' => $this->announcementSubject,
                'preheader' => $this->preheader(),
                'bodyParagraphs' => $this->bodyParagraphs(),
                'appHost' => $this->appHost($appUrl),
            ])
            ->text('mail.announcement.system-text', $shared + [
                'body' => $this->announcementBody,
            ]);
    }

    /**
     * First ~100 characters of the body, used as the hidden preview line.
     */
    private function preheader(): string
    {
        return Str::limit(Str::squish($this->announcementBody), 100);
    }

    /**
     * The administrator body as escaped paragraphs with bare URLs linkified.
     * Blank lines split paragraphs; single line breaks become <br>.
     *
     * @return array<int, string>
     */
    private function bodyParagraphs(): array
    {
        $paragraphs = preg_split('/\n{2,}/', trim(e($this->announcementBody))) ?: [];

        return array_map(
            fn (string $paragraph): string => $this->linkify(nl2br($paragraph, false)),
            $paragraphs,
        );
    }

    /**
     * Wrap bare http(s) URLs in anchors, leaving sentence punctuation outside.
     */
    private function linkify(string $html): string
    {
        return preg_replace_callback(
            '~https?://[^\s<]+~',
            function (array $matches): string {
                $url = rtrim($matches[0], '.,;:!?)]}');
                $trailing = substr($matches[0], strlen($url));

                return '<a class="link" href="'.$url.'" target="_blank" style="color:#4f46e5; text-decoration:underline;">'.$url.'</a>'.$trailing;
            },
            $html,
        ) ?? $html;
    }

    /**
     * Display host (with port when present) for the footer link.
     */
    private function appHost(string $appUrl): string
    {
        $host = (string) parse_url($appUrl, PHP_URL_HOST);

        if ($host === '') {
            return (string) config('app.name');
        }

        $port = parse_url($appUrl, PHP_URL_PORT);

        return $port ? $host.':'.$port : $host;
    }
}
