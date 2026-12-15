<?php

namespace App\Services;

use Webklex\PHPIMAP\Address;
use Webklex\PHPIMAP\Attachment;
use Webklex\PHPIMAP\ClientManager;
use Webklex\PHPIMAP\Folder;
use Webklex\PHPIMAP\Message;

/** Reads the company mailbox over IMAP. The messages stay on the mail server. */
class MailboxService
{
    public function address(): ?string
    {
        $username = config('mailbox.username');

        return $this->configured() ? (string) $username : null;
    }

    public function configured(): bool
    {
        return (bool) config('mailbox.username') && (bool) config('mailbox.password') && (bool) config('mailbox.host');
    }

    /**
     * The newest messages first, without their bodies.
     *
     * @return array{total: int, messages: list<array{uid: int, from: string, name: string, subject: string, date: string|null, seen: bool}>}
     */
    public function latest(int $page, int $perPage = 20): array
    {
        $query = $this->inbox()->messages()->all()->setFetchBody(false)->leaveUnread()->setFetchOrderDesc();
        $total = $query->count();
        $messages = [];

        foreach ($total === 0 ? [] : $query->limit($perPage, max(1, $page))->get() as $message) {
            $messages[] = $this->summary($message);
        }

        usort($messages, fn (array $a, array $b): int => $b['uid'] <=> $a['uid']);

        return ['total' => $total, 'messages' => $messages];
    }

    /**
     * One message, which this marks as read.
     *
     * @return array{uid: int, from: string, name: string, subject: string, date: string|null, seen: bool, html: string|null, text: string, files: list<string>}
     */
    public function find(int $uid): array
    {
        $message = $this->message($uid);
        $message->setFlag('Seen');

        return [
            ...$this->summary($message),
            'html' => $message->hasHTMLBody() ? $message->getHTMLBody() : null,
            'text' => $message->getTextBody(),
            'files' => array_values($message->getAttachments()->map(fn (Attachment $file): string => (string) $file->getName())->all()),
        ];
    }

    /** @return array{name: string, content: string} */
    public function attachment(int $uid, int $position): array
    {
        $file = $this->message($uid)->getAttachments()->values()->get($position);
        abort_if(! $file instanceof Attachment, 404);

        return ['name' => (string) $file->getName(), 'content' => (string) $file->getContent()];
    }

    private function message(int $uid): Message
    {
        return $this->inbox()->query()->leaveUnread()->getMessageByUid($uid);
    }

    private function inbox(): Folder
    {
        $client = (new ClientManager)->make([
            'host' => config('mailbox.host'),
            'port' => config('mailbox.port'),
            'encryption' => 'ssl',
            'validate_cert' => true,
            'username' => config('mailbox.username'),
            'password' => config('mailbox.password'),
            'protocol' => 'imap',
        ]);
        $client->connect();
        $folder = $client->getFolder('INBOX');
        abort_if($folder === null, 404);

        return $folder;
    }

    /** @return array{uid: int, from: string, name: string, subject: string, date: string|null, seen: bool} */
    private function summary(Message $message): array
    {
        $from = $message->getFrom()->first();
        $date = $message->getDate()->first();

        return [
            'uid' => (int) $message->getUid(),
            'from' => $from instanceof Address ? (string) $from->mail : '',
            'name' => $from instanceof Address ? (string) $from->personal : '',
            'subject' => (string) $message->getSubject(),
            'date' => $date ? $date->toIso8601String() : null,
            'seen' => $message->getFlags()->has('Seen') || $message->getFlags()->has('seen'),
        ];
    }
}
