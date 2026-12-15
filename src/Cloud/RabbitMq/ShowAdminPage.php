<?php

declare(strict_types=1);

namespace Ackroyd\Cloud\RabbitMq;

use Ackroyd\Core\Browser;
use Tkotosz\NoThrow\NoThrow;
use Turnout\Console\Outcome;
use Turnout\Console\Table;
use Turnout\Console\Tone;

/**
 * The admin page as data (a row: the tunnel and its URL; the login too with `--show-login`), how
 * to close it as a note; with `--browser`, the page opened.
 */
final readonly class ShowAdminPage
{
    #[NoThrow]
    public function __construct(private Browser $browser)
    {
    }

    public function __invoke(LoggedIn $loggedIn): Outcome
    {
        $page = $loggedIn->page;
        $tunnel = $page->tunnel;
        $rabbitMq = $page->rabbitMq;
        $tags = $loggedIn->tags === [] ? 'no tags' : 'tags: ' . implode(', ', $loggedIn->tags);
        $notes = ["RabbitMQ's admin page, through $tunnel->address; the login works ($tags)."];
        if ($page->reused) {
            $notes[] = "The tunnel was already open (since $tunnel->openedAt): used again.";
        }
        if (!$rabbitMq->input->showLogin) {
            $notes[] = 'The login is not printed: --show-login prints it.';
        }
        $notes[] = "Close it with: ackroyd cloud:tunnel:close $tunnel->id";
        $row = [
            'id' => $tunnel->id,
            'kind' => $tunnel->kind,
            'project' => $tunnel->target->project,
            'environment' => $tunnel->target->environment,
            'port' => $tunnel->localPort,
            'url' => $page->url(),
        ];
        if ($rabbitMq->input->showLogin) {
            $row['username'] = $rabbitMq->username;
            $row['password'] = $rabbitMq->password;
        }
        $outcome = Outcome::table(Table::of([$row]))->with(Tone::Note, ...$notes);
        if (!$rabbitMq->input->browser) {
            return $outcome;
        }
        $problem = $this->browser->open($page->url());

        return $problem === null
            ? $outcome->with(Tone::Note, 'Opened in the browser.')
            : $outcome->with(Tone::Warning, "Can't open the browser: $problem.");
    }
}
